  <footer>
    <div class="wrap">
      <div class="footer-grid">
        <div class="footer-brand">
          <a class="brand" href="<?= base_url() ?>" aria-label="Talk AI Pilot Home"><img class="brand-logo-img" src="<?= base_url('assets/images/logo/logo-white.svg') ?>" alt="Talk AI Pilot logo" width="210" height="42" loading="lazy"></a>
          <p>WhatsApp AI Chatbot, WhatsApp Flows and consent-based WhatsApp Bulk Messaging for Indian businesses.</p>
        </div>
        <div><div class="footer-title">Products</div><div class="footer-links">
          <a href="<?= site_url('platform') ?>#whatsapp-ai-chatbot">WhatsApp AI Chatbot</a>
          <a href="<?= site_url('platform') ?>#whatsapp-flows">WhatsApp Flows</a>
          <a href="<?= site_url('platform') ?>#whatsapp-bulk-messaging">WhatsApp Bulk Messaging</a>
          <a href="<?= site_url('channels') ?>">WhatsApp Cloud API setup</a>
          <a href="<?= site_url('pricing') ?>">Pricing</a>
        </div></div>
        <div><div class="footer-title">Solutions</div><div class="footer-links">
          <a href="<?= site_url('whatsapp-chatbot-for-boutiques') ?>">Boutiques &amp; Saree Shops</a>
          <a href="<?= site_url('whatsapp-chatbot-for-bakeries') ?>">Bakeries &amp; Home Bakers</a>
          <a href="<?= site_url('solutions') ?>">Retail &amp; Local Services</a>
          <a href="<?= site_url('services') ?>">Setup &amp; onboarding</a>
        </div></div>
        <div><div class="footer-title">Company</div><div class="footer-links">
          <a href="<?= site_url('about') ?>">About</a>
          <a href="<?= site_url('blog') ?>">WhatsApp guides</a>
          <a href="<?= site_url('contact') ?>#contact-form">Contact &amp; demo</a>
          <a href="tel:+917598933686" data-contact-action="call">Call +91 75989 33686</a>
          <a href="mailto:support@talkaipilot.com">Email our team</a>
          <a href="<?= site_url('admin/vendor/login') ?>">Login</a>
        </div></div>
        <div><div class="footer-title">Policies</div><div class="footer-links">
          <a href="<?= site_url('privacy') ?>">Privacy Policy</a>
          <a href="<?= site_url('terms') ?>">Terms &amp; Conditions</a>
          <a href="<?= site_url('refund') ?>">Cancellation &amp; Refund Policy</a>
          <a href="https://business.whatsapp.com/policy">WhatsApp Business Messaging Policy</a>
        </div></div>
      </div>
      <div class="copyright"><span>© <?= date('Y') ?> Talk AI Pilot Technologies. All rights reserved.</span><span>WhatsApp AI Chatbot · Flows · Bulk Messaging</span></div>
    </div>
  </footer>
  <?php $this->load->view('website/partials/whatsapp_float'); ?>
