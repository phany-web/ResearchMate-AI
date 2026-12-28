# Local installation (Windows 11 / PowerShell)

Use Docker Desktop in Linux containers/WSL 2 mode. Open PowerShell in the repository root on a branch containing `compose.yaml`. These steps start a local development stack, not production. No model provider or paid key is required; do not put real sensitive documents into an unverified development system.

## Configuration

```powershell
docker version
docker compose version
.\scripts\New-ComposeEnvironment.ps1
docker compose --env-file .env.compose config --quiet
```

The script generates random app key, database password, Redis password and internal AI token without printing them or overwriting an existing file. Never commit/share `.env.compose`; retain it securely with your development data. Changing it will not automatically rotate existing persistent database credentials. If local port 8080 is occupied, change WEB_PORT in your local configuration.

## Build, migrate, start

```powershell
docker compose --env-file .env.compose build
docker compose --env-file .env.compose up -d --wait db redis ai
docker compose --env-file .env.compose run --rm --no-deps web php artisan migrate --force --no-interaction
docker compose --env-file .env.compose up -d --wait web
docker compose --env-file .env.compose ps
docker compose --env-file .env.compose exec -T web php artisan researchmate:infra-ready
```

Stop on any unsuccessful command. Open http://127.0.0.1:8080/ (or your selected WEB_PORT). The only published port is the web application bound to loopback. The internal FastAPI service is not a browser API. Use a synthetic test account for local development; verification email is sent to the local Laravel log mailer rather than to an external mailbox. Keep these local logs private. No model processing is included.

```powershell
docker compose --env-file .env.compose exec -T -e APP_ENV=testing -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e CACHE_STORE=array -e SESSION_DRIVER=array -e QUEUE_CONNECTION=sync web php artisan test
```

Run tests only with isolated test configuration as above, not against your persisted research database. On code changes rebuild the relevant images. See [Docker Compose startup documentation](https://docs.docker.com/compose/how-tos/startup-order/) and [pgvector](https://github.com/pgvector/pgvector). The extension initialization runs on first database creation; existing volumes without vector need a controlled administrative extension installation, not volume deletion.

## Stop without losing data

```powershell
docker compose --env-file .env.compose down
```

Do not add `--volumes` or `-v`: that can erase the database, Redis, and private PDFs. Persistent volumes are not backups. Before storing important data, implement consistent database/private volume backups, retain config separately, and test restore. The development server and privileges are not a production deployment.

## Acceptance

- Clean build, migrations, pgvector operation, authenticated Redis and AI, web HTTP smoke, and synthetic tests must be evidenced by Linux CI.
- Actual Windows 11/WSL 2 startup, browser login and multipart upload/download E2E, external font/artwork removal for offline use, and backup restore are separate release gates.
