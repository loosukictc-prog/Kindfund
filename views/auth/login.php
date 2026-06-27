<?php $appUrl = rtrim($_ENV['APP_URL'] ?? '/kindfund/public', '/'); ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Kindfund — Welcome back</title>
  <meta name="description" content="Kindfund ERP — Secure sign in">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
  <style>
    /* Reset & globals */
    :root{
      --primary:#1E6FDF;--primary-600:#1557B8;--primary-100:#EBF3FF;
      --bg:#F6F9FF;--card:#FFFFFF;--muted:#64748B;--text:#0F172A;--radius:14px;
      --glass: rgba(255,255,255,0.6);
    }
    html,body{height:100%;width:100%;}
    *{box-sizing:border-box}
    body{margin:0;font-family:Inter,system-ui,-apple-system,"Segoe UI",Roboto,Helvetica,Arial; background:linear-gradient(180deg,#091229 0%,#0f1e3a 100%);display:flex;align-items:center;justify-content:center;min-height:100vh;color:var(--text);-webkit-font-smoothing:antialiased;overflow-x:hidden}

    /* Layout */
    .container{width:100%;max-width:1100px;border-radius:20px;overflow:hidden;display:flex;box-shadow:0 30px 80px rgba(2,6,23,0.6)}

    /* Left: auth panel */
    .auth-panel{flex:0 0 420px;background:var(--card);padding:48px;display:flex;flex-direction:column;gap:18px}
    .brand{font-weight:700;font-size:20px;color:var(--primary-600);letter-spacing:.2px}
    .title{font-size:28px;font-weight:800;margin-top:6px}
    .subtitle{color:var(--muted);font-size:14px;margin-bottom:6px}

    /* Form */
    .form{margin-top:6px}
    .form-group{margin-bottom:18px}
    label{display:block;font-size:13px;font-weight:600;margin-bottom:10px;color:var(--text);letter-spacing:0.1px}
    /* Inputs: modern SaaS-style fields */
    input[type="email"],input[type="password"],input[type="text"]{
      width:100%;
      height:50px; /* consistent taller inputs */
      padding:14px 48px 14px 44px; /* reserve space for icons */
      border-radius:12px;
      border:1px solid rgba(14,43,77,0.06); /* subtle border */
      background:#F9FAFB; /* light field background */
      font-size:15px;color:var(--text);font-weight:500;line-height:20px;
      transition:box-shadow .18s, border-color .18s, transform .08s;
      -webkit-appearance:none;appearance:none;
      box-shadow:none;
    }
    /* Placeholder styling */
    input::placeholder{color:#98A2B3;opacity:1;font-size:15px;font-weight:500}
    .input-icon{position:relative}
    .input-icon svg{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#98A2B3;width:18px;height:18px;pointer-events:none}
    /* Hover and focus */
    input:hover{border-color:rgba(14,43,77,0.12)}
    input:focus{outline:none;border-color:var(--primary);box-shadow:0 8px 30px rgba(30,111,223,0.12);transform:translateZ(0)}
    .password-row{position:relative}
    /* Eye button inside input */
    .toggle-pw{position:absolute;right:10px;top:50%;transform:translateY(-50%);background:transparent;border:0;padding:6px;cursor:pointer;color:#64748B;display:inline-flex;align-items:center;justify-content:center;width:38px;height:38px;border-radius:8px}
    .toggle-pw svg{width:18px;height:18px}
    .error-text{color:#b91c1c;font-size:13px;margin-top:8px;min-height:18px}

    /* Better checkbox visuals using accent-color when supported */
    input[type="checkbox"]{width:18px;height:18px;margin:0;vertical-align:middle;accent-color:var(--primary-600);}

    .actions{display:flex;align-items:center;justify-content:space-between;margin-top:6px}
    .actions .remember{display:flex;align-items:center;gap:8px;color:var(--muted);font-size:14px}
    .forgot{font-size:14px;color:var(--primary);text-decoration:none}

    .btn{display:inline-flex;align-items:center;justify-content:center;gap:10px;width:100%;padding:14px;border-radius:10px;border:0;background:linear-gradient(90deg,var(--primary),var(--primary-600));color:white;font-weight:700;font-size:15px;cursor:pointer;box-shadow:0 8px 30px rgba(30,111,223,.18);transition:transform .12s}
    .btn:active{transform:translateY(0)}
    .btn:disabled{opacity:.7;cursor:not-allowed}
    .spinner{width:18px;height:18px;border:2px solid rgba(255,255,255,.3);border-top-color:#fff;border-radius:50%;animation:spin .8s linear infinite;display:none}
    @keyframes spin{to{transform:rotate(360deg)}}

    /* Security note */
    .secure-note{display:flex;align-items:center;gap:10px;margin-top:14px;color:var(--muted);font-size:13px}
    .secure-note svg{color:var(--primary-600)}

    /* Right: image panel */
    .image-panel{flex:1;min-height:420px;background-image:url('http://www.kindfund.com/design/kindfund_children.jpg');background-size:cover;background-position:center;position:relative;padding:32px;display:flex;flex-direction:column;justify-content:flex-end}
    .image-overlay{position:absolute;inset:0;background:linear-gradient(180deg,rgba(6,10,27,0.06),rgba(6,10,27,0.35));}
    .info-card{position:relative;z-index:2;max-width:360px;background:linear-gradient(180deg,rgba(8,20,50,0.55),rgba(8,20,50,0.38));backdrop-filter:blur(6px);padding:14px 18px;border-radius:12px;color:#fff;box-shadow:0 20px 60px rgba(2,6,23,0.45);align-self:flex-end;margin:18px}
    .info-card .brand{color:#fff;font-weight:700}
    .info-card .text{opacity:.95;font-size:13px;margin-top:6px}

    /* Rounded corners for image panel on desktop */
    .image-panel:before{content:'';position:absolute;inset:0;border-radius:0 20px 20px 0;pointer-events:none}

    /* Responsive */
    @media (max-width:980px){
      .container{max-width:900px}
      .auth-panel{flex:0 0 420px}
    }
    @media (max-width:820px){
      .container{flex-direction:column;border-radius:16px}
      .auth-panel{order:0;width:100%;padding:20px}
      .image-panel{order:1;min-height:260px;padding:18px}
      .image-panel .info-card{max-width:unset;align-self:center;margin:12px}
      .title{font-size:22px}
      input[type="email"],input[type="password"]{padding:12px 44px 12px 44px;font-size:15px}
      .toggle-pw{right:6px}
    }
    @media (max-width:420px){
      .auth-panel{padding:14px}
      .brand{font-size:16px}
      .title{font-size:20px}
      .btn{padding:12px;font-size:15px}
      input[type="email"],input[type="password"]{padding:12px 44px 12px 44px}
    }
  </style>
</head>
<body>

  <div class="container" role="main">
    <section class="auth-panel" aria-labelledby="signin-title">
      <div>
        <div class="brand">Kindfund</div>
        <h1 id="signin-title" class="title">Welcome back</h1>
        <p class="subtitle">Sign in to your account</p>
      </div>

      <form id="loginForm" class="form" novalidate>
          <div class="form-group input-icon">
            <label for="email">Email</label>
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" width="18" height="18"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8"/></svg>
            <input id="email" name="email" type="email" inputmode="email" autocomplete="username" placeholder="Username" required aria-describedby="emailErr" />
            <div class="muted" style="font-size:12px;margin-top:6px">Use your email (e.g., you@mail.com)</div>
            <div id="emailErr" class="error-text" aria-live="polite"></div>
          </div>

        <div class="form-group password-row input-icon">
          <label for="password">Password</label>
          <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" width="18" height="18"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"/></svg>
          <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Password" required aria-describedby="passErr" />
          <button type="button" aria-label="Toggle password visibility" id="eyeBtn" class="toggle-pw">
            <svg id="eyeOpen" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12s3.5-7.5 9.5-7.5S21.5 12 21.5 12s-3.5 7.5-9.5 7.5S2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3" stroke-width="1.2"/></svg>
            <svg id="eyeClosed" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" style="display:none"><path stroke-linecap="round" stroke-linejoin="round" d="M17.94 17.94A10.94 10.94 0 0112 20.5c-6 0-9.5-6.5-9.5-6.5a18.9 18.9 0 014.07-4.65M3 3l18 18"/></svg>
          </button>
          <div id="passErr" class="error-text" aria-live="polite"></div>
        </div>

        <div class="actions">
          <label class="remember"><input type="checkbox" id="remember" name="remember"> Remember me</label>
          <a class="forgot" href="<?= $appUrl ?>/reset-password">Forgot password?</a>
        </div>

        <div style="margin-top:14px;">
          <button id="loginBtn" class="btn" type="submit">
            <span id="loginTxt">Sign In</span>
            <span class="spinner" id="loginSpinner" role="status" aria-hidden="true"></span>
          </button>
        </div>

        <div id="formError" class="error-text" aria-live="polite"></div>

        <div class="secure-note" aria-hidden="false">
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M12 17a2 2 0 100-4 2 2 0 000 4z"/><path stroke-linecap="round" stroke-linejoin="round" d="M7 10V8a5 5 0 0110 0v2"/></svg>
          <div>Session protected — your data is encrypted</div>
        </div>
      </form>
    </section>

    <aside class="image-panel" aria-hidden="true">
      <div class="image-overlay"></div>
      <div class="info-card">
        <div class="brand">Kindfund</div>
        <div class="text">Empowering children. Strengthening futures.</div>
      </div>
    </aside>
  </div>

  <script>
    const API = '<?= $appUrl ?>/api/v1';

    // Elements
    const eyeBtn = document.getElementById('eyeBtn');
    const pwd = document.getElementById('password');
    const loginForm = document.getElementById('loginForm');
    const loginBtn = document.getElementById('loginBtn');
    const loginTxt = document.getElementById('loginTxt');
    const spinner = document.getElementById('loginSpinner');
    const emailErr = document.getElementById('emailErr');
    const passErr = document.getElementById('passErr');
    const formError = document.getElementById('formError');

    // Toggle password visibility with icon swap
    const eyeOpen = document.getElementById('eyeOpen');
    const eyeClosed = document.getElementById('eyeClosed');
    eyeBtn.addEventListener('click', () => {
      const isPwd = pwd.type === 'password';
      pwd.type = isPwd ? 'text' : 'password';
      eyeBtn.setAttribute('aria-pressed', String(isPwd));
      if (isPwd) { eyeOpen.style.display = 'none'; eyeClosed.style.display = 'block'; }
      else { eyeOpen.style.display = 'block'; eyeClosed.style.display = 'none'; }
    });

    // Prevent redirect if already logged in — send to role-specific dashboard
    (function() {
      if (!localStorage.getItem('kf_access_token')) return;
      try {
        const u = JSON.parse(localStorage.getItem('kf_user') || '{}');
        const roleMap = {
          'director':       '/director/dashboard',
          'home_manager':   '/manager/dashboard',
          'super_admin':    '/admin/dashboard',
          'finance_officer':'/finance/dashboard',
        };
        window.location.href = '<?= $appUrl ?>' + (roleMap[u.role] || '/dashboard');
      } catch(e) {
        window.location.href = '<?= $appUrl ?>/dashboard';
      }
    })();

    // Submit handler
    loginForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      emailErr.textContent = '';
      passErr.textContent = '';
      formError.textContent = '';

      const email = document.getElementById('email').value.trim();
      const password = pwd.value;

      if (!email) { emailErr.textContent = 'Please enter your email'; document.getElementById('email').focus(); return; }
      if (!password) { passErr.textContent = 'Please enter your password'; pwd.focus(); return; }

      // UI loading
      loginBtn.disabled = true; spinner.style.display = 'inline-block'; loginTxt.style.opacity = '0.35';

      try {
        const res = await fetch(`${API}/auth/login`, {
          method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({email, password})
        });
        const data = await res.json();
        if (!data.success) {
          formError.textContent = data.message || 'Invalid credentials';
          loginBtn.disabled = false; spinner.style.display = 'none'; loginTxt.style.opacity = '1';
          return;
        }

        // Persist tokens
        localStorage.setItem('kf_access_token', data.data.access_token);
        localStorage.setItem('kf_refresh_token', data.data.refresh_token);
        localStorage.setItem('kf_user', JSON.stringify(data.data.user));

        // Use server-provided role-specific redirect
        const roleMap = {
          'director':       '/director/dashboard',
          'home_manager':   '/manager/dashboard',
          'super_admin':    '/admin/dashboard',
          'finance_officer':'/finance/dashboard',
        };
        const redirectPath = data.data.redirect_to
          || roleMap[data.data.user?.role]
          || '/dashboard';
        window.location.href = '<?= $appUrl ?>' + redirectPath;
      } catch (err) {
        formError.textContent = 'Network error. Please try again.';
        loginBtn.disabled = false; spinner.style.display = 'none'; loginTxt.style.opacity = '1';
      }
    });
  </script>
</body>
</html>
