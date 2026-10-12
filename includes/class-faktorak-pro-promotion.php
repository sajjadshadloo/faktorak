<?php
/**
 * معرفی کم‌مزاحمت فاکتورک پرو در نسخهٔ رایگان.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

class Faktorak_Pro_Promotion {
    const PRODUCT_URL = 'https://sajjadshadloo.ir/product/faktorak-pro/';
    const PRO_PLUGIN  = 'faktorak-pro/faktorak-pro.php';
    const DISMISSED_META = '_faktorak_pro_announcement_dismissed';

    public static function register() {
        add_action( 'admin_menu', array( __CLASS__, 'add_menu' ), 40 );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_styles' ) );
        add_action( 'admin_notices', array( __CLASS__, 'announcement' ) );
        add_action( 'admin_post_faktorak_dismiss_pro_announcement', array( __CLASS__, 'dismiss_announcement' ) );
        add_filter( 'plugin_action_links_' . plugin_basename( FAKTORAK_PLUGIN_DIR . 'faktorak.php' ), array( __CLASS__, 'plugin_row_link' ) );
        add_action( 'woocommerce_order_list_table_restrict_manage_orders', array( __CLASS__, 'hpos_orders_hint' ), 10, 2 );
        add_action( 'restrict_manage_posts', array( __CLASS__, 'legacy_orders_hint' ) );
    }

    /** لینک کوچک در ردیف افزونه، فقط وقتی پرو نصب نیست. */
    public static function plugin_row_link( $links ) {
        if ( self::is_active() || ! current_user_can( 'manage_options' ) ) {
            return $links;
        }
        $links[] = '<a href="' . esc_url( self::action_url() ) . '">' . esc_html( self::is_installed() ? 'فعال‌سازی فاکتورک پرو' : 'فاکتورک پرو' ) . '</a>';
        return $links;
    }

    /** جملهٔ کم‌رنگ بالای فهرست سفارش‌ها (HPOS). */
    public static function hpos_orders_hint( $order_type, $which = 'top' ) {
        if ( 'top' === $which && 'shop_order' === $order_type ) {
            self::render_orders_hint();
        }
    }

    /** جملهٔ کم‌رنگ بالای فهرست سفارش‌ها (حالت قدیمی). */
    public static function legacy_orders_hint() {
        $screen = get_current_screen();
        if ( $screen && 'shop_order' === $screen->post_type ) {
            self::render_orders_hint();
        }
    }

    private static function render_orders_hint() {
        if ( self::is_active() || ! current_user_can( 'manage_options' ) ) {
            return;
        }
        echo '<a href="' . esc_url( self::PRODUCT_URL ) . '" target="_blank" rel="noopener" class="button faktorak-pro-hint-btn" title="حمل‌ونقل پیشرفته، رهگیری مرسوله و کارت‌به‌کارت با فاکتورک پرو">دریافت فاکتورک پرو</a>';
    }

    public static function is_active() {
        return function_exists( 'is_plugin_active' ) && is_plugin_active( self::PRO_PLUGIN );
    }

    public static function is_installed() {
        return file_exists( WP_PLUGIN_DIR . '/' . self::PRO_PLUGIN );
    }

    public static function action_url() {
        return self::is_installed() ? admin_url( 'plugins.php' ) : self::PRODUCT_URL;
    }

    public static function action_label() {
        return self::is_installed() ? 'فعال‌سازی فاکتورک پرو' : 'دریافت فاکتورک پرو';
    }

    public static function add_menu() {
        if ( self::is_active() ) {
            return;
        }

        add_submenu_page(
            'shipping-invoice-settings',
            self::action_label(),
            self::is_installed() ? 'فعال‌سازی پرو' : 'دریافت پرو',
            'manage_options',
            'faktorak-get-pro',
            array( __CLASS__, 'redirect_to_action' )
        );
    }

    public static function redirect_to_action() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'شما اجازهٔ دسترسی به این صفحه را ندارید.', 'faktorak' ) );
        }

        if ( self::is_installed() ) {
            wp_safe_redirect( admin_url( 'plugins.php' ) );
        } else {
            wp_redirect( self::PRODUCT_URL );
        }
        exit;
    }

    /** استایل منو و دکمهٔ پرو از راه API صف‌بندی وردپرس، نه تگ style درون‌خطی. */
    public static function enqueue_styles() {
        if ( self::is_active() || ! current_user_can( 'manage_options' ) ) {
            return;
        }
        wp_register_style( 'faktorak-pro-promotion', false, array(), FAKTORAK_VERSION );
        wp_enqueue_style( 'faktorak-pro-promotion' );
        wp_add_inline_style(
            'faktorak-pro-promotion',
            '#adminmenu a[href="admin.php?page=faktorak-get-pro"]{color:#f6c76b;font-weight:700}'
            . '#adminmenu a[href="admin.php?page=faktorak-get-pro"]:hover,#adminmenu a[href="admin.php?page=faktorak-get-pro"]:focus{color:#fff}'
            . '.faktorak-pro-hint-btn{background:#FF8A3D!important;border-color:#FF8A3D!important;color:#0A1622!important;font-weight:600}'
            . '.faktorak-pro-hint-btn:hover,.faktorak-pro-hint-btn:focus{background:#FF7A24!important;border-color:#FF7A24!important;color:#0A1622!important}'
        );
    }

    public static function announcement() {
        if ( self::is_active() || ! current_user_can( 'manage_options' ) || get_user_meta( get_current_user_id(), self::DISMISSED_META, true ) ) {
            return;
        }
        $screen = get_current_screen();
        if ( ! $screen || 'dashboard' !== $screen->id ) {
            return;
        }

        $dismiss_url = wp_nonce_url( admin_url( 'admin-post.php?action=faktorak_dismiss_pro_announcement' ), 'faktorak_dismiss_pro_announcement' );
        ?>
        <div class="notice notice-info" dir="rtl">
            <p><strong>فاکتورک پرو:</strong> حمل‌ونقل پیشرفته: هزینهٔ ارسال را بر اساس شهر، استان، وزن و مبلغ خرید تنظیم کن. به‌علاوه رهگیری مرسوله با پیامک خودکار، کارت‌به‌کارت با تأیید فیش، و قالب‌های پیشرفته فاکتور و برچسب.</p>
            <p><a class="button button-primary" href="<?php echo esc_url( self::action_url() ); ?>"><?php echo esc_html( self::action_label() ); ?></a>
                <a style="margin-right:12px" href="<?php echo esc_url( $dismiss_url ); ?>">دیگر نمایش نده</a></p>
        </div>
        <?php
    }

    public static function dismiss_announcement() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'شما اجازهٔ دسترسی به این صفحه را ندارید.', 'faktorak' ) );
        }
        check_admin_referer( 'faktorak_dismiss_pro_announcement' );
        update_user_meta( get_current_user_id(), self::DISMISSED_META, '1' );
        wp_safe_redirect( admin_url( 'index.php' ) );
        exit;
    }
}
