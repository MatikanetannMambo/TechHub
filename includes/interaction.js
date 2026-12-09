(function () {
  'use strict';

  var emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  var emailMessage = 'Enter a complete email address, for example name@example.com.';

  function decimalPlaces(value) {
    var text = String(value || '');
    var decimalIndex = text.indexOf('.');
    return decimalIndex === -1 ? 0 : text.length - decimalIndex - 1;
  }

  function numberRules(input) {
    var step = input.getAttribute('step');
    var min = input.getAttribute('min');
    var decimals = step === 'any'
      ? null
      : Math.max(decimalPlaces(step || '1'), decimalPlaces(min || '0'));

    return {
      decimals: decimals,
      allowNegative: min === null || Number(min) < 0
    };
  }

  function numberPattern(input) {
    var rules = numberRules(input);
    var sign = rules.allowNegative ? '-?' : '';
    var fraction = rules.decimals === null
      ? '(?:\\.\\d*)?'
      : rules.decimals > 0
        ? '(?:\\.\\d{0,' + rules.decimals + '})?'
        : '';

    return new RegExp('^' + sign + '\\d*' + fraction + '$');
  }

  document.querySelectorAll('input[type="number"]').forEach(function (input) {
    var rules = numberRules(input);

    input.addEventListener('keydown', function (event) {
      if (event.key.length !== 1 || event.ctrlKey || event.metaKey || event.altKey) {
        return;
      }

      if (/[0-9]/.test(event.key)) {
        return;
      }

      if (
        event.key === '.' &&
        (rules.decimals === null || rules.decimals > 0) &&
        !input.value.includes('.')
      ) {
        return;
      }

      if (
        event.key === '-' &&
        rules.allowNegative &&
        !input.value.includes('-') &&
        input.selectionStart === 0
      ) {
        return;
      }

      event.preventDefault();
    });

    input.addEventListener('paste', function (event) {
      var clipboard = event.clipboardData || window.clipboardData;
      var pasted = clipboard ? clipboard.getData('text') : '';
      if (!numberPattern(input).test(pasted)) {
        event.preventDefault();
      }
    });

    input.addEventListener('input', function () {
      input.setCustomValidity('');
    });
  });

  document.querySelectorAll('input[type="email"]').forEach(function (input) {
    function validateEmail() {
      if (input.value !== '' && !emailPattern.test(input.value)) {
        input.setCustomValidity(emailMessage);
      } else {
        input.setCustomValidity('');
      }
    }

    input.addEventListener('input', validateEmail);
    input.addEventListener('blur', validateEmail);
  });
}());

(function () {
  'use strict';

  var TAB_KEY = 'techhub_tab_id';
  var TAB_RE = /^[a-f0-9]{16,64}$/;

  function generateTabId() {
    if (window.crypto && window.crypto.getRandomValues) {
      var bytes = new Uint8Array(16);
      window.crypto.getRandomValues(bytes);
      return Array.prototype.map.call(bytes, function (b) {
        return ('0' + b.toString(16)).slice(-2);
      }).join('');
    }
    var out = '';
    while (out.length < 32) {
      out += Math.floor(Math.random() * 16).toString(16);
    }
    return out.slice(0, 32);
  }

  function getStoredTabId() {
    try {
      var val = window.sessionStorage.getItem(TAB_KEY) || '';
      return TAB_RE.test(val) ? val : '';
    } catch (e) {
      return '';
    }
  }

  function setStoredTabId(tabId) {
    try {
      window.sessionStorage.setItem(TAB_KEY, tabId);
    } catch (e) {}
  }

  function clearStoredTabId() {
    try {
      window.sessionStorage.removeItem(TAB_KEY);
    } catch (e) {}
  }

  function isStaticAsset(pathname) {
    return /\.(css|js|png|jpe?g|webp|gif|svg|ico|woff2?|ttf|pdf)$/i.test(pathname);
  }

  function decorateLinksAndForms(tabId) {
    if (!tabId) {
      return;
    }

    document.querySelectorAll('a[href]').forEach(function (anchor) {
      var rawHref = anchor.getAttribute('href') || '';
      if (!rawHref || rawHref.charAt(0) === '#' || /^(mailto:|tel:|javascript:)/i.test(rawHref)) {
        return;
      }
      try {
        var parsed = new URL(anchor.href, window.location.href);
        if (parsed.origin !== window.location.origin || isStaticAsset(parsed.pathname)) {
          return;
        }
        if (parsed.searchParams.get('_tab') !== tabId) {
          parsed.searchParams.set('_tab', tabId);
          anchor.setAttribute('href', parsed.toString());
        }
      } catch (e) {}
    });

    document.querySelectorAll('form').forEach(function (form) {
      ensureFormTabInput(form, tabId);
    });
  }

  function ensureFormTabInput(form, tabId) {
    if (!tabId) {
      return;
    }
    var actionAttr = form.getAttribute('action') || '';
    if (actionAttr) {
      try {
        var actionUrl = new URL(actionAttr, window.location.href);
        if (actionUrl.origin !== window.location.origin) {
          return;
        }
      } catch (e) {}
    }

    var hidden = form.querySelector('input[name="_tab"]');
    if (!hidden) {
      hidden = document.createElement('input');
      hidden.type = 'hidden';
      hidden.name = '_tab';
      form.appendChild(hidden);
    }
    hidden.value = tabId;
  }

  var currentUrl = new URL(window.location.href);
  if (currentUrl.searchParams.get('logged_out') === '1') {
    clearStoredTabId();
    currentUrl.searchParams.delete('logged_out');
    currentUrl.searchParams.delete('_tab');
    window.history.replaceState(null, '', currentUrl.toString());
  }

  function consumeAdoptTabCookie(expectedTabId) {
    if (!expectedTabId) {
      return false;
    }
    var match = document.cookie.match(/(?:^|;\s*)techhub_adopt_tab=([a-f0-9]{16,64})/);
    if (!match || match[1] !== expectedTabId) {
      return false;
    }
    document.cookie = 'techhub_adopt_tab=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/; SameSite=Lax';
    return true;
  }

  var storedTabId = getStoredTabId();
  var urlTabId = currentUrl.searchParams.get('_tab') || '';

  if (!storedTabId && urlTabId) {
    if (consumeAdoptTabCookie(urlTabId)) {
      setStoredTabId(urlTabId);
      storedTabId = urlTabId;
    } else {
      currentUrl.searchParams.delete('_tab');
      window.location.replace(currentUrl.toString());
      return;
    }
  }

  if (storedTabId && !urlTabId) {
    currentUrl.searchParams.set('_tab', storedTabId);
    window.location.replace(currentUrl.toString());
    return;
  }

  if (storedTabId && urlTabId && storedTabId !== urlTabId) {
    currentUrl.searchParams.set('_tab', storedTabId);
    window.location.replace(currentUrl.toString());
    return;
  }

  if (storedTabId) {
    decorateLinksAndForms(storedTabId);
  }

  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!form || form.tagName !== 'FORM') {
      return;
    }
    var activeTabId = getStoredTabId();
    if (!activeTabId) {
      activeTabId = generateTabId();
      setStoredTabId(activeTabId);
    }
    ensureFormTabInput(form, activeTabId);
  }, true);
}());
