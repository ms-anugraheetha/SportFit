# Project context

SportFit is a premium fitness-equipment e-commerce website for customers in Kuwait.
It serves individual customers and gyms / larger facilities.

- Code base: adapted from an earlier Laravel shop (Rasova, an Indian shop). Rasova is a separate, untouched repo.
- Stack: PHP / Laravel 13, Blade, PostgreSQL. Local development runs in Docker (docker-compose.yml). Production on Railway.
- Product images: Cloudflare R2.
- Languages at launch: English (default) and Arabic (RTL), written by the business. The admin panel is English only.
- Currency: KWD, stored as whole fils (1 KWD = 1,000 fils), shown with 3 decimals.
- Scale target: 1,000+ products.
- Delivery: Kuwait only at launch; keep the architecture open for future international expansion.
- No tax / VAT on orders.
