# N9NE Bitcoin Payments for WooCommerce

Accept Bitcoin through N9NE hosted checkout. The plugin creates payment sessions through N9NE, redirects the shopper to the hosted checkout, verifies signed `payment.received` webhooks and periodically reconciles pending orders against the N9NE session status API.

## Requirements
- WordPress 6.4+
- WooCommerce 8.0+
- PHP 8.1+
- N9NE Developer application and API key with `payment_requests:write` and `payment_requests:read`

## Installation
1. In WordPress, open **Plugins → Add New Plugin → Upload Plugin**.
2. Upload `n9ne-bitcoin-woocommerce-1.0.0.zip` and activate it.
3. Open **WooCommerce → Settings → Payments → N9NE Bitcoin**.
4. Set the N9NE application URL, Developer API secret key and webhook signing secret.
5. Enable the gateway and save.
6. In the matching N9NE Developer application, register `https://YOUR-STORE.example/wp-json/n9ne-bitcoin/v1/webhook` for `payment.received`.

Use `https://n9ne.site` as the N9NE API URL unless your N9NE deployment uses another application host. Do not use the AFRIK API host.

## Test and live environments
Start with a Testnet4 Developer key. The plugin does not send a network override. N9NE/AFRIK binds the environment to the Developer API key. Use a Mainnet key only after live access has been approved.

## Security
- API and webhook secrets are stored in WooCommerce gateway settings and are used only in server-side requests.
- The plugin communicates with N9NE only. It never calls AFRIK directly and contains no internal N9NE-to-AFRIK token.
- Webhooks are validated against the raw request body using HMAC-SHA256 over `timestamp + "." + raw_body`, with a five-minute timestamp tolerance.
- A webhook is not trusted as the final payment state. The plugin re-fetches the payment session from N9NE before completing an order.
- Only `completed` and `overpaid` statuses complete an order. Mempool detection or a browser redirect never completes an order.
- Event IDs are deduplicated. Scheduled reconciliation checks up to 20 pending/on-hold orders every ten minutes.
- Checkout destinations must be HTTPS and share the configured N9NE host.
- No custom WordPress payment tables are created. Session identifiers are stored as WooCommerce order metadata, compatible with HPOS.

## Limitations
Refunds are not automated. Late payments and `review_required` statuses remain on hold for merchant/operations review. Store operators should test the full order, webhook and reconciliation journey before enabling live payments.
