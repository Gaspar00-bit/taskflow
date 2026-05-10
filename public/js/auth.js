/* auth.js — login & register via fetch, sem reload */
(function () {
  'use strict';

  const BASE_URL = window.APP_BASE_URL || '';
  function withBase(url) {
    if (!url || url.startsWith('http://') || url.startsWith('https://') || url.startsWith('//')) {
      return url;
    }
    if (!BASE_URL) {
      return url;
    }
    if (url.startsWith(BASE_URL + '/')) {
      return url;
    }
    return url.startsWith('/') ? BASE_URL + url : BASE_URL + '/' + url;
  }

  /* ── Tab switching ── */
  document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
      document.querySelectorAll('.auth-form').forEach(f => f.classList.remove('active'));
      btn.classList.add('active');
      document.getElementById(btn.dataset.tab + 'Form').classList.add('active');
    });
  });

  /* ── Eye toggle ── */
  document.querySelectorAll('.eye-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      const inp = document.getElementById(btn.dataset.target);
      inp.type = inp.type === 'password' ? 'text' : 'password';
    });
  });

  /* ── Generic form submit ── */
  function handleForm(formId, url, errorId) {
    const form  = document.getElementById(formId);
    const error = document.getElementById(errorId);
    const btnText   = form.querySelector('.btn-text');
    const btnLoader = form.querySelector('.btn-loader');

    form.addEventListener('submit', async e => {
      e.preventDefault();
      error.textContent = '';
      btnText.classList.add('hidden');
      btnLoader.classList.remove('hidden');

      try {
        const resp = await fetch(withBase(url), {
          method: 'POST',
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
          body: new FormData(form),
        });
        const data = await resp.json();

        if (data.success && data.redirect) {
          window.location.href = withBase(data.redirect);
        } else {
          error.textContent = data.error || 'Ocorreu um erro.';
          btnText.classList.remove('hidden');
          btnLoader.classList.add('hidden');
        }
      } catch {
        error.textContent = 'Erro de rede. Tenta novamente.';
        btnText.classList.remove('hidden');
        btnLoader.classList.add('hidden');
      }
    });
  }

  handleForm('loginForm',    '/login',    'loginError');
  handleForm('registerForm', '/register', 'registerError');
})();
