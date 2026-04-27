document.addEventListener('click', e => {
    if (e.target.classList.contains('btn-delete')) {
        if (!confirm('Obrisati vijest?')) return;
        // AJAX delete
    }
});
