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
schemas/audit/entry.v1.json         One NDJSON line of the audit log export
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

## Compatibility with the last release

```sh
./bin/contracts-breaking.sh               # compare with the newest release tag; ends with "Status: NO BREAKING CHANGE"
./bin/contracts-breaking.sh 1.0.0         # compare with the given tag
```

CI runs the same script in the job `contracts-breaking`. It uses three tools:

| Contract | Tool | What fails |
| -------- | ---- | ---------- |
| `openapi/*.yaml` | `oasdiff breaking --fail-on WARN` | Each error and warning of oasdiff, and a removed optional response property (`config/oasdiff-levels.txt`) |
| `graphql/*.graphql` | `graphql-inspector diff` | Each breaking change |
| `schemas/**/*.json` | `bin/schema-compatibility` (`src/Compatibility`) | See the rules below |

Rules of the JSON Schema check. Each one is a class in `src/Compatibility/Rule`:

| Rule | A released schema file fails when |
| ---- | --------------------------------- |
| `file-removed` | the file is missing |
| `property-removed` | a property is no longer in `properties` |
| `required-added` | `required` has a new name |
| `type-narrowed` | a type is no longer accepted, or a free value gets a type |
| `enum-value-removed` | a value is no longer in `enum` |
| `constraint-tightened` | a limit, `pattern`, `format`, `const`, `enum` or a closing keyword such as `additionalProperties` is new or tighter |
| `structure-changed` | a `$ref`, a condition (`not`, `if`) or the number of alternatives (`anyOf`, `oneOf`, `allOf`) changed: the check cannot prove that such a change is compatible |

The check accepts a new file, a new optional property, a higher limit, a new enumeration value, and each change
of `title`, `description` and other annotations. It does not know if a schema is for data that the platform
sends or for data that it receives, so it does not report a required property that became optional.

The engineering rules are in `docs/_engeneering_requirements.md` of the repository `oxid-nova/docs`.
