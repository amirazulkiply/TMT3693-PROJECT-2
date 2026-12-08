/*
 * KrafBorneo - Member 1 front-end (Part 1 WIP): client-side validation and password strength meter.
 * These checks give instant feedback only. The server (app/Services/UserValidator.php) repeats every rule,
 * because anything running in the browser can be bypassed.
 */
(function () {
  'use strict';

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
      if (!/^(\+?60|0)1\d{8,9}$/.test(v.trim())) return 'Enter a Malaysian mobile number, for example 0128765432 or +60128765432.';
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
        if (!checkForm(form)) ev.preventDefault();   // stop the request when the browser can already see a problem
      });
    }
  });

  // TODO (Member 1 - Part 2): Add fetch('/login') AJAX dialog handler with X-CSRF-Token header
})();
