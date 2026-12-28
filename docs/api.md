# Auction App API

The Laravel API uses the `/api` prefix. The examples use a local server at `http://127.0.0.1:8000`. See [setup](setup.md) to start it and [routes/api.php](../backend/routes/api.php) for the route definitions.

## Requests and responses

Send `Accept: application/json` on every request. For protected routes, add `Authorization: Bearer <token>` using the Sanctum token returned by registration or login. Send JSON or form fields for account and bid requests. Use multipart form data for images.

A typical successful response has three fields.

```json
{
  "data": {
    "product_id": 1,
    "user_id": 2,
    "bidding_amount": 52000
  },
  "success": true,
  "message": "Tawaran telah ditambahkan"
}
```

Check `data` before treating a bid as accepted. An offer that fails the price rule returns HTTP 200 with `success: true`, `data: null` and a message containing the threshold. A missing or invalid token gives HTTP 401. Validation failures normally return HTTP 422 with a `message` and field-level `errors`. A missing product or user can return HTTP 200 with `data: null`.

## Accounts

| Method and path | Access | Request and result |
| --- | --- | --- |
| `POST /api/auth/register` | Public | Send `name`, `email`, `no_telp`, `password` and `password_confirmation`. Returns `data.user` and `data.token`. |
| `POST /api/auth/login` | Public | Send `email` and `password`. Returns the user and a new token. |
| `POST /api/auth/login-token` | Bearer | Checks the token and returns the current user in `data`. |
| `GET /api/auth/logout` | Bearer | Revokes the current token and returns `data: null`. |

Registration requires a unique email and a matching password of at least six characters. New accounts default to `user`. Sign in after registration to read the stored role.

### PowerShell example

Run this once against a fresh local database. Use a unique example email if you repeat it.

```powershell
$api = 'http://127.0.0.1:8000/api'
$headers = @{ Accept = 'application/json' }
$account = @{
    name = 'Demo Bidder'
    email = 'bidder@example.test'
    no_telp = '081234567890'
    password = 'local-demo-only'
    password_confirmation = 'local-demo-only'
}
$registration = Invoke-RestMethod -Method Post -Uri "$api/auth/register" -Headers $headers -Body $account
$headers.Authorization = "Bearer $($registration.data.token)"
$me = (Invoke-RestMethod -Method Post -Uri "$api/auth/login-token" -Headers $headers).data
$me.id
```

## Products

| Method and path | Access | Result |
| --- | --- | --- |
| `GET /api/get-product-unit` | Public | Units ordered by `unit_name`. |
| `POST /api/product/add-product` | Bearer | Creates an active listing and returns the product. |
| `GET /api/product/get-products/{status}` | Bearer | Newest listings first. Use `1` for active or `0` for finished. |
| `GET /api/product/get-product/{productId}` | Bearer | The product with the requested ID. |

The product creation form uses these fields.

| Field | Value |
| --- | --- |
| `product_name` | Product name |
| `product_size` | Whole-number quantity |
| `product_unit` | Unit name, such as `kg` |
| `product_description` | Required description |
| `product_initial_price` | Starting price in whole rupiah |
| `product_ddl` | Local deadline in `YYYY-MM-DD HH:mm:ss` format. Use Jakarta time. |
| `product_img_path` | PNG, JPG or JPEG file up to 2 MB. Include it for mobile compatibility. |

The server sets `product_current_price` to the starting price and `product_status` to `1`. It returns an image filename in `product_img_path`. Fetch the image from `/storage/product_images/{filename}` on the same host.

### Create a test listing

Use a separate admin session. Replace the sample email and password with the credentials of the local admin you created in [setup](setup.md#create-an-admin-account). Run the example from the repository root in the same PowerShell session as the registration example.

```powershell
$admin = Invoke-RestMethod -Method Post -Uri "$api/auth/login" -Headers @{ Accept = 'application/json' } -Body @{
    email = 'admin@example.test'
    password = 'your-local-password'
}
$adminToken = $admin.data.token
$deadline = [DateTime]::UtcNow.AddHours(7).AddMinutes(30).ToString('yyyy-MM-dd HH:mm:ss')
$listing = curl.exe -sS "$api/product/add-product" `
    -H "Authorization: Bearer $adminToken" -H "Accept: application/json" `
    -F "product_name=Coffee" -F "product_size=5" -F "product_unit=kg" `
    -F "product_description=Five kilograms of roasted beans" `
    -F "product_initial_price=50000" -F "product_ddl=$deadline" `
    -F "product_img_path=@mobile/images/silahap_logo.png" | ConvertFrom-Json
$productId = $listing.data.id
```

## Bids

| Method and path | Access | Request and result |
| --- | --- | --- |
| `POST /api/bidding/add-bidding` | Bearer | Send `user_id`, `product_id` and numeric `bidding_amount`. An accepted bid updates the current price. |
| `GET /api/bidding/get-bidders-by-productid/{productId}` | Bearer | One row per bidder with the associated user and `max_bidding_amount`, highest first. |
| `GET /api/bidding/get-bidders-id-by-product-id/{productId}` | Bearer | Distinct bidder IDs for the product. |

The server checks whether the integer offer is strictly greater than the current price plus 1,000. For the Rp50,000 listing above, submit Rp52,000 using the bidder token.

```powershell
$bid = @{ user_id = $me.id; product_id = $productId; bidding_amount = 52000 }
Invoke-RestMethod -Method Post -Uri "$api/bidding/add-bidding" -Headers $headers -Body $bid
(Invoke-RestMethod -Uri "$api/bidding/get-bidders-by-productid/$productId" -Headers $headers).data
(Invoke-RestMethod -Uri "$api/user/get-user-bid-products" -Headers $headers).data
```

## Users

| Method and path | Access | Result |
| --- | --- | --- |
| `GET /api/user/get-user-profile` | Bearer | Current user. |
| `GET /api/user/get-user-by-id/{userId}` | Bearer | User with the specified ID. |
| `GET /api/user/get-all-users` | Bearer | Accounts of type `user`, ordered by name. |
| `GET /api/user/get-user-bid-products` | Bearer | Products the current user has bid on, with `max_bid_amount` and the related `product`. |

## Events and deadlines

The Laravel scheduler checks active listings every second. It broadcasts `times-up` for affected bidders, marks the listings finished and broadcasts `product-added` to refresh product lists.

| Public Pusher channel | Trigger and client behavior |
| --- | --- |
| `user-added` | Registration refreshes the admin user list. |
| `product-added` | Listing creation, a successful bid or auction closure refreshes product lists. |
| `bidding-added` | An accepted offer refreshes the product detail screens. |
| `user-bid-added` | An accepted offer also emits this event. The mobile bid history loads when opened. |
| `times-up` | The payload contains affected bidder IDs in `data`. The product list checks the signed-in ID before showing a local notification. |

The public `GET /api/get-test` route is a diagnostic endpoint. It finds bidders on expired, finished products and dispatches another `times-up` event. Avoid using it for routine health checks. Use the unit endpoint instead.

## Behavior and limitations

- **Access.** Sanctum authenticates protected routes. The current API does not enforce an admin role for listing creation or access to user information. User responses can contain contact details.
- **Bid identity.** The API validates that the submitted `user_id` exists. It does not compare that ID with the authenticated account. Always send the ID of the signed-in bidder.
- **Deadlines and concurrency.** The mobile client checks the deadline. The bid endpoint checks price but does not enforce the product status or deadline. Bid creation and price updates are separate writes, so simultaneous requests can race.
- **Sessions.** Mobile logout clears the saved session. Call the logout endpoint to revoke the API token. The current Sanctum configuration has no automatic expiration.
- **Privacy.** The broadcast channels are public. Keep test accounts and test data in an isolated environment, and review the event payloads and user endpoints before deployment.
