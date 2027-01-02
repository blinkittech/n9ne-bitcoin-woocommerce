<?php
if (! defined('ABSPATH')) { exit; }

final class N9NE_Bitcoin_Webhook
{
    public static function init(): void
    {
        add_action('rest_api_init', static function (): void {
            register_rest_route('n9ne-bitcoin/v1', '/webhook', [
                'methods' => 'POST',
                'callback' => [self::class, 'receive'],
                'permission_callback' => '__return_true',
            ]);
        });
    }

    /**
     * Store a direct session-to-order lookup in the options table.
     * The hashed option name avoids an unindexed order-meta search.
     */
    public static function map_session_to_order(string $session_id, int $order_id): void
    {
        if (! wp_is_uuid($session_id) || $order_id < 1) {
            return;
        }

        update_option('n9ne_btc_session_order_' . hash('sha256', $session_id), $order_id, false);
    }

    public static function receive(WP_REST_Request $request): WP_REST_Response
    {
        $secret = N9NE_Bitcoin_API::webhook_secret();
        $timestamp = (string) $request->get_header('afrik-webhook-timestamp');
        $signature = (string) $request->get_header('afrik-webhook-signature');
        $event_id = sanitize_text_field((string) $request->get_header('afrik-webhook-id'));
        $event_type = sanitize_text_field((string) $request->get_header('afrik-webhook-type'));
        $network = sanitize_key((string) $request->get_header('afrik-webhook-network'));
        $raw = $request->get_body();

        if ($secret === '' || ! ctype_digit($timestamp) || abs(time() - (int) $timestamp) > 300) {
            return new WP_REST_Response(['success' => false, 'message' => 'Webhook timestamp is invalid or expired.'], 401);
        }
        $expected = 'v1=' . hash_hmac('sha256', $timestamp . '.' . $raw, $secret);
        if ($signature === '' || ! hash_equals($expected, $signature)) {
            return new WP_REST_Response(['success' => false, 'message' => 'Webhook signature is invalid.'], 401);
        }
        if ($event_type !== 'payment.received' || $event_id === '') {
            return new WP_REST_Response(['success' => false, 'message' => 'Unsupported webhook event.'], 202);
        }

        $event = json_decode($raw, true);
        $session_id = is_array($event) ? (string) ($event['data']['payment_session_id'] ?? $event['data']['session_id'] ?? $event['data']['id'] ?? '') : '';
        if (! wp_is_uuid($session_id)) {
            return new WP_REST_Response(['success' => false, 'message' => 'Payment session reference is missing.'], 400);
        }
        if (get_transient('n9ne_btc_event_' . md5($event_id))) {
            return new WP_REST_Response(['success' => true, 'duplicate' => true], 200);
        }

        $mapped_order_id = absint(get_option('n9ne_btc_session_order_' . hash('sha256', $session_id), 0));
        $order = $mapped_order_id > 0 ? wc_get_order($mapped_order_id) : false;
        if (! $order instanceof WC_Order || (string) $order->get_meta('_n9ne_btc_session_id') !== $session_id || $order->get_payment_method() !== 'n9ne_bitcoin') {
            return new WP_REST_Response(['success' => false, 'message' => 'Matching order was not found.'], 404);
        }
        $expected_network = (string) $order->get_meta('_n9ne_btc_network');
        if ($expected_network !== '' && $network !== '' && $expected_network !== $network) {
            return new WP_REST_Response(['success' => false, 'message' => 'Webhook network does not match the order.'], 409);
        }

        $session = N9NE_Bitcoin_API::get_session($session_id);
        if (is_wp_error($session)) {
            return new WP_REST_Response(['success' => false, 'message' => 'Unable to verify payment status with N9NE.'], 503);
        }
        self::apply_verified_status($order, $session);
        $order->update_meta_data('_n9ne_btc_last_event_id', $event_id);
        $order->save();
        set_transient('n9ne_btc_event_' . md5($event_id), 1, DAY_IN_SECONDS * 30);
        return new WP_REST_Response(['success' => true], 200);
    }

    public static function apply_verified_status(WC_Order $order, array $session): void
    {
        $status = sanitize_key((string) ($session['status'] ?? ''));
        if (in_array($status, ['completed', 'overpaid'], true)) {
            if (! $order->is_paid()) {
                $order->payment_complete((string) ($session['bitcoin']['txid'] ?? ''));
                /* translators: %s: verified payment status returned by N9NE. */
                $order->add_order_note(sprintf(__('N9NE verified Bitcoin payment: %s.', 'n9ne-bitcoin-payments-for-woocommerce'), $status));
            }
            return;
        }
        if (in_array($status, ['expired', 'underpaid', 'review_required', 'failed', 'cancelled'], true) && ! $order->is_paid()) {
            /* translators: %s: payment status returned by N9NE. */
            $order->update_status('on-hold', sprintf(__('N9NE payment status: %s. Review required before fulfilment.', 'n9ne-bitcoin-payments-for-woocommerce'), $status));
        }
    }
}

final class N9NE_Bitcoin_Reconciler
{
    public static function init(): void
    {
        add_filter('cron_schedules', static function (array $schedules): array {
            $schedules['n9ne_ten_minutes'] = ['interval' => 600, 'display' => __('Every ten minutes', 'n9ne-bitcoin-payments-for-woocommerce')];
            return $schedules;
        });
        add_action('init', static function (): void {
            if (! wp_next_scheduled('n9ne_btc_reconcile_orders')) {
                wp_schedule_event(time() + 120, 'n9ne_ten_minutes', 'n9ne_btc_reconcile_orders');
            }
        });
        add_action('n9ne_btc_reconcile_orders', [self::class, 'run']);
        register_deactivation_hook(N9NE_BTC_WC_FILE, static function (): void {
            $timestamp = wp_next_scheduled('n9ne_btc_reconcile_orders');
            if ($timestamp) { wp_unschedule_event($timestamp, 'n9ne_btc_reconcile_orders'); }
        });
    }

    public static function run(): void
    {
        $processed = 0;
        $page = 1;

        // Scan bounded batches and filter for N9NE sessions in PHP. This avoids
        // an unindexed post/order-meta query while still finding older eligible orders.
        while ($processed < 20 && $page <= 5) {
            $orders = wc_get_orders([
                'limit' => 20,
                'page' => $page,
                'status' => ['pending', 'on-hold'],
                'payment_method' => 'n9ne_bitcoin',
                'orderby' => 'date',
                'order' => 'ASC',
                'return' => 'objects',
            ]);

            if (empty($orders)) {
                break;
            }

            foreach ($orders as $order) {
                $session_id = (string) $order->get_meta('_n9ne_btc_session_id');
                if ($session_id === '' || ! wp_is_uuid($session_id)) {
                    continue;
                }

                $session = N9NE_Bitcoin_API::get_session($session_id);
                if (! is_wp_error($session)) {
                    N9NE_Bitcoin_Webhook::apply_verified_status($order, $session);
                }
                $processed++;
                if ($processed >= 20) {
                    break;
                }
            }

            if (count($orders) < 20) {
                break;
            }
            $page++;
        }
    }
}
