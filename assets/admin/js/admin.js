/* Talk AI Pilot Admin - Global JS */

// Lightweight non-blocking toast feedback
function skToast(message, type) {
  if (!message) return;
  type = type || 'success';
  var stack = document.getElementById('skToastStack');
  if (!stack) {
    stack = document.createElement('div');
    stack.id = 'skToastStack';
    stack.className = 'sk-toast-stack';
    document.body.appendChild(stack);
  }
  var icon = type === 'error'
    ? 'mdi-alert-circle-outline text-danger'
    : (type === 'info' ? 'mdi-information-outline text-info' : 'mdi-check-circle-outline text-success');
  var item = document.createElement('div');
  item.className = 'sk-toast-item is-' + type;
  item.innerHTML = '<i class="mdi ' + icon + ' fs-18 lh-1"></i>'
    + '<div class="flex-grow-1">' + String(message).replace(/</g, '&lt;') + '</div>';
  stack.appendChild(item);
  setTimeout(function() {
    item.style.opacity = '0';
    item.style.transition = 'opacity 0.2s ease';
    setTimeout(function() { item.remove(); }, 220);
  }, 3200);
}

// Remove stuck Bootstrap modal backdrops after close (double-open modals leave a gray overlay).
function skCleanupModals() {
  document.querySelectorAll('.modal-backdrop').forEach(function(el) { el.remove(); });
  if (!document.querySelector('.modal.show')) {
    document.body.classList.remove('modal-open');
    document.body.style.removeProperty('overflow');
    document.body.style.removeProperty('padding-right');
  }
}

document.addEventListener('hidden.bs.modal', function() {
  setTimeout(skCleanupModals, 50);
});

function skShowModal(id) {
  var el = document.getElementById(id);
  if (!el || typeof bootstrap === 'undefined') return;
  bootstrap.Modal.getOrCreateInstance(el).show();
}

function skHideModal(id) {
  var el = document.getElementById(id);
  if (!el || typeof bootstrap === 'undefined') return;
  var inst = bootstrap.Modal.getInstance(el);
  if (inst) inst.hide();
  setTimeout(skCleanupModals, 150);
}

// Reusable SaaS confirmation modal helper
function skConfirmDialog(opts, onConfirm) {
  var modalEl = document.getElementById('skConfirmModal');
  if (!modalEl || typeof bootstrap === 'undefined') {
    if (confirm(opts.message || 'Continue?')) onConfirm();
    return;
  }
  document.getElementById('skConfirmTitle').textContent = opts.title || 'Confirm Action';
  document.getElementById('skConfirmMessage').textContent = opts.message || 'Are you sure?';
  var btn = document.getElementById('skConfirmProceed');
  btn.textContent = opts.confirmText || 'Confirm';
  btn.className = 'btn btn-sm ' + (opts.btnClass || 'btn-danger');
  var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
  btn.onclick = function () {
    modal.hide();
    onConfirm();
  };
  modal.show();
}

// Confirm delete — name can be a display name OR a row element ID prefixed with '#'/'row-'
function skConfirmDelete(url, nameOrRowId) {
  var label = (nameOrRowId && String(nameOrRowId).startsWith('row-')) ? 'this item' : (nameOrRowId || 'this item');
  var isCustomerRow = nameOrRowId && String(nameOrRowId).startsWith('row-') && (url || '').indexOf('customers/delete') !== -1;
  var confirmMsg = isCustomerRow
    ? 'Permanently delete this customer?\n\n• Account, addresses, cart, wallet and reviews will be removed.\n• Order history is KEPT (customer link removed).\n\nThis cannot be undone.'
    : ('Delete "' + label + '"? This cannot be undone.');
  skConfirmDialog({ title: 'Delete Confirmation', message: confirmMsg, confirmText: 'Delete', btnClass: 'btn-danger' }, function () {
    $.ajax({
      url: url,
      method: 'POST',
      dataType: 'json',
      success: function(res) {
        if (res && res.success) {
          if (nameOrRowId && String(nameOrRowId).startsWith('row-')) {
            $('#' + nameOrRowId).fadeOut(300, function() { $(this).remove(); });
          } else {
            location.reload();
          }
          if (res.message) {
            skToast(res.message, 'success');
          }
        } else {
          skToast((res && res.message) ? res.message : 'Delete failed.', 'error');
        }
      },
      error: function(xhr) {
        var msg = 'Delete failed.';
        try {
          var body = xhr.responseJSON || JSON.parse(xhr.responseText || '{}');
          if (body && body.message) msg = body.message;
        } catch (e) {}
        if (xhr.status === 404) msg = 'Item not found or delete URL is invalid.';
        if (xhr.status === 403) msg = 'You do not have permission to delete this item.';
        skToast(msg, 'error');
      }
    });
  });
}

// Auto-initialize tooltips on icon buttons
document.addEventListener('DOMContentLoaded', function () {
  if (typeof bootstrap === 'undefined' || !bootstrap.Tooltip) return;
  document.querySelectorAll('[data-bs-toggle="tooltip"], .btn-icon[title], .sk-icon-btn[title]').forEach(function (el) {
    if (!bootstrap.Tooltip.getInstance(el)) {
      new bootstrap.Tooltip(el, { trigger: 'hover' });
    }
  });
});

// Toggle status
function skToggleStatus(url, btn) {
  $.post(url, {}, function(res) {
    if (res.success) location.reload();
  }, 'json');
}

// Ajax modal form submit
$(document).on('submit', '.sk-ajax-form', function(e) {
  e.preventDefault();
  var form = $(this);
  var formData = new FormData(this);
  $.ajax({
    url: form.attr('action'),
    method: 'POST',
    data: formData,
    processData: false,
    contentType: false,
    success: function(res) {
      if (res.success) {
        $('.modal').modal('hide');
        location.reload();
      } else {
        skToast(res.message || 'An error occurred.', 'error');
      }
    }
  });
});

// Image preview
$(document).on('change', '.sk-img-preview-input', function() {
  var reader = new FileReader();
  var target = $(this).data('target');
  reader.onload = function(e) { $(target).attr('src', e.target.result).show(); };
  if (this.files[0]) reader.readAsDataURL(this.files[0]);
});

// Auto-generate slug from name
$(document).on('input', '#product_name', function() {
  var slug = $(this).val().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
  $('#product_slug').val(slug);
});

// Keyboard shortcut '/' focuses global topbar search when not typing in an input
document.addEventListener('keydown', function(e) {
  if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) return;
  var tag = (document.activeElement && document.activeElement.tagName || '').toLowerCase();
  if (tag === 'input' || tag === 'textarea' || tag === 'select' || (document.activeElement && document.activeElement.isContentEditable)) return;
  var search = document.getElementById('skGlobalSearch');
  if (search) {
    e.preventDefault();
    search.focus();
  }
});
