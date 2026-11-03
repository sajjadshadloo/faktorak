<?php
/**
 * نظرسنجی کوتاه و اختیاری برای مدیر سایت (فقط در صفحهٔ تنظیمات فاکتورک).
 *
 * - فقط وقتی دیده می‌شود که فاکتورک پرو فعال نیست و مدیر هنوز پاسخ نداده یا کارت را نبسته است.
 * - هیچ چیز خودکار ارسال نمی‌شود؛ فقط با کلیک روی «ارسال ناشناس» و فقط پاسخ همین سه سؤال و نسخهٔ افزونه.
 * - نام، ایمیل، آدرس سایت و اطلاعات سفارش‌ها هرگز ارسال نمی‌شود.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

class Faktorak_Survey {
    const META_KEY      = '_faktorak_survey_state';
    const NONCE_ACTION  = 'faktorak_survey';
    const ENDPOINT      = 'https://sajjadshadloo.ir/wp-json/sjd/v1/faktorak-survey';
    const SNOOZE_DAYS   = 10;
    const MAX_TEXT      = 300;
    const MIN_FEATURES  = 2;

    public static function register() {
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
        add_action( 'wp_ajax_faktorak_survey_submit', array( __CLASS__, 'ajax_submit' ) );
        add_action( 'wp_ajax_faktorak_survey_dismiss', array( __CLASS__, 'ajax_dismiss' ) );
    }

    public static function questions() {
        return array(
            'reason' => array(
                'price'    => 'قیمتش برایم زیاد است',
                'unknown'  => 'نمی‌دانم پرو دقیقاً چه چیزی اضافه می‌کند',
                'missing'  => 'قابلیتی می‌خواهم که پرو ندارد',
                'enough'   => 'نسخهٔ رایگان برایم کافی است',
            ),
            'feature' => array(
                'tracking'  => 'رهگیری مرسوله و پیامک به مشتری',
                'cardcard'  => 'پرداخت کارت‌به‌کارت با تأیید فیش',
                'shipping'  => 'حمل‌ونقل پیشرفته (هزینهٔ ارسال بر اساس شهر، استان، وزن و مبلغ خرید)',
                'templates' => 'قالب‌های بیشتر فاکتور و برچسب',
                'numbering' => 'شماره‌گذاری فاکتور',
                'email'     => 'دکمهٔ فاکتور در ایمیل سفارش',
            ),
        );
    }

    /** آیا کارت باید برای کاربر فعلی نمایش داده شود؟ */
    public static function should_show() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return false;
        }
        if ( class_exists( 'Faktorak_Pro_Promotion' ) && Faktorak_Pro_Promotion::is_active() ) {
            return false;
        }
        $state = get_user_meta( get_current_user_id(), self::META_KEY, true );
        if ( 'answered' === $state ) {
            return false;
        }
        if ( is_numeric( $state ) && (int) $state > time() ) {
            return false;
        }
        return true;
    }

    public static function enqueue( $hook ) {
        if ( false === strpos( (string) $hook, 'shipping-invoice-settings' ) || ! self::should_show() ) {
            return;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab check; no data is saved here.
        $tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'settings';
        if ( 'settings' !== $tab ) {
            return;
        }
        // While WP_DEBUG is on, the file time is the version so edits are never hidden by a browser or CDN cache.
        $css_ver = FAKTORAK_VERSION;
        $js_ver  = FAKTORAK_VERSION;
        if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
            $css_ver = (string) filemtime( FAKTORAK_PLUGIN_DIR . 'assets/css/survey.css' );
            $js_ver  = (string) filemtime( FAKTORAK_PLUGIN_DIR . 'assets/js/survey.js' );
        }
        wp_enqueue_style( 'faktorak-survey', FAKTORAK_PLUGIN_URL . 'assets/css/survey.css', array(), $css_ver );
        wp_enqueue_script( 'faktorak-survey', FAKTORAK_PLUGIN_URL . 'assets/js/survey.js', array(), $js_ver, true );
        wp_localize_script( 'faktorak-survey', 'faktorakSurvey', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( self::NONCE_ACTION ),
            'minFeatures' => self::MIN_FEATURES,
            'thanks'  => 'ممنون! پاسخت ثبت شد.',
            'failed'  => 'ارسال نشد. لطفاً کمی بعد دوباره تلاش کن.',
            'pickOne' => 'لطفاً یکی از گزینه‌های سؤال اول را انتخاب کن.',
            'pickTwo' => 'لطفاً حداقل دو قابلیت را انتخاب کن.',
        ) );
    }

    public static function render_card() {
        if ( ! self::should_show() ) {
            return;
        }
        $q = self::questions();
        ?>
        <section class="fak-survey" id="fak-survey" aria-labelledby="fak-survey-title">
            <button type="button" class="fak-survey__close" data-fak-survey-dismiss aria-label="بستن">&times;</button>
            <div class="fak-survey__bar">
                <div class="fak-survey__intro">
                    <h2 id="fak-survey-title" class="fak-survey__title">دو دقیقه به ما کمک کن فاکتورک بهتر شود</h2>
                    <p class="fak-survey__lead">سه سؤال کوتاه دربارهٔ فاکتورک پرو. پاسخ‌ها ناشناس‌اند و فقط برای تصمیم دربارهٔ آیندهٔ افزونه استفاده می‌شوند.</p>
                </div>
                <button type="button" class="button button-primary fak-survey__open" data-fak-survey-open aria-haspopup="dialog">شروع نظرسنجی</button>
            </div>

            <div class="fak-survey__modal" hidden>
            <div class="fak-survey__backdrop" data-fak-survey-close></div>
            <div class="fak-survey__dialog" role="dialog" aria-modal="true" aria-labelledby="fak-survey-dialog-title" tabindex="-1">
            <button type="button" class="fak-survey__x" data-fak-survey-close aria-label="بستن">&times;</button>
            <h2 id="fak-survey-dialog-title" class="fak-survey__dialog-title">سه سؤال کوتاه دربارهٔ فاکتورک</h2>

            <form class="fak-survey__form" novalidate>
                <fieldset class="fak-survey__group">
                    <legend>چرا فاکتورک پرو را نگرفته‌ای؟ <span class="fak-survey__req">(یک گزینه)</span></legend>
                    <?php foreach ( $q['reason'] as $key => $label ) : ?>
                        <label class="fak-survey__opt"><input type="radio" name="reason" value="<?php echo esc_attr( $key ); ?>" /> <span><?php echo esc_html( $label ); ?></span></label>
                    <?php endforeach; ?>
                </fieldset>

                <fieldset class="fak-survey__group">
                    <legend>کدام قابلیت برایت مهم‌تر است؟ <span class="fak-survey__req">(حداقل دو گزینه)</span></legend>
                    <?php foreach ( $q['feature'] as $key => $label ) : ?>
                        <label class="fak-survey__opt"><input type="checkbox" name="feature[]" value="<?php echo esc_attr( $key ); ?>" /> <span><?php echo esc_html( $label ); ?></span></label>
                    <?php endforeach; ?>
                </fieldset>

                <label class="fak-survey__group fak-survey__text">
                    <span class="fak-survey__legend">چه چیزی در فاکتورک کم است؟ پیشنهادی داری؟ خوشحال می‌شوم نظرت را بدانم <span class="fak-survey__req">(اختیاری)</span></span>
                    <textarea name="note" rows="3" maxlength="<?php echo (int) self::MAX_TEXT; ?>"></textarea>
                </label>

                <p class="fak-survey__msg" role="status" aria-live="polite" hidden></p>
                <div class="fak-survey__actions">
                    <button type="submit" class="button button-primary">ارسال ناشناس</button>
                    <button type="button" class="button-link" data-fak-survey-close>بعداً</button>
                </div>
            </form>
            </div>
            </div>
        </section>
        <?php
    }

    private static function check_request() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'دسترسی ندارید.' ), 403 );
        }
        if ( ! check_ajax_referer( self::NONCE_ACTION, 'nonce', false ) ) {
            wp_send_json_error( array( 'message' => 'نشست منقضی شده؛ صفحه را دوباره باز کن.' ), 403 );
        }
    }

    public static function ajax_dismiss() {
        self::check_request();
        update_user_meta( get_current_user_id(), self::META_KEY, time() + self::SNOOZE_DAYS * DAY_IN_SECONDS );
        wp_send_json_success();
    }

    public static function ajax_submit() {
        self::check_request();
        $q = self::questions();

        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in check_request().
        $reason = isset( $_POST['reason'] ) ? sanitize_key( wp_unslash( $_POST['reason'] ) ) : '';
        if ( ! isset( $q['reason'][ $reason ] ) ) {
            wp_send_json_error( array( 'message' => 'لطفاً یکی از گزینه‌های سؤال اول را انتخاب کن.' ), 400 );
        }

        $features = array();
        // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Verified in check_request(); each value is sanitized below.
        $raw_features = isset( $_POST['feature'] ) ? (array) wp_unslash( $_POST['feature'] ) : array();
        foreach ( $raw_features as $f ) {
            $f = sanitize_key( $f );
            if ( isset( $q['feature'][ $f ] ) && ! in_array( $f, $features, true ) ) {
                $features[] = $f;
            }
        }
        if ( count( $features ) < self::MIN_FEATURES ) {
            wp_send_json_error( array( 'message' => 'لطفاً حداقل دو قابلیت را انتخاب کن.' ), 400 );
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in check_request().
        $note = isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '';
        $note = function_exists( 'mb_substr' ) ? mb_substr( $note, 0, self::MAX_TEXT ) : substr( $note, 0, self::MAX_TEXT );

        $endpoint = apply_filters( 'faktorak_survey_endpoint', self::ENDPOINT );
        $response = wp_remote_post( $endpoint, array(
            'timeout' => 8,
            'headers' => array( 'Content-Type' => 'application/json; charset=utf-8' ),
            'body'    => wp_json_encode( array(
                'reason'  => $reason,
                'feature' => $features,
                'note'    => $note,
                'version' => defined( 'FAKTORAK_VERSION' ) ? FAKTORAK_VERSION : '',
            ) ),
        ) );

        $code = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
        if ( $code < 200 || $code >= 300 ) {
            wp_send_json_error( array( 'message' => 'ارسال نشد. لطفاً کمی بعد دوباره تلاش کن.' ), 502 );
        }

        update_user_meta( get_current_user_id(), self::META_KEY, 'answered' );
        wp_send_json_success( array( 'message' => 'ممنون! پاسخت ثبت شد.' ) );
    }
}
