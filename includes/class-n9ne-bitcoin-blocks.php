<?php
if (! defined('ABSPATH')) { exit; }

final class N9NE_Bitcoin_Blocks_Support extends \Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType
{
    protected $name = 'n9ne_bitcoin';

    public function initialize(): void
    {
        $this->settings = get_option('woocommerce_n9ne_bitcoin_settings', []);
    }

    public function is_active(): bool
    {
        return ($this->settings['enabled'] ?? 'no') === 'yes'
            && ! empty($this->settings['api_key'])
            && ! empty($this->settings['api_url']);
    }

    public function get_payment_method_script_handles(): array
    {
        wp_register_script('n9ne-bitcoin-blocks', N9NE_BTC_WC_URL . 'assets/js/blocks.js', ['wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities'], N9NE_BTC_WC_VERSION, true);
        return ['n9ne-bitcoin-blocks'];
    }

    public function get_payment_method_data(): array
    {
        return [
            'title' => $this->settings['title'] ?? __('Bitcoin', 'n9ne-bitcoin-payments-for-woocommerce'),
            'description' => $this->settings['description'] ?? __('Pay securely with Bitcoin.', 'n9ne-bitcoin-payments-for-woocommerce'),
            'supports' => ['products'],
        ];
    }
}
