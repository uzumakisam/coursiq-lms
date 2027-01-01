# Contributing

Thank you for helping improve Coursiq. The current project is a development
implementation pack, not a production service.

## Development

1. Start from the latest actual repository commit and create a feature branch.
2. Keep each change focused and describe the behavior and test evidence.
3. For the SDK, run `cd sdk && npm run check && npm test`.
4. For backend changes, follow `laravel/README.md`, use `composer install`, and
   run `composer test` from the `laravel` directory. Use only fictional local data.
5. Never use real student data, production secrets, or paid accounts in tests.

## Suggested initial contributions

- Improve the local runtime, including clean-install and API integration tests.
- Migrate the inherited Lovable Vite adapter to independently configured tooling (see issue #3).
- Review role, resource and enrollment authorization.
- Implement real two-factor verification.
- Create a working course catalog and student dashboard.
- Expand API client resource contracts with integration tests.

For sensitive findings, use a private channel approved by the repository owner
rather than posting exploit details in a public issue. See [SECURITY.md](SECURITY.md) for reporting guidance.

## Contribution licensing

Project contributions intended for inclusion are submitted under the
[Apache License, Version 2.0](LICENSE). Contribute only work you have the right
to submit. Preserve applicable third-party copyright and license notices.
