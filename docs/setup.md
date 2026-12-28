# Running Auction App locally

These instructions use PowerShell and an Android emulator. Run the commands from the repository root unless a step names a different directory. For a quick tour of the screens, see [Using Auction App](usage.md).

## Prerequisites

- PHP 8.3 with the standard Laravel extensions, including PDO MySQL, mbstring, OpenSSL and XML.
- Composer 2 and a running MySQL server. Use a database account with permission to create tables and write data.
- Flutter 3.19.6, Android Studio, the Android SDK and an Android emulator with a camera. A physical Android device also works with a reachable API address.
- A Pusher Channels app for live refreshes and deadline alerts.

Check the active versions before installing dependencies.

```powershell
php -v
composer --version
flutter --version
flutter doctor
```

The Composer lockfile contains packages that reject PHP 8.4. Flutter 3.19.6 supplies the `intl` version required by the mobile client. If you have several versions installed, select these versions in your terminal before continuing.

## Install Laravel

For a fresh checkout, run these commands once. Keep your existing `.env` and application key if you already configured this instance.

```powershell
cd backend
composer install
Copy-Item .env.example .env
php artisan key:generate
```

## Prepare the database

Create an empty database in MySQL using a database administration tool or the MySQL client.

```sql
CREATE DATABASE auction_app CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Edit the matching lines in `backend/.env`. Replace the database credentials with your local values. Keep the generated `APP_KEY`.

```dotenv
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=auction_app
DB_USERNAME=your_mysql_username
DB_PASSWORD=your_mysql_password
BROADCAST_DRIVER=log
QUEUE_CONNECTION=sync
```

From `backend/`, create the tables, populate the unit selector and link public storage.

```powershell
php artisan migrate
php artisan db:seed --class=ProductUnitsSeeder
php artisan storage:link
```

Run the unit seeder once per fresh database. It inserts `kg`, `g`, `m`, `buah`, `ton` and `kuintal`. The full database seeder also creates sample users. Using the unit seeder alone lets you register your own accounts.

Uploaded photos live in `storage/app/public/product_images` and are served through `public/storage`. On Windows, if the link fails, enable Developer Mode or run the link command in a terminal with permission to create symbolic links.

## Start the API and scheduler

Keep two terminals running. In the first, from `backend/`, start the API.

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

In a second terminal at the repository root, start the scheduler.

```powershell
cd backend
php artisan schedule:work
```

The scheduler checks deadlines every second and changes expired listings from active to finished. The API can serve requests while the scheduler is stopped, but expired listings will stay active until it runs again.

Check the public unit endpoint from a third terminal. Expect six entries in `data`.

```powershell
(Invoke-RestMethod http://127.0.0.1:8000/api/get-product-unit).data
```

## Run the Flutter client

Start an Android emulator. From the repository root, run the following commands.

```powershell
cd mobile
flutter pub get
flutter devices
flutter run
```

The default API origin is `http://10.0.2.2:8000`. The Android emulator maps `10.0.2.2` to your computer’s loopback address. On a different device, supply an origin reachable from that device. Use the scheme, host and optional port, without a trailing slash or an `/api` suffix.

```powershell
flutter run --dart-define=API_BASE_URL=https://auction.example.com
```

Replace the example domain with your server. The client appends `/api` for requests and `/storage/product_images` for photos. For a physical Android device connected over USB, you can also forward the local port with Android Debug Bridge.

```powershell
adb reverse tcp:8000 tcp:8000
flutter run --dart-define=API_BASE_URL=http://127.0.0.1:8000
```

Use a full restart with the new command whenever you change a `--dart-define` value. If Android blocks plain HTTP, use an HTTPS origin or a debug-only network security configuration for the local host.

## Create an admin account

Register two different accounts in the app. Keep one as a bidder and promote the other in your local database. Replace the email below with the admin account’s address.

```sql
UPDATE users SET type = 'admin' WHERE email = 'admin@example.test';
SELECT id, email, type FROM users WHERE email = 'admin@example.test';
```

Sign out and sign back in so Flutter reads the updated role. The admin home screen has three tabs and a **+** button. Follow the [auction walkthrough](usage.md#create-an-auction-as-an-admin) to publish a product.

## Enable live updates

The default `log` broadcaster records events locally. To deliver them to the client, create a Pusher Channels app and set these values in `backend/.env` using its credentials.

```dotenv
BROADCAST_DRIVER=pusher
QUEUE_CONNECTION=sync
PUSHER_APP_ID=your_app_id
PUSHER_APP_KEY=your_public_key
PUSHER_APP_SECRET=your_server_secret
PUSHER_APP_CLUSTER=ap1
```

Use the actual cluster from Pusher. Keep the secret in the backend environment. From `backend/`, run `php artisan config:clear` and restart the API and scheduler. From `mobile/`, launch the app with the matching public key and cluster.

```powershell
flutter run --dart-define=PUSHER_APP_KEY=your_public_key --dart-define=PUSHER_APP_CLUSTER=ap1
```

If you use a custom API origin, include `--dart-define=API_BASE_URL=...` in the same command. With the synchronous queue, Laravel dispatches broadcasts during the request or scheduled task. For an asynchronous queue, run `php artisan queue:work` in another terminal.

## Troubleshooting

| Symptom | Check |
| --- | --- |
| Composer rejects the PHP version | Run `php -v` in the same terminal and select PHP 8.3. |
| Flutter cannot resolve `intl` | Confirm Flutter 3.19.6 and run `flutter pub get` from `mobile/`. |
| Login or listings fail to load | Test the unit endpoint from the device. Verify the API origin, port and HTTP or HTTPS configuration. |
| The unit list is empty | Check `product_units` in the active database and run `ProductUnitsSeeder` if it is empty. |
| Product creation fails | Take a photo, use a PNG or JPEG up to 2 MB, enter a description and use whole numbers for quantity and price. Check `backend/storage/logs/laravel.log` for the server error. |
| Photos fail to load | Verify `public/storage` points to `storage/app/public` and open the image URL directly. |
| An expired product stays active | Run `php artisan schedule:list` and check that `schedule:work` is running. Laravel uses `Asia/Jakarta` and the client reads the deadline in device-local time. |
| Prices only change after reopening a screen | Check the Pusher key, cluster and broadcaster on both sides. Restart the processes after changing configuration. |
| A bid is rejected | Refresh the current price. The server requires more than the current price plus Rp1,000. |
| An admin still sees the bidder screen | Confirm `users.type` is `admin`, then sign out and back in. |

For route inspection, run `php artisan route:list --path=api` in `backend/`. See the [API reference](api.md) for request formats and response examples.
