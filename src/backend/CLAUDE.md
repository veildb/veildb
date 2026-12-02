# Backend CLAUDE.md

Symfony 6.4 / PHP 8.2 app exposing REST + GraphQL through API Platform 3.1. Doctrine ORM on MySQL 8. Code lives in `src/` under the `App\` namespace.

## Commands

There is no PHP on the host. Run everything in the `php` container from the repo root (`-T` keeps the output clean for non-interactive use):

```bash
docker compose exec -T php composer install
docker compose exec -T php composer test:unit                 # fast, no DB
docker compose exec -T php composer test:db                   # create + migrate + seed <DB_DATABASE>_test
docker compose exec -T php composer test:api                  # HTTP tests against the test DB
docker compose exec -T php php bin/phpunit --filter RuleGenerator   # single test/class
docker compose exec -T php php bin/console doctrine:migrations:diff # never hand-write migrations
docker compose exec -T php php bin/console doctrine:migrations:migrate -n
docker compose exec -T php php bin/console cache:clear
```

## Where things live

- `Entity/`: Doctrine entities. API Platform resources are declared with attributes on the entity, along with serializer `#[Groups]`.
- `Resolver/`: GraphQL query/mutation resolvers, one class per operation. They are autowired.
- `Api/`: API Platform extensions. `FilterByWorkspaceExtension` and `FilterWorkspaceExtension` scope collections to the current workspace. `Serializer/DatabaseRuleSerializer` builds the agent payload.
- `Security/`: `Http/TokenAuthenticator` (user JWT vs. agent server token), `TokenProcessor` (server-token sign/verify), `ValidatePermissions` (group permission rules), `Voter/`.
- `Service/Database/`: `Rule/FakerOptions*` (per-faker option sanitising), `RuleGenerator/` (suggests rules from a DB schema, configured by `config/rules/*`), `ScheduleDump`.
- `Controller/Api`, `Controller/Server`, `Controller/Security`: plain endpoints the agent calls (`/api/token_check`, dumps for deletion, download links).
- `Command/`: cron-driven console commands (`ScheduleDump`, `HealthyCheck`, `ServerHealthyCheck`, `UpdateInvitationStatus`) plus `CreateUser` for admin users.
- `Enums/`: rule methods/operators/fakers, column types per engine, statuses, permissions.
- `Controller/Admin/`: EasyAdmin at `/$ADMIN_PATH`. Admin users (`Entity/Admin/User`) are separate from workspace users (`Entity/Workspace/User`).

## Domain rules worth knowing

- Permissions: a user's groups in the *selected* workspace decide access. `OWNER` can do everything, `ADMIN` / `EDIT_ALL` / `READ_ALL` are workspace-wide, and `EDIT` / `READ` are limited to the group's databases. A server-token "user" has `apiWorkspaceCode` set and is limited to that workspace.
- Agent payload: `DatabaseRuleSerializer` keys rules by table and columns by name, drops columns for `truncate`, lets a column-level `method` override the table's, and turns conditions into a SQL `where` string through `OperatorEnum::getSqlCondition()`. The agent executes that string, so treat changes there as security-sensitive.
- Adding a faker or column type: follow the `db-rules` skill (`.claude/skills/db-rules/SKILL.md`). `FakersEnumTest` fails if a new case is missing a label or field types.

## Testing

Suites are defined in `phpunit.xml.dist`:
- `unit` (`tests/Unit/`): plain `PHPUnit\Framework\TestCase`, no kernel, no DB. Prefer this.
- `api` (`tests/RestApi/`): extends `App\Tests\AbstractAppTestCase` (API Platform `ApiTestCase`) and runs against `<DB_DATABASE>_test`, seeded by `src/DataFixtures`: users `test1@example.com` / `test2@example.com`, password `12345`, workspaces `Company1` / `Company2`.

Gotchas:
- Use `$this->apiClient()`, not `getClient()`. The parent class has a static `getClient()`, and redefining it is a fatal error.
- Read responses don't include the `workspace` IRI. Check ownership with `getWorkspaceNameOf()`, which queries the DB.
- API tests insert rows and never roll back. If counts drift, run `composer test:db` again.
- PHPUnit 9 can't double `readonly` classes (e.g. `App\Service\Logger`). Build the real object around stubbed dependencies.
- Entity IDs are DB-generated and have no setter. Unit tests that compare IDs set them with reflection.
- Vendor deprecations are collapsed to a summary via `SYMFONY_DEPRECATIONS_HELPER`, so ignore the "Remaining … deprecation notices" lines.

## Known pitfalls in the code

- lcobucci/jwt `Validator::validate()` returns a bool. Use `assert()` when the failure has to throw.
- When server-token authentication fails, `TokenAuthenticator` throws a plain `\Exception`, so the response is a 500, not a 401.
- `config/services.yaml` wires some services by hand (`TokenProcessor`, `RuleGenerator` file paths, `FilterByWorkspaceExtension` entity lists). Check it when a new entity needs workspace scoping.

## Environment

`src/backend/.env` is not committed. Copy it from `env-sample`. Key vars: `DATABASE_URL`, `JWT_SECRET_KEY` / `JWT_PUBLIC_KEY` / `JWT_PASSPHRASE` (keys live in `config/jwt/`, gitignored, generated with `lexik:jwt:generate-keypair`), `CORS_ALLOW_ORIGIN`, `APP_URL`, `APP_DEFAULT_EMAIL`, `ADMIN_PATH`, `MAILER_DSN`.
