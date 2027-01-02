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

          <h2><?= ($post['slug'] ?? '') === 'whatsapp-chatbot-for-wholesalers-india' ? 'Questions wholesale teams ask' : (($post['slug'] ?? '') === 'whatsapp-chatbot-cost-india' ? 'Questions about WhatsApp pricing' : (($post['slug'] ?? '') === 'whatsapp-chatbot-for-salons-tamil-nadu' ? 'Questions salon owners ask' : (($post['slug'] ?? '') === 'whatsapp-chatbot-for-jewellery-shops-tamil-nadu' ? 'Questions jewellery shop owners ask' : (($post['slug'] ?? '') === 'whatsapp-flows-real-estate-site-visits-chennai' ? 'Questions property teams ask' : 'Questions shop owners ask')))) ?></h2>
          <?php foreach ($post['faqs'] as $faq): ?>
          <h3><?= htmlspecialchars($faq['q'], ENT_QUOTES, 'UTF-8') ?></h3>
          <p><?= htmlspecialchars($faq['a'], ENT_QUOTES, 'UTF-8') ?></p>
          <?php endforeach; ?>

          <?php
          $guide_ctas = array(
              'whatsapp-chatbot-for-wholesalers-india' => array(
                  'Discuss a wholesale quotation enquiry demo',
                  'Hi Talk AI Pilot, I run a wholesale business and would like to discuss product replies, quotation-request Flows and opted-in updates.',
              ),
              'whatsapp-chatbot-cost-india' => array(
                  'Discuss your WhatsApp budget and workflow',
                  'Hi Talk AI Pilot, I read your chatbot cost guide and would like to discuss a suitable plan and estimated usage for my business.',
              ),
              'whatsapp-chatbot-for-salons-tamil-nadu' => array(
                  'Discuss a salon appointment enquiry demo',
                  'Hi Talk AI Pilot, I run a salon and would like a demo for service replies, appointment-request Flows and opted-in updates.',
              ),
              'whatsapp-chatbot-for-jewellery-shops-tamil-nadu' => array(
                  'Discuss a jewellery showroom demo',
                  'Hi Talk AI Pilot, I run a jewellery business and would like a demo for chatbot replies, bridal enquiry Flows and opted-in updates.',
              ),
              'whatsapp-flows-real-estate-site-visits-chennai' => array(
                  'Plan a WhatsApp site-visit enquiry Flow',
                  'Hi Talk AI Pilot, I read your real estate site-visit guide and would like a demo for property enquiries.',
              ),
              'whatsapp-bulk-messaging-for-retailers-india' => array(
                  'Plan a permission-based WhatsApp campaign',
                  'Hi Talk AI Pilot, I read your retail campaign guide and would like to discuss bulk messaging for opted-in customers.',
              ),
              'whatsapp-flows-lead-capture-india' => array(
                  'See a WhatsApp enquiry Flow for your business',
                  'Hi Talk AI Pilot, I read your WhatsApp Flows guide and would like a demo for enquiries or bookings.',
              ),
              'whatsapp-business-app-vs-api-india' => array(
                  'Discuss the right WhatsApp setup',
                  'Hi Talk AI Pilot, I read your Business App vs API guide and would like to discuss my WhatsApp setup.',
              ),
              'whatsapp-chatbot-for-small-business-india' => array(
                  'See how WhatsApp automation could fit your shop',
                  'Hi Talk AI Pilot, I read your small-business chatbot guide and would like a demo for my business.',
              ),
              'whatsapp-orders-and-upi-payments' => array(
                  'Discuss your WhatsApp enquiry workflow',
                  'Hi Talk AI Pilot, I read your WhatsApp orders guide and would like to discuss customer enquiries.',
              ),
              'tamil-whatsapp-chatbot' => array(
                  'See a Tamil or Tanglish WhatsApp chatbot',
                  'Hi Talk AI Pilot, Tamil/Tanglish-la WhatsApp chatbot demo venum.',
              ),
          );
          $guide_cta = $guide_ctas[$post['slug'] ?? ''] ?? array(
              'Discuss WhatsApp for your business',
              'Hi Talk AI Pilot, I would like to discuss WhatsApp for my business.',
          );
          $guide_whatsapp_url = 'https://wa.me/917598933686?text='.rawurlencode($guide_cta[1]);
          ?>
          <div class="blog-cta">
            <h2 style="color:#fff;margin-top:0;"><?= htmlspecialchars($guide_cta[0], ENT_QUOTES, 'UTF-8') ?></h2>
            <p>Call <a href="tel:+917598933686">+91 75989 33686</a>, <a href="<?= site_url('contact') ?>">book a demo</a>, or <a href="<?= htmlspecialchars($guide_whatsapp_url, ENT_QUOTES, 'UTF-8') ?>">message us on WhatsApp</a>.</p>
            <p style="margin:0;"><a href="<?= site_url('pricing') ?>"><?= in_array(($post['slug'] ?? ''), ['whatsapp-flows-real-estate-site-visits-chennai', 'whatsapp-chatbot-for-jewellery-shops-tamil-nadu', 'whatsapp-chatbot-for-salons-tamil-nadu', 'whatsapp-chatbot-cost-india', 'whatsapp-chatbot-for-wholesalers-india'], true) ? 'View current plans' : 'View plans from ₹999 a month' ?></a> · <a href="<?= site_url('platform') ?>">See the WhatsApp platform</a></p>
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
