(() => {
  // Fluid Field simplex-noise shader adapted from the supplied threeui / Aura UI reference.
  const fragmentSource = `
#ifdef GL_FRAGMENT_PRECISION_HIGH
precision highp float;
#else
precision mediump float;
#endif

uniform float u_time;
uniform vec2 u_resolution;

// Compact 2D Simplex Noise
vec3 mod289(vec3 x) { return x - floor(x * (1.0 / 289.0)) * 289.0; }
vec2 mod289(vec2 x) { return x - floor(x * (1.0 / 289.0)) * 289.0; }
vec3 permute(vec3 x) { return mod289(((x*34.0)+1.0)*x); }

float snoise(vec2 v) {
    const vec4 C = vec4(0.211324865405187, 0.366025403784439, -0.577350269189626, 0.024390243902439);
    vec2 i  = floor(v + dot(v, C.yy));
    vec2 x0 = v -   i + dot(i, C.xx);
    vec2 i1 = (x0.x > x0.y) ? vec2(1.0, 0.0) : vec2(0.0, 1.0);
    vec4 x12 = x0.xyxy + C.xxzz;
    x12.xy -= i1;
    i = mod289(i);
    vec3 p = permute(permute(i.y + vec3(0.0, i1.y, 1.0)) + i.x + vec3(0.0, i1.x, 1.0));
    vec3 m = max(0.5 - vec3(dot(x0,x0), dot(x12.xy,x12.xy), dot(x12.zw,x12.zw)), 0.0);
    m = m*m;
    m = m*m;
    vec3 x = 2.0 * fract(p * C.www) - 1.0;
    vec3 h = abs(x) - 0.5;
    vec3 ox = floor(x + 0.5);
    vec3 a0 = x - ox;
    m *= 1.79284291400159 - 0.85373472095314 * (a0*a0 + h*h);
    vec3 g;
    g.x  = a0.x  * x0.x  + h.x  * x0.y;
    g.yz = a0.yz * x12.xz + h.yz * x12.yw;
    return 130.0 * dot(m, g);
}

void main() {
    vec2 screen = gl_FragCoord.xy / u_resolution.xy;
    vec2 uv = screen;
    uv.x *= u_resolution.x / u_resolution.y;

    float light = 1.0 - smoothstep(0.10, 0.95, distance(screen, vec2(0.24, 0.82)));
    vec3 baseColor = mix(vec3(0.69, 0.76, 0.83), vec3(0.84, 0.89, 0.93), light);
    vec2 st = uv * 0.7;
    st += vec2(snoise(st + u_time * 0.05), snoise(st - u_time * 0.05)) * 0.3;

    float beam = smoothstep(0.1, 0.8, snoise(vec2(st.x + st.y * 1.5 - u_time * 0.15, u_time * 0.02)));
    float warmth = smoothstep(-0.55, 0.66, snoise(uv * 1.5 + u_time * 0.1));
    vec3 tint = mix(vec3(0.38, 0.54, 0.71), vec3(0.88, 0.64, 0.53), warmth);

    gl_FragColor = vec4(mix(baseColor, tint, beam * 0.78), 1.0);
}
`;

  function configureUniforms(gl, program) {
    const resolution = gl.getUniformLocation(program, 'u_resolution');
    const time = gl.getUniformLocation(program, 'u_time');

    return (width, height, seconds) => {
      gl.uniform2f(resolution, width, height);
      gl.uniform1f(time, seconds);
    };
  }

  const canvas = document.querySelector('.auth-fluid');
  window.timeBankMountShader({ canvas, surface: canvas?.parentElement, fragmentSource, configureUniforms });
})();
