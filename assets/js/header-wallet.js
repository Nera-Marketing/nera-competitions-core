/**
 * Header wallet balance: re-reads the balance from a no-store endpoint so the chip is never
 * stale, whatever page cache served the HTML.
 */
(function () {
  'use strict';

  var cfg = window.neraWallet;
  if (!cfg || !cfg.ajaxUrl || !window.fetch) {
    return;
  }

  var inFlight = false;
  var lastRun = 0;

  function chips() {
    return document.querySelectorAll('a.nera-header-wallet');
  }

  function apply(data) {
    var list = chips();
    for (var i = 0; i < list.length; i++) {
      if (!data || !data.loggedIn) {
        list[i].parentNode.removeChild(list[i]);
        continue;
      }
      var amount = list[i].querySelector('.nera-header-wallet__amount');
      if (amount && amount.innerHTML !== data.html) {
        amount.innerHTML = data.html;
      }
      list[i].setAttribute('aria-label', data.label);
    }
  }

  function refresh(force) {
    var now = Date.now();
    if (inFlight || !chips().length || (!force && now - lastRun < 2000)) {
      return;
    }
    inFlight = true;
    lastRun = now;
    fetch(cfg.ajaxUrl + '?action=nera_wallet_balance&_=' + now, {
      credentials: 'same-origin',
      cache: 'no-store',
    })
      .then(function (r) {
        return r.ok ? r.json() : null;
      })
      .then(function (json) {
        if (json && json.success) {
          apply(json.data);
        }
      })
      .catch(function () {})
      .then(function () {
        inFlight = false;
      });
  }

  // Page load, and coming back via bfcache or a restored tab.
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
      refresh(true);
    });
  } else {
    refresh(true);
  }
  window.addEventListener('pageshow', function (e) {
    if (e.persisted) {
      refresh(true);
    }
  });
  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'visible') {
      refresh(false);
    }
  });

  // WooCommerce events (jQuery-triggered) that can change the balance.
  if (window.jQuery) {
    window.jQuery(document.body).on(
      'updated_checkout wc_fragments_refreshed wc_fragments_loaded added_to_cart removed_from_cart applied_coupon removed_coupon',
      function () {
        refresh(false);
      }
    );
  }
})();
