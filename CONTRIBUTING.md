# Contributing

Thank you for helping improve Coursiq. The current project is a development
implementation pack, not a production service.

## Development

1. Start from the latest actual repository commit and create a feature branch.
2. Keep each change focused and describe the behavior and test evidence.
3. For the SDK, run `cd sdk && npm run check && npm test`.
4. For backend changes, integrate a local Laravel application and run the
   feature tests before claiming successful integration.
5. Never use real student data, production secrets, or paid accounts in tests.

## Suggested initial contributions

- Complete the Laravel bootstrap and integration test environment.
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
