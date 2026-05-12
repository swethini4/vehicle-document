# Vehicle Document Wallet System

A DigiLocker-inspired vehicle document management system built as a college project using PHP, MySQL, and Bootstrap 5.

---

## Objective

Allow vehicle owners to securely upload and manage their vehicle documents online. An admin can verify or reject submitted documents. No real DigiLocker API is used — this is an academic simulation.

---

## Features

### User
- Register, login, logout
- Add, edit, delete vehicles
- Upload documents (PDF, JPG, JPEG, PNG — max 5MB)
- View and download documents securely
- Track document expiry dates with colour-coded badges
- Expiry alert for documents due within 30 days
- View document status: Pending / Verified / Rejected
- Edit profile (name, phone) and change password

### Admin
- Separate admin login
- Dashboard with stats and expiry alerts
- View all users, vehicles, and documents
- Verify or reject documents with remarks
- Delete documents
- Audit log of all actions

---

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | PHP 7.4+ (no framework) |
| Database | MySQL 5.7+ via PDO |
| Frontend | Bootstrap 5.3, Bootstrap Icons |
| Server | Apache (XAMPP) |
| Auth | PHP sessions + password_hash |

---

## Folder Structure

```
vehicle-document-wallet/
├── admin/
│   ├── includes/          # Admin layout partials + auth guard
│   ├── login.php
│   ├── logout.php
│   ├── dashboard.php
│   ├── users.php
│   ├── vehicles.php
│   ├── documents.php
│   └── verify_document.php
├── assets/
│   ├── css/style.css
│   └── js/main.js
├── config/
│   └── database.php       # PDO connection
├── database/
│   └── vehicle_document_wallet.sql
├── includes/              # User layout partials + helpers
│   ├── auth_check.php
│   ├── functions.php
│   ├── header.php
│   ├── sidebar.php
│   └── footer.php
├── storage/
│   └── uploads/           # Uploaded files (protected by .htaccess)
├── index.php
├── login.php
├── register.php
├── logout.php
├── dashboard.php
├── vehicles.php
├── add_vehicle.php
├── edit_vehicle.php
├── documents.php
├── upload_document.php
├── view_document.php      # Only file access point
├── profile.php
└── setup_admin.php        # Run once, then delete
```

---

## Installation (XAMPP)

### Step 1 — Copy project

Copy the `vehicle-document-wallet` folder to:
```
C:\xampp\htdocs\vehicle-document-wallet\
```

### Step 2 — Start XAMPP

Start **Apache** and **MySQL** from XAMPP Control Panel.

### Step 3 — Import database

1. Open `http://localhost/phpmyadmin`
2. Click **New** → Database name: `vehicle_document_wallet` → **Create**
3. Select the database → **Import** tab
4. Choose file: `database/vehicle_document_wallet.sql` → **Go**

### Step 4 — Create admin account

Open in browser:
```
http://localhost/vehicle-document-wallet/setup_admin.php
```

**Delete `setup_admin.php` immediately after running it.**

### Step 5 — Open the app

```
http://localhost/vehicle-document-wallet/
```

---

## Admin Login

| Field    | Value                        |
|----------|------------------------------|
| URL      | /admin/login.php             |
| Email    | admin@vehiclewallet.com      |
| Password | admin123                     |

---

## User Workflow

1. Register at `/register.php`
2. Login at `/login.php`
3. Add a vehicle at `/add_vehicle.php`
4. Upload documents at `/upload_document.php`
5. View documents and track expiry at `/documents.php`
6. Download document via `/view_document.php?id=X&action=download`

---

## Admin Workflow

1. Login at `/admin/login.php`
2. View pending documents at `/admin/documents.php`
3. Click Review → `/admin/verify_document.php?id=X`
4. View the uploaded file, then Verify or Reject with remark
5. Monitor expiry alerts on admin dashboard

---

## Security Notes

- Passwords stored using `password_hash()` (bcrypt)
- All DB queries use PDO prepared statements (no SQL injection)
- Uploaded files renamed with `uniqid()` — no predictable filenames
- `storage/uploads/.htaccess` blocks direct file access
- All file downloads routed through `view_document.php` with session + ownership check
- Users can only access their own vehicles and documents
- Admin session is separate from user session (role check on every admin page)
- `session_regenerate_id(true)` called on login to prevent session fixation

---

## Limitations

- No email notifications for expiry or verification events
- No forgot-password / email reset flow
- File storage is local disk only (not cloud)
- No search or pagination on listing pages
- `setup_admin.php` must be deleted manually after use
- Sidebar hidden on mobile (responsive layout partial only)

---

## Viva Explanation Points

| Question | Answer |
|---|---|
| How is the password stored? | `password_hash()` with bcrypt. Verified using `password_verify()`. |
| How are SQL injections prevented? | PDO prepared statements with `?` placeholders throughout. |
| How are uploaded files protected? | `.htaccess` denies direct access. All files served via `view_document.php` with session check. |
| How does admin verification work? | Admin sets `documents.status` to Verified/Rejected + optional remark. User sees badge on their documents page. |
| What is the audit log? | Every major action (upload, delete, verify, login changes) is logged to `audit_logs` table with user_id and timestamp. |
| How does expiry tracking work? | `expiryBadge()` in functions.php computes diff between today and `expiry_date`. Green/orange/red badge returned. |
| Why is `uniqid()` used? | To prevent filename collisions and make uploaded filenames non-guessable. |
| What prevents one user seeing another's documents? | All queries include `WHERE user_id = ?` filtered by session. Admin pages bypass this intentionally. |
