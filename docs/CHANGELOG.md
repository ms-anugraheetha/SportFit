# Changelog

## 2026-12-29 (browser rule that blocks unknown scripts, approved by the owner)

- Every page now tells the browser to run scripts only from our own files (Content-Security-Policy). If someone ever manages to put their own code into a page, the browser refuses to run it. Photos and videos may also come from the image storage, fonts from Bunny Fonts, and nothing else.
- Nothing should look or work differently. To make it possible, Alpine was replaced by its own CSP version (`@alpinejs/csp`, same version number), and code that sat inside the pages moved to `resources/js/app.js`. The script file is about 5 KB larger to download.
- **For developers:** pages can hold only simple Alpine expressions. No `onclick`, no `<script>`, no `@js()`: use a component in `app.js`, a `data-` attribute for data, and `data-confirm="Question?"` on forms. A test checks this.
- **When a payment provider is connected**, its page address goes in `PAYMENT_PAGE_HOSTS`, see `DEPLOYMENT.md`, "Browser rule". Emergency switch: `CSP_ENABLED=false`.
- Code: `App\Support\ContentSecurityPolicy`, sent by `SecurityHeaders`. Tests: `ContentSecurityPolicyTest`. Needs `npm install` and `npm run build`. No migration, no new labels.

## 2026-12-29 (second login step for staff, approved by the owner)

- Owner, Product Manager and Order Staff now type a 6-digit code from a phone app (Google Authenticator, Microsoft Authenticator or similar) after their password. Customers are not affected.
- **First time:** at their next visit to the admin panel, staff scan a QR code and get 8 backup codes, shown once. Nobody is locked out by the update: whoever logs in with a correct password sets it up on the spot.
- With only the password, staff can browse the shop but cannot open the admin panel or their own account pages.
- **Lost phone:** a backup code works instead. Without those, an Owner resets it in Admin > Staff > Edit. If the only Owner has lost both: `php artisan sportfit:reset-two-factor <email>` on the server (see `DEPLOYMENT.md`). None of these need email.
- "Second login step" at the bottom of the admin menu: new backup codes, or connect a new phone. Admin > Staff shows who has not set it up yet.
- 5 wrong codes, then a 15-minute wait. Each code works once. The key is stored encrypted with `APP_KEY`, the backup codes only as hashes.
- On your own computer you can skip it with `STAFF_TWO_FACTOR=false` in `.env`. Staging and live ignore that setting.
- Code: `TwoFactorService`, `RequireSecondStep` (covers every route behind `auth`), `TwoFactorController`, `resources/views/admin/two-factor`. Tests: `TwoFactorTest`. **Migration** (adds four empty columns, no reset) and **two new packages** (`pragmarx/google2fa`, `bacon/bacon-qr-code`): run `composer install` and `php artisan migrate`. English only, like the rest of the admin.

## 2026-12-29 (stronger login limits, approved by the owner)

- Login already stopped after 5 wrong passwords for one email from one connection. Two more limits now apply: 50 wrong passwords in 15 minutes from one connection (someone trying many accounts), and 20 in 15 minutes for one account from any connection. Correct logins are not counted.
- **Nobody can lock a customer out of their own browser:** a browser that logged in to the account before has its own count (cookie `known_browser`, one year). Resetting the password by email also ends the wait.
- Forms that ask for the current password (change password, change email, delete account) allow 10 tries a minute per person.
- Code: `App\Support\LoginLimits`, numbers in `config/sportfit.php` (`login_limits`). Tests: `LoginLimitsTest`. No migration, no rebuild. One new label in English and Arabic.

## 2026-12-29 (nightly database copy to Cloudflare, approved by the owner)

- Every night at 4 AM Kuwait time the scheduler stores the whole database as one file in a private Cloudflare R2 bucket, outside Railway. It tries again at 5 and 6 AM if the copy is not there yet. The newest 30 copies are kept.
- Off until `BACKUP_DISK` is set. Each copy is checked before and after upload. A failure is reported to Sentry and never removes older copies.
- The production image now includes `pg_dump` (PostgreSQL 19 client, works with older servers too).
- Code: `sportfit:backup-database`, `config/backup.php`, disk `r2-backups`. Tests: `BackupDatabaseTest`. Setup and restore steps: `DEPLOYMENT.md`, "Backups". No migration, no new labels.

## 2026-12-29 (cash on delivery switch, approved by the owner)

- **Admin > Settings > Payment** (Owner only): "Accept cash on delivery". On for now. Off hides cash on delivery at checkout, on product pages and in the footer. Orders already placed are not affected.
- It cannot be switched off while no payment provider is connected, because customers would have no way to pay.
- If there is ever no way to pay (the switch is off and the provider is disconnected), the cart says orders are not possible right now and links to the contact page. Settings shows a warning. Cash on delivery never comes back on its own.
- **Also fixed because of this:** the order email and the invoice always said "Cash on delivery", even for orders paid online.
- Code: `Setting::cashOnDeliveryEnabled()`, `PaymentManager::methods()`. Tests: `CashOnDeliverySwitchTest`. No migration, no rebuild. Two new labels in English and Arabic.

## 2026-12-29 (online payment safety, approved by the owner)

Online payment is still switched off, so nothing changes for customers yet.

- **Paid twice:** a second payment for the same order is written in the order history and staff are emailed once to refund it. It used to be ignored.
- **Amount and currency:** a payment is confirmed only when the provider reports the right amount and KWD. A missing value is treated like a wrong amount: not confirmed, staff are emailed.
- **Payment at the moment an order expires:** it stays "paid" (staff are asked to refund it) and can no longer be overwritten with "expired".
- **Provider's own payment number** is saved for every payment attempt, for later lookups (`payment_transactions`, type `session`).
- For the future provider's code: `GatewayEvent` has a new `currency` value that must be filled in, `GatewaySession` must return the provider's number, and `fetchStatus` finds these numbers in `$payment->sessions`.
- Code: `PaymentService`, `Payment::sessions()`, the staff email. Tests in `OnlinePaymentTest`. No migration, no rebuild, no new labels.

## 2026-12-29 (cart and stock fixes, approved by the owner)

- **Deleted items:** a deleted product or variation in someone's cart no longer breaks the cart and checkout pages. It is shown as "No longer available. Please remove it."
- **Overselling:** adding to a cart, checkout and the cart merge at login now lock the cart, so two requests at the same moment can no longer create two lines for one item. Checkout also adds up the quantity per variation.
- **Two orders from one cart:** a second tab that submits checkout at the same moment now finds the cart empty instead of placing a second order.
- **Stock on the variation form:** saving a form that was opened before an order shipped keeps the current stock. If the stock box was edited too, nothing is saved and staff see the new number.
- **Changed total:** if a price or delivery fee changes while the customer is checking out, they return to checkout with what they typed and see the new total before ordering.
- Not changed: a product import still sets stock to the number in the file.
- Code: `CartService::items()`, `CheckoutService`, `VariantController`, `TotalChangedException`, hidden fields `seen_total` and `stock_seen`. Tests in `CartTest`, `CheckoutTest`, `VariantTest`. No migration, no rebuild. One new label in English and Arabic.

## 2026-12-29 (language button hover colour, owner request)

- The language button in the shop header now turns red on hover, like the other header buttons. It used to turn white. Applies to the phone and desktop header, English and Arabic.
- The language buttons in the phone slide-out menu and on the login pages are unchanged.
- Code: new `header` tone in `<x-language-switch>`, used in `store-layout.blade.php`. Test in `LocaleTest`. No migration, no new labels, no rebuild needed.

## 2026-12-29 (error alerts through Sentry, plan approved by the owner)

- An email goes out when a page crashes, a background job (such as an order email) gives up after its last try, a product import stops, or a payment check fails. **Off until `SENTRY_LARAVEL_DSN` is set**; setup steps are in `DEPLOYMENT.md`.
- Every 5 minutes the scheduler queues a small `Heartbeat` job that the worker runs. If either stops, Sentry alerts after two missed signals.
- Wrong links, form mistakes and wrong passwords send nothing. A job that will be tried again is not reported yet. The same error is sent at most 20 times an hour.
- **Privacy:** forms, cookies, headers, IP addresses, user details and database values are switched off. Emails, phone numbers and private link codes are removed from error texts. A test makes checkout crash and checks that no customer detail is in the message.
- Code: `config/sentry.php`, `App\Support\ErrorReport`, `App\Jobs\Heartbeat`. Tests: `ErrorAlertsTest`. New package `sentry/sentry-laravel` 4.32. No migration.

## 2026-12-29 (search engine basics, plan approved by the owner)

- **Sitemap** at `/sitemap.xml`: home, shop, contact, categories with visible products, visible products and published support pages, in English and Arabic. Cached for up to an hour and refreshed after any admin save. `robots.txt` is now a route and points to it (not on staging).
- **English and Arabic linked:** public pages name their main address (canonical) and their other language (hreflang). Filtered and sorted lists point to the plain category.
- **Kept out of search:** every page except home, shop, categories, products, contact and support pages sends `X-Robots-Tag: noindex`, and so do search results. New pages are private until added to `Seo::PUBLIC_ROUTES`.
- **Product data for Google** (JSON-LD): name, photos, brand, price in KWD, stock and approved ratings. Products with several variations give a price range.
- **Link previews** for WhatsApp and social media: product photo, name and description; other pages use `public/images/share.jpg`.
- **Descriptions** for the home page, shop and categories (the category's own description when it has one).
- Fixed: the "Search engine description" in Admin > Pages was never used. Arabic support pages now use the Arabic title and text instead of the English search title.
- Code: `App\Support\Seo`, `SitemapController`. Tests: `SearchEngineTest`. No migration, no new package. Three new labels in English and Arabic.

## 2026-12-29 (branded error pages, plan approved by the owner)

- **Not found (404):** a shop page with the normal header, a search box and links to the shop and home. Wrong addresses go through a new fallback route, so the cart and login still show correctly there.
- **No access (403), too many tries (429), crash (500), maintenance (503)** and any other refused request share a simple dark page with the logo, one sentence and a way back (`<x-error-page>`). It uses no database, session or built CSS, so it still shows when one of those is what broke.
- **Language** follows the address: `/ar/...` is Arabic. Admin errors are English and lead back to the dashboard.
- **Expired forms (419)** have no error page. The visitor returns to the form with a short message and what they typed, except passwords (`<x-form-expired>` in the shop, account and admin layouts). A form posted from another website goes to the homepage instead.
- Code: `App\Support\ErrorPages`, `resources/views/errors`. Background (JSON) requests are unchanged.
- Tests: `ErrorPagesTest`. No migration, no new package. New labels in English and Arabic. `public/build` is already rebuilt.

## 2026-12-28 (Arabic footer phone number, owner request)

- The shop phone number in the footer now lines up on the right with the address and email on Arabic pages. It used to sit on the left, partly under the round support button on phones. The digits still read left to right. English is unchanged.
- One line in `store-layout.blade.php`. Test in `SupportButtonTest`. No migration, no new labels, no rebuild needed.

## 2026-12-28 (email service decided, documentation only)

- Emails go through Gmail SMTP on staging and the live site, with Railway on the Pro plan (owner's decision). `DECISIONS.md` and the email steps in `DEPLOYMENT.md` updated. No code change: the Gmail settings were already supported.

## 2026-12-28 (security review fixes, approved by the owner)

- **Login email:** changing it on the profile page now needs the current password. The box appears only when the email is edited. The old address gets a warning email in the customer's language (`EmailChangedNotification`). Same for customers and staff.
- **Staff accounts** can no longer be deleted from the profile page, so the shop always keeps an Owner. The Owner switches staff off in Admin > Staff. Customers can still delete their account.
- **Review photos:** GPS position, camera details and comments are removed on upload (`App\Support\PhotoMetadata`). The picture is not re-compressed; rotation and colour profile are kept. Photos uploaded before this change are not touched.
- **Verified Buyer badge** needs a logged-in customer with a delivered order for the product, placed from their account or with their verified email. A typed email no longer counts. Guests can still review, without the badge. Badges already given stay. The note under the email box says so.
- **Packages:** egulias/email-validator 4.0.7, league/commonmark 2.12.0, nesbot/carbon 3.17.0, nette/utils 4.1.7. `composer audit` is clean.
- Tests: `ProfileTest`, `ReviewTest`. No migration. New labels in English and Arabic.

## 2026-12-28 (simpler admin dashboard, owner request)

- The dashboard now has five blocks in this order: To do, Sales, Best sellers, Sales by category, Latest orders. On a phone it is less than half as long as before.
- To do lists only what is waiting (orders to process, ready to ship, refunds due, cash not recorded, enquiries, quote requests, reviews, stock). Each row opens the matching list. With nothing waiting it says "Nothing to do right now.".
- Sales has one set of period buttons (Today, 7 days, 30 days, 12 months), revenue, orders, average order and one revenue chart. The comparison shows only when there is an earlier figure. Order Staff see the number of orders instead of money.
- Sales by category keeps its switch between main categories, subcategories and products (approved 2026-12-21).
- Latest orders (five newest, with status) replaces Recent activity.
- Removed from the page: separate today/week/month cards, daily/weekly/monthly chart buttons, the previous-period and orders lines on the chart, the order status ring, awaiting online payment, the stock alert and "No sales in this period" product lists, the customer figures, Top buyers, Recent activity. The report classes behind them are kept, so any of them can come back.
- Fixed: every best seller was marked "(removed)" and had no link, even when the product was still on sale.
- Who sees what is unchanged. No migration. `public/build` is already rebuilt.

## 2026-12-28 (support button opens a two-tab panel, owner request)

- The round support button now dims the page and opens a dark panel with a Close button and two tabs, after the owner's reference screenshots. "Contact details" shows the shop's phone, WhatsApp and email, each tappable, and each only when it is filled in under Admin > Settings. "Send a message" has one line and a Continue button that opens the contact page. This replaces the small white menu.
- The round button shows a headset icon instead of the chat bubble (owner, 2026-12-28). It stays red. New `headset` icon in `<x-icon>`; the chat icon elsewhere is unchanged.
- With no contact details filled in, the panel opens on "Send a message".
- Built as a native `<dialog>` (`<x-support-button>`, `supportPanel` in `app.js`): keyboard focus stays inside, Escape and a tap outside close it, arrow keys switch tabs, and the page behind does not scroll.
- Admin > Settings: only the WhatsApp heading changed. New label "Continue" in English and Arabic; "How can we help?" is no longer used and was removed.
- Tests updated in `SupportButtonTest`. No migration. `public/build` is already rebuilt.

## 2026-12-28 (contact page redesigned, owner's reference)

- The contact page is now a large heading on a sand background with two fold-out sections (plus and minus buttons): "Send a message" (the form) and "Contact details" (phone, WhatsApp, email). The address is no longer on this page; it stays in the footer and on invoices. On desktop the heading is on the left and the sections on the right. Layout idea from the owner's reference; colours, font and wording are SportFit's.
- Form: the same fields and rules as before, in white boxes with the label inside. Required fields are marked with *.
- Sections start closed. The form starts open for callback, quote and product links and after a mistake. Once sent, it closes and the thank-you note shows under the heading.
- The Continue button in the support panel opens the form section (`#send-message`). `#contact-details` opens the other section.
- Admin > Settings: only the "Shop details" heading changed, to say which details appear on the contact page.
- Code: `<x-contact-section>`, `<x-contact-field>`, `contactSections` in `app.js`, `:sand="true"` on `<x-store-layout>` (sand page down to the footer). `<x-contact-details>` is replaced by the sections.
- Tests: `ContactPageTest`. No migration. `public/build` is already rebuilt.

## 2026-12-28 (support menu with two options, owner request)

- The menu of the round support button now has two options only: "Send a message" (the contact form) and "Contact details". Both open the contact page; the second jumps to the details. WhatsApp and Call us are no longer in the menu itself.
- The contact page has a new "Contact details" box under the form: WhatsApp, phone, email and address (`<x-contact-details>`). Each shows only when it is filled in under Admin > Settings; if none is, it says "Contact details coming soon.", like the footer.
- Admin > Settings: only headings and help text changed, to say where the details appear.
- New labels "Contact details" and "Address" in English and Arabic. Tests updated in `SupportButtonTest`. No migration. `public/build` is already rebuilt.

## 2026-12-28 (no mention of gym setup, owner request)

- The contact page intro no longer mentions setting up a gym. It now reads "Questions about equipment or delivery? Write to us.", and the Arabic drops the same words. This applies whether quotes are on or off.
- A test in `QuoteRequestTest` reads the shop's main pages in both languages and fails if they mention commercial work, quotes or gym setup while quotes are off. No migration, no build needed.

## 2026-12-28 (language button on phones, owner request)

- The phone header showed a globe alone for the language switch, which was not clear. It now shows the language's name in a small box, like the desktop button: "العربية" on the English site, "English" on the Arabic site. The touch area is still 44 px high.
- Desktop header, phone menu and login pages unchanged. In `<x-language-switch>` the `icon-only` option is replaced by `compact` (name without the globe).
- Test added in `LocaleTest`. No migration. The rebuilt `public/build` is identical, so nothing changed there.

## 2026-12-28 (homepage selling points redesigned, owner request)

- The strip with Premium quality, Fast delivery, Installation support and Expert guidance is no longer a grey panel with white icon circles. It is now white between two thin lines, with larger, finer red line icons and titles in normal case instead of capitals.
- Desktop (1280 px and wider): four columns with thin dividers, icon above the text, first column in line with the section headings. Tablets and small laptops: two by two. Phones: still one row of four short labels, which now always fits without sideways scrolling.
- Wording (English and Arabic), icons and position on the page unchanged. Only `home.blade.php`. No migration. `public/build` is already rebuilt.

## 2026-12-28 (admin link in the desktop header, owner request)

- Staff who are logged in now see an "Admin" button in the shop's desktop header, beside the language switch (`store-layout`). Before, only the phone menu had the link. On narrow windows (768 to 1023 px) it is an icon only, and the menu links sit closer together for staff so they fit. Customers and guests do not see it.
- Test added in `AdminAccessTest`. No migration. `public/build` is already rebuilt.

## 2026-12-28 (green success messages redesigned, owner request)

- **Admin:** success messages ("Order ... is now Shipped.") are no longer a green box. They are a dark card with a red check mark that slides up from the bottom, like the shop's pop-up (`<x-admin.toast>`). It stays 5 to 10 seconds depending on the length, waits while the pointer or focus is on it, and has a close button.
- **Contact form, login, forgot password, verify email:** the green boxes are now a sand panel with the red check mark that stays on the page (`<x-success-note>`, replaces `auth-session-status`).
- Product images in admin: the "Order saved." line is black instead of green.
- Unchanged: the shop's pop-up, error messages, and green status badges and text such as "Delivered" and "In stock".
- Tests: `SuccessMessageTest`. No migration. `public/build` is already rebuilt.

## 2026-12-28 (staff accounts, approved by the owner)

- **Admin > Staff**, Owner only: add a person (name, email, role), edit them, switch their access off or on. Accounts are never deleted, so order history keeps its names. Code: `StaffController`, `StaffService`, `resources/views/admin/staff`.
- **First password:** an emailed link that works for 3 days (`staff_invites` in `config/auth.php`), or a temporary password the Owner gives them. The link option shows only when the site can send email (`App\Support\MailStatus`: not with `MAIL_MAILER=log`). The edit page can send a new link or set a new temporary password for someone who is locked out.
- **Temporary passwords** must be replaced at `/admin/password` before the admin panel opens (`users.must_change_password`, `RequireOwnPassword`).
- **Access off** (`users.status = inactive`): login is refused with the normal "wrong details" message and open sessions end on the next page (`LogOutDisabledAccounts`).
- Owners cannot change their own role or access, and one Owner with access always remains. An email that already has a customer account cannot be used for staff.
- Also changed because of this: staff alert emails without an address in Settings skip an Owner whose access is off; `<x-password-field>` accepts a named error bag.
- Tests: `StaffTest`. Needs `php artisan migrate` (adds one column, no reset). `public/build` is already rebuilt.

## 2026-12-28 (invoice redesign)

- `invoices/show` (customer and admin links) is now a plain white document: logo on white, shop details on the right, one row for invoice number, date and payment, "Bill to" and "Deliver to" side by side, a lighter item table and a black total. The black header band, the sand boxes and the red labels are gone. The option or SKU sits under the item name, and Qty comes before Price.
- The delivery address is grouped as on the order page (block, street and building on one line). Area and governorate print once when they have the same name.
- Print and PDF: the browser no longer adds its date, page title and web address, which showed the customer's private order link. Long orders repeat the column titles and keep margins on every page.
- Phones: each item is two lines, name first, then quantity x price and the total.
- New file `public/images/sportfit-logo-on-light.svg` (same logo, "FIT" in black). Amounts unchanged. No migration, no `npm run build`. Test added in `InvoiceTest`.

## 2026-12-28 (homepage promo panels hidden for launch)

- The "Create your home gym" panel now shows only while quotes are on (Admin > Settings), like the commercial panel. With quotes off, the homepage goes straight from the banner to Shop by Category. The help text under the quotes switch says so. Test updated in `SubcategoryTest`. No migration.

## 2026-12-27 (client's launch changes, approved by the owner)

- **Quotes off:** new Owner switch "Offer quotes for gyms and businesses" in Admin > Settings (setting `quotes_enabled`), off by default. Off hides the Commercial links, "Get a quote", the homepage commercial panel (the home gym panel fills the row) and the "commercial facility" wording, and the contact form refuses quote requests. Callbacks and the contact form stay. Old quote requests stay in the inbox.
- **Free delivery:** the Owner sets "Free delivery from (KWD)" in Admin > Settings (setting `free_delivery_from_minor`, in fils; empty = off). When the products total reaches it, delivery is free in every area; below it the area fee applies. The rule is in `App\Support\DeliveryFee`, used by the cart, the checkout page and `CheckoutService`. The cart says how much more is needed.
- **Brands:** `brands` table and optional `products.brand_id`, Admin > Brands (Owner and Product Manager), a Brand box on the product form, a `brand` column in the product import, template and export (the brand must exist), and a Brand filter (several can be ticked) and "Brand: A-Z" sort in the shop. The filter and sort show once a visible product has a brand. A brand used by a product, deleted ones included, cannot be deleted.
- **Skeleton loading:** grey placeholders in the shape of the page while moving to the homepage, shop or a product page, for "Show more", and behind product photos. They wait 150 ms so quick pages do not flicker. A first visit from outside the site cannot show the page placeholder. Code: `pageSkeleton`, `showMore` and `markPhotos` in `resources/js/app.js`, shapes in `partials/page-skeletons`.
- Offers and discounts: nothing to change, the site has none.
- Seven new labels in `lang/en.json` and `lang/ar.json` (the business should check the Arabic). Tests: `FreeDeliveryTest`, `BrandTest`, and new cases in `QuoteRequestTest` and `ProductImportTest`.
- Needs `php artisan migrate` (adds only, no reset). `public/build` is already rebuilt.

## 2026-12-26 (first staging deploy: health check over IPv6; pushed 2026-12-28)

- The first Railway deploy built and migrated, but its health check failed: Railway connects to the container over IPv6 and nginx listened on IPv4 only. `docker/entrypoint.sh` now adds an IPv6 `listen` line to the production nginx config when the host has IPv6 (nginx refuses to start with that line where it does not). Local development is not affected. Staging has been running with this fix since 2026-12-26.

## 2026-12-24 (guest or login choice at checkout; for the staging deploy)

- New page `/{locale}/checkout/start`: guests who press Checkout in the cart choose "Continue as guest", "Log in" or "Create an account" (approved by the owner on 2026-12-24). Log in and register return to checkout with the cart. Logged-in customers go straight to the form. "Continue as guest" on the login page still opens the form directly, so nobody chooses twice.
- Registering now returns customers to what they were doing (checkout, or the product whose heart they tapped, which is then saved) instead of always opening the account page. Login already did this.
- Unchanged: the homepage opens without login, guest checkout itself, and guests tapping a heart are sent to log in.
- Two new labels in `lang/en.json` and `lang/ar.json` (the business should check the Arabic). Tests in `CheckoutTest` and `WishlistTest`. Uses the account page button styles, so it needs the redesign below and `npm run build`.

## 2026-12-24 (password and account security; for the staging deploy, on top of the login pages)

- **Password rules** in one place, `App\Support\PasswordRules`: customers 8+ characters, staff 12+, both with a letter and a number and not in known data leaks. Used on register, reset password, change password and `sportfit:create-owner`. The rule is shown under the password box; errors are in English and Arabic. Existing passwords keep working.
- **Leak check:** Have I Been Pwned (free, no key). Only the first 5 characters of the password's hash are sent. Waits 3 seconds at most; if the service is down the password is accepted. Off switch: `PASSWORD_LEAK_CHECK=false` (off in tests).
- **Email verification:** `User` implements `MustVerifyEmail`, so a link is sent after registration and after an email change. Unverified customers are never blocked (`verified` removed from `/dashboard`); `<x-verify-email-reminder>` shows on the dashboard, orders and wishlist pages, and the profile page shows its own notice.
- **Reset password:** same answer whether or not the account exists; one message for every failed link.
- **Account emails** (`App\Notifications`, `emails/account-link`) are in English and Arabic and queued; the reset token is encrypted in the queue. The queue worker must be running for them to arrive.
- **Limits per customer, not per connection:** register, forgot/reset password, verification links, track order, online payment retry, contact and reviews each have their own limit per shopper (same numbers as before) plus a higher one per IP address (`sportfit.rate_limits`), like cart and checkout. Before, they shared one count per IP, so customers on one mobile network could block each other. Order tracking is also limited to 10 tries a minute per order number. The login limit (5 per email and IP) is unchanged.
- **Changing or resetting a password logs out other devices** (`authenticateSessions` in `bootstrap/app.php`).
- 20 new labels in `lang/en.json` and `lang/ar.json` (the business should check the Arabic). Tests: `AccountSecurityTest`, `ShopperRateLimitTest`; four existing tests updated for the new password rules. No database change. Needs `npm run build` and a worker restart.

## 2026-12-24 (login and account pages redesign; for the staging deploy)

- Login, register, forgot password, reset password, confirm password and verify email pages redesigned in one look, mobile first, in English and Arabic: gym photo with the logo above a white rounded sheet on phones, photo and form side by side from `lg`. Taller fields and a full-width red button. Uses the existing `images/promo/commercial-gym.webp`. Login look approved by the owner on 2026-12-24.
- Added: a show/hide button on every password box, a "Create an account" link on login (registration already existed), "Create an account" and "Log in" links on forgot password, and errors linked to their fields for screen readers. Saved logins no longer turn the fields blue.
- "Continue as guest" button on login (owner's request): goes to checkout when the cart has items, otherwise to the shop. Hidden when the visitor was sent to login from `/admin`. Guest checkout itself is unchanged.
- Removed at the owner's request: the explanation text on the forgot password and confirm password pages. Verify email keeps its text, because it tells the customer to open the emailed link.
- New components: `<x-auth-layout>`, `<x-auth-heading>`, `<x-auth-field>`, `<x-password-field>`; `eye-off` icon; `.auth-field` and `.btn-auth` styles. `<x-guest-layout>` is no longer used by any page (file kept). Form fields, routes, sign-in logic and rate limits are unchanged.
- Six new labels in `lang/en.json` and `lang/ar.json` (the business should check the Arabic). Tests in `AuthenticationTest` and `CheckoutTest`. Needs `npm run build`.

## 2026-12-23 (saved addresses; for the staging deploy)

- New "My addresses" page in the customer account (`/account/addresses`): add, edit, delete, set default, up to 10 per customer. Same checks as checkout. English and Arabic (Arabic wording needs the business's review). Linked in the account navigation; the profile's read-only last-order address box now shows the default address.
- Checkout: logged-in customers with saved addresses see them as cards with the default selected; picking one fills in the form and the delivery fee. "New address" clears the address; "Save this address to my account" (with an optional label) keeps what was typed. A repeated submit or an identical address never saves twice. Guest checkout and the last-order pre-fill are unchanged.
- Migration `2026_12_23_100000_add_kuwait_fields_to_addresses` adds `block`, `area_id` and an index to the existing, unused `addresses` table: run `php artisan migrate`, no reset.
- Deleting an address really removes it, and deleting an account removes its saved addresses. Orders keep their own copy.
- Refactor behind this: the checkout's address checks moved to `App\Support\DeliveryAddress` and its name/phone and address fields to `resources/views/addresses/_*_fields.blade.php`, so checkout and the account page share them.
- Tests: `SavedAddressTest` (13 tests, pass). Full suite run in the assistant's sandbox on PHP 8.5: 324 passed, 1 skipped, 20 image tests could not run there (no GD extension; the same 20 without this change). Migration and rollback checked on PostgreSQL 16; pages checked in a headless browser. Needs `npm run build`.

## 2026-12-23 (staging fixes from the readiness review; not pushed until the owner reviews them)

- **Bulk import on Railway:** import files now go to a configurable disk (`sportfit.imports.disk`, env `IMPORT_DISK`, default `local`). On Railway the web service and the queue worker are separate containers, so `.railway/railway.ts` sets `IMPORT_DISK=r2-private`: a new private R2 disk (`config/filesystems.php`) on a second bucket, `AWS_PRIVATE_BUCKET` (public access off). The worker copies a cloud file to a temp file while it reads it. Test: `ProductImportTest::test_import_files_on_a_cloud_disk_are_read_by_the_worker`.
- **Security updates:** `openspout/openspout` 4.33 to 5.16.2 (high advisory GHSA-84qc-g7hh-cwgg: crafted XLSX/ODS files could exhaust memory) and `league/commonmark` 2.10.14 to 2.11.1 (medium advisory). `composer audit` is clean. `SpreadsheetFile` updated for OpenSpout 5 (read-only options set in the constructor, cell styles instead of row styles, `$row->cells`).
- **Email retries:** the queue worker waits 10 s, 1 min, then 5 min between email retries (`--backoff=10,60,300`) instead of retrying at once (Railway, VPS and local compose).
- **Static file headers:** nginx repeats the nosniff, frame and referrer headers in the `/build/`, `/storage/` and static-file locations, which had dropped them.
- **Deployment guide:** one-time `php artisan db:seed --force` after the first deploy (delivery areas, support page drafts, category tree), the private import bucket, the client's Railway account needing GitHub access to the repo, and the Railway SMTP block (email provider still to decide).

## 2026-12-24 (security review fixes, to go in before staging)

- **Password reset links:** in production every link is built from `APP_URL`, never from the address in the request, and `X-Forwarded-Host` is no longer trusted. Before this, a faked address in a "forgot password" request put another site's address in the genuine email.
- **Login limit:** `TRUSTED_PROXIES` now defaults to nobody instead of `*`, so a visitor who reaches the server directly cannot fake their IP address to get past the limit. `.railway/railway.ts` sets `*`, because only Railway's edge can reach the app there.
- **npm build packages:** `npm audit fix` (lockfile only; Vite 8.1.5 to 8.4.6 and packages it uses). `npm audit` is clean and the build passes.
- Tests: `RequestSpoofingTest` (fails on the old code, passes now).

## 2026-12-24 (support button, approved by the owner)

- Round support button in the bottom corner of every page on the shop layout (right in English, left in Arabic). It opens a small menu: WhatsApp, Call us, Send a message (the contact form). Hidden on checkout, including the guest or login choice page. The login and account-access pages have their own layout and do not show it.
- New "WhatsApp number" box in Admin > Settings (setting `shop_whatsapp`, no migration). WhatsApp shows only when that number is set, Call us only when the shop Phone holds a number. 8-digit numbers get Kuwait's 965 code.
- On phones it sits above the tab bar, the cart total bar and the product page's purchase bar.
- Homepage hero on phones: text and buttons moved up 32 px so the button does not touch "View categories".
- Tests: `SupportButtonTest`. Needs `npm run build`.

## 2026-12-23 (work since 20 December committed)

- Committed the local work since 2026-12-20 (product management and bulk import, subcategories, starter products, category and promo photos, hero stock video, favicons, invoice, order, checkout, cart and wishlist changes). Owner's full run on 2026-12-23: all tests pass.
- `MobileResponsiveTest`: the two hero picture tests now switch video off themselves, since hero video is on by default. Page code unchanged.
- Cleared an old merge conflict in this changelog; both entries (2026-12-17 and 2026-12-13) kept.

## 2026-12-21 (invoice in the SportFit look)

- Invoice page (`invoices/show`, used by the customer and admin invoice links) restyled in the brand look: black header band with the SportFit logo (`images/sportfit-logo.svg`) and "INVOICE" with the order number, thin brand-red line, Montserrat font, sand page background with a white rounded sheet. Shop name, address, phone and email under the header with the date on the right; "Bill / deliver to" and "Payment" as sand cards with red labels; cleaner item table with bold item names; grand total in brand red; Print / Save as PDF is a rounded red button (full width on phones). Print and PDF: button hidden, colours printed, rows not split across pages, 12 mm page margins. Wording and amounts unchanged. Inline styles only, so no `npm run build` needed. Invoice, checkout and order tests pass; checked at desktop, phone width and as a saved PDF.

## 2026-12-21 (wishlist hearts without reloading)

- Saving or removing a product from the wishlist (hearts on product cards and the product page link) no longer reloads the page. Forms marked `data-wishlist-toggle` post in the background (`resources/js/app.js`); every heart for that product on the page switches, the product page link text switches (Add to wishlist / Remove from wishlist), the wishlist badges in the header and phone tab bar (`data-wishlist-count`, now always in the page and hidden at 0) update, and the bottom pop-up says "Saved to your wishlist." or "Removed from your wishlist." (the same messages as before). On the My wishlist page a removed product leaves the list; removing the last one reloads to show the empty message. `WishlistController@toggle` answers JSON when asked and still redirects back for a normal post (works without JavaScript). Guests still go to log in first.
- Test: `WishlistTest` covers the JSON answer and the marked forms. Checked in a headless browser: product page, listing card and My wishlist page, no reload, badge 0 to 1 and back. Needs `npm run build`.

## 2026-12-21 (order page redesign)

- Order page (`orders/show`) made calmer and cleaner, mobile first. The just-placed message is centred, normal-case black text under a round check mark (no banner, no capitals). Order number with a coloured status pill. Items as a card (name, then option and quantity on a grey line), totals on a sand panel. Delivery address and payment in two rounded cards; the address is grouped (name, phone, then one street line, area and country) instead of one value per line. Order history as a small timeline. "Continue shopping" and "View invoice" are now two rounded buttons (no underline). Waiting-for-payment box and Pay now button restyled to match. Checked in a headless browser at 375 px, English and Arabic; checkout and payment tests pass. Needs `npm run build`.

## 2026-12-21 (order page: links without underline)

- Order page: removed the underline from "View invoice" and "Continue shopping" (owner request). Nothing else changed. Needs `npm run build`.

## 2026-12-21 (order page: thank-you as text)

- Order page: the success message (e.g. "Thank you! Your order has been placed.") is now large black heading-style text instead of a green box (owner request). Nothing else changed. Needs `npm run build`.

## 2026-12-21 (checkout: no tick or clear button in the area box)

- Area box: removed the green tick and the clear (x) button shown after choosing an area; choosing a suggestion just fills the box (owner request). The space kept for them on the right is back to normal. Nothing else changed. Needs `npm run build`.

## 2026-12-21 (checkout: no phone example text)

- Removed the "5XXXXXXX" placeholder from the checkout phone box (owner request). Nothing else changed.

## 2026-12-21 (checkout: phone limited to 8 digits)

- Checkout phone box accepts digits only and at most 8 (Kuwait numbers are 8 digits; "+965" is already shown beside the box). Extra digits are not taken while typing or pasting; a pasted "+965 5551 2345" becomes 55512345 and spaces or dashes are dropped. `phoneDigits()` in the `checkout` component; the box's pattern is now `[2569][0-9]{7}` and the phone keyboard is numeric. The server rule is unchanged. Checked in a headless browser (typing, typing with a space, three pastes). Needs `npm run build`.

## 2026-12-21 (checkout: plain area box)

- Area search box: removed the search icon and the "Start typing your area" placeholder (owner asked for an empty box with just the cursor). Input padding goes back to normal now there is no icon. Nothing else changed. Needs `npm run build`.

## 2026-12-21 (checkout: area search and inline messages)

- **Area is a search box, not a drop-down.** Customers type and see up to six matching areas (with governorate and delivery fee). Matching works in English or Arabic whatever the page language, ignores "Al-", hyphens, spaces and Arabic letter variants (أ/ا, ة/ه, ى/ي), and puts names that start with the text first. Arrow keys and Enter work; a clear button and a green tick show the choice. Only an area from the list can be chosen (typing a full name exactly and leaving the box picks it); anything else shows "Choose your area from the suggestions." Only active areas are sent to the page and the server still checks `area_id` exists and is active, so the delivery fee rule is unchanged. The last order's area is now pre-filled correctly (the old drop-down lost it).
- **Our own messages instead of the browser bubbles.** The form uses `novalidate` and the `checkout` Alpine component (`resources/js/app.js`) shows a red inline message under each field (required, email, phone, too short), in English and Arabic, rechecks while typing, and scrolls to the first problem. Phone has a "+965" prefix and the message "Enter an 8-digit Kuwait number starting with 2, 5, 6 or 9." Server errors appear under their fields too, with one "Please check the highlighted fields." note at the top.
- New strings (en + ar): Start typing your area, No area found. Check the spelling., Choose your area from the suggestions., This field is required., Enter a valid email address., the phone message, Please check this field., This is too short., Please check the highlighted fields., Clear.
- Test: `CheckoutTest` checks the search box, that inactive areas are not on the page and that there is no drop-down. Checked in a headless browser (iPhone 16 size, English and Arabic): empty submit shows inline messages and stays on the page, "sa"/"سا" suggestions, keyboard choice updates the delivery fee, no-match message, then a full order went through. Needs `npm run build`.

## 2026-12-21 (no page wider than the phone screen)

- **Bug:** on phones the account pages (profile, dashboard, orders, wishlist) were wider than the screen, so stat cards, the form and the tabs ran off the right edge. Cause: a grid with columns only from tablet up (`grid md:grid-cols-[13rem_...]`) gets an automatic column on phones, and that column grew to the width of the sideways-scrolling account tabs. Fixed by giving every storefront grid a phone column (`grid-cols-1`, one column that may shrink): checkout, dashboard, home, orders list and order page, product page, profile and its form, wishlist. The cart row used a bare `1fr` column that could not shrink at 320 px; now `minmax(0,1fr)`.
- **Safety nets:** the store and login layouts wrap long words or links (`break-words`) instead of widening the page. The invoice page now has a phone viewport and a narrow-screen layout.
- **Test:** `NoSidewaysScrollTest` fails if a storefront grid has breakpoint columns without a phone column, or a bare `1fr` column, and checks the word wrapping.
- **Checked** in a headless browser at 320, 360, 375, 390, 393, 412 and 430 px, English and Arabic, guest and logged in: home, product list and filters, product, cart (with an item), checkout, contact/quote/callback, track order, support pages (with a long link), login, register, forgot password, profile, dashboard, orders, wishlist, order page and invoice. No page is wider than the screen. Needs `npm run build`.

## 2026-12-21 (hero fills the screen on every device)

- Homepage hero height is now the visible screen minus the header and, on phones, the bottom tab bar: `calc(100svh - 7rem - safe areas)` on phones, `calc(100svh - 5rem)` from tablet up (at least 25 rem / 32 rem). Before it stopped at 34 rem, so taller phones (iPhone 16, Pixel) showed the next section under it. `svh` = the screen with the browser bars showing, so it does not jump while scrolling. Checked in a headless browser: iPhone SE, 393x852, Pixel 7, iPad and 1440x900 all end exactly at the tab bar or the bottom of the screen. Needs `npm run build`.

## 2026-12-21 (Add to cart without reloading)

- **Add to cart stays on the page:** forms marked `data-cart-add` (product page, product cards on the homepage, listing and wishlist) post in the background (`resources/js/app.js`). The cart badges in the header and phone tab bar (`data-cart-count`, now always in the page and hidden at 0) update, and the bottom pop-up shows "Added to cart" or the reason it was refused (for example not enough stock; errors stay about 3.5 seconds). `CartController@add` answers JSON (`message`, `count`; 422 when refused) when asked for JSON and still redirects back for a normal post, so it works without JavaScript too. Same server checks (purchasable, stock) as before; a second tap while a request is running is ignored. An expired session or a network failure falls back to a normal form post.
- `components/toast` can now listen for `toast` window events (`listen`); the store layout holds one listening toast, placed above the sticky purchase bar on pages without the phone tab bar.
- Removed the "Every review is checked before it appears." line from the product page (and its translations).
- Tests: `CartTest` covers the JSON answer (count, refusal over stock) and the marked forms; the header-count test now checks the hidden badge. Sandbox: 76 related tests, all pass except the two existing hero video tests. Checked in a headless browser: no page navigation, badge 0 to 1, pop-up shown (desktop, iPhone, Arabic listing). Needs `npm run build`.

## 2026-12-21 (product page redesign)

- **Layout:** page uses the shared `.container-page` width. Large rounded photo on a sand background (previous/next arrows on hover from tablet up, rounded thumbnails); the buying box sits beside it and stays in view while scrolling on desktop.
- **Buying box:** category label, larger name, rating summary that jumps to the reviews, large price, short description, option chips (selected = dark), stock shown as a coloured dot, quantity stepper and a full-width Add to cart button, wishlist link, and a sand panel with facts only: delivery across Kuwait (fees at checkout), cash on delivery, dispatch time (when set), and "Buying for a gym or need advice?" with Get a quote and Request a callback (moved here from the reviews heading).
- **Phones:** the quantity stepper is on the page; the sticky bottom bar keeps price, option x quantity and Add to cart, so long prices no longer get cut off.
- **About this product / Specifications** side by side on desktop; specifications in a sand table.
- **Reviews:** summary column (average, partial stars via new `components/stars`, count) with a Write a review button that opens the form (open automatically after a validation error). Reviews are cards with stars, Verified Buyer badge, name and date. Form restyled (rounded inputs, hover stars, styled file button, Cancel).
- **Fix:** the green "Added to cart" banner in the reviews section is gone; that message is the bottom pop-up only. After a review is sent the page returns to `#reviews` and shows the thank-you there (`ReviewController` adds `review_sent`), not as a pop-up.
- New icons `cash`, `clock`. New strings (en + ar): Previous photo, Next photo, review counts, "Buying for a gym or need advice?", "About this product", "Every review is checked before it appears.", Cancel, ":n out of 5".
- Tests: new `ReviewTest` case for the thank-you placement; the product-page rating assertion now checks "4.5" and "2 reviews". Sandbox: 72 related tests, 70 passed, 2 failed (the two existing hero video tests). Checked in a headless browser at 1440 px, iPhone 13 and Arabic. Needs `npm run build`.

## 2026-12-21 (success messages as a small pop-up)

- Success messages such as "Added to cart" no longer show as a full-width green bar. They now appear as a small dark pill with a check mark that slides up from the bottom of the screen and disappears after about a second (owner asked for just the message, no link or close button). New component `components/toast` (Alpine, `role="status"`, logical classes so it works in Arabic). Used by the store layout, the product page (sits above the sticky Add to cart bar on phones) and the cart page. Error messages stay inline. The full stop is dropped from the displayed "Added to cart" text (en and ar). Needs `npm run build`.
- Sandbox check: cart, homepage, mobile, catalogue, subcategory and wishlist tests: 49 passed, 2 failed (the same two hero video tests as before; unrelated).

## 2026-12-21 (SportFit browser icon)

- The Laravel tab icon is replaced by the SportFit mark (the flexed arm and dumbbell from the logo in red on a transparent background; the iPhone home-screen icon sits on white): `public/favicon.ico` (16-64 px), `public/icons/apple-touch-icon.png` (180), `icon-192.png`, `icon-512.png`. Linked from every layout (store, admin, login/account, invoice) through `partials/favicons`.

## 2026-12-21 (homepage redesign, owner gave design freedom)

- **One page width:** new `.container-page` (max 1440 px, 16 px side margin on phones, 32 px from tablet) used by the header, footer, search bar, flash messages, homepage sections, product listing and wishlist, so every edge lines up. Replaces the full-width experiment from earlier today.
- **Promo panels** (above Shop by Category): rounded photo panels with a small label ("For your home" / "For your business"), larger headings, about one screen tall from tablet up (between 34 and 56 rem), half a screen each on phones.
- **Shop by Category:** 2 per row on phones, 4 on desktop, tall 4:5 photo tiles with a round arrow button (tablet up).
- **Product shelves** (Featured, New Arrivals, Best Sellers): sideways rows instead of grids, so there are no half-empty rows. Swipe on phones (about 2 cards visible with the next peeking in), previous/next buttons from tablet up (`partials/shelf-arrows`), equal card heights. Featured keeps its main-category tabs.
- **Benefits:** a sand panel with white icon circles. Even spacing between all sections (64 px phones, 96 px desktop).
- New translations: "For your home", "For your business". Needs `npm run build`.
- Checked in a headless browser at 1440 px and on an iPhone 13 size, English and Arabic. Full suite in the assistant's sandbox: 321 passed, 1 skipped, 2 failed (hero video tests that expect video off while `HERO_VIDEO` now defaults to on; unrelated).

## 2026-12-21 (owner's follow-up: Home link, Type menu, photo promo panels)

- **Header:** "Home" link before Shop in the desktop menu and the phone menu.
- **Type filter:** the subcategory rows above the products are gone; subcategories now sit in the Type menu under their main category, each with its round photo. Every entry is a link that opens the category at once (no Apply button) and keeps the other filters and sort. The Type button shows the chosen category's name. Price and availability still use Apply and keep the chosen category.
- **Homepage promo panels:** "Create your home gym" and "Commercial gym solutions" are now large photo panels (rounded, with a gap between them and space at the sides) with a dark fade and white text; side by side and a full screen tall from tablet up, stacked halves of the screen on phones. Photos `public/images/promo/home-gym.webp` and `commercial-gym.webp` (Unsplash, see IMAGE_CREDITS).
- Homepage layout (owner, same day): the promo panels moved above Shop by Category, run the full screen width with a 1 rem side margin and a 0.75-1 rem gap, and together fill one screen height. The other homepage sections (categories, featured, benefits, shelves) now use the same full width and side margin instead of the 1280 px centred column. Header, footer and other pages are unchanged.
- New translation: "Home and commercial gyms". Needs `npm run build`.
- Tests: `SubcategoryTest` updated (11).

## 2026-12-21 (subcategories, plan approved by the owner)

- **Two levels:** Category > Subcategory. New nullable `categories.parent_id` (migration `2026_12_21_100000_add_parent_id_to_categories`, additive: run `php artisan migrate`, no reset). A product still has one category, which can be a main category or a subcategory.
- **Admin > Categories:** main categories with their subcategories indented underneath, product counts (with "N with subcategories" for main ones), "Add subcategory" and "View products" in each row's menu, a "Parent category" box on the form. Rules: the parent must be a main category (no third level, never itself); a main category with subcategories can't be moved under another one; a main category can't be deleted while it has subcategories or products. Hiding a main category hides its subcategories on the shop.
- **Admin > Products:** the category box lists subcategories under their main category; the list shows "Cardio > Treadmills"; filtering by a main category includes its subcategories.
- **Import/export:** the Category column accepts a subcategory's name or slug, or "Main > Sub" (e.g. `Cardio > Treadmills`). Export writes "Main > Sub" so files round-trip. The Excel template's Categories sheet has a "Use in the category column" column.
- **Dashboard (Owner):** the "Revenue by category" card has a Main categories / Subcategories / Products switch. Main categories is the default and includes subcategory sales. Clicking a category opens its top products (a main category includes its subcategories).
- **Shop:** homepage tiles stay main categories (featured tabs too). A main category page shows its subcategories as rows (round photo, name, arrow), then all products of the category and its subcategories. Subcategory pages show only their products. The Type filter nests subcategories under their main category. Breadcrumbs: listing (Home / Shop / Cardio / Treadmills) and product page (Home / Cardio / Treadmills / product, replaces "Back to all products"). Only active subcategories with at least one visible product appear on the shop.
- **Starter data:** new `CategoryTreeSeeder` (runs from `DatabaseSeeder` in every environment; adds only, never renames or moves the owner's edits): Cardio (Treadmills, Elliptical Cross Trainers, Exercise Bikes, Rowing Machines, Climbmill & Stepper, Fitness Subscription, Rebounders), Strength (Strength Training, CrossFit & HIIT), Free Weights (Benches & Racks, Dumbbells, Kettlebells, Weight Balls and Bags, Storage Racks, Weight Plates, Barbell), Accessories (none yet). Arabic names left for the business.
- **Products moved:** the 16 starter and 6 demo products go into subcategories (e.g. treadmills and the walking pad to Treadmills, HIIT Trainer to Climbmill & Stepper, the machines and power rack to Strength Training, Pull Up Bar to CrossFit & HIIT, Spin Bike Pro to Exercise Bikes, Adjustable Bench to Benches & Racks, Rubber Dumbbell to Dumbbells). A product is only moved while it still sits in a main category, so the owner's own moves are kept. Yoga Mat and Resistance Band Set stay in Accessories.
- **Photos:** 16 subcategory photos (`public/images/categories/<slug>.webp`, 480x480) and 6 demo product photos (`database/seeders/images/demo/<slug>.jpg`, added only to products with no images), all Unsplash License; credits in `docs/IMAGE_CREDITS.md`. Uploading a photo in Admin replaces a bundled one.
- New translation: "Subcategories". Needs `npm run build` (new classes on the listing).
- Tests: `SubcategoryTest` (10), new cases in `DashboardTest`, `ProductImportTest` and `StarterCatalogueSeederTest`. Full suite in the assistant's sandbox (PHP 8.3, SQLite): 318 passed, 1 skipped, 4 failed, all in the hero video tests and unrelated to this change.

## 2026-12-20 (premium video in the homepage hero, approved by the owner)

- **Stock hero clip:** a slow, dark pass along a rack of bumper plates ("Close-up view of weight discs in a gym" by Tima Miroshnichenko, Pexels video 6389055, Pexels licence: free for commercial use, no attribution required). Trimmed to 10 s with a 0.6 s fade in and out so the loop is seamless, no sound. `public/videos/hero.mp4` 1280x720 about 510 KB, `hero-mobile.mp4` 600x800 portrait crop about 300 KB, posters `public/images/hero/hero-video-poster.webp` and `hero-video-poster-mobile.webp` (first frame, about 16 KB and 9 KB).
- **When it plays:** when the active Homepage banner has no picture or video of its own (like the seeded text-only "Train at home like a pro" banner), or there is no banner. The banner's words and buttons stay on top. A banner's own video still wins; a banner with its own picture shows that picture. The poster is painted first (`fetchpriority=high`) and the clip is attached only when the hero is on screen; nothing loads on data-saver or reduced motion. Files carry a `?v=` modified-time stamp so a replaced clip is picked up despite caching.
- **Video on by default:** `HERO_VIDEO` now defaults to true (`config/sportfit.php`). `HERO_VIDEO=false` returns to pictures only and hides the admin video fields.
- **No controls:** the owner asked for no play/pause button on the hero. Visitors with reduced motion or data-saver get the still poster only. Hovering the hero no longer pauses the video (it only stops a multi-slide hero from advancing). Note: a looping video with no pause control falls short of WCAG 2.2.2.
- nginx caches `.mp4` and `.webm` for 30 days like images (`docker/nginx/default.conf`, `web.conf.template`).
- Tests: `HeroStockVideoTest` (5), updated after the first run. Needs `npm run build` (hero script change) and an nginx restart.

## 2026-12-20 (admin product management and bulk import, plan approved by the owner)

- **Products list:** status filter (Live, Hidden, Unavailable, Deleted), quick Show/Hide and Available/Unavailable in each row's menu, bulk actions on ticked products (show, hide, mark available or unavailable, delete, restore; one transaction), Restore for deleted products, Export button. New read-only product overview page (details in English and Arabic, variations with on-hand/reserved/available stock, images). SEO title and description fields on the product form; the English product page now uses them for its title and meta description (Arabic pages use the Arabic name and short description).
- **Images:** previews before upload with type, size and limit checks in the browser (server still checks everything), drop pictures onto the upload area, replace a picture in place (keeps position, main image and description), drag-and-drop reordering saved in one request (arrows kept for keyboard and touch), editable alt text, 6000 × 6000 pixel cap. A file is removed from storage only after the database change is saved.
- **Bulk import (Admin > Import products):** CSV or Excel (.xlsx), up to 5 MB and 5,000 rows; one row per variation, SKU decides create or update; modes create and update / create only / update only; automatic column matching with manual mapping; preview of every row before anything is saved (new, update, unchanged, skipped, duplicate, error with reasons); import runs on the queue worker in slices of about 45 seconds, each row in its own transaction; summary with counts; downloadable error report (CSV or Excel) with the original cells; Excel and CSV templates (Excel adds instructions, categories and attributes); product export in the same format for export, edit, re-import. Blank cells never clear values. New attribute values are created; categories and attributes must exist. Images are not imported (by design).
- **Safety:** catalogue permission only; files stored on the private `local` disk with random names; extension, type and content checks (real .xlsx, UTF-8 CSV); formulas never evaluated; CSV exports escape cells starting with = + - @; uploads throttled; old imports and their files pruned after 30 days (`model:prune`, scheduled daily).
- **Package:** `openspout/openspout` ^4.33 (MIT) for reading and writing CSV/XLSX. Run `composer install`.
- **Database:** new migration `2026_12_20_100000_create_product_import_tables` (`product_imports`, `product_import_rows`). Additive: run `php artisan migrate`, no reset, existing products untouched.
- Fixed: the product edit page's title attribute was broken across two lines in the template.
- Tests: `ProductImportTest` (19), `ProductManagementTest` (8), `ImageManagementTest` (8). Full suite: 301 passed, 1 skipped (SQLite, PHP 8.4). `npm run build` passes.

## 2026-12-20 (premium photos on the homepage category cards, approved by the owner)

- Cardio, Strength, Free Weights and Accessories cards now show dark, warm-lit gym photos (`public/images/categories/<slug>.webp`, 960x720, 30-75 KB each) instead of line drawings. Free for commercial use under the Unsplash License; sources and photographers in `docs/IMAGE_CREDITS.md`.
- Order of pictures on a card: uploaded image (Admin > Categories), then bundled photo (`<slug>.webp`), then bundled drawing (`<slug>.svg`, else `default.svg`). New `Category::display_image_is_photo`.
- Fixed unreadable card labels: any photo card (uploaded or bundled) gets a stronger dark fade and a white label; drawings keep the dark label. Needs `npm run build` (new gradient classes). Test: `CategoryPlaceholderImageTest`.

## 2026-12-20 (starter products with photos, requested by the owner)

- New `StarterCatalogueSeeder`: 16 products with the owner's photos, 8 in Cardio (Axox Track 4, Spirit CT800ENT+, two ellipticals, HIIT trainer, curved treadmill, walking pad, sled treadmill) and 8 in Strength (home gym, power/squat rack, functional trainer, pull-up bar, Smith machine, plate-loaded, selectorized and cable machines). Photos are resized copies in `database/seeders/images/starter/` and are copied onto the product-image disk as each product's main image.
- Prices, stock and descriptions are DEMO values asked for by the owner; the business replaces them in Admin > Products before launch. Arabic text left empty.
- Only adds rows (matched on slug / SKU, photo only when the product has none), so no reset is needed: `php artisan db:seed --class=StarterCatalogueSeeder`. Also runs from `DatabaseSeeder` in local.
- Not added: the unnamed push-sled photo, and the second copy of the Home Gym photo and of "Power Racks & Squat Racks". Test: `StarterCatalogueSeederTest`.

## 2026-12-20 (shopper rate limits, approved by the owner)

- Add-to-cart and checkout limits now count per shopper (logged-in customer, else browser session) instead of per IP address: Kuwaiti mobile networks put many customers behind one shared IP. Same per-shopper numbers as before (60 adds and 10 checkouts a minute); a per-IP ceiling (600 and 100) stays as a backstop against bots that drop cookies. Named limiters `add-to-cart` and `checkout` in `AppServiceProvider`; numbers in `config/sportfit.php` (`rate_limits`). Tests: `ShopperRateLimitTest`.

## 2026-12-19 (peak-hours readiness, approved plan; not yet run on the owner's machine)

- **Indexes** (migration `2026_12_19_100000`, run `php artisan migrate`, no reset): storefront lookups (variations by product/active/price, images, reviews, products by category and listing order, carts by user and guest session, cart items, orders by user, order items by variation). Duplicate foreign keys from the original baseline (`x_fkey` + `x_fkey1`) dropped on PostgreSQL, one of each kept. Measured with 1,206 products: price sorting ~177 ms to ~26 ms per request. Test: `StorefrontIndexesTest`.
- **Redis** for sessions, cache and the queue (the approved "Redis queue/cache" decision): `redis` service in `docker-compose.yml`, `docker-compose.prod.yml` and `.railway/railway.ts`; phpredis in both Dockerfiles; `.env.example` defaults to Redis. Tests keep in-memory drivers.
- **Storefront cache** (`App\Support\StorefrontCache`): shop settings, footer support pages and categories (1 hour backstop), homepage banner and shelves (5 minutes, as cards carry stock labels). Keys are versioned; any successful admin change flushes them (`FlushStorefrontCache` on the admin routes), so edits show at once. Product page, cart and checkout stock are never cached. `cache.serializable_classes` now allows our storefront models only (Laravel 13 refuses objects by default; found when testing against Redis). Tests: `StorefrontCacheTest`.
- **PHP workers** (production image): php-fpm pool `docker/php/fpm-pool.conf`, `PHP_FPM_MAX_CHILDREN` default 20 (was php-fpm's 5), spare servers derived in the entrypoint, worker recycling every 500 requests, 5-second slow log. Railway: 10 on staging, 20 on production.
- **Load test** `loadtest/evening.js` (k6 in Docker): ramps to 50 shoppers over 10 minutes; pass mark p95 under 500 ms and under 1% failures.

## 2026-12-19 (Railway staging setup)

- Railway is configured as code in `.railway/railway.ts` (Railway Infrastructure as Code) with its own `package.json`, kept out of the app build and the Docker image. It defines Postgres (daily and weekly backups), web, worker and scheduler in EU West (Amsterdam) for the `staging` and `production` environments. Health check `/up` on web only; migrations run as web's pre-deploy command; `DB_URL` comes from Postgres; secrets are Railway shared variables, never in the repo.
- `railway.toml` removed: Railway deprecated it (new services ignore it; existing ones stop reading it on 2027-01-01), and as one shared file it would have put the web health check on the worker and scheduler.
- New `SEARCH_INDEXING` setting (default true). When false (staging) every response carries `X-Robots-Tag: noindex, nofollow`. Tests in `SecurityHeadersTest`.
- `docs/DEPLOYMENT.md` Railway section rewritten to match. Owner approved the plan on 2026-12-19 (R2 for images, Gmail SMTP for staging email).

## 2026-12-17 (verification run and security package update)

- First full verification run by machine: PHP 8.4 in Docker with GD and pdo_pgsql. All 249 tests pass on SQLite (the phpunit default) and on PostgreSQL 17; `migrate:fresh --seed` runs cleanly on a scratch PostgreSQL 17 database (not the owner's dev database). Vite production build passes; `npm audit --omit=dev` finds 0 vulnerabilities.
- `composer update` within the existing `composer.json` limits (no constraint changed): Laravel 13.21.1 to 13.48.0, Symfony 8.1 to 8.2, Guzzle 7 to 8 (pulled in by the framework), CommonMark 2.10, Carbon 3.15, phpdotenv 5.8, PHPUnit 12.5.50 and others. `composer audit` went from 90+ advisories (including SQL injection in Laravel's PostgreSQL grammar) to none. All 249 tests pass on SQLite and PostgreSQL after the update.
- Only `composer.lock` changed. Run `docker compose exec app composer install` after pulling (or rebuild the app image).

## 2026-12-13 (production boot fixes, branch sportfit-prod-boot; nothing built or run yet)

- `.dockerignore` now excludes `.env`, `.env.*`, tests and local caches, so a local build can no longer copy dev secrets into the image.
- `Dockerfile.prod`: one image runs nginx + php-fpm (role `web`) or any artisan command; the vendor stage no longer runs composer scripts that need `artisan` (`--no-scripts --ignore-platform-reqs`); the freshly built `vendor/` and `public/build` are copied after the app code so stale local copies cannot win.
- `docker/entrypoint.sh`: runs as `www-data`; migrates only when `RUN_MIGRATIONS=true` (web service only, no longer on every container including the worker); route caching falls back to uncached instead of crashing the container.
- Removed the broken `php artisan health:check` (the command never existed); the web container is checked on `/up`.
- `docker-compose.prod.yml`: services web, worker, scheduler (new; nothing ran `schedule:run` in production before) and postgres; uploads volume until R2; separate nginx service and `app_public` volume removed.
- `railway.toml`: no `startCommand` (php-fpm alone cannot answer Railway's HTTP health check); worker and scheduler start commands documented.
- New `php artisan sportfit:create-owner` (prompt-only, refuses when an Owner exists) so production has a way to create the first Owner. Test: `CreateOwnerCommandTest`, not run yet.
- New `docs/DEPLOYMENT.md`.
- Smoke test found and fixed: nginx failed to start with a duplicate `gzip_vary` (Alpine's default config already sets it); the gzip settings now live inside the `server` block.

## 2026-12-13 (footer logo, not committed)

- The storefront footer shows the SportFit logo image instead of the SPORTFIT text.

## 2026-12-13 (temporary category pictures, not committed)

- Homepage category cards show a bundled temporary picture in the style of the approved design (illustrated equipment on warm grey: treadmill, rack, dumbbells, mat, kettlebell, bench, machines) at `public/images/categories/<slug>.svg` (`default.svg` for any other category) until a photo is uploaded in admin; uploaded photos keep the white-text overlay. An uploaded photo always wins. No upload flow change. Test: `CategoryPlaceholderImageTest`. Not run by me.

## 2026-12-13 (variations on the New product form, not committed)

- The New product page now has a Variations section: one or more rows, each with a value per attribute (Weight, Colour, ...), SKU, price (KWD), stock, low-stock alert and Active. "Add another variation" adds rows; a completely blank row is ignored. Everything is validated first and saved in one transaction with the product, so a bad row saves nothing. Editing a saved product is unchanged.
- The shared rules live in `App\Support\VariantFields`, used by both this form and the existing variation form on the edit page. `_variant_fields` takes a `$base`/`$row` so the same fields serve both.
- Tests: `ProductCreateVariationsTest`. Not run by me.

## 2026-12-13 (dashboard visual pass, not committed)

- Layout now follows the agreed hierarchy: KPI cards, then the revenue-and-orders chart beside order status, then top-selling products beside revenue by category, then Needs attention, inventory, customers, activity. Needs attention moved below the charts; nothing was removed.
- `x-admin.line-chart` is now a multi-series chart: revenue as an area line on the left axis, orders as a second line on its own right axis, an optional dashed previous-period revenue line, a legend, and a tooltip that lists every series. Previous period is drawn for hourly and daily views only (it lines up bucket by bucket); weekly and monthly views say so.
- Top sellers are a ranked list with the product's primary thumbnail (one extra query for all thumbnails), units sold, revenue (Owner only) and a bar relative to the best seller. New `x-admin.product-rank`. Revenue by category keeps the bar list with each category's share.
- KPI cards have a fixed minimum height and a soft shadow; the donut stacks its legend below so it fits a one-third column.
- Accent colour is the existing SportFit brand red, not a new orange; categories are single-level (no parent column), so there is no nesting to aggregate; admin stays English-only (locked decision). No schema change.
- Tests added to `DashboardTest` (previous window, overlay by grouping, thumbnails, section order). Not run by me.

## 2026-12-13 (dashboard charts, not committed)

- Charts are server-rendered inline SVG plus a little Alpine; no chart library or other dependency was added. Data comes from the existing `SalesReport` / `InventoryReport` query classes, so every chart follows the same revenue rules and the same period filter as the figures above it.
- New components: `x-admin.line-chart` (responsive, HTML axis labels so they stay readable on phones, tooltip on hover/touch/arrow keys, hidden data table), `x-admin.donut-chart` (order status, with a legend carrying counts and percentages), `x-admin.chart-error`. `x-admin.bar-list` gained optional links and now draws revenue by category and top sellers. `x-admin.bar-chart` is no longer used (safe to delete the file).
- Revenue and orders are line charts with Daily / Weekly / Monthly grouping (`?group=day|week|month`) for the 30-day and 12-month periods; 7 days is daily and Today is hourly. Grouping only changes the buckets: the window, totals and comparisons are unchanged, and the bucket sums equal the period total. Weeks start on `WEEK_STARTS_ON`; first/last weeks and months can be partial and say so.
- Loading state: period and grouping links dim the charts with a "Loading charts" notice until the page arrives. Error state: if a chart's query fails it is logged and replaced by an error with a retry link while the rest of the dashboard still loads. Empty states unchanged.
- Tests added to `DashboardTest` (groupings, weekly buckets on Sunday and Monday starts, every grouping summing to the same revenue, chart rendering, empty states in every period and grouping, failing-chart error state, role gates). Written but NOT yet run by me: no PHP in my sandbox. Run `docker compose exec app php artisan test` and rebuild assets (`docker compose exec app npm run build`).

## 2026-12-13 (dashboard: business overview, not committed)

- Dashboard rebuilt on query classes in `app/Services/Dashboard` (`SalesReport`, `ActionCenter`, `InventoryReport`, `CustomerReport`, `ActivityFeed`) and `app/Support/Dashboard/DateRange`; the controller only chooses what each role may see. New components: `x-admin.metric`, `x-admin.bar-chart` (SVG with a hidden data table for screen readers), `x-admin.bar-list`, `x-admin.change`.
- Period selector (today, 7 days, 30 days, 12 months) drives trends, status mix, category sales, best sellers, unsold products and customers. Headline cards are always today / this week / this month.
- Migration `2026_12_13_090000` adds reporting indexes (run `php artisan migrate`, no reset). Config: `WEEK_STARTS_ON` (default 0 = Sunday), `STALE_ORDER_HOURS` (default 24).
- Fix: order status history rows never stored their time (`created_at` was not fillable); new rows now do. Older rows stay without a time.
- Behaviour I chose, needing the owner's approval (see DECISIONS.md "Dashboard"): money figures are Owner-only; "needs processing" is Confirmed only (it used to include Pending Payment); week starts Sunday.
- Tests: `tests/Feature/Admin/DashboardTest.php` (written, not run).

## 2026-12-12 (optional product details)

- New `product_specs` table (migration `2026_12_12_230000`; run `php artisan migrate`, no reset needed): optional name/value rows per product with Arabic versions, up to 30. Admin edits them in a "Details (optional)" block of the product form (add/remove rows, name suggestions from existing names). Saved with the product in one transaction; blank rows are skipped, a half-filled row is rejected.
- Shown on the product page as a "Specifications" list (Arabic falls back to English). They do not affect price or stock: options the customer picks stay as Variations. Tests: `ProductSpecTest` (written, not run).

## 2026-12-12 (admin panel and account/profile frontend; not committed)

- Admin design system: `.adm-*` component layer in `resources/css/app.css` (cards, buttons, inputs, badges, tables, alerts, menu items). Admin layout rebuilt: ink sidebar with grouped, permission-aware navigation (built from the existing gates), active state, mobile top bar and drawer, user block with logout, page header with an `actions` slot.
- New components: `x-admin.stat` (KPI card), `x-admin.row-actions` (keyboard-accessible row menu), `x-admin.order-status` (status badge), `x-account-nav`; palette-styled pagination view (`vendor/pagination/tailwind`).
- Dashboard: "Needs attention" KPIs, orders today / this month (cancelled excluded, shop timezone), recent orders and latest enquiries, catalogue KPIs. Each block still follows its gate. Read-only queries only; no revenue figure (no agreed definition).
- Every admin module restyled to the same system (orders, products incl. variations and images, categories, attributes, customers, enquiries, reviews, banners, pages, delivery areas, settings). Filter bars are now cards with labels and a Clear link; Edit/Delete moved into the row menu. Routes, forms, validation, confirms and authorization are unchanged.
- Customer account: profile is now an account page on the storefront layout (overview figures, personal details, recent orders, delivery address, wishlist link, password, delete account with modal). Orders and wishlist pages share the account navigation. `/dashboard` renders on the storefront layout. Shared form components (`text-input`, labels, buttons) use the brand palette.
- Delivery address is read-only and comes from the last order, as it fills checkout (DECISIONS: no saved-addresses feature). No address book was built.
- New strings in `lang/en.json` and `lang/ar.json` (Arabic needs native review). Tests: `tests/Feature/AdminProfileUiTest.php`.

## 2026-12-12 (mobile-first pass; not committed, awaiting manual check)
- Hero background: a dark, warm-lit gym picture (`public/images/hero/gym-hero.webp` 2000x1000 about 19 KB, `gym-hero-mobile.webp` 900x1200 about 12 KB) is used when the active banner has no image of its own; a banner's own desktop/mobile image replaces it. Full-width `object-cover`, a darker gradient for text, first image `fetchpriority=high`. The background lives in `partials/hero-media.blade.php`, so switching to video later is turning on `HERO_VIDEO`. **The two stock images are generated placeholders (illustrated rack, bench and barbell), not photographs.** Replace them, or upload a real photo as the banner image in Admin > Homepage banners.
- Update: the homepage banner is a picture for now. Video is built but switched off (`HERO_VIDEO=true` in `.env` turns on the admin video fields and playback). The new hero video columns stay in the schema.
- Shell: `viewport-fit=cover`; compact 56px header (menu, wordmark, search, cart; account and wishlist move to the menu and tab bar on phones); accessible slide-in menu (opens from the start edge, so from the right in Arabic; focus moves in and back, Escape and backdrop close it, page behind is inert and does not scroll); fixed phone tab bar (Home, Shop, Wishlist, Cart, Account) that respects the home-bar safe area. The tab bar is replaced by a sticky bar on the product page and the checkout (`<x-store-layout :bottom-nav="false">`).
- Touch: icon buttons, filter chips, variant buttons, steppers and form fields are at least 44 px; text inputs are 16 px on phones (no iOS zoom). Product-card heart is a 44 px target with a 36 px visual.
- Homepage hero shows one banner (the active one with the lowest sort order; no carousel, owner decision). It can be an image or a muted looping video with the desktop image as its poster and an optional lighter phone video. The video loops silently, pauses in a hidden tab, and does not autoplay or download with reduced motion or data-saver (poster shown instead). No active banner still shows the default heading. The full logo moved to a small corner mark on tablet and up.
- Admin > Homepage banners: video and phone video upload (MP4/WebM, 20 MB, `config('sportfit.hero_video_max_kb')`), "remove video", Type column; files are deleted on replace, remove and delete.
- Upload limits: new `docker/php/uploads.ini` (24 MB upload, 28 MB post) copied by both Dockerfiles; nginx `client_max_body_size` raised to 30M. **The dev image must be rebuilt (`docker compose build app`) for PHP to pick this up.**
- Schema (baseline migration edited, needs `migrate:fresh --seed`): `hero_banners.video`, `hero_banners.video_mobile`.
- Homepage: categories are a swipe row on phones (grid from tablet); featured tabs scroll sideways; tighter spacing and type scale.
- Product list: filters open as a bottom sheet on phones (Filters button with active count, Apply and Clear in the sheet, Esc and backdrop close); chips with dropdowns from tablet up; sort stays in the toolbar. The page needs JavaScript for filters on phones (sort and search still work without).
- Product page: swipeable gallery with counter and sideways thumbnails; sticky bottom bar on phones (price, option, quantity stepper, Add to Cart) submitting the same form (`form="add-to-cart"`).
- Cart: stacked cards with 44 px actions and a total plus Checkout bar that stays above the tab bar. Checkout: single column; total and Place order bar fixed at the bottom on phones; summary stays beside the form from tablet up.
- Orders, track, wishlist, support pages, sign-in pages: spacing, full-width buttons, safe areas.
- Admin: phone top bar with a drawer menu; orders, products, customers, enquiries, categories, support pages, attributes and banners lists turn into labelled cards on phones (`.table-stack` + `data-label`), tablet and up keep tables; filter bars stack; modal respects the bottom safe area.
- Arabic: only logical classes (ms/me/start/end, `rtl:` flips for arrows and slide-in direction); a test scans storefront views for physical left/right classes. 19 new strings added to `lang/*.json` (Arabic wording needs native review).
- Tests added (not yet run, no PHP in the build sandbox): `MobileResponsiveTest`. Vite production build passes.

## 2026-12-12 (step 6: online payments, gateway-neutral)
- Payment layer that does not depend on a provider: a `PaymentGateway` interface (create payment page, verify webhook, look up status), a `PaymentManager`, and a development-only `fake` driver (ignored in production). With `PAYMENT_GATEWAY` empty the shop is cash-on-delivery only, exactly as before. A real driver (MyFatoorah, Tap, KNET...) is one new class once the business chooses a provider.
- Online checkout (only when a gateway is configured): the customer picks "Pay online"; the order is created as Pending Payment, stock is reserved for 30 minutes (`PAYMENT_HOLD_MINUTES`), and the customer is sent to the gateway. Customer and staff emails are sent only once payment is confirmed.
- Every gateway result (webhook, customer return, reconcile job) goes through one place and is applied exactly once: each event id is stored under a unique constraint, a payment is confirmed once, repeats and second events change nothing and send no second email.
- Webhook `POST /webhooks/payments` (signature checked, no CSRF, throttled). Genuine repeats answer 200; bad signatures 400; no gateway configured 404.
- Safety cases: wrong amount is not confirmed and staff are emailed; payment arriving after the hold expired keeps the order cancelled, stock stays released, and staff are emailed to refund or re-create it; failed payments can be retried from the order page while the hold runs.
- Holds: `payments:expire-holds` (every minute) asks the gateway one last time, then cancels unpaid online orders and releases the stock; `payments:reconcile` (every 5 minutes) picks up payments whose webhook never arrived. A new `scheduler` container in docker-compose runs them. The order page also checks the gateway when the customer comes back.
- Admin: unpaid online orders can only be cancelled; "Mark cash received" is for cash-on-delivery orders only; the order page shows payment method, gateway and hold deadline.
- Schema (baseline migration edited, needs `migrate:fresh`): `orders.hold_expires_at`.
- Tests: option hidden without gateway, hold and redirect, webhook idempotency and signatures, amount mismatch, retry, expiry and stock release, missed webhook, late payment, order-page check, admin guard, commands, fake driver blocked in production.

## 2026-12-12 (step 5: orders admin, reviews, enquiries, invoices)
- Admin orders (Owner and Order Staff): list with search (order number, name, email, phone), status and date filters; order page with items, totals, customer and address, payment, full status history (who changed it) and a status form that offers only valid next steps. Shipping can carry a tracking number; every change emails the customer. "Mark cash received" works once, after delivery. Cancelling, returns and refunds remain manual.
- Customers (Owner and Order Staff): read-only list and detail with their orders; staff accounts are not listed.
- Dashboard: counts for new orders, ready to ship, reviews waiting, new enquiries.
- Reviews: anyone can submit (name, email, 1-5 stars, text, up to 3 JPG/PNG photos of 2 MB). Every review is held until Owner/Order Staff approve it. "Verified Buyer" = the reviewer's email matches a delivered order containing that product; it is re-checked at approval. Approved reviews and the average rating show on the product page, product cards and homepage shelves (stars hidden when a product has no reviews). Deleting a review removes its photos.
- Enquiries: public Contact page (general enquiry or callback request, with the product captured from a product page), spam honeypot and throttle; admin inbox with status New/Contacted/Closed and notes; staff are emailed on arrival (same address as new-order emails). No automated quotations.
- Invoices: printable invoice page (use the browser's Print / Save as PDF) for staff from the order page and for customers from their private order link. Number = order number, no tax, KWD, cash on delivery. Shop name, address, phone and email come from Owner Settings. No logo yet; no PDF library added.
- Schema (baseline migrations edited / new, needs `migrate:fresh`): `reviews` gained `reviewer_name` and `reviewer_email`; new `enquiries` table.
- Tests: order admin, status flow and stock, cash received, customers, reviews and moderation, Verified Buyer, ratings, enquiries, invoices, settings.

## 2026-12-12 (step 4: checkout)
- Checkout page for guests and logged-in users: name, phone (Kuwait, 8 digits), email (required), delivery area, block, street, house/building, landmark, notes. Cash on delivery only; the payment block is ready for a gateway in Step 6. Logged-in users get their last order's details pre-filled (replaces saved addresses; the `addresses` table stays unused).
- Delivery areas: new `areas` table seeded with a draft list of Kuwait governorates and areas (fees all 0.000, Arabic names included). Owner-only screens to edit each fee, switch areas on/off, add/delete, and set one fee for a whole governorate. Replaces the old shipping rules. No free-delivery threshold and no minimum order.
- Orders: stock is reserved with row locks when the order is placed and deducted only when it is marked Shipped; cancelling before shipping releases the reservation. Available stock = on-hand minus reserved (storefront, cart and admin all use it). Statuses: Pending Payment, Confirmed, Processing, Shipped, Delivered, Cancelled (forward-only; cancel only before Shipped). COD orders start Confirmed. Every change is stored in the status history.
- Double-submit safe: each checkout form carries an idempotency key with a unique database constraint; the same key always returns the same order.
- Order pages: confirmation/status page through a private link, guest lookup by order number + email (throttled, generic miss message), "My orders" for logged-in users.
- Emails (queued): customer confirmation, customer status change (in the order's language), staff new-order email. Staff address is an Owner setting; if empty, the Owner's login email.
- New Owner-only Settings screen (staff order email, max images per product).
- Removed: Razorpay webhook controller/service/route/config and env keys, shipping rules, OversellException.
- Schema (baseline migrations edited, needs `migrate:fresh`): orders gained `email`, `locale`, `access_token`, `idempotency_key`, `currency`, `shipping_block`, `stock_status`, `area_id` (guest_email/guest_phone removed); product_variants gained `reserved_quantity`; new `areas` table.
- Tests: checkout (guest/user), idempotency, oversell, reservation/release/deduction, status rules, emails, tracking lookup, area admin.
- Not yet: admin screens for staff to change order status (Step 5; `OrderService::changeStatus` is ready).

## 2026-12-12 (step 3: storefront)
- Cart works for guests (30-day cookie token) and users; guest cart merges into the account cart on login/register, capped at stock. Cart never reserves stock (reservation is Step 4). Items that become unavailable are flagged; header shows an item count.
- Homepage: hero banner, category grid and Featured / New Arrivals / Best Sellers shelves (empty shelves hidden).
- Owner-only admin screen for homepage banners (English + Arabic text, desktop and mobile image, link, order, on/off). Banner table gained Arabic columns and sort order (baseline migration edited, needs `migrate:fresh`).
- Product page: image gallery, variation picker with live price and stock, quantity, related products. Listing and homepage share one product card.
- New storefront layout with header (language switch, cart, account) and footer (contact details are a placeholder).
- Order lines now always store an English variation label.
- Checkout button is disabled until Step 4.
- Tests: guest cart, merge, stock limits, ownership, homepage and banners.

## 2026-12-12 (step 2: admin panel)
- Admin layout (English, role-aware menu) and dashboard with catalogue counts, low-stock and out-of-stock numbers.
- Categories: English + Arabic name/description, sort order, active/hidden; cannot delete a category that has products.
- Products: searchable, filterable (category, low/out of stock), paginated list; add/edit with English + Arabic text, slug, flags (available, hidden, featured, best seller, new arrival).
- Variations: admin-managed attributes (Weight, Colour, Size...) with Arabic values; each variation has its own SKU, price (typed in KWD, saved as fils), stock and low-stock level; one value per attribute.
- Images: upload (JPG/PNG/WebP, 2 MB each), delete, reorder, choose main; limit 8 per product (setting `max_product_images`); stored on the local `public` disk, switchable to Cloudflare R2 through `PRODUCT_IMAGE_DISK`.
- Storefront: hidden products are not shown; Arabic text with English fallback; product images; "Out of Stock" labels; variation labels in cart and orders.
- Schema (baseline migrations edited, needs `migrate:fresh`): `name_ar`/`description_ar` columns; removed pickle-shop fields (ingredients, shelf life, storage, seasonal) and variant `weight`; `order_items.weight` is now `variant_label`; new attribute tables; trigram search indexes on PostgreSQL.
- Removed the pickle demo seeders; added a local-only demo catalogue seeder.
- Access: Owner and Product Manager manage the catalogue; Order Staff get 403.
- Tests: category, product, variation, attribute, image and storefront tests added.

## 2026-12-12 (step 1: foundation)
- Currency: prices are whole fils (1 KWD = 1,000 fils), shown with 3 decimals through App\Support\Money; rupee symbol removed; payments currency defaults to KWD.
- Cash on delivery is the default payment method (no gateway fields).
- Roles: users.role (owner / product_manager / order_staff) replaces is_admin; gates; `role:` middleware; placeholder English-only /admin page; local Owner seeder.
- Language: storefront under /en and /ar, locale middleware, RTL layout and Arabic font, language switch, lang/en.json and lang/ar.json (Arabic UI strings need business review).
- Fixed: all baseline migrations created `id` without auto-increment (now `$table->id()`); registration and profile used a missing `name` column (now first_name / last_name).
- Replaced the Laravel welcome page with a SportFit placeholder; removed "Our Pickles" wording.
- Tests: Money, locale and admin-access tests added; existing Breeze tests updated for /en prefixes.

## 2026-12-12 (setup)
- Cloned the repo and got it running in Docker.
- Fixed composer.lock (missing league/flysystem-aws-s3-v3) and the duplicate gateway columns migration.
- Renamed Rasova to SportFit in config, compose files and README; order number prefix SPF-.
- Removed tax / GST support (model, tables, columns, checkout logic).
- Added project docs and CLAUDE.md.

## 2026-12-12 (frontend design, part 1)
- New brand look: red/black/sand colours, Montserrat, dark header with search and icons, dark footer with shop contact details, logo SVG, reusable button and heading classes.
- Homepage redesigned: hero with logo, category cards (image or fallback tile), two promo banners, featured products with category tabs, trust row. `Category::image_url` accessor added.
- Arabic and English strings added for the new labels (Arabic needs business review).

## 2026-12-12 (frontend design, part 2: remaining storefront work)
- Product list page: breadcrumb, title and count, category description, Type / Price / Availability filters, sort (newest, price both ways, name both ways), "Show more" (loads the next page as JSON; the link still works without JavaScript), Arabic plural count.
- New product card: wishlist heart, rating, price, Add to Cart for single-variation products or Choose options, Out of Stock label.
- Wishlist: heart on cards, My wishlist page, header heart with count, guests are sent to log in and the product is saved afterwards. `WishlistService`, unique constraints on wishlists and wishlist_items.
- Support pages: Delivery, Installation, Warranty, FAQs, About. English + Arabic text editable by the Owner (Admin > Support pages), seeded as empty drafts, shown in the footer only when published. Arabic columns added to `pages`.
- Get a quote: `quote` enquiry type with company name; staff inbox and email show it; linked from the header (Commercial), footer and homepage.
- Category image upload in the admin category form (replace, remove, 2 MB, JPG/PNG/WebP).
- Validation: new `App\Support\Input` rules (names, address lines, Kuwait phone, tidy/clean helpers) used by checkout, contact/quote, registration and profile; HTML attributes (required, pattern, maxlength, autocomplete, inputmode) on the forms. Checkout phone must be a Kuwait number starting 2, 5, 6 or 9. Emails are lower-cased at checkout.
- Fixes: order number is checked for clashes before saving; `[x-cloak]` CSS was missing, so hidden panels could flash; guest/auth/admin layouts now load Montserrat and the SportFit logo; language switch readable on light and dark backgrounds.
- Accessibility: skip link, visible focus ring, aria-labels on icon buttons, aria-live for the product count, role=alert on error boxes.
- Schema edited in baseline migrations (needs `migrate:fresh --seed`): pages.title_ar/content_ar, enquiries.company, unique wishlist rows.
- Tests added: ProductListingTest, WishlistTest, SupportPagesTest, QuoteRequestTest, Admin/CategoryImageTest, InputValidationTest. NOT YET RUN (no PHP in the assistant's sandbox); the owner runs the suite.
