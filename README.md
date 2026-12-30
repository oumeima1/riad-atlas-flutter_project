# Riad Atlas · school project

Local-only academic demonstration of a fictional Moroccan riad booking app. It uses Flutter, a PHP JSON API, and MySQL. All included room data, prices, accounts, and reservations are fictional; no real hotel booking is created.

## Run locally on Windows

1. Start WampServer with MySQL 8+ and PHP 8.1+ (`pdo_mysql` and `mbstring` enabled).
2. Follow [backend/database and API setup](backend/README.md): create the local DB, copy the env example, import the schema, and run the demo seeder.
3. Start the PHP API from the project root: `php -S 127.0.0.1:8080 -t backend/public backend/public/index.php`. For a physical device on your trusted LAN, bind to `0.0.0.0` and allow private-network access only.
4. Android and iOS runner projects are included. On Windows, run the Android target with an emulator or device; building iOS requires macOS and Xcode. Install Flutter dependencies and start an Android emulator target:

   ```powershell
   flutter pub get
   flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8080
   ```

Use `http://127.0.0.1:8080` for desktop/iOS simulator, `http://10.0.2.2:8080` for Android emulator, and the computer LAN IP for a physical device on the same network. Do not expose the local server to the public internet.

## Demo login

- Customer: `amina@riad-atlas.local` / `AtlasGuest2026!`
- Admin API account: `admin@riad-atlas.local` / `AtlasAdmin2026!`

## Architecture

- `lib/screens`: room search, account, reservation calendar, reservation history.
- `lib/data`: HTTP client, secure auth persistence, room service, reservation repository.
- `lib/models`: API models and date/capacity rules.
- `backend/src/Routes`, `Controllers`, `Middleware`, `Services`, `Config`, `Api`: separated REST API layers.
- `backend/database/migrations`: MySQL schema; `backend/bin/seed_demo.php` creates fictional demo records.

Reservation totals and availability are calculated by the server. Booking creation uses a transaction and locks the room row to prevent overlapping inventory bookings. Cancellation and reservation history are stored in MySQL.

## Tests

```powershell
php backend/tests/date_validation_test.php
php backend/tests/integration.php
flutter analyze
flutter test
```

The integration test requires the local schema and seed data. GitHub Actions runs Flutter checks and backend tests with a temporary MySQL 8 service.

## Screenshots

Screenshots are not included yet. Add emulator captures here after launching the app against the local API.

## Project structure

```text
lib/                 Flutter UI, API services and models
android/             Android runner
ios/                 iOS runner (build on macOS)
backend/public/      PHP API entry point
backend/src/         Controllers, routes, middleware and services
backend/database/    Schema, database creation and migration
backend/bin/         Admin/demo seed commands
backend/tests/       Date and database integration tests
.github/workflows/   GitHub Actions checks
test/                Flutter unit tests
```

## Backend docs

See [backend README](backend/README.md) for SQL setup, API contract, local network addresses, demo credentials, and reset steps. This repository does not contain production hosting configuration.
