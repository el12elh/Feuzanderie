document.addEventListener('DOMContentLoaded', function () {

    /* ===============================
       MEMBERS (Choices.js)
       =============================== */

    const membersEl = document.getElementById('members');

    if (membersEl) {
        const membersChoices = new Choices(membersEl, {
            removeItemButton: true,
            searchEnabled: true,
            placeholderValue: '-- Select Members --',
            shouldShowPlaceholder: false,
            shouldSort: true, // Enable sorting
            sorter: function(a, b) {
                // Standard Alphabetical Sort (A to Z)
                return a.label.localeCompare(b.label);
            },
        });

        function syncMembersPlaceholder() {
            const selectedCount = membersChoices.getValue(true).length;
            const inputField = membersChoices.input.element;

            if (selectedCount > 0) {
                inputField.placeholder = '';
                inputField.style.width = '0px';
            } else {
                inputField.placeholder = '-- Select Members --';
                inputField.style.width = '100%';
            }
        }

        // Fix the initial render and keep it in sync afterward.
        syncMembersPlaceholder();
        membersEl.addEventListener('change', syncMembersPlaceholder);
    }

    /* ===============================
       ARTICLES (tiles) + SELL WARNING
       =============================== */

    const sellForm   = document.getElementById('sellForm');
    const productsEl = document.getElementById('amProducts');
    const cartInfo   = document.getElementById('amCartInfo');
    const cartTotal  = document.getElementById('amCartTotal');

    const fmtEur = function (v) {
        return (Math.abs(v - Math.round(v)) > 0.001 ? v.toFixed(2) : String(Math.round(v))) + '€';
    };

    function readCart() {
        let total = 0, count = 0;
        productsEl.querySelectorAll('.am-prod').forEach(function (card) {
            const input = card.querySelector('input');
            let q = parseInt(input.value || '0', 10);
            if (isNaN(q) || q < 0) q = 0;
            if (q > 500) q = 500;
            if (String(q) !== input.value && document.activeElement !== input) input.value = q;
            total += q * parseFloat(card.dataset.price || '0');
            count += q;
            card.classList.toggle('active', q > 0);
        });
        return { total: total, count: count };
    }

    function refreshCart() {
        const cart = readCart();
        const members = membersEl ? membersEl.selectedOptions.length : 0;
        const grand = cart.total * Math.max(members, 1);

        if (cart.count === 0) {
            cartInfo.textContent = 'No article selected';
        } else if (members > 1) {
            cartInfo.textContent = cart.count + ' article(s) × ' + members + ' members (' + fmtEur(cart.total) + ' each)';
        } else {
            cartInfo.textContent = cart.count + ' article(s)';
        }
        cartTotal.textContent = fmtEur(grand);
    }

    if (productsEl) {
        productsEl.addEventListener('click', function (e) {
            const btn = e.target.closest('.am-plus, .am-minus');
            if (!btn) return;
            const input = btn.closest('.am-prod').querySelector('input');
            const delta = btn.classList.contains('am-plus') ? 1 : -1;
            input.value = Math.max(0, Math.min(500, (parseInt(input.value || '0', 10) || 0) + delta));
            refreshCart();
        });
        productsEl.addEventListener('input', refreshCart);
        if (membersEl) membersEl.addEventListener('change', refreshCart);
        refreshCart();
    }

    if (sellForm && membersEl && productsEl) {
        sellForm.addEventListener('submit', function (e) {
            const cart = readCart();

            if (cart.count === 0) {
                e.preventDefault();
                window.alert('Please select at least one article.');
                return;
            }

            const riskyMembers = Array.from(membersEl.selectedOptions).filter(function (option) {
                const idCustomer = parseInt(option.value, 10);
                const balance = parseFloat(option.dataset.balance || '0');
                const isTrusted = option.dataset.trusted === '1';
                return idCustomer > 3 && !isTrusted && (balance - cart.total) < 0;
            });

            if (riskyMembers.length === 0) return;

            const memberNames = riskyMembers.map(function (o) { return '• ' + o.text.trim(); }).join('\n');
            const confirmed = window.confirm(
                '🚨 Alert: This transaction is for a not trusted member and will result in a negative balance after the transaction.\n\n' +
                memberNames + '\n\nContinue anyway?'
            );
            if (!confirmed) e.preventDefault();
        });
    }

    /* ===============================
       TOP-UP FLOW (Tom Select)
       Member -> Amount -> Method (icon tiles) -> Button
       =============================== */

    const amountEl = document.getElementById('amount');
    const typesEl  = document.getElementById('amTypes');

    tsMember = new TomSelect('.js-member', {
        create: false,
        sortField: { field: 'text', direction: 'asc' },
        onChange: function (value) {
            if (value) {
                amountEl.focus();
            }
        }
    });

    amountEl.addEventListener('change', function () {
        if (this.value && typesEl) {
            const first = typesEl.querySelector('input[type="radio"]');
            if (first && !typesEl.querySelector('input:checked')) first.focus();
        }
    });

    if (typesEl) {
        typesEl.addEventListener('change', function (e) {
            if (e.target.type !== 'radio') return;
            typesEl.querySelectorAll('.am-type').forEach(function (tile) {
                tile.classList.toggle('active', tile.querySelector('input').checked);
            });
            document.querySelector('button[name="do_topup"]').focus();
        });
    }

});

function viewReceipt(path) {
    const frame = document.getElementById('receipt-frame');
    const preview = document.getElementById('receipt-preview');
    
    frame.src = path; // Charge le fichier (PDF ou Image)
    preview.style.display = 'block'; // Affiche la fenêtre
}

function closeReceipt(event) {
    if (event) event.stopPropagation();
    const preview = document.getElementById('receipt-preview');
    const frame = document.getElementById('receipt-frame');
    preview.style.display = 'none';
    frame.src = '';
}