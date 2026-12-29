<!doctype html>
<html lang="en-IN">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php $this->load->helper('site_seo'); echo site_seo_head_html('home'); ?>

  <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/images/logo/favicon.svg') ?>">
  <link rel="alternate icon" href="<?= base_url('assets/images/logo/favicon.svg') ?>">
  
  <!-- Preconnect & Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  
  <!-- Stylesheet -->
  <link rel="stylesheet" href="<?= base_url('assets/website/css/landing.css') ?>">
  <link rel="stylesheet" href="<?= base_url('assets/website/css/landing-home.css') ?>">
  <style>
    html.lead-modal-open, html.lead-modal-open body { overflow: hidden; }
    .lead-modal { position: fixed; inset: 0; z-index: 500; display: grid; place-items: center; padding: 24px; }
    .lead-modal[hidden] { display: none !important; }
    .lead-modal-backdrop { position: absolute; inset: 0; background: rgba(12, 18, 34, .62); }
    .lead-modal-dialog { position: relative; z-index: 1; width: min(440px, 100%); max-height: min(92dvh, 720px); overflow: auto; background: #fff; color: #0c1222; border-radius: 20px; padding: 28px 24px 22px; box-shadow: 0 24px 60px rgba(12, 18, 34, .28); }
    .lead-modal-close { position: absolute; top: 10px; right: 10px; width: 44px; height: 44px; border: 0; border-radius: 10px; background: transparent; color: #0c1222; cursor: pointer; }
    .lead-modal-kicker { margin: 0 36px 8px 0; font-size: 12px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: #5c6570; }
    .lead-modal-dialog h2 { margin: 0 36px 8px 0; font-size: 26px; line-height: 1.2; }
    .lead-modal-desc { margin: 0 0 18px; color: #5c6570; font-size: 15px; }
    .lead-modal-field { display: flex; flex-direction: column; gap: 6px; margin-bottom: 12px; }
    .lead-modal-field label { font-size: 13px; font-weight: 700; }
    .lead-modal-field input { width: 100%; min-height: 48px; border: 1px solid rgba(15, 23, 42, .14); border-radius: 10px; padding: 12px 14px; font: inherit; font-size: 16px; background: #f7f7f5; }
    .lead-modal-form .btn { width: 100%; min-height: 48px; justify-content: center; }
    .lead-modal-msg { margin: 0 0 12px; padding: 12px 14px; border-radius: 10px; font-size: 14px; }
    .lead-modal-msg[hidden] { display: none !important; }
    .lead-modal-msg.is-ok { background: #ecfdf5; color: #065f46; }
    .lead-modal-msg.is-err { background: #fef2f2; color: #991b1b; }
  </style>
</head>
<body class="page-home">

  <div class="lead-modal" id="leadModal" hidden>
    <div class="lead-modal-backdrop" data-lead-close></div>
    <div class="lead-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="leadModalTitle" aria-describedby="leadModalDesc" tabindex="-1">
      <button class="lead-modal-close" type="button" data-lead-close aria-label="Close">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true" focusable="false">
          <line x1="6" y1="6" x2="18" y2="18"></line>
          <line x1="18" y1="6" x2="6" y2="18"></line>
        </svg>
      </button>
      <p class="lead-modal-kicker">WhatsApp demo</p>
      <h2 id="leadModalTitle">Tell us where to WhatsApp you</h2>
      <p class="lead-modal-desc" id="leadModalDesc">Leave your name and WhatsApp number. We will reach out on WhatsApp about a free Talk AI Pilot setup.</p>
      <form class="lead-modal-form" id="leadCaptureForm" method="post" action="<?= site_url('contact/save') ?>" novalidate>
        <?= sk_csrf_field() ?>
        <input type="hidden" name="lead_source" value="landing_popup">
        <div class="lead-modal-msg" id="leadFormMsg" data-form-msg hidden role="status" aria-live="polite" tabindex="-1"></div>
        <div class="lead-modal-field">
          <label for="leadName">Name</label>
          <input id="leadName" name="name" type="text" autocomplete="name" required maxlength="150" placeholder="Rahul Sharma">
        </div>
        <div class="lead-modal-field">
          <label for="leadPhone">Phone / WhatsApp number</label>
          <input id="leadPhone" name="phone" type="tel" inputmode="tel" autocomplete="tel" required maxlength="24" placeholder="+91 98765 43210">
        </div>
        <button class="btn btn-primary btn-lg" type="submit">
          <span>Request a WhatsApp callback</span>
        </button>
      </form>
    </div>
  </div>

  <!-- Top Robotic AI Announcement Banner -->
  <div class="promo">
    <span class="promo-badge"><span class="pulse-dot"></span> Robotic AI v4.2 Active</span>
    <span>Connected to <strong>Official Meta WhatsApp Cloud API</strong> &amp; Omnichannel Social Ingestion</span>
    <a class="promo-link" href="<?= site_url('contact') ?>">Start 14-Day Free Trial →</a>
  </div>

  <!-- Header Navigation -->
  <header class="nav" id="mainNav">
    <div class="wrap nav-inner">
      <a class="brand" href="<?= base_url() ?>" aria-label="Talk AI Pilot Home">
        <img class="brand-logo-img" src="<?= base_url('assets/images/logo/logo.svg') ?>" alt="Talk AI Pilot logo" width="210" height="42">
      </a>

      <nav class="links nav-links" id="navLinks" aria-label="Primary">
        <a class="active" href="<?= base_url() ?>">Home</a>
        <a class="" href="<?= site_url('platform') ?>">Product</a>
        <a class="" href="<?= site_url('channels') ?>">Channels</a>
        <a class="" href="<?= site_url('pricing') ?>">Pricing</a>
        <a class="" href="<?= site_url('about') ?>">About</a>
        <a class="" href="<?= site_url('services') ?>">Services</a>
        <a class="" href="<?= site_url('blog') ?>">Blog</a>
        <a class="" href="<?= site_url('contact') ?>">Contact</a>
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

  <main>
    <!-- ============================================================
         HERO SECTION: High-Tech Robotic AI Multi-Channel Showcase
    ============================================================ -->
    <section class="hero">
      <div class="wrap hero-grid">
        <div class="hero-content">
          <div class="hero-badges">
            <span class="pill robot">
              <span class="pulse-dot"></span>
              Autonomous AI Robot Engine
            </span>
            <span class="pill meta">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.477 2 2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.879V14.89h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.989C18.343 21.129 22 16.99 22 12c0-5.523-4.477-10-10-10z"/></svg>
              Meta Business Agent Ready
            </span>
            <span class="pill channels">6+ Channels Synced</span>
          </div>

          <h1>
            WhatsApp AI Sales Chatbot <span class="highlight-text">for India</span>
          </h1>

          <p class="hero-lead">
            Start with <strong>WhatsApp Cloud API</strong> for AI-assisted customer replies, catalogue enquiries, configured payment links and staff handoff. Collect customer enquiries with <strong>WhatsApp Flows</strong> and send consent-based <strong>WhatsApp Bulk Messaging</strong> campaigns. Discuss Instagram DMs, Facebook, YouTube Comments, Website Chat &amp; Mobile Apps requirements during your demo.
          </p>

          <div class="hero-actions">
            <a class="btn btn-primary btn-lg" href="<?= site_url('contact') ?>">
              <span>Deploy Your AI Robot Free →</span>
            </a>
            <a class="btn btn-wa btn-lg" href="https://wa.me/917598933686?text=<?= rawurlencode('Hi, I saw TalkAIPilot and want to know more') ?>" target="_blank" rel="noopener">
              <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.435 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413z"/></svg>
              <span>WhatsApp us</span>
            </a>
            <a class="btn btn-dark btn-lg" href="#simulator">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg>
              <span>Test Live Simulator</span>
            </a>
          </div>

          <div class="hero-trust">
            <span>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"></polyline></svg>
              Official Meta Cloud API
            </span>
            <span>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"></polyline></svg>
              Zero-Code 5-Min Setup
            </span>
            <span>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"></polyline></svg>
              100% Human Handoff Control
            </span>
          </div>
        </div>

        <!-- Interactive Multi-Channel Mockup -->
        <div class="hero-ui">
          <div class="ui-stack">
            <!-- Floating Live Stat 1 -->
            <div class="ui-float one">
              <div class="float-icon green">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
              </div>
              <div>
                <strong>0.38s</strong>
                <small>Average Auto-Reply Speed</small>
              </div>
            </div>

            <!-- Floating Live Stat 2 -->
            <div class="ui-float two">
              <div class="float-icon purple">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"></circle><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"></path><path d="M12 18V6"></path></svg>
              </div>
              <div>
                <strong>₹2.8M+</strong>
                <small>Monthly In-Chat Revenue</small>
              </div>
            </div>

            <div class="ui-main">
              <!-- UI Title Bar -->
              <div class="ui-titlebar">
                <span class="ui-dots"><i></i><i></i><i></i></span>
                <span style="display:flex;align-items:center;gap:6px">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="10" rx="2"></rect><circle cx="12" cy="5" r="2"></circle><path d="M12 7v4"></path></svg>
                  Talk AI Pilot · Robotic Auto-Reply Engine
                </span>
                <span class="ui-engine-tag"><span class="pulse-dot"></span> Live Channel Sync</span>
              </div>

              <!-- Multi-Channel Switcher Tabs -->
              <div class="channel-tabs" id="heroChannelTabs" role="tablist">
                <button class="channel-tab active" data-channel="wa" type="button" role="tab">
                  <span class="channel-badge-icon bg-wa" style="width:16px;height:16px;font-size:10px">W</span>
                  WhatsApp
                </button>
                <button class="channel-tab" data-channel="ig" type="button" role="tab">
                  <span class="channel-badge-icon bg-ig" style="width:16px;height:16px;font-size:10px">IG</span>
                  Instagram DM
                </button>
                <button class="channel-tab" data-channel="fb" type="button" role="tab">
                  <span class="channel-badge-icon bg-fb" style="width:16px;height:16px;font-size:10px">FB</span>
                  Messenger
                </button>
                <button class="channel-tab" data-channel="yt" type="button" role="tab">
                  <span class="channel-badge-icon bg-yt" style="width:16px;height:16px;font-size:10px">YT</span>
                  YouTube
                </button>
                <button class="channel-tab" data-channel="web" type="button" role="tab">
                  <span class="channel-badge-icon bg-web" style="width:16px;height:16px;font-size:10px">AI</span>
                  Website Chat
                </button>
              </div>

              <!-- Simulated Dynamic Chat Stream -->
              <div class="sim-chat-container">
                <div class="sim-meta-header">
                  <div class="sim-meta-user" id="heroSimUser">
                    <img class="sim-avatar" id="heroSimAvatar" src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=120&q=80" alt="Sample customer photo in the WhatsApp chat demo" width="28" height="28">
                    <div>
                      <div id="heroSimUsername" style="font-size:12px;font-weight:800">Aarohi Patel</div>
                      <div id="heroSimChannelTag" style="font-size:10px;color:#64748b">Verified WhatsApp Customer · Mumbai</div>
                    </div>
                  </div>
                  <span class="sim-latency" id="heroSimLatency">
                    <span class="pulse-dot" style="width:6px;height:6px"></span>
                    Bot Replied in 0.32s
                  </span>
                </div>

                <div class="sim-chat-stream" id="heroSimStream">
                  <!-- Inbound Customer Message -->
                  <div class="sim-bubble in" id="heroBubbleIn">
                    Do you have crimson bridal silk saree available for this weekend?
                  </div>

                  <!-- Outbound Robotic AI Response -->
                  <div class="sim-bubble out" id="heroBubbleOut">
                    <div class="bot-label">
                      <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="11" width="18" height="10" rx="2"></rect><circle cx="12" cy="5" r="2"></circle><path d="M12 7v4"></path></svg>
                      Robotic AI Auto-Reply
                    </div>
                    Yes, Aarohi! We have <strong>Pure Kanchipuram Crimson Bridal Silk (6 Yards)</strong> with gold zari border in stock for express 2-day delivery.
                    
                    <div class="sim-rich-card" id="heroRichCard">
                      <img class="sim-rich-thumb" src="https://images.unsplash.com/photo-1610030469983-98e550d6193c?auto=format&fit=crop&w=240&q=80" alt="Crimson and gold bridal Kanchipuram silk saree" width="54" height="54">
                      <div class="sim-rich-info">
                        <div class="sim-rich-title">Crimson Gold Bridal Kanchipuram</div>
                        <div class="sim-rich-price">₹14,999 <span style="font-size:11px;color:#64748b;text-decoration:line-through">₹18,500</span> <span style="color:#059669;font-size:10px">19% OFF</span></div>
                        <div class="sim-rich-action">
                          <button class="sim-btn" type="button">⚡ Instant Pay (UPI/Card)</button>
                          <button class="sim-btn secondary" type="button">View 360° Video</button>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>

                <div class="sim-input-bar">
                  <span>Robotic Copilot listening to conversation...</span>
                  <span class="sim-input-status">
                    <span class="pulse-dot" style="width:6px;height:6px"></span>
                    Automated Checkout Active
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ============================================================
         CHANNELS CONNECTION STRIP: "Auto Reply from Multiple Channels It Connect"
    ============================================================ -->
    <section class="channels-strip-section" id="channels">
      <div class="wrap">
        <div class="channels-strip-head">
          <span>Connected Channels Hub</span> · One Robotic Brain Syncs With All Platforms
        </div>

        <div class="channels-grid-logos">
          <div class="channel-badge-item">
            <span class="channel-badge-icon bg-wa">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a9.6 9.6 0 0 0-8.3 14.4L2.3 21.7l5.2-1.4A9.6 9.6 0 1 0 12 2Zm4.8 13.6c-.2.6-1.2 1.1-1.8 1.2-.5.1-1.1.2-3.2-.7-2.7-1.1-4.4-3.8-4.5-4-.2-.2-1.1-1.4-1.1-2.7s.7-2 1-2.2c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 1.9c.1.2.1.3 0 .5l-.6.9c-.2.2-.3.3-.1.6.1.2.6 1 1.3 1.6.9.8 1.7 1.1 2 1.2.2.1.4.1.5-.1l.8-1c.2-.2.3-.2.6-.1l1.6.8c.3.1.5.2.5.3.1.1.1.6-.1 1.2Z"/></svg>
            </span>
            WhatsApp Cloud API
            <span class="status-indicator" title="Connected"></span>
          </div>

          <div class="channel-badge-item">
            <span class="channel-badge-icon bg-ig">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M7.5 2h9A5.5 5.5 0 0 1 22 7.5v9a5.5 5.5 0 0 1-5.5 5.5h-9A5.5 5.5 0 0 1 2 16.5v-9A5.5 5.5 0 0 1 7.5 2Zm9 2h-9A3.5 3.5 0 0 0 4 7.5v9A3.5 3.5 0 0 0 7.5 20h9a3.5 3.5 0 0 0 3.5-3.5v-9A3.5 3.5 0 0 0 16.5 4ZM12 7a5 5 0 1 1 0 10 5 5 0 0 1 0-10Zm0 2a3 3 0 1 0 0 6 3 3 0 0 0 0-6Zm5.3-3.2a1.2 1.2 0 1 1 0 2.4 1.2 1.2 0 0 1 0-2.4Z"/></svg>
            </span>
            Instagram DMs &amp; Comments
            <span class="status-indicator" title="Connected"></span>
          </div>

          <div class="channel-badge-item">
            <span class="channel-badge-icon bg-fb">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M14.5 8.2V6.4c0-.8.5-1 1.1-1h2V2.5h-2.8c-3 0-3.9 2-3.9 3.8v1.9H8.8v2.9h2.1v10.4h3.6V11.1H17l.4-2.9h-2.9Z"/></svg>
            </span>
            Facebook Messenger
            <span class="status-indicator" title="Connected"></span>
          </div>

          <div class="channel-badge-item">
            <span class="channel-badge-icon bg-yt">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M23 12s0-3.5-.5-5.1c-.3-.9-1-1.6-1.9-1.8C18.9 4.6 12 4.6 12 4.6s-6.9 0-8.6.5c-.9.2-1.6.9-1.9 1.8C1 8.5 1 12 1 12s0 3.5.5 5.1c.3.9 1 1.6 1.9 1.8 1.7.5 8.6.5 8.6.5s6.9 0 8.6-.5c.9-.2 1.6-.9 1.9-1.8.5-1.6.5-5.1.5-5.1Zm-13.2 3.2V8.8L15.4 12l-5.6 3.2Z"/></svg>
            </span>
            YouTube Lead Ingestion
            <span class="status-indicator" title="Connected"></span>
          </div>

          <div class="channel-badge-item">
            <span class="channel-badge-icon bg-web">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
            </span>
            Website Live AI Widget
            <span class="status-indicator" title="Connected"></span>
          </div>

          <div class="channel-badge-item">
            <span class="channel-badge-icon bg-app">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M8.2 2h7.6A2.7 2.7 0 0 1 18.5 4.7v14.6a2.7 2.7 0 0 1-2.7 2.7H8.2a2.7 2.7 0 0 1-2.7-2.7V4.7A2.7 2.7 0 0 1 8.2 2Zm-.7 3v12h9V5h-9Zm4.5 15a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z"/></svg>
            </span>
            Mobile App SDK (iOS/Android)
            <span class="status-indicator" title="Connected"></span>
          </div>

          <div class="channel-badge-item">
            <span class="channel-badge-icon bg-tg">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
            </span>
            Telegram &amp; SMS Webhook
            <span class="status-indicator" title="Connected"></span>
          </div>
        </div>
      </div>
    </section>

    <!-- ============================================================
         LIVE INTERACTIVE SIMULATOR (Test Drive The Robot)
    ============================================================ -->
    <section class="test-drive-section" id="simulator">
      <div class="wrap">
        <div class="test-drive-grid">
          <div class="test-drive-copy">
            <span class="kicker" style="background:rgba(52,211,153,0.15);color:#34d399;border-color:rgba(52,211,153,0.3)">
              ⚡ Interactive Live Demo
            </span>
            <h2>Test Drive The Robotic AI Auto-Reply Right Now</h2>
            <p>
              Click any customer scenario below to see how our autonomous robotic AI evaluates intent, searches your inventory, replies in milliseconds, generates instant payment links, and manages human handoff.
            </p>

            <div class="prompt-chips">
              <button class="prompt-chip active" type="button" onclick="runSimScenario('product')">
                <div>
                  <strong>🛍️ Product &amp; Stock Inquiry</strong>
                  <div style="font-size:12px;color:#94a3b8">"Do you have Maroon Kanchipuram for this weekend?"</div>
                </div>
                <span>→</span>
              </button>

              <button class="prompt-chip" type="button" onclick="runSimScenario('order')">
                <div>
                  <strong>📦 Order Tracking &amp; Shipping Status</strong>
                  <div style="font-size:12px;color:#94a3b8">"Where is my order #TK-8492? Has it dispatched?"</div>
                </div>
                <span>→</span>
              </button>

              <button class="prompt-chip" type="button" onclick="runSimScenario('payment')">
                <div>
                  <strong>💳 Instant UPI / Razorpay Payment Link</strong>
                  <div style="font-size:12px;color:#94a3b8">"Can I pay via GPay or PhonePe directly in chat?"</div>
                </div>
                <span>→</span>
              </button>

              <button class="prompt-chip" type="button" onclick="runSimScenario('handoff')">
                <div>
                  <strong>👤 Human Agent Transfer Request</strong>
                  <div style="font-size:12px;color:#94a3b8">"I need to speak with a human support manager."</div>
                </div>
                <span>→</span>
              </button>
            </div>

            <a class="btn btn-primary" href="<?= site_url('contact') ?>">
              <span>Build This For Your Business →</span>
            </a>
          </div>

          <!-- Interactive Screen -->
          <div class="interactive-screen">
            <div class="interactive-header">
              <div class="interactive-status">
                <span class="pulse-dot"></span>
                Robotic Agent Node: <strong>ONLINE (Asia-South1)</strong>
              </div>
              <div style="font-size:11px;color:#94a3b8">Latency: <span id="simLiveLatency" style="color:#34d399;font-weight:800">0.34s</span></div>
            </div>

            <div class="interactive-messages" id="interactiveMsgContainer">
              <div class="int-bubble user">
                Do you have maroon Kanchipuram silk for this weekend?
              </div>

              <div class="int-bubble bot">
                <div class="bot-tag">
                  <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="11" width="18" height="10" rx="2"></rect><circle cx="12" cy="5" r="2"></circle><path d="M12 7v4"></path></svg>
                  Talk AI Pilot · Robotic Auto-Reply
                </div>
                <div>Yes! We have <strong>Maroon &amp; Gold Zari Kanchipuram Silk</strong> (6 Yards) in stock. Available for priority dispatch today!</div>
                
                <div class="int-card">
                  <div style="display:flex;gap:12px;align-items:center">
                    <img src="https://images.unsplash.com/photo-1610030469983-98e550d6193c?auto=format&fit=crop&w=120&q=80" style="width:50px;height:50px;border-radius:8px;object-fit:cover" alt="Maroon and gold Kanchipuram silk saree in the order demo" width="50" height="50" loading="lazy">
                    <div>
                      <div style="font-weight:800;font-size:13px;color:#fff">Bridal Kanchipuram Silk Saree</div>
                      <div style="color:#34d399;font-weight:800;font-size:13px">₹12,499 <small style="color:#94a3b8;font-weight:600">(Invoice &amp; Free Shipping Included)</small></div>
                    </div>
                  </div>
                  <div style="margin-top:10px;display:flex;gap:8px">
                    <button class="sim-btn" type="button" style="background:#10b981">⚡ Pay Now with UPI Link</button>
                    <button class="sim-btn secondary" type="button">Request Swatch Video</button>
                  </div>
                </div>
              </div>
            </div>

            <div style="padding:12px 18px;background:rgba(255,255,255,0.03);border-top:1px solid rgba(255,255,255,0.08);display:flex;align-items:center;justify-content:space-between">
              <span style="font-size:12px;color:#94a3b8">Simulated multi-channel webhook payload verified ✓</span>
              <span style="font-size:11px;color:#34d399;font-weight:800">100% Automated</span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ============================================================
         HOW THE ROBOTIC AUTO-REPLY WORKS (4-Step Engine)
    ============================================================ -->
    <section class="how-it-works-section" id="how-it-works">
      <div class="wrap">
        <div class="section-head">
          <span class="kicker">Autonomous Architecture</span>
          <h2>How the Robotic Auto-Reply Engine Operates</h2>
          <p>From the millisecond a customer sends a message on WhatsApp or Instagram, our robotic pipeline takes over with enterprise precision.</p>
        </div>

        <div class="steps-grid">
          <div class="step-card">
            <div class="step-number">01</div>
            <h3>Omnichannel Ingestion</h3>
            <p>Messages, story replies, reels comments, or app chats hit our webhook cluster in under 50 milliseconds across all connected channels.</p>
            <span class="step-tag">Cloud Webhook &lt; 50ms</span>
          </div>

          <div class="step-card">
            <div class="step-number">02</div>
            <h3>Robotic Intent &amp; NLP</h3>
            <p>The robot detects customer intent, detects language (English, Hindi, Hinglish, Tamil, etc.), and checks your live database for products &amp; FAQs.</p>
            <span class="step-tag">Deep Multi-Lingual NLP</span>
          </div>

          <div class="step-card">
            <div class="step-number">03</div>
            <h3>Autonomous Action</h3>
            <p>Generates an accurate human-like reply, presents rich product cards, creates Razorpay/UPI checkout links, or fetches delivery tracking.</p>
            <span class="step-tag">Catalog &amp; Pay Link In Chat</span>
          </div>

          <div class="step-card">
            <div class="step-number">04</div>
            <h3>Handoff &amp; CRM Sync</h3>
            <p>Updates customer 360 profile, logs lead score, and seamlessly alerts human specialists if the customer requests personal assistance.</p>
            <span class="step-tag">Full Context Handoff</span>
          </div>
        </div>
      </div>
    </section>

    <!-- ============================================================
         DEEP PRODUCT CAPABILITIES (Rich Visuals & Mockups)
    ============================================================ -->
    <section class="features" id="features">
      <div class="wrap">
        <div class="section-head">
          <span class="kicker violet">Cutting-Edge Features</span>
          <h2>Engineered for High Conversion &amp; Zero Human Delay</h2>
          <p>Everything you need to turn chaotic multi-channel inquiries into an automated, predictable revenue engine.</p>
        </div>

        <!-- Feature Row 1: E-Commerce & In-Chat Sales -->
        <div class="feature-row">
          <div class="feature-copy">
            <h3>Turn Chats into Paid Orders Directly in WhatsApp &amp; Instagram</h3>
            <p>Customers don't want to browse clunky external websites and fill out 5-step forms. Talk AI Pilot allows them to browse collections, check real-time stock, and buy directly inside their favorite chat app.</p>
            <ul class="feature-list">
              <li>Instant product catalog search with high-resolution imagery and variant pricing</li>
              <li>Automated abandoned cart reminders with one-click revival discounts</li>
              <li>Integrated UPI (GPay, PhonePe, Paytm), NetBanking &amp; Credit Card checkout</li>
              <li>Automated branded PDF invoice sent as a WhatsApp attachment immediately on payment</li>
            </ul>
            <a class="btn btn-primary" href="<?= site_url('contact') ?>">See E-Commerce Demo →</a>
          </div>
          <div class="feature-visual">
            <picture>
              <source type="image/webp" srcset="<?= base_url('assets/seo/home-solutions-automation.webp') ?>">
              <img src="<?= base_url('assets/images/website/solutions_automation.jpg') ?>" alt="Illustration of in-chat product sales and a mobile payment checkout" width="1376" height="768" loading="lazy">
            </picture>
            <div class="visual-overlay-card">
              <div>
                <strong>UPI &amp; Razorpay Integrated</strong>
                <small>Average checkout time: 47 seconds</small>
              </div>
              <span class="badge">98.4% Success</span>
            </div>
          </div>
        </div>

        <!-- Feature Row 2: Omnichannel Unified Inbox & Human Handoff -->
        <div class="feature-row reverse">
          <div class="feature-copy">
            <h3>Unified Multi-Channel Inbox with Seamless Human Takeover</h3>
            <p>Eliminate tab switching across WhatsApp Web, Meta Business Suite, and email. Your entire team collaborates in one shared workspace with instant robotic copilot assistance.</p>
            <ul class="feature-list">
              <li>Unified thread ownership across WhatsApp, Instagram, Messenger, and Website</li>
              <li>Instant human takeover toggle — AI gracefully steps back while preserving chat history</li>
              <li>Internal notes, team mentions (@agent), and custom lead tagging</li>
              <li>Multi-vendor isolation for SaaS marketplaces and franchise branches</li>
            </ul>
            <a class="btn btn-dark" href="<?= site_url('contact') ?>">Explore Team Inbox →</a>
          </div>
          <div class="feature-visual">
            <picture>
              <source type="image/webp" srcset="<?= base_url('assets/seo/home-platform-ai-core.webp') ?>">
              <img src="<?= base_url('assets/images/website/platform_ai_core.jpg') ?>" alt="Illustration of a shared team inbox for WhatsApp customer chats" width="1376" height="768" loading="lazy">
            </picture>
            <div class="visual-overlay-card">
              <div>
                <strong>Unified Team Inbox</strong>
                <small>Multi-agent routing with zero collision</small>
              </div>
              <span class="badge" style="background:#6366f1">100% Control</span>
            </div>
          </div>
        </div>

        <!-- Feature Row 3: Meta Business Agent & Cloud API -->
        <div class="feature-row">
          <div class="feature-copy">
            <h3>Powered by Official Meta WhatsApp Cloud API Architecture</h3>
            <p>Never worry about unofficial WhatsApp scrapers getting your business phone number blocked. We build on official Meta Cloud API infrastructure with maximum message deliverability and blue-badge readiness.</p>
            <ul class="feature-list">
              <li>Official Meta WhatsApp Cloud API with 24-hour service window management</li>
              <li>Pre-approved template messaging for broadcasts, alerts, and re-engagement</li>
              <li>Meta Business Agent connector tools for catalog queries, pricing, and orders</li>
              <li>High-throughput multi-agent handling with 99.99% uptime guarantee</li>
            </ul>
            <a class="btn btn-primary" href="<?= site_url('contact') ?>">Connect WhatsApp Cloud API →</a>
          </div>
          <div class="feature-visual">
            <picture>
              <source type="image/webp" srcset="<?= base_url('assets/seo/home-channels-ai-hub.webp') ?>">
              <img src="<?= base_url('assets/images/website/channels_ai_hub.jpg') ?>" alt="Illustration of WhatsApp Cloud API message routing" width="1376" height="768" loading="lazy">
            </picture>
            <div class="visual-overlay-card">
              <div>
                <strong>Official Meta Partner Stack</strong>
                <small>Direct Cloud API connectivity</small>
              </div>
              <span class="badge" style="background:#059669">Verified</span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ============================================================
         GRID OF 6 CORE PLATFORM PILLARS
    ============================================================ -->
    <section style="background:var(--soft);border-top:1px solid var(--line);border-bottom:1px solid var(--line)">
      <div class="wrap">
        <div class="section-head">
          <span class="kicker">Engineered Power</span>
          <h2>The Complete Robotic Automation Stack</h2>
          <p>Everything required to run mission-critical customer operations without hiring an army of manual agents.</p>
        </div>

        <div class="grid-3">
          <article class="card">
            <div class="card-icon emerald">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="11" width="18" height="10" rx="2"></rect><circle cx="12" cy="5" r="2"></circle><path d="M12 7v4"></path></svg>
            </div>
            <h3>WhatsApp AI Chatbot (Autonomous AI Sales Bot)</h3>
            <p>Understands customer preferences, recommends the right inventory items, answers size &amp; warranty queries, and secures pre-orders.</p>
            <div class="card-tags">
              <span>Intent Recognition</span>
              <span>Catalog Sync</span>
              <span>Conversion Optimization</span>
            </div>
          </article>

          <article class="card">
            <div class="card-icon violet">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
            </div>
            <h3>Omnichannel CRM 360</h3>
            <p>Maintains unified identity, order history, tags, notes, and activity timeline across WhatsApp, Instagram, Messenger, and Web.</p>
            <div class="card-tags">
              <span>Customer Timeline</span>
              <span>Lead Scoring</span>
              <span>Cross-Channel Memory</span>
            </div>
          </article>

          <article class="card">
            <div class="card-icon cyan">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"></circle><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"></path><path d="M12 18V6"></path></svg>
            </div>
            <h3>In-Chat Payments &amp; PDF Invoices</h3>
            <p>Generate secure Razorpay, UPI, and credit card links directly in conversation threads. Automatically email and WhatsApp PDF invoices.</p>
            <div class="card-tags">
              <span>Razorpay Integration</span>
              <span>UPI Deep Links</span>
              <span>Auto PDF Invoices</span>
            </div>
          </article>

          <article class="card">
            <div class="card-icon amber">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
            </div>
            <h3>Visual Workflow Builder</h3>
            <p>Create visual flowcharts connecting inbound triggers, conditional filters, Meta Agent logic, and automated SMS or staff alerts.</p>
            <div class="card-tags">
              <span>No-Code Triggers</span>
              <span>Branching Rules</span>
              <span>Event Actions</span>
            </div>
          </article>

          <article class="card">
            <div class="card-icon rose">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 17H2a3 3 0 0 0 3-3V9a7 7 0 0 1 14 0v5a3 3 0 0 0 3 3zm-8.27 4a2 2 0 0 1-3.46 0"></path></svg>
            </div>
            <h3>WhatsApp Bulk Messaging &amp; Broadcast Campaigns</h3>
            <p>Send personalized WhatsApp template notifications to opted-in audiences for festive launches, shipping alerts, and flash sales.</p>
            <div class="card-tags">
              <span>Template Verification</span>
              <span>Opt-in Audiences</span>
              <span>Real-Time Analytics</span>
            </div>
          </article>

          <article class="card">
            <div class="card-icon emerald">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><rect x="5" y="3" width="14" height="18" rx="2"></rect><path d="M9 8h6M9 12h6M9 16h4"></path></svg>
            </div>
            <h3>WhatsApp Flows</h3>
            <p>Collect structured customer enquiries, appointment or property visit requests, registrations and feedback using interactive forms inside WhatsApp. Your team can review and confirm requests.</p>
            <div class="card-tags">
              <span>Native WhatsApp Forms</span>
              <span>Lead Capture</span>
              <span>Appointment Requests</span>
            </div>
            <a href="<?= site_url('channels') ?>">Explore WhatsApp Flows →</a>
          </article>

          <article class="card">
            <div class="card-icon dark">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>
            </div>
            <h3>Real-Time Analytics &amp; Control</h3>
            <p>Measure bot resolution percentage, average response time, sales conversion per channel, and human agent responsiveness.</p>
            <div class="card-tags">
              <span>CSAT Analytics</span>
              <span>Agent Performance</span>
              <span>Audit Logging</span>
            </div>
          </article>
        </div>
      </div>
    </section>

    <!-- ============================================================
         COMPARISON TABLE (Traditional Chat vs Talk AI Pilot)
    ============================================================ -->
    <section class="comparison-section" id="comparison">
      <div class="wrap">
        <div class="section-head">
          <span class="kicker">Why We Win</span>
          <h2>Traditional Support vs. Robotic AI Auto-Reply</h2>
          <p>See why forward-thinking companies are replacing manual chat operators and dumb button bots with Talk AI Pilot.</p>
        </div>

        <div class="comparison-box">
          <table class="comp-table">
            <thead>
              <tr>
                <th>Capability / Feature</th>
                <th>Manual Chat Operators</th>
                <th>Basic Keyword Chatbots</th>
                <th class="winner-col">Talk AI Pilot Robotic AI</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td class="comp-feature">Response Speed (Latency)</td>
                <td><span class="comp-bad">Depends on staffing</span></td>
                <td><span class="comp-bad">Depends on bot setup</span></td>
                <td class="winner-col"><span class="comp-good">✓ AI-assisted replies; speed varies</span></td>
              </tr>
              <tr>
                <td class="comp-feature">Operating Availability</td>
                <td><span class="comp-bad">Depends on staff hours</span></td>
                <td><span class="comp-good">✓ 24/7 basic</span></td>
                <td class="winner-col"><span class="comp-good">✓ Automated replies when enabled</span></td>
              </tr>
              <tr>
                <td class="comp-feature">Multi-Channel Synchronization</td>
                <td><span class="comp-bad">✗ Disconnected inboxes</span></td>
                <td><span class="comp-bad">✗ Single channel only</span></td>
                <td class="winner-col"><span class="comp-good">✓ WhatsApp; discuss other channels</span></td>
              </tr>
              <tr>
                <td class="comp-feature">In-Chat Product Catalog &amp; Stock</td>
                <td><span class="comp-bad">✗ Manual link copying</span></td>
                <td><span class="comp-bad">✗ Static text only</span></td>
                <td class="winner-col"><span class="comp-good">✓ Live Real-Time Catalog Cards</span></td>
              </tr>
              <tr>
                <td class="comp-feature">Payment Links &amp; PDF Invoices</td>
                <td><span class="comp-bad">✗ Manual payment requests</span></td>
                <td><span class="comp-bad">✗ Redirects to external web</span></td>
                <td class="winner-col"><span class="comp-good">✓ Instant UPI, Card &amp; PDF Invoices</span></td>
              </tr>
              <tr>
                <td class="comp-feature">Language Understanding</td>
                <td><span class="comp-bad">✗ Dependent on staff</span></td>
                <td><span class="comp-bad">✗ Rigid exact keywords</span></td>
                <td class="winner-col"><span class="comp-good">✓ Tamil, Tanglish &amp; English</span></td>
              </tr>
              <tr>
                <td class="comp-feature">Human Handoff Workflow</td>
                <td><span class="comp-good">✓ Native human</span></td>
                <td><span class="comp-bad">✗ Broken or non-existent</span></td>
                <td class="winner-col"><span class="comp-good">✓ Staff handoff</span></td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </section>

    <!-- ============================================================
         LIVE METRICS & TRUST BAND
    ============================================================ -->
    <section class="stats-band">
      <div class="wrap">
        <div class="stats-grid">
          <div class="stat-card">
            <strong>AI</strong>
            <span>Customer Enquiry Replies</span>
          </div>
          <div class="stat-card">
            <strong>Flows</strong>
            <span>Interactive Enquiry Forms</span>
          </div>
          <div class="stat-card">
            <strong>Opt-in</strong>
            <span>Relevant Bulk Campaigns</span>
          </div>
          <div class="stat-card">
            <strong>Handoff</strong>
            <span>Staff Follow-up for Complex Requests</span>
          </div>
        </div>
      </div>
    </section>

    <!-- ============================================================
         CUSTOMER TESTIMONIALS (Social Proof)
    ============================================================ -->
    <section class="testimonials-section">
      <div class="wrap">
        <div class="section-head">
          <span class="kicker">Customer Success</span>
          <h2>Trusted by Fast-Growing E-Commerce &amp; Service Brands</h2>
          <p>Read how business leaders replaced delayed customer responses with autonomous robotic AI conversion.</p>
        </div>

        <div class="testi-grid">
          <article class="testi-card">
            <div>
              <div class="testi-stars">★★★★★</div>
              <blockquote class="testi-quote">
                "Our WhatsApp sales exploded by 320% in 45 days. The AI robot answers bridal saree inquiries at 2 AM, shows available silk variants, and collects payment with UPI links while our sales team sleeps."
              </blockquote>
            </div>
            <div class="testi-author">
              <span class="testi-avatar" aria-hidden="true">MS</span>
              <div>
                <div class="testi-name">Meera Sundaram</div>
                <div class="testi-title">Founder, Sundaram Silk Handlooms</div>
              </div>
            </div>
          </article>

          <article class="testi-card">
            <div>
              <div class="testi-stars">★★★★★</div>
              <blockquote class="testi-quote">
                "We get thousands of Instagram reel comments asking 'Price please'. Talk AI Pilot automatically DMs each commenter in 0.5s with a personalized discount link. It turned social noise into ₹18 Lakhs in revenue."
              </blockquote>
            </div>
            <div class="testi-author">
              <span class="testi-avatar" aria-hidden="true">RK</span>
              <div>
                <div class="testi-name">Rajiv Kapoor</div>
                <div class="testi-title">Growth Director, UrbanFootwear D2C</div>
              </div>
            </div>
          </article>

          <article class="testi-card">
            <div>
              <div class="testi-stars">★★★★★</div>
              <blockquote class="testi-quote">
                "The human handoff is seamless. The AI resolves 85% of order status and warranty questions instantly, and when a VIP customer asks for a personal consultation, our staff steps in with full context."
              </blockquote>
            </div>
            <div class="testi-author">
              <span class="testi-avatar" aria-hidden="true">PV</span>
              <div>
                <div class="testi-name">Priya Verma</div>
                <div class="testi-title">Head of Customer Experience, CareDental</div>
              </div>
            </div>
          </article>
        </div>
      </div>
    </section>

    <!-- ============================================================
         TRANSPARENT PRICING
    ============================================================ -->
    <section class="pricing" id="pricing">
      <div class="wrap">
        <div class="section-head">
          <span class="kicker">Transparent Pricing</span>
          <h2>Plans for Every Growth Stage</h2>
          <p>No hidden fees. Scale your multi-channel conversational automation with predictable, ROI-positive plans.</p>
        </div>

        <div class="price-grid">
          <!-- Starter Plan -->
          <article class="price-card">
            <div>
              <h3>Starter</h3>
              <p class="desc">Ideal for small brands launching their first automated channel.</p>
              <div class="amount">₹999<small>/month</small></div>
              <ul>
                <li>1 Business Channel (WhatsApp or Web)</li>
                <li>Shared Team Inbox (2 Agents)</li>
                <li>Robotic AI Auto-Replies (2,000 chats/mo)</li>
                <li>Product Catalog Integration</li>
                <li>Razorpay UPI Payment Links</li>
                <li>Standard Email Support</li>
              </ul>
            </div>
            <a class="btn btn-primary" href="<?= site_url('contact') ?>">Get Started</a>
          </article>

          <!-- Growth Plan (Popular) -->
          <article class="price-card popular">
            <span class="price-badge">Most Popular</span>
            <div>
              <h3>Growth</h3>
              <p class="desc">For scaling businesses managing leads across social &amp; WhatsApp.</p>
              <div class="amount">₹2,999<small>/month</small></div>
              <ul>
                <li>3 Business Channels (WhatsApp, IG, Web)</li>
                <li>Shared Team Inbox (5 Agents)</li>
                <li>Robotic AI Auto-Replies (10,000 chats/mo)</li>
                <li>Advanced Visual Flow Builder</li>
                <li>In-Chat Payments &amp; Auto PDF Invoicing</li>
                <li>WhatsApp Template Broadcast Campaigns</li>
                <li>CRM 360 &amp; Conversion Analytics</li>
                <li>Priority WhatsApp Support</li>
              </ul>
            </div>
            <a class="btn btn-primary" href="<?= site_url('contact') ?>">Launch Growth Plan</a>
          </article>

          <!-- Business Plan -->
          <article class="price-card">
            <div>
              <h3>Business</h3>
              <p class="desc">For multi-team operations with high-volume omnichannel workflows.</p>
              <div class="amount">₹5,999<small>/month</small></div>
              <ul>
                <li>All 6+ Supported Channels (WhatsApp, IG, FB, YT, App)</li>
                <li>Unlimited Team Agents with Roles &amp; Permissions</li>
                <li>Unlimited Robotic AI Auto-Replies</li>
                <li>Meta Business Agent Connectors</li>
                <li>Multi-Vendor Isolation (SaaS Mode)</li>
                <li>Dedicated Account Manager</li>
                <li>Custom ERP / Shopify / Custom Webhook Sync</li>
                <li>99.99% Enterprise SLA</li>
              </ul>
            </div>
            <a class="btn btn-dark" href="<?= site_url('contact') ?>">Talk to Sales</a>
          </article>
        </div>
      </div>
    </section>

    <!-- ============================================================
         SEO FAQ ACCORDION (Rich Q&A for Search & Users)
    ============================================================ -->
    <section id="faq">
      <div class="wrap">
        <div class="section-head">
          <span class="kicker">Frequently Asked Questions</span>
          <h2>Everything You Need to Know</h2>
          <p>Clear, direct answers about WhatsApp Cloud API, AI auto-reply logic, security, and onboarding.</p>
        </div>

        <div class="faq-wrap">
          <details open>
            <summary>How does the Robotic AI Auto-Reply work across multiple channels?</summary>
            <p>
              Talk AI Pilot connects to official webhooks from WhatsApp Cloud API, Instagram Graph API, Facebook Messenger, YouTube, and your website. When a customer reaches out on any channel, the incoming message is analyzed by our Robotic AI engine in under 50ms. The AI matches customer intent with your synced product database, FAQs, and shipping rules to deliver a natural, accurate response in less than 0.4 seconds.
            </p>
          </details>

          <details>
            <summary>Is this an official Meta WhatsApp Cloud API solution?</summary>
            <p>
              Yes, 100%. Talk AI Pilot operates exclusively via official Meta WhatsApp Business Cloud API architecture. Unlike dangerous QR-code scrapers that risk sudden phone number bans, our official API integration provides rock-solid uptime, official green-badge verification eligibility, high message delivery rates, and enterprise data security.
            </p>
          </details>

          <details>
            <summary>Can the AI robot show our products and collect payments?</summary>
            <p>
              Absolutely. Our system integrates directly with your product inventory. When a customer asks for a product (e.g., "Do you have crimson silk sarees?"), the robot presents rich product cards with photos, descriptions, and variant prices. The customer can click to generate an instant Razorpay/UPI payment link, and upon payment confirmation, the bot immediately attaches a downloadable branded PDF invoice right in the chat.
            </p>
          </details>

          <details>
            <summary>What happens if a customer asks a complex question that requires a human?</summary>
            <p>
              Human control is always at the center of Talk AI Pilot. When the robotic agent encounters a sensitive, complex, or escalated issue — or when the customer types "human agent" — it automatically locks the AI auto-responder, tags the conversation as "Needs Human Intervention", and notifies your staff in the unified inbox. Your team steps into the conversation with the full context already visible.
            </p>
          </details>

          <details>
            <summary>How long does it take to connect our channels and go live?</summary>
            <p>
              Most businesses go live within 15 to 30 minutes! Connecting WhatsApp Cloud API requires just an active phone number and a Meta Business account. Connecting Instagram, Facebook, and your Website Chat takes just a few clicks. Our onboarding team is also available to help map your first workflow for free.
            </p>
          </details>
        </div>
      </div>
    </section>

    <section id="whatsapp-guides">
      <div class="wrap">
        <div class="section-head">
          <span class="kicker">Practical guides for Indian businesses</span>
          <h2>Learn how to sell on WhatsApp</h2>
          <p>Explore how to get started with a WhatsApp chatbot, take orders, and answer customers in their own language.</p>
        </div>
        <div class="faq-wrap">
          <ul>
            <li><a href="<?= site_url('blog/whatsapp-business-app-vs-api-india') ?>">WhatsApp Business App vs WhatsApp Business API</a></li>
            <li><a href="<?= site_url('blog/whatsapp-chatbot-for-small-business-india') ?>">WhatsApp chatbot setup for small businesses in India</a></li>
            <li><a href="<?= site_url('blog/whatsapp-orders-and-upi-payments') ?>">How to take orders and UPI payments on WhatsApp</a></li>
            <li><a href="<?= site_url('blog/tamil-whatsapp-chatbot') ?>">Tamil and Tanglish WhatsApp chatbot guide</a></li>
          </ul>
          <p><a href="<?= site_url('blog') ?>">Explore all WhatsApp chatbot guides</a></p>
        </div>
      </div>
    </section>

    <!-- ============================================================
         FINAL CALL TO ACTION BANNER
    ============================================================ -->
    <section class="cta-section">
      <div class="wrap">
        <div class="cta-box">
          <div>
            <h2>Ready to Put Your Multi-Channel Sales on Autopilot?</h2>
            <p>
              Join hundreds of businesses converting chats into revenue 24/7. Connect WhatsApp, Instagram, Facebook &amp; your site today with zero coding required.
            </p>
          </div>
          <div class="cta-actions">
            <a class="btn btn-white btn-lg" href="<?= site_url('contact') ?>">
              <span>Start Free 14-Day Trial →</span>
            </a>
            <a class="btn btn-outline-white" href="<?= site_url('contact') ?>">
              <span>Schedule Architecture Demo</span>
            </a>
          </div>
        </div>
      </div>
    </section>
  </main>

  <!-- ============================================================
       FUTURISTIC SEO FOOTER
  ============================================================ -->
  <footer>
    <div class="wrap">
      <div class="footer-grid">
        <!-- Brand Summary -->
        <div class="footer-brand">
          <a class="brand" href="<?= base_url() ?>" aria-label="Talk AI Pilot Home">
            <img class="brand-logo-img" src="<?= base_url('assets/images/logo/logo-white.svg') ?>" alt="Talk AI Pilot logo" width="210" height="42" loading="lazy">
          </a>
          <p>
            Autonomous Robotic AI Auto-Reply &amp; Omnichannel Customer Engagement Platform. Official Meta WhatsApp Cloud API partner architecture for modern commerce.
          </p>
          <div class="footer-status-pill">
            <span class="pulse-dot"></span>
            All AI Systems Operational · 99.99% Uptime
          </div>
        </div>

        <!-- Column 1: Connected Channels -->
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

        <!-- Column 2: Platform Features -->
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

        <!-- Column 3: Solutions -->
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

        <!-- Column 4: Company & Legal -->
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

      <!-- Demo Enquiry Bar -->
      <div class="footer-newsletter">
        <div class="footer-nl-copy">
          <strong>Want to see WhatsApp automation for your business?</strong>
          <small>Tell us what you sell and how customers place orders. Request a product demo.</small>
        </div>
        <div class="footer-nl-form">
          <a class="btn btn-primary btn-sm" href="<?= site_url('contact') ?>#contact-form">Request a demo</a>
        </div>
      </div>

      <!-- Trust Badges & Compliance Row -->
      <div class="footer-compliance-row">
        <div class="compliance-badges">
          <span class="comp-badge">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.477 2 2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.879V14.89h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.989C18.343 21.129 22 16.99 22 12c0-5.523-4.477-10-10-10z"/></svg>
            Official Meta Cloud API
          </span>
          <span class="comp-badge">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
            256-Bit SSL Encrypted
          </span>
          <span class="comp-badge">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
            ISO 27001 Aligned
          </span>
          <span class="comp-badge">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 14 14"></polyline></svg>
            24/7 Monitored Cloud
          </span>
        </div>

        <div>
          Designed for high-growth businesses across India, Southeast Asia &amp; Global.
        </div>
      </div>

      <!-- Copyright Row -->
      <div class="copyright">
        <span>© <?= date('Y') ?> Talk AI Pilot Technologies. All rights reserved.</span>
        <span>Robotic AI Omnichannel Auto-Reply Engine v4.2.0</span>
      </div>
    </div>
  </footer>

  <!-- Cookie Consent Notice -->
  <div class="cookie" id="cookieBar" role="dialog" aria-label="Cookie consent banner">
    <span>We use cookies to optimize multi-channel performance and security. Read our <a href="<?= site_url('privacy') ?>" style="color:#34d399;text-decoration:underline">Privacy Policy</a>.</span>
    <button class="btn btn-primary" type="button" onclick="document.getElementById('cookieBar').classList.add('hidden');try{localStorage.setItem('tap_cookie','1')}catch(e){}">Accept &amp; Continue</button>
  </div>

  <?php $this->load->view('website/partials/whatsapp_float'); ?>

  <!-- Floating Quick AI Launcher -->
  <div class="bot-floating-trigger" onclick="location.href='#simulator'">
    <span class="pulse-dot"></span>
    <span class="bot-floating-icon">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="11" width="18" height="10" rx="2"></rect><circle cx="12" cy="5" r="2"></circle><path d="M12 7v4"></path></svg>
    </span>
    <span>Test AI Auto-Reply</span>
  </div>

  <!-- JavaScript: Hero Channel Tabs & Interactive Live Simulator -->
  <script>
  // Hide Cookie Bar if accepted
  try {
    if (localStorage.getItem('tap_cookie')) {
      document.getElementById('cookieBar').classList.add('hidden');
    }
  } catch(e) {}

  // Sticky Navbar shadow on scroll
  window.addEventListener('scroll', function() {
    var nav = document.getElementById('mainNav');
    if (nav) {
      if (window.scrollY > 20) {
        nav.classList.add('scrolled');
      } else {
        nav.classList.remove('scrolled');
      }
    }
  });

  // Hero Channel Switcher Data
  var channelData = {
    wa: {
      username: "Aarohi Patel",
      channelTag: "Verified WhatsApp Customer · Mumbai",
      avatar: "https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=120&q=80",
      latency: "Bot Replied in 0.32s",
      inbound: "Do you have crimson bridal silk saree available for this weekend?",
      reply: "Yes, Aarohi! We have <strong>Pure Kanchipuram Crimson Bridal Silk (6 Yards)</strong> with gold zari border in stock for express 2-day delivery.",
      cardTitle: "Crimson Gold Bridal Kanchipuram",
      cardPrice: "₹14,999",
      cardThumb: "https://images.unsplash.com/photo-1610030469983-98e550d6193c?auto=format&fit=crop&w=240&q=80",
      btnPrimary: "⚡ Instant Pay (UPI/Card)",
      btnSecondary: "View 360° Video"
    },
    ig: {
      username: "@style_diva_sarah",
      channelTag: "Instagram Direct Message · Reel Response",
      avatar: "https://images.unsplash.com/photo-1494790108377-be9c29b29330?auto=format&fit=crop&w=120&q=80",
      latency: "Bot Replied in 0.28s",
      inbound: "Loved your latest reel! What is the price and how to order?",
      reply: "Hey Sarah! ✨ Thanks for loving our collection! The embroidered jacket from our viral reel is available in Sizes S–XXL with a special 15% VIP discount code today.",
      cardTitle: "Midnight Embroidered Artisan Jacket",
      cardPrice: "₹4,299",
      cardThumb: "https://images.unsplash.com/photo-1551028719-00167b16eac5?auto=format&fit=crop&w=240&q=80",
      btnPrimary: "🛍️ Apply 15% & Order",
      btnSecondary: "Size Guide"
    },
    fb: {
      username: "Vikram Malhotra",
      channelTag: "Facebook Messenger · Page Inquiry",
      avatar: "https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=120&q=80",
      latency: "Bot Replied in 0.39s",
      inbound: "Do you provide corporate tax advisory? Can I book a discovery call for Saturday?",
      reply: "Hello Vikram! Yes, Apex Advisory provides comprehensive tax and corporate advisory services. We have two discovery call slots available this Saturday.",
      cardTitle: "30-Min Discovery Strategy Session",
      cardPrice: "Free Consultation",
      cardThumb: "https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?auto=format&fit=crop&w=240&q=80",
      btnPrimary: "📅 Confirm 11:30 AM Call",
      btnSecondary: "View Services"
    },
    yt: {
      username: "TechReviewsWithKaran",
      channelTag: "YouTube Video Comment · Ingested to Lead",
      avatar: "https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=120&q=80",
      latency: "Bot Replied in 0.45s",
      inbound: "Great review! Where can I buy this exact smart home hub with warranty?",
      reply: "Hey Karan! You can get the official Hub with 2-Year Replacement Warranty and next-day delivery right here with our exclusive viewer coupon.",
      cardTitle: "SmartHub Pro 4.0 (Matter & Zigbee)",
      cardPrice: "₹7,999",
      cardThumb: "https://images.unsplash.com/photo-1558002038-1055907df827?auto=format&fit=crop&w=240&q=80",
      btnPrimary: "⚡ Buy with 10% Off",
      btnSecondary: "View Specs"
    },
    web: {
      username: "Guest Visitor #8291",
      channelTag: "Website Live AI Chat Widget · Bangalore",
      avatar: "https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&w=120&q=80",
      latency: "Bot Replied in 0.22s",
      inbound: "Can you help me choose the right CRM plan for a 10-person marketing agency?",
      reply: "Welcome! For a 10-person agency managing client campaigns, our <strong>Growth Plan (₹2,999/mo)</strong> includes unlimited WhatsApp lead routing, automated follow-ups, and team inbox collaboration.",
      cardTitle: "Talk AI Pilot Growth Tier · Agency Stack",
      cardPrice: "₹2,999/mo",
      cardThumb: "https://images.unsplash.com/photo-1460925895917-afdab827c52f?auto=format&fit=crop&w=240&q=80",
      btnPrimary: "Start Free 14-Day Trial",
      btnSecondary: "Speak to Agent"
    }
  };

  // Wire up Hero Channel Tabs
  var channelTabs = document.querySelectorAll('#heroChannelTabs .channel-tab');
  channelTabs.forEach(function(tab) {
    tab.addEventListener('click', function() {
      channelTabs.forEach(function(t) { t.classList.remove('active'); });
      tab.classList.add('active');

      var ch = tab.getAttribute('data-channel');
      var data = channelData[ch] || channelData.wa;

      document.getElementById('heroSimUsername').textContent = data.username;
      document.getElementById('heroSimChannelTag').textContent = data.channelTag;
      document.getElementById('heroSimAvatar').src = data.avatar;
      document.getElementById('heroSimLatency').innerHTML = '<span class="pulse-dot" style="width:6px;height:6px"></span> ' + data.latency;
      document.getElementById('heroBubbleIn').textContent = data.inbound;

      var outHtml = '<div class="bot-label">' +
        '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="11" width="18" height="10" rx="2"></rect><circle cx="12" cy="5" r="2"></circle><path d="M12 7v4"></path></svg>' +
        ' Robotic AI Auto-Reply' +
        '</div>' +
        data.reply +
        '<div class="sim-rich-card">' +
        '<img class="sim-rich-thumb" src="' + data.cardThumb + '" alt="' + data.cardTitle + '" width="54" height="54">' +
        '<div class="sim-rich-info">' +
        '<div class="sim-rich-title">' + data.cardTitle + '</div>' +
        '<div class="sim-rich-price">' + data.cardPrice + '</div>' +
        '<div class="sim-rich-action">' +
        '<button class="sim-btn" type="button">' + data.btnPrimary + '</button>' +
        '<button class="sim-btn secondary" type="button">' + data.btnSecondary + '</button>' +
        '</div></div></div>';

      document.getElementById('heroBubbleOut').innerHTML = outHtml;
    });
  });

  // Interactive Live Simulator Scenarios
  var simScenarios = {
    product: {
      user: "Do you have maroon Kanchipuram silk for this weekend?",
      botText: "Yes! We have <strong>Maroon &amp; Gold Zari Kanchipuram Silk</strong> (6 Yards) in stock. Available for priority dispatch today!",
      cardTitle: "Bridal Kanchipuram Silk Saree",
      cardPrice: "₹12,499 (Free Delivery + PDF Invoice)",
      img: "https://images.unsplash.com/photo-1610030469983-98e550d6193c?auto=format&fit=crop&w=120&q=80",
      btn1: "⚡ Pay with UPI Link",
      btn2: "Request Swatch Video",
      latency: "0.34s"
    },
    order: {
      user: "Where is my order #TK-8492? Has it been dispatched?",
      botText: "Order <strong>#TK-8492</strong> was dispatched via BlueDart Express yesterday at 4:15 PM! It is currently out for delivery in South Mumbai.",
      cardTitle: "BlueDart Waybill #BD-90281920",
      cardPrice: "Status: Out For Delivery (Expected by 5:00 PM Today)",
      img: "https://images.unsplash.com/photo-1586528116311-ad8dd3c8310d?auto=format&fit=crop&w=120&q=80",
      btn1: "📍 Live GPS Tracking",
      btn2: "Update Delivery Address",
      latency: "0.29s"
    },
    payment: {
      user: "Can I pay via GPay or PhonePe directly in chat?",
      botText: "Yes, absolutely! Here is your secure instant Razorpay UPI payment link for <strong>Invoice #SA-1842 (₹4,999)</strong>. GPay, PhonePe, Paytm and Cards supported.",
      cardTitle: "Secure UPI Checkout · Invoice #SA-1842",
      cardPrice: "Amount: ₹4,999 · Auto PDF Receipt on WhatsApp",
      img: "https://images.unsplash.com/photo-1559526324-4b87b5e36e44?auto=format&fit=crop&w=120&q=80",
      btn1: "💳 Open GPay / PhonePe App",
      btn2: "Download Quotation PDF",
      latency: "0.31s"
    },
    handoff: {
      user: "I need to speak with a human support manager please.",
      botText: "Certainly! I have paused the AI auto-responder and notified our senior support manager <strong>Ananya Sen</strong>. She has taken over this thread with your full conversation history.",
      cardTitle: "Human Support Specialist Assigned",
      cardPrice: "Ananya Sen is online · Expected response: < 2 mins",
      img: "https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?auto=format&fit=crop&w=120&q=80",
      btn1: "💬 Continue with Human",
      btn2: "Request Phone Call",
      latency: "0.19s"
    }
  };

  function runSimScenario(key) {
    var chips = document.querySelectorAll('.prompt-chip');
    chips.forEach(function(c) { c.classList.remove('active'); });
    if (event && event.currentTarget) {
      event.currentTarget.classList.add('active');
    }

    var sc = simScenarios[key];
    if (!sc) return;

    var container = document.getElementById('interactiveMsgContainer');
    container.innerHTML = '<div class="int-bubble user">' + sc.user + '</div>' +
      '<div class="typing-indicator"><span></span><span></span><span></span></div>';

    document.getElementById('simLiveLatency').textContent = 'Analyzing...';

    setTimeout(function() {
      document.getElementById('simLiveLatency').textContent = sc.latency;
      var botHtml = '<div class="int-bubble user">' + sc.user + '</div>' +
        '<div class="int-bubble bot">' +
        '<div class="bot-tag">' +
        '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="11" width="18" height="10" rx="2"></rect><circle cx="12" cy="5" r="2"></circle><path d="M12 7v4"></path></svg>' +
        ' Talk AI Pilot · Robotic Auto-Reply' +
        '</div>' +
        '<div>' + sc.botText + '</div>' +
        '<div class="int-card">' +
        '<div style="display:flex;gap:12px;align-items:center">' +
        '<img src="' + sc.img + '" style="width:50px;height:50px;border-radius:8px;object-fit:cover" alt="' + sc.cardTitle + '" width="50" height="50" loading="lazy">' +
        '<div>' +
        '<div style="font-weight:800;font-size:13px;color:#fff">' + sc.cardTitle + '</div>' +
        '<div style="color:#34d399;font-weight:800;font-size:13px">' + sc.cardPrice + '</div>' +
        '</div></div>' +
        '<div style="margin-top:10px;display:flex;gap:8px">' +
        '<button class="sim-btn" type="button">' + sc.btn1 + '</button>' +
        '<button class="sim-btn secondary" type="button">' + sc.btn2 + '</button>' +
        '</div></div></div>';
      container.innerHTML = botHtml;
    }, 450);
  }
  </script>

  <script>
  (function () {
    var root = document.getElementById('leadModal');
    var dialog = root ? root.querySelector('.lead-modal-dialog') : null;
    var form = document.getElementById('leadCaptureForm');
    if (!root || !dialog || !form) return;

    var storageKey = 'tap_lead_popup';
    var lastFocus = null;
    var closeTimer = null;
    var sending = false;

    function seen() {
      try {
        if (sessionStorage.getItem(storageKey) === '1') return true;
      } catch (e) {}
      return /(?:^|; )tap_lead_popup=1(?:;|$)/.test(document.cookie);
    }

    function remember() {
      try { sessionStorage.setItem(storageKey, '1'); } catch (e) {}
      var secure = location.protocol === 'https:' ? '; Secure' : '';
      document.cookie = 'tap_lead_popup=1; Path=/; SameSite=Lax' + secure;
    }

    function setBackgroundHidden(hide) {
      var nodes = document.body.children;
      for (var i = 0; i < nodes.length; i++) {
        var el = nodes[i];
        if (el === root) continue;
        if (hide) {
          el.setAttribute('inert', '');
          el.setAttribute('aria-hidden', 'true');
        } else {
          el.removeAttribute('inert');
          el.removeAttribute('aria-hidden');
        }
      }
    }

    function focusables() {
      return Array.prototype.slice.call(dialog.querySelectorAll(
        'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled])'
      )).filter(function (el) {
        return el.getAttribute('aria-hidden') !== 'true' && (el.offsetWidth > 0 || el.offsetHeight > 0 || el === document.activeElement);
      });
    }

    function onKey(e) {
      if (root.hidden) return;
      if (e.key === 'Escape') {
        e.preventDefault();
        close();
        return;
      }
      if (e.key !== 'Tab') return;
      var items = focusables();
      if (!items.length) {
        e.preventDefault();
        dialog.focus();
        return;
      }
      var first = items[0];
      var last = items[items.length - 1];
      var active = document.activeElement;
      if (!dialog.contains(active)) {
        e.preventDefault();
        (e.shiftKey ? last : first).focus();
        return;
      }
      if (e.shiftKey && (active === first || active === dialog)) {
        e.preventDefault();
        last.focus();
      } else if (!e.shiftKey && active === last) {
        e.preventDefault();
        first.focus();
      }
    }

    function open() {
      if (seen() || !root.hidden) return;
      lastFocus = document.activeElement;
      root.hidden = false;
      document.documentElement.classList.add('lead-modal-open');
      dialog.focus();
      setBackgroundHidden(true);
      document.addEventListener('keydown', onKey);
    }

    function close() {
      if (root.hidden) return;
      remember();
      if (closeTimer) {
        clearTimeout(closeTimer);
        closeTimer = null;
      }
      root.hidden = true;
      document.documentElement.classList.remove('lead-modal-open');
      setBackgroundHidden(false);
      document.removeEventListener('keydown', onKey);
      if (lastFocus && typeof lastFocus.focus === 'function') {
        try { lastFocus.focus(); } catch (err) {}
      }
    }

    root.addEventListener('click', function (e) {
      if (e.target && e.target.closest && e.target.closest('[data-lead-close]')) close();
    });

    function showMsg(ok, text) {
      var box = document.getElementById('leadFormMsg');
      if (!box) return;
      box.hidden = false;
      box.className = 'lead-modal-msg ' + (ok ? 'is-ok' : 'is-err');
      box.textContent = text || '';
      try { box.focus(); } catch (err) {}
    }

    function cleanName(value) {
      return String(value || '').replace(/\s+/g, ' ').trim();
    }

    function validName(value) {
      if (value.length < 2 || value.length > 150) return false;
      try {
        return /^[\p{L}\p{M}][\p{L}\p{M}\s.'’-]{1,149}$/u.test(value);
      } catch (err) {
        return /^[A-Za-z][A-Za-z\s.'-]{1,149}$/.test(value);
      }
    }

    function validPhone(value) {
      var raw = String(value || '').trim();
      if (!raw || raw.length > 24) return false;
      if (!/^[0-9\s().+-]+$/.test(raw)) return false;
      if ((raw.match(/\+/g) || []).length > 1) return false;
      var plus = raw.indexOf('+');
      if (plus > 0 && /\d/.test(raw.slice(0, plus))) return false;
      var digits = raw.replace(/\D/g, '');
      return digits.length >= 8 && digits.length <= 15 && !/^0+$/.test(digits);
    }

    function markInvalid(input, invalid) {
      if (!input) return;
      if (invalid) input.setAttribute('aria-invalid', 'true');
      else input.removeAttribute('aria-invalid');
    }

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (sending || root.hidden) return;

      var nameInput = document.getElementById('leadName');
      var phoneInput = document.getElementById('leadPhone');
      var name = cleanName(nameInput.value);
      var phone = phoneInput.value;
      nameInput.value = name;
      markInvalid(nameInput, false);
      markInvalid(phoneInput, false);

      if (!validName(name)) {
        markInvalid(nameInput, true);
        showMsg(false, 'Please enter your name (letters only, at least 2 characters).');
        nameInput.focus();
        return;
      }
      if (!validPhone(phone)) {
        markInvalid(phoneInput, true);
        showMsg(false, 'Please enter a valid phone or WhatsApp number. Digits only, with an optional +country code.');
        phoneInput.focus();
        return;
      }

      var button = form.querySelector('button[type="submit"]');
      var label = button ? button.querySelector('span') : null;
      var prev = label ? label.textContent : '';
      sending = true;
      if (button) button.disabled = true;
      if (label) label.textContent = 'Sending…';

      fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        credentials: 'same-origin',
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'Accept': 'application/json'
        }
      }).then(function (response) {
        return response.text().then(function (text) {
          try { return JSON.parse(text); }
          catch (err) {
            return {
              success: false,
              message: response.status === 403
                ? 'This page expired. Refresh it and try again.'
                : 'Something went wrong. Please try again.'
            };
          }
        });
      }).then(function (res) {
        var csrf = form.querySelector('input[name="csrf_token"]');
        if (csrf && res && res.csrf_hash) csrf.value = res.csrf_hash;
        if (res && res.success) {
          remember();
          showMsg(true, res.message || 'Thank you. We have your number and will WhatsApp you shortly.');
          if (nameInput) nameInput.disabled = true;
          if (phoneInput) phoneInput.disabled = true;
          if (label) label.textContent = 'Sent';
          closeTimer = window.setTimeout(close, 1800);
          return;
        }
        showMsg(false, (res && res.message) || 'Something went wrong. Please try again.');
      }).catch(function () {
        showMsg(false, 'Network error. Please try again.');
      }).then(function () {
        sending = false;
        if (button && root.hidden === false && !(nameInput && nameInput.disabled)) {
          button.disabled = false;
          if (label) label.textContent = prev;
        }
      });
    });

    if (!seen()) open();
  })();
  </script>
</body>
</html>
