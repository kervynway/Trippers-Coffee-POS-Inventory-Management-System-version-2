<div class="login-screen">
    <section class="login-story" aria-label="Trippers Coffee">
        <div class="login-story-brand">
            <span class="brand-mark" aria-hidden="true"><img src="<?= e(site_url('assets/images/coffee-beans-left.svg')) ?>" alt=""></span>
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
        <button class="login-theme-toggle" type="button" data-theme-toggle aria-label="Switch to dark mode" aria-pressed="false" title="Switch to dark mode">
            <svg class="login-icon-sun" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
            <svg class="login-icon-moon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
        </button>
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
                    <div class="password-wrap">
                        <input id="password" name="password" type="password" class="form-control" autocomplete="current-password" required>
                        <button type="button" class="password-toggle" data-password-toggle="password" aria-label="Show password" aria-pressed="false">
                            <svg class="icon-eye" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.062 12.348a1 1 0 0 1 0-.696C3.423 8.249 7.36 5.5 12 5.5c4.638 0 8.573 2.748 9.938 6.152a1 1 0 0 1 0 .696C20.577 15.751 16.64 18.5 12 18.5c-4.638 0-8.573-2.748-9.938-6.152"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="icon-eye-off" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.733 5.076A10.744 10.744 0 0 1 12 5c4.638 0 8.573 2.748 9.938 6.152a1 1 0 0 1 0 .696 10.73 10.73 0 0 1-1.525 2.83"/><path d="M14.32 14.32a3 3 0 0 1-4.245-4.245"/><path d="M6.61 6.61A10.727 10.727 0 0 0 2.062 11.652a1 1 0 0 0 0 .696c1.365 3.404 5.3 6.152 9.938 6.152 1.59 0 3.097-.323 4.44-.905"/><line x1="2" x2="22" y1="2" y2="22"/></svg>
                        </button>
                    </div>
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
