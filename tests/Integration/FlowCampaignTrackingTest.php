<?php
declare(strict_types=1);

namespace Tests\Integration;

use PDO;
use PHPUnit\Framework\TestCase;

final class FlowCampaignTrackingTest extends TestCase
{
    private PDO $pdo;
    private FlowTestCiDb $db;

    protected function setUp(): void
    {
        parent::setUp();
        putenv('WA_CLOUD_APP_SECRET=phpunit-flow-tracking-secret-32c!!');
        $_ENV['WA_CLOUD_APP_SECRET'] = 'phpunit-flow-tracking-secret-32c!!';

        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->_createSchema();
        $this->db = new FlowTestCiDb($this->pdo);

        $GLOBALS['__ft_db'] = $this->db;
        $GLOBALS['__ft_load'] = new FlowTestLoaderStub();

        if (!class_exists('CI_Model', false)) {
            eval('class CI_Model { public $db; public $load; public function __construct() { $this->db = $GLOBALS["__ft_db"] ?? null; $this->load = $GLOBALS["__ft_load"] ?? null; } }');
        }
        $GLOBALS['__ft_ci'] = new class {
            public $db;
            public $load;
            public function __construct() {
                $this->db = $GLOBALS['__ft_db'];
                $this->load = $GLOBALS['__ft_load'];
            }
        };
        if (!function_exists('sk_wa_flow_studio_ensure_schema')) {
            eval('function sk_wa_flow_studio_ensure_schema(): void {}');
        }

        require_once APPPATH . 'helpers/sk_wa_flow_tracking_helper.php';
        require_once APPPATH . 'models/Sk_Flow_tracking_model.php';
        require_once APPPATH . 'models/Sk_Role_model.php';
    }

    private function _createSchema(): void
    {
        $this->pdo->exec("
            CREATE TABLE vendors (id INTEGER PRIMARY KEY, business_name TEXT, owner_name TEXT);
            CREATE TABLE roles (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, slug TEXT);
            CREATE TABLE permissions (id INTEGER PRIMARY KEY AUTOINCREMENT, module TEXT, action TEXT, slug TEXT, description TEXT);
            CREATE TABLE role_permissions (id INTEGER PRIMARY KEY AUTOINCREMENT, role_id INTEGER, permission_id INTEGER);
            CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, vendor_id INTEGER, name TEXT, phone TEXT, email TEXT);
            CREATE TABLE wa_flows (id INTEGER PRIMARY KEY AUTOINCREMENT, vendor_id INTEGER, name TEXT, slug TEXT, meta_flow_id TEXT, meta_status TEXT, builder_json TEXT);
            CREATE TABLE wa_flow_campaigns (id INTEGER PRIMARY KEY AUTOINCREMENT, vendor_id INTEGER, name TEXT, flow_id INTEGER, var_overrides TEXT, delivery_mode TEXT DEFAULT 'template', template_id INTEGER, template_name TEXT, status TEXT, scheduled_at TEXT, total INTEGER DEFAULT 0, queued INTEGER DEFAULT 0, sent INTEGER DEFAULT 0, delivered INTEGER DEFAULT 0, read_count INTEGER DEFAULT 0, failed INTEGER DEFAULT 0, completed_submissions_count INTEGER DEFAULT 0, started_at TEXT, finished_at TEXT, created_at TEXT, updated_at TEXT);
            CREATE TABLE wa_flow_campaign_recipients (id INTEGER PRIMARY KEY AUTOINCREMENT, campaign_id INTEGER, user_id INTEGER, phone TEXT, name TEXT, status TEXT, wamid TEXT, error_text TEXT, payload_json TEXT, sent_at TEXT, updated_at TEXT);
            CREATE TABLE wa_flow_submissions (id INTEGER PRIMARY KEY AUTOINCREMENT, vendor_id INTEGER, flow_id INTEGER, meta_flow_id TEXT, contact_phone TEXT, flow_token TEXT, payload_json TEXT, status TEXT, created_at TEXT, updated_at TEXT);
            CREATE TABLE wa_cloud_conversations (id INTEGER PRIMARY KEY AUTOINCREMENT, vendor_id INTEGER, phone TEXT, contact_name TEXT, created_at TEXT, updated_at TEXT);
            CREATE TABLE wa_cloud_messages (id INTEGER PRIMARY KEY AUTOINCREMENT, vendor_id INTEGER, conversation_id INTEGER, direction TEXT, type TEXT, body TEXT, status TEXT, created_at TEXT);
            CREATE TABLE flow_campaigns (id INTEGER PRIMARY KEY AUTOINCREMENT, legacy_campaign_id INTEGER UNIQUE, campaign_code TEXT UNIQUE, tenant_id INTEGER DEFAULT 0, flow_id INTEGER, flow_name TEXT, meta_flow_id TEXT, name TEXT, delivery_mode TEXT DEFAULT 'template', template_id INTEGER, template_name TEXT, status TEXT DEFAULT 'draft', scheduled_at TEXT, sent_at TEXT, completed_at TEXT, total_recipients INTEGER DEFAULT 0, queued_count INTEGER DEFAULT 0, sent_count INTEGER DEFAULT 0, delivered_count INTEGER DEFAULT 0, read_count INTEGER DEFAULT 0, failed_count INTEGER DEFAULT 0, completed_submissions_count INTEGER DEFAULT 0, var_overrides_json TEXT, created_by INTEGER, created_at TEXT, updated_at TEXT);
            CREATE TABLE flow_campaign_messages (id INTEGER PRIMARY KEY AUTOINCREMENT, campaign_id INTEGER, legacy_recipient_id INTEGER, tenant_id INTEGER DEFAULT 0, flow_id INTEGER DEFAULT 0, meta_flow_id TEXT, user_id INTEGER, customer_name TEXT, customer_phone TEXT, phone_number_id TEXT, wamid TEXT UNIQUE, flow_token TEXT, delivery_mode TEXT DEFAULT 'template', template_id INTEGER, template_name TEXT, campaign_source TEXT DEFAULT 'flow_campaign', status TEXT DEFAULT 'queued', error_text TEXT, request_payload_json TEXT, sent_at TEXT, delivered_at TEXT, read_at TEXT, created_at TEXT, updated_at TEXT);
            CREATE TABLE flow_submissions (id INTEGER PRIMARY KEY AUTOINCREMENT, submission_uid TEXT UNIQUE, tenant_id INTEGER DEFAULT 0, campaign_id INTEGER, campaign_message_id INTEGER, flow_id INTEGER DEFAULT 0, flow_name TEXT, meta_flow_id TEXT, user_id INTEGER, customer_name TEXT, customer_phone TEXT, phone_number_id TEXT, inbound_wamid TEXT UNIQUE, outbound_wamid TEXT, flow_token TEXT, campaign_source TEXT DEFAULT 'flow_campaign', delivery_mode TEXT DEFAULT 'template', status TEXT DEFAULT 'completed', is_complete INTEGER DEFAULT 1, conversation_id INTEGER, raw_response_json TEXT, raw_webhook_json TEXT, submitted_at TEXT, created_at TEXT, updated_at TEXT);
            CREATE TABLE flow_screen_responses (id INTEGER PRIMARY KEY AUTOINCREMENT, submission_id INTEGER, tenant_id INTEGER DEFAULT 0, flow_id INTEGER DEFAULT 0, screen_order INTEGER DEFAULT 0, screen_id TEXT, screen_title TEXT, answers_json TEXT, completed INTEGER DEFAULT 1, created_at TEXT);
            CREATE TABLE flow_submission_answers (id INTEGER PRIMARY KEY AUTOINCREMENT, submission_id INTEGER, screen_response_id INTEGER, tenant_id INTEGER DEFAULT 0, campaign_id INTEGER, flow_id INTEGER DEFAULT 0, screen_id TEXT, screen_title TEXT, field_key TEXT, field_label TEXT, field_type TEXT, answer_value TEXT, answer_display TEXT, sort_order INTEGER DEFAULT 0, created_at TEXT);
        ");

        $builderA = json_encode([
            'version' => '7.0',
            'screens' => [
                ['id' => 'SCREEN_ONE', 'title' => 'Profile Step', 'layout' => ['children' => [
                    ['type' => 'TextInput', 'name' => 'full_name', 'label' => 'Full Name'],
                ]]],
                ['id' => 'SCREEN_TWO', 'title' => 'Preference Step', 'layout' => ['children' => [
                    ['type' => 'Dropdown', 'name' => 'plan', 'label' => 'Selected Plan', 'data-source' => [
                        ['id' => 'pro', 'title' => 'Pro Monthly'],
                        ['id' => 'ent', 'title' => 'Enterprise'],
                    ]],
                ]]],
                ['id' => 'SCREEN_THREE', 'title' => 'Notes Step', 'layout' => ['children' => [
                    ['type' => 'TextArea', 'name' => 'notes', 'label' => 'Customer Notes'],
                ]]],
            ],
        ]);
        $now = date('Y-m-d H:i:s');
        $this->pdo->exec("
            INSERT INTO vendors (id, business_name, owner_name) VALUES (101, 'Alpha Mart', 'Alice'), (202, 'Beta Store', 'Bob');
            INSERT INTO wa_flows (id, vendor_id, name, slug, meta_flow_id, meta_status, builder_json) VALUES
                (10, 101, 'Onboarding Survey', 'onboard', 'MF_101_10', 'PUBLISHED', " . $this->pdo->quote($builderA) . "),
                (11, 101, 'Feedback Flow', 'feedback', 'MF_101_11', 'PUBLISHED', " . $this->pdo->quote($builderA) . "),
                (20, 202, 'Beta Survey', 'beta_sv', 'MF_202_20', 'PUBLISHED', " . $this->pdo->quote($builderA) . ");
            INSERT INTO wa_flow_campaigns (id, vendor_id, name, flow_id, delivery_mode, template_name, status, total, queued, sent, delivered, read_count, failed, created_at, updated_at) VALUES
                (1, 101, 'Alpha Wave 1', 10, 'template', 'flow_onboard_10', 'sent', 2, 0, 2, 2, 1, 0, '{$now}', '{$now}'),
                (2, 101, 'Alpha Wave 2 Same Flow', 10, 'interactive', NULL, 'sent', 1, 0, 1, 1, 0, 0, '{$now}', '{$now}'),
                (3, 101, 'Alpha Second Flow', 11, 'template', 'flow_feedback_11', 'sent', 1, 0, 1, 1, 0, 0, '{$now}', '{$now}'),
                (4, 202, 'Beta Campaign', 20, 'template', 'flow_beta_20', 'sent', 1, 0, 1, 1, 0, 0, '{$now}', '{$now}');
            INSERT INTO wa_cloud_conversations (id, vendor_id, phone, contact_name, created_at, updated_at) VALUES
                (50, 101, '919800000001', 'Ravi Kumar', '{$now}', '{$now}');
            INSERT INTO wa_cloud_messages (id, vendor_id, conversation_id, direction, type, body, status, created_at) VALUES
                (500, 101, 50, 'out', 'template', 'Campaign: Alpha Wave 1', 'read', '{$now}');
        ");
    }

    private function _model(): \Sk_Flow_tracking_model
    {
        $m = new \Sk_Flow_tracking_model();
        $m->db = $this->db;
        $m->load = $GLOBALS['__ft_load'];
        return $m;
    }

    public function testSameFlowMultipleCampaignsMultiTenantAndContextCorrelation(): void
    {
        $m = $this->_model();
        $m->sync_legacy_campaigns(0);
        $fc1 = $m->get_campaign(1, 101);
        $fc2 = $m->get_campaign(2, 101);
        $fc3 = $m->get_campaign(3, 101);
        $fc4 = $m->get_campaign(4, 202);
        $this->assertNotNull($fc1);
        $this->assertNotNull($fc2);
        $this->assertNull($m->get_campaign(4, 101), 'Tenant 101 must NOT read Tenant 202 campaign');

        // Even if fc.id collides with an earlier legacy_campaign_id, preferLegacy=true resolves legacy_campaign_id accurately
        $this->pdo->exec("INSERT INTO flow_campaigns (id, legacy_campaign_id, campaign_code, tenant_id, flow_id, name, status, created_at, updated_at) VALUES (99, 98, 'CMP-COLLIDE-98', 101, 10, 'Legacy 98', 'scheduled', '2026-12-12 00:00:00', '2026-12-12 00:00:00'), (98, 97, 'CMP-COLLIDE-97', 101, 10, 'Legacy 97', 'failed', '2026-12-12 00:00:00', '2026-12-12 00:00:00')");
        $resolved98 = $m->get_campaign(98, 101);
        $this->assertSame('CMP-COLLIDE-98', $resolved98['campaign_code']);
        $this->assertSame('scheduled', $resolved98['status']);

        $tok1 = sk_wa_flow_build_correlation_token(101, (int)$fc1['id'], 10, '919800000001');
        $msgId1 = $m->record_outbound_message([
            'campaign_id'    => (int)$fc1['id'],
            'tenant_id'      => 101,
            'flow_id'        => 10,
            'meta_flow_id'   => 'MF_101_10',
            'customer_name'  => 'Ravi Kumar',
            'customer_phone' => '919800000001',
            'wamid'          => 'wamid.out.a1',
            'flow_token'     => $tok1,
            'delivery_mode'  => 'template',
            'template_name'  => 'flow_onboard_10',
            'status'         => 'sent',
        ]);
        $m->apply_status_webhook('wamid.out.a1', 'delivered');
        $m->apply_status_webhook('wamid.out.a1', 'read');

        $tok2 = sk_wa_flow_build_correlation_token(101, (int)$fc2['id'], 10, '919800000002');
        $m->record_outbound_message([
            'campaign_id'    => (int)$fc2['id'],
            'tenant_id'      => 101,
            'flow_id'        => 10,
            'meta_flow_id'   => 'MF_101_10',
            'customer_name'  => 'Priya S',
            'customer_phone' => '919800000002',
            'wamid'          => 'wamid.out.a2',
            'flow_token'     => $tok2,
            'delivery_mode'  => 'interactive',
            'status'         => 'sent',
        ]);

        $tok4 = sk_wa_flow_build_correlation_token(202, (int)$fc4['id'], 20, '919800000099');
        $m->record_outbound_message([
            'campaign_id'    => (int)$fc4['id'],
            'tenant_id'      => 202,
            'flow_id'        => 20,
            'meta_flow_id'   => 'MF_202_20',
            'customer_name'  => 'Beta User',
            'customer_phone' => '919800000099',
            'wamid'          => 'wamid.out.b1',
            'flow_token'     => $tok4,
            'status'         => 'sent',
        ]);

        // Submission 1: correlated by signed flow_token -> Campaign 1
        $res1 = $m->record_webhook_submission([
            'tenant_id'       => 101,
            'peer'            => '919800000001',
            'inbound_wamid'   => 'wamid.in.1',
            'context_wamid'   => '',
            'conversation_id' => 50,
            'response_json'   => json_encode([
                'flow_token' => $tok1,
                'full_name'  => 'Ravi Kumar',
                'plan'       => 'pro',
                'notes'      => 'Very fast!',
            ]),
            'submitted_at'    => '2026-12-12 10:15:00',
        ]);
        $this->assertFalse($res1['duplicate']);
        $this->assertSame((int)$fc1['id'], $res1['campaign_id']);
        $this->assertSame(101, $res1['tenant_id']);

        // Submission 2: correlated by context.id even if Meta omits flow_token -> Campaign 2 (same Flow 10!)
        $res2 = $m->record_webhook_submission([
            'tenant_id'     => 101,
            'peer'          => '919800000002',
            'inbound_wamid' => 'wamid.in.2',
            'context_wamid' => 'wamid.out.a2',
            'response_json' => json_encode(['full_name' => 'Priya S', 'plan' => 'ent']),
            'submitted_at'  => '2026-12-12 11:00:00',
        ]);
        $this->assertSame((int)$fc2['id'], $res2['campaign_id']);
        $this->assertSame(10, $res2['flow_id']);

        // Submission 3 (Tenant 202)
        $resB = $m->record_webhook_submission([
            'tenant_id'     => 202,
            'peer'          => '919800000099',
            'inbound_wamid' => 'wamid.in.b1',
            'context_wamid' => 'wamid.out.b1',
            'response_json' => json_encode(['flow_token' => $tok4, 'full_name' => 'Beta User']),
            'submitted_at'  => '2026-12-12 12:00:00',
        ]);
        $this->assertSame((int)$fc4['id'], $resB['campaign_id']);

        // Duplicate webhook retry with same inbound_wamid must NOT duplicate or re-increment!
        $dup = $m->record_webhook_submission([
            'tenant_id'     => 101,
            'peer'          => '919800000001',
            'inbound_wamid' => 'wamid.in.1',
            'response_json' => json_encode(['flow_token' => $tok1, 'full_name' => 'Ravi Kumar']),
        ]);
        $this->assertTrue($dup['duplicate']);
        $this->assertSame($res1['submission_id'], $dup['submission_id']);

        $camp1After = $m->get_campaign((int)$fc1['id'], 101);
        $this->assertSame(1, (int)$camp1After['completed_submissions_count']);

        // Strict cross-tenant IDOR check on details & lists
        $this->assertNull($m->get_response_detail($res1['submission_id'], 202));
        $this->assertNull($m->get_response_detail($resB['submission_id'], 101));

        $detailA = $m->get_response_detail($res1['submission_id'], 101);
        $this->assertNotNull($detailA);
        $this->assertCount(3, $detailA['screens']);
        $this->assertSame('Pro Monthly', $detailA['screens'][1]['items'][0]['answer_display']);
        $this->assertCount(1, $detailA['messages']);

        // Spoofed/tampered token trying to reference Tenant 101 from Tenant 202 webhook -> stays isolated to Tenant 202, unlinked!
        $forged = $m->record_webhook_submission([
            'tenant_id'     => 202,
            'peer'          => '919800000088',
            'inbound_wamid' => 'wamid.in.forged',
            'response_json' => json_encode([
                'flow_token' => 'fc|101|' . (int)$fc1['id'] . '|10|0|tampered00',
                'full_name'  => 'Attacker Test',
            ]),
        ]);
        $this->assertSame(202, $forged['tenant_id']);
        $this->assertSame(0, $forged['campaign_id']);
        $forgedDetail = $m->get_response_detail($forged['submission_id'], 202);
        $this->assertSame('unlinked', $forgedDetail['submission']['status']);

        // Missing campaign metadata webhook -> gracefully stored unlinked under own tenant
        $missing = $m->record_webhook_submission([
            'tenant_id'     => 101,
            'peer'          => '919800000077',
            'inbound_wamid' => 'wamid.in.missing',
            'response_json' => json_encode(['full_name' => 'Organic User']),
        ]);
        $this->assertSame(0, $missing['campaign_id']);
        $this->assertSame(101, $missing['tenant_id']);
    }

    public function testPaginationCombinedFiltersCsvExcelExportAndRbac(): void
    {
        $m = $this->_model();
        $m->sync_legacy_campaigns(0);
        $fc1 = $m->get_campaign(1, 101);
        $fc3 = $m->get_campaign(3, 101);
        $tok1 = sk_wa_flow_build_correlation_token(101, (int)$fc1['id'], 10, '919800000100');
        $tok3 = sk_wa_flow_build_correlation_token(101, (int)$fc3['id'], 11, '919800000200');

        for ($i = 1; $i <= 30; $i++) {
            $day = str_pad((string)(1 + ($i % 9)), 2, '0', STR_PAD_LEFT);
            $useCamp3 = ($i <= 5);
            $m->record_webhook_submission([
                'tenant_id'     => 101,
                'peer'          => $useCamp3 ? '919800009999' : ('9198000001' . str_pad((string)$i, 2, '0', STR_PAD_LEFT)),
                'customer_name' => $useCamp3 ? 'Special Target ' . $i : 'Customer ' . $i,
                'inbound_wamid' => 'wamid.bulk.' . $i,
                'response_json' => json_encode([
                    'flow_token' => $useCamp3 ? $tok3 : $tok1,
                    'full_name'  => $useCamp3 ? ('Special Target ' . $i) : ('=SUM(A1) Customer ' . $i),
                ]),
                'submitted_at'  => '2026-12-' . $day . ' 09:00:00',
            ]);
        }

        // Pagination check: page 1 & page 2 with size 10, plus 25
        $p1 = $m->list_responses(101, ['sort' => 'newest'], 1, 10);
        $this->assertSame(30, $p1['total']);
        $this->assertSame(3, $p1['total_pages']);
        $this->assertCount(10, $p1['rows']);

        $p2 = $m->list_responses(101, ['sort' => 'newest'], 2, 25);
        $this->assertCount(5, $p2['rows']);
        $this->assertSame(2, $p2['total_pages']);

        // Combined filters: campaign 3 + flow 11 + phone + date range + search together
        $filtered = $m->list_responses(101, [
            'campaign_id' => (int)$fc3['id'],
            'flow_id'     => 11,
            'phone'       => '9999',
            'date_from'   => '2026-12-03',
            'date_to'     => '2026-12-06',
            'search'      => 'Special Target 4',
        ], 1, 10);
        $this->assertSame(1, $filtered['total']);
        $this->assertSame('Special Target 4', $filtered['rows'][0]['customer_name']);

        // Super admin views Tenant 101 + Tenant 202 combined (seed 1 in 202)
        $m->record_webhook_submission([
            'tenant_id'     => 202,
            'peer'          => '919822222222',
            'inbound_wamid' => 'wamid.b.export',
            'response_json' => json_encode(['full_name' => 'Tenant B Only']),
        ]);
        $this->assertSame(30, $m->list_responses(101, ['tenant_id' => 202], 1, 10)['total'], 'Vendor 101 cannot override tenant_id filter!');
        $this->assertSame(1, $m->list_responses(0, ['tenant_id' => 202], 1, 10)['total'], 'Super Admin CAN filter to Tenant 202!');

        // Export safety + Excel XML valid structure
        $this->assertSame("'=SUM(A1)", sk_wa_flow_csv_safe('=SUM(A1)'));
        $excel = sk_wa_flow_build_excel_xml(['Submission', 'Answer'], [['SUB-1', '=CMD()']], 'Report');
        $this->assertStringContainsString('<Workbook', $excel);
        $this->assertStringContainsString('&apos;=CMD()', $excel);

        // Staff RBAC permissions check via Sk_Role_model
        $rm = new \Sk_Role_model();
        $rm->db = $this->db;
        $this->pdo->exec("INSERT INTO roles (id, name, slug) VALUES (1, 'Super Admin', 'superadmin'), (2, 'Staff Reader', 'staff_reader'), (3, 'Staff Restricted', 'staff_restricted')");
        $rm->ensure_flow_permissions();
        $permViewId = (int)$this->pdo->query("SELECT id FROM permissions WHERE slug = 'flow_responses.view'")->fetchColumn();
        $this->pdo->exec("INSERT INTO role_permissions (role_id, permission_id) VALUES (2, {$permViewId})");

        $this->assertTrue($rm->role_has_permission(1, 'flow_campaigns.view'));
        $this->assertTrue($rm->role_has_permission(2, 'flow_responses.view'));
        $this->assertFalse($rm->role_has_permission(2, 'flow_responses.export'));
        $this->assertFalse($rm->role_has_permission(3, 'flow_campaigns.view'));
    }
}

final class FlowTestLoaderStub
{
    public function helper($name): void {}
    public function model($name): void {}
    public function database(): void {}
}

/**
 * Lightweight SQLite Query Builder adapter compatible with Sk_Flow_tracking_model & Sk_Role_model.
 */
final class FlowTestCiDb
{
    private PDO $pdo;
    private array $select = ['*'];
    private string $from = '';
    private array $joins = [];
    private array $where = [];
    private array $groupStack = [];
    private string $groupBy = '';
    private array $orderBy = [];
    private ?int $limit = null;
    private int $offset = 0;
    private array $set = [];
    private int $lastId = 0;

    public function __construct(PDO $pdo) { $this->pdo = $pdo; }
    public function table_exists(string $t): bool {
        $st = $this->pdo->prepare("SELECT 1 FROM sqlite_master WHERE type='table' AND name=?");
        $st->execute([$t]);
        return (bool)$st->fetchColumn();
    }
    public function field_exists(string $f, string $t): bool {
        if (!$this->table_exists($t)) return false;
        foreach ($this->pdo->query("PRAGMA table_info({$t})")->fetchAll(PDO::FETCH_ASSOC) as $c) {
            if ($c['name'] === $f) return true;
        }
        return false;
    }
    public function query(string $sql): bool { $this->pdo->exec($sql); return true; }
    public function select($cols, $escape = true): self { $this->select = [$cols]; return $this; }
    public function from(string $t): self { $this->from = $t; return $this; }
    public function join(string $t, string $cond, string $type = 'INNER'): self { $this->joins[] = strtoupper($type) . " JOIN {$t} ON {$cond}"; return $this; }
    public function group_start(): self { $this->groupStack[] = $this->where; $this->where = []; return $this; }
    public function group_end(): self {
        $inner = $this->_compileWhere($this->where);
        $this->where = array_pop($this->groupStack) ?? [];
        if ($inner !== '') $this->where[] = ['bool' => 'AND', 'sql' => "({$inner})"];
        return $this;
    }
    public function where($k, $v = null, $escape = true): self { return $this->_addWhere('AND', $k, $v, $escape); }
    public function or_where($k, $v = null, $escape = true): self { return $this->_addWhere('OR', $k, $v, $escape); }
    public function where_in(string $col, array $vals): self {
        if (!$vals) { $this->where[] = ['bool' => 'AND', 'sql' => '1=0']; return $this; }
        $this->where[] = ['bool' => 'AND', 'sql' => "{$col} IN (" . implode(', ', array_map([$this, '_q'], $vals)) . ")"];
        return $this;
    }
    public function like(string $c, string $m): self { $this->where[] = ['bool' => 'AND', 'sql' => "{$c} LIKE " . $this->_q("%{$m}%")]; return $this; }
    public function or_like(string $c, string $m): self { $this->where[] = ['bool' => 'OR', 'sql' => "{$c} LIKE " . $this->_q("%{$m}%")]; return $this; }
    public function group_by($c): self { $this->groupBy = is_array($c) ? implode(', ', $c) : $c; return $this; }
    public function order_by($c, string $d = ''): self { $this->orderBy[] = trim($c . ' ' . $d); return $this; }
    public function limit(int $l, int $o = 0): self { $this->limit = $l; $this->offset = $o; return $this; }
    public function count_all(string $t): int { return (int)$this->pdo->query("SELECT COUNT(*) FROM {$t}")->fetchColumn(); }
    public function count_all_results(?string $t = null): int {
        if ($t !== null) $this->from = $t;
        $sql = "SELECT COUNT(*) FROM {$this->from}" . ($this->joins ? ' ' . implode(' ', $this->joins) : '');
        $w = $this->_compileWhere($this->where);
        if ($w !== '') $sql .= " WHERE {$w}";
        $this->_reset();
        return (int)$this->pdo->query($sql)->fetchColumn();
    }
    public function get(?string $t = null): FlowTestCiResult {
        if ($t !== null) $this->from = $t;
        $sql = "SELECT " . implode(', ', $this->select) . " FROM {$this->from}" . ($this->joins ? ' ' . implode(' ', $this->joins) : '');
        $w = $this->_compileWhere($this->where);
        if ($w !== '') $sql .= " WHERE {$w}";
        if ($this->groupBy !== '') $sql .= " GROUP BY {$this->groupBy}";
        if ($this->orderBy) $sql .= " ORDER BY " . implode(', ', $this->orderBy);
        if ($this->limit !== null) $sql .= " LIMIT {$this->limit} OFFSET {$this->offset}";
        $rows = $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        $this->_reset();
        return new FlowTestCiResult($rows);
    }
    public function insert(string $t, array $data): bool {
        $cols = implode(', ', array_keys($data));
        $vals = implode(', ', array_map([$this, '_q'], array_values($data)));
        $this->pdo->exec("INSERT INTO {$t} ({$cols}) VALUES ({$vals})");
        $this->lastId = (int)$this->pdo->lastInsertId();
        $this->_reset();
        return true;
    }
    public function insert_id(): int { return $this->lastId; }
    public function update(string $t, array $data): bool {
        $all = array_merge($this->set, $data);
        $sets = [];
        foreach ($all as $k => $v) $sets[] = "{$k} = " . $this->_q($v);
        $sql = "UPDATE {$t} SET " . implode(', ', $sets);
        $w = $this->_compileWhere($this->where);
        if ($w !== '') $sql .= " WHERE {$w}";
        $this->pdo->exec($sql);
        $this->_reset();
        return true;
    }
    private function _addWhere(string $bool, $k, $v, $escape): self {
        if (is_array($k)) { foreach ($k as $ck => $cv) $this->_addWhere($bool, $ck, $cv, $escape); return $this; }
        if ($v === null && $escape === false) { $this->where[] = ['bool' => $bool, 'sql' => $k]; return $this; }
        if ($v === null) { $this->where[] = ['bool' => $bool, 'sql' => "{$k} IS NULL"]; return $this; }
        if (preg_match('/^(.+?)\s*(>=|<=|!=|<>|>|<)$/', $k, $m)) {
            $this->where[] = ['bool' => $bool, 'sql' => trim($m[1]) . " {$m[2]} " . $this->_q($v)];
            return $this;
        }
        $this->where[] = ['bool' => $bool, 'sql' => "{$k} = " . $this->_q($v)];
        return $this;
    }
    private function _compileWhere(array $items): string {
        if (!$items) return '';
        $s = '';
        foreach ($items as $i => $it) $s .= ($i === 0 ? '' : " {$it['bool']} ") . $it['sql'];
        return $s;
    }
    private function _q($v): string {
        if ($v === null) return 'NULL';
        if (is_bool($v)) return $v ? '1' : '0';
        if (is_int($v) || is_float($v)) return (string)$v;
        return $this->pdo->quote((string)$v);
    }
    private function _reset(): void {
        $this->select = ['*']; $this->from = ''; $this->joins = []; $this->where = [];
        $this->groupStack = []; $this->groupBy = ''; $this->orderBy = [];
        $this->limit = null; $this->offset = 0; $this->set = [];
    }
}

final class FlowTestCiResult
{
    private array $rows;
    public function __construct(array $rows) { $this->rows = $rows; }
    public function result_array(): array { return $this->rows; }
    public function row_array(): ?array { return $this->rows[0] ?? null; }
}
