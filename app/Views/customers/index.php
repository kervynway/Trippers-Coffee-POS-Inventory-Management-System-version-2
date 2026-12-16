<?php
$cupIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8h13v6a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5V8Z"/><path d="M17 9h1.5a2.5 2.5 0 0 1 0 5H17"/><path d="M8 3c0 1-1 1.5-1 2.5M12 3c0 1-1 1.5-1 2.5"/></svg>';
?>
<div class="loyalty-page">
    <div class="card loyalty-panel">
        <div class="loyalty-panel-head">
            <div>
                <h2>Digital Loyalty Cards</h2>
                <p>Five signatures earn one free regular drink.</p>
            </div>
            <div class="loyalty-actions">
                <button class="btn btn-primary btn-sm loyalty-register-trigger" type="button" data-bs-toggle="modal" data-bs-target="#registerLoyaltyCustomer">Register Customer</button>
                <form class="loyalty-search" method="get">
                    <input class="form-control form-control-sm" name="q" value="<?= e($search) ?>" placeholder="Search name, mobile, or handle" aria-label="Search customers">
                    <select class="form-select form-select-sm" name="reward" aria-label="Reward filter">
                        <option value="all"<?= $rewardFilter === 'all' ? ' selected' : '' ?>>All rewards</option>
                        <option value="ready"<?= $rewardFilter === 'ready' ? ' selected' : '' ?>>Reward ready</option>
                    </select>
                    <?php if ($canManageCustomers): ?>
                        <select class="form-select form-select-sm" name="status" aria-label="Customer status">
                            <option value="active"<?= $statusFilter === 'active' ? ' selected' : '' ?>>Active</option>
                            <option value="archived"<?= $statusFilter === 'archived' ? ' selected' : '' ?>>Archived</option>
                        </select>
                    <?php endif; ?>
                    <button class="btn btn-sm btn-outline-primary">Search</button>
                </form>
            </div>
        </div>
        <div class="card-body">
            <?php if ($customers !== []): ?>
                <div class="row g-3 loyalty-grid">
                    <?php foreach ($customers as $customer): ?>
                        <div class="col-12 col-sm-6 col-xl-4">
                            <article class="loyalty-card<?= $customer['reward_ready'] ? ' is-ready' : '' ?>">
                                <div class="loyalty-card-top">
                                    <span class="loyalty-avatar"><?= e($customer['initials']) ?></span>
                                    <div class="loyalty-identity">
                                        <strong><?= e($customer['display_name']) ?></strong>
                                        <span><?= e($customer['phone'] ?: ($customer['social_handle'] ?: 'No contact details')) ?></span>
                                    </div>
                                    <?php if ($customer['reward_ready']): ?>
                                        <span class="loyalty-ready">FREE DRINK READY</span>
                                    <?php endif; ?>
                                </div>

                                <div class="loyalty-stamps" aria-label="<?= (int) $customer['signature_count'] ?> of 5 signatures">
                                    <?php for ($stamp = 0; $stamp < 5; $stamp++): ?>
                                        <span class="loyalty-stamp<?= $stamp < $customer['signature_count'] ? ' filled' : '' ?>"><?= $cupIcon ?></span>
                                    <?php endfor; ?>
                                </div>

                                <div class="loyalty-progress">
                                    <div class="progress" role="progressbar" aria-valuenow="<?= (int) $customer['signature_count'] ?>" aria-valuemin="0" aria-valuemax="5">
                                        <div class="progress-bar" style="width: <?= (int) $customer['progress_percent'] ?>%"></div>
                                    </div>
                                    <div class="loyalty-progress-text">
                                        <span><?= (int) $customer['signature_count'] ?> / 5 signatures</span>
                                        <span><?= $customer['reward_ready'] ? 'Reward earned' : (int) $customer['stamps_remaining'] . ' to go' ?></span>
                                    </div>
                                </div>

                                <div class="loyalty-card-foot">
                                    <span class="loyalty-meta"><?= (int) $customer['reward_count'] ?> claimed</span>
                                    <button type="button" class="loyalty-history-btn" data-history-id="<?= (int) $customer['id'] ?>">View history</button>
                                    <?php if ($canManageCustomers && $statusFilter === 'active'): ?>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" data-customer-status="archive" data-customer-id="<?= (int) $customer['id'] ?>">Archive</button>
                                    <?php elseif ($canManageCustomers): ?>
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-customer-status="restore" data-customer-id="<?= (int) $customer['id'] ?>">Restore</button>
                                    <?php endif; ?>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="loyalty-empty">No customers found.</div>
            <?php endif; ?>
        </div>
    </div>

    <div class="modal fade loyalty-register-modal" id="registerLoyaltyCustomer" tabindex="-1" aria-labelledby="registerLoyaltyCustomerTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="registerLoyaltyCustomerTitle">Register Loyalty Customer</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="customerForm">
                        <div class="mb-2"><input class="form-control form-control-sm" name="name" placeholder="Full name" required></div>
                        <div class="mb-2"><input class="form-control form-control-sm" name="phone" placeholder="Mobile number"></div>
                        <div class="mb-2"><input class="form-control form-control-sm" name="email" placeholder="Email"></div>
                        <div class="mb-3"><input class="form-control form-control-sm" name="social_handle" placeholder="@social handle"></div>
                        <div class="customer-privacy-notice mb-3" role="note" aria-labelledby="customerPrivacyTitle">
                            <strong id="customerPrivacyTitle">Privacy notice</strong>
                            <p>Trippers Coffee stores the customer’s name and any optional phone, email, or social handle in the POS to manage their loyalty account, stamps, and rewards. Only authorized staff can access these details.</p>
                            <p class="mb-0">Joining is optional and is not required to buy. The profile is kept while active; archived profiles and linked transaction history remain in the system under the shop’s record-keeping policy. The customer may ask the store manager about access, correction, or deactivation.</p>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="customerPrivacyConsent" name="privacy_consent" value="1" required>
                            <label class="form-check-label small" for="customerPrivacyConsent">The customer has been shown this notice and agrees to use of their details for loyalty account and reward records.</label>
                        </div>
                        <button class="btn btn-primary btn-sm w-100 loyalty-register-submit">Save customer</button>
                    </form>
                    <div id="customerFormMessage" class="small mt-2" aria-live="polite"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="offcanvas offcanvas-end loyalty-offcanvas" tabindex="-1" id="loyaltyHistory" aria-labelledby="loyaltyHistoryTitle">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title" id="loyaltyHistoryTitle">Loyalty history</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body">
        <div id="loyaltyHistorySummary"></div>
        <div id="loyaltyHistoryList" class="loyalty-timeline"></div>
    </div>
</div>

<script>
document.getElementById('customerForm')?.addEventListener('submit', async (event) => {
    event.preventDefault();
    const form = event.currentTarget;
    const body = new URLSearchParams(new FormData(form));
    const box = document.getElementById('customerFormMessage');
    const saveButton = form.querySelector('button');
    box.className = 'small mt-2 text-muted';
    box.textContent = 'Saving customer...';
    saveButton.disabled = true;

    try {
        let response = await fetch('<?= e(site_url('customers/store')) ?>', {
            method: 'POST',
            headers: { 'Accept': 'application/json' },
            body
        });
        let result = await response.json();
        if (response.status === 409 && Array.isArray(result.duplicates) && result.duplicates.length) {
            const matches = result.duplicates.map((customer) => {
                const contact = customer.phone || customer.social_handle;
                return customer.name + (contact ? ' (' + contact + ')' : '');
            }).join('\n');
            if (!window.confirm('Possible matching customer found:\n\n' + matches + '\n\nRegister this as a separate customer anyway?')) {
                box.className = 'small mt-2 text-muted';
                box.textContent = 'Registration cancelled. Check the existing customer first.';
                return;
            }
            body.set('allow_duplicate', '1');
            response = await fetch('<?= e(site_url('customers/store')) ?>', {
                method: 'POST',
                headers: { 'Accept': 'application/json' },
                body
            });
            result = await response.json();
        }
        if (!response.ok || !result.ok) {
            const firstError = result.errors ? Object.values(result.errors)[0] : null;
            throw new Error(firstError || result.message || 'Could not save customer.');
        }

        box.className = 'small mt-2 text-success';
        box.textContent = result.customer.name + ' registered.';
        form.reset();
        setTimeout(() => window.location.reload(), 600);
    } catch (error) {
        box.className = 'small mt-2 text-danger';
        box.textContent = error instanceof Error ? error.message : 'Could not save customer.';
    } finally {
        saveButton.disabled = false;
    }
});

document.querySelectorAll('[data-customer-status]').forEach((button) => {
    button.addEventListener('click', async () => {
        const action = button.dataset.customerStatus;
        const isArchive = action === 'archive';
        const prompt = isArchive
            ? 'Archive this customer? Their loyalty and order history will be preserved.'
            : 'Restore this customer to the active loyalty list?';
        if (!window.confirm(prompt)) return;

        button.disabled = true;
        try {
            const response = await fetch('<?= e(site_url('admin/customers')) ?>/' + action + '/' + encodeURIComponent(button.dataset.customerId), {
                method: 'POST',
                headers: { 'Accept': 'application/json' }
            });
            const result = await response.json();
            if (!response.ok || !result.ok) throw new Error(result.message || 'Could not update customer.');
            window.location.reload();
        } catch (error) {
            window.alert(error instanceof Error ? error.message : 'Could not update customer.');
            button.disabled = false;
        }
    });
});

(() => {
    const canvas = document.getElementById('loyaltyHistory');
    if (!canvas || typeof bootstrap === 'undefined') return;
    const panel = bootstrap.Offcanvas.getOrCreateInstance(canvas);
    const summary = document.getElementById('loyaltyHistorySummary');
    const list = document.getElementById('loyaltyHistoryList');
    const base = () => window.TRIPPERS_BASE || '';

    const element = (tag, className, text) => {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined && text !== null) node.textContent = String(text);
        return node;
    };

    document.querySelectorAll('[data-history-id]').forEach((button) => {
        button.addEventListener('click', async () => {
            summary.replaceChildren(element('div', 'loyalty-history-loading', 'Loading history...'));
            list.replaceChildren();
            panel.show();

            try {
                const response = await fetch(base() + 'customers/history/' + encodeURIComponent(button.dataset.historyId), {
                    headers: { 'Accept': 'application/json' }
                });
                const result = await response.json();
                if (!response.ok || !result.ok) throw new Error(result.message || 'Could not load history.');
                render(result);
            } catch (error) {
                summary.replaceChildren();
                list.replaceChildren(element('div', 'loyalty-empty', error instanceof Error ? error.message : 'Could not load history.'));
            }
        });
    });

    function render(result) {
        const customer = result.customer;
        const head = element('div', 'loyalty-history-customer');
        head.append(
            element('span', 'loyalty-avatar', customer.initials),
            (() => {
                const info = element('div', 'loyalty-history-info');
                info.append(
                    element('strong', '', customer.display_name),
                    element('span', '', customer.phone || customer.social_handle || 'No contact details')
                );
                return info;
            })()
        );

        const chips = element('div', 'loyalty-history-chips');
        chips.append(
            element('span', 'loyalty-chip', customer.signature_count + ' / 5 signatures'),
            element('span', 'loyalty-chip' + (customer.reward_ready ? ' ready' : ''), customer.reward_ready ? 'Free drink ready' : 'No reward yet'),
            element('span', 'loyalty-chip', customer.reward_count + ' claimed')
        );
        summary.replaceChildren(head, chips);

        if (!result.events.length) {
            list.replaceChildren(element('div', 'loyalty-empty', 'No loyalty events recorded yet.'));
            return;
        }

        list.replaceChildren(...result.events.map((eventRow) => {
            const item = element('div', 'loyalty-event');
            item.append(element('span', 'loyalty-event-dot' + (eventRow.reward_unlocked ? ' reward' : '')));

            const body = element('div', 'loyalty-event-body');
            body.append(element('span', 'loyalty-event-date', eventRow.date_text));
            body.append(element('strong', 'loyalty-event-note', eventRow.note || 'Signature recorded'));

            if (eventRow.order_no) {
                const link = element('a', 'loyalty-event-order', 'Order ' + eventRow.order_no);
                link.href = base() + 'pos/receipt/' + encodeURIComponent(eventRow.order_id);
                body.append(link);
            }

            item.append(body);
            item.append(element('span', 'loyalty-event-badge' + (eventRow.reward_unlocked ? ' reward' : ''), eventRow.reward_unlocked ? 'Reward unlocked' : '+1 signature'));
            return item;
        }));
    }
})();
</script>
