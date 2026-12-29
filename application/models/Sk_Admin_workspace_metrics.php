<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once APPPATH . 'libraries/Sk_Marketing_rules.php';

/**
 * Dashboard reporting only: read-only aggregates from existing schema, no DDL, writes,
 * provider calls, token inspection, or implicit fallback to global tenant data.
 */
class Sk_Admin_workspace_metrics extends CI_Model {
    public function snapshot(?int $vendorId, bool $platform, bool $marketingAccess=true): array {
        $v=(int)$vendorId;
        $isPlatform=$v<1 && $platform;
        $data=[
            'scope'=>$v>0?'business':($isPlatform?'platform':'unassigned'),
            'accounts'=>null,'active_accounts'=>null,'pending_accounts'=>null,'other_accounts'=>null,
            'unread'=>null,'outbound_today'=>null,'inbound_today'=>null,
            'broadcast_month'=>null,'flow_campaign_month'=>null,'flow_submissions_month'=>null,
            'leads_month'=>null,'qualified_leads'=>null,'open_tasks'=>null,
            'hub_enabled'=>false,'vendors_total'=>null,'vendors_approved'=>null,'vendors_pending'=>null,'refunds_available'=>false,'vendor_requests'=>null,'billing_days_month'=>null,'usage_requests_today'=>null,
            'local_date'=>date('Y-m-d'),'local_month'=>date('Y-m'),'marketing_month_utc'=>gmdate('Y-m'),
        ];
        if ($v<1&&!$isPlatform) return $data;
        $today=date('Y-m-d 00:00:00');$tomorrow=date('Y-m-d 00:00:00',strtotime('+1 day'));
        $month=date('Y-m-01 00:00:00');$nextMonth=date('Y-m-01 00:00:00',strtotime('first day of next month'));
        // Scope column is a fixed internal identifier. Values are always bound.
        $vendorWhere=$v>0?' WHERE vendor_id=?':'';
        $vendorParams=$v>0?[$v]:[];
        $a=$this->read('vendor_whatsapp_accounts',['vendor_id','status'],
            "SELECT COUNT(*) AS accounts, COALESCE(SUM(status='active'),0) AS active_accounts,
                COALESCE(SUM(status='pending'),0) AS pending_accounts, COUNT(*)-COALESCE(SUM(status='active'),0)-COALESCE(SUM(status='pending'),0) AS other_accounts
             FROM vendor_whatsapp_accounts".$vendorWhere,$vendorParams);
        foreach(['accounts','active_accounts','pending_accounts','other_accounts'] as $key) if($a!==null&&isset($a[$key]))$data[$key]=(int)$a[$key];

        $data['unread']=$this->number('wa_cloud_conversations',['vendor_id','unread'],
            'SELECT COALESCE(SUM(unread),0) AS n FROM wa_cloud_conversations'.$vendorWhere,$vendorParams);

        $msgScope=$v>0?' AND vendor_id=?':'';
        $msgParams=array_merge([$today,$tomorrow],$vendorParams);
        $row=$this->read('wa_cloud_messages',['vendor_id','direction','created_at','status'],
            "SELECT COALESCE(SUM(direction='out' AND status IN('sent','delivered','read')),0) AS outbound_today,
                    COALESCE(SUM(direction='in'),0) AS inbound_today
               FROM wa_cloud_messages WHERE created_at>=? AND created_at<?".$msgScope,$msgParams);
        if($row!==null)foreach(['outbound_today','inbound_today'] as $key) if(isset($row[$key]))$data[$key]=(int)$row[$key];

        $where=$v>0?' AND vendor_id=?':'';
        $args=array_merge([$month,$nextMonth],$vendorParams);
        $data['broadcast_month']=$this->number('wa_cloud_campaigns',['vendor_id','created_at'],
            'SELECT COUNT(*) AS n FROM wa_cloud_campaigns WHERE created_at>=? AND created_at<?'.$where,$args);
        $tenantWhere=$v>0?' AND tenant_id=?':'';
        $data['flow_campaign_month']=$this->number('flow_campaigns',['tenant_id','created_at'],
            'SELECT COUNT(*) AS n FROM flow_campaigns WHERE created_at>=? AND created_at<?'.$tenantWhere,$args);
        $data['flow_submissions_month']=$this->number('flow_submissions',['tenant_id','submitted_at','is_complete'],
            'SELECT COUNT(*) AS n FROM flow_submissions WHERE submitted_at>=? AND submitted_at<? AND is_complete=1'.$tenantWhere,$args);

        if ($v>0 && $marketingAccess) {
            // Hub stays off by default. Do not enable it or present historical zeros while off.
            $data['hub_enabled']=Sk_Marketing_rules::flag('TAP_MARKETING_HUB_ENABLED');
            if ($data['hub_enabled']) {
                $utcMonth=gmdate('Y-m-01 00:00:00');
                $utcNext=(new DateTimeImmutable('first day of next month',new DateTimeZone('UTC')))->format('Y-m-01 00:00:00');
                $data['leads_month']=$this->number('sk_marketing_leads',['vendor_id','first_seen_at'],
                    'SELECT COUNT(*) AS n FROM sk_marketing_leads WHERE vendor_id=? AND first_seen_at>=? AND first_seen_at<?',
                    [$v,$utcMonth,$utcNext]);
                $data['qualified_leads']=$this->number('sk_marketing_leads',['vendor_id','stage','opted_out'],
                    "SELECT COUNT(*) AS n FROM sk_marketing_leads WHERE vendor_id=? AND stage='qualified' AND opted_out=0",[$v]);
                $data['open_tasks']=$this->number('sk_marketing_tasks',['vendor_id','status'],
                    "SELECT COUNT(*) AS n FROM sk_marketing_tasks WHERE vendor_id=? AND status='open'",[$v]);
            }
        } elseif ($isPlatform) {
            $vendors=$this->read('vendors',['status','deleted_at'],
                "SELECT COUNT(*) AS vendors_total, COALESCE(SUM(status='approved'),0) AS vendors_approved,
                    COALESCE(SUM(status='pending'),0) AS vendors_pending FROM vendors WHERE deleted_at IS NULL",[]);
            if($vendors!==null) foreach(['vendors_total','vendors_approved','vendors_pending'] as $key) if(isset($vendors[$key]))$data[$key]=(int)$vendors[$key];
            // Existing commerce refund charts are shown only if the refund status/time fields really exist.
            $data['refunds_available']=$this->read('payments',['status','amount','created_at'],'SELECT 1 AS available',[])!==null;
            $data['vendor_requests']=$this->number('wa_provision_requests',['status'],
                "SELECT COUNT(*) AS n FROM wa_provision_requests WHERE status='pending'",[]);
            $data['billing_days_month']=$this->number('saas_daily_bills',['bill_date','status'],
                "SELECT COUNT(*) AS n FROM saas_daily_bills WHERE bill_date>=? AND bill_date<? AND status='final'",[substr($month,0,10),substr($nextMonth,0,10)]);
            $data['usage_requests_today']=$this->number('saas_ai_requests',['created_at'],
                'SELECT COUNT(*) AS n FROM saas_ai_requests WHERE created_at>=? AND created_at<?',[$today,$tomorrow]);
        }
        return $data;
    }
    private function number(string $table,array $fields,string $sql,array $params): ?int {
        $r=$this->read($table,$fields,$sql,$params);
        return $r!==null&&isset($r['n'])?(int)$r['n']:null;
    }
    private function read(string $table,array $fields,string $sql,array $params): ?array {
        $debug=$this->db->db_debug;
        $this->db->db_debug=false;
        try {
            if(!$this->db->table_exists($table))return null;
            foreach($fields as $field)if(!$this->db->field_exists($field,$table))return null;
            $result=$this->db->query($sql,$params);
            if(!$result)return null;
            $row=$result->row_array();
            return is_array($row)?$row:null;
        } catch(Throwable $e) {
            log_message('error','Admin workspace metric unavailable: '.$table);
            return null;
        } finally {
            $this->db->db_debug=$debug;
        }
    }
}
