/* =========================================================
   LOVRA - AUTENTIKASI (LOGIN, LOGOUT & PENJAGA SESI)
   ========================================================= */
(function () {
  const app = window.LOVRA;
  const state = app.state;
  const $ = id => document.getElementById(id);

  app.getUserRole = function () {
    return String(state.currentUser?.role || 'viewer').toLowerCase();
  };

  app.canControlValve = function () {
    const role = app.getUserRole();
    return role === 'admin' || role === 'operator';
  };

  app.canEditSettings = function () {
    return app.getUserRole() === 'admin';
  };

  app.canManageAlerts = function () {
    const role = app.getUserRole();
    return role === 'admin' || role === 'operator';
  };

  app.applyRolePermissions = function () {
    const canOperate = app.canControlValve();
    const isAdmin = app.canEditSettings();

    document.querySelectorAll('[data-tab="riwayat"]').forEach(el => {
      el.style.display = canOperate ? '' : 'none';
    });
    document.querySelectorAll('[data-tab="pengaturan"]').forEach(el => {
      el.style.display = isAdmin ? '' : 'none';
    });

    const headerSettingsBtn = $('header-settings-btn');
    if (headerSettingsBtn) {
      headerSettingsBtn.style.display = isAdmin ? '' : 'none';
    }
  };

  app.checkSession = async function () {
    const result = await app.apiGet('auth.php', { action: 'me' });
    const data = result.data || {};
    if (data.authenticated && data.user) {
      state.currentUser = data.user;
      return data.user;
    }
    state.currentUser = null;
    return null;
  };

  window.logoutUser = async function () {
    try {
      await app.apiPost('auth.php', { action: 'logout' });
    } catch (error) {
      console.warn('logoutUser:', error);
    } finally {
      state.currentUser = null;
      window.location.replace('login.php');
    }
  };

  window.togglePasswordVisibility = function () {
    const input = $('login-password');
    const btn = $('toggle-password-btn');
    if (!input) return;
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    if (btn) btn.textContent = show ? 'Sembunyikan' : 'Lihat';
  };

  window.fillDemoAccount = function (email, password) {
    if ($('login-email')) $('login-email').value = email;
    if ($('login-password')) $('login-password').value = password;
  };

  window.handleLoginSubmit = async function (event) {
    event.preventDefault();
    const emailEl = $('login-email');
    const passEl = $('login-password');
    const errBox = $('login-error');
    const submitBtn = $('login-submit-btn');

    if (errBox) {
      errBox.style.display = 'none';
      errBox.textContent = '';
    }

    const email = emailEl ? emailEl.value.trim() : '';
    const password = passEl ? passEl.value : '';

    if (!email || !password) {
      if (errBox) {
        errBox.textContent = 'Email dan password wajib diisi.';
        errBox.style.display = 'block';
      }
      return;
    }

    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.textContent = 'Memproses...';
    }

    try {
      await app.apiPost('auth.php', {
        action: 'login',
        email,
        password
      });
      window.location.replace('Index.php');
    } catch (error) {
      if (errBox) {
        errBox.textContent = error.message || 'Login gagal. Periksa email dan password.';
        errBox.style.display = 'block';
      }
    } finally {
      if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Masuk ke Dashboard';
      }
    }
  };

  document.addEventListener('DOMContentLoaded', async function () {
    const loginForm = $('login-form');
    if (!loginForm) return;

    try {
      const user = await app.checkSession();
      if (user) {
        window.location.replace('Index.php');
      }
    } catch (error) {
      console.info('Sesi belum aktif:', error.message);
    }
  });
})();
