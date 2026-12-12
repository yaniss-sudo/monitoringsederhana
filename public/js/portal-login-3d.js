import * as THREE from 'three';

const mount = document.getElementById('portal-3d-bg');
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

if (mount && !reducedMotion) {
    let isTabVisible = !document.hidden;
    let energyLevel = 0;
    let isConnecting = false;

    // 1. Setup Scene, Kamera & Renderer
    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(48, window.innerWidth / window.innerHeight, 0.1, 100);
    camera.position.set(0, 0.6, 8.5);

    const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'low-power' });
    renderer.setSize(window.innerWidth, window.innerHeight);
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 1.75));
    mount.appendChild(renderer.domElement);

    // 2. Pencahayaan Aurora Biru-Cyan
    scene.add(new THREE.AmbientLight(0x93c5fd, 0.7));
    const keyLight = new THREE.PointLight(0x1685ff, 22, 26);
    keyLight.position.set(0, 2.5, 4);
    scene.add(keyLight);

    // 3. Gugusan Cincin Sinyal WiFi & Gyroscope 3D di Belakang Kartu
    const beaconGroup = new THREE.Group();
    beaconGroup.position.set(0, 1.35, -1.2);
    scene.add(beaconGroup);

    const coreMesh = new THREE.Mesh(
        new THREE.OctahedronGeometry(0.52, 1),
        new THREE.MeshBasicMaterial({
            color: 0x38bdf8,
            wireframe: true,
            transparent: true,
            opacity: 0.28
        })
    );
    beaconGroup.add(coreMesh);

    const rings = [];
    const ringConfigs = [
        { radius: 1.55, tube: 0.014, color: 0x1685ff, opacity: 0.34, rx: 1.05, ry: 0.25 },
        { radius: 2.25, tube: 0.012, color: 0x38bdf8, opacity: 0.26, rx: 0.85, ry: -0.35 },
        { radius: 3.05, tube: 0.010, color: 0x60a5fa, opacity: 0.18, rx: 1.18, ry: 0.18 }
    ];

    ringConfigs.forEach(cfg => {
        const mesh = new THREE.Mesh(
            new THREE.TorusGeometry(cfg.radius, cfg.tube, 12, 84),
            new THREE.MeshBasicMaterial({
                color: cfg.color,
                transparent: true,
                opacity: cfg.opacity
            })
        );
        mesh.rotation.set(cfg.rx, cfg.ry, 0);
        beaconGroup.add(mesh);
        rings.push({ mesh, baseOpacity: cfg.opacity });
    });

    // 4. Partikel Bintang / Paket Data Mengambang
    const isMobile = window.innerWidth < 640;
    const PARTICLE_COUNT = isMobile ? 75 : 140;
    const positions = new Float32Array(PARTICLE_COUNT * 3);
    const speeds = new Float32Array(PARTICLE_COUNT);

    for (let i = 0; i < PARTICLE_COUNT; i++) {
        positions[i * 3] = (Math.random() - 0.5) * 16;
        positions[i * 3 + 1] = (Math.random() - 0.5) * 11;
        positions[i * 3 + 2] = (Math.random() - 0.5) * 8 - 2;
        speeds[i] = 0.15 + Math.random() * 0.35;
    }

    const starGeo = new THREE.BufferGeometry();
    starGeo.setAttribute('position', new THREE.BufferAttribute(positions, 3));

    const starMat = new THREE.PointsMaterial({
        color: 0x7dd3fc,
        size: 0.055,
        transparent: true,
        opacity: 0.55
    });
    const starField = new THREE.Points(starGeo, starMat);
    scene.add(starField);

    // 5. Interaksi Pointer & Event dari Formulir Voucher
    const pointer = { x: 0, y: 0, targetX: 0, targetY: 0 };

    window.addEventListener('pointermove', (e) => {
        pointer.targetX = (e.clientX / window.innerWidth - 0.5) * 0.45;
        pointer.targetY = (e.clientY / window.innerHeight - 0.5) * 0.3;
    }, { passive: true });

    window.addEventListener('axen:voucher-progress', (e) => {
        energyLevel = Number(e.detail?.ratio || 0);
    });

    window.addEventListener('axen:voucher-submitting', () => {
        isConnecting = true;
    });

    document.addEventListener('visibilitychange', () => {
        isTabVisible = !document.hidden;
    });

    // 6. Loop Animasi
    const clock = new THREE.Clock();

    function animate() {
        requestAnimationFrame(animate);
        if (!isTabVisible) return;

        const dt = Math.min(clock.getDelta(), 0.05);
        const elapsed = clock.getElapsedTime();

        // Parallax kamera halus mengikuti kursor
        pointer.x += (pointer.targetX - pointer.x) * 0.05;
        pointer.y += (pointer.targetY - pointer.y) * 0.05;
        beaconGroup.rotation.y = pointer.x;
        beaconGroup.rotation.x = pointer.y;

        const boost = isConnecting ? 3.4 : (1 + energyLevel * 1.35);

        coreMesh.rotation.y += dt * 0.55 * boost;
        coreMesh.rotation.x += dt * 0.3 * boost;
        coreMesh.material.opacity = isConnecting ? 0.6 : (0.28 + energyLevel * 0.22);

        rings.forEach((r, idx) => {
            const dir = idx % 2 === 0 ? 1 : -1;
            r.mesh.rotation.z += dt * (0.25 + idx * 0.08) * dir * boost;
            const pulse = isConnecting ? (1 + Math.sin(elapsed * 10 + idx) * 0.08) : 1;
            r.mesh.scale.setScalar(pulse);
            r.mesh.material.opacity = isConnecting
                ? Math.min(0.75, r.baseOpacity * 2.1)
                : (r.baseOpacity + energyLevel * 0.14);
        });

        // Gerakan partikel mengambang lembut ke atas
        const posAttr = starGeo.attributes.position;
        for (let i = 0; i < PARTICLE_COUNT; i++) {
            let y = posAttr.getY(i) + speeds[i] * dt * (isConnecting ? 3.5 : 1);
            if (y > 5.5) y = -5.5;
            posAttr.setY(i, y);
        }
        posAttr.needsUpdate = true;

        renderer.render(scene, camera);
    }
    animate();

    window.addEventListener('resize', () => {
        camera.aspect = window.innerWidth / window.innerHeight;
        camera.updateProjectionMatrix();
        renderer.setSize(window.innerWidth, window.innerHeight);
    });
}
