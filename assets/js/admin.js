(function ($) {
  "use strict";
  var orderList = document.querySelector(".tns-fc-admin__button-order");
  var hotlineList = document.querySelector(".tns-fc-hotline-list");
  var customList = document.querySelector(".tnfc-custom-buttons");
  var hotlineOrderRows = new WeakMap();
  var nextCustomId = 0;
  if (orderList) {
    hotlineList.querySelectorAll(".tns-fc-admin__hotline-row").forEach(function (row, index) {
      hotlineOrderRows.set(row, orderList.querySelector('[data-button-key="hotline_' + index + '"]'));
    });
    $(orderList).sortable({
      items: "> .tns-fc-admin__order-row",
      handle: ".tns-fc-admin__drag",
      axis: "y",
      tolerance: "pointer",
    });
    $(orderList)
      .closest("form")
      .on("submit", function () {
        orderList
          .querySelectorAll("input.tns-fc-order-value")
          .forEach(function (input) {
            input.remove();
          });
        orderList
          .querySelectorAll(".tns-fc-admin__order-row")
          .forEach(function (row) {
            var input = document.createElement("input");
            input.type = "hidden";
            input.name = orderList.dataset.orderName;
            input.value = row.dataset.buttonKey;
            input.className = "tns-fc-order-value";
            row.appendChild(input);
          });
      });
  }
  function addOrderRow() {
    var row = document.createElement("li");
    row.className = "tns-fc-admin__order-row";
    row.innerHTML =
      '<span class="tns-fc-admin__drag" aria-hidden="true">⠿</span>' +
      '<span class="tns-fc-admin__order-label"></span>' +
      '<label class="tns-fc-admin__mini-switch"><input type="hidden" value="0">' +
      '<input type="checkbox" value="1" checked><span></span></label>';
    row.querySelector("label span").textContent = tnfcAdminLabels.enable;
    orderList.appendChild(row);
    return row;
  }
  function setOrderRow(row, key, label) {
    row.dataset.buttonKey = key;
    row.querySelector(".tns-fc-admin__order-label").textContent = label;
    row.querySelectorAll("input").forEach(function (input) {
      input.name = "tn_floating_contact[button_enabled][" + key + "]";
    });
  }
  function findOrderRow(key) {
    return orderList.querySelector('[data-button-key="' + key + '"]');
  }
  function reindexHotlines() {
    hotlineList.querySelectorAll(".tns-fc-admin__hotline-row").forEach(function (hotlineRow, index) {
      var row = hotlineOrderRows.get(hotlineRow);
      setOrderRow(row, "hotline_" + index, tnfcAdminLabels.hotline.replace("%d", index + 1));
    });
  }
  $(document)
    .on("click", ".tns-fc-select-image", function (e) {
      e.preventDefault();
      var card = $(this).closest(".tns-fc-admin__qr-card"),
        field = card.find(".tns-fc-image-url"),
        preview = card.find(".tns-fc-preview"),
        frame = wp.media({
          title: tnfcAdminLabels.selectImage,
          button: { text: tnfcAdminLabels.useImage },
          multiple: false,
          library: { type: "image" },
        });
      frame.on("select", function () {
        var image = frame.state().get("selection").first().toJSON();
        field.val(image.url);
        preview.html(
          $("<img>", {
            src: image.url,
            alt: tnfcAdminLabels.imageAlt.replace("%s", function () {
              return card.find(".tns-fc-admin__qr-details strong").text();
            }),
          }),
        );
      });
      frame.open();
    })
    .on("click", ".tns-fc-clear-image", function (e) {
      e.preventDefault();
      var card = $(this).closest(".tns-fc-admin__qr-card");
      card.find(".tns-fc-image-url").val("");
      card.find(".tns-fc-preview").empty().append($("<span>").text(tnfcAdminLabels.noImage));
    })
    .on("click", ".tns-fc-add-hotline", function (e) {
      e.preventDefault();
      var template = document.getElementById("tns-fc-hotline-template"),
        row = template.content.firstElementChild.cloneNode(true);
      hotlineList.appendChild(row);
      hotlineOrderRows.set(row, addOrderRow());
      reindexHotlines();
      row.querySelector("input").focus();
    })
    .on("click", ".tns-fc-remove-hotline", function (e) {
      e.preventDefault();
      var row = this.closest(".tns-fc-admin__hotline-row");
      hotlineOrderRows.get(row).remove();
      row.remove();
      reindexHotlines();
    })
    .on("click", ".tnfc-add-custom", function () {
      var key;
      do {
        key = "custom_" + nextCustomId++;
      } while (findOrderRow(key));

      var template = document.getElementById("tnfc-custom-template");
      var card = template.content.firstElementChild.cloneNode(true);
      var label = card.querySelector(".tnfc-custom-label");
      card.dataset.customKey = key;
      card.querySelectorAll("input").forEach(function (input) {
        input.name = input.name.replace("custom_TEMPLATE", key);
      });
      customList.appendChild(card);
      setOrderRow(addOrderRow(), key, label.placeholder);
      label.focus();
    })
    .on("input", ".tnfc-custom-label", function () {
      var key = this.closest(".tnfc-custom-button").dataset.customKey;
      var label = findOrderRow(key).querySelector(".tns-fc-admin__order-label");
      label.textContent = this.value.trim() || this.placeholder;
    })
    .on("click", ".tnfc-remove-custom", function () {
      var card = this.closest(".tnfc-custom-button");
      findOrderRow(card.dataset.customKey).remove();
      card.remove();
      document.querySelector(".tnfc-add-custom").focus();
    });
})(jQuery);
