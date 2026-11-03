<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$order_id = isset( $_GET['order_id'] ) ? absint( wp_unslash( $_GET['order_id'] ) ) : 0;
$token    = isset( $_GET['faktorak_token'] ) ? sanitize_text_field( wp_unslash( $_GET['faktorak_token'] ) ) : '';
$can_view = current_user_can( 'manage_woocommerce' )
    || current_user_can( 'edit_shop_orders' )
    || ( $order_id && wp_verify_nonce( $token, 'faktorak_inv_' . $order_id ) );

if ( ! $can_view ) {
    wp_die( esc_html__( 'دسترسی غیرمجاز به فاکتور.', 'faktorak' ), '', array( 'response' => 403 ) );
}

$order = $order_id ? wc_get_order( $order_id ) : null;
if ( ! $order ) {
    wp_die( esc_html__( 'سفارش یافت نشد.', 'faktorak' ) );
}

$settings = Faktorak_Shipping_Invoice_Settings::instance();
$currency = $order->get_currency();
$price    = static function ( $amount ) use ( $currency ) {
    return wc_price( (float) $amount, array( 'currency' => $currency ) );
};

$seller = array(
    'logo'          => trim( (string) $settings->get_setting( 'logo_url' ) ),
    'display_name'  => trim( (string) $settings->get_setting( 'sender_name' ) ),
    'legal_name'    => trim( (string) $settings->get_setting( 'company_legal_name' ) ),
    'national_id'   => trim( (string) $settings->get_setting( 'company_national_id' ) ),
    'economic_code' => trim( (string) $settings->get_setting( 'company_economic_code' ) ),
    'registration'  => trim( (string) $settings->get_setting( 'company_registration_number' ) ),
    'address'       => trim( (string) $settings->get_setting( 'sender_address' ) ),
    'postcode'      => trim( (string) $settings->get_setting( 'sender_postcode' ) ),
    'phone'         => trim( (string) $settings->get_setting( 'sender_phone' ) ),
    'email'         => trim( (string) $settings->get_setting( 'sender_email' ) ),
);
if ( '' === $seller['legal_name'] ) {
    $seller['legal_name'] = $seller['display_name'];
}

// نشانی خریدار به‌صورت یک خطِ فشرده ساخته می‌شود، نه get_formatted_billing_address()؛
// آن تابع خروجی چندخطی (<br/>) می‌دهد و نام و کدپستی را هم تکرار می‌کند، در حالی
// که این دو ستون جداگانهٔ خودشان را دارند و در نتیجه کارت بی‌دلیل بلند می‌شد.
$buyer_state  = '';
$buyer_states = WC()->countries->get_states( $order->get_billing_country() );
if ( is_array( $buyer_states ) ) {
    $buyer_state_code = $order->get_billing_state();
    $buyer_state      = isset( $buyer_states[ $buyer_state_code ] ) ? $buyer_states[ $buyer_state_code ] : $buyer_state_code;
}

$buyer_address_parts = array_filter(
    array_map(
        'trim',
        array(
            (string) $buyer_state,
            (string) $order->get_billing_city(),
            (string) $order->get_billing_address_1(),
            (string) $order->get_billing_address_2(),
        )
    ),
    static function ( $part ) {
        return '' !== $part;
    }
);

$buyer = array(
    'name'          => trim( (string) $order->get_formatted_billing_full_name() ),
    'address'       => implode( '، ', $buyer_address_parts ),
    'postcode'      => trim( (string) $order->get_billing_postcode() ),
    'phone'         => trim( (string) $order->get_billing_phone() ),
    'email'         => trim( (string) $order->get_billing_email() ),
    'national_id'   => faktorak_get_buyer_national_code( $order ),
    'economic_code' => trim( (string) $order->get_meta( '_faktorak_buyer_economic_code' ) ),
);

$order_number = faktorak_get_invoice_number( $order );
$order_date   = $order->get_date_created() ? faktorak_format_order_date( $order->get_date_created(), 'Y/m/d' ) : '';
$serial       = trim( (string) $order->get_meta( '_faktorak_tax_serial_number' ) );
$status       = wc_get_order_status_name( $order->get_status() );
$payment      = trim( (string) $order->get_payment_method_title() );
$shipping     = trim( (string) $order->get_shipping_method() );
$transaction  = trim( (string) $order->get_transaction_id() );
$completed_at = $order->get_date_completed() ? faktorak_format_order_date( $order->get_date_completed(), 'Y/m/d - H:i' ) : '';

$subtotal           = 0.0;
$item_discount      = 0.0;
$manual_discount    = 0.0;
$manual_tax         = (float) $order->get_meta( '_faktorak_manual_tax_amount' );
$tax_total          = (float) $order->get_total_tax() + $manual_tax;
$shipping_total     = (float) $order->get_shipping_total();
$other_fees         = array();
$quantity_total     = 0.0;

foreach ( $order->get_items() as $item ) {
    $subtotal      += (float) $item->get_subtotal();
    $item_discount += max( 0, (float) $item->get_subtotal() - (float) $item->get_total() );
    $quantity_total += (float) $item->get_quantity();
}

foreach ( $order->get_fees() as $fee ) {
    if ( 'yes' === $fee->get_meta( '_faktorak_manual_tax' ) ) {
        continue;
    }

    $fee_total = (float) $fee->get_total();
    if ( 'yes' === $fee->get_meta( '_faktorak_manual_discount' ) || $fee_total < 0 ) {
        $manual_discount += abs( $fee_total );
        continue;
    }

    if ( 0.0 !== $fee_total ) {
        $other_fees[] = array(
            'name'  => $fee->get_name(),
            'total' => $fee_total,
        );
    }
}

$discount_total = $item_discount + $manual_discount;
$admin_note      = trim( (string) $settings->get_setting( 'admin_note' ) );
$customer_note   = trim( (string) $order->get_customer_note() );
$signature_url   = trim( (string) $settings->get_setting( 'signature_url' ) );
$show_tax        = faktorak_field_visible( 'official', 'tax_breakdown' );
$show_notes      = faktorak_field_visible( 'official', 'notes' ) && ( $admin_note || $customer_note );
$show_signature  = faktorak_field_visible( 'official', 'signature' )
    && 'yes' === $settings->get_setting( 'enable_signature' )
    && '' !== $signature_url;

$context  = isset( $_GET['context'] ) ? sanitize_key( wp_unslash( $_GET['context'] ) ) : '';
$referrer = isset( $_GET['referrer'] ) ? esc_url_raw( wp_unslash( $_GET['referrer'] ) ) : '';
if ( 'admin' === $context ) {
    $back_url = $order->get_edit_order_url();
} elseif ( $referrer ) {
    $back_url = $referrer;
} else {
    $back_url = wc_get_endpoint_url( 'view-order', $order_id, wc_get_page_permalink( 'myaccount' ) );
}
$payment_url = $order->is_paid() ? '' : faktorak_get_order_payment_url( $order_id, $context ? $context : 'frontend' );
?>
<!doctype html>
<html dir="rtl" lang="fa-IR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>صورتحساب رسمی (<?php echo esc_html( $order_number ); ?>)</title>
  <?php wp_print_styles( array( 'faktorak-custom-fonts', 'faktorak-invoice-official', 'faktorak-invoice-paper' ) ); ?>
  <?php wp_print_head_scripts(); ?>
</head>
<body class="faktorak-scope faktorak-official-page">
  <div class="fak-actions fak-official-toolbar">
    <button type="button" class="fak-official-button primary" data-faktorak-print="1">چاپ صورتحساب</button>
    <?php if ( $payment_url ) : ?>
      <a class="fak-official-button" href="<?php echo esc_url( $payment_url ); ?>">پرداخت</a>
      <?php faktorak_render_copy_payment_link_button( $payment_url, 'fak-official-button' ); ?>
    <?php endif; ?>
    <a class="fak-official-button" href="<?php echo esc_url( $back_url ); ?>">بازگشت</a>
  </div>

  <main class="fak-official-sheet">
    <header class="fak-official-header">
      <div class="fak-official-brand">
        <?php if ( $seller['logo'] ) : ?>
          <img class="fak-official-logo faktorak-no-lazy no-lazy" src="<?php echo esc_url( $seller['logo'] ); ?>" alt="<?php echo esc_attr( $seller['display_name'] ); ?>" loading="eager" decoding="sync" fetchpriority="high" data-no-lazy="1">
        <?php endif; ?>
        <div>
          <div class="fak-official-kicker">فروشنده</div>
          <h1><?php echo esc_html( $seller['legal_name'] ?: 'فروشگاه' ); ?></h1>
          <?php if ( $seller['display_name'] && $seller['display_name'] !== $seller['legal_name'] ) : ?>
            <div class="fak-official-muted"><?php echo esc_html( $seller['display_name'] ); ?></div>
          <?php endif; ?>
        </div>
      </div>
      <div class="fak-official-title">
        <span>صورتحساب رسمی</span>
        <strong>فروش کالا و خدمات</strong>
      </div>
      <dl class="fak-official-document-meta">
        <div><dt>شماره فاکتور</dt><dd dir="ltr"><?php echo esc_html( $order_number ); ?></dd></div>
        <div><dt>تاریخ صدور</dt><dd dir="ltr"><?php echo esc_html( $order_date ); ?></dd></div>
        <?php if ( faktorak_field_visible( 'official', 'serial_number' ) && $serial ) : ?>
          <div><dt>سریال مالیاتی</dt><dd dir="ltr"><?php echo esc_html( $serial ); ?></dd></div>
        <?php endif; ?>
        <?php if ( $transaction ) : ?>
          <div><dt>پیگیری پرداخت</dt><dd dir="ltr"><?php echo esc_html( $transaction ); ?></dd></div>
        <?php endif; ?>
        <div><dt>وضعیت</dt><dd><?php echo esc_html( $status ); ?></dd></div>
      </dl>
    </header>

    <section class="fak-official-parties">
      <article class="fak-official-party">
        <h2><span>۱</span> مشخصات فروشنده</h2>
        <div class="fak-official-party-grid">
          <?php if ( faktorak_field_visible( 'official', 'legal_name' ) && $seller['legal_name'] ) : ?>
            <div class="wide"><small>نام شخص حقوقی / حقیقی</small><strong><?php echo esc_html( $seller['legal_name'] ); ?></strong></div>
          <?php endif; ?>
          <?php if ( faktorak_field_visible( 'official', 'national_id' ) && $seller['national_id'] ) : ?>
            <div><small>شناسه ملی</small><strong dir="ltr"><?php echo esc_html( $seller['national_id'] ); ?></strong></div>
          <?php endif; ?>
          <?php if ( faktorak_field_visible( 'official', 'economic_code' ) && $seller['economic_code'] ) : ?>
            <div><small>کد اقتصادی</small><strong dir="ltr"><?php echo esc_html( $seller['economic_code'] ); ?></strong></div>
          <?php endif; ?>
          <?php if ( faktorak_field_visible( 'official', 'registration_number' ) && $seller['registration'] ) : ?>
            <div><small>شماره ثبت</small><strong dir="ltr"><?php echo esc_html( $seller['registration'] ); ?></strong></div>
          <?php endif; ?>
          <?php if ( $seller['postcode'] ) : ?><div><small>کد پستی</small><strong dir="ltr"><?php echo esc_html( $seller['postcode'] ); ?></strong></div><?php endif; ?>
          <?php if ( $seller['address'] ) : ?><div class="wide address"><small>نشانی</small><strong><?php echo esc_html( $seller['address'] ); ?></strong></div><?php endif; ?>
          <?php if ( $seller['phone'] ) : ?><div><small>تلفن</small><strong dir="ltr"><?php echo esc_html( $seller['phone'] ); ?></strong></div><?php endif; ?>
          <?php if ( $seller['email'] ) : ?><div class="email"><small>ایمیل</small><strong dir="ltr"><?php echo esc_html( $seller['email'] ); ?></strong></div><?php endif; ?>
        </div>
      </article>

      <article class="fak-official-party">
        <h2><span>۲</span> مشخصات خریدار</h2>
        <div class="fak-official-party-grid">
          <?php if ( $buyer['name'] ) : ?><div class="wide"><small>نام شخص حقوقی / حقیقی</small><strong><?php echo esc_html( $buyer['name'] ); ?></strong></div><?php endif; ?>
          <?php if ( faktorak_field_visible( 'official', 'buyer_national_id' ) && $buyer['national_id'] ) : ?>
            <div><small>شناسه ملی / کد ملی</small><strong dir="ltr"><?php echo esc_html( $buyer['national_id'] ); ?></strong></div>
          <?php endif; ?>
          <?php if ( faktorak_field_visible( 'official', 'buyer_economic_code' ) && $buyer['economic_code'] ) : ?>
            <div><small>کد اقتصادی</small><strong dir="ltr"><?php echo esc_html( $buyer['economic_code'] ); ?></strong></div>
          <?php endif; ?>
          <?php if ( $buyer['postcode'] ) : ?><div><small>کد پستی</small><strong dir="ltr"><?php echo esc_html( $buyer['postcode'] ); ?></strong></div><?php endif; ?>
          <?php if ( $buyer['phone'] ) : ?><div><small>تلفن</small><strong dir="ltr"><?php echo esc_html( $buyer['phone'] ); ?></strong></div><?php endif; ?>
          <?php if ( $buyer['address'] ) : ?><div class="wide address"><small>نشانی</small><strong><?php echo esc_html( $buyer['address'] ); ?></strong></div><?php endif; ?>
          <?php if ( $buyer['email'] ) : ?><div class="email"><small>ایمیل</small><strong dir="ltr"><?php echo esc_html( $buyer['email'] ); ?></strong></div><?php endif; ?>
        </div>
      </article>
    </section>

    <section class="fak-official-items">
      <div class="fak-official-section-title">
        <h2><span>۳</span> مشخصات کالا یا خدمات</h2>
        <div><?php echo esc_html( (string) $quantity_total ); ?> واحد</div>
      </div>
      <div class="fak-official-table-wrap">
        <table>
          <thead>
            <tr>
              <th class="row-number">ردیف</th>
              <th>شرح کالا یا خدمت</th>
              <th>تعداد</th>
              <th>مبلغ واحد</th>
              <th>تخفیف</th>
              <?php if ( $show_tax ) : ?><th>مالیات</th><?php endif; ?>
              <th>مبلغ کل</th>
            </tr>
          </thead>
          <tbody>
            <?php $row = 1; ?>
            <?php foreach ( $order->get_items() as $item ) : ?>
              <?php
              $quantity      = (float) $item->get_quantity();
              $line_subtotal = (float) $item->get_subtotal();
              $line_total    = (float) $item->get_total();
              $unit_price    = $quantity > 0 ? $line_subtotal / $quantity : $line_subtotal;
              $line_discount = max( 0, $line_subtotal - $line_total );
              ?>
              <tr>
                <td><?php echo esc_html( (string) $row ); ?></td>
                <td class="description"><?php echo function_exists( 'faktorak_get_order_item_name_html' ) ? wp_kses_post( faktorak_get_order_item_name_html( $item ) ) : esc_html( $item->get_name() ); ?><?php echo wp_kses_post( faktorak_get_order_item_sku_html( $item, 'official' ) ); ?></td>
                <td><?php echo esc_html( (string) $quantity ); ?></td>
                <td><?php echo wp_kses_post( $price( $unit_price ) ); ?></td>
                <td><?php echo wp_kses_post( $price( $line_discount ) ); ?></td>
                <?php if ( $show_tax ) : ?><td><?php echo wp_kses_post( $price( $item->get_total_tax() ) ); ?></td><?php endif; ?>
                <td><?php echo wp_kses_post( $price( $line_total + (float) $item->get_total_tax() ) ); ?></td>
              </tr>
              <?php $row++; ?>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

    <section class="fak-official-summary">
      <div class="fak-official-order-details">
        <h2>جزئیات تکمیلی</h2>
        <dl>
          <?php if ( $payment ) : ?><div><dt>روش پرداخت</dt><dd><?php echo esc_html( $payment ); ?></dd></div><?php endif; ?>
          <?php if ( $shipping ) : ?><div><dt>روش ارسال</dt><dd><?php echo esc_html( $shipping ); ?></dd></div><?php endif; ?>
          <?php if ( $transaction ) : ?><div><dt>شناسه تراکنش</dt><dd dir="ltr"><?php echo esc_html( $transaction ); ?></dd></div><?php endif; ?>
          <?php if ( $completed_at ) : ?><div><dt>تاریخ تکمیل / تحویل</dt><dd dir="ltr"><?php echo esc_html( $completed_at ); ?></dd></div><?php endif; ?>
          <div><dt>تعداد ردیف</dt><dd><?php echo esc_html( (string) count( $order->get_items() ) ); ?></dd></div>
        </dl>
      </div>
      <table class="fak-official-totals">
        <tbody>
          <tr><th>جمع بهای کالا و خدمات</th><td><?php echo wp_kses_post( $price( $subtotal ) ); ?></td></tr>
          <?php if ( $discount_total > 0 ) : ?><tr><th>تخفیف</th><td class="deduction">− <?php echo wp_kses_post( $price( $discount_total ) ); ?></td></tr><?php endif; ?>
          <?php foreach ( $other_fees as $fee ) : ?><tr><th><?php echo esc_html( $fee['name'] ); ?></th><td><?php echo wp_kses_post( $price( $fee['total'] ) ); ?></td></tr><?php endforeach; ?>
          <?php if ( $shipping_total > 0 ) : ?><tr><th>هزینه ارسال</th><td><?php echo wp_kses_post( $price( $shipping_total ) ); ?></td></tr><?php endif; ?>
          <?php if ( $show_tax && $tax_total > 0 ) : ?><tr><th>مالیات و عوارض ارزش افزوده</th><td><?php echo wp_kses_post( $price( $tax_total ) ); ?></td></tr><?php endif; ?>
          <tr class="grand-total"><th>مبلغ نهایی صورتحساب</th><td><?php echo wp_kses_post( $price( $order->get_total() ) ); ?></td></tr>
        </tbody>
      </table>
    </section>

    <?php if ( $show_notes ) : ?>
      <section class="fak-official-notes">
        <h2>توضیحات</h2>
        <?php if ( $admin_note ) : ?><p><strong>یادداشت فروشنده:</strong> <?php echo wp_kses_post( nl2br( esc_html( $admin_note ) ) ); ?></p><?php endif; ?>
        <?php if ( $customer_note ) : ?><p><strong>یادداشت خریدار:</strong> <?php echo wp_kses_post( nl2br( esc_html( $customer_note ) ) ); ?></p><?php endif; ?>
      </section>
    <?php endif; ?>

    <footer class="fak-official-signatures">
      <div>
        <strong>مهر و امضای فروشنده</strong>
        <?php if ( $show_signature ) : ?>
          <img class="faktorak-no-lazy no-lazy" src="<?php echo esc_url( $signature_url ); ?>" alt="مهر و امضای فروشنده" loading="eager" decoding="sync" data-no-lazy="1">
        <?php endif; ?>
      </div>
      <div>
        <strong>نام، مهر و امضای خریدار</strong>
      </div>
    </footer>
    <p class="fak-official-legal-note">این صورتحساب بر اساس اطلاعات ثبت‌شده سفارش صادر شده است؛ مسئولیت صحت اطلاعات هویتی واردشده بر عهده ثبت‌کننده سفارش است.</p>
  </main>
  <?php wp_print_footer_scripts(); ?>
</body>
</html>
