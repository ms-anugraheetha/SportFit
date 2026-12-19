// SportFit evening load test (peak-hours readiness, part 5). Runs in Docker, nothing to install:
//
//   docker run --rm -i -e BASE_URL=http://host.docker.internal:8000 grafana/k6 run - < loadtest/evening.js
//
// (On Linux add --add-host=host.docker.internal:host-gateway.) Point BASE_URL at staging, never at production.
// One virtual visitor = one shopper: homepage, browse and filter, open products, sometimes add to cart and
// open the checkout. Ramps to 50 shoppers at once over 10 minutes.
//
// Pass mark: 95% of page loads under 500 ms, under 1% failed requests.
// "Add to cart" is limited to 60 a minute per IP address (throttle). Every shopper here shares your one IP,
// so those 429 answers are counted separately (cart_throttled) and are not failures.
import http from "k6/http";
import { check, group, sleep } from "k6";
import { Counter } from "k6/metrics";

const BASE = (__ENV.BASE_URL || "http://host.docker.internal:8000").replace(/\/$/, "");
const throttled = new Counter("cart_throttled");

export const options = {
  scenarios: {
    evening: {
      executor: "ramping-vus",
      startVUs: 0,
      stages: [
        { duration: "2m", target: 20 },
        { duration: "3m", target: 50 },
        { duration: "4m", target: 50 },
        { duration: "1m", target: 0 },
      ],
      gracefulRampDown: "30s",
    },
  },
  thresholds: {
    "http_req_duration{kind:page}": ["p(95)<500"],
    http_req_failed: ["rate<0.01"],
  },
};

// Accept 429 on add-to-cart as "not failed" (see the note at the top).
const cartResponses = http.expectedStatuses({ min: 200, max: 399 }, 429);

const pick = (list) => list[Math.floor(Math.random() * list.length)];
const page = (path, name) => http.get(`${BASE}${path}`, { tags: { kind: "page", name } });
const think = () => sleep(1 + Math.random() * 3);

export function setup() {
  const list = http.get(`${BASE}/en/products`);
  const slugs = [...new Set([...list.body.matchAll(/\/en\/products\/([a-z0-9-]+)"/g)].map((m) => m[1]))];
  const variants = [...new Set([...list.body.matchAll(/name="product_variant_id" value="(\d+)"/g)].map((m) => m[1]))];
  const categories = [...new Set([...list.body.matchAll(/[?&]category=([a-z0-9-]+)/g)].map((m) => m[1]))];
  if (slugs.length === 0) throw new Error(`No products found at ${BASE}/en/products: is the site up and seeded?`);
  return { slugs, variants, categories };
}

export default function (data) {
  const lang = Math.random() < 0.3 ? "ar" : "en";

  group("homepage", () => {
    check(page(`/${lang}`, "home"), { "home 200": (r) => r.status === 200 });
  });
  think();

  group("browse", () => {
    const category = data.categories.length ? `&category=${pick(data.categories)}` : "";
    const sort = pick(["newest", "price_asc", "price_desc", "name_asc"]);
    check(page(`/${lang}/products?sort=${sort}${category}`, "list"), { "list 200": (r) => r.status === 200 });
    if (Math.random() < 0.3) {
      check(page(`/${lang}/products?search=${pick(["bench", "rack", "dumbbell", "bike", "mat"])}`, "search"),
        { "search 200": (r) => r.status === 200 });
    }
  });
  think();

  group("product", () => {
    for (let i = 0; i < 1 + Math.floor(Math.random() * 3); i++) {
      check(page(`/${lang}/products/${pick(data.slugs)}`, "product"), { "product 200": (r) => r.status === 200 });
      think();
    }
  });

  // About 1 in 4 shoppers adds something and opens the checkout.
  if (data.variants.length && Math.random() < 0.25) {
    group("cart", () => {
      const product = page(`/${lang}/products/${pick(data.slugs)}`, "product");
      const token = (product.body.match(/name="csrf-token" content="([^"]+)"/) || [])[1];
      const add = http.post(`${BASE}/${lang}/cart`,
        { _token: token, product_variant_id: pick(data.variants), quantity: "1" },
        { tags: { kind: "action", name: "add-to-cart" }, responseCallback: cartResponses, redirects: 0 });
      if (add.status === 429) throttled.add(1);
      check(add, { "added (redirect back)": (r) => r.status === 302 || r.status === 429 });
      think();
      check(page(`/${lang}/cart`, "cart"), { "cart 200": (r) => r.status === 200 });
      check(page(`/${lang}/checkout`, "checkout"), { "checkout 200": (r) => r.status === 200 });
    });
  }
  think();
}
