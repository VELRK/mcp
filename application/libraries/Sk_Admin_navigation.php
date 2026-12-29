<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Pure view navigation. Route checks do not grant controller access. */
final class Sk_Admin_navigation {
    public static function context(array $admin, $vendorContext, bool $vendorLogin, bool $impersonating, bool $adminSession): array {
        $role = strtolower(trim((string)($admin['role'] ?? '')));
        $vendorId = $vendorContext && method_exists($vendorContext, 'vendor_id') ? (int)$vendorContext->vendor_id() : 0;
        $superContext = $vendorContext && method_exists($vendorContext, 'is_super_admin') && $vendorContext->is_super_admin();
        $platformSession = !$vendorLogin && $adminSession && in_array($role, ['superadmin','admin'], true);
        $platform = $platformSession && $superContext && $vendorId < 1 && !$impersonating;
        $vendor = $vendorId > 0;
        // Existing Meta administration links survive legitimate platform impersonation.
        $meta = $platform || ($platformSession && $impersonating && $vendor);
        $marketing = $platform || ($vendor && in_array($role, ['vendor','vendor_admin','admin','superadmin'], true));
        return ['role'=>$role,'vendor_id'=>$vendorId,'vendor'=>$vendor,'platform'=>$platform,
            'meta'=>$meta,'marketing'=>$marketing,'vendor_login'=>$vendorLogin,'impersonating'=>$impersonating&&$vendor,
            'flow_campaigns'=>$marketing];
    }

    public static function active(string $uri, string $tab=''): string {
        $parts = explode('/',strtolower(trim(str_replace('_','-',$uri),'/')));
        if (in_array($parts[0] ?? '',['admin','shopkart'],true)) array_shift($parts);
        $section=$parts[0]??'';$action=$parts[1]??'';
        if ($section===''||$section==='dashboard') return 'overview';
        if ($section==='marketing-hub') return [
            'sources'=>'sources','leads'=>'leads','journeys'=>'journeys','tasks'=>'tasks','overview'=>'roi'
        ][$tab]??'roi';
        if ($section==='whatsapp') {
            if (strpos($action,'flow-campaign')===0) return 'flow-campaigns';
            if (strpos($action,'flow-response')===0) return 'flow-responses';
            if (strpos($action,'flow-studio')===0) return 'flows';
            if (strpos($action,'campaign')===0) return 'campaigns';
            if (strpos($action,'order-template')===0) return 'order-templates';
            if (strpos($action,'template')===0) return 'templates';
            if ($action==='billing'||strpos($action,'billing-')===0) return 'wa-billing';
            if ($action==='tokens') return 'tokens';
            if ($action==='ai-sales-steps'||$action==='ai'||$action==='ai-save') return 'ai';
            if ($action==='payment-connect') return 'payment';
            return 'inbox';
        }
        if ($section==='whatsapp-flow-studio') {
            if (strpos($action,'campaign')===0) return 'flow-campaigns';
            if (strpos($action,'response')!==false||$action==='export-responses') return 'flow-responses';
            return 'flows';
        }
        if ($section==='whatsapp-billing') return $action==='tokens'?'tokens':'wa-billing';
        if ($section==='meta') return $action==='agent'?'meta-agent':'meta-connect';
        if ($section==='meta-agent') return 'meta-agent';
        if ($section==='whatsapp-requests') return $action==='pending'?'number-requests':'wa-number';
        if ($section==='products') return $action==='add'?'create-product':'products';
        if ($section==='stores') return $action==='razorpay'?'razorpay':'store-settings';
        if ($section==='vendor' && $action==='account') return 'password';
        if ($section==='coupon-report') return 'reports';
        return $section;
    }

    private static function item(string $key,string $label,string $route,string $icon): array {
        return compact('key','label','route','icon');
    }

    public static function sections(array $c): array {
        $i=static function($key,$label,$route,$icon){return self::item($key,$label,$route,$icon);};
        $marketing=[
            $i('campaigns','Broadcast campaigns','admin/whatsapp/campaigns','mdi-bullhorn-outline'),
        ];
        if ($c['flow_campaigns']) $marketing[]=$i('flow-campaigns','Flow campaigns','admin/whatsapp/flow-campaigns','mdi-send-outline');
        if ($c['marketing']) {
            $marketing[]=$i('sources','Lead sources','admin/marketing-hub?tab=sources','mdi-source-branch');
            $marketing[]=$i('leads','Leads & scoring','admin/marketing-hub?tab=leads','mdi-account-search-outline');
            $marketing[]=$i('journeys','Journey builder','admin/marketing-hub?tab=journeys','mdi-chart-timeline-variant');
            $marketing[]=$i('tasks','Follow-up tasks','admin/marketing-hub?tab=tasks','mdi-checkbox-marked-circle-outline');
            $marketing[]=$i('roi','ROI dashboard','admin/marketing-hub?tab=overview','mdi-chart-line-variant');
        }
        $automation=[
            $i('flows','Flow Studio','admin/whatsapp/flow-studio','mdi-sitemap'),
            $i('flow-responses','Flow responses','admin/whatsapp/flow-responses','mdi-clipboard-text-outline'),
            $i('templates','Message templates','admin/whatsapp/templates','mdi-file-document-outline'),
            $i('ai','AI sales steps','admin/whatsapp/ai-sales-steps','mdi-robot-outline'),
            $i('voice-ai','AI Voice Agent','admin/voice-ai','mdi-microphone-outline'),
            $i('call-centre','Call Centre','admin/call-centre','mdi-headset'),
        ];
        if ($c['meta']) $automation[]=$i('meta-agent','Meta Business Agent','admin/meta/agent','mdi-robot-happy-outline');
        $commerce=[
            $i('products','Product list','admin/products','mdi-package-variant-closed'),
            $i('create-product','Create product','admin/products/add','mdi-plus-box-outline'),
            $i('inventory','Inventory','admin/inventory','mdi-warehouse'),
            $i('orders','Orders','admin/orders','mdi-cart-outline'),
            $i('customers','Customers','admin/customers','mdi-account-group-outline'),
            $i('banners','Banners','admin/banners','mdi-image-multiple-outline'),
            $i('promo','Promo codes','admin/promo','mdi-ticket-percent-outline'),
            $i('order-templates','Order templates','admin/whatsapp/order-templates','mdi-file-document-outline'),
            $i('payment','Payment Connect','admin/whatsapp/payment-connect','mdi-wallet-outline'),
        ];
        if ($c['platform']) {
            array_splice($commerce,2,0,[
                $i('categories','Categories','admin/categories','mdi-shape-outline'),
                $i('brands','Brands','admin/brands','mdi-tag-outline'),
                $i('variant-units','Variant units','admin/variant-units','mdi-tune-variant')
            ]);
        }
        $reports=[
            $i('whatsapp-report','Delivery report','admin/whatsapp-report','mdi-chart-box-outline'),
            $i('wa-billing','WhatsApp billing & usage','admin/whatsapp/billing','mdi-receipt'),
            $i('tokens','Token usage','admin/whatsapp/tokens','mdi-chart-donut-variant'),
            $i('contacts','Website contacts','admin/contacts','mdi-email-outline'),
        ];
        if ($c['vendor'] && $c['marketing']) $reports[]=$i('api-reports','External API Reports','admin/api-reports','mdi-chart-box-outline');
        if ($c['platform']) $reports[]=$i('reports','Commerce reports','admin/reports','mdi-chart-bar');
        $settings=[];
        if ($c['vendor']) {
            if ($c['marketing']) $settings[]=$i('api-integrations','External WhatsApp API','admin/api-integrations','mdi-key-outline');
            $settings[]=$i('wa-number','WhatsApp number','admin/whatsapp_requests','mdi-phone-plus-outline');
            $settings[]=$i('store-settings','Store settings','admin/stores/edit/'.(int)$c['vendor_id'],'mdi-storefront-outline');
            $settings[]=$i('razorpay','Razorpay','admin/stores/razorpay','mdi-credit-card-outline');
        }
        if ($c['vendor_login']) $settings[]=$i('password','Change password','admin/vendor/account/password','mdi-shield-lock-outline');
        if ($c['meta']) $settings[]=$i('meta-connect','Meta Connect','admin/meta','mdi-link-variant');
        if ($c['platform']) $settings[]=$i('settings','Platform settings','admin/settings','mdi-cog-outline');

        $sections=[
            ['key'=>'primary','label'=>'Workspace','icon'=>'','items'=>[
                $i('overview','Overview','admin/dashboard','mdi-view-dashboard-outline'),
                $i('inbox','Inbox','admin/whatsapp','mdi-whatsapp'),
            ]],
            ['key'=>'marketing','label'=>'Marketing','icon'=>'mdi-bullhorn-outline','items'=>$marketing],
            ['key'=>'automation','label'=>'Automation','icon'=>'mdi-lightning-bolt-outline','items'=>$automation],
            ['key'=>'commerce','label'=>'Commerce','icon'=>'mdi-storefront-outline','items'=>$commerce],
            ['key'=>'reports','label'=>'Reports','icon'=>'mdi-chart-box-outline','items'=>$reports],
        ];
        if ($settings) $sections[]=['key'=>'settings','label'=>'Settings','icon'=>'mdi-cog-outline','items'=>$settings];
        if ($c['platform']) {
            $sections[]=['key'=>'platform','label'=>'Platform','icon'=>'mdi-shield-account-outline','items'=>[
                $i('vendors','Vendors','admin/vendors','mdi-account-multiple-outline'),
                $i('number-requests','Vendor number requests','admin/whatsapp_requests/pending','mdi-phone-plus-outline'),
                $i('saas-billing','SaaS billing','admin/saas-billing','mdi-receipt'),
            ]];
        }
        return $sections;
    }

    public static function url(string $route): string {
        $parts=explode('?',$route,2);
        return site_url($parts[0]).(isset($parts[1])?'?'.$parts[1]:'');
    }
}
