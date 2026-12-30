  <!-- Top Robotic AI Announcement Banner -->
  <div class="promo">
    <span class="promo-badge"><span class="pulse-dot"></span> <?= ($active ?? '') === 'about' ? 'WhatsApp Business Automation' : 'Robotic AI v4.2 Active' ?></span>
    <span>Connected to <strong>Official Meta WhatsApp Cloud API</strong><?= ($active ?? '') === 'about' ? '' : ' &amp; Omnichannel Social Ingestion' ?></span>
    <a class="promo-link" href="<?= site_url('contact') ?>"><?= ($active ?? '') === 'about' ? 'Request a Demo →' : 'Start 14-Day Free Trial →' ?></a>
  </div>

  <!-- Header Navigation -->
  <header class="nav" id="mainNav">
    <div class="wrap nav-inner">
      <a class="brand" href="<?= base_url() ?>" aria-label="Talk AI Pilot Home">
        <img class="brand-logo-img" src="<?= base_url('assets/images/logo/logo.svg') ?>" alt="Talk AI Pilot logo" width="210" height="42">
      </a>

      <!-- Primary Navigation Links Requested by User -->
      <nav class="links nav-links" id="navLinks" aria-label="Primary">
        <a class="<?= empty($active) || $active === 'home' ? 'active' : '' ?>" href="<?= base_url() ?>">Home</a>
        <a class="<?= ($active ?? '') === 'platform' ? 'active' : '' ?>" href="<?= site_url('platform') ?>">Product</a>
        <a class="<?= ($active ?? '') === 'channels' ? 'active' : '' ?>" href="<?= site_url('channels') ?>">Channels</a>
        <a class="<?= ($active ?? '') === 'pricing' ? 'active' : '' ?>" href="<?= site_url('pricing') ?>">Pricing</a>
        <a class="<?= ($active ?? '') === 'about' ? 'active' : '' ?>" href="<?= site_url('about') ?>">About</a>
        <a class="<?= ($active ?? '') === 'services' ? 'active' : '' ?>" href="<?= site_url('services') ?>">Services</a>
        <a class="<?= ($active ?? '') === 'blog' ? 'active' : '' ?>" href="<?= site_url('blog') ?>">Blog</a>
        <a class="<?= ($active ?? '') === 'contact' ? 'active' : '' ?>" href="<?= site_url('contact') ?>">Contact</a>
      </nav>

      <div class="nav-actions">
        <a class="btn btn-ghost" href="<?= site_url('admin/vendor/login') ?>">Login</a>
        <a class="btn btn-primary" href="<?= site_url('contact') ?>">
          <span>Launch AI Robot</span>
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
        </a>
        <button class="menu-btn" type="button" aria-label="Open Navigation Menu" onclick="document.getElementById('navLinks').classList.toggle('open')">☰</button>
      </div>
    </div>
  </header>

