  <header class="nav" id="mainNav">
    <div class="wrap nav-inner">
      <a class="brand" href="<?= base_url() ?>" aria-label="Talk AI Pilot Home"><img class="brand-logo-img" src="<?= base_url('assets/images/logo/logo.svg') ?>" alt="Talk AI Pilot logo" width="210" height="42"></a>
      <nav class="links nav-links" id="navLinks" aria-label="Primary">
        <a class="<?= ($active ?? '') === 'home' ? 'active' : '' ?>" href="<?= base_url() ?>">Home</a>
        <a class="<?= ($active ?? '') === 'platform' ? 'active' : '' ?>" href="<?= site_url('platform') ?>">Products</a>
        <a href="<?= site_url('solutions') ?>">Solutions</a>
        <a class="<?= ($active ?? '') === 'pricing' ? 'active' : '' ?>" href="<?= site_url('pricing') ?>">Pricing</a>
        <a class="<?= ($active ?? '') === 'blog' ? 'active' : '' ?>" href="<?= site_url('blog') ?>">Guides</a>
        <a class="<?= ($active ?? '') === 'contact' ? 'active' : '' ?>" href="<?= site_url('contact') ?>">Contact</a>
      </nav>
      <div class="nav-actions">
        <a class="btn btn-ghost" href="<?= site_url('admin/vendor/login') ?>">Login</a>
        <a class="btn btn-primary" href="<?= site_url('contact') ?>#contact-form">Request Demo →</a>
        <button class="menu-btn" type="button" aria-label="Toggle navigation menu" aria-controls="navLinks" aria-expanded="false" onclick="var open=document.getElementById('navLinks').classList.toggle('open');this.setAttribute('aria-expanded',open?'true':'false')">☰</button>
      </div>
    </div>
  </header>
