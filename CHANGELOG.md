# Changelog

All changes of `oxid-nova/platform-contracts` that ship. Versions follow semantic versioning.

## 1.3.0 — 2026-12-17

- OpenAPI `registerPlugin`: the descriptions of `name` and `version` state the limits of the platform (190 and 64
  characters; a longer value is refused with 422). `maxLength` is not added: in a released request schema it is
  a breaking change. It belongs to the next major version of the file.
- `bin/contracts-breaking` fails with `Status: NO RELEASE TAG` when the clone has no release tag. Before, it
  reported `NO BREAKING CHANGE` without a comparison.
- The package uses the tools image `tools-3`.

## 1.2.0 — 2026-12-17

- `openapi/merchant-api.v1.yaml`: `enablePlugin` and `disablePlugin` declare the response 409 (the state of the
  plugin does not permit the change). `getPlugin`, `enablePlugin`, `disablePlugin` and `uninstallPlugin` declare
  the response 404 (no plugin with this ID). Both are problem details. A new response is a compatible change.

## 1.1.0 — 2026-12-17

- `OxidNova\PlatformContracts\Api\MerchantApi`: a PHP reader of the OpenAPI file. It gives each operation with
  its security requirement (client certificate, token, scopes), names the scopes of the contract, and checks a request or a response against the
  schema of its operation. The kernel uses it for scope enforcement; the tests of other packages use it to
  check responses. The contract files do not change.
- `opis/json-schema` and `symfony/yaml` are now requirements of the package, not development requirements.

## 1.0.0 — 2026-12-16

- The contracts of version 1: `openapi/merchant-api.v1.yaml`, `graphql/storefront.v1.graphql` and 57 JSON Schemas
  (12 shared types, 12 events, 12 hooks with request and response, 8 bulk schemas, the plugin manifest), from
  Appendices C–E of the architecture document, Draft 0.16.
- One change against the appendices: the schemas for data that the platform sends (shared types, events, bulk job,
  bulk error report) do not set `additionalProperties: false`. A new optional field is then a compatible change.
- Validity tests, and the breaking-change check `bin/contracts-breaking.sh` (oasdiff, graphql-inspector and the
  JSON Schema compatibility check `bin/schema-compatibility`).
