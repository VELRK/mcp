<?php
$currency = sk_currency_symbol($settings);
$f = $filters ?? [];
$show_vendor_col = !empty($show_vendor_col);
$waCfg = $wa_cloud_cfg ?? [];
$waAppId = trim((string)($waCfg['app_id'] ?? ''));
$waApiVer = trim((string)($waCfg['api_version'] ?? 'v21.0'));
$waHasSecret = !empty($waCfg['app_secret']);
$waCatAcc = $wa_catalog_account ?? null;
$waCatAccountId = (int)($waCatAcc['account_id'] ?? 0);

$page_title = 'Products';
$page_subtitle = 'Manage your catalog, pricing, pack variants, stock levels, and Meta Commerce sync.';
$breadcrumb = [
    ['label' => 'Store', 'url' => site_url('admin/products')],
    'Products',
];
$page_actions = '<a href="' . site_url('shopkart/products/add') . '" class="btn btn-sm btn-primary"><i class="mdi mdi-plus me-1"></i>Add Product</a>';
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb', 'page_actions'));
?>

<!-- Filters -->
<div class="card sk-filter-card">
  <div class="card-body">
    <form class="row g-2 align-items-end" id="productFilterForm" onsubmit="return false;">
      <div class="col-12 col-md-4 col-xl-3">
        <label class="form-label small mb-1">Search</label>
        <input type="text" name="search" id="filterSearch" class="form-control form-control-sm" placeholder="Product name or SKU..."
               value="<?= htmlspecialchars($f['search'] ?? '') ?>">
      </div>
      <div class="col-6 col-md-4 col-xl-2">
        <label class="form-label small mb-1">Category</label>
        <select name="category_id" id="filterCategoryId" class="form-select form-select-sm sk-product-filter">
          <option value="">All categories</option>
          <?php foreach ($categories ?? [] as $c): ?>
            <option value="<?= $c['id'] ?>" <?= ((int)($f['category_id'] ?? 0) === (int)$c['id']) ? 'selected' : '' ?>>
              <?= htmlspecialchars($c['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-4 col-xl-2">
        <label class="form-label small mb-1">Subcategory</label>
        <select name="subcategory_id" id="filterSubcategoryId" class="form-select form-select-sm sk-product-filter">
          <option value="">All subcategories</option>
          <?php foreach ($subcategories ?? [] as $s): ?>
            <option value="<?= $s['id'] ?>" data-category="<?= (int)$s['category_id'] ?>"
              <?= ((int)($f['subcategory_id'] ?? 0) === (int)$s['id']) ? 'selected' : '' ?>>
              <?= htmlspecialchars($s['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-3 col-xl-1">
        <label class="form-label small mb-1">Status</label>
        <select name="status" class="form-select form-select-sm sk-product-filter">
          <option value="">All</option>
          <?php foreach (['active', 'inactive', 'draft'] as $st): ?>
            <option value="<?= $st ?>" <?= ($f['status'] ?? '') === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-3 col-md-2 col-xl-1">
        <label class="form-label small mb-1">Min <?= htmlspecialchars($currency) ?></label>
        <input type="number" name="min_price" class="form-control form-control-sm sk-product-filter-delay" step="0.01" min="0"
               value="<?= htmlspecialchars((string)($f['min_price'] ?? '')) ?>" placeholder="0">
      </div>
      <div class="col-3 col-md-2 col-xl-1">
        <label class="form-label small mb-1">Max <?= htmlspecialchars($currency) ?></label>
        <input type="number" name="max_price" class="form-control form-control-sm sk-product-filter-delay" step="0.01" min="0"
               value="<?= htmlspecialchars((string)($f['max_price'] ?? '')) ?>" placeholder="Any">
      </div>
      <?php if (!empty($vendors)): ?>
      <div class="col-6 col-md-3 col-xl-2">
        <label class="form-label small mb-1">Vendor</label>
        <select name="vendor_id" class="form-select form-select-sm sk-product-filter">
          <option value="">All vendors</option>
          <?php foreach ($vendors as $v): ?>
          <option value="<?= $v['id'] ?>" <?= ($vendor_id ?? '') == $v['id'] ? 'selected' : '' ?>><?= htmlspecialchars($v['business_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php endif; ?>
      <div class="col-12 col-xl-auto d-flex align-items-center gap-2 ms-xl-auto pt-1">
        <div class="form-check mb-0">
          <input class="form-check-input sk-product-filter" type="checkbox" name="low_stock" value="1" id="lowStockCheck"
                 <?= !empty($f['low_stock']) ? 'checked' : '' ?>>
          <label class="form-check-label small text-nowrap" for="lowStockCheck">Low stock</label>
        </div>
        <button type="button" class="btn btn-sm btn-light" id="productFilterReset">Reset</button>
        <span id="productFilterLoading" class="small text-muted d-none"><span class="spinner-border spinner-border-sm"></span></span>
      </div>
    </form>
  </div>
</div>

<!-- Catalog Table & Meta Sync Toolbar -->
<div class="card sk-table-card" id="productListCard">
  <div class="card-header">
    <div class="d-flex align-items-center gap-2">
      <h5 class="card-title mb-0">Product Catalog</h5>
      <span class="badge badge-label-secondary"><?= (int)($total ?? 0) ?> items</span>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
      <button type="button" id="bulkDeleteProductsBtn" class="btn btn-sm btn-label-danger d-none"
              data-url="<?= site_url('shopkart/products/bulk_delete') ?>">
        <i class="mdi mdi-trash-can-outline me-1"></i>Delete selected (<span id="bulkDeleteCount">0</span>)
      </button>
      <div class="input-group input-group-sm" style="width:auto;">
        <input type="text" id="syncCatalogIdInput" class="form-control form-control-sm font-monospace" style="width:155px"
               placeholder="Meta Catalog ID" title="Optional: paste Catalog ID from Commerce Manager if Sync cannot create one"
               autocomplete="off">
        <button type="button" id="connectCatalogButton"
           class="btn btn-sm btn-outline-primary"
           data-exchange-url="<?= site_url('admin/whatsapp_requests/catalog_exchange') ?>"
           data-account-id="<?= $waCatAccountId ?>"
           data-accounts="<?= htmlspecialchars(json_encode($wa_catalog_by_vendor ?? new stdClass()), ENT_QUOTES, 'UTF-8') ?>"
           <?= ($waAppId === '' || !$waHasSecret) ? 'disabled title="WhatsApp Cloud app id/secret missing in settings"' : '' ?>>
          <i class="mdi mdi-facebook me-1"></i>Connect Catalog
        </button>
        <button type="button" id="syncCatalogButton"
           data-url="<?= site_url('shopkart/products/sync_catalog' . (!empty($vendor_id) ? '?vendor_id=' . rawurlencode((string)$vendor_id) : '')) ?>"
           class="btn btn-sm btn-outline-success">
          <i class="mdi mdi-cloud-sync-outline me-1"></i>Sync
        </button>
      </div>
    </div>
  </div>
  <div class="card-body p-0">
    <div id="catalogSyncResult" class="alert d-none mx-3 mt-3 mb-0" role="alert" aria-live="polite"></div>
    <div class="px-3 py-2 border-bottom small text-muted bg-body-tertiary">
      <strong>Connect Catalog</strong> links a Meta Commerce catalog as Business Admin and syncs products. <strong>Sync</strong> updates existing catalog items.
    </div>
    <div class="table-responsive text-nowrap">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th style="width:36px;">
              <input type="checkbox" class="form-check-input" id="productSelectAll" aria-label="Select all products on this page">
            </th>
            <th>ID</th>
            <th>Product</th>
            <?php if ($show_vendor_col): ?><th>Vendor</th><?php endif; ?>
            <th>Category</th>
            <th>SKU</th>
            <th>Price</th>
            <th>Discount</th>
            <th>Stock</th>
            <th>Status</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody id="productListBody">
          <?php $this->load->view('admin/products/_list_rows', compact('products', 'settings', 'show_vendor_col')); ?>
        </tbody>
      </table>
    </div>
  </div>
  <div id="productListPaginationWrap">
    <?php $this->load->view('admin/products/_list_pagination', compact('total', 'page', 'limit')); ?>
  </div>
</div>

<script>
(function() {
  var form = document.getElementById('productFilterForm');
  var tbody = document.getElementById('productListBody');
  var paginationWrap = document.getElementById('productListPaginationWrap');
  var loadingEl = document.getElementById('productFilterLoading');
  var catSel = document.getElementById('filterCategoryId');
  var subSel = document.getElementById('filterSubcategoryId');
  var filterUrl = <?= json_encode(site_url('shopkart/products/filter')) ?>;
  var listUrl = <?= json_encode(site_url('shopkart/products')) ?>;
  var currentPage = <?= (int)($page ?? 1) ?>;
  var currentPerPage = <?= (int)($limit ?? 50) ?>;
  var debounceTimer = null;
  var activeRequest = null;

  function filterSubcategories() {
    if (!catSel || !subSel) return;
    var catId = catSel.value;
    var selected = subSel.value;
    Array.from(subSel.options).forEach(function(opt, idx) {
      if (idx === 0) { opt.hidden = false; return; }
      var match = !catId || opt.dataset.category === catId;
      opt.hidden = !match;
      if (!match && opt.selected) subSel.value = '';
    });
    if (selected && subSel.querySelector('option[value="' + selected + '"]')?.hidden) {
      subSel.value = '';
    }
  }

  function buildParams(page) {
    var fd = new FormData(form);
    var params = new URLSearchParams();
    fd.forEach(function(val, key) {
      if (key === 'low_stock') return;
      if (val !== '') params.set(key, val);
    });
    if (form.querySelector('[name="low_stock"]')?.checked) {
      params.set('low_stock', '1');
    }
    if (currentPerPage && currentPerPage !== 50) {
      params.set('per_page', String(currentPerPage));
    }
    params.set('page', String(page || 1));
    return params;
  }

  function setLoading(on) {
    if (!loadingEl) return;
    loadingEl.classList.toggle('d-none', !on);
    if (tbody) tbody.style.opacity = on ? '0.55' : '1';
  }

  function loadProducts(page) {
    page = page || 1;
    currentPage = page;
    var params = buildParams(page);

    if (activeRequest) activeRequest.abort();
    setLoading(true);

    activeRequest = new AbortController();
    fetch(filterUrl + '?' + params.toString(), {
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      signal: activeRequest.signal
    })
      .then(function(r) { return r.json(); })
      .then(function(res) {
        if (!res || !res.success) return;
        if (tbody) tbody.innerHTML = res.rows_html || '';
        if (paginationWrap) paginationWrap.innerHTML = res.pagination_html || '';
        bindPagination();
        var qs = params.toString();
        history.replaceState(null, '', listUrl + (qs ? ('?' + qs) : ''));
      })
      .catch(function(err) {
        if (err && err.name === 'AbortError') return;
      })
      .finally(function() {
        setLoading(false);
        activeRequest = null;
      });
  }

  function bindPagination() {
    document.querySelectorAll('.sk-product-page-link').forEach(function(link) {
      link.addEventListener('click', function(e) {
        e.preventDefault();
        loadProducts(parseInt(link.dataset.page, 10) || 1);
      });
    });
    if (paginationWrap) {
      paginationWrap.querySelectorAll('.sk-per-page-select').forEach(function(sel) {
        sel.dataset.ajax = '1';
        sel.addEventListener('change', function() {
          currentPerPage = parseInt(sel.value, 10) || 50;
          loadProducts(1);
        });
      });
    }
  }

  function scheduleLoad() {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(function() { loadProducts(1); }, 350);
  }

  form.querySelectorAll('.sk-product-filter').forEach(function(el) {
    el.addEventListener('change', function() {
      if (el === catSel) filterSubcategories();
      loadProducts(1);
    });
  });

  form.querySelectorAll('.sk-product-filter-delay').forEach(function(el) {
    el.addEventListener('input', scheduleLoad);
  });

  var searchInput = document.getElementById('filterSearch');
  if (searchInput) searchInput.addEventListener('input', scheduleLoad);

  document.getElementById('productFilterReset')?.addEventListener('click', function() {
    form.reset();
    filterSubcategories();
    loadProducts(1);
    history.replaceState(null, '', listUrl);
  });

  if (catSel) {
    catSel.addEventListener('change', filterSubcategories);
    filterSubcategories();
  }

  bindPagination();

  var selectAll = document.getElementById('productSelectAll');
  var bulkBtn = document.getElementById('bulkDeleteProductsBtn');
  var bulkCount = document.getElementById('bulkDeleteCount');

  function selectedProductIds() {
    return Array.prototype.map.call(
      document.querySelectorAll('.product-row-check:checked'),
      function(el) { return parseInt(el.value, 10); }
    ).filter(function(id) { return id > 0; });
  }

  function refreshBulkUi() {
    var ids = selectedProductIds();
    if (bulkCount) bulkCount.textContent = String(ids.length);
    if (bulkBtn) bulkBtn.classList.toggle('d-none', ids.length < 1);
    if (selectAll) {
      var checks = document.querySelectorAll('.product-row-check');
      selectAll.checked = checks.length > 0 && ids.length === checks.length;
      selectAll.indeterminate = ids.length > 0 && ids.length < checks.length;
    }
  }

  document.addEventListener('change', function(e) {
    if (!e.target) return;
    if (e.target.id === 'productSelectAll') {
      document.querySelectorAll('.product-row-check').forEach(function(cb) {
        cb.checked = !!e.target.checked;
      });
      refreshBulkUi();
      return;
    }
    if (e.target.classList && e.target.classList.contains('product-row-check')) {
      refreshBulkUi();
    }
  });

  if (bulkBtn) {
    bulkBtn.addEventListener('click', function() {
      var ids = selectedProductIds();
      if (!ids.length) return;
      if (!confirm('Permanently delete ' + ids.length + ' selected product' + (ids.length === 1 ? '' : 's') + '? This cannot be undone.')) {
        return;
      }
      var original = bulkBtn.innerHTML;
      bulkBtn.disabled = true;
      bulkBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Deleting...';
      var body = new URLSearchParams();
      ids.forEach(function(id) { body.append('ids[]', String(id)); });
      fetch(bulkBtn.dataset.url, {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'
        },
        body: body.toString()
      })
        .then(function(r) { return r.json().then(function(j) { return { ok: r.ok, j: j }; }); })
        .then(function(res) {
          if (!res.j || !res.j.success) {
            throw new Error((res.j && res.j.message) || 'Bulk delete failed.');
          }
          ids.forEach(function(id) {
            var row = document.getElementById('row-' + id);
            if (row) row.remove();
          });
          refreshBulkUi();
          if (!document.querySelector('#productListBody tr')) {
            loadProducts(currentPage);
          }
          if (typeof skToast === 'function') skToast('Selected products deleted.');
        })
        .catch(function(err) {
          if (typeof skToast === 'function') skToast(err.message || 'Bulk delete failed.', 'error');
          else alert(err.message || 'Bulk delete failed.');
        })
        .finally(function() {
          bulkBtn.disabled = false;
          bulkBtn.innerHTML = original;
        });
    });
  }

  if (tbody) {
    var mo = new MutationObserver(function() { refreshBulkUi(); });
    mo.observe(tbody, { childList: true });
  }
  refreshBulkUi();

  var syncButton = document.getElementById('syncCatalogButton');
  var syncResult = document.getElementById('catalogSyncResult');
  if (syncButton && syncResult) {
    syncButton.addEventListener('click', function() {
      if (syncButton.disabled) return;
      var originalHtml = syncButton.innerHTML;
      syncButton.disabled = true;
      syncButton.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>Syncing...';
      syncResult.className = 'alert alert-info mx-3 mt-3 mb-0';
      syncResult.textContent = 'Syncing products to the Meta catalog...';
      var url = syncButton.dataset.url.split('?')[0];
      var vendorSel = document.querySelector('#productFilterForm [name="vendor_id"]');
      if (vendorSel) {
        if (!vendorSel.value) {
          syncResult.className = 'alert alert-danger mx-3 mt-3 mb-0';
          syncResult.textContent = 'Select a vendor before syncing the catalog.';
          syncButton.disabled = false;
          syncButton.innerHTML = originalHtml;
          return;
        }
        url += '?vendor_id=' + encodeURIComponent(vendorSel.value);
      } else {
        url = syncButton.dataset.url;
      }
      var catInput = document.getElementById('syncCatalogIdInput');
      if (catInput && String(catInput.value || '').trim() !== '') {
        url += (url.indexOf('?') >= 0 ? '&' : '?') + 'catalog_id=' + encodeURIComponent(String(catInput.value).trim());
      }
      fetch(url, {
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
      })
        .then(function(response) {
          return response.json().catch(function() {
            throw new Error('The server returned an unreadable response. Check the application logs and try again.');
          }).then(function(payload) {
            if (!response.ok || !payload.success) {
              throw new Error(payload.message || 'Meta catalog sync failed.');
            }
            return payload;
          });
        })
        .then(function(payload) {
          syncResult.className = 'alert alert-success mx-3 mt-3 mb-0';
          syncResult.textContent = payload.message;
        })
        .catch(function(error) {
          syncResult.className = 'alert alert-danger mx-3 mt-3 mb-0';
          syncResult.textContent = error.message || 'Meta catalog sync failed.';
        })
        .finally(function() {
          syncButton.disabled = false;
          syncButton.innerHTML = originalHtml;
        });
    });
  }

  var connectButton = document.getElementById('connectCatalogButton');
  function resolveCatalogAccountId() {
    if (!connectButton) return 0;
    var vendorSel = document.querySelector('#productFilterForm [name="vendor_id"]');
    var map = {};
    try { map = JSON.parse(connectButton.getAttribute('data-accounts') || '{}') || {}; } catch (e) { map = {}; }
    if (vendorSel && vendorSel.value && map[vendorSel.value]) {
      return parseInt(map[vendorSel.value].account_id || 0, 10) || 0;
    }
    return parseInt(connectButton.getAttribute('data-account-id') || '0', 10) || 0;
  }
  if (connectButton && syncResult) {
    connectButton.addEventListener('click', function() {
      if (connectButton.disabled) return;
      var accountId = resolveCatalogAccountId();
      var vendorSel = document.querySelector('#productFilterForm [name="vendor_id"]');
      if (vendorSel && !vendorSel.value) {
        syncResult.className = 'alert alert-danger mx-3 mt-3 mb-0';
        syncResult.textContent = 'Select a vendor before connecting the catalog.';
        return;
      }
      if (!accountId) {
        syncResult.className = 'alert alert-danger mx-3 mt-3 mb-0';
        syncResult.textContent = 'No active WhatsApp number found for this shop. Connect WhatsApp first, then Connect Catalog.';
        return;
      }
      if (!window.FB) {
        syncResult.className = 'alert alert-warning mx-3 mt-3 mb-0';
        syncResult.textContent = 'Facebook SDK still loading… try again in a moment.';
        return;
      }
      syncResult.className = 'alert alert-info mx-3 mt-3 mb-0';
      syncResult.textContent = 'Opening Facebook… sign in as a Business Admin with catalog access.';
      FB.login(function(response) {
        var auth = response && response.authResponse ? response.authResponse : {};
        if (!auth.accessToken && !auth.code) {
          syncResult.className = 'alert alert-danger mx-3 mt-3 mb-0';
          syncResult.textContent = 'Catalog connect was cancelled or Facebook did not return a token.';
          return;
        }
        syncResult.className = 'alert alert-info mx-3 mt-3 mb-0';
        syncResult.textContent = 'Creating/linking catalog and syncing products…';
        connectButton.disabled = true;
        var body = new URLSearchParams();
        body.set('account_id', String(accountId));
        if (auth.accessToken) body.set('access_token', auth.accessToken);
        if (auth.code) body.set('code', auth.code);
        var csrfNameMeta = document.querySelector('meta[name="csrf-token-name"]');
        var csrfHashMeta = document.querySelector('meta[name="csrf-token"]');
        if (csrfNameMeta && csrfHashMeta) {
          body.set(csrfNameMeta.getAttribute('content') || 'csrf_token', csrfHashMeta.getAttribute('content') || '');
        }
        fetch(connectButton.getAttribute('data-exchange-url'), {
          method: 'POST',
          headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
          body: body,
          credentials: 'same-origin'
        }).then(function(r) { return r.json(); }).then(function(res) {
          if (res && res.csrf_hash && csrfHashMeta) {
            csrfHashMeta.setAttribute('content', res.csrf_hash);
          }
          if (res && res.ok) {
            syncResult.className = 'alert alert-success mx-3 mt-3 mb-0';
            syncResult.textContent = res.message || 'Catalog connected and products synced.';
            if (res.catalog_id) {
              var catInput = document.getElementById('syncCatalogIdInput');
              if (catInput) catInput.value = res.catalog_id;
            }
            return;
          }
          syncResult.className = 'alert alert-danger mx-3 mt-3 mb-0';
          syncResult.textContent = (res && (res.message || res.error)) ? (res.message || res.error) : 'Catalog connect failed.';
        }).catch(function() {
          syncResult.className = 'alert alert-danger mx-3 mt-3 mb-0';
          syncResult.textContent = 'Network error during catalog connect.';
        }).finally(function() {
          connectButton.disabled = false;
        });
      }, {
        scope: 'catalog_management,business_management',
        auth_type: 'rerequest'
      });
    });
  }
})();
</script>
<?php if (!empty($waAppId)): ?>
<script>
window.fbAsyncInit = function () {
  if (!window.FB) return;
  FB.init({
    appId: <?= json_encode($waAppId) ?>,
    cookie: true,
    xfbml: false,
    version: <?= json_encode($waApiVer !== '' ? $waApiVer : 'v21.0') ?>
  });
};
</script>
<script async defer crossorigin="anonymous" src="https://connect.facebook.net/en_US/sdk.js"></script>
<?php endif; ?>
