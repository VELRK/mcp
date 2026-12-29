<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Public marketing posts. Stored in the repo, not in the database.
 * FAQ answers are the same strings rendered on the article page.
 * Cover images belong in assets/seo/ so the live rsync deploys them.
 */

function site_blog_posts()
{
	$date = '2026-12-06';
	$dateLabel = '6 December 2026';

	return array(
		array(
			'slug' => 'whatsapp-business-app-vs-api-india',
			'title' => 'WhatsApp Business App vs WhatsApp Business API: Which One Does Your Indian Business Need?',
			'meta_title' => 'WhatsApp Business App vs API in India | Talk AI Pilot',
			'meta_description' => 'Compare WhatsApp Business App and Cloud API in India, including AI chatbot, Flows, opt-in bulk messaging and account eligibility.',
			'excerpt' => 'What the Business App does, when to explore the Cloud API, and how chatbot replies, Flows and bulk messaging differ.',
			'date' => '2026-12-10',
			'lastmod' => '2026-12-29',
			'date_label' => '10 December 2026',
			'image' => 'assets/seo/blog-whatsapp-app-vs-api.png?v=1',
			'image_webp' => 'assets/seo/blog-whatsapp-app-vs-api.webp',
			'image_alt' => 'Cover image reading WhatsApp Business App vs WhatsApp Business API: Which One Does Your Indian Business Need?, on a dark green Talk AI Pilot background',
			'keywords' => 'whatsapp business api india, whatsapp business app vs api, whatsapp business api for small business, whatsapp api chatbot india, how to get whatsapp business api, whatsapp automation for small business',
			'body_view' => 'website/blog/articles/app_vs_api',
			'faqs' => array(
				array('q' => 'What is the difference between the WhatsApp Business App and API?', 'a' => 'The app is useful for manual replies. The API connects WhatsApp to software for permitted business messaging, chatbots and interactive forms.'),
				array('q' => 'Can I keep my existing number?', 'a' => 'Meta coexistence is available for eligible numbers through compatible onboarding. Confirm your account eligibility before changing setup.'),
				array('q' => 'What does Talk AI Pilot offer?', 'a' => 'WhatsApp AI Chatbot, WhatsApp Flows and WhatsApp Bulk Messaging for opted-in recipients.'),
			),
		),
		array(
			'slug' => 'whatsapp-chatbot-for-small-business-india',
			'title' => 'WhatsApp Chatbot for Small Business in India: A Practical Guide',
			'meta_title' => 'WhatsApp Chatbot for Small Business in India | Guide',
			'meta_description' => 'Practical WhatsApp chatbot guide for Indian small businesses: product FAQs, native WhatsApp Flows, regional languages and opt-in bulk messaging.',
			'excerpt' => 'Learn what to automate with a WhatsApp chatbot, when to use Flows, and how to send consent-based customer updates.',
			'date' => $date,
			'lastmod' => '2026-12-29',
			'date_label' => $dateLabel,
			'image' => 'assets/seo/blog-small-business.png?v=2',
			'image_webp' => 'assets/seo/blog-small-business.webp',
			'image_alt' => 'Cover image reading WhatsApp Chatbot for Small Business in India, on a dark green Talk AI Pilot background',
			'keywords' => 'whatsapp chatbot for small business, whatsapp ai chatbot india',
			'body_view' => 'website/blog/articles/small_business',
			'faqs' => array(
				array('q' => 'Does a small shop need a website?', 'a' => 'A customer can message your business on WhatsApp. Prepare accurate FAQs and discuss your account setup.'),
				array('q' => 'Which languages are supported?', 'a' => 'Talk AI Pilot supports Tamil, Tanglish and English chatbot conversations.'),
				array('q' => 'How do I send bulk messages?', 'a' => 'Use a relevant opted-in audience, approved templates as applicable, and respect opt-outs.'),
			),
		),
		array(
			'slug' => 'whatsapp-orders-and-upi-payments',
			'title' => 'WhatsApp Order Enquiries and UPI: Keep Payment Verification Separate',
			'meta_title' => 'WhatsApp Order Enquiries & UPI Verification | Guide',
			'meta_description' => 'Educational guide: collect structured order enquiries on WhatsApp and independently verify UPI payments. Talk AI Pilot does not provide payment processing.',
			'excerpt' => 'Collect product preferences, review the order enquiry and verify payments separately with your own payment provider.',
			'date' => $date,
			'lastmod' => '2026-12-29',
			'date_label' => $dateLabel,
			'image' => 'assets/seo/blog-upi-payments.png?v=3',
			'image_webp' => 'assets/seo/blog-upi-payments.webp?v=3',
			'image_alt' => 'Illustration reading WhatsApp order enquiries and separate payment verification',
			'keywords' => 'WhatsApp order enquiry, WhatsApp Flow product enquiry, UPI payment verification',
			'body_view' => 'website/blog/articles/upi_payments',
			'faqs' => array(
				array('q' => 'Can Talk AI Pilot process UPI payments?', 'a' => 'No. Talk AI Pilot currently provides AI Chatbot, WhatsApp Flows and Bulk Messaging, not payment processing or invoicing.'),
				array('q' => 'What should an order enquiry contain?', 'a' => 'Item, quantity, variant and contact preference, with actual availability and total confirmed by the business.'),
				array('q' => 'How should a business verify payment?', 'a' => 'Check the transaction in the business’s own bank or payment-provider dashboard before dispatch.'),
			),
		),
		array(
			'slug' => 'tamil-whatsapp-chatbot',
			'title' => 'Tamil WhatsApp Chatbot: Sell to Customers in Tamil and Tanglish',
			'meta_title' => 'Tamil WhatsApp Chatbot for Tamil Nadu Shops | Guide',
			'meta_description' => 'Tamil and Tanglish WhatsApp AI chatbot guide: sample customer questions, product details, structured WhatsApp Flows and opt-in messages.',
			'excerpt' => 'Learn how to answer Tamil and Tanglish customer questions clearly and collect structured product preferences in WhatsApp.',
			'date' => $date,
			'date_label' => $dateLabel,
			'image' => 'assets/seo/blog-tamil.png?v=2',
			'image_webp' => 'assets/seo/blog-tamil.webp',
			'image_alt' => 'Cover image reading Tamil WhatsApp Chatbot for Tamil and Tanglish, on a dark green Talk AI Pilot background',
			'keywords' => 'tamil whatsapp chatbot, whatsapp chatbot tamil nadu',
			'body_view' => 'website/blog/articles/tamil',
			'faqs' => array(
				array('q' => 'What is Tanglish?', 'a' => 'Tanglish is Tamil written using English letters, such as indha colour iruka.'),
				array('q' => 'Can customers message in Tamil script?', 'a' => 'Talk AI Pilot supports Tamil, Tanglish and English chatbot conversations. Test your own business questions in a demo.'),
				array('q' => 'Should product codes be translated?', 'a' => 'Keep exact codes, names and sizes as printed, and explain the response in the customer’s language.'),
			),
		),

	);
}

function site_blog_find($slug)
{
	$slug = strtolower(trim((string) $slug));
	foreach (site_blog_posts() as $post) {
		if ($post['slug'] === $slug) {
			return $post;
		}
	}
	return null;
}

function site_blog_others($slug)
{
	$others = array();
	foreach (site_blog_posts() as $post) {
		if ($post['slug'] !== $slug) {
			$others[] = $post;
		}
	}
	return $others;
}

function site_blog_seo_extra(array $post)
{
	return array(
		'path' => 'blog/'.$post['slug'],
		'title' => $post['meta_title'],
		'description' => $post['meta_description'],
		'keywords' => $post['keywords'],
		'image' => $post['image'],
		'image_alt' => $post['image_alt'],
		'og_type' => 'article',
		'published' => $post['date'],
		'json_ld' => site_blog_json_ld($post),
	);
}

function site_blog_json_ld(array $post)
{
	$orgId = site_seo_origin().'/#organization';
	$siteId = site_seo_origin().'/#website';
	$url = site_seo_url('blog/'.$post['slug']);
	$image = site_seo_url($post['image']);

	$faqEntities = array();
	foreach ($post['faqs'] as $faq) {
		$faqEntities[] = array(
			'@type' => 'Question',
			'name' => $faq['q'],
			'acceptedAnswer' => array(
				'@type' => 'Answer',
				'text' => $faq['a'],
			),
		);
	}

	$graph = array(
		site_seo_organization($orgId),
		array(
			'@type' => 'WebSite',
			'@id' => $siteId,
			'name' => 'Talk AI Pilot',
			'url' => site_seo_origin().'/',
			'inLanguage' => 'en-IN',
			'publisher' => array('@id' => $orgId),
		),
		array(
			'@type' => 'WebPage',
			'@id' => $url.'#webpage',
			'url' => $url,
			'name' => $post['meta_title'],
			'description' => $post['meta_description'],
			'inLanguage' => 'en-IN',
			'isPartOf' => array('@id' => $siteId),
			'primaryImageOfPage' => array(
				'@type' => 'ImageObject',
				'url' => $image,
				'width' => 1200,
				'height' => 630,
			),
		),
		array(
			'@type' => 'BlogPosting',
			'@id' => $url.'#article',
			'mainEntityOfPage' => array('@id' => $url.'#webpage'),
			'headline' => $post['title'],
			'description' => $post['meta_description'],
			'datePublished' => $post['date'],
			'dateModified' => isset($post['lastmod']) ? $post['lastmod'] : $post['date'],
			'inLanguage' => 'en-IN',
			'image' => array(
				'@type' => 'ImageObject',
				'url' => $image,
				'width' => 1200,
				'height' => 630,
			),
			'author' => array(
				'@type' => 'Organization',
				'@id' => $orgId,
				'name' => 'Talk AI Pilot',
			),
			'publisher' => array(
				'@type' => 'Organization',
				'@id' => $orgId,
				'name' => 'Talk AI Pilot',
			),
		),
		array(
			'@type' => 'BreadcrumbList',
			'@id' => $url.'#breadcrumbs',
			'itemListElement' => array(
				array(
					'@type' => 'ListItem',
					'position' => 1,
					'name' => 'Home',
					'item' => site_seo_origin().'/',
				),
				array(
					'@type' => 'ListItem',
					'position' => 2,
					'name' => 'Blog',
					'item' => site_seo_url('blog'),
				),
				array(
					'@type' => 'ListItem',
					'position' => 3,
					'name' => $post['title'],
					'item' => $url,
				),
			),
		),
		array(
			'@type' => 'FAQPage',
			'@id' => $url.'#faq',
			'url' => $url,
			'inLanguage' => 'en-IN',
			'mainEntity' => $faqEntities,
		),
	);

	$json = json_encode(
		array('@context' => 'https://schema.org', '@graph' => $graph),
		JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_PRETTY_PRINT
	);
	return $json === false ? '{}' : $json;
}
