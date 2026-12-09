/**
 * I&G Training Academy - Frontend Interactions, Native Dialog, Filters & Safe DOM Helpers
 */
(function () {
  var activeBooking = null;

  function addLine(parent, label, value) {
    var row = document.createElement('div');
    var strong = document.createElement('strong');
    strong.textContent = label + ' ';
    row.appendChild(strong);
    row.appendChild(document.createTextNode(String(value || '')));
    parent.appendChild(row);
  }

  function safeHttpUrl(url) {
    try {
      var parsed = new URL(url, window.location.origin);
      if (parsed.protocol === 'http:' || parsed.protocol === 'https:') {
        return parsed.href;
      }
    } catch (err) {}
    return '#';
  }

  // Sticky Header scroll state & mobile drawer
  var header = document.getElementById('mdv-site-header');
  if (header) {
    var onScroll = function () {
      header.classList.toggle('is-scrolled', window.scrollY > 12);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  var mobileBtn = document.getElementById('mdv-mobile-menu-btn');
  var mobileDrawer = document.getElementById('mdv-mobile-drawer');
  if (mobileBtn && mobileDrawer) {
    mobileBtn.addEventListener('click', function () {
      var open = mobileDrawer.classList.toggle('is-open');
      mobileDrawer.hidden = !open;
      mobileBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  // Native <dialog> light-dismiss fallback for browsers without closedby="any"
  if (!('closedBy' in HTMLDialogElement.prototype)) {
    var outside = function (e, dialog) {
      var r = dialog.getBoundingClientRect();
      return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
    };
    document.querySelectorAll('dialog[closedby="any"]').forEach(function (dialog) {
      var pressedOutside = false;
      dialog.addEventListener('pointerdown', function (e) { pressedOutside = outside(e, dialog); });
      dialog.addEventListener('pointerup', function (e) {
        if (pressedOutside && outside(e, dialog)) dialog.close();
      });
    });
  }

  // Booking Modal (native <dialog>.showModal())
  window.mdvOpenBookingModal = function (course) {
    activeBooking = course;
    var modal = document.getElementById('mdv-booking-modal');
    if (!modal) return;
    document.getElementById('mdv-booking-form-wrap').hidden = false;
    document.getElementById('mdv-receipt-view').hidden = true;
    var errEl = document.getElementById('mdv-booking-error');
    if (errEl) { errEl.style.display = 'none'; errEl.textContent = ''; }

    var qty = Math.max(1, Number(course.participants || 1));
    var vatRate = (window.MDV_CONFIG && window.MDV_CONFIG.vatRate) || 18;
    var subtotal = Number(course.price || 95) * qty;
    var vat = subtotal * (vatRate / 100);
    var total = subtotal + vat;

    document.getElementById('mdv-summary-course').textContent = course.title + (qty > 1 ? ' × ' + qty : '');
    document.getElementById('mdv-summary-session').textContent = course.session || 'Standard Session';

    var totalsEl = document.getElementById('mdv-summary-totals');
    totalsEl.textContent = '';
    totalsEl.appendChild(document.createTextNode('Subtotal: €' + subtotal.toFixed(2) + ' + VAT (' + vatRate + '%): €' + vat.toFixed(2) + ' — '));
    var totalStrong = document.createElement('strong');
    totalStrong.textContent = 'Total: €' + total.toFixed(2);
    totalsEl.appendChild(totalStrong);

    if (typeof modal.showModal === 'function') {
      modal.showModal();
    } else {
      modal.setAttribute('open', '');
    }
  };

  window.mdvCloseBookingModal = function () {
    var modal = document.getElementById('mdv-booking-modal');
    if (!modal) return;
    if (typeof modal.close === 'function') modal.close();
    else modal.removeAttribute('open');
  };

  window.mdvSubmitBooking = async function (e) {
    e.preventDefault();
    if (!activeBooking) return false;
    var btn = document.getElementById('mdv-pay-btn');
    var errEl = document.getElementById('mdv-booking-error');
    btn.disabled = true;
    btn.textContent = 'Processing Payment...';
    if (errEl) { errEl.style.display = 'none'; errEl.textContent = ''; }

    try {
      var participants = Math.max(1, Number(activeBooking.participants || 1));
      var intentRes = await fetch(window.MDV_CONFIG.restUrl + 'booking/intent', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': window.MDV_CONFIG.nonce },
        body: JSON.stringify({ course_id: activeBooking.id, participants: participants })
      });
      var intentData = await intentRes.json();
      if (!intentRes.ok || intentData.error) {
        throw new Error(intentData.error || 'Unable to initialize payment.');
      }

      var confirmRes = await fetch(window.MDV_CONFIG.restUrl + 'booking/confirm', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': window.MDV_CONFIG.nonce },
        body: JSON.stringify({
          course_id: activeBooking.id,
          participants: participants,
          session_label: activeBooking.session,
          customer_name: document.getElementById('mdv-bk-name').value,
          customer_email: document.getElementById('mdv-bk-email').value,
          payment_method: document.getElementById('mdv-bk-method').value,
          intent_id: intentData.intent_id || ''
        })
      });
      var receipt = await confirmRes.json();
      if (!confirmRes.ok || !receipt.success) {
        throw new Error(receipt.error || 'Booking confirmation failed.');
      }

      document.getElementById('mdv-booking-form-wrap').hidden = true;
      document.getElementById('mdv-receipt-view').hidden = false;
      document.getElementById('mdv-rc-number').textContent = receipt.receipt_number;

      var details = document.getElementById('mdv-rc-details');
      details.textContent = '';
      addLine(details, 'Issuer:', receipt.company_name + ' (' + receipt.company_vat + ')');
      addLine(details, 'Course:', receipt.course_title + ' × ' + (receipt.participants || 1));
      addLine(details, 'Session:', receipt.session_label);
      addLine(details, 'Date:', receipt.date);
      addLine(details, 'Total Paid (incl. VAT):', '€' + Number(receipt.total).toFixed(2));

      document.getElementById('mdv-rc-access-link').href = safeHttpUrl(receipt.access_link);
    } catch (err) {
      if (errEl) {
        errEl.textContent = err.message || 'Payment error.';
        errEl.style.display = 'block';
      }
    } finally {
      btn.disabled = false;
      btn.textContent = 'Complete Payment & Issue Fiscal Receipt';
    }
    return false;
  };

  // Single Course Session Radios & Participant Multiplier
  var bookingWidget = document.getElementById('ig-single-booking-widget');
  if (bookingWidget) {
    var unitPrice = Number(bookingWidget.getAttribute('data-unit-price') || 95);
    var qtyInput = document.getElementById('ig-participants-qty');
    var bookBtn = document.getElementById('ig-book-now-btn');

    bookingWidget.querySelectorAll('input[name="ig_session_radio"]').forEach(function (radio) {
      radio.addEventListener('change', function () {
        bookingWidget.querySelectorAll('.ig-session-option').forEach(function (lbl) {
          lbl.classList.remove('is-selected');
        });
        radio.closest('.ig-session-option').classList.add('is-selected');
      });
    });

    if (qtyInput && bookBtn) {
      qtyInput.addEventListener('input', function () {
        var q = Math.max(1, Math.min(50, Number(qtyInput.value || 1)));
        bookBtn.textContent = 'Book now · €' + Math.round(unitPrice * q);
      });
    }

    if (bookBtn) {
      bookBtn.addEventListener('click', function () {
        var checkedRadio = bookingWidget.querySelector('input[name="ig_session_radio"]:checked');
        var q = qtyInput ? Math.max(1, Math.min(50, Number(qtyInput.value || 1))) : 1;
        window.mdvOpenBookingModal({
          id: Number(bookBtn.getAttribute('data-course-id')),
          title: bookBtn.getAttribute('data-course-title'),
          price: Number(bookBtn.getAttribute('data-course-price')),
          format: bookBtn.getAttribute('data-course-format'),
          participants: q,
          session: checkedRadio ? checkedRadio.value : 'Instant On-Demand Access'
        });
      });
    }
  }

  // Home Popular Courses Format Tabs
  var homeTabs = document.getElementById('ig-home-filter-tabs');
  var homeGrid = document.getElementById('ig-home-course-grid');
  if (homeTabs && homeGrid) {
    homeTabs.querySelectorAll('.mdv-filter-tab').forEach(function (tab) {
      tab.addEventListener('click', function () {
        homeTabs.querySelectorAll('.mdv-filter-tab').forEach(function (t) { t.classList.remove('is-active'); });
        tab.classList.add('is-active');
        var fmt = tab.getAttribute('data-format');
        homeGrid.querySelectorAll('.mdv-course-card').forEach(function (card) {
          card.style.display = (fmt === 'all' || card.getAttribute('data-format') === fmt) ? '' : 'none';
        });
      });
    });
  }

  // Testimonials 3-dot Carousel
  document.querySelectorAll('[data-ig-testimonials]').forEach(function (wrap) {
    var slides = wrap.querySelectorAll('.ig-testimonial-slide');
    var dots = wrap.querySelectorAll('.ig-quote-dot');
    dots.forEach(function (dot) {
      dot.addEventListener('click', function () {
        var target = Number(dot.getAttribute('data-slide'));
        slides.forEach(function (s, idx) { s.hidden = idx !== target; });
        dots.forEach(function (d, idx) { d.classList.toggle('is-active', idx === target); });
      });
    });
  });

  // Archive Page (/courses) Live Search, Sidebar Filters & Sort
  var archiveGrid = document.getElementById('ig-archive-grid');
  if (archiveGrid) {
    var searchEl = document.getElementById('ig-cat-search');
    var sortEl = document.getElementById('ig-cat-sort');
    var priceSlider = document.getElementById('ig-filter-price');
    var priceVal = document.getElementById('ig-price-val');
    var countEl = document.getElementById('ig-course-count');
    var emptyEl = document.getElementById('ig-archive-empty');
    var pillWrap = document.getElementById('ig-cat-format-pills');
    var cards = Array.prototype.slice.call(archiveGrid.querySelectorAll('.mdv-course-card'));

    var applyArchiveFilters = function () {
      var kw = (searchEl ? searchEl.value : '').trim().toLowerCase();
      var maxPrice = priceSlider ? Number(priceSlider.value) : 999;
      if (priceVal) priceVal.textContent = String(maxPrice);

      var checkedFmts = Array.prototype.slice.call(document.querySelectorAll('.ig-filter-fmt:checked')).map(function (c) { return c.value; });
      var checkedCats = Array.prototype.slice.call(document.querySelectorAll('.ig-filter-cat:checked')).map(function (c) { return c.value; });
      var durRadio = document.querySelector('input[name="ig_dur"]:checked');
      var dur = durRadio ? durRadio.value : 'any';
      var lvlRadio = document.querySelector('input[name="ig_lvl"]:checked');
      var lvl = lvlRadio ? lvlRadio.value : 'any';

      var sortMode = sortEl ? sortEl.value : 'popular';
      var sorted = cards.slice().sort(function (a, b) {
        if (sortMode === 'price_asc') return Number(a.getAttribute('data-price')) - Number(b.getAttribute('data-price'));
        if (sortMode === 'price_desc') return Number(b.getAttribute('data-price')) - Number(a.getAttribute('data-price'));
        if (sortMode === 'az') return (a.getAttribute('data-name') || '').localeCompare(b.getAttribute('data-name') || '');
        return 0;
      });

      var visible = 0;
      sorted.forEach(function (card) {
        archiveGrid.appendChild(card);
        var fmt = card.getAttribute('data-format');
        var cat = card.getAttribute('data-category');
        var pr = Number(card.getAttribute('data-price'));
        var db = card.getAttribute('data-duration-bucket');
        var lv = card.getAttribute('data-level');
        var txt = card.getAttribute('data-title') || '';

        var match = (!kw || txt.indexOf(kw) !== -1)
          && (checkedFmts.length === 0 || checkedFmts.indexOf(fmt) !== -1)
          && (checkedCats.length === 0 || checkedCats.indexOf(cat) !== -1)
          && (dur === 'any' || db === dur)
          && (lvl === 'any' || lv === lvl)
          && (pr <= maxPrice);

        card.style.display = match ? '' : 'none';
        if (match) visible++;
      });

      if (countEl) countEl.textContent = visible + (visible === 1 ? ' course found' : ' courses found');
      if (emptyEl) emptyEl.style.display = visible === 0 ? 'block' : 'none';
    };

    if (pillWrap) {
      pillWrap.querySelectorAll('.mdv-filter-tab').forEach(function (pill) {
        pill.addEventListener('click', function () {
          pillWrap.querySelectorAll('.mdv-filter-tab').forEach(function (p) { p.classList.remove('is-active'); });
          pill.classList.add('is-active');
          var targetFmt = pill.getAttribute('data-format');
          document.querySelectorAll('.ig-filter-fmt').forEach(function (cb) {
            cb.checked = (targetFmt !== 'all' && cb.value === targetFmt);
          });
          applyArchiveFilters();
        });
      });
    }

    if (searchEl) searchEl.addEventListener('input', applyArchiveFilters);
    if (sortEl) sortEl.addEventListener('change', applyArchiveFilters);
    if (priceSlider) priceSlider.addEventListener('input', applyArchiveFilters);
    document.querySelectorAll('.ig-filter-fmt, .ig-filter-cat, input[name="ig_dur"], input[name="ig_lvl"]').forEach(function (el) {
      el.addEventListener('change', applyArchiveFilters);
    });

    var resetBtn = document.getElementById('ig-reset-filters');
    if (resetBtn) {
      resetBtn.addEventListener('click', function () {
        if (searchEl) searchEl.value = '';
        if (priceSlider) priceSlider.value = '200';
        document.querySelectorAll('.ig-filter-fmt, .ig-filter-cat').forEach(function (c) { c.checked = false; });
        var anyDur = document.querySelector('input[name="ig_dur"][value="any"]');
        var anyLvl = document.querySelector('input[name="ig_lvl"][value="any"]');
        if (anyDur) anyDur.checked = true;
        if (anyLvl) anyLvl.checked = true;
        if (pillWrap) {
          pillWrap.querySelectorAll('.mdv-filter-tab').forEach(function (p) {
            p.classList.toggle('is-active', p.getAttribute('data-format') === 'all');
          });
        }
        applyArchiveFilters();
      });
    }

    applyArchiveFilters();
  }

  // Auth Tabs on /login (Login | Register | Business)
  var authTabs = document.getElementById('ig-auth-tabs');
  if (authTabs) {
    authTabs.querySelectorAll('.mdv-filter-tab').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var mode = btn.getAttribute('data-tab');
        authTabs.querySelectorAll('.mdv-filter-tab').forEach(function (b) {
          var active = b === btn;
          b.classList.toggle('is-active', active);
          b.style.background = active ? '' : 'transparent';
        });
        var loginEl = document.getElementById('ig-auth-login');
        var regEl = document.getElementById('ig-auth-register');
        var bizEl = document.getElementById('ig-auth-business');
        if (loginEl) loginEl.hidden = mode !== 'login';
        if (regEl) regEl.hidden = mode !== 'register';
        if (bizEl) bizEl.hidden = mode !== 'business';
      });
    });
  }

  window.mdvRegisterStudent = async function (e, form) {
    e.preventDefault();
    var fd = new FormData(form);
    var res = await fetch(window.MDV_CONFIG.restUrl + 'auth/register', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(Object.fromEntries(fd))
    });
    var data = await res.json();
    if (data.success) window.location.reload();
    else alert(data.error || 'Registration failed');
    return false;
  };

  // Newsletter Subscribe (XSS-safe DOM update)
  window.mdvHandleSubscribe = async function (e, form) {
    e.preventDefault();
    var email = form.querySelector('input[name="email"]').value;
    var res = await fetch(window.MDV_CONFIG.restUrl + 'subscribe', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ email: email })
    });
    var data = await res.json();
    var p = document.createElement('p');
    p.style.fontSize = '0.85rem';
    p.style.color = '#34d399';
    p.style.margin = '0';
    p.textContent = data.message || 'Subscribed!';
    form.textContent = '';
    form.appendChild(p);
    return false;
  };

  // Contact Enquiry Form
  window.mdvSubmitContact = async function (e, form) {
    e.preventDefault();
    var statusEl = document.getElementById('ig-contact-status');
    var fd = new FormData(form);
    var res = await fetch(window.MDV_CONFIG.restUrl + 'contact', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(Object.fromEntries(fd))
    });
    var data = await res.json();
    if (statusEl) {
      statusEl.style.color = res.ok && data.success ? 'var(--ig-success)' : '#dc2626';
      statusEl.textContent = data.message || data.error || 'Submitted.';
    }
    if (res.ok && data.success) form.reset();
    return false;
  };

  window.mdvRegisterCompany = async function (e, form) {
    e.preventDefault();
    var fd = new FormData(form);
    var res = await fetch(window.MDV_CONFIG.restUrl + 'business/register', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(Object.fromEntries(fd))
    });
    var data = await res.json();
    if (data.success) window.location.reload();
    else alert(data.error || 'Registration failed');
    return false;
  };

  window.mdvAddEmployee = async function (e, form) {
    e.preventDefault();
    var fd = new FormData(form);
    var res = await fetch(window.MDV_CONFIG.restUrl + 'business/employee', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': window.MDV_CONFIG.nonce },
      body: JSON.stringify(Object.fromEntries(fd))
    });
    var data = await res.json();
    if (data.success) window.location.reload();
    else alert(data.error || 'Failed to add employee');
    return false;
  };

  window.mdvAssignCourse = async function (e, form) {
    e.preventDefault();
    var fd = new FormData(form);
    var res = await fetch(window.MDV_CONFIG.restUrl + 'business/assign', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': window.MDV_CONFIG.nonce },
      body: JSON.stringify(Object.fromEntries(fd))
    });
    var data = await res.json();
    if (data.success) window.location.reload();
    else alert(data.error || 'Failed to assign course');
    return false;
  };

  window.mdvQuickAsk = function (text) {
    var input = document.getElementById('mdv-ai-input');
    if (!input) return;
    input.value = text;
    window.mdvSendAiMessage(new Event('submit'));
  };

  window.mdvSendAiMessage = async function (e) {
    if (e && e.preventDefault) e.preventDefault();
    var input = document.getElementById('mdv-ai-input');
    var box = document.getElementById('mdv-ai-messages');
    var prompts = document.getElementById('mdv-ai-prompts');
    var msg = input.value.trim();
    if (!msg) return false;
    input.value = '';
    if (prompts) prompts.style.display = 'none';

    var u = document.createElement('div');
    u.className = 'mdv-ai-msg is-user';
    u.textContent = msg;
    box.appendChild(u);
    box.scrollTop = box.scrollHeight;

    var res = await fetch(window.MDV_CONFIG.restUrl + 'ai-chat', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ message: msg })
    });
    var data = await res.json();

    var b = document.createElement('div');
    b.className = 'mdv-ai-msg is-bot';
    b.textContent = data.reply || 'Please contact us on WhatsApp for assistance.';
    box.appendChild(b);
    box.scrollTop = box.scrollHeight;
    return false;
  };
})();
