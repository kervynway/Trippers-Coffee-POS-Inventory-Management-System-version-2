<div class="login-screen">
    <section class="login-story" aria-label="Trippers Coffee">
        <div class="login-story-brand">
            <span class="brand-mark">T</span>
            <span>TRIPPERS <strong>COFFEE</strong></span>
        </div>
        <div class="login-story-copy">
            <div class="login-eyebrow">YOUR DAILY COFFEE COMPANION</div>
            <h1>Good coffee.<br><em>Good work.</em></h1>
            <p>A welcoming place to serve guests, support your team, and keep every shift running smoothly.</p>
        </div>
        <div class="login-story-footer"><span></span> TRIPPERS COFFEE <b>·</b> POINT OF SALE</div>
    </section>

    <section class="login-panel">
        <div class="login-card">
            <div class="login-eyebrow">TEAM ACCESS</div>
            <h2>Sign in</h2>
            <p class="login-intro">Use the account provided by your administrator.</p>

            <form method="post" action="<?= e(site_url('login')) ?>">
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <input id="username" name="username" class="form-control" value="<?= e(old('username')) ?>" autocomplete="username" required autofocus>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input id="password" name="password" type="password" class="form-control" autocomplete="current-password" required>
                </div>
                <button class="btn login-submit w-100" type="submit">
                    <span>Continue to workspace</span><span aria-hidden="true">→</span>
                </button>
            </form>

            <div class="login-security">Secure staff access · Authorized team members only</div>
            <div class="login-copyright">© <?= date('Y') ?> Trippers Coffee</div>
        </div>
    </section>
</div>
