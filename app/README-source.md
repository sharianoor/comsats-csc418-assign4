# Sharia Student Management System

**Student:** Sharia Noor · **Registration:** FA23-BDS-036  
**COMSATS University Islamabad** · CSC418 DevOps for Cloud Computing · BDS-7

A responsive student directory with validated create, read, update, delete and search operations backed by MySQL. The application identifies its author in the header and footer.

## Run locally with Docker Compose

1. Copy `.env.example` to `.env` and set two strong, distinct passwords.
2. Run `docker compose -p assignment3 up --build -d`.
3. Open `http://localhost:8081`; Compose waits for the database health check before starting the web app. Port 8081 avoids the existing local service on 8080.
4. Stop the deployment with `docker compose -p assignment3 down`. Persistent records remain in the named `mysql_data` volume. `docker compose -p assignment3 down -v` deletes that data.

Credentials are read from environment variables. Never commit `.env`.

## Architecture

Apache/PHP 8.3 application → MySQL 8.4; Compose provides the private service network, persistent database volume, health checks and startup dependency. `mysql/init.sql` defines the schema. Prepared statements, server-side validation, duplicate checks, escaped output, CSRF tokens and POST/redirect/GET are used for record mutations.

## CI/CD

`Jenkinsfile` checks out this app (the Jenkins job's SCM) and a separate Selenium test repository, builds the app and test images, starts MySQL and the app, waits for health, runs headless Chrome tests in Docker, publishes JUnit XML, then emails the latest commit author's email through Jenkins SMTP configuration. See the parent `README.md` for setup. Jenkins credentials and repository URLs must be configured before the pipeline can run.

## Submission values

The actual GitHub URLs, deployment URL and SMTP sender are pending until provisioned and verified. See `../submission-details.txt`.
