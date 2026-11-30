<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">Register loyalty customer</div>
            <div class="card-body">
                <form id="customerForm">
                    <div class="mb-2"><input class="form-control form-control-sm" name="name" placeholder="Full name" required></div>
                    <div class="mb-2"><input class="form-control form-control-sm" name="phone" placeholder="Mobile number"></div>
                    <div class="mb-2"><input class="form-control form-control-sm" name="email" placeholder="Email"></div>
                    <div class="mb-3"><input class="form-control form-control-sm" name="social_handle" placeholder="@social handle"></div>
                    <button class="btn btn-primary btn-sm w-100">Save customer</button>
                </form>
                <div id="customerFormMessage" class="small mt-2"></div>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between">
                <span>Digital loyalty cards</span>
                <form class="d-flex gap-1" method="get">
                    <input class="form-control form-control-sm" name="q" value="<?= e($search) ?>" placeholder="Search">
                    <button class="btn btn-sm btn-outline-primary">Search</button>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead><tr><th>Name</th><th>Contact</th><th>Signatures</th><th>Reward</th><th>Rewards claimed</th></tr></thead>
                    <tbody>
                    <?php foreach ($customers as $customer): ?>
                        <tr>
                            <td><strong><?= e($customer['name']) ?></strong></td>
                            <td><?= e($customer['phone'] ?: ($customer['social_handle'] ?: '—')) ?></td>
                            <td style="min-width:150px">
                                <div class="progress" style="height:6px">
                                    <div class="progress-bar bg-warning" style="width:<?= min(100, (int) $customer['signature_count'] * 20) ?>%"></div>
                                </div>
                                <small><?= (int) $customer['signature_count'] ?> / 5</small>
                            </td>
                            <td><?= (int) $customer['reward_available'] === 1 ? status_badge('ready') : '<span class="text-muted-small">Not yet</span>' ?></td>
                            <td><?= (int) $customer['reward_count'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($customers === []): ?><tr><td colspan="5" class="text-muted">No customers found.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('customerForm')?.addEventListener('submit', async (event) => {
    event.preventDefault();
    const form = event.currentTarget;
    const body = Object.fromEntries(new FormData(form));
    const response = await fetch('<?= e(site_url('customers/store')) ?>', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify(body)
    });
    const result = await response.json();
    const box = document.getElementById('customerFormMessage');
    if (result.ok) {
        box.className = 'text-success';
        box.textContent = result.customer.name + ' registered.';
        form.reset();
        setTimeout(() => window.location.reload(), 600);
    } else {
        box.className = 'text-danger';
        box.textContent = result.message || 'Could not save customer.';
    }
});
</script>
