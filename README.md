# Tea Collection Management System

A web-based Tea Collection Management System for tea farmers and collection centres. It replaces manual collection books with a secure database application for registering farmers, recording daily green-leaf deliveries, inspecting quality, applying deductions, paying farmers and producing management reports.

Built as a diploma project for **Joshua Kipkoech** (DBIT/N/4752/09/25), supervised by **Mr. Victor**.

---

## 1. Features

### Administrator
- Full access to every module
- User management (create, edit, reset password, activate/deactivate, delete)
- Activity log/audit trail
- System settings (organisation name, logo, contact details, currency, default rate, receipt footer)
- Record deliveries, inspect quality, add deductions and payments
- Delete payments, farmers and other records subject to audit safeguards

### Clerk / Collector
- Register and update farmers and farmer profiles
- Manage collection centres
- Record daily tea collections with automatic gross value
- Inspect quality, assign grades and accept or reject deliveries
- View reports

### Accountant
- Manage deduction types and farmer deductions
- Calculate period payments from accepted deliveries
- Prevent overpayment and apply deductions to payments
- Print payment receipts
- View balances, payment history, farmer statements and financial reports

### Core modules
- Secure login with CSRF protection, session regeneration and role guards
- Dashboard with KPIs and Chart.js trend charts
- Farmer register with search, filters, profile and full financial position
- Collection centre register with monthly volumes
- Daily collections with filters, pagination, automatic `quantity × rate` calculations and linked quality records
- Quality inspection (grade, moisture, notes, rejection reason) that updates delivery status
- Deductions (transport, fertilizer advance, loan repayment, other) with applied-record locking
- Payments with server-recalculated period totals, overpayment prevention, deduction application and printable receipts
- Reports: daily collections, monthly collections, farmer statement, collection centre performance, outstanding balances and deductions
- CSV export and print views for every report
- Activity logs and system settings
- MySQL/MariaDB locally and PostgreSQL/Supabase on Vercel

---

## 2. Technology stack

| Layer | Technology |
| --- | --- |
| Server | PHP 8.2+ |
| Database | MySQL / MariaDB (XAMPP) or PostgreSQL / Supabase |
| Data access | PDO with prepared statements |
| Front end | HTML5, Bootstrap 5.3, Font Awesome 6, vanilla JavaScript |
| Charts | Chart.js 4 |
| Hosting | Apache/XAMPP locally; Vercel with `vercel-php@0.9.0` |

No Composer dependencies are required.

---

## 3. Project structure

```text
tea_collection/
├── api/index.php              # Vercel front controller / router
├── assets/                    # CSS, JavaScript, uploaded logo
├── auth/                      # Login and logout
├── centers/                   # Collection centre CRUD
├── collections/               # Daily tea collection CRUD
├── config/                    # App config, PDO connection, authentication
├── database/                  # MySQL and PostgreSQL schema files
├── deductions/                # Deduction CRUD
├── docs/                      # Project documentation
├── farmers/                   # Farmer CRUD and profile
├── includes/                  # Layout, helpers, shared views
├── logs/                      # Activity log viewer
├── payments/                  # Payments, receipts
├── quality/                   # Quality inspection
├── reports/                   # Report engine, CSV export, print view
├── settings/                  # System settings and change password
├── storage/                   # Local sessions and logs (not committed)
├── users/                     # User management
├── dashboard.php
├── index.php
├── vercel.json
└── README.md
```

---

## 4. Local installation (XAMPP)

### 4.1 Requirements
- XAMPP 8.2 or newer (Apache, PHP 8.2+, MySQL/MariaDB)
- A web browser

### 4.2 Place the project
Copy or clone this repository so that the site is available at:

```text
C:\xampp\htdocs\tea_collection
```

### 4.3 Start services
Open the **XAMPP Control Panel** and start **Apache** and **MySQL**.

### 4.4 Create the database
1. Open <http://localhost/phpmyadmin>.
2. Click **Import**.
3. Choose `database/tea_collection_mysql.sql`.
4. Click **Go**.

The script creates the `tea_collection_db` database, all tables, the default administrator and the initial settings.

Alternatively, from a terminal:

```powershell
C:\xampp\mysql\bin\mysql.exe -u root -p < database\tea_collection_mysql.sql
```

### 4.5 Configure the connection (optional)
The defaults match a standard XAMPP installation:

```text
DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=tea_collection_db
DB_USER=root
DB_PASS=
```

If your setup differs, copy `.env.example` to `.env` and edit it. The `.env` file is ignored by Git.

### 4.6 Open the system
Visit:

```text
http://localhost/tea_collection/login.php
```

### 4.7 Default sign-in

| Username | Password |
| --- | --- |
| `admin` | `Admin@123` |

> Change this password immediately from the user menu → **Change password**.

### 4.8 One-click Windows installer (no XAMPP required)

For a Windows demonstration machine that should not need XAMPP, WAMP, Composer or an
internet connection, build the portable installer:

```powershell
powershell -ExecutionPolicy Bypass -File installer\build_installer.ps1
```

Build requirements: XAMPP (default `C:\xampp`), Inno Setup 6, 7-Zip and the .NET
Framework 4.x C# compiler (`csc.exe`, included with Windows 10/11).

The build produces three files in `dist/` (ignored by Git):

| File | Purpose |
| --- | --- |
| `TeaCollectionSystem-Setup-1.0.0.exe` | Per-user installer (no administrator rights) with desktop and Start Menu shortcuts |
| `TeaCollectionSystem-Portable-1.0.0.zip` | Unzip anywhere and double-click `TeaCollectionSystem.exe` |
| `TeaCollectionSystem-Source-1.0.0.zip` | Source code, SQL schemas and documentation |

The installer bundles its own PHP 8.2 runtime and MariaDB 10.4 engine. It does not use
Apache: the launcher starts MariaDB and the PHP built-in web server on free loopback
ports (`127.0.0.1`, starting at MySQL 3307 and HTTP 8080), then opens the browser.
`StopTeaCollectionSystem.exe` (Start Menu) shuts both services down. The installer is
unsigned, so Windows SmartScreen may show a warning; choose **More info > Run anyway**.
Uninstalling removes the application and its local database after a confirmation prompt.

---

## 5. Using the system

1. **Settings** – set the cooperative name, contacts, currency and default rate per kg.
2. **Collection centres** – create buying centres and assign clerks.
3. **Farmers** – register farmers and assign them to a centre.
4. **Tea collections** – record each delivery; the gross value is calculated automatically.
5. **Quality & grades** – inspect each delivery and accept or reject it.
6. **Deductions** – record transport, fertilizer, loan or other charges.
7. **Payments** – select a farmer and period; the system calculates net payable, applies deductions and produces a receipt.
8. **Reports** – generate, print or export daily, monthly, farmer, centre, outstanding and deduction reports.

Only **accepted** deliveries count towards a farmer's payable balance.

### Payment formula

```text
net payable = accepted delivery value in period
              − unapplied deductions in period
              − other payments already covering the period
```

An amount greater than the calculated net payable is rejected, preventing overpayment.

---

## 6. Deploying to Vercel

### 6.1 Database
1. Create a PostgreSQL database (for example on [Supabase](https://supabase.com)).
2. Run `database/tea_collection_postgres.sql` in the SQL editor.
3. Note the connection details.

### 6.2 Import the repository
1. Push this repository to GitHub.
2. In Vercel, choose **Add New → Project** and import the repository.
3. Vercel detects `vercel.json` and uses the `vercel-php@0.9.0` runtime (PHP 8.5).

> `vercel-php` is a community-maintained runtime, not an official Vercel runtime. The
> configuration in this repository is pinned to `0.9.0`, which provides `pdo_pgsql`.
> If you prefer an officially supported setup, deploy the same code as a container
> image running PHP-FPM/Apache; the application itself does not depend on Vercel.

### 6.3 Environment variables
Add these in **Project Settings → Environment Variables**:

| Variable | Example |
| --- | --- |
| `DB_DRIVER` | `pgsql` |
| `DB_HOST` | `aws-0-<region>.pooler.supabase.com` |
| `DB_PORT` | `5432` (session pooler) |
| `DB_NAME` | `postgres` |
| `DB_USER` | `postgres.<project-ref>` |
| `DB_PASS` | your database password |
| `DB_SSLMODE` | `require` |
| `APP_TIMEZONE` | `Africa/Nairobi` |

`DATABASE_URL` may be used instead of the individual `DB_*` values.

For Supabase, copy the connection details from **Project Settings -> Database**. On
Vercel use the **session pooler** (host `*.pooler.supabase.com`, port `5432`): it is
IPv4-reachable from serverless functions and supports prepared statements. The
transaction pooler (port `6543`) can reject prepared statements; set
`DB_EMULATE_PREPARES=1` if you need to use it. The direct host
`db.<ref>.supabase.co` is IPv6-only for many projects and may not be reachable from
Vercel.

### 6.4 Serverless notes
- PHP 8.5 is supplied by the runtime; the code base also runs on PHP 8.2+ (used by the Windows package).
- Sessions are stored in `/tmp/tea_sessions`. Vercel may start a fresh function instance at any time, so an idle session can be dropped and you may be asked to sign in again. That is normal for a serverless demo; use a PHP host with a persistent filesystem (or a shared session store) for a long-running deployment.
- The filesystem is read-only apart from `/tmp`. Logo uploads are therefore best done when running on XAMPP or another writable host; on Vercel, leave the logo empty or use a hosted image path. The settings page reports this cleanly instead of crashing.
- The router (`api/index.php`) serves public PHP pages and `assets/`, while blocking `config/`, `includes/`, `database/`, `storage/`, `docs/` and dotfiles.
- The database is the only persistent state on Vercel.
- `.vercelignore` keeps the installer, build output, database dumps, documents and local secrets out of the deployment.

### 6.5 Verify the deployment
1. Open `https://your-project.vercel.app/login.php`; the sign-in page and green styling must load.
2. Sign in with `admin` / `Admin@123`, then open **Farmers**, record a test farmer and delete it.
3. Open **Dashboard**, **Collections**, **Payments**, **Reports** and **Settings** to confirm each module loads.
4. If a **Database unavailable** page appears, re-check the `DB_*` variables and redeploy.
5. If the page works but CSS is missing, confirm `/assets/css/style.css` returns `200` and not `404`.

All write operations use the same PDO layer on MySQL and PostgreSQL, including the
generated record IDs (MySQL `lastInsertId` / PostgreSQL `RETURNING id`).

---

## 7. Security

- All database queries use PDO prepared statements.
- All output is escaped with `htmlspecialchars()`.
- Every POST request requires a CSRF token.
- Passwords are stored with `password_hash()` (bcrypt).
- Role guards protect pages and actions on the server, not only in the menu.
- Linked business records prevent accidental deletion of farmers and centres; deactivate instead.
- Applied deductions and paid periods are locked to preserve the audit trail.
- Login attempts are throttled per session.
- Error details are logged, not displayed, unless `APP_DEBUG=1`.

---

## 8. Testing checklist

| Test | Expected result |
| --- | --- |
| Sign in with `admin` / `Admin@123` | Dashboard opens |
| Create a collection centre | Centre appears in the register |
| Register a farmer | Farmer appears with a unique code |
| Record a delivery | Gross value = quantity × rate; quality record created |
| Inspect quality and accept | Delivery status becomes accepted |
| Add a deduction | Deduction appears as not applied |
| Pay the farmer | Net payable recalculated, deduction applied, receipt printed |
| Try to overpay | Request rejected with a validation message |
| Generate each report | Rows, totals and charts render; CSV downloads |
| Add a clerk/accountant account | Role-based menu and access restrictions apply |

---

## 9. Documentation

The full project documentation (cover page, declaration, abstract, chapters 1–5, references and appendices) is available in `docs/`.

| File | Description |
| --- | --- |
| `docs/Project_Documentation.docx` | Editable academic project report |
| `docs/Project_Documentation.pdf` | Final report with clickable contents, lists of tables and figures |
| `docs/User_Manual.docx` | Editable end-user manual |
| `docs/User_Manual.pdf` | Illustrated step-by-step manual for administrators, clerks and accountants |
| `docs/images/` | Interface screenshots and generated diagrams used in both documents |

Screenshots were captured from a demonstration database. The farmers, phone numbers and payments in the screenshots are fictitious.

The documentation sources can be regenerated with Python 3 and Microsoft Word:

```powershell
cd docs
python generate_diagrams.py      # regenerate architecture, ER, use case and data-flow diagrams
python build_all.py              # build Project_Documentation.docx
python build_user_manual.py      # build User_Manual.docx
python export_pdf.py             # refresh fields and export both PDFs with Word
```

---

## 10. Author

**Joshua Kipkoech** — DBIT/N/4752/09/25  
Supervisor: **Mr. Victor**

---

## 11. License

This project was developed for academic purposes. You may adapt it for a cooperative or learning environment with appropriate attribution.
