export function animateWorkspaceCounts(content) {
  const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
  if (motion.matches || document.hidden) return;

  const values = content.querySelectorAll('.ws-stat-value, .ws-activity-stats dd');
  const counters = [];
  for (const value of values) {
    const text = value.textContent.trim();
    if (!/^(?:\d+|\d{1,3}(?:,\d{3})+)(?:\.\d+)?$/.test(text)) continue;
    const target = Number(text.replaceAll(',', ''));
    if (target <= 0) continue;

    const decimals = text.split('.')[1]?.length ?? 0;
    const number = new Intl.NumberFormat('en-US', {
      useGrouping: text.includes(','), maximumFractionDigits: decimals,
    });
    const preview = document.createElement('span');
    preview.className = 'ws-count-preview';
    preview.setAttribute('aria-hidden', 'true');
    preview.style.color = getComputedStyle(value).color;
    preview.textContent = '0';
    value.setAttribute('data-workspace-count', '');
    value.append(preview);
    counters.push({ value, preview, target, number, delay: counters.length * 42 });
  }
  if (!counters.length) return;

  let frame;
  function finish() {
    cancelAnimationFrame(frame);
    for (const { value, preview } of counters) {
      preview.remove();
      value.removeAttribute('data-workspace-count');
    }
    document.removeEventListener('visibilitychange', onVisibility);
    motion.removeEventListener('change', finish);
  }
  function onVisibility() {
    if (document.hidden) finish();
  }

  const start = performance.now() + 245;
  const duration = 950;
  function tick(time) {
    for (const counter of counters) {
      const progress = Math.max(0, Math.min((time - start - counter.delay) / duration, 1));
      const current = counter.number.format(counter.target * (1 - (1 - progress) ** 3));
      if (counter.preview.textContent !== current) counter.preview.textContent = current;
    }
    if (time >= start + counters.at(-1).delay + duration) finish();
    else frame = requestAnimationFrame(tick);
  }

  document.addEventListener('visibilitychange', onVisibility);
  motion.addEventListener('change', finish);
  frame = requestAnimationFrame(tick);
}
