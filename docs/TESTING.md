# Test checklist

1. Activate WooCommerce and this plugin on a staging WordPress site.
2. Create a N9NE Developer application and a Testnet4 key with `payment_requests:write` and `payment_requests:read`.
3. Configure the gateway with the N9NE application URL, key and webhook signing secret.
4. Register the WooCommerce REST endpoint for `payment.received` in the same Developer application.
5. Place a test order and confirm the plugin creates one N9NE payment session and redirects to its hosted checkout.
6. Confirm the checkout displays the exact QR amount and wallet deep link.
7. Send the test payment and confirm only a N9NE-verified `completed` or `overpaid` status completes the WooCommerce order.
8. Replay the same webhook and confirm it does not complete the order twice.
9. Test an invalid signature, stale timestamp, mismatched network and unknown session. Each must be rejected without completing an order.
10. Temporarily delay webhook delivery and confirm scheduled reconciliation updates the order from the N9NE status API.
11. Test classic checkout and WooCommerce Checkout Blocks, plus HPOS-enabled stores.
12. Do not configure Mainnet credentials until Testnet4 testing and live-access approval are complete.
