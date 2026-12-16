# Changelog

All changes of `oxid-nova/platform-contracts` that ship. Versions follow semantic versioning.

## 1.0.0 — 2026-12-16

- The contracts of version 1: `openapi/merchant-api.v1.yaml`, `graphql/storefront.v1.graphql` and 57 JSON Schemas
  (12 shared types, 12 events, 12 hooks with request and response, 8 bulk schemas, the plugin manifest), from
  Appendices C–E of the architecture document, Draft 0.16.
- One change against the appendices: the schemas for data that the platform sends (shared types, events, bulk job,
  bulk error report) do not set `additionalProperties: false`. A new optional field is then a compatible change.
- Validity tests, and the breaking-change check `bin/contracts-breaking.sh` (oasdiff, graphql-inspector and the
  JSON Schema compatibility check `bin/schema-compatibility`).
