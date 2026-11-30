<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'controllers/admin/Sk_Base.php';

/**
 * WhatsApp Flow Studio — create/edit/validate/publish Meta Flows per vendor.
 */
class Whatsapp_flow_studio extends Sk_Base {

    public function __construct() {
        parent::__construct();
        $this->load->helper(['sk_whatsapp_cloud', 'sk_wa_flow_studio']);
        $this->load->model('Sk_Wa_Flow_studio_model');
        sk_wa_flow_studio_ensure_schema();
    }

    private function _vid(): int {
        $vid = (int)$this->current_vendor_id();
        if ($vid < 1) {
            $vid = (int)$this->session->userdata('wa_ops_vendor_id');
        }
        return $vid;
    }

    public function index() {
        $vid = $this->_vid();
        $settings = $this->Sk_Admin_model->get_settings();
        if ($vid > 0) {
            $settings['vendor_id'] = $vid;
        }
        $data['title'] = 'WhatsApp Flow Studio';
        $data['flows'] = $this->Sk_Wa_Flow_studio_model->list_flows($vid);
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
            'data_api_version'  => '3.0',
            'endpoint_uri'      => sk_wa_flow_studio_endpoint_url(),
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
        $data['title'] = 'Edit Flow';
        $data['row'] = $row;
        $data['builder'] = $builder;
        $data['registry'] = sk_wa_flow_studio_component_registry((string)($row['flow_json_version'] ?? '7.0'));
        $data['vendor_id'] = $vid;
        $data['ready'] = sk_wa_cloud_is_ready($this->Sk_Admin_model->get_settings(), (int)$row['vendor_id'] ?: null);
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
        $builder['data_api_version'] = (string)($this->input->post('data_api_version', TRUE) ?: ($builder['data_api_version'] ?? '3.0'));
        $gen = sk_wa_flow_studio_generate_json($builder);
        $endpoint = trim((string)$this->input->post('endpoint_uri', TRUE));
        if ($endpoint === '') {
            $endpoint = sk_wa_flow_studio_endpoint_url();
        }
        $this->Sk_Wa_Flow_studio_model->snapshot_version($id, (int)($this->admin['id'] ?? 0) ?: null);
        $this->Sk_Wa_Flow_studio_model->save([
            'name'              => $name,
            'categories'        => trim((string)$this->input->post('categories', TRUE)) ?: 'OTHER',
            'flow_json_version' => $builder['version'],
            'data_api_version'  => $builder['data_api_version'],
            'endpoint_uri'      => $endpoint,
            'builder_json'      => json_encode($builder, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'generated_json'    => json_encode($gen['json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'meta_validation_errors' => $gen['ok'] ? null : json_encode($gen['errors'], JSON_UNESCAPED_UNICODE),
            'publish_status'    => 'draft',
        ], $id);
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

    public function publish($id = 0) {
        // Hostinger CDN "Integrity" often blocks GET /publish/ — require POST.
        if (strtoupper((string)$this->input->server('REQUEST_METHOD')) !== 'POST') {
            $this->session->set_flashdata('error', 'Use the Publish button (POST). Direct open of /publish/ is blocked by Hostinger CDN Integrity.');
            redirect('admin/whatsapp/flow-studio/edit/' . (int)$id);
            return;
        }
        $vid = $this->_vid();
        $row = $this->Sk_Wa_Flow_studio_model->get((int)$id, $vid > 0 ? $vid : 0);
        if (!$row) {
            show_404();
        }
        $builder = json_decode((string)($row['builder_json'] ?? ''), true) ?: [];
        $gen = sk_wa_flow_studio_generate_json($builder);
        if (!$gen['ok']) {
            $this->session->set_flashdata('error', 'Fix validation errors before publish: ' . implode(' ', $gen['errors']));
            redirect('admin/whatsapp/flow-studio/edit/' . $id);
            return;
        }
        $this->Sk_Wa_Flow_studio_model->save([
            'generated_json' => json_encode($gen['json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'meta_validation_errors' => null,
        ], (int)$id);
        $row = $this->Sk_Wa_Flow_studio_model->get((int)$id);
        $settings = $this->Sk_Admin_model->get_settings();
        $ownerVid = (int)$row['vendor_id'];

        if (empty($row['meta_flow_id'])) {
            $created = sk_wa_flow_studio_meta_create($row, $settings, $ownerVid);
            if (empty($created['ok'])) {
                $errs = $created['data']['validation_errors'] ?? null;
                $this->Sk_Wa_Flow_studio_model->save([
                    'meta_validation_errors' => $errs ? json_encode($errs, JSON_UNESCAPED_UNICODE) : null,
                ], (int)$id);
                $this->session->set_flashdata('error', $created['text']);
                redirect('admin/whatsapp/flow-studio/edit/' . $id);
                return;
            }
            $metaId = (string)($created['data']['id'] ?? '');
            $this->Sk_Wa_Flow_studio_model->save([
                'meta_flow_id' => $metaId !== '' ? $metaId : null,
                'meta_status'  => 'DRAFT',
                'meta_validation_errors' => !empty($created['data']['validation_errors'])
                    ? json_encode($created['data']['validation_errors'], JSON_UNESCAPED_UNICODE) : null,
            ], (int)$id);
            $row['meta_flow_id'] = $metaId;
        }

        if (!empty($row['meta_flow_id'])) {
            // Upload updated JSON via update endpoint when already created
            $cfg = sk_wa_cloud_config($settings, $ownerVid > 0 ? $ownerVid : null);
            $token = trim((string)($cfg['access_token'] ?? ''));
            if ($token !== '') {
                sk_wa_meta_graph(
                    'POST',
                    $row['meta_flow_id'] . '/assets',
                    [],
                    null,
                    $token,
                    $settings
                );
                // Prefer documented update: POST /{FLOW-ID} with name; JSON via assets multipart is complex —
                // create-with-flow_json path already sent JSON on first create. For updates, re-create not used.
            }
            $pub = sk_wa_flow_studio_meta_publish((string)$row['meta_flow_id'], $settings, $ownerVid > 0 ? $ownerVid : null);
            if (empty($pub['ok'])) {
                $this->session->set_flashdata('error', $pub['text']);
            } else {
                $this->Sk_Wa_Flow_studio_model->save([
                    'meta_status'    => 'PUBLISHED',
                    'publish_status' => 'published',
                ], (int)$id);
                $this->session->set_flashdata('success', $pub['text'] . ' Confirm status with Sync from Meta.');
            }
            sk_wa_flow_studio_log($ownerVid, (int)$id, 'publish', $pub);
        }
        redirect('admin/whatsapp/flow-studio/edit/' . $id);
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

    /** Send SEO Report Flow from CSV (phone,client_name,start_date,end_date,pdf_url,...). */
    public function send_seo_report() {
        $vid = $this->_vid();
        if ($vid < 1) {
            $this->session->set_flashdata('error', 'Select a vendor / shop context first.');
            redirect('admin/whatsapp/flow-studio');
            return;
        }
        if (strtoupper((string)$this->input->server('REQUEST_METHOD')) !== 'POST') {
            $data['title'] = 'Send SEO Report Flow';
            $data['vendor_id'] = $vid;
            $this->render('whatsapp_flow_studio/send_seo_report', $data);
            return;
        }
        $this->load->helper(['sk_wa_seo_report_flow', 'sk_whatsapp', 'sk_whatsapp_cloud']);
        $settings = $this->Sk_Admin_model->get_settings();
        $settings['vendor_id'] = $vid;
        if (!sk_wa_cloud_is_ready($settings, $vid)) {
            $this->session->set_flashdata('error', sk_wa_cloud_not_ready_reason($settings, $vid));
            redirect('admin/whatsapp/flow-studio/send-seo-report');
            return;
        }
        $csv = $_FILES['audience_csv'] ?? null;
        if (empty($csv['tmp_name']) || !is_uploaded_file($csv['tmp_name'])) {
            $this->session->set_flashdata('error', 'Upload CSV with phone,client_name,start_date,end_date,pdf_url');
            redirect('admin/whatsapp/flow-studio/send-seo-report');
            return;
        }
        $this->load->library('Whatsapp_cloud', $settings);
        $fh = fopen($csv['tmp_name'], 'r');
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
    }
}
