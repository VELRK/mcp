<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Sk_Whatsapp_cloud_model extends CI_Model {

    public function __construct() {
        parent::__construct();
        $this->load->helper('sk_whatsapp_cloud');
        sk_wa_cloud_ensure_schema();
    }

    public function list_templates(?int $vendorId = null): array {
        if ($vendorId !== null && $vendorId > 0 && $this->db->field_exists('vendor_id', 'wa_cloud_templates')) {
            $this->db->where('vendor_id', (int)$vendorId);
        }
        return $this->db->order_by('updated_at', 'DESC')->get('wa_cloud_templates')->result_array();
    }

    public function get_template(int $id, ?int $vendorId = null): ?array {
        $this->db->where('id', $id);
        if ($vendorId !== null && $vendorId > 0 && $this->db->field_exists('vendor_id', 'wa_cloud_templates')) {
            $this->db->where('vendor_id', (int)$vendorId);
        }
        $row = $this->db->get('wa_cloud_templates')->row_array();
        return $row ?: null;
    }

    public function find_template_by_event(int $vendorId, string $eventKey): ?array {
        if ($vendorId < 1 || $eventKey === '' || !$this->db->field_exists('event_key', 'wa_cloud_templates')) {
            return null;
        }
        $row = $this->db->where('vendor_id', $vendorId)
            ->where('event_key', $eventKey)
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get('wa_cloud_templates')
            ->row_array();
        return $row ?: null;
    }

    public function find_template_by_name(int $vendorId, string $name, string $language = 'en'): ?array {
        if ($vendorId < 1 || $name === '') {
            return null;
        }
        $row = $this->db->where('vendor_id', $vendorId)
            ->where('name', $name)
            ->where('language', $language)
            ->limit(1)
            ->get('wa_cloud_templates')
            ->row_array();
        return $row ?: null;
    }

    public function find_template_for_inbox(string $name, int $vendorId = 0): ?array {
        $name = trim($name);
        if ($name === '') {
            return null;
        }
        if ($vendorId > 0 && $this->db->field_exists('vendor_id', 'wa_cloud_templates')) {
            $row = $this->db->where('vendor_id', $vendorId)
                ->where('name', $name)
                ->order_by('id', 'DESC')
                ->limit(1)
                ->get('wa_cloud_templates')
                ->row_array();
            if ($row) {
                return $row;
            }
        }
        $row = $this->db->where('name', $name)
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get('wa_cloud_templates')
            ->row_array();
        return $row ?: null;
    }

    public function latest_message(int $conversationId): ?array {
        if ($conversationId < 1) {
            return null;
        }
        $row = $this->db->where('conversation_id', $conversationId)
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get('wa_cloud_messages')
            ->row_array();
        return $row ?: null;
    }

    /**
     * @return array<string,string>
     */
    public function campaign_variables_by_wamid(string $wamid): array {
        $wamid = trim($wamid);
        if ($wamid === '' || !$this->db->table_exists('wa_cloud_campaign_recipients')) {
            return [];
        }
        $row = $this->db->select('variables_json')
            ->where('wamid', $wamid)
            ->limit(1)
            ->get('wa_cloud_campaign_recipients')
            ->row_array();
        $decoded = json_decode((string)($row['variables_json'] ?? ''), true);
        if (!is_array($decoded)) {
            return [];
        }
        $out = [];
        foreach ($decoded as $key => $value) {
            if (is_array($value) || is_object($value)) {
                continue;
            }
            $out[(string)((int)$key)] = (string)$value;
        }
        return $out;
    }

    public function list_event_templates(int $vendorId): array {
        if ($vendorId < 1 || !$this->db->field_exists('event_key', 'wa_cloud_templates')) {
            return [];
        }
        return $this->db->where('vendor_id', $vendorId)
            ->where('event_key IS NOT NULL', null, false)
            ->where('event_key !=', '')
            ->order_by('id', 'ASC')
            ->get('wa_cloud_templates')
            ->result_array();
    }

    public function save_template(array $data, int $id = 0): int {
        $now = date('Y-m-d H:i:s');
        $data['updated_at'] = $now;
        if ($id > 0) {
            $this->db->where('id', $id)->update('wa_cloud_templates', $data);
            return $id;
        }
        $data['created_at'] = $now;
        if (!isset($data['vendor_id'])) {
            $data['vendor_id'] = 0;
        }
        $this->db->insert('wa_cloud_templates', $data);
        return (int)$this->db->insert_id();
    }

    public function delete_template(int $id, ?int $vendorId = null): bool {
        $this->db->where('id', $id);
        if ($vendorId !== null && $vendorId > 0 && $this->db->field_exists('vendor_id', 'wa_cloud_templates')) {
            $this->db->where('vendor_id', (int)$vendorId);
        }
        $this->db->delete('wa_cloud_templates');
        return $this->db->affected_rows() > 0;
    }

    public function upsert_meta_template(array $remote, ?int $vendorId = null): int {
        $name = trim((string)($remote['name'] ?? ''));
        $lang = trim((string)($remote['language'] ?? 'en'));
        if ($name === '') {
            return 0;
        }
        $kind = 'text';
        $body = '';
        $header = '';
        $footer = '';
        $buttons = [];
        foreach ((array)($remote['components'] ?? []) as $c) {
            $type = strtoupper((string)($c['type'] ?? ''));
            if ($type === 'BODY') {
                $body = (string)($c['text'] ?? '');
            } elseif ($type === 'HEADER') {
                $fmt = strtoupper((string)($c['format'] ?? 'TEXT'));
                if ($fmt === 'IMAGE') {
                    $kind = 'image';
                } elseif ($fmt === 'VIDEO') {
                    $kind = 'video';
                } elseif ($fmt === 'DOCUMENT') {
                    $kind = 'document';
                } else {
                    $header = (string)($c['text'] ?? '');
                }
            } elseif ($type === 'FOOTER') {
                $footer = (string)($c['text'] ?? '');
            } elseif ($type === 'BUTTONS' && !empty($c['buttons']) && is_array($c['buttons'])) {
                $buttons = sk_wa_cloud_decode_buttons($c['buttons']);
            }
        }
        $vid = $vendorId !== null ? (int)$vendorId : 0;
        if ($this->db->field_exists('vendor_id', 'wa_cloud_templates') && $vid > 0) {
            $this->db->where('vendor_id', $vid);
        }
        $existing = $this->db->where('name', $name)->where('language', $lang)->get('wa_cloud_templates')->row_array();
        $payload = [
            'name'         => $name,
            'language'     => $lang,
            'category'     => (string)($remote['category'] ?? 'UTILITY'),
            'kind'         => $kind,
            'body_text'    => $body,
            'header_text'  => $header,
            'footer_text'  => $footer,
            'meta_id'      => (string)($remote['id'] ?? ''),
            'status'       => (string)($remote['status'] ?? 'PENDING'),
            'meta_payload' => json_encode($remote, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ];
        if ($this->db->field_exists('buttons_json', 'wa_cloud_templates') && $buttons) {
            $payload['buttons_json'] = json_encode($buttons, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        if ($this->db->field_exists('vendor_id', 'wa_cloud_templates')) {
            $payload['vendor_id'] = $vid;
        }
        return $this->save_template($payload, $existing ? (int)$existing['id'] : 0);
    }

    public function list_conversations(string $search = '', int $limit = 80, ?int $vendorId = null): array {
        if ($vendorId !== null && $vendorId > 0 && $this->db->field_exists('vendor_id', 'wa_cloud_conversations')) {
            $this->db->where('vendor_id', (int)$vendorId);
        }
        if ($search !== '') {
            $this->db->group_start()->like('phone', $search)->or_like('name', $search)->group_end();
        }
        return $this->db->order_by('last_at', 'DESC', false)
            ->order_by('id', 'DESC')
            ->limit($limit)
            ->get('wa_cloud_conversations')
            ->result_array();
    }

    public function rebind_conversation_phone(int $conversationId, string $phoneNumberId): void
    {
        $phoneNumberId = trim($phoneNumberId);
        if ($conversationId < 1 || $phoneNumberId === '') {
            return;
        }
        $this->db->where('id', $conversationId)->update('wa_cloud_conversations', [
            'phone_number_id' => $phoneNumberId,
            'updated_at'      => date('Y-m-d H:i:s'),
        ]);
    }

    public function get_conversation(int $id, ?int $vendorId = null): ?array {
        $this->db->where('id', $id);
        if ($vendorId !== null && $vendorId > 0 && $this->db->field_exists('vendor_id', 'wa_cloud_conversations')) {
            $this->db->where('vendor_id', (int)$vendorId);
        }
        $row = $this->db->get('wa_cloud_conversations')->row_array();
        return $row ?: null;
    }

    public function find_or_create_conversation(string $phone, string $name = '', ?int $vendorId = null, ?string $phoneNumberId = null): array {
        $phone = sk_wa_cloud_normalize_phone($phone);
        $phoneNumberId = $phoneNumberId !== null ? trim((string)$phoneNumberId) : '';
        $this->db->where('phone', $phone);
        if ($phoneNumberId !== '') {
            $this->db->where('phone_number_id', $phoneNumberId);
        } elseif ($vendorId !== null && $vendorId > 0) {
            $this->db->group_start()
                ->where('vendor_id', (int)$vendorId)
                ->or_where('vendor_id IS NULL', null, false)
                ->group_end();
        }
        $row = $this->db->order_by('id', 'ASC')->limit(1)->get('wa_cloud_conversations')->row_array();
        // Legacy rows keyed only by customer phone (no tenant columns yet).
        if (!$row && $phoneNumberId !== '') {
            $this->db->where('phone', $phone)
                ->group_start()
                    ->where('phone_number_id IS NULL', null, false)
                    ->or_where('phone_number_id', '')
                ->group_end();
            if ($vendorId !== null && $vendorId > 0) {
                $this->db->group_start()
                    ->where('vendor_id', (int)$vendorId)
                    ->or_where('vendor_id IS NULL', null, false)
                    ->or_where('vendor_id', 0)
                    ->group_end();
            }
            $legacy = $this->db->order_by('id', 'ASC')
                ->limit(1)
                ->get('wa_cloud_conversations')
                ->row_array();
            if ($legacy) {
                $row = $legacy;
            }
        }
        $now = date('Y-m-d H:i:s');
        $update = [];
        if ($vendorId !== null && $vendorId > 0) {
            $update['vendor_id'] = (int)$vendorId;
        }
        if ($phoneNumberId !== '') {
            $update['phone_number_id'] = $phoneNumberId;
        }
        if ($row) {
            if ($name !== '' && trim((string)($row['name'] ?? '')) === '') {
                $update['name'] = $name;
            }
            if ($update) {
                $update['updated_at'] = $now;
                $this->db->where('id', $row['id'])->update('wa_cloud_conversations', $update);
                $row = $this->db->where('id', $row['id'])->get('wa_cloud_conversations')->row_array() ?: $row;
            }
            return $row;
        }
        $insert = [
            'phone'      => $phone,
            'name'       => $name,
            'unread'     => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ];
        if ($vendorId !== null && $vendorId > 0) {
            $insert['vendor_id'] = (int)$vendorId;
        }
        if ($phoneNumberId !== '') {
            $insert['phone_number_id'] = $phoneNumberId;
        }
        $this->db->insert('wa_cloud_conversations', $insert);
        return $this->db->where('id', (int)$this->db->insert_id())->get('wa_cloud_conversations')->row_array();
    }

    public function add_message(int $conversationId, array $data): int {
        $now = date('Y-m-d H:i:s');
        $data['conversation_id'] = $conversationId;
        $data['created_at'] = $data['created_at'] ?? $now;
        $this->db->insert('wa_cloud_messages', $data);
        $id = (int)$this->db->insert_id();

        $preview = trim((string)($data['body'] ?? ''));
        if ($preview === '') {
            $preview = ucfirst((string)($data['type'] ?? 'message'));
        }
        $preview = mb_substr($preview, 0, 180);
        $dir = (string)($data['direction'] ?? 'out');
        $update = [
            'last_message'   => $preview,
            'last_direction' => $dir,
            'last_at'        => $now,
            'updated_at'     => $now,
        ];
        if ($dir === 'in') {
            $this->db->set('unread', 'unread+1', false);
        }
        $this->db->where('id', $conversationId)->update('wa_cloud_conversations', $update);
        return $id;
    }

    public function list_messages(int $conversationId, int $afterId = 0): array {
        $this->db->where('conversation_id', $conversationId);
        if ($afterId > 0) {
            $this->db->where('id >', $afterId)->order_by('id', 'ASC');
        } else {
            $this->db->order_by('created_at', 'ASC')->order_by('id', 'ASC');
        }
        return $this->db->limit(200)->get('wa_cloud_messages')->result_array();
    }

    /**
     * History / coexistence sync. Does not mark the thread unread or jump it ahead of newer live chats.
     */
    public function add_synced_message(int $conversationId, array $data): int
    {
        $wamid = trim((string)($data['wamid'] ?? ''));
        if ($wamid !== '') {
            $existing = $this->find_by_wamid($wamid);
            if ($existing) {
                $upd = [];
                $existingBody = trim((string)($existing['body'] ?? ''));
                $newBody = trim((string)($data['body'] ?? ''));
                if ($newBody !== '' && ($existingBody === '' || $existingBody === '[Media]')) {
                    $upd['body'] = $newBody;
                }
                if (!empty($data['media_id']) && empty($existing['media_id'])) {
                    $upd['media_id'] = (string)$data['media_id'];
                }
                $newType = (string)($data['type'] ?? '');
                if ($newType !== '' && $newType !== 'text' && (string)($existing['type'] ?? '') === 'text') {
                    $upd['type'] = $newType;
                }
                if ($upd) {
                    $this->db->where('id', (int)$existing['id'])->update('wa_cloud_messages', $upd);
                }
                return (int)$existing['id'];
            }
        }

        $now = date('Y-m-d H:i:s');
        $created = trim((string)($data['created_at'] ?? ''));
        if ($created === '') {
            $created = $now;
        }
        $data['conversation_id'] = $conversationId;
        $data['created_at'] = $created;
        $this->db->insert('wa_cloud_messages', $data);
        $id = (int)$this->db->insert_id();

        $conv = $this->db->where('id', $conversationId)->get('wa_cloud_conversations')->row_array();
        $lastAt = trim((string)($conv['last_at'] ?? ''));
        if ($lastAt === '' || $created >= $lastAt) {
            $preview = trim((string)($data['body'] ?? ''));
            if ($preview === '') {
                $preview = ucfirst((string)($data['type'] ?? 'message'));
            }
            $this->db->where('id', $conversationId)->update('wa_cloud_conversations', [
                'last_message'   => mb_substr($preview, 0, 180),
                'last_direction' => (string)($data['direction'] ?? 'in'),
                'last_at'        => $created,
                'updated_at'     => $now,
            ]);
        }
        return $id;
    }

    public function update_synced_body(string $wamid, string $body, string $type = ''): void
    {
        $wamid = trim($wamid);
        if ($wamid === '') {
            return;
        }
        $row = $this->find_by_wamid($wamid);
        if (!$row) {
            return;
        }
        $upd = ['body' => $body];
        if ($type !== '' && strlen($type) <= 16) {
            $upd['type'] = $type;
        }
        $this->db->where('id', (int)$row['id'])->update('wa_cloud_messages', $upd);
    }

    public function mark_read(int $conversationId): void {
        $this->db->where('id', $conversationId)->update('wa_cloud_conversations', [
            'unread'     => 0,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function find_by_wamid(string $wamid): ?array {
        if ($wamid === '') {
            return null;
        }
        $row = $this->db->where('wamid', $wamid)->get('wa_cloud_messages')->row_array();
        return $row ?: null;
    }

    public function update_message_status(string $wamid, string $status, string $error = ''): void {
        if ($wamid === '') {
            return;
        }
        $upd = ['status' => $status];
        if ($error !== '') {
            $upd['error_text'] = $error;
        }
        $this->db->where('wamid', $wamid)->update('wa_cloud_messages', $upd);
        $this->update_campaign_recipient_by_wamid($wamid, $status, $error);
        $CI =& get_instance();
        if ($CI && isset($CI->load) && $this->db->table_exists('wa_flow_campaign_recipients')) {
            if (!isset($CI->Sk_Wa_Flow_studio_model)) {
                $CI->load->model('Sk_Wa_Flow_studio_model');
            }
            if (isset($CI->Sk_Wa_Flow_studio_model) && method_exists($CI->Sk_Wa_Flow_studio_model, 'update_campaign_recipient_by_wamid')) {
                $CI->Sk_Wa_Flow_studio_model->update_campaign_recipient_by_wamid($wamid, $status, $error);
            }
        }
    }

    public function update_message_media(int $id, string $mediaUrl, string $mediaId = '', string $type = ''): void {
        if ($id < 1 || $mediaUrl === '') {
            return;
        }
        $upd = ['media_url' => $mediaUrl];
        if ($mediaId !== '') {
            $upd['media_id'] = $mediaId;
        }
        if (in_array($type, ['image', 'video', 'audio', 'document', 'sticker'], true)) {
            $upd['type'] = $type;
        }
        $this->db->where('id', $id)->update('wa_cloud_messages', $upd);
    }

    public function list_campaigns(int $vendorId = 0): array {
        if (!$this->db->table_exists('wa_cloud_campaigns')) {
            return [];
        }
        $this->db->select('c.*, t.name AS template_name, t.language AS template_language, t.status AS template_status')
            ->from('wa_cloud_campaigns c')
            ->join('wa_cloud_templates t', 't.id = c.template_id', 'left');
        if ($vendorId > 0) {
            $this->db->group_start()
                ->where('c.vendor_id', $vendorId)
                ->or_where('t.vendor_id', $vendorId)
                ->group_end();
        }
        return $this->db->order_by('c.id', 'DESC')->get()->result_array();
    }

    public function get_campaign(int $id, int $vendorId = 0): ?array {
        if ($id < 1 || !$this->db->table_exists('wa_cloud_campaigns')) {
            return null;
        }
        $this->db->select('c.*, t.name AS template_name, t.language AS template_language, t.kind AS template_kind, t.body_text, t.variable_map, t.status AS template_status, t.vendor_id AS template_vendor_id')
            ->from('wa_cloud_campaigns c')
            ->join('wa_cloud_templates t', 't.id = c.template_id', 'left')
            ->where('c.id', $id);
        if ($vendorId > 0) {
            $this->db->group_start()
                ->where('c.vendor_id', $vendorId)
                ->or_where('t.vendor_id', $vendorId)
                ->group_end();
        }
        $row = $this->db->get()->row_array();
        return $row ?: null;
    }

    public function create_campaign(string $name, int $templateId, array $recipients, int $vendorId = 0, array $extra = []): int {
        $now = date('Y-m-d H:i:s');
        $total = count($recipients);
        sk_wa_cloud_ensure_schema();
        $row = [
            'vendor_id'   => $vendorId > 0 ? $vendorId : 0,
            'name'        => $name,
            'template_id' => $templateId,
            'status'      => 'draft',
            'total'       => $total,
            'queued'      => $total,
            'sent'        => 0,
            'delivered'   => 0,
            'read_count'  => 0,
            'failed'      => 0,
            'created_at'  => $now,
            'updated_at'  => $now,
        ];
        if ($this->db->field_exists('media_url', 'wa_cloud_campaigns') && array_key_exists('media_url', $extra)) {
            $row['media_url'] = $extra['media_url'];
        }
        if ($this->db->field_exists('var_overrides', 'wa_cloud_campaigns') && array_key_exists('var_overrides', $extra)) {
            $row['var_overrides'] = $extra['var_overrides'];
        }
        $this->db->insert('wa_cloud_campaigns', $row);
        $id = (int)$this->db->insert_id();
        foreach ($recipients as $r) {
            $rec = [
                'campaign_id'    => $id,
                'user_id'        => (int)($r['user_id'] ?? 0) ?: null,
                'phone'          => (string)($r['phone'] ?? ''),
                'name'           => (string)($r['name'] ?? ''),
                'status'         => 'queued',
                'variables_json' => isset($r['variables']) ? json_encode($r['variables'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                'updated_at'     => $now,
            ];
            if ($this->db->field_exists('media_url', 'wa_cloud_campaign_recipients') && !empty($r['media_url'])) {
                $rec['media_url'] = (string)$r['media_url'];
            }
            $this->db->insert('wa_cloud_campaign_recipients', $rec);
        }
        return $id;
    }

    public function list_recipients(int $campaignId, int $limit = 200, int $offset = 0, string $status = ''): array {
        if ($status !== '') {
            $this->db->where('status', $status);
        }
        return $this->db->where('campaign_id', $campaignId)
            ->order_by('id', 'ASC')
            ->limit($limit, $offset)
            ->get('wa_cloud_campaign_recipients')
            ->result_array();
    }

    public function count_recipients(int $campaignId, string $status = ''): int {
        if ($status !== '') {
            $this->db->where('status', $status);
        }
        return (int)$this->db->where('campaign_id', $campaignId)->count_all_results('wa_cloud_campaign_recipients');
    }

    public function next_queued_recipients(int $campaignId, int $limit = 25): array {
        return $this->db->where('campaign_id', $campaignId)
            ->where('status', 'queued')
            ->order_by('id', 'ASC')
            ->limit($limit)
            ->get('wa_cloud_campaign_recipients')
            ->result_array();
    }

    public function update_recipient(int $id, array $data): void {
        $data['updated_at'] = date('Y-m-d H:i:s');
        $this->db->where('id', $id)->update('wa_cloud_campaign_recipients', $data);
    }

    public function mark_campaign_sending(int $id): void {
        $now = date('Y-m-d H:i:s');
        $row = $this->get_campaign($id);
        $upd = ['status' => 'sending', 'updated_at' => $now];
        if ($row && empty($row['started_at'])) {
            $upd['started_at'] = $now;
        }
        $this->db->where('id', $id)->update('wa_cloud_campaigns', $upd);
    }

    public function update_campaign_recipient_by_wamid(string $wamid, string $status, string $error = ''): void {
        if ($wamid === '' || !$this->db->table_exists('wa_cloud_campaign_recipients')) {
            return;
        }
        $row = $this->db->where('wamid', $wamid)->get('wa_cloud_campaign_recipients')->row_array();
        if (!$row) {
            return;
        }
        $allowed = ['sent', 'delivered', 'read', 'failed'];
        if (!in_array($status, $allowed, true)) {
            return;
        }
        $upd = ['status' => $status, 'updated_at' => date('Y-m-d H:i:s')];
        if ($error !== '') {
            $upd['error_text'] = $error;
        }
        $this->db->where('id', (int)$row['id'])->update('wa_cloud_campaign_recipients', $upd);
        $this->recount_campaign((int)$row['campaign_id']);
    }

    public function recount_campaign(int $id): void {
        if ($id < 1 || !$this->db->table_exists('wa_cloud_campaign_recipients')) {
            return;
        }
        $rows = $this->db->select('status, COUNT(*) AS n', false)
            ->where('campaign_id', $id)
            ->group_by('status')
            ->get('wa_cloud_campaign_recipients')
            ->result_array();
        $counts = [
            'queued'    => 0,
            'sent'      => 0,
            'delivered' => 0,
            'read'      => 0,
            'failed'    => 0,
        ];
        $total = 0;
        foreach ($rows as $r) {
            $st = (string)($r['status'] ?? '');
            $n = (int)($r['n'] ?? 0);
            $total += $n;
            if (isset($counts[$st])) {
                $counts[$st] = $n;
            }
        }
        $sentOrBetter = $counts['sent'] + $counts['delivered'] + $counts['read'];
        $deliveredOrBetter = $counts['delivered'] + $counts['read'];
        $now = date('Y-m-d H:i:s');
        $status = 'sending';
        $finished = null;
        if ($counts['queued'] === 0) {
            $status = $counts['failed'] === $total && $total > 0 ? 'failed' : 'sent';
            $finished = $now;
        }
        $existing = $this->db->select('status, started_at, finished_at')->where('id', $id)->get('wa_cloud_campaigns')->row_array();
        if ($existing && in_array((string)$existing['status'], ['draft', 'cancelled'], true) && $counts['queued'] === $total) {
            $status = (string)$existing['status'];
            $finished = null;
        } elseif ($counts['queued'] === 0 && !empty($existing['finished_at'])) {
            $finished = $existing['finished_at'];
        }
        $this->db->where('id', $id)->update('wa_cloud_campaigns', [
            'total'       => $total,
            'queued'      => $counts['queued'],
            'sent'        => $sentOrBetter,
            'delivered'   => $deliveredOrBetter,
            'read_count'  => $counts['read'],
            'failed'      => $counts['failed'],
            'status'      => $status,
            'updated_at'  => $now,
            'finished_at' => $finished,
        ]);
    }

    public function list_customers_with_phone(string $search = '', int $limit = 250, int $vendorId = 0): array {
        $this->_apply_customer_phone_scope($search, $vendorId);
        return $this->db->select('id, name, email, phone')
            ->order_by('name', 'ASC')
            ->limit($limit)
            ->get('users')
            ->result_array();
    }

    public function count_customers_with_phone(string $search = '', int $vendorId = 0): int {
        $this->_apply_customer_phone_scope($search, $vendorId);
        return (int)$this->db->count_all_results('users');
    }

    public function list_customer_ids_with_phone(int $vendorId = 0): array {
        $this->_apply_customer_phone_scope('', $vendorId);
        $rows = $this->db->select('id')->get('users')->result_array();
        return array_map(static function ($r) {
            return (int)$r['id'];
        }, $rows);
    }

    public function get_customers_by_ids(array $ids, int $vendorId = 0): array {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) {
            return [];
        }
        $this->_apply_customer_phone_scope('', $vendorId);
        return $this->db->select('id, name, email, phone')
            ->where_in('id', $ids)
            ->get('users')
            ->result_array();
    }

    private function _apply_customer_phone_scope(string $search, int $vendorId = 0): void {
        // Any non-empty phone (Customers list shows the number; campaigns need the same rows).
        $this->db->where('phone IS NOT NULL', null, false);
        $this->db->where('phone !=', '');
        if ($this->db->field_exists('deleted_at', 'users')) {
            $this->db->group_start()
                ->where('deleted_at IS NULL', null, false)
                ->or_where('deleted_at', '')
                ->group_end();
        }
        // Mirror Sk_User_model::_apply_admin_filters vendor rule exactly.
        if ($vendorId > 0 && $this->db->field_exists('vendor_id', 'users')) {
            $this->db->where('vendor_id', (int)$vendorId);
        }
        $search = trim($search);
        if ($search !== '') {
            $this->db->group_start()
                ->like('name', $search)
                ->or_like('email', $search)
                ->or_like('phone', $search)
                ->group_end();
        }
    }
}
