// ================= Dark Mode Toggle =================
const themeToggle = document.getElementById('themeToggle');
if (themeToggle) {
  themeToggle.addEventListener('click', () => {
    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    if (isDark) {
      document.documentElement.removeAttribute('data-theme');
      localStorage.setItem('theme', 'light');
      themeToggle.textContent = '🌙';
    } else {
      document.documentElement.setAttribute('data-theme', 'dark');
      localStorage.setItem('theme', 'dark');
      themeToggle.textContent = '☀️';
    }
  });
  if (localStorage.getItem('theme') === 'dark') themeToggle.textContent = '☀️';
}

// ================= Mobile Hamburger Menu =================
const hamburger = document.getElementById('hamburger');
const sidebar = document.getElementById('sidebar');
if (hamburger) {
  hamburger.addEventListener('click', (e) => {
    e.stopPropagation();
    sidebar.classList.toggle('show');
  });
  document.addEventListener('click', (e) => {
    if (sidebar.classList.contains('show') && !sidebar.contains(e.target) && e.target !== hamburger) {
      sidebar.classList.remove('show');
    }
  });
}

// ================= Notification Dropdown =================
const notifBtn = document.getElementById('notifBtn');
const notifDropdown = document.getElementById('notifDropdown');
if (notifBtn) {
  notifBtn.addEventListener('click', (e) => {
    e.stopPropagation();
    notifDropdown.classList.toggle('show');
  });
  document.addEventListener('click', (e) => {
    if (!notifDropdown.contains(e.target) && e.target !== notifBtn) {
      notifDropdown.classList.remove('show');
    }
  });
}

// ================= User Avatar Dropdown =================
const userMenuBtn = document.getElementById('userMenuBtn');
const userDropdown = document.getElementById('userDropdown');
if (userMenuBtn) {
  userMenuBtn.addEventListener('click', (e) => {
    e.stopPropagation();
    userDropdown.classList.toggle('show');
  });
  document.addEventListener('click', (e) => {
    if (!userDropdown.contains(e.target) && e.target !== userMenuBtn) {
      userDropdown.classList.remove('show');
    }
  });
}

// ================= Generic Client-Side Validation =================
// Usage: add class "validate-form" to any <form> and data-min="n" on inputs where needed.
function showFieldError(input, message) {
  clearFieldError(input);
  input.closest('.field, label')?.classList.add('field-error');
  const err = document.createElement('span');
  err.className = 'error-text';
  err.textContent = message;
  input.parentNode.appendChild(err);
  input.classList.add('invalid');
}

function clearFieldError(input) {
  input.classList.remove('invalid');
  const wrap = input.parentNode;
  const existing = wrap.querySelector('.error-text');
  if (existing) existing.remove();
}

document.querySelectorAll('form.validate-form').forEach(form => {
  form.addEventListener('submit', function (e) {
    let valid = true;
    form.querySelectorAll('input, textarea, select').forEach(input => {
      clearFieldError(input);

      if (input.hasAttribute('required') && !input.value.trim()) {
        showFieldError(input, 'This field is required.');
        valid = false;
        return;
      }
      if (input.type === 'email' && input.value) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!re.test(input.value)) {
          showFieldError(input, 'Enter a valid email address.');
          valid = false;
        }
      }
      if (input.type === 'password' && input.dataset.minlen && input.value) {
        if (input.value.length < parseInt(input.dataset.minlen)) {
          showFieldError(input, `Password must be at least ${input.dataset.minlen} characters.`);
          valid = false;
        }
      }
      if (input.dataset.match) {
        const other = form.querySelector(`[name="${input.dataset.match}"]`);
        if (other && input.value !== other.value) {
          showFieldError(input, 'Values do not match.');
          valid = false;
        }
      }
      if (input.type === 'number' && input.value !== '') {
        if (input.min !== '' && parseFloat(input.value) < parseFloat(input.min)) {
          showFieldError(input, `Minimum value is ${input.min}.`);
          valid = false;
        }
      }
    });
    if (!valid) e.preventDefault();
  });
});

// ================= Live Search/Filter (Browse Jobs page) =================
// Filters job-cards client-side instantly while the form also supports full server-side submit.
const liveSearchInput = document.getElementById('liveSearch');
if (liveSearchInput) {
  liveSearchInput.addEventListener('keyup', () => {
    const term = liveSearchInput.value.toLowerCase();
    document.querySelectorAll('.job-card').forEach(card => {
      const text = card.innerText.toLowerCase();
      card.style.display = text.includes(term) ? '' : 'none';
    });
  });
}

// ================= Toast Notifications =================
function showToast(message, type = 'info') {
  const container = document.getElementById('toastContainer');
  if (!container) return;
  const toast = document.createElement('div');
  toast.className = `toast toast-${type}`;
  const icons = { success: '✅', danger: '⚠️', info: 'ℹ️' };
  toast.innerHTML = `<span class="toast-icon">${icons[type] || 'ℹ️'}</span><span>${message}</span>`;
  container.appendChild(toast);
  requestAnimationFrame(() => toast.classList.add('show'));
  setTimeout(() => {
    toast.classList.remove('show');
    setTimeout(() => toast.remove(), 300);
  }, 4000);
}

document.querySelectorAll('.alert[data-toast]').forEach(alertEl => {
  const type = alertEl.className.includes('danger') ? 'danger' : (alertEl.className.includes('success') ? 'success' : 'info');
  showToast(alertEl.textContent.trim(), type);
});

// ================= Bookmark heart pop animation =================
document.querySelectorAll('.bookmark-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    btn.classList.add('pop');
  });
});

// ================= Chat: auto-scroll + polling for new messages =================
const chatBody = document.getElementById('chatBody');
if (chatBody) {
  chatBody.scrollTop = chatBody.scrollHeight;

  const uid = chatBody.dataset.uid;
  const otherId = chatBody.dataset.other;
  let lastId = parseInt(chatBody.dataset.last || '0', 10);

  function appendMessage(m) {
    const row = document.createElement('div');
    row.className = 'msg-row ' + (m.mine ? 'me' : 'them');
    row.innerHTML = `<div class="msg-bubble">${m.message}<div class="msg-time">${m.time}</div></div>`;
    chatBody.appendChild(row);
    chatBody.scrollTop = chatBody.scrollHeight;
  }

  setInterval(() => {
    fetch(`chat_poll.php?with=${otherId}&after=${lastId}`)
      .then(r => r.json())
      .then(messages => {
        if (Array.isArray(messages) && messages.length) {
          messages.forEach(m => {
            if (!m.mine) appendMessage(m); // our own sends already render on page load/submit
            lastId = Math.max(lastId, m.id);
          });
        }
      })
      .catch(() => {});
  }, 4000);
}

// ================= Confirm delete =================
document.querySelectorAll('.confirm-delete').forEach(el => {
  el.addEventListener('click', function (e) {
    if (!confirm('Are you sure? This action cannot be undone.')) {
      e.preventDefault();
    }
  });
});

// ================= Animated stat counters (landing page) =================
const statNums = document.querySelectorAll('.stat-pill .num[data-target]');
if (statNums.length) {
  const animateCount = (el) => {
    const target = parseInt(el.dataset.target, 10) || 0;
    const duration = 900;
    const start = performance.now();
    function tick(now) {
      const progress = Math.min((now - start) / duration, 1);
      const eased = 1 - Math.pow(1 - progress, 3);
      el.textContent = Math.floor(eased * target).toLocaleString();
      if (progress < 1) requestAnimationFrame(tick);
      else el.textContent = target.toLocaleString();
    }
    requestAnimationFrame(tick);
  };
  const counterObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        animateCount(entry.target);
        counterObserver.unobserve(entry.target);
      }
    });
  }, { threshold: 0.4 });
  statNums.forEach(el => counterObserver.observe(el));
}

// ================= Scroll-reveal for sections =================
const revealEls = document.querySelectorAll('.reveal');
if (revealEls.length) {
  const revealObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('in-view');
        revealObserver.unobserve(entry.target);
      }
    });
  }, { threshold: 0.12 });
  revealEls.forEach(el => revealObserver.observe(el));
}

// ================= Scroll-to-top button =================
const scrollTopBtn = document.getElementById('scrollTopBtn');
if (scrollTopBtn) {
  window.addEventListener('scroll', () => {
    scrollTopBtn.classList.toggle('show', window.scrollY > 400);
  });
  scrollTopBtn.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
}
