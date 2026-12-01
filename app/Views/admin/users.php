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
                <div class="col-12">
                    <label class="form-label" for="userPassword">Password</label>
                    <div class="password-wrap">
                        <input class="form-control" id="userPassword" name="password" type="password" placeholder="Required for new users; blank keeps current" autocomplete="new-password">
                        <button type="button" class="password-toggle" data-password-toggle="userPassword" aria-label="Show password" aria-pressed="false">
                            <svg class="icon-eye" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.062 12.348a1 1 0 0 1 0-.696C3.423 8.249 7.36 5.5 12 5.5c4.638 0 8.573 2.748 9.938 6.152a1 1 0 0 1 0 .696C20.577 15.751 16.64 18.5 12 18.5c-4.638 0-8.573-2.748-9.938-6.152"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="icon-eye-off" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.733 5.076A10.744 10.744 0 0 1 12 5c4.638 0 8.573 2.748 9.938 6.152a1 1 0 0 1 0 .696 10.73 10.73 0 0 1-1.525 2.83"/><path d="M14.32 14.32a3 3 0 0 1-4.245-4.245"/><path d="M6.61 6.61A10.727 10.727 0 0 0 2.062 11.652a1 1 0 0 0 0 .696c1.365 3.404 5.3 6.152 9.938 6.152 1.59 0 3.097-.323 4.44-.905"/><line x1="2" x2="22" y1="2" y2="22"/></svg>
                        </button>
                    </div>
                </div>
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
