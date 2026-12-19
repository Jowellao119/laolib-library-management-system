// Lao Library: small UI helpers (no build step needed).
(function () {
    // Mobile sidebar toggle
    document.querySelectorAll('[data-nav-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () { document.body.classList.toggle('nav-open'); });
    });
    document.addEventListener('click', function (e) {
        if (document.body.classList.contains('nav-open') && !e.target.closest('.sidebar') && !e.target.closest('[data-nav-toggle]')) {
            document.body.classList.remove('nav-open');
        }
    });

    // Dismiss flash messages
    document.querySelectorAll('[data-dismiss]').forEach(function (b) {
        b.addEventListener('click', function () { b.closest('.flash').remove(); });
    });

    // Confirmation dialog for destructive / important forms:  <form data-confirm="Message" data-confirm-button="Delete">
    var dialog = document.getElementById('confirm-dialog');
    if (dialog && typeof dialog.showModal === 'function') {
        var pending = null;
        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!form.dataset || !form.dataset.confirm || form.dataset.confirmed) { return; }
            e.preventDefault();
            pending = form;
            dialog.querySelector('[data-confirm-title]').textContent = form.dataset.confirmTitle || 'Are you sure?';
            dialog.querySelector('[data-confirm-text]').textContent = form.dataset.confirm;
            var ok = dialog.querySelector('[data-confirm-ok]');
            ok.textContent = form.dataset.confirmButton || 'Confirm';
            ok.className = 'btn ' + (form.dataset.confirmTone === 'danger' ? 'solid-danger' : '');
            dialog.showModal();
        });
        dialog.querySelector('[data-confirm-ok]').addEventListener('click', function () {
            if (pending) { pending.dataset.confirmed = '1'; dialog.close(); pending.submit(); }
        });
        dialog.querySelector('[data-confirm-cancel]').addEventListener('click', function () { pending = null; dialog.close(); });
    }

    // Open a <dialog> by id:  <button data-open-dialog="id">
    document.querySelectorAll('[data-open-dialog]').forEach(function (b) {
        b.addEventListener('click', function () {
            var d = document.getElementById(b.dataset.openDialog);
            if (d) { d.showModal(); }
        });
    });
    document.querySelectorAll('[data-close-dialog]').forEach(function (b) {
        b.addEventListener('click', function () { b.closest('dialog').close(); });
    });

    // Live cover preview for <input type="file" data-cover-input>
    var input = document.querySelector('[data-cover-input]');
    var preview = document.querySelector('[data-cover-preview]');
    if (input && preview) {
        input.addEventListener('change', function () {
            var file = input.files && input.files[0];
            if (!file) { return; }
            var reader = new FileReader();
            reader.onload = function (ev) { preview.innerHTML = '<img alt="Cover preview" src="' + ev.target.result + '">'; };
            reader.readAsDataURL(file);
        });
    }
})();
