<!doctype html>
<html lang="en-IN">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php $this->load->helper('site_seo'); echo site_seo_head_html($seo_key ?? 'blog', $seo_extra ?? array()); ?>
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
    <article class="blog-article">
      <div class="wrap">
        <nav class="blog-crumbs" aria-label="Breadcrumb">
          <a href="<?= base_url() ?>">Home</a> ·
          <a href="<?= site_url('blog') ?>">Blog</a> ·
          <span><?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?></span>
        </nav>
        <span class="blog-kicker">Talk AI Pilot · <time datetime="<?= htmlspecialchars($post['date'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($post['date_label'], ENT_QUOTES, 'UTF-8') ?></time><?php if (!empty($post['lastmod'])): ?> · Updated <time datetime="<?= htmlspecialchars($post['lastmod'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(gmdate('j F Y', strtotime($post['lastmod'].' UTC')), ENT_QUOTES, 'UTF-8') ?></time><?php endif; ?></span>
        <h1><?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?></h1>
        <picture>
          <?php if (!empty($post['image_webp'])): ?>
          <source type="image/webp" srcset="<?= base_url($post['image_webp']) ?>">
          <?php endif; ?>
          <img class="cover" src="<?= base_url($post['image']) ?>" alt="<?= htmlspecialchars($post['image_alt'], ENT_QUOTES, 'UTF-8') ?>" width="1200" height="630" fetchpriority="high">
        </picture>
        <div class="blog-prose">
          <?php $this->load->view($post['body_view']); ?>

          <h2>Questions shop owners ask</h2>
          <?php foreach ($post['faqs'] as $faq): ?>
          <h3><?= htmlspecialchars($faq['q'], ENT_QUOTES, 'UTF-8') ?></h3>
          <p><?= htmlspecialchars($faq['a'], ENT_QUOTES, 'UTF-8') ?></p>
          <?php endforeach; ?>

          <div class="blog-cta">
            <h2 style="color:#fff;margin-top:0;">See a WhatsApp demo for your business</h2>
            <p>WhatsApp or call <a href="tel:+917598933686">+91 75989 33686</a>, or <a href="<?= site_url('contact') ?>">book a demo</a>. You can also message that number on WhatsApp: <a href="https://wa.me/917598933686">wa.me/917598933686</a>.</p>
            <p style="margin:0;"><a href="<?= site_url('pricing') ?>">Discuss pricing</a> · <a href="<?= site_url('platform') ?>">Explore our three WhatsApp products</a></p>
          </div>

          <?php if (!empty($others)): ?>
          <h2>More WhatsApp guides</h2>
          <div class="blog-more">
            <?php foreach ($others as $other): ?>
            <a href="<?= site_url('blog/'.$other['slug']) ?>"><?= htmlspecialchars($other['title'], ENT_QUOTES, 'UTF-8') ?></a>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </article>
  </main>
  <?php $this->load->view('website/partials/marketing_bottom'); ?>
</body>
</html>
