# OAuth2 Plugin E2E Tests

Plugin E2E tests run with Galette core tooling: see the "Plugins" section of
`tests/e2e/README.md` in Galette for prerequisites, shared fixtures and helpers,
and how to run them.

## OAuth2 specific setup

Test applications must be imported in Galette. `tests/e2e/setup.sh` does it, on the
database Galette is configured with; run it from the plugin directory:

```bash
cd galette/plugins/plugin-oauth2
GALETTE_TESTS=1 bash tests/e2e/setup.sh
```

On CI, the `plugin-e2e` workflow of [galette/.github](https://github.com/galette/.github)
runs it before seeding the fixtures.

## Running tests

From Galette root directory:

```bash
npx playwright test galette/plugins/plugin-oauth2/tests/e2e/specs/
```

## Test Coverage

The E2E tests cover an application set up for version 3 of the plugin, left as it is:

1. **Complete flow**
   - The application sends the member to the address of the plugin
   - The member signs in, then agrees, on the pages of Galette
   - The application exchanges the code, then reads user information
   - The member logs out, and goes back to the application
   - Nothing is asked again the next time

2. **Error handling**
   - An application that has not been imported gets an error page

## Notes

- Tests require data to be committed to database
- Screenshots and traces are captured on failure
