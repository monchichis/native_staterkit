/**
 * Global JavaScript Functions
 * Native Starterkit (Dynamic CSRF + Safe POST Helpers)
 */

// Attach CSRF token automatically to all jQuery AJAX requests
function setupCsrfAjax() {
    if (typeof window.jQuery !== 'undefined') {
        window.jQuery.ajaxSetup({
            beforeSend: function (xhr, settings) {
                var method = (settings.type || settings.method || 'GET').toUpperCase();
                if (method !== 'GET' && method !== 'HEAD' && window.CSRF_ENABLED && window.CSRF_TOKEN) {
                    xhr.setRequestHeader('X-CSRF-Token', window.CSRF_TOKEN);
                }
            }
        });
    }
}

if (typeof window.jQuery !== 'undefined') {
    setupCsrfAjax();
} else {
    document.addEventListener('DOMContentLoaded', setupCsrfAjax);
}

// Global DataTables defaults: clean Bootstrap 4 layout with pagination on the LEFT
function configureDataTablesDefaults() {
    if (typeof window.jQuery !== 'undefined' && window.jQuery.fn && window.jQuery.fn.dataTable) {
        window.jQuery.extend(true, window.jQuery.fn.dataTable.defaults, {
            pagingType: 'simple_numbers',
            dom: "<'row align-items-center mb-2'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6 text-md-right'f>>" +
                 "<'row'<'col-sm-12'tr>>" +
                 "<'row align-items-center mt-3'<'col-sm-12 col-md-7'p><'col-sm-12 col-md-5 text-md-right'i>>",
            language: {
                search: 'Search:',
                lengthMenu: 'Show _MENU_ entries',
                info: 'Showing _START_ to _END_ of _TOTAL_ entries',
                infoEmpty: 'Showing 0 to 0 of 0 entries',
                infoFiltered: '(filtered from _MAX_ total entries)',
                emptyTable: 'No data available in table',
                zeroRecords: 'No matching records found',
                paginate: {
                    first: 'First',
                    last: 'Last',
                    next: 'Next',
                    previous: 'Previous'
                }
            }
        });
    }
}

if (typeof window.jQuery !== 'undefined' && window.jQuery.fn && window.jQuery.fn.dataTable) {
    configureDataTablesDefaults();
} else {
    document.addEventListener('DOMContentLoaded', configureDataTablesDefaults);
}

// Submit a POST action via a temporary form (automatically includes CSRF token)
function postAction(url, params) {
    var form = document.createElement('form');
    form.method = 'POST';
    form.action = url;
    form.style.display = 'none';

    if (window.CSRF_ENABLED && window.CSRF_TOKEN) {
        var csrfInput = document.createElement('input');
        csrfInput.type = 'hidden';
        csrfInput.name = 'csrf_token';
        csrfInput.value = window.CSRF_TOKEN;
        form.appendChild(csrfInput);
    }

    if (params && typeof params === 'object') {
        Object.keys(params).forEach(function (key) {
            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = key;
            input.value = params[key];
            form.appendChild(input);
        });
    }

    document.body.appendChild(form);
    form.submit();
}

// Logout Confirmation with SweetAlert2 (POST + CSRF)
function confirmLogout() {
    if (typeof Swal === 'undefined') {
        if (confirm('Are you sure you want to logout?')) {
            postAction('core/logout.php');
        }
        return;
    }

    Swal.fire({
        title: 'Logout',
        text: 'Are you sure you want to logout?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, logout',
        cancelButtonText: 'Cancel'
    }).then(function (result) {
        if (result.isConfirmed) {
            postAction('core/logout.php');
        }
    });
}

// Generic Delete Confirmation via AJAX POST
function confirmDeleteGeneric(url, id, idParamName, message) {
    idParamName = idParamName || 'id';
    message = message || "You won't be able to revert this!";

    Swal.fire({
        title: 'Are you sure?',
        text: message,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!'
    }).then(function (result) {
        if (result.isConfirmed) {
            var data = {};
            data[idParamName] = id;
            if (window.CSRF_ENABLED && window.CSRF_TOKEN) {
                data['csrf_token'] = window.CSRF_TOKEN;
            }

            $.ajax({
                url: url,
                type: 'POST',
                data: data,
                success: function () {
                    location.reload();
                },
                error: function (xhr) {
                    var msg = 'Failed to delete.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    Swal.fire('Error!', msg, 'error');
                }
            });
        }
    });
}
