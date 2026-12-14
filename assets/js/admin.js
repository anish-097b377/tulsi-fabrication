/* Tulsi Fabrication — admin panel JS. Sidebar toggle, delete confirmations,
   flash dismissal, price-field toggle. No libraries. */
(function () {
  'use strict';

  // Sidebar on mobile
  var toggle = document.getElementById('sidebarToggle');
  var sidebar = document.getElementById('sidebar');
  if (toggle && sidebar) {
    toggle.addEventListener('click', function () {
      sidebar.classList.toggle('open');
    });
  }

  // Confirmation before destructive actions
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (!window.confirm(form.getAttribute('data-confirm'))) {
        e.preventDefault();
      }
    });
  });

  // Auto-dismiss flash messages
  var flash = document.querySelector('.flash');
  if (flash) {
    setTimeout(function () {
      flash.style.transition = 'opacity 0.4s';
      flash.style.opacity = '0';
      setTimeout(function () { flash.remove(); }, 450);
    }, 4000);
  }

  // "Price on request" disables the price input
  var poRequest = document.querySelector('input[name="price_on_request"]');
  var priceInput = document.querySelector('input[name="price"]');
  if (poRequest && priceInput) {
    var sync = function () { priceInput.disabled = poRequest.checked; };
    poRequest.addEventListener('change', sync);
    sync();
  }
})();
