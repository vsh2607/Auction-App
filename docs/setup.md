# Running Auction App locally

## Laravel API

Create an empty MySQL database. From the repository root, install the locked dependencies and create a local environment file.

```powershell
cd backend
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Set `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD` in `backend/.env`. Set `APP_URL` to the address the client will use. Then run the following commands in `backend/`.

```powershell
php artisan migrate
php artisan db:seed --class=ProductUnitsSeeder
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8000
```

The product unit seeder supplies the units available when creating an auction. Register a user through the app.

## Flutter client

Open a second terminal at the repository root. Start an Android emulator and run these commands.

```powershell
cd mobile
flutter pub get
flutter run
```

The Android emulator uses `http://10.0.2.2:8000` to reach Laravel on the host. For another device, pass a reachable API origin without a trailing slash. The client appends `/api` and `/storage/product_images` to that origin.

```powershell
flutter run --dart-define=API_BASE_URL=https://auction.example.com
```

## Real-time updates

Set `BROADCAST_DRIVER=pusher` and `PUSHER_APP_ID`, `PUSHER_APP_KEY`, `PUSHER_APP_SECRET` and `PUSHER_APP_CLUSTER` in `backend/.env`. For local development, use `QUEUE_CONNECTION=sync` to send broadcasts immediately. Restart Laravel after editing the environment.

Pass the public key and matching cluster to Flutter. Keep the secret on the server.

```powershell
flutter run --dart-define=PUSHER_APP_KEY=your-public-key --dart-define=PUSHER_APP_CLUSTER=ap1
```
