PEtShop (Local Development)

This project is a small PHP frontend/backend app for a pet shop. The repository contains a simple frontend in `frontend/` and PHP API endpoints in `backend/api/` which expect a MySQL database storing JSON in a few tables.

Follow these steps (Windows PowerShell) to set up and run locally:

1. Install PHP (8.0+ recommended) and add it to your `PATH`.
   - Windows builds: https://windows.php.net/
   - Or use WSL and install via apt: `sudo apt update; sudo apt install php php-mbstring php-xml -y`

2. Install Composer (https://getcomposer.org/) and ensure `composer` is on your `PATH`.

3. From project root, install dependencies (if any):
```
composer install
```

4. Create the MySQL database and tables. Use the SQL file at `db/schema.sql` or run these commands in your MySQL client:
```
-- See db/schema.sql for full contents
```

5. Configure database connection via environment variables or defaults in `backend/config/db.php`:
   - `DB_HOST` (default `127.0.0.1`)
   - `DB_NAME` (default `petshop_db`)
   - `DB_USER` (default `root`)
   - `DB_PASS` (default empty)

6. Start the PHP built-in server (from project root):
```
php -S localhost:8000 -t .
```

7. Frontend: open `http://localhost:8000/frontend/index.html` in your browser.

8. API examples (use `curl` or fetch):
```
curl -X POST "http://localhost:8000/backend/api/auth.php?action=register" -H "Content-Type: application/json" -d '{"email":"a@b.com","password":"pass","fname":"A","lname":"B"}'
```

If you need, I can add a Docker Compose setup to make running the whole stack (PHP + MySQL) easier.

---
Generated: 2025-12-07
