# Changelog

All changes of `oxid-nova/domain-catalog` that ship. Versions follow semantic versioning.

## 0.1.0 — 2026-12-21

- The module `CatalogModule` with the module interface `Catalog` (products and categories, read only).
- Tables `catalog_products`, `catalog_product_texts`, `catalog_product_attributes`, `catalog_product_media`,
  `catalog_product_categories`, `catalog_categories`, `catalog_category_texts` for MySQL and PostgreSQL.
- The operations `getProduct`, `listProducts` (cursor, filters `updated_since` and `category`) and
  `listCategories` of the public API version 1, as adapters for `oxid-nova/kernel-contracts` 0.3.
