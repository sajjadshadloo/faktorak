<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * خروجی کاربران (CSV/Excel) — هم‌الگو با Faktorak_Order_Export.
 */
class Faktorak_User_Export {

    const NONCE_ACTION       = 'faktorak_user_export_action';
    const FIELD_PREFS_NONCE  = 'faktorak_user_export_field_prefs';
    const FIELD_PREFS_OPTION = 'faktorak_user_export_field_prefs';
    const PAGE_SLUG          = 'shipping-invoice-settings';

    public static function init() {
        add_action( 'admin_post_faktorak_export_users', array( __CLASS__, 'handle_export' ) );
        add_action( 'wp_ajax_faktorak_save_user_export_fields', array( __CLASS__, 'ajax_save_field_prefs' ) );
    }

    /**
     * ترجیحات ذخیره‌شده کاربر فعلی برای ستون‌های خروجی کاربران.
     *
     * @return array{mode:string,fields:string[]}
     */
    private static function get_saved_field_prefs() {
        $saved = get_option( self::FIELD_PREFS_OPTION, array() );
        $mode  = ( is_array( $saved ) && isset( $saved['mode'] ) && 'custom' === $saved['mode'] ) ? 'custom' : 'all';
        $allowed = self::get_default_fields();
        $fields  = ( is_array( $saved ) && isset( $saved['fields'] ) ) ? array_values( array_intersect( $allowed, (array) $saved['fields'] ) ) : array();
        return array(
            'mode'   => $mode,
            'fields' => $fields,
        );
    }

    /**
     * ذخیره خودکار حالت/فیلدهای انتخابی از طریق AJAX (هنگام تیک‌زدن).
     */
    public static function ajax_save_field_prefs() {
        if ( ! current_user_can( 'list_users' ) ) {
            wp_send_json_error( array( 'message' => 'دسترسی غیرمجاز.' ), 403 );
        }
        check_ajax_referer( self::FIELD_PREFS_NONCE, 'nonce' );

        $mode = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : 'all';
        $mode = ( 'custom' === $mode ) ? 'custom' : 'all';

        $allowed = self::get_default_fields();
        $fields  = isset( $_POST['fields'] ) ? (array) $_POST['fields'] : array();
        $fields  = array_values( array_intersect( $allowed, array_map( 'sanitize_key', wp_unslash( $fields ) ) ) );

        update_option( self::FIELD_PREFS_OPTION, array( 'mode' => $mode, 'fields' => $fields ) );
        wp_send_json_success();
    }

    public static function render_admin_panel() {
        if ( ! current_user_can( 'list_users' ) ) {
            return;
        }

        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only preview filters on a capability-gated admin page (see current_user_can above); the actual export is nonce-verified in verify_request().
        $limit    = isset( $_GET['faktorak_user_limit'] ) ? max( 1, min( 500, absint( wp_unslash( $_GET['faktorak_user_limit'] ) ) ) ) : 100;
        $role     = isset( $_GET['faktorak_user_role'] ) ? sanitize_key( wp_unslash( $_GET['faktorak_user_role'] ) ) : '';
        $reg_from = isset( $_GET['faktorak_user_reg_from'] ) ? self::sanitize_date_param( wp_unslash( $_GET['faktorak_user_reg_from'] ) ) : '';
        $reg_to   = isset( $_GET['faktorak_user_reg_to'] ) ? self::sanitize_date_param( wp_unslash( $_GET['faktorak_user_reg_to'] ) ) : '';
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        $users   = self::query_users( array(), $limit, $role, $reg_from, $reg_to );
        $roles   = function_exists( 'get_editable_roles' ) ? get_editable_roles() : array();
        $columns = self::columns();
        $saved_prefs = self::get_saved_field_prefs();
        ?>
        <div class="fak-export-page fak-user-export-page" dir="rtl">
            <div class="fak-export-head">
                <div>
                    <h2>خروجی کاربران</h2>
                    <p>خروجی CSV و Excel از کاربران سایت با فیلتر نقش و بازه تاریخ عضویت؛ ستون‌های خروجی هم قابل انتخاب هستند.</p>
                </div>
                <div class="fak-export-badge">CSV / Excel</div>
            </div>

            <form method="get" class="fak-filter-card">
                <input type="hidden" name="page" value="<?php echo esc_attr( self::PAGE_SLUG ); ?>">
                <input type="hidden" name="tab" value="orders_export">
                <label>
                    تعداد کاربر آخر
                    <input type="number" name="faktorak_user_limit" min="1" max="500" value="<?php echo esc_attr( $limit ); ?>">
                </label>
                <label>
                    نقش کاربری
                    <select name="faktorak_user_role">
                        <option value="">همه نقش‌ها</option>
                        <?php foreach ( $roles as $role_key => $role_data ) : ?>
                            <option value="<?php echo esc_attr( $role_key ); ?>" <?php selected( $role, $role_key ); ?>><?php echo esc_html( translate_user_role( $role_data['name'] ) ); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    عضویت از تاریخ
                    <input type="text" name="faktorak_user_reg_from" class="fak-datepicker" inputmode="numeric" autocomplete="off" placeholder="مثلاً 2026-01-01" value="<?php echo esc_attr( $reg_from ); ?>">
                </label>
                <label>
                    عضویت تا تاریخ
                    <input type="text" name="faktorak_user_reg_to" class="fak-datepicker" inputmode="numeric" autocomplete="off" placeholder="مثلاً 2026-01-31" value="<?php echo esc_attr( $reg_to ); ?>">
                </label>
                <div class="fak-filter-actions">
                    <button type="submit" class="button fak-black-btn">نمایش کاربران</button>
                    <a class="button fak-outline-btn" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&tab=orders_export' ) ); ?>">پاک‌کردن فیلتر</a>
                </div>
            </form>

            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="faktorak-user-export-form">
                <?php wp_nonce_field( self::NONCE_ACTION, 'faktorak_user_export_nonce' ); ?>
                <input type="hidden" name="action" value="faktorak_export_users">
                <input type="hidden" name="export_format" id="faktorak_user_export_format" value="csv">
                <input type="hidden" name="limit" value="<?php echo esc_attr( $limit ); ?>">
                <input type="hidden" name="role" value="<?php echo esc_attr( $role ); ?>">
                <input type="hidden" name="reg_from" value="<?php echo esc_attr( $reg_from ); ?>">
                <input type="hidden" name="reg_to" value="<?php echo esc_attr( $reg_to ); ?>">

                <div class="fak-fields-card fak-field-prefs-autosave"
                     id="faktorak-user-field-prefs"
                     data-ajax-action="faktorak_save_user_export_fields"
                     data-ajax-nonce="<?php echo esc_attr( wp_create_nonce( self::FIELD_PREFS_NONCE ) ); ?>"
                     data-saved-custom="<?php echo esc_attr( wp_json_encode( array_values( (array) $saved_prefs['fields'] ) ) ); ?>">
                    <div class="fak-fields-head">
                        <div>
                            <div class="fak-fields-title-row">
                                <strong>موارد داخل خروجی</strong>
                                <span class="fak-field-prefs-status" aria-live="polite">ذخیره شد</span>
                            </div>
                            <span>ستون‌های فایل خروجی و جدول پیش‌نمایش را مشخص کنید (تغییرات خودکار ذخیره می‌شوند).</span>
                        </div>
                        <div class="fak-choice-group" role="radiogroup" aria-label="نوع ستون‌های خروجی کاربران">
                            <label><input type="radio" name="export_field_mode" value="all" <?php checked( $saved_prefs['mode'], 'all' ); ?>> همه موارد</label>
                            <label><input type="radio" name="export_field_mode" value="custom" <?php checked( $saved_prefs['mode'], 'custom' ); ?>> انتخابی</label>
                        </div>
                    </div>
                    <div class="fak-field-grid" id="faktorak-user-field-grid" aria-disabled="<?php echo ( 'custom' === $saved_prefs['mode'] ) ? 'false' : 'true'; ?>">
                        <?php foreach ( $columns as $key => $label ) :
                            $is_checked = ( 'custom' !== $saved_prefs['mode'] ) || empty( $saved_prefs['fields'] ) || in_array( $key, $saved_prefs['fields'], true );
                            ?>
                            <label class="fak-field-chip">
                                <input type="checkbox" name="export_fields[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $is_checked ); ?> <?php disabled( 'custom' !== $saved_prefs['mode'] ); ?>>
                                <span><?php echo esc_html( $label ); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="fak-actions-card">
                    <div>
                        <strong>خروجی انتخابی/دسته‌جمعی</strong>
                        <span>اگر کاربری انتخاب نشود، خروجی از همین لیست فیلترشده گرفته می‌شود.</span>
                    </div>
                    <div class="fak-export-actions">
                        <button type="submit" class="button fak-black-btn" data-format="csv">دریافت CSV</button>
                        <button type="submit" class="button fak-black-btn" data-format="excel">دریافت Excel</button>
                    </div>
                </div>

                <div class="fak-table-wrap fak-scrollable-preview">
                    <?php
                    $is_custom_ucols = ( 'custom' === $saved_prefs['mode'] );
                    $show_ucol       = function( $keys ) use ( $is_custom_ucols, $saved_prefs ) {
                        if ( ! $is_custom_ucols ) {
                            return true;
                        }
                        foreach ( (array) $keys as $k ) {
                            if ( in_array( $k, $saved_prefs['fields'], true ) ) {
                                return true;
                            }
                        }
                        return false;
                    };
                    ?>
                    <table class="widefat fixed striped fak-export-table">
                        <thead>
                            <tr>
                                <td class="check-column"><input type="checkbox" id="faktorak-user-select-all" aria-label="انتخاب همه کاربران"></td>
                                <th class="col-user-id">شناسه کاربر</th>
                                <th class="col-user-login" data-export-col="username" <?php echo $show_ucol( 'username' ) ? '' : 'hidden'; ?>>نام کاربری</th>
                                <th class="col-user-name" data-export-col="full_name" <?php echo $show_ucol( array( 'first_name', 'last_name' ) ) ? '' : 'hidden'; ?>>نام کامل</th>
                                <th class="col-user-email" data-export-col="email" <?php echo $show_ucol( 'email' ) ? '' : 'hidden'; ?>>ایمیل</th>
                                <th class="col-user-phone" data-export-col="billing_phone" <?php echo $show_ucol( 'billing_phone' ) ? '' : 'hidden'; ?>>موبایل</th>
                                <th class="col-user-role" data-export-col="role" <?php echo $show_ucol( 'role' ) ? '' : 'hidden'; ?>>نقش</th>
                                <th class="col-user-date" data-export-col="registered_date" <?php echo $show_ucol( 'registered_date' ) ? '' : 'hidden'; ?>>تاریخ عضویت</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ( empty( $users ) ) : ?>
                            <tr><td colspan="8" style="text-align:center; padding:24px; color:#64748b;">کاربری برای نمایش پیدا نشد.</td></tr>
                        <?php else : ?>
                            <?php foreach ( $users as $user ) :
                                $full_name = trim( $user->first_name . ' ' . $user->last_name ) ?: '—';
                                $phone     = get_user_meta( $user->ID, 'billing_phone', true ) ?: '—';
                                ?>
                                <tr>
                                    <th class="check-column"><input type="checkbox" name="user_ids[]" value="<?php echo esc_attr( $user->ID ); ?>"></th>
                                    <td><strong>#<?php echo esc_html( $user->ID ); ?></strong></td>
                                    <td class="fak-col-ltr" data-export-col="username" title="<?php echo esc_attr( $user->user_login ); ?>" <?php echo $show_ucol( 'username' ) ? '' : 'hidden'; ?>><?php echo esc_html( $user->user_login ); ?></td>
                                    <td data-export-col="full_name" title="<?php echo esc_attr( $full_name ); ?>" <?php echo $show_ucol( array( 'first_name', 'last_name' ) ) ? '' : 'hidden'; ?>><?php echo esc_html( $full_name ); ?></td>
                                    <td class="fak-col-ltr" data-export-col="email" title="<?php echo esc_attr( $user->user_email ); ?>" <?php echo $show_ucol( 'email' ) ? '' : 'hidden'; ?>><?php echo esc_html( $user->user_email ); ?></td>
                                    <td class="fak-col-ltr" data-export-col="billing_phone" <?php echo $show_ucol( 'billing_phone' ) ? '' : 'hidden'; ?>><?php echo esc_html( $phone ); ?></td>
                                    <td data-export-col="role" <?php echo $show_ucol( 'role' ) ? '' : 'hidden'; ?>><?php echo esc_html( self::user_role_label( $user ) ); ?></td>
                                    <td class="fak-col-ltr" data-export-col="registered_date" <?php echo $show_ucol( 'registered_date' ) ? '' : 'hidden'; ?>><?php echo esc_html( mysql2date( 'Y-m-d', $user->user_registered ) ); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </form>

        </div>
        <?php
    }

    public static function handle_export() {
        self::verify_request();

        $format = isset( $_POST['export_format'] ) ? sanitize_key( wp_unslash( $_POST['export_format'] ) ) : 'csv';

        $ids      = isset( $_POST['user_ids'] ) ? array_filter( array_map( 'absint', (array) $_POST['user_ids'] ) ) : array();
        $limit    = isset( $_POST['limit'] ) ? max( 1, min( 500, absint( $_POST['limit'] ) ) ) : 100;
        $role     = isset( $_POST['role'] ) ? sanitize_key( wp_unslash( $_POST['role'] ) ) : '';
        $reg_from = isset( $_POST['reg_from'] ) ? self::sanitize_date_param( wp_unslash( $_POST['reg_from'] ) ) : '';
        $reg_to   = isset( $_POST['reg_to'] ) ? self::sanitize_date_param( wp_unslash( $_POST['reg_to'] ) ) : '';

        $users  = self::query_users( $ids, $limit, $role, $reg_from, $reg_to );
        $fields = self::get_selected_fields_from_request();
        $rows   = array_map( array( __CLASS__, 'get_user_export_data' ), $users );

        if ( 'excel' === $format ) {
            self::output_excel( $rows, $fields );
        }
        self::output_csv( $rows, $fields );
    }

    private static function verify_request() {
        if ( ! current_user_can( 'list_users' ) ) {
            wp_die( esc_html__( 'شما دسترسی لازم را ندارید.', 'faktorak' ) );
        }
        $nonce = isset( $_POST['faktorak_user_export_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['faktorak_user_export_nonce'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
            wp_die( esc_html__( 'درخواست نامعتبر است. لطفاً صفحه را تازه‌سازی و دوباره تلاش کنید.', 'faktorak' ) );
        }
    }

    /**
     * کوئری کاربران فقط با WP_User_Query (بدون SQL خام).
     */
    private static function query_users( $ids = array(), $limit = 100, $role = '', $reg_from = '', $reg_to = '' ) {
        $args = array(
            'number'  => $limit,
            'orderby' => 'registered',
            'order'   => 'DESC',
            'fields'  => 'all',
        );

        if ( ! empty( $ids ) ) {
            $args['include'] = $ids;
            $args['number']  = count( $ids );
        }

        if ( $role ) {
            $args['role'] = $role;
        }

        if ( $reg_from || $reg_to ) {
            $date_query = array();
            if ( $reg_from ) {
                $date_query['after'] = $reg_from . ' 00:00:00';
            }
            if ( $reg_to ) {
                $date_query['before'] = $reg_to . ' 23:59:59';
            }
            $date_query['inclusive'] = true;
            $args['date_query']      = array( $date_query );
        }

        $query = new WP_User_Query( $args );
        return $query->get_results();
    }

    private static function columns() {
        return array(
            'user_id'         => 'شناسه کاربر',
            'username'        => 'نام کاربری',
            'first_name'      => 'نام',
            'last_name'       => 'نام خانوادگی',
            'email'           => 'ایمیل',
            'billing_phone'   => 'موبایل',
            'billing_state'   => 'استان',
            'billing_city'    => 'شهر',
            'billing_address' => 'آدرس',
            'billing_postcode'=> 'کدپستی',
            'role'            => 'نقش',
            'registered_date' => 'تاریخ عضویت',
            'orders_count'    => 'تعداد سفارش',
            'total_spent'     => 'مجموع خرید',
        );
    }

    private static function get_default_fields() {
        return array_keys( self::columns() );
    }

    private static function get_selected_fields_from_request() {
        $mode = isset( $_POST['export_field_mode'] ) ? sanitize_key( wp_unslash( $_POST['export_field_mode'] ) ) : 'all';
        if ( 'custom' !== $mode ) {
            return self::get_default_fields();
        }
        $allowed = self::get_default_fields();
        $fields  = isset( $_POST['export_fields'] ) ? (array) $_POST['export_fields'] : array();
        $fields  = array_values( array_intersect( $allowed, array_map( 'sanitize_key', wp_unslash( $fields ) ) ) );
        return ! empty( $fields ) ? $fields : self::get_default_fields();
    }

    private static function selected_columns( $fields ) {
        return array_intersect_key( self::columns(), array_flip( $fields ) );
    }

    private static function user_role_label( $user ) {
        if ( empty( $user->roles ) ) {
            return '—';
        }
        $wp_roles = wp_roles();
        $labels   = array();
        foreach ( $user->roles as $role_key ) {
            $labels[] = isset( $wp_roles->roles[ $role_key ]['name'] ) ? translate_user_role( $wp_roles->roles[ $role_key ]['name'] ) : $role_key;
        }
        return implode( '، ', $labels );
    }

    public static function get_user_export_data( $user ) {
        $user_id = (int) $user->ID;

        $orders_count = '';
        $total_spent  = '';
        if ( function_exists( 'wc_get_customer_order_count' ) ) {
            $orders_count = (string) wc_get_customer_order_count( $user_id );
        }
        if ( function_exists( 'wc_get_customer_total_spent' ) ) {
            $total_spent = html_entity_decode( wp_strip_all_tags( wc_price( wc_get_customer_total_spent( $user_id ) ) ), ENT_QUOTES, 'UTF-8' );
        }

        return array(
            'user_id'          => (string) $user_id,
            'username'         => $user->user_login,
            'first_name'       => $user->first_name,
            'last_name'        => $user->last_name,
            'email'            => $user->user_email,
            'billing_phone'    => (string) get_user_meta( $user_id, 'billing_phone', true ),
            'billing_state'    => (string) get_user_meta( $user_id, 'billing_state', true ),
            'billing_city'     => (string) get_user_meta( $user_id, 'billing_city', true ),
            'billing_address'  => (string) get_user_meta( $user_id, 'billing_address_1', true ),
            'billing_postcode' => (string) get_user_meta( $user_id, 'billing_postcode', true ),
            'role'             => self::user_role_label( $user ),
            'registered_date'  => mysql2date( 'Y-m-d H:i', $user->user_registered ),
            'orders_count'     => $orders_count,
            'total_spent'      => $total_spent,
        );
    }

    private static function row_values( $row, $fields ) {
        $values = array();
        foreach ( $fields as $key ) {
            $values[] = isset( $row[ $key ] ) ? $row[ $key ] : '';
        }
        return $values;
    }

    private static function output_csv( $rows, $fields ) {
        nocache_headers();
        header( 'Content-Type: text/csv; charset=UTF-8' );
        header( 'Content-Disposition: attachment; filename=faktorak-users-' . gmdate( 'Y-m-d-His' ) . '.csv' );
        echo "\xEF\xBB\xBF";
        $out = fopen( 'php://output', 'w' );
        fputcsv( $out, array_values( self::selected_columns( $fields ) ) );
        foreach ( $rows as $row ) {
            fputcsv( $out, self::row_values( $row, $fields ) );
        }
        fclose( $out );
        exit;
    }

    private static function output_excel( $rows, $fields ) {
        nocache_headers();
        header( 'Content-Type: application/vnd.ms-excel; charset=UTF-8' );
        header( 'Content-Disposition: attachment; filename=faktorak-users-' . gmdate( 'Y-m-d-His' ) . '.xls' );
        echo "\xEF\xBB\xBF";
        echo '<html><head><meta charset="UTF-8"></head><body dir="rtl"><table border="1" style="border-collapse:collapse;font-family:tahoma;font-size:12px;direction:rtl;text-align:right">';
        echo '<thead><tr>';
        foreach ( self::selected_columns( $fields ) as $label ) {
            echo '<th style="background:#153677;color:#fff;padding:8px">' . esc_html( $label ) . '</th>';
        }
        echo '</tr></thead><tbody>';
        foreach ( $rows as $row ) {
            echo '<tr>';
            foreach ( self::row_values( $row, $fields ) as $value ) {
                echo '<td style="padding:7px;mso-number-format:\@">' . esc_html( $value ) . '</td>';
            }
            echo '</tr>';
        }
        echo '</tbody></table></body></html>';
        exit;
    }

    private static function sanitize_date_param( $value ) {
        $value = sanitize_text_field( (string) $value );
        if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m ) ) {
            return '';
        }
        return checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ? $value : '';
    }
}
