/* POS cart, customization, loyalty lookup, payments, and order queue actions. */
const TRIPPERS = (() => {
    const base = window.TRIPPERS_BASE || '';
    const escapeHtml = (value) => String(value).replace(/[&<>"']/g, (char) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    })[char]);
    const state = {
        cart: [],
        editingOrderId: null,
        customer: null,
        products: [],
        sizes: [],
        addons: [],
    };

    const money = (value) => '₱' + Number(value || 0).toFixed(2);

    async function apiPost(path, body) {
        const response = await fetch(base + path, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify(body || {}),
        });
        return response.json();
    }

    function message(text, type = 'danger') {
        const box = document.getElementById('posMessage');
        if (!box) {
            window.alert(text);
            return;
        }
        box.className = 'alert alert-' + type;
        box.textContent = text;
        box.classList.remove('d-none');
        box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function readCatalog() {
        document.querySelectorAll('.product-tile').forEach((tile) => {
            state.products.push({
                id: Number(tile.dataset.productId),
                name: tile.dataset.name,
                price: Number(tile.dataset.price),
                category: tile.dataset.category,
            });
        });
        document.querySelectorAll('.size-option').forEach((option) => {
            state.sizes.push({
                id: Number(option.dataset.sizeId),
                product_id: Number(option.dataset.productId),
                name: option.dataset.sizeName,
                adjustment: Number(option.dataset.adjustment),
                is_default: Number(option.dataset.default),
            });
        });
        document.querySelectorAll('.addon-option').forEach((input) => {
            state.addons.push({
                id: Number(input.value),
                product_id: Number(input.dataset.productId),
                group_id: Number(input.dataset.groupId),
                group_name: input.dataset.groupName,
                selection_mode: input.dataset.selectionMode,
                name: input.dataset.name,
                price: Number(input.dataset.price),
            });
        });
    }

    function lineTotal(item) {
        const addonSum = item.addons.reduce((sum, addon) => sum + Number(addon.price), 0);
        return (Number(item.unit_price) + addonSum) * Number(item.quantity);
    }

    function renderCart() {
        const container = document.getElementById('cartItems');
        if (!container) return;

        container.innerHTML = '';
        if (state.cart.length === 0) {
            container.innerHTML = '<p class="text-muted-small mb-0">No drinks added yet.</p>';
        }

        state.cart.forEach((item, index) => {
            const row = document.createElement('div');
            row.className = 'cart-line';
            const addonText = item.addons.length
                ? '<div class="text-muted-small">+' + item.addons.map((a) => a.name).join(', ') + '</div>'
                : '';
            const notesText = item.notes
                ? '<div class="text-muted-small">' + item.notes + '</div>'
                : '';
            row.innerHTML =
                '<div class="d-flex justify-content-between gap-2">' +
                    '<div><strong>' + item.name + '</strong> <span class="text-muted-small">' + item.size_name + '</span>' + addonText + notesText + '</div>' +
                    '<strong>' + money(lineTotal(item)) + '</strong>' +
                '</div>' +
                '<div class="d-flex align-items-center gap-2 mt-2">' +
                    '<button class="btn btn-sm btn-outline-secondary" data-qty="dec" data-index="' + index + '">−</button>' +
                    '<span>' + item.quantity + '</span>' +
                    '<button class="btn btn-sm btn-outline-secondary" data-qty="inc" data-index="' + index + '">+</button>' +
                    '<button class="btn btn-sm btn-link text-danger ms-auto" data-remove="' + index + '">Remove</button>' +
                '</div>';
            container.appendChild(row);
        });

        container.querySelectorAll('[data-qty]').forEach((button) => {
            button.addEventListener('click', () => {
                const item = state.cart[Number(button.dataset.index)];
                item.quantity += button.dataset.qty === 'inc' ? 1 : -1;
                if (item.quantity < 1) item.quantity = 1;
                renderCart();
            });
        });
        container.querySelectorAll('[data-remove]').forEach((button) => {
            button.addEventListener('click', () => {
                state.cart.splice(Number(button.dataset.remove), 1);
                renderCart();
            });
        });

        updateTotals();
    }

    function updateTotals() {
        const subtotal = state.cart.reduce((sum, item) => sum + lineTotal(item), 0);
        const discountSelect = document.getElementById('discountCode');
        const option = discountSelect ? discountSelect.selectedOptions[0] : null;
        let discount = 0;
        if (option && option.dataset.value) {
            discount = option.dataset.type === 'percent'
                ? subtotal * (Number(option.dataset.value) / 100)
                : Math.min(subtotal, Number(option.dataset.value));
        }

        let loyalty = 0;
        if (state.customer && Number(state.customer.reward_available) === 1) {
            loyalty = Math.max(0, ...state.cart.map((item) => item.unit_price));
        }
        loyalty = Math.min(Math.max(0, subtotal - discount), loyalty);

        const type = document.getElementById('orderType')?.value || 'dine_in';
        const fee = type === 'delivery' ? Number(document.getElementById('deliveryFee')?.value || 0) : 0;
        const total = Math.max(0, subtotal - discount - loyalty + fee);

        const subtotalEl = document.getElementById('cartSubtotal');
        const discountEl = document.getElementById('cartDiscount');
        const loyaltyEl = document.getElementById('cartLoyalty');
        const feeEl = document.getElementById('cartDelivery');
        const totalEl = document.getElementById('cartTotal');
        const totalHidden = document.getElementById('orderTotal');

        if (subtotalEl) subtotalEl.textContent = money(subtotal);
        if (discountEl) discountEl.textContent = '−' + money(discount);
        if (loyaltyEl) loyaltyEl.textContent = '−' + money(loyalty);
        if (feeEl) feeEl.textContent = money(fee);
        if (totalEl) totalEl.textContent = money(total);
        if (totalHidden) totalHidden.value = total;
    }

    function openCustomizer(productId) {
        const product = state.products.find((p) => p.id === productId);
        if (!product) return;

        const sizes = state.sizes.filter((size) => size.product_id === productId);
        const sizeSelect = document.getElementById('customSize');
        sizeSelect.innerHTML = sizes.map((size) =>
            '<option value="' + size.id + '" data-adjustment="' + size.adjustment + '"' + (size.is_default === 1 ? ' selected' : '') + '>' +
            size.name + (size.adjustment ? ' (' + (size.adjustment > 0 ? '+' : '') + money(size.adjustment) + ')' : '') + '</option>'
        ).join('');

        const productAddons = state.addons.filter((addon) => addon.product_id === productId);
        const groups = new Map();
        productAddons.forEach((addon) => {
            if (!groups.has(addon.group_id)) {
                groups.set(addon.group_id, {
                    id: addon.group_id,
                    name: addon.group_name,
                    selection_mode: addon.selection_mode,
                    options: [],
                });
            }
            groups.get(addon.group_id).options.push(addon);
        });
        document.getElementById('customOptionGroups').innerHTML = Array.from(groups.values()).map((group) => {
            let controls;
            if (group.selection_mode === 'single_required') {
                controls = '<select class="form-select addon-single-select" data-group-id="' + group.id + '"><option value="">Choose one</option>' +
                    group.options.map((addon) => '<option value="' + addon.id + '" data-name="' + escapeHtml(addon.name) + '" data-price="' + addon.price + '">' + escapeHtml(addon.name) + (addon.price ? ' (+' + money(addon.price) + ')' : '') + '</option>').join('') + '</select>';
            } else {
                controls = group.options.map((addon) =>
                    '<label class="form-check"><input class="form-check-input addon-check" type="checkbox" value="' + addon.id + '" data-group-id="' + group.id + '" data-name="' + escapeHtml(addon.name) + '" data-price="' + addon.price + '"> <span class="form-check-label">' +
                    escapeHtml(addon.name) + ' <span class="text-muted-small">+' + money(addon.price) + '</span></span></label>'
                ).join('');
            }
            return '<div class="mb-3"><label class="form-label">' + escapeHtml(group.name) + (group.selection_mode === 'single_required' ? ' <span class="text-danger">*</span>' : '') + '</label>' + controls + '</div>';
        }).join('');

        document.getElementById('customProductName').textContent = product.name;
        document.getElementById('customProductId').value = product.id;
        document.getElementById('customQuantity').value = 1;
        new bootstrap.Modal(document.getElementById('customizeModal')).show();
    }

    function addCustomizedItem() {
        const productId = Number(document.getElementById('customProductId').value);
        const product = state.products.find((p) => p.id === productId);
        const sizeOption = document.getElementById('customSize').selectedOptions[0];
        if (!product || !sizeOption) return;

        let addons = Array.from(document.querySelectorAll('.addon-check:checked')).map((input) => ({
            addon_id: Number(input.value), name: input.dataset.name, price: Number(input.dataset.price),
        }));
        const notes = '';
        for (const select of document.querySelectorAll('.addon-single-select')) {
            const selectedOption = select.selectedOptions[0];
            if (!selectedOption || !selectedOption.value) {
                const groupLabel = select.closest('.mb-3').querySelector('.form-label').textContent.replace('*', '').trim();
                message('Choose one option from ' + groupLabel + '.');
                return;
            }
            addons.push({
                addon_id: Number(selectedOption.value),
                name: selectedOption.dataset.name,
                price: Number(selectedOption.dataset.price || 0),
            });
        }
        const quantity = Math.max(1, Number(document.getElementById('customQuantity').value || 1));

        state.cart.push({
            product_id: productId,
            size_id: Number(sizeOption.value),
            name: product.name,
            size_name: sizeOption.textContent.split(' (')[0],
            unit_price: product.price + Number(sizeOption.dataset.adjustment || 0),
            quantity,
            addons,
            notes,
        });

        bootstrap.Modal.getInstance(document.getElementById('customizeModal')).hide();
        renderCart();
    }

    function payload(status) {
        return {
            items: state.cart.map((item) => ({
                product_id: item.product_id,
                size_id: item.size_id,
                quantity: item.quantity,
                addons: item.addons.map((addon) => addon.addon_id),
                notes: item.notes || '',
            })),
            order_type: document.getElementById('orderType')?.value || 'dine_in',
            customer_id: state.customer?.id || '',
            customer_name: document.getElementById('customerName')?.value || '',
            customer_phone: document.getElementById('customerPhone')?.value || '',
            delivery_address: document.getElementById('deliveryAddress')?.value || '',
            social_handle: document.getElementById('socialHandle')?.value || '',
            delivery_fee: document.getElementById('deliveryFee')?.value || 0,
            discount_code: document.getElementById('discountCode')?.value || '',
            id_verified: document.getElementById('idVerified')?.checked || false,
            notes: document.getElementById('orderNotes')?.value || '',
            status: status || 'pending',
        };
    }

    async function saveOrder(status) {
        if (state.cart.length === 0) {
            message('Add at least one drink first.');
            return null;
        }

        const body = payload(status);
        const path = state.editingOrderId
            ? 'pos/update/' + state.editingOrderId
            : 'pos/store';
        const result = await apiPost(path, body);

        if (!result.ok) {
            message(result.message || 'Could not save the order.');
            return null;
        }
        return result;
    }

    async function holdOrder() {
        const result = await saveOrder('pending');
        if (!result) return;

        if (state.editingOrderId) {
            window.location.href = base + 'pos/orders';
            return;
        }
        message('Order ' + result.order_no + ' held in the queue.', 'success');
        state.cart = [];
        renderCart();
    }

    function openPayment(orderId, total) {
        const numericOrderId = Number(orderId);
        const amountDue = Number(total);
        if (!Number.isSafeInteger(numericOrderId) || numericOrderId < 1 || !Number.isFinite(amountDue) || amountDue < 0) {
            message('Could not open payment: the order details are invalid.');
            return;
        }

        document.getElementById('paymentOrderId').value = String(numericOrderId);
        document.getElementById('paymentDue').dataset.amount = amountDue.toFixed(2);
        document.getElementById('paymentDue').textContent = money(amountDue);
        document.getElementById('amountTendered').value = amountDue.toFixed(2);
        document.getElementById('paymentReference').value = '';
        togglePaymentFields();
        new bootstrap.Modal(document.getElementById('paymentModal')).show();
    }

    function togglePaymentFields() {
        const method = document.getElementById('paymentMethod')?.value || 'cash';
        const cash = document.getElementById('cashGroup');
        const reference = document.getElementById('referenceGroup');
        if (cash) cash.classList.toggle('d-none', method !== 'cash');
        if (reference) reference.classList.toggle('d-none', method === 'cash');
        calculateChange();
    }

    function calculateChange() {
        const due = Number(document.getElementById('paymentDue')?.dataset.amount || 0);
        const tendered = Number(document.getElementById('amountTendered')?.value || 0);
        const changeEl = document.getElementById('changeDue');
        if (changeEl) changeEl.textContent = money(Math.max(0, tendered - due));
    }

    async function finalize() {
        const orderId = Number(document.getElementById('paymentOrderId').value);
        if (!Number.isSafeInteger(orderId) || orderId < 1) {
            message('Select a valid order before finalizing payment.');
            return;
        }

        const body = {
            payment_method: document.getElementById('paymentMethod').value,
            amount_tendered: document.getElementById('amountTendered').value,
            payment_reference: document.getElementById('paymentReference').value,
        };
        const finalizeButton = document.getElementById('finalizePayment');
        finalizeButton.disabled = true;
        let result;
        try {
            result = await apiPost('pos/finalize/' + orderId, body);
        } catch (error) {
            message('Could not reach the server to finalize payment. Please try again.');
            finalizeButton.disabled = false;
            return;
        }

        if (!result.ok) {
            message(result.message || 'Could not finalize payment.');
            finalizeButton.disabled = false;
            return;
        }

        bootstrap.Modal.getInstance(document.getElementById('paymentModal')).hide();
        if (result.already) {
            window.location.href = base + 'pos/orders';
            return;
        }

        window.location.href = result.receipt_url;
    }

    async function payAndComplete() {
        const result = await saveOrder('ready');
        if (!result) return;
        openPayment(result.order_id, result.total);
    }

    async function lookupCustomer(query) {
        if (!query || query.length < 2) return;
        const response = await fetch(base + 'customers/lookup?q=' + encodeURIComponent(query));
        const result = await response.json();
        const box = document.getElementById('customerResults');
        if (!box) return;

        box.innerHTML = (result.customers || []).map((customer) =>
            '<button type="button" class="list-group-item list-group-item-action" data-customer-id="' + customer.id + '">' +
            '<strong>' + customer.name + '</strong> ' +
            '<span class="text-muted-small">' + (customer.phone || customer.social_handle || '') + ' · ' +
            customer.signature_count + '/5 signatures' + (customer.reward_available == 1 ? ' · REWARD READY' : '') + '</span></button>'
        ).join('');

        box.querySelectorAll('[data-customer-id]').forEach((button) => {
            button.addEventListener('click', async () => {
                const id = button.dataset.customerId;
                const response = await fetch(base + 'customers/show/' + id);
                const detail = await response.json();
                state.customer = detail.customer;
                document.getElementById('customerId').value = detail.customer.id;
                document.getElementById('customerName').value = detail.customer.name;
                document.getElementById('customerPhone').value = detail.customer.phone || '';
                document.getElementById('socialHandle').value = detail.customer.social_handle || '';
                document.getElementById('customerLoyalty').textContent =
                    detail.customer.signature_count + '/5 signatures' + (detail.customer.reward_available == 1 ? ' · reward available' : '');
                box.innerHTML = '';
                document.getElementById('customerSearch').value = '';
                updateTotals();
            });
        });
    }

    async function loadEditOrder() {
        const params = new URLSearchParams(window.location.search);
        const editId = params.get('edit');
        if (!editId) return;

        const response = await fetch(base + 'pos/show/' + editId);
        const result = await response.json();
        if (!result.ok) return;

        state.editingOrderId = result.order.id;
        state.cart = (result.order.items || []).map((item) => ({
            product_id: Number(item.product_id),
            size_id: Number(item.size_id),
            name: item.product_name,
            size_name: item.size_name,
            unit_price: Number(item.unit_price),
            quantity: Number(item.quantity),
            addons: (item.addons || []).map((addon) => ({
                addon_id: Number(addon.addon_id), name: addon.addon_name, price: Number(addon.price),
            })),
            notes: item.notes || '',
        }));

        document.getElementById('orderType').value = result.order.order_type;
        document.getElementById('discountCode').value = result.order.discount_id || '';
        document.getElementById('customerName').value = result.order.customer_name || '';
        document.getElementById('customerPhone').value = result.order.customer_phone || '';
        document.getElementById('deliveryAddress').value = result.order.delivery_address || '';
        document.getElementById('socialHandle').value = result.order.social_handle || '';
        document.getElementById('deliveryFee').value = result.order.delivery_fee;
        document.getElementById('orderNotes').value = result.order.notes || '';
        if (result.order.customer_id) {
            const detail = await fetch(base + 'customers/show/' + result.order.customer_id).then((r) => r.json());
            if (detail.ok) state.customer = detail.customer;
        }
        const holdButton = document.getElementById('holdOrder');
        if (holdButton) holdButton.textContent = 'Update Held Order';
        renderCart();
        toggleDeliveryFields();
    }

    function toggleDeliveryFields() {
        const fields = document.getElementById('deliveryFields');
        if (!fields) return;
        fields.classList.toggle('d-none', document.getElementById('orderType').value !== 'delivery');
        updateTotals();
    }

    function bindCommon() {
        const method = document.getElementById('paymentMethod');
        if (method) method.addEventListener('change', togglePaymentFields);
        const tendered = document.getElementById('amountTendered');
        if (tendered) tendered.addEventListener('input', calculateChange);

        const finalizeButton = document.getElementById('finalizePayment');
        if (finalizeButton) finalizeButton.addEventListener('click', finalize);

        document.querySelectorAll('[data-finalize-order]').forEach((button) => {
            button.addEventListener('click', () => {
                openPayment(button.dataset.finalizeOrder, button.dataset.total);
            });
        });

        document.querySelectorAll('[data-status-order]').forEach((button) => {
            button.addEventListener('click', async () => {
                const result = await apiPost('pos/status/' + button.dataset.statusOrder, { status: button.dataset.status });
                if (result.ok) window.location.reload();
                else message(result.message || 'Status update failed.');
            });
        });

        document.querySelectorAll('[data-cancel-order]').forEach((button) => {
            button.addEventListener('click', async () => {
                const reason = window.prompt('Cancellation reason (required):');
                if (!reason) return;
                const result = await apiPost('pos/cancel/' + button.dataset.cancelOrder, { reason });
                if (result.ok) window.location.reload();
                else message(result.message || 'Cancellation failed.');
            });
        });
    }

    function bindPos() {
        readCatalog();
        bindCommon();
        renderCart();

        document.querySelectorAll('.product-tile').forEach((tile) => {
            tile.addEventListener('click', () => openCustomizer(Number(tile.dataset.productId)));
        });
        document.getElementById('addCustomItem')?.addEventListener('click', addCustomizedItem);
        document.getElementById('holdOrder')?.addEventListener('click', holdOrder);
        document.getElementById('payComplete')?.addEventListener('click', payAndComplete);
        document.getElementById('orderType')?.addEventListener('change', toggleDeliveryFields);
        document.getElementById('deliveryFee')?.addEventListener('input', updateTotals);
        document.getElementById('discountCode')?.addEventListener('change', () => {
            const option = document.getElementById('discountCode').selectedOptions[0];
            const idBox = document.getElementById('idVerifiedBox');
            if (idBox && option) idBox.classList.toggle('d-none', option.dataset.requires !== '1');
            updateTotals();
        });

        const search = document.getElementById('customerSearch');
        if (search) search.addEventListener('input', () => lookupCustomer(search.value));

        document.querySelectorAll('.category-filter').forEach((button) => {
            button.addEventListener('click', () => {
                document.querySelectorAll('.category-filter').forEach((b) => b.classList.remove('active'));
                button.classList.add('active');
                const category = button.dataset.category;
                document.querySelectorAll('.product-tile').forEach((tile) => {
                    tile.closest('.col-product')?.classList.toggle('d-none', category !== 'all' && tile.dataset.category !== category);
                });
            });
        });

        loadEditOrder();
        toggleDeliveryFields();
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (document.getElementById('cartItems')) bindPos();
        else bindCommon();
    });

    return { money, openPayment };
})();
