<!doctype html>
<html lang="en-IN">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <?php $this->load->helper('site_seo'); echo site_seo_head_html($seo_key ?? 'home'); ?>
  <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/images/logo/favicon.svg') ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= base_url('assets/website/css/landing.css') ?>?v=20261229-whatsapp">
  <?php if (($active ?? '') === 'contact'): ?><?= sk_recaptcha_script_tag() ?><?php endif; ?>
  <style>
  .wa-public .wa-page-hero{padding:76px 0 67px;background:radial-gradient(ellipse at top right,#dff6e8,transparent 62%),#f4faf6;border-bottom:1px solid #dce9e2}
  .wa-page-hero .wrap{display:grid;grid-template-columns:1.15fr .85fr;gap:40px;align-items:center}
  .wa-page-hero h1{font-size:clamp(36px,5vw,62px);line-height:1.12;letter-spacing:-.045em;margin:14px 0;max-width:820px;color:#142b26}.wa-page-hero p{max-width:740px;font-size:17px;line-height:1.7;color:#53675c;margin-bottom:25px}
  .wa-actions{display:flex;flex-wrap:wrap;gap:10px}.wa-card-stack{border:1px solid #cddfd4;border-radius:25px;background:#fff;padding:20px;display:grid;gap:10px;box-shadow:0 18px 54px rgba(2,67,39,.1)}
  .wa-card-stack>span{font-size:11px;font-weight:850;letter-spacing:.1em;color:#56806b}.wa-card-stack a{display:flex;gap:12px;align-items:center;text-decoration:none;color:#17362b;background:#f3f9f4;border-radius:13px;padding:14px;font-weight:800;line-height:1.35}.wa-card-stack b{color:#087f5b;font-size:20px}.wa-section{padding:65px 0}.wa-section .card{padding:24px;scroll-margin-top:110px}
  .wa-section .card h3{font-size:22px;letter-spacing:-.03em}.wa-section .card p{font-size:15px;line-height:1.65}.wa-section .card ul{padding-left:20px;display:grid;gap:7px;color:#436154}.wa-section .card a{font-weight:750;color:#087f5b;display:inline-block;margin-top:10px}
  .wa-note{padding:24px;border:1px solid #dce9e2;background:#f4faf6;border-radius:17px;margin-top:30px;line-height:1.7}.wa-note a{color:#087f5b;font-weight:750}.wa-bottom{background:#e7f7ed;padding:58px 0}.wa-bottom h2{font-size:clamp(28px,4vw,42px);line-height:1.2;letter-spacing:-.04em;color:#142b26}.wa-bottom .wrap{display:flex;align-items:center;justify-content:space-between;gap:20px}.wa-bottom p{color:#53675c;margin:10px 0}
  @media(max-width:850px){.wa-page-hero .wrap{grid-template-columns:1fr;gap:24px}.wa-public .wa-page-hero{padding:48px 0}.wa-bottom .wrap{flex-direction:column;align-items:flex-start}.wa-section{padding:45px 0}}@media(max-width:500px){.wa-actions{width:100%;align-items:stretch}.wa-actions .btn{width:100%;white-space:normal;justify-content:center}.wa-card-stack{padding:13px}}
  </style>
</head>
<body class="wa-public">
  <?php $this->load->view('website/partials/marketing_top', array('active' => $active ?? '')); ?>
  <main>
    <section class="wa-page-hero">
      <div class="wrap">
        <div>
          <span class="kicker"><?= htmlspecialchars($eyebrow ?? 'Talk AI Pilot') ?></span>
          <h1><?= htmlspecialchars($title) ?></h1>
          <p><?= htmlspecialchars($lead) ?></p>
          <?php if (empty($legal_html)): ?>
          <div class="wa-actions"><a class="btn btn-primary btn-lg" href="<?= ($active ?? '') === 'contact' ? '#contact-form' : site_url('contact').'#contact-form' ?>">Request a demo →</a><a class="btn btn-dark btn-lg" href="https://wa.me/917598933686" data-contact-action="whatsapp">Chat on WhatsApp</a></div>
          <?php endif; ?>
        </div>
        <?php if (empty($legal_html)): ?>
        <aside class="wa-card-stack" aria-label="Three WhatsApp products">
          <span>EXPLORE OUR PRODUCTS</span>
          <a href="<?= site_url('platform') ?>#whatsapp-ai-chatbot"><b>✳</b> WhatsApp AI Chatbot</a>
          <a href="<?= site_url('whatsapp-flows') ?>"><b>▤</b> WhatsApp Flows</a>
          <a href="<?= site_url('whatsapp-bulk-messaging') ?>"><b>↗</b> WhatsApp Bulk Messaging</a>
        </aside>
        <?php endif; ?>
      </div>
    </section>
    <?php if (!empty($sections)): ?>
    <section class="wa-section" <?= ($active ?? '') === 'solutions' ? 'id="retail-whatsapp-orders"' : '' ?>>
      <div class="wrap">
        <div class="section-head"><span class="kicker">WhatsApp Business solutions</span><h2><?= htmlspecialchars($section_title ?? (($active ?? '') === 'platform' ? 'Three products for different customer needs' : 'Choose your WhatsApp workflow')) ?></h2></div>
        <div class="grid-3">
          <?php foreach ($sections as $i => $section): ?>
          <article class="card" <?= !empty($section[3]) ? 'id="'.htmlspecialchars($section[3], ENT_QUOTES, 'UTF-8').'"' : '' ?>>
            <span class="kicker"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
            <h3><?= htmlspecialchars($section[0]) ?></h3><p><?= htmlspecialchars($section[1]) ?></p>
            <ul><?php foreach ($section[2] as $item): ?><li><?= htmlspecialchars($item) ?></li><?php endforeach; ?></ul>
            <?php if (($seo_key ?? '') === 'platform' && in_array($section[3] ?? '', ['whatsapp-flows','whatsapp-bulk-messaging'], true)): ?>
            <a href="<?= site_url($section[3]) ?>">Explore <?= htmlspecialchars($section[0]) ?> →</a>
            <?php else: ?><a href="<?= site_url('contact') ?>#contact-form">Discuss this use case →</a><?php endif; ?>
          </article>
          <?php endforeach; ?>
        </div>
        <?php if (($active ?? '') === 'channels'): ?>
        <div class="wa-note">Read the <a href="<?= site_url('blog/whatsapp-business-app-vs-api-india') ?>">WhatsApp Business App vs API guide</a>, <a href="https://business.whatsapp.com/policy">WhatsApp Business Messaging Policy</a> and <a href="https://developers.facebook.com/docs/whatsapp/guides/interactive-messages/">Meta’s interactive messages and Flows documentation</a>.</div>
        <?php elseif (($active ?? '') === 'solutions'): ?>
        <div class="wa-note">Explore <a href="<?= site_url('whatsapp-chatbot-for-boutiques') ?>">WhatsApp for boutiques</a> and <a href="<?= site_url('whatsapp-chatbot-for-bakeries') ?>">WhatsApp for bakeries</a>. See the <a href="<?= site_url('blog/tamil-whatsapp-chatbot') ?>">Tamil and Tanglish WhatsApp chatbot guide</a>.</div>
        <?php elseif (($active ?? '') === 'pricing'): ?>
        <div class="wa-note">Software pricing is discussed with our team. Refer to <a href="https://developers.facebook.com/documentation/business-messaging/whatsapp/pricing">Meta’s official WhatsApp pricing</a> for current message charges. Delivery depends on Meta policies and account eligibility.</div>
        <?php endif; ?>
      </div>
    </section>
    <?php endif; ?>
    <?php if (!empty($steps)): ?>
    <section class="wa-section" style="background:#f4faf6"><div class="wrap"><div class="section-head"><span class="kicker">Getting started</span><h2><?= htmlspecialchars($steps_title ?? 'How to begin') ?></h2></div><div class="grid-3">
      <?php foreach ($steps as $i => $step): ?><article class="card"><span class="kicker">STEP <?= (int)($i + 1) ?></span><h3><?= htmlspecialchars($step[0]) ?></h3><p><?= htmlspecialchars($step[1]) ?></p></article><?php endforeach; ?>
    </div></div></section>
    <?php endif; ?>
    <?php if (!empty($questions)): ?>
    <section class="wa-section"><div class="wrap"><div class="section-head"><span class="kicker">Common questions</span><h2>What to know before getting started</h2></div>
      <div style="max-width:900px;margin:auto;display:grid;gap:12px">
        <?php foreach ($questions as $question): ?><article class="card"><h3><?= htmlspecialchars($question[0]) ?></h3><p><?= htmlspecialchars($question[1]) ?></p></article><?php endforeach; ?>
      </div>
      <?php if (!empty($resources)): ?><div class="wa-note"><strong>Useful resources</strong><ul style="padding-left:20px;margin-bottom:0"><?php foreach ($resources as $resource): ?><li><a href="<?= htmlspecialchars($resource[1], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($resource[0]) ?></a></li><?php endforeach; ?></ul></div><?php endif; ?>
    </div></section>
    <?php endif; ?>
    <!-- Contact Form & Topics (If Contact Page) -->
    <?php if (!empty($contact_form)): ?>
    <section id="contact-form" style="background:var(--white);">
      <div class="wrap" style="display:grid;grid-template-columns:1fr 1.35fr;gap:60px;align-items:start;">
        <div>
          <span class="kicker">Consultation &amp; Setup</span>
          <h2 style="font-size:clamp(30px,3.8vw,42px);font-weight:900;letter-spacing:-0.035em;margin:12px 0 16px;line-height:1.15;">
            Choose your WhatsApp product
          </h2>
          <p style="color:var(--muted);font-size:16.5px;line-height:1.7;margin-bottom:28px;">
            Tell us which of our three WhatsApp products you need and how your business works.
          </p>

          <div style="display:grid;gap:14px;margin-bottom:28px;">
            <?php foreach ($contact_topics as $topic): ?>
            <div style="padding:16px;border-radius:14px;background:var(--soft);border:1px solid var(--line);display:flex;gap:14px;align-items:center;">
              <span style="width:36px;height:36px;border-radius:10px;background:#ecfdf5;color:#059669;font-weight:900;display:grid;place-items:center;font-size:13px;flex-shrink:0;">
                <?= htmlspecialchars($topic[0]) ?>
              </span>
              <div>
                <strong style="display:block;font-size:14.5px;color:var(--ink);"><?= htmlspecialchars($topic[1]) ?></strong>
                <small style="color:var(--muted);font-size:12.5px;line-height:1.5;display:block;margin-top:2px;"><?= htmlspecialchars($topic[2]) ?></small>
              </div>
            </div>
            <?php endforeach; ?>
          </div>

          <div style="padding:18px 22px;border-radius:14px;background:#0d1629;color:#fff;display:flex;align-items:center;gap:14px;margin-bottom:14px;">
            <div class="pulse-dot"></div>
            <div style="font-size:13px;">
              <strong>Prefer a quick conversation?</strong> Use WhatsApp or call us to discuss your requirements.
            </div>
          </div>

          <div style="padding:18px 22px;border-radius:14px;background:var(--soft);border:1px solid var(--line);font-size:13px;line-height:1.7;color:var(--muted);">
            <strong style="color:var(--ink);display:block;margin-bottom:4px;">Merchant &amp; Customer Support:</strong>
            <div><strong>Email:</strong> <a href="mailto:support@talkaipilot.com">support@talkaipilot.com</a></div>
            <div><strong>Phone:</strong> <a href="tel:+917598933686" data-contact-action="call">+91 75989 33686</a></div>
            <div><strong>Hours:</strong> Mon – Sat, 9:30 AM – 6:30 PM IST</div>
            <div><strong>Product:</strong> B2B Conversational AI SaaS &amp; Automation Platform</div>
            <div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:16px;">
              <a class="btn btn-primary" href="https://wa.me/917598933686" target="_blank" rel="noopener" data-contact-action="whatsapp">Chat on WhatsApp</a>
              <a class="btn btn-dark" href="tel:+917598933686" data-contact-action="call">Call us</a>
            </div>
          </div>
        </div>

        <!-- Live Contact Form -->
        <div style="background:var(--soft);border:1px solid var(--line);border-radius:24px;padding:36px;box-shadow:var(--shadow-md);">
          <h3 style="margin:0 0 8px;font-size:22px;font-weight:850;color:var(--ink);">Request a Product Demo</h3>
          <p style="margin:0 0 24px;font-size:14px;color:var(--muted);">Share a few details about your business so we can discuss a relevant demo.</p>

          <form class="js-contact-ajax" method="post" action="<?= site_url('contact/save') ?>" style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
            <?= sk_csrf_field() ?>
            <div class="site-form-ok js-form-msg" data-form-msg hidden style="grid-column:1/-1;padding:14px;border-radius:10px;background:#ecfdf5;color:#065f46;font-size:14px;font-weight:700;"></div>

            <div style="display:grid;gap:6px;">
              <label for="name" style="font-size:12px;font-weight:800;color:#334155;">Full Name *</label>
              <input id="name" name="name" autocomplete="name" required placeholder="e.g. Rahul Sharma" style="width:100%;padding:12px;border-radius:10px;border:1px solid var(--line);font-size:14px;outline:none;">
            </div>

            <div style="display:grid;gap:6px;">
              <label for="email" style="font-size:12px;font-weight:800;color:#334155;">Email Address *</label>
              <input id="email" type="email" name="email" autocomplete="email" required placeholder="rahul@company.com" style="width:100%;padding:12px;border-radius:10px;border:1px solid var(--line);font-size:14px;outline:none;">
            </div>

            <div style="display:grid;gap:6px;">
              <label for="phone" style="font-size:12px;font-weight:800;color:#334155;">WhatsApp Phone *</label>
              <input id="phone" type="tel" name="phone" autocomplete="tel" required placeholder="+91 98765 43210" style="width:100%;padding:12px;border-radius:10px;border:1px solid var(--line);font-size:14px;outline:none;">
            </div>

            <div style="display:grid;gap:6px;">
              <label for="business" style="font-size:12px;font-weight:800;color:#334155;">Company / Store Name</label>
              <input id="business" name="business" autocomplete="organization" placeholder="Brand / E-Store Name" style="width:100%;padding:12px;border-radius:10px;border:1px solid var(--line);font-size:14px;outline:none;">
            </div>

            <div style="grid-column:1/-1;display:grid;gap:6px;">
              <label for="subject" style="font-size:12px;font-weight:800;color:#334155;">What would you like to automate?</label>
              <select id="subject" name="subject" style="width:100%;padding:12px;border-radius:10px;border:1px solid var(--line);font-size:14px;background:#fff;outline:none;">
                <option>WhatsApp AI Chatbot</option>
                <option>WhatsApp Flows</option>
                <option>WhatsApp Bulk Messaging</option>
                <option>Help me choose a WhatsApp product</option>
              </select>
            </div>

            <div style="grid-column:1/-1;display:grid;gap:6px;">
              <label for="message" style="font-size:12px;font-weight:800;color:#334155;">Briefly Describe Your Current Workflow</label>
              <textarea id="message" name="message" required rows="4" placeholder="What do you sell? What questions or orders do customers send on WhatsApp?" style="width:100%;padding:12px;border-radius:10px;border:1px solid var(--line);font-size:14px;outline:none;resize:vertical;"></textarea>
            </div>

            <div style="grid-column:1/-1;">
              <?= sk_recaptcha_widget_html() ?>
            </div>

            <div style="grid-column:1/-1;">
              <button class="btn btn-primary btn-lg" type="submit" style="width:100%;">
                <span>Request Demo →</span>
              </button>
              <p style="margin:10px 0 0;color:var(--muted);font-size:12px;line-height:1.6;">We use your details to respond to your enquiry. See our <a href="<?= site_url('privacy') ?>">privacy policy</a>.</p>
            </div>
          </form>
        </div>
      </div>
    </section>
    <?= site_contact_form_ajax_script('form.js-contact-ajax') ?>
    <?php endif; ?>


    <!-- Legal Terms / Privacy Documentation -->
    <?php if (!empty($legal_html)): ?>
    <section style="background:var(--soft);">
      <div class="wrap">
        <div style="max-width:920px;margin:auto;padding:44px;border-radius:24px;background:var(--white);border:1px solid var(--line);box-shadow:var(--shadow-sm);line-height:1.8;">
          <?= $legal_html ?>
        </div>
      </div>
    </section>
    <?php endif; ?>


    <?php if (empty($legal_html)): ?><section class="wa-bottom"><div class="wrap"><div><h2>See which WhatsApp product fits your business.</h2><p>Discuss the customer questions, forms or campaigns you want to use.</p></div><div class="wa-actions"><a class="btn btn-primary btn-lg" href="<?= site_url('contact') ?>#contact-form">Request a demo →</a><a class="btn btn-dark" href="tel:+917598933686" data-contact-action="call">Call us</a></div></div></section><?php endif; ?>
  </main>
  <?php $this->load->view('website/partials/marketing_bottom'); ?>
</body>
</html>
