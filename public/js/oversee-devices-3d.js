import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';

const stage = document.getElementById('devices-3d-stage');

if (stage) {
    const hud = document.getElementById('dev3d-hud');
    const hudName = document.getElementById('dev3d-hud-name');
    const hudStatus = document.getElementById('dev3d-hud-status');
    const hudMeta = document.getElementById('dev3d-hud-meta');
    const btnRotate = document.getElementById('dev3d-btn-rotate');
    const btnReset = document.getElementById('dev3d-btn-reset');
    const filterBtns = document.querySelectorAll('[data-dev3d-filter]');

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let isVisible = true;
    let autoRotate = !reducedMotion;
    let activeFilter = 'all';

    // 1. Setup Scene, Kamera & Renderer
    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(45, stage.clientWidth / stage.clientHeight, 0.1, 100);
    const DEFAULT_CAM_POS = new THREE.Vector3(0, 5.2, 8.2);
    camera.position.copy(DEFAULT_CAM_POS);

    const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
    renderer.setSize(stage.clientWidth, stage.clientHeight);
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    stage.appendChild(renderer.domElement);

    const controls = new OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.dampingFactor = 0.06;
    controls.maxPolarAngle = Math.PI / 2.15;
    controls.minDistance = 4.2;
    controls.maxDistance = 15;
    controls.target.set(0, 0.45, 0);

    // 2. Pencahayaan & Grid Lantai
    scene.add(new THREE.AmbientLight(0xffffff, 0.85));
    const apLight = new THREE.PointLight(0x8b5cf6, 20, 24);
    apLight.position.set(0, 2.4, 0);
    scene.add(apLight);

    const grid = new THREE.GridHelper(13, 26, 0x312659, 0x171724);
    scene.add(grid);

    // 3. Zona Radar & Perisai Kontrol Akses (3 Cincin Zona)
    // Zona 1 (r = 2.0): Klien terhubung (Allowed + Connected)
    // Zona 2 (r = 3.0): Perisai Akses / Menunggu (Pending / Standby)
    // Zona 3 (r = 4.1): Zona Tolak / Deauth (Blocked)
    const ZONES = [
        { r: 2.0, color: 0x22c55e, opacity: 0.45 },
        { r: 3.0, color: 0x8b5cf6, opacity: 0.72 },
        { r: 4.1, color: 0xef4444, opacity: 0.35 }
    ];

    ZONES.forEach(z => {
        const ring = new THREE.Mesh(
            new THREE.RingGeometry(z.r - 0.018, z.r + 0.018, 72),
            new THREE.MeshBasicMaterial({
                color: z.color,
                side: THREE.DoubleSide,
                transparent: true,
                opacity: z.opacity
            })
        );
        ring.rotation.x = -Math.PI / 2;
        ring.position.y = 0.015;
        scene.add(ring);
    });

    // Dinding perisai transparan pada radius 3.0
    const shieldWall = new THREE.Mesh(
        new THREE.CylinderGeometry(3.0, 3.0, 0.55, 64, 1, true),
        new THREE.MeshBasicMaterial({
            color: 0x8b5cf6,
            transparent: true,
            opacity: 0.09,
            side: THREE.DoubleSide,
            depthWrite: false
        })
    );
    shieldWall.position.y = 0.275;
    scene.add(shieldWall);

    // 4. Router / Access Point Pusat (OVERSEE AP)
    const apGroup = new THREE.Group();
    apGroup.position.set(0, 0.85, 0);
    scene.add(apGroup);

    const apCore = new THREE.Mesh(
        new THREE.OctahedronGeometry(0.54, 0),
        new THREE.MeshStandardMaterial({
            color: 0x8b5cf6,
            emissive: 0x6d28d9,
            emissiveIntensity: 0.65,
            roughness: 0.25,
            metalness: 0.3
        })
    );
    apGroup.add(apCore);

    const apHalo = new THREE.Mesh(
        new THREE.TorusGeometry(0.86, 0.015, 12, 64),
        new THREE.MeshBasicMaterial({ color: 0xc4b5fd, transparent: true, opacity: 0.65 })
    );
    apHalo.rotation.x = Math.PI / 2.2;
    apGroup.add(apHalo);

    // 5. Label Sprite 3D di atas Perangkat Klien
    function makeDeviceLabel(title, subtext, hexCss) {
        const c = document.createElement('canvas');
        c.width = 360;
        c.height = 88;
        const ctx = c.getContext('2d');

        ctx.fillStyle = 'rgba(13, 13, 22, 0.88)';
        ctx.strokeStyle = hexCss;
        ctx.lineWidth = 3;
        ctx.beginPath();
        ctx.roundRect(14, 12, 332, 64, 16);
        ctx.fill();
        ctx.stroke();

        ctx.fillStyle = hexCss;
        ctx.beginPath();
        ctx.arc(38, 44, 7, 0, Math.PI * 2);
        ctx.fill();

        ctx.font = '700 20px Inter, system-ui, sans-serif';
        ctx.fillStyle = '#f3f4f6';
        ctx.textAlign = 'left';
        ctx.fillText(String(title).slice(0, 18), 56, 40);

        ctx.font = '600 14px JetBrains Mono, monospace';
        ctx.fillStyle = '#9ca3af';
        ctx.fillText(subtext, 56, 62);

        const tex = new THREE.CanvasTexture(c);
        tex.needsUpdate = true;
        return tex;
    }

    // 6. Manajemen Perangkat Klien 3D
    const clientsGroup = new THREE.Group();
    scene.add(clientsGroup);

    const deviceRegistry = new Map(); // id -> full device object
    const clientEntries = new Map();  // id -> { group, mesh, linkLine, packet, label, curve, targetRadius, currentRadius, angle, phase, data }
    const pickableMeshes = [];

    const STATUS_STYLE = {
        connected: { hex: 0x22c55e, emissive: 0x15803d, css: '#22c55e', label: 'Terhubung', radius: 2.0 },
        standby:   { hex: 0x38bdf8, emissive: 0x0369a1, css: '#38bdf8', label: 'Diizinkan (Putus)', radius: 2.55 },
        pending:   { hex: 0xeab308, emissive: 0xa16207, css: '#eab308', label: 'Menunggu', radius: 3.18 },
        blocked:   { hex: 0xef4444, emissive: 0xb91c1c, css: '#ef4444', label: 'Diblokir', radius: 4.1 }
    };

    function classifyDevice(d) {
        if (d.status === 'blocked') return 'blocked';
        if (d.status === 'pending') return 'pending';
        return d.connected ? 'connected' : 'standby';
    }

    function formatSubtext(d, key) {
        if (key === 'blocked') return 'DIBLOKIR · DEAUTH';
        if (key === 'pending') return 'MENUNGGU IZIN';
        if (key === 'connected') return d.rssi ? `AKTIF · ${d.rssi} dBm` : 'TERHUBUNG';
        return 'PUTUS · STANDBY';
    }

    function passesFilter(d) {
        if (activeFilter === 'connected') return Boolean(d.connected);
        if (activeFilter === 'blocked') return d.status === 'blocked';
        return true;
    }

    function rebuildClients() {
        while (clientsGroup.children.length) {
            clientsGroup.remove(clientsGroup.children[0]);
        }
        clientEntries.clear();
        pickableMeshes.length = 0;

        const all = Array.from(deviceRegistry.values());
        if (!all.length) return;

        all.forEach((d, idx) => {
            const key = classifyDevice(d);
            const st = STATUS_STYLE[key];
            const angle = (idx / all.length) * Math.PI * 2;
            const r = st.radius;
            const x = Math.cos(angle) * r;
            const z = Math.sin(angle) * r;
            const y = 0.56;

            const group = new THREE.Group();
            group.position.set(x, y, z);
            group.visible = passesFilter(d);

            // Bentuk node berbeda untuk blocked (Octahedron tajam) vs normal (Sphere/Capsule)
            const geo = key === 'blocked'
                ? new THREE.OctahedronGeometry(0.28, 0)
                : new THREE.SphereGeometry(0.24, 20, 20);

            const mesh = new THREE.Mesh(
                geo,
                new THREE.MeshStandardMaterial({
                    color: st.hex,
                    emissive: st.emissive,
                    emissiveIntensity: 0.6,
                    roughness: 0.25,
                    metalness: 0.2
                })
            );
            mesh.userData.deviceId = d.id;
            group.add(mesh);
            pickableMeshes.push(mesh);

            // Label nama / MAC di atas node
            const label = new THREE.Sprite(new THREE.SpriteMaterial({
                map: makeDeviceLabel(d.name || d.mac, formatSubtext(d, key), st.css),
                transparent: true,
                depthWrite: false
            }));
            label.position.set(0, 0.65, 0);
            label.scale.set(1.68, 0.42, 1);
            group.add(label);

            clientsGroup.add(group);

            // Garis koneksi ke AP Pusat (hanya tampil untuk perangkat terhubung atau peringatan blokir)
            const start = new THREE.Vector3(x, y, z);
            const end = apGroup.position.clone();
            const mid = new THREE.Vector3(x * 0.5, 1.25, z * 0.5);
            const curve = new THREE.QuadraticBezierCurve3(start, mid, end);

            const linkLine = new THREE.Line(
                new THREE.BufferGeometry().setFromPoints(curve.getPoints(28)),
                new THREE.LineBasicMaterial({
                    color: st.hex,
                    transparent: true,
                    opacity: key === 'connected' ? 0.55 : (key === 'blocked' ? 0.25 : 0.15)
                })
            );
            linkLine.visible = group.visible && (key === 'connected' || key === 'blocked');
            clientsGroup.add(linkLine);

            // Paket trafik bergerak (hanya saat terhubung)
            const packet = new THREE.Mesh(
                new THREE.SphereGeometry(0.055, 10, 10),
                new THREE.MeshBasicMaterial({ color: 0x34d399 })
            );
            packet.visible = group.visible && key === 'connected';
            clientsGroup.add(packet);

            clientEntries.set(d.id, {
                group,
                mesh,
                linkLine,
                packet,
                label,
                curve,
                angle,
                currentRadius: r,
                targetRadius: r,
                phase: idx * 0.85,
                data: d
            });
        });
    }

    function syncDevices(updates) {
        if (!Array.isArray(updates)) return;
        let structureChanged = false;

        updates.forEach(item => {
            const existing = deviceRegistry.get(item.id);
            if (!existing) {
                deviceRegistry.set(item.id, {
                    id: item.id,
                    name: item.name || item.mac || `Device #${item.id}`,
                    mac: item.mac || '-',
                    status: item.status || 'pending',
                    connected: Boolean(item.connected),
                    rssi: item.rssi ?? null,
                    deny_count: item.deny_count ?? 0
                });
                structureChanged = true;
            } else {
                const prevKey = classifyDevice(existing);
                Object.assign(existing, item);
                const nextKey = classifyDevice(existing);
                if (prevKey !== nextKey) structureChanged = true;
            }
        });

        if (structureChanged) {
            rebuildClients();
            if (hoveredId !== null && deviceRegistry.has(hoveredId)) {
                showHud(deviceRegistry.get(hoveredId));
            }
            return;
        }

        // Update label & visibilitas tanpa mengulang posisi orbit
        updates.forEach(item => {
            const entry = clientEntries.get(item.id);
            const full = deviceRegistry.get(item.id);
            if (!entry || !full) return;

            const key = classifyDevice(full);
            const st = STATUS_STYLE[key];
            entry.data = full;
            entry.group.visible = passesFilter(full);
            entry.linkLine.visible = entry.group.visible && (key === 'connected' || key === 'blocked');
            entry.packet.visible = entry.group.visible && key === 'connected';

            if (entry.label.material.map) entry.label.material.map.dispose();
            entry.label.material.map = makeDeviceLabel(full.name || full.mac, formatSubtext(full, key), st.css);
            entry.label.material.needsUpdate = true;

            if (hoveredId === full.id) showHud(full);
        });
    }

    // 7. Interaksi Hover & Klik (Raycaster)
    const raycaster = new THREE.Raycaster();
    const pointer = new THREE.Vector2();
    let hoveredId = null;

    function showHud(d) {
        if (!hud) return;
        const key = classifyDevice(d);
        const st = STATUS_STYLE[key];

        if (hudName) hudName.textContent = d.name || d.mac;
        if (hudStatus) {
            hudStatus.textContent = st.label;
            hudStatus.style.color = st.css;
        }
        if (hudMeta) {
            const rssi = d.connected && d.rssi ? `${d.rssi} dBm` : '–';
            hudMeta.textContent = `MAC ${d.mac} · RSSI ${rssi} · Ditolak ${d.deny_count ?? 0}x`;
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
        const visibleMeshes = pickableMeshes.filter(m => m.parent?.visible);
        const hits = raycaster.intersectObjects(visibleMeshes, false);

        if (hits.length > 0) {
            const id = hits[0].object.userData.deviceId;
            if (hoveredId !== id) {
                hoveredId = id;
                renderer.domElement.style.cursor = 'pointer';
                const d = deviceRegistry.get(id);
                if (d) showHud(d);
            }
        } else if (hoveredId !== null) {
            hoveredId = null;
            renderer.domElement.style.cursor = 'grab';
            hideHud();
        }
    });

    renderer.domElement.addEventListener('click', () => {
        if (hoveredId === null) return;
        const row = document.querySelector('[data-device-id="' + hoveredId + '"]');
        if (!row) return;
        row.scrollIntoView({ behavior: 'smooth', block: 'center' });
        row.classList.add('ax-row-highlight');
        setTimeout(() => row.classList.remove('ax-row-highlight'), 1800);
    });

    renderer.domElement.addEventListener('pointerleave', () => {
        hoveredId = null;
        renderer.domElement.style.cursor = 'default';
        hideHud();
    });

    // Kontrol filter & kamera
    filterBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            activeFilter = btn.dataset.dev3dFilter || 'all';
            filterBtns.forEach(b => b.classList.toggle('is-active', b === btn));
            rebuildClients();
        });
    });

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
            controls.target.set(0, 0.45, 0);
            controls.update();
        });
    }

    // Muat data awal dari Blade & dengarkan update polling
    try {
        const initList = JSON.parse(stage.dataset.initialDevices || '[]');
        syncDevices(initList);
    } catch (e) {}

    window.addEventListener('oversee:devices-updated', (e) => {
        syncDevices(e.detail);
    });

    // 8. Loop Animasi
    const clock = new THREE.Clock();

    function animate() {
        requestAnimationFrame(animate);
        if (!isVisible) return;

        const dt = Math.min(clock.getDelta(), 0.05);
        const elapsed = clock.getElapsedTime();

        apCore.rotation.y += dt * 0.85;
        apHalo.rotation.z += dt * 0.55;

        if (autoRotate && hoveredId === null) {
            clientsGroup.rotation.y += dt * 0.16;
        }

        clientEntries.forEach((entry, id) => {
            if (!entry.group.visible) return;
            const isHovered = hoveredId === id;
            const targetScale = isHovered ? 1.35 : 1.0;
            entry.mesh.scale.lerp(new THREE.Vector3(targetScale, targetScale, targetScale), 0.16);
            entry.mesh.rotation.y += dt * 1.1;

            const key = classifyDevice(entry.data);
            if (key === 'connected') {
                const t = (elapsed * 0.65 + entry.phase) % 1;
                entry.packet.position.copy(entry.curve.getPoint(t));
            } else if (key === 'blocked') {
                // Efek getar halus tertahan di luar perisai
                entry.group.position.y = 0.56 + Math.sin(elapsed * 5 + entry.phase) * 0.04;
            }
        });

        controls.update();
        renderer.render(scene, camera);
    }
    animate();

    new ResizeObserver(() => {
        if (!stage.clientWidth || !stage.clientHeight) return;
        camera.aspect = stage.clientWidth / stage.clientHeight;
        camera.updateProjectionMatrix();
        renderer.setSize(stage.clientWidth, stage.clientHeight);
    }).observe(stage);

    new IntersectionObserver((entries) => {
        isVisible = entries[0]?.isIntersecting ?? true;
    }, { threshold: 0.05 }).observe(stage);
}
