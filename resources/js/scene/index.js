import {
    BufferAttribute,
    BufferGeometry,
    CanvasTexture,
    Color,
    DoubleSide,
    LinearFilter,
    Mesh,
    PerspectiveCamera,
    PlaneGeometry,
    Points,
    RepeatWrapping,
    RingGeometry,
    Scene,
    ShaderMaterial,
    Texture,
    Vector2,
    WebGLRenderer,
} from 'three';
import { animate } from 'motion';
import { showTitle } from '../motion';
import { photoFragment, photoVertex, quoteFragment, quoteVertex, ringFragment, ringVertex } from './shaders';

const FOV = 50;
const REST_DISTANCE = 6;
const GAP = 18;
const RING_STEP = 2.6;
const PHRASE = 'BUILT ON LIES_CRAFT INTO TRUTH ';
const MAX_TEXTURE = 1400;

const clamp = (value, min = 0, max = 1) => Math.min(max, Math.max(min, value));
const smooth = (from, to, value) => {
    const x = clamp((value - from) / (to - from));

    return x * x * (3 - 2 * x);
};

/**
 * A flight through a tunnel of the brand's own words. Each [data-drop] waits along the way;
 * when the camera arrives, its photo lines up with the [data-drop-photo] box in the page,
 * so CSS stays in charge of the layout.
 */
export async function startScene(section) {
    const stage = section.querySelector('[data-stage]');
    const canvas = section.querySelector('canvas');
    const drops = [...section.querySelectorAll('[data-drop]')];
    const jumps = [...section.querySelectorAll('[data-jump]')];
    const isTouch = matchMedia('(hover: none)').matches;

    const renderer = new WebGLRenderer({ canvas, antialias: !isTouch, powerPreference: 'high-performance' });
    let pixelRatio = Math.min(devicePixelRatio, isTouch ? 1.5 : 2);
    renderer.setPixelRatio(pixelRatio);
    renderer.setClearColor(new Color('#0b0b0b'), 1);

    const scene = new Scene();
    const camera = new PerspectiveCamera(FOV, 1, 0.1, 80);

    await document.fonts.load('400 100px "Bebas Neue"').catch(() => {});

    const rings = addRings(scene, drops.length);
    const quotes = addQuotes(scene, isTouch ? 260 : 520);
    const plane = new PlaneGeometry(1, 1, 24, 24);
    const photos = drops.map((drop, index) => addPhoto(scene, plane, index));
    const extras = drops.flatMap((drop, index) =>
        JSON.parse(drop.dataset.extras ?? '[]')
            .slice(0, 2)
            .map((url, side) => ({ url, ...addExtra(scene, plane, index, side) })),
    );

    // The first photo has to be there for the opening; the rest can follow.
    await loadPhoto(photos[0], drops[0].querySelector('[data-drop-photo] img'));
    Promise.all([
        ...photos.slice(1).map((photo, index) => loadPhoto(photo, drops[index + 1].querySelector('[data-drop-photo] img'))),
        ...extras.map((extra) => loadPhoto(extra, { src: extra.url })),
    ]).catch(() => {});

    // Took too long: the plain version is already being read, so leave it alone.
    if (section.classList.contains('is-static')) {
        renderer.dispose();

        return;
    }

    let width = 1;
    let height = 1;

    const layout = () => {
        width = stage.clientWidth;
        height = stage.clientHeight;
        renderer.setSize(width, height, false);
        camera.aspect = width / height;
        camera.updateProjectionMatrix();

        const unit = (2 * REST_DISTANCE * Math.tan((FOV * Math.PI) / 360)) / height;
        const origin = stage.getBoundingClientRect();

        photos.forEach((photo, index) => {
            const box = drops[index].querySelector('[data-drop-photo]').getBoundingClientRect();
            photo.mesh.scale.set(box.width * unit, box.height * unit, 1);
            photo.mesh.position.x = (box.left - origin.left + box.width / 2 - width / 2) * unit;
            photo.mesh.position.y = -(box.top - origin.top + box.height / 2 - height / 2) * unit;
            fitPhoto(photo);
        });

        quotes.uniforms.uScale.value = height * pixelRatio;
        const spread = clamp(camera.aspect, 0.45, 1.5);
        extras.forEach(({ mesh, side }) => {
            mesh.position.x = (side ? 1 : -1) * (1.1 + spread * 1.5);
        });
    };

    const intro = { offset: 1 };
    const pointer = new Vector2();
    const drift = new Vector2();
    const last = drops.length - 1;
    let travelled = 0;
    let speed = 0;
    let active = -1;
    let hovered = -1;
    let hover = 0;

    const scrolledTo = () => {
        const room = section.offsetHeight - stage.offsetHeight;

        if (last === 0 || room <= 0) {
            return 0;
        }

        const position = clamp(-section.getBoundingClientRect().top / room) * (last + 0.15);
        const index = Math.min(Math.floor(position), last);

        // Rest at each drop, travel quickly between them.
        return index + (index === last ? 0 : smooth(0.16, 0.9, position - index));
    };

    const activate = (index) => {
        if (index === active) {
            return;
        }

        active = index;
        drops.forEach((drop, position) => {
            drop.toggleAttribute('data-active', position === index);
            drop.inert = position !== index;
        });
        jumps.forEach((jump, position) => jump.setAttribute('aria-current', String(position === index)));

        if (index >= 0) {
            showTitle(drops[index].querySelector('[data-title]'));
        }
    };

    const draw = (time, delta) => {
        const target = scrolledTo();
        const before = travelled;
        travelled += (target - travelled) * (1 - Math.exp(-delta * 5.5));
        const t = travelled - intro.offset;
        const pace = clamp((Math.abs(travelled - before) / Math.max(delta, 0.001)) * 0.8 + Math.sin(intro.offset * Math.PI) * 0.9);
        speed += (pace - speed) * (1 - Math.exp(-delta * 7));

        if (isTouch) {
            pointer.set(Math.sin(time * 0.5) * 0.5, Math.cos(time * 0.37) * 0.5);
        }

        drift.lerp(pointer, 1 - Math.exp(-delta * 3));
        // The camera swings around the photo, so the photo itself stays in place.
        const swing = Math.min(1, camera.aspect);
        camera.position.set(drift.x * 0.6 * swing, drift.y * 0.35 * swing, -t * GAP);
        camera.rotation.set(-camera.position.y / (REST_DISTANCE * 1.15), camera.position.x / (REST_DISTANCE * 1.15), drift.x * -0.012);

        photos.forEach((photo, index) => {
            const local = t - index;
            const { uniforms } = photo.mesh.material;
            const reveal = smooth(-0.5, -0.04, local) * (1 - smooth(0.06, 0.26, local));
            photo.mesh.visible = photo.ready && reveal > 0.001;
            uniforms.uReveal.value = reveal;
            uniforms.uTime.value = time;
            uniforms.uSpeed.value = speed;
            hover += ((hovered === index ? 1 : 0) - hover) * (index === active ? 1 - Math.exp(-delta * 5) : 0);
            uniforms.uHover.value = index === active ? hover : 0;
            photo.mesh.rotation.y = drift.x * 0.07 + local * 0.25;
            photo.mesh.rotation.x = -drift.y * 0.05;
        });

        extras.forEach(({ mesh, ready, side }) => {
            const ahead = camera.position.z - mesh.position.z;
            mesh.visible = ready && ahead > 0.2 && ahead < 15;
            mesh.material.uniforms.uReveal.value = smooth(14, 8, ahead);
            mesh.material.uniforms.uTime.value = time;
            mesh.material.uniforms.uSpeed.value = speed * 0.6;
            mesh.rotation.y = (side ? -1 : 1) * 0.55;
            mesh.rotation.z = Math.sin(time * 0.4 + side * 2) * 0.05;
        });

        rings.forEach((ring, index) => {
            ring.rotation.z = (index % 2 ? 1 : -1) * (time * 0.045 + t * 0.9) + index * 0.6;
            ring.material.uniforms.uGlow.value = 0.32 + speed * 0.68;
            // At rest, rings in front of the photo fade away.
            ring.material.uniforms.uNear.value = 7 - clamp(speed * 2) * 5;
        });

        quotes.uniforms.uTime.value = time;
        quotes.uniforms.uCamera.value = camera.position.z;

        activate(intro.offset > 0.12 ? -1 : Math.abs(t - Math.round(t)) < 0.2 ? Math.round(t) : -1);
        renderer.render(scene, camera);
    };

    // Draw only while the scene can be seen, and lower the resolution on slow phones.
    let frame = 0;
    let previous = 0;
    let slowFrames = 0;

    const loop = (now) => {
        const raw = (now - previous) / 1000;
        const delta = Math.min(raw, 0.05);
        previous = now;
        slowFrames = raw > 0.024 && raw < 0.2 ? slowFrames + 1 : Math.max(0, slowFrames - 1);

        if (slowFrames > 40 && pixelRatio > 0.8) {
            pixelRatio = Math.max(0.8, pixelRatio * 0.75);
            renderer.setPixelRatio(pixelRatio);
            slowFrames = 0;
            layout();
        }

        draw(now / 1000, delta);
        frame = requestAnimationFrame(loop);
    };

    let inView = true;
    const run = () => {
        cancelAnimationFrame(frame);

        if (inView && !document.hidden) {
            previous = performance.now();
            frame = requestAnimationFrame(loop);
        }
    };

    new IntersectionObserver(([entry]) => {
        inView = entry.isIntersecting;
        run();
    }).observe(stage);
    document.addEventListener('visibilitychange', run);
    new ResizeObserver(layout).observe(stage);

    canvas.addEventListener('webglcontextlost', () => {
        cancelAnimationFrame(frame);
        section.classList.add('is-static');
        drops.forEach((drop) => (drop.inert = false));
    });

    if (!isTouch) {
        stage.addEventListener('pointermove', (event) => {
            const bounds = stage.getBoundingClientRect();
            pointer.set(((event.clientX - bounds.left) / bounds.width) * 2 - 1, -(((event.clientY - bounds.top) / bounds.height) * 2 - 1));
        });
    }

    drops.forEach((drop, index) => {
        const box = drop.querySelector('[data-drop-photo]');
        box.addEventListener('pointermove', (event) => {
            const bounds = box.getBoundingClientRect();
            hovered = index;
            photos[index].mesh.material.uniforms.uPointer.value.set(
                (event.clientX - bounds.left) / bounds.width,
                1 - (event.clientY - bounds.top) / bounds.height,
            );
        });
        ['pointerleave', 'pointercancel', 'pointerup'].forEach((name) => box.addEventListener(name, () => (hovered = -1)));
    });

    jumps.forEach((jump, index) => {
        jump.addEventListener('click', () => {
            const room = section.offsetHeight - stage.offsetHeight;
            scrollTo({ top: section.getBoundingClientRect().top + scrollY + (room * index) / (last + 0.15), behavior: 'smooth' });
        });
    });

    layout();
    travelled = scrolledTo();
    section.classList.add('is-live');

    // Coming back mid-page should not replay the opening.
    if (travelled > 0.01 || scrollY > innerHeight) {
        intro.offset = 0;
    } else {
        animate(1, 0, { duration: 2.4, ease: [0.16, 0.8, 0.2, 1], onUpdate: (value) => (intro.offset = value) });
    }

    run();
}

function addRings(scene, stops) {
    const texture = new CanvasTexture(drawPhrase());
    texture.wrapS = RepeatWrapping;
    texture.anisotropy = 4;
    texture.generateMipmaps = true;

    const count = Math.ceil((stops * GAP + 34) / RING_STEP);

    return Array.from({ length: count }, (_, index) => {
        const inner = 3.3 + (index % 3) * 0.75;
        const geometry = new RingGeometry(inner, inner + 0.85, 96, 1);
        const { uv, position } = geometry.attributes;
        const repeats = 2 + (index % 3);

        // Wrap the words around the ring instead of laying them flat across it.
        const perRow = 97;
        for (let i = 0; i < position.count; i++) {
            uv.setXY(i, (1 - (i % perRow) / 96) * repeats, i < perRow ? 0 : 1);
        }

        const ring = new Mesh(
            geometry,
            new ShaderMaterial({
                vertexShader: ringVertex,
                fragmentShader: ringFragment,
                uniforms: { uMap: { value: texture }, uGlow: { value: 0.3 }, uNear: { value: 7 } },
                transparent: true,
                depthWrite: false,
                side: DoubleSide,
            }),
        );
        ring.position.z = GAP - index * RING_STEP;
        scene.add(ring);

        return ring;
    });
}

function drawPhrase() {
    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d');
    canvas.width = 1024;
    canvas.height = 128;
    context.font = '400 150px "Bebas Neue", "Arial Narrow", sans-serif';
    context.scale(canvas.width / context.measureText(PHRASE).width, 1);
    context.fillStyle = '#fff';
    context.textBaseline = 'alphabetic';
    context.fillText(PHRASE, 0, 117);

    return canvas;
}

function addQuotes(scene, count) {
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = 128;
    const context = canvas.getContext('2d');
    context.font = '400 250px "Bebas Neue", "Arial Narrow", sans-serif';
    context.fillStyle = '#fff';
    context.textAlign = 'center';
    context.fillText('“', 64, 205);

    const length = 34;
    const positions = new Float32Array(count * 3);
    const seeds = new Float32Array(count * 4);

    for (let i = 0; i < count; i++) {
        const angle = Math.random() * Math.PI * 2;
        const radius = 1.2 + Math.random() * 5.5;
        positions.set([Math.cos(angle) * radius, Math.sin(angle) * radius, -Math.random() * length], i * 3);
        seeds.set([Math.random(), Math.random(), Math.random() ** 2, Math.random()], i * 4);
    }

    const geometry = new BufferGeometry();
    geometry.setAttribute('position', new BufferAttribute(positions, 3));
    geometry.setAttribute('aSeed', new BufferAttribute(seeds, 4));

    const material = new ShaderMaterial({
        vertexShader: quoteVertex,
        fragmentShader: quoteFragment,
        uniforms: {
            uMap: { value: new CanvasTexture(canvas) },
            uTime: { value: 0 },
            uCamera: { value: 0 },
            uLength: { value: length },
            uScale: { value: 800 },
        },
        transparent: true,
        depthWrite: false,
    });
    const points = new Points(geometry, material);
    points.frustumCulled = false;
    scene.add(points);

    return material;
}

function addPhoto(scene, geometry, index) {
    const mesh = new Mesh(
        geometry,
        new ShaderMaterial({
            vertexShader: photoVertex,
            fragmentShader: photoFragment,
            uniforms: {
                uMap: { value: null },
                uReveal: { value: 0 },
                uTime: { value: 0 },
                uSpeed: { value: 0 },
                uHover: { value: 0 },
                uDim: { value: 1 },
                uSeed: { value: index * 9.7 },
                uPointer: { value: new Vector2(0.5, 0.5) },
                uCover: { value: new Vector2(1, 1) },
                uAspect: { value: 1 },
            },
            side: DoubleSide,
        }),
    );
    mesh.position.z = -index * GAP - REST_DISTANCE;
    mesh.visible = false;
    scene.add(mesh);

    return { mesh, ready: false };
}

/** Smaller photos of the same drop, hung in the tunnel to fly past on the way there. */
function addExtra(scene, geometry, index, side) {
    const photo = addPhoto(scene, geometry, index + side * 0.37 + 0.5);
    photo.mesh.position.set(0, side ? -0.7 : 0.8, -index * GAP + (side ? 2.5 : 6.5));
    photo.mesh.scale.set(1.9, 1.9, 1);
    photo.mesh.material.uniforms.uDim.value = 0.85;
    photo.side = side;

    return photo;
}

async function loadPhoto(photo, { src, srcset = '', sizes = '' }) {
    // The same choice of copies as the page's own photo, so nothing is downloaded twice.
    const image = new Image();
    image.sizes = sizes;
    image.srcset = srcset;
    image.src = src;
    await image.decode();

    // Full-size uploads are far bigger than the screen needs and stall phones.
    const scale = Math.min(1, MAX_TEXTURE / Math.max(image.naturalWidth, image.naturalHeight));
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(image.naturalWidth * scale);
    canvas.height = Math.round(image.naturalHeight * scale);
    canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);

    const texture = new Texture(canvas);
    texture.generateMipmaps = false;
    texture.minFilter = LinearFilter;
    texture.needsUpdate = true;
    photo.mesh.material.uniforms.uMap.value = texture;
    photo.ratio = canvas.width / canvas.height;
    photo.ready = true;
    fitPhoto(photo);
}

/** The shader's version of object-fit: cover. */
function fitPhoto({ mesh, ratio = 1 }) {
    const aspect = mesh.scale.x / mesh.scale.y;
    mesh.material.uniforms.uAspect.value = aspect;
    mesh.material.uniforms.uCover.value.set(Math.min(1, aspect / ratio), Math.min(1, ratio / aspect));
}
