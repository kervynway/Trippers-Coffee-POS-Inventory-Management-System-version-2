<div class="d-flex justify-content-between align-items-end mb-3">
    <div><h4 class="mb-0">Users & Access</h4><div class="text-muted-small">Admin owner and cashier barista accounts.</div></div>
    <button class="btn btn-primary btn-sm" data-add-user>Add user</button>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead><tr><th>#</th><th>Username</th><th>Name</th><th>Role</th><th>Active</th><th>Failed attempts</th><th>Locked until</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td><?= (int) $user['id'] ?></td>
                    <td><strong><?= e($user['username']) ?></strong></td>
                    <td><?= e($user['full_name']) ?></td>
                    <td><?= e(ucfirst($user['role'])) ?></td>
                    <td><?= (int) $user['active'] === 1 ? status_badge('completed') : status_badge('cancelled') ?></td>
                    <td><?= (int) $user['failed_attempts'] ?></td>
                    <td><?= e($user['locked_until'] ?? '—') ?></td>
                    <td class="text-end">
                        <button class="btn btn-sm btn-outline-primary" data-edit-user data-json="<?= e(json_encode($user)) ?>">Edit</button>
                        <form class="d-inline" method="post" action="<?= e(site_url('admin/users/toggle/' . $user['id'])) ?>"><button class="btn btn-sm btn-outline-secondary">Toggle</button></form>
                        <form class="d-inline" method="post" action="<?= e(site_url('admin/users/reset-password/' . $user['id'])) ?>" data-confirm="Reset this user's password?">
                            <input type="hidden" name="new_password" value="cashier123">
                            <button class="btn btn-sm btn-outline-warning">Reset PW</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="userModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" id="userForm" method="post" action="<?= e(site_url('admin/users/store')) ?>">
            <div class="modal-header"><h5 class="modal-title">User</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <input type="hidden" name="id" id="userId">
                <div class="col-6"><label class="form-label">Username</label><input class="form-control" name="username" required></div>
                <div class="col-6"><label class="form-label">Full name</label><input class="form-control" name="full_name" required></div>
                <div class="col-6"><label class="form-label">Email</label><input class="form-control" name="email"></div>
                <div class="col-6"><label class="form-label">Role</label><select class="form-select" name="role"><option value="cashier">Cashier / Barista</option><option value="admin">Admin / Owner</option></select></div>
                <div class="col-12"><label class="form-label">Password</label><input class="form-control" name="password" type="password" placeholder="Required for new users; blank keeps current"></div>
                <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="active" id="userActive" checked><label class="form-check-label" for="userActive">Active</label></div></div>
            </div>
            <div class="modal-footer"><button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save user</button></div>
        </form>
    </div>
</div>

<script>
function openUserModal(data) {
    const form = document.getElementById('userForm');
    form.reset();
    const values = data || {};
    document.getElementById('userId').value = values.id || '';
    form.querySelector('[name="username"]').value = values.username || '';
    form.querySelector('[name="full_name"]').value = values.full_name || '';
    form.querySelector('[name="email"]').value = values.email || '';
    form.querySelector('[name="role"]').value = values.role || 'cashier';
    document.getElementById('userActive').checked = values.id ? Number(values.active) === 1 : true;
    new bootstrap.Modal(document.getElementById('userModal')).show();
}
document.querySelector('[data-add-user]')?.addEventListener('click', () => openUserModal(null));
document.querySelectorAll('[data-edit-user]').forEach((button) => button.addEventListener('click', () => openUserModal(JSON.parse(button.dataset.json))));
</script>
