/**
 * main.js
 * ---------------------------------------------------------------
 * Site-wide JavaScript: mobile nav, toast notifications, header
 * search autocomplete, wishlist AJAX toggling, quantity steppers,
 * modals (size guide), FAQ accordion, and flash-message auto-hide.
 * Vanilla JS only — no frameworks, no build step required.
 * ---------------------------------------------------------------
 */
document.addEventListener('DOMContentLoaded', function () {

  /* ===================== MOBILE NAV DRAWER ===================== */
  var menuToggle = document.getElementById('mobileMenuToggle');
  var mainNav = document.getElementById('mainNav');
  if (menuToggle && mainNav) {
    menuToggle.addEventListener('click', function () {
      mainNav.classList.toggle('open');
    });
    document.addEventListener('click', function (e) {
      if (mainNav.classList.contains('open') && !mainNav.contains(e.target) && e.target !== menuToggle) {
        mainNav.classList.remove('open');
      }
    });
  }

  /* ===================== TOAST NOTIFICATIONS ===================== */
  window.showToast = function (message, type) {
    type = type || 'success';
    var container = document.getElementById('toast-container');
    if (!container) return;

    var toast = document.createElement('div');
    toast.className = 'toast toast-' + type;
    toast.textContent = message;
    container.appendChild(toast);

    setTimeout(function () {
      toast.classList.add('toast-out');
      setTimeout(function () { toast.remove(); }, 250);
    }, 2800);
  };

  // Auto-dismiss server-rendered flash banners after a few seconds
  document.querySelectorAll('.flash-messages .flash').forEach(function (flash) {
    setTimeout(function () {
      flash.style.transition = 'opacity 0.4s ease';
      flash.style.opacity = '0';
      setTimeout(function () { flash.remove(); }, 400);
    }, 4000);
  });

  /* ===================== CSRF TOKEN HELPER ===================== */
  function getCsrfToken() {
    var input = document.querySelector('input[name="csrf_token"]');
    return input ? input.value : '';
  }

  /* ===================== HEADER SEARCH AUTOCOMPLETE ===================== */
  var searchInput = document.getElementById('searchInput');
  var searchSuggestions = document.getElementById('searchSuggestions');
  var searchDebounce;

  if (searchInput && searchSuggestions) {
    searchInput.addEventListener('input', function () {
      clearTimeout(searchDebounce);
      var query = searchInput.value.trim();

      if (query.length < 2) {
        searchSuggestions.classList.remove('active');
        searchSuggestions.innerHTML = '';
        return;
      }

      searchDebounce = setTimeout(function () {
        fetch('search-suggest.php?q=' + encodeURIComponent(query))
          .then(function (res) { return res.json(); })
          .then(function (results) {
            renderSearchSuggestions(results);
          })
          .catch(function () { /* fail silently — user can still hit Enter to search */ });
      }, 250);
    });

    document.addEventListener('click', function (e) {
      if (!searchSuggestions.contains(e.target) && e.target !== searchInput) {
        searchSuggestions.classList.remove('active');
      }
    });
  }

  function renderSearchSuggestions(results) {
    if (!results.length) {
      searchSuggestions.innerHTML = '<div class="search-suggestion-empty">No matching products</div>';
      searchSuggestions.classList.add('active');
      return;
    }
    var html = results.map(function (item) {
      return '<a href="' + item.url + '" class="search-suggestion-item">' +
        '<img src="' + item.image + '" alt="">' +
        '<div><div>' + item.name + '</div><small>' + item.price + '</small></div>' +
        '</a>';
    }).join('');
    searchSuggestions.innerHTML = html;
    searchSuggestions.classList.add('active');
  }

  /* ===================== WISHLIST TOGGLE (AJAX) ===================== */
  document.body.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-wishlist-toggle]');
    if (!btn) return;
    e.preventDefault();

    var productId = btn.getAttribute('data-product-id');
    var formData = new FormData();
    formData.append('product_id', productId);
    formData.append('csrf_token', getCsrfToken());

    fetch('wishlist.php', { method: 'POST', body: formData })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (data.message === 'login_required') {
          showToast('Please log in to save items to your wishlist.', 'error');
          setTimeout(function () { window.location.href = 'login.php'; }, 1200);
          return;
        }
        if (data.in_wishlist) {
          btn.classList.add('active');
          btn.textContent = '♥';
          showToast('Added to wishlist!');
        } else {
          btn.classList.remove('active');
          btn.textContent = '♡';
          showToast('Removed from wishlist.');
        }
      })
      .catch(function () { showToast('Something went wrong. Please try again.', 'error'); });
  });

  /* ===================== QUANTITY STEPPERS (product page + cart) ===================== */
  document.body.addEventListener('click', function (e) {
    var incBtn = e.target.closest('[data-qty-increase]');
    var decBtn = e.target.closest('[data-qty-decrease]');
    if (!incBtn && !decBtn) return;

    var stepper = (incBtn || decBtn).closest('.qty-stepper');
    var input = stepper.querySelector('input[type="number"]');
    if (!input) return;

    var min = parseInt(input.getAttribute('min') || '1', 10);
    var max = parseInt(input.getAttribute('max') || '9999', 10);
    var value = parseInt(input.value || '1', 10);

    if (incBtn) value = Math.min(max, value + 1);
    if (decBtn) value = Math.max(min, value - 1);
    input.value = value;
  });

  /* ===================== SIZE GUIDE / GENERIC MODALS ===================== */
  document.body.addEventListener('click', function (e) {
    var opener = e.target.closest('[data-open-modal]');
    if (opener) {
      var modal = document.getElementById(opener.getAttribute('data-open-modal'));
      if (modal) modal.classList.add('open');
    }
    var closer = e.target.closest('[data-close-modal]');
    if (closer || e.target.classList.contains('modal-overlay')) {
      document.querySelectorAll('.modal-overlay.open').forEach(function (m) { m.classList.remove('open'); });
    }
  });

  /* ===================== FAQ ACCORDION ===================== */
  document.body.addEventListener('click', function (e) {
    var question = e.target.closest('[data-faq-toggle]');
    if (!question) return;
    var item = question.closest('.faq-item');
    var wasOpen = item.classList.contains('open');
    document.querySelectorAll('.faq-item.open').forEach(function (el) { el.classList.remove('open'); });
    if (!wasOpen) item.classList.add('open');
  });

  /* ===================== SHOP: MOBILE FILTER TOGGLE ===================== */
  var filterToggle = document.getElementById('filterToggleMobile');
  var filterForm = document.getElementById('filterForm');
  if (filterToggle && filterForm) {
    filterToggle.addEventListener('click', function () {
      filterForm.classList.toggle('open');
    });
  }

  /* ===================== CART BADGE LOCALSTORAGE MIRROR ===================== */
  // Keeps the cart icon count in sync instantly across tabs without a full
  // reload; the PHP session remains the single source of truth for the
  // actual cart contents used at checkout.
  var cartCountEl = document.getElementById('cartCount');
  if (cartCountEl) {
    try { localStorage.setItem('laura_cart_count', cartCountEl.textContent); } catch (err) {}
  }

  /* ===================== ADD TO CART FORM (AJAX) ===================== */
  var addToCartForm = document.getElementById('addToCartForm');
  if (addToCartForm) {
    addToCartForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var submitBtn = document.getElementById('addToCartBtn');
      var originalText = submitBtn.textContent;
      submitBtn.textContent = 'Adding...';
      submitBtn.disabled = true;

      fetch('cart-actions.php', {
        method: 'POST',
        body: new FormData(addToCartForm),
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      })
        .then(function (res) { return res.json(); })
        .then(function (data) {
          showToast(data.message, data.success ? 'success' : 'error');
          if (data.success) {
            var cartCount = document.getElementById('cartCount');
            if (cartCount) {
              cartCount.textContent = data.cart_count;
              try { localStorage.setItem('laura_cart_count', data.cart_count); } catch (err) {}
            }
          }
        })
        .catch(function () { showToast('Could not add item. Please try again.', 'error'); })
        .finally(function () {
          submitBtn.textContent = originalText;
          submitBtn.disabled = false;
        });
    });
  }

  /* ===================== CART PAGE: QTY UPDATE (AJAX) ===================== */
  document.querySelectorAll('.cart-qty-form').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      fetch('cart-actions.php', {
        method: 'POST',
        body: new FormData(form),
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      })
        .then(function () { window.location.reload(); })
        .catch(function () { showToast('Could not update cart.', 'error'); });
    });
  });

});
