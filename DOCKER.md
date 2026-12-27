# Docker Compose

Install Docker with Compose v2. Set PHARMACY_DB_PASSWORD in a private shell or protected .env. Use a unique random value and keep it for subsequent starts. Run `docker compose up -d --build`. The web service binds to 127.0.0.1 port 8080. Open http://127.0.0.1:8080 on the host and select Start installation.

Use host db, port 3306, database pharmacy, user pharmacy and the password you set. Compose creates the database on first volume initialization. Protect Docker access and logs, which can contain the generated database root password.

Keep both files and data volumes. Back up before rebuilding. Changing an environment value alone does not rotate a database password in an existing volume. Never remove the volumes as an upgrade step. For a public domain, terminate TLS at a trusted reverse proxy, forward the real Host, set HTTPS in Apache for that dedicated TLS-only upstream and confirm secure session cookies and System URL before publishing. Test this configuration on staging.
