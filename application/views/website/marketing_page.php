<!doctype html>
<html lang="en-IN">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php $this->load->helper('site_seo'); echo site_seo_head_html($seo_key ?? 'home'); ?>
  <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/images/logo/favicon.svg') ?>">
  <link rel="alternate icon" href="<?= base_url('assets/images/logo/favicon.svg') ?>">
  
  <!-- Preconnect & Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  
  <!-- Stylesheet -->
  <link rel="stylesheet" href="<?= base_url('assets/website/css/landing.css') ?>?v=20261228-contact">
  <?php if (in_array(($active ?? ''), ['about', 'channels', 'platform', 'services'], true)): ?>
  <style>
    @media (max-width: 900px) {
      .stats-band .stats-grid {
        grid-template-columns: minmax(0, 1fr) !important;
      }
      .stats-band .stat-card { min-width: 0; }
      .about-story-grid { grid-template-columns: minmax(0, 1fr) !important; gap: 28px !important; }
      .about-stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; }
      .about-stats-grid > div { min-width: 0; overflow-wrap: anywhere; }
    }
    @media (max-width: 480px) {
      main .btn { max-width: 100%; white-space: normal; text-align: center; }
      .about-stats-grid { grid-template-columns: minmax(0, 1fr) !important; }
    }
  </style>
  <?php endif; if (($active ?? '') === 'contact'): ?>
  <style>
    #contact-form .js-contact-ajax :is(input,select,textarea,[data-focus-on-feedback]):focus-visible {
      outline: 2px solid #047857;
      outline-offset: 2px;
    }
    @media (max-width: 900px) {
      .stats-band .stats-grid {
        grid-template-columns: minmax(0, 1fr) !important;
      }
      .stats-band .stat-card { min-width: 0; }
    }
    @media (max-width: 720px) {
      #mainNav .nav-inner { gap: 8px; }
      #mainNav .brand { min-width: 0; flex: 1 1 auto; }
      #mainNav .brand-logo-img { max-width: 100%; height: auto; }
      #mainNav .nav-actions { gap: 6px; flex: 0 1 auto; min-width: 0; }
      #mainNav .nav-actions .btn-primary {
        min-width: 0;
        padding: 0 10px;
        font-size: 12px;
        white-space: normal;
        text-align: center;
      }
      #mainNav .menu-btn { flex: 0 0 auto; }
    }
  </style>
  <?= sk_recaptcha_script_tag() ?>
  <?php endif; ?>
</head>
<body>

  <?php $this->load->view('website/partials/marketing_top', array('active' => $active ?? '')); ?>

  <main>
    <!-- Subpage Hero Section -->
    <section class="hero" style="padding: 70px 0 80px;">
      <div class="wrap hero-grid">
        <div class="hero-content">
          <div class="hero-badges">
            <span class="pill robot">
              <span class="pulse-dot"></span>
              <?= htmlspecialchars($eyebrow ?? 'Autonomous AI Robot') ?>
            </span>
            <span class="pill meta"><?= in_array(($active ?? ''), ['contact', 'channels', 'about'], true) ? 'WhatsApp Business API' : 'Official Meta Partner Ready' ?></span>
          </div>

          <h1><?= htmlspecialchars($title) ?></h1>
          <p class="hero-lead"><?= htmlspecialchars($lead) ?></p>

          <div class="hero-actions">
            <a class="btn btn-primary btn-lg" href="<?= ($active ?? '') === 'contact' ? '#contact-form' : site_url('contact') ?>">
              <span><?= in_array(($active ?? ''), ['contact', 'channels', 'about'], true) ? 'Request a Demo ↓' : 'Get Started Free →' ?></span>
            </a>
            <?php if (($active ?? '') !== 'pricing'): ?>
            <a class="btn btn-dark btn-lg" href="<?= site_url('pricing') ?>">
              <span>View Pricing Plans</span>
            </a>
            <?php endif; ?>
          </div>

          <div class="hero-trust">
            <?php if (($active ?? '') === 'channels'): ?>
            <span>✓ Official WhatsApp Cloud API</span>
            <span>✓ Customer consent and approved templates</span>
            <span>✓ Human handoff</span>
            <?php elseif (($active ?? '') === 'about'): ?>
            <span>✓ WhatsApp AI chatbot</span>
            <span>✓ Interactive WhatsApp Flows</span>
            <span>✓ Consent-based bulk messaging</span>
            <?php elseif (($active ?? '') === 'contact'): ?>
            <span>✓ Tamil, Tanglish &amp; English</span>
            <span>✓ Structured enquiries with WhatsApp Flows</span>
            <span>✓ Human handoff</span>
            <?php else: ?>
            <span>✓ Multi-Channel Connected</span>
            <span>✓ Sub-Second Response Latency</span>
            <span>✓ 100% Human Handoff Control</span>
            <?php endif; ?>
          </div>
        </div>

        <?php if (!empty($hero_img)): ?>
        <div class="hero-ui">
          <div class="feature-visual" style="border-radius:24px;box-shadow:0 25px 60px rgba(15,23,42,0.14);">
            <?php if (!empty($hero_img_webp)): ?><picture><source type="image/webp" srcset="<?= htmlspecialchars($hero_img_webp) ?>"><?php endif; ?><img src="<?= htmlspecialchars($hero_img) ?>" alt="<?= htmlspecialchars($hero_img_alt ?? $title) ?>" width="<?= (int) ($hero_img_width ?? 1376) ?>" height="<?= (int) ($hero_img_height ?? 768) ?>" style="aspect-ratio:16/11;object-fit:cover;width:100%;"><?php if (!empty($hero_img_webp)): ?></picture><?php endif; ?>

            <div class="visual-overlay-card">
              <div>
                <?php if (($active ?? '') === 'channels'): ?>
                  <strong>Talk AI Pilot · WhatsApp Business</strong>
                  <small>AI replies · Bulk campaigns · WhatsApp Flows</small>
                <?php elseif (($active ?? '') === 'solutions'): ?>
                  <strong>Talk AI Pilot · Industry Automation</strong>
                  <small>E-Commerce · Consulting · Travel · SaaS</small>
                <?php elseif (($active ?? '') === 'platform'): ?>
                  <strong>Talk AI Pilot · Cybernetic Core OS</strong>
                  <small>AI-Assisted Replies · Catalog &amp; UPI Pay</small>
                <?php else: ?>
                  <strong>Talk AI Pilot · <?= htmlspecialchars($eyebrow ?? 'Robotic Platform') ?></strong>
                  <small>Enterprise Autonomous Conversational OS</small>
                <?php endif; ?>
              </div>
              <span class="badge" style="background:#10b981;"><?= ($active ?? '') === 'channels' ? 'WhatsApp' : 'Online &amp; Active' ?></span>
            </div>
          </div>
        </div>
        <?php else: ?>
        <div class="hero-ui">
          <div class="ui-main" style="padding:32px;background:#0d1629;color:#fff;border-color:rgba(255,255,255,0.1);">
            <div style="font-size:12px;font-weight:800;color:#34d399;text-transform:uppercase;letter-spacing:0.08em;margin-bottom:12px;">
              <?= ($active ?? '') === 'contact' ? 'WhatsApp Automation Workflow' : '⚡ Autonomous Workflow Engine' ?>
            </div>
            <p style="font-size:24px;margin:0 0 14px;color:#fff;font-weight:850;line-height:1.25;">
              <?= ($active ?? '') === 'contact' ? 'From Customer Enquiry to Follow-up' : 'Turn Customer Messages Into Revenue 24/7' ?>
            </p>
            <p style="color:#94a3b8;font-size:14.5px;line-height:1.65;margin:0 0 20px;">
              <?= ($active ?? '') === 'contact' ? 'Answer routine customer questions, collect the right details in a WhatsApp Flow and send updates to customers who have opted in.' : 'Use AI-assisted replies for customer questions, catalog enquiries and configured payment links, with staff available for follow-up.' ?>
            </p>
            <div style="display:grid;gap:10px;font-size:13px;font-weight:700;">
              <div style="padding:10px 14px;background:rgba(255,255,255,0.06);border-radius:10px;border:1px solid rgba(255,255,255,0.1);display:flex;align-items:center;gap:10px;">
                <span style="color:#34d399;">✓</span> WhatsApp Cloud API &amp; Meta Agent Connectors
              </div>
              <div style="padding:10px 14px;background:rgba(255,255,255,0.06);border-radius:10px;border:1px solid rgba(255,255,255,0.1);display:flex;align-items:center;gap:10px;">
                <span style="color:#34d399;">✓</span> <?= ($active ?? '') === 'contact' ? 'Product enquiries in Tamil, Tanglish and English' : 'Instagram DMs, Reels Comments &amp; Stories' ?>
              </div>
              <div style="padding:10px 14px;background:rgba(255,255,255,0.06);border-radius:10px;border:1px solid rgba(255,255,255,0.1);display:flex;align-items:center;gap:10px;">
                <span style="color:#34d399;">✓</span> <?= ($active ?? '') === 'contact' ? 'Interactive Flows and opt-in bulk updates' : 'In-Chat UPI / Razorpay Payment Links &amp; PDF Invoices' ?>
              </div>
            </div>
          </div>
        </div>
        <?php endif; ?>
      </div>
    </section>

    <!-- About Story Section (If about page) -->
    <?php if (!empty($about_story)): ?>
    <section style="background:var(--white);border-top:1px solid var(--line);border-bottom:1px solid var(--line);">
      <div class="wrap">
        <div class="about-story-grid" style="display:grid;grid-template-columns:1fr 1.3fr;gap:60px;align-items:start;">
          <div>
            <span class="kicker">Why Talk AI Pilot Exists</span>
            <h2 style="font-size:clamp(30px,3.8vw,42px);font-weight:900;letter-spacing:-0.035em;margin:12px 0 20px;line-height:1.15;">
              Customer Communication Should Never Feel Broken or Slow.
            </h2>
            <p style="color:var(--muted);font-size:16px;line-height:1.7;">
              We believe every business deserves enterprise-grade conversational AI that drives real commerce without replacing the human touch.
            </p>
          </div>
          <div style="display:grid;gap:18px;font-size:16px;line-height:1.7;color:#334155;">
            <?php foreach ($about_story as $paragraph): ?>
            <p style="margin:0;"><?= htmlspecialchars($paragraph) ?></p>
            <?php endforeach; ?>
          </div>
        </div>

        <?php if (!empty($about_stats)): ?>
        <div class="about-stats-grid" style="display:grid;grid-template-columns:repeat(4,1fr);gap:20px;margin-top:54px;">
          <?php foreach ($about_stats as $stat): ?>
          <div style="padding:26px 20px;border-radius:16px;background:var(--soft);border:1px solid var(--line);text-align:center;">
            <strong style="display:block;font-size:38px;font-weight:900;color:#059669;letter-spacing:-0.04em;line-height:1.1;margin-bottom:6px;"><?= htmlspecialchars($stat[0]) ?></strong>
            <span style="font-size:13px;font-weight:750;color:var(--muted);text-transform:uppercase;letter-spacing:0.04em;"><?= htmlspecialchars($stat[1]) ?></span>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </section>
    <?php endif; ?>

    <!-- Deep Sections Cards -->
    <?php if (!empty($sections)): ?>
    <section style="background:var(--soft);border-top:1px solid var(--line);border-bottom:1px solid var(--line);">
      <div class="wrap">
        <div class="section-head">
          <span class="kicker"><?= !empty($page_variant) && $page_variant === 'services' ? 'Bespoke Services' : (!empty($page_variant) && $page_variant === 'about' ? 'Core Capabilities' : 'Product Breakdown') ?></span>
          <h2>
            <?= !empty($page_variant) && $page_variant === 'services' ? 'Complete Path from Architecture to Live AI Scaling' : (!empty($page_variant) && $page_variant === 'about' ? 'Built with Responsible, Commercial AI Principles' : (($active ?? '') === 'channels' ? 'WhatsApp Bulk Messaging, Flows and AI Chatbot' : 'Explore the Platform Modules')) ?>
          </h2>
          <p>
            <?= !empty($page_variant) && $page_variant === 'services' ? 'Everything you need to successfully deploy multi-channel conversational automation.' : (($active ?? '') === 'channels' ? 'Connect customer replies, permission-based campaigns and structured enquiries on WhatsApp.' : 'Built as one unified layer combining messaging, catalog intelligence, and commerce.') ?>
          </p>
        </div>

        <div class="grid-3">
          <?php foreach ($sections as $i => $section): ?>
          <article class="card">
            <div style="width:40px;height:40px;border-radius:10px;background:#ecfdf5;border:1px solid rgba(16,185,129,0.3);color:#059669;font-weight:900;font-size:15px;display:grid;place-items:center;margin-bottom:16px;">
              <?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?>
            </div>
            <h3 style="font-size:20px;margin:0 0 10px;color:var(--ink);font-weight:850;"><?= htmlspecialchars($section[0]) ?></h3>
            <p style="margin:0 0 18px;color:var(--muted);font-size:14.5px;line-height:1.6;"><?= htmlspecialchars($section[1]) ?></p>
            
            <ul style="list-style:none;padding:14px 0 0;margin:0;border-top:1px solid var(--line);display:grid;gap:8px;font-size:13px;color:#334155;">
              <?php foreach ($section[2] as $item): ?>
              <li style="display:flex;align-items:flex-start;gap:8px;">
                <span style="color:#10b981;font-weight:900;">✓</span>
                <span><?= htmlspecialchars($item) ?></span>
              </li>
              <?php endforeach; ?>
            </ul>
<?php if (!empty($section[3]['path']) && !empty($section[3]['label'])): ?>
            <p style="margin:16px 0 0;font-size:14px;line-height:1.6;"><a href="<?= htmlspecialchars(site_url($section[3]['path']), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($section[3]['label'], ENT_QUOTES, 'UTF-8') ?></a></p>
<?php endif; ?>
          </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
    <?php endif; ?>

    <?php if (($active ?? '') === 'solutions'): ?>
    <section id="retail-whatsapp-orders">
      <div class="wrap">
        <div class="section-head">
          <span class="kicker">For small businesses in India</span>
          <h2>How WhatsApp orders work for a boutique or small shop</h2>
          <p>Start with the questions you already answer every day. A customer can browse products, ask about availability and confirm an order in the same conversation.</p>
        </div>
        <div class="grid-3">
          <article class="card">
            <h3>Answer price and stock enquiries</h3>
            <p>For a boutique in Chennai or a home seller in Tamil Nadu, a shopper might ask whether a colour or size is in stock. Use your catalogue and current stock to answer in Tamil, Tanglish or English.</p>
            <a href="<?= site_url('blog/tamil-whatsapp-chatbot') ?>">Read the Tamil and Tanglish chatbot guide</a>
          </article>
          <article class="card">
            <h3>Take orders and collect UPI payments</h3>
            <p>Confirm the items, quantities and total before sending a Razorpay payment link. When the payment is confirmed, send an invoice and keep the customer informed about their order.</p>
            <a href="<?= site_url('blog/whatsapp-orders-and-upi-payments') ?>">See the WhatsApp order and payment workflow</a>
          </article>
          <article class="card">
            <h3>Keep your team in control</h3>
            <p>Let the chatbot handle routine questions while a person takes over custom requests, complaints or anything the system cannot answer reliably. Begin with a small set of popular products.</p>
            <a href="<?= site_url('blog/whatsapp-chatbot-for-small-business-india') ?>">Read the small-business setup guide</a>
          </article>
        </div>
        <p style="text-align:center;margin-top:28px;"><a class="btn btn-primary" href="<?= site_url('contact') ?>">Request a demo for your shop</a></p>
        <p style="text-align:center;margin-top:12px;"><a href="<?= site_url('whatsapp-chatbot-for-boutiques') ?>">Explore Talk AI Pilot for boutiques and saree shops</a> · <a href="<?= site_url('whatsapp-chatbot-for-bakeries') ?>">WhatsApp order automation for bakeries and home bakers</a></p>
      </div>
    </section>
    <?php endif; ?>

    <?php if (($active ?? '') === 'channels'): ?>
    <section id="whatsapp-business-api-setup">
      <div class="wrap">
        <div class="section-head">
          <span class="kicker">Plan your WhatsApp setup</span>
          <h2>What to prepare before connecting WhatsApp Business API</h2>
          <p>If you already sell through WhatsApp Business, start with the enquiries your team handles most often. Plan the account setup, customer consent and staff handoff before automating replies.</p>
        </div>
        <div class="grid-3">
          <article class="card">
            <h3>Choose the right account setup</h3>
            <p>Bring your existing business number and describe how you take orders today. The right onboarding path depends on your account eligibility and whether your current setup supports the Business Platform.</p>
            <a href="<?= site_url('blog/whatsapp-business-app-vs-api-india') ?>">Compare WhatsApp Business App and API</a>
          </article>
          <article class="card">
            <h3>Plan customer replies and follow-ups</h3>
            <p>Reply to customers during the 24-hour service window. Outside that window, use an approved template where permitted and only contact customers who have opted in. Always respect opt-out requests.</p>
            <a href="https://business.whatsapp.com/policy">Read the WhatsApp Business Messaging Policy</a>
          </article>
          <article class="card">
            <h3>Prepare a catalogue and a staff handoff</h3>
            <p>Begin with accurate stock, prices, delivery details and frequently asked questions. Test a real product enquiry, an order and a situation that needs human help before launching.</p>
            <a href="<?= site_url('blog/whatsapp-chatbot-for-small-business-india') ?>">Read the small-business setup guide</a>
          </article>
        </div>
        <p>For structured in-chat forms, see <a href="https://whatsappbusiness.com/products/whatsapp-flows/">Meta's official WhatsApp Flows overview</a>.</p>
        <p><a href="<?= site_url('blog/whatsapp-bulk-messaging-for-retailers-india') ?>">Read our WhatsApp bulk messaging guide for Indian retailers</a> to plan consent-based seasonal campaigns and measure enquiries.</p>
        <p><a href="<?= site_url('blog/whatsapp-flows-lead-capture-india') ?>">Read our WhatsApp Flows lead-capture guide for Indian businesses</a> for examples of enquiry forms and how to measure qualified leads.</p>
        <p style="text-align:center;margin-top:28px;"><a class="btn btn-primary" href="<?= site_url('contact') ?>#contact-form">Discuss your WhatsApp campaign or Flow</a></p>
      </div>
    </section>
    <?php endif; ?>

    <!-- Pricing Grid (If Pricing Page) -->
    <?php if (!empty($pricing)): ?>
    <section class="pricing" id="pricing-plans">
      <div class="wrap">
        <div class="section-head">
          <span class="kicker">Choose Your Plan</span>
          <h2>Clear, High-ROI Plans for Growing Teams</h2>
          <p>All plans include official Meta Cloud API connectivity, in-chat commerce, and human handoff.</p>
        </div>

        <div class="price-grid">
          <?php foreach ($pricing as $i => $plan): ?>
          <article class="price-card <?= $i === 1 ? 'popular' : '' ?>">
            <?php if ($i === 1): ?>
            <span class="price-badge">Most Popular</span>
            <?php endif; ?>

            <div>
              <h3><?= htmlspecialchars($plan[0]) ?></h3>
              <p class="desc"><?= htmlspecialchars($plan[1]) ?></p>
              <div class="amount"><?= htmlspecialchars($plan[2]) ?><small>/month</small></div>
              <ul>
                <?php foreach ($plan[3] as $item): ?>
                <li><?= htmlspecialchars($item) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
            <a class="btn <?= $i === 1 ? 'btn-primary' : ($i === 2 ? 'btn-dark' : 'btn-primary') ?>" href="<?= site_url('contact') ?>">
              <?= $i === 2 ? 'Talk to Enterprise Sales' : 'Get Started Now' ?>
            </a>
          </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
    <?php endif; ?>

    <!-- Service Outcomes Highlight -->
    <?php if (!empty($service_outcomes)): ?>
    <section class="stats-band">
      <div class="wrap">
        <div class="section-head" style="margin-bottom:36px;">
          <span class="kicker" style="background:rgba(255,255,255,0.1);color:#34d399;border-color:rgba(255,255,255,0.2);"><?= ($active ?? '') === 'contact' ? 'How We Can Help' : 'Measurable Impact' ?></span>
          <h2 style="color:#fff;"><?= ($active ?? '') === 'contact' ? 'Talk to Us About Your Business' : 'What Changes When You Activate Robotic AI' ?></h2>
        </div>
        <div class="stats-grid" style="grid-template-columns:repeat(3, 1fr);">
          <?php foreach ($service_outcomes as $outcome): ?>
          <div class="stat-card" style="text-align:left;padding:28px 24px;">
            <strong style="font-size:22px;color:#34d399;margin-bottom:8px;"><?= htmlspecialchars($outcome[0]) ?></strong>
            <span style="font-size:14px;color:#cbd5e1;line-height:1.6;display:block;"><?= htmlspecialchars($outcome[1]) ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
    <?php endif; ?>

    <!-- 4-Step Process Journey -->
    <?php if (!empty($steps)): ?>
    <section class="how-it-works-section">
      <div class="wrap">
        <div class="section-head">
          <span class="kicker">Execution Framework</span>
          <h2><?= htmlspecialchars($steps_title ?? 'How the Process Works') ?></h2>
        </div>
        <div class="steps-grid">
          <?php foreach ($steps as $i => $step): ?>
          <div class="step-card">
            <div class="step-number"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></div>
            <h3><?= htmlspecialchars($step[0]) ?></h3>
            <p><?= htmlspecialchars($step[1]) ?></p>
            <span class="step-tag">Phase <?= $i + 1 ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
    <?php endif; ?>

    <!-- Contact Form & Topics (If Contact Page) -->
    <?php if (!empty($contact_form)): ?>
    <section id="contact-form" style="background:var(--white);">
      <div class="wrap" style="display:grid;grid-template-columns:1fr 1.35fr;gap:60px;align-items:start;">
        <div>
          <span class="kicker">Consultation &amp; Setup</span>
          <h2 style="font-size:clamp(30px,3.8vw,42px);font-weight:900;letter-spacing:-0.035em;margin:12px 0 16px;line-height:1.15;">
            Plan Your WhatsApp Customer Workflow
          </h2>
          <p style="color:var(--muted);font-size:16.5px;line-height:1.7;margin-bottom:28px;">
            Choose the WhatsApp workflow you want to improve and share a few business details for a tailored demo.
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
            <div class="site-form-ok js-form-msg" data-form-msg data-focus-on-feedback role="status" aria-live="polite" aria-atomic="true" tabindex="-1" hidden style="grid-column:1/-1;padding:14px;border-radius:10px;background:#ecfdf5;color:#065f46;font-size:14px;font-weight:700;"></div>

            <div style="display:grid;gap:6px;">
              <label for="name" style="font-size:12px;font-weight:800;color:#334155;">Full Name *</label>
              <input id="name" name="name" autocomplete="name" required placeholder="e.g. Rahul Sharma" style="width:100%;padding:12px;border-radius:10px;border:1px solid var(--line);font-size:14px;">
            </div>

            <div style="display:grid;gap:6px;">
              <label for="email" style="font-size:12px;font-weight:800;color:#334155;">Email Address *</label>
              <input id="email" type="email" name="email" autocomplete="email" required placeholder="rahul@company.com" style="width:100%;padding:12px;border-radius:10px;border:1px solid var(--line);font-size:14px;">
            </div>

            <div style="display:grid;gap:6px;">
              <label for="phone" style="font-size:12px;font-weight:800;color:#334155;">WhatsApp Phone *</label>
              <input id="phone" type="tel" name="phone" autocomplete="tel" required placeholder="+91 98765 43210" style="width:100%;padding:12px;border-radius:10px;border:1px solid var(--line);font-size:14px;">
            </div>

            <div style="display:grid;gap:6px;">
              <label for="business" style="font-size:12px;font-weight:800;color:#334155;">Company / Store Name</label>
              <input id="business" name="business" autocomplete="organization" placeholder="Brand / E-Store Name" style="width:100%;padding:12px;border-radius:10px;border:1px solid var(--line);font-size:14px;">
            </div>

            <div style="grid-column:1/-1;display:grid;gap:6px;">
              <label for="subject" style="font-size:12px;font-weight:800;color:#334155;">What would you like to automate?</label>
              <select id="subject" name="subject" style="width:100%;padding:12px;border-radius:10px;border:1px solid var(--line);font-size:14px;background:#fff;">
                <option>Set up WhatsApp Business API</option>
                <option>Answer product, price and stock enquiries</option>
                <option>Take orders and share UPI payment links</option>
                <option>Collect customer enquiries and hand off to staff</option>
                <option>Send opt-in WhatsApp bulk campaigns</option>
                <option>Build WhatsApp Flows for enquiries or bookings</option>
                <option>Discuss other channels or integrations</option>
              </select>
            </div>

            <div style="grid-column:1/-1;display:grid;gap:6px;">
              <label for="message" style="font-size:12px;font-weight:800;color:#334155;">Briefly Describe Your Current Workflow</label>
              <textarea id="message" name="message" required rows="4" placeholder="What do customers ask about? Which details do you want to capture or updates do you need to send?" style="width:100%;padding:12px;border-radius:10px;border:1px solid var(--line);font-size:14px;resize:vertical;"></textarea>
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

    <!-- Final Call to Action Banner -->
    <section class="cta-section">
      <div class="wrap">
        <div class="cta-box">
          <div>
            <h2><?= ($active ?? '') === 'contact' ? 'Ready to Discuss WhatsApp Automation?' : (($active ?? '') === 'channels' ? 'Ready to Try WhatsApp Bulk Messaging or Flows?' : (($active ?? '') === 'about' ? 'See WhatsApp Automation for Your Business' : 'Ready to Connect Your Channels with Robotic AI?')) ?></h2>
            <p>
              <?= ($active ?? '') === 'contact' ? 'Tell us about your customer enquiries, Flows or opted-in campaigns and how your team follows up.' : (($active ?? '') === 'channels' ? 'Tell us what you want to send, which customer details you need, and how your team follows up. Request a demo for your business.' : (($active ?? '') === 'about' ? 'Tell us which customer enquiries, Flow forms or opted-in campaigns you want to improve.' : 'Join forward-thinking businesses converting chats into orders 24/7 across WhatsApp, Instagram, and Web.')) ?>
            </p>
          </div>
          <div class="cta-actions">
            <a class="btn btn-white btn-lg" href="<?= ($active ?? '') === 'contact' ? '#contact-form' : site_url('contact') ?>">
              <span><?= in_array(($active ?? ''), ['contact', 'channels', 'about'], true) ? 'Request a Demo →' : 'Start Free 14-Day Trial →' ?></span>
            </a>
            <a class="btn btn-outline-white" href="<?= site_url('pricing') ?>">
              <span>Explore Pricing Plans</span>
            </a>
          </div>
        </div>
      </div>
    </section>
  </main>

  <?php $this->load->view('website/partials/marketing_bottom', array('about_copy' => ($active ?? '') === 'about')); ?>

</body>
</html>
