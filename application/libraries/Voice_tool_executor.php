<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Voice_tool_executor {

    public function get_tool_definitions(array $enabledKeys = []): array {
        $all = [
            'search_products' => [
                'type' => 'function',
                'function' => [
                    'name' => 'search_products',
                    'description' => 'Search products by name or keyword for this business.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'query' => ['type' => 'string', 'description' => 'Product name or keyword'],
                        ],
                        'required' => ['query'],
                    ],
                ],
            ],
            'check_stock' => [
                'type' => 'function',
                'function' => [
                    'name' => 'check_stock',
                    'description' => 'Check stock availability and price for a product.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'product_id' => ['type' => 'integer'],
                            'query'      => ['type' => 'string'],
                        ],
                    ],
                ],
            ],
            'lookup_customer' => [
                'type' => 'function',
                'function' => [
                    'name' => 'lookup_customer',
                    'description' => 'Look up customer by phone number.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'phone' => ['type' => 'string'],
                        ],
                        'required' => ['phone'],
                    ],
                ],
            ],
            'create_customer' => [
                'type' => 'function',
                'function' => [
                    'name' => 'create_customer',
                    'description' => 'Create a customer record if not found.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'name'  => ['type' => 'string'],
                            'phone' => ['type' => 'string'],
                        ],
                        'required' => ['name', 'phone'],
                    ],
                ],
            ],
            'track_order' => [
                'type' => 'function',
                'function' => [
                    'name' => 'track_order',
                    'description' => 'Track an order by order number or customer phone.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'order_number' => ['type' => 'string'],
                            'phone'        => ['type' => 'string'],
                        ],
                    ],
                ],
            ],
            'create_order' => [
                'type' => 'function',
                'function' => [
                    'name' => 'create_order',
                    'description' => 'Create an order ONLY after customer explicitly confirms items and total.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'customer_phone' => ['type' => 'string'],
                            'product_id'     => ['type' => 'integer'],
                            'quantity'       => ['type' => 'integer'],
                            'confirmed'      => ['type' => 'boolean'],
                        ],
                        'required' => ['customer_phone', 'product_id', 'quantity', 'confirmed'],
                    ],
                ],
            ],
            'request_human_handoff' => [
                'type' => 'function',
                'function' => [
                    'name' => 'request_human_handoff',
                    'description' => 'Transfer the call to a human agent.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'reason' => ['type' => 'string'],
                        ],
                    ],
                ],
            ],
        ];

        if (empty($enabledKeys)) {
            return array_values($all);
        }
        $filtered = [];
        foreach ($enabledKeys as $k) {
            if (isset($all[$k])) {
                $filtered[] = $all[$k];
            }
        }
        return $filtered;
    }

    public function execute(int $tenantId, int $callId, string $toolName, array $args): array {
        $CI =& get_instance();
        switch ($toolName) {
            case 'search_products':
            case 'check_stock':
                $q = trim((string)($args['query'] ?? ''));
                $pid = (int)($args['product_id'] ?? 0);
                $CI->db->select('id, name, price, stock_qty, status')
                    ->from('products')
                    ->where('vendor_id', $tenantId);
                if ($pid > 0) {
                    $CI->db->where('id', $pid);
                } elseif ($q !== '') {
                    $CI->db->like('name', $q);
                }
                $rows = $CI->db->limit(5)->get()->result_array();
                return ['ok' => true, 'products' => $rows];

            case 'lookup_customer':
                $phone = preg_replace('/\D+/', '', (string)($args['phone'] ?? ''));
                if ($phone === '') {
                    return ['ok' => false, 'message' => 'Phone is required'];
                }
                $row = $CI->db->select('id, name, phone, email')
                    ->from('users')
                    ->where('vendor_id', $tenantId)
                    ->like('phone', substr($phone, -10))
                    ->limit(1)
                    ->get()->row_array();
                return ['ok' => (bool)$row, 'customer' => $row ?: null];

            case 'create_customer':
                $name  = trim((string)($args['name'] ?? 'Customer'));
                $phone = preg_replace('/\D+/', '', (string)($args['phone'] ?? ''));
                if ($phone === '') {
                    return ['ok' => false, 'message' => 'Phone is required'];
                }
                $existing = $CI->db->where('vendor_id', $tenantId)->like('phone', substr($phone, -10))->get('users')->row_array();
                if ($existing) {
                    return ['ok' => true, 'customer_id' => (int)$existing['id'], 'existing' => true];
                }
                $CI->db->insert('users', [
                    'vendor_id'  => $tenantId,
                    'name'       => $name,
                    'phone'      => $phone,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
                return ['ok' => true, 'customer_id' => (int)$CI->db->insert_id()];

            case 'track_order':
                $ordNo = trim((string)($args['order_number'] ?? ''));
                $CI->db->select('id, order_number, status, total_amount, created_at')
                    ->from('orders')
                    ->where('vendor_id', $tenantId);
                if ($ordNo !== '') {
                    $CI->db->where('order_number', $ordNo);
                }
                $row = $CI->db->order_by('id', 'DESC')->limit(1)->get()->row_array();
                return ['ok' => (bool)$row, 'order' => $row ?: null];

            case 'create_order':
                if (empty($args['confirmed'])) {
                    return ['ok' => false, 'message' => 'Customer confirmation is required before creating an order.'];
                }
                // Idempotency: prevent duplicate order on the same call
                $call = $CI->db->where('id', $callId)->where('tenant_id', $tenantId)->get('vendor_voice_calls')->row_array();
                if ($call && !empty($call['order_id'])) {
                    return ['ok' => true, 'order_id' => (int)$call['order_id'], 'duplicate_prevented' => true];
                }
                $pid = (int)($args['product_id'] ?? 0);
                $qty = max(1, (int)($args['quantity'] ?? 1));
                $prod = $CI->db->where('id', $pid)->where('vendor_id', $tenantId)->get('products')->row_array();
                if (!$prod) {
                    return ['ok' => false, 'message' => 'Product not found for this business.'];
                }
                $total = round((float)($prod['price'] ?? 0) * $qty, 2);
                $ordNo = 'VAI-' . $tenantId . '-' . $callId;
                $CI->db->insert('orders', [
                    'vendor_id'    => $tenantId,
                    'order_number' => $ordNo,
                    'status'       => 'pending',
                    'total_amount' => $total,
                    'created_at'   => date('Y-m-d H:i:s'),
                ]);
                $orderId = (int)$CI->db->insert_id();
                $CI->db->where('id', $callId)->where('tenant_id', $tenantId)->update('vendor_voice_calls', ['order_id' => $orderId]);
                return ['ok' => true, 'order_id' => $orderId, 'order_number' => $ordNo, 'total' => $total];

            case 'request_human_handoff':
                $CI->db->where('id', $callId)->where('tenant_id', $tenantId)->update('vendor_voice_calls', [
                    'handoff_requested' => 1,
                ]);
                return ['ok' => true, 'handoff' => true];

            default:
                return ['ok' => false, 'message' => 'Unknown tool: ' . $toolName];
        }
    }
}
