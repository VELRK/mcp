<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Marketing_site extends CI_Controller {

    private function render(array $data): void {
        $this->load->view('website/marketing_page', $data);
    }

    public function platform(): void {
        $this->render([
            'active' => 'platform', 'seo_key' => 'platform',
            'eyebrow' => 'Three WhatsApp products',
            'title' => 'WhatsApp AI Chatbot, Flows and Bulk Messaging',
            'lead' => 'Choose a focused WhatsApp product for your business: AI customer replies, interactive enquiry forms, or consent-based messaging campaigns.',
            'sections' => [
                ['WhatsApp AI Chatbot', 'Help customers get answers to everyday product, service and FAQ questions using your business information.', ['Tamil, Tanglish and English enquiries', 'Price, size, colour and availability questions', 'Set rules for questions your team must confirm'], 'whatsapp-ai-chatbot'],
                ['WhatsApp Flows', 'Use native interactive forms in WhatsApp to collect structured information without a long back-and-forth chat.', ['Product enquiries and customer preferences', 'Appointment or site-visit requests', 'Registration and feedback forms', 'A submitted request does not confirm a booking'], 'whatsapp-flows'],
                ['WhatsApp Bulk Messaging', 'Share relevant business updates or offers with customers who have opted in. Use WhatsApp templates as required by Meta.', ['New collections and seasonal announcements', 'Consent-based recipient lists', 'Relevant language and message frequency', 'Respect opt-outs and account messaging limits'], 'whatsapp-bulk-messaging']
            ],
            'steps_title' => 'Choose the right product for your business',
            'steps' => [
                ['AI Chatbot', 'When customers ask the same questions repeatedly.'],
                ['WhatsApp Flows', 'When your team needs consistent, structured details.'],
                ['Bulk Messaging', 'When opted-in customers want updates about your business.']
            ],
            'service_outcomes' => [['Useful replies', 'Prepare accurate answers before enabling chatbot replies.'], ['Structured requests', 'Collect only what your team needs to follow up.'], ['Relevant campaigns', 'Respect your customers’ permission and preferences.']]
        ]);
    }


    public function flows(): void {
        $this->render([
            'active' => 'platform', 'seo_key' => 'flows',
            'eyebrow' => 'Native forms inside WhatsApp',
            'title' => 'WhatsApp Flows for Customer Enquiries in India',
            'lead' => 'Turn repeated questions and lengthy chats into a structured enquiry form inside WhatsApp. Talk AI Pilot helps retail and service businesses collect the details their team needs to respond.',
            'section_title' => 'Three practical WhatsApp Flow examples',
            'sections' => [
                ['Boutique product enquiry', 'Let shoppers select the kind of item they are interested in, then share their preferences so your team can respond with relevant options.', ['Item category such as saree or kurti', 'Preferred colour, size and budget range', 'Optional notes for your team']],
                ['Bakery custom cake enquiry', 'Ask the same useful questions once rather than across several messages. The baker reviews the request and confirms feasibility, price and availability separately.', ['Event date and serving size', 'Flavour and design preferences', 'Pickup or delivery preference']],
                ['Property site visit request', 'Collect a buyer’s preferred project or location, budget range and possible visit dates. Your sales team can contact the buyer to arrange an actual appointment.', ['Preferred property type or project', 'Preferred visit date and time', 'Contact and follow-up preference']]
            ],
            'steps_title' => 'How to prepare a WhatsApp Flow',
            'steps' => [
                ['Map the enquiry', 'Choose the few questions your team genuinely needs. Keep the form short and avoid collecting unnecessary sensitive information.'],
                ['Prepare the form', 'Discuss the screens, fields, labels, required answers and confirmation message. Test the customer experience before publishing.'],
                ['Share and follow up', 'Use a supported WhatsApp message or approved template where required. A submitted Flow is a request, not a confirmed purchase or appointment.']
            ],
            'questions' => [
                ['Do customers need to visit a separate website?', 'WhatsApp Flows present interactive forms within supported WhatsApp experiences. Eligibility and availability depend on your Meta setup.'],
                ['Can I use a Flow for event registrations or customer feedback?', 'Yes. Plan relevant fields, clear instructions and a confirmation message that tells the customer what happens next.'],
                ['Does a Flow automatically confirm an appointment?', 'Not by itself. Your team should confirm availability separately. Talk AI Pilot does not provide a CRM or payment processing.'],
                ['What does it cost?', 'Request a quote for your form requirements. Applicable WhatsApp messaging charges are billed separately according to Meta’s pricing.']
            ],
            'resources' => [['WhatsApp Flows official overview', 'https://whatsappbusiness.com/products/whatsapp-flows/'], ['WhatsApp Business API setup', site_url('channels')], ['WhatsApp for boutiques', site_url('whatsapp-chatbot-for-boutiques')], ['WhatsApp for bakeries', site_url('whatsapp-chatbot-for-bakeries')], ['WhatsApp bulk messaging', site_url('whatsapp-bulk-messaging')]]
        ]);
    }

    public function bulk_messaging(): void {
        $this->render([
            'active' => 'platform', 'seo_key' => 'bulk_messaging',
            'eyebrow' => 'Responsible WhatsApp campaigns',
            'title' => 'WhatsApp Bulk Messaging Software for Indian Businesses',
            'lead' => 'Share business news, collection launches and relevant offers with customers who have agreed to receive WhatsApp messages. Discuss a consent-based campaign using the official WhatsApp Business Platform with Talk AI Pilot.',
            'section_title' => 'Useful campaigns for opted-in customers',
            'sections' => [
                ['Boutique collection announcements', 'Notify interested customers when a new saree, kurti or festive collection is ready. Make it clear which business is sending the message.', ['Invite customers to reply with preferences', 'Send in the language that suits your audience', 'Avoid frequent or irrelevant messages']],
                ['Bakery and local business updates', 'Share timely menu announcements, seasonal offers or changes to opening hours when customers have agreed to such updates.', ['Use relevant message content', 'Distinguish promotional messages from service updates', 'Give customers a straightforward way to opt out']],
                ['Local service campaigns', 'Share useful announcements with an audience that requested them. Invite interested recipients to ask a question or submit a WhatsApp Flow enquiry.', ['Use a list with recorded permission', 'Check that a template matches its intended purpose', 'Review delivery and opt-outs before the next campaign']]
            ],
            'steps_title' => 'Plan a consent-based bulk messaging campaign',
            'steps' => [
                ['Confirm permission', 'Start with customers who provided their number and consented to receive your WhatsApp messages. Do not use scraped, rented or purchased contact lists.'],
                ['Prepare the message', 'Choose relevant content and use an approved message template for business-initiated messages and outside the 24-hour customer service window.'],
                ['Review results', 'Start with a suitable audience and volume, respect opt-outs immediately, and review Meta delivery restrictions and message charges.']
            ],
            'questions' => [
                ['Can I send bulk messages to numbers I found online?', 'No. A publicly listed number is not permission to receive promotional WhatsApp messages. Obtain the recipient’s opt-in first.'],
                ['Can I send unlimited messages?', 'No. Meta’s messaging limits, template approval, quality signals and delivery rules apply. No provider can guarantee delivery or immunity from restrictions.'],
                ['Is bulk messaging free?', 'Ask for a software quote and review Meta’s current message charges, which depend on category and recipient market.'],
                ['Can customers reply or submit an enquiry?', 'Customers can reply in WhatsApp. You can also discuss a native WhatsApp Flow when you need structured enquiry details.']
            ],
            'resources' => [['WhatsApp Business Messaging Policy', 'https://whatsappbusiness.com/policy/'], ['Meta’s WhatsApp pricing', 'https://developers.facebook.com/documentation/business-messaging/whatsapp/pricing'], ['WhatsApp Business API setup', site_url('channels')], ['WhatsApp Flows for customer enquiries', site_url('whatsapp-flows')]]
        ]);
    }

    public function channels(): void {
        $this->render([
            'active' => 'channels', 'seo_key' => 'channels',
            'eyebrow' => 'Official WhatsApp Business Platform',
            'title' => 'WhatsApp Business API Setup in India',
            'lead' => 'Connect your business to WhatsApp Cloud API for AI chatbot replies, native WhatsApp Flows and consent-based bulk messaging. Onboarding and messaging limits depend on your Meta account.',
            'sections' => [
                ['Choose your WhatsApp number', 'Bring your current WhatsApp Business setup so we can discuss eligible onboarding options.', ['Meta account and business details', 'Business phone number eligibility', 'Existing Business App coexistence if supported']],
                ['AI chatbot and WhatsApp Flows', 'Test typical questions and a short form before using them with real customers.', ['Prepare current business FAQs', 'Choose useful enquiry fields', 'Confirm special requests with your team']],
                ['Bulk messaging with consent', 'Only message people who have opted in, using approved templates as applicable.', ['Follow Meta’s customer service window rules', 'Keep consent and opt-out records', 'Review account messaging limits and message charges']]
            ],
            'steps_title' => 'Prepare your WhatsApp Business setup',
            'steps' => [['Check eligibility', 'Discuss the current number and Meta account.'], ['Prepare content', 'Write replies, Flow fields or campaign templates.'], ['Test', 'Review the experience with your team before launch.']]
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
            'active' => 'solutions', 'seo_key' => 'solutions',
            'eyebrow' => 'WhatsApp solutions for Indian businesses',
            'title' => 'WhatsApp Automation for Retail and Local Services',
            'lead' => 'Use WhatsApp AI Chatbot, Flows and Bulk Messaging to reduce repeated enquiries, collect structured requests, and share relevant updates with opted-in customers.',
            'sections' => [
                ['Boutiques and saree shops', 'Answer product questions, ask for size and colour preferences, and share collection announcements with opted-in customers.', ['Chatbot for product FAQs', 'Flow for product preferences', 'Bulk collection announcements']],
                ['Bakeries and home businesses', 'Help customers find menu information and collect cake enquiry details for your staff to review.', ['Chatbot for menu questions', 'Flow for date, flavour and design', 'Opt-in seasonal announcements']],
                ['Real estate and local services', 'Collect property preferences or appointment requests without making customers type every detail.', ['Chatbot for common questions', 'Flow for enquiry and preferred visit date', 'Relevant opt-in business updates']]
            ],
            'steps_title' => 'Start with one common customer enquiry',
            'steps' => [['Identify the question', 'Choose the most repeated customer need.'], ['Select a product', 'Use replies, a Flow or a bulk campaign.'], ['Test and review', 'Check how your team handles the result.']]
        ]);
    }

    public function pricing(): void {
        $this->render([
            'active' => 'pricing', 'seo_key' => 'pricing',
            'eyebrow' => 'Discuss the right WhatsApp plan',
            'title' => 'WhatsApp Automation Pricing',
            'lead' => 'Tell us whether you need WhatsApp AI Chatbot, WhatsApp Flows or Bulk Messaging. Request a quote based on your business needs and message volume. Meta messaging and any applicable AI usage charges are separate.',
            'sections' => [
                ['WhatsApp AI Chatbot', 'Discuss your FAQs, language needs and expected customer enquiries.', ['Business reply requirements', 'Tamil, Tanglish and English use cases', 'Request a tailored quote']],
                ['WhatsApp Flows', 'Discuss your form requirements and the steps a customer needs to complete.', ['Enquiry, appointment or registration forms', 'Account eligibility and setup', 'Request a tailored quote']],
                ['WhatsApp Bulk Messaging', 'Discuss consent-based contact lists, approved templates and expected delivery volume.', ['WhatsApp messaging costs depend on Meta', 'Account messaging limits apply', 'Request a tailored quote']]
            ],
            'steps_title' => 'How to request a quote',
            'steps' => [['Share your requirements', 'Tell us the product and your business use case.'], ['Review the setup', 'Discuss account eligibility and expected volume.'], ['Confirm pricing', 'Ask for a clear quote before committing.']]
        ]);
    }

    public function about(): void {
        $this->render([
            'active' => 'about', 'seo_key' => 'about',
            'eyebrow' => 'About Talk AI Pilot',
            'title' => 'Focused on WhatsApp Business Communication',
            'lead' => 'Talk AI Pilot helps Indian businesses work with customer enquiries on WhatsApp. Our current products are WhatsApp AI Chatbot, WhatsApp Flows and WhatsApp Bulk Messaging.',
            'sections' => [
                ['WhatsApp AI Chatbot', 'Help business teams answer routine questions using their approved information.', ['Regional-language conversations', 'Clear business FAQs', 'Review exceptions with your team']],
                ['WhatsApp Flows', 'Replace lengthy enquiry chats with native structured forms.', ['Customer preferences', 'Appointment requests', 'Feedback and registration']],
                ['WhatsApp Bulk Messaging', 'Send relevant messages to customers who chose to receive them.', ['Use consent-based audiences', 'Appropriate templates', 'Respect opt-outs']]
            ]
        ]);
    }

    public function services(): void {
        $this->render([
            'active' => 'services', 'seo_key' => 'services',
            'eyebrow' => 'WhatsApp setup and onboarding',
            'title' => 'WhatsApp Chatbot, Flows and Bulk Messaging Setup',
            'lead' => 'Discuss how to start with one of our three WhatsApp products. We can review your account setup, business information and campaign or form needs before launch.',
            'sections' => [
                ['AI chatbot setup', 'Bring your common questions, answer examples and language preferences.', ['Confident replies based on your information', 'Identify questions staff should review', 'Test sample customer conversations']],
                ['WhatsApp Flows setup', 'Describe the enquiry or booking request and choose the information you need.', ['Short form with relevant questions', 'Test before publishing', 'Review submitted requests']],
                ['Bulk messaging setup', 'Prepare your consent-based customer list and message content that follows Meta policies.', ['Relevant approved templates', 'Consent and opt-out handling', 'Discuss messaging limits and charges']]
            ],
            'steps_title' => 'Prepare, test and launch',
            'steps' => [['Discuss your use case', 'Choose the WhatsApp product.'], ['Prepare your content', 'Bring business FAQs, form details or template content.'], ['Test the setup', 'Review the experience before launch.']]
        ]);
    }

    public function contact(): void {
        $this->render([
            'active' => 'contact', 'seo_key' => 'contact',
            'eyebrow' => 'Talk to our team',
            'title' => 'Request a Talk AI Pilot WhatsApp Demo',
            'lead' => 'Tell us which product you need: WhatsApp AI Chatbot, WhatsApp Flows or WhatsApp Bulk Messaging. We will discuss your business use case and the right setup.',
            'contact_form' => true,
            'contact_topics' => [
                ['01', 'WhatsApp AI Chatbot', 'Discuss typical customer questions and the supported languages.'],
                ['02', 'WhatsApp Flows', 'Share the enquiry or booking form your business needs.'],
                ['03', 'WhatsApp Bulk Messaging', 'Discuss your consent-based customer audience and message templates.']
            ]
        ]);
    }

    public function privacy(): void {
        $this->render([
            'active' => '',
            'seo_key' => 'privacy',
            'eyebrow' => 'Legal & Compliance',
            'title' => 'Privacy Policy',
            'lead' => 'How Talk AI Pilot collects, uses and protects information across our website and services.',
            'legal_html' => site_legal_content_html('privacy'),
        ]);
    }

    public function terms(): void {
        $this->render([
            'active' => '',
            'seo_key' => 'terms',
            'eyebrow' => 'Legal & Compliance',
            'title' => 'Terms and Conditions',
            'lead' => 'The terms governing use of the Talk AI Pilot website and services.',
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
