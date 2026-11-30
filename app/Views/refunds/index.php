<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">Request void / refund</div>
            <div class="card-body">
                <form method="post" action="<?= e(site_url('refunds/store')) ?>">
                    <div class="mb-2">
                        <label class="form-label" for="order_id">Order</label>
                        <select class="form-select form-select-sm" id="order_id" name="order_id" required>
                            <?php foreach ($orders as $order): ?><option value="<?= (int) $order['id'] ?>"><?= e($order['order_no']) ?> · <?= e(money($order['total'])) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label" for="refund_type">Type</label>
                        <select class="form-select form-select-sm" id="refund_type" name="refund_type">
                            <option value="void">Void / cancel order</option>
                            <option value="refund">Partial refund</option>
                        </select>
                    </div>
                    <div class="mb-2"><input class="form-control form-control-sm" type="number" step="0.01" min="0" name="amount" placeholder="Amount" required></div>
                    <div class="mb-2"><textarea class="form-control form-control-sm" name="reason" rows="2" placeholder="Reason" required></textarea></div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="restock" id="restock" checked>
                        <label class="form-check-label small" for="restock">Return ingredients to stock when approved</label>
                    </div>
                    <button class="btn btn-primary btn-sm w-100">Submit request</button>
                </form>
                <?php if ($orders === []): ?><div class="text-muted-small mt-2">No completed orders available yet.</div><?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">Refund & void requests</div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead><tr><th>Number</th><th>Order</th><th>Type</th><th class="text-end">Amount</th><th>Status</th><th>Reason</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($refunds as $refund): ?>
                        <tr>
                            <td><?= e($refund['refund_no']) ?></td>
                            <td><?= e($refund['order_no']) ?></td>
                            <td><?= e(ucfirst($refund['refund_type'])) ?></td>
                            <td class="text-end"><?= e(money($refund['amount'])) ?></td>
                            <td><?= status_badge($refund['status']) ?></td>
                            <td><?= e($refund['reason']) ?></td>
                            <td>
                                <?php if ($currentUser['role'] === 'admin' && $refund['status'] === 'pending'): ?>
                                    <a class="btn btn-sm btn-outline-primary" href="<?= e(site_url('admin/refunds/review/' . $refund['id'])) ?>">Review</a>
                                <?php else: ?>
                                    <span class="text-muted-small"><?= $refund['reviewed_at'] ? e(date('M j', strtotime($refund['reviewed_at']))) : 'Awaiting review' ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($refunds === []): ?><tr><td colspan="7" class="text-muted">No refund requests.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
