<?php
if (! defined('ABSPATH')) { exit; }

final class N9NE_WC_Gateway_Bitcoin extends WC_Payment_Gateway
{
    public function __construct()
    {
        $this->id = 'n9ne_bitcoin';
        $this->method_title = __('N9NE Bitcoin', 'n9ne-bitcoin-payments-for-woocommerce');
        $this->method_description = __('Accept Bitcoin Payments with N9NE. Configure a Developer Secret API key and webhook signing secret.', 'n9ne-bitcoin-payments-for-woocommerce');
        $this->has_fields = false;
        $this->supports = ['products'];
        $this->init_form_fields();
        $this->init_settings();
        $this->title = $this->get_option('title', __('Bitcoin', 'n9ne-bitcoin-payments-for-woocommerce'));
        $this->description = $this->get_option('description', __('Pay securely with Bitcoin.', 'n9ne-bitcoin-payments-for-woocommerce'));
        $this->enabled = $this->get_option('enabled', 'no');
        add_action('woocommerce_update_options_payment_gateways_' . $this->id, [$this, 'process_admin_options']);
    }

    public function init_form_fields(): void
    {
        $this->form_fields = [
            'enabled' => ['title' => __('Enable/Disable', 'n9ne-bitcoin-payments-for-woocommerce'), 'type' => 'checkbox', 'label' => __('Enable N9NE Bitcoin payments', 'n9ne-bitcoin-payments-for-woocommerce'), 'default' => 'no'],
            'title' => ['title' => __('Title', 'n9ne-bitcoin-payments-for-woocommerce'), 'type' => 'text', 'default' => __('Bitcoin', 'n9ne-bitcoin-payments-for-woocommerce')],
            'description' => ['title' => __('Description', 'n9ne-bitcoin-payments-for-woocommerce'), 'type' => 'textarea', 'default' => __('Pay with Bitcoin using N9NE secure checkout.', 'n9ne-bitcoin-payments-for-woocommerce')],
            'api_url' => ['title' => __('N9NE API URL', 'n9ne-bitcoin-payments-for-woocommerce'), 'type' => 'url', 'description' => __('Use your N9NE application URL, for example https://n9ne.site.', 'n9ne-bitcoin-payments-for-woocommerce'), 'default' => 'https://n9ne.site'],
            'api_key' => ['title' => __('N9NE Developer secret API key', 'n9ne-bitcoin-payments-for-woocommerce'), 'type' => 'password', 'description' => __('Stored server-side in WordPress. Requires payment_requests:write and payment_requests:read.', 'n9ne-bitcoin-payments-for-woocommerce')],
            'webhook_secret' => ['title' => __('Webhook signing secret', 'n9ne-bitcoin-payments-for-woocommerce'), 'type' => 'password', 'description' => __('Copy the signing secret from the matching N9NE Developer webhook subscription.', 'n9ne-bitcoin-payments-for-woocommerce')],
        ];
    }

    public function process_payment($order_id): array
    {
        $order = wc_get_order($order_id);
        if (! $order) { wc_add_notice(__('Unable to load this order.', 'n9ne-bitcoin-payments-for-woocommerce'), 'error'); return ['result' => 'failure']; }

        $existing = (string) $order->get_meta('_n9ne_btc_session_id');
        $checkout_url = (string) $order->get_meta('_n9ne_btc_checkout_url');
        if ($existing !== '' && $checkout_url !== '' && wp_http_validate_url($checkout_url)) {
            return ['result' => 'success', 'redirect' => $checkout_url];
        }

        $store_id = substr(hash('sha256', home_url('/')), 0, 12);
        $reference = 'wc-' . $store_id . '-order-' . absint($order->get_id());
        $attempt_key = (string) $order->get_meta('_n9ne_btc_idempotency_key');
        if ($attempt_key === '') {
            $attempt_key = 'n9ne-wc-' . $store_id . '-' . absint($order->get_id());
            $order->update_meta_data('_n9ne_btc_idempotency_key', $attempt_key);
            $order->save();
        }

        $payload = [
            'amount' => wc_format_decimal($order->get_total(), wc_get_price_decimals()),
            'currency' => strtoupper($order->get_currency()),
            'reference' => $reference,
            /* translators: %s: WooCommerce order number. */
            'description' => sprintf(__('WooCommerce order %s', 'n9ne-bitcoin-payments-for-woocommerce'), $order->get_order_number()),
            'expires_in_minutes' => 30,
        ];
        $session = N9NE_Bitcoin_API::create_session($payload, $attempt_key);
        if (is_wp_error($session)) {
            wc_add_notice(esc_html($session->get_error_message()), 'error');
            return ['result' => 'failure'];
        }

        $url = isset($session['checkout_url']) ? esc_url_raw((string) $session['checkout_url']) : '';
        $host = wp_parse_url($url, PHP_URL_HOST);
        $api_host = wp_parse_url(N9NE_Bitcoin_API::base_url(), PHP_URL_HOST);
        if ($url === '' || ! wp_http_validate_url($url) || wp_parse_url($url, PHP_URL_SCHEME) !== 'https' || ! is_string($host) || ! is_string($api_host) || strtolower($host) !== strtolower($api_host) || empty($session['id']) || ! wp_is_uuid((string) $session['id'])) {
            wc_add_notice(__('N9NE returned an invalid checkout destination. Please contact the store.', 'n9ne-bitcoin-payments-for-woocommerce'), 'error');
            return ['result' => 'failure'];
        }

        $order->update_meta_data('_n9ne_btc_session_id', sanitize_text_field((string) $session['id']));
        $order->update_meta_data('_n9ne_btc_checkout_url', $url);
        $order->update_meta_data('_n9ne_btc_network', sanitize_key((string) ($session['network'] ?? '')));
        $order->update_status('pending', __('Awaiting Bitcoin payment through N9NE.', 'n9ne-bitcoin-payments-for-woocommerce'));
        $order->save();
        N9NE_Bitcoin_Webhook::map_session_to_order((string) $session['id'], (int) $order->get_id());
        return ['result' => 'success', 'redirect' => $url];
    }
}
