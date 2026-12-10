# CliDen — User & Administrator Manual (`MANUAL.md`)

## 1. Signing In & Workspaces

Open `https://<server-ip>/` in your browser. Unauthenticated visitors are redirected to `/auth/login/`.

- **Administrators** land on `/admin/dashboard/` with full access to clinic operations, users, system settings, audit logs, and module management.
- **Standard clinic users** land on `/user/dashboard/` with operational access to patients, clinical charts, agenda, budgets, billing, and reports.

Click your username in the top bar at any time to manage your account password (**Account**) or choose your preferred UI language and Light/Dark theme (**Preferences**).

## 2. Patient Management

Navigate to **Patients**:
- Search by record number, name, surname, identity document, or phone.
- Register new patients with demographic details, privacy/communication consent flags, and assigned primary professional. When a country module is installed (e.g., `country-es-ES` or `country-es-AR`), identity/tax numbers are validated automatically.
- Open any patient file to access tabbed workspaces:
  - **Overview**: Summary card, financial balance (charges, payments, pending balance), and active medical/administrative alerts.
  - **Clinical History**: Chronological timeline of planned, in-progress, completed, and previous treatments or evolution notes. Marking a treatment completed can automatically create a charge.
  - **Odontogram**: Interactive 32-tooth adult FDI chart with click-to-edit condition states (`healthy`, `caries`, `planned`, `treated`, `crown`, `implant`, `missing`, `endodontics`).
  - **Budgets**: Create budgets with proposal lines, review totals, and accept budgets to move lines into clinical execution.
  - **Billing**: Review charges, record patient payments with payment method selection, and issue SHA-256 hash-chained invoices or receipts.
  - **Recalls, Lab Shipments, Prescriptions & Documents**: Track recall outreach channels, prosthetic lab orders, prescriptions, and clinical attachments.

## 3. Agenda & Appointments

Navigate to **Agenda**:
- Switch between clinic appointment books (`app_appointment_books`) and dates.
- Create appointments linked to an existing patient or a walk-in/lead contact.
- Advance appointment states across the clinic workflow (`planned` -> `arrived` -> `waiting` -> `in_chair` -> `completed`, or `no_show` / `cancelled`).

## 4. Catalog, Budgets & Billing

- **Catalog -> Treatments / Tariffs / Professionals / Suppliers / Laboratories**: Maintain procedure codes, default prices, insurer/private tariffs, clinical staff, suppliers, and prosthetic laboratories.
- **Budgets**: View clinic-wide draft, accepted, and rejected treatment plans.
- **Billing -> Invoices & Payments**: Filter emitted invoices, credit notes, and receipts, inspect SHA-256 document hash chains, and audit daily cash/card/transfer collections.

## 5. Installing & Managing Modules (Administrators)

Navigate to **System -> Modules** (`/admin/dashboard/system/modules/`):
- View all installed modules (`country`, `importer`, or feature modules), enable/disable them, or remove modules that are no longer needed.
- Browse the module catalog (`cliden-modules`) and install new modules directly from the web interface or via CLI:
  ```bash
  php /opt/cliden/webapp/deploy/cli/cliden-ctl.php module:install country-es-ES
  php /opt/cliden/webapp/deploy/cli/cliden-ctl.php module:install importer-gesden
  ```

## 6. Country Compliance Modules

- **`country-es-ES` (Spain)**: Adds full Spanish (`es-ES`) UI translations, 52 provinces, Spain VAT rates, NIF/NIE/CIF check-digit validation, Modelo 347 annual declaration report, VeriFactu (RD 1007/2023) hash-chain verification log, and RGPD/LOPDGDD consent overview.
- **`country-es-AR` (Argentina)**: Adds Argentine Spanish (`es-AR`) UI translations, 24 jurisdictions, AR IVA rates, DNI/CUIT/CUIL Modulo-11 validation, Libro IVA Ventas (ARCA/AFIP), Obras Sociales / Prepagas registry, and Ley 25.326 compliance dashboard.

## 7. Importing Data from Gesden G5

Install `importer-gesden` and open **System -> Import from Gesden** (`/admin/dashboard/modules/importer-gesden/`):
1. Upload a `.sql` / `.sql.gz` Gesden dump, or point to a local MariaDB database / server file.
2. Run a **Dry-Run** first to verify detected tables and row counts without modifying clinic data.
3. Uncheck Dry-Run and execute the **Live Import**. Re-running is idempotent via `app_gesden_id_map`.
4. For very large clinic backups or raw SQL Server `.bak` files, use the CLI script included in `modules/importer-gesden/cli/import-gesden.py`.
5. Once migration is verified, you may safely remove `importer-gesden`; all imported clinic data lives permanently in CliDen's native `app_*` tables.
