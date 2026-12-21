# Changelog

All changes of `oxid-nova/platform-contracts` that ship. Versions follow semantic versioning.

## 1.6.0 — unreleased

- `Api\MerchantApi::parameterErrors()`: the check of the path and query parameters of a request against the
  parameters that the contract declares for the operation. The contract files do not change: each operation
  with a parameter declares 400 since 1.5.0.

## 1.5.0 — 2026-12-18

- `openapi/merchant-api.v1.yaml`: each operation with a client certificate declares the responses 400 and 401,
  and each operation with a scope also 403. The platform gave these answers before; now a client can read them
  from the contract. The body is a problem details object.
- `openapi/merchant-api.v1.yaml`: `enablePlugin`, `disablePlugin` and `uninstallPlugin` accept the optional
  header `Idempotency-Key`.
- `openapi/merchant-api.v1.yaml`: the new operation `exportAuditLog` (`GET /audit-log`, new scope `audit:read`)
  returns the audit log as NDJSON, oldest entry first, in pages (`cursor`, `limit`, response header
  `X-Next-Cursor`), with the optional filter `since`. The platform keeps an entry for 400 days.
- `schemas/audit/entry.v1.json`: one line of the export. A change that the operator made to a client with a
  command of the runtime is a line too: `operation` is the name of the command and `status` is 0.
- Each operation with a request body declares 413 (the body is above the limit of the platform, 1 MiB). Each
  operation with the header `Idempotency-Key` declares 422 (the key is not valid, or it belongs to another
  request). `disablePlugin` names the refusal for the only handler of a closed hook.

## 1.4.0 — 2026-12-18

- `openapi/merchant-api.v1.yaml`: `registerPlugin` and the schema `Plugin` have the new optional field
  `events_endpoint`, the path in the merchant application that receives the events. The platform refuses a
  registration with `events` in the manifest and without `events_endpoint` with status 422. The field is not in
  the manifest: the manifest schema is closed and the platform returns the manifest in each plugin response, so
  a new manifest field is a breaking change (owner decision 2026-12-18).
- `openapi/merchant-api.v1.yaml`: the delivery of an event is the webhook `eventDelivery` (operation
  `deliverEvent`): a POST with the event envelope as the body and the header `X-Platform-Signature`
  (`sha256=` and the HMAC-SHA256 of the body in hexadecimal form). A status from 200 to 299 accepts the event.
- `openapi/merchant-api.v1.yaml`: the health response has the new object `delivery` (`lag_seconds`,
  `dead_events`).
- `OxidNova\PlatformContracts\Event\EventCatalog::names()`: each event of the contract as `<name>@<version>`.
  The kernel uses it to refuse a subscription to an unknown event.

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
