const radians = degrees => degrees * Math.PI / 180;
export const clamp = (value, min, max) => Math.min(max, Math.max(min, value));
const mix = (start, end, progress) => start + (end - start) * progress;
const ease = progress => progress < .5 ? 4 * progress ** 3 : 1 - (-2 * progress + 2) ** 3 / 2;

function camera(progress, yaw, pitch) {
  const turn = radians(yaw * progress);
  const elevation = radians(mix(90, pitch, progress));
  return { cos: Math.cos(turn), sin: Math.sin(turn), rise: Math.cos(elevation), depth: Math.sin(elevation) };
}

function project(view, x, y, z = 0) {
  return [
    x * view.cos - y * view.sin,
    (x * view.sin + y * view.cos) * view.depth - z * view.rise,
  ];
}

function inside(quad, x, y) {
  let positive = false;
  let negative = false;
  for (let i = 0; i < 4; i++) {
    const [ax, ay] = quad[i];
    const [bx, by] = quad[(i + 1) % 4];
    const cross = (bx - ax) * (y - ay) - (by - ay) * (x - ax);
    positive ||= cross > 0;
    negative ||= cross < 0;
    if (positive && negative) return false;
  }
  return true;
}

export function createActivityScene(canvas, days, months, theme) {
  const context = canvas.getContext('2d');
  if (!context) return null;

  const stage = canvas.parentElement;
  const strongest = Math.max(1, ...days.map(day => day.count));
  const cells = days.map((day, index) => ({
    ...day, index, solid: day.count ? .3 + day.count / strongest * 4.6 : .06,
  }));
  const shades = theme.levels.map(color => [
    color,
    'color-mix(in srgb, ' + color + ' 75%, ' + theme.ink + ')',
    'color-mix(in srgb, ' + color + ' 55%, ' + theme.ink + ')',
  ]);
  let width = 0;
  let weekCount = 0;
  let ratio;
  let flatHeight;
  let skylineHeight;
  let painted = [];

  function resize(weeks) {
    const nextWidth = stage.clientWidth;
    if (!nextWidth || (nextWidth === width && weeks === weekCount)) return;
    width = nextWidth;
    weekCount = weeks;
    ratio = Math.min(window.devicePixelRatio || 1, 2);
    flatHeight = Math.round(width * 7 / weeks + 31);
    skylineHeight = clamp(Math.round(width * .55 + 22), 180, 330);
    const height = Math.max(flatHeight, skylineHeight);
    canvas.width = Math.round(width * ratio);
    canvas.height = Math.round(height * ratio);
    canvas.style.height = height + 'px';
  }

  function paint(quad, fill, outline) {
    context.beginPath();
    context.moveTo(...quad[0]);
    for (const point of quad.slice(1)) context.lineTo(...point);
    context.closePath();
    context.fillStyle = fill;
    context.fill();
    if (outline) {
      context.lineWidth = 1.5;
      context.strokeStyle = outline;
      context.stroke();
    }
  }

  function paintSide(quad, color, solid) {
    if (!solid) {
      paint(quad, color);
      return;
    }
    const light = context.createLinearGradient(...quad[0], ...quad[3]);
    light.addColorStop(0, 'color-mix(in srgb, ' + color + ' 77%, ' + theme.ink + ')');
    light.addColorStop(1, color);
    paint(quad, light);
  }

  function draw(progress, yaw, selected, emphasize, firstWeek, weeks) {
    resize(weeks);
    if (!width) return;
    const angle = ease(progress);
    const view = camera(angle, yaw, 38);
    const height = mix(flatHeight, skylineHeight, ease(Math.min(progress * 1.4, 1)));
    stage.style.height = height.toFixed(1) + 'px';
    const top = mix(21, 13, angle);
    const left = mix(width >= 560 ? 33 : 12, 14, angle);
    const right = 15;
    const bottom = mix(9, 17, angle);

    // Keep the entire grid and its tallest bars within the stage throughout the turn.
    const bounds = [project(view, 0, 0), project(view, weeks, 0),
      project(view, 0, 7 + .9 * angle), project(view, weeks, 7 + .9 * angle)];
    const visible = [];
    for (const day of cells) {
      const week = day.week - firstWeek;
      if (week < 0 || week >= weeks) continue;
      const wave = ease(clamp(progress * 1.45 - week / weeks * .45, 0, 1));
      const z = day.solid * wave + (day.index === selected ? .25 * angle : 0);
      for (const x of [week, week + 1]) {
        bounds.push(project(view, x, day.row, z), project(view, x, day.row + 1, z));
      }
      visible.push({ day, week, z, distance: week * view.sin + day.row * view.cos });
    }
    const xs = bounds.map(point => point[0]);
    const ys = bounds.map(point => point[1]);
    const minX = Math.min(...xs);
    const minY = Math.min(...ys);
    const spanX = Math.max(...xs) - minX;
    const spanY = Math.max(...ys) - minY;
    const scale = Math.min((width - left - right) / spanX, (height - top - bottom) / spanY);
    const baseX = left + (width - left - right - spanX * scale) / 2;
    const baseY = top + (height - top - bottom - spanY * scale) / 2;
    const point = (x, y, z) => {
      const [px, py] = project(view, x, y, z);
      return [baseX + (px - minX) * scale, baseY + (py - minY) * scale];
    };

    context.setTransform(ratio, 0, 0, ratio, 0, 0);
    context.clearRect(0, 0, width, canvas.height / ratio);
    if (angle > .02) {
      context.save();
      context.globalAlpha = .6 * angle;
      context.shadowColor = theme.shadow;
      context.shadowBlur = 16 * angle;
      context.shadowOffsetY = 6 * angle;
      paint([point(-.3, -.3), point(weeks + .3, -.3), point(weeks + .3, 7.3), point(-.3, 7.3)], theme.ground);
      context.restore();
    }
    const gap = mix(.08, .1, angle);
    visible.sort((a, b) => a.distance - b.distance);
    painted = visible.map(({ day, week, z }) => {
      const { index } = day;
      const x = week + gap;
      const y = day.row + gap;
      const farX = week + 1 - gap;
      const farY = day.row + 1 - gap;
      const surface = [point(x, y, z), point(farX, y, z), point(farX, farY, z), point(x, farY, z)];
      const faces = [];
      context.globalAlpha = !emphasize || emphasize(index) || selected === index ? 1 : .24;
      if (z * view.rise * scale > .4) {
        const back = [point(x, farY), point(farX, farY), surface[2], surface[3]];
        faces.push(back);
        paintSide(back, shades[day.level][2], day.count > 0);
        if (Math.abs(view.sin) * scale > .35) {
          const side = view.sin > 0
            ? [point(farX, y), point(farX, farY), surface[2], surface[1]]
            : [point(x, y), point(x, farY), surface[3], surface[0]];
          faces.push(side);
          paintSide(side, shades[day.level][1], day.count > 0);
        }
      }
      const outline = index === selected ? (day.level >= 3 ? theme.warm : theme.focus) : null;
      paint(surface, shades[day.level][0], outline);
      if (day.count && angle > .2) {
        context.save();
        context.globalAlpha *= .55 * angle;
        context.beginPath();
        context.moveTo(...surface[3]);
        context.lineTo(...surface[0]);
        context.lineTo(...surface[1]);
        context.lineWidth = .8;
        context.strokeStyle = theme.ground;
        context.stroke();
        context.restore();
      }
      return { index, surface, faces };
    });

    context.globalAlpha = 1;
    context.fillStyle = theme.muted;
    context.font = '11px "DM Sans", sans-serif';
    let lastLabel = -50;
    for (const [week, label] of months) {
      if (week < firstWeek || week >= firstWeek + weeks) continue;
      const [x, y] = point(week - firstWeek, angle * 7.9);
      if (x - lastLabel < (width < 560 ? 41 : 32) || x + 22 > width) continue;
      context.fillText(label, x, y + mix(-6, 10, angle));
      lastLabel = x;
    }
    if (width >= 560 && angle < .5) {
      context.globalAlpha = 1 - angle * 2;
      for (const [row, label] of [[0, 'Mon'], [2, 'Wed'], [4, 'Fri']]) {
        context.fillText(label, 8, point(0, row + .65)[1]);
      }
      context.globalAlpha = 1;
    }
  }

  function hit(x, y) {
    for (let i = painted.length - 1; i >= 0; i--) {
      const { index, surface, faces } = painted[i];
      if (inside(surface, x, y) || faces.some(face => inside(face, x, y))) return index;
    }
    return null;
  }

  return { draw, hit };
}
