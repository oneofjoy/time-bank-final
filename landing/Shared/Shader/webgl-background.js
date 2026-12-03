(() => {
  const vertexSource = `
    attribute vec2 a_position;

    void main() {
      gl_Position = vec4(a_position, 0.0, 1.0);
    }
  `;

  const maxPixels = 900_000;
  const frameInterval = 1000 / 30;

  function compileShader(gl, type, source) {
    const shader = gl.createShader(type);
    if (!shader) return null;

    gl.shaderSource(shader, source);
    gl.compileShader(shader);
    if (gl.getShaderParameter(shader, gl.COMPILE_STATUS)) return shader;

    console.warn('Could not compile the TimeBank background shader:', gl.getShaderInfoLog(shader));
    gl.deleteShader(shader);
    return null;
  }

  function createRenderer(gl, fragmentSource, configureUniforms) {
    const vertex = compileShader(gl, gl.VERTEX_SHADER, vertexSource);
    const fragment = compileShader(gl, gl.FRAGMENT_SHADER, fragmentSource);
    const program = vertex && fragment ? gl.createProgram() : null;
    if (program) {
      gl.attachShader(program, vertex);
      gl.attachShader(program, fragment);
      gl.linkProgram(program);
    }
    if (vertex) gl.deleteShader(vertex);
    if (fragment) gl.deleteShader(fragment);
    if (!program) return null;

    if (!gl.getProgramParameter(program, gl.LINK_STATUS)) {
      console.warn('Could not link the TimeBank background shader:', gl.getProgramInfoLog(program));
      gl.deleteProgram(program);
      return null;
    }

    const buffer = gl.createBuffer();
    if (!buffer) {
      gl.deleteProgram(program);
      return null;
    }

    gl.useProgram(program);
    gl.bindBuffer(gl.ARRAY_BUFFER, buffer);
    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);
    const position = gl.getAttribLocation(program, 'a_position');
    gl.enableVertexAttribArray(position);
    gl.vertexAttribPointer(position, 2, gl.FLOAT, false, 0, 0);

    const setFrameUniforms = configureUniforms(gl, program);
    return (width, height, seconds) => {
      gl.viewport(0, 0, width, height);
      setFrameUniforms(width, height, seconds);
      gl.drawArrays(gl.TRIANGLES, 0, 3);
    };
  }

  window.timeBankMountShader = ({ canvas, surface, fragmentSource, configureUniforms }) => {
    if (!canvas || !surface) return;

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let inView = false;
    let attempted = false;
    let gl;
    let draw;
    let requestId = null;
    let lastFrame;
    let elapsed = 0;

    function stop() {
      if (requestId !== null) window.cancelAnimationFrame(requestId);
      requestId = null;
      lastFrame = undefined;
    }

    function frame(now) {
      if (!inView || document.hidden || reducedMotion.matches || !draw) {
        stop();
        return;
      }

      if (lastFrame === undefined || now - lastFrame >= frameInterval - 1) {
        elapsed += lastFrame === undefined ? 0 : (now - lastFrame) / 1000;
        lastFrame = now;
        draw(canvas.width, canvas.height, elapsed);
      }
      requestId = window.requestAnimationFrame(frame);
    }

    function updatePlayback() {
      if (!inView || document.hidden) {
        stop();
        return;
      }

      if (!attempted) {
        attempted = true;
        gl = canvas.getContext('webgl', {
          alpha: false,
          antialias: false,
          depth: false,
          powerPreference: 'low-power',
        });
        if (gl) draw = createRenderer(gl, fragmentSource, configureUniforms);
      }
      if (!draw) return;

      const { clientWidth, clientHeight } = surface;
      if (!clientWidth || !clientHeight) return;
      const scale = Math.min(window.devicePixelRatio || 1, 2, Math.sqrt(maxPixels / (clientWidth * clientHeight)));
      const width = Math.max(1, Math.floor(clientWidth * scale));
      const height = Math.max(1, Math.floor(clientHeight * scale));
      if (canvas.width !== width) canvas.width = width;
      if (canvas.height !== height) canvas.height = height;

      draw(width, height, elapsed);
      canvas.hidden = false;

      if (reducedMotion.matches) stop();
      else if (requestId === null) requestId = window.requestAnimationFrame(frame);
    }

    canvas.addEventListener('webglcontextlost', (event) => {
      event.preventDefault();
      stop();
      draw = null;
      canvas.hidden = true;
    });

    canvas.addEventListener('webglcontextrestored', () => {
      draw = createRenderer(gl, fragmentSource, configureUniforms);
      updatePlayback();
    });

    const visibility = new IntersectionObserver(([entry]) => {
      inView = entry.intersectionRatio >= 0.01;
      updatePlayback();
    }, { threshold: 0.01 });
    visibility.observe(surface);

    new ResizeObserver(updatePlayback).observe(surface);
    window.addEventListener('resize', updatePlayback);
    document.addEventListener('visibilitychange', updatePlayback);
    reducedMotion.addEventListener('change', updatePlayback);
  };
})();
