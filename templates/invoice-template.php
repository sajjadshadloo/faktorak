<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

$order_id = isset( $_GET['order_id'] ) ? absint( wp_unslash( $_GET['order_id'] ) ) : 0;

// تأیید دسترسی: مدیر فروشگاه یا توکن (nonce) معتبر برای همین سفارش.
$faktorak_token = isset( $_GET['faktorak_token'] ) ? sanitize_text_field( wp_unslash( $_GET['faktorak_token'] ) ) : '';
$faktorak_can_view = current_user_can( 'manage_woocommerce' )
    || current_user_can( 'edit_shop_orders' )
    || ( $order_id && wp_verify_nonce( $faktorak_token, 'faktorak_inv_' . $order_id ) );
if ( ! $faktorak_can_view ) {
    wp_die( esc_html__( 'دسترسی غیرمجاز به فاکتور.', 'faktorak' ), '', array( 'response' => 403 ) );
}

$order    = wc_get_order($order_id);
if ( ! $order ) { wp_die( esc_html__( 'سفارش یافت نشد.', 'faktorak' ) ); }

// پیش‌فاکتور یا فاکتور (دسترسی در بالای همین فایل با nonce/توکن تأیید شده است)
$is_proforma  = ( isset($_GET['is_proforma']) && 'true' === sanitize_key( wp_unslash( $_GET['is_proforma'] ) ) );
if ( ! $is_proforma ) {
    $is_proforma = $order->has_status( 'proforma-invoice' ) || 'proforma' === $order->get_meta( '_faktorak_doc_type' );
}
// این قالب همیشه سند «عادی» است؛ حتی اگر doc_type سفارش رسمی باشد (مثلاً وقتی
// دکمهٔ «مشاهده فاکتور» با print_template=regular باز شده). پس عنوان هم نباید
// «فاکتور رسمی» شود، وگرنه سندی که فیلدهای مالیاتی ندارد خودش را رسمی معرفی می‌کند.
$invoice_title = $is_proforma ? 'پیش فاکتور' : 'فاکتور';

// تنظیمات
$settings         = Faktorak_Shipping_Invoice_Settings::instance();
$logo_url         = $settings->get_setting('logo_url');
$sender_name      = $settings->get_setting('sender_name');
$sender_address   = $settings->get_setting('sender_address');
$sender_postcode  = $settings->get_setting('sender_postcode');
$sender_phone     = $settings->get_setting('sender_phone');
$sender_email     = $settings->get_setting('sender_email');
$sender_url       = $settings->get_setting('sender_url');
$signature_url    = $settings->get_setting('signature_url');
$enable_signature = $settings->get_setting('enable_signature');
$admin_note       = trim( (string) $settings->get_setting( 'admin_note' ) );
$customer_note    = trim( (string) $order->get_customer_note() );

// گیرنده و سفارش
$recipient_name     = $order->get_formatted_billing_full_name();
$recipient_address  = $order->get_billing_address_1()
                        . ( $order->get_billing_address_2() ? '، ' . $order->get_billing_address_2() : '' )
                        . ( $order->get_billing_city() ? '، ' . $order->get_billing_city() : '' );
$recipient_postcode = $order->get_billing_postcode();
$recipient_phone    = $order->get_billing_phone();
$buyer_national_code = faktorak_get_buyer_national_code( $order );
$order_date         = $order->get_date_created() ? faktorak_format_order_date( $order->get_date_created(), 'Y-m-d H:i' ) : '';
$print_date         = faktorak_format_order_date( new WC_DateTime(), 'Y-m-d H:i' );

// back URL (دسترسی در بالای همین فایل با nonce/توکن تأیید شده است)
$context  = isset($_GET['context']) ? sanitize_text_field( wp_unslash( $_GET['context'] ) ) : '';
$back_url = home_url();
if ( $context === 'admin' ) {
    $back_url = $order->get_edit_order_url();
} elseif ( $context === 'user' ) {
    $back_url = wc_get_endpoint_url( 'view-order', $order_id, wc_get_account_endpoint_url( 'orders' ) );
} elseif ( $context === 'proforma' ) {
    $back_url = wc_get_cart_url();
}
$payment_url = '';
if ( ! $order->is_paid() ) {
    $payment_url = faktorak_get_order_payment_url( $order_id, $context ? $context : 'frontend' );
}

// مالیات ووکامرس و مالیات دستی فاکتورک.
$manual_tax_total = (float) $order->get_meta( '_faktorak_manual_tax_amount' );
$tax_total        = (float) $order->get_total_tax() + $manual_tax_total;

// اقلام
$items = $order->get_items();

// نمایش انتخابی فیلدها (تنظیمات > موارد داخل چاپ)
//
// این قالب فقط فاکتور عادی است، پس تمام فیلدها از مجموعهٔ «classic» خوانده
// می‌شوند. فاکتور رسمی قالب اختصاصی خودش (invoice-template-official.php) را
// دارد و فیلدهای مالیاتی/هویتی فقط همان‌جا رندر می‌شوند.
$show_product_id         = faktorak_field_visible( 'classic', 'product_id' );
$show_product_name       = faktorak_field_visible( 'classic', 'product_name' );
$show_price_col          = faktorak_field_visible( 'classic', 'price' );
$show_quantity_col       = faktorak_field_visible( 'classic', 'quantity' );
$show_total_amount_col   = faktorak_field_visible( 'classic', 'total_amount' );
$show_recipient_postcode = faktorak_field_visible( 'classic', 'recipient_postcode' );
$show_recipient_phone    = faktorak_field_visible( 'classic', 'recipient_phone' );
$show_buyer_national_code = faktorak_field_visible( 'classic', 'buyer_national_code' );
$show_discount_row       = faktorak_field_visible( 'classic', 'discount' );
$show_fees_rows          = faktorak_field_visible( 'classic', 'fees' );
$show_shipping_row       = faktorak_field_visible( 'classic', 'shipping' );
$show_notes              = faktorak_field_visible( 'classic', 'notes' );
$show_signature          = faktorak_field_visible( 'classic', 'signature' );
$show_tax_column         = (float) $order->get_total_tax() > 0 && faktorak_field_visible( 'classic', 'tax' );
$show_tax_row            = $tax_total > 0 && faktorak_field_visible( 'classic', 'tax' );
?>
<!DOCTYPE html>
<html dir="rtl" lang="fa-IR">
<head>
  <title><?php echo esc_html($invoice_title); ?> (<?php echo esc_html($order_id); ?>)</title>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">

  <?php wp_print_styles( array( 'faktorak-custom-fonts', 'faktorak-invoice-classic', 'faktorak-invoice-paper' ) ); ?>
  <?php wp_print_head_scripts(); ?>
</head>
<body class="faktorak-scope">
  <div class="template-1 container faktorak-scope">

    <!-- هدر جدید: سه ستونه (بدون لوگو دوستونه می‌شود) -->
    <div class="header-grid<?php echo $logo_url ? '' : ' fak-no-logo'; ?>">
      <!-- اطلاعات فروشگاه -->
      <div class="shop-meta">
        <h1 class="shop-name"><?php echo esc_html( $sender_name ); ?></h1>
        <?php if ( $sender_url ) : ?>
          <div class="line"><span class="title">وب‌سایت:</span><span class="muted"><?php echo esc_html( $sender_url ); ?></span></div>
        <?php endif; ?>
        <?php if ( $sender_email ) : ?>
          <div class="line"><span class="title">ایمیل:</span><span class="muted"><?php echo esc_html( $sender_email ); ?></span></div>
        <?php endif; ?>
        <?php if ( $sender_phone ) : ?>
          <div class="line"><span class="title">تلفن:</span><span class="muted"><?php echo esc_html( $sender_phone ); ?></span></div>
        <?php endif; ?>
      </div>

      <!-- لوگو منعطف — فقط وقتی لوگو تنظیم شده باشد -->
      <?php if ( $logo_url ) : ?>
        <div class="logo-box">
          <img class="faktorak-no-lazy no-lazy" src="<?php echo esc_url( $logo_url ); ?>" alt="لوگوی فروشگاه" loading="eager" decoding="sync" fetchpriority="high" data-no-lazy="1">
        </div>
      <?php endif; ?>

      <!-- متادیتای سفارش -->
      <div class="order-meta">
        <div class="order-title">
          <?php echo esc_html( $invoice_title ); ?>
          <span class="badge">شماره: <?php echo esc_html( $order_id ); ?></span>
        </div>
        <div class="muted">تاریخ سفارش: <?php echo esc_html( $order_date ); ?></div>
        <div class="muted">تاریخ چاپ: <?php echo esc_html( $print_date ); ?></div>
      </div>
    </div>



    <!-- اطلاعات مشتری -->
    <div class="customer-info">
      <div class="component"><span class="title">گیرنده:</span> <span class="content"><?php echo esc_html($recipient_address); ?></span></div>
      <div class="component"><span class="title">نام کامل:</span> <span class="content"><?php echo esc_html($recipient_name); ?></span></div>
      <?php if ( $show_recipient_postcode && $recipient_postcode ) : ?>
        <div class="component"><span class="title">کدپستی:</span> <span class="content"><?php echo esc_html($recipient_postcode); ?></span></div>
      <?php endif; ?>
      <?php if ( $show_recipient_phone && $recipient_phone ) : ?>
        <div class="component"><span class="title">تلفن:</span> <span class="content"><?php echo esc_html($recipient_phone); ?></span></div>
      <?php endif; ?>
      <?php if ( $show_buyer_national_code && $buyer_national_code ) : ?>
        <div class="component"><span class="title">کدملی:</span> <span class="content" dir="ltr"><?php echo esc_html( $buyer_national_code ); ?></span></div>
      <?php endif; ?>
      <div class="component"><span class="title">تاریخ سفارش:</span> <span class="content"><?php echo esc_html($order_date); ?></span></div>
    </div>

    <!-- جدول اقلام -->
    <div class="products-table-wrap">
    <table class="products-table">
      <thead>
        <tr>
          <th class="row">ردیف</th>
          <?php if ( $show_product_id ): ?>
            <th class="id">شناسه</th>
          <?php endif; ?>
          <?php if ( $show_product_name ): ?>
            <th class="product">محصول</th>
          <?php endif; ?>
          <?php if ( $show_price_col ): ?>
            <th class="price">قیمت</th>
          <?php endif; ?>
          <?php if ( $show_tax_column ): ?>
            <th class="tax-amount">مالیات</th>
          <?php endif; ?>
          <?php if ( $show_quantity_col ): ?>
            <th class="quantity">تعداد</th>
          <?php endif; ?>
          <?php if ( $show_total_amount_col ): ?>
            <th class="total-amount">مبلغ کل</th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php
        $i=1;
        foreach ( $items as $item_id => $item ) {
          $product      = $item->get_product();
          $product_name = function_exists( 'faktorak_get_order_item_name_html' ) ? faktorak_get_order_item_name_html( $item ) : esc_html( $item->get_name() );
          $product_id   = $item->get_product_id();
          $quantity     = $item->get_quantity();

          // قیمت ثبت‌شده روی خود سفارش؛ برای قیمت سفارشی فاکتور دستی نیز صحیح است.
          $price        = wc_price( $quantity > 0 ? (float) $item->get_subtotal() / $quantity : (float) $item->get_subtotal() );

          // مالیات و جمع خط
          $tax_value    = floatval($item->get_total_tax());
          $tax          = $tax_value > 0 ? wc_price($tax_value) : '';
          $total        = wc_price($item->get_total());
          ?>
          <tr class="<?php echo esc_attr( ($i % 2 === 0) ? 'even' : 'odd' ); ?>">
            <td data-label="ردیف"><?php echo esc_html($i); ?></td>
            <?php if ( $show_product_id ): ?>
              <td data-label="شناسه"><?php echo esc_html($product_id); ?></td>
            <?php endif; ?>
            <?php if ( $show_product_name ): ?>
              <td data-label="محصول"><?php echo wp_kses_post( $product_name ); ?><?php echo wp_kses_post( faktorak_get_order_item_sku_html( $item, 'classic' ) ); ?></td>
            <?php endif; ?>
            <?php if ( $show_price_col ): ?>
              <td data-label="قیمت"><?php echo wp_kses_post( $price ); ?></td>
            <?php endif; ?>
            <?php if ( $show_tax_column ): ?>
              <td data-label="مالیات"><?php echo wp_kses_post( $tax ); ?></td>
            <?php endif; ?>
            <?php if ( $show_quantity_col ): ?>
              <td data-label="تعداد"><?php echo esc_html($quantity); ?></td>
            <?php endif; ?>
            <?php if ( $show_total_amount_col ): ?>
              <td data-label="مبلغ کل"><?php echo wp_kses_post( $total ); ?></td>
            <?php endif; ?>
          </tr>
          <?php
          $i++;
        } ?>
      </tbody>
    </table>
    </div>

    <div class="profit-wrapper" style="margin:10px 0 16px">
      <div class="total-items"><span class="title">تعداد کل:</span> <span class="content"><?php echo esc_html( (string) count($items) ); ?></span></div>
    </div>

    <!-- جمع‌ها -->
    <table class="total-table">
      <tbody>
        <tr>
          <th class="total">مبلغ کل</th>
          <td class="total"><?php echo wp_kses_post( wc_price( $order->get_subtotal() ) ); ?></td>
        </tr>
        <?php if ( $show_discount_row && floatval( $order->get_discount_total() ) > 0 ): ?>
          <tr>
            <th class="discount">تخفیف</th>
            <td class="discount"><?php echo wp_kses_post( wc_price( $order->get_discount_total() ) ); ?></td>
          </tr>
        <?php endif; ?>
        <?php if ( $show_fees_rows ) : ?>
          <?php foreach ( $order->get_fees() as $fee_item ): ?>
            <?php if ( 'yes' === $fee_item->get_meta( '_faktorak_manual_tax' ) ) { continue; } ?>
            <tr>
              <th class="fee"><?php echo esc_html( $fee_item->get_name() ); ?></th>
              <td class="fee"><?php echo wp_kses_post( wc_price( (float) $fee_item->get_total() ) ); ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
        <?php if ( $show_tax_row ): ?>
          <tr>
            <th class="tax">مالیات</th>
            <td class="tax"><?php echo wp_kses_post( wc_price( $tax_total ) ); ?></td>
          </tr>
        <?php endif; ?>
        <?php if ( $show_shipping_row ) : ?>
        <tr>
          <th class="shipping">هزینه ارسال</th>
          <td class="shipping">
            <?php
              // حفظ سازگاری: اگر عدد هزینه صفر بود، روش را نمایش بده
              $ship_total = floatval($order->get_shipping_total());
              if ( $ship_total > 0 ) {
                  echo wp_kses_post( wc_price( $ship_total ) );
              } else {
                  echo esc_html( $order->get_shipping_method() ?: 'رایگان' );
              }
            ?>
          </td>
        </tr>
        <?php endif; ?>
        <tr>
          <th class="final">مبلغ نهایی</th>
          <td class="final"><?php echo wp_kses_post( wc_price( $order->get_total() ) ); ?></td>
        </tr>
      </tbody>
    </table>

    <?php if ( $show_notes && ( $admin_note || $customer_note ) ) : ?>
      <div class="faktorak-invoice-notes">
        <?php if ( $admin_note ) : ?>
          <p><strong>یادداشت فروشنده:</strong> <?php echo wp_kses_post( nl2br( esc_html( $admin_note ) ) ); ?></p>
        <?php endif; ?>
        <?php if ( $customer_note ) : ?>
          <p><strong>یادداشت مشتری:</strong> <?php echo wp_kses_post( nl2br( esc_html( $customer_note ) ) ); ?></p>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <?php if ( $show_signature && $enable_signature === 'yes' && ! empty( $signature_url ) ) : ?>
      <div class="signature-container">
        <span class="signature-label">امضا:</span>
        <img class="faktorak-no-lazy no-lazy" src="<?php echo esc_url( $signature_url ); ?>" alt="امضا" loading="eager" decoding="sync" data-no-lazy="1">
      </div>
    <?php endif; ?>

  </div>

  <div class="print-buttons">
    <a href="#" class="button" data-faktorak-print="1">چاپ این برگه</a>
    <?php if ( $payment_url ) : ?>
      <a href="<?php echo esc_url($payment_url); ?>" class="button">پرداخت</a>
      <?php faktorak_render_copy_payment_link_button( $payment_url, 'button' ); ?>
    <?php endif; ?>
    <a href="<?php echo esc_url($back_url); ?>" class="button">بازگشت</a>
  </div>
  <?php wp_print_footer_scripts(); ?>
</body>
</html>
