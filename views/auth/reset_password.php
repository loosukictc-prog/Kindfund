<?php $appUrl = rtrim($_ENV['APP_URL'] ?? '/kindfund/public', '/'); ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Reset Password — Kindfund</title>
    <meta name="description" content="Kindfund ERP — Reset your password">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #1E6FDF; --primary-600: #1557B8; --primary-100: #EBF3FF;
            --bg: #F6F9FF; --card: #FFFFFF; --muted: #64748B; --text: #0F172A; --radius: 14px;
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        html, body { height: 100%; }
        body {
            font-family: Inter, system-ui, -apple-system, sans-serif;
            background: linear-gradient(180deg, #091229 0%, #0f1e3a 100%);
            display: flex; align-items: center; justify-content: center;
            min-height: 100vh; color: var(--text); -webkit-font-smoothing: antialiased;
        }
        .container {
            width: 100%; max-width: 440px;
            background: var(--card); border-radius: 20px;
            padding: 48px; box-shadow: 0 30px 80px rgba(2,6,23,0.5);
        }
        .brand { font-weight: 700; font-size: 18px; color: var(--primary-600); margin-bottom: 24px; }
        .step { display: none; }
        .step.active { display: block; }
        h2 { font-size: 24px; font-weight: 800; margin-bottom: 6px; }
        p.sub { font-size: 14px; color: var(--muted); margin-bottom: 24px; }
        .form-group { margin-bottom: 18px; }
        label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 8px; color: var(--text); }
        .input-wrap { position: relative; }
        .input-wrap svg { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #98A2B3; pointer-events: none; }
        input[type="email"], input[type="password"], input[type="text"] {
            width: 100%; height: 50px; padding: 14px 14px 14px 44px;
            border-radius: 10px; border: 1.5px solid #E2E8F0;
            background: #F9FAFB; font-size: 14px; color: var(--text);
            font-family: inherit; transition: border-color .15s, box-shadow .15s;
        }
        input:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px var(--primary-100); background: #fff; }
        .toggle-pw {
            position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
            background: none; border: none; color: #94A3B8; cursor: pointer;
            width: 36px; height: 36px; display: flex; align-items: center; justify-content: center;
            border-radius: 6px;
        }
        .error-text { font-size: 12px; color: #B91C1C; margin-top: 6px; min-height: 16px; }
        .success-box {
            background: #D1FAE5; color: #065F46; border-radius: 8px;
            padding: 14px 16px; font-size: 13px; margin-bottom: 16px; display: none;
        }
        .btn {
            display: flex; align-items: center; justify-content: center; gap: 10px;
            width: 100%; padding: 14px; border-radius: 10px; border: none;
            background: linear-gradient(90deg, var(--primary), var(--primary-600));
            color: #fff; font-weight: 700; font-size: 15px; cursor: pointer;
            box-shadow: 0 8px 30px rgba(30,111,223,.2); transition: opacity .15s;
            font-family: inherit;
        }
        .btn:disabled { opacity: .65; cursor: not-allowed; }
        .btn-ghost {
            display: block; text-align: center; margin-top: 14px;
            font-size: 13px; color: var(--muted); cursor: pointer;
            background: none; border: none; font-family: inherit; width: 100%;
        }
        .btn-ghost:hover { color: var(--primary); }
        .spinner {
            width: 16px; height: 16px; border: 2px solid rgba(255,255,255,.3);
            border-top-color: #fff; border-radius: 50%;
            animation: spin .7s linear infinite; display: none;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
        .back-link {
            display: inline-flex; align-items: center; gap: 6px;
            font-size: 13px; color: var(--muted); text-decoration: none;
            margin-bottom: 20px; transition: color .15s;
        }
        .back-link:hover { color: var(--primary); }
        .strength-bar { height: 4px; border-radius: 2px; margin-top: 8px; background: #E2E8F0; overflow: hidden; }
        .strength-fill { height: 100%; border-radius: 2px; width: 0; transition: width .3s, background .3s; }
    </style>
</head>
<body>
<div class="container">
    <div class="brand">Kindfund</div>

    <!-- Step 1: Request reset link -->
    <div class="step active" id="step1">
        <a href="<?= $appUrl ?>/login" class="back-link">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="15 18 9 12 15 6"/></svg>
            Back to sign in
        </a>
        <h2>Forgot password?</h2>
        <p class="sub">Enter your email and we'll send a reset link.</p>

        <div id="step1Success" class="success-box"></div>

        <div class="form-group">
            <label for="resetEmail">Email address</label>
            <div class="input-wrap">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8"/><rect x="2" y="4" width="20" height="16" rx="2"/></svg>
                <input id="resetEmail" type="email" placeholder="you@mail.com" autocomplete="email" />
            </div>
            <div id="resetEmailErr" class="error-text"></div>
        </div>

        <button class="btn" id="sendLinkBtn" type="button">
            <span id="sendLinkTxt">Send Reset Link</span>
            <span class="spinner" id="sendLinkSpinner"></span>
        </button>

        <button class="btn-ghost" onclick="window.location.href='<?= $appUrl ?>/login'">Return to sign in</button>
    </div>

    <!-- Step 2: Enter new password (token in URL) -->
    <div class="step" id="step2">
        <h2>Set new password</h2>
        <p class="sub">Choose a strong password for your account.</p>

        <div id="step2Error" class="error-text" style="margin-bottom:14px;font-size:13px;"></div>

        <div class="form-group">
            <label for="newPwd">New password</label>
            <div class="input-wrap">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                <input id="newPwd" type="password" placeholder="Min. 8 characters" autocomplete="new-password" />
                <button class="toggle-pw" type="button" id="eyeBtn1" aria-label="Toggle visibility">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
            </div>
            <div class="strength-bar"><div class="strength-fill" id="strengthFill"></div></div>
            <div id="newPwdErr" class="error-text"></div>
        </div>

        <div class="form-group">
            <label for="confirmPwd">Confirm new password</label>
            <div class="input-wrap">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                <input id="confirmPwd" type="password" placeholder="Repeat password" autocomplete="new-password" />
            </div>
            <div id="confirmPwdErr" class="error-text"></div>
        </div>

        <button class="btn" id="resetBtn" type="button">
            <span id="resetTxt">Reset Password</span>
            <span class="spinner" id="resetSpinner"></span>
        </button>
    </div>

    <!-- Step 3: Success -->
    <div class="step" id="step3">
        <div style="text-align:center;padding:20px 0;">
            <div style="font-size:48px;margin-bottom:16px;">✅</div>
            <h2>Password updated</h2>
            <p class="sub" style="margin-bottom:24px;">Your password has been reset. You can now sign in with your new password.</p>
            <button class="btn" onclick="window.location.href='<?= $appUrl ?>/login'">Go to Sign In</button>
        </div>
    </div>

</div>

<script>
(function () {
    const API = '<?= $appUrl ?>/api/v1';

    // Detect token in URL query string
    const urlParams = new URLSearchParams(window.location.search);
    const resetToken = urlParams.get('token');
    if (resetToken) {
        document.getElementById('step1').classList.remove('active');
        document.getElementById('step2').classList.add('active');
    }

    // ── Step 1: Send reset link ───────────────────────────────
    document.getElementById('sendLinkBtn').addEventListener('click', async () => {
        const email = document.getElementById('resetEmail').value.trim();
        const errEl = document.getElementById('resetEmailErr');
        errEl.textContent = '';
        if (!email) { errEl.textContent = 'Please enter your email.'; return; }

        const btn = document.getElementById('sendLinkBtn');
        const txt = document.getElementById('sendLinkTxt');
        const spin = document.getElementById('sendLinkSpinner');
        btn.disabled = true; txt.style.opacity = '.4'; spin.style.display = 'inline-block';

        try {
            // NOTE: password reset email endpoint — implement as needed
            const res = await fetch(API + '/auth/forgot-password', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ email }),
            });
            const j = await res.json();
            // Show success regardless (security: don't confirm email existence)
            const box = document.getElementById('step1Success');
            box.style.display = 'block';
            box.textContent = 'If that email exists, a reset link has been sent. Please check your inbox.';
            document.getElementById('resetEmail').value = '';
        } catch (e) {
            errEl.textContent = 'Network error. Please try again.';
        } finally {
            btn.disabled = false; txt.style.opacity = '1'; spin.style.display = 'none';
        }
    });

    // ── Password strength indicator ───────────────────────────
    document.getElementById('newPwd').addEventListener('input', function () {
        const v = this.value;
        let score = 0;
        if (v.length >= 8)  score++;
        if (/[A-Z]/.test(v)) score++;
        if (/[0-9]/.test(v)) score++;
        if (/[^A-Za-z0-9]/.test(v)) score++;
        const colors = ['#DC2626', '#D97706', '#2563EB', '#059669'];
        const fill = document.getElementById('strengthFill');
        fill.style.width = (score * 25) + '%';
        fill.style.background = colors[score - 1] || '#E2E8F0';
    });

    // ── Toggle password visibility ────────────────────────────
    document.getElementById('eyeBtn1').addEventListener('click', function () {
        const input = document.getElementById('newPwd');
        input.type = input.type === 'password' ? 'text' : 'password';
    });

    // ── Step 2: Reset password ────────────────────────────────
    document.getElementById('resetBtn').addEventListener('click', async () => {
        const newPwd     = document.getElementById('newPwd').value;
        const confirmPwd = document.getElementById('confirmPwd').value;
        const newErr     = document.getElementById('newPwdErr');
        const conErr     = document.getElementById('confirmPwdErr');
        const errBox     = document.getElementById('step2Error');
        newErr.textContent = conErr.textContent = errBox.textContent = '';

        if (newPwd.length < 8) { newErr.textContent = 'Password must be at least 8 characters.'; return; }
        if (newPwd !== confirmPwd) { conErr.textContent = 'Passwords do not match.'; return; }

        const btn = document.getElementById('resetBtn');
        const txt = document.getElementById('resetTxt');
        const spin = document.getElementById('resetSpinner');
        btn.disabled = true; txt.style.opacity = '.4'; spin.style.display = 'inline-block';

        try {
            const res = await fetch(API + '/auth/reset-password', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ token: resetToken, password: newPwd, password_confirmation: confirmPwd }),
            });
            const j = await res.json();
            if (!res.ok || !j.success) {
                errBox.textContent = j.message || 'Reset failed. The link may have expired.';
                btn.disabled = false; txt.style.opacity = '1'; spin.style.display = 'none';
                return;
            }
            // Show success step
            document.getElementById('step2').classList.remove('active');
            document.getElementById('step3').classList.add('active');
        } catch (e) {
            errBox.textContent = 'Network error. Please try again.';
            btn.disabled = false; txt.style.opacity = '1'; spin.style.display = 'none';
        }
    });
})();
</script>
</body>
</html>
