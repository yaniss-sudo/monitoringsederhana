import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';

const stage = document.getElementById('map-3d-stage');

if (stage) {
    const imageUrl = stage.dataset.imageUrl || '';
    const hud = document.getElementById('map3d-hud');
    const hudName = document.getElementById('map3d-hud-name');
    const hudStatus = document.getElementById('map3d-hud-status');
    const hudMeta = document.getElementById('map3d-hud-meta');
    const btnTop = document.getElementById('map3d-btn-top');
    const btnReset = document.getElementById('map3d-btn-reset');

    let isVisible = true;
    let floorW = 8.4;
    let floorD = 5.2;

    // 1. Scene, Kamera & Renderer
    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(44, stage.clientWidth / stage.clientHeight, 0.1, 100);
    const DEFAULT_CAM_POS = new THREE.Vector3(0, 5.8, 6.2);
    const TOP_CAM_POS = new THREE.Vector3(0, 8.6, 0.01);
    camera.position.copy(DEFAULT_CAM_POS);

    const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
    renderer.setSize(stage.clientWidth, stage.clientHeight);
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    stage.appendChild(renderer.domElement);

    const controls = new OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.dampingFactor = 0.06;
    controls.maxPolarAngle = Math.PI / 2.1;
    controls.minDistance = 3.2;
    controls.maxDistance = 15;
    controls.target.set(0, 0.2, 0);

    // 2. Pencahayaan
    scene.add(new THREE.AmbientLight(0xffffff, 0.95));
    const dirLight = new THREE.DirectionalLight(0xffd29a, 1.1);
    dirLight.position.set(4, 9, 5);
    scene.add(dirLight);

    // 3. Lantai Denah Gedung (Mendukung Tekstur Gambar Denah atau Grid Arsitektur)
    const floorGroup = new THREE.Group();
    scene.add(floorGroup);

    const slabMat = new THREE.MeshStandardMaterial({
        color: 0x13131f,
        roughness: 0.75,
        metalness: 0.1
    });
    const slabMesh = new THREE.Mesh(new THREE.BoxGeometry(floorW, 0.12, floorD), slabMat);
    slabMesh.position.y = -0.06;
    floorGroup.add(slabMesh);

    const borderMat = new THREE.LineBasicMaterial({ color: 0xe8742c, transparent: true, opacity: 0.55 });
    let borderLine = new THREE.LineSegments(new THREE.EdgesGeometry(new THREE.BoxGeometry(floorW, 0.13, floorD)), borderMat);
    borderLine.position.y = -0.06;
    floorGroup.add(borderLine);

    const gridHelper = new THREE.GridHelper(12, 24, 0x26263b, 0x161624);
    gridHelper.position.y = -0.13;
    scene.add(gridHelper);

    function rebuildFloorDimensions(w, d) {
        floorW = w;
        floorD = d;
        slabMesh.geometry.dispose();
        slabMesh.geometry = new THREE.BoxGeometry(floorW, 0.12, floorD);

        floorGroup.remove(borderLine);
        borderLine.geometry.dispose();
        borderLine = new THREE.LineSegments(new THREE.EdgesGeometry(new THREE.BoxGeometry(floorW, 0.13, floorD)), borderMat);
        borderLine.position.y = -0.06;
        floorGroup.add(borderLine);

        // Reposisi ulang semua pin yang sudah ada agar proporsional dengan ukuran lantai baru
        nodeMap.forEach(entry => {
            const pos = percentToWorld(entry.x, entry.y);
            entry.group.position.set(pos.x, 0, pos.z);
        });
        rebuildCorrelationArcs();
    }

    if (imageUrl) {
        new THREE.TextureLoader().load(imageUrl, (tex) => {
            tex.colorSpace = THREE.SRGBColorSpace;
            tex.anisotropy = renderer.capabilities.getMaxAnisotropy();

            const aspect = (tex.image?.width && tex.image?.height)
                ? (tex.image.width / tex.image.height)
                : (16 / 9);
            const newW = 8.4;
            const newD = Math.min(8.5, Math.max(3.6, newW / aspect));

            slabMat.color.setHex(0xffffff);
            slabMat.map = tex;
            slabMat.needsUpdate = true;
            rebuildFloorDimensions(newW, newD);
        });
    }

    // Konversi persentase (0..100) dari denah 2D menjadi koordinat 3D
    function percentToWorld(xPct, yPct) {
        const nx = (Number(xPct ?? 4) / 100) - 0.5;
        const nz = (Number(yPct ?? 6) / 100) - 0.5;
        return { x: nx * floorW, z: nz * floorD };
    }

    // 4. Label Sprite 3D di atas Beacon
    function makeBeaconLabel(name, subtext, hexCss) {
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
        ctx.arc(40, 44, 7, 0, Math.PI * 2);
        ctx.fill();

        ctx.font = '700 20px Inter, system-ui, sans-serif';
        ctx.fillStyle = '#f3f4f6';
        ctx.textAlign = 'left';
        ctx.fillText(String(name).slice(0, 18), 58, 40);

        ctx.font = '600 14px JetBrains Mono, monospace';
        ctx.fillStyle = '#9ca3af';
        ctx.fillText(subtext, 58, 62);

        const tex = new THREE.CanvasTexture(c);
        tex.needsUpdate = true;
        return tex;
    }

    // 5. Manajemen Beacon Node & Busur Insiden Terkorelasi
    const beaconsGroup = new THREE.Group();
    const arcsGroup = new THREE.Group();
    scene.add(beaconsGroup);
    scene.add(arcsGroup);

    const nodeMap = new Map(); // id -> { group, core, beam, pulseRing, label, x, y, data, correlated }
    const pickables = [];
    let latestCorrelatedIds = [];

    const PALETTE = {
        normal:   { hex: 0x22c55e, emissive: 0x15803d, css: '#22c55e', label: 'Normal' },
        problem:  { hex: 0xef4444, emissive: 0xb91c1c, css: '#ef4444', label: 'Masalah' },
        inactive: { hex: 0x71717a, emissive: 0x3f3f46, css: '#9ca3af', label: 'Nonaktif' }
    };

    function classifyNode(n, isCorr) {
        if (!n.active) return 'inactive';
        if (!n.online || n.servers_down > 0 || n.open > 0 || isCorr) return 'problem';
        return 'normal';
    }

    function formatNodeSub(n) {
        return n.servers_total
            ? `Server ${n.servers_up}/${n.servers_total} UP`
            : (n.online ? 'ONLINE' : 'OFFLINE');
    }

    function upsertNode(n, isCorr) {
        const key = classifyNode(n, isCorr);
        const pal = PALETTE[key];
        const xPct = n.x ?? 4;
        const yPct = n.y ?? 6;
        const pos = percentToWorld(xPct, yPct);

        let entry = nodeMap.get(n.id);
        if (!entry) {
            const group = new THREE.Group();

            // Alas dudukan di lantai
            const base = new THREE.Mesh(
                new THREE.CylinderGeometry(0.18, 0.22, 0.05, 24),
                new THREE.MeshStandardMaterial({ color: 0x27273a, roughness: 0.4 })
            );
            base.position.y = 0.025;
            group.add(base);

            // Pilar cahaya vertikal
            const beam = new THREE.Mesh(
                new THREE.CylinderGeometry(0.03, 0.09, 0.68, 16, 1, true),
                new THREE.MeshBasicMaterial({
                    color: pal.hex,
                    transparent: true,
                    opacity: 0.35,
                    side: THREE.DoubleSide
                })
            );
            beam.position.y = 0.38;
            group.add(beam);

            // Inti kristal penanda node
            const core = new THREE.Mesh(
                new THREE.OctahedronGeometry(0.21, 0),
                new THREE.MeshStandardMaterial({
                    color: pal.hex,
                    emissive: pal.emissive,
                    emissiveIntensity: 0.65,
                    roughness: 0.25
                })
            );
            core.position.y = 0.82;
            core.userData.nodeId = n.id;
            group.add(core);
            pickables.push(core);

            // Cincin gelombang di lantai
            const pulseRing = new THREE.Mesh(
                new THREE.RingGeometry(0.24, 0.30, 32),
                new THREE.MeshBasicMaterial({
                    color: pal.hex,
                    side: THREE.DoubleSide,
                    transparent: true,
                    opacity: 0.65
                })
            );
            pulseRing.rotation.x = -Math.PI / 2;
            pulseRing.position.y = 0.02;
            group.add(pulseRing);

            // Label nama node
            const label = new THREE.Sprite(new THREE.SpriteMaterial({
                map: makeBeaconLabel(n.name, formatNodeSub(n), pal.css),
                transparent: true,
                depthWrite: false
            }));
            label.position.set(0, 1.32, 0);
            label.scale.set(1.65, 0.4, 1);
            group.add(label);

            beaconsGroup.add(group);
            entry = { group, core, beam, pulseRing, label, x: xPct, y: yPct, data: n, correlated: isCorr };
            nodeMap.set(n.id, entry);
        }

        entry.data = n;
        entry.x = xPct;
        entry.y = yPct;
        entry.correlated = isCorr;
        entry.group.position.set(pos.x, 0, pos.z);

        entry.core.material.color.setHex(pal.hex);
        entry.core.material.emissive.setHex(pal.emissive);
        entry.beam.material.color.setHex(pal.hex);
        entry.pulseRing.material.color.setHex(pal.hex);

        if (entry.label.material.map) entry.label.material.map.dispose();
        entry.label.material.map = makeBeaconLabel(n.name, formatNodeSub(n), pal.css);
        entry.label.material.needsUpdate = true;

        if (hoveredId === n.id) showHud(entry);
    }

    function rebuildCorrelationArcs() {
        while (arcsGroup.children.length) {
            const child = arcsGroup.children[0];
            child.geometry?.dispose();
            child.material?.dispose();
            arcsGroup.remove(child);
        }

        const activeCorr = latestCorrelatedIds
            .map(id => nodeMap.get(id))
            .filter(e => e && e.data.active);

        if (activeCorr.length < 2) return;

        for (let i = 0; i < activeCorr.length - 1; i++) {
            const a = activeCorr[i].group.position;
            const b = activeCorr[i + 1].group.position;
            const p1 = new THREE.Vector3(a.x, 0.85, a.z);
            const p2 = new THREE.Vector3(b.x, 0.85, b.z);
            const mid = p1.clone().add(p2).multiplyScalar(0.5);
            mid.y += 0.9 + p1.distanceTo(p2) * 0.15;

            const curve = new THREE.QuadraticBezierCurve3(p1, mid, p2);
            const arcLine = new THREE.Line(
                new THREE.BufferGeometry().setFromPoints(curve.getPoints(32)),
                new THREE.LineBasicMaterial({ color: 0xef4444, transparent: true, opacity: 0.78 })
            );
            arcsGroup.add(arcLine);
        }
    }

    // Dengarkan update dari oversee-map.js
    window.addEventListener('oversee:map-updated', (e) => {
        const d = e.detail;
        if (!d || !Array.isArray(d.nodes)) return;
        latestCorrelatedIds = d.correlated_nodes || [];
        const corrSet = new Set(latestCorrelatedIds);

        d.nodes.forEach(n => upsertNode(n, corrSet.has(n.id)));
        rebuildCorrelationArcs();
    });

    window.addEventListener('oversee:map-pin-dragged', (e) => {
        const { id, x, y } = e.detail || {};
        const entry = nodeMap.get(id);
        if (!entry) return;
        entry.x = x;
        entry.y = y;
        const pos = percentToWorld(x, y);
        entry.group.position.set(pos.x, 0, pos.z);
        rebuildCorrelationArcs();
        if (hoveredId === id) showHud(entry);
    });

    // 6. Interaksi Hover & HUD
    const raycaster = new THREE.Raycaster();
    const pointer = new THREE.Vector2();
    let hoveredId = null;

    function showHud(entry) {
        if (!hud) return;
        const n = entry.data;
        const key = classifyNode(n, entry.correlated);
        const pal = PALETTE[key];

        if (hudName) hudName.textContent = n.name;
        if (hudStatus) {
            hudStatus.textContent = entry.correlated ? 'Korelasi Kritis' : pal.label;
            hudStatus.style.color = pal.css;
        }
        if (hudMeta) {
            const coord = `Posisi (${Math.round(entry.x)}%, ${Math.round(entry.y)}%)`;
            const srv = n.servers_total ? `Server ${n.servers_up}/${n.servers_total} UP` : (n.online ? 'Online' : 'Offline');
            hudMeta.textContent = `${coord} · ${srv} · ${n.open || 0} insiden`;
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
        const hits = raycaster.intersectObjects(pickables, false);

        if (hits.length > 0) {
            const id = hits[0].object.userData.nodeId;
            if (hoveredId !== id) {
                hoveredId = id;
                renderer.domElement.style.cursor = 'pointer';
                const entry = nodeMap.get(id);
                if (entry) showHud(entry);
            }
        } else if (hoveredId !== null) {
            hoveredId = null;
            renderer.domElement.style.cursor = 'grab';
            hideHud();
        }
    });

    renderer.domElement.addEventListener('pointerleave', () => {
        hoveredId = null;
        renderer.domElement.style.cursor = 'default';
        hideHud();
    });

    if (btnTop) {
        btnTop.addEventListener('click', () => {
            camera.position.copy(TOP_CAM_POS);
            controls.target.set(0, 0, 0);
            controls.update();
        });
    }

    if (btnReset) {
        btnReset.addEventListener('click', () => {
            camera.position.copy(DEFAULT_CAM_POS);
            controls.target.set(0, 0.2, 0);
            controls.update();
        });
    }

    // 7. Loop Animasi
    const clock = new THREE.Clock();

    function animate() {
        requestAnimationFrame(animate);
        if (!isVisible) return;

        const dt = Math.min(clock.getDelta(), 0.05);
        const elapsed = clock.getElapsedTime();

        nodeMap.forEach((entry, id) => {
            const isHovered = hoveredId === id;
            const targetScale = isHovered ? 1.35 : 1.0;
            entry.core.scale.lerp(new THREE.Vector3(targetScale, targetScale, targetScale), 0.16);
            entry.core.rotation.y += dt * 1.1;
            entry.core.position.y = 0.82 + Math.sin(elapsed * 2.4 + id) * 0.045;

            if (entry.correlated && entry.data.active) {
                // Gelombang kejut merah cepat untuk insiden terkorelasi
                const wave = (elapsed * 1.4) % 1;
                entry.pulseRing.scale.setScalar(0.8 + wave * 2.1);
                entry.pulseRing.material.opacity = (1 - wave) * 0.85;
            } else if (entry.data.active) {
                const wave = (elapsed * 0.65 + id * 0.4) % 1;
                entry.pulseRing.scale.setScalar(0.85 + wave * 1.15);
                entry.pulseRing.material.opacity = (1 - wave) * 0.5;
            } else {
                entry.pulseRing.scale.setScalar(0.9);
                entry.pulseRing.material.opacity = 0.2;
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
