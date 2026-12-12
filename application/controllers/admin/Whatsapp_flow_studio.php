<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'controllers/admin/Sk_Base.php';

/**
 * WhatsApp Flow Studio — create/edit/validate/publish Meta Flows per vendor.
 */
class Whatsapp_flow_studio extends Sk_Base {

    public function __construct() {
        parent::__construct();
        $this->load->helper(['sk_whatsapp_cloud', 'sk_wa_flow_studio', 'sk_wa_flow_tracking']);
        $this->load->model(['Sk_Wa_Flow_studio_model', 'Sk_Flow_tracking_model']);
        sk_wa_flow_studio_ensure_schema();
        sk_wa_flow_tracking_ensure_schema();
    }

    private function _vid(): int {
        $vid = (int)$this->current_vendor_id();
        if ($vid < 1) {
            $vid = (int)$this->session->userdata('wa_ops_vendor_id');
        }
        return $vid;
    }

    /** Strict tenant boundary: 0 for Super Admin; vendor_id (>0) for Vendor Admin / Vendor Staff. */
    private function _scope_vid(): int {
        $vid = $this->_vid();
        if ($vid > 0) {
            return $vid;
        }
        if ($this->is_super_admin()) {
            return 0;
        }
        // Platform staff without vendor_id: enforce vendor_id=0 or explicit role-permitted scope
        return $this->has_flow_permission('flow_campaigns.view') || $this->has_flow_permission('flow_responses.view') ? 0 : 1;
    }

    /** @return list<array{id:int,name:string}> */
    private function _vendors_for_filter(int $scopeVid): array {
        if ($scopeVid > 0 || !$this->db->table_exists('vendors')) {
            return [];
        }
        $rows = $this->db->select('id, business_name, owner_name')->order_by('business_name', 'ASC')->get('vendors')->result_array();
        $out = [];
        foreach ($rows as $r) {
            $label = trim((string)($r['business_name'] ?? '')) ?: trim((string)($r['owner_name'] ?? '')) ?: ('Tenant #' . (int)$r['id']);
            $out[] = ['id' => (int)$r['id'], 'name' => $label];
        }
        return $out;
    }

    /** Extract sanitized combined filters (never trusts client tenant_id unless super admin). */
    private function _build_response_filters(int $scopeVid): array {
        $perPage = (int)$this->input->get('per_page');
        if (!in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 25;
        }
        $sort = strtolower(trim((string)$this->input->get('sort', TRUE)));
        return [
            'search'        => trim((string)$this->input->get('search', TRUE)),
            'campaign_id'   => max(0, (int)$this->input->get('campaign_id')),
            'flow_id'       => max(0, (int)$this->input->get('flow_id')),
            'customer_name' => trim((string)$this->input->get('customer_name', TRUE)),
            'phone'         => trim((string)$this->input->get('phone', TRUE)),
            'date_from'     => trim((string)$this->input->get('date_from', TRUE)),
            'date_to'       => trim((string)$this->input->get('date_to', TRUE)),
            'status'        => strtolower(trim((string)$this->input->get('status', TRUE))),
            'completion'    => strtolower(trim((string)$this->input->get('completion', TRUE))),
            'tenant_id'     => $scopeVid === 0 ? max(0, (int)$this->input->get('tenant_id')) : $scopeVid,
            'sort'          => $sort === 'oldest' ? 'oldest' : 'newest',
            'per_page'      => $perPage,
            'page'          => max(1, (int)$this->input->get('page')),
        ];
    }

    public function index() {
        $vid = $this->_vid();
        $settings = $this->Sk_Admin_model->get_settings();
        if ($vid > 0) {
            $settings['vendor_id'] = $vid;
        }
        $all = $this->Sk_Wa_Flow_studio_model->list_flows($vid);
        $data['title'] = 'WhatsApp Flow Studio';
        $data['flows_all'] = $all;
        $data['flows'] = $all;
        $data['filters'] = [
            'search'   => trim((string)$this->input->get('search', TRUE)),
            'category' => strtoupper(trim((string)$this->input->get('category', TRUE))),
            'status'   => strtoupper(trim((string)$this->input->get('status', TRUE))),
        ];
        $data['vendor_id'] = $vid;
        $data['ready'] = sk_wa_cloud_is_ready($settings, $vid > 0 ? $vid : null);
        $data['cfg'] = sk_wa_cloud_config($settings, $vid > 0 ? $vid : null);
        $this->render('whatsapp_flow_studio/index', $data);
    }

    public function create() {
        $vid = $this->_vid();
        if ($vid < 1 && !$this->is_super_admin()) {
            show_error('Select a vendor context to create a Flow.', 403);
            return;
        }
        $name = 'New flow ' . date('Y-m-d H:i');
        $builder = sk_wa_flow_studio_default_builder($name);
        $gen = sk_wa_flow_studio_generate_json($builder);
        $id = $this->Sk_Wa_Flow_studio_model->save([
            'vendor_id'         => $vid,
            'name'              => $name,
            'slug'              => 'flow_' . time(),
            'categories'        => 'OTHER',
            'flow_json_version' => '7.0',
            'data_api_version'  => '',
            'endpoint_uri'      => null,
            'builder_json'      => json_encode($builder, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'generated_json'    => json_encode($gen['json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'meta_status'       => 'DRAFT',
            'publish_status'    => 'draft',
        ]);
        sk_wa_flow_studio_log($vid, $id, 'create', ['name' => $name]);
        redirect('admin/whatsapp/flow-studio/edit/' . $id);
    }

    public function edit($id = 0) {
        $vid = $this->_vid();
        $row = $this->Sk_Wa_Flow_studio_model->get((int)$id, $vid > 0 ? $vid : 0);
        if (!$row) {
            show_404();
        }
        $builder = json_decode((string)($row['builder_json'] ?? ''), true);
        if (!is_array($builder)) {
            $builder = sk_wa_flow_studio_default_builder((string)$row['name']);
        }
        $settings = $this->Sk_Admin_model->get_settings();
        $ownerVid = (int)$row['vendor_id'];
        $data['title'] = 'Edit Flow';
        $data['row'] = $row;
        $data['builder'] = $builder;
        $data['registry'] = sk_wa_flow_studio_component_registry((string)($row['flow_json_version'] ?? '7.0'));
        $data['customer_fields'] = sk_wa_flow_studio_customer_fields();
        $data['vendor_id'] = $vid;
        $data['ready'] = sk_wa_cloud_is_ready($settings, $ownerVid ?: null);
        $data['cfg'] = sk_wa_cloud_config($settings, $ownerVid ?: null);
        $data['versions'] = $this->Sk_Wa_Flow_studio_model->list_versions((int)$id);
        $this->load->helper('sk_wa_seo_report_flow');
        $data['flow_send_templates'] = sk_wa_flow_list_flow_button_templates(
            $ownerVid > 0 ? $ownerVid : max(0, $vid),
            trim((string)($row['meta_flow_id'] ?? ''))
        );
        $this->render('whatsapp_flow_studio/editor', $data);
    }

    public function save($id = 0) {
        $id = (int)$id;
        $vid = $this->_vid();
        $row = $this->Sk_Wa_Flow_studio_model->get($id, $vid > 0 ? $vid : 0);
        if (!$row) {
            show_404();
        }
        $name = trim((string)$this->input->post('name', TRUE));
        if ($name === '') {
            $name = (string)$row['name'];
        }
        $builderRaw = (string)$this->input->post('builder_json', FALSE);
        $builder = json_decode($builderRaw, true);
        if (!is_array($builder)) {
            $this->session->set_flashdata('error', 'Invalid builder JSON.');
            redirect('admin/whatsapp/flow-studio/edit/' . $id);
            return;
        }
        $builder['version'] = (string)($this->input->post('flow_json_version', TRUE) ?: ($builder['version'] ?? '7.0'));
        $davPost = trim((string)$this->input->post('data_api_version', TRUE));
        $endpoint = trim((string)$this->input->post('endpoint_uri', TRUE));
        if ($endpoint !== '' && $davPost === '') {
            $davPost = '3.0';
        }
        if ($davPost !== '') {
            $builder['data_api_version'] = $davPost;
        } else {
            unset($builder['data_api_version']);
        }
        $gen = sk_wa_flow_studio_generate_json($builder);
        // Keep endpoint only for data-exchange Flows.
        if ($davPost === '') {
            $endpoint = '';
        } elseif ($endpoint === '') {
            $endpoint = sk_wa_flow_studio_endpoint_url();
        }
        $reengTplId = (int)$this->input->post('reengagement_template_id', TRUE);
        $ownerVid = (int)($row['vendor_id'] ?? 0);
        if ($reengTplId > 0 && $ownerVid > 0) {
            $this->load->model('Sk_Whatsapp_cloud_model');
            $tplRow = $this->Sk_Whatsapp_cloud_model->get_template($reengTplId, $ownerVid);
            if (!$tplRow) {
                $reengTplId = 0;
            }
        } elseif ($reengTplId < 1) {
            $reengTplId = 0;
        }
        $savePayload = [
            'name'              => $name,
            'categories'        => trim((string)$this->input->post('categories', TRUE)) ?: 'OTHER',
            'flow_json_version' => $builder['version'],
            'data_api_version'  => $davPost,
            'endpoint_uri'      => $endpoint !== '' ? $endpoint : null,
            'builder_json'      => json_encode($builder, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'generated_json'    => json_encode($gen['json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'meta_validation_errors' => $gen['ok'] ? null : json_encode($gen['errors'], JSON_UNESCAPED_UNICODE),
            'publish_status'    => 'draft',
        ];
        if ($this->db->field_exists('reengagement_template_id', 'wa_flows')) {
            $savePayload['reengagement_template_id'] = $reengTplId > 0 ? $reengTplId : null;
        }
        $this->Sk_Wa_Flow_studio_model->snapshot_version($id, (int)($this->admin['id'] ?? 0) ?: null);
        $this->Sk_Wa_Flow_studio_model->save($savePayload, $id);
        sk_wa_flow_studio_log((int)$row['vendor_id'], $id, 'save', ['ok' => $gen['ok'], 'errors' => $gen['errors']]);
        if (!$gen['ok']) {
            $this->session->set_flashdata('error', 'Saved draft with validation issues: ' . implode(' ', $gen['errors']));
        } else {
            $this->session->set_flashdata('success', 'Flow draft saved. Validate and publish to Meta when ready.');
        }
        redirect('admin/whatsapp/flow-studio/edit/' . $id);
    }

    public function validate_json($id = 0) {
        $vid = $this->_vid();
        $row = $this->Sk_Wa_Flow_studio_model->get((int)$id, $vid > 0 ? $vid : 0);
        if (!$row) {
            return $this->json(['ok' => false, 'errors' => ['Flow not found.']], 404);
        }
        $builderRaw = (string)$this->input->post('builder_json', FALSE);
        if ($builderRaw !== '') {
            $builder = json_decode($builderRaw, true);
            if (!is_array($builder)) {
                return $this->json(['ok' => false, 'errors' => ['Invalid builder JSON in request.']]);
            }
        } else {
            $builder = json_decode((string)($row['builder_json'] ?? ''), true) ?: [];
        }
        $gen = sk_wa_flow_studio_generate_json($builder);
        return $this->json(['ok' => $gen['ok'], 'errors' => $gen['errors'], 'json' => $gen['json']]);
    }

    public function clone_flow($id = 0) {
        $vid = $this->_vid();
        $row = $this->Sk_Wa_Flow_studio_model->get((int)$id, $vid > 0 ? $vid : 0);
        if (!$row) {
            show_404();
        }
        $newId = $this->Sk_Wa_Flow_studio_model->save([
            'vendor_id'         => (int)$row['vendor_id'],
            'wa_account_id'     => $row['wa_account_id'] ?? null,
            'name'              => $row['name'] . ' (copy)',
            'slug'              => 'flow_' . time(),
            'categories'        => $row['categories'],
            'flow_json_version' => $row['flow_json_version'],
            'data_api_version'  => $row['data_api_version'],
            'endpoint_uri'      => $row['endpoint_uri'],
            'builder_json'      => $row['builder_json'],
            'generated_json'    => $row['generated_json'],
            'meta_status'       => 'DRAFT',
            'publish_status'    => 'draft',
            'clone_of'          => (int)$row['id'],
        ]);
        sk_wa_flow_studio_log((int)$row['vendor_id'], $newId, 'clone', ['from' => (int)$id]);
        $this->session->set_flashdata('success', 'Flow cloned as a new draft (not published on Meta).');
        redirect('admin/whatsapp/flow-studio/edit/' . $newId);
    }

    public function delete($id = 0) {
        $vid = $this->_vid();
        $row = $this->Sk_Wa_Flow_studio_model->get((int)$id, $vid > 0 ? $vid : 0);
        if (!$row) {
            show_404();
        }
        // Local delete only — Meta deprecate is separate; never fake Meta delete success.
        $this->Sk_Wa_Flow_studio_model->delete((int)$id, $vid > 0 ? $vid : 0);
        sk_wa_flow_studio_log((int)$row['vendor_id'], (int)$id, 'delete_local', ['meta_flow_id' => $row['meta_flow_id'] ?? '']);
        $this->session->set_flashdata('success', 'Flow removed locally. Meta Flow (if any) was not deleted.');
        redirect('admin/whatsapp/flow-studio');
    }

    /** AJAX: Create & submit a Meta WhatsApp template with a FLOW button targeting this Flow. */
    public function create_flow_template($id = 0) {
        if (strtoupper((string)$this->input->server('REQUEST_METHOD')) !== 'POST') {
            return $this->json(['ok' => false, 'error' => 'Create Flow template must be POST.'], 405);
        }
        $vid = $this->_vid();
        $row = $this->Sk_Wa_Flow_studio_model->get((int)$id, $vid > 0 ? $vid : 0);
        if (!$row) {
            return $this->json(['ok' => false, 'error' => 'Flow not found.'], 404);
        }
        $ownerVid = (int)($row['vendor_id'] ?? $vid);
        $this->load->helper(['sk_whatsapp_cloud', 'sk_wa_seo_report_flow']);
        $settings = $this->Sk_Admin_model->get_settings();
        if (!sk_wa_cloud_is_ready($settings, $ownerVid > 0 ? $ownerVid : null)) {
            return $this->json(['ok' => false, 'error' => sk_wa_cloud_not_ready_reason($settings, $ownerVid > 0 ? $ownerVid : null)], 422);
        }
        $category = strtoupper(trim((string)$this->input->post('category', TRUE))) ?: 'UTILITY';
        $res = sk_wa_cloud_create_template_from_flow($ownerVid, $row, $category);
        $templates = sk_wa_flow_list_flow_button_templates($ownerVid, trim((string)($row['meta_flow_id'] ?? '')));
        return $this->json([
            'ok'            => !empty($res['ok']),
            'template_id'   => (int)($res['template_id'] ?? 0),
            'template_name' => (string)($res['template_name'] ?? ''),
            'status'        => (string)($res['status'] ?? ''),
            'message'       => (string)($res['text'] ?? ''),
            'error'         => empty($res['ok']) ? (string)($res['text'] ?? 'Failed to create Flow template.') : '',
            'templates'     => $this->_format_flow_templates_json($templates),
        ], !empty($res['ok']) ? 200 : 422);
    }

    /** AJAX: Pull template statuses from Meta and return Flow-button templates for this Flow. */
    public function sync_flow_templates($id = 0) {
        if (strtoupper((string)$this->input->server('REQUEST_METHOD')) !== 'POST') {
            return $this->json(['ok' => false, 'error' => 'Sync must be POST.'], 405);
        }
        $vid = $this->_vid();
        $row = $this->Sk_Wa_Flow_studio_model->get((int)$id, $vid > 0 ? $vid : 0);
        if (!$row) {
            return $this->json(['ok' => false, 'error' => 'Flow not found.'], 404);
        }
        $ownerVid = (int)($row['vendor_id'] ?? $vid);
        $this->load->helper(['sk_whatsapp_cloud', 'sk_wa_seo_report_flow']);
        $this->load->model('Sk_Whatsapp_cloud_model');
        $settings = $this->Sk_Admin_model->get_settings();
        if (!sk_wa_cloud_is_ready($settings, $ownerVid > 0 ? $ownerVid : null)) {
            return $this->json(['ok' => false, 'error' => sk_wa_cloud_not_ready_reason($settings, $ownerVid > 0 ? $ownerVid : null)], 422);
        }
        $cfgSettings = $settings;
        if ($ownerVid > 0) {
            $cfgSettings['vendor_id'] = $ownerVid;
        }
        if (isset($this->whatsapp_cloud)) {
            unset($this->whatsapp_cloud);
        }
        $this->load->library('Whatsapp_cloud', $cfgSettings);
        $res = $this->whatsapp_cloud->list_templates();
        if (empty($res['success'])) {
            return $this->json(['ok' => false, 'error' => (string)($res['message'] ?? 'Could not refresh templates from Meta.')], 422);
        }
        $synced = 0;
        foreach ((array)($res['data']['data'] ?? []) as $remote) {
            if (is_array($remote) && $this->Sk_Whatsapp_cloud_model->upsert_meta_template($remote, $ownerVid > 0 ? $ownerVid : null)) {
                $synced++;
            }
        }
        $metaId = trim((string)($row['meta_flow_id'] ?? ''));
        $templates = sk_wa_flow_list_flow_button_templates($ownerVid, $metaId);
        // Auto-resolve an APPROVED match if reengagement_template_id is still empty.
        $freshFlow = $this->Sk_Wa_Flow_studio_model->get((int)$id, $vid > 0 ? $vid : 0) ?: $row;
        sk_wa_flow_resolve_reengagement_template($freshFlow);
        $freshFlow = $this->Sk_Wa_Flow_studio_model->get((int)$id, $vid > 0 ? $vid : 0) ?: $freshFlow;
        return $this->json([
            'ok'                       => true,
            'synced'                   => $synced,
            'reengagement_template_id' => (int)($freshFlow['reengagement_template_id'] ?? 0),
            'templates'                => $this->_format_flow_templates_json($templates),
            'message'                  => 'Refreshed ' . $synced . ' templates from Meta.',
        ]);
    }

    /** Format FLOW-button templates consistently for editor JSON responses. */
    private function _format_flow_templates_json(array $templates): array {
        $out = [];
        foreach ($templates as $tpl) {
            $tstatus = strtoupper((string)($tpl['status'] ?? ''));
            $tname = (string)($tpl['name'] ?? '');
            $tlang = (string)($tpl['language'] ?? 'en');
            $match = !empty($tpl['_flow_match']);
            $label = $tname . ' · ' . $tlang . ' · ' . ($tstatus !== '' ? $tstatus : 'STATUS?');
            if ($match) {
                $label .= ' · matches this Flow';
            }
            $out[] = [
                'id'         => (int)($tpl['id'] ?? 0),
                'name'       => $tname,
                'status'     => $tstatus,
                'language'   => $tlang,
                'flow_match' => $match,
                'label'      => $label,
            ];
        }
        return $out;
    }

    public function publish($id = 0) {
        $id = (int)$id;
        $wantsJson = $this->input->is_ajax_request()
            || stripos((string)$this->input->get_request_header('Accept', TRUE), 'application/json') !== false
            || (string)$this->input->post('ajax', TRUE) === '1';

        if (strtoupper((string)$this->input->server('REQUEST_METHOD')) !== 'POST') {
            if ($wantsJson) {
                return $this->json(['ok' => false, 'error' => 'Publish must be POST.'], 405);
            }
            $this->session->set_flashdata('error', 'Use the Publish button.');
            redirect('admin/whatsapp/flow-studio/edit/' . $id);
            return;
        }

        $vid = $this->_vid();
        $row = $this->Sk_Wa_Flow_studio_model->get($id, $vid > 0 ? $vid : 0);
        if (!$row) {
            if ($wantsJson) {
                return $this->json(['ok' => false, 'error' => 'Flow not found.'], 404);
            }
            show_404();
            return;
        }

        // Optional: save latest builder from editor before Meta call
        $builderRaw = (string)$this->input->post('builder_json', FALSE);
        if ($builderRaw !== '') {
            $builder = json_decode($builderRaw, true);
            if (!is_array($builder)) {
                return $this->_publish_result($wantsJson, $id, false, 'Invalid builder JSON.', []);
            }
            $name = trim((string)$this->input->post('name', TRUE));
            if ($name === '') {
                $name = (string)$row['name'];
            }
            $builder['version'] = (string)($this->input->post('flow_json_version', TRUE) ?: ($builder['version'] ?? '7.0'));
            $davPost = trim((string)$this->input->post('data_api_version', TRUE));
            $endpoint = trim((string)$this->input->post('endpoint_uri', TRUE));
            if ($endpoint !== '' && $davPost === '') {
                $davPost = '3.0';
            }
            if ($davPost !== '') {
                $builder['data_api_version'] = $davPost;
                if ($endpoint === '') {
                    $endpoint = sk_wa_flow_studio_endpoint_url();
                }
            } else {
                unset($builder['data_api_version']);
                $endpoint = '';
            }
            $gen = sk_wa_flow_studio_generate_json($builder);
            if (is_array($gen['json'] ?? null) && $davPost === '') {
                unset($gen['json']['data_api_version']);
            }
            $this->Sk_Wa_Flow_studio_model->save([
                'name'              => $name,
                'categories'        => trim((string)$this->input->post('categories', TRUE)) ?: ((string)($row['categories'] ?? 'OTHER')),
                'flow_json_version' => $builder['version'],
                'data_api_version'  => $davPost,
                'endpoint_uri'      => $endpoint !== '' ? $endpoint : null,
                'builder_json'      => json_encode($builder, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'generated_json'    => json_encode($gen['json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'meta_validation_errors' => $gen['ok'] ? null : json_encode($gen['errors'], JSON_UNESCAPED_UNICODE),
            ], $id);
            $row = $this->Sk_Wa_Flow_studio_model->get($id);
            if (!$gen['ok']) {
                return $this->_publish_result($wantsJson, $id, false, 'Fix validation errors before publish.', $gen['errors'], [
                    'meta_errors' => $gen['errors'],
                ]);
            }
        } else {
            $builder = json_decode((string)($row['builder_json'] ?? ''), true) ?: [];
            $gen = sk_wa_flow_studio_generate_json($builder);
            if (!$gen['ok']) {
                return $this->_publish_result($wantsJson, $id, false, 'Fix validation errors before publish.', $gen['errors'], [
                    'meta_errors' => $gen['errors'],
                ]);
            }
            // Strip accidental data_api_version / endpoint for static Flows (e.g. SEO report).
            if (!sk_wa_flow_studio_needs_endpoint($row)) {
                unset($builder['data_api_version']);
                if (is_array($gen['json'] ?? null)) {
                    unset($gen['json']['data_api_version']);
                }
                $this->Sk_Wa_Flow_studio_model->save([
                    'data_api_version'  => '',
                    'endpoint_uri'      => null,
                    'builder_json'      => json_encode($builder, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'generated_json'    => json_encode($gen['json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'meta_validation_errors' => null,
                ], $id);
            } else {
                $this->Sk_Wa_Flow_studio_model->save([
                    'generated_json' => json_encode($gen['json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'meta_validation_errors' => null,
                ], $id);
            }
            $row = $this->Sk_Wa_Flow_studio_model->get($id);
        }

        $settings = $this->Sk_Admin_model->get_settings();
        $ownerVid = (int)$row['vendor_id'];
        $needsEndpoint = sk_wa_flow_studio_needs_endpoint($row);

        // Existing Meta Flow may already have a bad endpoint — recreate without endpoint for static Flows.
        if (!$needsEndpoint && !empty($row['meta_flow_id'])) {
            // Keep trying publish first; on 139002 we recreate below.
        } elseif ($needsEndpoint) {
            $key = sk_wa_flow_studio_ensure_encryption_key($settings, $ownerVid > 0 ? $ownerVid : null);
            if (empty($key['ok'])) {
                return $this->_publish_result($wantsJson, $id, false, $key['text'], [$key['text']], [
                    'meta_errors' => [$key['text']],
                    'step' => 'encryption_key',
                ]);
            }
        }

        if (empty($row['meta_flow_id'])) {
            $created = sk_wa_flow_studio_meta_create($row, $settings, $ownerVid);
            if (empty($created['ok'])) {
                $metaErrs = $this->_meta_error_list($created);
                $this->Sk_Wa_Flow_studio_model->save([
                    'meta_validation_errors' => $metaErrs
                        ? json_encode($metaErrs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                        : null,
                ], $id);
                return $this->_publish_result($wantsJson, $id, false, (string)($created['text'] ?? 'Meta create failed.'), $metaErrs, [
                    'meta_errors' => $metaErrs,
                    'meta' => $created['data'] ?? null,
                    'step' => 'create',
                ]);
            }
            $metaId = (string)($created['data']['id'] ?? '');
            $this->Sk_Wa_Flow_studio_model->save([
                'meta_flow_id' => $metaId !== '' ? $metaId : null,
                'meta_status'  => 'DRAFT',
                'meta_validation_errors' => !empty($created['data']['validation_errors'])
                    ? json_encode($created['data']['validation_errors'], JSON_UNESCAPED_UNICODE) : null,
            ], $id);
            $row['meta_flow_id'] = $metaId;
        }

        if (empty($row['meta_flow_id'])) {
            return $this->_publish_result($wantsJson, $id, false, 'Meta did not return a Flow ID.', []);
        }

        // Ensure existing Meta Flow carries current endpoint_uri when data-exchange is enabled
        if ($needsEndpoint && !empty($row['meta_flow_id']) && trim((string)($row['endpoint_uri'] ?? '')) !== '') {
            $epCfg = sk_wa_cloud_config($settings, $ownerVid > 0 ? $ownerVid : null);
            $epToken = trim((string)($epCfg['access_token'] ?? ''));
            if ($epToken !== '') {
                sk_wa_meta_graph('POST', (string)$row['meta_flow_id'], [], json_encode([
                    'endpoint_uri' => (string)$row['endpoint_uri'],
                ], JSON_UNESCAPED_SLASHES), $epToken, $settings);
            }
        }

        // Always upload current Flow JSON before publish (fixes reused drafts with stale/invalid JSON).
        if ((string)($row['slug'] ?? '') === 'weekly_seo_report_flow') {
            $this->load->helper('sk_wa_seo_report_flow');
            $seoBuilder = sk_wa_seo_report_flow_json();
            $seoGen = sk_wa_flow_studio_generate_json($seoBuilder);
            if (!empty($seoGen['ok'])) {
                unset($seoGen['json']['data_api_version']);
                $this->Sk_Wa_Flow_studio_model->save([
                    'data_api_version' => '',
                    'endpoint_uri'     => null,
                    'builder_json'     => json_encode($seoBuilder, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'generated_json'   => json_encode($seoGen['json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ], $id);
                $row = $this->Sk_Wa_Flow_studio_model->get($id);
                $needsEndpoint = false;
            }
        }
        $flowJson = json_decode((string)($row['generated_json'] ?? ''), true);
        if (!is_array($flowJson)) {
            return $this->_publish_result($wantsJson, $id, false, 'Missing generated Flow JSON.', []);
        }
        if (!$needsEndpoint) {
            unset($flowJson['data_api_version']);
        }
        $uploaded = sk_wa_flow_studio_meta_upload_json((string)$row['meta_flow_id'], $flowJson, $settings, $ownerVid > 0 ? $ownerVid : null);
        sk_wa_flow_studio_log($ownerVid, $id, 'upload_json', $uploaded);
        if (empty($uploaded['ok'])) {
            $ve = $uploaded['validation_errors'] ?? [];
            $metaErrs = array_values(array_unique(array_filter(array_merge(
                [(string)($uploaded['text'] ?? 'Flow JSON upload failed.')],
                is_array($ve) ? $ve : []
            ))));
            $this->Sk_Wa_Flow_studio_model->save([
                'meta_validation_errors' => json_encode($metaErrs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ], $id);
            return $this->_publish_result($wantsJson, $id, false, (string)($uploaded['text'] ?? 'Flow JSON invalid.'), $metaErrs, [
                'meta_errors' => $metaErrs,
                'meta' => $uploaded['data'] ?? null,
                'meta_flow_id' => (string)$row['meta_flow_id'],
                'step' => 'upload_json',
            ]);
        }

        $pub = sk_wa_flow_studio_meta_publish((string)$row['meta_flow_id'], $settings, $ownerVid > 0 ? $ownerVid : null);
        sk_wa_flow_studio_log($ownerVid, $id, 'publish', $pub);

        // Meta error 139002 / 4233014: endpoint health check failed. For static Flows, recreate without endpoint under a unique name.
        $pubCode = (int)($pub['data']['error']['code'] ?? 0);
        $pubSub = (int)($pub['data']['error']['error_subcode'] ?? 0);
        if (empty($pub['ok']) && !$needsEndpoint && $pubSub === 4233014) {
            $baseName = trim((string)($row['name'] ?? 'Flow'));
            $uniqueName = $baseName . ' ' . date('Ymd-His');
            $this->Sk_Wa_Flow_studio_model->save([
                'name'             => $uniqueName,
                'meta_flow_id'     => null,
                'meta_status'      => 'DRAFT',
                'endpoint_uri'     => null,
                'data_api_version' => '',
            ], $id);
            $row = $this->Sk_Wa_Flow_studio_model->get($id);
            $created = sk_wa_flow_studio_meta_create($row, $settings, $ownerVid);
            if (!empty($created['ok'])) {
                $metaId = (string)($created['data']['id'] ?? '');
                $savedName = (string)($created['data']['name'] ?? $uniqueName);
                $this->Sk_Wa_Flow_studio_model->save([
                    'name'         => $savedName !== '' ? $savedName : $uniqueName,
                    'meta_flow_id' => $metaId !== '' ? $metaId : null,
                    'meta_status'  => 'DRAFT',
                ], $id);
                $row['meta_flow_id'] = $metaId;
                if ($metaId !== '') {
                    $row = $this->Sk_Wa_Flow_studio_model->get($id);
                    $flowJson2 = json_decode((string)($row['generated_json'] ?? ''), true);
                    if (is_array($flowJson2)) {
                        unset($flowJson2['data_api_version']);
                        sk_wa_flow_studio_meta_upload_json($metaId, $flowJson2, $settings, $ownerVid > 0 ? $ownerVid : null);
                    }
                    $pub = sk_wa_flow_studio_meta_publish($metaId, $settings, $ownerVid > 0 ? $ownerVid : null);
                    sk_wa_flow_studio_log($ownerVid, $id, 'publish_recreate_no_endpoint', $pub);
                }
            } else {
                $pub = $created;
            }
        }

        if (empty($pub['ok'])) {
            $metaErrs = $this->_meta_error_list($pub);
            $this->Sk_Wa_Flow_studio_model->save([
                'meta_validation_errors' => $metaErrs
                    ? json_encode($metaErrs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                    : null,
            ], $id);
            return $this->_publish_result($wantsJson, $id, false, (string)($pub['text'] ?? 'Meta publish failed.'), $metaErrs, [
                'meta_errors' => $metaErrs,
                'meta' => $pub['data'] ?? null,
                'meta_flow_id' => (string)($row['meta_flow_id'] ?? ''),
                'step' => 'publish',
            ]);
        }

        $this->Sk_Wa_Flow_studio_model->save([
            'meta_status'    => 'PUBLISHED',
            'publish_status' => 'published',
            'meta_validation_errors' => null,
        ], $id);

        return $this->_publish_result($wantsJson, $id, true, (string)($pub['text'] ?? 'Published to Meta.'), [], [
            'meta_flow_id' => (string)$row['meta_flow_id'],
            'meta_status'  => 'PUBLISHED',
            'meta' => $pub['data'] ?? null,
            'step' => 'publish',
        ]);
    }

    public function deprecate($id = 0) {
        $id = (int)$id;
        $wantsJson = $this->input->is_ajax_request()
            || stripos((string)$this->input->get_request_header('Accept', TRUE), 'application/json') !== false
            || (string)$this->input->post('ajax', TRUE) === '1';
        if (strtoupper((string)$this->input->server('REQUEST_METHOD')) !== 'POST') {
            if ($wantsJson) {
                return $this->json(['ok' => false, 'error' => 'Deprecate must be POST.'], 405);
            }
            $this->session->set_flashdata('error', 'Use the Deprecate button.');
            redirect('admin/whatsapp/flow-studio/edit/' . $id);
            return;
        }
        $vid = $this->_vid();
        $row = $this->Sk_Wa_Flow_studio_model->get($id, $vid > 0 ? $vid : 0);
        if (!$row) {
            if ($wantsJson) {
                return $this->json(['ok' => false, 'error' => 'Flow not found.'], 404);
            }
            show_404();
            return;
        }
        $metaId = trim((string)($row['meta_flow_id'] ?? ''));
        if ($metaId === '') {
            return $this->_publish_result($wantsJson, $id, false, 'This Flow has no Meta ID yet. Publish first, then deprecate.', []);
        }
        $settings = $this->Sk_Admin_model->get_settings();
        $ownerVid = (int)$row['vendor_id'];
        $res = sk_wa_flow_studio_meta_deprecate($metaId, $settings, $ownerVid > 0 ? $ownerVid : null);
        sk_wa_flow_studio_log($ownerVid, $id, 'deprecate', $res);
        if (empty($res['ok'])) {
            $errs = $this->_meta_error_list($res);
            return $this->_publish_result($wantsJson, $id, false, (string)($res['text'] ?? 'Meta deprecate failed.'), $errs, [
                'meta_errors' => $errs,
                'meta' => $res['data'] ?? null,
                'step' => 'deprecate',
            ]);
        }
        $this->Sk_Wa_Flow_studio_model->save([
            'meta_status'    => 'DEPRECATED',
            'publish_status' => 'deprecated',
        ], $id);
        return $this->_publish_result($wantsJson, $id, true, (string)($res['text'] ?? 'Deprecated on Meta.'), [], [
            'meta_flow_id' => $metaId,
            'meta_status'  => 'DEPRECATED',
            'meta' => $res['data'] ?? null,
            'step' => 'deprecate',
        ]);
    }

    public function export_json($id = 0) {
        $vid = $this->_vid();
        $row = $this->Sk_Wa_Flow_studio_model->get((int)$id, $vid > 0 ? $vid : 0);
        if (!$row) {
            show_404();
        }
        $builder = json_decode((string)($row['builder_json'] ?? ''), true);
        if (!is_array($builder)) {
            $builder = [];
        }
        $gen = sk_wa_flow_studio_generate_json($builder);
        $payload = !empty($gen['ok']) ? $gen['json'] : (json_decode((string)($row['generated_json'] ?? ''), true) ?: $gen['json']);
        $this->output
            ->set_content_type('application/json')
            ->set_header('Content-Disposition: attachment; filename="flow_' . (int)$id . '.json"')
            ->set_output(json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    public function import_json($id = 0) {
        $id = (int)$id;
        $vid = $this->_vid();
        $row = $this->Sk_Wa_Flow_studio_model->get($id, $vid > 0 ? $vid : 0);
        if (!$row) {
            return $this->json(['ok' => false, 'error' => 'Flow not found.'], 404);
        }
        if (strtoupper((string)$this->input->server('REQUEST_METHOD')) !== 'POST') {
            return $this->json(['ok' => false, 'error' => 'Import must be POST.'], 405);
        }
        $raw = (string)$this->input->post('flow_json', FALSE);
        if ($raw === '' && !empty($_FILES['flow_json_file']['tmp_name'])) {
            $raw = (string)@file_get_contents($_FILES['flow_json_file']['tmp_name']);
        }
        $imported = sk_wa_flow_studio_builder_from_flow_json($raw);
        if (empty($imported['ok']) || empty($imported['builder'])) {
            return $this->json([
                'ok' => false,
                'error' => 'Import validation failed.',
                'errors' => $imported['errors'] ?? ['Invalid Flow JSON.'],
            ], 422);
        }
        $builder = $imported['builder'];
        $gen = sk_wa_flow_studio_generate_json($builder);
        $this->Sk_Wa_Flow_studio_model->snapshot_version($id, (int)($this->admin['id'] ?? 0) ?: null);
        $this->Sk_Wa_Flow_studio_model->save([
            'flow_json_version' => (string)($builder['version'] ?? '7.0'),
            'data_api_version'  => (string)($builder['data_api_version'] ?? ''),
            'builder_json'      => json_encode($builder, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'generated_json'    => json_encode($gen['json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'meta_validation_errors' => $gen['ok'] ? null : json_encode($gen['errors'], JSON_UNESCAPED_UNICODE),
            'publish_status'    => 'draft',
        ], $id);
        sk_wa_flow_studio_log((int)$row['vendor_id'], $id, 'import_json', ['ok' => true]);
        return $this->json(['ok' => true, 'message' => 'Flow JSON imported into the local draft.', 'builder' => $builder]);
    }

    public function versions($id = 0) {
        $vid = $this->_vid();
        $row = $this->Sk_Wa_Flow_studio_model->get((int)$id, $vid > 0 ? $vid : 0);
        if (!$row) {
            return $this->json(['ok' => false, 'error' => 'Flow not found.'], 404);
        }
        $list = $this->Sk_Wa_Flow_studio_model->list_versions((int)$id);
        return $this->json(['ok' => true, 'versions' => $list]);
    }

    public function restore_version($id = 0, $versionId = 0) {
        $id = (int)$id;
        $versionId = (int)$versionId;
        $vid = $this->_vid();
        if (strtoupper((string)$this->input->server('REQUEST_METHOD')) !== 'POST') {
            return $this->json(['ok' => false, 'error' => 'Restore must be POST.'], 405);
        }
        $row = $this->Sk_Wa_Flow_studio_model->get($id, $vid > 0 ? $vid : 0);
        if (!$row) {
            return $this->json(['ok' => false, 'error' => 'Flow not found.'], 404);
        }
        $res = $this->Sk_Wa_Flow_studio_model->restore_version(
            $id,
            $versionId,
            $vid > 0 ? $vid : 0,
            (int)($this->admin['id'] ?? 0) ?: null
        );
        sk_wa_flow_studio_log((int)$row['vendor_id'], $id, 'restore_version', ['version_id' => $versionId, 'ok' => !empty($res['ok'])]);
        if (empty($res['ok'])) {
            return $this->json(['ok' => false, 'error' => (string)($res['text'] ?? 'Restore failed.')], 422);
        }
        $fresh = $this->Sk_Wa_Flow_studio_model->get($id, $vid > 0 ? $vid : 0);
        $builder = json_decode((string)($fresh['builder_json'] ?? ''), true);
        return $this->json([
            'ok' => true,
            'message' => (string)$res['text'],
            'builder' => is_array($builder) ? $builder : [],
        ]);
    }

    /**
     * @param list<string> $errors
     * @param array<string,mixed> $extra
     */
    private function _publish_result(bool $wantsJson, int $id, bool $ok, string $text, array $errors = [], array $extra = []) {
        if ($wantsJson) {
            $row = $this->Sk_Wa_Flow_studio_model->get($id);
            return $this->json(array_merge([
                'ok'           => $ok,
                'error'        => $ok ? null : $text,
                'message'      => $text,
                'errors'       => array_values($errors),
                'meta_flow_id' => (string)($row['meta_flow_id'] ?? ($extra['meta_flow_id'] ?? '')),
                'meta_status'  => (string)($row['meta_status'] ?? ($extra['meta_status'] ?? 'DRAFT')),
            ], $extra), $ok ? 200 : 422);
        }
        $this->session->set_flashdata($ok ? 'success' : 'error', $text);
        redirect('admin/whatsapp/flow-studio/edit/' . $id);
    }

    /**
     * Flatten Meta Graph / Flow validation errors into readable strings.
     *
     * @param array<string,mixed> $res
     * @return list<string>
     */
    private function _meta_error_list(array $res): array {
        $out = [];
        $text = trim((string)($res['text'] ?? ''));
        if ($text !== '') {
            $out[] = $text;
        }
        $data = is_array($res['data'] ?? null) ? $res['data'] : [];
        $ve = $data['validation_errors'] ?? null;
        if (is_string($ve) && $ve !== '' && !in_array($ve, $out, true)) {
            $out[] = $ve;
        }
        if (is_array($ve)) {
            foreach ($ve as $item) {
                if (is_string($item) && $item !== '') {
                    $out[] = $item;
                } elseif (is_array($item)) {
                    $msg = trim((string)($item['message'] ?? $item['error'] ?? $item['error_user_msg'] ?? ''));
                    $pathHint = '';
                    if (!empty($item['pointers'][0]['path'])) {
                        $pathHint = ' @ ' . $item['pointers'][0]['path'];
                    }
                    if ($msg === '') {
                        $msg = json_encode($item, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    }
                    if ($msg !== '') {
                        $out[] = $msg . $pathHint;
                    }
                }
            }
        }
        $userMsg = trim((string)($data['error']['error_user_msg'] ?? ''));
        if ($userMsg !== '' && !in_array($userMsg, $out, true)) {
            $out[] = $userMsg;
        }
        $err = is_array($data['error'] ?? null) ? $data['error'] : [];
        if ($err) {
            foreach (['message', 'error_user_msg', 'error_user_title'] as $k) {
                $m = trim((string)($err[$k] ?? ''));
                if ($m !== '' && !in_array($m, $out, true)) {
                    $out[] = $m;
                }
            }
            $code = (int)($err['code'] ?? 0);
            $sub = (int)($err['error_subcode'] ?? 0);
            if ($code === 139000 || $sub === 4233020 || $sub === 4233019) {
                $out[] = 'This is a Meta WABA account block (not a bug in Flow Studio / not Hostinger).';
                $out[] = 'Fix in Meta Business Manager: (1) Business verification complete (not “in progress”), (2) WhatsApp display name approved, (3) High message quality, (4) messaging limit ideally 2,000+/day.';
                $out[] = 'Flow draft is saved (Meta ID kept). After Meta clears integrity, click Publish again.';
                $out[] = 'If still blocked: Meta Direct Support → https://business.facebook.com/direct-support (quote error 139000 / subcode ' . ($sub ?: '4233020') . ').';
            }
            if ($sub === 4233014) {
                $out[] = 'Meta could not health-check the Flow data endpoint (ping must return encrypted {data:{status:"active"}}).';
                $out[] = 'For SEO / static Flows: leave Data endpoint empty, then Publish again (app recreates without endpoint).';
                $out[] = 'For dynamic Flows: ensure HTTPS endpoint is public, encryption key uploaded, and ping works.';
            }
            if ($sub === 4016011) {
                $out[] = 'Meta says this Flow JSON still has validation errors. The app uploads JSON before publish — see validation details above.';
                $out[] = 'Common fixes: remove data_api_version for static Flows, fix Footer/terminal, fix ${data.*} field names.';
            }
            if ($sub === 4016019 || $code === 100) {
                $title = strtolower((string)($err['error_user_title'] ?? ''));
                if ($sub === 4016019 || strpos($title, 'not unique') !== false) {
                    $out[] = 'A Flow with this name already exists on this WABA. Publish again — the app will link the existing Meta Flow or create with a unique name.';
                }
            }
        }
        return array_values(array_unique(array_filter($out)));
    }

    public function sync() {
        $vid = $this->_vid();
        $settings = $this->Sk_Admin_model->get_settings();
        if ($vid > 0) {
            $settings['vendor_id'] = $vid;
        }
        $listed = sk_wa_flow_studio_meta_list($settings, $vid > 0 ? $vid : null);
        if (empty($listed['ok'])) {
            $this->session->set_flashdata('error', $listed['text']);
            redirect('admin/whatsapp/flow-studio');
            return;
        }
        $n = 0;
        foreach ($listed['flows'] as $remote) {
            if (!is_array($remote)) {
                continue;
            }
            $metaId = (string)($remote['id'] ?? '');
            if ($metaId === '') {
                continue;
            }
            $local = $this->Sk_Wa_Flow_studio_model->get_by_meta_id($metaId, $vid);
            if ($local) {
                $this->Sk_Wa_Flow_studio_model->save([
                    'meta_status' => (string)($remote['status'] ?? $local['meta_status']),
                    'meta_validation_errors' => !empty($remote['validation_errors'])
                        ? json_encode($remote['validation_errors'], JSON_UNESCAPED_UNICODE) : $local['meta_validation_errors'],
                    'name' => (string)($remote['name'] ?? $local['name']),
                ], (int)$local['id']);
                $n++;
            } else {
                // Import stub — builder empty until user edits; status from Meta
                $this->Sk_Wa_Flow_studio_model->save([
                    'vendor_id'      => $vid,
                    'name'           => (string)($remote['name'] ?? ('Imported ' . $metaId)),
                    'slug'           => 'meta_' . $metaId,
                    'categories'     => is_array($remote['categories'] ?? null) ? implode(',', $remote['categories']) : 'OTHER',
                    'meta_flow_id'   => $metaId,
                    'meta_status'    => (string)($remote['status'] ?? 'DRAFT'),
                    'publish_status' => strtoupper((string)($remote['status'] ?? '')) === 'PUBLISHED' ? 'published' : 'draft',
                    'builder_json'   => json_encode(sk_wa_flow_studio_default_builder((string)($remote['name'] ?? 'Imported')), JSON_UNESCAPED_UNICODE),
                ]);
                $n++;
            }
        }
        $this->session->set_flashdata('success', 'Synced ' . $n . ' Flow(s) from Meta. Status only — not marked published unless Meta says so.');
        redirect('admin/whatsapp/flow-studio');
    }

    public function submissions($flowId = 0) {
        $vid = $this->_vid();
        $data['title'] = 'Flow submissions';
        $data['flow_id'] = (int)$flowId;
        $data['rows'] = $this->Sk_Wa_Flow_studio_model->list_submissions($vid, (int)$flowId);
        $data['vendor_id'] = $vid;
        $this->render('whatsapp_flow_studio/submissions', $data);
    }

    /** Create Weekly SEO Report Flow (dynamic PDF link via open_url). */
    public function seed_seo_report() {
        $vid = $this->_vid();
        if ($vid < 1) {
            $this->session->set_flashdata('error', 'Select a vendor / shop context first.');
            redirect('admin/whatsapp/flow-studio');
            return;
        }
        $this->load->helper('sk_wa_seo_report_flow');
        // Create/update local draft only. Meta publish must be POST from the editor
        // (Hostinger CDN Integrity blocks GET /publish/ and long Meta calls on GET).
        $doMeta = strtoupper((string)$this->input->server('REQUEST_METHOD')) === 'POST'
            && (string)$this->input->post('release_meta', TRUE) === '1';
        $res = sk_wa_seo_report_flow_ensure($vid, $doMeta);
        if ($res['ok'] && !$doMeta) {
            $res['text'] .= ' Open the Flow and click Publish to release it on Meta.';
        }
        $this->session->set_flashdata($res['ok'] ? 'success' : 'error', $res['text']);
        if (!empty($res['flow_id'])) {
            redirect('admin/whatsapp/flow-studio/edit/' . (int)$res['flow_id']);
            return;
        }
        redirect('admin/whatsapp/flow-studio');
    }

    /** Send Flow to customer — dropdown + modal preview (also keeps CSV bulk for SEO). */
    public function send_seo_report() {
        $vid = $this->_vid();
        if ($vid < 1) {
            $this->session->set_flashdata('error', 'Select a vendor / shop context first.');
            redirect('admin/whatsapp/flow-studio');
            return;
        }
        $this->load->helper(['sk_wa_seo_report_flow', 'sk_whatsapp', 'sk_whatsapp_cloud']);
        $settings = $this->Sk_Admin_model->get_settings();
        $settings['vendor_id'] = $vid;

        if (strtoupper((string)$this->input->server('REQUEST_METHOD')) !== 'POST') {
            $data['title'] = 'Send Flow';
            $data['vendor_id'] = $vid;
            $data['flows'] = $this->Sk_Wa_Flow_studio_model->list_flows($vid);
            $data['ready'] = sk_wa_cloud_is_ready($settings, $vid);
            $this->render('whatsapp_flow_studio/send_seo_report', $data);
            return;
        }

        // Bulk CSV path (legacy SEO campaigns)
        if (!empty($_FILES['audience_csv']['tmp_name'])) {
            if (!sk_wa_cloud_is_ready($settings, $vid)) {
                $this->session->set_flashdata('error', sk_wa_cloud_not_ready_reason($settings, $vid));
                redirect('admin/whatsapp/flow-studio/send-seo-report');
                return;
            }
            $this->load->library('Whatsapp_cloud', $settings);
            $fh = fopen($_FILES['audience_csv']['tmp_name'], 'r');
            $header = fgetcsv($fh);
            $cols = [];
            if (is_array($header)) {
                foreach ($header as $i => $c) {
                    $k = preg_replace('/[^a-z0-9_]/', '', strtolower(trim((string)$c)));
                    if ($k !== '') {
                        $cols[$k] = $i;
                    }
                }
            }
            $okN = 0;
            $failN = 0;
            $errors = [];
            while (($line = fgetcsv($fh)) !== false) {
                $get = static function (string $k) use ($cols, $line): string {
                    return isset($cols[$k]) ? trim((string)($line[$cols[$k]] ?? '')) : '';
                };
                $phone = sk_whatsapp_normalize_phone($get('phone') ?: $get('mobile'), $settings);
                if (strlen($phone) < 8) {
                    continue;
                }
                $row = [
                    'client_name' => $get('client_name') ?: $get('name'),
                    'start_date'  => $get('start_date') ?: $get('start'),
                    'end_date'    => $get('end_date') ?: $get('end'),
                    'pdf_url'     => $get('pdf_url') ?: $get('pdf'),
                    'shop_name'   => $get('shop_name'),
                    'website'     => $get('website') ?: $get('custom_1'),
                    'tagline'     => $get('tagline'),
                ];
                $sent = sk_wa_seo_report_flow_send($this->whatsapp_cloud, $phone, $vid, $row, $settings);
                if (!empty($sent['ok'])) {
                    $okN++;
                } else {
                    $failN++;
                    if (count($errors) < 5) {
                        $errors[] = $phone . ': ' . ($sent['error'] ?? 'failed');
                    }
                }
                usleep(150000);
            }
            fclose($fh);
            $msg = "Sent {$okN} Flow(s), failed {$failN}.";
            if ($errors) {
                $msg .= ' ' . implode(' · ', $errors);
            }
            $this->session->set_flashdata($failN && !$okN ? 'error' : 'success', $msg);
            redirect('admin/whatsapp/flow-studio/submissions');
            return;
        }

        $this->session->set_flashdata('error', 'Use the Send modal or upload a CSV.');
        redirect('admin/whatsapp/flow-studio/send-seo-report');
    }

    /** AJAX: search customers for send-modal auto-fill. */
    public function send_customers() {
        $vid = $this->_vid();
        $q = trim((string)$this->input->get('q', TRUE));
        $this->load->model('Sk_Whatsapp_cloud_model');
        $rows = $this->Sk_Whatsapp_cloud_model->list_customers_with_phone($q, 40, $vid > 0 ? $vid : 0);
        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id'    => (int)$r['id'],
                'name'  => (string)($r['name'] ?? ''),
                'phone' => (string)($r['phone'] ?? ''),
                'email' => (string)($r['email'] ?? ''),
                'label' => trim((string)($r['name'] ?? 'Customer')) . ' · ' . (string)($r['phone'] ?? ''),
            ];
        }
        return $this->json(['ok' => true, 'customers' => $out]);
    }

    /** AJAX: load one customer → Flow payload fields. */
    public function send_customer($id = 0) {
        $vid = $this->_vid();
        $id = (int)$id;
        if ($id < 1) {
            return $this->json(['ok' => false, 'error' => 'Customer id required.']);
        }
        $this->load->helper(['sk_wa_flow_studio', 'sk_whatsapp_cloud']);
        $user = $this->db->where('id', $id)->get('users')->row_array();
        if (!$user || ($vid > 0 && (int)($user['vendor_id'] ?? 0) !== $vid && !$this->is_super_admin())) {
            return $this->json(['ok' => false, 'error' => 'Customer not found.'], 404);
        }
        $settings = $this->Sk_Admin_model->get_settings();
        if ($vid > 0) {
            $settings['vendor_id'] = $vid;
        }
        $address = [];
        if ($this->db->table_exists('addresses')) {
            $address = $this->db->where('user_id', $id)
                ->order_by('is_default', 'DESC')
                ->order_by('id', 'DESC')
                ->limit(1)
                ->get('addresses')
                ->row_array() ?: [];
        } elseif ($this->db->table_exists('user_addresses')) {
            $address = $this->db->where('user_id', $id)->order_by('id', 'ASC')->get('user_addresses')->row_array() ?: [];
        }
        $cloudCtx = sk_wa_cloud_load_customer_context($user, $settings);
        $orderCtx = [];
        foreach (['order_number', 'order_total', 'order_status', 'last_order_number', 'last_order_total', 'last_order_status'] as $ok) {
            if (isset($cloudCtx[$ok]) && (string)$cloudCtx[$ok] !== '') {
                $orderCtx[$ok] = $cloudCtx[$ok];
                if (strpos($ok, 'last_') === 0) {
                    $orderCtx[substr($ok, 5)] = $cloudCtx[$ok];
                }
            }
        }
        $payload = array_merge(
            $cloudCtx,
            sk_wa_flow_studio_customer_payload($user, is_array($address) ? $address : [], is_array($settings) ? $settings : [], $orderCtx)
        );
        // Strip empty campaign-wide placeholders so send form examples can remain
        foreach (['start_date', 'end_date', 'report_title', 'custom_1', 'custom_2', 'pdf_url', 'pdf_label'] as $k) {
            unset($payload[$k]);
        }
        return $this->json([
            'ok'       => true,
            'customer' => [
                'id'    => $id,
                'name'  => (string)($user['name'] ?? ''),
                'phone' => (string)($user['phone'] ?? ''),
                'email' => (string)($user['email'] ?? ''),
            ],
            'data'     => $payload,
        ]);
    }

    /** AJAX: flow preview + example field values for send modal. */
    public function send_preview($id = 0) {
        $vid = $this->_vid();
        $row = $this->Sk_Wa_Flow_studio_model->get((int)$id, $vid > 0 ? $vid : 0);
        if (!$row) {
            return $this->json(['ok' => false, 'error' => 'Flow not found.'], 404);
        }
        $this->load->helper('sk_wa_seo_report_flow');
        $preview = sk_wa_flow_studio_send_preview($row);
        return $this->json([
            'ok'           => true,
            'flow'         => [
                'id'          => (int)$row['id'],
                'name'        => (string)$row['name'],
                'meta_flow_id'=> (string)($row['meta_flow_id'] ?? ''),
                'meta_status' => (string)($row['meta_status'] ?? 'DRAFT'),
                'slug'        => (string)($row['slug'] ?? ''),
            ],
            'preview'      => $preview,
        ]);
    }

    /** AJAX: upload PDF for Flow open_url and return public HTTPS URL. */
    public function send_upload_pdf() {
        $vid = $this->_vid();
        if ($vid < 1) {
            return $this->json(['ok' => false, 'error' => 'Vendor context required.'], 403);
        }
        if (empty($_FILES['pdf']['tmp_name']) || !is_uploaded_file($_FILES['pdf']['tmp_name'])) {
            return $this->json(['ok' => false, 'error' => 'Choose a PDF file.']);
        }
        $mime = (string)($_FILES['pdf']['type'] ?? '');
        $name = (string)($_FILES['pdf']['name'] ?? 'report.pdf');
        if (stripos($mime, 'pdf') === false && !preg_match('/\.pdf$/i', $name)) {
            return $this->json(['ok' => false, 'error' => 'Only PDF files are allowed.']);
        }
        if ((int)($_FILES['pdf']['size'] ?? 0) > 15 * 1024 * 1024) {
            return $this->json(['ok' => false, 'error' => 'PDF must be under 15MB.']);
        }
        $dir = FCPATH . 'assets/uploads/wa_flow_pdf/' . $vid . '/';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $safe = preg_replace('/[^A-Za-z0-9._-]+/', '_', pathinfo($name, PATHINFO_FILENAME));
        $safe = trim((string)$safe, '._') ?: 'report';
        $file = $safe . '_' . date('YmdHis') . '.pdf';
        $dest = $dir . $file;
        if (!@move_uploaded_file($_FILES['pdf']['tmp_name'], $dest)) {
            return $this->json(['ok' => false, 'error' => 'Could not save PDF on server.']);
        }
        $rel = 'assets/uploads/wa_flow_pdf/' . $vid . '/' . $file;
        $url = base_url($rel);
        if (stripos($url, 'https://') !== 0) {
            // Force https for Meta open_url when site is behind HTTPS proxy
            $url = preg_replace('#^http://#i', 'https://', $url);
        }
        return $this->json([
            'ok'        => true,
            'pdf_url'   => $url,
            'pdf_label' => $file,
            'message'   => 'PDF uploaded.',
        ]);
    }

    /** AJAX: upload first-message header media (image / video / document). */
    public function upload_entry_media() {
        $vid = max(1, $this->_vid());
        $kind = strtolower(trim((string)$this->input->post('kind', TRUE)));
        if (!in_array($kind, ['image', 'video', 'document'], true)) {
            return $this->json(['ok' => false, 'error' => 'Choose image, video, or document.'], 422);
        }
        if (empty($_FILES['media']['name']) || (int)($_FILES['media']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return $this->json(['ok' => false, 'error' => 'Choose a file to upload.']);
        }
        $name = (string)($_FILES['media']['name'] ?? 'file');
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $allowed = [
            'image'    => ['jpg', 'jpeg', 'png', 'webp'],
            'video'    => ['mp4', '3gp', 'mov'],
            'document' => ['pdf'],
        ];
        if (!in_array($ext, $allowed[$kind], true)) {
            return $this->json(['ok' => false, 'error' => 'Allowed: ' . implode(', ', $allowed[$kind])]);
        }
        $max = $kind === 'video' ? 16 * 1024 * 1024 : 5 * 1024 * 1024;
        if ((int)($_FILES['media']['size'] ?? 0) > $max) {
            return $this->json(['ok' => false, 'error' => 'File is too large for this header type.']);
        }
        $dir = FCPATH . 'assets/uploads/wa_flow_entry/' . $vid . '/';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $safe = preg_replace('/[^A-Za-z0-9._-]+/', '_', pathinfo($name, PATHINFO_FILENAME));
        $safe = trim((string)$safe, '._') ?: $kind;
        $file = $safe . '_' . date('YmdHis') . '.' . $ext;
        $dest = $dir . $file;
        if (!@move_uploaded_file($_FILES['media']['tmp_name'], $dest)) {
            return $this->json(['ok' => false, 'error' => 'Could not save file on server.']);
        }
        // Convert WebP or mislabeled WebP uploads to real JPEG so Meta WhatsApp accepts the header (#131053).
        if ($kind === 'image' && function_exists('getimagesize') && function_exists('imagecreatefromwebp') && function_exists('imagejpeg')) {
            $imgInfo = @getimagesize($dest);
            $realMime = is_array($imgInfo) && !empty($imgInfo['mime']) ? strtolower((string)$imgInfo['mime']) : '';
            if ($realMime === 'image/webp' || $ext === 'webp') {
                $im = @imagecreatefromwebp($dest);
                if ($im) {
                    $jpgFile = $safe . '_' . date('YmdHis') . '.jpg';
                    $jpgDest = $dir . $jpgFile;
                    if (@imagejpeg($im, $jpgDest, 90) && is_file($jpgDest)) {
                        if ($jpgDest !== $dest) {
                            @unlink($dest);
                        }
                        $file = $jpgFile;
                        $dest = $jpgDest;
                    }
                    @imagedestroy($im);
                }
            }
        }
        $rel = 'assets/uploads/wa_flow_entry/' . $vid . '/' . $file;
        $url = base_url($rel);
        if (stripos($url, 'https://') !== 0) {
            $url = preg_replace('#^http://#i', 'https://', $url);
        }
        return $this->json([
            'ok'       => true,
            'url'      => $url,
            'rel'      => $rel,
            'filename' => $name,
            'kind'     => $kind,
            'message'  => 'Header media uploaded.',
        ]);
    }

    /** AJAX: send one Flow to one phone with form payload. */
    public function send_one() {
        $vid = $this->_vid();
        if ($vid < 1) {
            return $this->json(['ok' => false, 'error' => 'Vendor context required.'], 403);
        }
        $this->load->helper(['sk_wa_seo_report_flow', 'sk_whatsapp', 'sk_whatsapp_cloud']);
        $settings = $this->Sk_Admin_model->get_settings();
        $settings['vendor_id'] = $vid;
        if (!sk_wa_cloud_is_ready($settings, $vid)) {
            return $this->json(['ok' => false, 'error' => sk_wa_cloud_not_ready_reason($settings, $vid)]);
        }
        $flowId = (int)$this->input->post('flow_id', TRUE);
        $row = $this->Sk_Wa_Flow_studio_model->get($flowId, $vid);
        if (!$row) {
            return $this->json(['ok' => false, 'error' => 'Flow not found.']);
        }
        $phone = sk_whatsapp_normalize_phone((string)$this->input->post('phone', TRUE), $settings);
        if (strlen($phone) < 8) {
            return $this->json(['ok' => false, 'error' => 'Enter a valid WhatsApp phone number.']);
        }
        $payload = $this->input->post('data');
        if (!is_array($payload)) {
            $payload = [];
        }
        // Flatten string values only
        $clean = [];
        foreach ($payload as $k => $v) {
            if (is_string($k) && $k !== '') {
                $clean[$k] = is_scalar($v) ? trim((string)$v) : '';
            }
        }
        $channel = trim((string)($this->input->post('channel', TRUE) ?: 'template'));
        $this->load->library('Whatsapp_cloud', $settings);
        $trackContext = [
            'campaign_source' => 'direct_send',
            'customer_name'   => (string)($clean['customer_name'] ?? $clean['client_name'] ?? $clean['name'] ?? ''),
        ];
        $sent = sk_wa_flow_studio_send_message($this->whatsapp_cloud, $row, $phone, $clean, $settings, $channel, $trackContext);
        if (empty($sent['ok'])) {
            return $this->json([
                'ok'            => false,
                'error'         => (string)($sent['error'] ?? 'Send failed.'),
                'channel'       => (string)($sent['channel'] ?? $channel),
                'template_name' => (string)($sent['template_name'] ?? ''),
                'raw'           => $sent['raw'] ?? null,
                'window'        => $sent['window'] ?? null,
            ], 422);
        }
        $tplName = trim((string)($sent['template_name'] ?? ''));
        $usedChannel = (string)($sent['channel'] ?? 'template');
        return $this->json([
            'ok'            => true,
            'message'       => $usedChannel === 'interactive'
                ? ('Sent standalone interactive Flow directly to ' . $phone . '.')
                : ($tplName !== ''
                    ? ('Sent as template "' . $tplName . '" to ' . $phone . '.')
                    : ('Flow template sent to ' . $phone . '.')),
            'phone'         => $phone,
            'data'          => $sent['data'] ?? $clean,
            'channel'       => $usedChannel,
            'template_name' => $tplName,
            'wamid'         => (string)($sent['wamid'] ?? ''),
            'raw'           => $sent['raw'] ?? null,
            'window'        => $sent['window'] ?? null,
        ]);
    }

    /** AJAX: inspect exact 24h customer service window & template eligibility for a phone. */
    public function window_check() {
        $vid = $this->_vid();
        $phoneRaw = trim((string)$this->input->get('phone', TRUE));
        $flowId = (int)$this->input->get('flow_id');
        $metaFlowId = '';
        if ($flowId > 0) {
            $flowRow = $this->Sk_Wa_Flow_studio_model->get($flowId, $vid > 0 ? $vid : 0);
            if ($flowRow) {
                $metaFlowId = trim((string)($flowRow['meta_flow_id'] ?? ''));
            }
        }
        $this->load->helper(['sk_whatsapp', 'sk_whatsapp_cloud']);
        $settings = $this->Sk_Admin_model->get_settings();
        if ($vid > 0) {
            $settings['vendor_id'] = $vid;
        }
        $normPhone = sk_whatsapp_normalize_phone($phoneRaw, $settings);
        $status = sk_wa_cloud_customer_window_status($normPhone, max(0, $vid), null, $metaFlowId);
        return $this->json(['ok' => true, 'window' => $status]);
    }

    /** Audience vendor scope — same rules as Customers / template campaigns. */
    private function _audience_vendor_id(): int {
        $own = (int)($this->current_vendor_id() ?? 0);
        if ($own > 0) {
            return $own;
        }
        if ($this->is_super_admin()) {
            return max(0, (int)$this->input->get('vendor_id'));
        }
        return 0;
    }

    public function campaigns() {
        $this->require_flow_permission('flow_campaigns.view');
        $scopeVid = $this->_scope_vid();
        $settings = $this->Sk_Admin_model->get_settings();
        if ($scopeVid > 0) {
            $settings['vendor_id'] = $scopeVid;
        }
        $filterTenant = $scopeVid === 0 ? max(0, (int)$this->input->get('tenant_id')) : $scopeVid;
        $filterFlow = max(0, (int)$this->input->get('flow_id'));
        $metrics = $this->Sk_Flow_tracking_model->dashboard_metrics($scopeVid, [
            'tenant_id' => $filterTenant,
            'flow_id'   => $filterFlow,
        ]);
        $data['title'] = 'Flow Campaigns & Analytics';
        $data['metrics'] = $metrics;
        $data['campaigns'] = $metrics['campaigns'];
        $data['flows'] = $this->Sk_Wa_Flow_studio_model->list_flows($scopeVid);
        $data['vendors'] = $this->_vendors_for_filter($scopeVid);
        $data['filter_tenant'] = $filterTenant;
        $data['filter_flow'] = $filterFlow;
        $data['is_super_view'] = ($scopeVid === 0);
        $data['can_create'] = $this->has_flow_permission('flow_campaigns.create');
        $data['can_edit'] = $this->has_flow_permission('flow_campaigns.edit');
        $data['can_export'] = $this->has_flow_permission('flow_responses.export');
        $data['ready'] = sk_wa_cloud_is_ready($settings, $scopeVid > 0 ? $scopeVid : null);
        $this->render('whatsapp_flow_studio/campaigns', $data);
    }

    public function campaign_form() {
        $this->require_flow_permission('flow_campaigns.create');
        $vid = $this->_vid();
        $settings = $this->Sk_Admin_model->get_settings();
        if ($vid > 0) {
            $settings['vendor_id'] = $vid;
        }
        $this->load->helper(['sk_wa_seo_report_flow', 'sk_whatsapp_cloud']);
        $this->load->model('Sk_Whatsapp_cloud_model');
        $audienceVid = $this->_audience_vendor_id();
        $search = trim((string)$this->input->get('q', TRUE));
        $flows = $this->Sk_Wa_Flow_studio_model->list_flows($vid);
        $published = [];
        foreach ($flows as $f) {
            if (trim((string)($f['meta_flow_id'] ?? '')) !== '') {
                $published[] = $f;
            }
        }
        $data['title'] = 'New Flow campaign';
        $data['flows'] = $published;
        $data['customers'] = [];
        $data['customer_count'] = 0;
        try {
            $data['customers'] = $this->Sk_Whatsapp_cloud_model->list_customers_with_phone($search, 250, $audienceVid);
            $data['customer_count'] = $this->Sk_Whatsapp_cloud_model->count_customers_with_phone('', $audienceVid);
            if ($data['customer_count'] < 1 && $this->is_super_admin()) {
                $data['customers'] = $this->Sk_Whatsapp_cloud_model->list_customers_with_phone($search, 250, 0);
                $data['customer_count'] = $this->Sk_Whatsapp_cloud_model->count_customers_with_phone('', 0);
                $audienceVid = 0;
            }
        } catch (Throwable $e) {
            log_message('error', 'flow campaign_form audience: ' . $e->getMessage());
        }
        $data['search'] = $search;
        $data['ready'] = sk_wa_cloud_is_ready($settings, $vid > 0 ? $vid : null);
        $data['vendor_id'] = $vid;
        $data['audience_vendor_id'] = $audienceVid;
        $data['selected_flow_id'] = (int)$this->input->get('flow_id');
        $data['from_customer_keys'] = sk_wa_flow_campaign_from_customer_keys();
        $data['campaign_wide_keys'] = sk_wa_flow_campaign_wide_keys();
        $this->render('whatsapp_flow_studio/campaign_form', $data);
    }

    public function campaign_save() {
        $vid = $this->_vid();
        if ($vid < 1 && !$this->is_super_admin()) {
            $this->session->set_flashdata('error', 'Select a shop / vendor context first.');
            redirect('admin/whatsapp/flow-campaigns/add');
            return;
        }
        $this->load->helper(['sk_wa_seo_report_flow', 'sk_whatsapp', 'sk_whatsapp_cloud']);
        $this->load->model('Sk_Whatsapp_cloud_model');
        $settings = $this->Sk_Admin_model->get_settings();
        if ($vid > 0) {
            $settings['vendor_id'] = $vid;
        }

        $name = trim((string)$this->input->post('name', TRUE));
        $flowId = (int)$this->input->post('flow_id');
        $audience = (string)$this->input->post('audience', TRUE);
        $flow = $this->Sk_Wa_Flow_studio_model->get($flowId, $vid > 0 ? $vid : 0);
        if ($name === '' || !$flow) {
            $this->session->set_flashdata('error', 'Campaign name and a published Flow are required.');
            redirect('admin/whatsapp/flow-campaigns/add');
            return;
        }
        if (trim((string)($flow['meta_flow_id'] ?? '')) === '') {
            $this->session->set_flashdata('error', 'Publish the Flow on Meta before sending a campaign.');
            redirect('admin/whatsapp/flow-campaigns/add?flow_id=' . $flowId);
            return;
        }

        $overrides = [];
        $postedVars = $this->input->post('var_overrides');
        if (is_array($postedVars)) {
            foreach ($postedVars as $field => $val) {
                $field = preg_replace('/[^a-z0-9_]/', '', strtolower((string)$field));
                $val = trim((string)$val);
                if ($field !== '' && $val !== '') {
                    $overrides[$field] = $val;
                }
            }
        }

        // Shared campaign PDF upload → pdf_url
        if (!empty($_FILES['pdf']['tmp_name']) && is_uploaded_file($_FILES['pdf']['tmp_name'])) {
            $mime = (string)($_FILES['pdf']['type'] ?? '');
            $fname = (string)($_FILES['pdf']['name'] ?? 'report.pdf');
            if (stripos($mime, 'pdf') !== false || preg_match('/\.pdf$/i', $fname)) {
                $dir = FCPATH . 'assets/uploads/wa_flow_pdf/' . max(1, $vid) . '/';
                if (!is_dir($dir)) {
                    @mkdir($dir, 0755, true);
                }
                $safe = preg_replace('/[^A-Za-z0-9._-]+/', '_', pathinfo($fname, PATHINFO_FILENAME));
                $safe = trim((string)$safe, '._') ?: 'report';
                $file = $safe . '_' . date('YmdHis') . '.pdf';
                if (@move_uploaded_file($_FILES['pdf']['tmp_name'], $dir . $file)) {
                    $url = base_url('assets/uploads/wa_flow_pdf/' . max(1, $vid) . '/' . $file);
                    $url = preg_replace('#^http://#i', 'https://', $url);
                    $overrides['pdf_url'] = $url;
                    if (empty($overrides['pdf_label'])) {
                        $overrides['pdf_label'] = $file;
                    }
                }
            }
        }
        $pdfUrlPosted = trim((string)$this->input->post('pdf_url', TRUE));
        if ($pdfUrlPosted !== '' && empty($overrides['pdf_url'])) {
            $overrides['pdf_url'] = $pdfUrlPosted;
        }

        $preview = sk_wa_flow_studio_send_preview($flow);
        $needsPdf = !empty($preview['needs_pdf']) && empty($preview['pdf_optional']);
        $recipients = [];
        $seen = [];

        if ($audience === 'csv') {
            $csvFile = $_FILES['audience_csv'] ?? null;
            if (empty($csvFile['tmp_name']) || !is_uploaded_file($csvFile['tmp_name'])) {
                $this->session->set_flashdata('error', 'Upload a CSV (phone + optional pdf_url / dates).');
                redirect('admin/whatsapp/flow-campaigns/add?flow_id=' . $flowId);
                return;
            }
            $fh = fopen($csvFile['tmp_name'], 'r');
            if (!$fh) {
                $this->session->set_flashdata('error', 'Could not read CSV.');
                redirect('admin/whatsapp/flow-campaigns/add?flow_id=' . $flowId);
                return;
            }
            $header = fgetcsv($fh);
            $mapCols = [];
            if (is_array($header)) {
                foreach ($header as $i => $col) {
                    $key = preg_replace('/[^a-z0-9_]/', '', strtolower(trim((string)$col)));
                    if ($key !== '') {
                        $mapCols[$key] = $i;
                    }
                }
            }
            while (($line = fgetcsv($fh)) !== false) {
                $get = static function (string $k) use ($mapCols, $line): string {
                    return isset($mapCols[$k]) ? trim((string)($line[$mapCols[$k]] ?? '')) : '';
                };
                $phone = sk_whatsapp_normalize_phone($get('phone') ?: $get('mobile'), $settings);
                if (strlen($phone) < 8 || isset($seen[$phone])) {
                    continue;
                }
                $seen[$phone] = true;
                $client = $get('client_name') ?: $get('name');
                $rowOv = array_merge($overrides, array_filter([
                    'client_name' => $client,
                    'start_date'  => $get('start_date') ?: $get('start'),
                    'end_date'    => $get('end_date') ?: $get('end'),
                    'pdf_url'     => $get('pdf_url') ?: $get('pdf'),
                    'website'     => $get('website') ?: $get('custom_1'),
                    'shop_name'   => $get('shop_name'),
                    'tagline'     => $get('tagline'),
                ], static function ($v) {
                    return $v !== '';
                }));
                $user = ['name' => $client, 'phone' => $phone];
                $payload = sk_wa_flow_campaign_resolve_payload($flow, $user, $rowOv, $settings);
                $recipients[] = [
                    'user_id' => 0,
                    'phone'   => $phone,
                    'name'    => $client,
                    'payload' => $payload,
                ];
            }
            fclose($fh);
        } elseif ($audience === 'all') {
            $audienceVid = $this->_audience_vendor_id();
            if ($audienceVid > 0) {
                $ids = $this->Sk_Whatsapp_cloud_model->list_customer_ids_with_phone($audienceVid);
                $users = $this->Sk_Whatsapp_cloud_model->get_customers_by_ids($ids, $audienceVid);
            } else {
                $users = $this->Sk_Whatsapp_cloud_model->list_customers_with_phone('', 50000, 0);
            }
            if (!$users && $this->is_super_admin()) {
                $users = $this->Sk_Whatsapp_cloud_model->list_customers_with_phone('', 50000, 0);
            }
            foreach ($users as $user) {
                $phone = sk_whatsapp_normalize_phone((string)($user['phone'] ?? ''), $settings);
                if (strlen($phone) < 8 || isset($seen[$phone])) {
                    continue;
                }
                $seen[$phone] = true;
                $payload = sk_wa_flow_campaign_resolve_payload($flow, $user, $overrides, $settings);
                $recipients[] = [
                    'user_id' => (int)$user['id'],
                    'phone'   => $phone,
                    'name'    => (string)($user['name'] ?? ''),
                    'payload' => $payload,
                ];
            }
        } else {
            $ids = $this->input->post('customer_ids');
            $vid = $this->_vid();
            $users = $this->Sk_Whatsapp_cloud_model->get_customers_by_ids(is_array($ids) ? $ids : [], $vid);
            foreach ($users as $user) {
                $phone = sk_whatsapp_normalize_phone((string)($user['phone'] ?? ''), $settings);
                if (strlen($phone) < 8 || isset($seen[$phone])) {
                    continue;
                }
                $seen[$phone] = true;
                $payload = sk_wa_flow_campaign_resolve_payload($flow, $user, $overrides, $settings);
                $recipients[] = [
                    'user_id' => (int)$user['id'],
                    'phone'   => $phone,
                    'name'    => (string)($user['name'] ?? ''),
                    'payload' => $payload,
                ];
            }
        }

        if (!$recipients) {
            $this->session->set_flashdata('error', 'No recipients found.');
            redirect('admin/whatsapp/flow-campaigns/add?flow_id=' . $flowId);
            return;
        }

        // Hard-require PDF only when Flow marks it non-optional; SEO Flows keep PDF optional.
        if ($needsPdf && $audience !== 'csv' && empty($overrides['pdf_url'])) {
            $this->session->set_flashdata('error', 'Upload a Campaign PDF or paste pdf_url (PDF is not taken from the customer table).');
            redirect('admin/whatsapp/flow-campaigns/add?flow_id=' . $flowId);
            return;
        }
        if ($needsPdf && $audience === 'csv') {
            $anyPdf = !empty($overrides['pdf_url']);
            if (!$anyPdf) {
                foreach ($recipients as $r) {
                    if (!empty($r['payload']['pdf_url'])) {
                        $anyPdf = true;
                        break;
                    }
                }
            }
            if (!$anyPdf) {
                $this->session->set_flashdata('error', 'Provide a shared PDF or pdf_url per CSV row.');
                redirect('admin/whatsapp/flow-campaigns/add?flow_id=' . $flowId);
                return;
            }
        }

        $deliveryMode = strtolower(trim((string)($this->input->post('delivery_mode', TRUE) ?: 'template')));
        if (!in_array($deliveryMode, ['template', 'interactive'], true)) {
            $deliveryMode = 'template';
        }
        $launchAction = strtolower(trim((string)($this->input->post('send_now') ?: '0')));
        $scheduledRaw = trim((string)$this->input->post('scheduled_at', TRUE));
        $scheduledAt = null;
        if ($scheduledRaw !== '') {
            $ts = strtotime($scheduledRaw);
            if ($ts !== false) {
                $scheduledAt = date('Y-m-d H:i:s', $ts);
            }
        }
        $resolvedTpl = $deliveryMode === 'template' ? sk_wa_flow_resolve_reengagement_template($flow) : ['ok' => false, 'template' => null];
        $tplId = !empty($resolvedTpl['template']['id']) ? (int)$resolvedTpl['template']['id'] : (!empty($flow['reengagement_template_id']) ? (int)$flow['reengagement_template_id'] : null);
        $tplName = !empty($resolvedTpl['template']['name']) ? (string)$resolvedTpl['template']['name'] : null;

        $id = $this->Sk_Wa_Flow_studio_model->create_campaign($name, $flowId, $recipients, $vid, [
            'var_overrides' => $overrides
                ? json_encode($overrides, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                : null,
        ]);
        $legUpd = [];
        if ($this->db->field_exists('delivery_mode', 'wa_flow_campaigns')) {
            $legUpd['delivery_mode'] = $deliveryMode;
            $legUpd['template_id'] = $tplId;
            $legUpd['template_name'] = $tplName;
        }
        if ($launchAction === 'schedule' && $scheduledAt !== null) {
            $legUpd['status'] = 'scheduled';
            if ($this->db->field_exists('scheduled_at', 'wa_flow_campaigns')) {
                $legUpd['scheduled_at'] = $scheduledAt;
            }
        }
        if ($legUpd) {
            $this->db->where('id', $id)->update('wa_flow_campaigns', $legUpd);
        }
        $legRow = $this->Sk_Wa_Flow_studio_model->get_campaign($id, $vid);
        if ($legRow) {
            $fcId = $this->Sk_Flow_tracking_model->upsert_from_legacy_campaign($legRow);
            if ($fcId > 0) {
                $this->Sk_Flow_tracking_model->recalculate_campaign_stats($fcId);
            }
        }
        if ($launchAction === '1') {
            redirect('admin/whatsapp/flow-campaigns/view/' . $id . '?send=1');
            return;
        }
        if ($launchAction === 'schedule') {
            $this->session->set_flashdata('success', 'Flow campaign scheduled' . ($scheduledAt ? (' for ' . $scheduledAt) : '') . ' with ' . count($recipients) . ' recipient(s).');
            redirect('admin/whatsapp/flow-campaigns/view/' . $id);
            return;
        }
        $this->session->set_flashdata('success', 'Flow campaign saved with ' . count($recipients) . ' recipient(s).');
        redirect('admin/whatsapp/flow-campaigns/view/' . $id);
    }

    public function campaign_view($id = 0) {
        $this->require_flow_permission('flow_campaigns.view');
        $vid = $this->_scope_vid();
        $campaign = $this->Sk_Wa_Flow_studio_model->get_campaign((int)$id, $vid > 0 ? $vid : 0);
        if (!$campaign) {
            $report = $this->Sk_Flow_tracking_model->get_campaign_report((int)$id, $vid > 0 ? $vid : 0);
            $code = (string)($report['campaign']['campaign_code'] ?? '');
            if ($report && strpos($code, 'WA-CMP-') === 0) {
                redirect('admin/whatsapp/campaigns/view/' . (int)substr($code, 7));
                return;
            }
            show_404();
        }
        $report = $this->Sk_Flow_tracking_model->get_campaign_report((int)$id, $vid > 0 ? $vid : 0);
        $settings = $this->Sk_Admin_model->get_settings();
        if ($vid > 0) {
            $settings['vendor_id'] = $vid;
        }
        $status = trim((string)$this->input->get('status', TRUE));
        $data['title'] = 'Flow Campaign Report';
        $data['campaign'] = $campaign;
        $data['tracked_campaign'] = $report['campaign'] ?? null;
        $data['conversion_rate'] = (float)($report['conversion_rate'] ?? 0.0);
        $data['submissions'] = $report['submissions'] ?? [];
        $data['tracked_messages'] = $report['messages'] ?? [];
        $data['flow'] = $this->Sk_Wa_Flow_studio_model->get((int)$campaign['flow_id'], $vid > 0 ? $vid : 0);
        $data['recipients'] = $this->Sk_Wa_Flow_studio_model->list_campaign_recipients((int)$id, 200, 0, $status);
        $data['filter_status'] = $status;
        $data['can_edit'] = $this->has_flow_permission('flow_campaigns.edit');
        $data['can_export'] = $this->has_flow_permission('flow_responses.export');
        $data['ready'] = sk_wa_cloud_is_ready($settings, $vid > 0 ? $vid : null);
        $this->render('whatsapp_flow_studio/campaign_view', $data);
    }

    /** POST: Pause, resume, or schedule a Flow campaign (strictly tenant-scoped). */
    public function campaign_status($id = 0) {
        $this->require_flow_permission('flow_campaigns.edit', true);
        if (strtoupper((string)$this->input->server('REQUEST_METHOD')) !== 'POST') {
            return $this->json(['success' => false, 'message' => 'POST required.'], 405);
        }
        $vid = $this->_scope_vid();
        $newStatus = strtolower(trim((string)$this->input->post('status', TRUE)));
        $scheduledRaw = trim((string)$this->input->post('scheduled_at', TRUE));
        $extra = [];
        if ($scheduledRaw !== '' && strtotime($scheduledRaw) !== false) {
            $extra['scheduled_at'] = date('Y-m-d H:i:s', strtotime($scheduledRaw));
        }
        $ok = $this->Sk_Flow_tracking_model->update_campaign_status((int)$id, $vid, $newStatus, $extra);
        if (!$ok) {
            return $this->json(['success' => false, 'message' => 'Campaign not found or invalid status.'], 404);
        }
        if ($this->_is_ajax_request()) {
            return $this->json(['success' => true, 'status' => $newStatus]);
        }
        $this->session->set_flashdata('success', 'Campaign status updated to ' . ucfirst($newStatus) . '.');
        redirect('admin/whatsapp/flow-campaigns/view/' . (int)$id);
    }

    public function campaign_send($id = 0) {
        $this->require_flow_permission('flow_campaigns.edit', true);
        $vid = $this->_scope_vid();
        $id = (int)$id;
        $campaign = $this->Sk_Wa_Flow_studio_model->get_campaign($id, $vid > 0 ? $vid : 0);
        if (!$campaign) {
            return $this->json(['success' => false, 'message' => 'Campaign not found.'], 404);
        }
        $fc = $this->Sk_Flow_tracking_model->get_campaign($id, $vid > 0 ? $vid : 0);
        if ($fc && strtolower((string)($fc['status'] ?? '')) === 'paused') {
            return $this->json(['success' => false, 'message' => 'Campaign is paused. Resume before sending.'], 409);
        }
        $this->load->helper(['sk_wa_seo_report_flow', 'sk_whatsapp', 'sk_whatsapp_cloud']);
        $settings = $this->Sk_Admin_model->get_settings();
        if ($vid > 0) {
            $settings['vendor_id'] = $vid;
        }
        if (!sk_wa_cloud_is_ready($settings, $vid > 0 ? $vid : null)) {
            return $this->json(['success' => false, 'message' => sk_wa_cloud_not_ready_reason($settings, $vid > 0 ? $vid : null)]);
        }
        $flow = $this->Sk_Wa_Flow_studio_model->get((int)$campaign['flow_id'], $vid > 0 ? $vid : 0);
        if (!$flow || trim((string)($flow['meta_flow_id'] ?? '')) === '') {
            return $this->json(['success' => false, 'message' => 'Flow is missing or not on Meta.'], 400);
        }
        @set_time_limit(90);
        $this->load->library('Whatsapp_cloud', $settings);
        $this->Sk_Wa_Flow_studio_model->mark_flow_campaign_sending($id);

        $overrides = [];
        if (!empty($campaign['var_overrides'])) {
            $decoded = json_decode((string)$campaign['var_overrides'], true);
            if (is_array($decoded)) {
                $overrides = $decoded;
            }
        }

        $batch = $this->Sk_Wa_Flow_studio_model->next_queued_campaign_recipients($id, 20);
        $processed = 0;
        $okN = 0;
        $failN = 0;
        $this->load->model('Sk_User_model');
        foreach ($batch as $row) {
            $saved = [];
            if (!empty($row['payload_json'])) {
                $decoded = json_decode((string)$row['payload_json'], true);
                if (is_array($decoded)) {
                    $saved = $decoded;
                }
            }
            $user = !empty($row['user_id']) ? $this->Sk_User_model->get_by_id((int)$row['user_id']) : null;
            if ($user && $vid > 0 && (int)($user['vendor_id'] ?? 0) !== $vid) {
                $user = null;
            }
            if (!is_array($user) || !$user) {
                $user = [
                    'id'    => (int)($row['user_id'] ?? 0),
                    'name'  => (string)($row['name'] ?? ''),
                    'phone' => (string)$row['phone'],
                ];
            }
            // Always re-resolve customer fields (name etc.) like template campaigns; merge saved campaign-wide/PDF.
            $fresh = sk_wa_flow_campaign_resolve_payload($flow, $user, $overrides, $settings);
            $payload = array_merge($saved, $fresh);
            // Prefer non-empty fresh customer values over stale/empty saved ones.
            foreach ($fresh as $fk => $fv) {
                $fv = trim((string)$fv);
                if ($fv !== '') {
                    $payload[$fk] = $fv;
                }
            }
            foreach (['customer_name', 'client_name', 'name'] as $nk) {
                $nm = trim((string)($payload['customer_name'] ?? $payload['client_name'] ?? $payload['name'] ?? $user['name'] ?? $row['name'] ?? ''));
                if ($nm !== '') {
                    $payload[$nk] = $nm;
                }
            }
            $deliveryMode = (string)($fc['delivery_mode'] ?? $campaign['delivery_mode'] ?? 'template') ?: 'template';
            $trackContext = [
                'campaign_id'         => (int)($fc['id'] ?? 0),
                'legacy_recipient_id' => (int)($row['id'] ?? 0),
                'user_id'             => (int)($row['user_id'] ?? 0),
                'customer_name'       => (string)($payload['customer_name'] ?? $row['name'] ?? ''),
                'campaign_source'     => 'flow_campaign',
            ];
            $sent = sk_wa_flow_studio_send_message($this->whatsapp_cloud, $flow, (string)$row['phone'], $payload, $settings, $deliveryMode, $trackContext);
            $ok = !empty($sent['ok']);
            $wamid = '';
            if (!empty($sent['wamid'])) {
                $wamid = (string)$sent['wamid'];
            } elseif (!empty($sent['raw']['messages'][0]['id'])) {
                $wamid = (string)$sent['raw']['messages'][0]['id'];
            }
            $this->Sk_Wa_Flow_studio_model->update_campaign_recipient((int)$row['id'], [
                'status'       => $ok ? 'sent' : 'failed',
                'wamid'        => $wamid ?: null,
                'error_text'   => $ok ? null : (string)($sent['error'] ?? 'Send failed'),
                'payload_json' => json_encode($sent['data'] ?? $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'sent_at'      => date('Y-m-d H:i:s'),
            ]);
            $processed++;
            if ($ok) {
                $okN++;
            } else {
                $failN++;
            }
            usleep(120000);
        }
        $campaign = $this->Sk_Wa_Flow_studio_model->recount_flow_campaign($id);
        if (!empty($fc['id'])) {
            $this->Sk_Flow_tracking_model->recalculate_campaign_stats((int)$fc['id']);
        }
        $done = (int)($campaign['queued'] ?? 0) < 1;
        return $this->json([
            'success'   => true,
            'processed' => $processed,
            'ok'        => $okN,
            'failed'    => $failN,
            'done'      => $done,
            'campaign'  => $campaign,
        ]);
    }

    public function campaign_stats($id = 0) {
        $vid = $this->_vid();
        $owned = $this->Sk_Wa_Flow_studio_model->get_campaign((int)$id, $vid);
        if (!$owned || ($vid > 0 && (int)($owned['vendor_id'] ?? 0) !== $vid && !$this->is_super_admin())) {
            return $this->json(['success' => false], 404);
        }
        $campaign = $this->Sk_Wa_Flow_studio_model->recount_flow_campaign((int)$id);
        return $this->json(['success' => true, 'campaign' => $campaign]);
    }

    /** AJAX: Flow field map + preview blocks for campaign form. */
    public function campaign_preview($id = 0) {
        $vid = $this->_vid();
        $row = $this->Sk_Wa_Flow_studio_model->get((int)$id, $vid > 0 ? $vid : 0);
        if (!$row) {
            return $this->json(['ok' => false, 'error' => 'Flow not found.'], 404);
        }
        $this->load->helper('sk_wa_seo_report_flow');
        $preview = sk_wa_flow_studio_send_preview($row);
        $sources = [];
        foreach (array_keys($preview['fields'] ?? []) as $key) {
            $sources[$key] = sk_wa_flow_campaign_field_source((string)$key);
        }
        $resolvedTpl = sk_wa_flow_resolve_reengagement_template($row);
        $tplRow = is_array($resolvedTpl['template'] ?? null) ? $resolvedTpl['template'] : null;
        return $this->json([
            'ok'      => true,
            'flow'    => [
                'id'             => (int)$row['id'],
                'name'           => (string)$row['name'],
                'meta_flow_id'   => (string)($row['meta_flow_id'] ?? ''),
                'meta_status'    => (string)($row['meta_status'] ?? 'DRAFT'),
                'template_ready' => !empty($resolvedTpl['ok']),
                'template_name'  => (string)($tplRow['name'] ?? ''),
                'template_status'=> strtoupper((string)($tplRow['status'] ?? '')),
                'template_error' => empty($resolvedTpl['ok']) ? (string)($resolvedTpl['error'] ?? '') : '',
            ],
            'preview' => $preview,
            'sources' => $sources,
        ]);
    }

    /** Campaign Response Listing with combined filters, search, sorting & pagination. */
    public function responses() {
        $this->require_flow_permission('flow_responses.view');
        $scopeVid = $this->_scope_vid();
        $this->Sk_Flow_tracking_model->sync_legacy_campaigns($scopeVid);
        $filters = $this->_build_response_filters($scopeVid);
        $result = $this->Sk_Flow_tracking_model->list_responses($scopeVid, $filters, (int)$filters['page'], (int)$filters['per_page']);

        $cQuery = $this->db->select('id, legacy_campaign_id, name, campaign_code, tenant_id')->from('flow_campaigns');
        if ($scopeVid > 0) {
            $cQuery->where('tenant_id', $scopeVid);
        }
        $campaigns = $cQuery->order_by('id', 'DESC')->get()->result_array();

        $data['title'] = 'Flow Response Management';
        $data['result'] = $result;
        $data['filters'] = $filters;
        $data['campaigns'] = $campaigns;
        $data['flows'] = $this->Sk_Wa_Flow_studio_model->list_flows($scopeVid);
        $data['vendors'] = $this->_vendors_for_filter($scopeVid);
        $data['is_super_view'] = ($scopeVid === 0);
        $data['can_export'] = $this->has_flow_permission('flow_responses.export');
        $this->render('whatsapp_flow_studio/responses', $data);
    }

    /** Individual Response Details page (answers by screen, JSON & WhatsApp thread). */
    public function response_detail($id = 0) {
        $this->require_flow_permission('flow_responses.view');
        $scopeVid = $this->_scope_vid();
        $detail = $this->Sk_Flow_tracking_model->get_response_detail((int)$id, $scopeVid);
        if (!$detail) {
            show_404();
        }
        $data['title'] = 'Submission ' . (string)($detail['submission']['submission_uid'] ?? '#' . (int)$id);
        $data['detail'] = $detail;
        $data['submission'] = $detail['submission'];
        $data['screens'] = $detail['screens'];
        $data['answers'] = $detail['answers'];
        $data['messages'] = $detail['messages'];
        $this->render('whatsapp_flow_studio/response_detail', $data);
    }

    /** Export filtered Flow responses as CSV or Excel (.xls SpreadsheetML). */
    public function export_responses() {
        $this->require_flow_permission('flow_responses.export');
        $scopeVid = $this->_scope_vid();
        $filters = $this->_build_response_filters($scopeVid);
        $format = strtolower(trim((string)$this->input->get('format', TRUE)));
        $rows = $this->Sk_Flow_tracking_model->list_responses_for_export($scopeVid, $filters, 5000);

        // Discover unique answer keys across exported rows so each question gets its own column too
        $questionCols = [];
        foreach ($rows as $r) {
            foreach ((array)($r['answers'] ?? []) as $ans) {
                $k = (string)($ans['field_key'] ?? '');
                if ($k !== '' && !isset($questionCols[$k])) {
                    $questionCols[$k] = (string)($ans['field_label'] ?? $k);
                }
            }
        }

        $headers = [
            'Submission ID', 'Tenant', 'Campaign Name', 'Campaign Code', 'Flow Name', 'Meta Flow ID',
            'Customer Name', 'WhatsApp Number', 'Delivery Mode', 'Source', 'Status', 'Complete',
            'Inbound Message ID', 'Outbound Message ID', 'Submitted At', 'Answers Summary',
        ];
        foreach ($questionCols as $qLabel) {
            $headers[] = $qLabel;
        }

        $exportRows = [];
        foreach ($rows as $r) {
            $ansMap = [];
            $summaryBits = [];
            foreach ((array)($r['answers'] ?? []) as $ans) {
                $k = (string)($ans['field_key'] ?? '');
                $disp = (string)($ans['answer_display'] ?? $ans['answer_value'] ?? '');
                $ansMap[$k] = $disp;
                if ($disp !== '') {
                    $summaryBits[] = (string)($ans['field_label'] ?: $k) . ': ' . $disp;
                }
            }
            $line = [
                (string)($r['submission_uid'] ?? '#' . (int)$r['id']),
                (string)($r['tenant_name'] ?? ('Tenant #' . (int)($r['tenant_id'] ?? 0))),
                (string)($r['campaign_name'] ?? 'Direct / Unlinked'),
                (string)($r['campaign_code'] ?? ''),
                (string)($r['flow_name'] ?? ''),
                (string)($r['meta_flow_id'] ?? ''),
                (string)($r['customer_name'] ?? ''),
                (string)($r['customer_phone'] ?? ''),
                (string)($r['delivery_mode'] ?? ''),
                (string)($r['campaign_source'] ?? ''),
                (string)($r['status'] ?? ''),
                !empty($r['is_complete']) ? 'Yes' : 'No',
                (string)($r['inbound_wamid'] ?? ''),
                (string)($r['outbound_wamid'] ?? ''),
                (string)($r['submitted_at'] ?? ''),
                implode(' | ', $summaryBits),
            ];
            foreach (array_keys($questionCols) as $qk) {
                $line[] = (string)($ansMap[$qk] ?? '');
            }
            $exportRows[] = $line;
        }

        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        $stamp = date('Ymd_His');
        if ($format === 'excel' || $format === 'xls' || $format === 'xlsx') {
            $xml = sk_wa_flow_build_excel_xml($headers, $exportRows, 'Flow Responses');
            header('Content-Type: application/vnd.ms-excel; charset=utf-8');
            header('Content-Disposition: attachment; filename="flow_responses_' . $stamp . '.xls"');
            header('Cache-Control: no-store, no-cache, must-revalidate');
            echo $xml;
            exit;
        }

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="flow_responses_' . $stamp . '.csv"');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'w');
        if ($out) {
            fputcsv($out, $headers);
            foreach ($exportRows as $er) {
                fputcsv($out, array_map('sk_wa_flow_csv_safe', $er));
            }
            fclose($out);
        }
        exit;
    }

    /** Seed or update the Dream Villa Makers 5-screen Coimbatore property discovery Flow. */
    public function seed_dvm_flow() {
        $vid = $this->_vid();
        if ($vid < 1) {
            $this->session->set_flashdata('error', 'Select a vendor / shop context first.');
            redirect('admin/whatsapp/flow-studio');
            return;
        }
        $this->load->helper('sk_wa_dvm_flow');
        $doMeta = strtoupper((string)$this->input->server('REQUEST_METHOD')) === 'POST'
            && (string)$this->input->post('release_meta', TRUE) === '1';
        $res = sk_wa_dvm_flow_ensure($vid, $doMeta, true);
        if ($res['ok'] && !$doMeta) {
            $res['text'] .= ' Open the Flow and click Publish to release it on Meta.';
        }
        $this->session->set_flashdata($res['ok'] ? 'success' : 'error', $res['text']);
        if (!empty($res['flow_id'])) {
            redirect('admin/whatsapp/flow-studio/edit/' . (int)$res['flow_id']);
            return;
        }
        redirect('admin/whatsapp/flow-studio');
    }

    /** Build DVM property enquiry filter params from GET query string. */
    private function _build_dvm_enquiry_filters(int $scopeVid): array {
        $filters = [
            'search'         => trim((string)$this->input->get('search', TRUE)),
            'location_id'    => trim((string)$this->input->get('location_id', TRUE)),
            'enquiry_status' => strtoupper(trim((string)$this->input->get('enquiry_status', TRUE))),
            'date_from'      => trim((string)$this->input->get('date_from', TRUE)),
            'date_to'        => trim((string)$this->input->get('date_to', TRUE)),
            'page'           => max(1, (int)$this->input->get('page')),
            'per_page'       => max(10, min(100, (int)($this->input->get('per_page') ?: 25))),
        ];
        if ($scopeVid === 0 && $this->input->get('tenant_id') !== null && $this->input->get('tenant_id') !== '') {
            $filters['tenant_id'] = (int)$this->input->get('tenant_id');
        }
        return $filters;
    }

    /** Dream Villa Makers Coimbatore Property Enquiries listing & management page. */
    public function dvm_enquiries() {
        $this->require_flow_permission('flow_responses.view');
        $this->load->helper('sk_wa_dvm_flow');
        $scopeVid = $this->_scope_vid();
        $filters = $this->_build_dvm_enquiry_filters($scopeVid);
        $result = sk_wa_dvm_list_enquiries($scopeVid, $filters, (int)$filters['page'], (int)$filters['per_page']);
        $settings = $this->Sk_Admin_model->get_settings();
        $cfgVid = $scopeVid > 0 ? $scopeVid : null;

        $data['title'] = 'Dream Villa Makers — Property Enquiries';
        $data['result'] = $result;
        $data['filters'] = $filters;
        $data['locations'] = sk_wa_dvm_location_options();
        $data['statuses'] = sk_wa_dvm_enquiry_statuses();
        $data['vendors'] = $this->_vendors_for_filter($scopeVid);
        $data['is_super_view'] = ($scopeVid === 0);
        $data['vendor_id'] = $scopeVid;
        $data['cfg'] = sk_wa_cloud_config($settings, $cfgVid);
        $data['ready'] = sk_wa_cloud_is_ready($settings, $cfgVid);
        $data['can_edit'] = $this->has_flow_permission('flow_campaigns.edit');
        $data['can_export'] = $this->has_flow_permission('flow_responses.export');
        $this->render('whatsapp_flow_studio/dvm_enquiries', $data);
    }

    /** AJAX POST: Update a DVM enquiry lead status within tenant boundary. */
    public function dvm_enquiry_status($id = 0) {
        $this->require_flow_permission('flow_campaigns.edit', true);
        if (strtoupper((string)$this->input->server('REQUEST_METHOD')) !== 'POST') {
            return $this->json(['ok' => false, 'error' => 'Method not allowed.'], 405);
        }
        $this->load->helper('sk_wa_dvm_flow');
        $scopeVid = $this->_scope_vid();
        $status = strtoupper(trim((string)$this->input->post('enquiry_status', TRUE)));
        $res = sk_wa_dvm_update_enquiry_status((int)$id, $status, $scopeVid);
        return $this->json($res, !empty($res['ok']) ? 200 : 422);
    }

    /** Export filtered Dream Villa Makers property enquiries as CSV or Excel (.xls). */
    public function export_dvm_enquiries() {
        $this->require_flow_permission('flow_responses.export');
        $this->load->helper('sk_wa_dvm_flow');
        $scopeVid = $this->_scope_vid();
        $filters = $this->_build_dvm_enquiry_filters($scopeVid);
        $format = strtolower(trim((string)$this->input->get('format', TRUE)));
        $res = sk_wa_dvm_list_enquiries($scopeVid, $filters, 1, 5000);
        $rows = (array)($res['rows'] ?? []);

        $headers = [
            'Enquiry Ref', 'Tenant', 'Customer Name', 'Mobile Number', 'WhatsApp Phone', 'Email',
            'Location', 'Project', 'Plot Size', 'Budget', 'Purchase Purpose', 'Status',
            'Campaign', 'Flow', 'Meta Flow ID', 'Inbound WAMID', 'Submitted At',
        ];
        $exportRows = [];
        foreach ($rows as $r) {
            $exportRows[] = [
                (string)($r['enquiry_ref'] ?? ''),
                (string)($r['tenant_name'] ?? ('Tenant #' . (int)($r['tenant_id'] ?? 0))),
                (string)($r['customer_name'] ?? ''),
                (string)($r['mobile_number'] ?? ''),
                (string)($r['wa_phone'] ?? ''),
                (string)($r['email'] ?? ''),
                (string)($r['selected_location'] ?? ''),
                (string)($r['selected_project'] ?? ''),
                (string)($r['preferred_plot_size'] ?? ''),
                (string)($r['budget'] ?? ''),
                (string)($r['purchase_purpose'] ?? ''),
                (string)($r['enquiry_status'] ?? 'NEW'),
                (string)($r['campaign_name'] ?? ''),
                (string)($r['flow_name'] ?? ''),
                (string)($r['meta_flow_id'] ?? ''),
                (string)($r['wamid'] ?? ''),
                (string)($r['submitted_at'] ?? ''),
            ];
        }

        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        $stamp = date('Ymd_His');
        if ($format === 'excel' || $format === 'xls' || $format === 'xlsx') {
            $xml = sk_wa_flow_build_excel_xml($headers, $exportRows, 'DVM Enquiries');
            header('Content-Type: application/vnd.ms-excel; charset=utf-8');
            header('Content-Disposition: attachment; filename="dvm_enquiries_' . $stamp . '.xls"');
            header('Cache-Control: no-store, no-cache, must-revalidate');
            echo $xml;
            exit;
        }

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="dvm_enquiries_' . $stamp . '.csv"');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'w');
        if ($out) {
            fputcsv($out, $headers);
            foreach ($exportRows as $er) {
                fputcsv($out, array_map('sk_wa_flow_csv_safe', $er));
            }
            fclose($out);
        }
        exit;
    }
}
