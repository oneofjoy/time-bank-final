window.timeBankComponentsReady.then(() => {
  const creditAmount = new Intl.NumberFormat('en', { maximumFractionDigits: 2 });

  function formatTimeCredits(durationMinutes) {
    const credits = durationMinutes / 60;
    return `${creditAmount.format(credits)} Time ${credits === 1 ? 'Credit' : 'Credits'}`;
  }

  for (const label of document.querySelectorAll('[data-credit-minutes]')) {
    label.textContent = formatTimeCredits(Number(label.dataset.creditMinutes));
  }

  const sections = document.querySelectorAll('#main-content > .landing-section');
  const motion = window.matchMedia('(prefers-reduced-motion: no-preference)');
  const aboutFrame = document.querySelector('#about .illustration-frame');
  aboutFrame?.querySelector('img')?.decode().then(() => {
    const illustrationVisibility = new IntersectionObserver(([entry], observer) => {
      if (entry.intersectionRatio < 0.4) return;

      observer.disconnect();
      if (motion.matches) aboutFrame.dataset.entrance = '';
    }, { threshold: 0.4 });

    illustrationVisibility.observe(aboutFrame);
  }, () => {
    // The illustration keeps its default rendering if decoding fails.
  });

  const journey = document.querySelector('#how-it-works .journey-steps');
  if (journey) {
    const journeyVisibility = new IntersectionObserver(([entry]) => {
      journey.toggleAttribute('data-line-flow', entry.intersectionRatio >= 0.3);
    }, { threshold: 0.3 });

    journeyVisibility.observe(journey);
  }

  const explore = document.querySelector('#explore-preview');
  if (explore && motion.matches) {
    const exploreEntrance = new IntersectionObserver((entries, observer) => {
      for (const entry of entries) {
        if (entry.intersectionRatio < 0.4) continue;
        observer.unobserve(entry.target);
        if (motion.matches) entry.target.dataset.entrance = '';
      }
    }, { threshold: 0.4 });

    exploreEntrance.observe(explore.querySelector('#explore-heading'));
    for (const picture of explore.querySelectorAll('.skill-card .illustration-frame')) {
      picture.querySelector('img').decode().then(() => {
        exploreEntrance.observe(picture);
      }, () => {
        // Keep the image still if it cannot be decoded.
      });
    }
  }

  const closingAction = document.querySelector('#get-started .cta-primary');
  if (closingAction && motion.matches) {
    const closingVisibility = new IntersectionObserver(([entry], observer) => {
      if (entry.intersectionRatio < 0.5) return;

      observer.disconnect();
      if (motion.matches) closingAction.dataset.entrance = '';
    }, { threshold: 0.5 });

    closingVisibility.observe(closingAction);
  }

  const compact = window.matchMedia('(width < 40rem)');
  const visibleSections = new Set();
  let frame = null;

  function updateParallax() {
    frame = null;
    if (!motion.matches) return;

    const viewportHeight = window.innerHeight;
    const distance = compact.matches ? 24 : 64;
    for (const section of visibleSections) {
      const { top, height } = section.getBoundingClientRect();
      // Map the section's entry, center, and exit to -1, 0, and 1.
      const progress = (viewportHeight - top * 2 - height) / (viewportHeight + height);
      const offset = Math.max(-1, Math.min(1, progress)) * distance;
      section.style.setProperty('--section-parallax', `${offset.toFixed(2)}px`);
    }
  }

  function scheduleParallax() {
    if (motion.matches && frame === null && visibleSections.size) {
      frame = window.requestAnimationFrame(updateParallax);
    }
  }

  const sectionVisibility = new IntersectionObserver((entries) => {
    for (const entry of entries) {
      if (entry.isIntersecting) visibleSections.add(entry.target);
      else visibleSections.delete(entry.target);
      entry.target.toggleAttribute('data-motif-motion', entry.intersectionRatio >= 0.6);
    }
    scheduleParallax();
  }, { threshold: [0, 0.6] });

  for (const section of sections) sectionVisibility.observe(section);
  window.addEventListener('scroll', scheduleParallax, { passive: true });
  window.addEventListener('resize', scheduleParallax);
  motion.addEventListener('change', scheduleParallax);
});
