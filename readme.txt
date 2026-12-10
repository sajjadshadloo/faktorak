=== فاکتورک (Faktorak) ===
Contributors: sajjadshadloo
Tags: invoice, shipping-label, woocommerce, proforma, thermal-print
Requires at least: 5.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.7.6
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Printable WooCommerce invoices, shipping labels and thermal receipts with proforma invoices, manual invoicing and CSV/Excel exports.

== Description ==
Faktorak adds printable WooCommerce invoices, shipping labels, thermal receipts, optional proforma invoices, optional checkout map location capture, a manual invoice workflow, and orders/users CSV & Excel export inside wp-admin.

== Features ==
* Print-friendly invoice and shipping label; final paper size is selected in the browser/printer print dialog.
* Thermal receipt printing with single and bulk printing; choose 58 mm / 80 mm roll or 90x60 / 60x90 mm labels (long receipts are split across labels).
* Optional simple order item list with buyer, item title, quantity, unit amount, line amount and total.
* Per-order shipping-label note for handling instructions such as fragile packages.
* Two invoice templates (modern and classic).
* Optional proforma invoices (custom order status + admin action to convert to payable order).
* Optional checkout map to capture delivery location (saved in order meta; remembers the last pin of logged-in customers; can fill the address field from the pin).
* Manual invoice builder in wp-admin (create official invoice or proforma from selected products).
* Manual invoices list page (`لیست فاکتورها`) with search/filter/delete and quick customer/payment link copy.
* AJAX product and customer search with customer autofill in manual invoice form.
* Order list quick actions column (invoice + shipping label + thermal receipt + optional item list) in both legacy and HPOS order screens.
* Orders export to CSV/Excel plus bulk invoice PDF output.
* Users export to CSV/Excel with role and registration date filters.
* Shortcodes:
  * `[faktorak_invoice_button]`
  * `[faktorak_proforma_button]`
  * `[faktorak_checkout_map]`
* Local QR code rendering (no external QR service).
* Capability and token based protection for invoice/shipping label/item-list links.
* Payment button inside invoice view for unpaid manual invoices/proformas.
* Automatic conversion of paid proforma document type to official invoice.
* Optional seller signature image on invoice templates.
* Optional Jalali (Persian) dates on invoices and labels (off by default).
* Unified admin UI and Estedad typography (libre/OFL Persian font) across all plugin pages.

== Installation ==
1. Upload the plugin folder to `wp-content/plugins/`.
2. Activate the plugin.
3. Go to the Faktorak menu in wp-admin to configure invoice settings.

== Usage ==
* Admin: Open an order and use the metabox to print the invoice, shipping label or thermal receipt.
* Admin: Enable the item list in Faktorak settings to show its print button beside the other order outputs.
* Admin: Enter an optional shipping-label note in the Faktorak order metabox; empty notes are not printed.
* Admin: Use `Faktorak > فاکتور دستی` to create manual invoices/proformas and manage them from `لیست فاکتورها`.
* Admin: Use the bulk actions on the orders list to print invoices, labels or thermal receipts in one batch.
* Customer: Use the shortcode button (or enable customer buttons in settings) to view/print invoices.
* Proforma: Enable the proforma option to allow creating a proforma invoice from the cart.
* Manual proforma payment: send the generated payment link to customer or use the payment button directly in invoice view.
* Checkout map: Enable the map option and choose either automatic placement inside the classic checkout form or manual placement with `[faktorak_checkout_map]`. In shortcode mode, the map may be placed in a separate Elementor Shortcode widget on the assigned checkout page; its confirmed coordinates are synchronized with the WooCommerce checkout form before submission.

== External services ==
This plugin includes an optional “Checkout Map” feature. When it is enabled, the customer’s browser connects to the following third‑party services in order to display the map and provide address search:

1) OpenStreetMap Tile Servers (https://tile.openstreetmap.org/)

* Used for: Loading map tiles on the checkout page.
* Data sent: The customer’s IP address and the requested tile coordinates (as part of normal HTTP requests).
* Terms/Policies: https://osmfoundation.org/wiki/Terms_of_Use, https://wiki.osmfoundation.org/wiki/Privacy_Policy, https://operations.osmfoundation.org/policies/tiles/

2) Nominatim (OpenStreetMap) (https://nominatim.openstreetmap.org/)

* Used for: Address/city search in the map geocoder, and looking up an approximate address for the confirmed point so the customer can verify the location they picked. The looked-up address is displayed to the customer. It is copied into the checkout address field only if the customer clicks the "پر کردن آدرس از نقشه" button; it is otherwise not stored.
* Data sent: The customer’s search query text and the customer’s IP address (as part of normal HTTP requests).
* Terms/Policies: https://operations.osmfoundation.org/policies/nominatim/, https://wiki.osmfoundation.org/wiki/Privacy_Policy

For logged-in customers, the last confirmed location is also kept in the customer's user meta (`_faktorak_last_location`) on your own site so the map can open on that point at their next checkout; it is never sent to any third party. The selected latitude/longitude is saved to the WooCommerce order meta (`_delivery_location`) only after the customer picks a point on the map and explicitly confirms it with the "ثبت این مکان" button. In the admin order screen, a Google Maps link (https://www.google.com/maps) may be shown for convenience; it is only opened when an admin clicks the link.

No other external requests are made by this plugin. The plugin does not collect or transmit any data about your site or its visitors.

== Source code of bundled libraries ==
The plugin bundles the following third‑party libraries locally (no CDN). Human-readable source code is available at their official repositories:

* Leaflet 1.9.x — https://github.com/Leaflet/Leaflet (BSD-2-Clause)
* Leaflet Control Geocoder — https://github.com/perliedman/leaflet-control-geocoder (BSD-2-Clause)
* Leaflet.Locate — https://github.com/domoritz/leaflet-locatecontrol (MIT)
* QRCode.js — https://github.com/davidshimjs/qrcodejs (MIT)
* Estedad font — https://github.com/aminabedi68/Estedad (SIL OFL 1.1)

== Upgrade Notice ==
= 1.6.1 =
مهم‌ترین تغییرات این نسخه:

* افزودن لیست اقلام سفارش
* امکان تعیین دستی فیلدهای فاکتور، برچسب پستی و لیبل حرارتی
* افزودن توضیحات اختصاصی روی برچسب پستی
* انتخاب اطلاعات قابل‌نمایش در خروجی‌های چاپی
* افزودن نقشه انتخاب لوکیشن در صفحه تسویه‌حساب
* امکان نمایش خودکار نقشه یا استفاده از شورت‌کد
* سازگاری نقشه با المنتور
* ذخیره و نمایش لوکیشن مشتری در سفارش
* بهبود آپلود و نمایش امضا و پشتیبانی از SVG
* بهبود رابط کاربری تنظیمات و شورت‌کدها

== External services ==
This plugin can send one short anonymous survey, only when the site administrator fills in the optional survey card on the Faktorak settings page and clicks "ارسال ناشناس" (send anonymously). Nothing is sent automatically or in the background.

* Service: the plugin author's website, sajjadshadloo.ir (endpoint `https://sajjadshadloo.ir/wp-json/sjd/v1/faktorak-survey`).
* Data sent, only after the click: the answers to the survey questions (one reason, at least two selected features, an optional short note of up to 300 characters) and the plugin version number. No name, e-mail, site address, customer data or order data is sent.
* Terms of the service: https://sajjadshadloo.ir/terms/

== Changelog ==
= 1.7.6 =
* اندازه متن چاپ (معمولی، درشت، خیلی درشت) و گزینه «چاپ پررنگ» برای فاکتور، برچسب و رسید حرارتی
* پیش‌نمایش تصویری قالب‌ها در صفحه تنظیمات
* لیست فاکتورها: دکمه «چاپ فاکتور» در هر ردیف و حذف فاکتور با تأیید داخل پنجره جزئیات
* لیست سفارش‌ها: دکمه‌های آیکونی چاپ و دکمه رسید حرارتی
* خروجی سفارش‌ها و کاربران: جدول پیش‌نمایش فقط ستون‌های انتخاب‌شده را نشان می‌دهد و انتخاب‌ها خودکار ذخیره می‌شوند
* فاکتور دستی: ارقام فارسی در مبلغ‌ها و نمایش بهتر در موبایل

= 1.7.5 =
* گزینه «تاریخ شمسی در فاکتور و برچسب» در تنظیمات (پیش‌فرض خاموش)
* رفع خطای مرگبار «لیست فاکتورها» در سایت‌هایی که سفارش‌ها را به روش قدیمی ذخیره می‌کنند
* رفع نمایش همه سفارش‌ها در «لیست فاکتورها» به‌جای فقط اسناد فاکتورک در روش قدیمی ذخیره‌سازی
* رفع جستجوی نام و موبایل در «لیست فاکتورها» در روش قدیمی ذخیره‌سازی
* جلوگیری از خطا وقتی سفارش بازپرداخت در لیست فاکتورها دیده شود
* سازگاری با PHP 8.4

= 1.7.4 =
* دکمه «فاکتور» کنار هر سفارش در «سفارش‌های من»
* نقشه تسویه‌حساب: ذخیره آخرین پین کاربر و دکمه «پر کردن آدرس از نقشه»
* کاغذ رسید حرارتی: رول ۵۸ میلی‌متری و برچسب ۹×۶ و ۶×۹ سانتی
* رسید بلند به‌جای ریز شدن، بین چند برچسب تقسیم می‌شود
* کپی فاکتور دستی
* فاکتور مدرن: وقتی فقط یادداشت یا فقط امضا باشد، تمام عرض را می‌گیرد
* صفحه تنظیمات با بخش‌های جمع‌شونده، مرتب‌تر و کوتاه‌تر

= 1.7.3 =
* رفع کمرنگ چاپ‌شدن رسید حرارتی؛ یک قاعده سراسری فونت، همه متن‌های پررنگ را نازک می‌کرد. متن رسید حرارتی هم برای چاپگرهای حرارتی پررنگ‌تر شد
* فاکتورهای کلاسیک، مدرن و رسمی در چاپ خودشان با کاغذی که در پنجره چاپ انتخاب می‌شود (A4، A5 و…) مقیاس می‌گیرند؛ بدون تنظیم اضافه
* آماده‌سازی برای قالب‌های جدید فاکتور و برچسب پستی و امکانات پیشرفته در فاکتورک پرو

= 1.7.2 =
* افزودن ویرایش امن پیش‌فاکتور دستی روی همان سفارش، همراه با بازیابی اطلاعات مشتری، اقلام، تخفیف، ارسال، مالیات و هزینه‌های اضافه
* افزودن تخفیف مبلغی یا درصدی برای هر ردیف فاکتور دستی و محاسبه زنده مبلغ نهایی
* افزودن توضیح اختصاصی و زنده برای هر برچسب در چاپ گروهی، همراه با ذخیره خودکار پیش از چاپ
* بازطراحی مودال جزئیات سفارش و بهبود چینش دکمه‌ها و حالت‌های هاور
* بهبود رابط صفحه ماژول‌های پرو، راهنمای هر ماژول، عرض محتوا و تراز کلیدهای فعال‌سازی
* افزودن قرارداد مشترک چاپ تکی و گروهی برای اتصال سازگار فاکتورک پرو و ماژول قالب پیشرفته
* بهبود سازگاری فرایندهای فاکتور دستی با HPOS و افزایش پایداری ذخیره و ویرایش

= 1.7.1 =
* افزودن فیلد هزینه‌های اضافه به فاکتور دستی
* افزودن فیلتر نوع سند به فهرست سفارش‌ها
* نمایش کد محصول (SKU) در خروجی‌های چاپی
* افزودن نمایش عکس کالا در فاکتور مدرن
* افزودن دکمه کپی لینک پرداخت در فاکتور
* باز شدن چاپ گروهی در تب جدید
* رفع مشکل لینک پرداخت فاکتور
* رفع انقضای زودهنگام لینک چاپ گروهی
* رفع به‌هم‌ریختگی ظاهر فاکتور رسمی در چاپ گروهی
* رفع نمایش کادر خالی لوگو
* رفع ناهم‌ترازی دکمه‌های فاکتور رسمی و مدرن
* یک‌خطی‌شدن ردیف نام شخص حقوقی/حقیقی
* رفع به‌روزنشدن استایل و اسکریپت بعد از آپدیت

= 1.7.0 =
* بازطراحی کامل ظاهر صفحات مدیریت افزونه
* بهینه‌سازی و روان‌سازی خروجی‌های سفارشات
* افزودن قابلیت صدور فاکتور رسمی (مالیاتی)
* بهبود و ساده‌سازی روند ثبت فاکتور دستی
* رفع اشکالات گزارش‌شده توسط کاربران

= 1.6.1 =
* New: Optional simple order item list with buyer, item title, quantity, unit amount, line amount and total.
* New: Per-order shipping-label notes for instructions such as fragile packages.
* New: Custom manual line items can be added to manual invoices without selecting a catalog product.
* New: Optional checkout map with address search, current-location control, draggable marker and explicit location confirmation.
* New: Checkout map placement can be selected between automatic WooCommerce placement and manual `[faktorak_checkout_map]` shortcode placement.
* New: Confirmed delivery coordinates are stored with the order and shown to administrators as a map link and local QR code.
* Improved: The approximate address of the confirmed map point is displayed to customers for verification without changing checkout address fields.
* Improved: The checkout-map shortcode synchronizes its coordinates with the WooCommerce form when placed in a separate Elementor widget.
* Improved: Map settings are shown only while the map feature is enabled, and shortcode cards now use a consistent layout.
* Security: Checkout latitude/longitude input is strictly validated before it is stored.
* Fixed: Selecting or entering a signature image now automatically enables its display in classic and modern invoices.
* Fixed: SVG signature images are supported and displayed correctly in printable invoices.
* Fixed: Selectable print fields now support hiding all optional fields, and empty placeholders are omitted from the modern invoice.
* Improved: The simple order item list uses a clean, minimal print layout.

= 1.6 =
* New: Optional shipping cost and custom discount fields in the manual invoice builder.
* New: Thermal receipt template (80mm / 58mm) with single and bulk printing.
* Changed: Paper size selection is handled by the browser/printer print dialog instead of an in-page switcher.
* New: Users export to CSV/Excel alongside orders export.
* New: Unified admin design system (one palette, consistent borders, full-width pages).
* Changed: Replaced the proprietary IRANYekan webfont with the libre Estedad font (SIL OFL).
* Security: Hardened access control for invoice and shipping label links (capability checks instead of URL context).
* Removed: Remote server ping and promotional admin notice.
* Fixed: Plugin no longer registers WooCommerce-dependent hooks when WooCommerce is inactive.
* Performance: Settings are now loaded once per request (singleton).

= 1.5 =
* New: WooCommerce orders export.
* New: CSV and Excel export for orders.
* New: Bulk PDF export for selected orders.
* New: ZIP export with a separate invoice file for each order.
* New: Manual order selection for exports.
* New: Order filters by status, count and date range.
* New: Selectable export fields.
* New: HPOS compatibility.
* Changed: Unified Faktorak admin interface.
* Changed: Improved settings, manual invoice, invoice list and order export admin pages.
* Changed: Improved buttons, filters, tables and admin page layouts.
* Changed: Simplified internal plugin notices.
* Fixed: Reported visual issues.
* Changed: Improved admin user experience.
* Changed: Improved CSS asset loading and cache-busting.

= 1.4 =
* Added manual invoice workflow in wp-admin (create/list/delete; official invoice or proforma).
* Added AJAX product/customer search and customer autofill for manual invoice creation.
* Added order list quick actions column for invoice/shipping label on both legacy and HPOS order screens.
* Added token validation for frontend invoice/proforma links to harden document access.
* Added payment links for manual proformas plus payment button in invoice view.
* Added automatic document-type conversion from proforma to official after successful payment.
* Added customer-note rendering in both classic and modern invoice templates.
* Improved webfont coverage across plugin admin pages and submenu typography.
* Renamed the manual list label to `لیست فاکتورها`.
* Added optional signature support improvements in invoice templates.
* Added compatibility improvements for print rendering and HPOS environments.

= 1.3.1 =
* Improvements and security hardening.
