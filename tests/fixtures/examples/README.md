# Documented examples

Unchanged copies of the examples in the architecture document (Draft 0.16). `DocumentedExamplesTest` checks each
one against its contract.

| File | Section | Contract |
| ---- | ------- | -------- |
| `pricing.line_items.calculate.request.json` | 10.2.5 | `schemas/hooks/pricing.line_items.calculate.v1.request.json` |
| `pricing.line_items.calculate.response.json` | 10.2.5 | `schemas/hooks/pricing.line_items.calculate.v1.response.json` |
| `product-page.graphql`, `add-to-cart.graphql` | 10.3.4 | `graphql/storefront.v1.graphql` |
| `products.ndjson` | 10.4.9 | `schemas/bulk/products.v1.json`, one record for each line |
| `error-report-line.ndjson` | 10.4.10 | `schemas/bulk/error-report-line.v1.json` |
| `merchant-module.composer.json` | 9.3 | `schemas/plugin/manifest.v1.json`, for the value of `extra.platform` |

The CSV examples of section 10.4.9 are not here: a CSV row agrees with a schema only after the column mapping,
and the mapping has no implementation yet.
