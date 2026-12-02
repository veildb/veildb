# CLAUDE.md

VeilDB service: the web app + API for configuring database masking. Users describe **rules** (which tables/columns to fake, update or truncate); a separate **agent** (not in this repo) authenticates as a *server*, pulls rules and schedules, and runs the masking/dumps against the customer's database.

| Part | Stack | Guide |
|------|-------|-------|
| `src/backend` | PHP 8.2, Symfony 6.4, API Platform 3.1 (REST + GraphQL), Doctrine, MySQL 8 | `src/backend/CLAUDE.md` |
| `src/frontend` | Next.js 15.5 (pages router), React 18, Apollo Client 3, MUI 5, Formik/Yup, plain JS | `src/frontend/CLAUDE.md` |
| `docker/`, `docker-compose*.yml` | php-fpm, nginx, node, mysql (+ phpmyadmin in dev) | — |

## Running

Everything runs in Docker from the repo root. There is no PHP on the host.

```bash
./dev.sh                         # dev stack (frontend hot reload + phpmyadmin)
docker compose ps
docker compose logs -f php       # php | nginx | frontend | database
```

Ports come from the root `.env` (copy `env-sample`): nginx/API on `NGINX_PORT` (8080), frontend on `FRONTEND_PORT` (3000), phpmyadmin on `PHPMYADMIN_PORT` (8081). First-time setup (env files, JWT keys, migrations) is done by `./install.sh`.

## Verifying a change

Run the relevant suite before you call a change done:

```bash
docker compose exec -T php composer test:unit        # backend unit tests, no DB
docker compose exec -T php composer test:db          # once: create/migrate/seed app_test
docker compose exec -T php composer test:api         # backend HTTP tests
docker compose exec -T frontend yarn test            # frontend unit tests
docker compose exec -T frontend yarn lint
```

CI (`.github/workflows/tests.yml`) runs the same commands on every PR.

## Testing policy

- Write a test only when you can name the regression it would catch: branching logic, transformations (UI state → backend payload → agent payload), parsing, permissions, error paths.
- Don't write coverage-chasing tests, framework re-assertions, line-by-line restatements, whole-screen snapshots, or tests where mocks replace the logic under test.
- Test through the public surface (a service's public method, an HTTP endpoint, an exported helper).
- If you deliberately leave something untested, say why in the PR.

## Cross-cutting contracts

- **Rule JSON → agent payload.** The frontend saves rules as a list of `{table, method, columns[], conditions[]}`. `DatabaseRuleSerializer` turns that into the map the agent executes. When you change faker types, options, methods or condition operators, also update the agent, and note the required agent change in the PR. Use the `db-rules` skill (`.claude/skills/db-rules`) for faker/field-type work.
- **Two auth paths.** Users send a Lexik JWT (`Authorization: Bearer …`). Agents get a server token from `POST /api/token_check` and also send `Authorization-Type: Token`. Both are handled in `src/backend/src/Security/Http/TokenAuthenticator.php`.
- **Workspace isolation.** Every tenant entity belongs to a `Workspace`. A user must never see another workspace's data; `tests/RestApi/*` checks this.

## Git

- Branch from `main`: `feature|bugfix|hotfix|release|docs/<issue>-<slug>`. Open PRs against `main`.
- The frontend has a husky pre-commit hook that runs `yarn lint`.
