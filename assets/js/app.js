document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.getElementById('appSidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const toggle = document.getElementById('sidebarToggle');

    function closeSidebar() {
        if (sidebar) sidebar.classList.remove('open');
        if (overlay) overlay.classList.remove('show');
    }

    if (toggle) {
        toggle.addEventListener('click', function () {
            sidebar.classList.toggle('open');
            overlay.classList.toggle('show');
        });
    }
    if (overlay) overlay.addEventListener('click', closeSidebar);

    // Auto-dismiss flash messages
    document.querySelectorAll('.alert[data-auto-dismiss]').forEach(function (el) {
        setTimeout(function () {
            el.classList.add('fade');
            setTimeout(function () { el.remove(); }, 300);
        }, 6000);
    });

    // Confirmation for destructive actions
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });

    // Live gross amount preview on collection forms
    const qty = document.getElementById('quantity_kg');
    const rate = document.getElementById('rate_per_kg');
    const gross = document.getElementById('gross_preview');
    function updateGross() {
        if (!qty || !rate || !gross) return;
        const q = parseFloat(qty.value || '0');
        const r = parseFloat(rate.value || '0');
        const total = (isFinite(q) ? q : 0) * (isFinite(r) ? r : 0);
        gross.value = total.toFixed(2);
    }
    if (qty && rate && gross) {
        qty.addEventListener('input', updateGross);
        rate.addEventListener('input', updateGross);
        updateGross();
    }

    // Auto-select the farmer's collection centre
    const farmerSelect = document.getElementById('farmer_id');
    const centerSelect = document.getElementById('collection_center_id');
    if (farmerSelect && centerSelect) {
        farmerSelect.addEventListener('change', function () {
            const option = farmerSelect.options[farmerSelect.selectedIndex];
            const centerId = option ? option.getAttribute('data-center') : '';
            if (centerId && !centerSelect.value) {
                centerSelect.value = centerId;
            }
        });
    }

    // Print buttons
    document.querySelectorAll('[data-print]').forEach(function (btn) {
        btn.addEventListener('click', function () { window.print(); });
    });

    // Disable submit buttons once submitted to prevent duplicates
    document.querySelectorAll('form[data-once]').forEach(function (form) {
        form.addEventListener('submit', function () {
            if (form.checkValidity && !form.checkValidity()) return;
            const btn = form.querySelector('button[type="submit"]');
            if (btn) {
                setTimeout(function () {
                    btn.disabled = true;
                    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Please wait…';
                }, 10);
            }
        });
    });
});
