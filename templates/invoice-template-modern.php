<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** دریافت سفارش از querystring */
$order_id = isset( $_GET['order_id'] ) ? absint( wp_unslash( $_GET['order_id'] ) ) : 0;

// تأیید دسترسی: مدیر فروشگاه یا توکن (nonce) معتبر برای همین سفارش.
$faktorak_token = isset( $_GET['faktorak_token'] ) ? sanitize_text_field( wp_unslash( $_GET['faktorak_token'] ) ) : '';
$faktorak_can_view = current_user_can( 'manage_woocommerce' )
    || current_user_can( 'edit_shop_orders' )
    || ( $order_id && wp_verify_nonce( $faktorak_token, 'faktorak_inv_' . $order_id ) );
if ( ! $faktorak_can_view ) {
    wp_die( esc_html__( 'دسترسی غیرمجاز به فاکتور.', 'faktorak' ), '', array( 'response' => 403 ) );
}

$order    = $order_id ? wc_get_order($order_id) : null;
if ( ! $order ) {
    wp_die( esc_html__('سفارش پیدا نشد.', 'faktorak') );
}

$settings = Faktorak_Shipping_Invoice_Settings::instance();

/** اطلاعات فروشگاه از تنظیمات افزونه */
$store = array(
    'logo'     => $settings->get_setting('logo_url'),
    'name'     => $settings->get_setting('sender_name'),
    'address'  => $settings->get_setting('sender_address'),
    'postcode' => $settings->get_setting('sender_postcode'),
    'phone'    => $settings->get_setting('sender_phone'),
    'email'    => $settings->get_setting('sender_email'),
    'url'      => $settings->get_setting('sender_url'),
);

/** نمایشِ «فاکتور فروش / پیش‌فاکتور» (دسترسی در بالای همین فایل با nonce/توکن تأیید شده است) */
$is_proforma = ( isset($_GET['is_proforma']) && 'true' === sanitize_key( wp_unslash( $_GET['is_proforma'] ) ) );
if ( ! $is_proforma ) {
    $is_proforma = $order->has_status( 'proforma-invoice' ) || 'proforma' === $order->get_meta( '_faktorak_doc_type' );
}
// این قالب همیشه سند «عادی» است، پس برچسبش هم نباید «فاکتور رسمی» شود؛
// فاکتور رسمی قالب اختصاصی خودش را دارد.
$badge_text = $is_proforma ? 'پیش‌فاکتور' : 'فاکتور فروش';

/** متادیتای سفارش */
$order_number  = $order->get_order_number();
$order_date    = faktorak_format_order_date( $order->get_date_created(), 'Y/m/d' );
$status_string = $order->is_paid() ? 'پرداخت‌شده' : 'در انتظار پرداخت';

$billing_name  = trim( $order->get_formatted_billing_full_name() );
$billing_phone = $order->get_billing_phone();
$billing_email = $order->get_billing_email();
$shipping_addr = $order->get_formatted_shipping_address() ?: $order->get_formatted_billing_address();
$pay_method    = trim( (string) $order->get_payment_method_title() );
$ship_method   = trim( (string) $order->get_shipping_method() );

/** محاسبات جمع‌ها */
$subtotal   = 0;
$discount   = 0;
foreach ( $order->get_items() as $it ) {
    $subtotal += (float) $it->get_subtotal();
    $discount += (float) $it->get_subtotal() - (float) $it->get_total();
}
$manual_tax_total = (float) $order->get_meta( '_faktorak_manual_tax_amount' );
$tax_total  = (float) $order->get_total_tax() + $manual_tax_total;
$shipping_t = (float) $order->get_shipping_total();
$total      = (float) $order->get_total();

/** QR برای صفحه مشاهده سفارش */
$view_url = wc_get_endpoint_url( 'view-order', $order_id, wc_get_page_permalink('myaccount') );

// نمایش انتخابی فیلدها (تنظیمات > موارد داخل چاپ)
$show_buyer_info        = faktorak_field_visible( 'modern', 'buyer_info' );
$show_shipping_address  = faktorak_field_visible( 'modern', 'shipping_address' );
$show_payment_method    = faktorak_field_visible( 'modern', 'payment_method' );
$show_shipping_method   = faktorak_field_visible( 'modern', 'shipping_method' );
$show_item_unit_price   = faktorak_field_visible( 'modern', 'item_unit_price' );
$show_item_discount     = faktorak_field_visible( 'modern', 'item_discount' );
$show_item_tax          = faktorak_field_visible( 'modern', 'item_tax' );
$show_totals_subtotal   = faktorak_field_visible( 'modern', 'totals_subtotal' );
$show_totals_discount   = faktorak_field_visible( 'modern', 'totals_discount' );
$show_totals_fees       = faktorak_field_visible( 'modern', 'totals_fees' );
$show_totals_tax        = faktorak_field_visible( 'modern', 'totals_tax' );
$show_totals_shipping   = faktorak_field_visible( 'modern', 'totals_shipping' );
$show_notes             = faktorak_field_visible( 'modern', 'notes' );
$show_signature_field   = faktorak_field_visible( 'modern', 'signature' );
$show_qr_footer         = faktorak_field_visible( 'modern', 'qr_footer' );

// این قالب فقط فاکتور عادی (مدرن) است؛ فیلدهای هویتی/مالیاتیِ فاکتور رسمی
// فقط در قالب اختصاصی invoice-template-official.php رندر می‌شوند.

$has_buyer_info    = '' !== trim( (string) $billing_name . (string) $billing_phone . (string) $billing_email . (string) faktorak_get_buyer_national_code( $order ) );
$has_shipping_addr = '' !== trim( wp_strip_all_tags( (string) $shipping_addr ) );
$admin_note        = trim( (string) $settings->get_setting( 'admin_note' ) );
$customer_note     = trim( (string) $order->get_customer_note() );
$signature_url     = trim( (string) $settings->get_setting( 'signature_url' ) );
$has_notes         = $show_notes && ( '' !== $admin_note || '' !== $customer_note );
$has_signature     = $show_signature_field
    && 'yes' === $settings->get_setting( 'enable_signature' )
    && '' !== $signature_url;
?>
<!DOCTYPE html>
<html dir="rtl" lang="fa-IR">
<head>
  <title><?php echo esc_html( $badge_text ); ?> (<?php echo esc_html( $order_number ); ?>)</title>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <?php wp_print_styles( array( 'faktorak-custom-fonts', 'faktorak-invoice-modern', 'faktorak-invoice-paper' ) ); ?>
  <?php wp_print_head_scripts(); ?>
</head>
<body class="faktorak-scope">
<div class="faktorak-scope">
  <div class="faktorak-invoice" dir="rtl">
    <!-- اکشن‌ها (نمایش؛ در چاپ مخفی) -->
    <div class="fak-actions">
      <button type="button" class="fak-btn" data-faktorak-print="1">چاپ فاکتور</button>
      <?php
      // دسترسی در بالای همین فایل با nonce/توکن تأیید شده است.
      $context  = isset($_GET['context']) ? sanitize_text_field(wp_unslash($_GET['context'])) : '';
      $referrer = isset($_GET['referrer']) ? esc_url_raw(wp_unslash($_GET['referrer'])) : '';
      $payment_url = '';
      if ( ! $order->is_paid() ) {
          $payment_url = faktorak_get_order_payment_url( $order_id, $context ? $context : 'frontend' );
      }
      if ($context === 'admin') {
          $back_url = $order->get_edit_order_url();
      } elseif ($referrer) {
          $back_url = $referrer;
      } else {
          $back_url = wc_get_endpoint_url( 'view-order', $order_id, wc_get_page_permalink('myaccount') );
      }
      ?>
      <?php if ( $payment_url ) : ?>
      <a href="<?php echo esc_url($payment_url); ?>" class="fak-btn">پرداخت</a>
      <?php faktorak_render_copy_payment_link_button( $payment_url, 'fak-btn outline' ); ?>
      <?php endif; ?>
      <a href="<?php echo esc_url($back_url); ?>" class="fak-btn outline">بازگشت</a>
    </div>

    <!-- هدر -->
    <div class="fak-header">
      <div class="fak-brand">
        <?php if ( ! empty($store['logo']) ): ?>
          <img class="fak-logo faktorak-no-lazy no-lazy" src="<?php echo esc_url($store['logo']); ?>" alt="<?php echo esc_attr($store['name']); ?>" loading="eager" decoding="sync" fetchpriority="high" data-no-lazy="1">
        <?php endif; ?>
        <div class="fak-store">
          <?php if ( $store['name'] ) : ?>
            <h1><?php echo esc_html( $store['name'] ); ?></h1>
          <?php endif; ?>
          <div class="meta">
            <?php
              $host = $store['url'] ? wp_parse_url($store['url'], PHP_URL_HOST) : '';
              $line1 = array_filter([$store['address']]);
              $line2 = array_filter([
                  $store['postcode'] ? 'کدپستی ' . $store['postcode'] : '',
                  $store['phone'],
                  $store['email'],
                  $host
              ]);
              echo esc_html( implode(' | ', $line1) );
              if ( $line1 ) {
                  echo '<br>';
              }
              echo esc_html( implode(' | ', $line2) );
            ?>
          </div>
        </div>
      </div>
      <div class="fak-invoice-id">
        <div class="badge"><?php echo esc_html($badge_text); ?></div>
        <h2># <?php echo esc_html( $order_number ); ?></h2>
        <div class="meta">تاریخ: <?php echo esc_html( $order_date ); ?> &nbsp; | &nbsp; وضعیت پرداخت: <?php echo esc_html( $status_string ); ?></div>
      </div>
    </div>

    <div class="fak-brand-hr"></div>

    <!-- کارت‌ها -->
    <div class="fak-cards">
      <?php
      // کدملی کارت خریدار را مستقل از «اطلاعات خریدار» نشان می‌دهد؛ اگر فقط همین انتخاب شده باشد، کارت هم می‌آید.
      $buyer_national_code = faktorak_get_buyer_national_code( $order );
      $show_national_code  = $buyer_national_code && faktorak_field_visible( 'modern', 'buyer_national_code' );
      ?>
      <?php if ( ( $show_buyer_info && $has_buyer_info ) || $show_national_code ) : ?>
      <div class="fak-card">
        <h3>اطلاعات خریدار</h3>
        <?php if ( $show_buyer_info && $billing_name ) : ?><div class="row">نام: <?php echo esc_html( $billing_name ); ?></div><?php endif; ?>
        <?php if ( $show_buyer_info && $billing_phone ) : ?><div class="row">موبایل: <?php echo esc_html( $billing_phone ); ?></div><?php endif; ?>
        <?php if ( $show_national_code ) : ?><div class="row">کدملی: <span dir="ltr"><?php echo esc_html( $buyer_national_code ); ?></span></div><?php endif; ?>
        <?php if ( $show_buyer_info && $billing_email ) : ?><div class="row">ایمیل: <?php echo esc_html( $billing_email ); ?></div><?php endif; ?>
      </div>
      <?php endif; ?>
      <?php if ( $show_shipping_address && $has_shipping_addr ) : ?>
      <div class="fak-card">
        <h3>آدرس ارسال</h3>
        <div class="row"><?php echo wp_kses_post( nl2br( $shipping_addr ) ); ?></div>
      </div>
      <?php endif; ?>
      <div class="fak-card">
        <h3>خلاصه سفارش</h3>
        <?php if ( $show_payment_method && $pay_method ) : ?>
          <div class="row">روش پرداخت: <?php echo esc_html( $pay_method ); ?></div>
        <?php endif; ?>
        <?php if ( $show_shipping_method && $ship_method ) : ?>
          <div class="row">روش ارسال: <?php echo esc_html( $ship_method ); ?></div>
        <?php endif; ?>
        <div class="row">تاریخ ثبت: <?php echo esc_html( $order_date ); ?></div>
      </div>
    </div>

    <!-- یادداشت و امضا -->
    <?php if ( $has_notes || $has_signature ) : ?>
    <div class="fak-summary">
      <?php if ( $has_notes ) : ?>
      <div class="fak-note">
        <?php if ( $admin_note ) : ?>
          <strong>یادداشت فروشنده:</strong>
          <div><?php echo wp_kses_post( nl2br( esc_html( $admin_note ) ) ); ?></div>
        <?php endif; ?>
        <?php if ( $customer_note ) : ?>
          <?php if ( $admin_note ) : ?><hr style="border:none;border-top:1px dashed #d1d5db;margin:10px 0;"><?php endif; ?>
          <strong>یادداشت مشتری:</strong>
          <div><?php echo wp_kses_post( nl2br( esc_html( $customer_note ) ) ); ?></div>
        <?php endif; ?>
      </div>
      <?php endif; ?>
      <?php if ( $has_signature ) : ?>
      <div class="fak-stamp">
        <img class="faktorak-no-lazy no-lazy" src="<?php echo esc_url( $signature_url ); ?>" alt="امضا/مهر" loading="eager" decoding="sync" data-no-lazy="1">
        <div class="cap">امضا و مهر فروشنده</div>
      </div>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- جدول اقلام -->
    <div class="fak-items-wrap">
    <table class="fak-items">
      <thead>
        <tr>
          <th style="width:40%">شرح کالا</th>
          <th>تعداد</th>
          <?php if ( $show_item_unit_price ) : ?><th>قیمت واحد</th><?php endif; ?>
          <?php if ( $show_item_discount ) : ?><th>تخفیف</th><?php endif; ?>
          <?php if ( $show_item_tax ) : ?><th>مالیات</th><?php endif; ?>
          <th>قیمت کل</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ( $order->get_items() as $item_id => $item ):
          $name       = function_exists( 'faktorak_get_order_item_name_html' ) ? faktorak_get_order_item_name_html( $item ) : esc_html( $item->get_name() );
          $qty        = max(1, (int) $item->get_quantity());
          $unit_price = (float) $item->get_subtotal() / $qty;
          $line_total = (float) $item->get_total();
          $line_tax   = (float) $item->get_total_tax();
          $line_disc  = (float) $item->get_subtotal() - (float) $item->get_total();
          $meta_html  = function_exists( 'faktorak_is_custom_order_item' ) && faktorak_is_custom_order_item( $item )
            ? ''
            : wc_display_item_meta( $item, array( 'echo' => false, 'separator' => ' | ' ) );
        ?>
        <tr>
          <td class="text-right">
            <?php $fak_item_image = faktorak_get_order_item_image_html( $item ); ?>
            <div class="fak-item-cell<?php echo $fak_item_image ? ' has-image' : ''; ?>">
              <?php echo wp_kses_post( $fak_item_image ); ?>
              <div class="fak-item-body">
                <?php echo wp_kses_post( $name ); ?>
                <?php echo wp_kses_post( faktorak_get_order_item_sku_html( $item, 'modern' ) ); ?>
                <?php if ( $meta_html ): ?>
                  <div style="color:var(--fak-muted); font-size:12px; margin-top:4px"><?php echo wp_kses_post( $meta_html ); ?></div>
                <?php endif; ?>
              </div>
            </div>
          </td>
          <td><?php echo esc_html( wc_format_decimal($qty, 0) ); ?></td>
          <?php if ( $show_item_unit_price ) : ?>
          <td><?php echo wp_kses_post( wc_price($unit_price, array('currency' => $order->get_currency())) ); ?></td>
          <?php endif; ?>
          <?php if ( $show_item_discount ) : ?>
          <td>
            <?php
            if ( $line_disc ) {
                echo wp_kses_post( wc_price( $line_disc, array( 'currency' => $order->get_currency() ) ) );
            } else {
                echo '0';
            }
            ?>
          </td>
          <?php endif; ?>
          <?php if ( $show_item_tax ) : ?>
          <td>
            <?php
            if ( $line_tax ) {
                echo wp_kses_post( wc_price( $line_tax, array( 'currency' => $order->get_currency() ) ) );
            } else {
                echo '0';
            }
            ?>
          </td>
          <?php endif; ?>
          <td><?php echo wp_kses_post( wc_price($line_total + $line_tax, array('currency' => $order->get_currency())) ); ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    </div>

    <!-- جمع کل -->
    <div class="fak-total">
      <div class="spacer"></div>
      <div class="box">
        <?php if ( $show_totals_subtotal ) : ?>
        <div class="row"><div>جمع جزء</div><div><?php echo wp_kses_post( wc_price($subtotal, array('currency'=>$order->get_currency())) ); ?></div></div>
        <?php endif; ?>
        <?php if ( $show_totals_discount && $discount > 0 ) : ?>
        <div class="row"><div>تخفیف</div><div><?php echo wp_kses_post( wc_price($discount, array('currency'=>$order->get_currency())) ); ?></div></div>
        <?php endif; ?>
        <?php if ( $show_totals_fees ) : ?>
          <?php foreach ( $order->get_fees() as $fee_item ) : ?>
            <?php if ( 'yes' === $fee_item->get_meta( '_faktorak_manual_tax' ) ) { continue; } ?>
            <div class="row"><div><?php echo esc_html( $fee_item->get_name() ); ?></div><div><?php echo wp_kses_post( wc_price( (float) $fee_item->get_total(), array( 'currency' => $order->get_currency() ) ) ); ?></div></div>
          <?php endforeach; ?>
        <?php endif; ?>
        <?php if ( $show_totals_tax && $tax_total > 0 ) : ?>
        <div class="row"><div>مالیات</div><div><?php echo wp_kses_post( wc_price($tax_total, array('currency'=>$order->get_currency())) ); ?></div></div>
        <?php endif; ?>
        <?php if ( $show_totals_shipping ) : ?>
        <div class="row"><div>هزینه ارسال</div><div><?php echo wp_kses_post( wc_price($shipping_t, array('currency'=>$order->get_currency())) ); ?></div></div>
        <?php endif; ?>
        <div class="row total"><div>مبلغ قابل پرداخت</div><div><?php echo wp_kses_post( wc_price($total, array('currency'=>$order->get_currency())) ); ?></div></div>
      </div>
    </div>

    <!-- فوتر -->
    <div class="fak-footer">
      <?php if ( $show_qr_footer ) : ?>
      <div class="fak-qr">
        <div class="faktorak-qr" data-qr="<?php echo esc_attr( esc_url( $view_url ) ); ?>" data-qr-size="92"></div>
        <div>
          <div style="font-weight:600; margin-bottom:6px">پیگیری سفارش</div>
          <div class="meta">برای مشاهده جزئیات سفارش، QR را اسکن کنید یا به لینک سفارش مراجعه کنید.</div>
        </div>
      </div>
      <?php endif; ?>
      <div class="fak-thanks">
        از خرید شما سپاسگزاریم 🌿
        <?php if ( $store['phone'] ) : ?>
          <br>هر پرسشی داشتید با پشتیبانی تماس بگیرید: <?php echo esc_html( $store['phone'] ); ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php wp_print_footer_scripts(); ?>
</body>
</html>
