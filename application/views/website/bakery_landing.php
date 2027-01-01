<!doctype html>
<html lang="en-IN">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php $this->load->helper('site_seo'); echo site_seo_head_html('bakery'); ?>
  <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/images/logo/favicon.svg') ?>">
  <link rel="stylesheet" href="<?= base_url('assets/website/css/landing.css') ?>?v=20261228-contact">
  <style>
    .bakery-header { background:#fff; border-bottom:1px solid var(--line); }
    .bakery-header .wrap { display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap; padding:16px 0; }
    .bakery-nav { display:flex; flex-wrap:wrap; align-items:center; gap:14px; font-size:14px; }
    .bakery-hero { background:linear-gradient(135deg,#f4fbf8,#fff); padding:64px 0; }
    .bakery-hero-grid { display:grid; grid-template-columns:minmax(0,1.2fr) minmax(0,1fr); gap:36px; align-items:center; }
    .bakery-hero h1 { font-size:clamp(32px,5vw,55px); line-height:1.13; margin:14px 0 16px; color:var(--ink); }
    .bakery-hero p { font-size:17px; line-height:1.7; color:var(--muted); }
    .bakery-actions { display:flex; flex-wrap:wrap; gap:12px; margin-top:24px; }
    .bakery-chat { background:#0d1629; border-radius:22px; padding:26px; color:#fff; }
    .bakery-chat h2 { font-size:19px; margin:0 0 10px; color:#fff; }
    .bakery-chat small { display:block; color:#cbd5e1; margin-bottom:18px; }
    .bakery-chat .message { background:#fff; color:#152539; border-radius:13px; padding:12px 14px; max-width:92%; margin:10px 0; line-height:1.5; }
    .bakery-chat .message.customer { background:#d9f8e6; margin-left:auto; }
    .bakery-body { max-width:900px; margin:0 auto; }
    .bakery-body h2 { font-size:clamp(24px,3.6vw,34px); margin:0 0 16px; }
    .bakery-body p,.bakery-body li { font-size:16px; line-height:1.7; color:var(--muted); }
    .bakery-body .card { margin-top:18px; }
    .bakery-body .card h3 { margin:0 0 8px; font-size:22px; }
    .bakery-faq { border-bottom:1px solid var(--line); padding:18px 0; }
    .bakery-faq h3 { font-size:19px; margin:0 0 8px; }
    .bakery-footer { background:#0d1629; color:#dbe7f3; padding:28px 0; }
    .bakery-footer .wrap { display:flex; justify-content:space-between; gap:18px; flex-wrap:wrap; }
    .bakery-footer a { color:#dbe7f3; }
    @media(max-width:760px) {
      .bakery-hero { padding:40px 0; }
      .bakery-hero-grid { grid-template-columns:1fr; gap:22px; }
      .bakery-hero .btn { width:100%; text-align:center; }
      .bakery-actions .btn { max-width:100%; min-width:0; white-space:normal; text-align:center; overflow-wrap:anywhere; }
      .bakery-chat { padding:18px; }
      .bakery-nav { gap:10px; }
    }
  </style>
</head>
<body>
  <header class="bakery-header">
    <div class="wrap">
      <a class="brand" href="<?= base_url() ?>" aria-label="Talk AI Pilot home">
        <img class="brand-logo-img" src="<?= base_url('assets/images/logo/logo.svg') ?>" alt="Talk AI Pilot" width="210" height="42">
      </a>
      <nav class="bakery-nav" aria-label="Primary">
        <a href="<?= site_url('platform') ?>">Product</a>
        <a href="<?= site_url('solutions') ?>">Solutions</a>
        <a href="<?= site_url('blog') ?>">Guides</a>
        <a href="<?= site_url('contact') ?>">Contact</a>
      </nav>
    </div>
  </header>
  <main>
    <section class="bakery-hero">
      <div class="wrap bakery-hero-grid">
        <div>
          <span class="kicker">For cake shops, home bakers and small bakeries in India</span>
          <h1>WhatsApp AI Chatbot for Bakeries and Home Bakers</h1>
          <p>Spend less time repeating your cake menu. Talk AI Pilot helps your bakery answer routine questions with a WhatsApp AI chatbot and collect order enquiries with WhatsApp Flows. Use consent-based bulk messaging for menu or seasonal updates. Keep custom cake quotes, payment arrangements and final availability decisions with your staff.</p>
          <div class="bakery-actions">
            <a class="btn btn-primary btn-lg" href="https://wa.me/917598933686?text=<?= rawurlencode('Hi Talk AI Pilot, I run a bakery and would like to see a WhatsApp order demo.') ?>" data-contact-action="whatsapp">Request a bakery demo on WhatsApp</a>
            <a class="btn btn-dark btn-lg" href="<?= site_url('contact') ?>#contact-form">Request a demo online</a>
          </div>
        </div>
        <aside class="bakery-chat" aria-label="Illustrative bakery enquiry">
          <h2>A custom cake enquiry in Tanglish</h2>
          <small>Illustrative workflow, not a real customer conversation.</small>
          <div class="message customer">Saturday-ku 1 kg chocolate cake venum. Eggless iruka?</div>
          <div class="message">Thanks! Is it for pickup or delivery? What message would you like on the cake?</div>
          <div class="message customer">Pickup 5 pm. Happy Birthday Anu.</div>
          <div class="message">Our bakery team will confirm availability, final design and price before you pay.</div>
        </aside>
      </div>
    </section>
    <section>
      <div class="wrap bakery-body">
        <h2>What should a custom cake enquiry contain?</h2>
        <p>A long chat can hide important order details. A WhatsApp Flow can present a consistent enquiry form for birthday cakes, cupcakes, brownies or festive hampers. Ask for the occasion, date, flavour, size, eggless preference, pickup or delivery area and cake message in one conversation. Your bakery confirms availability and the final price. <a style="color:var(--green-dark);text-decoration:underline;text-underline-offset:3px;" href="<?= site_url('blog/whatsapp-flows-lead-capture-india') ?>">See a practical WhatsApp enquiry form</a>.</p>
        <article class="card">
          <h3>Cake requirements</h3>
          <ul>
            <li>Cake type, flavour, weight and eggless preference.</li>
            <li>Name or message for the cake, plus any special design request.</li>
            <li>Day and preferred pickup or delivery time.</li>
            <li>Delivery area or pickup preference and contact details.</li>
          </ul>
          <p>Custom decorations, dietary requirements and final availability need confirmation from the bakery. Do not let automation promise an allergen-free product or an unavailable baking slot.</p>
        </article>
        <article class="card">
          <h3>Quote and payment</h3>
          <p>After the team agrees the final price and any advance amount, share the payment link. Confirm receipt before marking an order paid. For standard cakes and packaged bakes, a clear price list helps answer routine questions consistently.</p>
          <a href="<?= site_url('blog/whatsapp-orders-and-upi-payments') ?>">Read the WhatsApp orders and UPI payment guide</a>
        </article>
      </div>
    </section>
    <section style="background:var(--soft);">
      <div class="wrap bakery-body">
        <h2>Plan a WhatsApp sales workflow around your bakery</h2>
        <ol>
          <li>Prepare your best-selling products, menu, price list and pickup or delivery policy.</li>
          <li>List the questions customers repeatedly ask and the fields your WhatsApp Flow should collect before staff confirm a cake order.</li>
          <li>Discuss how to pass bespoke requests to the team and share payment links for agreed orders.</li>
          <li>Test sample conversations in Tamil, Tanglish and English; plan seasonal bulk updates only for customers who opted in. <a style="color:var(--green-dark);text-decoration:underline;text-underline-offset:3px;" href="<?= site_url('blog/whatsapp-bulk-messaging-for-retailers-india') ?>">Plan opt-in festival or hamper campaigns</a>.</li>
        </ol>
        <p>See our <a href="<?= site_url('blog/tamil-whatsapp-chatbot') ?>">regional-language chatbot guide</a> and <a href="<?= site_url('channels') ?>">WhatsApp Business API setup guide</a> for more information about onboarding.</p>
      </div>
    </section>
    <section>
      <div class="wrap bakery-body">
        <h2>Questions home bakers and cake shops ask</h2>
        <div class="bakery-faq">
          <h3>Can I use my existing WhatsApp Business number?</h3>
          <p>Connection options depend on your current WhatsApp setup and account eligibility. Discuss your existing number with our team before making changes.</p>
        </div>
        <div class="bakery-faq">
          <h3>Can a custom cake be confirmed without a person?</h3>
          <p>Your bakery should confirm capacity, design and final price before committing. We can discuss how to collect relevant details and route special requests to your team.</p>
        </div>
        <div class="bakery-faq">
          <h3>Do my customers need an Instagram chatbot?</h3>
          <p>No. You can direct people who discover your bakery on Instagram to your WhatsApp Business contact. Our proposed workflow focuses on WhatsApp.</p>
        </div>
        <div class="bakery-faq">
          <h3>How much does it cost?</h3>
          <p>Request a demo to discuss your needs and the appropriate plan. WhatsApp messaging charges and Talk AI Pilot software fees are separate.</p>
        </div>
        <div class="bakery-actions">
          <a class="btn btn-primary btn-lg" href="https://wa.me/917598933686?text=<?= rawurlencode('Hi Talk AI Pilot, I would like to discuss WhatsApp order automation for my bakery.') ?>" data-contact-action="whatsapp">Talk to us about your bakery</a>
          <a class="btn btn-dark btn-lg" href="<?= site_url('contact') ?>#contact-form">Contact the team</a>
        </div>
      </div>
    </section>
  </main>
  <footer class="bakery-footer">
    <div class="wrap">
      <span>Talk AI Pilot · <a href="tel:+917598933686" data-contact-action="call">+91 75989 33686</a> · <a href="mailto:support@talkaipilot.com">support@talkaipilot.com</a></span>
      <nav aria-label="Footer"><a href="<?= site_url('privacy') ?>">Privacy</a> · <a href="<?= site_url('terms') ?>">Terms</a> · <a href="<?= site_url('refund') ?>">Refund</a></nav>
    </div>
  </footer>
</body>
</html>
