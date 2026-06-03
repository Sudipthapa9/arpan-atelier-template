document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('[data-confirm]').forEach(function(form) {
        form.addEventListener('submit', function(event) {
            var message = form.getAttribute('data-confirm') || 'Are you sure?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('form').forEach(function(form) {
        form.addEventListener('submit', function(event) {
            var submitter = event.submitter || form.querySelector('button[type="submit"], input[type="submit"]');

            if (event.defaultPrevented || form.dataset.busy === 'true') {
                return;
            }

            form.dataset.busy = 'true';
            form.setAttribute('aria-busy', 'true');
            form.classList.add('aa-is-busy');

            form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function(button) {
                button.disabled = true;
            });

            if (submitter && submitter.tagName === 'BUTTON') {
                submitter.dataset.originalText = submitter.textContent;
                submitter.innerHTML = '<span class="aa-loading-text">Working</span>';
            }
        });
    });
});
