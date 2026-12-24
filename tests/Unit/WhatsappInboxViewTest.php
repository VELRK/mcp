<?php
declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

require_once APPPATH . 'helpers/sk_wa_inbox_helper.php';

final class WhatsappInboxViewTest extends TestCase
{
    public function testWrappedImageIdIsFoundWithoutChangingAButtonCardIntoAnImage(): void
    {
        $wrapped = [
            'id' => 'wamid.1',
            'message' => [
                'type' => 'image',
                'image' => ['id' => '998877', 'caption' => 'Saree photo'],
            ],
        ];
        $ref = sk_wa_inbox_media_ref(['raw_json' => json_encode($wrapped)]);
        $this->assertSame('image', $ref['kind']);
        $this->assertSame('998877', $ref['media_id']);

        $card = [
            'type' => 'interactive',
            'interactive' => [
                'type' => 'button',
                'header' => ['type' => 'image', 'image' => ['id' => '12345', 'link' => 'https://cdn.example/saree.jpg']],
                'body' => ['text' => 'Buy this saree'],
                'footer' => ['text' => 'In stock'],
                'action' => ['buttons' => [
                    ['type' => 'reply', 'reply' => ['id' => 'qty_1', 'title' => 'Buy 1 Pc']],
                    ['type' => 'reply', 'reply' => ['id' => 'qty_2', 'title' => 'Buy 2 Pcs']],
                ]],
            ],
        ];
        $header = sk_wa_inbox_media_ref(['type' => 'text', 'raw_json' => $card]);
        $this->assertSame('image', $header['kind']);
        $this->assertSame('12345', $header['media_id']);
        $view = sk_wa_inbox_view(['type' => 'text', 'body' => 'Interactive', 'raw_json' => json_encode($card)]);
        $this->assertSame('buttons', $view['kind']);
        $this->assertSame('Buy this saree', $view['text']);
        $this->assertSame('https://cdn.example/saree.jpg', $view['media_url']);
        $this->assertSame(['Buy 1 Pc', 'Buy 2 Pcs'], array_column($view['buttons'], 'title'));
        $this->assertLessThanOrEqual(16, strlen($view['kind']));
    }

    public function testCatalogListFlowReplyAndOrderMatchThePhone(): void
    {
        $catalog = sk_wa_inbox_view(['raw_json' => [
            'type' => 'interactive',
            'interactive' => [
                'type' => 'catalog_message',
                'body' => ['text' => 'All products are in the catalog.'],
                'action' => ['name' => 'catalog_message'],
            ],
        ]]);
        $this->assertSame('catalog', $catalog['kind']);
        $this->assertSame('View catalog', $catalog['buttons'][0]['title']);

        $list = sk_wa_inbox_view(['type' => 'text', 'raw_json' => json_encode([
            'type' => 'interactive',
            'interactive' => [
                'type' => 'product_list',
                'header' => ['type' => 'text', 'text' => 'Silk sarees'],
                'body' => ['text' => 'Pick a product.'],
                'action' => [
                    'catalog_id' => '999',
                    'sections' => [[
                        'title' => 'Products',
                        'product_items' => [
                            ['product_retailer_id' => 'product_15'],
                            ['product_retailer_id' => 'product_16_v_2'],
                        ],
                    ]],
                ],
            ],
        ])]);
        $this->assertSame('catalog', $list['kind']);
        $this->assertSame('Silk sarees', $list['header']);
        $this->assertSame(['product_15', 'product_16_v_2'], array_column($list['products'], 'id'));
        $this->assertSame('View items', $list['buttons'][0]['title']);

        $flow = sk_wa_inbox_view(['raw_json' => [
            'type' => 'interactive',
            'interactive' => [
                'type' => 'flow',
                'header' => ['type' => 'text', 'text' => 'Delivery address'],
                'body' => ['text' => 'Enter the delivery address.'],
                'footer' => ['text' => 'Talk AI Pilot'],
                'action' => ['name' => 'flow', 'parameters' => ['flow_cta' => 'Enter address']],
            ],
        ]]);
        $this->assertSame('flow', $flow['kind']);
        $this->assertSame('Delivery address', $flow['header']);
        $this->assertSame('Enter address', $flow['buttons'][0]['title']);

        $tap = sk_wa_inbox_view(['type' => 'text', 'body' => 'Buy 1 Pc', 'raw_json' => [
            'type' => 'interactive',
            'interactive' => [
                'type' => 'button_reply',
                'button_reply' => ['id' => 'qty_1', 'title' => 'Buy 1 Pc'],
            ],
        ]]);
        $this->assertSame('reply', $tap['kind']);
        $this->assertSame('Buy 1 Pc', $tap['text']);

        $answers = sk_wa_inbox_view(['raw_json' => [
            'type' => 'interactive',
            'interactive' => [
                'type' => 'nfm_reply',
                'nfm_reply' => ['response_json' => '{"line1":"12 Main Road","pincode":"600001"}'],
            ],
        ]]);
        $this->assertSame('reply', $answers['kind']);
        $this->assertStringContainsString('Line1: 12 Main Road', $answers['text']);
        $this->assertStringContainsString('Pincode: 600001', $answers['text']);

        $order = sk_wa_inbox_view(['raw_json' => [
            'type' => 'order',
            'order' => ['product_items' => [
                ['product_retailer_id' => 'product_15', 'quantity' => 2],
            ]],
        ]]);
        $this->assertSame('order', $order['kind']);
        $this->assertSame('Product 15 × 2', $order['products'][0]['title']);
    }

    public function testOlderMcpSpecStillRendersButtonsAndImageLink(): void
    {
        $buttons = sk_wa_inbox_view([
            'type' => 'text',
            'body' => 'Choose',
            'raw_json' => [
                'mcp' => [
                    'type' => 'buttons',
                    'header' => 'Menu',
                    'body' => 'Choose',
                    'buttons' => [
                        ['id' => 'a', 'title' => 'Offers'],
                        ['id' => 'b', 'title' => 'Track order'],
                    ],
                ],
            ],
        ]);
        $this->assertSame('buttons', $buttons['kind']);
        $this->assertSame(['Offers', 'Track order'], array_column($buttons['buttons'], 'title'));

        $image = sk_wa_inbox_view([
            'type' => 'image',
            'media_url' => 'https://shop.example/photo.jpg',
            'body' => 'Red silk',
            'raw_json' => ['type' => 'image', 'image' => ['link' => 'https://shop.example/photo.jpg', 'caption' => 'Red silk']],
        ]);
        $this->assertSame('image', $image['kind']);
        $this->assertSame('https://shop.example/photo.jpg', $image['media_url']);
        $this->assertSame('Red silk', $image['text']);
    }

    public function testCustomerStaysLeftAndShopReplyGoesRightWithEmojiIntact(): void
    {
        $customer = [
            'direction' => 'in',
            'raw_json' => [
                'from' => '919876543210',
                'type' => 'text',
                'text' => ['body' => 'Hello 😀 *silk* _saree_'],
                'context' => ['id' => 'wamid.quoted'],
            ],
        ];
        $shop = [
            'direction' => 'in',
            'raw_json' => [
                'from' => '919800011122',
                'to' => '919876543210',
                'type' => 'text',
                'text' => ['body' => 'Buy 1 Pc 🛒'],
            ],
        ];
        $this->assertSame('in', sk_wa_inbox_direction($customer, '919876543210', '919800011122'));
        $this->assertSame('out', sk_wa_inbox_direction($shop, '919876543210', '919800011122'));
        $this->assertSame('out', sk_wa_inbox_direction([
            'direction' => 'out',
            'raw_json' => ['type' => 'text', 'text' => ['body' => 'Sent from the inbox']],
        ], '919876543210', '919800011122'));

        $text = sk_wa_inbox_view($customer);
        $this->assertSame('Hello 😀 *silk* _saree_', $text['text']);
        $this->assertSame('wamid.quoted', sk_wa_inbox_quote_id($customer['raw_json']));

        $reaction = sk_wa_inbox_view(['raw_json' => [
            'from' => '919876543210',
            'type' => 'reaction',
            'reaction' => ['message_id' => 'wamid.shop', 'emoji' => '❤️'],
        ]]);
        $this->assertSame('reaction', $reaction['kind']);
        $this->assertSame('❤️', $reaction['text']);

        $savedAsText = sk_wa_inbox_view([
            'type' => 'text',
            'body' => 'Enter the delivery address for Shop. We will check that the email and phone are not already used.',
            'raw_json' => ['type' => 'text', 'text' => ['body' => 'Enter the delivery address for Shop. We will check that the email and phone are not already used.']],
        ]);
        $this->assertSame('flow', $savedAsText['kind']);
        $this->assertSame('Enter address', $savedAsText['buttons'][0]['title']);

        $named = sk_wa_inbox_view(['raw_json' => [
            'type' => 'interactive',
            'interactive' => [
                'action' => [
                    'name' => 'flow',
                    'parameters' => ['flow_cta' => 'Continue', 'flow_id' => '123'],
                ],
                'body' => ['text' => 'Open the form'],
            ],
        ]]);
        $this->assertSame('flow', $named['kind']);
        $this->assertSame('Continue', $named['buttons'][0]['title']);
        $this->assertSame('wamid.shop', sk_wa_inbox_quote_id([
            'type' => 'reaction',
            'reaction' => ['message_id' => 'wamid.shop', 'emoji' => '❤️'],
        ]));
    }

    public function testPdfDocumentsStayVisibleForSendAndReceive(): void
    {
        $inbound = sk_wa_inbox_view([
            'type' => 'document',
            'body' => 'invoice.pdf',
            'media_url' => '12345',
            'raw_json' => [
                'type' => 'document',
                'document' => [
                    'id' => '12345',
                    'filename' => 'invoice.pdf',
                    'mime_type' => 'application/pdf',
                ],
            ],
        ]);
        $this->assertSame('document', $inbound['kind']);
        $this->assertSame('invoice.pdf', $inbound['filename']);
        $this->assertSame('', $inbound['media_url']);

        $idOnly = sk_wa_inbox_view([
            'body' => 'Document',
            'raw_json' => [
                'type' => 'document',
                'document' => ['id' => '999'],
            ],
        ]);
        $this->assertSame('document', $idOnly['kind']);
        $this->assertSame('Document.pdf', $idOnly['filename']);

        $sent = sk_wa_inbox_view(['raw_json' => [
            'type' => 'document',
            'document' => [
                'id' => '555',
                'filename' => 'invoice-100.pdf',
                'caption' => "Order 100 is confirmed.\nInvoice attached.",
            ],
        ]]);
        $this->assertSame('document', $sent['kind']);
        $this->assertSame('invoice-100.pdf', $sent['filename']);
        $this->assertStringContainsString('Order 100', $sent['text']);
        $ref = sk_wa_inbox_media_ref(['raw_json' => [
            'type' => 'document',
            'document' => ['id' => '555', 'filename' => 'invoice-100.pdf'],
        ]]);
        $this->assertSame('document', $ref['kind']);
        $this->assertSame('555', $ref['media_id']);

        $templateRaw = [
            'type' => 'template',
            'template' => [
                'name' => 'invoice_created',
                'components' => [[
                    'type' => 'header',
                    'parameters' => [[
                        'type' => 'document',
                        'document' => ['id' => '777', 'filename' => 'report.pdf'],
                    ]],
                ]],
            ],
        ];
        $template = sk_wa_inbox_view([
            'type' => 'template',
            'body' => 'Campaign: March',
            'raw_json' => $templateRaw,
        ]);
        $this->assertSame('document', $template['kind']);
        $this->assertSame('report.pdf', $template['filename']);
        $this->assertSame('invoice_created', $template['text']);
        $tplRef = sk_wa_inbox_media_ref(['type' => 'template', 'raw_json' => $templateRaw]);
        $this->assertSame('document', $tplRef['kind']);
        $this->assertSame('777', $tplRef['media_id']);

        $chat = sk_wa_inbox_view([
            'type' => 'text',
            'body' => 'Please track order 12 when you can',
            'raw_json' => ['type' => 'text', 'text' => ['body' => 'Please track order 12 when you can']],
        ]);
        $this->assertSame('text', $chat['kind']);
    }

    public function testTemplateInboxShowsFilledCopyAndSentVariables(): void
    {
        $this->assertTrue(sk_wa_inbox_is_label_body('Template: admintest'));
        $this->assertTrue(sk_wa_inbox_is_label_body('Campaign: demo'));
        $this->assertSame('Hello Ravi, order ORD-12 is ready.', sk_wa_inbox_fill_placeholders(
            'Hello {{1}}, order {{2}} is ready.',
            ['1' => 'Ravi', '2' => 'ORD-12']
        ));

        $template = [
            'name'        => 'admintest',
            'kind'        => 'text',
            'header_text' => 'Hi {{1}}',
            'body_text'   => 'Hello {{1}}, your order {{2}} is ready.',
            'footer_text' => 'Talk AI Pilot',
            'buttons_json'=> json_encode([
                ['type' => 'QUICK_REPLY', 'text' => 'Track order'],
            ]),
        ];
        $components = [[
            'type' => 'body',
            'parameters' => [
                ['type' => 'text', 'text' => 'Ravi'],
                ['type' => 'text', 'text' => 'ORD-12'],
            ],
        ]];
        $preview = sk_wa_inbox_template_preview($template, $components, ['1' => 'Ravi', '2' => 'ORD-12']);
        $this->assertSame('buttons', $preview['kind']);
        $this->assertSame('Hi Ravi', $preview['header']);
        $this->assertSame('Hello Ravi, your order ORD-12 is ready.', $preview['text']);
        $this->assertSame('Talk AI Pilot', $preview['footer']);
        $this->assertSame('Track order', $preview['buttons'][0]['title']);
        $this->assertSame('Ravi', $preview['variables'][0]['value']);
        $this->assertSame('ORD-12', $preview['variables'][1]['value']);

        $stored = sk_wa_inbox_template_store_payload($template, $components, ['1' => 'Ravi', '2' => 'ORD-12']);
        $view = sk_wa_inbox_view([
            'type' => 'template',
            'body' => 'Campaign: demo',
            'template_name' => 'admintest',
            'raw_json' => $stored,
        ]);
        $this->assertSame('Hello Ravi, your order ORD-12 is ready.', $view['text']);
        $this->assertSame('Hi Ravi', $view['header']);
        $this->assertSame('ORD-12', $view['variables'][1]['value']);
        $this->assertSame('admintest', $view['template_name']);
    }
}
