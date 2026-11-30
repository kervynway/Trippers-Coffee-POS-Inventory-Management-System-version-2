<div class="card" style="max-width:620px">
    <div class="card-header">Review request <?= e($refund['refund_no']) ?></div>
    <div class="card-body">
        <div class="row g-2 mb-3">
            <div class="col-6"><div class="text-muted-small">Order</div><strong><?= e($refund['order_no']) ?></strong></div>
            <div class="col-6"><div class="text-muted-small">Order status</div><?= status_badge($refund['order_status']) ?></div>
            <div class="col-6"><div class="text-muted-small">Type</div><strong><?= e(ucfirst($refund['refund_type'])) ?></strong></div>
            <div class="col-6"><div class="text-muted-small">Amount</div><strong><?= e(money($refund['amount'])) ?> of <?= e(money($refund['order_total'])) ?></strong></div>
            <div class="col-12"><div class="text-muted-small">Reason</div><strong><?= e($refund['reason']) ?></strong></div>
            <div class="col-12"><div class="text-muted-small">Restock ingredients</div><strong><?= (int) $refund['restock'] === 1 ? 'Yes' : 'No' ?></strong></div>
        </div>

        <div class="alert alert-light border small">
            Approval subtracts the amount from sales totals. Full voids mark the order cancelled, and restocked items
            are returned with an adjustment movement. The stock guard prevents a second restock.
        </div>

        <div class="d-flex gap-2">
            <form method="post" action="<?= e(site_url('admin/refunds/review/' . $refund['id'])) ?>">
                <input type="hidden" name="decision" value="approve">
                <button class="btn btn-success">Approve</button>
            </form>
            <form method="post" action="<?= e(site_url('admin/refunds/review/' . $refund['id'])) ?>">
                <input type="hidden" name="decision" value="reject">
                <button class="btn btn-outline-danger">Reject</button>
            </form>
            <a class="btn btn-outline-secondary ms-auto" href="<?= e(site_url('refunds')) ?>">Back</a>
        </div>
    </div>
</div>
