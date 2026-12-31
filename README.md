# N9NE Bitcoin Payments for WooCommerce

Accept Bitcoin payments on your WooCommerce store through **N9NE hosted checkout**.

The N9NE Bitcoin Payments gateway connects WooCommerce stores to N9NE's Bitcoin payment infrastructure. It allows merchants to accept Bitcoin without operating their own Bitcoin node, managing wallet addresses, or integrating directly with AFRIK.

The plugin handles payment-session creation, shopper redirection, signed webhook verification, payment-status reconciliation and WooCommerce order updates.

**Official plugin download:**  
[Download N9NE Bitcoin Payments for WooCommerce](https://n9ne.site/downloads/woocommerce/n9ne-bitcoin-woocommerce-1.0.0.zip)

**N9NE website:** https://n9ne.site  
**N9NE Developer Portal:** https://n9ne.site  
**Payment gateway:** N9NE Bitcoin

---

## 1. How the integration works

The integration uses N9NE as the single interface between WooCommerce and AFRIK.

The payment flow is:

1. A shopper adds products to the WooCommerce cart and proceeds to checkout.
2. The shopper selects **N9NE Bitcoin** as the payment method.
3. WooCommerce sends a payment-session creation request to N9NE using the merchant's Developer API key.
4. N9NE validates the request, merchant application, permissions and payment details.
5. N9NE creates the payment session and returns a hosted checkout URL.
6. WooCommerce redirects the shopper to the N9NE hosted checkout.
7. The shopper completes the Bitcoin payment.
8. AFRIK processes and monitors the Bitcoin payment.
9. N9NE updates the payment-session status.
10. N9NE sends a signed `payment.received` webhook to the WooCommerce store.
11. The plugin verifies the webhook signature and retrieves the authoritative payment-session status from N9NE.
12. Once N9NE confirms that the payment is `completed` or `overpaid`, WooCommerce marks the order as paid.
13. If a webhook is delayed or unavailable, scheduled reconciliation checks the payment session again.

**Important:** WooCommerce never communicates directly with AFRIK. All merchant-facing payment operations go through N9NE.

---

## 2. Requirements

Before installation, ensure that the following requirements are met:

| Requirement | Minimum |
|---|---|
| WordPress | 6.4+ |
| WooCommerce | 8.0+ |
| PHP | 8.1+ |
| HTTPS | Required |
| N9NE account | Required |
| N9NE Developer application | Required |
| Developer API key | Required |
| Webhook subscription | Required |

The Developer API key must have these permissions:

- `payment_requests:write`
- `payment_requests:read`

The store must be publicly accessible over HTTPS so N9NE can deliver payment webhooks.

---

## 3. Download the plugin

Download the official ZIP from:

**https://n9ne.site/downloads/woocommerce/n9ne-bitcoin-woocommerce-1.0.0.zip**

Alternatively, visit the N9NE website and navigate to its WooCommerce integration or Developer integrations download section.

Always obtain the plugin from the official N9NE website or the official N9NE source repository. Avoid installing modified copies from untrusted sources.

---

## 4. Install the plugin

1. Sign in to your WordPress administration dashboard.
2. Navigate to **Plugins → Add New Plugin**.
3. Select **Upload Plugin**.
4. Upload `n9ne-bitcoin-woocommerce-1.0.0.zip`.
5. Select **Install Now**.
6. After installation, select **Activate Plugin**.

Once activated, the gateway should become available in WooCommerce payment settings.

Navigate to:

**WooCommerce → Settings → Payments → N9NE Bitcoin**

If the gateway is not visible, confirm that WooCommerce is active and that the plugin has been successfully activated.

---

## 5. Create a N9NE Developer application

Each WooCommerce store should have its own N9NE Developer application.

1. Sign in to your N9NE account.
2. Open the Developer Portal.
3. Navigate to **Applications**.
4. Create a new application.
5. Give the application a recognizable name, such as `My Store WooCommerce`.
6. Complete any application details required by N9NE.
7. Save the application.
8. Open the application details.

Keep the application associated with the store it represents. This makes it easier to manage API credentials, payment activity and webhook subscriptions.

---

## 6. Create a Developer API key

Inside the newly created application:

1. Open the API Keys section.
2. Create a new API key.
3. Select the Test or Sandbox environment for initial testing.
4. Grant the required permissions:
   - `payment_requests:write`
   - `payment_requests:read`
5. Create the key.
6. Copy the complete API secret immediately and store it securely.

The complete API secret may only be displayed once. If it is lost, generate a replacement key.

Never use the API key prefix in place of the complete secret.

Never publish the API secret in source code, screenshots, public repositories or browser-side JavaScript.

---

## 7. Register the WooCommerce webhook

Webhooks allow N9NE to notify your store when a payment event occurs.

The plugin exposes this webhook endpoint:

`https://YOUR-STORE.example/wp-json/n9ne-bitcoin/v1/webhook`

Replace `YOUR-STORE.example` with your actual WooCommerce domain.

To register the webhook:

1. Return to the N9NE Developer Portal.
2. Open the application created for your WooCommerce store.
3. Navigate to its Webhooks section.
4. Create a webhook subscription.
5. Enter your WooCommerce webhook endpoint.
6. Select the `payment.received` event.
7. Select the same environment as your Developer API key.
8. Save the webhook subscription.
9. Copy the generated webhook signing secret.

The signing secret is separate from the Developer API secret. Do not use one in place of the other.

The webhook subscription must belong to the same application and environment as the API key configured in WooCommerce.

**Registering a callback URL in an application profile does not necessarily create a webhook subscription. Confirm that the actual webhook subscription exists and is active.**

---

## 8. Configure the WooCommerce gateway

Navigate to:

**WooCommerce → Settings → Payments → N9NE Bitcoin → Manage**

Configure the following fields:

| Setting | Value |
|---|---|
| Enable N9NE Bitcoin | Enabled |
| Title | Bitcoin |
| Description | Pay securely with Bitcoin through N9NE. |
| N9NE API URL | `https://n9ne.site` |
| Developer API secret key | Your complete N9NE API secret |
| Webhook signing secret | Your N9NE webhook signing secret |
| Quote lifetime | 30 minutes |

Use `https://n9ne.site` as the application URL unless N9NE has provided a different application host for your deployment.

**Do not enter `https://api.n9ne.site` as the N9NE application URL.** That is the AFRIK API host, not the merchant-facing N9NE application host.

Save the settings.

Keep both secrets private. They are used by the server-side plugin and must never be exposed to shoppers.

---

## 9. Test environment and Bitcoin network selection

Always begin with a Testnet4 Developer API key.

The plugin does not allow shoppers or store operators to select a Bitcoin network during checkout. The environment is determined by the N9NE Developer API key.

| Developer API key | Bitcoin network |
|---|---|
| Test/Sandbox key | Testnet4 |
| Approved Live key | Mainnet |

This prevents a shopper from changing the payment network through a browser request or checkout form.

For initial testing:

1. Create a Test/Sandbox application key.
2. Configure that key in WooCommerce.
3. Register a webhook for the same Test/Sandbox application and environment.
4. Confirm the gateway is enabled.
5. Place a test order.
6. Select Bitcoin.
7. Complete the Testnet4 payment.
8. Confirm that N9NE recognizes the payment.
9. Confirm that the webhook reaches WooCommerce.
10. Confirm that WooCommerce marks the order as paid.

Do not use a Mainnet key until live access has been approved and the complete integration has been tested successfully.

---

## 10. Payment verification and WooCommerce order updates

The plugin does not trust a browser redirect or an incoming webhook alone as proof of payment.

The payment verification process includes:

1. Receiving the webhook.
2. Validating the webhook timestamp.
3. Validating the HMAC-SHA256 signature against the raw request body.
4. Checking the webhook event identifier.
5. Checking the expected payment network.
6. Retrieving the payment session from N9NE.
7. Confirming the authoritative payment-session status.
8. Updating the WooCommerce order only when the payment status is eligible for completion.

Only these payment statuses complete an order:

- `completed`
- `overpaid`

The following conditions do not independently complete an order:

- A shopper returning to the store.
- A successful browser redirect.
- Bitcoin transaction detection without final payment confirmation.
- An unsigned webhook.
- A webhook with an invalid signature.
- A payment session that remains pending.
- A payment session requiring manual review.

This protects merchants against false payment confirmations.

---

## 11. Automatic payment reconciliation

Webhook delivery can occasionally be delayed or fail because of network interruptions or temporary server unavailability.

To handle this, the plugin includes scheduled payment reconciliation.

The reconciliation process:

- Runs every ten minutes through WordPress Cron.
- Checks up to 20 pending or on-hold orders per execution.
- Retrieves the corresponding payment-session status from N9NE.
- Updates eligible orders when N9NE confirms payment.
- Leaves unresolved payments pending or on hold.

This provides a second payment-confirmation mechanism when a webhook is not received.

For reliable scheduled processing, the store should have a functioning WordPress Cron configuration. Stores with low traffic should consider configuring a real server cron job to trigger WordPress Cron regularly.

---

## 12. Security

The plugin uses server-side communication with N9NE.

Security measures include:

- Developer API secrets are stored in WooCommerce gateway settings.
- Webhook signing secrets are stored separately from API credentials.
- Secrets are not exposed to the shopper's browser.
- Webhook signatures use HMAC-SHA256.
- The signature is calculated over `timestamp + "." + raw_body`.
- Webhook timestamps have a five-minute tolerance.
- Event identifiers are deduplicated.
- Payment sessions are re-fetched from N9NE before order completion.
- Payment network consistency is checked.
- Checkout destinations must use HTTPS and match the configured N9NE host.
- No direct AFRIK API requests are made.
- No internal N9NE-to-AFRIK token is included in the plugin.
- No custom WordPress payment database tables are created.
- Payment-session identifiers are stored as WooCommerce order metadata.
- The plugin supports WooCommerce High-Performance Order Storage (HPOS).

Keep WordPress, WooCommerce, PHP and the plugin updated. Restrict WordPress administrator access and protect the server configuration and backups.

---

## 13. WooCommerce compatibility

The plugin supports:

- Classic WooCommerce checkout.
- WooCommerce Checkout Blocks.
- WooCommerce High-Performance Order Storage.
- WooCommerce order metadata for payment-session references.
- WordPress REST API webhook delivery.

The plugin does not create a separate payment database or maintain a separate customer wallet.

WooCommerce remains responsible for the store's order and product data. N9NE remains responsible for merchant payment-session management and payment status.

---

## 14. Refunds, late payments and manual review

The current integration does not automate Bitcoin refunds.

The following cases require merchant or operations review:

- Refund requests.
- Late payments.
- Underpayments.
- Payment sessions marked `review_required`.
- Payments that remain unresolved after reconciliation.
- Payment sessions that cannot be retrieved from N9NE.
- Network or webhook configuration errors.

Do not manually mark an order as paid simply because a shopper claims to have sent Bitcoin. Confirm the payment through N9NE first.

Refunds must be handled through the merchant's approved operational process.

---

## 15. Troubleshooting

### N9NE Bitcoin does not appear at checkout

Check that:

- WooCommerce is active.
- The N9NE plugin is active.
- The gateway is enabled.
- The store currency and checkout configuration are supported.
- There are no PHP errors preventing gateway registration.

### API authentication fails

Check that:

- The correct N9NE application URL is configured.
- You entered the complete Developer API secret.
- The API key is active.
- The API key belongs to the correct application.
- The key has `payment_requests:write` and `payment_requests:read`.
- The API key environment matches the registered webhook environment.

Do not use the API key prefix as the full API secret.

### Webhook verification fails

Check that:

- The webhook endpoint is publicly accessible over HTTPS.
- The webhook subscription exists in the N9NE Developer Portal.
- The correct event is subscribed.
- The signing secret matches the configured webhook signing secret.
- The webhook belongs to the same application and environment as the API key.
- Your server is not modifying the incoming request body.
- Your server clock is accurate.

### Orders remain pending

Check that:

- The shopper completed the payment.
- N9NE has updated the payment session.
- The payment status is `completed` or `overpaid`.
- The webhook was delivered successfully.
- WordPress Cron is functioning.
- The plugin can retrieve payment sessions from N9NE.

### Checkout redirect fails

Check that:

- The N9NE application URL is correct.
- The Developer API key is valid.
- The payment-session request succeeds.
- The returned checkout URL uses HTTPS.
- The returned checkout URL matches the configured N9NE host.

---

## 16. Production launch checklist

Complete the following before accepting live Bitcoin payments.

- [ ] WordPress and WooCommerce meet the minimum requirements.
- [ ] The official N9NE plugin is installed and activated.
- [ ] A dedicated N9NE Developer application has been created.
- [ ] A Test/Sandbox Developer API key has been created.
- [ ] Required API permissions have been granted.
- [ ] The Test/Sandbox webhook subscription has been registered.
- [ ] The correct webhook signing secret has been configured.
- [ ] The N9NE application URL is correct.
- [ ] The Bitcoin gateway is enabled.
- [ ] A complete Testnet4 order has been completed successfully.
- [ ] The webhook has been received and verified.
- [ ] The payment-session status has been confirmed through N9NE.
- [ ] WooCommerce has marked the paid order correctly.
- [ ] Reconciliation has been tested.
- [ ] Duplicate webhook delivery has been tested.
- [ ] Invalid webhook signatures have been rejected.
- [ ] WordPress Cron is functioning.
- [ ] Store operators understand how late payments and refunds are handled.
- [ ] Live access has been approved.
- [ ] A separate Mainnet Developer API key has been configured.
- [ ] A separate Mainnet webhook subscription has been registered.
- [ ] A controlled live payment has been verified before general availability.

---

## 17. Architecture and responsibility boundaries

The integration follows a strict separation of responsibilities.

| Component | Responsibility |
|---|---|
| WooCommerce | Shopping cart, checkout, orders and merchant store experience |
| N9NE | Developer API, payment sessions, hosted checkout, merchant webhooks and payment status interface |
| AFRIK | Bitcoin custody, blockchain monitoring, transaction processing and payment settlement |

The WooCommerce plugin communicates only with N9NE.

It does not:

- Connect directly to AFRIK.
- Access AFRIK databases.
- Manage Bitcoin private keys.
- Operate a Bitcoin node.
- Select the payment network from the shopper's browser.
- Override AFRIK payment confirmation.
- Store customer wallet balances.

This architecture allows N9NE to manage the merchant experience while AFRIK provides the underlying Bitcoin infrastructure.

---

## 18. Support

For integration assistance, merchants should use the N9NE website and Developer Portal.

**N9NE:** https://n9ne.site

**Official plugin download:**  
https://n9ne.site/downloads/woocommerce/n9ne-bitcoin-woocommerce-1.0.0.zip

**Integration:** N9NE Bitcoin Payments for WooCommerce

**Version:** 1.0.0