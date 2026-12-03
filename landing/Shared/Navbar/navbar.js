window.timeBankComponentsReady.then(() => {
  const header = document.querySelector('.site-header');
  if (!header) return;

  const navbar = header.querySelector('.navbar');
  const toggle = navbar.querySelector('.menu-toggle');
  const menuLabel = toggle.querySelector('.menu-label');
  const menu = navbar.querySelector('#primary-menu');
  const main = document.querySelector('#main-content');
  const sections = Array.from(main.querySelectorAll(':scope > section[id]'));
  const sectionLinks = Array.from(menu.querySelectorAll('a[href^="#"]'));
  const linkGroup = menu.querySelector('.navbar-link-group');
  const underline = linkGroup.querySelector('.navbar-underline');
  const underlinePath = underline.querySelector('path');
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const desktop = window.matchMedia('(min-width: 64rem)');
  const scrollThreshold = 12;
  let scrollReference = window.scrollY;
  let underlineTarget = null;
  let drawing;

  function updateUnderline() {
    const label = linkGroup.querySelector('a[aria-current] span');
    const bounds = label?.getBoundingClientRect();
    if (!bounds?.width) {
      linkGroup.removeAttribute('data-underline-ready');
      drawing?.cancel();
      underlineTarget = null;
      return;
    }

    const group = linkGroup.getBoundingClientRect();
    const changed = underlineTarget !== label;
    if (changed) underline.toggleAttribute('data-slide', underlineTarget !== null);
    underline.style.setProperty('--underline-x', `${bounds.left - group.left}px`);
    underline.style.setProperty('--underline-y', `${bounds.bottom - group.top + 1}px`);
    underline.style.setProperty('--underline-width', `${bounds.width}px`);
    linkGroup.setAttribute('data-underline-ready', '');

    if (changed && !reducedMotion.matches) {
      drawing?.cancel();
      drawing = underlinePath.animate([{ strokeDashoffset: 1 }, { strokeDashoffset: 0 }], {
        duration: 600,
        easing: 'ease-out',
      });
    }
    underlineTarget = label;
  }

  function setMenuOpen(open) {
    toggle.setAttribute('aria-expanded', String(open));
    toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    menuLabel.textContent = open ? 'Close' : 'Menu';
    if (open) header.removeAttribute('data-scroll-hidden');
    updateUnderline();
  }

  toggle.addEventListener('click', () => {
    setMenuOpen(toggle.getAttribute('aria-expanded') === 'false');
  });

  navbar.addEventListener('click', (event) => {
    if (event.target.closest('a')) setMenuOpen(false);
  });

  navbar.addEventListener('focusin', (event) => {
    if (event.target.matches(':focus-visible')) header.removeAttribute('data-scroll-hidden');
  });

  navbar.addEventListener('focusout', (event) => {
    if (!navbar.contains(event.relatedTarget)) setMenuOpen(false);
  });

  navbar.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape' || toggle.getAttribute('aria-expanded') !== 'true') return;

    setMenuOpen(false);
    toggle.focus();
  });

  desktop.addEventListener('change', () => setMenuOpen(false));
  reducedMotion.addEventListener('change', () => drawing?.cancel());

  let activeSection = 'hero';
  let frame = null;

  function updateHeaderVisibility(scrollPosition) {
    if (
      scrollPosition <= scrollThreshold ||
      toggle.getAttribute('aria-expanded') === 'true' ||
      navbar.querySelector(':focus-visible')
    ) {
      header.removeAttribute('data-scroll-hidden');
      scrollReference = scrollPosition;
      return;
    }

    const delta = scrollPosition - scrollReference;
    if (Math.abs(delta) < scrollThreshold) return;

    header.toggleAttribute('data-scroll-hidden', delta > 0);
    scrollReference = scrollPosition;
  }

  function updateActiveSection() {
    frame = null;

    const viewport = document.documentElement;
    const maxScroll = viewport.scrollHeight - viewport.clientHeight;
    const scrollPosition = Math.max(0, Math.min(window.scrollY, maxScroll));
    updateHeaderVisibility(scrollPosition);

    const atBottom = scrollPosition >= maxScroll - 1;
    const activationLine = (header.hasAttribute('data-scroll-hidden') ? 0 : header.offsetHeight) + 24;
    const currentSection = atBottom
      ? sections[sections.length - 1]
      : sections.findLast((section) => section.getBoundingClientRect().top <= activationLine);
    const sectionId = currentSection?.id ?? 'hero';

    if (sectionId === activeSection) return;
    activeSection = sectionId;

    for (const link of sectionLinks) {
      if (link.hash === `#${sectionId}`) {
        link.setAttribute('aria-current', sectionId === 'hero' ? 'page' : 'location');
      } else {
        link.removeAttribute('aria-current');
      }
    }
    updateUnderline();
  }

  function scheduleUpdate() {
    frame ??= window.requestAnimationFrame(updateActiveSection);
  }

  const resizeObserver = new ResizeObserver(() => {
    updateUnderline();
    scheduleUpdate();
  });
  resizeObserver.observe(main);
  resizeObserver.observe(header);
  resizeObserver.observe(linkGroup);
  window.addEventListener('scroll', scheduleUpdate, { passive: true });
  window.addEventListener('resize', scheduleUpdate);
  document.fonts.ready.then(updateUnderline);
  updateActiveSection();
  updateUnderline();
});
