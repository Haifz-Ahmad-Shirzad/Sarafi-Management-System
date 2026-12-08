# Railway deployment preparation

This document describes the reviewed deployment layout. It does not create a Railway project or deploy anything. Production release remains gated on repository publication approval and the outstanding PostgreSQL regression, browser export, and pagination checks.

## Image and runtime

The Laravel app is built from the integrated repository's server/ service root with its Dockerfile. The image uses PHP 8.3 FPM with Nginx serving only public/, and binds Nginx to Railway's PORT. Supervisor keeps Nginx and PHP-FPM alive in the web service. PHP extensions are built from the exact PHP image and include pdo_pgsql, pgsql, BCMath, cURL, DOM/XML, GD, Intl, Mbstring, OPcache, PCNTL and ZIP. Composer is installed with --no-dev; the separate Node 22 build stage runs npm ci and npm run build. No local .env or database file enters the image.

A local image build requires Docker Engine. Docker is not installed in the current host, so the full container build cannot be verified here. Run it after review on a Docker-enabled machine:

~~~
docker build -t aolms:release server
docker run --rm -e PORT=8080 -p 8080:8080 --env-file <secure-nonproduction-env-file> aolms:release
~~~

Do not use an AOLMS environment file for this smoke test.

## Infrastructure definition

The .railway/railway.ts definition describes four resources: a private PostgreSQL service, web, worker and scheduler. The database uses the SSL-enabled PostgreSQL 17 image because the IaC default helper selects major 18; check the selected 17 minor version in the plan and verify it before migration. All app services build from the same server/ Dockerfile and receive private Postgres host/port/database references. Runtime credentials use a separate aolms_app database role, not Railway's database owner. Only web runs php artisan migrate --force as a reviewed pre-deploy step, bounded by a 300-second timeout; a failure blocks the release. The worker runs queue:work. The scheduler is a dedicated persistent service running schedule:work, which checks the Laravel schedule every minute. Railway Cron has a five-minute minimum interval and cannot drive this application minute-level scheduler.

The web healthcheck is /up. Railway healthchecks gate deployment activation and are not continuous monitoring. Configure external uptime/database alerts after deployment. Railway IaC is preferred over railway.json or railway.toml for new services; those older configuration files are deprecated.

Before running railway config plan, install the SDK in .railway/, authenticate only after owner approval, and confirm the selected project/environment and all proposed resources. Do not run railway config apply until separately approved. The private GitHub target must exist and the source must be visible to Railway.

The existing untracked server/railway.json selects the legacy Railpack builder. Keep the original file untouched, but omit it from the reviewed release copy so it cannot conflict with the Dockerfile and this IaC definition.

## Shared production variables

The IaC file reads these shared Railway variables without storing values in Git:

- APP_URL: the final HTTPS Railway or approved custom domain.
- APP_KEY: a unique key for this cloud environment; do not reuse local AOLMS keys or a historical example key.
- APP_TIMEZONE: Asia/Kabul for the scheduled business summary.
- AOLMS_APP_DB_PASSWORD: the password of the dedicated aolms_app PostgreSQL login.

Set those values in Railway's variable manager. Generate APP_KEY locally with php artisan key:generate --show, then enter it directly into the Railway secret variable field. Never paste it into chat, source, a command argument that appears in shell history, or logs.

## Cloud database role and initialization

Provision a new Railway PostgreSQL database. Confirm its major version is PostgreSQL 17 before applying the schema because the regression baseline targets PostgreSQL 17. Keep it private to the Railway project. Use the platform's initial database owner only for one-time role setup, then run the application as aolms_app.

Create a non-superuser LOGIN role named aolms_app using the database UI's secure password fields. Grant that role ownership of the new application's database and public schema, or equivalent least-privilege DDL rights required by reviewed migrations. Set Railway's shared AOLMS_APP_DB_PASSWORD and the service variables shown in railway.env.example. Do not put the generated role password in IaC.

Initialization sequence after deployment approval:

1. Create the new cloud database and the aolms_app role; verify version, database, role and private connection.
2. Configure APP_URL, APP_KEY, APP_TIMEZONE and DB password in Railway shared variables.
3. Review the IaC plan. Confirm it proposes only the named new database and three application services.
4. Apply only after approval. The web pre-deploy step runs additive Laravel migrations.
5. Run RolePermissionSeeder and ReferenceDataSeeder once through Railway's service shell.
6. Register the intended administrator through the website using a securely chosen password. From the service shell, grant the role with the existing command: php artisan sarafi:make-admin <registered-email>.
7. Verify login, admin permissions, dashboard, and routes.
8. If fictional Atlantic demo data is approved for the cloud demonstration, run php artisan db:seed --class=DemoDataSeeder --force explicitly. The seeder requires an administrator or manager, marks its import, posts through business services, and is idempotent. Production seeding never runs it automatically.

## Storage, recovery and controlled releases

The current AOLMS workflows store sessions, cache, queue state and business records in PostgreSQL; reports are streamed and Vite assets are baked into the image. No persistent local upload store is required by the verified workflows. Container-local storage is ephemeral. If file uploads are enabled, configure durable shared object storage before scaling web and worker services; a service-local volume is only suitable when the consuming process is the same single service.

Before each release, take and verify a database backup, review pending additive migrations, and set a bounded pre-deploy timeout. Railway pre-deploy commands run separately from the app container, so they must not depend on local filesystem writes. Monitor migration result before sending traffic. Keep a separate encrypted backup and rehearse restore procedures. Enable platform backups and point-in-time recovery where available.

## Release gates still open

- Full PostgreSQL regression with the authorized isolated database owner.
- Actual browser PDF and XLSX downloads and file inspection.
- Multi-page pagination, search, filtering and both sort directions using fictional staging records.
- Docker image build and HTTP smoke test on a Docker-enabled host.
- Railway IaC plan review after GitHub private repository creation; do not apply it without approval.