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
$is_proforma = ( isset($_GET['is_proforma']) && 'true' === sanitize_key( wp_unslash( $_GET['is_proforma'] ) ) );
if ( ! $is_proforma ) {
    $is_proforma = $order->has_status( 'proforma-invoice' ) || 'proforma' === $order->get_meta( '_faktorak_doc_type' );
}
// رسید حرارتی همیشه سند «عادی» است و عنوانش هم نباید «فاکتور رسمی» شود.
$invoice_title = $is_proforma ? 'پیش فاکتور' : 'فاکتور';
$print_page_title = 'پرینت حرارتی';

// تنظیمات فروشنده
$settings       = Faktorak_Shipping_Invoice_Settings::instance();
$sender_name    = $settings->get_setting('sender_name');
$sender_address = $settings->get_setting('sender_address');
$sender_phone   = $settings->get_setting('sender_phone');
$admin_note     = trim( (string) $settings->get_setting( 'admin_note' ) );
$signature_url  = trim( (string) $settings->get_setting( 'signature_url' ) );

// گیرنده و سفارش
$recipient_name    = $order->get_formatted_billing_full_name();
$recipient_address = $order->get_billing_address_1()
                       . ( $order->get_billing_address_2() ? '، ' . $order->get_billing_address_2() : '' )
                       . ( $order->get_billing_city() ? '، ' . $order->get_billing_city() : '' );
$recipient_postcode = $order->get_billing_postcode();
$recipient_phone    = $order->get_billing_phone();
$order_date         = $order->get_date_created() ? faktorak_format_order_date( $order->get_date_created(), 'Y-m-d' ) : '';
$payment_method     = $order->get_payment_method_title();
$shipping_method    = $order->get_shipping_method();
$shipping_total     = floatval( $order->get_shipping_total() );
$customer_note      = trim( (string) $order->get_customer_note() );

// URL بازگشت (دسترسی در بالای همین فایل با nonce/توکن تأیید شده است)
$context  = isset($_GET['context']) ? sanitize_key( wp_unslash( $_GET['context'] ) ) : '';
$back_url = home_url();
if ( $context === 'admin' ) {
    $back_url = $order->get_edit_order_url();
} elseif ( $context === 'user' ) {
    $back_url = wc_get_endpoint_url( 'view-order', $order_id, wc_get_account_endpoint_url( 'orders' ) );
}

$items       = $order->get_items();
$items_count = 0;
foreach ( $items as $item ) {
    $items_count += (int) $item->get_quantity();
}

$faktorak_thermal_money = static function ( $amount ) {
    return number_format_i18n( (float) $amount, 0 );
};

// نمایش انتخابی فیلدها (تنظیمات > موارد داخل چاپ)
$show_seller_contact  = faktorak_field_visible( 'thermal', 'seller_contact' );
$show_buyer_address   = faktorak_field_visible( 'thermal', 'buyer_address' );
$show_buyer_phone     = faktorak_field_visible( 'thermal', 'buyer_phone' );
$show_item_unit_price = faktorak_field_visible( 'thermal', 'item_unit_price' );
$show_discount_row    = faktorak_field_visible( 'thermal', 'discount' );
$show_fees_rows       = faktorak_field_visible( 'thermal', 'fees' );
$show_tax_row         = faktorak_field_visible( 'thermal', 'tax' );
$show_shipping_row    = faktorak_field_visible( 'thermal', 'shipping' );
$show_payment_method  = faktorak_field_visible( 'thermal', 'payment_method' );
$show_notes           = faktorak_field_visible( 'thermal', 'notes' );
$manual_tax_total     = (float) $order->get_meta( '_faktorak_manual_tax_amount' );
$tax_total            = (float) $order->get_total_tax() + $manual_tax_total;

// این قالب فقط رسید حرارتیِ عادی است؛ فیلدهای هویتی/مالیاتیِ فاکتور رسمی
// فقط در قالب اختصاصی invoice-template-official.php رندر می‌شوند.
?>
<!DOCTYPE html>
<html dir="rtl" lang="fa-IR">
<head>
  <title><?php echo esc_html($print_page_title); ?> (<?php echo esc_html($order_id); ?>)</title>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <?php wp_print_styles( array( 'faktorak-custom-fonts', 'faktorak-invoice-thermal' ) ); ?>
  <?php wp_print_head_scripts(); ?>
</head>
<body class="faktorak-scope">

  <div class="fak-thermal-receipt faktorak-scope">

    <div class="fak-thermal-header">
      <div class="fak-thermal-shop"><?php echo esc_html( $sender_name ); ?></div>
      <div class="fak-thermal-meta">
        <span>شماره <?php echo esc_html( $invoice_title ); ?>: <?php echo esc_html( $order->get_order_number() ); ?></span>
        <span class="sep">-</span>
        <span>تاریخ: <?php echo esc_html( $order_date ); ?></span>
      </div>
      <?php if ( $show_seller_contact && ( $sender_address || $sender_phone ) ) : ?>
        <div class="fak-thermal-seller">
          <?php echo esc_html( $sender_address ); ?><?php echo ( $sender_address && $sender_phone ) ? ' | ' : ''; ?><?php echo esc_html( $sender_phone ); ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="fak-thermal-buyer">
      <div><strong>خریدار:</strong> <?php echo esc_html( $recipient_name ); ?></div>
      <?php if ( $show_buyer_address && $recipient_address ) : ?>
        <div><strong>نشانی:</strong> <?php echo esc_html( $recipient_address ); ?><?php if ( $recipient_postcode ) : ?> <strong>کد پستی:</strong> <?php echo esc_html( $recipient_postcode ); ?><?php endif; ?></div>
      <?php endif; ?>
      <?php if ( $show_buyer_phone && $recipient_phone ) : ?>
        <div><strong>تلفن:</strong> <?php echo esc_html( $recipient_phone ); ?></div>
      <?php endif; ?>
    </div>

    <table class="fak-thermal-items">
      <thead>
        <tr>
          <th class="col-name">عنوان</th>
          <th class="col-qty">تعداد</th>
          <?php if ( $show_item_unit_price ) : ?><th class="col-price">مبلغ واحد<br>(تومان)</th><?php endif; ?>
          <th class="col-total">مبلغ کل<br>(تومان)</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ( $items as $item ) :
          $quantity   = (int) $item->get_quantity();
          $line_total = floatval( $item->get_total() );
          $unit_price = $quantity > 0 ? $line_total / $quantity : $line_total;
          ?>
          <tr>
            <td class="col-name"><?php echo function_exists( 'faktorak_get_order_item_name_html' ) ? wp_kses_post( faktorak_get_order_item_name_html( $item ) ) : esc_html( $item->get_name() ); ?><?php echo wp_kses_post( faktorak_get_order_item_sku_html( $item, 'thermal' ) ); ?></td>
            <td class="col-qty"><?php echo esc_html( $quantity ); ?></td>
            <?php if ( $show_item_unit_price ) : ?><td class="col-price"><?php echo esc_html( $faktorak_thermal_money( $unit_price ) ); ?></td><?php endif; ?>
            <td class="col-total"><?php echo esc_html( $faktorak_thermal_money( $line_total ) ); ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <table class="fak-thermal-summary">
      <tbody>
        <tr>
          <th>مجموع:</th>
          <td class="qty-cell"><?php echo esc_html( $items_count ); ?></td>
          <td><?php echo esc_html( $faktorak_thermal_money( $order->get_subtotal() ) ); ?></td>
        </tr>
        <?php if ( $show_discount_row && floatval( $order->get_total_discount() ) > 0 ) : ?>
          <tr>
            <th>تخفیف:</th>
            <td colspan="2"><?php echo esc_html( $faktorak_thermal_money( $order->get_total_discount() ) ); ?></td>
          </tr>
        <?php endif; ?>
        <?php if ( $show_fees_rows ) : ?>
          <?php foreach ( $order->get_fees() as $fee_item ) : ?>
            <?php if ( 'yes' === $fee_item->get_meta( '_faktorak_manual_tax' ) ) { continue; } ?>
            <tr>
              <th><?php echo esc_html( $fee_item->get_name() ); ?>:</th>
              <td colspan="2"><?php echo esc_html( $faktorak_thermal_money( $fee_item->get_total() ) ); ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
        <?php if ( $show_tax_row && $tax_total > 0 ) : ?>
          <tr>
            <th>مالیات:</th>
            <td colspan="2"><?php echo esc_html( $faktorak_thermal_money( $tax_total ) ); ?></td>
          </tr>
        <?php endif; ?>
        <?php if ( $show_shipping_row ) : ?>
        <tr>
          <th>حمل و نقل:</th>
          <td colspan="2" class="shipping-cell">
            <?php
            if ( $shipping_total > 0 ) {
                echo esc_html( $faktorak_thermal_money( $shipping_total ) );
                if ( $shipping_method ) {
                    echo ' <span class="method">(' . esc_html( $shipping_method ) . ')</span>';
                }
            } else {
                echo esc_html( $shipping_method ?: 'رایگان' );
            }
            ?>
          </td>
        </tr>
        <?php endif; ?>
        <tr class="final-row">
          <th>قیمت نهایی:</th>
          <td colspan="2"><?php echo esc_html( $faktorak_thermal_money( $order->get_total() ) ); ?></td>
        </tr>
        <?php if ( $show_payment_method && $payment_method ) : ?>
          <tr class="payment-row">
            <th>روش پرداخت:</th>
            <td colspan="2"><?php echo esc_html( $payment_method ); ?></td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>

    <?php if ( $show_notes && $customer_note ) : ?>
      <div class="fak-thermal-note"><strong>یادداشت مشتری:</strong> <?php echo wp_kses_post( nl2br( esc_html( $customer_note ) ) ); ?></div>
    <?php endif; ?>

    <?php if ( $show_notes && $admin_note ) : ?>
      <div class="fak-thermal-footer"><?php echo wp_kses_post( nl2br( esc_html( $admin_note ) ) ); ?></div>
    <?php endif; ?>


  </div>

  <div class="print-buttons">
    <a href="#" class="button" data-faktorak-print="1">پرینت</a>
    <a href="<?php echo esc_url( $back_url ); ?>" class="button secondary">بازگشت</a>
  </div>

  <?php wp_print_footer_scripts(); ?>
</body>
</html>
