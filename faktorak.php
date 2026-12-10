<?php
/*
 Plugin Name: فاکتورک (Faktorak)
 Plugin URI: https://sajjadshadloo.ir/product/faktorak-plugin/
 Description: افزونه فاکتور و برچسب پستی برای فروشگاه‌های ووکامرسی - این افزونه امکانات چاپ فاکتور، برچسب پستی و مدیریت سفارشات را فراهم می‌کند.
 Version: 1.7.6
 Author: سجاد شادلو
 Author URI: https://sajjadshadloo.ir
 License: GPLv2 or later
 License URI: https://www.gnu.org/licenses/gpl-2.0.html
 Text Domain: faktorak
 Domain Path: /languages
 Requires at least: 5.0
 Tested up to: 7.2
 Requires PHP: 7.4
 WC requires at least: 3.0
 WC Tested up to: 11.2
 Tags: invoice, shipping-label, woocommerce, proforma, thermal-print
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

// تعریف مسیر افزونه
define( 'FAKTORAK_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'FAKTORAK_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'FAKTORAK_VERSION', '1.7.6' );
define( 'FAKTORAK_SUPPORT_NAME', 'سجاد شادلو' );
define( 'FAKTORAK_SUPPORT_SITE', 'https://sajjadshadloo.ir' );
define( 'FAKTORAK_SUPPORT_PHONE', '' );
define( 'FAKTORAK_SUPPORT_TELEGRAM', 'sajjadshadloo' );
define( 'FAKTORAK_SUPPORT_BALE', 'sajjadshadloo' );
define( 'FAKTORAK_SUPPORT_WHATSAPP', '09381385284' );

// فراخوانی فایل‌های مورد نیاز
require_once FAKTORAK_PLUGIN_DIR . 'includes/class-shipping-invoice-settings.php';
require_once FAKTORAK_PLUGIN_DIR . 'includes/class-faktorak-order-export.php';
require_once FAKTORAK_PLUGIN_DIR . 'includes/class-faktorak-user-export.php';
require_once FAKTORAK_PLUGIN_DIR . 'includes/class-faktorak-support-modal.php';
require_once FAKTORAK_PLUGIN_DIR . 'includes/class-faktorak-pro-promotion.php';
require_once FAKTORAK_PLUGIN_DIR . 'includes/class-faktorak-survey.php';
require_once FAKTORAK_PLUGIN_DIR . 'includes/functions.php';

// بررسی وجود ووکامرس در زمان مناسب
add_action( 'plugins_loaded', 'faktorak_check_woocommerce' );
function faktorak_check_woocommerce() {
    if ( ! class_exists( 'WooCommerce' ) ) {
        add_action( 'admin_notices', function() {
            echo '<div class="error"><p>' . esc_html__( 'افزونه فاکتورک نیازمند ووکامرس است. لطفاً ووکامرس را نصب و فعال کنید.', 'faktorak' ) . '</p></div>';
        });
        return;
    }

    // راه‌اندازی تنظیمات افزونه
    Faktorak_Shipping_Invoice_Settings::instance();
}

// ✅ سازگاری با HPOS (WooCommerce High-Performance Order Storage) — فقط همین یک‌بار
add_action('before_woocommerce_init', function () {
    if ( class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
            'custom_order_tables', __FILE__, true
        );
    }
});

// ✅ فلش ریرایت فقط موقع فعال/غیرفعال‌سازی افزونه (برای مسیرهای invoice/shipping-label)
register_activation_hook(__FILE__, function () {
    if ( function_exists('faktorak_initialize') ) { faktorak_initialize(); }
    flush_rewrite_rules();
});
register_deactivation_hook(__FILE__, function () {
    flush_rewrite_rules();
});
