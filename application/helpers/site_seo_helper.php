<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Public marketing SEO for https://talkaipilot.com (apex).
 * Used by the landing views and by Seo_public (robots.txt / sitemap.xml).
 * Canonicals always use the production origin, even on local previews.
 */

function site_seo_origin()
{
	return 'https://talkaipilot.com';
}

function site_seo_url($path = '')
{
	$path = trim((string) $path);
	if ($path === '' || $path === '/') {
		return site_seo_origin().'/';
	}
	return site_seo_origin().'/'.ltrim($path, '/');
}

function site_seo_og_image()
{
	// assets/seo/ is deployed. Do not put new SEO images under assets/images/ (rsync excludes that tree).
	return site_seo_url('assets/seo/og-cover.png?v=3');
}

/**
 * One entry per indexable landing URL. Paths are canonical (no aliases).
 * Set lastmod only when the main content or other significant SEO content changes.
 * Deployment timestamps are not content modification dates.
 *
 * @return array<string,array<string,mixed>>
 */
function site_seo_pages()
{
	return array(
		'home' => array(
			'path' => '',
			'lastmod' => '2026-12-29',
			'priority' => '1.0',
			'software' => false,
			'faq' => true,
			'title' => 'WhatsApp Chatbot, Flows & Bulk Messaging | Talk AI Pilot',
			'description' => 'Talk AI Pilot provides WhatsApp AI Chatbot, WhatsApp Flows and opt-in bulk messaging for Indian businesses. Request a demo in Tamil, Tanglish or English.',
			'keywords' => 'WhatsApp AI chatbot, WhatsApp Flows, WhatsApp bulk messaging, WhatsApp Business API India',
		),
		'platform' => array(
			'path' => 'platform',
			'lastmod' => '2026-12-29',
			'priority' => '0.8',
			'software' => false,
			'faq' => false,
			'title' => 'WhatsApp AI Chatbot, Flows & Bulk Messaging | Products',
			'description' => 'Explore Talk AI Pilot’s three WhatsApp products: AI chatbot for customer questions, native Flows for enquiries and opt-in bulk messaging campaigns.',
		),
		'flows' => array(
			'path' => 'whatsapp-flows',
			'lastmod' => '2026-12-29',
			'priority' => '0.9',
			'software' => false,
			'faq' => false,
			'title' => 'WhatsApp Flows for Customer Enquiries | Talk AI Pilot',
			'description' => 'Build native WhatsApp enquiry forms for retail, custom cake requests, and property visits. Discuss WhatsApp Flows for your business in India.',
		),
		'bulk_messaging' => array(
			'path' => 'whatsapp-bulk-messaging',
			'lastmod' => '2026-12-29',
			'priority' => '0.9',
			'software' => false,
			'faq' => false,
			'title' => 'WhatsApp Bulk Messaging Software India | Talk AI Pilot',
			'description' => 'Plan opt-in bulk WhatsApp messaging for Indian businesses, with relevant campaigns, approved templates and Meta messaging rules. Request a demo.',
		),
		'channels' => array(
			'path' => 'channels',
			'lastmod' => '2026-12-29',
			'priority' => '0.8',
			'software' => false,
			'faq' => false,
			'title' => 'WhatsApp Business API Setup in India | Talk AI Pilot',
			'description' => 'Plan WhatsApp Cloud API setup for AI chatbot, WhatsApp Flows and consent-based bulk campaigns. Account eligibility and Meta messaging rules apply.',
		),
		'solutions' => array(
			'path' => 'solutions',
			'lastmod' => '2026-12-29',
			'priority' => '0.8',
			'software' => false,
			'faq' => false,
			'title' => 'WhatsApp Automation for Retail & Services | Talk AI Pilot',
			'description' => 'WhatsApp AI chatbot, Flows and bulk messaging for boutiques, bakeries and local services in India. Answer FAQs and collect structured customer enquiries.',
		),
		'boutique' => array(
			'path' => 'whatsapp-chatbot-for-boutiques',
			'lastmod' => '2026-12-29',
			'priority' => '0.8',
			'software' => false,
			'faq' => false,
			'title' => 'WhatsApp Chatbot for Boutiques & Saree Shops | Talk AI Pilot',
			'description' => 'Answer saree, price and colour enquiries in Tamil or English, collect preferences with WhatsApp Flows and send opt-in bulk collection announcements.',
		),
		'bakery' => array(
			'path' => 'whatsapp-chatbot-for-bakeries',
			'lastmod' => '2026-12-29',
			'priority' => '0.8',
			'software' => false,
			'faq' => false,
			'title' => 'WhatsApp Chatbot for Bakeries & Home Bakers | Talk AI Pilot',
			'description' => 'Answer cake and bakery FAQs, collect custom cake enquiries with WhatsApp Flows and share opt-in seasonal messages. Request a demo for your bakery.',
		),
		'pricing' => array(
			'path' => 'pricing',
			'lastmod' => '2026-12-29',
			'priority' => '0.9',
			'software' => false,
			'faq' => false,
			'title' => 'WhatsApp Chatbot, Flows & Bulk Messaging Pricing',
			'description' => 'Request a Talk AI Pilot quote for WhatsApp AI chatbot, Flows or bulk messaging. Software charges and Meta messaging costs are separate.',
		),
		'about' => array(
			'path' => 'about',
			'lastmod' => '2026-12-29',
			'priority' => '0.6',
			'software' => false,
			'faq' => false,
			'title' => 'About Talk AI Pilot | WhatsApp Business Automation',
			'description' => 'Talk AI Pilot provides WhatsApp AI Chatbot, WhatsApp Flows and consent-based WhatsApp Bulk Messaging for Indian businesses.',
		),
		'services' => array(
			'path' => 'services',
			'lastmod' => '2026-12-29',
			'priority' => '0.7',
			'software' => false,
			'faq' => false,
			'title' => 'WhatsApp Chatbot, Flows & Bulk Messaging Setup',
			'description' => 'Discuss onboarding for WhatsApp AI Chatbot, Flows or bulk messaging. Prepare business FAQs, enquiry forms, approved templates and consent-based contacts.',
		),
		'contact' => array(
			'path' => 'contact',
			'lastmod' => '2026-12-29',
			'priority' => '0.7',
			'software' => false,
			'faq' => false,
			'title' => 'Request a WhatsApp Product Demo | Talk AI Pilot',
			'description' => 'Contact Talk AI Pilot for a WhatsApp AI Chatbot, WhatsApp Flows or WhatsApp Bulk Messaging demo. Call or WhatsApp +91 75989 33686.',
		),
		'privacy' => array(
			'path' => 'privacy',
			'priority' => '0.3',
			'software' => false,
			'faq' => false,
			'title' => 'Privacy Policy for Talk AI Pilot | WhatsApp India',
			'description' => 'Privacy Policy for Talk AI Pilot Technologies. How we collect and use information on this website and in the WhatsApp AI sales chatbot, including enquiries.',
		),
		'terms' => array(
			'path' => 'terms',
			'priority' => '0.3',
			'software' => false,
			'faq' => false,
			'title' => 'WhatsApp Chatbot Terms and Conditions | Talk AI Pilot',
			'description' => 'Terms for the Talk AI Pilot website and WhatsApp AI sales chatbot, covering plans, WhatsApp and Meta rules, AI replies, and your business responsibilities.',
		),
		'refund' => array(
			'path' => 'refund',
			'priority' => '0.3',
			'software' => false,
			'faq' => false,
			'title' => 'Cancellation and Refund Policy | Talk AI Pilot',
			'description' => 'Cancellation and refund policy for Talk AI Pilot plans. First-time Starter and Growth subscribers can request a refund within 7 days of the first payment.',
		),
		'blog' => array(
			'path' => 'blog',
			'lastmod' => '2026-12-29',
			'priority' => '0.8',
			'software' => false,
			'faq' => false,
			'title' => 'WhatsApp Business Automation Guides | Talk AI Pilot',
			'description' => 'Practical guides for WhatsApp Business API, AI chatbot, Tamil and Tanglish conversations, structured enquiries and responsible messaging.',
			'keywords' => 'WhatsApp AI chatbot, WhatsApp Flows, WhatsApp bulk messaging, WhatsApp Business API India',
		),
	);
}

function site_seo_page($key)
{
	$pages = site_seo_pages();
	if (isset($pages[$key])) {
		return $pages[$key];
	}
	return $pages['home'];
}

function site_seo_head_html($key, $overrides = array())
{
	$page = site_seo_page($key);
	if (is_array($overrides) && $overrides) {
		$page = array_merge($page, $overrides);
	}
	$url = site_seo_url($page['path']);
	$title = $page['title'];
	$description = $page['description'];
	$image = !empty($page['image']) ? $page['image'] : site_seo_og_image();
	if (strpos($image, 'http://') !== 0 && strpos($image, 'https://') !== 0) {
		$image = site_seo_url($image);
	}
	$imageAlt = !empty($page['image_alt']) ? $page['image_alt'] : 'Talk AI Pilot — WhatsApp AI Chatbot, Flows and Bulk Messaging';
	$ogType = !empty($page['og_type']) ? $page['og_type'] : 'website';
	$e = function ($value) {
		return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
	};

	$html = '<title>'.$e($title).'</title>'."\n"
		.'  <meta name="description" content="'.$e($description).'">'."\n";
	if (!empty($page['keywords'])) {
		$html .= '  <meta name="keywords" content="'.$e($page['keywords']).'">'."\n";
	}
	$html .= '  <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">'."\n"
		.'  <link rel="canonical" href="'.$e($url).'">'."\n"
		.'  <meta name="google-site-verification" content="26a0x4s1Qa9MquYoGAonDAd6pAERh4-qzMNc0ILCzWE" />'."\n"
		.'  <meta property="og:type" content="'.$e($ogType).'">'."\n"
		.'  <meta property="og:locale" content="en_IN">'."\n"
		.'  <meta property="og:site_name" content="Talk AI Pilot">'."\n"
		.'  <meta property="og:title" content="'.$e($title).'">'."\n"
		.'  <meta property="og:description" content="'.$e($description).'">'."\n"
		.'  <meta property="og:url" content="'.$e($url).'">'."\n"
		.'  <meta property="og:image" content="'.$e($image).'">'."\n"
		.'  <meta property="og:image:secure_url" content="'.$e($image).'">'."\n"
		.'  <meta property="og:image:type" content="image/png">'."\n"
		.'  <meta property="og:image:width" content="1200">'."\n"
		.'  <meta property="og:image:height" content="630">'."\n"
		.'  <meta property="og:image:alt" content="'.$e($imageAlt).'">'."\n";
	if (!empty($page['published'])) {
		$html .= '  <meta property="article:published_time" content="'.$e($page['published']).'">'."\n";
	}
	$html .= '  <meta name="twitter:card" content="summary_large_image">'."\n"
		.'  <meta name="twitter:title" content="'.$e($title).'">'."\n"
		.'  <meta name="twitter:description" content="'.$e($description).'">'."\n"
		.'  <meta name="twitter:url" content="'.$e($url).'">'."\n"
		.'  <meta name="twitter:image" content="'.$e($image).'">'."\n"
		.'  <meta name="twitter:image:alt" content="'.$e($imageAlt).'">'."\n"
		.'  <script type="application/ld+json">'."\n"
		.(!empty($page['json_ld']) ? $page['json_ld'] : site_seo_json_ld($key))."\n"
		.'  </script>';

	return $html;
}

function site_seo_json_ld($key)
{
	$page = site_seo_page($key);
	$url = site_seo_url($page['path']);
	$origin = site_seo_origin().'/';
	$orgId = site_seo_origin().'/#organization';
	$siteId = site_seo_origin().'/#website';
	$softwareId = site_seo_origin().'/#software';

	$graph = array(
		site_seo_organization($orgId),
		array(
			'@type' => 'WebSite',
			'@id' => $siteId,
			'name' => 'Talk AI Pilot',
			'url' => $origin,
			'inLanguage' => 'en-IN',
			'publisher' => array('@id' => $orgId),
		),
		array(
			'@type' => 'WebPage',
			'@id' => $url.'#webpage',
			'url' => $url,
			'name' => $page['title'],
			'description' => $page['description'],
			'inLanguage' => 'en-IN',
			'isPartOf' => array('@id' => $siteId),
			'about' => array('@id' => $orgId),
			'primaryImageOfPage' => array(
				'@type' => 'ImageObject',
				'url' => site_seo_og_image(),
				'width' => 1200,
				'height' => 630,
			),
		),
	);

	if (!empty($page['software'])) {
		$graph[] = site_seo_software($softwareId, $orgId);
	}
	if (!empty($page['faq'])) {
		$graph[] = site_seo_faq_page();
	}

	$payload = array(
		'@context' => 'https://schema.org',
		'@graph' => $graph,
	);

	$json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_PRETTY_PRINT);
	if ($json === false) {
		return '{}';
	}
	return $json;
}

function site_seo_organization($orgId)
{
	return array(
		'@type' => 'Organization',
		'@id' => $orgId,
		'name' => 'Talk AI Pilot',
		'legalName' => 'Talk AI Pilot Technologies',
		'url' => site_seo_origin().'/',
		'logo' => array(
			'@type' => 'ImageObject',
			'url' => site_seo_url('assets/images/logo/logo.svg'),
			'width' => 260,
			'height' => 52,
		),
		'email' => 'support@talkaipilot.com',
		'areaServed' => 'IN',
		'sameAs' => array(
			'https://www.instagram.com/talk_ai_pilot/',
		),
		'contactPoint' => array(
			array(
				'@type' => 'ContactPoint',
				'telephone' => '+91-75989-33686',
				'email' => 'support@talkaipilot.com',
				'contactType' => 'sales',
				'areaServed' => 'IN',
				'availableLanguage' => array('English', 'Tamil', 'Hindi'),
			),
			array(
				'@type' => 'ContactPoint',
				'telephone' => '+91-75989-33686',
				'email' => 'support@talkaipilot.com',
				'contactType' => 'customer support',
				'areaServed' => 'IN',
				'availableLanguage' => array('English', 'Tamil', 'Hindi'),
			),
		),
	);
}

function site_seo_software($softwareId, $orgId)
{
    return array(
        '@type' => 'SoftwareApplication',
        '@id' => $softwareId,
        'name' => 'Talk AI Pilot',
        'applicationCategory' => 'BusinessApplication',
        'operatingSystem' => 'Web',
        'url' => site_seo_origin().'/',
        'description' => 'WhatsApp AI Chatbot, WhatsApp Flows and WhatsApp Bulk Messaging for businesses in India.',
        'provider' => array('@id' => $orgId),
    );
}

/** Shared visible homepage and JSON-LD FAQ copy. */
function site_seo_home_faqs()
{
    return array(
        array('What does Talk AI Pilot provide?', 'Talk AI Pilot currently provides three WhatsApp products: AI Chatbot, WhatsApp Flows and WhatsApp Bulk Messaging.'),
        array('What is a WhatsApp AI chatbot?', 'An AI chatbot helps answer customer questions on WhatsApp based on business information. Test the replies and have your team confirm unusual or complex requests.'),
        array('What are WhatsApp Flows?', 'WhatsApp Flows are interactive forms inside WhatsApp that collect structured information such as product enquiries, appointment requests or feedback.'),
        array('Can I send bulk WhatsApp messages to any customer?', 'No. Send relevant messages to recipients who have opted in, use approved templates as applicable, and respect opt-out requests. Meta account and messaging limits apply.'),
        array('Can I use Tamil or Tanglish with the chatbot?', 'Talk AI Pilot supports Tamil, Tanglish and English chatbot conversations. Request a demo to test your own business questions.'),
        array('How do I get pricing and a demo?', 'Request a demo with the WhatsApp product you need and your business requirements. Discuss a software quote and separate Meta messaging or applicable AI usage charges before committing.'),
    );
}

function site_seo_faq_page()
{
    $main = array();
    foreach (site_seo_home_faqs() as $faq) {
        $main[] = array('@type' => 'Question', 'name' => $faq[0], 'acceptedAnswer' => array('@type' => 'Answer', 'text' => $faq[1]));
    }
    return array('@type' => 'FAQPage', '@id' => site_seo_origin().'/#faq', 'url' => site_seo_origin().'/#faq', 'inLanguage' => 'en-IN', 'isPartOf' => array('@id' => site_seo_origin().'/#website'), 'mainEntity' => $main);
}

function site_seo_robots_txt()
{
	$lines = array(
		'User-agent: *',
		'Allow: /',
		'',
		'# Private app, vendor portal, APIs and auth.',
		'Disallow: /admin',
		'Disallow: /shopkart',
		'Disallow: /dashboard',
		'Disallow: /api',
		'Disallow: /auth',
		'Disallow: /login',
		'Disallow: /register',
		'Disallow: /cron',
		'Disallow: /application',
		'Disallow: /system',
		'Disallow: /vendor',
		'Disallow: /tests',
		'Disallow: /scratch',
		'Disallow: /index.php',
		'',
		'# Legacy WordPress HTML exports. They are not the current marketing pages.',
		'Disallow: /case-studies',
		'Disallow: /service/',
		'Disallow: /services/',
		'Allow: /services/$', // Let crawlers see the public redirect, not legacy children.
		'',
		'Sitemap: '.site_seo_url('sitemap.xml'),
		'',
	);
	return implode("\n", $lines);
}

function site_seo_file_lastmod($file)
{
	if (!is_file($file)) {
		return gmdate('Y-m-d');
	}
	return gmdate('Y-m-d', (int) filemtime($file));
}

function site_seo_sitemap_xml()
{
	$xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
	$xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
	$entries = site_seo_pages();
	$blogHelper = APPPATH.'helpers/site_blog_helper.php';
	if (is_file($blogHelper)) {
		require_once $blogHelper;
		if (function_exists('site_blog_posts')) {
			foreach (site_blog_posts() as $post) {
				$entries['blog-'.$post['slug']] = array(
					'path' => 'blog/'.$post['slug'],
					'priority' => '0.7',
					'lastmod' => isset($post['lastmod']) ? $post['lastmod'] : null,
				);
			}
		}
	}
	foreach ($entries as $key => $page) {
		$loc = htmlspecialchars(site_seo_url($page['path']), ENT_XML1 | ENT_QUOTES, 'UTF-8');
		$priority = htmlspecialchars($page['priority'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
		$xml .= "  <url>\n";
		$xml .= "    <loc>{$loc}</loc>\n";
		if (!empty($page['lastmod'])) {
			$lastmod = htmlspecialchars($page['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
			$xml .= "    <lastmod>{$lastmod}</lastmod>\n";
		}
		$xml .= "    <priority>{$priority}</priority>\n";
		$xml .= "  </url>\n";
	}
	$xml .= "</urlset>\n";
	return $xml;
}
