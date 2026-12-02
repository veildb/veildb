# Frontend CLAUDE.md

Next.js 15.5 (pages router) + React 18, Apollo Client 3 over the backend's GraphQL endpoint, MUI 5 + Tailwind 3, Formik + Yup. The source is plain JavaScript. The one exception is the vendored cron editor in `src/components/cron/` (TypeScript).

## Commands

`node_modules` lives in a Docker volume, so run yarn inside the `frontend` container from the repo root:

```bash
docker compose exec -T frontend yarn test                     # Jest, all tests
docker compose exec -T frontend yarn jest src/hooks           # one folder/file
docker compose exec -T frontend yarn lint                     # must pass, husky runs it pre-commit
docker compose exec -T frontend yarn lint-fix
docker compose exec -T frontend yarn add <pkg>                # keeps yarn.lock consistent
```

## Structure

- `pages/`: thin route files. Each one renders a component from `sections/`.
- `sections/<feature>/`: the real UI and logic (rule editor, databases, servers, manage, account, auth).
- `queries/`: `gql` documents, imported from the `src/queries` barrel. Some sections also define queries inline.
- `contexts/`: `auth-context` (login, cookies, current user + groups), `apollo-context` (client setup; a 401 redirects to `/auth/login?continueUrl=…`, there is no token refresh), `rule/` (rule editor state reducer).
- `hooks/use-permission.js`: resolves the user's strongest group permission and exposes `canSee('entity.action')` / `isAdmin()`.
- `components/cron/`: vendored fork of `react-js-cron`. Use it; don't install the npm package.
- `theme/`: MUI theme with custom `dbm-color-*` tokens.

## Rule editor (highest-risk area)

The rule editor builds the JSON the backend turns into the agent's masking payload.
- State lives in `contexts/rule/rule-context.js` (`rulesReducer`, exported for tests).
- `sections/rule/rule-payload.js` (`purifyRules`) strips half-filled conditions before saving. The backend throws on an empty operator.
- Per-faker option inputs live in `sections/rule/detail/schema/column/fake-processors/`. Dates are stored as `YYYY-MM-DD` and converted with `date-options.js`, which keeps them in local time. Never use `toISOString()` for these dates.
- Which fakers a column type allows comes from `column-type.js` plus the backend `FakersEnum` field types.
- To add a faker or option type end-to-end, follow the `db-rules` skill (`.claude/skills/db-rules`).

## Testing

- Jest via `next/jest` (`jest.config.js`) with the `node` environment. Tests sit next to their module as `*.test.js`.
- Put logic in pure exported helpers (as with `rule-payload.js`, `date-options.js`, `getEffectivePermission`) and test those. There is no jsdom or Testing Library yet. If a component test is really needed, add `jest-environment-jsdom` and a `@jest-environment jsdom` docblock in that file.
- `TZ` is fixed to `Asia/Tokyo` in `jest.config.js` so that date bugs which leak through UTC fail. Setting `TZ` inside a test has no effect.
- Write tests in `.js`, even for the TS cron module. `@types/jest` isn't installed, and `next build` would type-check `.ts` tests.

## Lint and style

- ESLint extends `airbnb` + `next/core-web-vitals` (Prettier is installed but not wired into ESLint). `src/components/cron/**` is ignored (vendored, different style), but its tests are still linted.
- `next lint` is deprecated in Next 15. Moving to the ESLint CLI will be needed before Next 16.
- `yarn add` in the container prints "husky - .git can't be found". This is harmless.

## Environment

Copy `src/frontend/.env.local` from `env-sample`: `NEXT_PUBLIC_GRAPHQL_URL`, `NEXT_PUBLIC_LOGIN_URL`, `NEXT_PUBLIC_REFRESH_URL`, `NEXT_PUBLIC_SAVE_WORKSPACE_URL`, `NEXT_PUBLIC_DOWNLOAD_URL`.
