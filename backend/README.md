# Riad Atlas local API

PHP 8.1+ JSON REST API using PDO and MySQL 8+. This is a local academic demo with fictional rooms, rates, demo accounts, and a sample reservation. It is not a real hotel booking service.

## Windows setup with WampServer

1. Install/start WampServer with MySQL 8+ and PHP 8.1+; enable `pdo_mysql` and `mbstring`.
2. From PowerShell at the project root, create the local database and API user:

   ```powershell
   Get-Content -Raw backend/database/create_database.sql | & 'C:\wamp64\bin\mysql\mysql9.1.0\bin\mysql.exe' -u root -p
   ```

   Adjust the versioned MySQL folder if yours differs. The SQL contains a placeholder local password; change it in both that SQL file and `backend/.env` if you choose another value.
3. Copy `backend/.env.example` to `backend/.env`. Keep `.env` untracked.
4. Import schema:

   ```powershell
   Get-Content -Raw backend/database/migrations/001_initial_schema.sql | & 'C:\wamp64\bin\mysql\mysql9.1.0\bin\mysql.exe' -u root -p riad_atlas
   ```

5. Seed fictional demonstration data: `php backend/bin/seed_demo.php`.
6. Start the API from the project root: `php -S 127.0.0.1:8080 -t backend/public backend/public/index.php`. For a physical device, bind to `0.0.0.0` and allow private-network access only.
7. Start Flutter using the matching local URL below.

Reset: drop the local `riad_atlas` database, then repeat steps 2–5. This removes local data.

## Demo accounts and data

- Customer: `amina@riad-atlas.local` / `AtlasGuest2026!`
- Customer: `youssef@riad-atlas.local` / `AtlasGuest2026!`
- Administrator: `admin@riad-atlas.local` / `AtlasAdmin2026!`

The seed script recreates the demo passwords. They are predictable by design and must stay local. Room descriptions and amenities are based on the supplied project; capacities and MAD nightly rates are fictional academic demo values.

## Flutter API URL

Run Flutter with `--dart-define=API_BASE_URL=...`:

- Android emulator: `http://10.0.2.2:8080`
- iOS simulator: `http://127.0.0.1:8080`
- Desktop on same computer: `http://127.0.0.1:8080`
- Physical device on the same trusted LAN: `http://<computer-lan-ip>:8080`

Do not expose the local server to the public internet. Windows Firewall may ask for private-network access for local device testing.

## API

Responses use `{ "data": ... }` or `{ "error": { "code": ..., "message": ... } }`. Authenticated calls use `Authorization: Bearer <token>`. Checkout dates are exclusive; prices and totals are calculated on the server.

| Method | Path | Access | Purpose |
| --- | --- | --- | --- |
| GET | `/api/health` | Public | Service health |
| POST | `/api/auth/register` | Public | Register `{name,email,phone,password}` |
| POST | `/api/auth/login` | Public | Login `{email,password}` |
| POST | `/api/auth/logout` | Authenticated | Revoke current token |
| GET | `/api/me` | Authenticated | Current account |
| GET | `/api/rooms` | Public | Active rooms; optional `check_in`, `check_out`, `guests` |
| GET | `/api/rooms/{id}` | Public | Room, image and amenity details |
| GET | `/api/availability?room_id=ID&check_in=YYYY-MM-DD&check_out=YYYY-MM-DD` | Public | Availability count |
| POST | `/api/reservations` | Customer | Create with room, dates, guests and guest contact |
| GET | `/api/reservations` | Customer | Own reservation history |
| GET | `/api/reservations/{id}` | Customer | Own reservation detail |
| POST | `/api/reservations/{id}/cancel` | Customer | Cancel own pending/confirmed reservation |
| GET | `/api/admin/rooms` | Admin | List active and inactive rooms |
| POST/PATCH | `/api/admin/rooms[/{id}]` | Admin | Create/update room, inventory and server price |
| POST | `/api/admin/rooms/{id}/images` | Admin | Replace HTTPS image list |
| POST | `/api/admin/rooms/{id}/amenities` | Admin | Replace amenities |
| GET | `/api/admin/reservations` | Admin | Latest reservations |
| PATCH | `/api/admin/reservations/{id}/status` | Admin | Update status |
| GET/PATCH | `/api/admin/users[/{id}]` | Admin | List/deactivate customer accounts |

Reservation creation locks the room row in a transaction and checks overlapping active reservations before saving. This serializes competing requests and protects inventory counts. The server creates a unique reference and ignores client-supplied price/total.

## Verification

Run backend syntax checks and standalone date tests:

```powershell
Get-ChildItem backend -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName }
php backend/tests/date_validation_test.php
```

`php backend/tests/integration.php` exercises database, auth, booking overlap, cancellation, and access control after schema setup. Flutter checks are `flutter pub get`, `flutter analyze`, and `flutter test`.

This project is local-only; it has no production deployment instructions or real business integration.
