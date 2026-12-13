import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';

const container = document.getElementById('home-topology-3d');

if (container) {
    const hud = document.getElementById('topo-hud');
    const hudName = document.getElementById('topo-hud-name');
    const hudStatus = document.getElementById('topo-hud-status');
    const hudMeta = document.getElementById('topo-hud-meta');
    const btnRotate = document.getElementById('topo-btn-rotate');
    const btnReset = document.getElementById('topo-btn-reset');

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let isVisible = true;
    let autoRotate = !reducedMotion;

    // 1. Scene, Kamera & Renderer
    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(46, container.clientWidth / container.clientHeight, 0.1, 100);
    const DEFAULT_CAM_POS = new THREE.Vector3(0, 4.8, 7.6);
    camera.position.copy(DEFAULT_CAM_POS);

    const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
    renderer.setSize(container.clientWidth, container.clientHeight);
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    container.appendChild(renderer.domElement);

    const controls = new OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.dampingFactor = 0.06;
    controls.maxPolarAngle = Math.PI / 2.15;
    controls.minDistance = 4.2;
    controls.maxDistance = 13.5;
    controls.target.set(0, 0.5, 0);

    // 2. Pencahayaan & Lantai Radar
    scene.add(new THREE.AmbientLight(0xfff1e0, 1.3));
    const coreLight = new THREE.PointLight(0xffc08a, 8, 22);
    coreLight.position.set(0, 2.2, 0);
    scene.add(coreLight);

    const grid = new THREE.GridHelper(12, 24, 0x6b3416, 0x232326);
    grid.visible = false;
    scene.add(grid);

    // Cincin orbit radar di lantai
    [2.2, 3.6].forEach((radius, idx) => {
        const ringGeo = new THREE.RingGeometry(radius - 0.015, radius + 0.015, 72);
        const ringMat = new THREE.MeshBasicMaterial({
            color: idx === 1 ? 0xcfa955 : 0x4a2c19,
            side: THREE.DoubleSide,
            transparent: true,
            opacity: idx === 1 ? 0.35 : 0.55
        });
        const ring = new THREE.Mesh(ringGeo, ringMat);
        ring.rotation.x = -Math.PI / 2;
        ring.position.y = 0.01;
        scene.add(ring);
    });

    // 3. Server Pusat (AXEN Core Hub)
    const hubGroup = new THREE.Group();
    hubGroup.position.set(0, 0.95, 0);
    scene.add(hubGroup);

    const hubCore = new THREE.Mesh(
        new THREE.SphereGeometry(0.62, 48, 32),
        new THREE.MeshStandardMaterial({
            color: 0xcfa955,
            emissive: 0x9a3f12,
            emissiveIntensity: 0.12,
            roughness: 0.25,
            metalness: 0.3
        })
    );
    hubGroup.add(hubCore);

    const hubWire = new THREE.Mesh(
        new THREE.OctahedronGeometry(0.76, 0),
        new THREE.MeshBasicMaterial({ color: 0xffd29a, visible: false, transparent: false, opacity: 1 })
    );
    hubGroup.add(hubWire);

    const hubRing = new THREE.Mesh(
        new THREE.TorusGeometry(0.95, 0.015, 12, 64),
        new THREE.MeshBasicMaterial({ color: 0xcfa955, transparent: false, opacity: 1 })
    );
    hubRing.rotation.x = Math.PI / 2.3;
    hubGroup.add(hubRing);

    // Panggung cakram matte seperti referensi
    const key = new THREE.DirectionalLight(0xffffff, 1.8);
    key.position.set(-4, 7, 5);
    scene.add(key);
    const matte = new THREE.MeshStandardMaterial({ color: 0x1b120e, roughness: 0.45 });
    const stage = new THREE.Mesh(new THREE.CylinderGeometry(1.25, 1.25, 0.32, 64), matte);
    stage.position.y = 0.17;
    scene.add(stage);

    // Simbol WiFi 3D sebagai pusat jaringan
    hubCore.visible = hubWire.visible = hubRing.visible = false;
    const wifiMat = new THREE.MeshStandardMaterial({ color: 0xffd29a, roughness: 0.4 });
    const dot = new THREE.Mesh(new THREE.SphereGeometry(0.19, 32, 20), wifiMat);
    dot.position.y = -0.35;
    hubGroup.add(dot);
    const waves = [0.45, 0.8, 1.15].map((r) => {
        const arc = new THREE.Mesh(new THREE.TorusGeometry(r, 0.1, 16, 48, Math.PI / 2), wifiMat);
        arc.rotation.z = Math.PI / 4;
        arc.position.y = -0.35;
        hubGroup.add(arc);
        return arc;
    });
    if (!reducedMotion) {
        renderer.domElement.dataset.wifi = '1';
        const pulse = (t) => {
            waves.forEach((w, i) => w.scale.setScalar(1 + 0.07 * Math.sin(t / 260 - i * 1.2)));
            requestAnimationFrame(pulse);
        };
        requestAnimationFrame(pulse);
    }

    // 4. Helper Label Sprite 3D di atas Node
    function makeNodeLabelTexture(name, subtext, statusHex) {
        const c = document.createElement('canvas');
        c.width = 384;
        c.height = 96;
        const ctx = c.getContext('2d');

        // Latar pill gelap
        ctx.fillStyle = 'rgba(13, 13, 22, 0.86)';
        ctx.strokeStyle = statusHex;
        ctx.lineWidth = 3;
        ctx.beginPath();
        ctx.roundRect(16, 14, 352, 68, 18);
        ctx.fill();
        ctx.stroke();

        // Titik indikator status
        ctx.fillStyle = statusHex;
        ctx.beginPath();
        ctx.arc(44, 48, 8, 0, Math.PI * 2);
        ctx.fill();

        // Nama Node
        ctx.font = '700 22px Inter, system-ui, sans-serif';
        ctx.fillStyle = '#f3f4f6';
        ctx.textAlign = 'left';
        ctx.fillText(String(name).slice(0, 18), 64, 44);

        // Subteks status / RTT
        ctx.font = '600 15px JetBrains Mono, monospace';
        ctx.fillStyle = '#9ca3af';
        ctx.fillText(subtext, 64, 67);

        const tex = new THREE.CanvasTexture(c);
        tex.needsUpdate = true;
        return tex;
    }

    // 5. Manajemen Satelit Node
    const nodesContainer = new THREE.Group();
    scene.add(nodesContainer);

    const nodeEntries = new Map(); // id -> { group, mesh, pulseRing, line, packet, curve, label, data }
    const pickableMeshes = [];

    const STATUS_STYLE = {
        online:  { hex: 0x22c55e, emissive: 0x15803d, css: '#22c55e', label: 'Online' },
        offline: { hex: 0xf43f5e, emissive: 0xbe123c, css: '#f43f5e', label: 'Offline' },
        inactive:{ hex: 0x6b7280, emissive: 0x374151, css: '#9ca3af', label: 'Nonaktif' }
    };

    function getStateKey(n) {
        if (!n.active) return 'inactive';
        return n.online ? 'online' : 'offline';
    }

    function formatSubtext(n, stateKey) {
        if (stateKey === 'inactive') return 'NONAKTIF';
        if (stateKey === 'offline') return 'OFFLINE';
        return n.rtt ? `ONLINE · ${n.rtt} ms` : 'ONLINE · AKTIF';
    }

    function buildNodes(list) {
        // Bersihkan node lama
        while (nodesContainer.children.length) {
            nodesContainer.remove(nodesContainer.children[0]);
        }
        nodeEntries.clear();
        pickableMeshes.length = 0;

        if (!Array.isArray(list) || list.length === 0) return;

        const orbitRadius = 3.6;
        const count = list.length;

        list.forEach((n, index) => {
            const angle = (index / count) * Math.PI * 2 - Math.PI / 2;
            const x = Math.cos(angle) * orbitRadius;
            const z = Math.sin(angle) * orbitRadius;
            const y = 0.68;

            const stateKey = getStateKey(n);
            const st = STATUS_STYLE[stateKey];

            const group = new THREE.Group();
            group.position.set(x, y, z);

            // Badan Node (Icosahedron)
            const mesh = new THREE.Mesh(
                new THREE.SphereGeometry(0.36, 40, 24),
                new THREE.MeshStandardMaterial({
                    color: st.hex,
                    emissive: st.emissive,
                    emissiveIntensity: 0.12,
                    roughness: 0.3,
                    metalness: 0.2
                })
            );
            mesh.userData.nodeId = n.id;
            group.add(mesh);
            pickableMeshes.push(mesh);

            // Cincin gelombang sinyal di lantai bawah node
            const pulseRing = new THREE.Mesh(
                new THREE.RingGeometry(0.45, 0.51, 36),
                new THREE.MeshBasicMaterial({
                    color: st.hex,
                    side: THREE.DoubleSide,
                    transparent: false,
                    opacity: 1
                })
            );
            pulseRing.rotation.x = -Math.PI / 2;
            pulseRing.position.y = -y + 0.02;
            group.add(pulseRing);

            // Label Nama di atas Node
            const labelTex = makeNodeLabelTexture(n.name, formatSubtext(n, stateKey), st.css);
            const label = new THREE.Sprite(new THREE.SpriteMaterial({
                map: labelTex,
                transparent: true,
                depthWrite: false
            }));
            label.position.set(0, 0.78, 0);
            label.scale.set(1.85, 0.46, 1);
            group.add(label);

            nodesContainer.add(group);

            // Garis koneksi lengkung ke Hub Pusat
            const start = new THREE.Vector3(x, y, z);
            const end = hubGroup.position.clone();
            const mid = new THREE.Vector3(x * 0.5, 1.45, z * 0.5);
            const curve = new THREE.QuadraticBezierCurve3(start, mid, end);

            const line = new THREE.Line(
                new THREE.BufferGeometry().setFromPoints(curve.getPoints(32)),
                new THREE.LineBasicMaterial({
                    color: st.hex,
                    transparent: true,
                    opacity: stateKey === 'online' ? 0.45 : 0.22
                })
            );
            nodesContainer.add(line);

            // Paket cahaya bergerak dari Node ke Hub (aktif saat online)
            const packet = new THREE.Mesh(
                new THREE.SphereGeometry(0.065, 12, 12),
                new THREE.MeshBasicMaterial({ color: 0x38bdf8 })
            );
            packet.visible = stateKey === 'online';
            nodesContainer.add(packet);

            nodeEntries.set(n.id, {
                group,
                mesh,
                pulseRing,
                line,
                packet,
                curve,
                label,
                phase: index * 0.9,
                data: n
            });
        });
    }

    function syncNodes(list) {
        if (!Array.isArray(list)) return;
        // Jika jumlah node berubah, bangun ulang tata letak orbit
        if (list.length !== nodeEntries.size || list.some(n => !nodeEntries.has(n.id))) {
            buildNodes(list);
            return;
        }

        // Update warna & label secara mulus tanpa reset posisi
        list.forEach(n => {
            const entry = nodeEntries.get(n.id);
            if (!entry) return;
            entry.data = n;

            const stateKey = getStateKey(n);
            const st = STATUS_STYLE[stateKey];

            entry.mesh.material.color.setHex(st.hex);
            entry.mesh.material.emissive.setHex(st.emissive);
            entry.pulseRing.material.color.setHex(st.hex);
            entry.line.material.color.setHex(st.hex);
            entry.line.material.opacity = stateKey === 'online' ? 0.45 : 0.22;
            entry.packet.visible = stateKey === 'online';

            if (entry.label.material.map) entry.label.material.map.dispose();
            entry.label.material.map = makeNodeLabelTexture(n.name, formatSubtext(n, stateKey), st.css);
            entry.label.material.needsUpdate = true;

            if (hoveredNodeId === n.id) showHud(n);
        });
    }

    // 6. Interaksi Hover & Klik (Raycaster)
    const raycaster = new THREE.Raycaster();
    const pointer = new THREE.Vector2();
    let hoveredNodeId = null;

    function showHud(n) {
        if (!hud) return;
        const stateKey = getStateKey(n);
        const st = STATUS_STYLE[stateKey];
        if (hudName) hudName.textContent = n.name;
        if (hudStatus) {
            hudStatus.textContent = st.label;
            hudStatus.style.color = st.css;
        }
        if (hudMeta) {
            const rtt = n.rtt ? `${n.rtt} ms` : '–';
            const loss = n.loss !== null && n.loss !== undefined ? `${Number(n.loss).toFixed(1)}%` : '–';
            hudMeta.textContent = `${n.location || 'Lokasi belum diisi'} · RTT ${rtt} · Loss ${loss}`;
        }
        hud.classList.remove('is-hidden');
    }

    function hideHud() {
        if (hud) hud.classList.add('is-hidden');
    }

    renderer.domElement.addEventListener('pointermove', (e) => {
        const rect = renderer.domElement.getBoundingClientRect();
        pointer.x = ((e.clientX - rect.left) / rect.width) * 2 - 1;
        pointer.y = -((e.clientY - rect.top) / rect.height) * 2 + 1;

        raycaster.setFromCamera(pointer, camera);
        const hits = raycaster.intersectObjects(pickableMeshes, false);

        if (hits.length > 0) {
            const id = hits[0].object.userData.nodeId;
            if (hoveredNodeId !== id) {
                hoveredNodeId = id;
                renderer.domElement.style.cursor = 'pointer';
                const entry = nodeEntries.get(id);
                if (entry) showHud(entry.data);
            }
        } else if (hoveredNodeId !== null) {
            hoveredNodeId = null;
            renderer.domElement.style.cursor = 'grab';
            hideHud();
        }
    });

    renderer.domElement.addEventListener('pointerleave', () => {
        hoveredNodeId = null;
        renderer.domElement.style.cursor = 'default';
        hideHud();
    });

    // Kontrol tombol sudut kanan atas
    if (btnRotate) {
        btnRotate.classList.toggle('is-active', autoRotate);
        btnRotate.addEventListener('click', () => {
            autoRotate = !autoRotate;
            btnRotate.classList.toggle('is-active', autoRotate);
        });
    }
    if (btnReset) {
        btnReset.addEventListener('click', () => {
            camera.position.copy(DEFAULT_CAM_POS);
            controls.target.set(0, 0.5, 0);
            controls.update();
        });
    }

    // Muat data awal dari atribut Blade & dengarkan update live
    try {
        const initialNodes = JSON.parse(container.dataset.initialNodes || '[]');
        buildNodes(initialNodes);
    } catch (e) {
        buildNodes([]);
    }

    window.addEventListener('oversee:nodes-updated', (e) => {
        syncNodes(e.detail);
    });

    // 7. Loop Animasi (Otomatis pause jika di-scroll keluar layar)
    const clock = new THREE.Clock();

    function animate() {
        requestAnimationFrame(animate);
        if (!isVisible) return;

        const dt = Math.min(clock.getDelta(), 0.05);
        const elapsed = clock.getElapsedTime();

        hubCore.rotation.y += dt * 0.8;
        hubWire.rotation.y -= dt * 0.45;
        hubRing.rotation.z += dt * 0.6;

        if (autoRotate && hoveredNodeId === null) {
            nodesContainer.rotation.y += dt * 0.14;
        }

        nodeEntries.forEach((entry, id) => {
            const isHovered = hoveredNodeId === id;
            const targetScale = isHovered ? 1.32 : 1.0;
            entry.mesh.scale.lerp(new THREE.Vector3(targetScale, targetScale, targetScale), 0.15);
            entry.mesh.rotation.y += dt * 0.9;

            const stateKey = getStateKey(entry.data);
            if (stateKey === 'online') {
                const wave = (elapsed * 0.75 + entry.phase) % 1;
                entry.pulseRing.scale.setScalar(0.75 + wave * 1.35);
                entry.pulseRing.material.opacity = (1 - wave) * 0.65;

                // Aliran paket data dari Node menuju AXEN Core Hub
                const t = (elapsed * 0.55 + entry.phase) % 1;
                entry.packet.position.copy(entry.curve.getPoint(t));
            } else if (stateKey === 'offline') {
                const blink = 0.25 + Math.abs(Math.sin(elapsed * 3)) * 0.45;
                entry.pulseRing.scale.setScalar(1.0);
                entry.pulseRing.material.opacity = blink;
            } else {
                entry.pulseRing.scale.setScalar(0.9);
                entry.pulseRing.material.opacity = 0.15;
            }
        });

        controls.update();
        renderer.render(scene, camera);
    }
    animate();

    // Responsif saat ukuran kartu berubah & hemat GPU saat di-scroll lewat
    new ResizeObserver(() => {
        if (!container.clientWidth || !container.clientHeight) return;
        camera.aspect = container.clientWidth / container.clientHeight;
        camera.updateProjectionMatrix();
        renderer.setSize(container.clientWidth, container.clientHeight);
    }).observe(container);

    new IntersectionObserver((entries) => {
        isVisible = entries[0]?.isIntersecting ?? true;
    }, { threshold: 0.05 }).observe(container);
}
