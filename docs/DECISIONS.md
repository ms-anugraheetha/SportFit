# Decisions (approved decisions are LOCKED; changes need explicit owner approval)

## Product and catalogue
- Product variations: configurable attributes (size, colour, weight, etc.). Each variation has its own SKU, price and stock. Admins manage attributes and variations.
- Pricing: line total = unit price x quantity. No bulk discounts.
- Bulk / gym buyers use the enquiry route (the quote form is switched off since 2026-12-27): contact customer service, or leave a phone number and details for a callback. Admins manage and respond. No automated quotations or PDFs for now.
- Product images: admins and Product Managers can upload, edit, delete, reorder and choose the main image. Limit 8 per product (configurable).
- Out-of-stock products stay visible with an "Out of Stock" label. Purchasing disabled, no backorders.
- Bulk import (approved 2026-12-20): CSV and Excel (.xlsx) through `openspout/openspout`. One row per variation; SKU is the unique key (existing SKU updates, new SKU creates). Blank cells leave values unchanged. Rows with the same product slug (or name) form one product. Categories and attributes must exist; new attribute values are created. Images are not imported. Preview before saving; the import runs on the queue worker; files are private and kept 30 days. Admin screens stay English; Arabic product content is supported.
- Subcategories (approved 2026-12-21): two levels only, Category > Subcategory (`categories.parent_id`). A product has one category, main or sub; a main category page includes its subcategories' products. Homepage tiles show main categories only; subcategories (with a round photo) are listed under their main category in the Type filter, whose entries open the category directly without an Apply button (owner, 2026-12-21). Admin shows subcategories indented under their parent with a "Parent category" box; the product form groups them; import accepts a subcategory name, slug or "Main > Sub". Hiding a main category hides its subcategories; a main category can't be deleted while it has subcategories or products. Only subcategories with at least one visible product appear on the shop. Dashboard category revenue rolls up to main categories, with a switch to subcategories or products. Starting list (owner's screenshots): Cardio (Treadmills, Elliptical Cross Trainers, Exercise Bikes, Rowing Machines, Climbmill & Stepper, Fitness Subscription, Rebounders), Strength (Strength Training, CrossFit & HIIT), Free Weights (Benches & Racks, Dumbbells, Kettlebells, Weight Balls and Bags, Storage Racks, Weight Plates, Barbell), Accessories (none yet). Added by an additive migration, no database reset.
- Reviews: anyone can review, all moderated before publishing. Verified purchases get a "Verified Buyer" badge.

## Language, region and money
- URLs /en and /ar. English is the default, with a manual Arabic switch (flag button in the top corner). Keep the current page on switch when a translation exists. Proper RTL for Arabic.
- Admin panel is English only (approved 2026-12-12).
- Price in KWD, stored as whole fils with 3 decimals (approved 2026-12-12).

## Accounts and roles
- Customers: email + password, guest checkout allowed. Design so phone numbers and SMS login can be added later.
- Admin roles: Owner (full access, all settings), Product Manager (products, categories, inventory, pricing), Order Staff (orders and customer enquiries, can view customer details). Sensitive settings restricted to Owner.
- Admin panel: custom-built in Blade (not Filament). Everything customisable from it.
- Staff accounts (approved 2026-12-28): the Owner adds staff, changes roles and switches access off in Admin > Staff. New staff choose their password from an emailed link; until email is set up, the Owner sets a temporary password.

## Checkout, delivery and orders
- Payments: a gateway handling all payment types, connected later (provider not chosen). **Launch is online payment only (owner, 2026-12-29; replaces "Cash on delivery available at launch"):** an order goes to staff only once it is paid, so the shop cannot launch without a payment provider. Cash on delivery is an Owner-only switch in Settings, on for testing and switched off once online payment works. It cannot be switched off while no provider is connected. No quantity limit per order.
- Delivery: each area has its own fee that replaces the governorate fee. Admins can edit fees and disable areas. Start from a standard list of Kuwait areas, editable by admins and verified by the business before launch.
- No tax / VAT. Order invoices wanted; format to be confirmed with the business.
- Order statuses: Pending Payment -> Confirmed -> Processing -> Shipped -> Delivered. COD orders start as Confirmed. Admin and Order Staff update statuses manually. Customers can see the latest status on the website.
- Cancellations, returns and refunds are handled manually through customer service, with notes in the admin panel. Online refunds go through the gateway once integrated.

## Stock
- Reserve stock at checkout. COD reserves immediately; online payments hold for 30 minutes and release if payment fails or expires.
- Stock is deducted only once, when an order is marked Shipped.

## Notifications
- Email collected for every order (guests too). Customers get an order confirmation and an email on every status change. Staff are emailed on new orders. Orders and callback requests appear in the admin panel.
- Email (approved 2026-12-28, replaces "Gmail SMTP for testing only"): Gmail SMTP for staging and the live site, with Railway on the Pro plan because lower plans block SMTP. The provider stays configurable through the `MAIL_*` variables. SMS and WhatsApp are future enhancements.

## Reliability
- Idempotency across order, payment, webhook, stock and refund flows: checkout idempotency keys with DB unique constraints, unique gateway event IDs, stock reserved once per order, refund tracking with provider references, deduplicated status history and emails.
- Payment confirmation: webhook + return-page verification + scheduled reconcile job.
- Automated tests for duplicates and concurrency.
- Infrastructure: "small now, room to grow" (Redis queue/cache with a separate worker).
- Backups (approved 2026-12-29): a nightly copy of the live database in a private Cloudflare R2 bucket, outside Railway, newest 30 kept.

## Database and git
- Fresh, clean schema. No Rasova data or legacy structures preserved.
- Real work on branch sportfit-kw from main. kuwait-adaptation is reference only.

## Step 2: admin panel (approved 2026-12-12)
- Arabic content lives in separate `name_ar` / `description_ar` columns; Arabic pages fall back to English when the Arabic is empty.
- The old variant `weight` column is removed; Weight, Colour, Size etc. are admin-managed attributes with values per variation.
- Search for 1,000+ products uses PostgreSQL trigram indexes (name, name_ar, SKU).
- Product images are built against the local `public` disk first; Cloudflare R2 is wired later by changing `PRODUCT_IMAGE_DISK`. Limit 8 per product.
- Owner and Product Manager manage the catalogue; Order Staff cannot.

## Step 4 (checkout), approved 2026-12-12
- Kuwait's six governorates and main areas are seeded as a draft list; the business verifies it and sets each area's fee (all start at 0.000).
- New-order staff email goes to an Owner-editable setting; if empty, the Owner's login email.
- No minimum order. The fee is set by area (free delivery from an Owner-set amount was added 2026-12-27, see below).
- Saved addresses (approved 2026-12-23, replaces "pre-fill from the last order instead of a saved-addresses feature"): logged-in customers keep up to 10 addresses (`sportfit.max_saved_addresses`) with an optional label and one default, and pick one at checkout or type a new one and tick "Save this address". With nothing saved, checkout is still pre-filled from the last order. Guest checkout is unchanged. Orders keep their own copy of the address. An address in a disabled area stays saved, but the customer must choose an active area.
- Guests find orders by private link, or by order number + email.
- Guests pressing Checkout first choose guest, log in or create an account (approved 2026-12-24). Guest checkout stays allowed; logged-in customers skip the choice.

## Launch scope from the client (approved by the owner 2026-12-27)
- No quotes for gyms, businesses or home gyms for at least the first 6 months: the quote form and Commercial links are hidden by an Owner switch, not deleted. Callbacks stay.
- The homepage "Create your home gym" panel is hidden for launch too (owner, 2026-12-28). It uses the same switch, so both panels return when quotes are turned on.
- The shop does not mention setting up gyms or commercial quotes anywhere (owner, 2026-12-28).
- Free delivery from an amount the Owner sets, in every area. Empty means off. This replaces "No free-delivery threshold" in Step 4; there is still no minimum order.
- No offers or discounts for at least the first 6 months.
- Brands are in: optional on a product, with a shop filter and sort. This replaces "Brands are left out for now".
- Skeleton placeholders while pages, "Show more" and product photos load.

## Step 5 (orders admin, reviews, enquiries, invoices), approved 2026-12-12
- Tracking number is free text (no courier integration).
- Reviews: up to 3 photos, JPG/PNG, 2 MB each. Moderation by Owner and Order Staff. Verified Buyer needs a logged-in reviewer (changed 2026-12-28, approved by the owner as a security fix): a delivered order with the product, placed from their account or with their verified email, re-checked at approval. Guests can still review, without the badge.
- Invoice number = order number. Invoice is English; Arabic later if the business wants it. Delivered as a print-friendly page (Print / Save as PDF) so no new package is needed; a real PDF can be added later.
- Enquiries and callbacks go to the same staff email as new orders.

## Step 6 (online payments)
- Built provider-neutral because no gateway has been chosen; cash on delivery is the only option until `PAYMENT_GATEWAY` is set.
- Online orders hold stock for 30 minutes; unpaid orders are then cancelled automatically. A payment that arrives after cancellation is never auto-confirmed: staff are emailed to refund or re-create it.
- Wrong-amount payments are never auto-confirmed.

## Frontend design (approved 2026-12-12, plan accepted by the owner)
- Brands were left out at first (added 2026-12-27, see "Launch scope from the client"). No mobile-specific designs. Product, cart, checkout and order pages only get the new colours and fonts.
- "Type" filter means category. Support pages (Delivery, Installation, Warranty, FAQs, About) are a fixed set the Owner edits in English and Arabic; they start as hidden drafts. Quote requests reuse the enquiries inbox.
- Phone rule at checkout: Kuwait number, 8 digits, starting 2, 5, 6 or 9 (country code optional). No postal code is collected.

## Mobile-first pass (2026-12-12, applied by the architect under the owner's brief; owner may change)
- "The hero should be a video carousel" was first applied as a carousel; the owner then decided one video is enough and no carousel. The hero shows the first active banner (image, or a short muted looping video with a poster), managed on the existing Homepage banners screen.
- Hero video is stored on the product-image disk (R2 in production). Cap 20 MB per file, MP4 or WebM, no sound, no server-side transcoding.
- 2026-12-20: the owner asked for a short premium video in the hero and approved a built-in stock clip (Pexels 6389055, weight plates in a dark gym, about 10 s). Video is now on by default (`HERO_VIDEO` defaults to true). The stock clip plays when the active banner has no picture or video of its own (or none is active); a banner's uploaded picture or video replaces it.
- Phones get a fixed tab bar (Home, Shop, Wishlist, Cart, Account); product and checkout pages use their own sticky purchase bar instead.
- Filters become a bottom sheet on phones; admin lists become labelled cards on phones. Desktop layouts are unchanged in behaviour.
- Storefront views must use logical direction classes (ms/me/ps/pe/start/end); a test enforces this.

## Support button (approved by the owner 2026-12-24)
- A round button with a headset icon on the shop pages dims the page and opens a dark panel with two tabs: "Contact details" (phone, WhatsApp, email) and "Send a message", which leads to the contact page (owner's reference screenshots, 2026-12-28). No form inside the panel. It is not shown on checkout.
- The WhatsApp option is only a link that opens a chat. WhatsApp notifications are still a future enhancement.

## Dashboard (2026-12-13, applied by the architect; NEEDS OWNER APPROVAL)
- Revenue ("sales") = order totals including delivery, for Confirmed, Processing, Shipped and Delivered orders, counted on the day the order was placed in the shop's timezone (Asia/Kuwait). Cancelled and Pending Payment orders are excluded. COD orders count when placed, not when cash arrives; "money received" (paid payments, excluding cancelled orders) is shown separately.
- Refunds are manual and not recorded, so they are not subtracted. An order refunded but not cancelled still counts.
- Average order value = revenue / counted orders. Category sales and best sellers use item totals (no delivery).
- Comparisons use the same elapsed time of the previous period (today so far vs yesterday up to the same time).
- Week starts on Sunday (`WEEK_STARTS_ON`). "Needs processing" = Confirmed. A Confirmed order older than 24 hours (`STALE_ORDER_HOURS`) is flagged.
- Who sees what: money figures Owner only; orders, action centre and activity Owner + Order Staff; stock and product lists Owner + Product Manager; customers Owner + Order Staff (buyer spend Owner only).
- Admin stays English-only (locked decision), so the dashboard is English only; Arabic/RTL for the admin would need your approval to reverse that decision.
- Not provided because the data does not exist: inventory valuation (no cost price), refunds, a full audit trail (the `audit_logs` table exists but nothing writes to it).
- Dashboard charts (2026-12-13, same approval needed): grouping the revenue/orders trend by day, week or month is a view choice only and never changes revenue rules. Weekly buckets start on `WEEK_STARTS_ON` (Sunday by default); partial first/last weeks and months are shown as they are, not prorated. No chart library is used.

## Account security (approved by the owner 2026-12-24)
- Passwords: customers 8+ characters, staff 12+, with a letter and a number, and not in known data leaks (Have I Been Pwned).
- Unverified customers can use everything and only see a reminder to verify their email.
- Reset pages never reveal whether an account exists. Changing or resetting a password logs out other devices.
- Public forms: each has its own limit per customer, with a higher ceiling per IP address against bots.
- Second login step (approved 2026-12-29): required for every staff account, with an authenticator app. Backup codes, an Owner reset and a server command cover a lost phone, so it never depends on email. Customers do not have it.
- Browser rule (approved 2026-12-29): scripts run only from the site's own files. Anything loaded from another site must be added to `App\Support\ContentSecurityPolicy` first.
- Login limits (approved 2026-12-29): per email and connection, per connection, and per account. A browser that logged in to the account before is never locked out by strangers.

## Error pages, search basics and error alerts (plan approved by the owner 2026-12-29)
- Error pages in English and Arabic, admin errors in English. An expired form returns to the form instead of showing an error page.
- Search basics: sitemap, linked English and Arabic pages, one main address per page, private pages kept out of search, product data for Google, sharing previews.
- Error alerts through Sentry's free plan, with form contents, cookies and customer details switched off.
