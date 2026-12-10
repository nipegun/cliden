# CliDen

**CliDen** is an open-source, self-hosted, modular dental clinic management web application designed for clean deployment on **Debian** and **Alpine Linux**.

It uses a 100% native relational schema (`app_*`) with zero hardcoded clinic data, zero hardcoded country regulations, and zero legacy schema coupling. Language packs, country-specific fiscal/privacy regulations, and third-party clinic importers live as pluggable modules in [`nipegun/cliden-modules`](https://github.com/nipegun/cliden-modules).

## Key Features

- **Core Dental Clinic Operations**: Patients, clinical history & evolution notes, interactive FDI SVG odontogram, periodontal charts, orthodontics, implant registry, recalls, prescriptions, lab shipments, budgets (proposal vs. execution tracking), charges, payments & allocations, SHA-256 hash-chained invoices/receipts, multi-book agenda, suppliers, catalog/tariffs, and operational reports.
- **Modular Country Packs**: Immediately after installing the base system, the installer prompts for the desired country module (e.g. `country-es-ES` for Spain or `country-es-AR` for Argentina) and installs language translations, regional reference tables, tax-ID validation hooks, and country-specific compliance views automatically.
- **Pluggable Importers**: Install `importer-gesden` from the Web Admin Module Manager or CLI to migrate an existing Gesden G5 clinic backup directly into CliDen's native `app_*` tables without retaining any legacy tables.
- **Security & Operations**: PHP 8.2+ + MariaDB + Apache2/PHP-FPM over HTTPS, strict CSRF protection, Argon2id/Bcrypt password hashing, role-separated `/admin/dashboard/` and `/user/dashboard/` routes, full audit logging, and idempotent installers.

## Quick Installation

Run directly as `root` on a fresh Debian or Alpine server/container (files are fetched directly from GitHub via `git clone --depth=1`, with no compressed archives):

### Debian (12 / 13)

```bash
curl -sL https://raw.githubusercontent.com/nipegun/cliden/main/deploy/debian/install-update-reinstall-debian.sh | bash
```

### Alpine Linux (3.20+)

```bash
curl -sL https://raw.githubusercontent.com/nipegun/cliden/main/deploy/alpine/install-update-reinstall-alpine.sh | bash
```

### Non-Interactive Options

```bash
# Install base system + Spain module automatically
curl -sL https://raw.githubusercontent.com/nipegun/cliden/main/deploy/debian/install-update-reinstall-debian.sh | bash -s -- --country country-es-ES

# Install base system + Argentina module from a local cliden-modules mirror
bash deploy/debian/install-update-reinstall-debian.sh --country country-es-AR --modules-source /path/to/cliden-modules

# Install base system only (English en-US, add modules later via Web UI or CLI)
curl -sL https://raw.githubusercontent.com/nipegun/cliden/main/deploy/debian/install-update-reinstall-debian.sh | bash -s -- --skip-country
```

Generated credentials are stored with `0600` permissions in `/root/webapp-credentials.txt`, and installer logs in `/root/webapp-install.log`.

## Managing Modules After Installation

Modules can be installed, toggled, or removed from **System -> Modules** (`/admin/dashboard/system/modules/`) or via the CLI tool:

```bash
php /opt/cliden/webapp/deploy/cli/cliden-ctl.php module:list
php /opt/cliden/webapp/deploy/cli/cliden-ctl.php module:install country-es-ES
php /opt/cliden/webapp/deploy/cli/cliden-ctl.php module:install importer-gesden
php /opt/cliden/webapp/deploy/cli/cliden-ctl.php module:remove importer-gesden
```

## Documentation

- [Technical Architecture (`doc/CODE.md`)](doc/CODE.md)
- [User & Administrator Manual (`doc/MANUAL.md`)](doc/MANUAL.md)
- [Module Development Contract (`doc/MODULES.md`)](doc/MODULES.md)
