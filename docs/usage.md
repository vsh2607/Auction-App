# Using Auction App

The home screen says **SiLaHap**. The app uses Indonesian labels, rupiah prices and timed listings. This guide uses the labels you’ll see on screen.

## Register and sign in

1. On the **Login** screen, tap **Register**.
2. Enter your full name (**Nama Lengkap**), mobile number (**Nomor Hp**) and email address. Use a unique email. For WhatsApp contact, enter an Indonesian number starting with `0`, such as `081234567890`. The app replaces the first digit with `+62` when opening WhatsApp.
3. Enter a password of at least six characters and repeat it under **Konfirmasi Password**. Tap **Daftar**.
4. Back on **Login**, enter your email and password and tap **Masuk**.

New accounts are bidders. An administrator sets the admin role in the database using the [setup guide](setup.md#create-an-admin-account). Sign out and back in after a role change.

The app saves your session on the device. To switch accounts, use the logout icon on the home screen and confirm **Keluar**. The app clears local credentials. The [logout API](api.md#accounts) separately revokes the current token.

## Bid on a product

1. Open **Berjalan** and tap a product. The detail screen shows the photo, description, **Harga Awal** (starting price), **Harga Sekarang** (current price) and **Sisa Waktu** (time left).
2. Use **+** and **−** to adjust your offer in Rp1,000 steps. The offer starts at the current price. With live updates enabled, another bid can refresh the price and reset your selection.
3. Check the amount and tap **Beli Sekarang**. This submits a bid. The app shows a confirmation or a rejection message.
4. Open **Tawaran Saya** to revisit products you bid on. The card shows the product’s current price, which can be higher than your own offer.

### Example

| Current price | Your offer | Result |
| --- | --- | --- |
| Rp50,000 | Rp51,000 | Rejected because the offer equals the threshold |
| Rp50,000 | Rp52,000 | Accepted and becomes the new current price |
| Rp52,000 | Rp54,000 | Accepted if the auction is still open and the price has stayed at Rp52,000 |

If the server rejects your offer, reopen the listing to check the latest price. The app blocks bids after the displayed deadline. With Pusher connected and notifications permitted, the product list can show an Android alert when an auction you bid on ends. The alert tells you to check the result. It does not confirm a win.

## Create an auction as an admin

1. Sign in as an admin and tap **+** to open **Tambah Produk Lelang**.
2. Tap the camera icon and take a product photo. The mobile app requires one. The API accepts PNG and JPEG images up to 2 MB.
3. Fill in the listing. For a first test, try these values.

   | Field | Example |
   | --- | --- |
   | **Nama Produk** | Coffee beans |
   | **Ukuran Produk** | 5 |
   | **Satuan** | kg |
   | **Deskripsi Produk** | Five kilograms of roasted beans |
   | **Harga Awal Produk** | 50000 |
   | **Batas Waktu Lelang** | A date and time a few minutes in the future |

   Use whole numbers for the size and starting price. Fill in the description even though the form says **Opsional**. The API requires it. The client interprets the deadline in the device’s local time and Laravel uses Jakarta time. Use the same time zone on both during testing.

4. Tap **Tambah Produk**. The product appears in **Berjalan** at its starting price. If **Satuan** is empty, check the [unit seeder](setup.md#prepare-the-database).

## Review bidders and close an auction

- **Berjalan** lists active products. Tap one to review the current price and the **Penawar** list. Each bidder appears once with their highest offer. The largest offer appears first.
- **Selesai** lists products closed by the Laravel scheduler. If a product stays active after its deadline, check the [scheduler](setup.md#start-the-api-and-scheduler).
- **Daftar User** lists bidder names, emails and phone numbers.
- Tap the WhatsApp icon next to a bidder to open a conversation. Confirm the recipient and arrange payment and delivery separately. If the list says **Belum ada penawar**, nobody has bid on the product.

The app does not create a separate winner record. Use the highest offer in the finished listing to identify the leading bidder.
