import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';

const stage = document.getElementById('monitoring-3d-stage');

if (stage) {
    const hudMode = document.getElementById('mon3d-hud-mode');
    const hudDetail = document.getElementById('mon3d-hud-detail');
    const btnRotate = document.getElementById('mon3d-btn-rotate');
    const btnReset = document.getElementById('mon3d-btn-reset');

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let isVisible = true;
    let autoRotate = !reducedMotion;

    // 1. Setup Scene, Kamera & Renderer
    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(45, stage.clientWidth / stage.clientHeight, 0.1, 100);
    const DEFAULT_CAM_POS = new THREE.Vector3(0, 3.6, 6.4);
    camera.position.copy(DEFAULT_CAM_POS);

    const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
    renderer.setSize(stage.clientWidth, stage.clientHeight);
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    stage.appendChild(renderer.domElement);

    const controls = new OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.dampingFactor = 0.06;
    controls.maxPolarAngle = Math.PI / 2.1;
    controls.minDistance = 3.5;
    controls.maxDistance = 12;
    controls.target.set(0, 0.45, 0);

    // 2. Pencahayaan
    scene.add(new THREE.AmbientLight(0xffffff, 0.75));
    const coreLight = new THREE.PointLight(0x38bdf8, 18, 22);
    coreLight.position.set(0, 2.2, 0);
    scene.add(coreLight);

    // 3. Hamparan Gelombang Sinyal RF / Paket Data (PlaneGeometry Dinamis)
    const waveGeo = new THREE.PlaneGeometry(11, 11, 46, 46);
    waveGeo.rotateX(-Math.PI / 2);
    const wavePos = waveGeo.attributes.position;
    const baseCoords = [];
    for (let i = 0; i < wavePos.count; i++) {
        baseCoords.push({ x: wavePos.getX(i), z: wavePos.getZ(i) });
    }

    const waveMat = new THREE.MeshBasicMaterial({
        color: 0x2697ff,
        wireframe: true,
        transparent: true,
        opacity: 0.24
    });
    const waveMesh = new THREE.Mesh(waveGeo, waveMat);
    scene.add(waveMesh);

    // Titik partikel di atas simpul gelombang
    const wavePointsMat = new THREE.PointsMaterial({
        color: 0x67bdff,
        size: 0.045,
        transparent: true,
        opacity: 0.65
    });
    const wavePoints = new THREE.Points(waveGeo, wavePointsMat);
    scene.add(wavePoints);

    // 4. Inti Sensor Node Terpilih (Core + 2 Cincin Giroskop)
    const coreGroup = new THREE.Group();
    coreGroup.position.set(0, 1.05, 0);
    scene.add(coreGroup);

    const coreMat = new THREE.MeshStandardMaterial({
        color: 0x38bdf8,
        emissive: 0x0284c7,
        emissiveIntensity: 0.65,
        roughness: 0.25,
        metalness: 0.35
    });
    const coreMesh = new THREE.Mesh(new THREE.IcosahedronGeometry(0.55, 1), coreMat);
    coreGroup.add(coreMesh);

    const gyro1 = new THREE.Mesh(
        new THREE.TorusGeometry(0.88, 0.015, 12, 64),
        new THREE.MeshBasicMaterial({ color: 0x38bdf8, transparent: true, opacity: 0.65 })
    );
    gyro1.rotation.x = Math.PI / 3;
    coreGroup.add(gyro1);

    const gyro2 = new THREE.Mesh(
        new THREE.TorusGeometry(1.12, 0.012, 12, 64),
        new THREE.MeshBasicMaterial({ color: 0x8b5cf6, transparent: true, opacity: 0.5 })
    );
    gyro2.rotation.y = Math.PI / 4;
    coreGroup.add(gyro2);

    // 5. Satelit Server Target di Sekitar Node
    const serverOrbitGroup = new THREE.Group();
    serverOrbitGroup.position.set(0, 1.05, 0);
    scene.add(serverOrbitGroup);

    const serverMeshes = new Map();
    const SRV_COLORS = {
        UP: 0x22c55e,
        DOWN: 0xf43f5e,
        STALE: 0xeab308,
        UNKNOWN: 0x6b7280,
        DISABLED: 0x4b5563
    };

    function buildServerSatellites(servers) {
        while (serverOrbitGroup.children.length) {
            serverOrbitGroup.remove(serverOrbitGroup.children[0]);
        }
        serverMeshes.clear();
        if (!Array.isArray(servers) || !servers.length) return;

        const r = 2.25;
        servers.forEach((s, idx) => {
            const angle = (idx / servers.length) * Math.PI * 2;
            const sat = new THREE.Mesh(
                new THREE.OctahedronGeometry(0.18, 0),
                new THREE.MeshStandardMaterial({
                    color: SRV_COLORS[s.state] || 0x6b7280,
                    emissive: SRV_COLORS[s.state] || 0x374151,
                    emissiveIntensity: 0.5,
                    roughness: 0.3
                })
            );
            sat.position.set(Math.cos(angle) * r, 0, Math.sin(angle) * r);
            serverOrbitGroup.add(sat);
            serverMeshes.set(s.id, sat);
        });
    }

    try {
        const initServers = JSON.parse(stage.dataset.initialServers || '[]');
        buildServerSatellites(initServers);
    } catch (e) {}

    // 6. State Telemetri Live (Bereaksi terhadap polling 1 detik)
    const telemetry = {
        online: false,
        pps: 0,
        rtt: 0,
        loss: 0,
        anomaly: 0,
        rogue: false
    };

    const targetColor = new THREE.Color(0x6b7280);
    const targetEmissive = new THREE.Color(0x374151);

    function applyTelemetryState(online, latest) {
        telemetry.online = online;
        if (!online || !latest) {
            telemetry.pps = 0;
            telemetry.anomaly = 0;
            telemetry.rogue = false;
            targetColor.setHex(0xf43f5e);
            targetEmissive.setHex(0x9f1239);
            if (hudMode) {
                hudMode.textContent = 'NODE OFFLINE';
                hudMode.className = 'text-xs font-bold text-rose-400';
            }
            if (hudDetail) hudDetail.textContent = 'Menunggu sinyal telemetri dari perangkat…';
            return;
        }

        telemetry.pps = Number(latest.pps) || 0;
        telemetry.rtt = Number(latest.gateway_rtt) || 0;
        telemetry.loss = Number(latest.packet_loss) || 0;
        telemetry.anomaly = Number(latest.anomaly_score) || 0;
        telemetry.rogue = (Number(latest.rogue_ap_count) || 0) > 0;

        if (telemetry.rogue || telemetry.anomaly >= 8) {
            targetColor.setHex(0xf43f5e);    // Kritis / Rogue AP
            targetEmissive.setHex(0xbe123c);
            if (hudMode) {
                hudMode.textContent = telemetry.rogue ? 'PERINGATAN ROGUE AP' : 'ANOMALI KRITIS';
                hudMode.className = 'text-xs font-bold text-rose-400';
            }
        } else if (telemetry.anomaly >= 4 || telemetry.loss >= 25) {
            targetColor.setHex(0xeab308);    // Peringatan / Degradasi
            targetEmissive.setHex(0xa16207);
            if (hudMode) {
                hudMode.textContent = 'ANOMALI TERDETEKSI';
                hudMode.className = 'text-xs font-bold text-amber-400';
            }
        } else {
            targetColor.setHex(0x2697ff);    // Stabil (Biru elektrik)
            targetEmissive.setHex(0x1d4ed8);
            if (hudMode) {
                hudMode.textContent = 'TELEMETRI STABIL';
                hudMode.className = 'text-xs font-bold text-sky-400';
            }
        }

        if (hudDetail) {
            hudDetail.textContent = `${telemetry.pps} pkt/s · RTT ${telemetry.rtt.toFixed(1)} ms · Z-Score ${telemetry.anomaly.toFixed(1)}`;
        }
    }

    window.addEventListener('oversee:telemetry-updated', (e) => {
        applyTelemetryState(e.detail?.online, e.detail?.latest);
    });

    window.addEventListener('oversee:servers-updated', (e) => {
        const list = e.detail;
        if (!Array.isArray(list)) return;
        if (list.length !== serverMeshes.size) {
            buildServerSatellites(list);
            return;
        }
        list.forEach(s => {
            const sat = serverMeshes.get(s.id);
            if (!sat) return;
            const hex = SRV_COLORS[s.state] || 0x6b7280;
            sat.material.color.setHex(hex);
            sat.material.emissive.setHex(hex);
        });
    });

    // Kontrol tombol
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

    // 7. Loop Animasi
    const clock = new THREE.Clock();

    function animate() {
        requestAnimationFrame(animate);
        if (!isVisible) return;

        const dt = Math.min(clock.getDelta(), 0.05);
        const elapsed = clock.getElapsedTime();

        // Transisi halus warna inti & gelombang
        coreMat.color.lerp(targetColor, 0.08);
        coreMat.emissive.lerp(targetEmissive, 0.08);
        waveMat.color.lerp(targetColor, 0.08);
        wavePointsMat.color.lerp(targetColor, 0.08);
        gyro1.material.color.lerp(targetColor, 0.08);
        coreLight.color.lerp(targetColor, 0.08);

        // Amplitudo & kecepatan gelombang mengikuti laju paket (PPS) & anomali
        const trafficFactor = Math.min(1.6, telemetry.pps / 40);
        const amp = telemetry.online ? (0.14 + trafficFactor * 0.28 + Math.min(0.35, telemetry.anomaly * 0.03)) : 0.04;
        const speed = telemetry.online ? (2.2 + trafficFactor * 3.0) : 0.6;

        for (let i = 0; i < baseCoords.length; i++) {
            const { x, z } = baseCoords[i];
            const dist = Math.hypot(x, z);
            const ripple = Math.sin(dist * 2.1 - elapsed * speed) * Math.exp(-dist * 0.16);
            const cross = Math.cos(x * 1.1 + elapsed * 1.3) * Math.sin(z * 1.1 - elapsed * 1.1) * 0.25;
            wavePos.setY(i, (ripple + cross) * amp);
        }
        wavePos.needsUpdate = true;

        // Rotasi inti & cincin giroskop
        const spinBoost = 1 + trafficFactor * 1.4;
        coreMesh.rotation.y += dt * 0.7 * spinBoost;
        coreMesh.rotation.x += dt * 0.35 * spinBoost;
        gyro1.rotation.z += dt * 0.9 * spinBoost;
        gyro2.rotation.x -= dt * 0.65 * spinBoost;

        if (autoRotate) {
            serverOrbitGroup.rotation.y += dt * 0.35;
        }
        serverMeshes.forEach(sat => {
            sat.rotation.y += dt * 1.2;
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
