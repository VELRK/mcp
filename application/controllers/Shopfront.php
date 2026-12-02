<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Public product card opened from the WhatsApp Shop now / View button or web links.
 */
class Shopfront extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->database();
        $this->load->helper(['url', 'sk_mcp_tool']);
        $this->load->model('Sk_Product_model');
    }

    public function product($id = 0) {
        $id = (int)$id;
        $product = $id > 0 ? $this->Sk_Product_model->get_by_id($id) : null;
        if (!$product || strtolower(trim((string)($product['status'] ?? ''))) !== 'active') {
            show_404();
            return;
        }

        // Main image
        $image = '';
        $path = sk_mcp_tool_product_image_path($product);
        if ($path !== '') {
            $image = preg_match('#^https?://#i', $path) ? $path : base_url(ltrim($path, '/'));
            if (stripos($image, 'http://') === 0) {
                $image = 'https://' . substr($image, 7);
            }
        }

        // Gallery images
        $gallery = [];
        if ($image !== '') {
            $gallery[] = $image;
        }
        foreach ((array)($product['images'] ?? []) as $img) {
            $src = is_array($img) ? ($img['image'] ?? $img['url'] ?? '') : (string)$img;
            if ($src !== '') {
                $url = preg_match('#^https?://#i', $src) ? $src : base_url(ltrim($src, '/'));
                if (stripos($url, 'http://') === 0) {
                    $url = 'https://' . substr($url, 7);
                }
                if (!in_array($url, $gallery, true)) {
                    $gallery[] = $url;
                }
            }
        }

        // Pricing: a product with no unit uses the main price. A unit uses its own price when that price is set.
        $price = $this->_main_sell_price($product);
        $mrp = (float)($product['mrp'] ?? $product['price'] ?? 0);
        if ($mrp < $price) {
            $mrp = $price;
        }

        // Stock & Availability
        $stock = (int)($product['stock'] ?? 0);
        $inStock = $stock > 0;

        $cleanVariants = $this->_sellable_units($product, $price, $mrp, $stock);

        // Vendor & WhatsApp click-to-chat
        $vendorId = (int)($product['vendor_id'] ?? 0);
        $shopName = 'Talk AI Pilot Shop';
        if ($vendorId > 0 && $this->db->table_exists('vendors')) {
            $vendorRow = $this->db->where('id', $vendorId)->get('vendors')->row_array();
            if ($vendorRow) {
                $shopName = trim((string)($vendorRow['business_name'] ?? $vendorRow['name'] ?? $shopName));
            }
        }

        $waPhone = '';
        if ($this->db->table_exists('vendor_whatsapp_accounts')) {
            if ($vendorId > 0) {
                $this->db->where('vendor_id', $vendorId);
            }
            $waRow = $this->db->where('status', 'active')->order_by('is_default', 'DESC')->get('vendor_whatsapp_accounts')->row_array();
            if ($waRow) {
                $waPhone = preg_replace('/\D+/', '', (string)($waRow['display_phone'] ?? $waRow['phone_number_id'] ?? ''));
            }
        }

        $this->load->view('shop/product_card', [
            'id'          => $id,
            'name'        => (string)($product['name'] ?? 'Product'),
            'sku'         => (string)($product['sku'] ?? ''),
            'price'       => $price,
            'mrp'         => $mrp,
            'stock'       => $stock,
            'in_stock'    => $inStock,
            'image'       => $image,
            'gallery'     => $gallery,
            'description' => (string)($product['description'] ?? ''),
            'specs'       => (string)($product['specs'] ?? ''),
            'category'    => (string)($product['category_name'] ?? ''),
            'variants'    => $cleanVariants,
            'shop_name'   => $shopName,
            'wa_phone'    => $waPhone,
            'vendor_id'   => $vendorId,
        ]);
    }

    /**
     * Pay for this product page only: one product, or the selected unit.
     */
    public function pay_product() {
        $raw = json_decode((string)file_get_contents('php://input'), true);
        $data = is_array($raw) ? $raw : [];
        $productId = (int)($data['product_id'] ?? 0);
        $variantId = (int)($data['variant_id'] ?? 0);
        $qty = max(1, (int)($data['quantity'] ?? 1));
        $product = $productId > 0 ? $this->Sk_Product_model->get_by_id($productId) : null;
        if (!$product || strtolower(trim((string)($product['status'] ?? ''))) !== 'active') {
            $this->_json(404, ['ok' => false, 'message' => 'Product not found.']);
            return;
        }
        $main = $this->_main_sell_price($product);
        $mrp = (float)($product['mrp'] ?? $product['price'] ?? $main);
        $units = $this->_sellable_units($product, $main, $mrp, (int)($product['stock'] ?? 0));
        $unit = null;
        if ($variantId > 0) {
            foreach ($units as $row) {
                if ((int)$row['id'] === $variantId) {
                    $unit = $row;
                    break;
                }
            }
            if (!$unit) {
                $this->_json(422, ['ok' => false, 'message' => 'Choose a unit from this product.']);
                return;
            }
        } elseif ($units) {
            foreach ($units as $row) {
                if (!empty($row['is_default'])) {
                    $unit = $row;
                    break;
                }
            }
            $unit = $unit ?: $units[0];
        }
        $price = $unit ? (float)$unit['price'] : $main;
        if ($price <= 0) {
            $this->_json(422, ['ok' => false, 'message' => 'This product has no price yet.']);
            return;
        }
        $vendorId = (int)($product['vendor_id'] ?? 0);
        $line = round($price * $qty, 2);
        $this->load->model('Sk_Order_model');
        $userId = $this->_guest_user_id($vendorId);
        if ($userId < 1) {
            $this->_json(500, ['ok' => false, 'message' => 'Could not start the payment.']);
            return;
        }
        $now = date('Y-m-d H:i:s');
        $orderId = (int)$this->Sk_Order_model->create([
            'user_id'          => $userId,
            'vendor_id'        => $vendorId,
            'subtotal'         => $line,
            'shipping'         => 0,
            'tax'              => 0,
            'discount'         => 0,
            'wallet_discount'  => 0,
            'wallet_amount'    => 0,
            'total'            => $line,
            'payment_method'   => 'razorpay',
            'payment_status'   => 'pending',
            'status'           => 'payment_attempt',
            'status_updated_at'=> $now,
            'order_source'     => 'product_page',
            'notes'            => 'Pay online from the product page',
            'shipping_name'    => 'Customer',
            'shipping_phone'   => '',
            'shipping_line1'   => 'Address collected after payment',
            'shipping_city'    => '',
            'shipping_state'   => '',
            'shipping_pincode' => '',
            'shipping_country' => 'India',
        ], [[
            'vendor_id'     => $vendorId,
            'product_id'    => $productId,
            'variant_id'    => $unit ? (int)$unit['id'] : null,
            'product_name'  => (string)($product['name'] ?? 'Product'),
            'product_sku'   => (string)($unit['sku'] ?? $product['sku'] ?? ''),
            'variant_label' => (string)($unit['label'] ?? ''),
            'thumbnail'     => (string)($product['thumbnail'] ?? $product['image'] ?? ''),
            'price'         => $price,
            'quantity'      => $qty,
            'subtotal'      => $line,
        ]], true);
        if ($orderId < 1) {
            $this->_json(500, ['ok' => false, 'message' => 'Could not start the payment.']);
            return;
        }
        $this->load->helper('sk_razorpay');
        $this->_json(200, [
            'ok'      => true,
            'pay_url' => sk_shop_pay_url($orderId),
            'amount'  => $line,
        ]);
    }

    public function pay($orderId = 0, $token = '') {
        $this->load->helper(['sk_razorpay', 'sk_currency']);
        $this->load->model(['Sk_Order_model', 'Sk_Admin_model']);
        $orderId = (int)$orderId;
        $token = (string)$token;
        $expected = sk_shop_pay_token($orderId);
        if ($orderId < 1 || strlen($token) !== strlen($expected) || !hash_equals($expected, $token)) {
            show_error('This payment link is not valid.', 403);
            return;
        }
        $order = $this->Sk_Order_model->get_by_id($orderId);
        if (!$order) {
            show_404();
            return;
        }
        if (strtolower((string)($order['payment_status'] ?? '')) === 'paid') {
            $this->load->view('shop/pay', ['paid' => true, 'order' => $order]);
            return;
        }
        $settings = $this->Sk_Admin_model->get_settings();
        $vendorId = (int)($order['vendor_id'] ?? 0);
        $payCfg = sk_razorpay_settings_for_vendor($vendorId, $settings);
        $amount = round((float)($order['total'] ?? 0), 2);
        $payPhone = (string)($order['shipping_phone'] ?? '');
        $userId = (int)($order['user_id'] ?? 0);
        if (strlen(sk_razorpay_phone_digits($payPhone)) < 10 && $userId > 0) {
            $user = $this->db->select('phone')->where('id', $userId)->get('users')->row_array();
            $payPhone = (string)($user['phone'] ?? $payPhone);
        }
        $created = sk_razorpay_create_gateway_order(
            $amount,
            'ord' . $orderId,
            sk_razorpay_checkout_notes($orderId, $vendorId, $payPhone),
            $payCfg
        );
        if (empty($created['success'])) {
            $this->load->view('shop/pay', [
                'paid'    => false,
                'order'   => $order,
                'error'   => (string)($created['message'] ?? 'Payment could not be started.'),
            ]);
            return;
        }
        $this->Sk_Order_model->save_payment([
            'order_id'          => $orderId,
            'razorpay_order_id' => $created['id'],
            'amount'            => $amount,
            'currency'          => $created['currency'],
            'status'            => 'created',
        ]);
        $this->load->view('shop/pay', [
            'paid'         => false,
            'order'        => $order,
            'key_id'       => $created['key_id'],
            'amount_paise' => (int)$created['amount_paise'],
            'currency'     => $created['currency'],
            'rzp_order_id' => $created['id'],
            'callback'     => sk_razorpay_callback_url() . '?shop_order_id=' . $orderId,
        ]);
    }

    private function _guest_user_id(int $vendorId): int {
        $email = 'product-page-' . max(0, $vendorId) . '@shop.local';
        $row = $this->db->where('email', $email)->get('users')->row_array();
        if ($row) {
            return (int)$row['id'];
        }
        $now = date('Y-m-d H:i:s');
        $data = [
            'name'       => 'Product page',
            'email'      => $email,
            'password'   => password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT),
            'phone'      => '',
            'status'     => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ];
        if ($this->db->field_exists('vendor_id', 'users')) {
            $data['vendor_id'] = $vendorId;
        }
        $this->db->insert('users', $data);
        return (int)$this->db->insert_id();
    }

    private function _main_sell_price(array $product): float {
        $sale = (float)($product['sale_price'] ?? 0);
        $price = (float)($product['price'] ?? 0);
        if ($sale > 0) {
            return $sale;
        }
        return $price;
    }

    /**
     * Real units only. A blank unit price keeps the main product price.
     *
     * @return array<int,array<string,mixed>>
     */
    private function _sellable_units(array $product, float $mainPrice, float $mrp, int $stock): array {
        $rows = [];
        foreach ((array)($product['variants'] ?? []) as $v) {
            if (!is_array($v)) {
                continue;
            }
            $label = trim((string)($v['label'] ?? $v['unit_name'] ?? $v['name'] ?? ''));
            $unitId = (int)($v['unit_id'] ?? 0);
            $rawPrice = (float)($v['price'] ?? 0);
            $rawSale = (float)($v['sale_price'] ?? 0);
            if ($label === '' && $unitId < 1 && $rawPrice <= 0 && $rawSale <= 0) {
                continue;
            }
            if ($rawPrice > 0) {
                $unitPrice = $rawSale > 0 ? $rawSale : $rawPrice;
            } else {
                $unitPrice = $mainPrice;
            }
            $unitMrp = (float)($v['mrp'] ?? 0);
            if ($unitMrp < $unitPrice) {
                $unitMrp = $mrp > $unitPrice ? $mrp : $unitPrice;
            }
            $rows[] = [
                'id'         => (int)($v['id'] ?? 0),
                'label'      => $label !== '' ? $label : 'Unit',
                'unit_name'  => trim((string)($v['unit_name'] ?? $label)),
                'price'      => $unitPrice,
                'mrp'        => $unitMrp,
                'stock'      => (int)($v['stock'] ?? $stock),
                'sku'        => (string)($v['sku'] ?? $product['sku'] ?? ''),
                'is_default' => !empty($v['is_default']),
            ];
        }
        return $rows;
    }

    private function _json(int $status, array $body): void {
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($body);
        exit;
    }
}
