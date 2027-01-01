<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Marketing_site extends CI_Controller {

    private function render(array $data): void {
        $this->load->view('website/marketing_page', $data);
    }

    public function platform(): void {
        $this->render([
            'active' => 'platform',
            'seo_key' => 'platform',
            'eyebrow' => 'Autonomous Robotic AI Platform',
            'title' => 'WhatsApp AI Chatbot Platform for Business Sales',
            'lead' => 'Start with WhatsApp Cloud API: AI-assisted customer replies, interactive WhatsApp Flows and opt-in bulk campaigns. Explore catalog search, payment links, invoices and staff handoff according to your setup; discuss other channel requirements during your demo.',
            'hero_img' => base_url('assets/images/website/platform_ai_core.jpg'),
            'hero_img_webp' => base_url('assets/seo/home-platform-ai-core.webp'),
            'hero_img_alt' => 'Talk AI Pilot Robotic AI Cybernetic Core OS & Inventory Matching Dashboard',
            'hero_img_width' => 1376,
            'hero_img_height' => 768,
            'sections' => [
                [
                    'Autonomous Multi-Channel AI Agent',
                    'Help businesses answer customer enquiries on WhatsApp; discuss Instagram, Messenger and Web integration needs in your demo. Response times depend on the configuration and service availability.',
                    ['AI-assisted replies when enabled', 'Tamil, Tanglish and English customer enquiries', 'Live product catalog and stock matching', 'Intent classification & smart lead qualification']
                ],
                [
                    'In-Chat Commerce & Instant Payments',
                    'Turn messaging threads into high-converting checkout experiences with zero website redirection.',
                    ['Interactive product cards with photos and variants', 'Razorpay, UPI (GPay/PhonePe) & card payment links', 'Automated branded PDF invoices on WhatsApp', 'Instant payment verification & order placement']
                ],
                [
                    'Visual Automation & Flow Builder',
                    'Design intuitive conversational logic with triggers, conditions, branching rules, and external webhooks.',
                    ['Drag-and-drop conversational triggers', 'Conditional logic (by cart value, user tag, or channel)', 'Meta Business Agent tool integration', 'Automated follow-up drip sequences & reminders']
                ],
                [
                    'Unified Team Inbox & Human Takeover',
                    'Give your agents complete context across all channels with instant 1-click human intervention.',
                    ['Unified inbox across WhatsApp, IG, FB & Web', '100% controlled human handoff with thread locking', 'Internal notes, team assignments (@mentions) & tags', 'Multi-branch isolation for enterprise teams']
                ],
                [
                    'Omnichannel CRM 360 & Identity Stitching',
                    'Consolidate customer identity, order history, tags, notes, and activity timeline across every platform.',
                    ['Cross-channel customer profile merging', 'Automated lead scoring & VIP tagging', 'Complete conversation & purchase history', 'Custom attributes, segments & export capabilities']
                ],
                [
                    'Real-Time Analytics & Conversion Control',
                    'Track response quality, AI resolution rate, revenue generated per channel, and team performance.',
                    ['Real-time resolution & CSAT metrics', 'Revenue & in-chat payment reports', 'Agent workload & response time tracking', 'Full audit logging & compliance reports']
                ],
            ],
            'steps_title' => 'How the Robotic Platform Architecture Operates',
            'steps' => [
                ['Ingest', 'Incoming messages arrive through the configured cloud webhook.'],
                ['Analyze', 'Robotic NLP engine classifies intent, parses language, and retrieves live inventory & FAQs.'],
                ['Execute', 'The configured agent responds, presents product information or shares payment links where enabled.'],
                ['Handoff', 'Leads sync with CRM 360, and complex moments gracefully transfer to staff with full context.'],
            ],
            'service_outcomes' => [
                ['AI-Assisted Replies', 'Handle common customer questions when your WhatsApp automation is enabled.'],
                ['Structured Customer Enquiries', 'Use conversational replies and Flows to collect details, then guide interested customers to the next step.'],
                ['Reduce Repetitive Work', 'Automate routine enquiries so your team can focus on complex questions and follow-up.'],
            ]
        ]);
    }

    // Preserve links to the short-lived standalone product pages after restoring the original design.
    public function whatsapp_products_redirect(): void {
        redirect(site_url('channels'), 'location', 301);
    }

    public function channels(): void {
        $this->render([
            'active' => 'channels',
            'seo_key' => 'channels',
            'eyebrow' => 'WhatsApp Business Cloud API',
            'title' => 'WhatsApp Business API, Bulk Messaging and WhatsApp Flows',
            'lead' => 'Talk AI Pilot supports AI-assisted customer replies, consent-based bulk WhatsApp campaigns and interactive WhatsApp Flows for enquiries and bookings. Start with the WhatsApp Business Platform, and discuss other channel requirements during your demo.',
            'hero_img' => base_url('assets/images/website/channels_ai_hub.jpg'),
            'hero_img_webp' => base_url('assets/seo/home-channels-ai-hub.webp'),
            'hero_img_alt' => 'Illustration of business messaging channel integration options',
            'hero_img_width' => 1376,
            'hero_img_height' => 768,
            'sections' => [
                [
                    'Official WhatsApp Business Cloud API',
                    'Connect through the official WhatsApp Cloud API. Account eligibility, verification and message delivery depend on Meta policies and your account status.',
                    ['Customer service replies within the 24-hour window', 'Approved message templates and customer consent for outbound messages', 'Discuss onboarding your existing business number', 'Human handoff for questions requiring staff attention']
                ],
                [
                    'WhatsApp Bulk Messaging for Business',
                    'Send relevant campaign messages to customers who have opted in. A boutique might announce a new collection, while a bakery can share a seasonal preorder offer.',
                    ['Use approved marketing templates where required', 'Separate promotional updates from order and service notifications', 'Respect opt-outs and remove customers who withdraw consent', 'Avoid purchased contact lists; delivery and account limits are subject to Meta policies']
                ],
                [
                    'WhatsApp Flows for Lead Capture and Bookings',
                    'Give customers a guided form inside WhatsApp instead of asking them to type every detail in chat. Discuss a Flow tailored to your enquiry or booking process.',
                    ['Product enquiry: item, size or quantity and contact preference', 'Appointment request: service and preferred date or time', 'Property enquiry: location, budget range and site-visit request', 'Confirm availability and collect only the information needed; an enquiry is not a confirmed booking']
                ],
                [
                    'AI-Assisted Customer Replies',
                    'Help your team answer repeated price, product and stock questions in Tamil, Tanglish or English. Escalate complex requests to a person.',
                    ['Product and availability enquiries', 'Business FAQs and delivery questions', 'Staff handoff for custom requests', 'Test the replies against your actual business information']
                ],
                [
                    'WhatsApp Orders and Payment Links',
                    'Help customers move from an enquiry to an order without repeating their selections. Verify the actual availability and amount before requesting payment.',
                    ['Confirm item, quantity and total', 'Share UPI payment links with the customer', 'Verify payment before dispatch', 'Keep staff involved when an order needs exceptions']
                ],
                [
                    'Other Messaging Channels and Integrations',
                    'If your enquiries also arrive through Instagram, Facebook, a website or another channel, bring that requirement to your demo. Availability depends on your account and the integration needed.',
                    ['Identify where your leads arrive today', 'Choose the first WhatsApp workflow to automate', 'Discuss required integrations and permissions', 'Agree on the setup before promising a launch date']
                ],
            ],
            'steps_title' => 'Plan Your WhatsApp Campaign and Flow',
            'steps' => [
                ['Choose a goal', 'Decide whether you want product enquiries, appointment requests, orders or a relevant customer campaign.'],
                ['Prepare your audience', 'Use consent-based contact lists, appropriate approved templates and a clear way to opt out.'],
                ['Design the Flow', 'Choose the smallest set of useful questions, then test the form and staff handoff using sample enquiries.'],
                ['Review the outcome', 'Check actual replies, successful form submissions and qualified enquiries before expanding the campaign.'],
            ],
            'service_outcomes' => [
                ['Relevant Campaigns', 'Reach customers who asked to hear from your business rather than sending unsolicited messages.'],
                ['Structured Enquiries', 'Use WhatsApp Flows to collect useful details together for your team to act on.'],
                ['Human Follow-up', 'Have staff confirm availability, appointments or exceptional orders when necessary.']
            ]
        ]);
    }

    public function boutique(): void {
        $this->load->view('website/boutique_landing');
    }

    public function bakery(): void {
        $this->load->view('website/bakery_landing');
    }

    public function solutions(): void {
        $this->render([
            'active' => 'solutions',
            'seo_key' => 'solutions',
            'eyebrow' => 'Industry Solutions & Blueprints',
            'title' => 'WhatsApp Chatbot for Retail and Service Businesses in India',
            'lead' => 'Turn WhatsApp enquiries into orders for boutiques, small shops and online sellers. Answer questions about price and stock in English, Tamil or Hindi, send UPI payment links and hand special requests to your team.',
            'hero_img' => base_url('assets/images/website/solutions_automation.jpg'),
            'hero_img_webp' => base_url('assets/seo/home-solutions-automation.webp'),
            'hero_img_alt' => 'Talk AI Pilot Multi-Industry Automation & In-Chat Commerce Operations Cockpit',
            'hero_img_width' => 1376,
            'hero_img_height' => 768,
            'sections' => [
                [
                    'Boutiques, Clothing Stores & D2C Brands',
                    'Help shoppers find the right saree, size or colour, check stock, and place their order over WhatsApp without sending the same product details repeatedly.',
                    ['Product catalogue, variant and stock enquiries', 'Cart confirmation and Razorpay UPI payment links', 'PDF invoices and order status updates', 'Staff handoff for custom orders or exchanges']
                ],
                [
                    'Real Estate Builders & Property Consultants',
                    'For property teams in Tamil Nadu, use WhatsApp Flows to collect a buyer’s location, property type, budget range and preferred site-visit time in one enquiry. A member of your team can then confirm availability and follow up personally.',
                    ['AI-assisted replies to common project enquiries in Tamil, Tanglish or English', 'Interactive property enquiry form with location, property type and budget', 'Preferred viewing date and time request, subject to staff confirmation', 'Relevant project updates for customers who opt in to receive them'],
                    ['path' => 'blog/whatsapp-flows-real-estate-site-visits-chennai', 'label' => 'See a practical WhatsApp site-visit Flow for Chennai property teams']
                ],
                [
                    'Professional Consulting & B2B Services',
                    'Automate client inquiries, discovery call scheduling, consultation reminders, and service proposals.',
                    ['Client requirements qualification', 'Discovery call scheduling with Google/Outlook calendar sync', 'Automated meeting reminders to reduce no-shows', 'Proposal & quotation delivery via WhatsApp']
                ],
                [
                    'Travel, Tourism & Hospitality',
                    'Engage travelers 24/7, share holiday itineraries, filter packages by budget & dates, and capture bookings.',
                    ['Instant tour itinerary & brochure downloads', 'Budget & travel dates preference filtering', 'Reservation inquiry booking with automated reminders', 'Lead distribution to dedicated travel planners']
                ],
                [
                    'Education, Coaching & EdTech',
                    'Capture student inquiries, share course syllabi, verify prerequisites, and collect course fees.',
                    ['Course syllabus & fee structure automation', 'Demo class registration & Zoom link delivery', 'Scholarship eligibility screening', 'Fee payment links & automated receipts']
                ],
                [
                    'Local Services, Salons & Retail',
                    'Help salons answer approved service and price enquiries in Tamil, Tanglish or English, collect appointment preferences with a WhatsApp Flow and let your front desk confirm availability.',
                    ['Approved service menus, indicative prices and opening hours', 'Appointment-request Flow for service and preferred date or time', 'Staff confirmation of the actual appointment or consultation', 'Relevant festive or service updates for customers who opt in'],
                    ['path' => 'blog/whatsapp-chatbot-for-salons-tamil-nadu', 'label' => 'See a practical WhatsApp appointment enquiry Flow for Tamil Nadu salons']
                ],
                [
                    'Multi-Branch & Enterprise Retail',
                    'Deploy dedicated workspaces for multiple store locations with regional numbers and unified inbox management.',
                    ['Multi-outlet store routing & department logins', 'Branch-specific product catalogs & order routing', 'Centralized business performance analytics', 'Role-based access control & enterprise governance']
                ],
            ],
            'steps_title' => 'How to Deploy Your Industry Blueprint in 4 Steps',
            'steps' => [
                ['Select', 'Choose the blueprint matching your business model (Retail, Consulting, Travel, SaaS).'],
                ['Sync', 'Connect your catalog, pricing, calendar, or inventory database with one click.'],
                ['Activate', 'Link your official WhatsApp number and social channels to go live.'],
                ['Scale', 'Track in-chat orders, qualification rate, and revenue on your live dashboard.'],
            ]
        ]);
    }

    public function pricing(): void {
        $this->render([
            'active' => 'pricing',
            'seo_key' => 'pricing',
            'eyebrow' => 'Transparent & Predictable Pricing',
            'title' => 'WhatsApp Order and Payment Bot Pricing',
            'lead' => 'Choose a foundation designed for your team size and message volume. Official Meta WhatsApp Cloud API connectivity, in-chat commerce, and human handoff included in every plan.',
            'pricing' => [
                [
                    'Starter',
                    'Perfect for small businesses and stores launching their first automated channel.',
                    '₹999',
                    [
                        '1 Business Channel (WhatsApp or Web)',
                        'Shared Team Inbox (2 Agent Seats)',
                        'Robotic AI Auto-Replies (2,000 chats/mo)',
                        'Product Catalog Integration',
                        'Razorpay UPI Payment Links',
                        'Standard Email Support',
                        '99.9% Uptime Guarantee'
                    ]
                ],
                [
                    'Growth',
                    'For scaling brands managing leads across WhatsApp, Instagram & Web.',
                    '₹2,999',
                    [
                        '3 Business Channels (WhatsApp, IG, Web)',
                        'Shared Team Inbox (5 Agent Seats)',
                        'Robotic AI Auto-Replies (10,000 chats/mo)',
                        'Advanced Visual Flow Builder',
                        'In-Chat Payments & Automated PDF Invoices',
                        'WhatsApp Template Broadcast Campaigns',
                        'CRM 360 & Conversion Analytics',
                        'Priority WhatsApp Support'
                    ]
                ],
                [
                    'Business',
                    'For multi-team operations with high-volume omnichannel workflows & commerce.',
                    '₹5,999',
                    [
                        'All 6+ Supported Channels (WhatsApp, IG, FB, YT, Web, App)',
                        'Unlimited Agent Seats with Role Permissions',
                        'Unlimited Robotic AI Auto-Replies',
                        'Meta Business Agent Connectors',
                        'Multi-Branch Isolation (Enterprise Mode)',
                        'Dedicated Account Manager & Training',
                        'Custom ERP / Shopify / Custom Webhook Sync',
                        '99.99% Enterprise SLA'
                    ]
                ],
            ],
            'steps_title' => 'Every Talk AI Pilot Plan Includes as Standard',
            'steps' => [
                ['Official Meta API', 'Direct connectivity to Meta WhatsApp Cloud API with verified infrastructure.'],
                ['Data Security', '256-bit SSL encryption, ISO 27001 alignment, and isolated tenant databases.'],
                ['Human Handoff', 'Instant 1-click takeover with full conversation context and staff notifications.'],
                ['Analytics', 'Comprehensive conversion, CSAT, latency, and team performance dashboards.'],
            ],
            'service_outcomes' => [
                ['Zero Lock-In', 'Cancel or upgrade your subscription anytime with 1-click billing management.'],
                ['Official Meta Rates', 'Meta messaging and applicable AI usage fees are separate from the software subscription; see current Meta pricing.'],
                ['Free Onboarding', 'Our architects assist you in connecting your first channel and setting up your AI knowledge base.']
            ]
        ]);
    }

    public function about(): void {
        $this->render([
            'active' => 'about',
            'seo_key' => 'about',
            'page_variant' => 'about',
            'eyebrow' => 'About Talk AI Pilot',
            'title' => 'About Talk AI Pilot: WhatsApp Automation for Business',
            'lead' => 'Talk AI Pilot helps businesses in India manage repeated customer questions, structured enquiries and relevant updates on WhatsApp with AI chatbots, WhatsApp Flows and opt-in bulk messaging.',
            'hero_img' => 'https://images.unsplash.com/photo-1522071820081-009f0129c71c?auto=format&fit=crop&w=1200&q=80',
            'hero_img_alt' => 'People working together, used as the Talk AI Pilot about page photo',
            'hero_img_width' => 1200,
            'hero_img_height' => 825,
            'sections' => [
                [
                    'Our Mission',
                    'Help business owners reduce repetitive chat work while keeping a person involved when customer requests need a judgement or confirmation.',
                    ['AI-assisted customer replies', 'Structured customer enquiries', 'Staff follow-up for exceptions', 'Official WhatsApp Cloud API']
                ],
                [
                    'What We Build',
                    'Our WhatsApp products help teams answer questions, collect details in guided forms and send relevant updates to customers who have opted in.',
                    ['WhatsApp AI chatbot', 'Interactive WhatsApp Flows', 'Consent-based bulk messaging', 'Discuss your existing catalog and integrations during a demo']
                ],
                [
                    'How We Operate',
                    'We believe in clear expectations, responsible messaging and collecting only the details needed for a business enquiry.',
                    ['Official WhatsApp Business Platform', 'Customer consent and opt-out handling', 'Test replies against business information', 'Agree the setup and scope with your team']
                ],
            ],
            'steps_title' => 'Our Core Product Principles',
            'steps' => [
                ['Autonomous First', 'Help answer routine questions using current product and business information; response times depend on the setup.'],
                ['Human Centered', 'Let a person handle complex or sensitive requests and confirm availability before accepting an order or booking.'],
                ['Commerce Native', 'Use guided WhatsApp Flows to collect the details your staff need before confirming a customer request.'],
                ['Secure & Compliant', 'Use official WhatsApp Cloud APIs, approved templates as required, and customer consent for outbound campaigns.'],
            ],
            'about_story' => [
                'A boutique, bakery or property team often answers the same price, availability and appointment questions throughout the day. When people are busy, customers can be left waiting.',
                'We built Talk AI Pilot to make that work easier. Use an AI chatbot for routine questions, a WhatsApp Flow to gather structured details, and permission-based bulk messaging for relevant customer updates. Complex requests still need a person.',
                'Start with one workflow. Bring your business number, the questions customers ask most often and the details your team needs to follow up. We can discuss a demo in Tamil, Tanglish or English.'
            ],
            'about_stats' => [
                ['3', 'WhatsApp products'],
                ['3', 'conversation languages'],
                ['Meta', 'WhatsApp Cloud API'],
                ['Human', 'staff follow-up'],
            ],
        ]);
    }

    public function services(): void {
        $this->render([
            'active' => 'services',
            'seo_key' => 'services',
            'page_variant' => 'services',
            'eyebrow' => 'Bespoke Implementation & Engineering Services',
            'title' => 'WhatsApp Chatbot Setup and Implementation',
            'lead' => 'Our certified conversational AI architects design, train, connect, and launch your multi-channel automation so you achieve maximum ROI with zero technical friction.',
            'hero_img' => 'https://images.unsplash.com/photo-1551836022-d5d88e9218df?auto=format&fit=crop&w=1200&q=80',
            'hero_img_alt' => 'People in a meeting, illustrating WhatsApp chatbot implementation help',
            'hero_img_width' => 1200,
            'hero_img_height' => 825,
            'sections' => [
                [
                    'WhatsApp Business Cloud API Setup',
                    'End-to-end Meta Business Manager verification, phone number migration, display name approvals, and official Cloud API provisioning.',
                    ['Meta Business verification guidance', 'Green badge (verified tick) application support', 'High-throughput Cloud API connection', 'Approved marketing & utility templates setup']
                ],
                [
                    'Robotic AI Knowledge Base & Catalog Ingestion',
                    'We prepare, structure, and embed your product catalog, FAQs, pricing rules, and policies for high-accuracy intent matching.',
                    ['Product catalog structuring & variant sync', 'Multi-lingual FAQ preparation (50+ languages & Hinglish)', 'Intent and fallback logic engineering', 'Safe human escalation rule definition']
                ],
                [
                    'Social Conversation Automation (Instagram & FB)',
                    'Configure viral comment-to-DM triggers for reels and posts, story mention auto-replies, and influencer routing.',
                    ['Automated reel comment-to-DM workflows', 'Story mention lead capture & coupon triggers', 'Facebook page comment response pipelines', 'Cross-channel identity matching with CRM']
                ],
                [
                    'E-Commerce & Payment Gateway Integration',
                    'Connect your online store (Shopify, WooCommerce, custom DB) with Razorpay, Stripe, and UPI for in-chat checkouts.',
                    ['Real-time product stock & price sync', 'Razorpay & UPI payment link generation', 'Automated PDF invoice generation & dispatch', 'Shipping webhook integration (BlueDart, Delhivery)']
                ],
                [
                    'Complex Flow Building & Webhook Engineering',
                    'Design advanced multi-step workflows with conditional branching, external CRM sync, and automated staff alerts.',
                    ['Visual workflow builder configuration', 'External CRM & ERP webhook routing', 'Abandoned cart & follow-up drip sequences', 'Custom lead scoring & SLA escalations']
                ],
                [
                    'Staff Training & SLA Maintenance',
                    'Empower your team with live training on the unified inbox, human takeover best practices, and dedicated ongoing support.',
                    ['Agent training sessions & operating guides', 'Weekly intent tuning & conversation audits', 'Dedicated WhatsApp support channel', 'Guaranteed enterprise SLA & 99.99% uptime']
                ],
            ],
            'steps_title' => 'Our 4-Stage Turnkey Implementation Roadmap',
            'steps' => [
                ['Discover (01)', 'Audit your channels, customer questions, catalog structure, and staff responsibilities.'],
                ['Design (02)', 'Map the conversational journeys, curate knowledge embeddings, and define handoff points.'],
                ['Implement (03)', 'Connect Meta Cloud API, build flows, configure payment links, and test with your team.'],
                ['Launch (04)', 'Activate live 24/7 robotic auto-reply, monitor response accuracy, and optimize conversion.'],
            ],
            'service_outcomes' => [
                ['Sub-Second First Response', 'Every customer receives an immediate, helpful response even at 2 AM on holidays.'],
                ['Flawless Team Handoff', 'Your agents receive qualified leads with full context, intent, and suggested actions.'],
                ['Zero Operational Overhead', 'Catalog updates, payments, invoices, and follow-ups happen completely automatically.'],
            ],
        ]);
    }

    public function contact(): void {
        $this->render([
            'active' => 'contact',
            'seo_key' => 'contact',
            'page_variant' => 'contact',
            'eyebrow' => 'Talk to Our Team',
            'title' => 'Request a WhatsApp AI Chatbot Demo',
            'lead' => 'Tell us what customers ask about on WhatsApp. We can discuss a chatbot for routine questions, a Flow for structured enquiries or permission-based bulk messaging for customer updates.',
            'contact_form' => true,
            'contact_topics' => [
                ['01', 'WhatsApp AI Chatbot', 'Explore replies to routine product, price and stock enquiries in Tamil, Tanglish or English.'],
                ['02', 'WhatsApp Flows', 'Collect enquiry details or appointment preferences in WhatsApp so your team can confirm the next step.'],
                ['03', 'Opt-in Bulk Messaging', 'Discuss relevant customer updates using approved message templates and recipient consent.'],
            ],
            'service_outcomes' => [
                ['Direct WhatsApp Access', 'Prefer chatting? Message our team directly on WhatsApp about your business requirements.'],
                ['Discuss Your Requirements', 'Share your current sales process so we can identify the right automation options.'],
                ['Request a Product Demo', 'See a chatbot, enquiry Flow or permission-based campaign tailored to your business.']
            ]
        ]);
    }

    public function privacy(): void {
        $this->render([
            'active' => '',
            'seo_key' => 'privacy',
            'eyebrow' => 'Legal & Compliance',
            'title' => 'Privacy Policy',
            'lead' => 'How Talk AI Pilot collects, uses and protects information across our website and connected communication services.',
            'legal_html' => site_legal_content_html('privacy'),
        ]);
    }

    public function terms(): void {
        $this->render([
            'active' => '',
            'seo_key' => 'terms',
            'eyebrow' => 'Legal & Compliance',
            'title' => 'Terms and Conditions',
            'lead' => 'The terms governing the use of the Talk AI Pilot website, robotic AI agents, channels and omnichannel automation platform.',
            'legal_html' => site_legal_content_html('terms'),
        ]);
    }

    public function refund(): void {
        $this->render([
            'active' => '',
            'seo_key' => 'refund',
            'eyebrow' => 'Legal & Compliance',
            'title' => 'Cancellation & Refund Policy',
            'lead' => 'Information on subscription cancellations, billing cycles, and refund eligibility for Talk AI Pilot services.',
            'legal_html' => site_legal_content_html('refund'),
        ]);
    }
}
