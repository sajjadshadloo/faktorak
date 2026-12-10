<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * تابع اصلی برای بارگذاری هوک‌های افزونه
 */
function faktorak_initialize() {
    // ووکامرس پیش‌نیاز است؛ بدون آن هیچ هوکی ثبت نشود تا خطای مهلک رخ ندهد
    if ( ! class_exists( 'WooCommerce' ) ) {
        return;
    }

    $settings = Faktorak_Shipping_Invoice_Settings::instance();

    // هوک‌های عمومی
    add_action('admin_menu', 'faktorak_shipping_invoice_add_menu');
    Faktorak_Pro_Promotion::register();
    Faktorak_Survey::register();
    if ( class_exists( 'Faktorak_Order_Export' ) ) { Faktorak_Order_Export::init(); }
    if ( class_exists( 'Faktorak_User_Export' ) ) { Faktorak_User_Export::init(); }
    add_action('admin_init', 'faktorak_shipping_invoice_register_settings');
    add_action('add_meta_boxes', 'faktorak_shipping_invoice_add_order_metabox');
    add_action( 'woocommerce_process_shop_order_meta', 'faktorak_save_shipping_label_note', 20, 2 );
    add_action('admin_enqueue_scripts', 'faktorak_enqueue_admin_styles');
    add_action( 'in_admin_header', 'faktorak_hide_foreign_admin_notices', 999 );
    add_action( 'admin_post_faktorak_create_manual_invoice', 'faktorak_handle_create_manual_invoice' );
    add_action( 'admin_post_faktorak_delete_manual_invoice', 'faktorak_handle_delete_manual_invoice' );
    add_action( 'admin_post_faktorak_bulk_print_manual_invoices', 'faktorak_handle_bulk_print_manual_invoices' );
    add_action( 'admin_init', 'faktorak_maybe_handle_bulk_print_orders' );
    add_action( 'wp_ajax_faktorak_search_products', 'faktorak_ajax_search_products' );
    add_action( 'wp_ajax_faktorak_search_customers', 'faktorak_ajax_search_customers' );
    add_action( 'wp_ajax_faktorak_save_shipping_label_note', 'faktorak_ajax_save_shipping_label_note' );
    add_filter( 'manage_edit-shop_order_columns', 'faktorak_add_orders_list_column', 20 );
    add_action( 'manage_shop_order_posts_custom_column', 'faktorak_render_orders_list_column_legacy', 10, 2 );
    add_filter( 'manage_woocommerce_page_wc-orders_columns', 'faktorak_add_orders_list_column', 20 );
    add_action( 'manage_woocommerce_page_wc-orders_custom_column', 'faktorak_render_orders_list_column_hpos', 10, 2 );
    // فیلتر «نوع سند» در فهرست سفارش‌ها — هم HPOS هم حالت قدیمی.
    add_action( 'woocommerce_order_list_table_restrict_manage_orders', 'faktorak_render_doc_type_filter', 10, 2 );
    add_filter( 'woocommerce_order_list_table_prepare_items_query_args', 'faktorak_filter_orders_query_by_doc_type' );
    add_action( 'restrict_manage_posts', 'faktorak_render_doc_type_filter_legacy' );
    add_action( 'pre_get_posts', 'faktorak_filter_legacy_orders_query_by_doc_type' );

    add_filter( 'bulk_actions-edit-shop_order', 'faktorak_register_orders_bulk_print_actions' );
    add_filter( 'bulk_actions-woocommerce_page_wc-orders', 'faktorak_register_orders_bulk_print_actions' );
    add_filter( 'handle_bulk_actions-edit-shop_order', 'faktorak_handle_orders_bulk_print_action', 20, 3 );
    add_filter( 'handle_bulk_actions-woocommerce_page_wc-orders', 'faktorak_handle_orders_bulk_print_action', 20, 3 );
    add_filter( 'woocommerce_order_data_store_cpt_get_orders_query', 'faktorak_cpt_orders_query_meta', 10, 2 );
    add_action( 'template_redirect', 'faktorak_handle_manual_invoice_payment_link', 1 );
    add_action( 'template_redirect', 'faktorak_handle_proforma_payment_link', 1 );
    add_filter( 'woocommerce_hidden_order_itemmeta', 'faktorak_hide_internal_order_item_meta' );
    add_filter( 'woocommerce_order_item_get_formatted_meta_data', 'faktorak_filter_order_item_formatted_meta', 10, 2 );
    add_filter( 'woocommerce_order_item_name', 'faktorak_append_custom_item_label_to_order_item_name', 10, 3 );
    add_action('template_redirect', 'faktorak_shipping_invoice_display_content');
    add_action('init', 'faktorak_shipping_invoice_rewrite_rules');
    add_filter('query_vars', 'faktorak_shipping_invoice_query_vars');
    add_action('wp_enqueue_scripts', 'faktorak_enqueue_frontend_styles');

    // شورت‌کدها
    add_shortcode( 'faktorak_invoice_button', 'faktorak_invoice_button_shortcode' );
    add_shortcode( 'faktorak_proforma_button', 'faktorak_proforma_invoice_button_shortcode' );
    add_shortcode( 'faktorak_checkout_map', 'faktorak_checkout_map_shortcode' );

    // پیش‌فاکتور
    add_action('init', 'faktorak_register_proforma_invoice_order_status');
    add_filter('wc_order_statuses', 'faktorak_add_proforma_invoice_to_order_statuses');
    add_action('template_redirect', 'faktorak_handle_create_proforma_invoice');
    add_action( 'woocommerce_payment_complete', 'faktorak_convert_proforma_to_official_after_payment', 20, 1 );
    add_action( 'woocommerce_order_status_changed', 'faktorak_convert_proforma_to_official_on_status_change', 20, 4 );

    // گزینه‌های شرطی
    if ( $settings->get_setting('show_user_buttons') === 'yes' ) {
        add_action('woocommerce_order_details_after_order_table', 'faktorak_shipping_invoice_add_user_buttons_frontend', 10, 1);
        add_filter('woocommerce_my_account_my_orders_actions', 'faktorak_add_my_orders_invoice_action', 10, 2);
    }
    if ( $settings->get_setting('enable_proforma_invoice') === 'yes' ) {
        add_action('woocommerce_proceed_to_checkout', 'faktorak_add_proforma_invoice_button_on_cart', 21);
        add_action('woocommerce_before_checkout_form', 'faktorak_maybe_render_checkout_proforma_cta', 9);
    }
    if ( $settings->get_setting('enable_checkout_map') === 'yes' ) {
        add_action('wp_enqueue_scripts', 'faktorak_enqueue_map_assets');
        if ( $settings->get_setting( 'checkout_map_display_mode' ) !== 'shortcode' ) {
            add_action('woocommerce_after_order_notes', 'faktorak_display_checkout_map');
        }
        add_action('woocommerce_checkout_create_order', 'faktorak_save_map_location', 20, 2);
        add_action('woocommerce_admin_order_data_after_billing_address', 'faktorak_display_location_in_admin');
    }
}
add_action('plugins_loaded', 'faktorak_initialize', 20);

function faktorak_hide_internal_order_item_meta( $hidden_meta ) {
    $hidden_meta = is_array( $hidden_meta ) ? $hidden_meta : array();
    $hidden_meta[] = '_faktorak_custom_item';
    $hidden_meta[] = '_faktorak_manual_discount';
    $hidden_meta[] = '_faktorak_manual_discount_type';
    $hidden_meta[] = '_faktorak_manual_discount_value';
    $hidden_meta[] = '_faktorak_manual_tax';
    $hidden_meta[] = 'نوع آیتم';
    return array_values( array_unique( $hidden_meta ) );
}

/**
 * متای داخلی «نوع آیتم» نباید برای مشتری (صفحه سفارش، ایمیل‌ها و...) نمایش داده شود.
 * سفارش‌های قدیمی هنوز این متا را دارند؛ اینجا از خروجی فرمت‌شده حذف می‌شود.
 * برچسب «آیتم سفارشی» برای ادمین از طریق فیلتر نام آیتم نمایش داده می‌شود.
 */
function faktorak_filter_order_item_formatted_meta( $formatted_meta, $item ) {
    if ( ! is_array( $formatted_meta ) ) {
        return $formatted_meta;
    }
    foreach ( $formatted_meta as $meta_id => $meta ) {
        if ( isset( $meta->key ) && in_array( $meta->key, array( 'نوع آیتم', '_faktorak_custom_item' ), true ) ) {
            unset( $formatted_meta[ $meta_id ] );
        }
    }
    return $formatted_meta;
}

function faktorak_append_custom_item_label_to_order_item_name( $item_name, $item, $is_visible = true ) {
    if ( ! $item || ! is_a( $item, 'WC_Order_Item' ) ) {
        return $item_name;
    }

    if ( ! is_admin() ) {
        return $item_name;
    }

    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
    if ( ! $screen || ! in_array( $screen->id, array( 'shop_order', 'woocommerce_page_wc-orders' ), true ) ) {
        return $item_name;
    }

    if ( ! faktorak_is_custom_order_item( $item ) || false !== strpos( (string) $item_name, 'faktorak-custom-item-label' ) ) {
        return $item_name;
    }

    return $item_name . '<span class="faktorak-custom-item-label">آیتم سفارشی</span>';
}

function faktorak_is_custom_order_item( $item ) {
    return $item
        && is_a( $item, 'WC_Order_Item' )
        && (
            'yes' === $item->get_meta( '_faktorak_custom_item', true )
            || 'آیتم سفارشی' === $item->get_meta( 'نوع آیتم', true )
        );
}

function faktorak_get_order_item_name_html( $item ) {
    if ( ! $item || ! is_a( $item, 'WC_Order_Item' ) ) {
        return '';
    }

    $item_name = apply_filters( 'woocommerce_order_item_name', esc_html( $item->get_name() ), $item, true );

    return wp_kses(
        $item_name,
        array(
            'span' => array(
                'class' => true,
            ),
        )
    );
}

/**
 * تصویر کوچک کالا برای قالب مدرن.
 *
 * پیش‌فرض خاموش است. عمداً فقط اندازه thumbnail خوانده می‌شود نه تصویر اصلی؛
 * فاکتور گروهی تا ۳۰ سند چاپ می‌کند و تصویر تمام‌اندازه صفحه را سنگین می‌کند.
 *
 * @param WC_Order_Item $item
 * @return string HTML آماده، یا رشته خالی.
 */
function faktorak_get_order_item_image_html( $item ) {
    if ( 'yes' !== Faktorak_Shipping_Invoice_Settings::instance()->get_setting( 'enable_item_images' ) ) {
        return '';
    }

    if ( ! $item || ! is_a( $item, 'WC_Order_Item_Product' ) ) {
        return '';
    }

    $product = $item->get_product();
    if ( ! $product ) {
        return '';
    }

    $image_id = $product->get_image_id();
    if ( ! $image_id ) {
        return '';
    }

    $src = wp_get_attachment_image_url( $image_id, 'thumbnail' );
    if ( ! $src ) {
        return '';
    }

    return sprintf(
        '<img class="fak-item-image faktorak-no-lazy no-lazy" src="%1$s" alt="%2$s" loading="eager" decoding="sync" data-no-lazy="1">',
        esc_url( $src ),
        esc_attr( $item->get_name() )
    );
}

/**
 * خط «کد محصول (SKU)» را زیر نام کالا برمی‌گرداند.
 *
 * اگر کالا SKU نداشته باشد — محصولات بدون SKU و آیتم‌های سفارشیِ فاکتور دستی —
 * رشته خالی برمی‌گردد تا برچسب «کد:» بدون مقدار روی فاکتور چاپ نشود.
 *
 * @param WC_Order_Item $item
 * @param string        $template قالب چاپی، برای بررسی تیک «موارد قابل نمایش».
 * @return string HTML آماده، یا رشته خالی.
 */
function faktorak_get_order_item_sku_html( $item, $template ) {
    if ( ! faktorak_field_visible( $template, 'product_sku' ) ) {
        return '';
    }

    if ( ! $item || ! is_a( $item, 'WC_Order_Item_Product' ) ) {
        return '';
    }

    $product = $item->get_product();
    if ( ! $product ) {
        return '';
    }

    $sku = trim( (string) $product->get_sku() );
    if ( '' === $sku ) {
        return '';
    }

    return '<span class="fak-item-sku">' . esc_html__( 'کد:', 'faktorak' ) . ' ' . esc_html( $sku ) . '</span>';
}

/**
 * فهرست فیلدهای قابل‌انتخاب هر قالب چاپی برای بخش «نمایش انتخابی فیلدها» در تنظیمات.
 *
 * @param string $template یکی از: classic, modern, thermal, label
 * @return array<string,string> کلید فیلد => برچسب فارسی
 */
/**
 * کدملی خریدار برای نمایش روی فاکتور.
 *
 * اولویت: کدملی ثبت‌شده روی همین سفارش (فیلد «کدملی» فاکتور دستی). اگر خالی بود،
 * فیلتر `faktorak_buyer_national_code` پرسیده می‌شود تا هر سایت منبع خودش را
 * (مثلاً متای کاربر) تعیین کند. پیش‌فرض افزونه خالی است.
 *
 * @param WC_Order $order
 * @return string
 */
function faktorak_get_buyer_national_code( $order ) {
    if ( ! $order instanceof WC_Order ) {
        return '';
    }

    $code = trim( (string) $order->get_meta( '_faktorak_buyer_national_id' ) );
    if ( '' === $code ) {
        $code = trim( (string) apply_filters( 'faktorak_buyer_national_code', '', $order ) );
    }

    return $code;
}

function faktorak_get_print_template_fields( $template ) {
    $fields = array(
        'classic' => array(
            'buyer_national_code' => 'کدملی خریدار',
            'product_id'    => 'شناسه محصول',
            'product_name'  => 'نام محصول',
            'product_sku'   => 'کد محصول (SKU)',
            'price'         => 'قیمت واحد',
            'tax'           => 'مالیات',
            'quantity'      => 'تعداد',
            'total_amount'  => 'مبلغ کل ردیف',
            'recipient_postcode' => 'کدپستی گیرنده',
            'recipient_phone'    => 'تلفن گیرنده',
            'discount'      => 'تخفیف',
            'fees'          => 'هزینه‌های اضافه',
            'shipping'      => 'هزینه ارسال',
            'notes'         => 'یادداشت فروشنده/مشتری',
            'signature'     => 'امضا/مهر',
        ),
        'modern' => array(
            'buyer_info'     => 'اطلاعات خریدار (نام/موبایل/ایمیل)',
            'buyer_national_code' => 'کدملی خریدار',
            'shipping_address' => 'آدرس ارسال',
            'payment_method' => 'روش پرداخت',
            'shipping_method' => 'روش ارسال',
            'product_sku'    => 'کد محصول (SKU)',
            'item_unit_price' => 'قیمت واحد کالا',
            'item_discount'  => 'تخفیف ردیف کالا',
            'item_tax'       => 'مالیات ردیف کالا',
            'totals_subtotal' => 'جمع جزء',
            'totals_discount' => 'تخفیف کل',
            'totals_fees'     => 'هزینه‌های اضافه',
            'totals_tax'      => 'مالیات کل',
            'totals_shipping' => 'هزینه ارسال',
            'notes'          => 'یادداشت فروشنده/مشتری',
            'signature'      => 'امضا/مهر',
            'qr_footer'      => 'QR پیگیری سفارش',
        ),
        'thermal' => array(
            'seller_contact' => 'آدرس/تلفن فروشنده',
            'buyer_address'  => 'نشانی خریدار',
            'buyer_phone'    => 'تلفن خریدار',
            'product_sku'    => 'کد محصول (SKU)',
            'item_unit_price' => 'مبلغ واحد کالا',
            'discount'       => 'تخفیف',
            'fees'           => 'هزینه‌های اضافه',
            'tax'            => 'مالیات',
            'shipping'       => 'حمل و نقل',
            'payment_method' => 'روش پرداخت',
            'notes'          => 'یادداشت فروشنده/مشتری',
        ),
        'label' => array(
            'logo'               => 'لوگوی فروشگاه',
            'recipient_state'    => 'استان گیرنده',
            'recipient_city'     => 'شهر گیرنده',
            'recipient_postcode' => 'کدپستی گیرنده',
            'recipient_phone'    => 'تلفن گیرنده',
            'sender_address'     => 'آدرس فرستنده',
            'sender_postcode'    => 'کدپستی فرستنده',
            'sender_phone'       => 'تلفن فرستنده',
            'location_qr'        => 'QR لوکیشن گیرنده',
            'package_note'       => 'توضیحات بسته/مرسوله',
        ),
        'official' => array(
            'legal_name'          => 'نام حقوقی شرکت',
            'national_id'         => 'شناسه ملی شرکت',
            'economic_code'       => 'کد اقتصادی',
            'registration_number' => 'شماره ثبت شرکت',
            'product_sku'          => 'کد محصول (SKU)',
            'buyer_national_id'    => 'شناسه ملی/کدملی خریدار',
            'buyer_economic_code'  => 'کد اقتصادی خریدار (حقوقی)',
            'tax_breakdown'        => 'جزئیات مالیات بر ارزش‌افزوده',
            'serial_number'        => 'شماره سریال مالیاتی',
            'notes'                => 'یادداشت فروشنده/مشتری',
            'signature'            => 'امضا/مهر',
        ),
    );

    return isset( $fields[ $template ] ) ? $fields[ $template ] : array();
}

/**
 * بررسی می‌کند فیلد مشخصی در قالب چاپی باید نمایش داده شود یا نه.
 * در حالت «همه موارد» همه فیلدها نمایش داده می‌شوند. در حالت «انتخابی»،
 * فقط فیلدهای تیک‌خورده نمایش داده می‌شوند؛ آرایه خالی یعنی هیچ مورد اختیاری.
 *
 * @param string $template classic|modern|thermal|label
 * @param string $field_key کلید فیلد از faktorak_get_print_template_fields()
 * @return bool
 */
function faktorak_field_visible( $template, $field_key ) {
    static $settings = null;
    if ( null === $settings ) {
        $settings = Faktorak_Shipping_Invoice_Settings::instance();
    }

    $mode = $settings->get_setting( 'print_field_mode' );
    if ( 'selected' !== $mode ) {
        return true;
    }

    $selected = (array) $settings->get_setting( 'print_fields_' . $template );
    return in_array( $field_key, $selected, true );
}

function faktorak_is_print_document_request() {
    $invoice_get = isset( $_GET['invoice'] ) ? sanitize_text_field( wp_unslash( $_GET['invoice'] ) ) : '';
    $label_get   = isset( $_GET['shipping_label'] ) ? sanitize_text_field( wp_unslash( $_GET['shipping_label'] ) ) : '';
    $item_list_get = isset( $_GET['item_list'] ) ? sanitize_text_field( wp_unslash( $_GET['item_list'] ) ) : '';

    if ( 'true' === $invoice_get || 'true' === $label_get || 'true' === $item_list_get ) {
        return true;
    }

    if ( function_exists( 'get_query_var' ) ) {
        $invoice_qv = get_query_var( 'invoice', '' );
        $label_qv   = get_query_var( 'shipping_label', '' );
        $item_list_qv = get_query_var( 'item_list', '' );
        if ( 'true' === $invoice_qv || 'true' === $label_qv || 'true' === $item_list_qv ) {
            return true;
        }
    }

    return false;
}

function faktorak_disable_native_lazyload_for_print( $default, $tag_name, $context ) {
    if ( faktorak_is_print_document_request() ) {
        return false;
    }
    return $default;
}
add_filter( 'wp_lazy_loading_enabled', 'faktorak_disable_native_lazyload_for_print', 10, 3 );

function faktorak_disable_perfmatters_lazyload_for_print( $lazyload ) {
    if ( faktorak_is_print_document_request() ) {
        return false;
    }
    return $lazyload;
}
add_filter( 'perfmatters_lazyload', 'faktorak_disable_perfmatters_lazyload_for_print' );

function faktorak_perfmatters_lazyload_excluded_attributes( $attributes ) {
    if ( ! is_array( $attributes ) ) {
        return $attributes;
    }

    $attributes[] = 'class="faktorak-no-lazy';
    $attributes[] = "class='faktorak-no-lazy";
    $attributes[] = 'class="no-lazy';
    $attributes[] = "class='no-lazy";
    $attributes[] = 'data-no-lazy="1"';
    $attributes[] = "data-no-lazy='1'";
    return $attributes;
}
add_filter( 'perfmatters_lazyload_excluded_attributes', 'faktorak_perfmatters_lazyload_excluded_attributes' );

function faktorak_get_assets_url() {
    if ( defined( 'FAKTORAK_PLUGIN_URL' ) ) {
        return trailingslashit( FAKTORAK_PLUGIN_URL ) . 'assets/';
    }
    return plugin_dir_url( __FILE__ ) . '../assets/';
}

/**
 * نسخه asset را بر اساس زمان تغییر فایل برمی‌گرداند تا کش مرورگر با هر ویرایش تازه شود.
 * اگر فایل پیدا نشد، به FAKTORAK_VERSION برمی‌گردد.
 *
 * @param string $relative_path مسیر نسبی داخل پوشه assets/ مثل 'css/shipping-label.css'
 * @return string
 */
function faktorak_asset_ver( $relative_path ) {
    $base = defined( 'FAKTORAK_PLUGIN_DIR' ) ? trailingslashit( FAKTORAK_PLUGIN_DIR ) : plugin_dir_path( __FILE__ ) . '../';
    $file = $base . 'assets/' . ltrim( $relative_path, '/' );
    if ( file_exists( $file ) ) {
        return (string) filemtime( $file );
    }
    return defined( 'FAKTORAK_VERSION' ) ? FAKTORAK_VERSION : '1.0.0';
}

function faktorak_enqueue_custom_fonts_style() {
    $assets_url = faktorak_get_assets_url();

    if ( ! wp_style_is( 'faktorak-custom-fonts', 'registered' ) ) {
        wp_register_style(
            'faktorak-custom-fonts',
            $assets_url . 'css/custom-fonts.css',
            array(),
            faktorak_asset_ver( 'css/custom-fonts.css' )
        );
    }

    wp_enqueue_style( 'faktorak-custom-fonts' );

    static $inline_added = false;
    if ( ! $inline_added ) {
        // فونت متغیر «استعداد» (اعداد فارسی) — لایسنس آزاد OFL، سازگار با مخزن وردپرس
        $font_url     = $assets_url . 'fonts/Estedad-FD.woff2';
        $inline_css   = "@font-face{font-family:'Estedad';src:url('" . esc_url( $font_url ) . "') format('woff2');font-weight:100 900;font-style:normal;font-display:swap;}";
        wp_add_inline_style( 'faktorak-custom-fonts', $inline_css );
        $inline_added = true;
    }
}


/*----------------------------
  ADMIN FUNCTIONS
----------------------------*/

function faktorak_shipping_invoice_add_menu() {
    $settings = Faktorak_Shipping_Invoice_Settings::instance();
    add_menu_page(
        'تنظیمات فاکتورک', 'فاکتورک', 'manage_options', 'shipping-invoice-settings',
        array($settings, 'settings_page'), 'dashicons-media-document', 80
    );
    add_submenu_page(
        'shipping-invoice-settings',
        'فاکتور دستی',
        'فاکتور دستی',
        'manage_woocommerce',
        'faktorak-manual-invoices',
        'faktorak_manual_invoice_page'
    );
    add_submenu_page(
        'shipping-invoice-settings',
        'لیست فاکتورها',
        'لیست فاکتورها',
        'manage_woocommerce',
        'faktorak-manual-invoices-list',
        'faktorak_manual_invoices_list_page'
    );
}

function faktorak_shipping_invoice_register_settings() {
    $settings = Faktorak_Shipping_Invoice_Settings::instance();
    $settings->register_settings();
}

function faktorak_render_admin_nav( $active = 'settings' ) {
    $items = array(
        'settings'      => array(
            'label' => 'تنظیمات فاکتور',
            'url'   => admin_url( 'admin.php?page=shipping-invoice-settings&tab=settings' ),
        ),
        'orders_export' => array(
            'label' => 'خروجی‌ها',
            'url'   => admin_url( 'admin.php?page=shipping-invoice-settings&tab=orders_export' ),
        ),
        'manual'        => array(
            'label' => 'فاکتور دستی',
            'url'   => admin_url( 'admin.php?page=faktorak-manual-invoices' ),
        ),
        'list'          => array(
            'label' => 'لیست فاکتورها',
            'url'   => admin_url( 'admin.php?page=faktorak-manual-invoices-list' ),
        ),
        'other_products' => array(
            'label' => 'محصولات دیگر',
            'url'   => admin_url( 'admin.php?page=shipping-invoice-settings&tab=other_products' ),
        ),
        'support'       => array(
            'label' => 'پشتیبانی',
            'url'   => admin_url( 'admin.php?page=shipping-invoice-settings&tab=support' ),
        ),
    );

    /**
     * افزونه‌های جانبی (مثل فاکتورک پرو) می‌توانند با این فیلتر یک تب به نوار
     * پیشخوان فاکتورک اضافه کنند. هر آیتم: key => [ 'label', 'url', 'class' (اختیاری) ].
     */
    $items = apply_filters( 'faktorak_admin_nav_items', $items, $active );
    if ( class_exists( 'Faktorak_Pro_Promotion' ) && ! Faktorak_Pro_Promotion::is_active() && ! isset( $items['pro'] ) ) {
        $items['pro_upgrade'] = array(
            'label'  => Faktorak_Pro_Promotion::is_installed() ? 'فعال‌سازی پرو' : 'ارتقا به پرو',
            'url'    => Faktorak_Pro_Promotion::action_url(),
            'class'  => 'is-pro-cta',
            'target' => Faktorak_Pro_Promotion::is_installed() ? '' : '_blank',
        );
    }
    ?>
    <nav class="fak-tabs-nav" aria-label="تب‌های فاکتورک">
        <?php foreach ( $items as $key => $item ) : ?>
            <a href="<?php echo esc_url( $item['url'] ); ?>" class="<?php echo esc_attr( trim( ( $active === $key ? 'active' : '' ) . ' ' . ( $item['class'] ?? '' ) ) ); ?>"<?php echo ! empty( $item['target'] ) ? ' target="' . esc_attr( $item['target'] ) . '" rel="noopener"' : ''; ?>>
                <?php echo esc_html( $item['label'] ); ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <?php
}

/**
 * روی صفحات خودِ فاکتورک، نوتیس‌های سایر افزونه‌ها/هسته وردپرس (تبلیغ، بروزرسانی و...)
 * را حذف می‌کند تا فقط نوتیس‌های خودمان (مثلاً هشدار نبود ووکامرس) نمایش داده شوند.
 */
function faktorak_hide_foreign_admin_notices() {
    $screen = get_current_screen();
    if ( ! $screen || false === strpos( $screen->id, 'shipping-invoice-settings' ) ) {
        return;
    }

    global $wp_filter;
    $own_dir = trailingslashit( dirname( __DIR__ ) ); // پوشه ریشه افزونه فاکتورک

    foreach ( array( 'admin_notices', 'all_admin_notices', 'network_admin_notices' ) as $hook ) {
        if ( empty( $wp_filter[ $hook ] ) || ! isset( $wp_filter[ $hook ]->callbacks ) ) {
            continue;
        }
        foreach ( $wp_filter[ $hook ]->callbacks as $priority => $callbacks ) {
            foreach ( $callbacks as $id => $cb ) {
                $file = faktorak_get_callback_file( $cb['function'] );
                if ( '' === $file || 0 !== strpos( $file, $own_dir ) ) {
                    unset( $wp_filter[ $hook ]->callbacks[ $priority ][ $id ] );
                }
            }
        }
    }
}

/**
 * فایل تعریف‌شده یک callback هوک را برمی‌گرداند (برای تشخیص متعلق‌بودن به فاکتورک).
 */
function faktorak_get_callback_file( $function ) {
    try {
        if ( is_array( $function ) && 2 === count( $function ) ) {
            $ref = new ReflectionMethod( $function[0], $function[1] );
        } elseif ( is_string( $function ) && false !== strpos( $function, '::' ) ) {
            $ref = new ReflectionMethod( $function );
        } elseif ( is_object( $function ) || is_string( $function ) ) {
            $ref = new ReflectionFunction( $function );
        } else {
            return '';
        }
        return (string) $ref->getFileName();
    } catch ( Throwable $e ) {
        return '';
    }
}

/**
 * هدر یکپارچه پیشخوان فاکتورک.
 */
function faktorak_render_admin_header() {
    $version = defined( 'FAKTORAK_VERSION' ) ? FAKTORAK_VERSION : '';
    ?>
    <h1 class="screen-reader-text">تنظیمات فاکتورک</h1>
    <header class="faktorak-dashboard-header">
        <div class="faktorak-dashboard-brand">
            <div>
                <p class="fak-page-title">تنظیمات فاکتورک</p>
                <p>تنظیمات چاپ، خروجی سفارشات، فاکتور دستی و لیست فاکتورها را از یک پیشخوان یکپارچه مدیریت کنید.</p>
            </div>
        </div>
        <?php if ( '' !== $version ) : ?>
            <span class="faktorak-version-badge">نسخه <?php echo esc_html( $version ); ?></span>
        <?php endif; ?>
    </header>
    <?php
}

function faktorak_get_other_products() {
    $image_base = defined( 'FAKTORAK_PLUGIN_URL' )
        ? trailingslashit( FAKTORAK_PLUGIN_URL ) . 'assets/images/other-products/'
        : plugin_dir_url( __FILE__ ) . '../assets/images/other-products/';

    $products = array(
        array(
            'title'       => 'افزونه اعلان سفارش ووکامرس به بله، ایتا و روبیکا + فرم‌ساز',
            'description' => 'ارسال خودکار سفارش‌های ووکامرس و فرم‌های المنتور و Gravity Forms به بله، ایتا و روبیکا با صف ارسال و تلاش مجدد.',
            'url'         => 'https://sajjadshadloo.ir/product/messenger-woocommerce-notifier/',
            'image'       => $image_base . 'messenger-woocommerce-notifier.webp',
            'button'      => 'مشاهده محصول',
            'badge'       => 'بله، ایتا و روبیکا',
        ),
        array(
            'title'       => 'افزونه بله پرس',
            'description' => 'اتصال فروشگاه ووکامرس به ربات بله برای مدیریت سفارش، موجودی و مشتری مستقیم از گوشی.',
            'url'         => 'https://sajjadshadloo.ir/product/bale-press-manager/',
            'image'       => $image_base . 'bale-press-manager.webp',
            'button'      => 'مشاهده محصول',
            'badge'       => 'بله',
        ),
        array(
            'title'       => 'افزونه اتصال وردپرس به تلگرام',
            'description' => 'ارسال خودکار نوشته‌ها و سفارش‌های ووکامرس به تلگرام برای اطلاع‌رسانی فوری و پیگیری سریع‌تر رویدادهای سایت.',
            'url'         => 'https://sajjadshadloo.ir/product/telegram-notification-wordpress-plugin/',
            'image'       => $image_base . 'telegram.webp',
            'button'      => 'مشاهده محصول',
            'badge'       => 'تلگرام',
        ),
        array(
            'title'       => 'افزونه گزارشیار',
            'description' => 'گزارش‌گیری پیشرفته ووکامرس با رابط فارسی و نمودارهای فروش، سود و مشتریان برای تحلیل دقیق عملکرد فروشگاه.',
            'url'         => 'https://sajjadshadloo.ir/product/gozareshyar/',
            'image'       => $image_base . 'gozareshyar.webp',
            'button'      => 'مشاهده محصول',
            'badge'       => 'گزارش فروش',
        ),
    );

    return apply_filters( 'faktorak_other_products', $products );
}

function faktorak_render_other_products_tab() {
    $products = faktorak_get_other_products();
    ?>
    <section class="fak-card faktorak-other-products">
        <div class="faktorak-other-products__head">
            <div>
                <h2 class="fak-card-title">محصولات دیگر</h2>
                <p>چند محصول کاربردی دیگر که می‌تواند کنار فاکتورک برای مدیریت بهتر فروشگاه استفاده شود.</p>
            </div>
        </div>

        <?php if ( empty( $products ) ) : ?>
            <div class="faktorak-empty-state">
                هنوز محصولی برای نمایش ثبت نشده است.
            </div>
        <?php else : ?>
            <div class="faktorak-other-products__grid">
                <?php foreach ( $products as $product ) :
                    $title       = isset( $product['title'] ) ? (string) $product['title'] : '';
                    $description = isset( $product['description'] ) ? (string) $product['description'] : '';
                    $url         = isset( $product['url'] ) ? (string) $product['url'] : '';
                    $image       = isset( $product['image'] ) ? (string) $product['image'] : '';
                    $button      = isset( $product['button'] ) ? (string) $product['button'] : 'مشاهده محصول';
                    $badge       = isset( $product['badge'] ) ? (string) $product['badge'] : '';

                    if ( '' === trim( $title ) ) {
                        continue;
                    }
                    ?>
                    <article class="faktorak-product-card">
                        <?php if ( '' !== trim( $image ) ) : ?>
                            <a class="faktorak-product-card__image" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer">
                                <img src="<?php echo esc_url( $image ); ?>" alt="<?php echo esc_attr( $title ); ?>" loading="lazy" decoding="async">
                            </a>
                        <?php endif; ?>
                        <div class="faktorak-product-card__body">
                            <?php if ( '' !== trim( $badge ) ) : ?>
                                <span class="faktorak-product-card__badge"><?php echo esc_html( $badge ); ?></span>
                            <?php endif; ?>
                            <h3><?php echo esc_html( $title ); ?></h3>
                            <?php if ( '' !== trim( $description ) ) : ?>
                                <p><?php echo esc_html( $description ); ?></p>
                            <?php endif; ?>
                        </div>
                        <?php if ( '' !== trim( $url ) ) : ?>
                            <a class="button button-primary" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer">
                                <?php echo esc_html( $button ); ?>
                            </a>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <?php
}

function faktorak_get_order_invoice_url( $order_id, $context = 'admin' ) {
    $order_id = absint( $order_id );
    if ( ! $order_id ) {
        return '';
    }

    $order = wc_get_order( $order_id );
    if ( ! $order ) {
        return '';
    }

    $is_proforma = $order->has_status( 'proforma-invoice' ) || 'proforma' === $order->get_meta( '_faktorak_doc_type' );
    $params      = array(
        'invoice'        => 'true',
        'order_id'       => $order_id,
        'context'        => sanitize_key( $context ),
        'faktorak_token' => wp_create_nonce( 'faktorak_inv_' . $order_id ),
    );
    if ( $is_proforma ) {
        $params['is_proforma'] = 'true';
    }

    return add_query_arg( $params, home_url() );
}

function faktorak_get_order_shipping_label_url( $order_id, $context = 'admin' ) {
    $order_id = absint( $order_id );
    if ( ! $order_id ) {
        return '';
    }

    return add_query_arg(
        array(
            'shipping_label' => 'true',
            'order_id'       => $order_id,
            'context'        => sanitize_key( $context ),
            'faktorak_token' => wp_create_nonce( 'faktorak_lbl_' . $order_id ),
        ),
        home_url()
    );
}

function faktorak_item_list_is_enabled() {
    return 'yes' === Faktorak_Shipping_Invoice_Settings::instance()->get_setting( 'enable_item_list' );
}

function faktorak_get_order_item_list_url( $order_id, $context = 'admin' ) {
    $order_id = absint( $order_id );
    if ( ! $order_id || ! faktorak_item_list_is_enabled() || ! wc_get_order( $order_id ) ) {
        return '';
    }

    return add_query_arg(
        array(
            'item_list'      => 'true',
            'order_id'       => $order_id,
            'context'        => sanitize_key( $context ),
            'faktorak_token' => wp_create_nonce( 'faktorak_items_' . $order_id ),
        ),
        home_url()
    );
}

/**
 * شماره نمایشی فاکتور رسمی. پیش‌فرض همان شماره سفارش است؛ افزونه‌های جانبی
 * (مثل فاکتورک پرو، با شماره‌گذاری پیوسته) می‌توانند با فیلتر شماره دیگری بدهند.
 *
 * @param WC_Order $order
 * @return string
 */
function faktorak_get_invoice_number( $order ) {
    return (string) apply_filters( 'faktorak_invoice_number', (string) $order->get_order_number(), $order );
}

/**
 * بررسی مجوز مشاهده سند چاپی (فاکتور/لیبل): مدیر فروشگاه یا دارنده توکن معتبر.
 */
function faktorak_current_user_can_view_print_document( $order_id, $nonce_action_prefix ) {
    if ( current_user_can( 'manage_woocommerce' ) || current_user_can( 'edit_shop_orders' ) ) {
        return true;
    }

    $order_id = absint( $order_id );
    $token    = isset( $_GET['faktorak_token'] ) ? sanitize_text_field( wp_unslash( $_GET['faktorak_token'] ) ) : '';

    return $order_id && $token && wp_verify_nonce( $token, $nonce_action_prefix . $order_id );
}

function faktorak_get_order_payment_url( $order_id, $context = 'frontend' ) {
    $order_id = absint( $order_id );
    if ( ! $order_id ) {
        return '';
    }

    $order = wc_get_order( $order_id );
    // بازپرداخت (OrderRefund) لینک پرداخت ندارد؛ فقط سفارش واقعی.
    if ( ! $order || ! method_exists( $order, 'get_checkout_payment_url' ) ) {
        return '';
    }

    $is_proforma = ( $order->has_status( 'proforma-invoice' ) || 'proforma' === $order->get_meta( '_faktorak_doc_type' ) );

    if ( $is_proforma ) {
        return add_query_arg(
            array(
                'faktorak_proforma_pay' => 'true',
                'order_id'              => $order_id,
                'context'               => sanitize_key( $context ),
                'key'                   => $order->get_order_key(),
            ),
            home_url()
        );
    }

    return $order->get_checkout_payment_url();
}

function faktorak_handle_proforma_payment_link() {
    if ( ! isset( $_GET['faktorak_proforma_pay'] ) || 'true' !== sanitize_text_field( wp_unslash( $_GET['faktorak_proforma_pay'] ) ) ) {
        return;
    }

    $order_id  = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;
    $order_key = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
    if ( ! $order_id || ! $order_key ) {
        wp_die( esc_html__( 'دسترسی غیرمجاز به لینک پرداخت.', 'faktorak' ) );
    }

    $order = wc_get_order( $order_id );
    $is_proforma = $order && ( $order->has_status( 'proforma-invoice' ) || 'proforma' === $order->get_meta( '_faktorak_doc_type' ) );
    if ( ! $order || ! $is_proforma || ! hash_equals( (string) $order->get_order_key(), (string) $order_key ) ) {
        wp_die( esc_html__( 'سفارش معتبر نیست.', 'faktorak' ) );
    }

    if ( $order->is_paid() ) {
        wp_safe_redirect( faktorak_get_order_invoice_url( $order_id, 'frontend' ) );
        exit;
    }

    if ( $order->has_status( 'proforma-invoice' ) ) {
        $order->update_status( 'pending', __( 'پیش‌فاکتور از طریق لینک پرداخت به سفارش قابل پرداخت تبدیل شد.', 'faktorak' ) );
    }

    $payment_url = $order->get_checkout_payment_url();
    if ( $payment_url ) {
        wp_safe_redirect( $payment_url );
        exit;
    }

    wp_die( esc_html__( 'امکان ساخت لینک پرداخت وجود ندارد.', 'faktorak' ) );
}

/**
 * دکمه «کپی لینک پرداخت» را برای مدیر فروشگاه چاپ می‌کند.
 *
 * دکمه «پرداخت» کاری است که مشتری می‌خواهد؛ کاری که مدیر معمولاً می‌خواهد این است
 * که همان لینک را بردارد و برای مشتری بفرستد. پس این دکمه فقط برای کسی نمایش داده
 * می‌شود که اجازه مدیریت سفارش‌ها دارد.
 *
 * @param string $payment_url لینک پرداخت؛ اگر خالی باشد چیزی چاپ نمی‌شود.
 * @param string $class       کلاس دکمه، متناسب با قالبی که آن را صدا می‌زند.
 * @return void
 */
function faktorak_render_copy_payment_link_button( $payment_url, $class = 'button' ) {
    if ( '' === (string) $payment_url || ! faktorak_can_manage_manual_invoices() ) {
        return;
    }

    printf(
        '<button type="button" class="%1$s" data-faktorak-copy="%2$s" data-faktorak-copy-done="%3$s" data-faktorak-copy-fail="%4$s">%5$s</button>',
        esc_attr( $class ),
        esc_url( $payment_url ),
        esc_attr__( 'کپی شد', 'faktorak' ),
        esc_attr__( 'کپی نشد — دستی انتخاب کنید', 'faktorak' ),
        esc_html__( 'کپی لینک پرداخت', 'faktorak' )
    );
}

/**
 * آیا این سفارش یکی از اسناد فاکتورک است؟ (فاکتور دستی، پیش‌فاکتور یا فاکتور رسمی)
 *
 * @param WC_Order $order
 * @return bool
 */
function faktorak_is_faktorak_document( $order ) {
    if ( ! $order instanceof WC_Order ) {
        return false;
    }

    if ( 'yes' === $order->get_meta( '_faktorak_manual_invoice' ) ) {
        return true;
    }

    if ( $order->has_status( 'proforma-invoice' ) ) {
        return true;
    }

    return in_array( $order->get_meta( '_faktorak_doc_type' ), array( 'proforma', 'official' ), true );
}

/**
 * آیا این درخواست، کلید معتبرِ همین سفارشِ فاکتورک را همراه دارد؟
 *
 * «کلید سفارش» رشته تصادفیِ خود ووکامرس است که در لینک پرداخت/فاکتور می‌آید.
 * داشتنِ آن یعنی این لینک از سمت فروشگاه برای این سفارش صادر شده. مبنای مشترکِ
 * هر دو فیلتر پایین است تا قانون دسترسی یک‌جا تعریف شود، نه دو جا.
 *
 * @param WC_Order|false|null $order
 * @return bool
 */
function faktorak_link_holder_may_access_order( $order ) {
    if ( ! $order instanceof WC_Order || ! faktorak_is_faktorak_document( $order ) ) {
        return false;
    }

    $order_key = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    if ( '' === $order_key ) {
        return false;
    }

    return hash_equals( (string) $order->get_order_key(), $order_key );
}

/**
 * سفارشی که همین حالا در صفحه «پرداخت سفارش» یا «سفارش دریافت شد» باز است.
 *
 * بعضی فیلترهای ووکامرس فقط یک بولین می‌دهند و خود سفارش را پاس نمی‌کنند؛ این
 * تابع سفارش را از query_var همان صفحه بیرون می‌کشد.
 *
 * @return WC_Order|false
 */
function faktorak_get_current_checkout_order() {
    global $wp;

    $order_id = 0;
    if ( isset( $wp->query_vars['order-pay'] ) ) {
        $order_id = absint( $wp->query_vars['order-pay'] );
    } elseif ( isset( $wp->query_vars['order-received'] ) ) {
        $order_id = absint( $wp->query_vars['order-received'] );
    }

    return $order_id ? wc_get_order( $order_id ) : false;
}

/**
 * مرحله «تأیید ایمیل» ووکامرس را برای دارنده لینک معتبر فاکتور برمی‌دارد.
 *
 * ووکامرس از بازدیدکننده لاگین‌نکرده می‌خواهد ایمیل سفارش را تأیید کند تا جزئیات
 * سفارش را ببیند. برای فروشگاه‌های ایرانی این مرحله عملاً بن‌بست است: بخش بزرگی از
 * مشتری‌ها ایمیل ندارند یا ایمیلی که هنگام ثبت سفارش وارد شده در دسترسشان نیست.
 *
 * تصمیم آگاهانه فروشگاه: داشتنِ لینک امضاشده برای دیدن و پرداخت فاکتور کافی است.
 * در عوض، هرکس لینک را داشته باشد جزئیات سفارش را هم می‌بیند.
 *
 * هر دو زمینه پوشش داده می‌شود؛ اگر فقط order-pay را برداریم، مشتری بعد از پرداخت
 * در صفحه «سفارش دریافت شد» دوباره پشت همین دیوار گیر می‌کند.
 *
 * @param bool     $required آیا تأیید ایمیل لازم است.
 * @param WC_Order $order    سفارش مربوطه.
 * @param string   $context  order-pay یا order-received.
 * @return bool
 */
function faktorak_skip_email_verification_for_link_holder( $required, $order, $context ) {
    if ( ! $required ) {
        return $required;
    }

    if ( ! in_array( $context, array( 'order-pay', 'order-received' ), true ) ) {
        return $required;
    }

    if ( ! faktorak_link_holder_may_access_order( $order ) ) {
        return $required;
    }

    return false;
}
add_filter( 'woocommerce_order_email_verification_required', 'faktorak_skip_email_verification_for_link_holder', 10, 3 );

/**
 * دیوار «برای مشاهده این سفارش وارد شوید» را در صفحه «سفارش دریافت شد» برمی‌دارد.
 *
 * بدون این، مسیر پرداخت نصفه می‌ماند: مشتری با لینک وارد می‌شود، پرداخت می‌کند، و
 * بلافاصله بعد از پرداخت به‌جای رسید، فرم ورود می‌بیند — چون سفارش به یک حساب
 * کاربری وصل است ولی خودش لاگین نیست.
 *
 * فیلتر ووکامرس فقط یک بولین می‌گیرد و سفارش را پاس نمی‌دهد، پس سفارشِ همان صفحه
 * را از query_var می‌خوانیم و مثل بقیه دروازه‌ها فقط با کلید معتبرِ سند فاکتورک
 * اجازه می‌دهیم.
 *
 * @param bool $verify آیا کاربر شناخته‌شده باید لاگین کند.
 * @return bool
 */
function faktorak_skip_login_wall_on_order_received( $verify ) {
    if ( ! $verify ) {
        return $verify;
    }

    if ( ! faktorak_link_holder_may_access_order( faktorak_get_current_checkout_order() ) ) {
        return $verify;
    }

    return false;
}
add_filter( 'woocommerce_order_received_verify_known_shoppers', 'faktorak_skip_login_wall_on_order_received' );

/**
 * اجازه پرداخت را به دارنده لینک امضاشده فاکتور می‌دهد.
 *
 * چرا لازم است: ووکامرس در مرحله «ثبت» پرداخت (WC_Form_Handler::pay_action) فقط
 * کلید سفارش را با hash_equals چک می‌کند و هیچ چک دسترسی‌ای ندارد؛ ولی در مرحله
 * «نمایش» همان صفحه (WC_Shortcode_Checkout::order_pay) اصرار دارد بیننده خودِ
 * مشتری باشد. نتیجه این ناهماهنگی، پیام گنگ «این سفارش نمی‌تواند پرداخت شود» است
 * برای هر کسی که لینک را از طرف مشتری باز می‌کند — مدیر فروشگاه که می‌خواهد
 * پرداخت کارت‌به‌کارت را ثبت کند، یا کسی که فاکتور برایش فرستاده شده.
 *
 * این فیلتر آن دو دروازه را هم‌تراز می‌کند و همان قانونی را در نمایش اعمال می‌کند
 * که ووکامرس خودش هنگام ثبت پرداخت دارد: «کلید درست را داری؟ پس می‌توانی پرداخت
 * کنی.» دامنه‌اش عمداً محدود است: فقط اسناد فاکتورک، و فقط با کلید معتبر همان
 * سفارش. سفارش‌های عادی فروشگاه دقیقاً مثل قبل رفتار می‌کنند.
 *
 * پرداخت‌کننده مالک سفارش نمی‌شود؛ pay_action هیچ‌جا set_customer_id صدا نمی‌زند.
 *
 * @param array $allcaps دسترسی‌های فعلی کاربر.
 * @param array $caps    دسترسی‌های موردنیاز.
 * @param array $args    [ نام دسترسی, شناسه کاربر, شناسه سفارش ].
 * @return array
 */
function faktorak_grant_pay_for_order_to_link_holder( $allcaps, $caps, $args ) {
    if ( empty( $caps[0] ) || 'pay_for_order' !== $caps[0] ) {
        return $allcaps;
    }

    // ووکامرس خودش اجازه داده (مشتریِ سفارش یا سفارش مهمان)؛ کاری نداریم.
    if ( ! empty( $allcaps['pay_for_order'] ) ) {
        return $allcaps;
    }

    $order_id = isset( $args[2] ) ? absint( $args[2] ) : 0;
    if ( ! $order_id ) {
        return $allcaps;
    }

    // wc_get_order() می‌تواند خودش دسترسی چک کند؛ از بازگشت بی‌پایان جلوگیری می‌کنیم.
    static $running = false;
    if ( $running ) {
        return $allcaps;
    }

    $running = true;
    $order   = wc_get_order( $order_id );
    $running = false;

    if ( ! faktorak_link_holder_may_access_order( $order ) ) {
        return $allcaps;
    }

    $allcaps['pay_for_order'] = true;

    return $allcaps;
}
add_filter( 'user_has_cap', 'faktorak_grant_pay_for_order_to_link_holder', 10, 3 );

function faktorak_can_manage_manual_invoices() {
    return current_user_can( 'manage_woocommerce' ) || current_user_can( 'edit_shop_orders' );
}

/**
 * تبدیل ارقام فارسی/عربی و جداکننده‌های بومی به فرمت قابل فهم برای wc_format_decimal.
 * بدون این تبدیل، مبلغی مثل «۲۵۰۰۰۰» بی‌صدا صفر ثبت می‌شد.
 */
function faktorak_normalize_decimal_input( $value ) {
    $value = (string) $value;
    $value = str_replace(
        array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ),
        array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' ),
        $value
    );
    $value = str_replace(
        array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' ),
        array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' ),
        $value
    );
    // جداکننده هزارگان (فارسی/عربی/لاتین) و فاصله‌ها حذف، ممیز فارسی به نقطه تبدیل می‌شود.
    // کامای لاتین در فیلدهای مبلغ همیشه هزارگان است؛ اعشار باید با نقطه وارد شود.
    $value = str_replace( array( '٬', '،', ',', ' ', "\xC2\xA0" ), '', $value );
    $value = str_replace( '٫', '.', $value );
    return trim( $value );
}

/** Calculate a manual invoice line while keeping WooCommerce subtotal/total semantics. */
function faktorak_calculate_manual_line_amounts( $unit_price, $quantity, $discount_type = 'fixed', $discount_value = 0 ) {
    $unit_price     = max( 0, (float) $unit_price );
    $quantity       = max( 1, absint( $quantity ) );
    $discount_value = max( 0, (float) $discount_value );
    $subtotal       = $unit_price * $quantity;

    if ( 'percent' === $discount_type ) {
        $discount = $subtotal * ( min( 100, $discount_value ) / 100 );
    } else {
        $discount = $discount_value;
    }
    $discount = min( $subtotal, max( 0, $discount ) );

    return array(
        'subtotal' => $subtotal,
        'discount' => $discount,
        'total'    => max( 0, $subtotal - $discount ),
    );
}

function faktorak_handle_manual_invoice_payment_link() {
    if ( ! isset( $_GET['faktorak_manual_pay'] ) || 'true' !== sanitize_text_field( wp_unslash( $_GET['faktorak_manual_pay'] ) ) ) {
        return;
    }

    $order_id  = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;
    $order_key = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
    if ( ! $order_id || ! $order_key ) {
        wp_die( esc_html__( 'دسترسی غیرمجاز به لینک پرداخت.', 'faktorak' ) );
    }

    $order = wc_get_order( $order_id );
    if ( ! $order || 'yes' !== $order->get_meta( '_faktorak_manual_invoice' ) || ! hash_equals( (string) $order->get_order_key(), (string) $order_key ) ) {
        wp_die( esc_html__( 'سفارش معتبر نیست.', 'faktorak' ) );
    }

    if ( $order->is_paid() ) {
        wp_safe_redirect( faktorak_get_order_invoice_url( $order_id, 'frontend' ) );
        exit;
    }

    if ( $order->has_status( 'proforma-invoice' ) ) {
        $order->update_status( 'pending', __( 'پیش‌فاکتور دستی از طریق لینک پرداخت به سفارش قابل پرداخت تبدیل شد.', 'faktorak' ) );
    }

    $payment_url = $order->get_checkout_payment_url();
    if ( $payment_url ) {
        wp_safe_redirect( $payment_url );
        exit;
    }

    wp_die( esc_html__( 'امکان ساخت لینک پرداخت وجود ندارد.', 'faktorak' ) );
}

function faktorak_find_user_by_phone( $phone ) {
    $phone = preg_replace( '/\D+/', '', (string) $phone );
    if ( '' === $phone ) {
        return 0;
    }

    $query = new WP_User_Query(
        array(
            'number'     => 1,
            'fields'     => 'ID',
            'meta_query' => array(
                array(
                    'key'     => 'billing_phone',
                    'value'   => $phone,
                    'compare' => 'LIKE',
                ),
            ),
        )
    );
    $ids = $query->get_results();
    return ! empty( $ids[0] ) ? (int) $ids[0] : 0;
}

/**
 * پیدا کردن کاربر عضو فقط با شناسه انتخاب‌شده، ایمیل یا موبایل.
 * تطبیق بر اساس نام حذف شد؛ دو مشتری هم‌نام باعث اتصال فاکتور به حساب اشتباه می‌شد.
 */
function faktorak_find_existing_customer_user_id( $customer_user_id, $email, $phone, $first_name = '', $last_name = '' ) {
    $user_id = absint( $customer_user_id );
    if ( $user_id && get_user_by( 'id', $user_id ) ) {
        return $user_id;
    }

    if ( $email ) {
        $user = get_user_by( 'email', $email );
        if ( $user && ! empty( $user->ID ) ) {
            return (int) $user->ID;
        }
    }

    $phone_user_id = faktorak_find_user_by_phone( $phone );
    if ( $phone_user_id ) {
        return $phone_user_id;
    }

    return 0;
}

/** Only unpaid manual proformas can be changed from the Faktorak editor. */
function faktorak_manual_proforma_is_editable( $order ) {
    return $order instanceof WC_Order
        && 'yes' === $order->get_meta( '_faktorak_manual_invoice' )
        && 'proforma' === $order->get_meta( '_faktorak_doc_type' )
        && ! $order->is_paid()
        && ! $order->has_status( array( 'completed', 'refunded', 'cancelled' ) );
}

function faktorak_get_manual_proforma_edit_url( $order_id ) {
    return wp_nonce_url(
        add_query_arg( array( 'page' => 'faktorak-manual-invoices', 'edit_order' => absint( $order_id ) ), admin_url( 'admin.php' ) ),
        'faktorak_edit_manual_invoice_' . absint( $order_id )
    );
}

/** لینک «کپی فاکتور»: فرم ساخت را با اقلام و مشخصات یک فاکتور دستی قبلی پر می‌کند. */
function faktorak_get_manual_invoice_copy_url( $order_id ) {
    return wp_nonce_url(
        add_query_arg( array( 'page' => 'faktorak-manual-invoices', 'copy_order' => absint( $order_id ) ), admin_url( 'admin.php' ) ),
        'faktorak_copy_manual_invoice_' . absint( $order_id )
    );
}

function faktorak_get_manual_invoice_edit_data( $order ) {
    $data = array(
        'customer_user_id' => $order->get_customer_id(), 'doc_type' => $order->get_meta( '_faktorak_doc_type' ) ?: 'proforma',
        'first_name' => $order->get_billing_first_name(), 'last_name' => $order->get_billing_last_name(),
        'phone' => $order->get_billing_phone(), 'email' => $order->get_billing_email(),
        'state' => $order->get_billing_state(), 'city' => $order->get_billing_city(),
        'postcode' => $order->get_billing_postcode(), 'address' => $order->get_billing_address_1(),
        'buyer_national_id' => $order->get_meta( '_faktorak_buyer_national_id' ),
        'buyer_economic_code' => $order->get_meta( '_faktorak_buyer_economic_code' ),
        'shipping_title' => '', 'shipping_cost' => '',
        'discount_label' => $order->get_meta( '_faktorak_manual_discount_label' ),
        'discount_type' => $order->get_meta( '_faktorak_manual_discount_type' ) ?: 'fixed',
        'discount_value' => $order->get_meta( '_faktorak_manual_discount_value' ),
        'tax_type' => $order->get_meta( '_faktorak_manual_tax_type' ) ?: 'percent',
        'tax_value' => $order->get_meta( '_faktorak_manual_tax_value' ),
        'items' => array(), 'extra_fees' => array(),
    );
    foreach ( $order->get_items( 'line_item' ) as $item ) {
        $quantity = max( 1, (int) $item->get_quantity() );
        $subtotal = (float) $item->get_subtotal();
        $discount_type  = $item->get_meta( '_faktorak_manual_discount_type' ) ?: 'fixed';
        $discount_value = $item->get_meta( '_faktorak_manual_discount_value' );
        if ( '' === (string) $discount_value ) {
            $discount_type = 'fixed';
            $discount_value = max( 0, $subtotal - (float) $item->get_total() );
        }
        $product = $item->get_product();
        $is_custom = 'yes' === $item->get_meta( '_faktorak_custom_item' ) || ! $product;
        $data['items'][] = array(
            'type' => $is_custom ? 'custom' : 'product', 'product_id' => $is_custom ? 0 : $product->get_id(),
            'name' => $item->get_name(), 'sku' => $is_custom ? 'سفارشی' : $product->get_sku(),
            'unit_price' => $subtotal / $quantity, 'quantity' => $quantity,
            'discount_type' => $discount_type, 'discount_value' => $discount_value,
        );
    }
    foreach ( $order->get_items( 'shipping' ) as $shipping ) {
        $data['shipping_title'] = $shipping->get_method_title();
        $data['shipping_cost'] = $shipping->get_total();
        break;
    }
    foreach ( $order->get_items( 'fee' ) as $fee ) {
        if ( 'yes' === $fee->get_meta( '_faktorak_manual_extra_fee' ) ) {
            $data['extra_fees'][] = array( 'label' => $fee->get_name(), 'amount' => $fee->get_total() );
        } elseif ( 'yes' === $fee->get_meta( '_faktorak_manual_discount' ) && '' === (string) $data['discount_value'] ) {
            $data['discount_label'] = $fee->get_name();
            $data['discount_type'] = 'fixed';
            $data['discount_value'] = abs( (float) $fee->get_total() );
        }
    }
    if ( empty( $data['extra_fees'] ) ) {
        $data['extra_fees'][] = array( 'label' => '', 'amount' => '' );
    }
    return $data;
}

function faktorak_manual_invoice_page() {
    if ( ! faktorak_can_manage_manual_invoices() ) {
        wp_die( esc_html__( 'دسترسی غیرمجاز.', 'faktorak' ) );
    }

    // این مقادیر پس از ایجاد فاکتور از طریق ریدایرکت امن (به همراه nonce) تنظیم می‌شوند؛
    // nonce را بررسی می‌کنیم تا منشأ درخواست تأیید شود.
    $notice_nonce_ok  = isset( $_GET['faktorak_nonce'] ) && wp_verify_nonce(
        sanitize_text_field( wp_unslash( $_GET['faktorak_nonce'] ) ),
        'faktorak_manual_notice'
    );
    $created_order_id = ( $notice_nonce_ok && isset( $_GET['created_order'] ) ) ? absint( wp_unslash( $_GET['created_order'] ) ) : 0;
    $updated_order_id = ( $notice_nonce_ok && isset( $_GET['updated_order'] ) ) ? absint( wp_unslash( $_GET['updated_order'] ) ) : 0;
    $error_code       = ( $notice_nonce_ok && isset( $_GET['faktorak_error'] ) ) ? sanitize_key( wp_unslash( $_GET['faktorak_error'] ) ) : '';
    $official_invoice_enabled = 'yes' === Faktorak_Shipping_Invoice_Settings::instance()->get_setting( 'enable_official_invoice' );
    $edit_order = false;
    $edit_data  = array();
    if ( isset( $_GET['edit_order'] ) ) {
        $edit_order_id = absint( wp_unslash( $_GET['edit_order'] ) );
        $edit_nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
        $candidate = wc_get_order( $edit_order_id );
        if ( ! wp_verify_nonce( $edit_nonce, 'faktorak_edit_manual_invoice_' . $edit_order_id ) || ! faktorak_manual_proforma_is_editable( $candidate ) ) {
            wp_die( esc_html__( 'این پیش‌فاکتور قابل ویرایش نیست یا لینک ویرایش معتبر نیست.', 'faktorak' ) );
        }
        $edit_order = $candidate;
        $edit_data = faktorak_get_manual_invoice_edit_data( $edit_order );
    }

    // کپی: همان فرم ساخت، پر از اطلاعات یک فاکتور قبلی؛ ثبت آن یک فاکتور تازه می‌سازد.
    $copy_order = false;
    if ( ! $edit_order && isset( $_GET['copy_order'] ) ) {
        $copy_order_id = absint( wp_unslash( $_GET['copy_order'] ) );
        $copy_nonce    = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
        $candidate     = wc_get_order( $copy_order_id );
        if ( ! wp_verify_nonce( $copy_nonce, 'faktorak_copy_manual_invoice_' . $copy_order_id ) || ! $candidate || 'yes' !== $candidate->get_meta( '_faktorak_manual_invoice' ) ) {
            wp_die( esc_html__( 'این فاکتور قابل کپی نیست یا لینک کپی معتبر نیست.', 'faktorak' ) );
        }
        $copy_order = $candidate;
        $edit_data  = faktorak_get_manual_invoice_edit_data( $copy_order );
        // اگر فاکتور رسمی خاموش شده، گزینه رسمی در فرم نیست.
        if ( 'official' === $edit_data['doc_type'] && ! $official_invoice_enabled ) {
            $edit_data['doc_type'] = 'proforma';
        }
    }
    ?>
    <div class="wrap faktorak-scope faktorak-admin-page faktorak-manual-wrap faktorak-list-page" dir="rtl">
        <?php faktorak_render_admin_header(); ?>
        <?php faktorak_render_admin_nav( 'manual' ); ?>

        <?php if ( $error_code ) : ?>
            <div class="notice notice-error"><p>
                <?php
                $messages = array(
                    'invalid_product' => 'محصول معتبر انتخاب نشده است.',
                    'no_items'        => 'حداقل یک آیتم به فاکتور اضافه کنید.',
                    'create_failed'   => 'ایجاد فاکتور دستی با خطا مواجه شد. لطفاً دوباره تلاش کنید.',
                    'update_failed'   => 'ویرایش پیش‌فاکتور با خطا مواجه شد. لطفاً دوباره تلاش کنید.',
                );
                echo esc_html( isset( $messages[ $error_code ] ) ? $messages[ $error_code ] : $messages['create_failed'] );
                ?>
            </p></div>
        <?php endif; ?>

        <?php if ( $updated_order_id ) : ?>
            <div class="notice notice-success"><p>پیش‌فاکتور با موفقیت ویرایش شد.</p></div>
        <?php endif; ?>

        <?php
        if ( $created_order_id ) :
            $created_order = wc_get_order( $created_order_id );
            if ( $created_order && 'yes' === $created_order->get_meta( '_faktorak_manual_invoice' ) ) :
                $admin_invoice_url    = faktorak_get_order_invoice_url( $created_order_id, 'admin' );
                $admin_label_url      = faktorak_get_order_shipping_label_url( $created_order_id, 'admin' );
                $admin_item_list_url  = faktorak_get_order_item_list_url( $created_order_id, 'admin' );
                $customer_invoice_url = faktorak_get_order_invoice_url( $created_order_id, 'frontend' );
                $payment_url          = faktorak_get_order_payment_url( $created_order_id, 'frontend' );
                $order_edit_url       = $created_order->get_edit_order_url();
                ?>
                <div id="faktorak-created-invoice-modal" class="faktorak-links-modal faktorak-created-modal" data-auto-open="1" hidden>
                    <div class="faktorak-links-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="faktorak-created-invoice-modal-title">
                    <div class="faktorak-links-modal__head">
                        <h3 id="faktorak-created-invoice-modal-title">فاکتور دستی با موفقیت ایجاد شد</h3>
                        <button type="button" class="faktorak-modal-close" aria-label="بستن">×</button>
                    </div>
                    <div class="faktorak-links-modal__actions">
                        <a class="button button-primary" href="<?php echo esc_url( $admin_invoice_url ); ?>" target="_blank" rel="noopener">مشاهده/چاپ فاکتور</a>
                        <a class="button" href="<?php echo esc_url( $admin_label_url ); ?>" target="_blank" rel="noopener">چاپ برچسب پستی</a>
                        <?php if ( $admin_item_list_url ) : ?>
                            <a class="button" href="<?php echo esc_url( $admin_item_list_url ); ?>" target="_blank" rel="noopener">لیست اقلام</a>
                        <?php endif; ?>
                        <a class="button" href="<?php echo esc_url( $order_edit_url ); ?>">مشاهده سفارش</a>
                        <?php if ( ! $created_order->is_paid() && $payment_url ) : ?>
                            <a class="button faktorak-pay-btn" href="<?php echo esc_url( $payment_url ); ?>" target="_blank" rel="noopener">لینک پرداخت</a>
                        <?php endif; ?>
                    </div>
                    <div class="faktorak-links-modal__links">
                    <div class="faktorak-modal-link-row">
                        <label for="faktorak-created-invoice-link" class="faktorak-created-link-label">لینک ارسال به مشتری:</label>
                        <input id="faktorak-created-invoice-link" type="text" readonly class="fak-input" value="<?php echo esc_attr( $customer_invoice_url ); ?>">
                        <button type="button" class="button fak-copy-btn fak-copy-btn-top" data-target="#faktorak-created-invoice-link">کپی لینک</button>
                    </div>
                    <?php if ( ! $created_order->is_paid() && $payment_url ) : ?>
                    <div class="faktorak-modal-link-row">
                        <label for="faktorak-created-payment-link" class="faktorak-created-link-label">لینک پرداخت برای ارسال به مشتری:</label>
                        <input id="faktorak-created-payment-link" type="text" readonly class="fak-input fak-input-payment" value="<?php echo esc_attr( $payment_url ); ?>">
                        <button type="button" class="button fak-copy-btn fak-copy-btn-top faktorak-pay-copy-btn" data-target="#faktorak-created-payment-link">کپی لینک پرداخت</button>
                    </div>
                    <?php endif; ?>
                    </div>
                    </div>
                </div>
                <?php
            endif;
        endif;
        ?>

        <?php if ( $edit_order ) : ?>
            <div class="notice notice-info"><p>در حال ویرایش پیش‌فاکتور #<?php echo esc_html( $edit_order->get_order_number() ); ?> هستید.</p></div>
            <?php wp_add_inline_script( 'faktorak-manual-invoice-admin', 'window.faktorakManualEditData = ' . wp_json_encode( $edit_data ) . ';', 'before' ); ?>
        <?php elseif ( $copy_order ) : ?>
            <div class="notice notice-info"><p>این فرم از روی فاکتور #<?php echo esc_html( $copy_order->get_order_number() ); ?> پر شده است. هر چه لازم است تغییر دهید و ثبت کنید؛ فاکتور قبلی دست نمی‌خورد.</p></div>
            <?php wp_add_inline_script( 'faktorak-manual-invoice-admin', 'window.faktorakManualEditData = ' . wp_json_encode( $edit_data ) . ';', 'before' ); ?>
        <?php endif; ?>

        <form class="faktorak-manual-card fak-card" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <?php wp_nonce_field( 'faktorak_create_manual_invoice', 'faktorak_manual_invoice_nonce' ); ?>
            <input type="hidden" name="action" value="faktorak_create_manual_invoice">
            <input type="hidden" name="edit_order_id" value="<?php echo $edit_order ? esc_attr( $edit_order->get_id() ) : ''; ?>">
            <input type="hidden" id="faktorak-customer-user-id" name="customer_user_id" value="<?php echo $edit_order ? esc_attr( $edit_data['customer_user_id'] ) : ''; ?>">

            <div class="faktorak-manual-grid">
                <div class="faktorak-panel">
                    <h2>اطلاعات سند</h2>
                    <div class="faktorak-two-cols">
                        <label class="faktorak-field">
                            <span>نوع سند</span>
                            <?php if ( $edit_order ) : ?><input type="hidden" name="doc_type" value="proforma"><?php endif; ?>
                            <select id="faktorak-doc-type" name="doc_type" required <?php disabled( (bool) $edit_order ); ?>>
                                <option value="proforma">پیش‌فاکتور</option>
                                <?php if ( $official_invoice_enabled ) : ?>
                                    <option value="official">فاکتور رسمی</option>
                                <?php endif; ?>
                            </select>
                        </label>
                        <label class="faktorak-field">
                            <span>کاربر عضو (اختیاری)</span>
                            <input id="faktorak-customer-search" type="text" autocomplete="off" placeholder="نام/ایمیل/موبایل کاربر...">
                            <div id="faktorak-customer-results" class="faktorak-search-results is-hidden"></div>
                        </label>
                    </div>
                    <p class="description" style="margin: 8px 0 0;">با انتخاب کاربر عضو، فاکتور به همان حساب کاربری متصل می‌ماند.</p>
                </div>

                <div class="faktorak-panel">
                    <h2>مشخصات مشتری</h2>
                    <div class="faktorak-two-cols">
                        <label class="faktorak-field"><span>نام</span><input id="fak-billing-first-name" type="text" name="customer_first_name" required></label>
                        <label class="faktorak-field"><span>نام خانوادگی</span><input id="fak-billing-last-name" type="text" name="customer_last_name"></label>
                        <label class="faktorak-field"><span>موبایل</span><input id="fak-billing-phone" type="text" name="customer_phone"></label>
                        <label class="faktorak-field"><span>ایمیل</span><input id="fak-billing-email" type="email" name="customer_email"></label>
                        <label class="faktorak-field"><span>استان</span><input id="fak-billing-state" type="text" name="customer_state"></label>
                        <label class="faktorak-field"><span>شهر</span><input id="fak-billing-city" type="text" name="customer_city"></label>
                        <label class="faktorak-field faktorak-field-wide"><span>کدپستی</span><input id="fak-billing-postcode" type="text" name="customer_postcode"></label>
                    </div>
                    <label class="faktorak-field"><span>آدرس</span><textarea id="fak-billing-address" rows="3" name="customer_address"></textarea></label>
                    <div class="faktorak-official-buyer-fields" hidden>
                        <label class="faktorak-field"><span>شناسه ملی / کدملی خریدار</span><input type="text" name="buyer_national_id" dir="ltr"></label>
                        <label class="faktorak-field"><span>کد اقتصادی خریدار (حقوقی)</span><input type="text" name="buyer_economic_code" dir="ltr"></label>
                    </div>
                </div>
            </div>

            <div class="faktorak-products-card fak-card">
                <div class="faktorak-products-head">
                    <h2>اقلام فاکتور</h2>
                    <div class="faktorak-products-actions">
                        <button type="button" class="button" id="faktorak-add-item">+ افزودن محصول سایت</button>
                        <button type="button" class="button" id="faktorak-add-custom-item">+ افزودن آیتم سفارشی</button>
                    </div>
                </div>
                <div class="faktorak-products-table-wrap">
                    <table class="faktorak-products-table">
                        <thead>
                            <tr>
                                <th class="faktorak-item-col">آیتم</th>
                                <th class="faktorak-price-col">قیمت واحد</th>
                                <th class="faktorak-qty-col">تعداد</th>
                                <th class="faktorak-discount-col">تخفیف ردیف</th>
                                <th class="faktorak-total-col">جمع ردیف</th>
                                <th class="faktorak-remove-col"></th>
                            </tr>
                        </thead>
                        <tbody id="faktorak-manual-items">
                            <tr class="faktorak-item-row">
                                <td data-label="آیتم">
                                    <input type="text" class="faktorak-product-search" autocomplete="off" placeholder="جستجوی محصول سایت…">
                                    <input type="hidden" class="faktorak-product-id" name="product_id[]">
                                    <input type="hidden" class="faktorak-item-type" name="item_type[]" value="product">
                                    <input type="hidden" class="faktorak-custom-item-name" name="custom_item_name[]" value="">
                                    <input type="hidden" class="faktorak-product-name" value="محصول سایت">
                                    <input type="hidden" class="faktorak-product-sku" value="">
                                    <span class="faktorak-item-type-label">محصول سایت</span>
                                    <div class="faktorak-search-results is-hidden"></div>
                                </td>
                                <td data-label="قیمت واحد"><input type="text" class="faktorak-product-price" name="custom_item_price[]" inputmode="decimal"></td>
                                <td data-label="تعداد">
                                    <div class="faktorak-qty-control">
                                        <button type="button" class="button faktorak-qty-btn faktorak-qty-plus" aria-label="افزایش تعداد">+</button>
                                        <input type="number" class="small-text faktorak-qty-input" name="quantity[]" min="1" value="1" inputmode="numeric">
                                        <button type="button" class="button faktorak-qty-btn faktorak-qty-minus" aria-label="کاهش تعداد">-</button>
                                    </div>
                                </td>
                                <td data-label="تخفیف ردیف">
                                    <div class="faktorak-item-discount-control">
                                        <input type="text" class="faktorak-item-discount-value" name="item_discount_value[]" inputmode="decimal" value="" placeholder="۰">
                                        <select class="faktorak-item-discount-type" name="item_discount_type[]" aria-label="نوع تخفیف ردیف">
                                            <option value="fixed">مبلغ ردیف</option>
                                            <option value="percent">درصد</option>
                                        </select>
                                    </div>
                                </td>
                                <td class="faktorak-line-total" data-label="جمع ردیف" data-value="0">۰</td>
                                <td class="faktorak-remove-cell" data-label="عملیات"><button type="button" class="faktorak-remove-item">حذف</button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="faktorak-manual-adjustments">
                <div class="faktorak-panel">
                    <h2>حمل‌ونقل (اختیاری)</h2>
                    <p class="description faktorak-panel-lead">اگر هزینه ارسال وارد شود، به‌صورت آیتم حمل‌ونقل به سفارش اضافه و در مبلغ نهایی محاسبه می‌شود.</p>
                    <div class="faktorak-two-cols">
                        <label class="faktorak-field">
                            <span>عنوان روش ارسال</span>
                            <input type="text" name="shipping_title" placeholder="مثلاً پست پیشتاز">
                        </label>
                        <label class="faktorak-field">
                            <span>هزینه ارسال</span>
                            <input type="number" name="shipping_cost" min="0" step="any" inputmode="numeric" placeholder="0">
                        </label>
                    </div>
                </div>

                <div class="faktorak-panel">
                    <h2>تخفیف دلخواه (اختیاری)</h2>
                    <p class="description faktorak-panel-lead">تخفیف روی جمع اقلام فاکتور اعمال می‌شود (شامل هزینه ارسال نمی‌شود).</p>
                    <div class="faktorak-two-cols">
                        <label class="faktorak-field faktorak-field-wide">
                            <span>عنوان تخفیف</span>
                            <input type="text" name="discount_label" placeholder="مثلاً تخفیف مشتری وفادار">
                        </label>
                        <label class="faktorak-field">
                            <span>نوع تخفیف</span>
                            <select name="discount_type">
                                <option value="fixed">مبلغ ثابت</option>
                                <option value="percent">درصدی</option>
                            </select>
                        </label>
                        <label class="faktorak-field">
                            <span>مقدار تخفیف</span>
                            <input type="number" name="discount_value" min="0" step="any" inputmode="numeric" placeholder="0">
                        </label>
                    </div>
                </div>

                <div class="faktorak-panel">
                    <h2>مالیات (اختیاری)</h2>
                    <p class="description faktorak-panel-lead">مالیات روی جمع اقلام پس از کسر تخفیف محاسبه و به‌صورت ردیف جداگانه در فاکتور نمایش داده می‌شود.</p>
                    <div class="faktorak-two-cols">
                        <label class="faktorak-field">
                            <span>نوع مالیات</span>
                            <select name="tax_type">
                                <option value="percent">درصدی</option>
                                <option value="fixed">مبلغ ثابت</option>
                            </select>
                        </label>
                        <label class="faktorak-field">
                            <span>مقدار مالیات</span>
                            <input type="number" name="tax_value" min="0" step="any" inputmode="numeric" value="9" placeholder="۹">
                        </label>
                    </div>
                </div>

                <div class="faktorak-panel faktorak-panel-full">
                    <div class="faktorak-panel-head">
                        <h2>هزینه‌های اضافه (اختیاری)</h2>
                        <button type="button" class="button" id="faktorak-add-extra-fee">+ افزودن هزینه</button>
                    </div>
                    <p class="description faktorak-panel-lead">مثل هزینه بسته‌بندی یا کارمزد. هر ردیف به‌صورت یک هزینه جداگانه در فاکتور نمایش داده می‌شود و در مبلغ نهایی محاسبه می‌شود. مالیات روی این هزینه‌ها اعمال نمی‌شود.</p>
                    <div id="faktorak-extra-fees">
                        <div class="faktorak-extra-fee-row">
                            <label class="faktorak-field">
                                <span>عنوان هزینه</span>
                                <input type="text" name="extra_fee_label[]" placeholder="مثلاً هزینه بسته‌بندی">
                            </label>
                            <label class="faktorak-field">
                                <span>مبلغ</span>
                                <input type="number" name="extra_fee_amount[]" min="0" step="any" inputmode="numeric" placeholder="0">
                            </label>
                            <div class="faktorak-field faktorak-extra-fee-remove-wrap">
                                <button type="button" class="button faktorak-remove-extra-fee" aria-label="حذف این هزینه">حذف</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="faktorak-manual-summary">
                <div class="faktorak-manual-totals" aria-live="polite">
                    <div><span>جمع جزء</span><strong data-faktorak-total="subtotal">۰</strong></div>
                    <div><span>ارسال</span><strong data-faktorak-total="shipping">۰</strong></div>
                    <div><span>تخفیف</span><strong class="is-discount" data-faktorak-total="discount">۰</strong></div>
                    <div><span>هزینه‌های اضافه</span><strong data-faktorak-total="extra-fees">۰</strong></div>
                    <div><span>مالیات</span><strong data-faktorak-total="tax">۰</strong></div>
                    <div><span>مبلغ نهایی</span><strong class="is-final" data-faktorak-total="final">۰</strong></div>
                </div>
                <div class="faktorak-manual-actions">
                    <button type="submit" class="button button-primary button-large"><?php echo $edit_order ? 'ذخیره تغییرات پیش‌فاکتور' : 'ایجاد فاکتور دستی'; ?></button>
                    <a class="button button-large" href="<?php echo esc_url( admin_url( 'admin.php?page=faktorak-manual-invoices-list' ) ); ?>">لیست فاکتورها</a>
                </div>
            </div>
        </form>
    </div>
    <?php
}

/**
 * آیا سفارش‌های ووکامرس در جدول‌های اختصاصی (HPOS) نگه‌داری می‌شوند؟
 */
function faktorak_orders_use_hpos() {
    return class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' )
        && method_exists( '\Automattic\WooCommerce\Utilities\OrderUtil', 'custom_orders_table_usage_is_enabled' )
        && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
}

/**
 * در حالت قدیمی (سفارش‌ها در wp_posts)، ووکامرس آرگومان meta_query را در wc_get_orders
 * نادیده می‌گیرد و فقط یک هشدار «پشتیبانی نمی‌شود» می‌دهد؛ نتیجه این می‌شد که فیلتر حذف شود و
 * همه سفارش‌های فروشگاه برگردد. این فیلتر آرگومان اختصاصی ما را به meta_query وردپرس می‌رساند.
 */
function faktorak_cpt_orders_query_meta( $wp_query_args, $query_vars ) {
    if ( ! empty( $query_vars['faktorak_meta_query'] ) && is_array( $query_vars['faktorak_meta_query'] ) ) {
        $existing                    = isset( $wp_query_args['meta_query'] ) ? (array) $wp_query_args['meta_query'] : array();
        $wp_query_args['meta_query'] = array_merge( $existing, $query_vars['faktorak_meta_query'] ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
    }
    return $wp_query_args;
}

/**
 * شناسه سفارش‌هایی که متای مشخص‌شده را دارند؛ در هر دو حالت ذخیره‌سازی سفارش درست کار می‌کند.
 *
 * @param array  $meta_query آرایه شرط‌های متا (مثل meta_query وردپرس).
 * @param string $status     وضعیت یا any.
 * @return int[]
 */
function faktorak_get_order_ids_by_meta( array $meta_query, $status = 'any' ) {
    $args = array(
        'limit'  => -1,
        'return' => 'ids',
        'status' => $status,
        'type'   => 'shop_order',
    );
    $args[ faktorak_orders_use_hpos() ? 'meta_query' : 'faktorak_meta_query' ] = $meta_query;

    return array_map( 'absint', (array) wc_get_orders( $args ) );
}

/**
 * شناسه سفارش‌هایی که در «لیست فاکتورها» نمایش داده می‌شوند:
 *   - فاکتورهای دستیِ ساخته‌شده توسط مدیر (متادیتای _faktorak_manual_invoice = yes)
 *   - پیش‌فاکتورهای ساخته‌شده توسط مشتری (وضعیت سفارش proforma-invoice)
 *
 * از wc_get_orders استفاده می‌شود، نه کوئریِ خام روی wp_postmeta/wp_posts. دلیلش
 * HPOS است: وقتی «جدول سفارش‌های اختصاصی» فعال و همگام‌سازی خاموش باشد، سفارش‌ها
 * در wp_wc_orders(_meta) ذخیره می‌شوند و جدول‌های قدیمی خالی می‌مانند؛ کوئریِ خام
 * در آن حالت هیچ سندی پیدا نمی‌کرد. wc_get_orders خودش بسته به فعال بودن HPOS
 * جدول درست را انتخاب می‌کند، پس این تابع در هر دو حالت کار می‌کند.
 *
 * @param string $doc_type فیلتر اختیاری نوع سند: 'proforma' یا 'official' (در غیر این صورت همه).
 * @return int[] آرایه‌ای از شناسه‌های سفارش.
 */
function faktorak_get_manual_invoice_order_ids( $doc_type = 'all' ) {
    if ( ! in_array( $doc_type, array( 'proforma', 'official' ), true ) ) {
        $doc_type = 'all';
    }

    // نتیجه در همان درخواست کش می‌شود؛ صفحه لیست چند بار این تابع را صدا می‌زند.
    static $cache = array();
    if ( isset( $cache[ $doc_type ] ) ) {
        return $cache[ $doc_type ];
    }

    // ۱) فاکتورهای دستیِ مدیر، در صورت نیاز محدود به یک نوع سند.
    $manual_meta_query = array(
        array(
            'key'   => '_faktorak_manual_invoice',
            'value' => 'yes',
        ),
    );
    if ( 'all' !== $doc_type ) {
        $manual_meta_query[] = array(
            'key'   => '_faktorak_doc_type',
            'value' => $doc_type,
        );
    }

    $manual_ids = faktorak_get_order_ids_by_meta( $manual_meta_query );

    // ۲) پیش‌فاکتورهای مشتری (وضعیت proforma-invoice). این‌ها فقط از نوع «پیش‌فاکتور»
    // هستند، بنابراین وقتی فیلتر روی «رسمی» باشد آن‌ها را نمی‌آوریم.
    $proforma_ids = array();
    if ( 'official' !== $doc_type ) {
        $proforma_ids = wc_get_orders(
            array(
                'limit'  => -1,
                'return' => 'ids',
                'status' => 'proforma-invoice',
            )
        );
        $proforma_ids = array_map( 'absint', (array) $proforma_ids );
    }

    // ادغام و یکتاسازی.
    $ids = array_values( array_unique( array_merge( $manual_ids, $proforma_ids ) ) );

    $cache[ $doc_type ] = $ids;

    return $ids;
}

/**
 * جستجوی شناسه سفارش‌ها بر اساس ایمیل صورتحساب.
 *
 * @param string $email ایمیل.
 * @return int[] شناسه‌های سفارش مطابق.
 */
function faktorak_search_order_ids_by_email( $email ) {
    $email = trim( (string) $email );
    if ( '' === $email ) {
        return array();
    }

    // wc_get_orders به‌جای کوئری خام روی postmeta؛ با HPOS جدول درست انتخاب می‌شود.
    $ids = wc_get_orders(
        array(
            'limit'         => -1,
            'return'        => 'ids',
            'status'        => 'any',
            'billing_email' => $email,
        )
    );

    return array_map( 'absint', (array) $ids );
}

/**
 * جستجوی شناسه سفارش‌ها بر اساس نام/نام‌خانوادگی/تلفن گیرنده.
 *
 * از پارامتر جستجوی خود ووکامرس استفاده می‌شود تا با HPOS هم کار کند؛ کوئریِ خامِ
 * قبلی روی wp_postmeta فقط سفارش‌های قدیمی را پیدا می‌کرد و سفارش‌هایی که در
 * جدول‌های جدید ذخیره شده‌اند بی‌صدا از نتیجه جا می‌افتادند.
 *
 * @param string $search عبارت جستجو.
 * @return int[] آرایه‌ای از شناسه‌های سفارش مطابق.
 */
function faktorak_search_order_ids_by_name( $search ) {
    $search = trim( (string) $search );
    if ( '' === $search ) {
        return array();
    }

    // جستجوی خود ووکامرس (همان که صفحه سفارش‌ها استفاده می‌کند) در هر دو حالت ذخیره‌سازی کار می‌کند.
    // آرگومان «s» در wc_get_orders فقط در HPOS پشتیبانی می‌شود و در حالت قدیمی چیزی برنمی‌گرداند.
    $store = WC_Data_Store::load( 'order' );
    if ( is_object( $store ) && method_exists( $store, 'has_callable' ) && $store->has_callable( 'search_orders' ) ) {
        $ids = $store->search_orders( $search );
    } else {
        $ids = wc_get_orders(
            array(
                'limit'  => -1,
                'return' => 'ids',
                'status' => 'any',
                's'      => $search,
            )
        );
    }

    return array_map( 'absint', (array) $ids );
}

function faktorak_manual_invoices_list_page() {
    if ( ! faktorak_can_manage_manual_invoices() ) {
        wp_die( esc_html__( 'دسترسی غیرمجاز.', 'faktorak' ) );
    }

    // بررسی nonce برای فیلترهای جستجو (ورودی‌های GET). لیست همیشه نمایش داده می‌شود؛
    // فقط مقادیر فیلتر/جستجو در صورت معتبر بودن nonce اعمال می‌شوند.
    $filter_nonce_ok = isset( $_GET['faktorak_nonce'] ) && wp_verify_nonce(
        sanitize_text_field( wp_unslash( $_GET['faktorak_nonce'] ) ),
        'faktorak_filter'
    );

    $paged         = isset( $_GET['paged'] ) ? max( 1, absint( wp_unslash( $_GET['paged'] ) ) ) : 1;
    $perpage       = 20;
    $search        = ( $filter_nonce_ok && isset( $_GET['faktorak_search'] ) ) ? sanitize_text_field( wp_unslash( $_GET['faktorak_search'] ) ) : '';
    $doc_type      = ( $filter_nonce_ok && isset( $_GET['doc_type'] ) ) ? sanitize_key( wp_unslash( $_GET['doc_type'] ) ) : 'all';
    $status_filter = ( $filter_nonce_ok && isset( $_GET['order_status'] ) ) ? sanitize_key( wp_unslash( $_GET['order_status'] ) ) : 'all';
    $notice        = ( $filter_nonce_ok && isset( $_GET['notice'] ) ) ? sanitize_key( wp_unslash( $_GET['notice'] ) ) : '';
    $statuses      = wc_get_order_statuses();

    // فیلتر «فاکتور دستی» و «نوع سند» را مستقیم از postmeta اعمال می‌کنیم، چون meta_query در
    // wc_get_orders ممکن است به‌دلیل تداخل با افزونه‌های دیگر نادیده گرفته شود.
    $allowed_ids = faktorak_get_manual_invoice_order_ids( $doc_type );

    $args = array(
        'type'     => 'shop_order',
        'limit'    => $perpage,
        'paged'    => $paged,
        'orderby'  => 'date',
        'order'    => 'DESC',
        'paginate' => true,
    );

    // اعمال جستجو با تقاطع شناسه‌ها (همه فیلترها با post__in ترکیب می‌شوند).
    $search_order_id = ltrim( $search, '#' );
    if ( $search && ctype_digit( $search_order_id ) ) {
        $allowed_ids = array_values( array_intersect( $allowed_ids, array( absint( $search_order_id ) ) ) );
    } elseif ( $search && is_email( $search ) ) {
        $email_ids   = faktorak_search_order_ids_by_email( $search );
        $allowed_ids = array_values( array_intersect( $allowed_ids, $email_ids ) );
    } elseif ( $search ) {
        $matched_ids = faktorak_search_order_ids_by_name( $search );
        $allowed_ids = array_values( array_intersect( $allowed_ids, $matched_ids ) );
    }

    // اگر هیچ سفارشی باقی نماند، با شناسه ناموجود نتیجه خالی می‌گیریم (نه «همه»).
    $args['post__in'] = ! empty( $allowed_ids ) ? array_map( 'absint', $allowed_ids ) : array( 0 );

    if ( 'all' !== $status_filter ) {
        $args['status'] = $status_filter;
    }

    $result      = wc_get_orders( $args );
    $orders      = ( is_object( $result ) && isset( $result->orders ) ) ? $result->orders : array();
    $total_pages = ( is_object( $result ) && isset( $result->max_num_pages ) ) ? max( 1, (int) $result->max_num_pages ) : 1;
    ?>
    <div class="wrap faktorak-scope faktorak-admin-page faktorak-manual-wrap faktorak-invoices-list-wrap" dir="rtl">
        <?php faktorak_render_admin_header(); ?>
        <?php faktorak_render_admin_nav( 'list' ); ?>

        <?php if ( 'deleted' === $notice ) : ?>
            <div class="notice notice-success"><p>فاکتور دستی حذف شد.</p></div>
        <?php elseif ( 'delete_failed' === $notice ) : ?>
            <div class="notice notice-error"><p>حذف فاکتور دستی انجام نشد.</p></div>
        <?php endif; ?>

        <form method="get" class="faktorak-list-filters fak-card">
            <input type="hidden" name="page" value="faktorak-manual-invoices-list">
            <?php wp_nonce_field( 'faktorak_filter', 'faktorak_nonce', false ); ?>
            <label class="faktorak-list-filter-field faktorak-list-filter-search">
                <span>جست‌وجو</span>
                <input type="text" name="faktorak_search" value="<?php echo esc_attr( $search ); ?>" placeholder="جستجو (شماره/ایمیل/نام)">
            </label>
            <label class="faktorak-list-filter-field">
                <span>نوع سند</span>
                <select name="doc_type">
                    <option value="all" <?php selected( $doc_type, 'all' ); ?>>همه اسناد</option>
                    <option value="official" <?php selected( $doc_type, 'official' ); ?>>فاکتور رسمی</option>
                    <option value="proforma" <?php selected( $doc_type, 'proforma' ); ?>>پیش‌فاکتور</option>
                </select>
            </label>
            <label class="faktorak-list-filter-field">
                <span>وضعیت سفارش</span>
                <select name="order_status">
                    <option value="all" <?php selected( $status_filter, 'all' ); ?>>همه وضعیت‌ها</option>
                    <?php foreach ( $statuses as $status_key => $status_label ) : ?>
                        <?php $status_value = str_replace( 'wc-', '', $status_key ); ?>
                        <option value="<?php echo esc_attr( $status_value ); ?>" <?php selected( $status_filter, $status_value ); ?>><?php echo esc_html( $status_label ); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button type="submit" class="button button-primary">فیلتر</button>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=faktorak-manual-invoices-list' ) ); ?>" class="button">پاک‌کردن</a>
        </form>

        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" target="_blank" class="faktorak-bulk-print-form">
            <?php wp_nonce_field( 'faktorak_bulk_print_manual_invoices', 'faktorak_bulk_print_nonce' ); ?>
            <input type="hidden" name="action" value="faktorak_bulk_print_manual_invoices">

            <div class="faktorak-bulk-tools fak-card">
                <div class="faktorak-bulk-tools__summary">
                    <strong>چاپ گروهی</strong>
                    <span class="faktorak-bulk-selected-count" hidden></span>
                </div>
                <div class="faktorak-bulk-tools__actions">
                    <button type="submit" class="button button-primary faktorak-bulk-submit" name="faktorak_bulk_print_type" value="invoice">چاپ فاکتورهای انتخاب‌شده</button>
                    <button type="submit" class="button faktorak-bulk-submit" name="faktorak_bulk_print_type" value="label">چاپ برچسب‌های انتخاب‌شده</button>
                    <button type="submit" class="button faktorak-bulk-submit" name="faktorak_bulk_print_type" value="thermal">چاپ حرارتی انتخاب‌شده</button>
                </div>
            </div>

            <div class="faktorak-manual-card fak-card">
            <table class="widefat striped faktorak-list-table">
                <thead>
                    <tr>
                        <th class="faktorak-col-check">
                            <input type="checkbox" class="faktorak-bulk-check-all" aria-label="انتخاب همه">
                        </th>
                        <th>شماره سفارش</th>
                        <th>مشتری</th>
                        <th>نوع سند</th>
                        <th>وضعیت</th>
                        <th>مبلغ</th>
                        <th>تاریخ</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ( empty( $orders ) ) : ?>
                    <tr><td colspan="8">موردی یافت نشد.</td></tr>
                <?php else : ?>
                    <?php foreach ( $orders as $order ) : ?>
                        <?php
                        if ( ! $order instanceof WC_Order ) {
                            continue;
                        }
                        $order_id             = $order->get_id();
                        $row_doc_type        = $order->get_meta( '_faktorak_doc_type' );
                        $doc_label            = ( 'official' === $row_doc_type ) ? 'فاکتور رسمی' : 'پیش‌فاکتور';
                        $admin_invoice_url    = faktorak_get_order_invoice_url( $order_id, 'admin' );
                        $admin_label_url      = faktorak_get_order_shipping_label_url( $order_id, 'admin' );
                        $admin_item_list_url  = faktorak_get_order_item_list_url( $order_id, 'admin' );
                        $customer_invoice_url = faktorak_get_order_invoice_url( $order_id, 'frontend' );
                        $payment_url          = faktorak_get_order_payment_url( $order_id, 'frontend' );
                        $order_edit_url       = $order->get_edit_order_url();
                        $manual_edit_url      = faktorak_manual_proforma_is_editable( $order ) ? faktorak_get_manual_proforma_edit_url( $order_id ) : '';
                        $customer_name        = trim( $order->get_formatted_billing_full_name() );
                        $delete_url           = wp_nonce_url(
                            add_query_arg(
                                array(
                                    'action'   => 'faktorak_delete_manual_invoice',
                                    'order_id' => $order_id,
                                ),
                                admin_url( 'admin-post.php' )
                            ),
                            'faktorak_delete_manual_invoice_' . $order_id
                        );
                        $modal_id               = 'faktorak-links-modal-' . $order_id;
                        $customer_link_input_id = 'faktorak-customer-link-' . $order_id;
                        $payment_link_input_id  = 'faktorak-payment-link-' . $order_id;
                        ?>
                        <tr class="faktorak-list-row">
                            <td class="faktorak-col-check" data-label="انتخاب">
                                <input type="checkbox" class="faktorak-bulk-item" name="order_ids[]" value="<?php echo esc_attr( $order_id ); ?>" aria-label="انتخاب سفارش <?php echo esc_attr( $order->get_order_number() ); ?>">
                            </td>
                            <td class="faktorak-col-order" data-label="شماره سفارش"><span class="fak-order-num-ltr">#<?php echo esc_html( $order->get_order_number() ); ?></span></td>
                            <td class="faktorak-col-customer" data-label="مشتری"><?php echo esc_html( $customer_name ? $customer_name : '—' ); ?></td>
                            <td class="faktorak-col-doc" data-label="نوع سند">
                                <span class="fak-doc-badge <?php echo ( 'official' === $row_doc_type ) ? 'is-official' : 'is-proforma'; ?>"><?php echo esc_html( $doc_label ); ?></span>
                            </td>
                            <td class="faktorak-col-status" data-label="وضعیت">
                                <span class="fak-order-status-pill is-status-<?php echo esc_attr( $order->get_status() ); ?>"><?php echo esc_html( wc_get_order_status_name( $order->get_status() ) ); ?></span>
                            </td>
                            <td class="faktorak-col-total" data-label="مبلغ"><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></td>
                            <td class="faktorak-col-date" data-label="تاریخ"><span class="fak-col-ltr-inline"><?php echo esc_html( faktorak_format_order_date( $order->get_date_created(), 'Y-m-d H:i' ) ); ?></span></td>
                            <td class="faktorak-col-actions" data-label="عملیات">
                                <div class="faktorak-col-actions-wrap">
                                    <a href="<?php echo esc_url( $admin_invoice_url ); ?>" target="_blank" rel="noopener" class="button button-small fak-row-print-btn">چاپ فاکتور</a>
                                    <button
                                        type="button"
                                        class="button button-small faktorak-open-links-modal"
                                        data-modal-target="#<?php echo esc_attr( $modal_id ); ?>"
                                    >جزئیات</button>
                                </div>

                                <div id="<?php echo esc_attr( $modal_id ); ?>" class="faktorak-links-modal" hidden>
                                    <div class="faktorak-links-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="<?php echo esc_attr( $modal_id ); ?>-title">
                                        <div class="faktorak-links-modal__head">
                                            <h3 id="<?php echo esc_attr( $modal_id ); ?>-title">جزئیات سفارش <span class="fak-modal-order-num">#<?php echo esc_html( $order->get_order_number() ); ?></span></h3>
                                            <button type="button" class="faktorak-modal-close" aria-label="بستن">×</button>
                                        </div>

                                        <div class="faktorak-links-modal__actions">
                                            <div class="faktorak-links-modal__group">
                                                <a href="<?php echo esc_url( $admin_invoice_url ); ?>" target="_blank" rel="noopener" class="button fak-modal-btn-primary">چاپ فاکتور</a>
                                                <a href="<?php echo esc_url( $admin_label_url ); ?>" target="_blank" rel="noopener" class="button fak-modal-btn-primary">چاپ برچسب</a>
                                                <?php if ( $admin_item_list_url ) : ?>
                                                    <a href="<?php echo esc_url( $admin_item_list_url ); ?>" target="_blank" rel="noopener" class="button fak-modal-btn-primary">لیست اقلام</a>
                                                <?php endif; ?>
                                            </div>
                                            <div class="faktorak-links-modal__group is-secondary">
                                                <a href="<?php echo esc_url( $order_edit_url ); ?>" class="button fak-modal-btn-secondary">مشاهده سفارش</a>
                                                <?php if ( $manual_edit_url ) : ?>
                                                    <a href="<?php echo esc_url( $manual_edit_url ); ?>" class="button fak-modal-btn-secondary">ویرایش پیش‌فاکتور</a>
                                                <?php endif; ?>
                                                <a href="<?php echo esc_url( faktorak_get_manual_invoice_copy_url( $order_id ) ); ?>" class="button fak-modal-btn-secondary">کپی فاکتور</a>
                                                <?php if ( ! $order->is_paid() && $payment_url ) : ?>
                                                    <a href="<?php echo esc_url( $payment_url ); ?>" target="_blank" rel="noopener" class="button fak-modal-btn-secondary faktorak-pay-btn">پرداخت آنلاین</a>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <div class="faktorak-links-modal__links">
                                            <div class="faktorak-modal-link-row">
                                                <label for="<?php echo esc_attr( $customer_link_input_id ); ?>">لینک مشتری</label>
                                                <input id="<?php echo esc_attr( $customer_link_input_id ); ?>" type="text" dir="ltr" readonly class="fak-input fak-input-payment" value="<?php echo esc_attr( $customer_invoice_url ); ?>">
                                                <button type="button" class="button fak-copy-btn faktorak-pay-copy-btn" data-target="#<?php echo esc_attr( $customer_link_input_id ); ?>">کپی لینک</button>
                                            </div>

                                            <?php if ( ! $order->is_paid() && $payment_url ) : ?>
                                                <div class="faktorak-modal-link-row">
                                                    <label for="<?php echo esc_attr( $payment_link_input_id ); ?>">لینک پرداخت</label>
                                                    <input id="<?php echo esc_attr( $payment_link_input_id ); ?>" type="text" dir="ltr" readonly class="fak-input fak-input-payment" value="<?php echo esc_attr( $payment_url ); ?>">
                                                    <button type="button" class="button fak-copy-btn faktorak-pay-copy-btn" data-target="#<?php echo esc_attr( $payment_link_input_id ); ?>">کپی لینک</button>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <div class="faktorak-links-modal__footer">
                                            <button type="button" class="button button-link-delete faktorak-delete-trigger">حذف این سند</button>
                                            <div class="faktorak-delete-confirm" hidden>
                                                <span>آیا از حذف این سند مطمئن هستید؟</span>
                                                <a href="<?php echo esc_url( $delete_url ); ?>" class="button faktorak-delete-confirm-yes">بله، حذف شود</a>
                                                <button type="button" class="button faktorak-delete-cancel">انصراف</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        </form>

        <?php if ( $total_pages > 1 ) : ?>
            <div class="tablenav faktorak-list-table-nav">
                <div class="tablenav-pages">
                    <?php
                    echo wp_kses_post(
                        paginate_links(
                            array(
                                'base'      => add_query_arg( 'paged', '%#%' ),
                                'format'    => '',
                                'current'   => $paged,
                                'total'     => $total_pages,
                                'prev_text' => '&laquo;',
                                'next_text' => '&raquo;',
                            )
                        )
                    );
                    ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <?php
}

function faktorak_handle_create_manual_invoice() {
    if ( ! faktorak_can_manage_manual_invoices() ) {
        wp_die( esc_html__( 'دسترسی غیرمجاز.', 'faktorak' ) );
    }
    if ( ! isset( $_POST['faktorak_manual_invoice_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['faktorak_manual_invoice_nonce'] ) ), 'faktorak_create_manual_invoice' ) ) {
        wp_die( esc_html__( 'خطای امنیتی.', 'faktorak' ) );
    }

    $redirect_url = admin_url( 'admin.php?page=faktorak-manual-invoices' );
    $edit_order_id = isset( $_POST['edit_order_id'] ) ? absint( wp_unslash( $_POST['edit_order_id'] ) ) : 0;
    $edit_order    = $edit_order_id ? wc_get_order( $edit_order_id ) : false;
    if ( $edit_order_id && ! faktorak_manual_proforma_is_editable( $edit_order ) ) {
        wp_die( esc_html__( 'این پیش‌فاکتور دیگر قابل ویرایش نیست.', 'faktorak' ) );
    }
    $doc_type     = isset( $_POST['doc_type'] ) ? sanitize_key( wp_unslash( $_POST['doc_type'] ) ) : 'proforma';
    if ( ! in_array( $doc_type, array( 'proforma', 'official' ), true ) ) {
        $doc_type = 'proforma';
    }
    if ( 'official' === $doc_type && 'yes' !== Faktorak_Shipping_Invoice_Settings::instance()->get_setting( 'enable_official_invoice' ) ) {
        $doc_type = 'proforma';
    }
    if ( $edit_order ) {
        $doc_type = 'proforma';
    }

    $product_ids        = isset( $_POST['product_id'] ) ? (array) wp_unslash( $_POST['product_id'] ) : array();
    $item_types         = isset( $_POST['item_type'] ) ? (array) wp_unslash( $_POST['item_type'] ) : array();
    $custom_item_names  = isset( $_POST['custom_item_name'] ) ? (array) wp_unslash( $_POST['custom_item_name'] ) : array();
    $custom_item_prices = isset( $_POST['custom_item_price'] ) ? (array) wp_unslash( $_POST['custom_item_price'] ) : array();
    $quantities         = isset( $_POST['quantity'] ) ? (array) wp_unslash( $_POST['quantity'] ) : array();
    $item_discount_types  = isset( $_POST['item_discount_type'] ) ? (array) wp_unslash( $_POST['item_discount_type'] ) : array();
    $item_discount_values = isset( $_POST['item_discount_value'] ) ? (array) wp_unslash( $_POST['item_discount_value'] ) : array();
    $items              = array();
    $item_count         = max( count( $product_ids ), count( $custom_item_names ), count( $item_types ), count( $quantities ) );
    for ( $index = 0; $index < $item_count; $index++ ) {
        $item_type = isset( $item_types[ $index ] ) ? sanitize_key( $item_types[ $index ] ) : 'product';
        $quantity  = isset( $quantities[ $index ] ) ? max( 1, absint( $quantities[ $index ] ) ) : 1;
        $item_discount_type = isset( $item_discount_types[ $index ] ) ? sanitize_key( $item_discount_types[ $index ] ) : 'fixed';
        if ( ! in_array( $item_discount_type, array( 'fixed', 'percent' ), true ) ) {
            $item_discount_type = 'fixed';
        }
        $item_discount_value = isset( $item_discount_values[ $index ] )
            ? wc_format_decimal( faktorak_normalize_decimal_input( sanitize_text_field( $item_discount_values[ $index ] ) ) )
            : '';
        $item_discount_value = '' === $item_discount_value ? 0 : max( 0, (float) $item_discount_value );

        if ( 'custom' === $item_type ) {
            $custom_name  = isset( $custom_item_names[ $index ] ) ? sanitize_text_field( $custom_item_names[ $index ] ) : '';
            $custom_price = isset( $custom_item_prices[ $index ] ) ? wc_format_decimal( faktorak_normalize_decimal_input( sanitize_text_field( $custom_item_prices[ $index ] ) ) ) : '';
            $custom_price = '' === $custom_price ? 0 : (float) $custom_price;
            if ( '' === $custom_name || $custom_price < 0 ) {
                continue;
            }
            $items[] = array(
                'type'       => 'custom',
                'name'       => $custom_name,
                'unit_price' => $custom_price,
                'quantity'   => $quantity,
                'discount_type'  => $item_discount_type,
                'discount_value' => $item_discount_value,
            );
            continue;
        }

        $product_id = isset( $product_ids[ $index ] ) ? absint( $product_ids[ $index ] ) : 0;
        if ( ! $product_id ) {
            continue;
        }
        $product = wc_get_product( $product_id );
        // محصول متغیرِ مادر مستقیماً قابل افزودن نیست؛ باید واریانت انتخاب شود.
        if ( ! $product || $product->is_type( 'variable' ) ) {
            continue;
        }
        $submitted_price = isset( $custom_item_prices[ $index ] )
            ? wc_format_decimal( faktorak_normalize_decimal_input( sanitize_text_field( $custom_item_prices[ $index ] ) ) )
            : '';
        $unit_price = '' === $submitted_price ? (float) $product->get_price() : max( 0, (float) $submitted_price );
        $items[] = array(
            'type'     => 'product',
            'product'  => $product,
            'unit_price' => $unit_price,
            'quantity' => $quantity,
            'discount_type'  => $item_discount_type,
            'discount_value' => $item_discount_value,
        );
    }
    if ( empty( $items ) ) {
        wp_safe_redirect( add_query_arg( array( 'faktorak_error' => 'no_items', 'faktorak_nonce' => wp_create_nonce( 'faktorak_manual_notice' ) ), $redirect_url ) );
        exit;
    }

    wc_transaction_query( 'start' );
    try {
        $order = $edit_order ? $edit_order : wc_create_order();
        if ( $edit_order ) {
            foreach ( $order->get_items( array( 'line_item', 'fee', 'shipping', 'tax' ) ) as $existing_item_id => $existing_item ) {
                $order->remove_item( $existing_item_id );
            }
        }

        foreach ( $items as $item ) {
            $line_amounts = faktorak_calculate_manual_line_amounts(
                $item['unit_price'],
                $item['quantity'],
                $item['discount_type'],
                $item['discount_value']
            );
            if ( 'custom' === $item['type'] ) {
                $line_item = new WC_Order_Item_Product();
                $line_item->set_name( $item['name'] );
                $line_item->set_quantity( $item['quantity'] );
                $line_item->set_subtotal( $line_amounts['subtotal'] );
                $line_item->set_total( $line_amounts['total'] );
                $line_item->add_meta_data( '_faktorak_custom_item', 'yes', true );
                $line_item->add_meta_data( '_faktorak_manual_discount_type', $item['discount_type'], true );
                $line_item->add_meta_data( '_faktorak_manual_discount_value', $item['discount_value'], true );
                $order->add_item( $line_item );
            } else {
                $line_item_id = $order->add_product(
                    $item['product'],
                    $item['quantity'],
                    array(
                        'subtotal' => $line_amounts['subtotal'],
                        'total'    => $line_amounts['total'],
                    )
                );
                $line_item = $order->get_item( $line_item_id );
                if ( $line_item ) {
                    $line_item->add_meta_data( '_faktorak_manual_discount_type', $item['discount_type'], true );
                    $line_item->add_meta_data( '_faktorak_manual_discount_value', $item['discount_value'], true );
                    $line_item->save();
                }
            }
        }

        $billing = array(
            'first_name' => isset( $_POST['customer_first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['customer_first_name'] ) ) : '',
            'last_name'  => isset( $_POST['customer_last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['customer_last_name'] ) ) : '',
            'email'      => isset( $_POST['customer_email'] ) ? sanitize_email( wp_unslash( $_POST['customer_email'] ) ) : '',
            'phone'      => isset( $_POST['customer_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['customer_phone'] ) ) : '',
            'address_1'  => isset( $_POST['customer_address'] ) ? sanitize_textarea_field( wp_unslash( $_POST['customer_address'] ) ) : '',
            'city'       => isset( $_POST['customer_city'] ) ? sanitize_text_field( wp_unslash( $_POST['customer_city'] ) ) : '',
            'state'      => isset( $_POST['customer_state'] ) ? sanitize_text_field( wp_unslash( $_POST['customer_state'] ) ) : '',
            'postcode'   => isset( $_POST['customer_postcode'] ) ? sanitize_text_field( wp_unslash( $_POST['customer_postcode'] ) ) : '',
            'country'    => ( WC()->countries ? WC()->countries->get_base_country() : 'IR' ),
        );

        $customer_user_id = isset( $_POST['customer_user_id'] ) ? absint( $_POST['customer_user_id'] ) : 0;
        $matched_user_id  = faktorak_find_existing_customer_user_id( $customer_user_id, $billing['email'], $billing['phone'], $billing['first_name'], $billing['last_name'] );
        $order->set_customer_id( 0 );
        if ( $matched_user_id ) {
            $order->set_customer_id( $matched_user_id );
            $customer = new WC_Customer( $matched_user_id );
            $saved    = $customer->get_billing();
            foreach ( array( 'first_name', 'last_name', 'email', 'phone', 'address_1', 'city', 'state', 'postcode', 'country' ) as $field ) {
                if ( empty( $billing[ $field ] ) && ! empty( $saved[ $field ] ) ) {
                    $billing[ $field ] = $saved[ $field ];
                }
            }
        }

        $order->set_address( $billing, 'billing' );
        $order->set_address( $billing, 'shipping' );

        // حمل‌ونقل دلخواه
        $shipping_cost  = isset( $_POST['shipping_cost'] ) ? wc_format_decimal( faktorak_normalize_decimal_input( sanitize_text_field( wp_unslash( $_POST['shipping_cost'] ) ) ) ) : '';
        $shipping_cost  = ( '' === $shipping_cost ) ? 0 : max( 0, (float) $shipping_cost );
        $shipping_title = isset( $_POST['shipping_title'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_title'] ) ) : '';
        if ( $shipping_cost > 0 || '' !== $shipping_title ) {
            $shipping_item = new WC_Order_Item_Shipping();
            $shipping_item->set_method_title( '' !== $shipping_title ? $shipping_title : __( 'هزینه ارسال', 'faktorak' ) );
            $shipping_item->set_method_id( 'faktorak_manual_shipping' );
            $shipping_item->set_total( $shipping_cost );
            $order->add_item( $shipping_item );
        }

        // تخفیف دلخواه (به‌صورت ردیف کارمزد منفی؛ روش استاندارد ووکامرس برای تخفیف بدون کوپن)
        $discount_type  = isset( $_POST['discount_type'] ) ? sanitize_key( wp_unslash( $_POST['discount_type'] ) ) : 'fixed';
        if ( ! in_array( $discount_type, array( 'fixed', 'percent' ), true ) ) {
            $discount_type = 'fixed';
        }
        $discount_value = isset( $_POST['discount_value'] ) ? wc_format_decimal( faktorak_normalize_decimal_input( sanitize_text_field( wp_unslash( $_POST['discount_value'] ) ) ) ) : '';
        $discount_value = ( '' === $discount_value ) ? 0 : max( 0, (float) $discount_value );
        $discount_label = isset( $_POST['discount_label'] ) ? sanitize_text_field( wp_unslash( $_POST['discount_label'] ) ) : '';
        $items_subtotal = 0;
        foreach ( $order->get_items() as $order_item ) {
            $items_subtotal += (float) $order_item->get_total();
        }
        if ( $discount_value > 0 ) {
            if ( 'percent' === $discount_type ) {
                $discount_amount = $items_subtotal * ( min( 100, $discount_value ) / 100 );
            } else {
                $discount_amount = $discount_value;
            }
            // تخفیف نباید از جمع اقلام بیشتر شود تا مبلغ سفارش منفی نشود.
            $discount_amount = min( $discount_amount, $items_subtotal );

            if ( $discount_amount > 0 ) {
                $label = '' !== $discount_label ? $discount_label : __( 'تخفیف', 'faktorak' );
                if ( 'percent' === $discount_type ) {
                    $label .= ' (' . rtrim( rtrim( number_format( $discount_value, 2, '.', '' ), '0' ), '.' ) . '٪)';
                }
                $discount_item = new WC_Order_Item_Fee();
                $discount_item->set_name( $label );
                $discount_item->set_amount( -$discount_amount );
                $discount_item->set_total( -$discount_amount );
                $discount_item->set_tax_status( 'none' );
                $discount_item->add_meta_data( '_faktorak_manual_discount', 'yes', true );
                $order->add_item( $discount_item );
            }
        }

        // هزینه‌های اضافه دلخواه (بسته‌بندی، کارمزد و ...) به‌صورت ردیف کارمزد مثبت.
        // خارج از پایه مالیات نگه داشته می‌شوند، به همان روشی که تخفیف دستی مدیریت می‌شود.
        $extra_fee_labels  = isset( $_POST['extra_fee_label'] ) ? (array) wp_unslash( $_POST['extra_fee_label'] ) : array();
        $extra_fee_amounts = isset( $_POST['extra_fee_amount'] ) ? (array) wp_unslash( $_POST['extra_fee_amount'] ) : array();
        foreach ( $extra_fee_amounts as $extra_index => $extra_raw_amount ) {
            $extra_amount = wc_format_decimal( faktorak_normalize_decimal_input( sanitize_text_field( $extra_raw_amount ) ) );
            $extra_amount = ( '' === $extra_amount ) ? 0 : max( 0, (float) $extra_amount );
            if ( $extra_amount <= 0 ) {
                continue;
            }

            $extra_label = isset( $extra_fee_labels[ $extra_index ] ) ? sanitize_text_field( $extra_fee_labels[ $extra_index ] ) : '';
            if ( '' === $extra_label ) {
                $extra_label = __( 'هزینه اضافه', 'faktorak' );
            }

            $extra_item = new WC_Order_Item_Fee();
            $extra_item->set_name( $extra_label );
            $extra_item->set_amount( $extra_amount );
            $extra_item->set_total( $extra_amount );
            $extra_item->set_tax_status( 'none' );
            $extra_item->add_meta_data( '_faktorak_manual_extra_fee', 'yes', true );
            $order->add_item( $extra_item );
        }

        // مالیات دستی روی جمع اقلام پس از کسر تخفیف.
        $tax_type = isset( $_POST['tax_type'] ) ? sanitize_key( wp_unslash( $_POST['tax_type'] ) ) : 'percent';
        if ( ! in_array( $tax_type, array( 'fixed', 'percent' ), true ) ) {
            $tax_type = 'percent';
        }
        $tax_value = isset( $_POST['tax_value'] )
            ? wc_format_decimal( faktorak_normalize_decimal_input( sanitize_text_field( wp_unslash( $_POST['tax_value'] ) ) ) )
            : '';
        $tax_value = ( '' === $tax_value ) ? 0 : max( 0, (float) $tax_value );
        $tax_amount = 0;
        if ( $tax_value > 0 ) {
            $tax_base = max( 0, $items_subtotal - ( isset( $discount_amount ) ? $discount_amount : 0 ) );
            $tax_amount = ( 'percent' === $tax_type )
                ? $tax_base * ( $tax_value / 100 )
                : $tax_value;

            if ( $tax_amount > 0 ) {
                $tax_label = __( 'مالیات', 'faktorak' );
                if ( 'percent' === $tax_type ) {
                    $tax_label .= ' (' . rtrim( rtrim( number_format( $tax_value, 2, '.', '' ), '0' ), '.' ) . '٪)';
                }
                $tax_item = new WC_Order_Item_Fee();
                $tax_item->set_name( $tax_label );
                $tax_item->set_amount( $tax_amount );
                $tax_item->set_total( $tax_amount );
                $tax_item->set_tax_status( 'none' );
                $tax_item->add_meta_data( '_faktorak_manual_tax', 'yes', true );
                $order->add_item( $tax_item );
            }
        }

        $order->update_meta_data( '_faktorak_manual_invoice', 'yes' );
        $order->update_meta_data( '_faktorak_doc_type', $doc_type );
        $order->update_meta_data( '_faktorak_manual_created_by', get_current_user_id() );
        $order->update_meta_data( '_faktorak_manual_tax_type', $tax_type );
        $order->update_meta_data( '_faktorak_manual_tax_value', $tax_value );
        $order->update_meta_data( '_faktorak_manual_tax_amount', $tax_amount );
        $order->update_meta_data( '_faktorak_manual_discount_type', $discount_type );
        $order->update_meta_data( '_faktorak_manual_discount_value', $discount_value );
        $order->update_meta_data( '_faktorak_manual_discount_label', $discount_label );
        $order->update_meta_data(
            '_faktorak_buyer_national_id',
            isset( $_POST['buyer_national_id'] ) ? sanitize_text_field( wp_unslash( $_POST['buyer_national_id'] ) ) : ''
        );
        $order->update_meta_data(
            '_faktorak_buyer_economic_code',
            isset( $_POST['buyer_economic_code'] ) ? sanitize_text_field( wp_unslash( $_POST['buyer_economic_code'] ) ) : ''
        );
        $order->update_meta_data( '_faktorak_tax_serial_number', 'FAK-' . $order->get_id() . '-' . gmdate( 'Ymd' ) );
        if ( $matched_user_id ) {
            $order->update_meta_data( '_faktorak_manual_customer_user_id', $matched_user_id );
        }

        $order->calculate_totals();

        $statuses      = wc_get_order_statuses();
        $target_status = 'pending';
        if ( 'proforma' === $doc_type && isset( $statuses['wc-proforma-invoice'] ) ) {
            $target_status = 'proforma-invoice';
        }
        if ( $edit_order ) {
            $order->set_status( $target_status );
            $order->add_order_note( __( 'پیش‌فاکتور دستی توسط فاکتورک ویرایش شد.', 'faktorak' ) );
        } else {
            $order->set_status( $target_status, __( 'سند دستی توسط فاکتورک ایجاد شد.', 'faktorak' ) );
        }
        $order->save();
        wc_transaction_query( 'commit' );

        if ( 'official' === $doc_type ) {
            /** فاکتور رسمی صادر شد (افزونه‌های جانبی می‌توانند شماره بدهند). */
            do_action( 'faktorak_official_invoice_issued', $order );
        }

        $result_key = $edit_order ? 'updated_order' : 'created_order';
        wp_safe_redirect( add_query_arg( array( $result_key => $order->get_id(), 'faktorak_nonce' => wp_create_nonce( 'faktorak_manual_notice' ) ), $redirect_url ) );
        exit;
    } catch ( Exception $e ) {
        wc_transaction_query( 'rollback' );
        wp_safe_redirect( add_query_arg( array( 'faktorak_error' => $edit_order ? 'update_failed' : 'create_failed', 'faktorak_nonce' => wp_create_nonce( 'faktorak_manual_notice' ) ), $redirect_url ) );
        exit;
    }
}

function faktorak_handle_delete_manual_invoice() {
    if ( ! faktorak_can_manage_manual_invoices() ) {
        wp_die( esc_html__( 'دسترسی غیرمجاز.', 'faktorak' ) );
    }

    $redirect = admin_url( 'admin.php?page=faktorak-manual-invoices-list' );
    $order_id = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;
    if ( ! $order_id || ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'faktorak_delete_manual_invoice_' . $order_id ) ) {
        wp_safe_redirect( add_query_arg( 'notice', 'delete_failed', $redirect ) );
        exit;
    }

    $order = wc_get_order( $order_id );
    if ( ! $order || 'yes' !== $order->get_meta( '_faktorak_manual_invoice' ) ) {
        wp_safe_redirect( add_query_arg( 'notice', 'delete_failed', $redirect ) );
        exit;
    }

    try {
        $order->delete( false );
        wp_safe_redirect( add_query_arg( 'notice', 'deleted', $redirect ) );
        exit;
    } catch ( Exception $e ) {
        wp_safe_redirect( add_query_arg( 'notice', 'delete_failed', $redirect ) );
        exit;
    }
}

function faktorak_handle_bulk_print_manual_invoices() {
    if ( ! faktorak_can_manage_manual_invoices() ) {
        wp_die( esc_html__( 'دسترسی غیرمجاز.', 'faktorak' ) );
    }

    $nonce = isset( $_POST['faktorak_bulk_print_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['faktorak_bulk_print_nonce'] ) ) : '';
    if ( ! wp_verify_nonce( $nonce, 'faktorak_bulk_print_manual_invoices' ) ) {
        wp_die( esc_html__( 'خطای امنیتی.', 'faktorak' ) );
    }

    $print_type = isset( $_POST['faktorak_bulk_print_type'] ) ? sanitize_key( wp_unslash( $_POST['faktorak_bulk_print_type'] ) ) : 'invoice';
    if ( ! in_array( $print_type, array( 'invoice', 'label', 'thermal' ), true ) ) {
        $print_type = 'invoice';
    }

    $raw_order_ids   = isset( $_POST['order_ids'] ) ? (array) wp_unslash( $_POST['order_ids'] ) : array();
    $order_ids       = array_values( array_unique( array_filter( array_map( 'absint', $raw_order_ids ) ) ) );

    if ( empty( $order_ids ) ) {
        wp_die( esc_html__( 'هیچ سفارشی انتخاب نشده است.', 'faktorak' ) );
    }

    faktorak_render_bulk_print_page( $order_ids, $print_type, true );
}

/**
 * برچسب هر سند در صفحه چاپ گروهی، مثل «#۳۷۲ - فاکتور رسمی».
 *
 * در یک انتخاب دسته‌جمعی ممکن است هم فاکتور رسمی باشد هم ساده؛ هر سفارش با نوع
 * سند خودش چاپ می‌شود. بدون این برچسب، موقع جدا کردن برگه‌های چاپ‌شده معلوم نیست
 * کدام کدام است.
 *
 * @param WC_Order $order
 * @param string   $print_type invoice|label|thermal
 * @return string
 */
function faktorak_get_batch_document_label( $order, $print_type ) {
    if ( 'label' === $print_type ) {
        return __( 'برچسب', 'faktorak' );
    }

    if ( 'thermal' === $print_type ) {
        return __( 'رسید حرارتی', 'faktorak' );
    }

    $doc_type = $order instanceof WC_Order ? $order->get_meta( '_faktorak_doc_type' ) : '';

    if ( 'official' === $doc_type ) {
        return __( 'فاکتور رسمی', 'faktorak' );
    }

    if ( 'proforma' === $doc_type || ( $order instanceof WC_Order && $order->has_status( 'proforma-invoice' ) ) ) {
        return __( 'پیش‌فاکتور', 'faktorak' );
    }

    return __( 'فاکتور', 'faktorak' );
}

/**
 * Resolve one print document through a stable contract shared by single and batch print.
 *
 * Add-ons may replace the template path or asset context with the
 * `faktorak_print_document_config` filter. With no filter this function returns
 * the exact built-in templates used before the contract was introduced.
 *
 * @param string        $print_type invoice|label|thermal|official
 * @param WC_Order|null $order      Optional order, used for document-aware add-ons.
 * @param array         $args       Rendering context such as single/batch.
 * @return array{print_type:string,template_slug:string,template_path:string,asset_context:string,style_handles:array}
 */
function faktorak_get_print_document_config( $print_type, $order = null, $args = array() ) {
    $print_type = sanitize_key( (string) $print_type );
    $settings   = Faktorak_Shipping_Invoice_Settings::instance();
    $templates  = plugin_dir_path( __FILE__ ) . '../templates/';

    $config = array(
        'print_type'    => $print_type,
        // 'standard'، نه 'label' — باید با کلید واقعیِ get_label_template_choices()
        // یکی باشد (همان قراردادی که invoice/official/thermal زیر همین‌جا رعایت می‌کنند).
        'template_slug' => 'standard',
        'template_path' => $templates . 'shipping-label.php',
        'asset_context' => 'shipping-label',
        'style_handles' => array( 'faktorak-custom-fonts', 'faktorak-shipping-label' ),
    );

    if ( 'thermal' === $print_type ) {
        $config = array(
            'print_type'    => 'thermal',
            'template_slug' => 'thermal',
            'template_path' => $templates . 'invoice-template-thermal.php',
            'asset_context' => 'invoice-thermal',
            'style_handles' => array( 'faktorak-custom-fonts', 'faktorak-invoice-thermal' ),
        );
    } elseif ( 'official' === $print_type ) {
        $config = array(
            'print_type'    => 'official',
            'template_slug' => 'official',
            'template_path' => $templates . 'invoice-template-official.php',
            'asset_context' => 'invoice-official',
            'style_handles' => array( 'faktorak-custom-fonts', 'faktorak-invoice-official', 'faktorak-invoice-paper' ),
        );
    } elseif ( 'invoice' === $print_type ) {
        $template = $settings->get_setting( 'invoice_template' );
        if ( 'template-1' === $template ) {
            $template = 'classic';
        }
        $is_modern = 'modern' === $template;
        $config = array(
            'print_type'    => 'invoice',
            'template_slug' => $is_modern ? 'modern' : 'classic',
            'template_path' => $templates . ( $is_modern ? 'invoice-template-modern.php' : 'invoice-template.php' ),
            'asset_context' => $is_modern ? 'invoice-modern' : 'invoice-classic',
            'style_handles' => array( 'faktorak-custom-fonts', $is_modern ? 'faktorak-invoice-modern' : 'faktorak-invoice-classic', 'faktorak-invoice-paper' ),
        );
    }

    $config = apply_filters( 'faktorak_print_document_config', $config, $print_type, $order, (array) $args );
    if ( ! is_array( $config ) ) {
        return array();
    }

    $config['print_type']    = sanitize_key( (string) ( $config['print_type'] ?? $print_type ) );
    $config['template_slug'] = sanitize_key( (string) ( $config['template_slug'] ?? '' ) );
    $config['asset_context'] = sanitize_key( (string) ( $config['asset_context'] ?? '' ) );
    $config['template_path'] = (string) ( $config['template_path'] ?? '' );
    $config['style_handles'] = array_values( array_filter( array_map( 'sanitize_key', (array) ( $config['style_handles'] ?? array() ) ) ) );

    if ( '' === $config['template_path'] || 'php' !== strtolower( pathinfo( $config['template_path'], PATHINFO_EXTENSION ) ) || ! is_readable( $config['template_path'] ) ) {
        return array();
    }

    return $config;
}

function faktorak_render_bulk_print_page( $order_ids, $print_type = 'invoice', $only_manual = true ) {
    $order_ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $order_ids ) ) ) );
    if ( empty( $order_ids ) ) {
        wp_die( esc_html__( 'هیچ سفارشی انتخاب نشده است.', 'faktorak' ) );
    }

    $print_type = sanitize_key( (string) $print_type );
    if ( ! in_array( $print_type, array( 'invoice', 'label', 'thermal' ), true ) ) {
        $print_type = 'invoice';
    }

    $settings      = Faktorak_Shipping_Invoice_Settings::instance();
    $base_config   = faktorak_get_print_document_config( $print_type, null, array( 'context' => 'batch' ) );
    if ( empty( $base_config ) ) {
        wp_die( esc_html__( 'قالب چاپ معتبر پیدا نشد.', 'faktorak' ) );
    }
    $asset_context = $base_config['asset_context'];
    $style_handles = $base_config['style_handles'];
    $has_official_documents = false;
    // قالب رسمی فقط با روشن بودن سوییچ «فاکتور رسمی» استفاده می‌شود.
    $official_enabled = 'yes' === $settings->get_setting( 'enable_official_invoice' );

    $submitted_count = count( $order_ids );
    $max_batch = 30;
    if ( count( $order_ids ) > $max_batch ) {
        $order_ids = array_slice( $order_ids, 0, $max_batch );
    }

    faktorak_enqueue_print_assets( $asset_context );
    do_action( 'faktorak_enqueue_print_document_assets', $base_config, array( 'context' => 'batch' ) );
    if ( 'invoice' === $print_type && $official_enabled ) {
        foreach ( $order_ids as $candidate_order_id ) {
            $candidate_order = wc_get_order( $candidate_order_id );
            if ( $candidate_order && 'official' === $candidate_order->get_meta( '_faktorak_doc_type' ) ) {
                $has_official_documents = true;
                break;
            }
        }
        if ( $has_official_documents ) {
            faktorak_enqueue_print_assets( 'invoice-official' );
            $style_handles[] = 'faktorak-invoice-official';
        }
    }

    // استایل اختصاصی صفحه چاپ گروهی
    if ( ! wp_style_is( 'faktorak-batch-print', 'registered' ) ) {
        wp_register_style(
            'faktorak-batch-print',
            faktorak_get_assets_url() . 'css/batch-print.css',
            array( 'faktorak-custom-fonts' ),
            faktorak_asset_ver( 'css/batch-print.css' )
        );
    }
    wp_enqueue_style( 'faktorak-batch-print' );
    $style_handles[] = 'faktorak-batch-print';

    if ( 'label' === $print_type ) {
        wp_enqueue_script(
            'faktorak-batch-label-notes',
            faktorak_get_assets_url() . 'js/batch-label-notes.js',
            array(),
            faktorak_asset_ver( 'js/batch-label-notes.js' ),
            true
        );
        wp_localize_script(
            'faktorak-batch-label-notes',
            'faktorakBatchLabelNotes',
            array(
                'ajaxUrl' => admin_url( 'admin-ajax.php' ),
                'nonce'   => wp_create_nonce( 'faktorak_save_shipping_label_note' ),
            )
        );
    }

    $documents = array();
    foreach ( $order_ids as $order_id ) {
        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            continue;
        }
        if ( $only_manual && 'yes' !== $order->get_meta( '_faktorak_manual_invoice' ) ) {
            continue;
        }

        $document_config = faktorak_get_print_document_config( $print_type, $order, array( 'context' => 'batch' ) );
        if ( 'invoice' === $print_type && $official_enabled && 'official' === $order->get_meta( '_faktorak_doc_type' ) ) {
            $document_config = faktorak_get_print_document_config( 'official', $order, array( 'context' => 'batch' ) );
        }
        if ( empty( $document_config ) ) {
            continue;
        }
        if ( $document_config['asset_context'] !== $asset_context ) {
            faktorak_enqueue_print_assets( $document_config['asset_context'] );
        }
        do_action( 'faktorak_enqueue_print_document_assets', $document_config, array( 'context' => 'batch' ) );
        $style_handles = array_values( array_unique( array_merge( $style_handles, $document_config['style_handles'] ) ) );

        $document_markup = faktorak_render_batch_print_document_markup( $order_id, $print_type, $document_config['template_path'] );
        if ( '' === $document_markup ) {
            continue;
        }

        $documents[] = array(
            'order_id'     => $order_id,
            'order_number' => $order->get_order_number(),
            'doc_label'    => faktorak_get_batch_document_label( $order, $print_type ),
            'label_note'   => (string) $order->get_meta( '_faktorak_shipping_label_note' ),
            'markup'       => $document_markup,
        );
    }

    if ( empty( $documents ) ) {
        wp_die( esc_html__( 'سفارش معتبر برای چاپ پیدا نشد.', 'faktorak' ) );
    }

    $batch_title = 'چاپ گروهی فاکتورها';
    if ( 'label' === $print_type ) {
        $batch_title = 'چاپ گروهی برچسب‌ها';
    } elseif ( 'thermal' === $print_type ) {
        $batch_title = 'چاپ گروهی رسیدهای حرارتی';
    }
    $batch_limited       = ( $submitted_count > $max_batch );
    $batch_style_handles = $style_handles;
    $batch_paper_type    = ( 'thermal' === $print_type ) ? 'thermal' : 'sheet';

    // آدرس بازگشت به لیست سفارشات (سازگار با HPOS و کلاسیک)
    if ( class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ) {
        $batch_back_url = admin_url( 'admin.php?page=wc-orders' );
    } else {
        $batch_back_url = admin_url( 'edit.php?post_type=shop_order' );
    }

    nocache_headers();
    include plugin_dir_path( __FILE__ ) . '../templates/batch-print.php';
    exit;
}

function faktorak_extract_html_body_content( $html ) {
    $html = (string) $html;
    if ( '' === $html ) {
        return '';
    }
    if ( preg_match( '#<body[^>]*>(.*)</body>#is', $html, $matches ) ) {
        return (string) $matches[1];
    }
    return $html;
}

function faktorak_render_batch_print_document_markup( $order_id, $print_type, $template_file ) {
    $order_id      = absint( $order_id );
    $template_file = (string) $template_file;
    if ( ! $order_id || ! $template_file ) {
        return '';
    }

    // Backward compatibility for internal/third-party callers that still pass a filename.
    $template_path = basename( $template_file ) === $template_file
        ? plugin_dir_path( __FILE__ ) . '../templates/' . sanitize_file_name( $template_file )
        : $template_file;
    if ( 'php' !== strtolower( pathinfo( $template_path, PATHINFO_EXTENSION ) ) || ! is_readable( $template_path ) ) {
        return '';
    }

    $original_get = $_GET;
    $styles_done  = function_exists( 'wp_styles' ) && wp_styles() ? (array) wp_styles()->done : array();
    $scripts_done = function_exists( 'wp_scripts' ) && wp_scripts() ? (array) wp_scripts()->done : array();

    $_GET['order_id'] = (string) $order_id;
    $_GET['context']  = 'admin';
    if ( 'label' === $print_type ) {
        $_GET['shipping_label'] = 'true';
        unset( $_GET['invoice'] );
    } else {
        $_GET['invoice'] = 'true';
        unset( $_GET['shipping_label'] );
    }

    ob_start();
    include $template_path;
    $html = ob_get_clean();

    if ( function_exists( 'wp_styles' ) && wp_styles() ) {
        wp_styles()->done = $styles_done;
    }
    if ( function_exists( 'wp_scripts' ) && wp_scripts() ) {
        wp_scripts()->done = $scripts_done;
    }
    $_GET = $original_get;

    $body = faktorak_extract_html_body_content( $html );
    if ( '' === $body ) {
        return '';
    }

    // الگو باید کلاس‌های چندتایی را هم بگیرد؛ قالب رسمی
    // class="fak-actions fak-official-toolbar" دارد و با الگوی قبلی حذف نمی‌شد و
    // دکمه‌های چاپ/پرداخت داخل هر سند باقی می‌ماندند (فقط با CSS مخفی می‌شدند).
    $body = preg_replace( '#<div class="[^"]*print-buttons[^"]*".*?</div>#is', '', $body );
    $body = preg_replace( '#<div class="[^"]*fak-actions[^"]*".*?</div>#is', '', $body );
    $script_tag = 'script';
    $body       = preg_replace( '#<' . $script_tag . '\b[^>]*>.*?</' . $script_tag . '>#is', '', $body );

    return trim( (string) $body );
}

function faktorak_ajax_search_products() {
    if ( ! faktorak_can_manage_manual_invoices() ) {
        wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
    }
    $nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
    if ( ! wp_verify_nonce( $nonce, 'faktorak_manual_invoice_search' ) ) {
        wp_send_json_error( array( 'message' => 'invalid_nonce' ), 400 );
    }

    $query = isset( $_POST['q'] ) ? sanitize_text_field( wp_unslash( $_POST['q'] ) ) : '';
    if ( strlen( $query ) < 2 ) {
        wp_send_json_success( array() );
    }

    // جستجوی استاندارد ووکامرس: نام/شناسه/SKU + واریانت‌های محصولات متغیر
    $data_store = WC_Data_Store::load( 'product' );
    $ids        = $data_store->search_products( $query, '', true, false, 40 );
    $ids        = array_values( array_unique( array_filter( array_map( 'absint', (array) $ids ) ) ) );

    $items = array();
    foreach ( $ids as $product_id ) {
        $product = wc_get_product( $product_id );
        if ( ! $product ) {
            continue;
        }
        // محصول متغیرِ مادر قیمت/ویژگی مشخصی ندارد؛ به‌جای آن واریانت‌ها نمایش داده می‌شوند.
        if ( $product->is_type( 'variable' ) ) {
            continue;
        }

        $name = $product->get_name();
        if ( $product->is_type( 'variation' ) ) {
            $attributes_summary = wc_get_formatted_variation( $product, true, false, false );
            if ( $attributes_summary ) {
                $name .= ' - ' . wp_strip_all_tags( $attributes_summary );
            }
        }

        $items[] = array(
            'id'         => $product->get_id(),
            'name'       => $name,
            'sku'        => $product->get_sku(),
            'price_raw'  => (float) $product->get_price(),
            'price_html' => wp_strip_all_tags( wc_price( $product->get_price() ) ),
        );
        if ( count( $items ) >= 20 ) {
            break;
        }
    }

    wp_send_json_success( $items );
}

function faktorak_ajax_search_customers() {
    if ( ! faktorak_can_manage_manual_invoices() ) {
        wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
    }

    $nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
    if ( ! wp_verify_nonce( $nonce, 'faktorak_manual_customer_search' ) ) {
        wp_send_json_error( array( 'message' => 'invalid_nonce' ), 400 );
    }

    $query = isset( $_POST['q'] ) ? sanitize_text_field( wp_unslash( $_POST['q'] ) ) : '';
    if ( strlen( $query ) < 2 ) {
        wp_send_json_success( array() );
    }

    $users = get_users(
        array(
            'number'         => 20,
            'search'         => '*' . $query . '*',
            'search_columns' => array( 'user_login', 'user_email', 'display_name' ),
        )
    );
    $ids = array();
    foreach ( $users as $user ) {
        $ids[] = (int) $user->ID;
    }

    $phone_query = new WP_User_Query(
        array(
            'number'     => 20,
            'fields'     => 'all',
            'meta_query' => array(
                array(
                    'key'     => 'billing_phone',
                    'value'   => $query,
                    'compare' => 'LIKE',
                ),
            ),
        )
    );
    foreach ( $phone_query->get_results() as $user ) {
        $ids[] = (int) $user->ID;
    }
    $ids = array_values( array_unique( $ids ) );

    $items = array();
    foreach ( $ids as $user_id ) {
        $user = get_user_by( 'id', $user_id );
        if ( ! $user ) {
            continue;
        }
        $customer  = new WC_Customer( $user_id );
        $billing   = $customer->get_billing();
        $full_name = trim( (string) $billing['first_name'] . ' ' . (string) $billing['last_name'] );
        if ( '' === $full_name ) {
            $full_name = $user->display_name;
        }

        $items[] = array(
            'id'         => $user_id,
            'name'       => $full_name,
            'email'      => $billing['email'] ? $billing['email'] : $user->user_email,
            'phone'      => $billing['phone'],
            'first_name' => $billing['first_name'],
            'last_name'  => $billing['last_name'],
            'state'      => $billing['state'],
            'city'       => $billing['city'],
            'postcode'   => $billing['postcode'],
            'address_1'  => $billing['address_1'],
        );
    }

    wp_send_json_success( array_slice( $items, 0, 20 ) );
}

function faktorak_shipping_invoice_add_order_metabox() {
    $screen = get_current_screen();
    if ($screen && ($screen->id === 'shop_order' || $screen->id === 'woocommerce_page_wc-orders')) {
        add_meta_box(
            'shipping_invoice_metabox', 'فـاکتـورک', 'faktorak_shipping_invoice_metabox_callback',
            null, 'side', 'default'
        );
    }
}

function faktorak_shipping_invoice_metabox_callback($post_or_order) {
    $order_id = is_a($post_or_order, 'WC_Order') ? $post_or_order->get_id() : $post_or_order->ID;
    $order    = wc_get_order( $order_id );
    $urls = faktorak_get_admin_document_urls( $order_id );
    ?>
    <div class="faktorak-scope faktorak-metabox-wrap">
        <div class="faktorak-metabox-grid">
            <a href="<?php echo esc_url( $urls['invoice'] ); ?>" target="_blank" rel="noopener" class="button faktorak-mb-btn-soft">مشاهده فاکتور</a>
            <a href="<?php echo esc_url( $urls['shipping_label'] ); ?>" target="_blank" rel="noopener" class="button faktorak-mb-btn-soft">برچسب پستی</a>
            <?php if ( ! empty( $urls['invoice_official'] ) ) : ?>
                <a href="<?php echo esc_url( $urls['invoice_official'] ); ?>" target="_blank" rel="noopener" class="button faktorak-mb-btn-soft">فاکتور رسمی</a>
            <?php endif; ?>
            <a href="<?php echo esc_url( $urls['invoice_thermal'] ); ?>" target="_blank" rel="noopener" class="button faktorak-mb-btn-soft">چاپ حرارتی</a>
            <?php if ( ! empty( $urls['item_list'] ) ) : ?>
                <a href="<?php echo esc_url( $urls['item_list'] ); ?>" target="_blank" rel="noopener" class="button faktorak-mb-btn-soft">لیست اقلام</a>
            <?php endif; ?>
        </div>
    </div>
    <?php wp_nonce_field( 'faktorak_save_shipping_label_note', 'faktorak_shipping_label_note_nonce' ); ?>
    <div class="faktorak-label-note-field">
        <label for="faktorak_shipping_label_note"><strong>یادداشت روی برچسب پستی</strong></label>
        <textarea id="faktorak_shipping_label_note" name="faktorak_shipping_label_note" rows="2" placeholder="مثلاً: شکستنی، تماس قبل از ارسال (اختیاری)"><?php echo $order ? esc_textarea( $order->get_meta( '_faktorak_shipping_label_note' ) ) : ''; ?></textarea>
    </div>
    <?php if ( ! Faktorak_Pro_Promotion::is_active() ) : ?>
        <p class="faktorak-pro-hint" style="margin:10px 0 0;color:#646970;font-size:12px"><a href="<?php echo esc_url( Faktorak_Pro_Promotion::PRODUCT_URL ); ?>" target="_blank" rel="noopener" style="color:inherit">رهگیری مرسوله و کارت‌به‌کارت با فاکتورک پرو</a></p>
    <?php endif; ?>
    <?php
}

function faktorak_save_shipping_label_note( $order_id, $order = null ) {
    if (
        ! isset( $_POST['faktorak_shipping_label_note_nonce'] )
        || ! wp_verify_nonce(
            sanitize_text_field( wp_unslash( $_POST['faktorak_shipping_label_note_nonce'] ) ),
            'faktorak_save_shipping_label_note'
        )
    ) {
        return;
    }

    if (
        ! current_user_can( 'manage_woocommerce' )
        && ! current_user_can( 'edit_shop_orders' )
        && ! current_user_can( 'edit_post', $order_id )
    ) {
        return;
    }

    if ( ! $order instanceof WC_Order ) {
        $order = wc_get_order( $order_id );
    }
    if ( ! $order ) {
        return;
    }

    $note = isset( $_POST['faktorak_shipping_label_note'] )
        ? sanitize_textarea_field( wp_unslash( $_POST['faktorak_shipping_label_note'] ) )
        : '';

    if ( '' === trim( $note ) ) {
        $order->delete_meta_data( '_faktorak_shipping_label_note' );
    } else {
        $order->update_meta_data( '_faktorak_shipping_label_note', $note );
    }
    $order->save_meta_data();
}

/** Save one label note from the editable batch-print preview. */
function faktorak_ajax_save_shipping_label_note() {
    check_ajax_referer( 'faktorak_save_shipping_label_note', 'nonce' );

    if ( ! faktorak_can_manage_manual_invoices() ) {
        wp_send_json_error( array( 'message' => 'دسترسی کافی ندارید.' ), 403 );
    }

    $order_id = isset( $_POST['order_id'] ) ? absint( wp_unslash( $_POST['order_id'] ) ) : 0;
    $note = isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '';
    $result = faktorak_update_shipping_label_note( $order_id, $note );
    if ( is_wp_error( $result ) ) {
        wp_send_json_error( array( 'message' => $result->get_error_message() ), 404 );
    }

    wp_send_json_success( $result );
}

/** Persist a shipping-label note through WooCommerce CRUD. */
function faktorak_update_shipping_label_note( $order_id, $note ) {
    $order_id = absint( $order_id );
    $order    = $order_id ? wc_get_order( $order_id ) : null;
    if ( ! $order ) {
        return new WP_Error( 'faktorak_order_not_found', 'سفارش پیدا نشد.' );
    }

    $note = sanitize_textarea_field( (string) $note );
    if ( function_exists( 'mb_substr' ) ) {
        $note = mb_substr( $note, 0, 500 );
    } else {
        $note = substr( $note, 0, 500 );
    }

    if ( '' === trim( $note ) ) {
        $order->delete_meta_data( '_faktorak_shipping_label_note' );
    } else {
        $order->update_meta_data( '_faktorak_shipping_label_note', $note );
    }
    $order->save();

    return array(
        'order_id' => $order_id,
        'note'     => $note,
    );
}

function faktorak_get_admin_document_urls( $order_id ) {
    $invoice_url = faktorak_get_order_invoice_url( $order_id, 'admin' );
    $official_url = '';
    if ( $invoice_url && 'yes' === Faktorak_Shipping_Invoice_Settings::instance()->get_setting( 'enable_official_invoice' ) ) {
        $official_url = add_query_arg( 'print_template', 'official', $invoice_url );
    }

    // دکمه فاکتور عادی به‌صراحت قالب عادی را می‌خواهد، وگرنه برای سفارشی که
    // doc_type=official دارد همان فاکتور رسمی باز می‌شد و دو دکمه یکی می‌شدند.
    $regular_url = $invoice_url ? add_query_arg( 'print_template', 'regular', $invoice_url ) : '';

    return array(
        'invoice'         => $regular_url,
        'invoice_official' => $official_url,
        'invoice_thermal' => $invoice_url ? add_query_arg( 'print_size', 'thermal', $invoice_url ) : '',
        'shipping_label'  => faktorak_get_order_shipping_label_url( $order_id, 'admin' ),
        'item_list'       => faktorak_get_order_item_list_url( $order_id, 'admin' ),
    );
}

function faktorak_add_orders_list_column( $columns ) {
    if ( ! is_array( $columns ) || isset( $columns['faktorak_actions'] ) ) {
        return $columns;
    }

    $new_columns = array();
    $inserted    = false;
    foreach ( $columns as $key => $label ) {
        $new_columns[ $key ] = $label;
        if ( ! $inserted && in_array( $key, array( 'order_status', 'order_total', 'wc_actions' ), true ) ) {
            $new_columns['faktorak_actions'] = __( 'فاکتورک', 'faktorak' );
            $inserted = true;
        }
    }

    if ( ! $inserted ) {
        $new_columns['faktorak_actions'] = __( 'فاکتورک', 'faktorak' );
    }

    return $new_columns;
}

function faktorak_render_order_list_actions_html( $order_id ) {
    if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'edit_shop_orders' ) ) {
        echo '&mdash;';
        return;
    }

    $urls = faktorak_get_admin_document_urls( $order_id );
    if ( empty( $urls['invoice'] ) || empty( $urls['shipping_label'] ) ) {
        echo '&mdash;';
        return;
    }

    $buttons = array(
        array(
            'url'   => $urls['invoice'],
            'label' => 'چاپ فاکتور',
            'svg'   => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="13" y2="17"/>',
        ),
        array(
            'url'   => ! empty( $urls['invoice_official'] ) ? $urls['invoice_official'] : '',
            'label' => 'فاکتور رسمی',
            'svg'   => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="m9 15 2 2 4-4"/>',
        ),
        array(
            'url'   => $urls['shipping_label'],
            'label' => 'برچسب ارسال',
            'svg'   => '<path d="M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><circle cx="7" cy="7" r="1.5"/>',
        ),
        array(
            'url'   => ! empty( $urls['invoice_thermal'] ) ? $urls['invoice_thermal'] : '',
            'label' => 'رسید حرارتی',
            'svg'   => '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        ),
        array(
            'url'   => ! empty( $urls['item_list'] ) ? $urls['item_list'] : '',
            'label' => 'لیست اقلام',
            'svg'   => '<line x1="9" y1="6" x2="20" y2="6"/><line x1="9" y1="12" x2="20" y2="12"/><line x1="9" y1="18" x2="20" y2="18"/><circle cx="4.5" cy="6" r="1"/><circle cx="4.5" cy="12" r="1"/><circle cx="4.5" cy="18" r="1"/>',
        ),
    );
    ?>
    <div class="faktorak-order-actions">
        <?php foreach ( $buttons as $btn ) : ?>
            <?php if ( empty( $btn['url'] ) ) : ?>
                <?php continue; ?>
            <?php endif; ?>
            <a href="<?php echo esc_url( $btn['url'] ); ?>" target="_blank" rel="noopener" class="button button-small fak-order-icon-btn" data-tip="<?php echo esc_attr( $btn['label'] ); ?>" aria-label="<?php echo esc_attr( $btn['label'] ); ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?php echo $btn['svg']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></svg>
            </a>
        <?php endforeach; ?>
    </div>
    <?php
}

function faktorak_render_orders_list_column_legacy( $column, $post_id = 0 ) {
    if ( 'faktorak_actions' !== $column ) {
        return;
    }
    faktorak_render_order_list_actions_html( $post_id );
}

function faktorak_render_orders_list_column_hpos( $column, $order_or_id = null ) {
    if ( 'faktorak_actions' !== $column ) {
        return;
    }

    $order_id = 0;
    if ( is_object( $order_or_id ) && method_exists( $order_or_id, 'get_id' ) ) {
        $order_id = (int) $order_or_id->get_id();
    } elseif ( is_numeric( $order_or_id ) ) {
        $order_id = absint( $order_or_id );
    }

    faktorak_render_order_list_actions_html( $order_id );
}

/**
 * گزینه‌های فیلتر «نوع سند» در فهرست سفارش‌ها.
 *
 * @return array<string,string>
 */
function faktorak_get_doc_type_filter_options() {
    return array(
        'official' => __( 'فاکتور رسمی', 'faktorak' ),
        'proforma' => __( 'پیش‌فاکتور', 'faktorak' ),
        'simple'   => __( 'فاکتور ساده', 'faktorak' ),
    );
}

/**
 * مقدار انتخاب‌شده فیلتر نوع سند در درخواست فعلی.
 *
 * @return string یکی از کلیدهای بالا، یا رشته خالی.
 */
function faktorak_get_requested_doc_type_filter() {
    $value = isset( $_GET['faktorak_doc_type'] ) ? sanitize_key( wp_unslash( $_GET['faktorak_doc_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

    return array_key_exists( $value, faktorak_get_doc_type_filter_options() ) ? $value : '';
}

/**
 * وضعیت‌هایی که همین حالا در فهرست سفارش‌ها انتخاب شده‌اند.
 *
 * HPOS از پارامتر status و حالت قدیمی از post_status استفاده می‌کند و هر دو
 * مقدارها را با پیشوند wc- می‌دهند.
 *
 * @return string[] بدون پیشوند wc-
 */
function faktorak_get_current_orders_list_statuses() {
    $raw = array();
    if ( isset( $_GET['status'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $raw = (array) wp_unslash( $_GET['status'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    } elseif ( isset( $_GET['post_status'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $raw = (array) wp_unslash( $_GET['post_status'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    }

    $statuses = array();
    foreach ( $raw as $status ) {
        $status = sanitize_key( $status );
        if ( '' === $status ) {
            continue;
        }
        $statuses[] = ( 0 === strpos( $status, 'wc-' ) ) ? substr( $status, 3 ) : $status;
    }

    return $statuses;
}

/**
 * نوع سندی که باید در کشویی «انتخاب‌شده» نمایش داده شود.
 *
 * وقتی کاربر روی تب وضعیت «پیش فاکتور» می‌زند، نتیجه دقیقا همان چیزی است که
 * فیلتر «پیش‌فاکتور» می‌دهد؛ پس کشویی هم باید همان را نشان دهد، وگرنه صفحه
 * می‌گوید «همه انواع سند» در حالی که فقط پیش‌فاکتورها روی صفحه‌اند.
 *
 * این فقط برای نمایش است. کوئری از faktorak_get_requested_doc_type_filter()
 * استفاده می‌کند تا وقتی محدودیت تکراری است، کوئری اضافه‌ای زده نشود.
 *
 * @return string
 */
function faktorak_get_active_doc_type_filter() {
    $explicit = faktorak_get_requested_doc_type_filter();
    if ( '' !== $explicit ) {
        return $explicit;
    }

    if ( in_array( 'proforma-invoice', faktorak_get_current_orders_list_statuses(), true ) ) {
        return 'proforma';
    }

    return '';
}

/**
 * شناسه سفارش‌هایی که از نوع سند مشخص‌شده هستند.
 *
 * «پیش‌فاکتور» با وضعیت سفارش تعیین می‌شود، نه با متا. سندی که پرداخت یا لغو
 * شده دیگر پیش‌فاکتور نیست؛ متای _faktorak_doc_type روی سفارش باقی می‌ماند و
 * فقط می‌گوید سند در ابتدا چه بوده. پس وضعیت، منبع حقیقتِ «الان چیست» است.
 *
 * «فاکتور رسمی» برعکس، با متا تعیین می‌شود چون وضعیت اختصاصی ندارد.
 *
 * @param string $filter official|proforma
 * @return int[]
 */
function faktorak_get_doc_type_order_ids( $filter ) {
    static $cache = array();
    if ( isset( $cache[ $filter ] ) ) {
        return $cache[ $filter ];
    }

    if ( 'proforma' === $filter ) {
        $ids = wc_get_orders(
            array(
                'limit'  => -1,
                'return' => 'ids',
                'status' => 'proforma-invoice',
            )
        );
    } elseif ( 'official' === $filter ) {
        $ids = faktorak_get_order_ids_by_meta(
            array(
                array(
                    'key'   => '_faktorak_doc_type',
                    'value' => 'official',
                ),
            )
        );
    } else {
        $ids = array();
    }

    $ids = array_values( array_unique( array_map( 'absint', (array) $ids ) ) );

    $cache[ $filter ] = $ids;

    return $ids;
}

/**
 * محدودکننده کوئری برای هر گزینه فیلتر.
 *
 * برای «رسمی» و «پیش‌فاکتور» فهرست شناسه‌ها را می‌دهیم و برای «ساده» همان فهرست
 * را کنار می‌گذاریم. عمدا سمت اسناد را فهرست می‌کنیم نه سمت «بقیه»، چون اسناد
 * همیشه اقلیت کوچکی هستند و فهرستشان کوتاه می‌ماند.
 *
 * @param string $filter
 * @return array{mode:string,ids:int[]}
 */
function faktorak_get_doc_type_id_constraint( $filter ) {
    if ( 'simple' === $filter ) {
        return array(
            'mode' => 'exclude',
            'ids'  => array_values(
                array_unique(
                    array_merge(
                        faktorak_get_doc_type_order_ids( 'official' ),
                        faktorak_get_doc_type_order_ids( 'proforma' )
                    )
                )
            ),
        );
    }

    return array(
        'mode' => 'include',
        'ids'  => faktorak_get_doc_type_order_ids( $filter ),
    );
}

/**
 * کشویی فیلتر را کنار بقیه فیلترهای فهرست سفارش‌ها چاپ می‌کند.
 *
 * @param string $order_type
 * @param string $which top|bottom — فقط بالای جدول چاپ می‌شود تا تکراری نشود.
 * @return void
 */
function faktorak_render_doc_type_filter( $order_type = '', $which = 'top' ) {
    if ( 'bottom' === $which ) {
        return;
    }

    $selected = faktorak_get_active_doc_type_filter();
    ?>
    <select name="faktorak_doc_type" id="faktorak_doc_type">
        <option value=""><?php esc_html_e( 'همه انواع سند', 'faktorak' ); ?></option>
        <?php foreach ( faktorak_get_doc_type_filter_options() as $filter_key => $filter_label ) : ?>
            <option value="<?php echo esc_attr( $filter_key ); ?>"<?php selected( $selected, $filter_key ); ?>><?php echo esc_html( $filter_label ); ?></option>
        <?php endforeach; ?>
    </select>
    <?php
}

/**
 * همان فیلتر برای فهرست سفارش‌های حالت قدیمی (جدول‌های wp_posts).
 *
 * @param string $post_type
 * @return void
 */
function faktorak_render_doc_type_filter_legacy( $post_type ) {
    if ( 'shop_order' !== $post_type ) {
        return;
    }

    faktorak_render_doc_type_filter( $post_type, 'top' );
}

/**
 * اعمال فیلتر روی کوئری فهرست سفارش‌ها در حالت HPOS.
 *
 * @param array $query_args
 * @return array
 */
function faktorak_filter_orders_query_by_doc_type( $query_args ) {
    $filter = faktorak_get_requested_doc_type_filter();
    if ( '' === $filter ) {
        return $query_args;
    }

    $constraint = faktorak_get_doc_type_id_constraint( $filter );

    if ( 'exclude' === $constraint['mode'] ) {
        $existing = isset( $query_args['post__not_in'] ) ? (array) $query_args['post__not_in'] : array();
        $query_args['post__not_in'] = array_values( array_unique( array_merge( $existing, $constraint['ids'] ) ) );

        return $query_args;
    }

    // آرایه خالی در post__in نادیده گرفته می‌شود و همه سفارش‌ها را نشان می‌دهد؛
    // با شناسه ۰ نتیجه عمدا خالی می‌ماند.
    $ids = empty( $constraint['ids'] ) ? array( 0 ) : $constraint['ids'];

    if ( isset( $query_args['post__in'] ) && ! empty( $query_args['post__in'] ) ) {
        $ids = array_intersect( (array) $query_args['post__in'], $ids );
        $ids = empty( $ids ) ? array( 0 ) : array_values( $ids );
    }

    $query_args['post__in'] = $ids;

    return $query_args;
}

/**
 * اعمال فیلتر روی کوئری فهرست سفارش‌ها در حالت قدیمی.
 *
 * @param WP_Query $query
 * @return void
 */
function faktorak_filter_legacy_orders_query_by_doc_type( $query ) {
    if ( ! is_admin() || ! $query->is_main_query() ) {
        return;
    }

    if ( 'shop_order' !== $query->get( 'post_type' ) ) {
        return;
    }

    $filter = faktorak_get_requested_doc_type_filter();
    if ( '' === $filter ) {
        return;
    }

    $constraint = faktorak_get_doc_type_id_constraint( $filter );

    if ( 'exclude' === $constraint['mode'] ) {
        $existing = (array) $query->get( 'post__not_in' );
        $query->set( 'post__not_in', array_values( array_unique( array_merge( $existing, $constraint['ids'] ) ) ) );

        return;
    }

    $ids = empty( $constraint['ids'] ) ? array( 0 ) : $constraint['ids'];

    $existing_in = (array) $query->get( 'post__in' );
    if ( ! empty( $existing_in ) ) {
        $ids = array_intersect( $existing_in, $ids );
        $ids = empty( $ids ) ? array( 0 ) : array_values( $ids );
    }

    $query->set( 'post__in', $ids );
}

function faktorak_register_orders_bulk_print_actions( $actions ) {
    if ( ! is_array( $actions ) ) {
        $actions = array();
    }
    $actions['faktorak_bulk_print_invoices'] = 'چاپ گروهی فاکتور';
    $actions['faktorak_bulk_print_labels']   = 'چاپ گروهی برچسب';
    $actions['faktorak_bulk_print_thermal']  = 'چاپ گروهی حرارتی';
    return $actions;
}

function faktorak_handle_orders_bulk_print_action( $redirect_to, $doaction, $order_ids ) {
    if ( ! in_array( $doaction, array( 'faktorak_bulk_print_invoices', 'faktorak_bulk_print_labels', 'faktorak_bulk_print_thermal' ), true ) ) {
        return $redirect_to;
    }

    if ( ! faktorak_can_manage_manual_invoices() ) {
        return $redirect_to;
    }

    $order_ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $order_ids ) ) ) );
    if ( empty( $order_ids ) ) {
        return $redirect_to;
    }

    $print_type = 'invoice';
    if ( 'faktorak_bulk_print_labels' === $doaction ) {
        $print_type = 'label';
    } elseif ( 'faktorak_bulk_print_thermal' === $doaction ) {
        $print_type = 'thermal';
    }
    $token      = wp_generate_password( 20, false, false );
    $key        = 'faktorak_bulk_print_orders_' . $token;
    $payload    = array(
        'user_id'    => get_current_user_id(),
        'order_ids'  => $order_ids,
        'print_type' => $print_type,
    );

    // نیم ساعت: چاپ چند ده سند و بازکردن پنجره چاپ گاهی طول می‌کشد.
    set_transient( $key, $payload, 30 * MINUTE_IN_SECONDS );

    // از پارامتر اختصاصی faktorak_do به‌جای action استفاده می‌کنیم، چون هسته وردپرس/ووکامرس
    // هنگام redirect پس از bulk action پارامتر action را از URL حذف می‌کند و صفحه سفید می‌شود.
    // نکته: این URL برای ریدایرکت واقعی (هدر HTTP) است، پس nonce را مستقیم با add_query_arg
    // اضافه می‌کنیم؛ استفاده از wp_nonce_url اینجا «&amp;» تولید می‌کند و درخواست را خراب می‌کند.
    return add_query_arg(
        array(
            'faktorak_do'    => 'bulk_print_orders',
            'token'          => $token,
            'faktorak_nonce' => wp_create_nonce( 'faktorak_bulk_print_orders' ),
        ),
        admin_url( 'admin-post.php' )
    );
}

/**
 * هندلر چاپ گروهی سفارشات را روی admin_init سوار می‌کنیم تا به پارامتر رزروشده action وابسته نباشد.
 */
function faktorak_maybe_handle_bulk_print_orders() {
    $do = isset( $_GET['faktorak_do'] ) ? sanitize_key( wp_unslash( $_GET['faktorak_do'] ) ) : '';
    if ( 'bulk_print_orders' !== $do ) {
        return;
    }

    $nonce = isset( $_GET['faktorak_nonce'] ) ? sanitize_text_field( wp_unslash( $_GET['faktorak_nonce'] ) ) : '';
    if ( ! wp_verify_nonce( $nonce, 'faktorak_bulk_print_orders' ) ) {
        return;
    }

    faktorak_handle_bulk_print_orders();
}

function faktorak_handle_bulk_print_orders() {
    if ( ! faktorak_can_manage_manual_invoices() ) {
        wp_die( esc_html__( 'دسترسی غیرمجاز.', 'faktorak' ) );
    }

    $token = isset( $_GET['token'] ) ? sanitize_text_field( wp_unslash( $_GET['token'] ) ) : '';
    if ( '' === $token ) {
        wp_die( esc_html__( 'درخواست چاپ نامعتبر است.', 'faktorak' ) );
    }

    $key = 'faktorak_bulk_print_orders_' . $token;

    // توکن عمداً پاک نمی‌شود تا صفحه چاپ قابل رفرش باشد. پیش از این با اولین بار
    // خوانده‌شدن حذف می‌شد و یک رفرش ساده پیام «اطلاعات چاپ منقضی شده» می‌داد.
    // امنیت اینجا به یک‌بارمصرف بودن توکن وابسته نیست: دسترسی مدیریت سفارش‌ها،
    // nonce، و تطبیق user_id در چند خط بعد هر سه بررسی می‌شوند. توکن خودش هم با
    // انقضای ترنزینت از بین می‌رود.
    $payload = get_transient( $key );

    if ( ! is_array( $payload ) || empty( $payload['order_ids'] ) ) {
        wp_die( esc_html__( 'اطلاعات چاپ منقضی شده یا معتبر نیست.', 'faktorak' ) );
    }

    $user_id = isset( $payload['user_id'] ) ? absint( $payload['user_id'] ) : 0;
    if ( $user_id !== get_current_user_id() ) {
        wp_die( esc_html__( 'دسترسی غیرمجاز.', 'faktorak' ) );
    }

    $order_ids  = array_values( array_unique( array_filter( array_map( 'absint', (array) $payload['order_ids'] ) ) ) );
    $print_type = isset( $payload['print_type'] ) ? sanitize_key( $payload['print_type'] ) : 'invoice';
    if ( ! in_array( $print_type, array( 'invoice', 'label', 'thermal' ), true ) ) {
        $print_type = 'invoice';
    }

    faktorak_render_bulk_print_page( $order_ids, $print_type, false );
}

function faktorak_enqueue_admin_styles($hook) {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen detection to decide asset enqueue; no state change.
    $is_faktorak_screen = ( $hook === 'toplevel_page_shipping-invoice-settings' )
        || ( isset( $_GET['page'] ) && sanitize_key( wp_unslash( $_GET['page'] ) ) === 'shipping-invoice-settings' );

    if ( $is_faktorak_screen ) {
        wp_enqueue_script( 'jquery' );
        wp_enqueue_script( 'jquery-ui-core' );
        wp_enqueue_script( 'jquery-ui-datepicker' );
        // اسکریپت تب «خروجی‌ها» (خروجی سفارشات + کاربران)
        wp_enqueue_script(
            'faktorak-export-admin',
            plugin_dir_url( __FILE__ ) . '../assets/js/order-export-admin.js',
            array( 'jquery' ),
            faktorak_asset_ver( 'js/order-export-admin.js' ),
            true
        );
        wp_localize_script(
            'faktorak-export-admin',
            'faktorakExportAdmin',
            array( 'ajaxUrl' => admin_url( 'admin-ajax.php' ) )
        );
    }
    $is_settings_page = ( 'toplevel_page_shipping-invoice-settings' === $hook );
    $is_manual_page   = ( false !== strpos( (string) $hook, 'faktorak-manual-invoices' ) );
    $screen           = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
    $is_order_screen  = ( $screen && in_array( $screen->id, array( 'shop_order', 'woocommerce_page_wc-orders' ), true ) );
    // صفحه فهرست سفارش‌ها: در حالت HPOS شناسه woocommerce_page_wc-orders است و در
    // حالت قدیمی edit-shop_order؛ شناسه shop_order مربوط به صفحه ویرایش تک سفارش است.
    $is_orders_list   = ( $screen && in_array( $screen->id, array( 'edit-shop_order', 'woocommerce_page_wc-orders' ), true ) );
    $manual_css_file  = plugin_dir_path( __FILE__ ) . '../assets/css/manual-invoice-admin.css';
    $admin_css_file   = plugin_dir_path( __FILE__ ) . '../assets/css/admin-ui.css';
    $manual_js_file   = plugin_dir_path( __FILE__ ) . '../assets/js/manual-invoice-admin.js';
    $settings_js_file = plugin_dir_path( __FILE__ ) . '../assets/js/admin-settings.js';
    $manual_css_ver   = file_exists( $manual_css_file ) ? (string) filemtime( $manual_css_file ) : ( defined( 'FAKTORAK_VERSION' ) ? FAKTORAK_VERSION : '1.0.0' );
    $admin_css_ver    = file_exists( $admin_css_file ) ? (string) filemtime( $admin_css_file ) : ( defined( 'FAKTORAK_VERSION' ) ? FAKTORAK_VERSION : '1.0.0' );
    $manual_js_ver    = file_exists( $manual_js_file ) ? (string) filemtime( $manual_js_file ) : ( defined( 'FAKTORAK_VERSION' ) ? FAKTORAK_VERSION : '1.0.0' );
    $settings_js_ver  = file_exists( $settings_js_file ) ? (string) filemtime( $settings_js_file ) : ( defined( 'FAKTORAK_VERSION' ) ? FAKTORAK_VERSION : '1.0.0' );

    if ( $is_settings_page || $is_manual_page ) {
        faktorak_enqueue_custom_fonts_style();
        wp_enqueue_media();
        wp_enqueue_script(
            'faktorak-admin-settings',
            plugin_dir_url( __FILE__ ) . '../assets/js/admin-settings.js',
            array( 'jquery' ),
            $settings_js_ver,
            true
        );
    }

    if ( $is_manual_page ) {
        faktorak_enqueue_custom_fonts_style();
        wp_enqueue_style(
            'faktorak-manual-invoice-admin',
            plugin_dir_url( __FILE__ ) . '../assets/css/manual-invoice-admin.css',
            array( 'faktorak-custom-fonts' ),
            $manual_css_ver
        );
        wp_enqueue_script(
            'faktorak-manual-invoice-admin',
            plugin_dir_url( __FILE__ ) . '../assets/js/manual-invoice-admin.js',
            array( 'jquery' ),
            $manual_js_ver,
            true
        );
        wp_localize_script(
            'faktorak-manual-invoice-admin',
            'faktorakManualInvoice',
            array(
                'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
                'productNonce'   => wp_create_nonce( 'faktorak_manual_invoice_search' ),
                'customerNonce'  => wp_create_nonce( 'faktorak_manual_customer_search' ),
                'searchMinChars' => 2,
            )
        );
    }

    if ( $is_settings_page || $is_manual_page || $is_order_screen ) {
        faktorak_enqueue_custom_fonts_style();
        wp_enqueue_style(
            'faktorak-admin-ui',
            plugin_dir_url( __FILE__ ) . '../assets/css/admin-ui.css',
            array( 'faktorak-custom-fonts' ),
            $admin_css_ver
        );
    }

    // آکاردئون بخش‌های تنظیمات. برای حذف: همین بلوک و دو فایل settings-accordion.* را پاک کنید.
    if ( $is_settings_page ) {
        wp_enqueue_style(
            'faktorak-settings-accordion',
            plugin_dir_url( __FILE__ ) . '../assets/css/settings-accordion.css',
            array( 'faktorak-admin-ui' ),
            faktorak_asset_ver( 'css/settings-accordion.css' )
        );
        wp_enqueue_script(
            'faktorak-settings-accordion',
            plugin_dir_url( __FILE__ ) . '../assets/js/settings-accordion.js',
            array(),
            faktorak_asset_ver( 'js/settings-accordion.js' ),
            true
        );
    }

    if ( $is_orders_list ) {
        wp_enqueue_script(
            'faktorak-orders-bulk-print',
            plugin_dir_url( __FILE__ ) . '../assets/js/orders-bulk-print.js',
            array(),
            faktorak_asset_ver( 'js/orders-bulk-print.js' ),
            true
        );
    }

    if ( $is_order_screen ) {
        wp_enqueue_script(
            'faktorak-qrcodejs',
            plugin_dir_url( __FILE__ ) . '../assets/vendor/qrcodejs/qrcode.min.js',
            array(),
            '1.0.0',
            true
        );
        wp_enqueue_script(
            'faktorak-qr-render',
            plugin_dir_url( __FILE__ ) . '../assets/js/qr-render.js',
            array( 'faktorak-qrcodejs' ),
            faktorak_asset_ver( 'js/qr-render.js' ),
            true
        );
    }
}


/*----------------------------
  PUBLIC FUNCTIONS
----------------------------*/

/**
 * اسکریپت مشترک چاپ: دکمه‌های [data-faktorak-print] و چاپ خودکار body[data-faktorak-auto-print].
 */
/**
 * گزینه‌های کاغذ رسید حرارتی. کلید = مقدار ذخیره‌شده در تنظیمات.
 *
 * width: عرض رسید (mm). null یعنی استایل پیش‌فرض افزونه بدون تغییر.
 * page:  ابعاد صفحه چاپ [عرض، ارتفاع] به mm؛ null یعنی رول پیوسته.
 * p:     اندازه‌ها و فاصله‌ها؛ برای هر کاغذ جدا چیده شده تا مرتب و خوانا بماند.
 *        font/table/shop/meta/seller/final: اندازه متن (px)، lh: ارتفاع خط،
 *        pad: حاشیه رسید، cell: فاصله داخلی سلول‌ها، gap: فاصله بین بخش‌ها (px)،
 *        cols: درصد ستون‌های جدول اقلام [عنوان، تعداد، مبلغ واحد، مبلغ کل].
 *
 * @return array
 */
function faktorak_get_thermal_paper_options() {
    return array(
        'roll80'     => array( 'label' => 'رول ۸۰ میلی‌متری (پیش‌فرض)', 'width' => null, 'page' => null, 'p' => null ),
        'roll58'     => array(
            'label' => 'رول ۵۸ میلی‌متری', 'width' => 50, 'page' => null,
            'p'     => array( 'font' => 9, 'lh' => 1.5, 'table' => 8.5, 'shop' => 12.5, 'meta' => 9, 'seller' => 8.5, 'final' => 10, 'pad' => '1.5mm 1.5mm', 'cell' => '2px 2px', 'gap' => 5, 'cols' => array( 30, 14, 28, 28 ) ),
        ),
        'label90x60' => array(
            'label' => 'برچسب ۹×۶ سانت (افقی)', 'width' => 86, 'page' => array( 90, 60 ),
            'p'     => array( 'font' => 9, 'lh' => 1.25, 'table' => 8.5, 'shop' => 11.5, 'meta' => 9, 'seller' => 8, 'final' => 10, 'pad' => '1mm 1.5mm', 'cell' => '1px 3px', 'gap' => 2, 'cols' => array( 38, 12, 25, 25 ) ),
        ),
        'label60x90' => array(
            'label' => 'برچسب ۶×۹ سانت (عمودی)', 'width' => 56, 'page' => array( 60, 90 ),
            'p'     => array( 'font' => 9, 'lh' => 1.4, 'table' => 8.5, 'shop' => 12, 'meta' => 9, 'seller' => 8, 'final' => 10, 'pad' => '1.5mm 1.5mm', 'cell' => '2px 2px', 'gap' => 4, 'cols' => array( 31, 14, 27.5, 27.5 ) ),
        ),
    );
}

/**
 * CSS یک کاغذ حرارتی غیرپیش‌فرض. همه انتخابگرها با .fak-thermal-receipt شروع می‌شوند
 * و بعد از CSS اصلی قالب می‌آیند، پس بدون !important هم جای قانون‌های قبلی را می‌گیرند.
 *
 * @param array $opt یکی از گزینه‌های faktorak_get_thermal_paper_options().
 * @return string
 */
function faktorak_build_thermal_paper_css( $opt ) {
    $p = $opt['p'];
    $w = (int) $opt['width'];
    $g = (int) $p['gap'];
    $r = '.fak-thermal-receipt';

    $css  = $r . '{width:' . $w . 'mm;max-width:' . $w . 'mm;padding:' . $p['pad'] . ';font-size:calc(' . $p['font'] . 'px * var(--fak-fs, 1));line-height:' . $p['lh'] . ';}';
    $css .= $r . ' .fak-thermal-header{padding-bottom:' . $g . 'px;margin-bottom:' . $g . 'px;}';
    $css .= $r . ' .fak-thermal-shop{font-size:calc(' . $p['shop'] . 'px * var(--fak-fs, 1));line-height:1.3;margin-bottom:1px;}';
    $css .= $r . ' .fak-thermal-meta{font-size:calc(' . $p['meta'] . 'px * var(--fak-fs, 1));}';
    $css .= $r . ' .fak-thermal-seller{font-size:calc(' . $p['seller'] . 'px * var(--fak-fs, 1));margin-top:1px;}';
    $css .= $r . ' .fak-thermal-buyer{font-size:calc(' . $p['font'] . 'px * var(--fak-fs, 1));padding:' . $p['cell'] . ';margin-bottom:' . $g . 'px;}';
    $css .= $r . ' .fak-thermal-items,' . $r . ' .fak-thermal-summary{margin-bottom:' . $g . 'px;}';
    $css .= $r . ' .fak-thermal-items th,' . $r . ' .fak-thermal-items td,' . $r . ' .fak-thermal-summary th,' . $r . ' .fak-thermal-summary td{font-size:calc(' . $p['table'] . 'px * var(--fak-fs, 1));padding:' . $p['cell'] . ';line-height:' . $p['lh'] . ';}';
    $css .= $r . ' .fak-thermal-summary .final-row th,' . $r . ' .fak-thermal-summary .final-row td{font-size:calc(' . $p['final'] . 'px * var(--fak-fs, 1));}';
    $css .= $r . ' .fak-thermal-summary .shipping-cell .method{font-size:calc(' . $p['table'] . 'px * var(--fak-fs, 1));}';
    $css .= $r . ' .fak-item-sku{font-size:calc(' . $p['table'] . 'px * var(--fak-fs, 1));}';
    $css .= $r . ' .fak-thermal-note,' . $r . ' .fak-thermal-footer{font-size:calc(' . $p['seller'] . 'px * var(--fak-fs, 1));margin-top:' . $g . 'px;}';
    $css .= $r . ' .fak-thermal-items .col-name{width:' . $p['cols'][0] . '%;}';
    $css .= $r . ' .fak-thermal-items .col-qty{width:' . $p['cols'][1] . '%;}';
    $css .= $r . ' .fak-thermal-items .col-price,' . $r . ' .fak-thermal-items .col-total{width:' . $p['cols'][2] . '%;}';

    if ( ! $opt['page'] ) {
        // رول پیوسته: ارتفاع خودکار است و نیازی به تنظیم صفحه نیست.
        return $css;
    }

    // نوار «ادامه» و شماره برگه، وقتی رسید بلند بین چند برچسب تقسیم می‌شود (print-fit.js).
    $css .= $r . ' .fak-thermal-cont{font-size:calc(' . $p['font'] . 'px * var(--fak-fs, 1));font-weight:700;text-align:center;border-bottom:1px dashed #000;padding-bottom:' . $g . 'px;margin-bottom:' . $g . 'px;}';
    $css .= $r . ' .fak-thermal-cont-meta{font-size:calc(' . $p['meta'] . 'px * var(--fak-fs, 1));font-weight:500;}';
    $css .= $r . ' .fak-thermal-pageno{font-size:calc(' . $p['seller'] . 'px * var(--fak-fs, 1));text-align:center;margin-top:' . $g . 'px;}';

    list( $pw, $ph ) = $opt['page'];
    // هر رسید روی یک برگه جدا؛ در چاپ گروهی هم برگه‌ها پشت سر هم می‌آیند.
    return $css . '@media print{'
        . '@page{size:' . $pw . 'mm ' . $ph . 'mm;margin:0;}'
        . 'html,body{margin:0;padding:0;}'
        . $r . '{margin:0 auto;border:0;break-before:page;page-break-before:always;break-inside:avoid;}'
        . '}';
}

/**
 * اگر کاغذ حرارتی غیرپیش‌فرض انتخاب شده باشد، CSS و اسکریپت تطبیق ارتفاع را اضافه می‌کند.
 * باید بعد از enqueue استایل رسید حرارتی صدا زده شود.
 */
function faktorak_add_thermal_paper_assets() {
    $options = faktorak_get_thermal_paper_options();
    $choice  = Faktorak_Shipping_Invoice_Settings::instance()->get_setting( 'thermal_paper' );

    if ( ! isset( $options[ $choice ] ) || null === $options[ $choice ]['width'] ) {
        return;
    }
    $opt = $options[ $choice ];

    wp_add_inline_style( 'faktorak-invoice-thermal', faktorak_build_thermal_paper_css( $opt ) );

    if ( $opt['page'] ) {
        wp_register_script(
            'faktorak-print-fit',
            faktorak_get_assets_url() . 'js/print-fit.js',
            array(),
            faktorak_asset_ver( 'js/print-fit.js' ),
            true
        );
        wp_add_inline_script(
            'faktorak-print-fit',
            'window.faktorakPrintFit = ' . wp_json_encode(
                array(
                    'selector' => '.fak-thermal-receipt',
                    'widthMm'  => $opt['width'],
                    'heightMm' => $opt['page'][1],
                    'strings'  => array(
                        'cont' => 'ادامه رسید',
                        'page' => 'برگه %1 از %2',
                    ),
                )
            ) . ';',
            'before'
        );
        wp_enqueue_script( 'faktorak-print-fit' );
    }
}

function faktorak_enqueue_print_script() {
    if ( ! wp_script_is( 'faktorak-print', 'registered' ) ) {
        wp_register_script(
            'faktorak-print',
            faktorak_get_assets_url() . 'js/faktorak-print.js',
            array(),
            faktorak_asset_ver( 'js/faktorak-print.js' ),
            true
        );
    }
    wp_enqueue_script( 'faktorak-print' );
}

/**
 * استایل مشترک کاغذ برای سه قالب فاکتور: در چاپ، اندازه‌ها نسبت به عرض کاغذی که
 * کاربر در پنجره چاپ انتخاب می‌کند مقیاس می‌گیرند (A4، A5، …). عمداً هیچ @page
 * تعریف نمی‌شود تا انتخاب کاغذ و حاشیه در پنجره چاپ آزاد بماند.
 */
function faktorak_enqueue_invoice_paper_style() {
    if ( ! wp_style_is( 'faktorak-invoice-paper', 'registered' ) ) {
        wp_register_style(
            'faktorak-invoice-paper',
            faktorak_get_assets_url() . 'css/invoice-paper.css',
            array( 'faktorak-custom-fonts' ),
            faktorak_asset_ver( 'css/invoice-paper.css' )
        );
    }
    wp_enqueue_style( 'faktorak-invoice-paper' );
}

/**
 * اندازه‌های متن چاپ (ضریب روی همهٔ اندازه‌های قالب‌های خود فاکتورک).
 *
 * @return array<string,array{0:string,1:float}> کلید => [برچسب، ضریب]
 */
function faktorak_get_print_text_sizes() {
    return array(
        'normal' => array( 'معمولی', 1.0 ),
        'large'  => array( 'درشت', 1.15 ),
        'xlarge' => array( 'خیلی درشت', 1.3 ),
    );
}

/**
 * CSS اندازهٔ متن و «چاپ پررنگ» برای قالب‌های خود فاکتورک.
 * وقتی هر دو روی حالت پیش‌فرض باشند خالی برمی‌گردد و چاپ دقیقاً مثل قبل است.
 *
 * @return string
 */
function faktorak_build_print_text_css() {
    $settings = Faktorak_Shipping_Invoice_Settings::instance();
    $sizes    = faktorak_get_print_text_sizes();
    $size     = (string) $settings->get_setting( 'print_text_size' );
    $scale    = isset( $sizes[ $size ] ) ? (float) $sizes[ $size ][1] : 1.0;
    $vars     = array();
    $bold     = 'yes' === $settings->get_setting( 'print_bold' );

    if ( abs( $scale - 1 ) > 0.001 ) {
        $vars[] = '--fak-fs:' . rtrim( rtrim( number_format( $scale, 2, '.', '' ), '0' ), '.' );
    }
    if ( empty( $vars ) && ! $bold ) {
        return '';
    }
    $css = empty( $vars ) ? '' : 'body{' . implode( ';', $vars ) . ';}';
    if ( $bold ) {
        // متن‌های خاکستری و کم‌رنگ مشکی می‌شوند و وزن متن بالا می‌رود تا روی پرینتر حرارتی و کپی‌دار خوانا بماند.
        // متغیرهای رنگ روی خود قالب‌ها تعریف شده‌اند، پس باید همان‌جا بازنویسی شوند.
        $css .= 'body,body .faktorak-invoice,body .fak-official-sheet{--fak-soft-ink:#000;--fak-muted:#000;--fak-text:#000;--fak-border:#444;--official-muted:#000;--official-text:#000;}';
        $css .= 'body{font-weight:600;}body th,body strong,body b{font-weight:800;}';
    }
    return (string) apply_filters( 'faktorak_print_text_css', $css );
}

function faktorak_enqueue_print_assets( $context ) {
    $assets_url = faktorak_get_assets_url();
    faktorak_enqueue_custom_fonts_style();
    faktorak_enqueue_print_script();

    // قالب‌های پرو اندازه و پررنگی را خودشان مدیریت می‌کنند (context با پیشوند fpro-).
    $text_css = 0 === strpos( (string) $context, 'fpro-' ) ? '' : faktorak_build_print_text_css();
    if ( '' !== $text_css ) {
        wp_add_inline_style( 'faktorak-custom-fonts', $text_css );
    }

    if ( in_array( $context, array( 'invoice-classic', 'invoice-modern', 'invoice-official' ), true ) ) {
        faktorak_enqueue_invoice_paper_style();
    }

    if ( 'item-list' === $context ) {
        wp_enqueue_style(
            'faktorak-item-list',
            $assets_url . 'css/item-list.css',
            array( 'faktorak-custom-fonts' ),
            faktorak_asset_ver( 'css/item-list.css' )
        );
        return;
    }

    if ( 'invoice-thermal' === $context ) {
        wp_enqueue_style(
            'faktorak-invoice-thermal',
            $assets_url . 'css/invoice-template-thermal.css',
            array( 'faktorak-custom-fonts' ),
            faktorak_asset_ver( 'css/invoice-template-thermal.css' )
        );
        faktorak_add_thermal_paper_assets();
        return;
    }

    if ( 'invoice-official' === $context ) {
        wp_enqueue_style(
            'faktorak-invoice-official',
            $assets_url . 'css/invoice-template-official.css',
            array( 'faktorak-custom-fonts' ),
            faktorak_asset_ver( 'css/invoice-template-official.css' )
        );
        return;
    }

    if ( 'shipping-label' === $context ) {
        wp_enqueue_style(
            'faktorak-shipping-label',
            $assets_url . 'css/shipping-label.css',
            array( 'faktorak-custom-fonts' ),
            faktorak_asset_ver( 'css/shipping-label.css' )
        );
        wp_enqueue_script(
            'faktorak-qrcodejs',
            $assets_url . 'vendor/qrcodejs/qrcode.min.js',
            array(),
            '1.0.0',
            true
        );
        wp_enqueue_script(
            'faktorak-qr-render',
            $assets_url . 'js/qr-render.js',
            array( 'faktorak-qrcodejs' ),
            faktorak_asset_ver( 'js/qr-render.js' ),
            true
        );
        return;
    }

    if ( 'invoice-modern' === $context ) {
        wp_enqueue_style(
            'faktorak-invoice-modern',
            $assets_url . 'css/invoice-template-modern.css',
            array( 'faktorak-custom-fonts' ),
            faktorak_asset_ver( 'css/invoice-template-modern.css' )
        );
        wp_enqueue_script(
            'faktorak-qrcodejs',
            $assets_url . 'vendor/qrcodejs/qrcode.min.js',
            array(),
            '1.0.0',
            true
        );
        wp_enqueue_script(
            'faktorak-qr-render',
            $assets_url . 'js/qr-render.js',
            array( 'faktorak-qrcodejs' ),
            faktorak_asset_ver( 'js/qr-render.js' ),
            true
        );
        return;
    }

    wp_enqueue_style(
        'faktorak-invoice-classic',
        $assets_url . 'css/invoice-template.css',
        array( 'faktorak-custom-fonts' ),
        faktorak_asset_ver( 'css/invoice-template.css' )
    );
}

/**
 * لینک فاکتور برای مشتری صاحب سفارش (با توکن امنیتی).
 *
 * @param WC_Order $order
 * @return string
 */
function faktorak_get_customer_invoice_url( $order ) {
    $order_id = $order->get_id();

    // ✅ توکن امنیتی لینک فاکتور
    $token = wp_create_nonce('faktorak_inv_' . $order_id);

    return add_query_arg(
        array(
            'invoice'         => 'true',
            'order_id'        => $order_id,
            'context'         => 'user',
            'referrer'        => urlencode(wc_get_account_endpoint_url('orders')),
            'faktorak_token'  => $token,
        ),
        home_url()
    );
}

function faktorak_shipping_invoice_add_user_buttons_frontend($order) {
    if (!$order || !is_a($order, 'WC_Order')) return;

    $invoice_url = faktorak_get_customer_invoice_url($order);
    ?>
    <div class="shipping-invoice-buttons faktorak-scope faktorak-user-invoice-buttons">
        <a href="<?php echo esc_url($invoice_url); ?>" target="_blank" class="button faktorak-btn">مشاهده فاکتور</a>
    </div>
    <?php
}

/**
 * دکمه «فاکتور» را کنار هر سفارش در لیست «سفارش‌های من» اضافه می‌کند.
 * همان سوییچ «دکمه در حساب کاربری مشتری» را دارد.
 *
 * @param array    $actions دکمه‌های موجود همان سطر.
 * @param WC_Order $order
 * @return array
 */
function faktorak_add_my_orders_invoice_action( $actions, $order ) {
    if ( ! is_a( $order, 'WC_Order' ) ) {
        return $actions;
    }

    $actions['faktorak_invoice'] = array(
        'url'  => faktorak_get_customer_invoice_url( $order ),
        'name' => __( 'فاکتور', 'faktorak' ),
    );

    return $actions;
}

function faktorak_shipping_invoice_display_content() {
    if ( isset( $_GET['item_list'], $_GET['order_id'] ) && 'true' === sanitize_text_field( wp_unslash( $_GET['item_list'] ) ) ) {
        $order_id = absint( wp_unslash( $_GET['order_id'] ) );
        if ( ! faktorak_item_list_is_enabled() ) {
            wp_die( esc_html__( 'لیست اقلام سفارش غیرفعال است.', 'faktorak' ), '', array( 'response' => 404 ) );
        }
        if ( ! faktorak_current_user_can_view_print_document( $order_id, 'faktorak_items_' ) ) {
            wp_die( esc_html__( 'دسترسی غیرمجاز به لیست اقلام.', 'faktorak' ), '', array( 'response' => 403 ) );
        }

        faktorak_enqueue_print_assets( 'item-list' );
        include_once plugin_dir_path( __FILE__ ) . '../templates/item-list.php';
        exit;
    }

    if (isset($_GET['shipping_label']) && $_GET['shipping_label'] === 'true' && isset($_GET['order_id'])) {
        // ✅ کنترل دسترسی: مدیر فروشگاه یا توکن معتبر (جلوگیری از نشت اطلاعات مشتری)
        $order_id = absint( wp_unslash( $_GET['order_id'] ) );
        if ( ! faktorak_current_user_can_view_print_document( $order_id, 'faktorak_lbl_' ) ) {
            wp_die( esc_html__( 'دسترسی غیرمجاز به برچسب پستی.', 'faktorak' ), '', array( 'response' => 403 ) );
        }

        $order  = wc_get_order( $order_id );
        $config = faktorak_get_print_document_config( 'label', $order, array( 'context' => 'single' ) );
        if ( empty( $config ) ) {
            wp_die( esc_html__( 'قالب چاپ معتبر پیدا نشد.', 'faktorak' ) );
        }
        faktorak_enqueue_print_assets( $config['asset_context'] );
        do_action( 'faktorak_enqueue_print_document_assets', $config, array( 'context' => 'single' ) );
        include $config['template_path'];
        exit;
    }
    if (isset($_GET['invoice']) && $_GET['invoice'] === 'true' && isset($_GET['order_id'])) {

        // ✅ کنترل دسترسی: قابلیت واقعی کاربر ملاک است، نه پارامتر context (قابل جعل در URL)
        $order_id = absint( wp_unslash( $_GET['order_id'] ) );
        if ( ! faktorak_current_user_can_view_print_document( $order_id, 'faktorak_inv_' ) ) {
            wp_die( esc_html__( 'دسترسی غیرمجاز به فاکتور.', 'faktorak' ), '', array( 'response' => 403 ) );
        }

        // ✅ رسید حرارتی (۸۰/۵۸ میلی‌متر) با پارامتر print_size=thermal
        $print_size = isset($_GET['print_size']) ? sanitize_key( wp_unslash( $_GET['print_size'] ) ) : '';
        if ( 'thermal' === $print_size ) {
            $order  = wc_get_order( $order_id );
            $config = faktorak_get_print_document_config( 'thermal', $order, array( 'context' => 'single' ) );
            if ( empty( $config ) ) {
                wp_die( esc_html__( 'قالب چاپ معتبر پیدا نشد.', 'faktorak' ) );
            }
            faktorak_enqueue_print_assets( $config['asset_context'] );
            do_action( 'faktorak_enqueue_print_document_assets', $config, array( 'context' => 'single' ) );
            include $config['template_path'];
            exit;
        }

        $order              = wc_get_order( $order_id );
        $requested_template = isset( $_GET['print_template'] ) ? sanitize_key( wp_unslash( $_GET['print_template'] ) ) : '';
        $can_force          = current_user_can( 'manage_woocommerce' ) || current_user_can( 'edit_shop_orders' );
        $force_official     = 'official' === $requested_template && $can_force;

        // دو دکمه «مشاهده فاکتور» و «فاکتور رسمی» باید دو سند جدا بدهند. پس اگر
        // قالب عادی به‌صراحت درخواست شده، حتی برای سندی که doc_type=official است
        // هم قالب عادی رندر می‌شود؛ وگرنه نوع سند خودِ سفارش تعیین‌کننده است.
        $force_regular = in_array( $requested_template, array( 'classic', 'modern', 'regular' ), true );

        // قالب رسمی فقط وقتی استفاده می‌شود که سوییچ «فاکتور رسمی» روشن باشد؛
        // اگر خاموش شد، اسناد قبلی هم با قالب عادی چاپ می‌شوند.
        $official_enabled = 'yes' === Faktorak_Shipping_Invoice_Settings::instance()->get_setting( 'enable_official_invoice' );
        $is_official_doc  = $order && 'official' === $order->get_meta( '_faktorak_doc_type' );
        if ( $order && $official_enabled && ! $force_regular && ( $force_official || $is_official_doc ) ) {
            $config = faktorak_get_print_document_config( 'official', $order, array( 'context' => 'single', 'requested_template' => $requested_template ) );
            if ( empty( $config ) ) {
                wp_die( esc_html__( 'قالب چاپ معتبر پیدا نشد.', 'faktorak' ) );
            }
            faktorak_enqueue_print_assets( $config['asset_context'] );
            do_action( 'faktorak_enqueue_print_document_assets', $config, array( 'context' => 'single' ) );
            // چاپ واقعی فاکتور رسمی (نه پیش‌نمایش): اگر شماره‌گذاری فعال باشد همین‌جا شماره می‌گیرد.
            do_action( 'faktorak_official_invoice_issued', $order );
            include $config['template_path'];
            exit;
        }

        $config = faktorak_get_print_document_config( 'invoice', $order, array( 'context' => 'single', 'requested_template' => $requested_template ) );
        if ( empty( $config ) ) {
            wp_die( esc_html__( 'قالب چاپ معتبر پیدا نشد.', 'faktorak' ) );
        }
        faktorak_enqueue_print_assets( $config['asset_context'] );
        do_action( 'faktorak_enqueue_print_document_assets', $config, array( 'context' => 'single' ) );
        include $config['template_path'];
        exit;
    }
}

function faktorak_shipping_invoice_rewrite_rules() {
    add_rewrite_rule('^shipping-label/?$', 'index.php?shipping_label=true', 'top');
    add_rewrite_rule('^invoice/?$', 'index.php?invoice=true', 'top');
    add_rewrite_rule('^item-list/?$', 'index.php?item_list=true', 'top');
}

function faktorak_shipping_invoice_query_vars($vars) {
    $vars[] = 'shipping_label';
    $vars[] = 'invoice';
    $vars[] = 'item_list';
    $vars[] = 'order_id';
    return $vars;
}

function faktorak_enqueue_frontend_styles() {
    faktorak_enqueue_custom_fonts_style();
    wp_enqueue_style(
        'faktorak-frontend-ui',
        plugin_dir_url( __FILE__ ) . '../assets/css/frontend-ui.css',
        array( 'faktorak-custom-fonts' ),
        faktorak_asset_ver( 'css/frontend-ui.css' )
    );
}


/*----------------------------
  SHORTCODE FUNCTIONS
----------------------------*/

function faktorak_invoice_button_shortcode($atts) {
    $atts = shortcode_atts(
        array(
            'order_id' => 0,
            'text'     => __('مشاهده فاکتور', 'faktorak'),
            'class'    => 'button faktorak-invoice-btn faktorak-btn',
            'icon'     => ''
        ),
        $atts,
        'faktorak_invoice_button'
    );

    $order_id = absint($atts['order_id']);
    if (!$order_id) {
        if (is_wc_endpoint_url('view-order')) {
            $order_id = absint(get_query_var('view-order'));
        } elseif (is_wc_endpoint_url('order-received')) {
            $order_id = absint(get_query_var('order-received'));
        }
    }
    if (!$order_id) return '';
    $order = wc_get_order($order_id);
    if (!$order) return '';

    if (!is_user_logged_in() && is_wc_endpoint_url('order-received')) {
        $order_key = isset($_GET['key']) ? sanitize_text_field(wp_unslash($_GET['key'])) : '';
        if ($order->get_order_key() !== $order_key) return '';
    }

    // ✅ توکن امنیتی لینک فاکتور
    $token = wp_create_nonce('faktorak_inv_' . $order_id);

    $url = add_query_arg(array(
        'invoice'        => 'true',
        'order_id'       => $order_id,
        'context'        => 'frontend',
        'faktorak_token' => $token,
    ), home_url());

    $icon_html = '';
    if (!empty($atts['icon'])) {
        $icon_html = '<img src="' . esc_url($atts['icon']) . '" alt="' . esc_attr($atts['text']) . '" class="pymdashboardviword-invoice-icon">';
    }

    $link = sprintf(
        '<a href="%s" target="_blank" rel="noopener" class="%s">%s%s</a>',
        esc_url($url),
        esc_attr($atts['class']),
        $icon_html,
        esc_html($atts['text'])
    );

    return '<div class="faktorak-scope">' . $link . '</div>';
}

function faktorak_proforma_invoice_button_shortcode( $atts ) {
    $atts = shortcode_atts( array(
        'order_id' => 0,
        'text'     => __( 'صدور پیش‌فاکتور', 'faktorak' ),
        'class'    => 'button faktorak-proforma-btn faktorak-btn',
    ), $atts, 'faktorak_proforma_button' );

    $order_id = absint( $atts['order_id'] );
    if ( $order_id ) {
        // ✅ توکن امنیتی برای لینک پیش‌فاکتورِ سفارش موجود
        $token = wp_create_nonce('faktorak_inv_' . $order_id);
        $url = add_query_arg( array(
            'invoice'        => 'true',
            'order_id'       => $order_id,
            'is_proforma'    => 'true',
            'context'        => 'frontend',
            'faktorak_token' => $token,
        ), home_url() );
    } else {
        $is_checkout_context = function_exists( 'is_checkout' ) && is_checkout();
        if ( ! is_user_logged_in() && ! $is_checkout_context ) {
            $url = faktorak_get_proforma_prepare_checkout_url();
        } else {
            $base_url = $is_checkout_context ? wc_get_checkout_url() : wc_get_cart_url();
            $url      = faktorak_get_proforma_create_url( $base_url );
        }
    }

    $link = sprintf(
        '<a href="%s" target="_blank" rel="noopener" class="%s">%s</a>',
        esc_url( $url ),
        esc_attr( $atts['class'] ),
        esc_html( $atts['text'] )
    );

    return '<div class="faktorak-scope">' . $link . '</div>';
}


/*----------------------------
  PROFORMA INVOICE FUNCTIONS
----------------------------*/

function faktorak_register_proforma_invoice_order_status() {
    register_post_status('wc-proforma-invoice', array(
        'label' => 'پیش فاکتور',
        'public' => true,
        'exclude_from_search' => false,
        'show_in_admin_all_list' => true,
        'show_in_admin_status_list' => true,
        'label_count' => _n_noop('پیش فاکتور <span class="count">(%s)</span>', 'پیش فاکتورها <span class="count">(%s)</span>', 'faktorak')
    ));
}

function faktorak_add_proforma_invoice_to_order_statuses($order_statuses) {
    $new_order_statuses = array();
    foreach ($order_statuses as $key => $status) {
        $new_order_statuses[$key] = $status;
        if ('wc-processing' === $key) {
            $new_order_statuses['wc-proforma-invoice'] = 'پیش فاکتور';
        }
    }
    return $new_order_statuses;
}

function faktorak_get_proforma_create_url( $base_url = '' ) {
    if ( '' === $base_url ) {
        $base_url = wc_get_cart_url();
    }

    return wp_nonce_url(
        add_query_arg( 'create_proforma_invoice', 'true', $base_url ),
        'faktorak_create_proforma'
    );
}

function faktorak_get_proforma_prepare_checkout_url() {
    return add_query_arg( 'faktorak_prepare_proforma', 'true', wc_get_checkout_url() );
}

function faktorak_get_proforma_customer_addresses_from_session() {
    $billing  = array();
    $shipping = array();

    if ( ! function_exists( 'WC' ) || ! WC()->customer ) {
        return array( $billing, $shipping );
    }

    $customer = WC()->customer;

    $billing = array(
        'first_name' => $customer->get_billing_first_name(),
        'last_name'  => $customer->get_billing_last_name(),
        'company'    => $customer->get_billing_company(),
        'country'    => $customer->get_billing_country(),
        'state'      => $customer->get_billing_state(),
        'city'       => $customer->get_billing_city(),
        'postcode'   => $customer->get_billing_postcode(),
        'address_1'  => $customer->get_billing_address_1(),
        'address_2'  => $customer->get_billing_address_2(),
        'phone'      => $customer->get_billing_phone(),
        'email'      => $customer->get_billing_email(),
    );

    $shipping = array(
        'first_name' => $customer->get_shipping_first_name(),
        'last_name'  => $customer->get_shipping_last_name(),
        'company'    => $customer->get_shipping_company(),
        'country'    => $customer->get_shipping_country(),
        'state'      => $customer->get_shipping_state(),
        'city'       => $customer->get_shipping_city(),
        'postcode'   => $customer->get_shipping_postcode(),
        'address_1'  => $customer->get_shipping_address_1(),
        'address_2'  => $customer->get_shipping_address_2(),
    );

    if ( '' === trim( (string) $shipping['address_1'] ) ) {
        $shipping = array(
            'first_name' => $billing['first_name'],
            'last_name'  => $billing['last_name'],
            'company'    => $billing['company'],
            'country'    => $billing['country'],
            'state'      => $billing['state'],
            'city'       => $billing['city'],
            'postcode'   => $billing['postcode'],
            'address_1'  => $billing['address_1'],
            'address_2'  => $billing['address_2'],
        );
    }

    return array( $billing, $shipping );
}

function faktorak_get_proforma_customer_addresses_from_checkout_post() {
    $billing = array(
        'first_name' => isset( $_POST['billing_first_name'] ) ? wc_clean( wp_unslash( $_POST['billing_first_name'] ) ) : '',
        'last_name'  => isset( $_POST['billing_last_name'] ) ? wc_clean( wp_unslash( $_POST['billing_last_name'] ) ) : '',
        'company'    => isset( $_POST['billing_company'] ) ? wc_clean( wp_unslash( $_POST['billing_company'] ) ) : '',
        'country'    => isset( $_POST['billing_country'] ) ? wc_clean( wp_unslash( $_POST['billing_country'] ) ) : '',
        'state'      => isset( $_POST['billing_state'] ) ? wc_clean( wp_unslash( $_POST['billing_state'] ) ) : '',
        'city'       => isset( $_POST['billing_city'] ) ? wc_clean( wp_unslash( $_POST['billing_city'] ) ) : '',
        'postcode'   => isset( $_POST['billing_postcode'] ) ? wc_clean( wp_unslash( $_POST['billing_postcode'] ) ) : '',
        'address_1'  => isset( $_POST['billing_address_1'] ) ? wc_clean( wp_unslash( $_POST['billing_address_1'] ) ) : '',
        'address_2'  => isset( $_POST['billing_address_2'] ) ? wc_clean( wp_unslash( $_POST['billing_address_2'] ) ) : '',
        'phone'      => isset( $_POST['billing_phone'] ) ? wc_clean( wp_unslash( $_POST['billing_phone'] ) ) : '',
        'email'      => isset( $_POST['billing_email'] ) ? sanitize_email( wp_unslash( $_POST['billing_email'] ) ) : '',
    );

    $ship_to_different = isset( $_POST['ship_to_different_address'] ) && '1' === wc_clean( wp_unslash( $_POST['ship_to_different_address'] ) );
    if ( $ship_to_different ) {
        $shipping = array(
            'first_name' => isset( $_POST['shipping_first_name'] ) ? wc_clean( wp_unslash( $_POST['shipping_first_name'] ) ) : '',
            'last_name'  => isset( $_POST['shipping_last_name'] ) ? wc_clean( wp_unslash( $_POST['shipping_last_name'] ) ) : '',
            'company'    => isset( $_POST['shipping_company'] ) ? wc_clean( wp_unslash( $_POST['shipping_company'] ) ) : '',
            'country'    => isset( $_POST['shipping_country'] ) ? wc_clean( wp_unslash( $_POST['shipping_country'] ) ) : '',
            'state'      => isset( $_POST['shipping_state'] ) ? wc_clean( wp_unslash( $_POST['shipping_state'] ) ) : '',
            'city'       => isset( $_POST['shipping_city'] ) ? wc_clean( wp_unslash( $_POST['shipping_city'] ) ) : '',
            'postcode'   => isset( $_POST['shipping_postcode'] ) ? wc_clean( wp_unslash( $_POST['shipping_postcode'] ) ) : '',
            'address_1'  => isset( $_POST['shipping_address_1'] ) ? wc_clean( wp_unslash( $_POST['shipping_address_1'] ) ) : '',
            'address_2'  => isset( $_POST['shipping_address_2'] ) ? wc_clean( wp_unslash( $_POST['shipping_address_2'] ) ) : '',
        );
    } else {
        $shipping = array(
            'first_name' => $billing['first_name'],
            'last_name'  => $billing['last_name'],
            'company'    => $billing['company'],
            'country'    => $billing['country'],
            'state'      => $billing['state'],
            'city'       => $billing['city'],
            'postcode'   => $billing['postcode'],
            'address_1'  => $billing['address_1'],
            'address_2'  => $billing['address_2'],
        );
    }

    return array( $billing, $shipping );
}

function faktorak_store_checkout_addresses_to_customer_session( $billing, $shipping ) {
    if ( ! function_exists( 'WC' ) || ! WC()->customer ) {
        return;
    }

    $customer = WC()->customer;

    $customer->set_billing_first_name( isset( $billing['first_name'] ) ? $billing['first_name'] : '' );
    $customer->set_billing_last_name( isset( $billing['last_name'] ) ? $billing['last_name'] : '' );
    $customer->set_billing_company( isset( $billing['company'] ) ? $billing['company'] : '' );
    $customer->set_billing_country( isset( $billing['country'] ) ? $billing['country'] : '' );
    $customer->set_billing_state( isset( $billing['state'] ) ? $billing['state'] : '' );
    $customer->set_billing_city( isset( $billing['city'] ) ? $billing['city'] : '' );
    $customer->set_billing_postcode( isset( $billing['postcode'] ) ? $billing['postcode'] : '' );
    $customer->set_billing_address_1( isset( $billing['address_1'] ) ? $billing['address_1'] : '' );
    $customer->set_billing_address_2( isset( $billing['address_2'] ) ? $billing['address_2'] : '' );
    $customer->set_billing_phone( isset( $billing['phone'] ) ? $billing['phone'] : '' );
    $customer->set_billing_email( isset( $billing['email'] ) ? $billing['email'] : '' );

    $customer->set_shipping_first_name( isset( $shipping['first_name'] ) ? $shipping['first_name'] : '' );
    $customer->set_shipping_last_name( isset( $shipping['last_name'] ) ? $shipping['last_name'] : '' );
    $customer->set_shipping_company( isset( $shipping['company'] ) ? $shipping['company'] : '' );
    $customer->set_shipping_country( isset( $shipping['country'] ) ? $shipping['country'] : '' );
    $customer->set_shipping_state( isset( $shipping['state'] ) ? $shipping['state'] : '' );
    $customer->set_shipping_city( isset( $shipping['city'] ) ? $shipping['city'] : '' );
    $customer->set_shipping_postcode( isset( $shipping['postcode'] ) ? $shipping['postcode'] : '' );
    $customer->set_shipping_address_1( isset( $shipping['address_1'] ) ? $shipping['address_1'] : '' );
    $customer->set_shipping_address_2( isset( $shipping['address_2'] ) ? $shipping['address_2'] : '' );
    $customer->save();
}

function faktorak_validate_guest_proforma_customer_data( $billing ) {
    $required_keys = array( 'first_name', 'last_name', 'phone', 'address_1', 'city' );
    $field_labels  = array();

    if ( function_exists( 'WC' ) && WC()->checkout() ) {
        $billing_fields = WC()->checkout()->get_checkout_fields( 'billing' );
        if ( is_array( $billing_fields ) && ! empty( $billing_fields ) ) {
            $required_keys = array();
            foreach ( $billing_fields as $field_key => $field_config ) {
                if ( empty( $field_config['required'] ) || 0 !== strpos( (string) $field_key, 'billing_' ) ) {
                    continue;
                }

                $key = substr( (string) $field_key, 8 );
                if ( '' === $key ) {
                    continue;
                }

                $required_keys[]      = $key;
                $field_labels[ $key ] = ! empty( $field_config['label'] ) ? (string) $field_config['label'] : $key;
            }
            $required_keys = array_values( array_unique( $required_keys ) );
        }
    }

    $missing = array();
    foreach ( $required_keys as $key ) {
        $value = isset( $billing[ $key ] ) ? trim( (string) $billing[ $key ] ) : '';
        if ( '' === $value ) {
            $missing[] = isset( $field_labels[ $key ] ) ? $field_labels[ $key ] : $key;
        }
    }

    return $missing;
}

function faktorak_add_proforma_invoice_button_on_cart() {
    if ( WC()->cart->is_empty() ) {
        return;
    }

    if ( is_user_logged_in() ) {
        $url  = faktorak_get_proforma_create_url( wc_get_cart_url() );
        $text = 'دریافت پیش فاکتور';
    } else {
        $url  = faktorak_get_proforma_prepare_checkout_url();
        $text = 'تکمیل اطلاعات و دریافت پیش فاکتور';
    }

    echo '<div class="faktorak-scope faktorak-proforma-wrap"><a href="' . esc_url( $url ) . '" class="button faktorak-btn">' . esc_html( $text ) . '</a></div>';
}

function faktorak_maybe_render_checkout_proforma_cta() {
    if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_order_received_page() || is_wc_endpoint_url( 'order-pay' ) ) {
        return;
    }

    if ( ! isset( $_GET['faktorak_prepare_proforma'] ) || 'true' !== sanitize_text_field( wp_unslash( $_GET['faktorak_prepare_proforma'] ) ) ) {
        return;
    }

    if ( WC()->cart->is_empty() ) {
        return;
    }
    $proforma_nonce = wp_create_nonce( 'faktorak_create_proforma_checkout' );

    wp_enqueue_script(
        'faktorak-proforma-checkout',
        plugin_dir_url( __FILE__ ) . '../assets/js/proforma-checkout.js',
        array(),
        faktorak_asset_ver( 'js/proforma-checkout.js' ),
        true
    );
    ?>
    <div class="woocommerce-info faktorak-proforma-checkout-cta">
        <span>برای صدور پیش‌فاکتور، ابتدا اطلاعات گیرنده را کامل کنید و سپس دکمه «صدور پیش‌فاکتور» را بزنید.</span>
        <button type="button" class="button alt faktorak-proforma-submit" data-faktorak-proforma-nonce="<?php echo esc_attr( $proforma_nonce ); ?>">صدور پیش‌فاکتور</button>
    </div>
    <?php
}

function faktorak_handle_create_proforma_invoice() {
    $request_method     = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( (string) $_SERVER['REQUEST_METHOD'] ) : 'GET';
    $is_checkout_submit = ( 'POST' === $request_method ) && isset( $_POST['faktorak_create_proforma_checkout'] );
    $is_direct_get      = isset( $_GET['create_proforma_invoice'] ) && 'true' === sanitize_text_field( wp_unslash( $_GET['create_proforma_invoice'] ) );

    if ( ! $is_checkout_submit && ! $is_direct_get ) {
        return;
    }

    if ( $is_checkout_submit ) {
        if ( ! isset( $_POST['faktorak_create_proforma_checkout_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['faktorak_create_proforma_checkout_nonce'] ) ), 'faktorak_create_proforma_checkout' ) ) {
            wc_add_notice( 'خطای امنیتی در صدور پیش‌فاکتور. لطفاً دوباره تلاش کنید.', 'error' );
            wp_safe_redirect( faktorak_get_proforma_prepare_checkout_url() );
            exit;
        }
    } elseif ( ! isset( $_REQUEST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ), 'faktorak_create_proforma' ) ) {
        wp_die( esc_html__( 'خطای امنیتی. لطفاً دوباره تلاش کنید.', 'faktorak' ) );
    }

    if ( WC()->cart->is_empty() ) {
        wp_safe_redirect( wc_get_cart_url() );
        exit;
    }

    $is_guest = ! is_user_logged_in();
    if ( $is_checkout_submit ) {
        list( $billing_data, $shipping_data ) = faktorak_get_proforma_customer_addresses_from_checkout_post();
        faktorak_store_checkout_addresses_to_customer_session( $billing_data, $shipping_data );
    } else {
        list( $billing_data, $shipping_data ) = faktorak_get_proforma_customer_addresses_from_session();
    }

    if ( $is_guest ) {
        $missing_fields = faktorak_validate_guest_proforma_customer_data( $billing_data );
        if ( ! empty( $missing_fields ) ) {
            wc_add_notice(
                'برای صدور پیش‌فاکتور، لطفاً اطلاعات ضروری را کامل کنید: ' . implode( '، ', array_map( 'esc_html', $missing_fields ) ),
                'error'
            );
            wp_safe_redirect( faktorak_get_proforma_prepare_checkout_url() );
            exit;
        }
    }

    try {
        $order = wc_create_order();
        foreach ( WC()->cart->get_cart() as $cart_item ) {
            $product = $cart_item['data'];
            $order->add_product( $product, $cart_item['quantity'], array( 'variation' => $cart_item['variation'] ) );
        }

        if ( is_user_logged_in() ) {
            $order->set_customer_id( get_current_user_id() );
        }

        if ( ! empty( array_filter( $billing_data ) ) ) {
            $order->set_address( $billing_data, 'billing' );
        }
        if ( ! empty( array_filter( $shipping_data ) ) ) {
            $order->set_address( $shipping_data, 'shipping' );
        }

        $order->update_meta_data( '_faktorak_doc_type', 'proforma' );
        $order->calculate_totals();
        $order->update_status( 'proforma-invoice', 'پیش فاکتور توسط کاربر ایجاد شد.', true );
        $order_id = $order->get_id();
        if ( $order_id ) {
            // ✅ ریدایرکت به فاکتورِ پیش‌فاکتور با توکن امنیتی
            $token       = wp_create_nonce( 'faktorak_inv_' . $order_id );
            $invoice_url = add_query_arg( array(
                'invoice'        => 'true',
                'order_id'       => $order_id,
                'context'        => 'proforma',
                'is_proforma'    => 'true',
                'faktorak_token' => $token,
            ), home_url() );
            wp_safe_redirect( $invoice_url );
            exit;
        }
    } catch ( Exception $e ) {
        wc_add_notice(
            sprintf(
                esc_html__( 'خطا در ایجاد پیش فاکتور: %s', 'faktorak' ),
                esc_html( $e->getMessage() )
            ),
            'error'
        );
        if ( $is_checkout_submit || $is_guest ) {
            wp_safe_redirect( faktorak_get_proforma_prepare_checkout_url() );
        } else {
            wp_safe_redirect( wc_get_cart_url() );
        }
        exit;
    }
}

function faktorak_convert_proforma_doc_type_to_official( $order ) {
    if ( ! $order || ! is_a( $order, 'WC_Order' ) ) {
        return false;
    }

    // اگر «فاکتور رسمی» در تنظیمات خاموش است، هیچ سندی نباید به رسمی تبدیل شود؛
    // وگرنه با وجود خاموش بودن سوییچ، سند با قالب رسمی چاپ می‌شد.
    if ( 'yes' !== Faktorak_Shipping_Invoice_Settings::instance()->get_setting( 'enable_official_invoice' ) ) {
        return false;
    }

    $is_proforma = ( 'proforma' === $order->get_meta( '_faktorak_doc_type' ) ) || $order->has_status( 'proforma-invoice' );
    if ( ! $is_proforma ) {
        return false;
    }

    if ( ! $order->is_paid() ) {
        return false;
    }

    if ( 'official' === $order->get_meta( '_faktorak_doc_type' ) ) {
        return false;
    }

    $order->update_meta_data( '_faktorak_doc_type', 'official' );
    $order->add_order_note( __( 'نوع سند پس از پرداخت موفق به فاکتور رسمی تغییر کرد.', 'faktorak' ) );
    $order->save();
    do_action( 'faktorak_official_invoice_issued', $order );
    return true;
}

function faktorak_convert_proforma_to_official_after_payment( $order_id ) {
    $order_id = absint( $order_id );
    if ( ! $order_id ) {
        return;
    }

    $order = wc_get_order( $order_id );
    faktorak_convert_proforma_doc_type_to_official( $order );
}

function faktorak_convert_proforma_to_official_on_status_change( $order_id, $from, $to, $order ) {
    $paid_statuses = function_exists( 'wc_get_is_paid_statuses' ) ? (array) wc_get_is_paid_statuses() : array( 'processing', 'completed' );
    if ( ! in_array( $to, $paid_statuses, true ) ) {
        return;
    }

    if ( ! $order || ! is_a( $order, 'WC_Order' ) ) {
        $order = wc_get_order( $order_id );
    }

    faktorak_convert_proforma_doc_type_to_official( $order );
}


/*----------------------------
  CHECKOUT MAP FUNCTIONS
----------------------------*/

/**
 * مختصات ورودی را اعتبارسنجی می‌کند.
 *
 * ورودی از یک فیلد hidden می‌آید، پس کاملاً قابل دستکاری است و
 * sanitize_text_field به‌تنهایی کافی نیست. فقط فرمت «lat,lng» با بازه
 * جغرافیایی معتبر پذیرفته می‌شود.
 *
 * @param string $value مقدار خام.
 * @return string مختصات نرمال‌شده، یا رشته خالی در صورت نامعتبر بودن.
 */
function faktorak_sanitize_latlng( $value ) {
    $value = trim( (string) $value );
    if ( '' === $value ) {
        return '';
    }

    if ( ! preg_match( '/^(-?\d{1,2}(?:\.\d{1,8})?),(-?\d{1,3}(?:\.\d{1,8})?)$/', $value, $m ) ) {
        return '';
    }

    $lat = (float) $m[1];
    $lng = (float) $m[2];

    if ( $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 ) {
        return '';
    }

    return $lat . ',' . $lng;
}

function faktorak_enqueue_map_assets() {
    if ( ! is_checkout() ) {
        return;
    }

    $vendor_url = faktorak_get_assets_url() . 'vendor/';

    wp_enqueue_style('leaflet-css', $vendor_url . 'leaflet/leaflet.css', array(), '1.9.4');
    wp_enqueue_script('leaflet-js', $vendor_url . 'leaflet/leaflet.js', array(), '1.9.4', true);

    wp_enqueue_style('leaflet-geocoder-css', $vendor_url . 'leaflet-control-geocoder/Control.Geocoder.css', array('leaflet-css'), '3.3.1');
    wp_enqueue_script('leaflet-geocoder-js', $vendor_url . 'leaflet-control-geocoder/Control.Geocoder.js', array('leaflet-js'), '3.3.1', true);

    wp_enqueue_style('leaflet-locate-css', $vendor_url . 'leaflet-locatecontrol/L.Control.Locate.min.css', array('leaflet-css'), '0.85.1');
    wp_enqueue_script('leaflet-locate-js', $vendor_url . 'leaflet-locatecontrol/L.Control.Locate.min.js', array('leaflet-js'), '0.85.1', true);

    /* استایل‌های UI نقشه */
    $map_css = "
    .leaflet-control-geocoder.leaflet-bar.leaflet-control-geocoder-expanded.leaflet-control{
        margin:0;border:none;padding:5px 0 5px 5px;border-radius:12px;
    }
    .leaflet-control-geocoder-form input[type='search']{ font-size:13px; }
    .fb-map-message{ font-size:14px; font-family:inherit !important; }
    button.leaflet-control-geocoder-icon{ padding:0; border:none; }
    ";
    wp_add_inline_style('leaflet-geocoder-css', $map_css);

    wp_enqueue_script(
        'faktorak-checkout-map',
        faktorak_get_assets_url() . 'js/checkout-map.js',
        array( 'leaflet-js', 'leaflet-geocoder-js', 'leaflet-locate-js', 'jquery' ),
        faktorak_asset_ver( 'js/checkout-map.js' ),
        true
    );

    /**
     * تنظیمات نقشه تسویه‌حساب.
     *
     * tileUrl قابل فیلتر است تا سایت‌هایی که به tile.openstreetmap.org دسترسی
     * پایداری ندارند بتوانند سرور دیگری بگذارند.
     */
    $map_config = apply_filters(
        'faktorak_checkout_map_config',
        array(
            'tileUrl'         => 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
            'tileAttribution' => '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
            'defaultLat'      => 35.6892,
            'defaultLng'      => 51.3890,
            'defaultZoom'     => 13,
            'i18n'            => array(
                'selected'          => 'مکان انتخاب شد. برای نهایی کردن، دکمه ثبت را بزنید.',
                'confirmed'         => 'مکان شما ثبت شد ✓',
                'searchPlaceholder' => 'جستجو شهر یا آدرس...',
                'searchError'       => 'هیچ نتیجه‌ای پیدا نشد',
                'locateTitle'       => 'مکان فعلی من',
                'addressLoading'    => 'در حال دریافت آدرس تقریبی...',
                'addressPrefix'     => 'آدرس تقریبی: ',
                'filling'           => 'در حال گرفتن آدرس از نقشه...',
                'fillDone'          => 'آدرس در فیلد آدرس نوشته شد. پلاک و واحد را خودتان اضافه کنید.',
                'fillEmpty'         => 'برای این نقطه آدرسی پیدا نشد. آدرس را دستی بنویسید.',
                'noField'           => 'فیلد آدرس در این صفحه پیدا نشد.',
            ),
        )
    );

    wp_localize_script( 'faktorak-checkout-map', 'faktorakCheckoutMap', $map_config );
}

/**
 * مارک‌آپ نقشه را برمی‌گرداند.
 *
 * فقط یک بار در هر صفحه رندر می‌شود؛ اگر هم هوک و هم شورت‌کد فعال باشند،
 * فراخوانی دوم نادیده گرفته می‌شود تا id تکراری (و شکستن جاوااسکریپت) پیش نیاید.
 *
 * @return string
 */
function faktorak_get_checkout_map_html() {
    static $rendered = false;
    if ( $rendered ) {
        return '';
    }
    $rendered = true;

    // اگر فرم قبلاً ارسال شده و خطا خورده، انتخاب کاربر نباید پاک شود.
    $saved = '';
    if ( isset( $_POST['checkout_latlng'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Repopulating a field after a failed checkout validation; value is validated and the order save path has its own nonce.
        $saved = faktorak_sanitize_latlng( wp_unslash( $_POST['checkout_latlng'] ) );
    }

    // کاربر واردشده: آخرین لوکیشنی که قبلاً ثبت کرده، از پیش روی نقشه می‌نشیند.
    if ( '' === $saved && is_user_logged_in() ) {
        $saved = faktorak_sanitize_latlng( get_user_meta( get_current_user_id(), '_faktorak_last_location', true ) );
    }

    $html  = '<div class="faktorak-checkout-map">';
    $html .= '<div class="fb-map-message">می‌توانید برای ارسال مطمئن‌تر، لوکیشن خود را روی نقشه ثبت کنید.</div>';
    $html .= '<div id="fb-map" class="fb-map-canvas"></div>';
    $html .= '<div class="fb-map-actions">';
    $html .= '<button type="button" id="fb-map-confirm" class="button fb-map-confirm" disabled>ثبت این مکان</button>';
    $html .= '<button type="button" id="fb-map-fill-address" class="button fb-map-fill-address" disabled>پر کردن آدرس از نقشه</button>';
    $html .= '<span id="fb-map-status" class="fb-map-status is-idle">هنوز مکانی ثبت نشده است.</span>';
    $html .= '</div>';
    // آدرس تقریبی صرفاً نمایشی است و توسط جاوااسکریپت پر می‌شود.
    $html .= '<div id="fb-map-address" class="fb-map-address" hidden></div>';
    $html .= '<input type="hidden" id="checkout_latlng" name="checkout_latlng" value="' . esc_attr( $saved ) . '">';
    $html .= '</div>';

    return $html;
}

function faktorak_display_checkout_map($checkout){
    echo faktorak_get_checkout_map_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup is built and escaped inside the helper.
}

/**
 * شورت‌کد [faktorak_checkout_map].
 *
 * نقشه فقط در صفحه تسویه‌حساب رندر می‌شود. اگر بیلدر آن را کنار فرم قرار دهد،
 * checkout-map.js یک فیلد همگام‌شده داخل فرم می‌سازد تا مختصات همراه سفارش
 * ارسال و ذخیره شود.
 *
 * @return string
 */
function faktorak_checkout_map_shortcode() {
    $settings = Faktorak_Shipping_Invoice_Settings::instance();
    if ( $settings->get_setting( 'enable_checkout_map' ) !== 'yes' ) {
        return '';
    }

    // در حالت خودکار، هوک ووکامرس نقشه را داخل فرم قرار می‌دهد و شورت‌کد
    // عمداً خروجی ندارد تا نقشه تکراری ایجاد نشود.
    if ( $settings->get_setting( 'checkout_map_display_mode' ) !== 'shortcode' ) {
        return '';
    }

    if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_wc_endpoint_url( 'order-received' ) ) {
        // فقط برای مدیر، تا وقتی شورت‌کد را جای اشتباه گذاشته سردرگم نشود.
        if ( current_user_can( 'manage_woocommerce' ) ) {
            return '<div class="faktorak-scope"><p class="fb-map-notice">'
                . esc_html__( 'نقشه فاکتورک فقط در صفحه تسویه‌حساب کار می‌کند. این پیام تنها برای مدیران نمایش داده می‌شود.', 'faktorak' )
                . '</p></div>';
        }
        return '';
    }

    return '<div class="faktorak-scope">' . faktorak_get_checkout_map_html() . '</div>';
}

function faktorak_save_map_location($order, $data){
    if ( ! isset( $_POST['checkout_latlng'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Runs inside woocommerce_checkout_create_order, after WooCommerce has verified the checkout nonce.
        return;
    }

    $location = faktorak_sanitize_latlng( wp_unslash( $_POST['checkout_latlng'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- See above.
    if ( '' === $location ) {
        return;
    }

    $order->update_meta_data( '_delivery_location', $location );

    // برای سفارش بعدی همین کاربر هم نگه داریم. مهمان (customer_id = 0) چیزی ذخیره نمی‌شود.
    $customer_id = (int) $order->get_customer_id();
    if ( $customer_id > 0 ) {
        update_user_meta( $customer_id, '_faktorak_last_location', $location );
    }
}

function faktorak_display_location_in_admin($order){
    $location = $order->get_meta('_delivery_location');
    if($location){
        $maps_url = 'https://www.google.com/maps?q=' . rawurlencode( $location );
        echo '<p><strong>لوکیشن ارسال: </strong><br><a href="'.esc_url($maps_url).'" target="_blank" rel="noopener noreferrer">برای دیدن لوکیشن ارسال کلیک کنید</a></p>';
        echo '<div class="faktorak-qr" data-qr="' . esc_attr( esc_url( $maps_url ) ) . '" data-qr-size="150"></div>';
    }
}


/*--------------------------------------------
  PROFORMA TO ORDER CONVERSION FUNCTIONS
----------------------------------------------*/

function faktorak_add_convert_order_action( $actions ) {
    global $theorder;
    if ( $theorder && $theorder->has_status( 'proforma-invoice' ) ) {
        $actions['faktorak_convert_to_payable'] = __( 'تبدیل به سفارش قابل پرداخت', 'faktorak' );
    }
    return $actions;
}
add_filter( 'woocommerce_order_actions', 'faktorak_add_convert_order_action' );

function faktorak_process_convert_order_action( $order ) {
    $order->update_status( 'pending', __( 'پیش فاکتور توسط مدیر به سفارش قابل پرداخت تبدیل شد.', 'faktorak' ) );
    WC()->payment_gateways();
    WC()->shipping();
    WC()->mailer()->customer_invoice( $order );
    $order->add_order_note( __( 'ایمیل فاکتور به همراه لینک پرداخت برای مشتری ارسال شد.', 'faktorak' ) );
}
add_action( 'woocommerce_order_action_faktorak_convert_to_payable', 'faktorak_process_convert_order_action' );

/**
 * تبدیل تاریخ میلادی به شمسی (محاسبه خالص، بدون وابستگی). خروجی: array( سال، ماه، روز ).
 */
function faktorak_gregorian_to_jalali( $gy, $gm, $gd ) {
    $gy = (int) $gy;
    $gm = (int) $gm;
    $gd = (int) $gd;
    $g_d_m = array( 0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334 );
    $gy2   = ( $gm > 2 ) ? ( $gy + 1 ) : $gy;
    $days  = 355666 + ( 365 * $gy ) + (int) ( ( $gy2 + 3 ) / 4 ) - (int) ( ( $gy2 + 99 ) / 100 ) + (int) ( ( $gy2 + 399 ) / 400 ) + $gd + $g_d_m[ $gm - 1 ];
    $jy    = -1595 + ( 33 * (int) ( $days / 12053 ) );
    $days  %= 12053;
    $jy   += 4 * (int) ( $days / 1461 );
    $days  %= 1461;
    if ( $days > 365 ) {
        $jy   += (int) ( ( $days - 1 ) / 365 );
        $days  = ( $days - 1 ) % 365;
    }
    if ( $days < 186 ) {
        $jm = 1 + (int) ( $days / 31 );
        $jd = 1 + ( $days % 31 );
    } else {
        $jm = 7 + (int) ( ( $days - 186 ) / 30 );
        $jd = 1 + ( ( $days - 186 ) % 30 );
    }
    return array( $jy, $jm, $jd );
}

/**
 * تاریخ سفارش/چاپ برای اسناد چاپی. اگر گزینه «تاریخ شمسی» روشن باشد شمسی، وگرنه همان رفتار قبلی.
 * فقط نشانه‌های Y، m، d، H و i پشتیبانی می‌شوند؛ نویسه دیگر همان‌طور چاپ می‌شود.
 *
 * @param WC_DateTime|DateTimeInterface|null $datetime
 * @param string                              $format
 * @return string
 */
function faktorak_format_order_date( $datetime, $format = 'Y/m/d' ) {
    if ( ! $datetime instanceof DateTimeInterface ) {
        return '';
    }
    $settings = Faktorak_Shipping_Invoice_Settings::instance();
    if ( 'yes' !== $settings->get_setting( 'use_jalali_dates' ) ) {
        return wc_format_datetime( $datetime, $format );
    }

    // زمان را به منطقه زمانی سایت می‌بریم (بدون فیلترهای تاریخ وردپرس تا با افزونه‌های دیگر دوبار تبدیل نشود).
    $local = ( new DateTimeImmutable( '@' . $datetime->getTimestamp() ) )->setTimezone( wp_timezone() );
    list( $jy, $jm, $jd ) = faktorak_gregorian_to_jalali( $local->format( 'Y' ), $local->format( 'n' ), $local->format( 'j' ) );

    $map = array(
        'Y' => sprintf( '%04d', $jy ),
        'm' => sprintf( '%02d', $jm ),
        'd' => sprintf( '%02d', $jd ),
        'H' => $local->format( 'H' ),
        'i' => $local->format( 'i' ),
    );
    $out = '';
    foreach ( str_split( (string) $format ) as $ch ) {
        $out .= isset( $map[ $ch ] ) ? $map[ $ch ] : $ch;
    }
    return $out;
}
