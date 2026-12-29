/**
 * MonFlow — landing 3D « Plongez dans le sillon »
 *
 * Un vinyle rendu par shader (sillons + reflet anisotrope irisé), entouré d'un
 * halo d'égaliseur. Au scroll, la caméra plonge dans le sillon : un tunnel
 * d'ailettes réactives, des pochettes procédurales en hélice, puis un portail.
 * Bouton « Écouter » : une boucle synthétisée (WebAudio, aucun fichier audio)
 * pilote réellement l'égaliseur via un AnalyserNode.
 *
 * Build : npm run build:landing  →  public/js/landing.js
 */
import {
    WebGLRenderer, Scene, PerspectiveCamera, FogExp2, Color, Group, Mesh, InstancedMesh, Object3D,
    CylinderGeometry, BoxGeometry, PlaneGeometry, TorusGeometry, BufferGeometry, BufferAttribute,
    ShaderMaterial, MeshBasicMaterial, PointsMaterial, Points, CanvasTexture, SRGBColorSpace,
    CatmullRomCurve3, Vector3, DynamicDrawUsage, AdditiveBlending, DoubleSide, MathUtils,
} from 'three';

const root = document.documentElement;
const canvas = document.getElementById('stage');
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const lowPower = window.matchMedia('(pointer: coarse)').matches || (navigator.hardwareConcurrency || 8) <= 4;

/* ───────────────────────── Renderer ───────────────────────── */
let renderer;
try {
    renderer = new WebGLRenderer({ canvas, antialias: !lowPower, powerPreference: 'high-performance' });
    if (!renderer.getContext()) throw new Error('no context');
} catch (e) {
    root.classList.add('no-webgl');
    renderer = null;
}

if (renderer) boot();

function boot() {
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, lowPower ? 1.5 : 2));
    renderer.setClearColor(0x05060d, 1);

    const scene = new Scene();
    scene.fog = new FogExp2(0x05060d, 0.018);
    const camera = new PerspectiveCamera(48, 1, 0.1, 400);

    const PALETTE = [new Color('#6366f1'), new Color('#8b5cf6'), new Color('#d946ef'), new Color('#22d3ee')];
    const lerpPalette = (t, out = new Color()) => {
        const x = ((t % 1) + 1) % 1 * (PALETTE.length - 1);
        const i = Math.floor(x);
        return out.copy(PALETTE[i]).lerp(PALETTE[Math.min(i + 1, PALETTE.length - 1)], x - i);
    };

    /* ───────────────────────── Audio (synthèse) ───────────────────────── */
    const audio = createAudioEngine();
    let beat = 0;           // impulsion 0..1 décroissante, déclenchée sur chaque kick
    audio.onKick = () => { beat = 1; };

    /* ───────────────────────── Vinyle ───────────────────────── */
    const record = new Group();
    scene.add(record);

    const labelTex = makeLabelTexture();
    const vinylMat = new ShaderMaterial({
        uniforms: { uLabel: { value: labelTex }, uSpin: { value: 0 }, uLight: { value: 0.6 }, uBeat: { value: 0 } },
        vertexShader: /* glsl */`
            varying vec2 vUv;
            void main() { vUv = uv; gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0); }`,
        fragmentShader: /* glsl */`
            precision highp float;
            varying vec2 vUv;
            uniform sampler2D uLabel;
            uniform float uSpin, uLight, uBeat;
            vec3 pal(float t) { return 0.5 + 0.5 * cos(6.28318 * (vec3(0.0, 0.33, 0.67) + t)); }
            void main() {
                vec2 p = vUv - 0.5;
                float r = length(p) * 2.0;
                float a = atan(p.y, p.x);
                if (r > 1.0) discard;

                // Étiquette centrale
                if (r < 0.335) {
                    vec3 l = texture2D(uLabel, p / 0.335 * 0.5 + 0.5).rgb;
                    float hole = smoothstep(0.028, 0.034, r);
                    gl_FragColor = vec4(mix(vec3(0.02), l, hole), 1.0);
                    return;
                }

                // Sillons : fines stries + micro-variation, interrompues entre les pistes
                float groove = 0.5 + 0.5 * sin(r * 1100.0 + sin(r * 41.0) * 2.4);
                float fine   = 0.5 + 0.5 * sin(r * 3300.0);
                float gap = 0.0;
                for (int i = 0; i < 6; i++) {
                    float c = 0.46 + float(i) * 0.085 + sin(float(i) * 7.3) * 0.02;
                    gap += 1.0 - smoothstep(0.0, 0.006, abs(r - c));
                }
                gap = clamp(gap, 0.0, 1.0);
                float band = smoothstep(0.345, 0.37, r) * (1.0 - smoothstep(0.975, 0.99, r));

                // Reflet anisotrope : deux lobes opposés, fixes dans le monde pendant que le disque tourne
                float wa = a - uSpin;
                float s1 = pow(max(0.0, cos(2.0 * (wa - uLight))), 26.0);
                float s2 = pow(max(0.0, cos(2.0 * (wa - uLight - 1.25))), 60.0);
                float spec = (s1 * 0.85 + s2 * 0.55) * (0.35 + 0.65 * groove) * (1.0 - gap * 0.85);
                vec3 irid = pal(wa * 0.16 + r * 1.3 + 0.55);

                vec3 base = vec3(0.028, 0.028, 0.045) + fine * 0.012 + groove * 0.01;
                vec3 col = base + irid * spec * 0.95 * band;
                col += irid * 0.05 * uBeat * band;                     // le disque « respire » sur le kick
                col = mix(col, vec3(0.05, 0.05, 0.08), gap * 0.55);
                float rim = smoothstep(0.985, 0.995, r);
                col += vec3(0.35, 0.38, 0.6) * rim * 0.5;
                gl_FragColor = vec4(col, 1.0);
            }`,
    });
    const darkMat = new MeshBasicMaterial({ color: 0x07070d });
    const disc = new Mesh(new CylinderGeometry(2.6, 2.6, 0.07, 160, 1), [darkMat, vinylMat, darkMat]);
    record.add(disc);
    record.rotation.set(0.5, 0, -0.16);

    /* Halo d'égaliseur autour du disque (dans son plan) */
    const HALO_N = lowPower ? 72 : 120;
    const haloGeo = new BoxGeometry(0.05, 1, 0.05);
    haloGeo.translate(0, 0.5, 0);
    const halo = new InstancedMesh(haloGeo, new MeshBasicMaterial({ toneMapped: false }), HALO_N);
    halo.instanceMatrix.setUsage(DynamicDrawUsage);
    const haloGlow = new InstancedMesh(
        (() => { const g = new BoxGeometry(0.16, 1, 0.16); g.translate(0, 0.5, 0); return g; })(),
        new MeshBasicMaterial({ transparent: true, opacity: 0.14, blending: AdditiveBlending, depthWrite: false, toneMapped: false }),
        HALO_N,
    );
    haloGlow.instanceMatrix.setUsage(DynamicDrawUsage);
    const c = new Color();
    for (let i = 0; i < HALO_N; i++) {
        lerpPalette(i / HALO_N * 2, c);
        halo.setColorAt(i, c);
        haloGlow.setColorAt(i, c);
    }
    record.add(halo, haloGlow);

    /* ───────────────────────── Tunnel d'ailettes ───────────────────────── */
    const TUN_RINGS = lowPower ? 34 : 60;
    const TUN_BARS = lowPower ? 26 : 40;
    const TUN_R = 5.2;
    const TUN_Z0 = -16;
    const TUN_STEP = 2.2;
    const finGeo = new BoxGeometry(0.1, 1, 0.1);
    finGeo.translate(0, 0.5, 0);
    const tunnel = new InstancedMesh(finGeo, new MeshBasicMaterial({ toneMapped: false }), TUN_RINGS * TUN_BARS);
    tunnel.instanceMatrix.setUsage(DynamicDrawUsage);
    tunnel.frustumCulled = false;
    for (let k = 0; k < TUN_RINGS; k++) {
        for (let j = 0; j < TUN_BARS; j++) {
            lerpPalette(k / TUN_RINGS * 1.6 + j / TUN_BARS * 0.25, c);
            tunnel.setColorAt(k * TUN_BARS + j, c);
        }
    }
    scene.add(tunnel);

    /* Pochettes procédurales en hélice */
    const sleeves = new Group();
    const SLEEVE_N = lowPower ? 8 : 14;
    const sleeveGeo = new PlaneGeometry(2.3, 2.3);
    for (let i = 0; i < SLEEVE_N; i++) {
        const tex = makeSleeveTexture(i);
        const m = new Mesh(sleeveGeo, new MeshBasicMaterial({ map: tex, side: DoubleSide, toneMapped: false }));
        const ang = i * 1.05 + 0.4;
        const z = TUN_Z0 - 6 - i * (TUN_RINGS * TUN_STEP - 30) / SLEEVE_N;
        const rad = 3.0 + (i % 2) * 0.35;
        m.position.set(Math.cos(ang) * rad, Math.sin(ang) * rad, z);
        // Face à la caméra, légèrement pivotée vers l'axe du tunnel
        m.rotation.y = -Math.cos(ang) * 0.55;
        m.rotation.x = Math.sin(ang) * 0.35;
        m.rotation.z = (i % 3 - 1) * 0.12;
        m.userData = { base: m.position.clone(), phase: i * 1.7 };
        sleeves.add(m);
    }
    scene.add(sleeves);

    /* Portail final */
    const portal = new Group();
    const PORTAL_Z = TUN_Z0 - TUN_RINGS * TUN_STEP - 10;
    portal.position.set(0, 0, PORTAL_Z);
    for (let i = 0; i < 5; i++) {
        const ring = new Mesh(
            new TorusGeometry(3.2 + i * 1.5, 0.045 + i * 0.01, 12, 160),
            new MeshBasicMaterial({ color: lerpPalette(i / 5, new Color()), transparent: true, opacity: 0.85 - i * 0.12, toneMapped: false }),
        );
        ring.userData.i = i;
        portal.add(ring);
    }
    scene.add(portal);

    /* Poussière lumineuse le long du trajet */
    const DUST = lowPower ? 700 : 1800;
    const dustPos = new Float32Array(DUST * 3);
    const dustCol = new Float32Array(DUST * 3);
    for (let i = 0; i < DUST; i++) {
        const z = 12 - Math.random() * (Math.abs(PORTAL_Z) + 30);
        const ang = Math.random() * Math.PI * 2;
        const rad = 1.5 + Math.random() * 9;
        dustPos.set([Math.cos(ang) * rad, Math.sin(ang) * rad, z], i * 3);
        lerpPalette(Math.random(), c);
        dustCol.set([c.r, c.g, c.b], i * 3);
    }
    const dustGeo = new BufferGeometry();
    dustGeo.setAttribute('position', new BufferAttribute(dustPos, 3));
    dustGeo.setAttribute('color', new BufferAttribute(dustCol, 3));
    const dust = new Points(dustGeo, new PointsMaterial({ size: 0.05, vertexColors: true, transparent: true, opacity: 0.7, blending: AdditiveBlending, depthWrite: false, sizeAttenuation: true }));
    dust.frustumCulled = false;
    scene.add(dust);

    /* ───────────────────────── Trajectoire de caméra ───────────────────────── */
    const camPath = new CatmullRomCurve3([
        new Vector3(0, 1.4, 10.5),
        new Vector3(0.6, 5.2, 6.0),
        new Vector3(0, 1.2, -4),
        new Vector3(0, 0, TUN_Z0 - 6),
        new Vector3(0, 0, -50),
        new Vector3(0, 0, -86),
        new Vector3(0, 0, PORTAL_Z + 11),
    ], false, 'catmullrom', 0.4);
    const lookPath = new CatmullRomCurve3([
        new Vector3(0, 0, 0),
        new Vector3(0, 0, 0),
        new Vector3(0, 0, -14),
        new Vector3(0, 0, -34),
        new Vector3(0, 0, -68),
        new Vector3(0, 0, -104),
        new Vector3(0, 0, PORTAL_Z - 12),
    ], false, 'catmullrom', 0.4);

    /* ───────────────────────── État & boucle ───────────────────────── */
    const pointer = { x: 0, y: 0, sx: 0, sy: 0 };
    window.addEventListener('pointermove', (e) => {
        pointer.x = (e.clientX / window.innerWidth) * 2 - 1;
        pointer.y = (e.clientY / window.innerHeight) * 2 - 1;
    }, { passive: true });

    let scrollTarget = 0, scrollSmooth = 0;
    const readScroll = () => {
        const max = document.documentElement.scrollHeight - window.innerHeight;
        scrollTarget = max > 0 ? MathUtils.clamp(window.scrollY / max, 0, 1) : 0;
    };
    window.addEventListener('scroll', readScroll, { passive: true });

    let heroShiftX = 0, heroShiftY = 0;
    const resize = () => {
        const w = window.innerWidth, h = window.innerHeight;
        renderer.setSize(w, h, false);
        camera.aspect = w / h;
        camera.fov = w / h < 0.8 ? 62 : 48;
        camera.updateProjectionMatrix();
        // Hero : disque à droite sur grand écran, en haut sur mobile (le texte occupe le reste)
        heroShiftX = w / h > 1.15 ? -2.3 : 0;
        heroShiftY = w / h > 1.15 ? 0 : -3.3;
        record.scale.setScalar(w / h > 1.15 ? 1 : 0.82);
        readScroll();
    };
    window.addEventListener('resize', resize);
    resize();

    const dummy = new Object3D();
    const tmpP = new Vector3(), tmpL = new Vector3();
    const spectrum = new Float32Array(64);
    const clock = { last: performance.now(), t: 0 };

    // Spectre : réel si l'audio joue, sinon une « respiration » procédurale
    function updateSpectrum(t) {
        if (audio.playing) {
            audio.fill(spectrum);
        } else {
            for (let i = 0; i < spectrum.length; i++) {
                const f = i / spectrum.length;
                spectrum[i] = 0.18 + 0.16 * Math.sin(t * 1.3 + i * 0.55) * Math.cos(t * 0.7 + i * 0.21) + 0.1 * Math.sin(t * 2.1 + i * 1.3) * (1 - f);
            }
        }
    }

    function frame(now) {
        const dt = Math.min(0.05, (now - clock.last) / 1000);
        clock.last = now;
        clock.t += reduceMotion ? 0 : dt;
        const t = clock.t;

        beat *= Math.pow(0.0008, dt);               // décroissance rapide
        scrollSmooth += (scrollTarget - scrollSmooth) * (1 - Math.pow(0.0015, dt));
        pointer.sx += (pointer.x - pointer.sx) * (1 - Math.pow(0.02, dt));
        pointer.sy += (pointer.y - pointer.sy) * (1 - Math.pow(0.02, dt));

        updateSpectrum(t);

        // Disque
        const spin = t * (0.9 + (audio.playing ? 0.55 : 0));
        disc.rotation.y = spin;
        vinylMat.uniforms.uSpin.value = -spin;
        vinylMat.uniforms.uLight.value = 0.65 + pointer.sx * 0.5 - pointer.sy * 0.2;
        vinylMat.uniforms.uBeat.value = beat;
        record.rotation.x = 0.5 + pointer.sy * 0.1;
        record.rotation.z = -0.16 + pointer.sx * 0.1;
        record.position.y = Math.sin(t * 0.8) * 0.08;

        // Halo
        for (let i = 0; i < HALO_N; i++) {
            const m = i / HALO_N;
            const sym = m < 0.5 ? m * 2 : (1 - m) * 2;                 // spectre en miroir autour du disque
            const v = spectrum[Math.min(spectrum.length - 1, Math.floor(sym * 48))];
            const h = 0.12 + v * (audio.playing ? 2.1 : 1.5) + beat * 0.25;
            const ang = m * Math.PI * 2;
            dummy.position.set(Math.cos(ang) * 2.78, 0, Math.sin(ang) * 2.78);
            dummy.rotation.set(0, -ang, -Math.PI / 2);
            dummy.scale.set(1, h, 1);
            dummy.updateMatrix();
            halo.setMatrixAt(i, dummy.matrix);
            haloGlow.setMatrixAt(i, dummy.matrix);
        }
        halo.instanceMatrix.needsUpdate = true;
        haloGlow.instanceMatrix.needsUpdate = true;

        // Tunnel (visible seulement quand la caméra approche)
        const inTunnel = scrollSmooth > 0.08;
        tunnel.visible = inTunnel;
        sleeves.visible = inTunnel;
        if (inTunnel) {
            for (let k = 0; k < TUN_RINGS; k++) {
                const z = TUN_Z0 - k * TUN_STEP;
                const wave = Math.sin(k * 0.42 - t * 2.4) * 0.5 + 0.5;
                const bass = audio.playing ? spectrum[(k * 3) % 24] : 0.2;
                for (let j = 0; j < TUN_BARS; j++) {
                    const ang = j / TUN_BARS * Math.PI * 2 + k * 0.11;
                    const flutter = Math.sin(j * 1.9 + t * 3 + k) * 0.5 + 0.5;
                    const h = 0.25 + wave * 0.9 * (0.5 + flutter * 0.5) + bass * 2.2 + beat * 0.7 * (1 - k / TUN_RINGS);
                    dummy.position.set(Math.cos(ang) * TUN_R, Math.sin(ang) * TUN_R, z);
                    dummy.rotation.set(0, 0, ang + Math.PI / 2 + Math.PI);   // l'ailette pointe vers l'axe
                    dummy.scale.set(1, h, 1);
                    dummy.updateMatrix();
                    tunnel.setMatrixAt(k * TUN_BARS + j, dummy.matrix);
                }
            }
            tunnel.instanceMatrix.needsUpdate = true;
        }

        // Pochettes qui flottent
        sleeves.children.forEach((m) => {
            const { base, phase } = m.userData;
            m.position.x = base.x + Math.sin(t * 0.6 + phase) * 0.12;
            m.position.y = base.y + Math.cos(t * 0.5 + phase) * 0.12;
        });

        // Portail
        portal.children.forEach((ring) => {
            const i = ring.userData.i;
            ring.rotation.z = t * (0.15 + i * 0.05) * (i % 2 ? -1 : 1);
            ring.scale.setScalar(1 + beat * 0.04 * (i + 1) + Math.sin(t * 1.2 + i) * 0.015);
        });

        dust.rotation.z = t * 0.012;

        // Caméra
        const p = scrollSmooth;
        camPath.getPointAt(p, tmpP);
        lookPath.getPointAt(p, tmpL);
        const heroW = 1 - MathUtils.smoothstep(p, 0.0, 0.12);       // le décalage hero s'efface en plongeant
        tmpL.x += heroShiftX * heroW;
        tmpL.y += heroShiftY * heroW;
        camera.position.set(tmpP.x + pointer.sx * 0.35, tmpP.y - pointer.sy * 0.22, tmpP.z);
        camera.lookAt(tmpL);
        camera.rotation.z += Math.sin(t * 0.3) * 0.004 + beat * 0.003 * Math.sin(t * 40);
        camera.fov = (w() < 0.8 ? 62 : 48) + beat * 1.6 + p * 8;
        camera.updateProjectionMatrix();

        renderer.render(scene, camera);
    }
    const w = () => window.innerWidth / window.innerHeight;

    let raf = 0;
    const loop = (now) => { frame(now); raf = requestAnimationFrame(loop); };
    const start = () => { if (!raf) { clock.last = performance.now(); raf = requestAnimationFrame(loop); } };
    const stop = () => { cancelAnimationFrame(raf); raf = 0; };

    if (reduceMotion) {
        // Pas d'animation continue : on redessine uniquement au scroll / resize
        const once = () => { scrollSmooth = scrollTarget; frame(performance.now()); };
        window.addEventListener('scroll', once, { passive: true });
        window.addEventListener('resize', once);
        once();
    } else {
        start();
        document.addEventListener('visibilitychange', () => (document.hidden ? stop() : start()));
    }
    root.classList.add('webgl-ready');

    /* ───────────────────────── Bouton « Écouter » ───────────────────────── */
    const btn = document.getElementById('soundToggle');
    if (btn && audio.supported) {
        btn.hidden = false;
        btn.addEventListener('click', async () => {
            const on = await audio.toggle();
            btn.setAttribute('aria-pressed', String(on));
            btn.querySelector('[data-label]').textContent = on ? 'Couper le son' : 'Écouter le sillon';
            root.classList.toggle('is-playing', on);
        });
    }
}

/* ───────────────────────── Textures procédurales ───────────────────────── */

function makeLabelTexture() {
    const s = 512, cv = document.createElement('canvas');
    cv.width = cv.height = s;
    const g = cv.getContext('2d');
    const grd = g.createRadialGradient(s / 2, s / 2, 10, s / 2, s / 2, s / 2);
    grd.addColorStop(0, '#f0abfc'); grd.addColorStop(0.45, '#8b5cf6'); grd.addColorStop(1, '#312e81');
    g.fillStyle = grd; g.fillRect(0, 0, s, s);
    g.strokeStyle = 'rgba(255,255,255,.22)'; g.lineWidth = 2;
    for (let r = 60; r < 250; r += 26) { g.beginPath(); g.arc(s / 2, s / 2, r, 0, Math.PI * 2); g.stroke(); }
    g.fillStyle = '#fff'; g.textAlign = 'center'; g.textBaseline = 'middle';
    g.font = '700 74px ui-sans-serif, system-ui, sans-serif';
    g.fillText('MonFlow', s / 2, s / 2 - 10);
    g.font = '600 24px ui-sans-serif, system-ui, sans-serif';
    g.fillStyle = 'rgba(255,255,255,.8)';
    g.fillText('STEREO · 33⅓ RPM', s / 2, s / 2 + 48);
    // texte en anneau
    g.font = '600 20px ui-sans-serif, system-ui, sans-serif';
    g.fillStyle = 'rgba(255,255,255,.65)';
    const ring = 'VOTRE MUSIQUE · VOTRE SERVEUR · VOTRE SON · ';
    for (let i = 0; i < ring.length; i++) {
        const ang = (i / ring.length) * Math.PI * 2 - Math.PI / 2;
        g.save(); g.translate(s / 2 + Math.cos(ang) * 210, s / 2 + Math.sin(ang) * 210); g.rotate(ang + Math.PI / 2); g.fillText(ring[i], 0, 0); g.restore();
    }
    const tex = new CanvasTexture(cv);
    tex.colorSpace = SRGBColorSpace; tex.anisotropy = 4;
    return tex;
}

function makeSleeveTexture(seed) {
    const s = 384, cv = document.createElement('canvas');
    cv.width = cv.height = s;
    const g = cv.getContext('2d');
    let n = seed * 9301 + 49297;
    const rnd = () => ((n = (n * 9301 + 49297) % 233280) / 233280);
    const pals = [
        ['#0f172a', '#6366f1', '#22d3ee', '#f0abfc'], ['#1e1b4b', '#f97316', '#fde68a', '#ec4899'],
        ['#042f2e', '#2dd4bf', '#a7f3d0', '#facc15'], ['#2e1065', '#c026d3', '#fb7185', '#fef3c7'],
        ['#111827', '#f43f5e', '#fdba74', '#e5e7eb'], ['#082f49', '#38bdf8', '#818cf8', '#f5f3ff'],
    ];
    const p = pals[seed % pals.length];
    const bg = g.createLinearGradient(0, 0, s, s);
    bg.addColorStop(0, p[0]); bg.addColorStop(1, p[1]);
    g.fillStyle = bg; g.fillRect(0, 0, s, s);
    const style = seed % 6;
    if (style === 0) {               // soleil + horizon
        g.fillStyle = p[3]; g.beginPath(); g.arc(s / 2, s * 0.55, 96, Math.PI, 0); g.fill();
        for (let i = 0; i < 9; i++) { g.fillStyle = p[i % 2 ? 1 : 0]; g.fillRect(0, s * 0.55 + i * 16, s, 7 + i); }
    } else if (style === 1) {        // cercles concentriques
        for (let r = 170; r > 8; r -= 18) { g.fillStyle = p[(r / 18 | 0) % 4]; g.beginPath(); g.arc(s * 0.5, s * 0.5, r, 0, 7); g.fill(); }
    } else if (style === 2) {        // bandes diagonales
        g.save(); g.rotate(-0.5);
        for (let i = -4; i < 14; i++) { g.fillStyle = p[(i + 4) % 4]; g.fillRect(-100, i * 36, s * 2, 20 + rnd() * 12); }
        g.restore();
    } else if (style === 3) {        // grille de points
        for (let y = 0; y < 12; y++) for (let x = 0; x < 12; x++) { g.fillStyle = p[(x + y) % 4]; g.beginPath(); g.arc(24 + x * 30, 24 + y * 30, 6 + rnd() * 10, 0, 7); g.fill(); }
    } else if (style === 4) {        // ondes
        g.lineWidth = 6;
        for (let k = 0; k < 14; k++) { g.strokeStyle = p[1 + k % 3]; g.beginPath(); for (let x = 0; x <= s; x += 6) { const y = 60 + k * 20 + Math.sin(x / 38 + k * 0.7 + seed) * 26; x ? g.lineTo(x, y) : g.moveTo(x, y); } g.stroke(); }
    } else {                         // formes géométriques
        for (let i = 0; i < 7; i++) { g.fillStyle = p[1 + i % 3]; g.globalAlpha = 0.85; const x = rnd() * 260, y = rnd() * 260, w = 70 + rnd() * 110; i % 2 ? g.fillRect(x, y, w, w) : (g.beginPath(), g.arc(x + 60, y + 60, w / 2, 0, 7), g.fill()); }
        g.globalAlpha = 1;
    }
    g.strokeStyle = 'rgba(255,255,255,.35)'; g.lineWidth = 4; g.strokeRect(2, 2, s - 4, s - 4);
    const tex = new CanvasTexture(cv);
    tex.colorSpace = SRGBColorSpace; tex.anisotropy = 4;
    return tex;
}

/* ───────────────────────── Moteur audio synthétique ───────────────────────── */

function createAudioEngine() {
    const AC = window.AudioContext || window.webkitAudioContext;
    const eng = { supported: !!AC, playing: false, onKick: null };
    if (!AC) return eng;

    let ctx, master, analyser, bins, timer, step = 0, nextTime = 0;
    const BPM = 108, SPB = 60 / BPM / 4;                          // durée d'un 16e
    const A = 55;                                                   // La1
    const note = (semi) => A * Math.pow(2, semi / 12);
    const bassLine = [0, 0, 12, 0, 3, 0, 7, 0, 0, 0, 12, 0, 10, 0, 7, 3];
    const chords = [[0, 3, 7, 10], [-4, 0, 3, 7], [-2, 2, 5, 9], [-5, -2, 2, 7]];
    let noiseBuf;

    function init() {
        ctx = new AC();
        master = ctx.createGain(); master.gain.value = 0.0;
        const comp = ctx.createDynamicsCompressor();
        analyser = ctx.createAnalyser(); analyser.fftSize = 256; analyser.smoothingTimeConstant = 0.78;
        bins = new Uint8Array(analyser.frequencyBinCount);
        master.connect(comp); comp.connect(analyser); analyser.connect(ctx.destination);
        noiseBuf = ctx.createBuffer(1, ctx.sampleRate, ctx.sampleRate);
        const d = noiseBuf.getChannelData(0);
        for (let i = 0; i < d.length; i++) d[i] = Math.random() * 2 - 1;
    }

    const env = (param, t, a, peak, r) => { param.cancelScheduledValues(t); param.setValueAtTime(0.0001, t); param.linearRampToValueAtTime(peak, t + a); param.exponentialRampToValueAtTime(0.0001, t + a + r); };

    function kick(t) {
        const o = ctx.createOscillator(), g = ctx.createGain();
        o.frequency.setValueAtTime(150, t); o.frequency.exponentialRampToValueAtTime(42, t + 0.14);
        env(g.gain, t, 0.002, 1.0, 0.32);
        o.connect(g); g.connect(master); o.start(t); o.stop(t + 0.4);
        const delay = Math.max(0, (t - ctx.currentTime) * 1000);
        setTimeout(() => eng.onKick && eng.onKick(), delay);
    }
    function noiseHit(t, type, freq, peak, rel) {
        const s = ctx.createBufferSource(); s.buffer = noiseBuf;
        const f = ctx.createBiquadFilter(); f.type = type; f.frequency.value = freq;
        const g = ctx.createGain(); env(g.gain, t, 0.001, peak, rel);
        s.connect(f); f.connect(g); g.connect(master); s.start(t, Math.random() * 0.5); s.stop(t + rel + 0.05);
    }
    function bass(t, semi) {
        const o = ctx.createOscillator(), f = ctx.createBiquadFilter(), g = ctx.createGain();
        o.type = 'sawtooth'; o.frequency.value = note(semi);
        f.type = 'lowpass'; f.Q.value = 6;
        f.frequency.setValueAtTime(900, t); f.frequency.exponentialRampToValueAtTime(140, t + SPB * 1.6);
        env(g.gain, t, 0.004, 0.28, SPB * 1.7);
        o.connect(f); f.connect(g); g.connect(master); o.start(t); o.stop(t + SPB * 2);
    }
    function pad(t, chord) {
        chord.forEach((semi, i) => {
            const o = ctx.createOscillator(), g = ctx.createGain(), f = ctx.createBiquadFilter();
            o.type = 'triangle'; o.frequency.value = note(semi + 24) * (1 + (i - 1.5) * 0.002);
            f.type = 'lowpass'; f.frequency.value = 1400;
            env(g.gain, t, 0.6, 0.07, SPB * 14);
            o.connect(f); f.connect(g); g.connect(master); o.start(t); o.stop(t + SPB * 16);
        });
    }
    function arp(t, semi) {
        const o = ctx.createOscillator(), g = ctx.createGain(), f = ctx.createBiquadFilter();
        o.type = 'square'; o.frequency.value = note(semi + 36);
        f.type = 'lowpass'; f.frequency.value = 2400; f.Q.value = 3;
        env(g.gain, t, 0.003, 0.05, SPB * 0.9);
        o.connect(f); f.connect(g); g.connect(master); o.start(t); o.stop(t + SPB);
    }

    function scheduleStep(i, t) {
        const bar = Math.floor(i / 16), s = i % 16;
        if (s % 4 === 0) kick(t);
        if (s % 4 === 2) noiseHit(t, 'highpass', 7000, 0.18, 0.06);
        if (s % 8 === 4) noiseHit(t, 'bandpass', 1800, 0.35, 0.16);
        if (s % 2 === 1 && s % 4 !== 1) noiseHit(t, 'highpass', 9000, 0.07, 0.03);
        if (bar >= 1 && s !== 0 && s % 4 !== 0) bass(t, bassLine[s] + chords[bar % 4][0]);
        else if (bar >= 1 && s === 0) bass(t, chords[bar % 4][0]);
        if (s === 0) pad(t, chords[bar % 4]);
        if (bar >= 2 && s % 2 === 0) arp(t, chords[bar % 4][(s / 2 + bar) % 4]);
    }

    function scheduler() {
        while (nextTime < ctx.currentTime + 0.12) { scheduleStep(step, nextTime); nextTime += SPB; step++; }
    }

    eng.toggle = async () => {
        if (!ctx) init();
        if (eng.playing) {
            master.gain.cancelScheduledValues(ctx.currentTime);
            master.gain.setTargetAtTime(0, ctx.currentTime, 0.08);
            clearInterval(timer);
            setTimeout(() => ctx.suspend(), 400);
            eng.playing = false;
        } else {
            await ctx.resume();
            step = 0; nextTime = ctx.currentTime + 0.08;
            master.gain.cancelScheduledValues(ctx.currentTime);
            master.gain.setTargetAtTime(0.55, ctx.currentTime, 0.1);
            timer = setInterval(scheduler, 25);
            eng.playing = true;
        }
        return eng.playing;
    };

    // Remplit `out` (0..1) avec le spectre, échelle logarithmique pour mieux voir les basses
    eng.fill = (out) => {
        analyser.getByteFrequencyData(bins);
        const n = out.length;
        for (let i = 0; i < n; i++) {
            const idx = Math.min(bins.length - 1, Math.floor(Math.pow(i / n, 1.7) * (bins.length - 1) * 0.85) + 1);
            out[i] = bins[idx] / 255;
        }
    };
    return eng;
}
