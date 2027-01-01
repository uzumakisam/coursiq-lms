# Contributing

Thank you for helping improve Coursiq. The current project is a development
local learner preview, not a production service.

## Development

1. Start from the latest actual repository commit and create a feature branch.
2. Keep each change focused and describe the behavior and test evidence.
3. For the SDK, run `cd sdk && npm run check && npm test`.
4. For backend changes, follow `laravel/README.md`, use `composer install`, and
   run `composer test` from the `laravel` directory. Use only fictional local data.
5. Never use real student data, production secrets, or paid accounts in tests.

## Suggested initial contributions

- Improve the local runtime, including clean-install and API integration tests.
- Extend instructor editing and browser tests.
- Review role, resource and enrollment authorization.
- Implement real two-factor verification.
- Add learner accessibility and assessment features.
- Expand API client resource contracts with integration tests.

For sensitive findings, use a private channel approved by the repository owner
rather than posting exploit details in a public issue. See [SECURITY.md](SECURITY.md) for reporting guidance.

## Contribution licensing

Project contributions intended for inclusion are submitted under the
[Apache License, Version 2.0](LICENSE). Contribute only work you have the right
to submit. Preserve applicable third-party copyright and license notices.


## Browser test

Use a disposable SQLite database with migrations and seeders applied. Start with a fresh local SQLite demo account and Laravel running at
http://127.0.0.1:8000. Set `COURSIQ_DEMO_EMAIL` and
`COURSIQ_DEMO_PASSWORD` in your local shell (do not commit credentials), then
run `bunx playwright install chromium` and `bun run test:e2e`.
The test creates enrollment and reads/completes all lessons in one demo
course, so generate a new learner before repeating it.

The test uses the loopback Vite development server and real Laravel API, not
mocked network responses. The standalone Vite configuration follows the
[TanStack Start hosting guide](https://tanstack.com/start/latest/docs/framework/react/guide/hosting).
