document.addEventListener('DOMContentLoaded', function() {
    const input = document.getElementById('productImageInput');
    const preview = document.getElementById('productImagePreview');
    const placeholder = document.getElementById('productImagePlaceholder');

    if (!input || !preview) {
        return;
    }

    input.addEventListener('change', function() {
        const file = input.files && input.files[0];
        if (!file) {
            return;
        }

        const reader = new FileReader();
        reader.onload = function(event) {
            preview.src = event.target.result;
            preview.hidden = false;
            if (placeholder) {
                placeholder.hidden = true;
            }
        };
        reader.readAsDataURL(file);
    });
});
