/*
 * KrafBorneo - Member 1 front-end: client-side validation, password strength meter, Show/Hide password button
 * and the fetch() login dialog.
 * These checks give instant feedback only. The server (app/Services/UserValidator.php) repeats every rule,
 * because anything running in the browser can be bypassed.
 */
(function () {
  'use strict';

  // ---- Malaysian mobile number (same steps as UserValidator::normalizePhone() on the server) -----
  // 1. drop spaces and dashes  2. +60 / 60 becomes a leading 0  3. 011 + 8 digits, or 010/012-014/016-019 + 7 digits
  function normalizePhone(v) {
    var d = v.trim().replace(/[ -]/g, '');
    d = d.replace(/^\+?60(?=1)/, '0');
    return /^01(1[0-9]{8}|[02-46-9][0-9]{7})$/.test(d) ? d : null;
  }

  // ---- Field rules (same as the server) ------------------------------------------------------
  var rules = {
    name: function (v) {
      v = v.trim();
      if (v.length < 3 || v.length > 100) return 'Full name must be 3 to 100 characters.';
      if (!/^[\p{L} '\-.@\/]+$/u.test(v)) return "Use letters, spaces and ' - . @ / only.";
      return '';
    },
    email: function (v) {
      v = v.trim();
      if (v.length === 0 || v.length > 100 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) return 'Enter a valid email address (up to 100 characters).';
      return '';
    },
    phone: function (v) {
      if (normalizePhone(v) === null) return 'Enter a Malaysian mobile number, for example 012-876 5432, 011-2345 6789 or +60 12-876 5432.';
      return '';
    },
    address: function (v) {
      v = v.trim();
      if (v.length < 10 || v.length > 200) return 'Address must be 10 to 200 characters.';
      return '';
    },
    postcode: function (v) {
      return /^\d{5}$/.test(v.trim()) ? '' : 'Postcode must be exactly 5 digits.';
    },
    city: function (v) {
      return /^[\p{L} '\-.]{2,60}$/u.test(v.trim()) ? '' : 'Enter a city of 2 to 60 letters.';
    },
    state: function (v) {
      return v === '' ? 'Choose a state from the list.' : '';
    },
    password: function (v) {
      if (v.length < 10 || v.length > 64) return 'Password must be 10 to 64 characters long.';
      if (!/[A-Z]/.test(v) || !/[a-z]/.test(v) || !/[0-9]/.test(v) || !/[^A-Za-z0-9\s]/.test(v)) {
        return 'Password needs an upper case letter, a lower case letter, a number and a special character.';
      }
      return '';
    },
    confirm: function (v, form) {
      var pw = form.querySelector('[data-rule="password"]');
      return pw && v === pw.value ? '' : 'The confirmation does not match the password.';
    },
    required: function (v) {
      return v.length === 0 ? 'This field is required.' : '';
    }
  };

  function strength(v) {
    var score = 0;
    if (v.length >= 10) score++;
    if (/[A-Z]/.test(v)) score++;
    if (/[a-z]/.test(v)) score++;
    if (/[0-9]/.test(v)) score++;
    if (/[^A-Za-z0-9\s]/.test(v)) score++;
    return v.length === 0 ? 0 : score;
  }

  // ---- Show or clear one field's error ------------------------------------------------------
  function checkField(input, form) {
    var rule = input.getAttribute('data-rule');
    if (!rule || !rules[rule]) return true;
    var message = rules[rule](input.value, form);
    var box = input.closest('.field');
    var out = box ? box.querySelector('.error') : null;
    if (out) out.textContent = message;          // textContent, never innerHTML: no XSS
    if (message) { input.setAttribute('aria-invalid', 'true'); } else { input.removeAttribute('aria-invalid'); }
    return message === '';
  }

  function checkForm(form) {
    var first = null;
    var ok = true;
    form.querySelectorAll('[data-rule]').forEach(function (input) {
      if (!checkField(input, form)) {
        ok = false;
        if (!first) first = input;
      }
    });
    if (first) first.focus();
    return ok;
  }

  // ---- View password: a Show / Hide button inside every password box -----------------------
  // The button is created here, not in the PHP view, so it only appears when JavaScript can make it work.
  // It only switches the input between type="password" and type="text" in this browser; nothing is sent anywhere.
  function setPasswordVisible(wrap, visible) {
    var input = wrap.querySelector('input');
    var button = wrap.querySelector('.pw-toggle');
    input.type = visible ? 'text' : 'password';
    button.textContent = visible ? 'Hide' : 'Show';
    button.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');   // screen readers hear the action
  }

  // Mask every password again (before a form is sent, and when the login dialog closes).
  function hidePasswords(root) {
    root.querySelectorAll('.pw-wrap').forEach(function (wrap) { setPasswordVisible(wrap, false); });
  }

  document.querySelectorAll('form[data-validate] input[type="password"]').forEach(function (input) {
    var wrap = document.createElement('div');
    wrap.className = 'pw-wrap';
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);

    var button = document.createElement('button');
    button.type = 'button';                          // type="button": clicking it never submits the form
    button.className = 'pw-toggle';
    button.setAttribute('aria-controls', input.id);
    wrap.appendChild(button);
    setPasswordVisible(wrap, false);

    button.addEventListener('click', function () {
      setPasswordVisible(wrap, input.type === 'password');
    });
  });

  document.querySelectorAll('dialog').forEach(function (dlg) {
    dlg.addEventListener('close', function () { hidePasswords(dlg); });   // Cancel button and the Esc key
  });

  // ---- Wire up every validated form ---------------------------------------------------------
  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    form.querySelectorAll('[data-rule]').forEach(function (input) {
      input.addEventListener('blur', function () { if (input.value !== '') checkField(input, form); });
      input.addEventListener('input', function () {
        if (input.getAttribute('aria-invalid') === 'true') checkField(input, form);
      });
    });

    var meter = form.querySelector('[data-meter]');
    var pwInput = form.querySelector('[data-rule="password"]');
    if (meter && pwInput) {
      pwInput.addEventListener('input', function () {
        meter.setAttribute('data-level', String(strength(pwInput.value)));
      });
    }

    if (!form.hasAttribute('data-ajax-login')) {
      form.addEventListener('submit', function (ev) {
        if (!checkForm(form)) {
          ev.preventDefault();   // stop the request when the browser can already see a problem
          return;
        }
        hidePasswords(form);     // mask passwords again so the browser treats them as passwords when it saves them
      });
    }
  });

  // ---- Login dialog: student-written fetch() call to the group's own /login endpoint ---------
  function csrfToken() {
    var m = document.querySelector('meta[name="csrf-token"]');
    return m ? m.getAttribute('content') : '';
  }

  document.querySelectorAll('[data-open]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var dlg = document.getElementById(btn.getAttribute('data-open'));
      if (dlg && typeof dlg.showModal === 'function') {
        dlg.showModal();
      } else {
        window.location.href = '/login';          // very old browsers: use the normal login page
      }
    });
  });
  document.querySelectorAll('[data-close]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var dlg = document.getElementById(btn.getAttribute('data-close'));
      if (dlg) dlg.close();
    });
  });

  var loginForm = document.querySelector('form[data-ajax-login]');
  if (loginForm) {
    var formError = loginForm.querySelector('[data-form-error]');
    loginForm.addEventListener('submit', function (ev) {
      ev.preventDefault();
      formError.textContent = '';
      if (!checkForm(loginForm)) return;

      var button = loginForm.querySelector('button[type="submit"]');
      button.disabled = true;

      fetch('/login', {
        method: 'POST',
        body: new FormData(loginForm),             // includes csrf_token; the header below is a second copy
        headers: { 'X-CSRF-Token': csrfToken(), 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin'
      })
        .then(function (res) {
          return res.json().then(function (data) { return { status: res.status, data: data }; });
        })
        .then(function (r) {
          if (r.data && r.data.ok) {
            hidePasswords(loginForm);
            window.location.href = r.data.redirect || '/dashboard';   // DOM/page changes only after the server says OK
          } else {
            formError.textContent = (r.data && r.data.message) || 'Login failed. Please try again.';
            button.disabled = false;
          }
        })
        .catch(function () {
          formError.textContent = 'Could not reach the server. Check your connection and try again.';
          button.disabled = false;
        });
    });
  }

  // ---- Mobile navigation drawer toggle (KrafBorneo editorial header) -------------------------
  var menuBtn = document.querySelector('.menu-toggle');
  var shopNav = document.querySelector('#shop-nav');
  if (menuBtn && shopNav) {
    function closeNav() {
      shopNav.classList.remove('is-open');
      menuBtn.setAttribute('aria-expanded', 'false');
      menuBtn.setAttribute('aria-label', 'Open navigation');
    }
    menuBtn.addEventListener('click', function () {
      var open = shopNav.classList.toggle('is-open');
      menuBtn.setAttribute('aria-expanded', String(open));
      menuBtn.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
    });
    shopNav.addEventListener('click', closeNav);
    document.addEventListener('keydown', function (ev) {
      if (ev.key === 'Escape' && shopNav.classList.contains('is-open')) {
        closeNav();
        menuBtn.focus();
      }
    });
  }

  // ---- Member 7: Print Receipt button (CSP-safe external listener) ---------------------------
  // Inline change handlers are blocked by the site's content security policy.
  var auditFilter = document.querySelector('.audit-filter select');
  if (auditFilter) auditFilter.addEventListener('change', function () { auditFilter.form.requestSubmit(); });

  var printBtn = document.getElementById('print-receipt-btn');
  if (printBtn) {
    printBtn.addEventListener('click', function (e) {
      e.preventDefault();
      window.print();
    });
  }
})();
