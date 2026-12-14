/**
 * Clear Scanner - Global JS Helpers
 */

function confirmAction(formOrUrl, title, text) {
    Swal.fire({
        title: title || 'Are you sure?',
        text: text || 'This action cannot be undone.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, proceed'
    }).then((result) => {
        if (result.isConfirmed) {
            if (typeof formOrUrl === 'string') {
                window.location.href = formOrUrl;
            } else if (formOrUrl && typeof formOrUrl.submit === 'function') {
                formOrUrl.submit();
            }
        }
    });
    return false;
}
