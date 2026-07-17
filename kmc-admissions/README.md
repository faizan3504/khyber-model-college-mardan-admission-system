# KMC College Admission Management System

A complete PHP + MySQL admission system: a public admission form (with document
uploads) and a password-protected admin panel to review, filter, and manage
applications.

## Folder structure

```
kmc-admissions/
├── index.php                 # Student admission form (public)
├── database.sql              # Run this in phpMyAdmin to create tables
├── config/
│   └── db.php                 # <-- edit with your Hostinger DB credentials
├── includes/
│   └── functions.php          # Shared validation/upload/auth helpers
├── admin/
│   ├── setup.php               # Run ONCE to create the admin login, then delete
│   ├── login.php                # Admin sign-in page
│   ├── dashboard.php            # Admin dashboard (stats, search, filters, table)
│   ├── view_application.php     # Single application detail + documents
│   ├── download.php             # Secure file download (admin-only)
│   ├── export_csv.php           # CSV export
│   └── logout.php
├── assets/
│   ├── css/style.css           # Public form styling
│   ├── css/admin.css           # Admin panel styling
│   └── js/validation.js        # Client-side form validation
└── uploads/                   # Uploaded documents are stored here (protected)
```

## 1. Upload to Hostinger

1. Log in to Hostinger **hPanel** → **File Manager** (or use FTP).
2. Upload the entire `kmc-admissions` folder contents into `public_html`
   (or a subfolder like `public_html/admissions` if you want it at
   `kmcmardan.site/admissions`).

## 2. Create the database

1. In hPanel, go to **Databases → MySQL Databases**.
2. Create a new database and a database user, and note down:
   - Database name (looks like `u123456789_dbname`)
   - Database username (looks like `u123456789_user`)
   - Database password
3. Open **phpMyAdmin** for that database, go to the **Import** tab, and
   upload `database.sql`. This creates the `applications`, `documents`,
   and `admin_users` tables.

## 3. Configure the database connection

Open `config/db.php` and replace the placeholders:

```php
$DB_HOST = 'localhost';
$DB_NAME = 'u123456789_kmc_admissions';
$DB_USER = 'u123456789_kmc_admin';
$DB_PASS = 'your-real-password';
```

## 4. Create the admin account

1. Visit `https://yourdomain.com/admin/setup.php` **once** in your browser.
   This creates the default login:
   - **Username:** `admin`
   - **Password:** `admin123`
2. **Delete `admin/setup.php` from the server immediately after** — this is
   important, since leaving it online would let anyone create/reset the
   admin account.
3. Log in at `https://yourdomain.com/admin/login.php` and change the
   password by updating the `admin_users` table in phpMyAdmin (generate a
   new hash with PHP's `password_hash()`, or ask me to build a
   "change password" screen if you'd like one).

## 5. Test it

- Public form: `https://yourdomain.com/index.php`
- Admin panel: `https://yourdomain.com/admin/login.php`

## Security notes already built in

- All database queries use **PDO prepared statements** (no SQL injection).
- Uploaded files are validated by **extension AND real MIME type**, capped
  at **2MB**, and renamed on save (no executable files can be uploaded).
- The `uploads/`, `config/`, and `includes/` folders each have an
  `.htaccess` that blocks direct web access — uploaded documents can only
  be downloaded through `admin/download.php`, which requires an active
  admin session.
- Passwords are stored using PHP's `password_hash()` (bcrypt), never in
  plain text.
- Admin pages all call `require_admin_login()`, which redirects to the
  login page if there's no valid session.

## Notes

- If you host on a subfolder, update the `href`/`src` paths in `index.php`,
  `admin/login.php`, etc. only if you move files around — as shipped, all
  paths are relative so it works from any folder as long as the internal
  structure stays the same.
- Hostinger's shared hosting supports PHP + MySQL out of the box, so no
  extra setup is needed beyond steps 1–4 above.
