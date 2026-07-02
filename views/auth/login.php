<?php $appUrl = rtrim($_ENV['APP_URL'] ?? '/kindfund/public', '/'); ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Kindfund — Sign In</title>
  <meta name="description" content="Kindfund ERP — Secure sign in">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root{
      --primary:#1E6FDF;--primary-dark:#1557B8;--primary-light:#EBF3FF;
      --danger:#DC2626;--danger-light:#FEE2E2;
      --success:#059669;
      --text:#0F172A;--muted:#64748B;--border:#E2E8F0;
    }
    *{box-sizing:border-box;margin:0;padding:0}
    html,body{height:100%}
    body{
      font-family:Inter,system-ui,-apple-system,sans-serif;
      background:linear-gradient(160deg,#091229 0%,#0f1e3a 60%,#1a1040 100%);
      display:flex;align-items:center;justify-content:center;
      min-height:100vh;color:var(--text);-webkit-font-smoothing:antialiased;
    }

    /* ── Card ── */
    .wrap{width:100%;max-width:1060px;border-radius:20px;overflow:hidden;display:flex;box-shadow:0 32px 80px rgba(2,6,23,.6);margin:20px}

    /* ── Auth panel ── */
    .auth{flex:0 0 420px;background:#fff;padding:48px;display:flex;flex-direction:column;gap:0}
    .brand{display:flex;align-items:center;gap:8px;margin-bottom:28px}
    .brand-icon{width:36px;height:36px;background:linear-gradient(135deg,#1E6FDF,#7C3AED);border-radius:9px;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:800;font-size:14px}
    .brand-name{font-size:17px;font-weight:800;color:var(--primary-dark)}
    h1{font-size:26px;font-weight:800;margin-bottom:6px}
    .sub{color:var(--muted);font-size:14px;margin-bottom:28px}

    /* ── Form fields ── */
    .fg{margin-bottom:18px}
    label{display:block;font-size:13px;font-weight:600;margin-bottom:7px;color:var(--text)}
    .field-wrap{position:relative}
    .field-icon{position:absolute;left:13px;top:50%;transform:translateY(-50%);color:#94A3B8;pointer-events:none;display:flex}
    .field-wrap input{
      width:100%;height:48px;
      padding:0 44px 0 42px;
      border:1.5px solid var(--border);border-radius:10px;
      background:#F9FAFB;font-size:14px;font-family:inherit;
      color:var(--text);font-weight:500;
      transition:border-color .18s,box-shadow .18s;
      -webkit-appearance:none;appearance:none;
    }
    .field-wrap input::placeholder{color:#94A3B8;font-weight:400}
    .field-wrap input:hover{border-color:#CBD5E1}
    .field-wrap input:focus{outline:none;border-color:var(--primary);background:#fff;box-shadow:0 0 0 3px var(--primary-light)}
    .field-wrap input.is-error{border-color:var(--danger);background:#fff}
    .field-wrap input.is-error:focus{box-shadow:0 0 0 3px var(--danger-light)}

    /* eye toggle */
    .eye-btn{position:absolute;right:0;top:0;height:100%;width:44px;background:none;border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;color:#94A3B8;border-radius:0 10px 10px 0;transition:color .15s}
    .eye-btn:hover{color:var(--primary)}

    .err{color:var(--danger);font-size:12px;margin-top:5px;min-height:16px;display:flex;align-items:center;gap:4px}
    .err:empty{display:none}

    /* ── Extras row ── */
    .extras{display:flex;align-items:center;justify-content:space-between;margin-bottom:22px}
    .remember{display:flex;align-items:center;gap:7px;font-size:13px;color:var(--muted);cursor:pointer;user-select:none}
    .remember input[type=checkbox]{width:16px;height:16px;accent-color:var(--primary);cursor:pointer}
    .forgot{font-size:13px;color:var(--primary);text-decoration:none;font-weight:600}
    .forgot:hover{text-decoration:underline}

    /* ── Submit button ── */
    .btn{
      display:flex;align-items:center;justify-content:center;gap:10px;
      width:100%;height:48px;border:none;border-radius:10px;
      background:linear-gradient(90deg,#1E6FDF,#1557B8);
      color:#fff;font-weight:700;font-size:15px;font-family:inherit;
      cursor:pointer;box-shadow:0 6px 20px rgba(30,111,223,.25);
      transition:opacity .15s,transform .1s;
    }
    .btn:hover:not(:disabled){opacity:.93}
    .btn:active:not(:disabled){transform:scale(.99)}
    .btn:disabled{opacity:.65;cursor:not-allowed}
    .spinner{width:17px;height:17px;border:2px solid rgba(255,255,255,.35);border-top-color:#fff;border-radius:50%;animation:spin .7s linear infinite;display:none;flex-shrink:0}
    @keyframes spin{to{transform:rotate(360deg)}}

    /* ── Alert banner ── */
    .alert{
      display:none;align-items:flex-start;gap:10px;
      padding:12px 14px;border-radius:9px;font-size:13px;font-weight:500;
      margin-bottom:16px;
    }
    .alert.error{background:var(--danger-light);color:var(--danger);border:1px solid #FECACA}
    .alert.success{background:#D1FAE5;color:var(--success);border:1px solid #6EE7B7}
    .alert.warning{background:#FEF3C7;color:#92400E;border:1px solid #FCD34D}
    .alert svg{flex-shrink:0;margin-top:1px}

    /* ── Secure note ── */
    .secure{display:flex;align-items:center;gap:8px;margin-top:18px;color:var(--muted);font-size:12px}
    .secure svg{flex-shrink:0;color:var(--primary)}

    /* ── Right image panel ── */
    .image{
      flex:1;min-height:400px;
      background:url('https://www.kindfund.com/design/kindfund_children.jpg') center/cover no-repeat;
      position:relative;display:flex;align-items:flex-end;padding:28px;
    }
    .image::before{content:'';position:absolute;inset:0;background:linear-gradient(180deg,rgba(6,10,27,.05),rgba(6,10,27,.5))}
    .image-card{position:relative;z-index:1;background:rgba(8,20,50,.5);backdrop-filter:blur(8px);padding:14px 18px;border-radius:12px;color:#fff;border:1px solid rgba(255,255,255,.1)}
    .image-card .ic-brand{font-weight:700;font-size:15px;margin-bottom:4px}
    .image-card .ic-text{font-size:13px;opacity:.85}

    /* ── Rate limit countdown ── */
    #countdown{font-weight:700;font-family:monospace}

    /* ── Responsive ── */
    @media(max-width:820px){
      .wrap{flex-direction:column;margin:12px}
      .auth{flex:none;width:100%;padding:28px 22px}
      .image{min-height:180px;padding:16px}
    }
  </style>
</head>
<body>

<div class="wrap" role="main">

  <!-- Auth panel -->
  <section class="auth" aria-label="Sign in">
    <div class="brand">
      <div class="brand-icon">KF</div>
      <span class="brand-name">Kindfund</span>
    </div>

    <h1>Welcome back</h1>
    <p class="sub">Sign in to your account to continue</p>

    <!-- Alert banner (errors, warnings) -->
    <div class="alert" id="alert" role="alert" aria-live="assertive">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" id="alert-icon"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
      <span id="alert-msg"></span>
    </div>

    <form id="loginForm" novalidate>

      <!-- Email -->
      <div class="fg">
        <label for="email">Email address</label>
        <div class="field-wrap">
          <span class="field-icon">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
          </span>
          <input id="email" name="email" type="email" inputmode="email"
            autocomplete="username" placeholder="you@kindfund.org"
            required aria-describedby="email-err" />
        </div>
        <div class="err" id="email-err" aria-live="polite"></div>
      </div>

      <!-- Password -->
      <div class="fg">
        <label for="password">Password</label>
        <div class="field-wrap">
          <span class="field-icon">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
          </span>
          <input id="password" name="password" type="password"
            autocomplete="current-password" placeholder="••••••••"
            required aria-describedby="pass-err" />
          <button type="button" class="eye-btn" id="eyeBtn" aria-label="Toggle password visibility" aria-pressed="false">
            <!-- eye open -->
            <svg id="eye-open" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            <!-- eye closed -->
            <svg id="eye-closed" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" style="display:none"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
          </button>
        </div>
        <div class="err" id="pass-err" aria-live="polite"></div>
      </div>

      <!-- Remember / Forgot -->
      <div class="extras">
        <label class="remember">
          <input type="checkbox" id="remember" name="remember">
          Remember me
        </label>
        <a class="forgot" href="<?= $appUrl ?>/reset-password">Forgot password?</a>
      </div>

      <!-- Submit -->
      <button id="loginBtn" class="btn" type="submit">
        <span id="loginTxt">Sign In</span>
        <span class="spinner" id="loginSpinner" role="status" aria-label="Signing in…"></span>
      </button>

    </form>

    <div class="secure">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
      <span>Secured with end-to-end encryption</span>
    </div>
  </section>

  <!-- Right image panel -->
  <aside class="image" aria-hidden="true">
    <div class="image-card">
      <div class="ic-brand">Kindfund ERP</div>
      <div class="ic-text">Empowering children. Strengthening futures.</div>
    </div>
  </aside>
</div>

<script>
(function () {
  'use strict';

  const API     = '<?= $appUrl ?>/api/v1';
  const BASE    = '<?= $appUrl ?>';

  // ── Elements ────────────────────────────────────────────────
  const form      = document.getElementById('loginForm');
  const emailEl   = document.getElementById('email');
  const passEl    = document.getElementById('password');
  const emailErr  = document.getElementById('email-err');
  const passErr   = document.getElementById('pass-err');
  const loginBtn  = document.getElementById('loginBtn');
  const loginTxt  = document.getElementById('loginTxt');
  const spinner   = document.getElementById('loginSpinner');
  const alert     = document.getElementById('alert');
  const alertMsg  = document.getElementById('alert-msg');
  const eyeBtn    = document.getElementById('eyeBtn');
  const eyeOpen   = document.getElementById('eye-open');
  const eyeClosed = document.getElementById('eye-closed');

  // ── Role → path map ─────────────────────────────────────────
  const ROLE_MAP = {
    'super_admin':    '/admin/dashboard',
    'director':       '/director/dashboard',
    'home_manager':   '/manager/dashboard',
    'finance_officer':'/finance/dashboard',
  };

  // ── FIX 1: Safe already-logged-in redirect ───────────────────
  // Only redirect if token exists AND is not obviously expired
  (function checkExistingSession() {
    const token = localStorage.getItem('kf_access_token');
    if (!token) return;
    try {
      // Decode JWT payload (base64 middle segment) — no verification needed here
      const parts = token.split('.');
      if (parts.length !== 3) { localStorage.clear(); return; }
      const payload = JSON.parse(atob(parts[1].replace(/-/g,'+').replace(/_/g,'/')));
      // Check expiry with 30s buffer
      if (!payload.exp || payload.exp < Math.floor(Date.now()/1000) + 30) {
        localStorage.clear(); return;
      }
      const user = JSON.parse(localStorage.getItem('kf_user') || '{}');
      const dest = ROLE_MAP[user.role] || '/dashboard';
      window.location.replace(BASE + dest);
    } catch (e) {
      // Corrupted data — clear and let login proceed
      localStorage.clear();
    }
  })();

  // ── FIX 2: Password toggle ───────────────────────────────────
  eyeBtn.addEventListener('click', function () {
    const show = passEl.type === 'password';
    passEl.type = show ? 'text' : 'password';
    eyeBtn.setAttribute('aria-pressed', String(show));
    eyeOpen.style.display  = show ? 'none'  : '';
    eyeClosed.style.display = show ? ''     : 'none';
    passEl.focus();
  });

  // ── Helpers ──────────────────────────────────────────────────
  function showAlert(msg, type) {
    alertMsg.textContent = msg;
    alert.className = 'alert ' + (type || 'error');
    alert.style.display = 'flex';
  }
  function clearAlert() {
    alert.style.display = 'none';
    alertMsg.textContent = '';
  }
  function setLoading(on) {
    loginBtn.disabled      = on;
    spinner.style.display  = on ? 'block' : 'none';
    loginTxt.style.opacity = on ? '0.4' : '1';
  }
  function fieldError(el, errEl, msg) {
    el.classList.add('is-error');
    errEl.textContent = msg;
  }
  function clearField(el, errEl) {
    el.classList.remove('is-error');
    errEl.textContent = '';
  }

  // ── FIX 3: Client-side rate limiting ─────────────────────────
  const RATE_KEY = 'kf_login_attempts';
  const RATE_MAX = 5;
  const RATE_WIN = 60 * 1000; // 1 minute window

  function checkRateLimit() {
    const raw = JSON.parse(localStorage.getItem(RATE_KEY) || '{"count":0,"reset":0}');
    const now = Date.now();
    if (now > raw.reset) { raw.count = 0; raw.reset = now + RATE_WIN; }
    raw.count++;
    localStorage.setItem(RATE_KEY, JSON.stringify(raw));
    if (raw.count > RATE_MAX) {
      const secs = Math.ceil((raw.reset - now) / 1000);
      return secs; // blocked — return seconds remaining
    }
    return 0;
  }

  function startCountdown(secs) {
    setLoading(true);
    let remaining = secs;
    loginTxt.innerHTML = 'Wait <span id="countdown">' + remaining + 's</span>';
    const iv = setInterval(function () {
      remaining--;
      const cd = document.getElementById('countdown');
      if (cd) cd.textContent = remaining + 's';
      if (remaining <= 0) {
        clearInterval(iv);
        loginTxt.textContent = 'Sign In';
        setLoading(false);
        clearAlert();
      }
    }, 1000);
  }

  // ── FIX 4: Clear field errors on input ──────────────────────
  emailEl.addEventListener('input', function() { clearField(emailEl, emailErr); clearAlert(); });
  passEl.addEventListener('input',  function() { clearField(passEl, passErr);   clearAlert(); });

  // ── Main submit handler ──────────────────────────────────────
  form.addEventListener('submit', async function (e) {
    e.preventDefault();
    clearAlert();
    clearField(emailEl, emailErr);
    clearField(passEl, passErr);

    const email    = emailEl.value.trim();
    const password = passEl.value;

    // Client validation
    let hasError = false;
    if (!email) {
      fieldError(emailEl, emailErr, 'Email is required');
      hasError = true;
    } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      fieldError(emailEl, emailErr, 'Enter a valid email address');
      hasError = true;
    }
    if (!password) {
      fieldError(passEl, passErr, 'Password is required');
      hasError = true;
    }
    if (hasError) return;

    // FIX 3: client-side rate limit check
    const blocked = checkRateLimit();
    if (blocked) {
      showAlert('Too many attempts. Please wait ' + blocked + ' seconds.', 'warning');
      startCountdown(blocked);
      return;
    }

    setLoading(true);

    try {
      const res = await fetch(API + '/auth/login', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({ email, password }),
      });

      let data;
      try {
        data = await res.json();
      } catch (_) {
        // Non-JSON response (e.g. 500 HTML error page)
        throw new Error('Server returned an unexpected response (HTTP ' + res.status + ')');
      }

      // FIX 5: Handle all HTTP error statuses properly
      if (!data.success) {
        setLoading(false);
        const msg = data.message || 'Invalid credentials. Please try again.';

        if (res.status === 423) {
          // Locked account — show warning + countdown from server message
          const mins = msg.match(/(\d+)\s*minute/);
          showAlert(msg, 'warning');
          if (mins) startCountdown(parseInt(mins[1]) * 60);
        } else if (res.status === 422) {
          // Validation errors
          if (data.errors?.email)    fieldError(emailEl, emailErr, data.errors.email[0]);
          if (data.errors?.password) fieldError(passEl, passErr,   data.errors.password[0]);
          if (!data.errors) showAlert(msg, 'error');
        } else if (res.status === 401) {
          fieldError(emailEl, emailErr, ' '); // highlight field
          fieldError(passEl, passErr, ' ');
          showAlert('Incorrect email or password.', 'error');
        } else {
          showAlert(msg, 'error');
        }
        return;
      }

      // ── Success ──────────────────────────────────────────────
      const d = data.data;

      // Reset rate limit on success
      localStorage.removeItem(RATE_KEY);

      // Persist auth data
      localStorage.setItem('kf_access_token',  d.access_token);
      localStorage.setItem('kf_refresh_token', d.refresh_token);
      localStorage.setItem('kf_user',          JSON.stringify(d.user));

      // FIX 2: Handle must_change_password
      if (d.user?.must_change_password) {
        showAlert('Your password has expired. Please change it now.', 'warning');
        setTimeout(function () {
          window.location.href = BASE + '/reset-password';
        }, 1200);
        return;
      }

      // Redirect — server-provided path takes priority
      const dest = d.redirect_to || ROLE_MAP[d.user?.role] || '/dashboard';
      showAlert('Signed in successfully!', 'success');

      // Small delay so success flash is visible
      setTimeout(function () {
        window.location.href = BASE + dest;
      }, 400);

    } catch (err) {
      // FIX 6: True network / parse errors
      setLoading(false);
      showAlert(err.message || 'Unable to connect. Check your internet connection.', 'error');
    }
  });

  // Auto-focus email field
  emailEl.focus();

})();
</script>
</body>
</html>
