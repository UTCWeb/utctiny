jQuery(function ($) {
    const checkbox = document.getElementById('utc-qr-logo');
    if (!checkbox) {
        return;
    }

    const table = $('#main_table tbody');
    const preview = document.getElementById('sean_qr_img');

    function updateQrUrl(element, attribute) {
        const value = element.getAttribute(attribute);
        if (!value) {
            return;
        }

        const url = new URL(value, document.baseURI);
        if (checkbox.checked && url.searchParams.has('logo')) {
            url.searchParams.delete('logo');
        } else if (!checkbox.checked && url.searchParams.get('logo') !== '0') {
            url.searchParams.set('logo', '0');
        } else {
            return;
        }
        element.setAttribute(attribute, url.href);
    }

    function updateLinks() {
        table.find('a.button_qrcode').each(function () {
            updateQrUrl(this, 'href');
        });
    }

    function updatePreview() {
        if (preview) {
            updateQrUrl(preview, 'src');
        }
    }

    checkbox.addEventListener('change', function () {
        updateLinks();
        updatePreview();
    });
    table.on('update', updateLinks);
    if (preview) {
        // Sean's plugin updates the preview when sharing or creating a short link.
        new MutationObserver(updatePreview).observe(preview, {attributeFilter: ['src']});
    }

    updateLinks();
    updatePreview();
});
