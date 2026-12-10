# CliDen — Module Development Guide (`MODULES.md`)

CliDen modules live in the companion repository [`nipegun/cliden-modules`](https://github.com/nipegun/cliden-modules) and follow a clean, self-contained directory contract.

## 1. Module Directory Structure

```text
<module-id>/
├── module.json           # Required manifest
├── locales/              # Optional JSON translation dictionaries (merged automatically)
│   ├── en-US.json
│   └── es-ES.json
├── migrations/           # Optional ordered SQL migrations (001_*.sql, 002_*.sql, ...)
│   └── 001_init.sql
├── src/                  # Optional PHP classes mapped to manifest namespace
│   └── MyModule.php      # Must implement CliDen\Core\ModuleInterface
├── views/                # Optional PHP view templates rendered inside CliDen's shell
└── cli/                  # Optional CLI helpers (e.g., Python scripts for large ETL jobs)
```

## 2. Manifest Format (`module.json`)

```json
{
  "id": "country-xx-YY",
  "type": "country",
  "stability": "stable",
  "country_code": "YY",
  "name": "Country Name (xx-YY)",
  "version": "1.0.0",
  "min_core_version": "1.0.0",
  "default_locale": "xx-YY",
  "namespace": "CliDenModules\\CountryXxYy",
  "entry_class": "CliDenModules\\CountryXxYy\\CountryXxYyModule",
  "settings_defaults": {
    "clinic.currency": "EUR",
    "clinic.timezone": "Europe/Madrid",
    "clinic.default_locale": "xx-YY",
    "country.active_module": "country-xx-YY",
    "country.tax_id_label": "Tax ID"
  }
}
```

Supported `type` values:
- `country`: Language packs, national reference tables, tax-ID validators, and regional fiscal/privacy reports.
- `importer`: One-time or incremental migration tools that translate external software backups into `app_*`.
- `feature`: Optional clinical, administrative, or integration extensions.
- `experimental`: Incubation modules (`"stability": "experimental"`) clearly badged in the Web Module Manager while workflows mature before graduation.

## 3. PHP Interface (`CliDen\Core\ModuleInterface`)

Every module with an `entry_class` must implement:

```php
interface ModuleInterface {
  public function mId(): string;
  public function mMenuItems(): array;
  public function mHandleRoute(
    PDO $pDb,
    Actor $pActor,
    string $pSubPath,
    string $pMethod,
    array $pQuery,
    array $pInput,
    array $pFiles,
    string $pBase,
    string $pModuleDir
  ): ?array;
  public function mValidateTaxId(string $pValue): ?bool;
}
```

- **`mMenuItems()`** returns sidebar entries: `['section' => 'reports'|'system'|'billing'|..., 'label_key' => 'translation_key', 'path' => 'subpath/', 'admin_only' => bool]`.
- **`mHandleRoute()`** handles `/<role>/dashboard/modules/<module-id>/<subpath>/` and returns either `['absolute_template' => ..., 'title' => ..., 'trail' => [...], 'data' => [...]]`, `['redirect' => ...]`, `['download' => ...]`, or `null`.
- **`mValidateTaxId()`** returns `true`/`false` if the module enforces national tax-ID rules, or `null` to defer to other modules.

## 4. Database Conventions for Modules

- Reference items (provinces, regions, tax rates, regulatory lookup codes) should be seeded into `app_reference_items` with `module_id = '<module-id>'` using `INSERT IGNORE` so migrations are idempotent.
- Module-specific tables should use a namespaced prefix such as `app_<country>_*` or `app_<importer>_*` and never alter or break core `app_*` contracts.

## 5. Registry Catalog (`registry.json`)

Add every published module to `registry.json` at the root of `cliden-modules` so installers and the Web Admin UI can discover and install it automatically.
