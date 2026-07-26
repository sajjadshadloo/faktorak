<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

$order_id = isset( $_GET['order_id'] ) ? absint( wp_unslash( $_GET['order_id'] ) ) : 0;
$token    = isset( $_GET['faktorak_token'] ) ? sanitize_text_field( wp_unslash( $_GET['faktorak_token'] ) ) : '';
$can_view = current_user_can( 'manage_woocommerce' )
    || current_user_can( 'edit_shop_orders' )
    || ( $order_id && wp_verify_nonce( $token, 'faktorak_items_' . $order_id ) );

if ( ! $can_view ) {
    wp_die( esc_html__( 'دسترسی غیرمجاز به لیست اقلام.', 'faktorak' ), '', array( 'response' => 403 ) );
}

$order = wc_get_order( $order_id );
if ( ! $order ) {
    wp_die( esc_html__( 'سفارش یافت نشد.', 'faktorak' ) );
}

$customer_name = trim( (string) $order->get_formatted_billing_full_name() );
if ( '' === $customer_name ) {
    $customer_name = trim( (string) $order->get_formatted_shipping_full_name() );
}

$items       = $order->get_items( 'line_item' );
$items_total = 0.0;
$context     = isset( $_GET['context'] ) ? sanitize_key( wp_unslash( $_GET['context'] ) ) : '';
$back_url    = ( 'admin' === $context ) ? $order->get_edit_order_url() : home_url();
?>
<!DOCTYPE html>
<html dir="rtl" lang="fa-IR">
<head>
    <title>لیست اقلام سفارش (<?php echo esc_html( $order->get_order_number() ); ?>)</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_print_styles( array( 'faktorak-custom-fonts', 'faktorak-item-list' ) ); ?>
    <?php wp_print_head_scripts(); ?>
</head>
<body class="faktorak-scope">
    <main class="fak-items-sheet">
        <header class="fak-items-header">
            <div>
                <span class="fak-items-kicker">لیست اقلام سفارش</span>
                <h1>خریدار: <?php echo esc_html( $customer_name ? $customer_name : 'نام ثبت نشده' ); ?></h1>
            </div>
            <span class="fak-items-order-number">#<?php echo esc_html( $order->get_order_number() ); ?></span>
        </header>

        <div class="fak-items-table-wrap">
            <table class="fak-items-table">
                <thead>
                    <tr>
                        <th class="col-title">عنوان</th>
                        <th class="col-qty">تعداد</th>
                        <th class="col-price">مبلغ واحد</th>
                        <th class="col-total">مبلغ کل</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $items as $item ) :
                        $quantity   = (float) $item->get_quantity();
                        $line_total = (float) $item->get_total();
                        $unit_price = $quantity > 0 ? $line_total / $quantity : $line_total;
                        $items_total += $line_total;
                        ?>
                        <tr>
                            <td class="col-title"><?php echo function_exists( 'faktorak_get_order_item_name_html' ) ? wp_kses_post( faktorak_get_order_item_name_html( $item ) ) : esc_html( $item->get_name() ); ?></td>
                            <td class="col-qty"><?php echo esc_html( wc_format_localized_decimal( $quantity ) ); ?></td>
                            <td class="col-price"><?php echo wp_kses_post( wc_price( $unit_price, array( 'currency' => $order->get_currency() ) ) ); ?></td>
                            <td class="col-total"><?php echo wp_kses_post( wc_price( $line_total, array( 'currency' => $order->get_currency() ) ) ); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="3">جمع:</th>
                        <td class="col-total"><?php echo wp_kses_post( wc_price( $items_total, array( 'currency' => $order->get_currency() ) ) ); ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </main>

    <div class="fak-items-actions">
        <a href="#" class="fak-items-print" data-faktorak-print="1">چاپ لیست</a>
        <a href="<?php echo esc_url( $back_url ); ?>" class="fak-items-back">بازگشت به سفارش</a>
    </div>
    <?php wp_print_footer_scripts(); ?>
</body>
</html>
