<?php
/**
 * Plugin Name: N9NE Bitcoin Payments for WooCommerce
 * Description: Accept Bitcoin with N9NE, with verified payment updates.
 * Version: 1.0.0
 * Requires at least: 6.4
 * Requires PHP: 8.1
 * WC requires at least: 8.0
 * WC tested up to: 10.0
 * Requires Plugins: woocommerce
 * Author: N9NE - Dev - Bahdchamps
 * Property of BLINKIT TECHNOLOGY Company LIMITED
 * Text Domain: n9ne-bitcoin-payments-for-woocommerce
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if (! defined('ABSPATH')) { exit; }

define('N9NE_BTC_WC_VERSION', '1.0.0');
define('N9NE_BTC_WC_FILE', __FILE__);
define('N9NE_BTC_WC_PATH', plugin_dir_path(__FILE__));
define('N9NE_BTC_WC_URL', plugin_dir_url(__FILE__));

add_action('before_woocommerce_init', static function (): void {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', __FILE__, true);
    }
});

add_action('plugins_loaded', static function (): void {
    if (! class_exists('WooCommerce')) {
        add_action('admin_notices', static function (): void {
            echo '<div class="notice notice-error"><p>' . esc_html__('N9NE Bitcoin Payments requires WooCommerce to be installed and active.', 'n9ne-bitcoin-payments-for-woocommerce') . '</p></div>';
        });
        return;
    }

    require_once N9NE_BTC_WC_PATH . 'includes/class-n9ne-bitcoin-api.php';
    require_once N9NE_BTC_WC_PATH . 'includes/class-n9ne-bitcoin-webhook.php';
    require_once N9NE_BTC_WC_PATH . 'includes/class-wc-gateway-n9ne-bitcoin.php';
    require_once N9NE_BTC_WC_PATH . 'includes/class-n9ne-bitcoin-blocks.php';

    add_filter('woocommerce_payment_gateways', static function (array $gateways): array {
        $gateways[] = 'N9NE_WC_Gateway_Bitcoin';
        return $gateways;
    });

    add_action('woocommerce_blocks_loaded', static function (): void {
        if (class_exists(\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType::class)) {
            add_action('woocommerce_blocks_payment_method_type_registration', static function ($registry): void {
                $registry->register(new N9NE_Bitcoin_Blocks_Support());
            });
        }
    });

    N9NE_Bitcoin_Webhook::init();
    N9NE_Bitcoin_Reconciler::init();
}, 20);
