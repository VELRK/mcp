<!doctype html>
<html lang="en-IN">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php $this->load->helper('site_seo'); echo site_seo_head_html('boutique'); ?>
  <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/images/logo/favicon.svg') ?>">
  <link rel="stylesheet" href="<?= base_url('assets/website/css/landing.css') ?>?v=20261228-contact">
  <style>
    .boutique-header { background:#fff; border-bottom:1px solid var(--line); }
    .boutique-header .wrap { display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap; padding:16px 0; }
    .boutique-nav { display:flex; flex-wrap:wrap; align-items:center; gap:14px; font-size:14px; }
    .boutique-hero { background:linear-gradient(135deg,#f4fbf8,#fff); padding:64px 0; }
    .boutique-hero-grid { display:grid; grid-template-columns:minmax(0,1.2fr) minmax(0,1fr); gap:36px; align-items:center; }
    .boutique-hero h1 { font-size:clamp(32px,5vw,55px); line-height:1.13; margin:14px 0 16px; color:var(--ink); }
    .boutique-hero p { font-size:17px; line-height:1.7; color:var(--muted); }
    .boutique-actions { display:flex; flex-wrap:wrap; gap:12px; margin-top:24px; }
    .boutique-chat { background:#0d1629; border-radius:22px; padding:26px; color:#fff; }
    .boutique-chat h2 { font-size:19px; margin:0 0 10px; color:#fff; }
    .boutique-chat small { display:block; color:#cbd5e1; margin-bottom:18px; }
    .boutique-chat .message { background:#fff; color:#152539; border-radius:13px; padding:12px 14px; max-width:92%; margin:10px 0; line-height:1.5; }
    .boutique-chat .message.customer { background:#d9f8e6; margin-left:auto; }
    .boutique-body { max-width:900px; margin:0 auto; }
    .boutique-body h2 { font-size:clamp(24px,3.6vw,34px); margin:0 0 16px; }
    .boutique-body p,.boutique-body li { font-size:16px; line-height:1.7; color:var(--muted); }
    .boutique-body .card { margin-top:18px; }
    .boutique-body .card h3 { margin:0 0 8px; font-size:22px; }
    .boutique-faq { border-bottom:1px solid var(--line); padding:18px 0; }
    .boutique-faq h3 { font-size:19px; margin:0 0 8px; }
    .boutique-footer { background:#0d1629; color:#dbe7f3; padding:28px 0; }
    .boutique-footer .wrap { display:flex; justify-content:space-between; gap:18px; flex-wrap:wrap; }
    .boutique-footer a { color:#dbe7f3; }
    @media(max-width:760px) {
      .boutique-hero { padding:40px 0; }
      .boutique-hero-grid { grid-template-columns:1fr; gap:22px; }
      .boutique-hero .btn { width:100%; text-align:center; }
      .boutique-actions .btn { max-width:100%; min-width:0; white-space:normal; text-align:center; overflow-wrap:anywhere; }
      .boutique-chat { padding:18px; }
      .boutique-nav { gap:10px; }
    }
  </style>
</head>
<body>
  <header class="boutique-header">
    <div class="wrap">
      <a class="brand" href="<?= base_url() ?>" aria-label="Talk AI Pilot home">
        <img class="brand-logo-img" src="<?= base_url('assets/images/logo/logo.svg') ?>" alt="Talk AI Pilot" width="210" height="42">
      </a>
      <nav class="boutique-nav" aria-label="Primary">
        <a href="<?= site_url('platform') ?>">Product</a>
        <a href="<?= site_url('solutions') ?>">Solutions</a>
        <a href="<?= site_url('blog') ?>">Guides</a>
        <a href="<?= site_url('contact') ?>">Contact</a>
      </nav>
    </div>
  </header>
  <main>
    <section class="boutique-hero">
      <div class="wrap boutique-hero-grid">
        <div>
          <span class="kicker">For boutiques, saree shops and clothing sellers in India</span>
          <h1>WhatsApp AI Chatbot for Boutiques and Saree Shops</h1>
          <p>Customers often message to ask whether a saree, size or shade is available. Use a WhatsApp AI chatbot for routine product questions and WhatsApp Flows to collect structured enquiries, while your staff handle custom requests and confirm orders. Send collection updates through bulk messaging to customers who have opted in.</p>
          <div class="boutique-actions">
            <a class="btn btn-primary btn-lg" href="https://wa.me/917598933686?text=<?= rawurlencode('Hi Talk AI Pilot, I run a boutique and would like a demo of WhatsApp order automation.') ?>" data-contact-action="whatsapp">Chat on WhatsApp for a demo</a>
            <a class="btn btn-dark btn-lg" href="<?= site_url('contact') ?>#contact-form">Request a demo online</a>
          </div>
        </div>
        <aside class="boutique-chat" aria-label="Illustrative boutique conversation">
          <h2>What a buyer enquiry could look like</h2>
          <small>Illustrative example, not a customer transcript.</small>
          <div class="message customer">Indha green silk saree stock-la irukka?</div>
          <div class="message">I can check that. Which design or product code are you looking at?</div>
          <div class="message customer">Green silk saree from today's collection.</div>
          <div class="message">Once the exact item and stock are confirmed, I can help you confirm the order and share a payment link.</div>
        </aside>
      </div>
    </section>
    <section>
      <div class="wrap boutique-body">
        <h2>Make WhatsApp enquiries easier to manage</h2>
        <p>If you sell sarees, kurtis or dresses through Instagram or your shop, start with the questions customers already ask. In a demo, we can show a WhatsApp Flow that collects the product code, preferred colour, size and quantity in one form. Your team confirms the price and stock before accepting the order. <a style="color:var(--green-dark);text-decoration:underline;text-underline-offset:3px;" href="<?= site_url('blog/whatsapp-flows-lead-capture-india') ?>">See how a WhatsApp Flow collects enquiry details</a>.</p>
        <article class="card">
          <h3>Price, size, colour and availability</h3>
          <p>Use your product catalogue and current stock information to respond to common enquiries in Tamil, Tanglish or English. When details are missing, ask for the product code or pass the enquiry to your team rather than guessing.</p>
          <a href="<?= site_url('blog/tamil-whatsapp-chatbot') ?>">Read the Tamil and Tanglish chatbot guide</a>
        </article>
        <article class="card">
          <h3>Confirm orders and send payment links</h3>
          <p>Confirm the exact item, variant, quantity and total before sending a Razorpay or UPI payment link. Your team can handle delivery timing, exchanges or exceptions that need a person.</p>
          <a href="<?= site_url('blog/whatsapp-orders-and-upi-payments') ?>">See the WhatsApp order and payment workflow</a>
        </article>
        <article class="card">
          <h3>Keep custom orders with your staff</h3>
          <p>For a blouse alteration, personalised saree order or complaint, the assistant can hand off the conversation. Set clear rules about discounts, delivery promises and exceptions to make the buyer's experience consistent.</p>
          <a href="<?= site_url('solutions') ?>#retail-whatsapp-orders">Explore retail WhatsApp automation</a>
        </article>
      </div>
    </section>
    <section style="background:var(--soft);">
      <div class="wrap boutique-body">
        <h2>Prepare a small test catalogue for your demo</h2>
        <ul>
          <li>Five popular products with current prices, sizes, colours and stock.</li>
          <li>Your normal customer enquiries, preferred Flow fields, shipping or pickup details and shop hours.</li>
          <li>Rules for alteration requests, exchanges and staff handoff.</li>
          <li>Your current WhatsApp Business setup and how you confirm payments.</li>
        </ul>
        <p>We can discuss an appropriate onboarding path for your account before you change your number or setup. See our <a href="<?= site_url('channels') ?>">WhatsApp Business API setup guide</a> and <a href="<?= site_url('blog/whatsapp-chatbot-for-small-business-india') ?>">small-business chatbot guide</a>. <a style="color:var(--green-dark);text-decoration:underline;text-underline-offset:3px;" href="<?= site_url('blog/whatsapp-bulk-messaging-for-retailers-india') ?>">Plan permission-based seasonal collection updates</a> for customers who have opted in.</p>
      </div>
    </section>
    <section>
      <div class="wrap boutique-body">
        <h2>Questions boutique owners ask</h2>
        <div class="boutique-faq">
          <h3>Can customers message in Tamil or Tanglish?</h3>
          <p>Talk AI Pilot supports Tamil, Tanglish and English replies. Test real examples from your shop to check if the product and language responses suit your customers.</p>
        </div>
        <div class="boutique-faq">
          <h3>Can I keep using my existing WhatsApp Business number?</h3>
          <p>The onboarding options depend on your current account and eligibility on the WhatsApp Business Platform. Share your setup during a demo so we can discuss the appropriate path before making changes.</p>
        </div>
        <div class="boutique-faq">
          <h3>Can I send promotions to all my past customers?</h3>
          <p>Use bulk messaging for collection launches or offers only for customers who have opted in to receive them. Follow WhatsApp's template requirements, respect opt-outs and avoid unsolicited messages.</p>
        </div>
        <div class="boutique-faq">
          <h3>How do I get started?</h3>
          <p>Share the type of shop you run and two or three common customer questions. We'll discuss a relevant demo and whether this workflow fits your business.</p>
        </div>
        <div class="boutique-actions">
          <a class="btn btn-primary btn-lg" href="https://wa.me/917598933686?text=<?= rawurlencode('Hi Talk AI Pilot, I would like to discuss WhatsApp automation for my boutique.') ?>" data-contact-action="whatsapp">Request a boutique demo on WhatsApp</a>
          <a class="btn btn-dark btn-lg" href="<?= site_url('contact') ?>#contact-form">Contact the team</a>
        </div>
      </div>
    </section>
  </main>
  <footer class="boutique-footer">
    <div class="wrap">
      <span>Talk AI Pilot · <a href="tel:+917598933686" data-contact-action="call">+91 75989 33686</a> · <a href="mailto:support@talkaipilot.com">support@talkaipilot.com</a></span>
      <nav aria-label="Footer"><a href="<?= site_url('privacy') ?>">Privacy</a> · <a href="<?= site_url('terms') ?>">Terms</a> · <a href="<?= site_url('refund') ?>">Refund</a></nav>
    </div>
  </footer>
</body>
</html>
