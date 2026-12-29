<?php
require_once APPPATH . 'libraries/Sk_Admin_navigation.php';
$navAdmin=is_array($admin??null)?$admin:[];
if(empty($navAdmin['role'])) $navAdmin['role']=(string)$this->session->userdata('sk_admin_role');
$navContext=Sk_Admin_navigation::context($navAdmin,$vendor_context??null,!empty($vendor_logged_in),!empty($impersonating),(bool)$this->session->userdata('sk_admin_id'));
$navTab=$this->input->get('tab');
$navActive=Sk_Admin_navigation::active((string)$this->uri->uri_string(),is_string($navTab)?$navTab:'');
$navSections=Sk_Admin_navigation::sections($navContext);
$workspaceName=$navContext['vendor']?($navAdmin['shop_name']??$navAdmin['name']??'Business'):'Talk AI Pilot';
$workspaceRole=$navContext['platform']?'Platform administration':($navContext['vendor']?'Business workspace':'Team workspace');
$eh=static function($v){return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');};
$renderLink=static function($item) use($navActive,$eh) {
    $active=$navActive===$item['key'];
    $url=Sk_Admin_navigation::url($item['route']);
    echo '<a class="tap-nav-link'.($active?' is-current':'').'" href="'.$eh($url).'"'.($active?' aria-current="page"':'').'><i class="mdi '.$eh($item['icon']).'" aria-hidden="true"></i><span>'.$eh($item['label']).'</span></a>';
};
?>
  <button type="button" class="tap-nav-backdrop" id="tap-nav-backdrop" aria-label="Close navigation" tabindex="-1" hidden></button>
  <aside class="sidebar-left tap-nav" id="tap-admin-nav" aria-label="Administration navigation">
    <div class="tap-nav-inner">
      <div class="tap-sidebar-workspace">
        <span class="tap-workspace-avatar"><i class="mdi <?= $navContext['platform']?'mdi-shield-account-outline':'mdi-storefront-outline' ?>" aria-hidden="true"></i></span>
        <div class="tap-workspace-text"><strong><?= $eh($workspaceName) ?></strong><small><?= $eh($workspaceRole) ?></small></div>
        <button type="button" class="tap-nav-close" id="tap-nav-close" aria-label="Close navigation"><i class="mdi mdi-close" aria-hidden="true"></i></button>
      </div>
      <nav class="tap-nav-menu" id="tap-nav-menu" aria-label="Admin modules">
        <?php foreach($navSections as $section): ?>
          <?php if($section['key']==='primary'): ?>
            <div class="tap-nav-heading">Workspace</div>
            <?php foreach($section['items'] as $item) $renderLink($item); ?>
          <?php else: $activeGroup=in_array($navActive,array_column($section['items'],'key'),true);
            $expanded=$activeGroup||($navActive==='overview'&&in_array($section['key'],['marketing','automation'],true)); ?>
            <details class="tap-nav-group<?= $activeGroup?' has-current':'' ?>"<?= $expanded?' open':'' ?>>
              <summary><i class="mdi <?= $eh($section['icon']) ?>" aria-hidden="true"></i><span><?= $eh($section['label']) ?></span><i class="mdi mdi-chevron-down tap-nav-chevron" aria-hidden="true"></i></summary>
              <div class="tap-nav-children"><?php foreach($section['items'] as $item) $renderLink($item); ?></div>
            </details>
          <?php endif; ?>
        <?php endforeach; ?>
      </nav>
      <div class="tap-sidebar-foot"><span class="tap-sidebar-dot"></span> Talk AI Pilot <small>· Business console</small></div>
    </div>
  </aside>
  <main class="main-content" id="tap-main" tabindex="-1">
    <div class="page-content">
      <div class="container-fluid">
        <?php if ($this->session->flashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 mb-3" role="alert">
          <i class="mdi mdi-check-circle-outline fs-18"></i>
          <div class="flex-grow-1"><?= $this->session->flashdata('success') ?></div>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>
        <?php if ($this->session->flashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-3" role="alert">
          <i class="mdi mdi-alert-circle-outline fs-18"></i>
          <div class="flex-grow-1"><?= $this->session->flashdata('error') ?></div>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>
