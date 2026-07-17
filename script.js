// Mobile nav toggle
const navToggle = document.getElementById('navToggle');
const mainNav = document.getElementById('mainNav');
navToggle.addEventListener('click', () => {
  const isOpen = mainNav.classList.toggle('open');
  navToggle.setAttribute('aria-expanded', isOpen);
});
mainNav.querySelectorAll('a').forEach(link => {
  link.addEventListener('click', () => mainNav.classList.remove('open'));
});

// Scroll reveal
const revealEls = document.querySelectorAll('.reveal');
const io = new IntersectionObserver((entries) => {
  entries.forEach(entry => {
    if (entry.isIntersecting) {
      entry.target.classList.add('in');
      io.unobserve(entry.target);
    }
  });
}, { threshold: 0.15 });
revealEls.forEach(el => io.observe(el));

// Shortlist table toggle
const toggleBtn = document.getElementById('toggleShortlist');
const shortlistTable = document.getElementById('shortlistTable');
if (toggleBtn) {
  toggleBtn.addEventListener('click', () => {
    const isHidden = shortlistTable.hasAttribute('hidden');
    if (isHidden) {
      shortlistTable.removeAttribute('hidden');
      toggleBtn.textContent = 'Hide shortlisted candidates ▴';
      toggleBtn.setAttribute('aria-expanded', 'true');
    } else {
      shortlistTable.setAttribute('hidden', '');
      toggleBtn.textContent = 'View shortlisted candidates ▾';
      toggleBtn.setAttribute('aria-expanded', 'false');
    }
  });
}

// Demo admission form
const form = document.getElementById('admissionForm');
const note = document.getElementById('formNote');
form.addEventListener('submit', (e) => {
  e.preventDefault();
  note.textContent = 'Demo only — this form is not yet connected to a database. Real submissions will work once backend is added.';
});







const links = document.querySelectorAll(".nav-link");
const sections = document.querySelectorAll("section");

/* click */
links.forEach(link => {
  link.addEventListener("click", () => {
    links.forEach(l => l.classList.remove("active"));
    link.classList.add("active");
  });
});

/* scroll */
window.addEventListener("scroll", () => {
  let current = "";

  sections.forEach(section => {
    const top = section.offsetTop - 70;
    const height = section.clientHeight;

    if (scrollY >= top && scrollY < top + height) {
      current = section.id;
    }
  });

  links.forEach(link => {
    if (link.getAttribute("href") === "#" + current) {
      links.forEach(l => l.classList.remove("active"));
      link.classList.add("active");
    }
  });
});


