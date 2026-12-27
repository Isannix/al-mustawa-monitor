(function () {
  var saved = localStorage.getItem('almustawa_theme') || 'light';
  document.documentElement.setAttribute('data-theme', saved);

  window.AlMustawa = {
    lastTrigger: null,
    draftDirty: false,

    toggleTheme: function () {
      var cur = document.documentElement.getAttribute('data-theme') || 'light';
      var next = cur === 'dark' ? 'light' : 'dark';
      document.documentElement.setAttribute('data-theme', next);
      localStorage.setItem('almustawa_theme', next);
      document.querySelectorAll('[data-theme-label]').forEach(function (el) {
        el.textContent = next === 'dark' ? 'Tema Terang' : 'Tema Gelap';
      });
    },

    openModal: function (id, triggerEl) {
      var bg = document.getElementById(id);
      if (!bg) return;
      this.lastTrigger = triggerEl || document.activeElement;
      bg.classList.add('open');
      bg.setAttribute('aria-hidden', 'false');
      var firstFocus = bg.querySelector('input:not([type="hidden"]), select, textarea, button');
      if (firstFocus) firstFocus.focus();
    },

    closeModal: function (id) {
      var bg = id ? document.getElementById(id) : document.querySelector('.modal-bg.open');
      if (!bg) return;
      bg.classList.remove('open');
      bg.setAttribute('aria-hidden', 'true');
      if (this.lastTrigger && typeof this.lastTrigger.focus === 'function') {
        this.lastTrigger.focus();
      }
    },

    confirmLogout: function (triggerEl) {
      var warn = document.getElementById('logout-draft-warn');
      if (warn) {
        warn.style.display = this.draftDirty ? 'block' : 'none';
      }
      this.openModal('modal-logout', triggerEl);
    },

    togglePwd: function (inputId, btn) {
      var inp = document.getElementById(inputId);
      if (!inp) return;
      var show = inp.type === 'password';
      inp.type = show ? 'text' : 'password';
      btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
      btn.textContent = show ? 'Sembunyi' : 'Lihat';
    },

    fillDemo: function (u, p) {
      var lu = document.getElementById('username');
      var lp = document.getElementById('password');
      var form = document.getElementById('login-form');
      if (lu && lp) {
        lu.value = u;
        lp.value = p;
        if (form) form.submit();
      }
    }
  };

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      window.AlMustawa.closeModal();
    }
  });

  document.addEventListener('DOMContentLoaded', function () {
    var cur = document.documentElement.getAttribute('data-theme') || 'light';
    document.querySelectorAll('[data-theme-label]').forEach(function (el) {
      el.textContent = cur === 'dark' ? 'Tema Terang' : 'Tema Gelap';
    });

    var toast = document.getElementById('flash-toast');
    if (toast) {
      setTimeout(function () { toast.remove(); }, 4000);
    }
  });
})();
