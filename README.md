# oxid-nova/domain-catalog

Domain module catalog: products and categories, and the catalog operations of the public API.

Tier 2 of the platform (architecture document, sections 7.1 and 7.2). The kernel loads the module from the
runtime `composer.json` (`extra.oxid-nova.module` names `CatalogModule`), runs its migrations and calls its
API adapters. The package requires `oxid-nova/kernel-contracts` only.

| Part | Content |
| ---- | ------- |
| `src/Catalog.php` | The module interface: read one product, read products, read categories. Other modules use only it. |
| `src/Product.php`, `src/Category.php` | The objects of the module interface. The business keys are `sku` and the category key. |
| `src/Api/V1` | The adapters of the operations `getProduct`, `listProducts`, `listCategories` of the public API version 1. |
| `src/Storage` | The catalog in the tables `catalog_*`. One SQL for MySQL and PostgreSQL. |
| `src/Schema` | The migrations: one table for each migration. |

- The module owns the tables `catalog_*`. No other package reads them.
- A read sends a constant number of statements: 5 for one product and for a page of products, 2 for a page of
  categories. The tests count them.
- `listProducts` without the filter `updated_since` gives the products in the order of their creation; a change
  between two pages moves no product. With the filter the order is the update time, then the creation: a
  product that changes again while the client reads comes again later.
- The cursor is a text that only the module reads. The client sends a cursor together with the filters of the
  page before. The module does not check that: with other filters the pages are not one list.
- The module has no write path yet: the bulk import is the next step. The tables have no foreign keys; the
  write path decides on them.

## Development

The integration tests need a database: `DATABASE_URL` selects MySQL or PostgreSQL. Run the gate on both. Use
a database that no other test run uses: the tests remove each table.


Docker is the only tool that the host needs.

```sh
./bin/pre-commit-check.sh --full          # all gates; must end with "Status: COMMITABLE" before every commit
./bin/pre-commit-check.sh --gate=unit     # one gate: phpcs, phpstan, phpmd, suppressions, dead-code,
                                          # boundaries, gitleaks, unit, integration
```

The engineering rules are in `docs/_engeneering_requirements.md` of the repository `oxid-nova/docs`.
