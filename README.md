# Auction App

Auction App is a timed auction app for Indonesian-speaking bidders and administrators. An administrator lists a product with a photo, a starting price in rupiah and a closing time. Bidders can follow the countdown, raise the price and revisit products they bid on. When the auction ends, the administrator can review the highest offer from each bidder and contact a bidder on WhatsApp.

The Flutter app displays **SiLahap** on the home screen. Laravel handles accounts, product photos, bids and auction deadlines. Pusher Channels delivers live updates while the app is connected.

## Download and install on Android

[Download SiLahap v0.0.2 for Android](https://github.com/vsh2607/Auction-App/releases/download/v0.0.2/SiLahap-v0.0.2.apk) · 22.3 MB

This preview fixes an Android startup crash. If you have v0.0.1 installed, open the new APK and choose **Update** when prompted. The launcher name is now **SiLahap**.

This preview uses a debug signature for testing. Sign in to GitHub with an account that has access to this private repository.

1. Open the download link on your Android phone. You can also open the [v0.0.2 release](https://github.com/vsh2607/Auction-App/releases/tag/v0.0.2) and select **SiLahap-v0.0.2.apk** under **Assets**.
2. Open the downloaded APK from the browser notification or your **Downloads** folder.
3. If Android asks for permission, tap **Settings** and enable **Allow from this source** for the browser or file manager that opened the APK. Go back to the installer. You can turn this permission off after installation. [Android installation help](https://support.google.com/android/answer/9457058?hl=en)
4. Tap **Install**, then **Open**. On the login screen, tap **Register** to create a test account. Follow the [user guide](docs/usage.md) to sign in and place a bid.

The APK connects to a temporary demo server through ngrok. Sign-in, listings and bidding require the host computer, Laravel and the tunnel to be online. Use test data only. If the tunnel address changes, you’ll need an updated APK.

## Start here

| Goal | Guide |
| --- | --- |
| Register, bid or manage an auction | [Using Auction App](docs/usage.md) |
| Run the API and Flutter app locally | [Local setup and troubleshooting](docs/setup.md) |
| Integrate a client or test the endpoints | [API reference](docs/api.md) |

## Try an auction

1. Follow the [setup guide](docs/setup.md) to start Laravel, the scheduler and the Flutter app. Register two accounts and give one the admin role.
2. Sign in as the admin. Tap **+**, take a photo, and list 5 kg of coffee at **Rp50,000** with a deadline a few minutes ahead.
3. Sign in as the bidder. Open **Berjalan** (active auctions) and select the coffee. Tap **+** twice to reach **Rp52,000**, then tap **Beli Sekarang** to submit the bid.
4. Check **Tawaran Saya** (my bids). After the deadline, sign in as the admin and open **Selesai** (finished auctions). The **Penawar** list shows the highest offer from each bidder, ordered from highest to lowest.

**Bid rule.** Each tap raises the offer by Rp1,000. The server requires an offer **greater than** the current price plus Rp1,000. At Rp50,000, it rejects Rp51,000 and accepts Rp52,000 if the price has stayed the same.

**Auction close.** The scheduler marks the listing as finished. The app records bids and supports WhatsApp follow-up. Payment, delivery and settlement happen outside the app.

## Project layout

| Path | Purpose |
| --- | --- |
| [backend/](backend/) | Laravel 10 REST API, Sanctum tokens, database migrations and tests |
| [backend/routes/api.php](backend/routes/api.php) | Public and authenticated API endpoints |
| [backend/app/Console/Kernel.php](backend/app/Console/Kernel.php) | Deadline checks and auction closure |
| [backend/app/Events/](backend/app/Events/) | Pusher broadcasts for listings, bids, registrations and deadlines |
| [mobile/](mobile/) | Flutter client, platform projects, images and widget tests |
| [mobile/lib/presentations/](mobile/lib/presentations/) | Login, registration, bidder and admin screens |
| [mobile/lib/blocs/](mobile/lib/blocs/) | Authentication, product, bidding and startup state |
| [mobile/lib/service/api_config.dart](mobile/lib/service/api_config.dart) | HTTP requests and image URLs |
| [docs/](docs/) | User guide, setup instructions and API reference |

## Development and checks

Use **PHP 8.3**, **Composer 2**, **MySQL** and **Flutter 3.19.6**. The dependency lockfiles target these versions. See [local setup](docs/setup.md) for the database, Android emulator and Pusher configuration.

Run these commands from the project root after installing dependencies.

```powershell
cd backend
php artisan test
cd ../mobile
flutter analyze --no-fatal-infos --no-fatal-warnings
flutter test
```

The [backend workflow](.github/workflows/backend.yml) runs Laravel tests with SQLite. The [mobile workflow](.github/workflows/mobile.yml) runs static analysis and Flutter tests. Analysis errors fail the job. Warnings and informational findings appear in the log. Both workflows run on pushes and pull requests that touch the corresponding project or workflow file. You can also start either one from [GitHub Actions](https://github.com/vsh2607/Auction-App/actions).

## Deployment scope

Use a private development environment with test accounts. The API authenticates requests with Sanctum, but it currently relies on the client to select the admin screens and supply the bidder ID. Before accepting real bids, enforce role permissions, bidder identity, deadlines and atomic price updates on the server. See [API behavior and limitations](docs/api.md#behavior-and-limitations).
