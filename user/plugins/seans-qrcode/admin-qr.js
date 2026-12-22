// Intercept the primary click before Sean's button opens its default popup.
document.getElementById('main_table')?.addEventListener('click', (event) => {
    const button = event.target.closest('a.button_qrcode');
    if (!button) {
        return;
    }

    event.stopPropagation();
    if (button.classList.contains('disabled')) {
        event.preventDefault();
        return;
    }
    if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
        return;
    }

    event.preventDefault();
    window.open(button.href, '', 'popup,width=800,height=800')?.focus();
}, true);
