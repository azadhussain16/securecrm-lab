import $ from 'jquery';
import * as bootstrap from 'bootstrap';
import Chart from 'chart.js/auto';

window.$ = window.jQuery = $;
window.bootstrap = bootstrap;
window.Chart = Chart;

// ---------------------------------------------------------------------------
// AJAX defaults: CSRF token + JSON
// ---------------------------------------------------------------------------
$.ajaxSetup({
    headers: {
        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
        'X-Requested-With': 'XMLHttpRequest',
        Accept: 'application/json',
    },
});

// ---------------------------------------------------------------------------
// Toast notifications
// ---------------------------------------------------------------------------
const Toast = {
    show(message, type = 'success') {
        const icons = { success: 'check-circle', danger: 'x-circle', warning: 'exclamation-triangle', info: 'info-circle' };
        const $toast = $(`
            <div class="toast align-items-center text-bg-${type} border-0" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body"><i class="bi bi-${icons[type] || 'info-circle'} me-2"></i><span></span></div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>`);
        $toast.find('.toast-body span').text(message);
        $('#toast-container').append($toast);
        const t = new bootstrap.Toast($toast[0], { delay: 4000 });
        $toast.on('hidden.bs.toast', () => $toast.remove());
        t.show();
    },
    success(m) { this.show(m, 'success'); },
    error(m) { this.show(m, 'danger'); },
};
window.Toast = Toast;

function errorMessage(xhr) {
    if (xhr.responseJSON) {
        if (xhr.responseJSON.errors) {
            return Object.values(xhr.responseJSON.errors).flat()[0];
        }
        if (xhr.responseJSON.message) {
            return xhr.responseJSON.message;
        }
    }
    if (xhr.status === 403) return 'You are not authorised to perform this action.';
    if (xhr.status === 404) return 'The requested record was not found.';
    if (xhr.status === 419) return 'Your session has expired. Please reload the page.';
    return 'An unexpected error occurred. Please try again.';
}
window.errorMessage = errorMessage;

// ---------------------------------------------------------------------------
// AJAX forms: <form data-ajax> submits via jQuery, shows validation inline.
//   data-reload="true"         reload the page on success
//   data-redirect="url"        redirect on success (or server "redirect" key)
//   data-refresh="#selector"   refresh an AJAX table on success
// ---------------------------------------------------------------------------
$(document).on('submit', 'form[data-ajax]', function (e) {
    e.preventDefault();
    const $form = $(this);
    const $btn = $form.find('[type="submit"]').prop('disabled', true);
    $form.find('.is-invalid').removeClass('is-invalid');
    $form.find('.invalid-feedback.ajax').remove();

    const hasFile = $form.find('input[type="file"]').length > 0;
    const options = {
        url: $form.attr('action'),
        method: $form.attr('method') || 'POST',
        data: hasFile ? new FormData(this) : $form.serialize(),
    };
    if (hasFile) {
        options.processData = false;
        options.contentType = false;
    }

    $.ajax(options)
        .done((res) => {
            Toast.success(res.message || 'Saved successfully.');
            const modal = $form.closest('.modal');
            if (modal.length) bootstrap.Modal.getOrCreateInstance(modal[0]).hide();
            if (res.redirect || $form.data('redirect')) {
                window.location = res.redirect || $form.data('redirect');
            } else if ($form.data('reload')) {
                setTimeout(() => window.location.reload(), 400);
            } else if ($form.data('refresh')) {
                refreshTable($($form.data('refresh')));
                if (!$form.data('keep')) $form[0].reset();
            }
        })
        .fail((xhr) => {
            if (xhr.status === 422 && xhr.responseJSON?.errors) {
                $.each(xhr.responseJSON.errors, (field, messages) => {
                    const name = field.includes('.') ? field.replace(/\.(\w+)/g, '[$1]') : field;
                    const $input = $form.find(`[name="${name}"], [name="${name}[]"]`).first();
                    $input.addClass('is-invalid');
                    $('<div class="invalid-feedback ajax"></div>').text(messages[0]).insertAfter($input);
                });
            }
            Toast.error(errorMessage(xhr));
        })
        .always(() => $btn.prop('disabled', false));
});

// Delete / action buttons: <button data-action-url="..." data-method="DELETE" data-confirm="...">
$(document).on('click', '[data-action-url]', function (e) {
    e.preventDefault();
    const $el = $(this);
    if ($el.data('confirm') && !window.confirm($el.data('confirm'))) return;
    $.ajax({ url: $el.data('action-url'), method: $el.data('method') || 'POST', data: $el.data('payload') || {} })
        .done((res) => {
            Toast.success(res.message || 'Done.');
            if (res.redirect || $el.data('redirect')) {
                window.location = res.redirect || $el.data('redirect');
            } else if ($el.data('refresh')) {
                refreshTable($($el.data('refresh')));
            } else {
                setTimeout(() => window.location.reload(), 400);
            }
        })
        .fail((xhr) => Toast.error(errorMessage(xhr)));
});

// ---------------------------------------------------------------------------
// AJAX data tables: container[data-table-url] holds a server-rendered partial.
// Filter forms (data-table-filter="#id") and pagination links refresh it.
// ---------------------------------------------------------------------------
function refreshTable($container, url) {
    if (!$container.length) return;
    const filter = $(`[data-table-filter="#${$container.attr('id')}"]`);
    const target = url || $container.data('current-url') || $container.data('table-url');
    const query = url ? '' : (filter.length ? filter.serialize() : '');
    $container.addClass('loading-overlay');
    $.ajax({ url: target, data: query, headers: { Accept: 'text/html' } })
        .done((html) => {
            $container.html(html);
            $container.data('current-url', url || null);
        })
        .fail((xhr) => Toast.error(errorMessage(xhr)))
        .always(() => $container.removeClass('loading-overlay'));
}
window.refreshTable = refreshTable;

let filterTimer;
$(document).on('input change', '[data-table-filter] :input', function () {
    const $form = $(this).closest('form');
    clearTimeout(filterTimer);
    filterTimer = setTimeout(() => refreshTable($($form.data('table-filter'))), this.type === 'search' || this.type === 'text' ? 350 : 0);
});
$(document).on('submit', '[data-table-filter]', function (e) {
    e.preventDefault();
    refreshTable($($(this).data('table-filter')));
});
$(document).on('click', '[data-table-url] .pagination a, [data-table-url] [data-sort-link]', function (e) {
    e.preventDefault();
    refreshTable($(this).closest('[data-table-url]'), $(this).attr('href'));
});

// ---------------------------------------------------------------------------
// Edit modals: <button data-edit-modal="#modal" data-record='{"field":"value"}' data-action="url">
// ---------------------------------------------------------------------------
$(document).on('click', '[data-edit-modal]', function () {
    const $modal = $($(this).data('edit-modal'));
    const record = $(this).data('record') || {};
    const $form = $modal.find('form');
    $form[0].reset();
    $form.find('.is-invalid').removeClass('is-invalid');
    $form.attr('action', $(this).data('action'));
    $form.find('input[name="_method"]').val($(this).data('method') || 'PUT');
    $modal.find('.modal-title').text($(this).data('title') || 'Edit');
    $.each(record, (key, value) => {
        const $input = $form.find(`[name="${key}"]`);
        if ($input.is(':checkbox')) $input.prop('checked', !!value);
        else $input.val(value ?? '');
    });
    bootstrap.Modal.getOrCreateInstance($modal[0]).show();
});

// ---------------------------------------------------------------------------
// Notifications dropdown
// ---------------------------------------------------------------------------
$(document).on('click', '[data-mark-notifications]', function (e) {
    e.preventDefault();
    $.post($(this).data('mark-notifications')).done(() => {
        $('.notification-item').removeClass('unread');
        $('#notification-count').remove();
    });
});

// Sidebar toggle (mobile)
$(document).on('click', '[data-toggle-sidebar]', () => $('body').toggleClass('sidebar-open'));

// Demo credentials: click to fill login form
$(document).on('click', '[data-fill-login]', function () {
    $('#email').val($(this).data('fill-login'));
    $('#password').val($(this).data('password'));
});

// Charts: <canvas data-chart='{"type": "...", "data": {...}, "options": {...}}'>
function initCharts(root = document) {
    root.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
        if (canvas.dataset.chartReady) return;
        const config = JSON.parse(canvas.dataset.chart);
        config.options = Object.assign({ responsive: true, maintainAspectRatio: true }, config.options || {});
        new Chart(canvas, config);
        canvas.dataset.chartReady = '1';
    });
}
window.initCharts = initCharts;

$(() => {
    initCharts();
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => new bootstrap.Tooltip(el));
    const flash = $('#flash-data');
    if (flash.length) {
        if (flash.data('success')) Toast.success(flash.data('success'));
        if (flash.data('error')) Toast.error(flash.data('error'));
    }
});
