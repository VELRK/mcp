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
			'software' => true,
			'faq' => true,
			'title' => 'WhatsApp Chatbot, Flows & Bulk Messaging | Talk AI Pilot',
			'description' => 'Explore Talk AI Pilot’s WhatsApp AI chatbot, interactive WhatsApp Flows and opt-in bulk messaging for businesses in India. Request a demo.',
			'keywords' => 'WhatsApp AI chatbot, WhatsApp Flows, WhatsApp bulk messaging, WhatsApp Business API India, Tamil WhatsApp chatbot',
		),
		'platform' => array(
			'path' => 'platform',
			'lastmod' => '2026-12-29',
			'priority' => '0.8',
			'software' => false,
			'faq' => false,
			'title' => 'WhatsApp Business Automation Platform | Talk AI Pilot',
			'description' => 'Explore Talk AI Pilot’s WhatsApp AI chatbot, interactive Flows, opt-in campaigns and configured commerce tools for businesses in India. Request a demo.',
		),
		'channels' => array(
			'path' => 'channels',
			'lastmod' => '2026-12-29',
			'priority' => '0.8',
			'software' => false,
			'faq' => false,
			'title' => 'WhatsApp API, Bulk Messaging & Flows | Talk AI Pilot',
			'description' => 'WhatsApp Business API for India: opt-in bulk messaging, WhatsApp Flows for enquiries and bookings, AI customer replies and orders. Request a demo.',
		),
		'solutions' => array(
			'path' => 'solutions',
			'lastmod' => '2026-12-29',
			'priority' => '0.8',
			'software' => false,
			'faq' => false,
			'title' => 'WhatsApp Chatbot for Retail & Services | Talk AI Pilot',
			'description' => 'WhatsApp chatbot and Flows for Indian boutiques, retailers, property teams and services. Handle customer enquiries, orders and site-visit requests.',
		),
		'boutique' => array(
			'path' => 'whatsapp-chatbot-for-boutiques',
			'lastmod' => '2026-12-29',
			'priority' => '0.8',
			'software' => false,
			'faq' => false,
			'title' => 'WhatsApp Chatbot for Boutiques & Saree Shops | Talk AI Pilot',
			'description' => 'Help your boutique answer price, colour and stock enquiries in Tamil, Tanglish or English, confirm orders and send UPI payment links. Request a demo.',
		),
		'bakery' => array(
			'path' => 'whatsapp-chatbot-for-bakeries',
			'lastmod' => '2026-12-28',
			'priority' => '0.8',
			'software' => false,
			'faq' => false,
			'title' => 'WhatsApp Chatbot for Bakeries & Home Bakers | Talk AI Pilot',
			'description' => 'Handle cake and bakery enquiries, collect order details and share UPI payment links on WhatsApp. Request a Talk AI Pilot demo in Tamil, Tanglish or English.',
		),
		'pricing' => array(
			'path' => 'pricing',
			'lastmod' => '2026-12-28',
			'priority' => '0.9',
			'software' => true,
			'faq' => false,
			'title' => 'WhatsApp Business Automation Pricing | Talk AI Pilot',
			'description' => 'Compare Talk AI Pilot plan options for WhatsApp business automation in India. Discuss your chatbot, Flow and bulk messaging needs before choosing a plan.',
		),
		'about' => array(
			'path' => 'about',
			'lastmod' => '2026-12-30',
			'priority' => '0.6',
			'software' => false,
			'faq' => false,
			'title' => 'About Talk AI Pilot | WhatsApp Business Automation',
			'description' => 'Learn how Talk AI Pilot supports Indian businesses with WhatsApp AI chatbots, interactive Flows and consent-based bulk messaging. Request a demo.',
		),
		'services' => array(
			'path' => 'services',
			'priority' => '0.7',
			'software' => false,
			'faq' => false,
			'title' => 'WhatsApp Chatbot Setup for India | Talk AI Pilot',
			'description' => 'WhatsApp Business Cloud API setup for Indian businesses: connect a number, train catalogs and FAQs, and turn WhatsApp chats into orders and payments today.',
		),
		'contact' => array(
			'path' => 'contact',
			'lastmod' => '2026-12-29',
			'priority' => '0.7',
			'software' => false,
			'faq' => false,
			'title' => 'Request a WhatsApp Business Demo | Talk AI Pilot',
			'description' => 'Explore WhatsApp AI chatbot, Flows and bulk messaging for your business. Call or WhatsApp +91 75989 33686 or request a demo online.',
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
			'priority' => '0.8',
			'software' => false,
			'faq' => false,
			'title' => 'WhatsApp Automation Guides for India | Talk AI Pilot',
			'description' => 'Learn how Indian small businesses use WhatsApp AI chatbots, Flows for lead capture, consent-based bulk messaging, and Tamil and Tanglish customer replies.',
			'keywords' => 'WhatsApp automation guides India, WhatsApp AI chatbot for small business, WhatsApp Flows for lead capture, WhatsApp bulk messaging India, Tamil WhatsApp chatbot',
			'lastmod' => '2026-12-30',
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
	$imageAlt = !empty($page['image_alt']) ? $page['image_alt'] : 'Talk AI Pilot — WhatsApp AI sales chatbot for India';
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
	$offers = array();
	foreach (array(
		array('Starter', '999'),
		array('Growth', '2999'),
		array('Business', '5999'),
	) as $plan) {
		$offers[] = array(
			'@type' => 'Offer',
			'name' => $plan[0],
			'url' => site_seo_url('pricing'),
			'price' => $plan[1],
			'priceCurrency' => 'INR',
			'availability' => 'https://schema.org/InStock',
			'priceSpecification' => array(
				'@type' => 'UnitPriceSpecification',
				'price' => $plan[1],
				'priceCurrency' => 'INR',
				'unitText' => 'MONTH',
				'referenceQuantity' => array(
					'@type' => 'QuantitativeValue',
					'value' => 1,
					'unitCode' => 'MON',
				),
			),
		);
	}

	return array(
		'@type' => 'SoftwareApplication',
		'@id' => $softwareId,
		'name' => 'Talk AI Pilot WhatsApp AI Sales Chatbot',
		'applicationCategory' => 'BusinessApplication',
		'operatingSystem' => 'Web',
		'url' => site_seo_origin().'/',
		'description' => 'WhatsApp AI chatbot, interactive WhatsApp Flows and opt-in bulk messaging for businesses in India.',
		'provider' => array('@id' => $orgId),
		'offers' => $offers,
	);
}

/**
 * FAQ text matches the visible homepage accordion. Do not rewrite it here
 * without changing the same sentences in home_landing.php.
 */
function site_seo_faq_page()
{
	$faqs = array(
		array(
			'How does the WhatsApp AI chatbot work?',
			'The chatbot uses your configured business information to answer customer questions on WhatsApp, including product and service enquiries in Tamil, Tanglish or English. The information and response depend on your setup and the customer\'s question.',
		),
		array(
			'Can I send WhatsApp bulk messages using the official API?',
			'Talk AI Pilot uses the Meta WhatsApp Business Cloud API. Use approved message templates when required and send updates only to customers who have opted in. Delivery and account verification are subject to Meta\'s policies.',
		),
		array(
			'How can WhatsApp Flows collect customer enquiries?',
			'WhatsApp Flows can collect structured information inside WhatsApp, such as a preferred product, cake order details, budget or appointment request. Your team can review the responses and confirm the next step. Ask us about your existing commerce setup during the demo.',
		),
		array(
			'What happens if a customer asks a complex question that requires a human?',
			'Your staff can take over a conversation when AI assistance is not enough. The handoff depends on how the chatbot and business rules are configured, so we recommend reviewing common escalation scenarios during setup.',
		),
		array(
			'How long does it take to connect WhatsApp and go live?',
			'Setup depends on your Meta Business account, WhatsApp number, message template approval and the workflows you need. Request a demo to discuss your account, requirements and onboarding timeline.',
		),
	);

	$main = array();
	foreach ($faqs as $faq) {
		$main[] = array(
			'@type' => 'Question',
			'name' => $faq[0],
			'acceptedAnswer' => array(
				'@type' => 'Answer',
				'text' => $faq[1],
			),
		);
	}

	return array(
		'@type' => 'FAQPage',
		'@id' => site_seo_origin().'/#faq',
		'url' => site_seo_origin().'/#faq',
		'inLanguage' => 'en-IN',
		'isPartOf' => array('@id' => site_seo_origin().'/#website'),
		'mainEntity' => $main,
	);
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
