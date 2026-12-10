<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class Faktorak_Shipping_Invoice_Settings {
    private const OPTION_NAME        = 'faktorak_shipping_invoice_settings';
    private const LEGACY_OPTION_NAME = 'shipping_invoice_settings';

    private const OPTION_GROUP        = 'faktorak_shipping_invoice_options';
    private const LEGACY_OPTION_GROUP = 'shipping_invoice_options';

    private const SETTINGS_SECTION = 'faktorak_shipping_invoice_section';

    private $settings;
    private $default_settings;

    private static $instance = null;

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        $this->default_settings = array(
            'logo_url'                => '',
            'sender_name'             => get_bloginfo( 'name' ),
            'sender_address'          => '',
            'sender_postcode'         => '',
            'sender_phone'            => '',
            'sender_email'            => get_option( 'admin_email' ),
            'sender_url'              => home_url(),
            'admin_note'              => '',
            // پیش‌فرض جدید: قالب کلاسیک (سازگار با قدیمی‌ها)
            'invoice_template'        => 'classic',
            // قالب برچسب پستی؛ افزونه‌های جانبی می‌توانند با فیلتر گزینه اضافه کنند.
            'label_template'          => 'standard',
            // قالب فاکتور رسمی و رسید حرارتی؛ مثل invoice_template/label_template با فیلتر قابل‌گسترش‌اند.
            'official_template'       => 'official',
            'thermal_template'        => 'thermal',
            'signature_url'           => '',
            'enable_signature'        => 'no',
            'show_user_buttons'       => 'no',
            'enable_proforma_invoice' => 'no',
            'enable_checkout_map'     => 'no',
            'checkout_map_display_mode' => 'automatic',
            'enable_item_list'        => 'no',
            'enable_official_invoice' => 'no',
            'enable_item_images'      => 'no',
            // تاریخ شمسی در فاکتور و برچسب؛ پیش‌فرض خاموش = رفتار قبلی
            'use_jalali_dates'        => 'no',
            // اندازه کاغذ رسید حرارتی و برچسب پستی؛ پیش‌فرض = رفتار قبلی افزونه
            'thermal_paper'           => 'roll80',
            'company_legal_name'      => '',
            'company_national_id'     => '',
            'company_economic_code'   => '',
            'company_registration_number' => '',
            // نمایش انتخابی فیلدها در چاپ فاکتور/لیبل حرارتی
            'print_field_mode'        => 'all',
            // اندازهٔ متن و چاپ پررنگ در قالب‌های خود فاکتورک؛ پیش‌فرض = ظاهر قبلی
            'print_text_size'         => 'normal',
            'print_bold'              => 'no',
            'print_fields_classic'    => array(),
            'print_fields_modern'     => array(),
            'print_fields_thermal'    => array(),
            'print_fields_label'      => array(),
            'print_fields_official'   => array(),
        );

        $this->maybe_migrate_legacy_option();

        $this->settings = get_option( self::OPTION_NAME, $this->default_settings );
        if ( false === get_option( self::OPTION_NAME ) ) {
            update_option( self::OPTION_NAME, $this->default_settings );
        }
    }

    private function maybe_migrate_legacy_option() {
        $legacy_value = get_option( self::LEGACY_OPTION_NAME );
        if ( false === $legacy_value ) {
            return;
        }

        if ( false !== get_option( self::OPTION_NAME ) ) {
            return;
        }

        update_option( self::OPTION_NAME, $legacy_value );
    }

    /* Settings API */
    public function register_settings() {
        register_setting( self::OPTION_GROUP, self::OPTION_NAME, array( $this, 'sanitize_settings' ) );

        add_settings_section( self::SETTINGS_SECTION, '', '__return_false', 'shipping-invoice-settings' );

        // ثبت فیلدها (رندر UI سفارشی در settings_page)
        add_settings_field( 'logo_url', '', array( $this, 'logo_url_html' ), 'shipping-invoice-settings', self::SETTINGS_SECTION );
        add_settings_field( 'sender_name', '', array( $this, 'sender_name_html' ), 'shipping-invoice-settings', self::SETTINGS_SECTION );
        add_settings_field( 'sender_address', '', array( $this, 'sender_address_html' ), 'shipping-invoice-settings', self::SETTINGS_SECTION );
        add_settings_field( 'sender_postcode', '', array( $this, 'sender_postcode_html' ), 'shipping-invoice-settings', self::SETTINGS_SECTION );
        add_settings_field( 'sender_phone', '', array( $this, 'sender_phone_html' ), 'shipping-invoice-settings', self::SETTINGS_SECTION );
        add_settings_field( 'sender_email', '', array( $this, 'sender_email_html' ), 'shipping-invoice-settings', self::SETTINGS_SECTION );
        add_settings_field( 'sender_url', '', array( $this, 'sender_url_html' ), 'shipping-invoice-settings', self::SETTINGS_SECTION );
        add_settings_field( 'admin_note', '', array( $this, 'admin_note_html' ), 'shipping-invoice-settings', self::SETTINGS_SECTION );
        add_settings_field( 'invoice_template', '', array( $this, 'invoice_template_html' ), 'shipping-invoice-settings', self::SETTINGS_SECTION );
        add_settings_field( 'label_template', '', array( $this, 'label_template_html' ), 'shipping-invoice-settings', self::SETTINGS_SECTION );
        add_settings_field( 'official_template', '', array( $this, 'official_template_html' ), 'shipping-invoice-settings', self::SETTINGS_SECTION );
        add_settings_field( 'thermal_template', '', array( $this, 'thermal_template_html' ), 'shipping-invoice-settings', self::SETTINGS_SECTION );
        add_settings_field( 'signature_url', '', array( $this, 'signature_url_html' ), 'shipping-invoice-settings', self::SETTINGS_SECTION );
        add_settings_field( 'enable_signature', '', array( $this, 'enable_signature_html' ), 'shipping-invoice-settings', self::SETTINGS_SECTION );
        add_settings_field( 'show_user_buttons', '', array( $this, 'show_user_buttons_html' ), 'shipping-invoice-settings', self::SETTINGS_SECTION );
        add_settings_field( 'enable_proforma_invoice', '', array( $this, 'enable_proforma_invoice_html' ), 'shipping-invoice-settings', self::SETTINGS_SECTION );
        add_settings_field( 'enable_checkout_map', '', array( $this, 'enable_checkout_map_html' ), 'shipping-invoice-settings', self::SETTINGS_SECTION );
        add_settings_field( 'checkout_map_display_mode', '', array( $this, 'checkout_map_display_mode_html' ), 'shipping-invoice-settings', self::SETTINGS_SECTION );
        add_settings_field( 'enable_item_list', '', array( $this, 'enable_item_list_html' ), 'shipping-invoice-settings', self::SETTINGS_SECTION );
        add_settings_field( 'enable_official_invoice', '', array( $this, 'enable_official_invoice_html' ), 'shipping-invoice-settings', self::SETTINGS_SECTION );
        add_settings_field( 'enable_item_images', '', array( $this, 'enable_item_images_html' ), 'shipping-invoice-settings', self::SETTINGS_SECTION );
        add_settings_field( 'print_fields', '', array( $this, 'print_fields_html' ), 'shipping-invoice-settings', self::SETTINGS_SECTION );
    }

    public function sanitize_settings( $input ) {
        $s = array();
        $s['logo_url']                = esc_url_raw( $input['logo_url'] ?? '' );
        $s['sender_name']             = sanitize_text_field( $input['sender_name'] ?? '' );
        $s['sender_address']          = sanitize_textarea_field( $input['sender_address'] ?? '' );
        $s['sender_postcode']         = sanitize_text_field( $input['sender_postcode'] ?? '' );
        $s['sender_phone']            = sanitize_text_field( $input['sender_phone'] ?? '' );
        $s['sender_email']            = sanitize_email( $input['sender_email'] ?? '' );
        $s['sender_url']              = esc_url_raw( $input['sender_url'] ?? '' );
        $s['admin_note']              = sanitize_textarea_field( $input['admin_note'] ?? '' );

        // ✅ فقط مقادیر مجاز (داخلی + آنچه افزونه‌های جانبی با فیلتر افزوده‌اند) + نگاشت template-1 -> classic
        $selected_template = sanitize_key( $input['invoice_template'] ?? 'classic' );
        if ( 'template-1' === $selected_template ) {
            $selected_template = 'classic';
        }
        if ( ! array_key_exists( $selected_template, $this->get_invoice_template_choices() ) ) {
            $selected_template = 'classic';
        }
        $s['invoice_template'] = $selected_template;

        $selected_label = sanitize_key( $input['label_template'] ?? 'standard' );
        if ( ! array_key_exists( $selected_label, $this->get_label_template_choices() ) ) {
            $selected_label = 'standard';
        }
        $s['label_template'] = $selected_label;

        $selected_official = sanitize_key( $input['official_template'] ?? 'official' );
        if ( ! array_key_exists( $selected_official, $this->get_official_template_choices() ) ) {
            $selected_official = 'official';
        }
        $s['official_template'] = $selected_official;

        $selected_thermal = sanitize_key( $input['thermal_template'] ?? 'thermal' );
        if ( ! array_key_exists( $selected_thermal, $this->get_thermal_template_choices() ) ) {
            $selected_thermal = 'thermal';
        }
        $s['thermal_template'] = $selected_thermal;

        $s['signature_url']           = esc_url_raw( $input['signature_url'] ?? '' );
        $s['enable_signature']        = isset( $input['enable_signature'] ) ? 'yes' : 'no';
        $s['show_user_buttons']       = isset( $input['show_user_buttons'] ) ? 'yes' : 'no';
        $s['enable_proforma_invoice'] = isset( $input['enable_proforma_invoice'] ) ? 'yes' : 'no';
        $s['enable_checkout_map']     = isset( $input['enable_checkout_map'] ) ? 'yes' : 'no';
        $map_display_mode             = sanitize_key( $input['checkout_map_display_mode'] ?? 'automatic' );
        $s['checkout_map_display_mode'] = in_array( $map_display_mode, array( 'automatic', 'shortcode' ), true )
            ? $map_display_mode
            : 'automatic';
        $s['enable_item_list']        = isset( $input['enable_item_list'] ) ? 'yes' : 'no';
        $s['enable_official_invoice'] = isset( $input['enable_official_invoice'] ) ? 'yes' : 'no';
        $s['enable_item_images']      = isset( $input['enable_item_images'] ) ? 'yes' : 'no';
        $s['use_jalali_dates']        = isset( $input['use_jalali_dates'] ) ? 'yes' : 'no';

        $thermal_paper          = sanitize_key( $input['thermal_paper'] ?? 'roll80' );
        $s['thermal_paper']     = array_key_exists( $thermal_paper, faktorak_get_thermal_paper_options() ) ? $thermal_paper : 'roll80';
        $s['company_legal_name']      = sanitize_text_field( $input['company_legal_name'] ?? '' );
        $s['company_national_id']     = sanitize_text_field( $input['company_national_id'] ?? '' );
        $s['company_economic_code']   = sanitize_text_field( $input['company_economic_code'] ?? '' );
        $s['company_registration_number'] = sanitize_text_field( $input['company_registration_number'] ?? '' );

        // ✅ نمایش انتخابی فیلدها در چاپ (فاکتور کلاسیک/مدرن/حرارتی/برچسب پستی)
        $print_field_mode      = sanitize_key( $input['print_field_mode'] ?? 'all' );
        $s['print_field_mode'] = in_array( $print_field_mode, array( 'all', 'selected' ), true ) ? $print_field_mode : 'all';

        $print_text_size      = sanitize_key( $input['print_text_size'] ?? 'normal' );
        $s['print_text_size'] = array_key_exists( $print_text_size, faktorak_get_print_text_sizes() ) ? $print_text_size : 'normal';
        $s['print_bold']      = ( isset( $input['print_bold'] ) && 'yes' === $input['print_bold'] ) ? 'yes' : 'no';

        $existing_settings = (array) get_option( self::OPTION_NAME, array() );
        foreach ( array( 'classic', 'modern', 'thermal', 'label', 'official' ) as $tpl_key ) {
            $option_key = 'print_fields_' . $tpl_key;
            $allowed    = array_keys( faktorak_get_print_template_fields( $tpl_key ) );
            if ( 'selected' !== $s['print_field_mode'] && isset( $existing_settings[ $option_key ] ) && is_array( $existing_settings[ $option_key ] ) ) {
                $s[ $option_key ] = array_values( array_intersect( $allowed, array_map( 'sanitize_key', $existing_settings[ $option_key ] ) ) );
            } else {
                $submitted        = isset( $input[ $option_key ] ) ? (array) $input[ $option_key ] : array();
                $submitted        = array_map( 'sanitize_key', wp_unslash( $submitted ) );
                $s[ $option_key ] = array_values( array_intersect( $allowed, $submitted ) );
            }
        }

        return $s;
    }

    /* Settings Page (UI) */
    public function settings_page() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab switch (whitelisted below); settings save uses the Settings API nonce via settings_fields().
        $active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'settings';
        if ( ! in_array( $active_tab, array( 'settings', 'orders_export', 'other_products', 'support' ), true ) ) {
            $active_tab = 'settings';
        }
        ?>
        <div class="wrap faktorak-scope faktorak-admin-page faktorak-settings-page" dir="rtl">
            <?php if ( function_exists( 'faktorak_render_admin_header' ) ) { faktorak_render_admin_header(); } ?>
            <?php if ( function_exists( 'faktorak_render_admin_nav' ) ) { faktorak_render_admin_nav( $active_tab ); } ?>
            <?php if ( 'orders_export' === $active_tab ) : ?>
                <div class="fak-export-switch" role="tablist" aria-label="نوع خروجی">
                    <button type="button" class="is-active" role="tab" aria-selected="true" data-export-tab="orders">خروجی سفارشات</button>
                    <?php if ( current_user_can( 'list_users' ) ) : ?>
                        <button type="button" role="tab" aria-selected="false" data-export-tab="users">خروجی کاربران</button>
                    <?php endif; ?>
                </div>
                <?php
                if ( class_exists( 'Faktorak_Order_Export' ) ) {
                    echo '<div class="fak-export-panel is-active" data-export-panel="orders">';
                    Faktorak_Order_Export::render_admin_page();
                    echo '</div>';
                } else {
                    echo '<div class="notice notice-error"><p>ماژول خروجی سفارشات در دسترس نیست.</p></div>';
                }
                if ( class_exists( 'Faktorak_User_Export' ) ) {
                    echo '<div class="fak-export-panel" data-export-panel="users" hidden>';
                    Faktorak_User_Export::render_admin_panel();
                    echo '</div>';
                }
                ?>
            <?php elseif ( 'other_products' === $active_tab ) : ?>
                <?php
                if ( function_exists( 'faktorak_render_other_products_tab' ) ) {
                    faktorak_render_other_products_tab();
                } else {
                    echo '<div class="notice notice-error"><p>بخش محصولات دیگر در دسترس نیست.</p></div>';
                }
                ?>
            <?php elseif ( 'support' === $active_tab ) : ?>
                <?php
                if ( class_exists( 'Faktorak_Support_Modal' ) ) {
                    Faktorak_Support_Modal::render_admin_tab();
                } else {
                    echo '<div class="notice notice-error"><p>بخش پشتیبانی در دسترس نیست.</p></div>';
                }
                ?>
            <?php else : ?>

            <?php if ( class_exists( 'Faktorak_Survey' ) ) { Faktorak_Survey::render_card(); } ?>

            <form method="post" action="options.php" class="fak-settings-form">
                <?php settings_fields( self::OPTION_GROUP ); ?>

                <div class="fak-page-grid">
                    <div class="fak-main-col">
                        <section class="fak-card fak-settings-card fak-settings-section">
                            <?php $this->render_section_heading( '۱', 'هویت فروشنده', 'این اطلاعات در سربرگ فاکتور، برچسب پستی و رسیدها استفاده می‌شود.' ); ?>
                            <div class="fak-identity-logo">
                                <label class="fak-field fak-field-logo">
                                    <span class="fak-field-label">لوگوی فروشگاه</span>
                                    <?php $this->logo_url_html(); ?>
                                </label>
                            </div>
                            <div class="fak-row fak-settings-grid">
                                <label class="fak-field"><span class="fak-field-label">نام فرستنده</span><?php $this->sender_name_html(); ?></label>
                                <label class="fak-field"><span class="fak-field-label">تلفن فرستنده</span><?php $this->sender_phone_html(); ?></label>
                                <label class="fak-field"><span class="fak-field-label">ایمیل فرستنده</span><?php $this->sender_email_html(); ?></label>
                                <label class="fak-field"><span class="fak-field-label">کدپستی فرستنده</span><?php $this->sender_postcode_html(); ?></label>
                                <label class="fak-field fak-field-wide"><span class="fak-field-label">وب‌سایت فرستنده</span><?php $this->sender_url_html(); ?></label>
                                <label class="fak-field fak-field-wide"><span class="fak-field-label">آدرس فرستنده</span><?php $this->sender_address_html(); ?></label>
                                <label class="fak-field fak-field-wide"><span class="fak-field-label">یادداشت فروشنده</span><?php $this->admin_note_html(); ?></label>
                            </div>
                        </section>

                        <section class="fak-card fak-settings-card fak-settings-section">
                            <?php $this->render_section_heading( '۲', 'قالب فاکتور و امضا', 'قالب چاپ و تصویر امضا/مهر فروشنده را انتخاب کنید.' ); ?>
                            <?php $this->invoice_template_html(); ?>
                            <?php $this->label_template_html(); ?>
                            <?php $this->official_template_html(); ?>
                            <?php $this->thermal_template_html(); ?>
                            <?php $this->thermal_paper_html(); ?>
                            <div class="fak-signature-field">
                                <span class="fak-field-label">تصویر امضا / مهر</span>
                                <?php $this->signature_url_html(); ?>
                            </div>
                        </section>

                        <section class="fak-card fak-settings-card fak-settings-section">
                            <?php $this->render_section_heading( '۳', 'فعال‌سازی قابلیت‌ها', 'قابلیت‌های موردنیاز فروشگاه خود را روشن یا خاموش کنید.' ); ?>
                            <div class="fak-row fak-features-grid">
                                <?php $this->enable_signature_html(); ?>
                                <?php $this->show_user_buttons_html(); ?>
                                <?php $this->enable_proforma_invoice_html(); ?>
                                <?php $this->enable_checkout_map_html(); ?>
                                <?php $this->checkout_map_display_mode_html(); ?>
                                <?php $this->enable_item_list_html(); ?>
                                <?php $this->enable_item_images_html(); ?>
                                <?php $this->use_jalali_dates_html(); ?>
                                <?php $this->enable_official_invoice_html(); ?>
                                <?php $this->official_invoice_identity_html(); ?>
                            </div>
                        </section>

                        <?php $this->print_fields_html(); ?>
                    </div>

                    <div class="fak-side-col">
                        <aside class="fak-card fak-settings-card fak-status-card">
                            <h2 class="fak-card-title">خلاصه فعال‌سازی</h2>
                            <div class="fak-status-list">
                                <?php
                                $summary_items = array(
                                    'enable_signature'        => 'امضا در فاکتور',
                                    'show_user_buttons'       => 'دکمه در حساب کاربری',
                                    'enable_proforma_invoice' => 'پیش‌فاکتور در سبد',
                                    'enable_checkout_map'     => 'نقشه تسویه‌حساب',
                                    'enable_item_list'        => 'لیست اقلام سفارش',
                                    'enable_item_images'      => 'عکس کالا در فاکتور مدرن',
                                    'use_jalali_dates'        => 'تاریخ شمسی',
                                    'enable_official_invoice' => 'فاکتور رسمی',
                                );
                                foreach ( $summary_items as $setting_key => $summary_label ) :
                                    $is_enabled = 'yes' === $this->get_setting( $setting_key );
                                    ?>
                                    <div class="fak-status-item" data-setting="<?php echo esc_attr( $setting_key ); ?>">
                                        <span><?php echo esc_html( $summary_label ); ?></span>
                                        <span class="fak-status-pill <?php echo $is_enabled ? 'is-enabled' : 'is-disabled'; ?>">
                                            <?php echo $is_enabled ? 'فعال' : 'غیرفعال'; ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </aside>

                        <aside class="fak-card fak-settings-card fak-shortcodes-card">
                            <h2 class="fak-card-title">شورت‌کدهای آماده</h2>
                            <p class="fak-section-note">شورت‌کد موردنظر را کپی کنید</p>

                            <div class="fak-row fak-shortcodes-grid">
                                <div class="fak-card fak-shortcode-card">
                                    <div class="fak-shortcode-head">
                                        <div>
                                            <div class="fak-shortcode-title">دکمه فاکتور</div>
                                            <div class="fak-shortcode-desc">در صفحه مشاهده سفارش، بدون ID هم کار می‌کند.</div>
                                        </div>
                                        <button type="button" class="button fak-copy-btn fak-copy-btn--inline" data-target="#fak-sc-invoice">کپی</button>
                                    </div>
                                    <input id="fak-sc-invoice" type="text" readonly class="fak-input" value='[faktorak_invoice_button]' />
                                </div>

                                <div class="fak-card fak-shortcode-card">
                                    <div class="fak-shortcode-head">
                                        <div>
                                            <div class="fak-shortcode-title">دکمه پیش‌فاکتور</div>
                                            <div class="fak-shortcode-desc">از سبد فعلی کاربر یک سفارش «پیش‌فاکتور» می‌سازد.</div>
                                        </div>
                                        <button type="button" class="button fak-copy-btn fak-copy-btn--inline" data-target="#fak-sc-proforma">کپی</button>
                                    </div>
                                    <input id="fak-sc-proforma" type="text" readonly class="fak-input" value='[faktorak_proforma_button]' />
                                </div>

                                <div class="fak-card fak-shortcode-card">
                                    <div class="fak-shortcode-head">
                                        <div>
                                            <div class="fak-shortcode-title">نقشه تسویه‌حساب</div>
                                            <div class="fak-shortcode-desc">پس از انتخاب حالت «نمایش با شورت‌کد»، آن را در صفحه تسویه‌حساب یا ویجت شورت‌کد المنتور قرار دهید.</div>
                                        </div>
                                        <button type="button" class="button fak-copy-btn fak-copy-btn--inline" data-target="#fak-sc-map">کپی</button>
                                    </div>
                                    <input id="fak-sc-map" type="text" readonly class="fak-input" value='[faktorak_checkout_map]' />
                                </div>
                            </div>
                        </aside>

                        <?php if ( ! Faktorak_Pro_Promotion::is_active() ) : ?>
                            <aside class="fak-promo-card">
                                <span class="fak-promo-kicker">نسخهٔ حرفه‌ای فاکتورک پرو</span>
                                <strong class="fak-promo-title">امکانات پیشرفته برای مدیریت سفارش‌ها</strong>
                                <p>فروشگاه خود را بدون نیاز به چند افزونهٔ پراکنده کامل کنید:</p>
                                <ul class="fak-promo-features">
                                    <li><span>قالب‌های حرفه‌ای و رسید حرارتی</span><small>پرو</small></li>
                                    <li><span>رهگیری مرسوله + پیامک خودکار</span><small>پرو</small></li>
                                    <li><span>حمل‌ونقل شرطی شهر، وزن و مبلغ</span><small>پرو</small></li>
                                    <li><span>کارت‌به‌کارت و فاکتور ایمیل خودکار</span><small>پرو</small></li>
                                </ul>
                                <?php if ( ! Faktorak_Pro_Promotion::is_installed() ) : ?>
                                    <div class="fak-promo-coupon">
                                        <span class="fak-promo-coupon-text">هدیه نسخه رایگان: <strong>۲۰٪ تخفیف</strong> خرید پرو</span>
                                        <div class="fak-promo-coupon-row">
                                            <code class="fak-promo-coupon-code">FAKTORAK20</code>
                                            <button type="button" class="button button-small fak-promo-coupon-copy" data-faktorak-copy="FAKTORAK20">کپی کد</button>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <a class="fak-promo-action" href="<?php echo esc_url( Faktorak_Pro_Promotion::action_url() ); ?>"><?php echo esc_html( Faktorak_Pro_Promotion::action_label() ); ?></a>
                            </aside>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="fak-sticky-save">
                    <div class="fak-sticky-save__inner">
                        <span class="fak-save-hint">تغییرات پس از ذخیره اعمال می‌شوند.</span>
                        <?php submit_button( 'ذخیره تغییرات' ); ?>
                    </div>
                </div>
            </form>

            <?php endif; ?>
        </div>
    <?php }

    /* Fields */
    public function logo_url_html() {
        $logo_url = $this->get_setting('logo_url'); ?>
        <div class="fak-logo-uploader<?php echo ! empty( $logo_url ) ? ' has-logo' : ' is-empty'; ?>">
            <div class="fak-logo-main">
                <div class="fak-media-input-row">
                    <input type="text" name="<?php echo esc_attr( self::OPTION_NAME . '[logo_url]' ); ?>" id="logo_url" value="<?php echo esc_attr( $logo_url ); ?>" class="regular-text" placeholder="لینک لوگو را وارد کنید…" />
                    <input type="button" class="button" value="آپلود لوگو" id="upload_logo_button" />
                </div>
                <p class="description">لینک لوگو را وارد کنید یا از دکمه آپلود استفاده کنید.</p>
            </div>

            <div class="fak-media-preview-wrap fak-logo-preview-wrap">
                <?php if ( ! empty( $logo_url ) ) : ?>
                    <img src="<?php echo esc_url( $logo_url ); ?>" alt="لوگو" class="fak-media-preview">
                <?php else : ?>
                    <span class="fak-logo-preview-placeholder">پیش‌نمایش لوگو</span>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    public function sender_name_html()     { echo '<input type="text"  name="' . esc_attr( self::OPTION_NAME . '[sender_name]' ) . '"    value="' . esc_attr( $this->get_setting( 'sender_name' ) ) . '" class="regular-text" />'; }
    public function sender_address_html()  { echo '<textarea rows="3"   name="' . esc_attr( self::OPTION_NAME . '[sender_address]' ) . '" class="large-text">' . esc_textarea( $this->get_setting( 'sender_address' ) ) . '</textarea>'; }
    public function sender_postcode_html() { echo '<input type="text"  name="' . esc_attr( self::OPTION_NAME . '[sender_postcode]' ) . '" value="' . esc_attr( $this->get_setting( 'sender_postcode' ) ) . '" class="regular-text" />'; }
    public function sender_phone_html()    { echo '<input type="text"  name="' . esc_attr( self::OPTION_NAME . '[sender_phone]' ) . '"   value="' . esc_attr( $this->get_setting( 'sender_phone' ) ) . '" class="regular-text" />'; }
    public function sender_email_html()    { echo '<input type="email" name="' . esc_attr( self::OPTION_NAME . '[sender_email]' ) . '"   value="' . esc_attr( $this->get_setting( 'sender_email' ) ) . '" class="regular-text" />'; }
    public function sender_url_html()      { echo '<input type="url"   name="' . esc_attr( self::OPTION_NAME . '[sender_url]' ) . '"     value="' . esc_attr( $this->get_setting( 'sender_url' ) ) . '" class="regular-text" />'; }
    public function admin_note_html()      { echo '<textarea rows="4" name="' . esc_attr( self::OPTION_NAME . '[admin_note]' ) . '" class="large-text">' . esc_textarea( $this->get_setting( 'admin_note' ) ) . '</textarea><p class="description">در صورت فعال بودن «یادداشت‌ها»، این متن در فاکتور کلاسیک، مدرن و رسید حرارتی نمایش داده می‌شود.</p>'; }

    /**
     * فهرست قالب‌های فاکتور. افزونه‌های جانبی (مثل فاکتورک پرو) با فیلتر
     * `faktorak_invoice_template_choices` گزینه اضافه می‌کنند؛ هر گزینه:
     * key => [ 'label' => ..., 'description' => ..., 'edit_url' => ..., 'badge' => ... ]
     */
    public function get_invoice_template_choices() {
        $choices = array(
            'modern'  => array( 'label' => 'قالب مدرن (پیشنهادی)', 'description' => 'نسخه جدید با رابط تمیز و پرینت بهینه.' ),
            'classic' => array( 'label' => 'قالب کلاسیک', 'description' => 'همان قالب قبلی افزونه.' ),
        );
        return $this->normalize_template_choices( apply_filters( 'faktorak_invoice_template_choices', $choices ), $choices );
    }

    /**
     * فهرست قالب‌های برچسب پستی (فیلتر `faktorak_label_template_choices`).
     * بدون افزونه جانبی فقط یک گزینه وجود دارد و هیچ کنترلی نمایش داده نمی‌شود.
     */
    public function get_label_template_choices() {
        $choices = array(
            'standard' => array( 'label' => 'برچسب استاندارد', 'description' => 'همان برچسب پستی افزونه.' ),
        );
        return $this->normalize_template_choices( apply_filters( 'faktorak_label_template_choices', $choices ), $choices );
    }

    /**
     * فهرست قالب‌های فاکتور رسمی (فیلتر `faktorak_official_template_choices`).
     * بدون افزونه جانبی فقط یک گزینه وجود دارد و هیچ کنترلی نمایش داده نمی‌شود.
     */
    public function get_official_template_choices() {
        $choices = array(
            'official' => array( 'label' => 'فاکتور رسمی استاندارد', 'description' => 'همان قالب فاکتور رسمی افزونه.' ),
        );
        return $this->normalize_template_choices( apply_filters( 'faktorak_official_template_choices', $choices ), $choices );
    }

    /**
     * فهرست قالب‌های رسید حرارتی (فیلتر `faktorak_thermal_template_choices`).
     * بدون افزونه جانبی فقط یک گزینه وجود دارد و هیچ کنترلی نمایش داده نمی‌شود.
     */
    public function get_thermal_template_choices() {
        $choices = array(
            'thermal' => array( 'label' => 'رسید حرارتی استاندارد', 'description' => 'همان قالب رسید حرارتی افزونه.' ),
        );
        return $this->normalize_template_choices( apply_filters( 'faktorak_thermal_template_choices', $choices ), $choices );
    }

    private function normalize_template_choices( $choices, $builtin ) {
        $out = array();
        foreach ( (array) $choices as $key => $choice ) {
            $key = sanitize_key( (string) $key );
            if ( '' === $key || ! is_array( $choice ) || empty( $choice['label'] ) ) {
                continue;
            }
            $out[ $key ] = array(
                'label'       => sanitize_text_field( $choice['label'] ),
                'description' => sanitize_text_field( $choice['description'] ?? '' ),
                'edit_url'    => esc_url_raw( $choice['edit_url'] ?? '' ),
                'badge'       => sanitize_text_field( $choice['badge'] ?? '' ),
            );
        }
        // قالب‌های داخلی هیچ‌وقت با فیلتر حذف نمی‌شوند؛ فقط می‌توان به آن‌ها افزود.
        foreach ( $builtin as $key => $choice ) {
            if ( ! isset( $out[ $key ] ) ) {
                $out = array( $key => $choice + array( 'edit_url' => '', 'badge' => '' ) ) + $out;
            }
        }
        return $out;
    }

    /**
     * یک تنظیم را ذخیره و کش داخلی را تازه می‌کند (برای افزونه‌های جانبی).
     */
    public function update_setting( $key, $value ) {
        if ( ! isset( $this->default_settings[ $key ] ) ) {
            return false;
        }
        $settings         = is_array( $this->settings ) ? $this->settings : array();
        $settings[ $key ] = $value;
        $this->settings   = $settings;
        return update_option( self::OPTION_NAME, $settings );
    }

    public function invoice_template_html() {
        // نگه‌داشت سازگاری با مقدار قدیمی template-1
        $current = $this->get_setting( 'invoice_template' );
        if ( 'template-1' === $current ) {
            $current = 'classic';
        }
        $choices = $this->get_invoice_template_choices();
        if ( ! isset( $choices[ $current ] ) ) {
            $current = 'classic';
        }
        $this->render_template_choices( 'invoice_template', 'قالب فاکتور', $choices, $current );
    }

    public function label_template_html() {
        $choices = $this->get_label_template_choices();
        if ( count( $choices ) < 2 ) {
            return; // یک گزینه = انتخابی وجود ندارد؛ کنترل بی‌کار نمایش داده نمی‌شود.
        }
        $current = $this->get_setting( 'label_template' );
        if ( ! isset( $choices[ $current ] ) ) {
            $current = 'standard';
        }
        $this->render_template_choices( 'label_template', 'قالب برچسب پستی', $choices, $current );
    }

    /**
     * فقط وقتی «فاکتور رسمی» روشن است دیده می‌شود (همان data-requires-official
     * که admin-settings.js با تیک زدن/برداشتن سوییچ enable_official_invoice
     * مخفی/آشکار می‌کند)، و فقط وقتی افزونه جانبی گزینه دومی اضافه کرده باشد.
     */
    public function official_template_html() {
        $choices = $this->get_official_template_choices();
        if ( count( $choices ) < 2 ) {
            return;
        }
        $current = $this->get_setting( 'official_template' );
        if ( ! isset( $choices[ $current ] ) ) {
            $current = 'official';
        }
        $enabled = 'yes' === $this->get_setting( 'enable_official_invoice' );
        echo '<div class="fak-official-template" data-requires-official' . ( $enabled ? '' : ' hidden' ) . '>';
        $this->render_template_choices( 'official_template', 'قالب فاکتور رسمی', $choices, $current );
        echo '</div>';
    }

    public function thermal_template_html() {
        $choices = $this->get_thermal_template_choices();
        if ( count( $choices ) < 2 ) {
            return;
        }
        $current = $this->get_setting( 'thermal_template' );
        if ( ! isset( $choices[ $current ] ) ) {
            $current = 'thermal';
        }
        $this->render_template_choices( 'thermal_template', 'قالب رسید حرارتی', $choices, $current );
    }

    private function render_template_choices( $setting_key, $group_label, $choices, $current ) {
        ?>
        <span class="fak-field-label"><?php echo esc_html( $group_label ); ?></span>
        <div class="fak-template-options" role="radiogroup" aria-label="<?php echo esc_attr( $group_label ); ?>">
            <?php foreach ( $choices as $key => $choice ) : ?>
                <label class="fak-template-option">
                    <input type="radio" name="<?php echo esc_attr( self::OPTION_NAME . '[' . $setting_key . ']' ); ?>" value="<?php echo esc_attr( $key ); ?>" <?php checked( $current, $key ); ?>>
                    <span class="fak-template-card">
                        <span class="fak-template-title">
                            <span class="fak-radio-mark"></span>
                            <strong><?php echo esc_html( $choice['label'] ); ?></strong>
                            <?php if ( ! empty( $choice['badge'] ) ) : ?><span class="fak-template-badge"><?php echo esc_html( $choice['badge'] ); ?></span><?php endif; ?>
                        </span>
                        <span class="fak-template-preview" aria-hidden="true"><?php echo $this->get_builtin_template_preview_svg( $setting_key, $key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                        <?php if ( ! empty( $choice['description'] ) ) : ?><span class="fak-template-desc"><?php echo esc_html( $choice['description'] ); ?></span><?php endif; ?>
                        <?php if ( ! empty( $choice['edit_url'] ) ) : ?><a class="fak-template-edit" href="<?php echo esc_url( $choice['edit_url'] ); ?>">✎ ویرایش قالب</a><?php endif; ?>
                    </span>
                </label>
            <?php endforeach; ?>
        </div>
        <?php
    }

    /**
     * کاور SVG مینیاتوری برای قالب‌های داخلی تا کارت‌های پایه و پرو ظاهر یک‌دستی داشته باشند.
     */
    private function get_builtin_template_preview_svg( $setting_key, $key ) {
        if ( 'invoice_template' === $setting_key && 'modern' === $key ) {
            return '<svg viewBox="0 0 180 112" fill="none" xmlns="http://www.w3.org/2000/svg"><rect width="180" height="112" fill="#f8fafc"/><rect x="26" y="8" width="128" height="96" rx="6" fill="#fff" stroke="#e2e8f0"/><rect x="34" y="15" width="112" height="16" rx="4" fill="#eef3fb"/><circle cx="136" cy="23" r="4" fill="#153677"/><rect x="42" y="20" width="38" height="5" rx="2" fill="#153677"/><rect x="34" y="38" width="112" height="9" rx="2" fill="#f1f5f9"/><rect x="34" y="51" width="112" height="7" rx="2" fill="#f8fafc" stroke="#f1f5f9"/><rect x="34" y="62" width="112" height="7" rx="2" fill="#f8fafc" stroke="#f1f5f9"/><rect x="34" y="73" width="112" height="7" rx="2" fill="#f8fafc" stroke="#f1f5f9"/><rect x="34" y="86" width="44" height="10" rx="3" fill="#153677"/></svg>';
        }
        if ( 'invoice_template' === $setting_key && 'classic' === $key ) {
            return '<svg viewBox="0 0 180 112" fill="none" xmlns="http://www.w3.org/2000/svg"><rect width="180" height="112" fill="#f8fafc"/><rect x="26" y="8" width="128" height="96" rx="2" fill="#fff" stroke="#cbd5e1"/><rect x="34" y="15" width="46" height="6" rx="1" fill="#334155"/><rect x="112" y="15" width="34" height="6" rx="1" fill="#94a3b8"/><line x1="34" y1="28" x2="146" y2="28" stroke="#cbd5e1"/><rect x="34" y="34" width="112" height="44" stroke="#cbd5e1" fill="#fff"/><line x1="34" y1="45" x2="146" y2="45" stroke="#e2e8f0"/><line x1="34" y1="56" x2="146" y2="56" stroke="#e2e8f0"/><line x1="34" y1="67" x2="146" y2="67" stroke="#e2e8f0"/><rect x="34" y="85" width="48" height="10" rx="2" fill="#334155"/></svg>';
        }
        if ( 'label_template' === $setting_key && 'standard' === $key ) {
            return '<svg viewBox="0 0 180 112" fill="none" xmlns="http://www.w3.org/2000/svg"><rect width="180" height="112" fill="#f8fafc"/><rect x="22" y="10" width="136" height="92" rx="4" fill="#fff" stroke="#cbd5e1"/><rect x="30" y="18" width="54" height="6" rx="2" fill="#153677"/><rect x="122" y="18" width="26" height="26" rx="3" fill="#f1f5f9" stroke="#cbd5e1"/><rect x="30" y="30" width="80" height="4" rx="2" fill="#94a3b8"/><rect x="30" y="38" width="66" height="4" rx="2" fill="#cbd5e1"/><line x1="30" y1="52" x2="150" y2="52" stroke="#cbd5e1" stroke-dasharray="3 2"/><rect x="30" y="60" width="120" height="32" rx="3" fill="#f8fafc" stroke="#e2e8f0"/><rect x="38" y="68" width="76" height="5" rx="2" fill="#334155"/><rect x="38" y="78" width="96" height="4" rx="2" fill="#94a3b8"/></svg>';
        }
        if ( 'official_template' === $setting_key && 'official' === $key ) {
            return '<svg viewBox="0 0 180 112" fill="none" xmlns="http://www.w3.org/2000/svg"><rect width="180" height="112" fill="#f8fafc"/><rect x="16" y="10" width="148" height="92" rx="2" fill="#fff" stroke="#64748b"/><rect x="24" y="17" width="132" height="14" fill="#f1f5f9" stroke="#cbd5e1"/><rect x="64" y="21" width="52" height="5" rx="1" fill="#1e293b"/><rect x="24" y="36" width="132" height="42" fill="#fff" stroke="#cbd5e1"/><line x1="24" y1="48" x2="156" y2="48" stroke="#cbd5e1"/><line x1="24" y1="60" x2="156" y2="60" stroke="#e2e8f0"/><line x1="90" y1="36" x2="90" y2="78" stroke="#e2e8f0"/><rect x="24" y="84" width="52" height="11" rx="2" fill="#1e293b"/></svg>';
        }
        if ( 'thermal_template' === $setting_key && 'thermal' === $key ) {
            return '<svg viewBox="0 0 180 112" fill="none" xmlns="http://www.w3.org/2000/svg"><rect width="180" height="112" fill="#f8fafc"/><rect x="52" y="8" width="76" height="96" rx="4" fill="#fff" stroke="#cbd5e1"/><rect x="64" y="16" width="52" height="6" rx="2" fill="#153677"/><line x1="60" y1="28" x2="120" y2="28" stroke="#cbd5e1" stroke-dasharray="2 2"/><rect x="60" y="34" width="60" height="5" rx="1" fill="#94a3b8"/><rect x="60" y="44" width="60" height="5" rx="1" fill="#cbd5e1"/><rect x="60" y="54" width="60" height="5" rx="1" fill="#cbd5e1"/><line x1="60" y1="66" x2="120" y2="66" stroke="#cbd5e1" stroke-dasharray="2 2"/><rect x="60" y="72" width="44" height="7" rx="2" fill="#0f172a"/><rect x="70" y="85" width="40" height="12" rx="2" fill="#f1f5f9" stroke="#cbd5e1"/></svg>';
        }
        return '';
    }

    public function signature_url_html() {
        $signature_url = $this->get_setting('signature_url'); ?>
        <div class="fak-signature-uploader<?php echo ! empty( $signature_url ) ? ' has-signature' : ' is-empty'; ?>">
            <div class="fak-signature-main">
                <div class="fak-media-input-row">
                    <input type="text" name="<?php echo esc_attr( self::OPTION_NAME . '[signature_url]' ); ?>" id="signature_url" value="<?php echo esc_attr( $signature_url ); ?>" class="regular-text" placeholder="لینک تصویر امضا/مهر…" />
                    <input type="button" class="button" value="آپلود امضا" id="upload_signature_button" />
                </div>
                <p class="description">لینک تصویر امضا/مهر را وارد کنید یا از دکمه آپلود استفاده کنید. فرمت SVG پشتیبانی می‌شود.</p>
            </div>
            <div class="fak-media-preview-wrap fak-signature-preview-wrap">
                <?php if ( ! empty( $signature_url ) ) : ?>
                    <img src="<?php echo esc_url( $signature_url ); ?>" alt="امضا" class="fak-media-preview">
                <?php else : ?>
                    <span class="fak-media-preview-placeholder">پیش‌نمایش امضا</span>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    /* سوییچرها */
    public function enable_signature_html()        { $this->render_switch('enable_signature',        'نمایش امضا در فاکتور'); }
    public function show_user_buttons_html()       { $this->render_switch('show_user_buttons',       'نمایش دکمه فاکتور در حساب کاربری مشتری'); }
    public function enable_proforma_invoice_html() { $this->render_switch('enable_proforma_invoice', 'نمایش خودکار دکمه «پیش‌فاکتور» در سبد خرید'); }
    public function enable_checkout_map_html()     { $this->render_switch('enable_checkout_map',     'فعال‌سازی نقشه در صفحه تسویه‌حساب'); }
    public function enable_item_list_html()        { $this->render_switch('enable_item_list',        'فعال‌سازی لیست اقلام سفارش'); }
    public function enable_official_invoice_html() { $this->render_switch('enable_official_invoice', 'فعال‌سازی فاکتور رسمی (مالیاتی)'); }
    public function enable_item_images_html()      { $this->render_switch('enable_item_images',      'نمایش عکس کالا در فاکتور مدرن'); }
    public function use_jalali_dates_html()        { $this->render_switch('use_jalali_dates',        'تاریخ شمسی در فاکتور و برچسب'); }

    public function official_invoice_identity_html() {
        $enabled = 'yes' === $this->get_setting( 'enable_official_invoice' );
        ?>
        <div id="fak-official-invoice-identity" class="fak-official-identity" <?php echo $enabled ? '' : 'hidden'; ?>>
            <strong>اطلاعات هویتی فاکتور رسمی</strong>
            <div class="fak-official-identity__grid">
                <label>
                    <span>نام حقوقی شرکت</span>
                    <input type="text" name="<?php echo esc_attr( self::OPTION_NAME . '[company_legal_name]' ); ?>" value="<?php echo esc_attr( $this->get_setting( 'company_legal_name' ) ); ?>" placeholder="مثلاً: شرکت نمونه (سهامی خاص)">
                </label>
                <label>
                    <span>شناسه ملی شرکت</span>
                    <input type="text" name="<?php echo esc_attr( self::OPTION_NAME . '[company_national_id]' ); ?>" value="<?php echo esc_attr( $this->get_setting( 'company_national_id' ) ); ?>" dir="ltr">
                </label>
                <label>
                    <span>کد اقتصادی</span>
                    <input type="text" name="<?php echo esc_attr( self::OPTION_NAME . '[company_economic_code]' ); ?>" value="<?php echo esc_attr( $this->get_setting( 'company_economic_code' ) ); ?>" dir="ltr">
                </label>
                <label>
                    <span>شماره ثبت شرکت</span>
                    <input type="text" name="<?php echo esc_attr( self::OPTION_NAME . '[company_registration_number]' ); ?>" value="<?php echo esc_attr( $this->get_setting( 'company_registration_number' ) ); ?>" dir="ltr">
                </label>
            </div>
            <p>این اطلاعات در سربرگ «فاکتور رسمی» چاپ می‌شود. با فعال‌سازی این گزینه، تب «فاکتور رسمی» نیز در بخش موارد قابل نمایش اضافه می‌شود.</p>
        </div>
        <?php
    }

    public function checkout_map_display_mode_html() {
        $current = $this->get_setting( 'checkout_map_display_mode' );
        if ( ! in_array( $current, array( 'automatic', 'shortcode' ), true ) ) {
            $current = 'automatic';
        }
        ?>
        <div id="fak-checkout-map-display-mode" class="fak-map-display-mode" <?php echo ( 'yes' === $this->get_setting( 'enable_checkout_map' ) ) ? '' : 'hidden'; ?>>
            <strong class="fak-map-display-mode__title">نحوه نمایش نقشه</strong>
            <div class="fak-choice-group" role="radiogroup" aria-label="نحوه نمایش نقشه تسویه‌حساب">
                <label>
                    <input type="radio" name="<?php echo esc_attr( self::OPTION_NAME . '[checkout_map_display_mode]' ); ?>" value="automatic" <?php checked( $current, 'automatic' ); ?>>
                    <span>نمایش خودکار داخل فرم تسویه‌حساب</span>
                </label>
                <label>
                    <input type="radio" name="<?php echo esc_attr( self::OPTION_NAME . '[checkout_map_display_mode]' ); ?>" value="shortcode" <?php checked( $current, 'shortcode' ); ?>>
                    <span>نمایش دستی با شورت‌کد</span>
                </label>
            </div>
            <p class="description">در حالت شورت‌کد، نقشه خودکار نمایش داده نمی‌شود و محل آن را با <code>[faktorak_checkout_map]</code> تعیین می‌کنید.</p>
        </div>
        <?php
    }

    public function thermal_paper_html() {
        $this->render_paper_select(
            'thermal_paper',
            'کاغذ رسید حرارتی',
            'اندازه کاغذی که رسید روی آن چاپ می‌شود. برای برچسب، هر رسید روی یک برگه چاپ می‌شود و اگر بلندتر باشد، کمی ریزتر می‌شود.'
        );
    }

    private function render_paper_select( $key, $title, $description ) {
        $options = faktorak_get_thermal_paper_options();
        $current = $this->get_setting( $key );
        $id      = 'fak_' . $key;
        ?>
        <div class="fak-paper-field">
            <label class="fak-field-label" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $title ); ?></label>
            <select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( self::OPTION_NAME . '[' . $key . ']' ); ?>">
                <?php foreach ( $options as $value => $opt ) : ?>
                    <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current, $value ); ?>><?php echo esc_html( $opt['label'] ); ?></option>
                <?php endforeach; ?>
            </select>
            <p class="description"><?php echo esc_html( $description ); ?></p>
        </div>
        <?php
    }

    public function print_fields_html() {
        $mode = $this->get_setting( 'print_field_mode' );
        if ( ! in_array( $mode, array( 'all', 'selected' ), true ) ) {
            $mode = 'all';
        }

        $templates = array(
            'classic' => 'فاکتور کلاسیک',
            'modern'  => 'فاکتور مدرن',
            'thermal' => 'رسید حرارتی',
            'label'   => 'برچسب پستی',
            'official' => 'فاکتور رسمی',
        );
        $official_enabled = 'yes' === $this->get_setting( 'enable_official_invoice' );
        $text_size        = (string) $this->get_setting( 'print_text_size' );
        if ( ! array_key_exists( $text_size, faktorak_get_print_text_sizes() ) ) {
            $text_size = 'normal';
        }
        $print_bold = 'yes' === $this->get_setting( 'print_bold' ) ? 'yes' : 'no';
        ?>
        <section class="fak-fields-card fak-print-fields fak-settings-section" id="faktorak-print-fields">
            <?php $this->render_section_heading( '۴', 'موارد قابل نمایش در خروجی‌های چاپی', 'مشخص کنید در هر قالب چاپ، چه اطلاعاتی نمایش داده شود.' ); ?>
            <div class="fak-print-look">
                <div class="fak-print-look-text">
                    <strong>اندازه و خوانایی متن چاپ</strong>
                    <span>روی همهٔ قالب‌های فاکتور، برچسب و رسید اثر می‌گذارد. اگر متن چاپ‌شده ریز یا کم‌رنگ است، از اینجا درشت‌ترش کنید.</span>
                </div>
                <div class="fak-print-look-controls">
                    <div class="fak-choice-group" role="radiogroup" aria-label="اندازه متن چاپ">
                        <?php foreach ( faktorak_get_print_text_sizes() as $size_key => $size_info ) : ?>
                            <label><input type="radio" name="<?php echo esc_attr( self::OPTION_NAME . '[print_text_size]' ); ?>" value="<?php echo esc_attr( $size_key ); ?>" <?php checked( $text_size, $size_key ); ?>> <?php echo esc_html( $size_info[0] ); ?></label>
                        <?php endforeach; ?>
                    </div>
                    <label class="fak-print-bold">
                        <input type="hidden" name="<?php echo esc_attr( self::OPTION_NAME . '[print_bold]' ); ?>" value="no">
                        <input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME . '[print_bold]' ); ?>" value="yes" <?php checked( $print_bold, 'yes' ); ?>>
                        <span>چاپ پررنگ (متن مشکی و ضخیم‌تر)</span>
                    </label>
                </div>
            </div>

            <div class="fak-fields-head">
                <div>
                    <span>روی «همه موارد» همه ستون‌ها/اطلاعات مثل قبل نمایش داده می‌شود؛ روی «انتخابی» فقط گزینه‌های تیک‌خورده در هر قالب چاپ می‌شوند.</span>
                    <span>موارد ضروری مانند شماره سند، نام کالا، تعداد و مبلغ نهایی همیشه نمایش داده می‌شوند.</span>
                </div>
                <div class="fak-choice-group" role="radiogroup" aria-label="نوع فیلدهای چاپ">
                    <label><input type="radio" name="<?php echo esc_attr( self::OPTION_NAME . '[print_field_mode]' ); ?>" value="all" <?php checked( $mode, 'all' ); ?>> همه موارد</label>
                    <label><input type="radio" name="<?php echo esc_attr( self::OPTION_NAME . '[print_field_mode]' ); ?>" value="selected" <?php checked( $mode, 'selected' ); ?>> انتخابی</label>
                </div>
            </div>

            <div class="fak-print-fields-toolbar">
                <div class="fak-print-fields-tabs" id="faktorak-print-fields-tabs">
                    <?php $first = true; ?>
                    <?php foreach ( $templates as $tpl_key => $tpl_label ) : ?>
                        <button type="button" class="fak-print-fields-tab<?php echo $first ? ' is-active' : ''; ?>" data-tpl="<?php echo esc_attr( $tpl_key ); ?>" <?php echo ( 'official' === $tpl_key ) ? 'data-requires-official' : ''; ?> <?php echo ( 'official' === $tpl_key && ! $official_enabled ) ? 'hidden' : ''; ?>><?php echo esc_html( $tpl_label ); ?></button>
                        <?php $first = false; ?>
                    <?php endforeach; ?>
                </div>
                <div class="fak-print-fields-actions">
                    <button type="button" class="button button-small" data-fields-action="all" <?php disabled( 'selected' !== $mode ); ?>>انتخاب همه</button>
                    <button type="button" class="button button-small" data-fields-action="none" <?php disabled( 'selected' !== $mode ); ?>>لغو انتخاب همه</button>
                </div>
            </div>

            <?php
            $first = true;
            foreach ( $templates as $tpl_key => $tpl_label ) :
                $fields         = function_exists( 'faktorak_get_print_template_fields' ) ? faktorak_get_print_template_fields( $tpl_key ) : array();
                $selected_key   = 'print_fields_' . $tpl_key;
                $selected_saved = (array) $this->get_setting( $selected_key );
                ?>
                <div class="fak-field-grid fak-print-fields-panel<?php echo $first ? ' is-active' : ''; ?>" data-tpl="<?php echo esc_attr( $tpl_key ); ?>" data-saved-selected="<?php echo esc_attr( wp_json_encode( array_values( $selected_saved ) ) ); ?>" aria-disabled="<?php echo ( 'selected' === $mode ) ? 'false' : 'true'; ?>" <?php echo ( 'official' === $tpl_key ) ? 'data-requires-official' : ''; ?> <?php echo ( 'official' === $tpl_key && ! $official_enabled ) ? 'hidden' : ''; ?>>
                    <?php foreach ( $fields as $field_key => $field_label ) :
                        $is_checked = ( 'selected' === $mode ) ? in_array( $field_key, $selected_saved, true ) : true;
                        ?>
                        <label class="fak-field-chip">
                            <input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME . '[' . $selected_key . '][]' ); ?>" value="<?php echo esc_attr( $field_key ); ?>" <?php checked( $is_checked ); ?> <?php disabled( 'selected' !== $mode ); ?>>
                            <span><?php echo esc_html( $field_label ); ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?php $first = false; ?>
            <?php endforeach; ?>
        </section>
        <?php
    }

    private function render_section_heading( $number, $title, $description ) {
        ?>
        <div class="fak-section-heading">
            <span class="fak-section-number" aria-hidden="true"><?php echo esc_html( $number ); ?></span>
            <div>
                <h2><?php echo esc_html( $title ); ?></h2>
                <p><?php echo esc_html( $description ); ?></p>
            </div>
        </div>
        <?php
    }

    private function render_switch($key, $label){
        $id   = 'fak_' . $key;
        $name = self::OPTION_NAME . '[' . $key . ']';
        $descriptions = array(
            'enable_signature'        => 'تصویر امضا یا مهر فروشنده در فاکتور کلاسیک و مدرن چاپ می‌شود.',
            'show_user_buttons'       => 'دکمه مشاهده فاکتور در صفحه حساب کاربری مشتری اضافه می‌شود.',
            'enable_proforma_invoice' => 'دکمه ساخت پیش‌فاکتور از سبد فعلی مشتری به‌صورت خودکار افزوده می‌شود.',
            'enable_checkout_map'     => 'انتخاب لوکیشن تحویل روی نقشه در صفحه تسویه‌حساب.',
            'enable_item_list'        => 'خروجی لیست مینیمال اقلام سفارش فعال می‌شود.',
            'enable_official_invoice' => 'فیلدهای هویتی شرکت، اطلاعات مالیاتی و تب «فاکتور رسمی» در چاپ اضافه می‌شود.',
            'use_jalali_dates'        => 'تاریخ سفارش و تاریخ چاپ روی فاکتورها و برچسب‌ها به‌صورت شمسی (مثلاً ۱۴۰۵/۰۸/۰۶) چاپ می‌شود. اگر افزونه تاریخ شمسی نصب داری و تاریخ‌ها الان شمسی‌اند، این گزینه را روشن نکن.',
            'enable_item_images'      => 'تصویر کوچک هر کالا کنار نامش در قالب مدرن نمایش داده می‌شود. فقط برای نمایش روی صفحه و PDF مناسب است؛ در چاپ کاغذی جوهر بیشتری می‌برد و در چاپ گروهی چند ده فاکتور، صفحه دیرتر آماده می‌شود. روی قالب حرارتی اثری ندارد.',
        );
        $description = isset( $descriptions[ $key ] ) ? $descriptions[ $key ] : '';

        printf(
            '<label class="fak-switch" for="%1$s"><input id="%1$s" type="checkbox" name="%2$s" value="yes" %3$s /><span class="fak-switch-copy"><span class="label">%4$s</span><span class="fak-switch-desc">%5$s</span></span><span class="track" aria-hidden="true"><span class="thumb"></span></span></label>',
            esc_attr( $id ),
            esc_attr( $name ),
            checked( $this->get_setting( $key ), 'yes', false ),
            esc_html( $label ),
            esc_html( $description )
        );
    }

    /* Helpers */
    public function get_setting( $key ) {
        if ( !isset($this->default_settings[$key]) ) return null;
        return isset( $this->settings[$key] ) ? $this->settings[$key] : $this->default_settings[$key];
    }
}
