/* global faktorakManualInvoice */
jQuery(function ($) {
  if (typeof faktorakManualInvoice === "undefined") {
    return;
  }

  const minChars = parseInt(faktorakManualInvoice.searchMinChars || 2, 10);
  const $itemsBody = $("#faktorak-manual-items");
  const $addItemBtn = $("#faktorak-add-item");
  const $addCustomItemBtn = $("#faktorak-add-custom-item");
  const $customerSearch = $("#faktorak-customer-search");
  const $customerResults = $("#faktorak-customer-results");
  const $customerUserId = $("#faktorak-customer-user-id");

  function esc(value) {
    return $("<div>").text(value || "").html();
  }

  function decodeHtml(value) {
    return $("<textarea>").html(value || "").text();
  }

  function normalizePrice(value) {
    const decoded = decodeHtml(value || "");
    const plain = $("<div>").html(decoded).text();
    return $.trim(
      String(plain)
        .replace(/\u00a0/g, " ")
        .replace(/&nbsp;/gi, " ")
        .replace(/\s+/g, " ")
    );
  }

  function debounce(fn, delay) {
    let timer = null;
    return function () {
      const args = arguments;
      clearTimeout(timer);
      timer = setTimeout(function () {
        fn.apply(null, args);
      }, delay);
    };
  }

  function hideResult($container) {
    $container.empty().hide();
  }

  function findRow($el) {
    return $el.closest(".faktorak-item-row");
  }

  function clearRowSelection($row) {
    $row.find(".faktorak-product-id").val("");
    $row.find(".faktorak-product-name").val("");
    $row.find(".faktorak-product-sku").val("");
    $row.find(".faktorak-product-price").val("");
    $row.find(".faktorak-custom-item-name").val("");
  }

  function resetItemDiscount($row) {
    $row.find('.faktorak-item-discount-value').val('');
    $row.find('.faktorak-item-discount-type').val('fixed');
  }

  function resetAsProductRow($row) {
    $row.removeClass("is-custom-item");
    $row.find(".faktorak-item-type").val("product");
    $row.find(".faktorak-product-search").val("").prop("readonly", false).attr("placeholder", "جستجوی محصول سایت…");
    $row.find(".faktorak-product-name").val("محصول سایت");
    $row.find(".faktorak-product-sku").val("");
    $row.find(".faktorak-product-price").val("").prop("readonly", false).attr("placeholder", "قیمت واحد");
    $row.find(".faktorak-custom-item-name").val("");
    $row.find(".faktorak-item-type-label").text("محصول سایت");
  }

  function resetAsCustomRow($row) {
    $row.addClass("is-custom-item");
    $row.find(".faktorak-item-type").val("custom");
    $row.find(".faktorak-product-id").val("");
    $row.find(".faktorak-product-search").val("").prop("readonly", false).attr("placeholder", "عنوان آیتم سفارشی...");
    $row.find(".faktorak-product-name").val("آیتم سفارشی");
    $row.find(".faktorak-product-sku").val("سفارشی");
    $row.find(".faktorak-product-price").val("").prop("readonly", false).attr("placeholder", "مبلغ واحد");
    $row.find(".faktorak-custom-item-name").val("");
    $row.find(".faktorak-item-type-label").text("آیتم سفارشی");
  }

  function renderProductResults($row, items) {
    const $results = $row.find(".faktorak-search-results");
    if (!items || !items.length) {
      hideResult($results);
      return;
    }

    const html = items
      .map(function (item) {
        const sku = item.sku || "";
        const price = String(item.price_raw || "");
        const priceLabel = normalizePrice(item.price_html || "");
        const priceForView = priceLabel || price || "نامشخص";
        return (
          '<div class="faktorak-search-item" data-kind="product" data-id="' +
          esc(String(item.id)) +
          '" data-name="' +
          esc(item.name) +
          '" data-sku="' +
          esc(sku) +
          '" data-price="' +
          esc(price || "-") +
          '">' +
          '<div class="name">' +
          esc(item.name) +
          "</div>" +
          '<div class="meta">شناسه: ' +
          esc(sku || "ندارد") +
          " | قیمت: " +
          esc(priceForView) +
          "</div>" +
          "</div>"
        );
      })
      .join("");
    $results.html(html).show();
  }

  const requestProduct = debounce(function ($row, term) {
    $.ajax({
      url: faktorakManualInvoice.ajaxUrl,
      type: "POST",
      dataType: "json",
      data: {
        action: "faktorak_search_products",
        nonce: faktorakManualInvoice.productNonce,
        q: term,
      },
    })
      .done(function (response) {
        if (response && response.success && $.isArray(response.data)) {
          renderProductResults($row, response.data);
        } else {
          hideResult($row.find(".faktorak-search-results"));
        }
      })
      .fail(function () {
        hideResult($row.find(".faktorak-search-results"));
      });
  }, 220);

  $itemsBody.on("input", ".faktorak-product-search", function () {
    const $input = $(this);
    const $row = findRow($input);
    const term = $.trim($input.val());

    if ($row.hasClass("is-custom-item")) {
      $row.find(".faktorak-custom-item-name").val(term);
      hideResult($row.find(".faktorak-search-results"));
      return;
    }

    clearRowSelection($row);

    if (term.length < minChars) {
      hideResult($row.find(".faktorak-search-results"));
      return;
    }
    requestProduct($row, term);
  });

  $itemsBody.on("click", '.faktorak-search-item[data-kind="product"]', function () {
    const $item = $(this);
    const $row = findRow($item);
    const id = $item.attr("data-id") || "";
    const name = $item.attr("data-name") || "";
    const sku = $item.attr("data-sku") || "";
    const price = $item.attr("data-price") || "";

    $row.find(".faktorak-product-id").val(id);
    $row.find(".faktorak-product-search").val(name);
    $row.find(".faktorak-product-name").val(name);
    $row.find(".faktorak-product-sku").val(sku === "-" ? "" : sku);
    $row.find(".faktorak-product-price").val(price === "-" ? "" : price);
    $row.find(".faktorak-item-type-label").text("محصول سایت");
    hideResult($row.find(".faktorak-search-results"));
    updateTotals();
  });

  function addItemRow() {
    const $first = $itemsBody.find(".faktorak-item-row").first();
    const $clone = $first.clone();
    $clone.find("input").val("");
    $clone.find('input[name="quantity[]"]').val("1");
    resetItemDiscount($clone);
    resetAsProductRow($clone);
    hideResult($clone.find(".faktorak-search-results"));
    $itemsBody.append($clone);
    updateTotals();
  }

  function addCustomItemRow() {
    const $first = $itemsBody.find(".faktorak-item-row").first();
    const $clone = $first.clone();
    $clone.find("input").val("");
    $clone.find('input[name="quantity[]"]').val("1");
    resetItemDiscount($clone);
    resetAsCustomRow($clone);
    hideResult($clone.find(".faktorak-search-results"));
    $itemsBody.append($clone);
    updateTotals();
  }

  $addItemBtn.on("click", function (e) {
    e.preventDefault();
    addItemRow();
  });

  $addCustomItemBtn.on("click", function (e) {
    e.preventDefault();
    addCustomItemRow();
  });

  $itemsBody.on("click", ".faktorak-remove-item", function (e) {
    e.preventDefault();
    const $rows = $itemsBody.find(".faktorak-item-row");
    if ($rows.length <= 1) {
      clearRowSelection($rows.first());
      resetAsProductRow($rows.first());
      $rows.first().find(".faktorak-product-search").val("");
      $rows.first().find('input[name="quantity[]"]').val("1");
      resetItemDiscount($rows.first());
      hideResult($rows.first().find(".faktorak-search-results"));
      updateTotals();
      return;
    }
    $(this).closest(".faktorak-item-row").remove();
    updateTotals();
  });

  // تبدیل ارقام فارسی/عربی قیمت آیتم سفارشی به لاتین (هم‌راستا با نرمال‌سازی سمت سرور)
  $itemsBody.on("input", ".faktorak-product-price, .faktorak-item-discount-value", function () {
    const $input = $(this);
    const normalized = String($input.val() || "")
      .replace(/[۰-۹]/g, function (d) { return String("۰۱۲۳۴۵۶۷۸۹".indexOf(d)); })
      .replace(/[٠-٩]/g, function (d) { return String("٠١٢٣٤٥٦٧٨٩".indexOf(d)); })
      .replace(/٫/g, ".")
      .replace(/[٬،,\s]/g, "");
    if (normalized !== $input.val()) {
      $input.val(normalized);
    }
    updateTotals();
  });

  $itemsBody.on("click", ".faktorak-qty-plus, .faktorak-qty-minus", function (e) {
    e.preventDefault();
    const $btn = $(this);
    const $input = $btn.closest(".faktorak-qty-control").find('input[name="quantity[]"]');
    let qty = parseInt($input.val(), 10);
    if (isNaN(qty) || qty < 1) qty = 1;
    qty = $btn.hasClass("faktorak-qty-plus") ? qty + 1 : qty - 1;
    if (qty < 1) qty = 1;
    $input.val(String(qty));
    updateTotals();
  });

  $itemsBody.on("input change", 'input[name="quantity[]"]', function () {
    const $input = $(this);
    let qty = parseInt($input.val(), 10);
    if (isNaN(qty) || qty < 1) qty = 1;
    $input.val(String(qty));
    updateTotals();
  });

  function numericValue(value) {
    const normalized = String(value || "")
      .replace(/[۰-۹]/g, function (d) { return String("۰۱۲۳۴۵۶۷۸۹".indexOf(d)); })
      .replace(/[٠-٩]/g, function (d) { return String("٠١٢٣٤٥٦٧٨٩".indexOf(d)); })
      .replace(/٫/g, ".")
      .replace(/[٬،,\s]/g, "")
      .replace(/[^\d.-]/g, "");
    const number = parseFloat(normalized);
    return Number.isFinite(number) ? number : 0;
  }

  function formatAmount(value) {
    return Math.max(0, Math.round(Number(value) || 0))
      .toLocaleString("en-US")
      .replace(/\d/g, function (d) { return "۰۱۲۳۴۵۶۷۸۹"[Number(d)]; });
  }

  function updateTotals() {
    let subtotal = 0;
    let itemsAfterDiscount = 0;
    let itemDiscountTotal = 0;
    $itemsBody.find(".faktorak-item-row").each(function () {
      const $row = $(this);
      const unitPrice = numericValue($row.find(".faktorak-product-price").val());
      const quantity = Math.max(1, parseInt($row.find('input[name="quantity[]"]').val(), 10) || 1);
      const lineSubtotal = unitPrice * quantity;
      const itemDiscountValue = Math.max(0, numericValue($row.find('.faktorak-item-discount-value').val()));
      const itemDiscountType = $row.find('.faktorak-item-discount-type').val();
      let itemDiscount = itemDiscountType === 'percent'
        ? lineSubtotal * Math.min(100, itemDiscountValue) / 100
        : itemDiscountValue;
      itemDiscount = Math.min(lineSubtotal, Math.max(0, itemDiscount));
      const lineTotal = Math.max(0, lineSubtotal - itemDiscount);
      subtotal += lineSubtotal;
      itemsAfterDiscount += lineTotal;
      itemDiscountTotal += itemDiscount;
      $row.find(".faktorak-line-total")
        .attr("data-value", String(lineTotal))
        .text(formatAmount(lineTotal));
    });

    const shipping = numericValue($('[name="shipping_cost"]').val());
    const discountValue = numericValue($('[name="discount_value"]').val());
    const discountType = $('[name="discount_type"]').val();
    let globalDiscount = discountType === "percent"
      ? itemsAfterDiscount * Math.min(100, discountValue) / 100
      : discountValue;
    globalDiscount = Math.min(itemsAfterDiscount, Math.max(0, globalDiscount));
    const discount = itemDiscountTotal + globalDiscount;

    let extraFees = 0;
    $('[name="extra_fee_amount[]"]').each(function () {
      extraFees += Math.max(0, numericValue($(this).val()));
    });

    const taxBase = Math.max(0, itemsAfterDiscount - globalDiscount);
    const taxValue = numericValue($('[name="tax_value"]').val());
    const taxType = $('[name="tax_type"]').val();
    const tax = taxType === "percent"
      ? taxBase * Math.max(0, taxValue) / 100
      : Math.max(0, taxValue);
    const finalTotal = Math.max(0, taxBase + shipping + extraFees + tax);

    $('[data-faktorak-total="subtotal"]').text(formatAmount(subtotal));
    $('[data-faktorak-total="shipping"]').text(formatAmount(shipping));
    $('[data-faktorak-total="discount"]').text(discount ? "−" + formatAmount(discount) : formatAmount(0));
    $('[data-faktorak-total="extra-fees"]').text(formatAmount(extraFees));
    $('[data-faktorak-total="tax"]').text(formatAmount(tax));
    $('[data-faktorak-total="final"]').text(formatAmount(finalTotal));
  }

  $(document).on(
    "input change",
    '[name="shipping_cost"], [name="discount_type"], [name="discount_value"], [name="tax_type"], [name="tax_value"], [name="extra_fee_amount[]"], [name="item_discount_type[]"], [name="item_discount_value[]"]',
    updateTotals
  );

  // ردیف‌های هزینه اضافه: افزودن/حذف
  const $extraFees = $("#faktorak-extra-fees");

  $("#faktorak-add-extra-fee").on("click", function (e) {
    e.preventDefault();
    const $row = $extraFees.find(".faktorak-extra-fee-row").first().clone();
    $row.find("input").val("");
    $extraFees.append($row);
    $row.find('[name="extra_fee_label[]"]').trigger("focus");
  });

  $extraFees.on("click", ".faktorak-remove-extra-fee", function (e) {
    e.preventDefault();
    const $rows = $extraFees.find(".faktorak-extra-fee-row");
    if ($rows.length > 1) {
      $(this).closest(".faktorak-extra-fee-row").remove();
    } else {
      // آخرین ردیف حذف نمی‌شود، فقط خالی می‌شود تا فرم بدون ردیف نماند
      $rows.find("input").val("");
    }
    updateTotals();
  });

  function loadEditData() {
    const data = window.faktorakManualEditData;
    if (!data || !Array.isArray(data.items)) return;

    $("#faktorak-doc-type").val(data.doc_type || "proforma");
    $customerUserId.val(data.customer_user_id || "");
    $customerSearch.val([data.first_name, data.last_name].filter(Boolean).join(" "));
    $("#fak-billing-first-name").val(data.first_name || "");
    $("#fak-billing-last-name").val(data.last_name || "");
    $("#fak-billing-phone").val(data.phone || "");
    $("#fak-billing-email").val(data.email || "");
    $("#fak-billing-state").val(data.state || "");
    $("#fak-billing-city").val(data.city || "");
    $("#fak-billing-postcode").val(data.postcode || "");
    $("#fak-billing-address").val(data.address || "");
    $('[name="buyer_national_id"]').val(data.buyer_national_id || "");
    $('[name="buyer_economic_code"]').val(data.buyer_economic_code || "");
    $('[name="shipping_title"]').val(data.shipping_title || "");
    $('[name="shipping_cost"]').val(data.shipping_cost || "");
    $('[name="discount_label"]').val(data.discount_label || "");
    $('[name="discount_type"]').val(data.discount_type || "fixed");
    $('[name="discount_value"]').val(data.discount_value || "");
    $('[name="tax_type"]').val(data.tax_type || "percent");
    $('[name="tax_value"]').val(data.tax_value === "" ? "" : data.tax_value);

    const $template = $itemsBody.find(".faktorak-item-row").first().clone();
    $itemsBody.empty();
    data.items.forEach(function (item) {
      const $row = $template.clone();
      $row.find("input").val("");
      if (item.type === "custom") resetAsCustomRow($row); else resetAsProductRow($row);
      $row.find(".faktorak-product-search").val(item.name || "");
      $row.find(".faktorak-product-id").val(item.product_id || "");
      $row.find(".faktorak-custom-item-name").val(item.type === "custom" ? (item.name || "") : "");
      $row.find(".faktorak-product-name").val(item.name || "");
      $row.find(".faktorak-product-sku").val(item.sku || "");
      $row.find(".faktorak-product-price").val(item.unit_price || "0");
      $row.find('[name="quantity[]"]').val(item.quantity || 1);
      $row.find(".faktorak-item-discount-type").val(item.discount_type || "fixed");
      $row.find(".faktorak-item-discount-value").val(item.discount_value || "");
      hideResult($row.find(".faktorak-search-results"));
      $itemsBody.append($row);
    });
    if (!$itemsBody.find(".faktorak-item-row").length) addItemRow();

    if (Array.isArray(data.extra_fees) && data.extra_fees.length) {
      const $feeTemplate = $extraFees.find(".faktorak-extra-fee-row").first().clone();
      $extraFees.empty();
      data.extra_fees.forEach(function (fee) {
        const $row = $feeTemplate.clone();
        $row.find('[name="extra_fee_label[]"]').val(fee.label || "");
        $row.find('[name="extra_fee_amount[]"]').val(fee.amount || "");
        $extraFees.append($row);
      });
    }
  }

  loadEditData();

  $("#faktorak-doc-type").on("change", function () {
    $(".faktorak-official-buyer-fields").prop("hidden", $(this).val() !== "official");
  }).trigger("change");

  updateTotals();

  function renderCustomerResults(items) {
    if (!items || !items.length) {
      hideResult($customerResults);
      return;
    }
    const html = items
      .map(function (item) {
        return (
          '<div class="faktorak-search-item" data-kind="customer" data-id="' +
          esc(String(item.id)) +
          '" data-first-name="' +
          esc(item.first_name) +
          '" data-last-name="' +
          esc(item.last_name) +
          '" data-email="' +
          esc(item.email) +
          '" data-phone="' +
          esc(item.phone) +
          '" data-state="' +
          esc(item.state) +
          '" data-city="' +
          esc(item.city) +
          '" data-postcode="' +
          esc(item.postcode) +
          '" data-address="' +
          esc(item.address_1) +
          '" data-name="' +
          esc(item.name) +
          '">' +
          '<div class="name">' +
          esc(item.name || "کاربر") +
          "</div>" +
          '<div class="meta">' +
          esc(item.email || "-") +
          " | " +
          esc(item.phone || "-") +
          "</div>" +
          "</div>"
        );
      })
      .join("");
    $customerResults.html(html).show();
  }

  const requestCustomer = debounce(function (term) {
    $.ajax({
      url: faktorakManualInvoice.ajaxUrl,
      type: "POST",
      dataType: "json",
      data: {
        action: "faktorak_search_customers",
        nonce: faktorakManualInvoice.customerNonce,
        q: term,
      },
    })
      .done(function (response) {
        if (response && response.success && $.isArray(response.data)) {
          renderCustomerResults(response.data);
        } else {
          hideResult($customerResults);
        }
      })
      .fail(function () {
        hideResult($customerResults);
      });
  }, 220);

  $customerSearch.on("input", function () {
    const term = $.trim($customerSearch.val());
    $customerUserId.val("");
    if (term.length < minChars) {
      hideResult($customerResults);
      return;
    }
    requestCustomer(term);
  });

  $(document).on("click", '.faktorak-search-item[data-kind="customer"]', function () {
    const $item = $(this);
    const data = {
      id: $item.attr("data-id") || "",
      name: $item.attr("data-name") || "",
      firstName: $item.attr("data-first-name") || "",
      lastName: $item.attr("data-last-name") || "",
      email: $item.attr("data-email") || "",
      phone: $item.attr("data-phone") || "",
      state: $item.attr("data-state") || "",
      city: $item.attr("data-city") || "",
      postcode: $item.attr("data-postcode") || "",
      address: $item.attr("data-address") || "",
    };
    $customerUserId.val(data.id);
    $customerSearch.val(data.name);

    $("#fak-billing-first-name").val(data.firstName);
    $("#fak-billing-last-name").val(data.lastName);
    $("#fak-billing-email").val(data.email);
    $("#fak-billing-phone").val(data.phone);
    $("#fak-billing-state").val(data.state);
    $("#fak-billing-city").val(data.city);
    $("#fak-billing-postcode").val(data.postcode);
    $("#fak-billing-address").val(data.address);

    hideResult($customerResults);
  });

  $(document).on("click", function (e) {
    if (!$(e.target).closest(".faktorak-search-results, .faktorak-product-search, #faktorak-customer-search").length) {
      $(".faktorak-search-results").empty().hide();
    }
  });
});
