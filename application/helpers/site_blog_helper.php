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
			'slug' => 'whatsapp-chatbot-for-wholesalers-india',
			'title' => 'WhatsApp Chatbot for Wholesalers in India: Price Lists and Quote Enquiries',
			'meta_title' => 'WhatsApp Chatbot for Wholesalers in India | Talk AI Pilot',
			'meta_description' => 'Help dealers find product details, approved price lists and minimum quantities on WhatsApp, capture quote enquiries and follow up with consent.',
			'excerpt' => 'Prepare approved wholesale prices, collect item and quantity requests inside WhatsApp and confirm quotations with your sales team.',
			'date' => '2027-01-05',
			'lastmod' => '2027-01-05',
			'date_label' => '5 January 2027',
			'image' => 'assets/seo/blog-whatsapp-chatbot-for-wholesalers-india.png',
			'image_webp' => 'assets/seo/blog-whatsapp-chatbot-for-wholesalers-india.webp',
			'image_alt' => 'Illustrated wholesale enquiry workflow: product information, WhatsApp quote request and staff confirmation',
			'keywords' => 'WhatsApp chatbot for wholesalers India, WhatsApp price list enquiries, WhatsApp Flows for wholesale quotations, distributor WhatsApp automation',
			'body_view' => 'website/blog/articles/wholesale_quote_enquiry',
			'faqs' => array(
				array(
					'q' => 'Can a WhatsApp chatbot answer wholesale pricing questions?',
					'a' => 'It can use the business information it has been configured to access. Only approved and applicable rates should be shared. Make sure outdated or customer-specific prices go to an authorized member of the sales team.',
				),
				array(
					'q' => 'Does WhatsApp Flows place my order automatically?',
					'a' => 'A Flow can capture item, quantity and other request details. Order acceptance, stock reservation, payment and invoice generation require a separately verified workflow and should not be assumed.',
				),
				array(
					'q' => 'Can I use my existing Excel price list?',
					'a' => 'Bring a small fictional or redacted sample to the demo so the team can assess the format and update process. The source and synchronization requirements need to be confirmed for your setup.',
				),
				array(
					'q' => 'Can I broadcast the new price list to every retailer?',
					'a' => 'Only send appropriate approved templates to contacts who have given permission for the relevant messages. Respect opt-outs and Meta\'s rules.',
				),
				array(
					'q' => 'Is a Tamil or Tanglish chatbot useful for distributors in Tamil Nadu?',
					'a' => 'Yes, customers may prefer to ask product questions in their usual language. Test the actual responses using your common product names, units and regional phrasing before publishing the chatbot.',
				),
			),
		),
		array(
			'slug' => 'whatsapp-chatbot-cost-india',
			'title' => 'WhatsApp Chatbot Cost in India: What Businesses Should Budget',
			'meta_title' => 'WhatsApp Chatbot Cost in India | Talk AI Pilot',
			'meta_description' => 'Estimate WhatsApp chatbot costs in India: understand platform, message and AI fees, compare quotes, and budget for Flows and opted-in campaigns.',
			'excerpt' => 'Compare the five costs behind a WhatsApp chatbot quote, estimate your monthly message categories and plan the right workflow before buying.',
			'date' => '2027-01-04',
			'lastmod' => '2027-01-04',
			'date_label' => '4 January 2027',
			'image' => 'assets/seo/blog-whatsapp-chatbot-cost-india.png',
			'image_webp' => 'assets/seo/blog-whatsapp-chatbot-cost-india.webp',
			'image_alt' => 'Illustrated WhatsApp chatbot budget checklist for platform, delivered messages, AI usage and setup costs',
			'keywords' => 'WhatsApp chatbot cost India, WhatsApp bot cost, WhatsApp Business API pricing India, WhatsApp chatbot pricing, WhatsApp Flows and messaging budget',
			'body_view' => 'website/blog/articles/whatsapp_chatbot_cost',
			'faqs' => array(
				array(
					'q' => 'How much does a WhatsApp chatbot cost per month in India?',
					'a' => 'The total depends on the plan, delivered messages, AI usage, configuration and applicable taxes. Request a breakdown for your actual volumes rather than relying on a generic price.',
				),
				array(
					'q' => 'Does Meta charge for incoming WhatsApp messages?',
					'a' => 'Meta does not bill messages that customers send to businesses on the WhatsApp Business Platform. Software-provider charges may still apply.',
				),
				array(
					'q' => 'Does a chatbot include WhatsApp Flows and bulk messaging?',
					'a' => 'Not necessarily. Check the plan and how each function is configured. Marketing messages must be suitable for opted-in recipients and approved where necessary.',
				),
				array(
					'q' => 'Are all WhatsApp replies free?',
					'a' => 'No. Ordinary service messages have a monthly allowance and charges can apply beyond it. Utility templates and Meta Business Agent responses have different billing rules.',
				),
				array(
					'q' => 'Is the cheapest WhatsApp plan always best?',
					'a' => 'No. Choose a plan based on the workflows your staff actually need, the total cost at your expected volume and whether it can help you capture and qualify enquiries.',
				),
			),
		),
		array(
			'slug' => 'whatsapp-chatbot-for-salons-tamil-nadu',
			'title' => 'WhatsApp Chatbot for Salons in Tamil Nadu: Appointment Enquiry Guide',
			'meta_title' => 'WhatsApp Chatbot for Salons in Tamil Nadu | Talk AI Pilot',
			'meta_description' => 'Help your salon answer Tamil and English WhatsApp enquiries, collect appointment preferences through Flows and send offers to opted-in customers.',
			'excerpt' => 'A practical salon enquiry Flow with Tamil, Tanglish and English replies, staff-confirmed appointments and permission-based updates.',
			'date' => '2027-01-03',
			'lastmod' => '2027-01-03',
			'date_label' => '3 January 2027',
			'image' => 'assets/seo/blog-whatsapp-chatbot-salons-tamil-nadu.png',
			'image_webp' => 'assets/seo/blog-whatsapp-chatbot-salons-tamil-nadu.webp',
			'image_alt' => 'Illustration of a salon appointment enquiry workflow: choose service, share preferred time and wait for staff confirmation',
			'keywords' => 'WhatsApp chatbot for salons Tamil Nadu, WhatsApp Flows for salon bookings, Tamil beauty parlour chatbot, bridal makeup enquiry form',
			'body_view' => 'website/blog/articles/salon_appointment_enquiry',
			'faqs' => array(
				array(
					'q' => 'Can a WhatsApp chatbot confirm salon appointments automatically?',
					'a' => 'It can help collect the request. Live reservation requires a reliable calendar or availability integration and validation. Start with staff confirmation unless that integration has been verified for your salon.',
				),
				array(
					'q' => 'Can customers enquire in Tamil or Tanglish?',
					'a' => 'Talk AI Pilot supports Tamil, Tanglish and English enquiries. Prepare approved service information and test realistic messages in all three before going live.',
				),
				array(
					'q' => 'Does a salon need a separate booking app for its customers?',
					'a' => 'A native WhatsApp Flow can gather preferences inside WhatsApp. The salon can check its existing diary before confirming. A separate live scheduling integration is not assumed.',
				),
				array(
					'q' => 'Can I send new-service offers to all customers who booked?',
					'a' => 'No. Send promotional messages only to customers who have given appropriate permission, follow approved template requirements, and honour opt-outs.',
				),
				array(
					'q' => 'What would a Talk AI Pilot demo show?',
					'a' => 'Ask to see a sample service enquiry, a native appointment-request Flow, and permission-based bulk messaging using fictional customer details. Discuss any integration requirements with the team.',
				),
			),
		),
		array(
			'slug' => 'whatsapp-chatbot-for-jewellery-shops-tamil-nadu',
			'title' => 'WhatsApp Chatbot for Jewellery Shops in Tamil Nadu: A Practical Guide',
			'meta_title' => 'WhatsApp Chatbot for Jewellery Shops | Tamil Nadu',
			'meta_description' => 'Learn to handle jewellery enquiries in Tamil, capture bridal visit requests with WhatsApp Flows and send consent-based collection updates.',
			'excerpt' => 'Turn jewellery enquiries into staff-confirmed showroom visits with accurate replies, a short bridal enquiry Flow and relevant opt-in updates.',
			'date' => '2027-01-01',
			'lastmod' => '2027-01-01',
			'date_label' => '1 January 2027',
			'image' => 'assets/seo/blog-whatsapp-chatbot-jewellery-tamil-nadu.png',
			'image_webp' => 'assets/seo/blog-whatsapp-chatbot-jewellery-tamil-nadu.webp',
			'image_alt' => 'Illustration of a jewellery showroom enquiry: jewellery preferences, WhatsApp Flow request and staff confirmation',
			'keywords' => 'WhatsApp chatbot for jewellery shops, WhatsApp chatbot jewellery showroom Tamil Nadu, WhatsApp bridal enquiry form, WhatsApp jewellery marketing Chennai',
			'body_view' => 'website/blog/articles/jewellery_showroom',
			'faqs' => array(
				array(
					'q' => 'Can a WhatsApp chatbot tell customers today\'s gold rate?',
					'a' => 'Only use a current, approved and time-stamped source. If the rate is unavailable or stale, ask showroom staff to confirm it. A rate alone is not a final jewellery quote.',
				),
				array(
					'q' => 'What should a bridal enquiry Flow ask for?',
					'a' => 'Ask about occasion, piece type, style, optional budget range and preferred visit or callback. Keep the form short and do not collect identity or bank documents for a routine enquiry.',
				),
				array(
					'q' => 'Does a submitted WhatsApp Flow reserve a showroom appointment?',
					'a' => 'Not by itself. Unless a verified booking integration reserves availability, the submission is a request that showroom staff must confirm.',
				),
				array(
					'q' => 'Can we send new collection offers to all previous buyers?',
					'a' => 'No. Send relevant promotions only to recipients who opted in, use appropriate approved templates where required and honour opt-out requests.',
				),
				array(
					'q' => 'Can Talk AI Pilot reply to jewellery questions in Tamil?',
					'a' => 'Talk AI Pilot supports Tamil, Tanglish and English. Prepare approved showroom information, test replies in each language and direct uncertain price or availability queries to staff.',
				),
			),
		),
		array(
			'slug' => 'whatsapp-flows-real-estate-site-visits-chennai',
			'title' => 'WhatsApp Flows for Real Estate Site Visits in Chennai: A Practical Guide',
			'meta_title' => 'WhatsApp Flows for Real Estate Site Visits | Chennai',
			'meta_description' => 'Learn how Chennai builders and property agents use WhatsApp Flows for site-visit requests, Tamil chatbot replies and opt-in follow-up. See a sample enquiry form.',
			'excerpt' => 'Build a useful property enquiry Flow, collect site-visit preferences and measure confirmed visits without cold messaging or paid ads.',
			'date' => '2026-12-31',
			'lastmod' => '2026-12-31',
			'date_label' => '31 December 2026',
			'image' => 'assets/seo/blog-whatsapp-flows-real-estate-chennai.png',
			'image_webp' => 'assets/seo/blog-whatsapp-flows-real-estate-chennai.webp',
			'image_alt' => 'Illustrated site visit request workflow for real estate teams: property enquiry, preferred date and staff confirmation',
			'keywords' => 'WhatsApp Flows for real estate Chennai, WhatsApp site visit request, WhatsApp chatbot for real estate Tamil Nadu, property lead qualification',
			'body_view' => 'website/blog/articles/real_estate_site_visits',
			'faqs' => array(
				array(
					'q' => 'Can a WhatsApp Flow confirm a property site visit automatically?',
					'a' => 'A Flow can collect the preferred date and time. Unless you have verified live availability and a suitable booking integration, treat the submission as a request that staff must confirm.',
				),
				array(
					'q' => 'What information should a real estate enquiry Flow collect?',
					'a' => 'Start with the preferred project or area, property type, broad budget and visit or callback preference. Collect only what your team needs and avoid asking for identity or banking documents.',
				),
				array(
					'q' => 'Can I use a WhatsApp chatbot for Tamil and Tanglish property enquiries?',
					'a' => 'Yes. Talk AI Pilot supports Tamil, Tanglish and English. Test the common questions in all three and send uncertain prices, availability or legal questions to staff.',
				),
				array(
					'q' => 'Can I send project updates to every old property enquiry?',
					'a' => 'No. Send relevant updates only to recipients who opted in, use the appropriate approved template where required, and honour opt-out requests.',
				),
				array(
					'q' => 'How should a builder measure the success of a site-visit Flow?',
					'a' => 'Compare unique enquiries, usable Flow submissions, confirmed appointments and attended visits. Count each stage separately; a submitted form does not mean the person visited or purchased.',
				),
			),
		),
		array(
			'slug' => 'whatsapp-bulk-messaging-for-retailers-india',
			'title' => 'WhatsApp Bulk Messaging for Indian Retailers: A Practical Guide',
			'meta_title' => 'WhatsApp Bulk Messaging for Retailers | Talk AI Pilot',
			'meta_description' => 'Plan permission-based WhatsApp bulk messaging in India, from customer opt-ins and approved templates to festival campaigns, replies and qualified enquiries.',
			'excerpt' => 'Plan a relevant WhatsApp campaign for opted-in shoppers, choose the right template and measure replies and enquiries rather than message volume.',
			'date' => '2026-12-30',
			'lastmod' => '2027-01-01',
			'date_label' => '30 December 2026',
			'image' => 'assets/seo/blog-whatsapp-bulk-messaging-retailers.png',
			'image_webp' => 'assets/seo/blog-whatsapp-bulk-messaging-retailers.webp',
			'image_alt' => 'WhatsApp bulk messaging campaign checklist: customer permission, relevant offer and enquiry follow-up',
			'keywords' => 'WhatsApp bulk messaging India, WhatsApp bulk messaging for retailers, WhatsApp marketing opt-in, Tamil Nadu WhatsApp campaign',
			'body_view' => 'website/blog/articles/whatsapp_bulk_messaging_retailers',
			'faqs' => array(
				array(
					'q' => 'Can I send bulk WhatsApp messages to purchased contact lists?',
					'a' => 'No. Send relevant business messages only to people who have given appropriate permission. A public phone number, purchase history or approved template is not a substitute for consent.',
				),
				array(
					'q' => 'Do promotional WhatsApp bulk messages need an approved template?',
					'a' => 'Use a marketing message template approved by Meta when initiating promotional messages outside the customer service window. Follow the applicable rules and honor recipient preferences.',
				),
				array(
					'q' => 'Can I invite shoppers to fill in a WhatsApp Flow?',
					'a' => 'Yes. Where the approved message and Flow support it, invite opted-in shoppers to open a relevant enquiry form. Staff should confirm requests before promising fulfilment.',
				),
				array(
					'q' => 'How can a retailer measure WhatsApp campaign results?',
					'a' => 'Track delivered messages, replies, qualified enquiries, confirmed orders, opt-outs and attributable campaign costs separately. A delivered message is not a lead or a sale.',
				),
			),
		),
		array(
			'slug' => 'whatsapp-flows-lead-capture-india',
			'title' => 'WhatsApp Flows for Lead Capture in India: A Practical Guide',
			'meta_title' => 'WhatsApp Flows for Lead Capture in India | Talk AI Pilot',
			'meta_description' => 'Learn to use WhatsApp Flows for qualified enquiries, callback requests and appointments in India, with chatbot and consent-based campaign examples.',
			'excerpt' => 'Design a short enquiry Flow for a boutique, property team or training centre, then measure submissions and qualified leads.',
			'date' => '2026-12-30',
			'lastmod' => '2026-12-30',
			'date_label' => '30 December 2026',
			'image' => 'assets/seo/blog-whatsapp-flows-lead-capture.png',
			'image_webp' => 'assets/seo/blog-whatsapp-flows-lead-capture.webp',
			'image_alt' => 'WhatsApp Flows for lead capture in India: short enquiry form and staff follow-up',
			'keywords' => 'WhatsApp Flows for lead capture, WhatsApp lead generation India, WhatsApp enquiry form, WhatsApp Flows appointment requests',
			'body_view' => 'website/blog/articles/whatsapp_flows_lead_capture',
			'faqs' => array(
				array(
					'q' => 'What is the difference between a WhatsApp chatbot and a WhatsApp Flow?',
					'a' => 'A chatbot answers conversational questions. A Flow collects structured information in a short interactive experience. A business can use both, with staff confirming requests when necessary.',
				),
				array(
					'q' => 'Can I use a WhatsApp Flow for appointment requests?',
					'a' => 'Yes. A Flow can collect the preferred service, date and time. Unless availability is confirmed by the business, treat the submission as a request, not a confirmed appointment.',
				),
				array(
					'q' => 'Can I send a WhatsApp Flow to a list of new prospects?',
					'a' => 'Only contact recipients who have agreed to receive appropriate business messages. Use the correct approved template when required and honor opt-outs. An approved template does not grant consent.',
				),
				array(
					'q' => 'How do I measure leads from a WhatsApp Flow?',
					'a' => 'Count completed submissions, then separately record the enquiries your team qualifies and the appointments or sales it confirms. Do not count every submission as a sale.',
				),
			),
		),
		array(
			'slug' => 'whatsapp-business-app-vs-api-india',
			'title' => 'WhatsApp Business App vs WhatsApp Business API: Which One Does Your Indian Business Need?',
			'meta_title' => 'WhatsApp Business App vs API in India | Talk AI Pilot',
			'meta_description' => 'Simple guide for Indian shop owners: the difference between the WhatsApp Business App and the API, when to switch, and how an AI chatbot fits in.',
			'excerpt' => 'What the free Business App is good at, when a shop in India should move to the WhatsApp Business API, and where an AI chatbot fits.',
			'date' => '2026-12-10',
			'lastmod' => '2027-01-04',
			'date_label' => '10 December 2026',
			'image' => 'assets/seo/blog-whatsapp-app-vs-api.png?v=1',
			'image_webp' => 'assets/seo/blog-whatsapp-app-vs-api.webp',
			'image_alt' => 'Cover image reading WhatsApp Business App vs WhatsApp Business API: Which One Does Your Indian Business Need?, on a dark green Talk AI Pilot background',
			'keywords' => 'whatsapp business api india, whatsapp business app vs api, whatsapp business api for small business, whatsapp api chatbot india, how to get whatsapp business api, whatsapp automation for small business',
			'body_view' => 'website/blog/articles/app_vs_api',
			'faqs' => array(
				array(
					'q' => 'What is the difference between the WhatsApp Business App and the API?',
					'a' => 'The Business App has built-in customer communication tools, including native AI where available. The Cloud API connects your business number to software for workflows such as AI replies, interactive WhatsApp Flows and approved message templates. Choose based on your needs and account eligibility.',
				),
				array(
					'q' => 'Can I keep my existing WhatsApp Business number when connecting the API?',
					'a' => 'Eligible businesses can use Meta coexistence to keep the Business App and Cloud API on the same number through a compatible onboarding flow. Confirm eligibility, supported app features, chat history options and charges with your provider before changing your account.',
				),
				array(
					'q' => 'How do I get the WhatsApp Business API in India?',
					'a' => 'Confirm ownership of your Meta business portfolio and the phone number, check whether coexistence is appropriate, and onboard through a compatible official provider. Test incoming messages and templates before launching a campaign. Talk AI Pilot can discuss the setup for your business.',
				),
				array(
					'q' => 'Does the WhatsApp Business API include the green tick?',
					'a' => 'No. Connecting the Cloud API does not automatically give you a verified badge. Meta offers verification products for eligible businesses, including Meta Verified or Meta One where available. Their requirements and charges are separate, and the badge is not guaranteed by a provider.',
				),
				array(
					'q' => 'How much does the WhatsApp Business API cost?',
					'a' => 'Meta charges according to delivered message category and recipient market; service-message allowances may apply and Meta Business Agent replies are priced using tokens. Check the current Meta pricing documentation and the separate software subscription before you connect your number.',
				),
				array(
					'q' => 'Can a small shop use a WhatsApp chatbot without a website?',
					'a' => 'Yes. Start with accurate business information, routine questions, a WhatsApp number and a human contact. If you need more structured details, use a Flow and ask staff to verify the enquiry before confirming any appointment or order.',
				),
			),
		),
		array(
			'slug' => 'whatsapp-chatbot-for-small-business-india',
			'title' => 'WhatsApp Chatbot for Small Business in India: A Practical Guide',
			'meta_title' => 'WhatsApp Chatbot for Small Business in India | Guide',
			'meta_description' => 'WhatsApp chatbot guide for small businesses in India: answer routine enquiries, collect details through WhatsApp Flows and run permission-based campaigns.',
			'excerpt' => 'A practical first-week plan for WhatsApp replies, enquiry forms and opted-in customer updates.',
			'date' => $date,
			'lastmod' => '2026-12-31',
			'date_label' => $dateLabel,
			'image' => 'assets/seo/blog-small-business.png?v=2',
			'image_webp' => 'assets/seo/blog-small-business.webp',
			'image_alt' => 'Cover image reading WhatsApp Chatbot for Small Business in India, on a dark green Talk AI Pilot background',
			'keywords' => 'whatsapp chatbot for small business, whatsapp ai chatbot india',
			'body_view' => 'website/blog/articles/small_business',
			'faqs' => array(
				array(
					'q' => 'Does a small shop need a website before using a WhatsApp chatbot?',
					'a' => 'No. Customers can use WhatsApp; prepare accurate business facts, short answers to common questions and a human contact for matters that need a person.',
				),
				array(
					'q' => 'Is this connected to official WhatsApp?',
					'a' => 'Talk AI Pilot connects through the official WhatsApp Cloud API. Customers message your business number. It is not a tool that controls a personal WhatsApp account by scanning a screen.',
				),
				array(
					'q' => 'Which languages can the bot reply in?',
					'a' => 'Tamil, Tanglish and English. Test how the chatbot responds to the language your customers use.',
				),
				array(
					'q' => 'Can I send promotions to everyone who enquires?',
					'a' => 'No. Ask for appropriate opt-in, use approved templates when required and honour opt-out requests. A previous enquiry is not permission for future promotions.',
				),
				array(
					'q' => 'How should I choose a plan?',
					'a' => 'Compare the current plans on the pricing page according to your workflow. Meta WhatsApp messaging and applicable AI usage charges are separate.',
				),
			),
		),
		array(
			'slug' => 'whatsapp-orders-and-upi-payments',
			'title' => 'How to Take Orders and UPI Payments on WhatsApp Automatically',
			'meta_title' => 'Take Orders and UPI Payments on WhatsApp | Guide',
			'meta_description' => 'How a WhatsApp order bot shows price and stock, builds a cart, and sends a Razorpay UPI link for GPay, PhonePe or Paytm, plus a PDF invoice and delivery update.',
			'excerpt' => 'Show the product, confirm the cart, send one UPI payment link, and follow with an invoice and a delivery update without retyping the bill.',
			'date' => $date,
			'lastmod' => '2026-12-29',
			'date_label' => $dateLabel,
			'image' => 'assets/seo/blog-upi-payments.png?v=2',
			'image_webp' => 'assets/seo/blog-upi-payments.webp',
			'image_alt' => 'Cover image reading Orders and UPI Payments on WhatsApp, on a dark green Talk AI Pilot background',
			'keywords' => 'whatsapp order bot, whatsapp payment link, upi payment on whatsapp',
			'body_view' => 'website/blog/articles/upi_payments',
			'faqs' => array(
				array(
					'q' => 'Can a customer pay with GPay, PhonePe, or Paytm from the chat?',
					'a' => 'The bot sends a Razorpay payment link in the WhatsApp chat. The customer opens it and pays by UPI in GPay, PhonePe, or Paytm, or by another method the link offers. The payment page is Razorpay. The result comes back to the order.',
				),
				array(
					'q' => 'Does the bot show whether an item is in stock?',
					'a' => 'Yes. It can show the product with its price and stock, and the customer can add it to a cart in the same WhatsApp chat.',
				),
				array(
					'q' => 'When should a person take over an order chat?',
					'a' => 'Hand the chat to a person for a custom request, a complaint, a payment that does not match the order, or any time the customer asks to talk to someone. The person sees the messages already sent.',
				),
				array(
					'q' => 'Can the customer get an invoice on WhatsApp?',
					'a' => 'After payment, the bot can send a PDF invoice in the chat. It can also send a delivery update when the order moves.',
				),
			),
		),
		array(
			'slug' => 'tamil-whatsapp-chatbot',
			'title' => 'Tamil WhatsApp Chatbot: Sell to Customers in Tamil and Tanglish',
			'meta_title' => 'Tamil WhatsApp Chatbot for Tamil Nadu Shops | Guide',
			'meta_description' => 'Tamil WhatsApp chatbot for Tamil Nadu shops. Test Tamil, Tanglish and English replies, capture enquiries with Flows and send opted-in customer updates.',
			'excerpt' => 'Test Tamil, Tanglish and English replies for your shop, collect enquiries with WhatsApp Flows and send relevant updates to opted-in customers.',
			'date' => $date,
			'lastmod' => '2026-12-30',
			'date_label' => $dateLabel,
			'image' => 'assets/seo/blog-tamil.png?v=2',
			'image_webp' => 'assets/seo/blog-tamil.webp',
			'image_alt' => 'Cover image reading Tamil WhatsApp Chatbot for Tamil and Tanglish, on a dark green Talk AI Pilot background',
			'keywords' => 'tamil whatsapp chatbot, whatsapp chatbot tamil nadu',
			'body_view' => 'website/blog/articles/tamil',
			'faqs' => array(
				array(
					'q' => 'What is Tanglish in a WhatsApp chat?',
					'a' => 'Tanglish is Tamil written in English letters. A customer might type "indha colour iruka" or "size M available ah" instead of Tamil script. A Tamil WhatsApp chatbot should understand both.',
				),
				array(
					'q' => 'Do I need a separate WhatsApp number for Tamil?',
					'a' => 'No. A chatbot on one WhatsApp business number can support Tamil, Tanglish and English. Test the same questions in each language before launch.',
				),
				array(
					'q' => 'Should product names be translated into Tamil?',
					'a' => 'Keep the product name, size and code as printed on the label. Explain verified price and product information in Tamil or Tanglish, and have staff confirm anything uncertain.',
				),
				array(
					'q' => 'How can I collect more enquiry details in a Tamil chat?',
					'a' => 'A WhatsApp Flow can ask for a few structured details, such as design, size and preferred callback, so your team can follow up. Test the prompts with real wording and confirm enquiries before accepting orders.',
				),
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
