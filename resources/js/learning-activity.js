import { clamp, createActivityScene } from './learning-activity-scene.js';

const NORMAL_YAW = -14;
const limitYaw = yaw => clamp(yaw, NORMAL_YAW - 40, NORMAL_YAW + 40);
const keySteps = { ArrowUp: -1, ArrowDown: 1, ArrowLeft: -7, ArrowRight: 7 };

function getHighlights(days) {
  let run = 0;
  let longest = null;
  let busiest = null;

  days.forEach((day, index) => {
    run = day.count ? run + 1 : 0;
    if (run > (longest?.length ?? 0)) longest = { start: index - run + 1, end: index, length: run };
    if (day.count > (days[busiest?.start]?.count ?? 0)) busiest = { start: index, end: index };
  });

  const end = days.at(-1).count ? days.length - 1 : days.length - 2;
  let start = end;
  while (start >= 0 && days[start].count) start--;
  const current = end > start ? { start: start + 1, end, length: end - start } : null;
  const duration = range => {
    const count = range?.length ?? 0;
    return count + (count === 1 ? ' day' : ' days');
  };

  return {
    current: { range: current, description: duration(current) },
    longest: { range: longest, description: duration(longest) },
    busiest: { range: busiest, description: busiest ? days[busiest.start].label : 'No lessons yet' },
  };
}

function addSoundControl(button) {
  if (!window.AudioContext) return () => {};
  let audio;
  let enabled = false;
  button.hidden = false;

  function play(tones, gain = .035) {
    if (!enabled || audio?.state !== 'running') return;
    tones.forEach((frequency, index) => {
      const at = audio.currentTime + index * .065;
      const signal = audio.createOscillator();
      const envelope = audio.createGain();
      signal.type = 'sine';
      signal.frequency.value = frequency;
      envelope.gain.setValueAtTime(.001, at);
      envelope.gain.exponentialRampToValueAtTime(gain, at + .012);
      envelope.gain.exponentialRampToValueAtTime(.001, at + .17);
      signal.connect(envelope).connect(audio.destination);
      signal.start(at);
      signal.stop(at + .18);
    });
  }

  button.addEventListener('click', async () => {
    enabled = !enabled;
    button.setAttribute('aria-pressed', String(enabled));
    button.textContent = enabled ? 'Sound on' : 'Sound off';
    if (!enabled) return;
    try {
      audio ??= new AudioContext();
      await audio.resume();
      play([523.25, 659.25]);
    } catch {
      enabled = false;
      button.setAttribute('aria-pressed', 'false');
      button.textContent = 'Sound off';
    }
  });

  return play;
}

export function initLearningActivity(activity) {
  const stage = activity.querySelector('[data-activity-stage]');
  const canvas = stage.querySelector('canvas');
  const fallback = activity.querySelector('[data-activity-calendar]');
  const viewControls = activity.querySelector('.ws-activity-views');
  const navigation = activity.querySelector('.ws-activity-navigation');
  const highlights = activity.querySelector('.ws-activity-highlights');
  const tooltip = activity.querySelector('[data-activity-tooltip]');
  const reset = activity.querySelector('[data-activity-reset]');
  const rangeDates = activity.querySelectorAll('[data-activity-range] time');
  const inspect = activity.querySelector('.ws-activity-inspect');
  const date = inspect.querySelector('input');
  const detail = inspect.querySelector('output');
  const weeks = [...fallback.querySelectorAll('[data-activity-week]')];
  const months = [...fallback.querySelectorAll('.ws-activity-months span')]
    .map((node, week) => [week, node.textContent.trim()]).filter(([, name]) => name);
  const days = weeks.flatMap((week, column) => [...week.children].flatMap((tile, row) => {
    if (!tile.dataset.activityDate) return [];
    return [{
      date: tile.dataset.activityDate, label: tile.title, count: Number(tile.dataset.activityCount),
      level: Number(tile.dataset.activityLevel), week: column, row,
    }];
  }));
  if (!days.length) return;

  const tokens = getComputedStyle(activity);
  const token = name => tokens.getPropertyValue(name).trim();
  const theme = {
    levels: [0, 1, 2, 3, 4].map(level => token('--activity-level-' + level)),
    ink: token('--color-text'),
    focus: token('--color-focus'),
    warm: token('--color-credit'),
    muted: token('--color-text-muted'),
    ground: token('--color-paper'),
    shadow: 'color-mix(in srgb, ' + token('--color-text') + ' 27%, transparent)',
  };
  const scene = createActivityScene(canvas, days, months, theme);
  if (!scene) return;

  const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const markers = getHighlights(days);
  const daysByDate = new Map(days.map((day, index) => [day.date, index]));
  const dateLabel = new Intl.DateTimeFormat('en-GB', { day: '2-digit', month: 'short', year: 'numeric', timeZone: 'UTC' });
  const sound = addSoundControl(activity.querySelector('[data-activity-sound]'));
  let pinned = days.length - 1;
  let hovered = null;
  let preview = null;
  let locked = null;
  let drag = null;
  let view = 'calendar';
  let progress = 0;
  let yaw = NORMAL_YAW;
  let goalYaw = NORMAL_YAW;
  let frame = 0;
  let lastTime = 0;
  let firstWeek = 0;
  let visibleWeeks = weeks.length;

  function fitWindow() {
    const columns = stage.clientWidth < 600 ? Math.min(26, weeks.length) : weeks.length;
    const week = days[pinned].week;
    const newestStart = weeks.length - columns;
    let start = columns === visibleWeeks ? firstWeek : newestStart;
    if (week < start || week >= start + columns) {
      start = clamp(week - Math.floor(columns / 2), 0, newestStart);
    }
    if (firstWeek === start && visibleWeeks === columns) return;

    firstWeek = start;
    visibleWeeks = columns;
    const from = days.find(day => day.week >= start);
    const until = days.findLast(day => day.week < start + columns);
    for (const [index, day] of [from, until].entries()) {
      rangeDates[index].dateTime = day.date;
      rangeDates[index].textContent = dateLabel.format(new Date(day.date));
    }
  }

  function draw(now) {
    frame = 0;
    const delta = Math.min(40, now - lastTime);
    const target = view === 'skyline' ? 1 : 0;
    if (motion.matches) {
      progress = target;
      yaw = goalYaw;
    } else {
      const distance = target - progress;
      progress += Math.sign(distance) * Math.min(Math.abs(distance), delta / 940);
      yaw = Math.abs(goalYaw - yaw) < .05 ? goalYaw : yaw + (goalYaw - yaw) * Math.min(1, delta / 62);
    }
    const range = markers[preview ?? locked]?.range;
    fitWindow();
    scene.draw(progress, yaw, hovered ?? pinned, range ? index => index >= range.start && index <= range.end : null,
      firstWeek, visibleWeeks);
    lastTime = now;
    if (progress !== target || yaw !== goalYaw) frame = requestAnimationFrame(draw);
  }

  function render() {
    if (frame) return;
    lastTime = performance.now();
    frame = requestAnimationFrame(draw);
  }

  function select(index, withSound = false) {
    pinned = index;
    date.value = days[index].date;
    detail.textContent = days[index].label;
    if (withSound) sound([440 + days[index].level * 60], .014);
    render();
  }

  function showHover(index, x = 0, y = 0) {
    if (hovered !== index) {
      hovered = index;
      render();
    }
    canvas.toggleAttribute('data-over-date', index !== null);
    tooltip.hidden = index === null;
    if (index === null) return;

    tooltip.textContent = days[index].label;
    const left = clamp(x - tooltip.offsetWidth / 2, 6, stage.clientWidth - tooltip.offsetWidth - 6);
    const top = y >= 35 ? y - tooltip.offsetHeight - 8 : y + 11;
    tooltip.style.left = left + 'px';
    tooltip.style.top = clamp(top, 4, stage.clientHeight - tooltip.offsetHeight - 4) + 'px';
  }

  function updateView(next) {
    view = next;
    activity.dataset.view = view;
    reset.hidden = view !== 'skyline';
    navigation.querySelector('[data-activity-calendar-hint]').hidden = view === 'skyline';
    navigation.querySelector('[data-activity-skyline-hint]').hidden = view !== 'skyline';
    for (const button of viewControls.children) {
      button.setAttribute('aria-pressed', String(button.dataset.activityView === view));
    }
  }

  viewControls.addEventListener('click', event => {
    const button = event.target.closest('[data-activity-view]');
    if (!button || button.dataset.activityView === view) return;
    updateView(button.dataset.activityView);
    if (view === 'calendar') goalYaw = NORMAL_YAW;
    showHover(null);
    sound(view === 'skyline' ? [392, 523.25, 659.25] : [659.25, 523.25, 392]);
    render();
  });

  const resetOrbit = () => {
    goalYaw = NORMAL_YAW;
    showHover(null);
    render();
  };
  reset.addEventListener('click', resetOrbit);
  canvas.addEventListener('dblclick', () => { if (view === 'skyline') resetOrbit(); });

  function dayUnderPointer(event, persist = false) {
    const box = stage.getBoundingClientRect();
    const x = event.clientX - box.left;
    const y = event.clientY - box.top;
    const index = scene.hit(x, y);
    if (persist && index !== null) select(index, true);
    showHover(index, x, y);
  }

  canvas.addEventListener('pointerdown', event => {
    if (event.button !== 0 || view !== 'skyline') return;
    canvas.setPointerCapture(event.pointerId);
    drag = { id: event.pointerId, x: event.clientX, yaw, speed: 0, time: performance.now(), moved: false };
  });

  canvas.addEventListener('pointermove', event => {
    if (drag?.id === event.pointerId) {
      const distance = event.clientX - drag.x;
      if (drag.moved || Math.abs(distance) > 3) {
        drag.moved = true;
        const now = performance.now();
        const next = limitYaw(drag.yaw + distance * .32);
        drag.speed = (next - yaw) / Math.max(now - drag.time, 1);
        drag.time = now;
        yaw = goalYaw = next;
        canvas.setAttribute('data-dragging', '');
        showHover(null);
        render();
        return;
      }
    }
    if (event.pointerType === 'mouse') dayUnderPointer(event);
  });

  canvas.addEventListener('pointerup', event => {
    if (event.button !== 0) return;
    if (drag?.id === event.pointerId && drag.moved) {
      if (!motion.matches && performance.now() - drag.time < 100) goalYaw = limitYaw(yaw + drag.speed * 150);
      render();
    } else {
      dayUnderPointer(event, true);
    }
    drag = null;
    canvas.removeAttribute('data-dragging');
  });

  canvas.addEventListener('pointercancel', () => {
    drag = null;
    canvas.removeAttribute('data-dragging');
    showHover(null);
  });
  canvas.addEventListener('pointerleave', () => { if (!drag) showHover(null); });

  canvas.addEventListener('keydown', event => {
    let index;
    if (event.key === 'Home') index = 0;
    else if (event.key === 'End') index = days.length - 1;
    else if (Object.hasOwn(keySteps, event.key)) index = clamp(pinned + keySteps[event.key], 0, days.length - 1);
    else return;

    event.preventDefault();
    showHover(null);
    select(index, true);
  });

  date.addEventListener('input', () => {
    const index = daysByDate.get(date.value);
    if (index !== undefined) select(index);
  });
  date.addEventListener('blur', () => { date.value = days[pinned].date; });

  for (const button of highlights.children) {
    const marker = button.dataset.activityHighlight;
    const { description, range } = markers[marker];
    button.querySelector('strong').textContent = description;
    button.disabled = !range;
    if (!range) continue;

    const emphasize = value => {
      preview = value;
      render();
    };
    button.addEventListener('pointerenter', event => { if (event.pointerType === 'mouse') emphasize(marker); });
    button.addEventListener('pointerleave', () => emphasize(null));
    button.addEventListener('focus', () => emphasize(marker));
    button.addEventListener('blur', () => emphasize(null));
    button.addEventListener('click', () => {
      locked = locked === marker ? null : marker;
      preview = null;
      for (const candidate of highlights.children) {
        candidate.setAttribute('aria-pressed', String(candidate.dataset.activityHighlight === locked));
      }
      if (locked) select(range.end);
      render();
    });
  }

  fallback.hidden = true;
  stage.hidden = viewControls.hidden = navigation.hidden = inspect.hidden = highlights.hidden = false;
  updateView(view);
  select(pinned);
  let observedWidth = stage.clientWidth;
  new ResizeObserver(entries => {
    if (entries[0].contentRect.width !== observedWidth) {
      observedWidth = entries[0].contentRect.width;
      render();
    }
  }).observe(stage);
  motion.addEventListener('change', render);
}
