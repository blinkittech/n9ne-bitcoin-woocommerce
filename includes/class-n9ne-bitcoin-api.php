<?php
if (! defined('ABSPATH')) { exit; }

final class N9NE_Bitcoin_API
{
    private static function settings(): array
    {
        $settings = get_option('woocommerce_n9ne_bitcoin_settings', []);
        return is_array($settings) ? $settings : [];
    }

    public static function base_url(): string
    {
        $settings = self::settings();
        $url = isset($settings['api_url']) ? trim((string) $settings['api_url']) : 'https://n9ne.site';
        $url = untrailingslashit(esc_url_raw($url));
        return $url;
    }

    public static function webhook_secret(): string
    {
        $settings = self::settings();
        return isset($settings['webhook_secret']) ? trim((string) $settings['webhook_secret']) : '';
    }

    public static function request(string $method, string $path, array $body = [], string $idempotency_key = '')
    {
        $settings = self::settings();
        $key = isset($settings['api_key']) ? trim((string) $settings['api_key']) : '';
        $base = self::base_url();
        if ($key === '' || ! wp_http_validate_url($base) || wp_parse_url($base, PHP_URL_SCHEME) !== 'https') {
            return new WP_Error('n9ne_config', __('Configure a valid HTTPS N9NE URL and Developer API key.', 'n9ne-bitcoin-payments-for-woocommerce'));
        }

        $headers = [
            'Authorization' => 'Bearer ' . $key,
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ];
        if ($idempotency_key !== '') { $headers['Idempotency-Key'] = $idempotency_key; }

        $args = [
            'method' => strtoupper($method),
            'timeout' => 20,
            'redirection' => 0,
            'sslverify' => true,
            'headers' => $headers,
        ];
        if (strtoupper($method) !== 'GET') { $args['body'] = wp_json_encode($body); }

        $response = wp_safe_remote_request($base . '/' . ltrim($path, '/'), $args);
        if (is_wp_error($response)) { return $response; }
        $code = (int) wp_remote_retrieve_response_code($response);
        $data = json_decode((string) wp_remote_retrieve_body($response), true);
        if ($code < 200 || $code >= 300 || ! is_array($data) || empty($data['success']) || ! is_array($data['data'] ?? null)) {
            $message = is_array($data) ? (string) ($data['message'] ?? '') : '';
            if ($message === '') {
                /* translators: %d: HTTP response status code returned by N9NE. */
                $message = sprintf(__('N9NE returned HTTP %d. Check the API credentials and payment configuration.', 'n9ne-bitcoin-payments-for-woocommerce'), $code);
            }
            return new WP_Error('n9ne_api_error', sanitize_text_field($message), ['status' => $code]);
        }
        return $data['data'];
    }

    public static function create_session(array $payload, string $idempotency_key)
    {
        return self::request('POST', '/api/v1/payment-sessions', $payload, $idempotency_key);
    }

    public static function get_session(string $uuid)
    {
        if (! wp_is_uuid($uuid)) { return new WP_Error('n9ne_session_id', __('Invalid N9NE payment session.', 'n9ne-bitcoin-payments-for-woocommerce')); }
        return self::request('GET', '/api/v1/payment-sessions/' . rawurlencode($uuid));
    }
}
