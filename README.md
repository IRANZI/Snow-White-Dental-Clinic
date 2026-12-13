# Snow White Dental Clinic

PHP/MySQL clinic website and administration portal.

## Render demo

This repository is configured for a free Render web service using Docker. The app needs an **external MySQL-compatible database**; Render does not provide a free managed MySQL database. The free web service has an ephemeral filesystem: uploaded gallery media, generated documents, and local logs can disappear after restarts or redeployments. Use demo data only—never real patient or clinical information.

1. A suitable free-demo option is [TiDB Cloud Starter](https://docs.pingcap.com/tidbcloud/select-cluster-tier/), which offers a MySQL-compatible connection and a free monthly quota (currently 5 GiB row storage and 50 million request units for eligible instances). It is not a production substitute for a managed healthcare database; usage limits can restrict connections. Create a **MySQL-compatible** instance, keep its credentials private, and configure its public endpoint firewall with the Render service's outbound IP ranges. Do not open the database to all IPs.
2. Before deploying the web service, initialize the database from a PHP CLI environment that can connect to it. Set a unique `INITIAL_ADMIN_PASSWORD` of at least 12 characters in your private shell; this value is only used by the installer, not by the web service. From the repository root, run the installer. In PowerShell:

   ```powershell
   $env:DB_HOST = "your-database-host"
   $env:DB_PORT = "4000"
   $env:DB_CREATE_DATABASE = "false"
   $env:DB_NAME = "your-database-name"
   $env:DB_USER = "your-database-user"
   $env:DB_PASS = "your-database-password"
   $env:DB_SSL_CA = "C:\path\to\provider-ca-bundle.pem"
   $env:INITIAL_ADMIN_PASSWORD = "your-unique-strong-password"
   $env:SITE_URL = "https://your-render-service.onrender.com/"
   php .\database\install.php
   ```

   For TiDB Cloud Starter, use the host, user name (including the provider-required prefix), and port shown by its connection dialog. Set `DB_SSL_CA` to a trusted CA bundle on the machine running the installer; the Render Blueprint uses the Docker image's system CA bundle for the deployed app. If you choose a different provider, use its host, port, and TLS instructions instead. Set credentials only in your local shell or hosting dashboard—never in project files. Remove/unset `INITIAL_ADMIN_PASSWORD` after installation.
3. In Render, create a Blueprint from this repository and enter the database settings in the service's private environment. Add mail-provider variables there only if you have a verified sender and want to enable email. Do not put credentials in GitHub or share them in chat.
4. Deploy the service, then sign in with `admin@snowwhitedental.rw` and the password supplied to the installer. Set `SITE_URL` to the actual HTTPS Render URL if you use scheduled email/reminder commands.
5. To seed optional demo dentists, set a separate `DEMO_DENTIST_PASSWORD` (at least 12 characters) and run `php .\database\install.php --demo`. Do not use demo accounts in production.

Email notifications require a verified sender and a configured provider API key. The included Render Blueprint offers Brevo and Resend environment variables; configure only the provider you intend to use. Scheduled announcements and reminders need a scheduler that can run `database/reminders.php`; they are not guaranteed to run automatically on a free web service.

## Local setup

Requires PHP 8.2+ with PDO MySQL and cURL extensions, Apache with `mod_rewrite`, and MySQL/MariaDB. Configure `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS` in the shell before starting the web server. Set `DB_SSL_CA` when the database provider requires verified TLS. Initialize an empty, already-created database with `php database/install.php`; set `DB_CREATE_DATABASE=true` only when the database account is allowed to create databases. Use a separate, strong `INITIAL_ADMIN_PASSWORD` for the first administrator.

## Security and privacy

- Never commit `.env` files, API keys, database dumps, private documents, profile photos, or patient-uploaded media.
- Rotate any API keys or shared secrets that have ever been stored in an exposed or shared configuration file.
- Do not use this free demo for real patient data; its filesystem is ephemeral and the deployment is not configured as a production healthcare environment.
