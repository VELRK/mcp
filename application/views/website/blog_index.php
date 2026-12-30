<!doctype html>
<html lang="en-IN">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php $this->load->helper('site_seo'); echo site_seo_head_html($seo_key ?? 'blog'); ?>
  <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/images/logo/favicon.svg') ?>">
  <link rel="alternate icon" href="<?= base_url('assets/images/logo/favicon.svg') ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= base_url('assets/website/css/landing.css') ?>">
  <link rel="stylesheet" href="<?= base_url('assets/website/css/blog.css') ?>">
</head>
<body>
  <?php $this->load->view('website/partials/marketing_top', array('active' => $active ?? 'blog')); ?>
  <main>
    <section class="blog-hero">
      <div class="wrap">
        <nav class="blog-crumbs" aria-label="Breadcrumb">
          <a href="<?= base_url() ?>">Home</a> · Blog
        </nav>
        <span class="blog-kicker">WhatsApp guides for Indian shops</span>
        <h1>WhatsApp automation guides for small businesses</h1>
        <p class="blog-lead">Learn how to answer customer questions with an AI chatbot, collect enquiries using WhatsApp Flows, and run consent-based bulk messaging campaigns. Explore practical examples for Indian shops or <a href="<?= site_url('contact') ?>#contact-form">request a tailored demo</a>.</p>
      </div>
    </section>
    <section>
      <div class="wrap blog-list">
        <?php foreach ($posts as $i => $post): ?>
        <article class="blog-card">
          <a href="<?= site_url('blog/'.$post['slug']) ?>">
            <picture>
              <?php if (!empty($post['image_webp'])): ?>
              <source type="image/webp" srcset="<?= base_url($post['image_webp']) ?>">
              <?php endif; ?>
              <img src="<?= base_url($post['image']) ?>" alt="<?= htmlspecialchars($post['image_alt'], ENT_QUOTES, 'UTF-8') ?>" width="1200" height="630"<?= $i === 0 ? '' : ' loading="lazy"' ?>>
            </picture>
          </a>
          <div>
            <div class="blog-date"><time datetime="<?= htmlspecialchars($post['date'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($post['date_label'], ENT_QUOTES, 'UTF-8') ?></time></div>
            <h2><a href="<?= site_url('blog/'.$post['slug']) ?>"><?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?></a></h2>
            <p><?= htmlspecialchars($post['excerpt'], ENT_QUOTES, 'UTF-8') ?></p>
            <a class="btn btn-primary" href="<?= site_url('blog/'.$post['slug']) ?>">Read the guide</a>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    </section>
  </main>
  <?php $this->load->view('website/partials/marketing_bottom'); ?>
</body>
</html>
