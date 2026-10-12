<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

$batch_paper_type = isset( $batch_paper_type ) ? $batch_paper_type : 'sheet';
?>
<!DOCTYPE html>
<html dir="rtl" lang="fa-IR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo esc_html( $batch_title ); ?></title>
  <?php wp_print_styles( $batch_style_handles ); ?>
  <?php wp_print_head_scripts(); ?>
</head>
<body class="faktorak-scope<?php echo ( 'thermal' === $batch_paper_type ) ? ' faktorak-batch-thermal' : ''; ?>">
  <div class="faktorak-batch-wrap faktorak-scope">
    <div class="faktorak-batch-toolbar">
      <div>
        <h1><?php echo esc_html( $batch_title ); ?></h1>
        <div class="faktorak-batch-meta">تعداد سند: <?php echo esc_html( (string) count( $documents ) ); ?></div>
      </div>
      <div class="faktorak-batch-toolbar-actions">
        <button type="button" class="faktorak-batch-btn primary" <?php echo 'label' === $print_type ? 'data-faktorak-batch-label-print="1"' : 'data-faktorak-print="1"'; ?>>چاپ همه</button>
        <?php if ( ! empty( $batch_back_url ) ) : ?>
          <a class="faktorak-batch-btn" href="<?php echo esc_url( $batch_back_url ); ?>">بازگشت به سفارشات</a>
        <?php endif; ?>
      </div>
      <?php if ( ! empty( $batch_limited ) ) : ?>
        <div class="faktorak-batch-limited">برای حفظ کارایی، فقط 30 مورد اول چاپ شدند. برای بقیه، چاپ را در چند مرحله انجام دهید.</div>
      <?php endif; ?>
    </div>

    <?php foreach ( $documents as $index => $document ) : ?>
      <section class="faktorak-batch-item">
        <div class="faktorak-batch-item-head">
          <span class="faktorak-batch-item-title">
            <?php
            // برچسب از سمت PHP می‌آید تا «فاکتور رسمی» و «پیش‌فاکتور» هم تفکیک شوند.
            $doc_label = isset( $document['doc_label'] ) ? $document['doc_label'] : 'فاکتور';
            echo esc_html( '#' . $document['order_number'] . ' - ' . $doc_label );
            ?>
          </span>
          <?php if ( 'label' === $print_type ) : ?>
            <label class="faktorak-batch-note-editor">
              <span>توضیح اختصاصی برچسب</span>
              <input type="text" maxlength="500" value="<?php echo esc_attr( $document['label_note'] ); ?>" data-faktorak-label-note data-order-id="<?php echo esc_attr( (string) $document['order_id'] ); ?>" placeholder="مثلاً: شکستنی؛ با احتیاط حمل شود">
              <small data-faktorak-label-note-status aria-live="polite"></small>
            </label>
          <?php endif; ?>
        </div>
        <div class="faktorak-batch-item-body">
          <?php echo $document['markup']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </div>
      </section>
    <?php endforeach; ?>
  </div>
  <?php wp_print_footer_scripts(); ?>
</body>
</html>
