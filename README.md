# Bank Database Demo

Files created:

- `index.html` — simple form UI
- `style.css` — styles
- `script.js` — client submit + fetch
- `db.php` — DB connection (update credentials)
- `save.php` — saves POSTed data to DB
- `schema.sql` — SQL to create `bank_db` and `customers` table

Quick setup:

1. Place this folder in your XAMPP `htdocs` (already set).
2. Update database credentials in `db.php` if needed.
3. Import the schema into MySQL (phpMyAdmin or command-line):

```powershell
mysql -u root -p < schema.sql
```

4. Open the form at http://localhost/bank-database/index.html and submit.

Authentication flow:

- `index.html` — Login page that posts to `login.php`.
- `signup.html` — Create account page that posts to `signup.php`.
- `home.php` — Protected home page (requires login).

Endpoints:

- `signup.php` — Creates user with password hashing and starts session.
- `login.php` — Verifies password and starts session.
- `logout.php` — Ends session.

After importing the schema, open http://localhost/bank-database/index.html to log in or sign up.
Troubleshooting steps (if you see HTTP 500 / Server Error):

1. Ensure XAMPP Apache and MySQL services are running (use XAMPP Control Panel).

2. Check `test_db.php` in your browser:

```text
http://localhost/bank-database/test_db.php
```

It will print the exact MySQL connection error. Share that output if you need help.

3. Check the server log file: [server.log](server.log) — it contains errors appended by the PHP scripts.

4. If error says "Unknown database" or database missing, run:

```powershell
mysql -u root -p < schema.sql
```

5. If error says "Access denied", update `db.php` credentials or create a dedicated DB user:

```sql
CREATE DATABASE IF NOT EXISTS bank_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'bank_user'@'localhost' IDENTIFIED BY 'securepass';
GRANT ALL PRIVILEGES ON bank_db.* TO 'bank_user'@'localhost';
FLUSH PRIVILEGES;
```

Then update `db.php` with the new user/password.

6. If mysqli extension missing, open `php.ini`, enable `extension=mysqli`, and restart Apache.

If you try the `test_db.php` step and paste the output here, I will provide the exact fix and, if needed, update the project files for you.

Admin setup:

- To mark an existing account as admin, run this in MySQL (adjust email):

```sql
UPDATE users SET is_admin = 1 WHERE email = 'admin@example.com';
```

- After marking a user as admin, when they log in they'll be redirected to `/admin.php` and will see pending transactions to confirm.

Notes about transactions and PINs:

- Users must set a PIN during signup (optional field). The PIN is verified when they request a cash in/out; if the PIN is incorrect the request is rejected.
- Successful requests create a pending transaction; an admin must confirm it for it to affect the user's balance.
- For debugging, `server.log` will contain helpful messages.
