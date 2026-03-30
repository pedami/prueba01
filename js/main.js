/* =========================================
   DAGARWEB - JavaScript principal
   ========================================= */

// ===== HEADER — en páginas interiores el header arranca con clase .scrolled =====
const header = document.getElementById('header');
window.addEventListener('scroll', () => {
  if (window.scrollY > 50) {
    header.classList.add('scrolled');
  } else {
    // Solo quitar la clase si NO tiene .scrolled forzado en el HTML
    if (!header.dataset.forceScrolled) {
      header.classList.remove('scrolled');
    }
  }
});
// Si el header ya tiene .scrolled al cargar (páginas interiores), marcarlo como forzado
if (header.classList.contains('scrolled')) {
  header.dataset.forceScrolled = '1';
}

// ===== HAMBURGER MENU =====
const hamburger = document.getElementById('hamburger');
const navLinks  = document.getElementById('navLinks');

hamburger.addEventListener('click', () => {
  navLinks.classList.toggle('open');
  hamburger.classList.toggle('active');
});
navLinks.querySelectorAll('a').forEach(link => {
  link.addEventListener('click', () => {
    navLinks.classList.remove('open');
    hamburger.classList.remove('active');
  });
});

// ===== PORTFOLIO FILTERS =====
const filterBtns     = document.querySelectorAll('.filter-btn');
const portfolioItems = document.querySelectorAll('[data-category]');

filterBtns.forEach(btn => {
  btn.addEventListener('click', () => {
    filterBtns.forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    const filter = btn.dataset.filter;
    portfolioItems.forEach(item => {
      if (filter === 'all' || item.dataset.category === filter) {
        item.style.display = '';
      } else {
        item.style.display = 'none';
      }
    });
  });
});

// ===== FAQ ACCORDION =====
document.querySelectorAll('.faq-question').forEach(btn => {
  btn.addEventListener('click', () => {
    const item = btn.closest('.faq-item');
    const isOpen = item.classList.contains('open');
    // Cerrar todos
    document.querySelectorAll('.faq-item').forEach(i => i.classList.remove('open'));
    // Abrir el clickado (si estaba cerrado)
    if (!isOpen) item.classList.add('open');
  });
});

// ===== CONTACT FORM — envío AJAX al PHP =====
const form        = document.getElementById('contactForm');
const formSuccess = document.getElementById('formSuccess');

if (form) {
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = form.querySelector('button[type="submit"]');
    const originalText = btn.textContent;
    btn.textContent = 'Enviando...';
    btn.disabled = true;

    try {
      const data = new FormData(form);
      const res  = await fetch('enviar.php', { method: 'POST', body: data });
      const json = await res.json();

      if (json.ok) {
        form.reset();
        formSuccess.textContent = '¡Mensaje enviado! Te responderemos en menos de 24 horas.';
        formSuccess.style.background = '#dcfce7';
        formSuccess.style.color = '#16a34a';
      } else {
        formSuccess.textContent = json.msg || 'Error al enviar. Por favor, inténtalo de nuevo.';
        formSuccess.style.background = '#fee2e2';
        formSuccess.style.color = '#dc2626';
      }
      formSuccess.classList.add('show');
      setTimeout(() => formSuccess.classList.remove('show'), 6000);
    } catch {
      formSuccess.textContent = 'Error de conexión. Por favor, inténtalo de nuevo.';
      formSuccess.style.background = '#fee2e2';
      formSuccess.style.color = '#dc2626';
      formSuccess.classList.add('show');
    }

    btn.textContent = originalText;
    btn.disabled = false;
  });
}

// ===== SMOOTH SCROLL (solo para anclas en la misma página) =====
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
  anchor.addEventListener('click', function (e) {
    const targetId = this.getAttribute('href');
    if (targetId === '#') return;
    const target = document.querySelector(targetId);
    if (target) {
      e.preventDefault();
      window.scrollTo({ top: target.offsetTop - 80, behavior: 'smooth' });
    }
  });
});

// ===== SCROLL REVEAL =====
const revealEls = document.querySelectorAll('.reveal');
const observer  = new IntersectionObserver((entries) => {
  entries.forEach((entry, i) => {
    if (entry.isIntersecting) {
      setTimeout(() => entry.target.classList.add('revealed'), (i % 4) * 80);
      observer.unobserve(entry.target);
    }
  });
}, { threshold: 0.08 });

revealEls.forEach(el => {
  el.style.opacity = '0';
  el.style.transform = 'translateY(24px)';
  el.style.transition = 'opacity .5s ease, transform .5s ease';
  observer.observe(el);
});

const style = document.createElement('style');
style.textContent = '.revealed { opacity: 1 !important; transform: none !important; }';
document.head.appendChild(style);
