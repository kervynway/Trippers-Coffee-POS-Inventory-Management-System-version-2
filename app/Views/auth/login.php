<div class="card login-card">
    <div class="card-body p-4 p-md-5">
        <div class="login-brand">
            <div class="brand-mark">T</div>
            <h4 class="mb-1">Trippers Coffee</h4>
            <div class="text-muted-small">POS & Inventory · Batangas</div>
        </div>

        <form method="post" action="<?= e(site_url('login')) ?>">
            <div class="mb-3">
                <label for="username" class="form-label">Username</label>
                <input id="username" name="username" class="form-control" value="<?= e(old('username')) ?>" autocomplete="username" required autofocus>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input id="password" name="password" type="password" class="form-control" autocomplete="current-password" required>
            </div>
            <button class="btn btn-primary w-100" type="submit">Sign in</button>
        </form>

        <div class="alert alert-light border mt-4 mb-0 small">
            <strong>Login accounts</strong><br>
            Owner: <code>admin / admin123</code><br>
            Barista: <code>cashier / cashier123</code><br>
            Five failed attempts lock an account for 15 minutes.
        </div>
    </div>
</div>
