<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="container-fluid"><section class="card"><div class="card-body"><h2>API Request Validation</h2>
<?php if($valid):?><div class="alert alert-success">Request syntax is valid. This does not verify template approval, consent, credential signatures, delivery or sender readiness.</div>
<?php else:?><div class="alert alert-danger">Syntax validation failed: <?=htmlspecialchars(str_replace('_',' ',$error),ENT_QUOTES,'UTF-8')?></div><?php endif;?>
<p>No customer was created, nothing was queued, no provider was contacted, and no request content is shown here.</p>
<a class="btn btn-primary" href="<?=htmlspecialchars(site_url('admin/api-reports'),ENT_QUOTES,'UTF-8')?>">Back to API Reports</a></div></section></div>
