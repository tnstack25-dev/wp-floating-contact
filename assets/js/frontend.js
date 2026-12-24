(function () {
  "use strict";
  var modal = document.querySelector(".tns-fc-modal");
  if (!modal) return;
  var title = modal.querySelector("#tns-fc-modal-title"),
    image = modal.querySelector(".tns-fc-modal__image"),
    lastFocus = null;
  function close() {
    modal.hidden = true;
    document.body.classList.remove("tns-fc-modal-open");
    if (lastFocus) lastFocus.focus();
  }
  document.addEventListener("click", function (e) {
    var toggle = e.target.closest("[data-fc-toggle]");
    if (toggle) {
      var group = toggle.closest(".tns-fc--collapsible"),
        expanded = group.classList.toggle("tns-fc--expanded");
      group.classList.toggle("tns-fc--collapsed", !expanded);
      toggle.setAttribute("aria-expanded", expanded ? "true" : "false");
      toggle.setAttribute(
        "aria-label",
        expanded ? toggle.dataset.fcCollapse : toggle.dataset.fcExpand,
      );
      return;
    }
    var trigger = e.target.closest("[data-fc-image]");
    if (trigger) {
      lastFocus = trigger;
      title.textContent = trigger.getAttribute("data-fc-title");
      image.src = trigger.getAttribute("data-fc-image");
      modal.hidden = false;
      document.body.classList.add("tns-fc-modal-open");
      modal.querySelector(".tns-fc-modal__close").focus();
      return;
    }
    if (e.target.closest("[data-fc-close]")) close();
  });
  document.addEventListener("keydown", function (e) {
    if (modal.hidden) return;
    if (e.key === "Escape") close();
    if (e.key === "Tab") {
      var focusables = modal.querySelectorAll(
        'button,[href],input,[tabindex]:not([tabindex="-1"])',
      );
      if (!focusables.length) return;
      var first = focusables[0],
        last = focusables[focusables.length - 1];
      if (e.shiftKey && document.activeElement === first) {
        e.preventDefault();
        last.focus();
      } else if (!e.shiftKey && document.activeElement === last) {
        e.preventDefault();
        first.focus();
      }
    }
  });
})();
