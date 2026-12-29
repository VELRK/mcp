<!doctype html>
<html lang="en-IN">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php $this->load->helper('site_seo'); echo site_seo_head_html('home'); ?>
  <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/images/logo/favicon.svg') ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= base_url('assets/website/css/landing.css') ?>?v=20261229-whatsapp">
  <link rel="stylesheet" href="<?= base_url('assets/website/css/landing-home.css') ?>?v=20261229-whatsapp">
  <style>
    html.lead-modal-open, html.lead-modal-open body { overflow: hidden; }
    .lead-modal { position: fixed; inset: 0; z-index: 500; display: grid; place-items: center; padding: 24px; }
    .lead-modal[hidden] { display: none !important; }
    .lead-modal-backdrop { position: absolute; inset: 0; background: rgba(12, 18, 34, .62); }
    .lead-modal-dialog { position: relative; z-index: 1; width: min(440px, 100%); max-height: min(92dvh, 720px); overflow: auto; background: #fff; color: #0c1222; border-radius: 20px; padding: 28px 24px 22px; box-shadow: 0 24px 60px rgba(12, 18, 34, .28); }
    .lead-modal-close { position: absolute; top: 10px; right: 10px; width: 44px; height: 44px; border: 0; border-radius: 10px; background: transparent; color: #0c1222; cursor: pointer; }
    .lead-modal-kicker { margin: 0 36px 8px 0; font-size: 12px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: #5c6570; }
    .lead-modal-dialog h2 { margin: 0 36px 8px 0; font-size: 26px; line-height: 1.2; }
    .lead-modal-desc { margin: 0 0 18px; color: #5c6570; font-size: 15px; }
    .lead-modal-field { display: flex; flex-direction: column; gap: 6px; margin-bottom: 12px; }
    .lead-modal-field label { font-size: 13px; font-weight: 700; }
    .lead-modal-field input { width: 100%; min-height: 48px; border: 1px solid rgba(15, 23, 42, .14); border-radius: 10px; padding: 12px 14px; font: inherit; font-size: 16px; background: #f7f7f5; }
    .lead-modal-form .btn { width: 100%; min-height: 48px; justify-content: center; }
    .lead-modal-msg { margin: 0 0 12px; padding: 12px 14px; border-radius: 10px; font-size: 14px; }
    .lead-modal-msg[hidden] { display: none !important; }
    .lead-modal-msg.is-ok { background: #ecfdf5; color: #065f46; }
    .lead-modal-msg.is-err { background: #fef2f2; color: #991b1b; }
  </style>
</head>
<body class="page-home tap-home">
  <div class="lead-modal" id="leadModal" hidden>
    <div class="lead-modal-backdrop" data-lead-close></div>
    <div class="lead-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="leadModalTitle" aria-describedby="leadModalDesc" tabindex="-1">
      <button class="lead-modal-close" type="button" data-lead-close aria-label="Close">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true" focusable="false">
          <line x1="6" y1="6" x2="18" y2="18"></line>
          <line x1="18" y1="6" x2="6" y2="18"></line>
        </svg>
      </button>
      <p class="lead-modal-kicker">WhatsApp demo</p>
      <h2 id="leadModalTitle">Tell us where to WhatsApp you</h2>
      <p class="lead-modal-desc" id="leadModalDesc">Leave your name and WhatsApp number. We will reach out on WhatsApp about the WhatsApp product you need.</p>
      <form class="lead-modal-form" id="leadCaptureForm" method="post" action="<?= site_url('contact/save') ?>" novalidate>
        <?= sk_csrf_field() ?>
        <input type="hidden" name="lead_source" value="landing_popup">
        <div class="lead-modal-msg" id="leadFormMsg" data-form-msg hidden role="status" aria-live="polite" tabindex="-1"></div>
        <div class="lead-modal-field">
          <label for="leadName">Name</label>
          <input id="leadName" name="name" type="text" autocomplete="name" required maxlength="150" placeholder="Rahul Sharma">
        </div>
        <div class="lead-modal-field">
          <label for="leadPhone">Phone / WhatsApp number</label>
          <input id="leadPhone" name="phone" type="tel" inputmode="tel" autocomplete="tel" required maxlength="24" placeholder="+91 98765 43210">
        </div>
        <button class="btn btn-primary btn-lg" type="submit">
          <span>Request a WhatsApp callback</span>
        </button>
      <p style="font-size:12px;color:#5c6570;margin:12px 0 0;">We will use your details to respond to your enquiry. <a href="<?= site_url('privacy') ?>">Privacy policy</a>.</p>
      </form>
    </div>
  </div>


  <?php $this->load->view('website/partials/marketing_top', array('active' => 'home')); ?>
  <main id="main-content">
    <section class="tap-hero">
      <div class="wrap tap-hero-grid">
        <div class="tap-hero-copy">
          <span class="tap-tag"><span class="tap-dot"></span> Built for WhatsApp Business</span>
          <h1>WhatsApp AI Chatbot.<br>
          <span>Flows &amp; Bulk Messaging.</span></h1>
          <p>Answer customers with an AI chatbot, capture enquiries through WhatsApp Flows, and send bulk messages to opted-in contacts. Built for Indian businesses, with Tamil, Tanglish and English conversations.</p>
          <div class="tap-actions">
            <a class="btn btn-primary btn-lg" href="<?= site_url('contact') ?>#contact-form">Request a live demo →</a>
            <button class="btn btn-dark btn-lg" type="button" data-lead-open>Get a WhatsApp callback</button>
          </div>
          <div class="tap-proof"><span>✓ WhatsApp Cloud API</span><span>✓ Three focused products</span><span>✓ Real business use cases</span></div>
        </div>
        <div class="tap-visual" aria-label="Illustration of three WhatsApp product experiences">
          <div class="tap-visual-head"><div><span class="tap-overline">YOUR BUSINESS</span><strong>WhatsApp workspace</strong></div><span class="tap-live"><span class="tap-dot"></span> Illustrative demo</span></div>
          <div class="tap-chat">
            <div class="tap-chat-head"><span class="tap-avatar">A</span><div><b>AI Chatbot</b><small>Customer enquiry</small></div><span class="tap-chip">01</span></div>
            <div class="tap-bubble customer">Indha product available ah?</div>
            <div class="tap-bubble assistant">Vanakkam! Which size and colour are you looking for?</div>
            <div class="tap-bubble customer">Medium, green colour.</div>
          </div>
          <div class="tap-preview-row">
            <div class="tap-mini"><span class="tap-mini-icon">▤</span><b>WhatsApp Flows</b><small>Collect enquiry details</small><div class="tap-field">Product preference <span>⌄</span></div><div class="tap-field">Preferred date <span>▦</span></div><div class="tap-mini-button">Review enquiry</div></div>
            <div class="tap-mini"><span class="tap-mini-icon">↗</span><b>Bulk messaging</b><small>Opted-in customers</small><div class="tap-field">New collection update</div><div class="tap-pills"><span>Template</span><span>Consent</span></div><div class="tap-mini-button alt">Plan campaign</div></div>
          </div>
        </div>
      </div>
    </section>
    <section class="tap-section" id="products">
      <div class="wrap">
        <div class="tap-section-title"><span class="tap-tag">THREE PRODUCTS. ONE CHANNEL.</span><h2>Everything starts with WhatsApp</h2><p>Choose the workflow your business needs today. Each product solves a different part of the customer conversation.</p></div>
        <div class="tap-products">
          <article class="tap-product" id="whatsapp-ai-chatbot"><span class="tap-product-num">01 / CHATBOT</span><div class="tap-product-icon" aria-hidden="true">✳</div><h3>WhatsApp AI Chatbot</h3><p>Respond to repeated questions about your products, services and business using approved information. Let staff confirm exceptions.</p><ul><li>Tamil, Tanglish and English enquiries</li><li>Price, availability and FAQ questions</li><li>Clear next steps for complex requests</li></ul><a href="<?= site_url('platform') ?>#whatsapp-ai-chatbot">Explore AI Chatbot →</a></article>
          <article class="tap-product" id="whatsapp-flows"><span class="tap-product-num">02 / FLOWS</span><div class="tap-product-icon" aria-hidden="true">▤</div><h3>WhatsApp Flows</h3><p>Give customers interactive forms inside WhatsApp for structured enquiries, appointments, registrations and feedback.</p><ul><li>Collect the right details in one form</li><li>Guide customers with short questions</li><li>Review requests before confirmation</li></ul><a href="<?= site_url('platform') ?>#whatsapp-flows">Explore WhatsApp Flows →</a></article>
          <article class="tap-product" id="whatsapp-bulk-messaging"><span class="tap-product-num">03 / BULK MESSAGING</span><div class="tap-product-icon" aria-hidden="true">↗</div><h3>WhatsApp Bulk Messaging</h3><p>Send relevant campaigns to customers who have chosen to hear from you, using WhatsApp Business message templates as required.</p><ul><li>New collections, festive offers and updates</li><li>Consent-based recipient lists</li><li>Respect opt-outs and Meta messaging rules</li></ul><a href="<?= site_url('platform') ?>#whatsapp-bulk-messaging">Explore bulk messaging →</a></article>
        </div>
      </div>
    </section>
    <section class="tap-section tap-tinted" id="use-cases">
      <div class="wrap">
        <div class="tap-section-title"><span class="tap-tag">BUILT FOR REAL BUSINESS</span><h2>From the shop counter to the sales desk</h2><p>Start with a customer problem you already recognise.</p></div>
        <div class="tap-usecases">
          <article><div class="tap-use-label">01 · Retail</div><h3>Boutiques &amp; saree shops</h3><p>Answer size and colour questions, collect product preferences, and share collection updates with opted-in customers.</p><a href="<?= site_url('whatsapp-chatbot-for-boutiques') ?>">See boutique use cases →</a></article>
          <article><div class="tap-use-label">02 · Food</div><h3>Bakeries &amp; home businesses</h3><p>Answer menu questions, collect cake enquiry details through a Flow, and share seasonal updates with subscribers.</p><a href="<?= site_url('whatsapp-chatbot-for-bakeries') ?>">See bakery use cases →</a></article>
          <article><div class="tap-use-label">03 · Services</div><h3>Real estate &amp; local services</h3><p>Collect budget, property preferences or appointment requests inside WhatsApp, then confirm with your team.</p><a href="<?= site_url('solutions') ?>">Explore business solutions →</a></article>
        </div>
      </div>
    </section>
    <section class="tap-section" id="how-it-works">
      <div class="wrap tap-how-grid">
        <div><span class="tap-tag">GET STARTED</span><h2>Launch your first WhatsApp workflow</h2><p>We can discuss your business number, customer questions and the product you want to demonstrate. Onboarding depends on your Meta account eligibility.</p><a class="btn btn-primary" href="<?= site_url('channels') ?>">WhatsApp Business API setup →</a></div>
        <ol class="tap-steps"><li><b>01</b><div><strong>Choose your product</strong><p>AI chatbot, Flows or bulk messaging.</p></div></li><li><b>02</b><div><strong>Prepare your business information</strong><p>FAQs, form fields or consent-based contacts.</p></div></li><li><b>03</b><div><strong>Test with your team</strong><p>Review sample replies, forms or templates before launch.</p></div></li></ol>
      </div>
    </section>
    <section class="tap-section tap-dark" id="whatsapp-guides">
      <div class="wrap">
        <div class="tap-section-title"><span class="tap-tag">RESOURCES</span><h2>Practical WhatsApp guides</h2><p>Learn how to plan the right setup for your business.</p></div>
        <div class="tap-guides">
          <a href="<?= site_url('blog/whatsapp-business-app-vs-api-india') ?>"><small>SETUP</small>WhatsApp Business App vs API <span>→</span></a>
          <a href="<?= site_url('blog/whatsapp-chatbot-for-small-business-india') ?>"><small>CHATBOT</small>WhatsApp chatbot for small businesses <span>→</span></a>
          <a href="<?= site_url('blog/tamil-whatsapp-chatbot') ?>"><small>LANGUAGE</small>Tamil and Tanglish chatbot guide <span>→</span></a>
          <a href="<?= site_url('blog') ?>"><small>GUIDES</small>Explore the WhatsApp resource library <span>→</span></a>
        </div>
      </div>
    </section>
    <section class="tap-section" id="faq">
      <div class="wrap tap-faq"><div><span class="tap-tag">FAQ</span><h2>Common questions</h2><p>Want to see your own use case? <a href="<?= site_url('contact') ?>#contact-form">Request a demo.</a></p></div><div>
      <?php foreach (site_seo_home_faqs() as $faq): ?>
        <details><summary><?= htmlspecialchars($faq[0], ENT_QUOTES, 'UTF-8') ?></summary><p><?= htmlspecialchars($faq[1], ENT_QUOTES, 'UTF-8') ?></p></details>
      <?php endforeach; ?>
      </div></div>
    </section>
    <section class="tap-cta"><div class="wrap tap-cta-inner"><div><span class="tap-tag">LET'S TALK</span><h2>Which WhatsApp product will help your business?</h2><p>Tell us your customer enquiry or campaign goal. Request a demo to see how it can work.</p></div><div class="tap-actions"><a class="btn btn-primary btn-lg" href="<?= site_url('contact') ?>#contact-form">Request a demo →</a><a class="btn btn-dark btn-lg" href="https://wa.me/917598933686" data-contact-action="whatsapp">Chat on WhatsApp</a></div></div></section>
  </main>
  <?php $this->load->view('website/partials/marketing_bottom'); ?>
  <script>
  (function () {
    var root = document.getElementById('leadModal');
    var dialog = root ? root.querySelector('.lead-modal-dialog') : null;
    var form = document.getElementById('leadCaptureForm');
    if (!root || !dialog || !form) return;

    var storageKey = 'tap_lead_popup';
    var lastFocus = null;
    var closeTimer = null;
    var sending = false;

    function seen() {
      try {
        if (sessionStorage.getItem(storageKey) === '1') return true;
      } catch (e) {}
      return /(?:^|; )tap_lead_popup=1(?:;|$)/.test(document.cookie);
    }

    function remember() {
      try { sessionStorage.setItem(storageKey, '1'); } catch (e) {}
      var secure = location.protocol === 'https:' ? '; Secure' : '';
      document.cookie = 'tap_lead_popup=1; Path=/; SameSite=Lax' + secure;
    }

    function setBackgroundHidden(hide) {
      var nodes = document.body.children;
      for (var i = 0; i < nodes.length; i++) {
        var el = nodes[i];
        if (el === root) continue;
        if (hide) {
          el.setAttribute('inert', '');
          el.setAttribute('aria-hidden', 'true');
        } else {
          el.removeAttribute('inert');
          el.removeAttribute('aria-hidden');
        }
      }
    }

    function focusables() {
      return Array.prototype.slice.call(dialog.querySelectorAll(
        'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled])'
      )).filter(function (el) {
        return el.getAttribute('aria-hidden') !== 'true' && (el.offsetWidth > 0 || el.offsetHeight > 0 || el === document.activeElement);
      });
    }

    function onKey(e) {
      if (root.hidden) return;
      if (e.key === 'Escape') {
        e.preventDefault();
        close();
        return;
      }
      if (e.key !== 'Tab') return;
      var items = focusables();
      if (!items.length) {
        e.preventDefault();
        dialog.focus();
        return;
      }
      var first = items[0];
      var last = items[items.length - 1];
      var active = document.activeElement;
      if (!dialog.contains(active)) {
        e.preventDefault();
        (e.shiftKey ? last : first).focus();
        return;
      }
      if (e.shiftKey && (active === first || active === dialog)) {
        e.preventDefault();
        last.focus();
      } else if (!e.shiftKey && active === last) {
        e.preventDefault();
        first.focus();
      }
    }

    function open() {
      if (!root.hidden) return;
      lastFocus = document.activeElement;
      root.hidden = false;
      document.documentElement.classList.add('lead-modal-open');
      dialog.focus();
      setBackgroundHidden(true);
      document.addEventListener('keydown', onKey);
    }

    function close() {
      if (root.hidden) return;
      remember();
      if (closeTimer) {
        clearTimeout(closeTimer);
        closeTimer = null;
      }
      root.hidden = true;
      document.documentElement.classList.remove('lead-modal-open');
      setBackgroundHidden(false);
      document.removeEventListener('keydown', onKey);
      if (lastFocus && typeof lastFocus.focus === 'function') {
        try { lastFocus.focus(); } catch (err) {}
      }
    }

    root.addEventListener('click', function (e) {
      if (e.target && e.target.closest && e.target.closest('[data-lead-close]')) close();
    });

    function showMsg(ok, text) {
      var box = document.getElementById('leadFormMsg');
      if (!box) return;
      box.hidden = false;
      box.className = 'lead-modal-msg ' + (ok ? 'is-ok' : 'is-err');
      box.textContent = text || '';
      try { box.focus(); } catch (err) {}
    }

    function cleanName(value) {
      return String(value || '').replace(/\s+/g, ' ').trim();
    }

    function validName(value) {
      if (value.length < 2 || value.length > 150) return false;
      try {
        return /^[\p{L}\p{M}][\p{L}\p{M}\s.'’-]{1,149}$/u.test(value);
      } catch (err) {
        return /^[A-Za-z][A-Za-z\s.'-]{1,149}$/.test(value);
      }
    }

    function validPhone(value) {
      var raw = String(value || '').trim();
      if (!raw || raw.length > 24) return false;
      if (!/^[0-9\s().+-]+$/.test(raw)) return false;
      if ((raw.match(/\+/g) || []).length > 1) return false;
      var plus = raw.indexOf('+');
      if (plus > 0 && /\d/.test(raw.slice(0, plus))) return false;
      var digits = raw.replace(/\D/g, '');
      return digits.length >= 8 && digits.length <= 15 && !/^0+$/.test(digits);
    }

    function markInvalid(input, invalid) {
      if (!input) return;
      if (invalid) input.setAttribute('aria-invalid', 'true');
      else input.removeAttribute('aria-invalid');
    }

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (sending || root.hidden) return;

      var nameInput = document.getElementById('leadName');
      var phoneInput = document.getElementById('leadPhone');
      var name = cleanName(nameInput.value);
      var phone = phoneInput.value;
      nameInput.value = name;
      markInvalid(nameInput, false);
      markInvalid(phoneInput, false);

      if (!validName(name)) {
        markInvalid(nameInput, true);
        showMsg(false, 'Please enter your name (letters only, at least 2 characters).');
        nameInput.focus();
        return;
      }
      if (!validPhone(phone)) {
        markInvalid(phoneInput, true);
        showMsg(false, 'Please enter a valid phone or WhatsApp number. Digits only, with an optional +country code.');
        phoneInput.focus();
        return;
      }

      var button = form.querySelector('button[type="submit"]');
      var label = button ? button.querySelector('span') : null;
      var prev = label ? label.textContent : '';
      sending = true;
      if (button) button.disabled = true;
      if (label) label.textContent = 'Sending…';

      fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        credentials: 'same-origin',
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'Accept': 'application/json'
        }
      }).then(function (response) {
        return response.text().then(function (text) {
          try { return JSON.parse(text); }
          catch (err) {
            return {
              success: false,
              message: response.status === 403
                ? 'This page expired. Refresh it and try again.'
                : 'Something went wrong. Please try again.'
            };
          }
        });
      }).then(function (res) {
        var csrf = form.querySelector('input[name="csrf_token"]');
        if (csrf && res && res.csrf_hash) csrf.value = res.csrf_hash;
        if (res && res.success) {
          remember();
          showMsg(true, res.message || 'Thank you. We have your number and will WhatsApp you shortly.');
          if (nameInput) nameInput.disabled = true;
          if (phoneInput) phoneInput.disabled = true;
          if (label) label.textContent = 'Sent';
          closeTimer = window.setTimeout(close, 1800);
          return;
        }
        showMsg(false, (res && res.message) || 'Something went wrong. Please try again.');
      }).catch(function () {
        showMsg(false, 'Network error. Please try again.');
      }).then(function () {
        sending = false;
        if (button && root.hidden === false && !(nameInput && nameInput.disabled)) {
          button.disabled = false;
          if (label) label.textContent = prev;
        }
      });
    });

    document.querySelectorAll('[data-lead-open]').forEach(function (button) { button.addEventListener('click', open); });
  })();
  </script>
</body>
</html>
