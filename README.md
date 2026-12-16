# oxid-nova/platform-contracts

Machine-readable contracts of the commerce platform: OpenAPI (merchant REST API), GraphQL SDL (storefront), JSON Schemas (events, hooks, bulk records, plugin manifest).

The single source of truth for all public contracts of the platform. No contract exists only in code or in
documentation.

```
openapi/merchant-api.v1.yaml        REST API v1 (merchant application → kernel)
graphql/storefront.v1.graphql       Storefront GraphQL API v1 (/graphql/v1)
schemas/common/                     Shared types (money, address, order, envelopes, errors)
schemas/events/<event>.v<n>.json    Event messages (envelope + payload)
schemas/hooks/<hook>.v<n>.request.json / .response.json
schemas/bulk/<entity>.v<n>.json     One NDJSON line / one CSV row (after column mapping)
schemas/plugin/manifest.v1.json     composer.json "extra.platform" of a merchant module
```

Rules:

1. JSON Schema draft 2020-12. References are relative file paths.
2. A released version file never changes in a breaking way. Breaking change = new file with the next version number.
3. All amounts are integers in minor units. Currencies ISO 4217, countries ISO 3166-1 alpha-2, languages BCP 47.
4. CI checks: `oasdiff breaking` (OpenAPI), `graphql-inspector diff` (GraphQL), JSON Schema compatibility check (schemas).

## Development

Docker is the only tool that the host needs.

```sh
./bin/pre-commit-check.sh --full          # all gates; must end with "Status: COMMITABLE" before every commit
./bin/pre-commit-check.sh --gate=unit     # one gate: phpcs, phpstan, phpmd, suppressions, dead-code,
                                          # boundaries, gitleaks, unit, integration
```

The engineering rules are in `docs/_engeneering_requirements.md` of the repository `oxid-nova/docs`.
