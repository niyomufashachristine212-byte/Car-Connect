(function () {
  'use strict';

  // ---- Filter drawer --------------------------------------------------------
  var panel = document.getElementById('filterPanel');
  var toggle = document.getElementById('filterToggle');
  var backdrop = document.getElementById('filterBackdrop');

  function setFilter(open) {
    if (!panel) return;
    panel.hidden = !open;
    backdrop.hidden = !open;
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  if (toggle) {
    toggle.addEventListener('click', function () { setFilter(panel.hidden); });
    backdrop.addEventListener('click', function () { setFilter(false); });
    var close = document.getElementById('filterClose');
    if (close) close.addEventListener('click', function () { setFilter(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setFilter(false); });
  }

  // Keep return date >= pick-up date in every date pair
  document.querySelectorAll('input[name="pickup"], input[name="start_date"]').forEach(function (a) {
    var form = a.form;
    if (!form) return;
    var b = form.querySelector('input[name="return"], input[name="end_date"]');
    if (!b) return;
    a.addEventListener('change', function () { if (a.value) { b.min = a.value; if (b.value && b.value < a.value) b.value = a.value; } });
  });

  // ---- Mobile categories + user menu ---------------------------------------
  var menu = document.getElementById('menuToggle');
  var mnav = document.getElementById('mobileNav');
  if (menu && mnav) {
    menu.addEventListener('click', function () {
      mnav.hidden = !mnav.hidden;
      menu.setAttribute('aria-expanded', mnav.hidden ? 'false' : 'true');
    });
  }
  var ut = document.getElementById('userToggle');
  var ud = document.getElementById('userDropdown');
  if (ut && ud) {
    ut.addEventListener('click', function (e) { e.stopPropagation(); ud.classList.toggle('open'); });
    document.addEventListener('click', function () { ud.classList.remove('open'); });
  }

  // ---- Owner dashboard menus -----------------------------------------------
  var ownerMenuButtons = Array.prototype.slice.call(document.querySelectorAll('[data-owner-menu-toggle]'));
  function closeOwnerMenus() {
    ownerMenuButtons.forEach(function (button) {
      var target = document.getElementById(button.getAttribute('aria-controls'));
      if (target) target.hidden = true;
      button.setAttribute('aria-expanded', 'false');
    });
  }
  ownerMenuButtons.forEach(function (button) {
    var target = document.getElementById(button.getAttribute('aria-controls'));
    if (!target) return;
    button.addEventListener('click', function (event) {
      event.stopPropagation();
      var shouldOpen = target.hidden;
      closeOwnerMenus();
      target.hidden = !shouldOpen;
      button.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
    });
  });
  document.addEventListener('click', function (event) {
    if (!event.target.closest('.owner-menu')) closeOwnerMenus();
  });
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') closeOwnerMenus();
  });

  // ---- Flash notifications -------------------------------------------------
  document.querySelectorAll('.flash-wrap .flash').forEach(function (flash) {
    var wrap = flash.parentNode;
    var timer = window.setTimeout(dismissFlash, 5000);
    var close = flash.querySelector('.flash-close');

    function dismissFlash() {
      if (!flash.parentNode || flash.classList.contains('is-dismissing')) return;
      flash.classList.add('is-dismissing');
      window.setTimeout(function () {
        if (flash.parentNode) flash.parentNode.removeChild(flash);
        if (wrap.parentNode && !wrap.querySelector('.flash')) wrap.parentNode.removeChild(wrap);
      }, 200);
    }

    if (close) {
      close.addEventListener('click', function () {
        window.clearTimeout(timer);
        dismissFlash();
      });
    }
  });

  // ---- Rotating featured hero cars -----------------------------------------
  var heroImages = Array.prototype.slice.call(document.querySelectorAll('.hero-bg-car[data-hero-slide]'));
  var heroCards = Array.prototype.slice.call(document.querySelectorAll('.fc-2[data-hero-slide]'));
  if (heroImages.length > 1 && heroImages.length === heroCards.length) {
    var heroIndex = 0;
    window.setInterval(function () {
      heroImages[heroIndex].classList.remove('is-active');
      heroImages[heroIndex].setAttribute('aria-hidden', 'true');
      heroCards[heroIndex].classList.remove('is-active');
      heroCards[heroIndex].setAttribute('aria-hidden', 'true');
      heroCards[heroIndex].setAttribute('tabindex', '-1');

      heroIndex = (heroIndex + 1) % heroImages.length;
      heroImages[heroIndex].classList.add('is-active');
      heroImages[heroIndex].setAttribute('aria-hidden', 'false');
      heroCards[heroIndex].classList.add('is-active');
      heroCards[heroIndex].setAttribute('aria-hidden', 'false');
      heroCards[heroIndex].setAttribute('tabindex', '0');
    }, 5000);
  }

  // ---- Favourites (saved in this browser only) ------------------------------
  var favs = [];
  try { favs = JSON.parse(localStorage.getItem('cc_favs') || '[]'); } catch (e) { favs = []; }
  document.querySelectorAll('.fav').forEach(function (btn) {
    var id = btn.getAttribute('data-fav');
    if (favs.indexOf(id) > -1) btn.classList.add('on');
    btn.addEventListener('click', function () {
      var i = favs.indexOf(id);
      if (i > -1) favs.splice(i, 1); else favs.push(id);
      btn.classList.toggle('on');
      try { localStorage.setItem('cc_favs', JSON.stringify(favs)); } catch (e) {}
    });
  });

  // ---- Booking total preview (server recalculates the real price) ----------
  var book = document.getElementById('bookForm');
  if (book) {
    var price = parseInt(book.getAttribute('data-price'), 10) || 0;
    var rate = parseFloat(book.getAttribute('data-commission')) || 0;
    var s = book.querySelector('[name="start_date"]');
    var en = book.querySelector('[name="end_date"]');
    var fmt = function (n) { return 'RWF ' + Math.round(n).toLocaleString('en-US'); };
    var calc = function () {
      var box = document.getElementById('totalBox');
      if (!s.value || !en.value) { box.hidden = true; return; }
      var d = Math.round((new Date(en.value) - new Date(s.value)) / 86400000);
      if (isNaN(d) || d < 0) { box.hidden = true; return; }
      d = Math.max(1, d);
      document.getElementById('tDays').textContent = d + (d === 1 ? ' day' : ' days');
      document.getElementById('tSub').textContent = fmt(price * d);
      document.getElementById('tFee').textContent = fmt(price * d * rate);
      document.getElementById('tTotal').textContent = fmt(price * d);
      box.hidden = false;
    };
    s.addEventListener('change', calc);
    en.addEventListener('change', calc);
    calc();
  }
  // ---- Registration: show the KYC step only for car owners -----------------
  var kyc = document.getElementById('kycFields');
  if (kyc) {
    var roleInputs = document.querySelectorAll('#registerForm input[name="role"]');
    var idType = document.getElementById('kycIdType');
    var back = document.getElementById('kycBack');
    var syncKyc = function () {
      var checked = document.querySelector('#registerForm input[name="role"]:checked');
      var isOwner = checked && checked.value === 'owner';
      kyc.hidden = !isOwner;
      kyc.disabled = !isOwner; // a disabled fieldset is neither validated nor submitted
    };
    var syncBack = function () {
      if (!back) return;
      var isPassport = idType && idType.value === 'passport';
      back.hidden = isPassport;
      back.querySelector('input').required = !isPassport;
    };
    roleInputs.forEach(function (r) { r.addEventListener('change', syncKyc); });
    if (idType) idType.addEventListener('change', syncBack);
    syncKyc();
    syncBack();
  }
})();
