  <!-- Futuristic SEO Footer -->
  <footer>
    <div class="wrap">
      <div class="footer-grid">
        <div class="footer-brand">
          <a class="brand" href="<?= base_url() ?>" aria-label="Talk AI Pilot Home">
            <img class="brand-logo-img" src="<?= base_url('assets/images/logo/logo-white.svg') ?>" alt="Talk AI Pilot logo" width="210" height="42" loading="lazy">
          </a>
          <p>
            <?= !empty($about_copy) ? 'WhatsApp AI chatbots, interactive Flows and consent-based bulk messaging for businesses in India.' : 'Autonomous Robotic AI Auto-Reply &amp; Omnichannel Customer Engagement Platform. Official Meta WhatsApp Cloud API partner architecture for modern commerce.' ?>

          </p>
          <div class="footer-status-pill">
            <span class="pulse-dot"></span>
            <?= !empty($about_copy) ? 'Official WhatsApp Cloud API' : 'All AI Systems Operational · 99.99% Uptime' ?>

          </div>
        </div>

        <div>
          <div class="footer-title">Channels</div>
          <div class="footer-links">
            <a href="<?= site_url('channels') ?>">WhatsApp Cloud API</a>
            <a href="<?= site_url('channels') ?>">WhatsApp Flows</a>
            <a href="<?= site_url('channels') ?>">WhatsApp Bulk Messaging</a>
            <a href="<?= site_url('channels') ?>">Instagram DM Automation</a>
            <a href="<?= site_url('channels') ?>">Facebook Messenger</a>
            <a href="<?= site_url('channels') ?>">YouTube Lead Ingestion</a>
            <a href="<?= site_url('channels') ?>">Website Live AI Chat</a>
            <a href="<?= site_url('channels') ?>">Mobile App SDK</a>
          </div>
        </div>

        <div>
          <div class="footer-title">Platform</div>
          <div class="footer-links">
            <a href="<?= site_url('platform') ?>">Autonomous Auto-Reply</a>
            <a href="<?= site_url('platform') ?>">In-Chat Commerce &amp; UPI</a>
            <a href="<?= site_url('platform') ?>">Automated PDF Invoices</a>
            <a href="<?= site_url('platform') ?>">Visual Flow Builder</a>
            <a href="<?= site_url('platform') ?>">Unified Team Inbox</a>
            <a href="<?= site_url('platform') ?>">Customer 360 CRM</a>
          </div>
        </div>

        <div>
          <div class="footer-title">Solutions</div>
          <div class="footer-links">
            <a href="<?= site_url('solutions') ?>">E-Commerce &amp; D2C</a>
            <a href="<?= site_url('solutions') ?>">Consulting &amp; Services</a>
            <a href="<?= site_url('solutions') ?>">Travel &amp; Hospitality</a>
            <a href="<?= site_url('solutions') ?>">Coaching &amp; Education</a>
            <a href="<?= site_url('solutions') ?>">Local Retail &amp; Stores</a>
            <a href="<?= site_url('whatsapp-chatbot-for-boutiques') ?>">Boutiques &amp; Saree Shops</a>
            <a href="<?= site_url('whatsapp-chatbot-for-bakeries') ?>">Bakeries &amp; Home Bakers</a>
            <a href="<?= site_url('solutions') ?>">Multi-Branch Enterprise</a>
          </div>
        </div>

        <div>
          <div class="footer-title">Company</div>
          <div class="footer-links">
            <a href="<?= site_url('about') ?>">About Us</a>
            <a href="<?= site_url('blog') ?>">Blog</a>
            <a href="<?= site_url('services') ?>">Implementation Services</a>
            <a href="<?= site_url('pricing') ?>">Pricing Plans</a>
            <a href="<?= site_url('contact') ?>">Contact Team</a>
            <a href="tel:+917598933686" data-contact-action="call">Call +91 75989 33686</a>
            <a href="mailto:support@talkaipilot.com">Email our team</a>
            <a href="<?= site_url('admin/vendor/login') ?>">Admin &amp; Vendor Login</a>
            <a href="<?= site_url('privacy') ?>">Privacy Policy</a>
            <a href="<?= site_url('terms') ?>">Terms &amp; Conditions</a>
            <a href="<?= site_url('refund') ?>">Cancellation &amp; Refund Policy</a>
          </div>
        </div>
      </div>

      <div class="footer-compliance-row">
        <div class="compliance-badges">
          <span class="comp-badge">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.477 2 2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.879V14.89h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.989C18.343 21.129 22 16.99 22 12c0-5.523-4.477-10-10-10z"/></svg>
            Official Meta Cloud API
          </span>
          <span class="comp-badge">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
            <?= !empty($about_copy) ? 'HTTPS Website' : '256-Bit SSL Encrypted' ?>

          </span>
          <span class="comp-badge">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
            <?= !empty($about_copy) ? 'Consent-Based Messaging' : 'ISO 27001 Aligned' ?>

          </span>
        </div>
        <div>
          Designed for high-growth businesses across India, Southeast Asia &amp; Global.
        </div>
      </div>

      <div class="copyright">
        <span>© <?= date('Y') ?> Talk AI Pilot Technologies. All rights reserved.</span>
        <span><?= !empty($about_copy) ? 'WhatsApp Business Automation' : 'Robotic AI Omnichannel Auto-Reply Engine v4.2.0' ?></span>
      </div>
    </div>
  </footer>
  <?php $this->load->view('website/partials/whatsapp_float'); ?>

