# Auction App

Auction App combines a Laravel 10 API in `backend/` with a Flutter client in `mobile/`. Users can register, browse auctions and bid. Admins can list products and review bidders.

## Local setup

Use PHP 8.3, Composer 2, MySQL and Flutter 3.19.6. The [setup guide](docs/setup.md) covers database configuration, the API address and real-time updates.

## Tests

Run each command from the corresponding project directory after installing dependencies.

| Directory | Commands |
| --- | --- |
| `backend/` | `php artisan test` |
| `mobile/` | `flutter analyze --no-fatal-infos --no-fatal-warnings` and `flutter test` |

GitHub Actions runs the relevant checks on pushes and pull requests that change a project or its workflow. Both workflows support manual runs.
