import * as THREE from 'three';

const canvas = document.getElementById('axen-3d-bg');
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

if (canvas && !reducedMotion) {
    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(60, window.innerWidth / window.innerHeight, 0.1, 150);
    camera.position.set(0, 1.2, 8.5);

    const renderer = new THREE.WebGLRenderer({ canvas, alpha: true, antialias: true });
    renderer.setSize(window.innerWidth, window.innerHeight);
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));

    // =========================================================================
    // 1. TEKSTUR PROSEDURAL (Bintang, Planet, Cincin, Label Nama)
    // =========================================================================
    function createSoftGlowTexture() {
        const c = document.createElement('canvas');
        c.width = 64; c.height = 64;
        const ctx = c.getContext('2d');
        const g = ctx.createRadialGradient(32, 32, 0, 32, 32, 32);
        g.addColorStop(0, 'rgba(255, 255, 255, 1)');
        g.addColorStop(0.2, 'rgba(195, 232, 255, 0.85)');
        g.addColorStop(0.55, 'rgba(59, 155, 255, 0.22)');
        g.addColorStop(1, 'rgba(0, 0, 0, 0)');
        ctx.fillStyle = g;
        ctx.fillRect(0, 0, 64, 64);
        return new THREE.CanvasTexture(c);
    }

    function createDiffractionStarTexture() {
        const c = document.createElement('canvas');
        c.width = 128; c.height = 128;
        const ctx = c.getContext('2d');
        ctx.translate(64, 64);

        const g = ctx.createRadialGradient(0, 0, 0, 0, 0, 60);
        g.addColorStop(0, 'rgba(255, 255, 255, 1)');
        g.addColorStop(0.18, 'rgba(210, 240, 255, 0.9)');
        g.addColorStop(0.45, 'rgba(75, 167, 255, 0.28)');
        g.addColorStop(1, 'rgba(0, 0, 0, 0)');
        ctx.fillStyle = g;
        ctx.fillRect(-64, -64, 128, 128);

        for (let r = 0; r < 2; r++) {
            ctx.save();
            ctx.rotate((r * Math.PI) / 2);
            const spike = ctx.createLinearGradient(-62, 0, 62, 0);
            spike.addColorStop(0, 'rgba(255,255,255,0)');
            spike.addColorStop(0.45, 'rgba(180,225,255,0.65)');
            spike.addColorStop(0.5, 'rgba(255,255,255,1)');
            spike.addColorStop(0.55, 'rgba(180,225,255,0.65)');
            spike.addColorStop(1, 'rgba(255,255,255,0)');
            ctx.fillStyle = spike;
            ctx.beginPath();
            ctx.ellipse(0, 0, 62, 2.2, 0, 0, Math.PI * 2);
            ctx.fill();
            ctx.restore();
        }
        return new THREE.CanvasTexture(c);
    }

    function createPlanetSurfaceTexture() {
        const c = document.createElement('canvas');
        c.width = 512; c.height = 256;
        const ctx = c.getContext('2d');

        const bandColors = [
            '#071733', '#0f2d5e', '#1b4b8f', '#2563eb', '#173b75',
            '#38bdf8', '#1d4ed8', '#0c234a', '#1e40af', '#071733'
        ];
        const grad = ctx.createLinearGradient(0, 0, 0, 256);
        bandColors.forEach((col, idx) => grad.addColorStop(idx / (bandColors.length - 1), col));
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, 512, 256);

        for (let i = 0; i < 140; i++) {
            const y = Math.random() * 256;
            const h = 2 + Math.random() * 7;
            ctx.fillStyle = i % 2 === 0 ? 'rgba(147, 197, 253, 0.08)' : 'rgba(5, 11, 24, 0.14)';
            ctx.fillRect(0, y, 512, h);
        }

        const storm = ctx.createRadialGradient(310, 148, 2, 310, 148, 28);
        storm.addColorStop(0, 'rgba(186, 230, 253, 0.45)');
        storm.addColorStop(0.5, 'rgba(56, 189, 248, 0.2)');
        storm.addColorStop(1, 'rgba(15, 45, 94, 0)');
        ctx.fillStyle = storm;
        ctx.beginPath();
        ctx.ellipse(310, 148, 28, 14, 0, 0, Math.PI * 2);
        ctx.fill();

        const tex = new THREE.CanvasTexture(c);
        tex.wrapS = THREE.RepeatWrapping;
        return tex;
    }

    function createPlanetRingTexture() {
        const c = document.createElement('canvas');
        c.width = 512; c.height = 16;
        const ctx = c.getContext('2d');
        const g = ctx.createLinearGradient(0, 0, 512, 0);
        g.addColorStop(0.00, 'rgba(125, 211, 252, 0.00)');
        g.addColorStop(0.12, 'rgba(125, 211, 252, 0.25)');
        g.addColorStop(0.35, 'rgba(186, 230, 253, 0.55)');
        g.addColorStop(0.56, 'rgba(96, 165, 250, 0.42)');
        g.addColorStop(0.60, 'rgba(5, 11, 24, 0.04)');
        g.addColorStop(0.65, 'rgba(5, 11, 24, 0.04)');
        g.addColorStop(0.70, 'rgba(147, 197, 253, 0.48)');
        g.addColorStop(0.90, 'rgba(59, 155, 255, 0.20)');
        g.addColorStop(1.00, 'rgba(59, 155, 255, 0.00)');
        ctx.fillStyle = g;
        ctx.fillRect(0, 0, 512, 16);
        return new THREE.CanvasTexture(c);
    }

    function createCosmicLabelSprite(name, tag, accentHex) {
        const c = document.createElement('canvas');
        c.width = 512; c.height = 128;
        const ctx = c.getContext('2d');

        ctx.strokeStyle = 'rgba(126, 196, 255, 0.45)';
        ctx.lineWidth = 1.5;
        ctx.beginPath();
        ctx.moveTo(96, 68);
        ctx.lineTo(416, 68);
        ctx.stroke();

        ctx.fillStyle = accentHex;
        ctx.beginPath();
        ctx.arc(96, 68, 3.5, 0, Math.PI * 2);
        ctx.fill();

        ctx.font = '700 28px Inter, system-ui, sans-serif';
        ctx.fillStyle = '#f2f7ff';
        ctx.textAlign = 'center';
        ctx.shadowColor = accentHex;
        ctx.shadowBlur = 14;
        ctx.fillText(name, 256, 54);

        ctx.shadowBlur = 0;
        ctx.font = '600 13px Inter, system-ui, sans-serif';
        ctx.fillStyle = '#8ec5ff';
        ctx.fillText(tag, 256, 90);

        const tex = new THREE.CanvasTexture(c);
        const mat = new THREE.SpriteMaterial({ map: tex, transparent: true, depthWrite: false });
        const sprite = new THREE.Sprite(mat);
        sprite.scale.set(2.9, 0.72, 1);
        return sprite;
    }

    const softGlowTex = createSoftGlowTexture();
    const spikeStarTex = createDiffractionStarTexture();

    const universe = new THREE.Group();
    scene.add(universe);

    // =========================================================================
    // 2. AWAN NEBULA VOLUMETRIK
    // =========================================================================
    const nebulaColors = [0x1d4ed8, 0x0284c7, 0x4338ca, 0x0ea5e9];
    for (let i = 0; i < 16; i++) {
        const angle = (i / 16) * Math.PI * 2;
        const dist = 2.5 + Math.random() * 5.5;
        const nebMat = new THREE.SpriteMaterial({
            map: softGlowTex,
            color: nebulaColors[i % nebulaColors.length],
            transparent: true,
            opacity: 0.055,
            blending: THREE.AdditiveBlending,
            depthWrite: false
        });
        const neb = new THREE.Sprite(nebMat);
        neb.position.set(
            Math.cos(angle) * dist * 1.4,
            (Math.random() - 0.5) * 4.5,
            -3 - Math.random() * 6
        );
        const s = 5 + Math.random() * 5;
        neb.scale.set(s, s * 0.7, 1);
        universe.add(neb);
    }

    // =========================================================================
    // 3. GALAKSI SPIRAL MULTI-SPEKTRUM
    // =========================================================================
    const galaxyCount = 6000;
    const gPos = new Float32Array(galaxyCount * 3);
    const gCol = new Float32Array(galaxyCount * 3);

    const colCore = new THREE.Color(0xf8fafc);
    const colGold = new THREE.Color(0xfcd34d);
    const colBlue = new THREE.Color(0x38bdf8);
    const colEdge = new THREE.Color(0x6366f1);
    const branches = 4;

    for (let i = 0; i < galaxyCount; i++) {
        const i3 = i * 3;
        const r = Math.pow(Math.random(), 1.15) * 10.5 + 0.35;
        const spin = r * 0.82;
        const branchAngle = ((i % branches) / branches) * Math.PI * 2;

        const scatter = Math.pow(Math.random(), 2.5) * (Math.random() < 0.5 ? 1 : -1) * (0.4 + r * 0.11);
        const scatterY = Math.pow(Math.random(), 3) * (Math.random() < 0.5 ? 1 : -1) * 0.55;
        const scatterZ = Math.pow(Math.random(), 2.5) * (Math.random() < 0.5 ? 1 : -1) * (0.4 + r * 0.11);

        gPos[i3] = Math.cos(branchAngle + spin) * r + scatter;
        gPos[i3 + 1] = scatterY;
        gPos[i3 + 2] = Math.sin(branchAngle + spin) * r + scatterZ;

        const c = colCore.clone();
        if (r < 2.2) {
            c.lerp(Math.random() > 0.45 ? colGold : colBlue, r / 2.2);
        } else if (r < 6.0) {
            c.copy(colBlue).lerp(colEdge, (r - 2.2) / 3.8);
        } else {
            c.copy(colEdge);
        }

        gCol[i3] = c.r;
        gCol[i3 + 1] = c.g;
        gCol[i3 + 2] = c.b;
    }

    const galaxyGeo = new THREE.BufferGeometry();
    galaxyGeo.setAttribute('position', new THREE.BufferAttribute(gPos, 3));
    galaxyGeo.setAttribute('color', new THREE.BufferAttribute(gCol, 3));

    const galaxy = new THREE.Points(galaxyGeo, new THREE.PointsMaterial({
        size: 0.13,
        map: softGlowTex,
        vertexColors: true,
        transparent: true,
        opacity: 0.92,
        depthWrite: false,
        blending: THREE.AdditiveBlending
    }));
    galaxy.rotation.x = 0.68;
    galaxy.rotation.z = -0.32;
    universe.add(galaxy);

    // =========================================================================
    // 4. DEEP STARFIELD REALISTIS
    // =========================================================================
    const starCount = 2200;
    const sPos = new Float32Array(starCount * 3);
    const sCol = new Float32Array(starCount * 3);
    const starPalette = [
        new THREE.Color(0xe0f2fe),
        new THREE.Color(0xffffff),
        new THREE.Color(0xfef3c7),
        new THREE.Color(0x93c5fd)
    ];

    for (let i = 0; i < starCount; i++) {
        const i3 = i * 3;
        sPos[i3] = (Math.random() - 0.5) * 50;
        sPos[i3 + 1] = (Math.random() - 0.5) * 32;
        sPos[i3 + 2] = -3 - Math.random() * 35;

        const sc = starPalette[i % starPalette.length];
        sCol[i3] = sc.r;
        sCol[i3 + 1] = sc.g;
        sCol[i3 + 2] = sc.b;
    }

    const starGeo = new THREE.BufferGeometry();
    starGeo.setAttribute('position', new THREE.BufferAttribute(sPos, 3));
    starGeo.setAttribute('color', new THREE.BufferAttribute(sCol, 3));
    const stars = new THREE.Points(starGeo, new THREE.PointsMaterial({
        size: 0.16,
        map: softGlowTex,
        vertexColors: true,
        transparent: true,
        opacity: 0.85,
        depthWrite: false,
        blending: THREE.AdditiveBlending
    }));
    universe.add(stars);

    // =========================================================================
    // 5. PLANET BERCINCIN REALISTIS
    // =========================================================================
    const planetGroup = new THREE.Group();

    const planet = new THREE.Mesh(
        new THREE.SphereGeometry(0.62, 48, 48),
        new THREE.MeshStandardMaterial({
            map: createPlanetSurfaceTexture(),
            roughness: 0.55,
            metalness: 0.1
        })
    );
    planetGroup.add(planet);

    const atmosphere = new THREE.Mesh(
        new THREE.SphereGeometry(0.69, 48, 48),
        new THREE.ShaderMaterial({
            uniforms: { glowColor: { value: new THREE.Color(0x38bdf8) } },
            vertexShader: `
                varying vec3 vNormal;
                varying vec3 vViewPos;
                void main() {
                    vNormal = normalize(normalMatrix * normal);
                    vViewPos = normalize((modelViewMatrix * vec4(position, 1.0)).xyz);
                    gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
                }
            `,
            fragmentShader: `
                uniform vec3 glowColor;
                varying vec3 vNormal;
                varying vec3 vViewPos;
                void main() {
                    float rim = pow(max(0.0, 0.72 - dot(vNormal, vViewPos)), 2.8);
                    gl_FragColor = vec4(glowColor, clamp(rim, 0.0, 1.0) * 0.9);
                }
            `,
            side: THREE.BackSide,
            blending: THREE.AdditiveBlending,
            transparent: true,
            depthWrite: false
        })
    );
    planetGroup.add(atmosphere);

    const innerR = 0.92, outerR = 1.48;
    const ringGeo = new THREE.RingGeometry(innerR, outerR, 96);
    const rPos = ringGeo.attributes.position;
    const rUv = ringGeo.attributes.uv;
    for (let i = 0; i < rPos.count; i++) {
        const dist = Math.hypot(rPos.getX(i), rPos.getY(i));
        rUv.setXY(i, (dist - innerR) / (outerR - innerR), 0.5);
    }

    const ring = new THREE.Mesh(ringGeo, new THREE.MeshBasicMaterial({
        map: createPlanetRingTexture(),
        side: THREE.DoubleSide,
        transparent: true,
        opacity: 0.85,
        depthWrite: false
    }));
    ring.rotation.x = Math.PI / 2.35;
    ring.rotation.y = 0.26;
    planetGroup.add(ring);

    const sunLight = new THREE.DirectionalLight(0xe0f2fe, 2.8);
    sunLight.position.set(-6, 5, 6);
    scene.add(sunLight);
    scene.add(new THREE.AmbientLight(0x0b1938, 0.55));
    universe.add(planetGroup);

    // =========================================================================
    // 6. BLACK HOLE: YANISSULLAH (Event Horizon, Accretion Disk & Lensing)
    // =========================================================================
    function createBlackHoleYanissullah() {
        const bhGroup = new THREE.Group();

        // A. Event Horizon (Inti Hitam Mutlak)
        const eventHorizon = new THREE.Mesh(
            new THREE.SphereGeometry(0.45, 48, 48),
            new THREE.MeshBasicMaterial({ color: 0x000000 })
        );
        bhGroup.add(eventHorizon);

        // B. Gravitational Lensing Halo (Pembelokan Cahaya di Atas & Bawah)
        const lensingMat = new THREE.ShaderMaterial({
            uniforms: { uTime: { value: 0 } },
            vertexShader: `
                varying vec2 vUv;
                void main() {
                    vUv = uv;
                    gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
                }
            `,
            fragmentShader: `
                uniform float uTime;
                varying vec2 vUv;
                void main() {
                    vec2 p = (vUv - 0.5) * 2.0;
                    float r = length(p);
                    if (r < 0.36 || r > 1.0) discard;

                    float photonRing = exp(-pow((r - 0.40) * 36.0, 2.0)) * 1.35;
                    float polarBoost = 0.45 + 0.9 * pow(abs(p.y) / max(r, 0.001), 1.45);
                    float halo = exp(-max(0.0, r - 0.40) * 4.8) * polarBoost * 0.88;
                    float shimmer = 0.92 + 0.08 * sin(atan(p.y, p.x) * 4.0 - uTime * 2.5);

                    vec3 col = mix(vec3(0.25, 0.68, 1.0), vec3(0.95, 0.99, 1.0), clamp(photonRing, 0.0, 1.0));
                    float alpha = clamp((photonRing + halo) * shimmer, 0.0, 1.0);
                    gl_FragColor = vec4(col, alpha);
                }
            `,
            transparent: true,
            blending: THREE.AdditiveBlending,
            depthWrite: false
        });
        const lensingHalo = new THREE.Mesh(new THREE.PlaneGeometry(2.35, 2.35), lensingMat);
        bhGroup.add(lensingHalo);

        // C. Cakram Akresi Plasma (Swirling Accretion Disk)
        const accretionMat = new THREE.ShaderMaterial({
            uniforms: { uTime: { value: 0 } },
            vertexShader: `
                varying vec2 vUv;
                void main() {
                    vUv = uv;
                    gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
                }
            `,
            fragmentShader: `
                uniform float uTime;
                varying vec2 vUv;
                void main() {
                    vec2 p = (vUv - 0.5) * 2.0;
                    float r = length(p);
                    if (r < 0.24 || r > 1.0) discard;

                    float angle = atan(p.y, p.x);
                    float speed = uTime * (2.6 / (r + 0.35));
                    float spiral1 = sin(r * 26.0 - speed + angle * 2.0);
                    float spiral2 = cos(r * 48.0 - speed * 1.4 - angle * 3.0);
                    float streak = 0.55 + 0.25 * spiral1 + 0.20 * spiral2;

                    float doppler = 0.8 + 0.35 * cos(angle + 0.75);

                    float innerFade = smoothstep(0.24, 0.31, r);
                    float outerFade = 1.0 - smoothstep(0.55, 1.0, r);
                    float alpha = innerFade * outerFade * streak * doppler;

                    vec3 hotInner = vec3(0.95, 0.99, 1.0);
                    vec3 midBlue  = vec3(0.24, 0.68, 1.0);
                    vec3 outerInd = vec3(0.38, 0.30, 0.88);

                    float t = clamp((r - 0.25) / 0.72, 0.0, 1.0);
                    vec3 col = mix(hotInner, midBlue, smoothstep(0.0, 0.38, t));
                    col = mix(col, outerInd, smoothstep(0.38, 1.0, t));

                    float photonEdge = exp(-pow((r - 0.27) * 28.0, 2.0)) * 0.95;
                    col += vec3(0.85, 0.96, 1.0) * photonEdge;

                    gl_FragColor = vec4(col, clamp(alpha + photonEdge * 0.55, 0.0, 1.0));
                }
            `,
            side: THREE.DoubleSide,
            transparent: true,
            blending: THREE.AdditiveBlending,
            depthWrite: false
        });

        const diskTilt = new THREE.Group();
        diskTilt.rotation.x = Math.PI / 2.45;
        diskTilt.rotation.y = -0.24;

        const accretionDisk = new THREE.Mesh(new THREE.PlaneGeometry(3.45, 3.45), accretionMat);
        diskTilt.add(accretionDisk);

        // D. Partikel Debu Plasma Mengorbit
        const pCount = 200;
        const pPos = new Float32Array(pCount * 3);
        for (let i = 0; i < pCount; i++) {
            const rad = 0.55 + Math.random() * 1.2;
            const theta = Math.random() * Math.PI * 2;
            pPos[i * 3] = Math.cos(theta) * rad;
            pPos[i * 3 + 1] = Math.sin(theta) * rad;
            pPos[i * 3 + 2] = (Math.random() - 0.5) * 0.08;
        }
        const diskParticlesGeo = new THREE.BufferGeometry();
        diskParticlesGeo.setAttribute('position', new THREE.BufferAttribute(pPos, 3));
        const diskParticles = new THREE.Points(diskParticlesGeo, new THREE.PointsMaterial({
            size: 0.065,
            map: softGlowTex,
            color: 0xbae6fd,
            transparent: true,
            opacity: 0.9,
            blending: THREE.AdditiveBlending,
            depthWrite: false
        }));
        diskTilt.add(diskParticles);
        bhGroup.add(diskTilt);

        // E. Label Nama Yanissullah
        const label = createCosmicLabelSprite(
            'Yanissullah',
            'SINGULARITY α · ARCHITECT',
            '#65b5ff'
        );
        label.position.set(0, -1.18, 0);
        bhGroup.add(label);

        return { group: bhGroup, lensingHalo, lensingMat, accretionMat, diskParticles };
    }

    // =========================================================================
    // 7. BINTANG PENDAMPING: HIDAYATUSSALIKIN
    // =========================================================================
    function createCompanionStar(name, tag, colorHex, hexStr) {
        const beacon = new THREE.Group();

        const coreSprite = new THREE.Sprite(new THREE.SpriteMaterial({
            map: spikeStarTex,
            color: colorHex,
            transparent: true,
            blending: THREE.AdditiveBlending,
            depthWrite: false
        }));
        coreSprite.scale.set(1.15, 1.15, 1);
        beacon.add(coreSprite);

        const orbitRing = new THREE.Mesh(
            new THREE.RingGeometry(0.28, 0.30, 48),
            new THREE.MeshBasicMaterial({
                color: colorHex,
                side: THREE.DoubleSide,
                transparent: true,
                opacity: 0.45
            })
        );
        orbitRing.rotation.x = 0.6;
        beacon.add(orbitRing);

        const satellite = new THREE.Mesh(
            new THREE.SphereGeometry(0.032, 12, 12),
            new THREE.MeshBasicMaterial({ color: 0xffffff })
        );
        beacon.add(satellite);

        const label = createCosmicLabelSprite(name, tag, hexStr);
        label.position.set(0, -0.58, 0);
        beacon.add(label);

        return { group: beacon, core: coreSprite, satellite };
    }

    const blackHoleYanissullah = createBlackHoleYanissullah();
    const starHidayat = createCompanionStar(
        'Hidayatussalikin',
        'COMPANION STAR β · ARCHITECT',
        0x67e8f9,
        '#38bdf8'
    );
    universe.add(blackHoleYanissullah.group, starHidayat.group);

    // Garis tarikan gravitasi & partikel energi dari Hidayatussalikin ke Yanissullah
    let gravityCurve = null;
    let constellationLine = null;
    const streamCount = 24;
    const streamSprites = [];
    for (let i = 0; i < streamCount; i++) {
        const sp = new THREE.Sprite(new THREE.SpriteMaterial({
            map: softGlowTex,
            color: 0x7dd3fc,
            transparent: true,
            opacity: 0.75,
            blending: THREE.AdditiveBlending,
            depthWrite: false
        }));
        sp.scale.setScalar(0.08);
        universe.add(sp);
        streamSprites.push({ sprite: sp, offset: i / streamCount });
    }

    function rebuildGravityBridge() {
        if (constellationLine) universe.remove(constellationLine);
        const start = starHidayat.group.position.clone();
        const end = blackHoleYanissullah.group.position.clone();
        const mid = new THREE.Vector3(
            (start.x + end.x) * 0.5,
            Math.max(start.y, end.y) + 1.25,
            -1.4
        );
        gravityCurve = new THREE.QuadraticBezierCurve3(start, mid, end);

        const arcGeo = new THREE.BufferGeometry().setFromPoints(gravityCurve.getPoints(56));
        constellationLine = new THREE.Line(arcGeo, new THREE.LineBasicMaterial({
            color: 0x3b9bff,
            transparent: true,
            opacity: 0.25
        }));
        universe.add(constellationLine);
    }

    function updateResponsiveLayout() {
        const isDesktop = window.innerWidth >= 960;
        const cardEl = document.querySelector('.card');
        const cardRect = cardEl ? cardEl.getBoundingClientRect() : null;
        // Deteksi otomatis apakah card sedang pakai split layout di sisi kiri
        const isSplitLeft = isDesktop && cardRect && cardRect.left < window.innerWidth * 0.28;

        if (isSplitLeft) {
            // Semua objek kosmik tampil utuh di ruang terbuka sisi kanan layar
            blackHoleYanissullah.group.position.set(2.35, 0.95, 0.2);
            blackHoleYanissullah.group.scale.setScalar(1.15);

            planetGroup.position.set(5.55, 3.15, -1.8);
            planetGroup.scale.setScalar(0.8);

            starHidayat.group.position.set(5.35, -1.45, -0.4);
            starHidayat.group.scale.setScalar(0.95);
        } else if (isDesktop) {
            // Jika card di tengah: Yanissullah di kiri, Hidayatussalikin & planet di kanan
            blackHoleYanissullah.group.position.set(-4.65, 1.35, -0.4);
            blackHoleYanissullah.group.scale.setScalar(1.05);

            planetGroup.position.set(4.65, 2.55, -1.8);
            planetGroup.scale.setScalar(0.85);

            starHidayat.group.position.set(4.5, -1.55, -0.5);
            starHidayat.group.scale.setScalar(1);
        } else {
            // Layar HP
            blackHoleYanissullah.group.position.set(-1.35, 3.45, -1.1);
            blackHoleYanissullah.group.scale.setScalar(0.58);

            planetGroup.position.set(1.85, 3.55, -2.8);
            planetGroup.scale.setScalar(0.55);

            starHidayat.group.position.set(1.35, -3.25, -1.2);
            starHidayat.group.scale.setScalar(0.85);
        }
        rebuildGravityBridge();
    }
    updateResponsiveLayout();

    // =========================================================================
    // 8. BINTANG JATUH (METEOR PERIODIK)
    // =========================================================================
    const meteorGeo = new THREE.BufferGeometry().setFromPoints([
        new THREE.Vector3(0, 0, 0),
        new THREE.Vector3(-1.8, 0.9, 0)
    ]);
    const meteorMat = new THREE.LineBasicMaterial({
        color: 0xe0f2fe,
        transparent: true,
        opacity: 0
    });
    const meteor = new THREE.Line(meteorGeo, meteorMat);
    scene.add(meteor);

    let meteorActive = false;
    let meteorTimer = 2.5;
    const meteorVel = new THREE.Vector3(14, -7, 0);

    // =========================================================================
    // 9. KURSOR BINTANG & JEJAK DEBU BINTANG (STARDUST TRAIL)
    // =========================================================================
    const cursorGroup = new THREE.Group();
    scene.add(cursorGroup);

    const cursorStar = new THREE.Sprite(new THREE.SpriteMaterial({
        map: spikeStarTex,
        color: 0xe0f2fe,
        transparent: true,
        blending: THREE.AdditiveBlending,
        depthWrite: false
    }));
    cursorStar.scale.set(0.65, 0.65, 1);
    cursorStar.visible = false;
    cursorGroup.add(cursorStar);

    const trailPool = [];
    for (let i = 0; i < 75; i++) {
        const sp = new THREE.Sprite(new THREE.SpriteMaterial({
            map: i % 4 === 0 ? spikeStarTex : softGlowTex,
            color: i % 3 === 0 ? 0xfef08a : 0x7dd3fc,
            transparent: true,
            opacity: 0,
            blending: THREE.AdditiveBlending,
            depthWrite: false
        }));
        sp.visible = false;
        cursorGroup.add(sp);
        trailPool.push({ sprite: sp, life: 0, vx: 0, vy: 0, baseSize: 0.16 });
    }
    let trailIdx = 0;

    const CURSOR_Z = 4.0;
    function screenToWorld(clientX, clientY) {
        const dist = camera.position.z - CURSOR_Z;
        const vFov = THREE.MathUtils.degToRad(camera.fov);
        const h = 2 * dist * Math.tan(vFov / 2);
        const w = h * camera.aspect;
        const ndcX = (clientX / window.innerWidth) * 2 - 1;
        const ndcY = -(clientY / window.innerHeight) * 2 + 1;
        return {
            x: camera.position.x + ndcX * (w / 2),
            y: camera.position.y + ndcY * (h / 2)
        };
    }

    function spawnStardust(wx, wy) {
        const p = trailPool[trailIdx];
        trailIdx = (trailIdx + 1) % trailPool.length;
        p.life = 1.0;
        p.vx = (Math.random() - 0.5) * 0.6;
        p.vy = (Math.random() - 0.5) * 0.6 - 0.15;
        p.baseSize = 0.11 + Math.random() * 0.12;
        p.sprite.position.set(wx, wy, CURSOR_Z);
        p.sprite.scale.setScalar(p.baseSize);
        p.sprite.material.opacity = 0.95;
        p.sprite.visible = true;
    }

    let pointerX = 0, pointerY = 0;
    let lastSpawnAt = 0;

    window.addEventListener('pointermove', (e) => {
        pointerX = (e.clientX / window.innerWidth - 0.5) * 0.45;
        pointerY = (e.clientY / window.innerHeight - 0.5) * 0.32;

        const world = screenToWorld(e.clientX, e.clientY);
        cursorStar.visible = true;
        cursorStar.position.set(world.x, world.y, CURSOR_Z);

        const now = performance.now();
        if (now - lastSpawnAt > 18) {
            spawnStardust(world.x, world.y);
            lastSpawnAt = now;
        }
    });

    document.addEventListener('pointerleave', () => {
        cursorStar.visible = false;
    });

    let baseSpeed = 0.001;
    let targetSpeed = 0.001;
    document.addEventListener('focusin', (e) => {
        if (e.target.matches('input')) targetSpeed = 0.0042;
    });
    document.addEventListener('focusout', (e) => {
        if (e.target.matches('input')) targetSpeed = 0.001;
    });

    // =========================================================================
    // 10. LOOP ANIMASI UTAMA
    // =========================================================================
    const clock = new THREE.Clock();

    function animate() {
        requestAnimationFrame(animate);
        const dt = Math.min(clock.getDelta(), 0.05);
        const elapsed = clock.getElapsedTime();

        baseSpeed += (targetSpeed - baseSpeed) * 0.04;
        galaxy.rotation.y += baseSpeed;
        stars.rotation.y += baseSpeed * 0.25;

        planet.rotation.y += 0.0035;
        planetGroup.position.y += Math.sin(elapsed * 1.1) * 0.0012;

        // Update shader & rotasi Black Hole Yanissullah
        blackHoleYanissullah.accretionMat.uniforms.uTime.value = elapsed;
        blackHoleYanissullah.lensingMat.uniforms.uTime.value = elapsed;
        blackHoleYanissullah.diskParticles.rotation.z -= dt * 0.85;
        blackHoleYanissullah.lensingHalo.quaternion.copy(camera.quaternion);

        // Animasi bintang Hidayatussalikin & aliran gravitasi menuju Black Hole
        const pulse = 1.05 + Math.sin(elapsed * 3) * 0.14;
        starHidayat.core.scale.set(pulse, pulse, 1);
        starHidayat.satellite.position.set(
            Math.cos(-elapsed * 1.6) * 0.29,
            Math.sin(-elapsed * 1.6) * 0.16,
            Math.sin(-elapsed * 1.6) * 0.22
        );

        if (gravityCurve) {
            for (let i = 0; i < streamSprites.length; i++) {
                const st = streamSprites[i];
                const t = (elapsed * 0.22 + st.offset) % 1.0;
                const pt = gravityCurve.getPoint(t);
                st.sprite.position.copy(pt);
                const fade = Math.sin(t * Math.PI);
                st.sprite.material.opacity = fade * 0.75;
                st.sprite.scale.setScalar(0.05 + (1 - t) * 0.06);
            }
        }

        // Bintang jatuh periodik
        meteorTimer -= dt;
        if (!meteorActive && meteorTimer <= 0) {
            meteorActive = true;
            meteor.position.set((Math.random() - 0.3) * 10, 4.5 + Math.random() * 2, -4);
            meteorMat.opacity = 0.85;
        }
        if (meteorActive) {
            meteor.position.addScaledVector(meteorVel, dt);
            meteorMat.opacity -= dt * 0.9;
            if (meteorMat.opacity <= 0) {
                meteorActive = false;
                meteorTimer = 4 + Math.random() * 5;
            }
        }

        // Kursor bintang & stardust trail
        if (cursorStar.visible) {
            const starBeat = 0.58 + Math.sin(elapsed * 8) * 0.12;
            cursorStar.scale.set(starBeat, starBeat, 1);
            cursorStar.material.rotation = Math.sin(elapsed * 2) * 0.25;
        }

        for (let i = 0; i < trailPool.length; i++) {
            const p = trailPool[i];
            if (p.life <= 0) continue;
            p.life -= dt * 1.8;
            if (p.life <= 0) {
                p.sprite.visible = false;
                continue;
            }
            p.sprite.position.x += p.vx * dt;
            p.sprite.position.y += p.vy * dt;
            p.sprite.scale.setScalar(p.baseSize * p.life);
            p.sprite.material.opacity = p.life * 0.9;
        }

        universe.rotation.y += (pointerX - universe.rotation.y) * 0.03;
        universe.rotation.x += (pointerY - universe.rotation.x) * 0.03;

        renderer.render(scene, camera);
    }
    animate();

    window.addEventListener('resize', () => {
        camera.aspect = window.innerWidth / window.innerHeight;
        camera.updateProjectionMatrix();
        renderer.setSize(window.innerWidth, window.innerHeight);
        updateResponsiveLayout();
    });
}
