const Auth = (() => {
  const STORAGE_KEY = 'welwitshia_user';

  function getUser() {
    const raw = localStorage.getItem(STORAGE_KEY);
    return raw ? JSON.parse(raw) : null;
  }

  function setUser(user) {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(user));
  }

  function clearUser() {
    localStorage.removeItem(STORAGE_KEY);
  }

  function normalizeName(value) {
    if (!value) return 'Usuário';
    return value.trim() || 'Usuário';
  }

  function login(role, name, email, redirectPage) {
    const normalized = normalizeName(name) || (email ? email.split('@')[0] : 'Usuário');
    setUser({ role, name: normalized, email });
    const nextPage = redirectPage
      || (role === 'admin' ? 'admin/dashboard.html' : 'candidato/dashboard.html');
    window.location.href = nextPage;
  }

  function logout(relativePath = 'login.html') {
    clearUser();
    window.location.href = relativePath;
  }

  function requireRole(requiredRole, redirectPath = 'login.html') {
    const user = getUser();
    if (!user || user.role !== requiredRole) {
      window.location.href = redirectPath;
      return false;
    }
    return true;
  }

  function setUserName(selector) {
    const user = getUser();
    const el = document.querySelector(selector);
    if (user && el) {
      el.textContent = user.name;
    }
  }

  function initLoginForm() {
    const form = document.getElementById('login-form');
    if (!form) return;

    const currentUser = getUser();
    if (currentUser) {
      if (currentUser.role === 'admin') {
        window.location.href = 'dashboard.html';
      } else {
        window.location.href = '../candidato/dashboard.html';
      }
      return;
    }

    form.addEventListener('submit', (event) => {
      event.preventDefault();
      const data = new FormData(form);
      const name = String(data.get('name') || '').trim();
      const email = String(data.get('email') || '').trim();
      const password = String(data.get('password') || '').trim();
      if (!name || !email || !password) {
        UI.showToast('Informe nome, e-mail e senha para acessar.', false);
        return;
      }
      login('admin', name, email);
    });
  }

  function initCandidateAuthForms() {
    const loginForm = document.getElementById('candidate-login-form');
    const registerForm = document.getElementById('candidate-register-form');
    const currentUser = getUser();
    if (currentUser && currentUser.role === 'candidate') {
      window.location.href = 'dashboard.html';
      return;
    }

    loginForm?.addEventListener('submit', (event) => {
      event.preventDefault();
      const data = new FormData(loginForm);
      const email = String(data.get('email') || '').trim();
      const password = String(data.get('password') || '').trim();
      if (!email || !password) {
        UI.showToast('Informe e-mail e senha para entrar.', false);
        return;
      }
      login('candidate', email.split('@')[0], email, 'dashboard.html');
    });

    registerForm?.addEventListener('submit', (event) => {
      event.preventDefault();
      const data = new FormData(registerForm);
      const name = String(data.get('name') || '').trim();
      const email = String(data.get('email') || '').trim();
      const password = String(data.get('password') || '').trim();
      if (!name || !email || !password) {
        UI.showToast('Informe nome, e-mail e senha para criar conta.', false);
        return;
      }
      login('candidate', name, email, 'dashboard.html');
    });
  }

  return {
    getUser,
    login,
    logout,
    requireRole,
    setUserName,
    initLoginForm,
    initCandidateAuthForms,
    clearUser,
  };
})();
