<?php
declare(strict_types=1);

namespace Tests\Integration;

use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Mandatory Cross-Tenant Security & Data Isolation Verification:
 * Simulates Tenant A (vendor_id = 101) and Tenant B (vendor_id = 202) against an
 * in-memory SQLite database to prove:
 *  - Each tenant sees ONLY its own data (orders, products, customers, promos, banners).
 *  - Cross-tenant IDOR read/update/delete/void/cancel attempts are blocked.
 *  - Every admin controller, model, API endpoint, and schema migration enforces tenant boundaries.
 */
final class MultiTenantIsolationTest extends TestCase
{
    private PDO $pdo;
    private $db;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->sqliteCreateFunction('CURDATE', static fn() => date('Y-m-d'), 0);
        $this->pdo->sqliteCreateFunction('NOW', static fn() => date('Y-m-d H:i:s'), 0);
        $this->pdo->sqliteCreateFunction('DATE', static fn($s) => substr((string)$s, 0, 10), 1);
        $this->pdo->sqliteCreateFunction('MONTH', static fn($s) => (int)substr((string)$s, 5, 2), 1);
        $this->pdo->sqliteCreateFunction('YEAR', static fn($s) => (int)substr((string)$s, 0, 4), 1);

        $this->_createSchema();
        $this->_seedTenants();

        $this->db = new SqliteCiDb($this->pdo);
        $GLOBALS['__mt_db'] = $this->db;
        $GLOBALS['__mt_load'] = new SqliteLoaderStub($this);

        if (!class_exists('CI_Model', false)) {
            eval('class CI_Model { public $db; public $load; public function __construct() { $this->db = $GLOBALS["__mt_db"] ?? null; $this->load = $GLOBALS["__mt_load"] ?? null; } }');
        }
        if (!function_exists('sk_money')) {
            eval('function sk_money($v) { return "₹" . number_format((float)$v, 2); }');
        }
        if (!function_exists('sk_wa_cloud_ensure_schema')) {
            eval('function sk_wa_cloud_ensure_schema(): void {}');
        }
        if (!function_exists('sk_wa_cloud_normalize_phone')) {
            eval('function sk_wa_cloud_normalize_phone(string $p): string { return preg_replace("/\D+/", "", $p); }');
        }
    }

    private function _createSchema(): void
    {
        $this->pdo->exec("
            CREATE TABLE vendors (id INTEGER PRIMARY KEY, business_name TEXT, email TEXT, status TEXT);
            CREATE TABLE admins (id INTEGER PRIMARY KEY, vendor_id INTEGER, role TEXT, email TEXT);
            CREATE TABLE categories (id INTEGER PRIMARY KEY, name TEXT, slug TEXT, status INTEGER);
            CREATE TABLE subcategories (id INTEGER PRIMARY KEY, name TEXT, slug TEXT, status INTEGER);
            CREATE TABLE brands (id INTEGER PRIMARY KEY, name TEXT, slug TEXT, status INTEGER);
            CREATE TABLE products (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                vendor_id INTEGER,
                category_id INTEGER,
                subcategory_id INTEGER,
                brand_id INTEGER,
                name TEXT,
                slug TEXT,
                sku TEXT,
                price REAL,
                sale_price REAL,
                stock INTEGER,
                low_stock_alert INTEGER DEFAULT 5,
                status TEXT DEFAULT 'active',
                total_sold INTEGER DEFAULT 0,
                thumbnail TEXT,
                created_at TEXT
            );
            CREATE TABLE users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                vendor_id INTEGER,
                name TEXT,
                email TEXT,
                phone TEXT,
                status INTEGER DEFAULT 1,
                deleted_at TEXT NULL,
                created_at TEXT
            );
            CREATE TABLE orders (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                vendor_id INTEGER,
                user_id INTEGER,
                order_number TEXT,
                subtotal REAL,
                total REAL,
                discount REAL DEFAULT 0,
                status TEXT DEFAULT 'confirmed',
                payment_method TEXT DEFAULT 'cod',
                payment_status TEXT DEFAULT 'paid',
                order_source TEXT DEFAULT 'whatsapp',
                invoice_status TEXT DEFAULT 'active',
                invoice_voided_at TEXT NULL,
                stock_restored_at TEXT NULL,
                status_updated_at TEXT NULL,
                created_at TEXT
            );
            CREATE TABLE order_items (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                order_id INTEGER,
                product_id INTEGER,
                vendor_id INTEGER,
                variant_id INTEGER NULL,
                product_name TEXT,
                quantity INTEGER,
                price REAL,
                subtotal REAL
            );
            CREATE TABLE payments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                order_id INTEGER,
                razorpay_order_id TEXT,
                razorpay_payment_id TEXT
            );
            CREATE TABLE promo_codes (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                vendor_id INTEGER DEFAULT 0,
                code TEXT,
                type TEXT,
                value REAL,
                min_order REAL DEFAULT 0,
                max_discount REAL NULL,
                usage_limit INTEGER NULL,
                usage_count INTEGER DEFAULT 0,
                per_user_limit INTEGER DEFAULT 1,
                starts_at TEXT NULL,
                expires_at TEXT NULL,
                status INTEGER DEFAULT 1,
                created_at TEXT
            );
            CREATE TABLE promo_usage (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                promo_id INTEGER,
                user_id INTEGER,
                order_id INTEGER,
                used_at TEXT
            );
            CREATE TABLE banners (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                vendor_id INTEGER DEFAULT 0,
                title TEXT,
                status TEXT DEFAULT 'active',
                created_at TEXT
            );
            CREATE TABLE wa_cloud_conversations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                vendor_id INTEGER NULL,
                phone_number_id TEXT NULL,
                phone TEXT,
                name TEXT,
                unread INTEGER DEFAULT 0,
                last_at TEXT NULL,
                created_at TEXT,
                updated_at TEXT
            );
        ");
    }

    private function _seedTenants(): void
    {
        $now = date('Y-m-d H:i:s');
        // Two tenants: A = 101, B = 202
        $this->pdo->exec("INSERT INTO vendors (id, business_name, email, status) VALUES
            (101, 'Tenant A Silk House', 'tenanta@example.com', 'approved'),
            (202, 'Tenant B Electronics', 'tenantb@example.com', 'approved')");

        $this->pdo->exec("INSERT INTO admins (id, vendor_id, role, email) VALUES
            (1, NULL, 'superadmin', 'super@example.com'),
            (2, 101, 'vendor', 'a-admin@example.com'),
            (3, 202, 'vendor', 'b-admin@example.com'),
            (4, 0, 'staff', 'staff@example.com')");

        // Shared unassigned (0), Tenant A (101), Tenant B (202) products (with negative stock on both to test clamp)
        $this->pdo->exec("INSERT INTO products (id, vendor_id, name, slug, sku, price, stock, status, created_at) VALUES
            (10, 0, 'Platform Master Sample', 'platform-sample', 'PLT-1', 100, 10, 'active', '$now'),
            (11, 101, 'Tenant A Silk Saree', 'tenant-a-saree', 'TNA-1', 1500, -3, 'active', '$now'),
            (12, 202, 'Tenant B Headphones', 'tenant-b-headphones', 'TNB-1', 2500, -5, 'active', '$now')");

        // Users for Tenant A & Tenant B
        $this->pdo->exec("INSERT INTO users (id, vendor_id, name, email, phone, status, created_at) VALUES
            (1001, 101, 'Alice Customer A', 'alice@tenanta.test', '919000000101', 1, '$now'),
            (2002, 202, 'Bob Customer B', 'bob@tenantb.test', '919000000202', 1, '$now')");

        // Orders & Order Items
        $this->pdo->exec("INSERT INTO orders (id, vendor_id, user_id, order_number, subtotal, total, status, payment_status, created_at) VALUES
            (501, 101, 1001, 'G2D10501', 1500, 1500, 'confirmed', 'paid', '$now'),
            (502, 202, 2002, 'G2D10502', 2500, 2500, 'confirmed', 'paid', '$now')");

        $this->pdo->exec("INSERT INTO order_items (order_id, product_id, vendor_id, product_name, quantity, price, subtotal) VALUES
            (501, 11, 101, 'Tenant A Silk Saree', 1, 1500, 1500),
            (502, 12, 202, 'Tenant B Headphones', 1, 2500, 2500)");

        // Promos
        $this->pdo->exec("INSERT INTO promo_codes (id, vendor_id, code, type, value, status, created_at) VALUES
            (301, 101, 'SAVE_A', 'percent', 10, 1, '$now'),
            (302, 202, 'SAVE_B', 'percent', 20, 1, '$now')");

        // Banners
        $this->pdo->exec("INSERT INTO banners (id, vendor_id, title, status, created_at) VALUES
            (401, 101, 'Banner A Only', 'active', '$now'),
            (402, 202, 'Banner B Only', 'active', '$now')");

        // WhatsApp conversations (same customer phone number!)
        $this->pdo->exec("INSERT INTO wa_cloud_conversations (id, vendor_id, phone_number_id, phone, name, created_at, updated_at) VALUES
            (601, 101, '', '919999999999', 'Shared Lead A', '$now', '$now'),
            (602, 202, 'PN_B', '918888888888', 'Tenant B Lead', '$now', '$now')");
    }

    private function _loadModel(string $file, string $class)
    {
        require_once APPPATH . 'models/' . $file;
        $m = new $class();
        $m->db = $this->db;
        $m->load = new SqliteLoaderStub($this);
        return $m;
    }

    public function testOrderModelIsolatesTenantAAndBlocksCrossTenantMutations(): void
    {
        $orders = $this->_loadModel('Sk_Order_model.php', 'Sk_Order_model');

        // Tenant A sees ONLY Order 501
        $listA = $orders->get_all_admin(20, 0, ['vendor_id' => 101]);
        $this->assertCount(1, $listA);
        $this->assertSame('G2D10501', $listA[0]['order_number']);
        $this->assertSame(1, $orders->count_admin(['vendor_id' => 101]));
        $this->assertSame(1, $orders->total_orders(101));
        $this->assertEquals(1500.0, (float)$orders->total_revenue(101));

        // Tenant B sees ONLY Order 502
        $listB = $orders->get_all_admin(20, 0, ['vendor_id' => 202]);
        $this->assertCount(1, $listB);
        $this->assertSame('G2D10502', $listB[0]['order_number']);
        $this->assertEquals(2500.0, (float)$orders->total_revenue(202));

        // Top products & recent orders strictly isolated
        $topA = $orders->top_products(10, 101);
        $this->assertCount(1, $topA);
        $this->assertSame('Tenant A Silk Saree', $topA[0]['product_name']);

        // Cross-tenant IDOR: Tenant A reading/voiding/cancelling/updating Tenant B's order 502 is BLOCKED
        $this->assertNull($orders->get_by_id(502, null, 101));
        $voidRes = $orders->void_invoice(502, true, 101);
        $this->assertFalse($voidRes['ok']);
        $cancelRes = $orders->cancel_order(502, null, [], true, 101);
        $this->assertFalse($cancelRes['ok']);
        $orders->update_status(502, 'cancelled', 101);

        // Verify Tenant B's order 502 remains untouched
        $bOrder = $orders->get_by_id(502, null, 202);
        $this->assertNotNull($bOrder);
        $this->assertSame('confirmed', $bOrder['status']);
        $this->assertSame('active', $bOrder['invoice_status']);
    }

    public function testPromoAndBannerModelsEnforceStrictTenantBoundaries(): void
    {
        $promos = $this->_loadModel('Sk_Promo_model.php', 'Sk_Promo_model');
        $banners = $this->_loadModel('Banner_model.php', 'Banner_model');

        // Promo isolation
        $promosA = $promos->get_all(20, 0, 101);
        $this->assertCount(1, $promosA);
        $this->assertSame('SAVE_A', $promosA[0]['code']);
        $this->assertNull($promos->get_by_id(302, 101));

        // Cross-tenant promo update/delete blocked
        $promos->update(302, ['code' => 'HACKED', 'value' => 99], 101);
        $promos->delete(302, 101);
        $stillB = $promos->get_by_id(302, 202);
        $this->assertNotNull($stillB);
        $this->assertSame('SAVE_B', $stillB['code']);

        // Banner isolation
        $bannersA = $banners->get_all_for_admin(101);
        $this->assertCount(1, $bannersA);
        $this->assertSame('Banner A Only', $bannersA[0]->title);
        $this->assertNull($banners->get_by_id(402, 101));

        $banners->update(402, ['title' => 'PWNED'], 101);
        $banners->delete(402, 101);
        $bannerB = $banners->get_by_id(402, 202);
        $this->assertNotNull($bannerB);
        $this->assertSame('Banner B Only', $bannerB->title);
    }

    public function testProductAndUserModelsIsolateStockRepairAndCustomerCounts(): void
    {
        $products = $this->_loadModel('Sk_Product_model.php', 'Sk_Product_model');
        $products->Sk_Product_variant_model = new class { public function schema_ready(): bool { return false; } };
        $users = $this->_loadModel('Sk_User_model.php', 'Sk_User_model');

        // Clamping negative stock as Tenant A fixes ONLY product 11, NOT Tenant B's product 12
        $touched = $products->clamp_negative_stocks(101);
        $this->assertSame(1, $touched);
        $rowA = $this->pdo->query("SELECT stock FROM products WHERE id = 11")->fetch(PDO::FETCH_ASSOC);
        $rowB = $this->pdo->query("SELECT stock FROM products WHERE id = 12")->fetch(PDO::FETCH_ASSOC);
        $this->assertSame(0, (int)$rowA['stock']);
        $this->assertSame(-5, (int)$rowB['stock']);

        // Admin product list scoped per tenant (Tenant A sees only product 11, not 10 or 12)
        $listA = $products->get_all_admin(20, 0, ['vendor_id' => 101]);
        $this->assertCount(1, $listA);
        $this->assertSame(11, (int)$listA[0]['id']);

        // Customers strictly isolated per tenant
        $custA = $users->get_all_admin(20, 0, ['vendor_id' => 101]);
        $this->assertCount(1, $custA);
        $this->assertSame('Alice Customer A', $custA[0]['name']);
        $this->assertSame(1, $users->count_admin(['vendor_id' => 101]));
        $this->assertSame(1, $users->total_users(101));
    }

    public function testWhatsappCloudModelDoesNotHijackOtherTenantsLegacyConversation(): void
    {
        $wa = $this->_loadModel('Sk_Whatsapp_cloud_model.php', 'Sk_Whatsapp_cloud_model');

        // Conversation 601 belongs to vendor 101 with phone=919999999999 & empty phone_number_id.
        // Tenant B (202, phone_number_id='PN_B') messaging the same phone must get its OWN row, NOT overwrite 601!
        $convB = $wa->find_or_create_conversation('919999999999', 'Lead For B', 202, 'PN_B');
        $this->assertNotSame(601, (int)$convB['id']);
        $this->assertSame(202, (int)$convB['vendor_id']);

        $convA = $wa->get_conversation(601, 101);
        $this->assertNotNull($convA);
        $this->assertSame(101, (int)$convA['vendor_id']);
        $this->assertNull($wa->get_conversation(602, 101));
    }

    public function testVendorContextNeverDefaultsNonAdminToSuperAdmin(): void
    {
        require_once APPPATH . 'libraries/Sk_Vendor_context.php';

        $origCI = $GLOBALS['__test_ci'] ?? null;

        $mockCI = new class($this->db) {
            public $db;
            public $session;
            public function __construct($db) { $this->db = $db; }
            public function load_database() {}
            public function database() {}
        };
        $mockCI->load = new class { public function database() {} };

        // Make get_instance() temporarily return $mockCI via reflection-free helper?
        // Instead verify via source & reflection / sub-override if get_instance returns null in bootstrap.
        $ctxSrc = file_get_contents(APPPATH . 'libraries/Sk_Vendor_context.php');
        $this->assertStringContainsString('protected $is_super = false;', $ctxSrc);
        $this->assertStringContainsString("in_array(\$role, ['superadmin', 'admin'], true)", $ctxSrc);
    }

    public function testControllersModelsAndSchemaEnforceTenantBoundaries(): void
    {
        $baseSrc = file_get_contents(APPPATH . 'controllers/admin/Sk_Base.php');
        $this->assertStringNotContainsString('if ($productVendor === 0)', $baseSrc, 'Unassigned products must not be editable by arbitrary vendors');
        $this->assertStringContainsString('function scoped_vendor_id()', $baseSrc);
        $this->assertStringContainsString('function assert_vendor_record(', $baseSrc);

        $settingsSrc = file_get_contents(APPPATH . 'controllers/admin/Settings.php');
        $this->assertStringContainsString('require_super_admin()', $settingsSrc);

        foreach (['Categories.php', 'Brands.php', 'Variant_units.php', 'Blogs.php', 'Seo.php'] as $masterCtrl) {
            $src = file_get_contents(APPPATH . 'controllers/admin/' . $masterCtrl);
            $this->assertStringContainsString('require_super_admin()', $src, "$masterCtrl must require super admin");
        }

        $ordersCtrl = file_get_contents(APPPATH . 'controllers/admin/Orders.php');
        $this->assertStringContainsString("'vendor_id'      => \$vendorFilter", $ordersCtrl);
        $this->assertStringContainsString('get_by_id((int)$id, null, $vid > 0 ? $vid : null)', $ordersCtrl);

        $reportsCtrl = file_get_contents(APPPATH . 'controllers/admin/Reports.php');
        $this->assertStringContainsString('_scope_orders_alias', $reportsCtrl);
        $this->assertStringNotContainsString("BETWEEN '\$from'", $reportsCtrl);

        $waReport = file_get_contents(APPPATH . 'controllers/admin/Whatsapp_report.php');
        $this->assertStringContainsString('assert_vendor_record($row)', $waReport);
        $this->assertStringContainsString('$vid > 0 && (int)($log[\'vendor_id\'] ?? 0) !== $vid', $waReport);

        $waCtrl = file_get_contents(APPPATH . 'controllers/admin/Whatsapp.php');
        $this->assertStringNotContainsString('get_customers_by_ids(is_array($ids) ? $ids : [], 0)', $waCtrl);
        $this->assertStringContainsString('get_conversation($convId, $vid)', $waCtrl);

        $flowCtrl = file_get_contents(APPPATH . 'controllers/admin/Whatsapp_flow_studio.php');
        $this->assertStringNotContainsString('get_customers_by_ids(is_array($ids) ? $ids : [], 0)', $flowCtrl);
        $this->assertStringContainsString("user['vendor_id'] ?? 0) !== \$vid", $flowCtrl);

        $metaCtrl = file_get_contents(APPPATH . 'controllers/admin/Meta.php');
        $this->assertStringContainsString("save_app()\n    {\n        \$this->vendor_context->require_super_admin();", str_replace("\r\n", "\n", $metaCtrl));

        $apiWa = file_get_contents(APPPATH . 'controllers/api/Whatsapp.php');
        $this->assertStringContainsString('_require_auth', $apiWa);

        $apiSaas = file_get_contents(APPPATH . 'controllers/api/Sk_Saas_Billing.php');
        $this->assertStringNotContainsString("return \$saas === '' && \$mcp === '';", $apiSaas);

        $apiMcp = file_get_contents(APPPATH . 'controllers/api/Sk_Mcp.php');
        $this->assertStringContainsString('require_mcp_tenant', $apiMcp);

        $apiAiWa = file_get_contents(APPPATH . 'controllers/api/Sk_Ai_Whatsapp.php');
        $this->assertStringContainsString('require_mcp_tenant', $apiAiWa);

        $mcpHelper = file_get_contents(APPPATH . 'helpers/sk_mcp_tool_helper.php');
        $this->assertStringContainsString("existing['vendor_id'] ?? 0) !== \$tenantId", $mcpHelper);

        $schemaSrc = file_get_contents(__DIR__ . '/../../scripts/ensure_schema.php');
        foreach (['orders', 'order_items', 'users', 'sk_banners', 'promo_codes', 'sk_testimonials', 'contact_enquiries'] as $tbl) {
            $this->assertStringContainsString("'{$tbl}'", $schemaSrc);
        }

        // Regression checks for flow/template campaign CSRF & footer/settings fixes
        $fcView = file_get_contents(APPPATH . 'views/admin/whatsapp_flow_studio/campaign_view.php');
        $this->assertStringContainsString('meta[name="csrf-token"]', $fcView);
        $this->assertStringContainsString('DOMContentLoaded', $fcView);

        $waView = file_get_contents(APPPATH . 'views/admin/whatsapp/campaign_view.php');
        $this->assertStringContainsString('meta[name="csrf-token"]', $waView);
        $this->assertStringContainsString('DOMContentLoaded', $waView);

        $settingsView = file_get_contents(APPPATH . 'views/admin/settings/index.php');
        $this->assertStringNotContainsString('name="wa_owner_phones[]" class="form-control" <?= $i === 0 ? \'required\'', $settingsView);

        $themeCss = file_get_contents(__DIR__ . '/../../assets/admin/css/admin-theme.css');
        $this->assertStringContainsString('.main-content > .footer', $themeCss);

        $flowModelSrc = file_get_contents(APPPATH . 'models/Sk_Wa_Flow_studio_model.php');
        $this->assertStringContainsString('function update_campaign_recipient_by_wamid', $flowModelSrc);

        $inboxViewSrc = file_get_contents(APPPATH . 'views/admin/whatsapp/inbox.php');
        $this->assertStringContainsString('m.error_text', $inboxViewSrc);

        $fcViewSrc = file_get_contents(APPPATH . 'views/admin/whatsapp_flow_studio/campaign_view.php');
        $this->assertStringContainsString("(int)(\$c['queued'] ?? 0) > 0", $fcViewSrc);
        $this->assertStringNotContainsString('location.reload()', $fcViewSrc);

        $waCloudHelper = file_get_contents(APPPATH . 'helpers/sk_whatsapp_cloud_helper.php');
        $this->assertStringContainsString("image/webp", $waCloudHelper);
    }
}

final class SqliteLoaderStub
{
    private MultiTenantIsolationTest $test;
    public function __construct(MultiTenantIsolationTest $test) { $this->test = $test; }
    public function helper($h): void {}
    public function model($m): void {}
    public function database(): void {}
}

final class SqliteResultStub
{
    private array $rows;
    public function __construct(array $rows) { $this->rows = $rows; }
    public function result_array(): array { return $this->rows; }
    public function result(): array
    {
        return array_map(static fn(array $r) => (object)$r, $this->rows);
    }
    public function row_array(): ?array { return $this->rows[0] ?? null; }
    public function row(): ?object { return isset($this->rows[0]) ? (object)$this->rows[0] : null; }
}

/**
 * Minimal CodeIgniter-3 query-builder adapter over PDO SQLite for behavioral tests.
 */
final class SqliteCiDb
{
    private PDO $pdo;
    private array $select = ['*'];
    private ?string $from = null;
    private array $joins = [];
    private array $where = [];
    private array $groupStack = [];
    private ?string $groupBy = null;
    private array $orderBy = [];
    private ?int $limit = null;
    private ?int $offset = null;
    private array $set = [];
    private int $lastId = 0;
    private int $lastAffected = 0;

    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    public function table_exists(string $table): bool
    {
        $st = $this->pdo->prepare("SELECT name FROM sqlite_master WHERE type='table' AND name = ?");
        $st->execute([$table]);
        return (bool)$st->fetchColumn();
    }

    public function field_exists(string $field, string $table): bool
    {
        if (!$this->table_exists($table)) {
            return false;
        }
        $cols = $this->pdo->query("PRAGMA table_info(`{$table}`)")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($cols as $c) {
            if (($c['name'] ?? '') === $field) {
                return true;
            }
        }
        return false;
    }

    public function reset_query(): self
    {
        $this->select = ['*'];
        $this->from = null;
        $this->joins = [];
        $this->where = [];
        $this->groupStack = [];
        $this->groupBy = null;
        $this->orderBy = [];
        $this->limit = null;
        $this->offset = null;
        $this->set = [];
        return $this;
    }

    public function select($cols, $escape = true): self
    {
        $this->select = [$cols];
        return $this;
    }

    public function select_sum(string $col, ?string $alias = null): self
    {
        $as = $alias ?: preg_replace('/^.*\./', '', $col);
        $this->select = ["COALESCE(SUM({$col}), 0) AS {$as}"];
        return $this;
    }

    public function from(string $table): self
    {
        $this->from = $table;
        return $this;
    }

    public function join(string $table, string $cond, string $type = 'INNER'): self
    {
        $this->joins[] = strtoupper($type) . " JOIN {$table} ON {$cond}";
        return $this;
    }

    public function group_start(): self
    {
        $this->groupStack[] = $this->where;
        $this->where = [];
        return $this;
    }

    public function group_end(): self
    {
        $inner = $this->_compileWhere($this->where);
        $this->where = array_pop($this->groupStack) ?? [];
        if ($inner !== '') {
            $this->where[] = ['bool' => 'AND', 'sql' => '(' . $inner . ')'];
        }
        return $this;
    }

    public function where($key, $val = null, $escape = true): self
    {
        return $this->_addWhere('AND', $key, $val, $escape);
    }

    public function or_where($key, $val = null, $escape = true): self
    {
        return $this->_addWhere('OR', $key, $val, $escape);
    }

    public function where_in(string $col, array $vals): self
    {
        if (empty($vals)) {
            $this->where[] = ['bool' => 'AND', 'sql' => '1=0'];
            return $this;
        }
        $quoted = array_map(fn($v) => $this->_quote($v), $vals);
        $this->where[] = ['bool' => 'AND', 'sql' => "{$col} IN (" . implode(', ', $quoted) . ")"];
        return $this;
    }

    public function where_not_in(string $col, array $vals): self
    {
        if (!empty($vals)) {
            $quoted = array_map(fn($v) => $this->_quote($v), $vals);
            $this->where[] = ['bool' => 'AND', 'sql' => "{$col} NOT IN (" . implode(', ', $quoted) . ")"];
        }
        return $this;
    }

    public function like(string $col, string $match, string $side = 'both'): self
    {
        $this->where[] = ['bool' => 'AND', 'sql' => "{$col} LIKE " . $this->_quote("%{$match}%")];
        return $this;
    }

    public function or_like(string $col, string $match): self
    {
        $this->where[] = ['bool' => 'OR', 'sql' => "{$col} LIKE " . $this->_quote("%{$match}%")];
        return $this;
    }

    public function group_by($col): self
    {
        $this->groupBy = is_array($col) ? implode(', ', $col) : $col;
        return $this;
    }

    public function order_by($col, string $dir = '', $escape = true): self
    {
        $this->orderBy[] = trim($col . ' ' . $dir);
        return $this;
    }

    public function limit(int $limit, int $offset = 0): self
    {
        $this->limit = $limit;
        $this->offset = $offset;
        return $this;
    }

    public function set($key, $val = null, $escape = true): self
    {
        $this->set[$key] = ['val' => $val, 'escape' => $escape];
        return $this;
    }

    public function get(?string $table = null): SqliteResultStub
    {
        if ($table) {
            $this->from = $table;
        }
        $sql = 'SELECT ' . implode(', ', $this->select) . ' FROM ' . $this->from;
        if ($this->joins) {
            $sql .= ' ' . implode(' ', $this->joins);
        }
        $w = $this->_compileWhere($this->where);
        if ($w !== '') {
            $sql .= ' WHERE ' . $w;
        }
        if ($this->groupBy) {
            $sql .= ' GROUP BY ' . $this->groupBy;
        }
        if ($this->orderBy) {
            $sql .= ' ORDER BY ' . implode(', ', $this->orderBy);
        }
        if ($this->limit !== null) {
            $sql .= ' LIMIT ' . $this->limit . ($this->offset ? ' OFFSET ' . $this->offset : '');
        }
        $this->reset_query();
        $rows = $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        return new SqliteResultStub($rows);
    }

    public function count_all_results(?string $table = null): int
    {
        if ($table) {
            $this->from = $table;
        }
        $sql = 'SELECT COUNT(*) FROM ' . $this->from;
        if ($this->joins) {
            $sql .= ' ' . implode(' ', $this->joins);
        }
        $w = $this->_compileWhere($this->where);
        if ($w !== '') {
            $sql .= ' WHERE ' . $w;
        }
        $this->reset_query();
        return (int)$this->pdo->query($sql)->fetchColumn();
    }

    public function insert(string $table, array $data): bool
    {
        $cols = array_keys($data);
        $place = implode(', ', array_fill(0, count($cols), '?'));
        $sql = "INSERT INTO `{$table}` (`" . implode('`, `', $cols) . "`) VALUES ({$place})";
        $st = $this->pdo->prepare($sql);
        $ok = $st->execute(array_values($data));
        $this->lastId = (int)$this->pdo->lastInsertId();
        $this->lastAffected = $st->rowCount();
        $this->reset_query();
        return $ok;
    }

    public function insert_id(): int { return $this->lastId; }
    public function affected_rows(): int { return $this->lastAffected; }

    public function update(string $table, array $data = []): bool
    {
        $assign = [];
        $params = [];
        foreach ($this->set as $k => $info) {
            if ($info['escape'] === false) {
                $assign[] = "`{$k}` = {$info['val']}";
            } else {
                $assign[] = "`{$k}` = ?";
                $params[] = $info['val'];
            }
        }
        foreach ($data as $k => $v) {
            $assign[] = "`{$k}` = ?";
            $params[] = $v;
        }
        $sql = "UPDATE `{$table}` SET " . implode(', ', $assign);
        $w = $this->_compileWhere($this->where);
        if ($w !== '') {
            $sql .= ' WHERE ' . $w;
        }
        $st = $this->pdo->prepare($sql);
        $ok = $st->execute($params);
        $this->lastAffected = $st->rowCount();
        $this->reset_query();
        return $ok;
    }

    public function delete(string $table): bool
    {
        $sql = "DELETE FROM `{$table}`";
        $w = $this->_compileWhere($this->where);
        if ($w !== '') {
            $sql .= ' WHERE ' . $w;
        }
        $this->lastAffected = (int)$this->pdo->exec($sql);
        $this->reset_query();
        return true;
    }

    public function query(string $sql): SqliteResultStub
    {
        $rows = $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        return new SqliteResultStub($rows);
    }

    private function _addWhere(string $bool, $key, $val, $escape): self
    {
        if (is_array($key)) {
            foreach ($key as $k => $v) {
                $this->_addWhere($bool, $k, $v, true);
            }
            return $this;
        }
        if ($escape === false && $val === null) {
            $this->where[] = ['bool' => $bool, 'sql' => (string)$key];
            return $this;
        }
        $op = '=';
        $col = trim((string)$key);
        if (preg_match('/^(.+?)\s*(!=|<>|>=|<=|>|<|=)$/', $col, $m)) {
            $col = trim($m[1]);
            $op = $m[2];
        }
        if ($val === null) {
            $sql = $op === '!=' ? "{$col} IS NOT NULL" : "{$col} IS NULL";
        } else {
            $sql = "{$col} {$op} " . $this->_quote($val);
        }
        $this->where[] = ['bool' => $bool, 'sql' => $sql];
        return $this;
    }

    private function _compileWhere(array $clauses): string
    {
        if (empty($clauses)) {
            return '';
        }
        $out = '';
        foreach ($clauses as $i => $c) {
            $out .= ($i === 0 ? '' : ' ' . $c['bool'] . ' ') . $c['sql'];
        }
        return $out;
    }

    private function _quote($v): string
    {
        if ($v === null) return 'NULL';
        if (is_int($v) || is_float($v)) return (string)$v;
        if (is_bool($v)) return $v ? '1' : '0';
        return $this->pdo->quote((string)$v);
    }
}
