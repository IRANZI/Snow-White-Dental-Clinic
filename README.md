# Snow White Dental Clinic

PHP/MySQL clinic website and administration portal.

## Render demo

This repository is configured for a free Render web service using Docker. The app needs an **external MySQL-compatible database**; Render does not provide a free managed MySQL database. The free web service has an ephemeral filesystem: uploaded gallery media, generated documents, and local logs can disappear after restarts or redeployments. Use demo data only—never real patient or clinical information.

1. Create a MySQL-compatible database with a provider that permits connections from Render. Keep its credentials private.
2. In Render, create a Blueprint from this repository and enter the database and mail-provider values in the service's environment settings. Do not put credentials in GitHub or share them in chat.
3. Before initializing the database, set a unique `INITIAL_ADMIN_PASSWORD` of at least 12 characters in a private environment. `INITIAL_ADMIN_PASSWORD` is used only by the installer and is not the normal application login setting.
4. From a PHP CLI environment with network access to the database, run the installer from the repository root. In PowerShell:

   ```powershell
   $env:DB_HOST = "your-database-host"
   $env:DB_PORT = "3306"
   $env:DB_CREATE_DATABASE = "false"
   $env:DB_NAME = "your-database-name"
   $env:DB_USER = "your-database-user"
   $env:DB_PASS = "your-database-password"
   $env:INITIAL_ADMIN_PASSWORD = "your-unique-strong-password"
   $env:SITE_URL = "https://your-render-service.onrender.com/"
   php .\database\install.php
   ```

   Set those values only in your local shell or hosting dashboard. Do not save them in project files. Sign in with `admin@snowwhitedental.rw` and the password supplied to the installer, then change account details as appropriate.
5. Deploy the service and set `SITE_URL` to the actual HTTPS Render URL if you use scheduled email/reminder commands.
6. To seed optional demo dentists, set a separate `DEMO_DENTIST_PASSWORD` (at least 12 characters) and run `php .\database\install.php --demo`. Do not use demo accounts in production.

Email notifications require a verified sender and a configured provider API key. The included Render Blueprint offers Brevo and Resend environment variables; configure only the provider you intend to use. Scheduled announcements and reminders need a scheduler that can run `database/reminders.php`; they are not guaranteed to run automatically on a free web service.

## Local setup

Requires PHP 8.2+ with PDO MySQL and cURL extensions, Apache with `mod_rewrite`, and MySQL/MariaDB. Configure `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS` in the shell before starting the web server. Initialize an empty, already-created database with `php database/install.php`; set `DB_CREATE_DATABASE=true` only when the database account is allowed to create databases. Use a separate, strong `INITIAL_ADMIN_PASSWORD` for the first administrator.

## Security and privacy

- Never commit `.env` files, API keys, database dumps, private documents, profile photos, or patient-uploaded media.
- Rotate any API keys or shared secrets that have ever been stored in an exposed or shared configuration file.
- Do not use this free demo for real patient data; its filesystem is ephemeral and the deployment is not configured as a production healthcare environment.
