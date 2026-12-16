const noise = /* glsl */ `
    float hash(vec2 p) {
        p = fract(p * vec2(123.34, 456.21));
        p += dot(p, p + 45.32);
        return fract(p.x * p.y);
    }

    float noise(vec2 p) {
        vec2 i = floor(p);
        vec2 f = fract(p);
        f = f * f * (3.0 - 2.0 * f);
        return mix(mix(hash(i), hash(i + vec2(1, 0)), f.x), mix(hash(i + vec2(0, 1)), hash(i + vec2(1, 1)), f.x), f.y);
    }

    float fbm(vec2 p) {
        return noise(p) * 0.55 + noise(p * 2.1 + 7.0) * 0.3 + noise(p * 4.3 + 3.0) * 0.15;
    }
`;

export const photoVertex = /* glsl */ `
    uniform float uSpeed;
    uniform float uTime;
    varying vec2 vUv;

    void main() {
        vUv = uv;
        vec3 p = position;
        // The photo bows towards the viewer while travelling, like cloth in wind.
        p.z += sin(uv.x * 3.1416) * sin(uv.y * 3.1416) * uSpeed * 0.9;
        p.z += sin(uv.x * 7.0 + uTime * 1.6) * uSpeed * 0.16;
        gl_Position = projectionMatrix * modelViewMatrix * vec4(p, 1.0);
    }
`;

/** The photo burns in and out along a red edge, and ripples under the pointer. */
export const photoFragment = /* glsl */ `
    uniform sampler2D uMap;
    uniform float uReveal;
    uniform float uTime;
    uniform float uSpeed;
    uniform float uHover;
    uniform float uDim;
    uniform float uSeed;
    uniform vec2 uPointer;
    uniform vec2 uCover;
    uniform float uAspect;
    varying vec2 vUv;
    ${noise}

    void main() {
        vec2 fromPointer = (vUv - uPointer) * vec2(uAspect, 1.0);
        float away = length(fromPointer);
        float ripple = sin(away * 34.0 - uTime * 5.0) * smoothstep(0.42, 0.0, away) * uHover * 0.009;
        vec2 uv = (vUv - 0.5) * uCover + 0.5 + normalize(fromPointer + 0.0001) * ripple;

        float burn = fbm(vUv * vec2(uAspect, 1.0) * 4.0 + uSeed) * 0.8 + length(vUv - 0.5) * 0.35;
        float front = uReveal * 1.35 - 0.12 - burn;
        if (front < 0.0) discard;

        float split = uSpeed * 0.018 + ripple * 0.6;
        vec3 color = vec3(
            texture2D(uMap, uv + vec2(split, 0.0)).r,
            texture2D(uMap, uv).g,
            texture2D(uMap, uv - vec2(split, 0.0)).b
        );

        float burning = 1.0 - smoothstep(0.9, 1.0, uReveal);
        float ember = smoothstep(0.1, 0.0, front) * burning;
        color = mix(color, vec3(1.0, 0.0, 0.0), ember);
        color += vec3(1.0, 0.55, 0.45) * smoothstep(0.025, 0.0, front) * burning;

        gl_FragColor = vec4(color * uDim, 1.0);
    }
`;

export const ringVertex = /* glsl */ `
    varying vec2 vUv;
    varying float vDepth;

    void main() {
        vUv = uv;
        vec4 view = modelViewMatrix * vec4(position, 1.0);
        vDepth = -view.z;
        gl_Position = projectionMatrix * view;
    }
`;

export const ringFragment = /* glsl */ `
    uniform sampler2D uMap;
    uniform float uGlow;
    uniform float uNear;
    varying vec2 vUv;
    varying float vDepth;

    void main() {
        float letter = texture2D(uMap, vUv).a;
        float fade = smoothstep(46.0, 8.0, vDepth) * smoothstep(uNear * 0.6, uNear + 1.0, vDepth);
        gl_FragColor = vec4(1.0, 0.0, 0.0, letter * fade * uGlow);
    }
`;

export const quoteVertex = /* glsl */ `
    attribute vec4 aSeed;
    uniform float uTime;
    uniform float uCamera;
    uniform float uLength;
    uniform float uScale;
    varying vec4 vSeed;
    varying float vFade;

    void main() {
        vSeed = aSeed;
        vec3 p = position;
        p.x += sin(uTime * (0.2 + aSeed.x * 0.3) + aSeed.y * 6.28) * 0.35;
        p.y += cos(uTime * (0.15 + aSeed.y * 0.3) + aSeed.x * 6.28) * 0.35;
        // The swarm repeats along the tunnel, so it never runs out.
        p.z = uCamera - mod(uCamera - p.z - uTime * 0.25, uLength);
        vec4 view = viewMatrix * vec4(p, 1.0);
        float depth = -view.z;
        vFade = smoothstep(0.3, 2.5, depth) * smoothstep(uLength, uLength * 0.4, depth);
        gl_PointSize = uScale * (0.05 + aSeed.z * 0.13) / max(depth, 0.1);
        gl_Position = projectionMatrix * view;
    }
`;

/** Particles are the logo's own quotation marks, tumbling through the dark. */
export const quoteFragment = /* glsl */ `
    uniform sampler2D uMap;
    uniform float uTime;
    varying vec4 vSeed;
    varying float vFade;

    void main() {
        float angle = vSeed.y * 6.28 + uTime * (vSeed.x - 0.5);
        vec2 p = gl_PointCoord - 0.5;
        p = mat2(cos(angle), -sin(angle), sin(angle), cos(angle)) * p * 1.35 + 0.5;
        if (p.x < 0.0 || p.x > 1.0 || p.y < 0.0 || p.y > 1.0) discard;
        float glyph = texture2D(uMap, vec2(p.x, 1.0 - p.y)).a;
        vec3 color = vSeed.w > 0.45 ? vec3(1.0, 0.0, 0.0) : vec3(1.0);
        gl_FragColor = vec4(color, glyph * vFade * 0.85);
    }
`;
