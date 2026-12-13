import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';

const wrapper = document.getElementById('node-3d-wrapper');
if (wrapper) {
    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(50, wrapper.clientWidth / wrapper.clientHeight, 0.1, 100);
    camera.position.set(0, 3.2, 5.5);

    const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
    renderer.setSize(wrapper.clientWidth, wrapper.clientHeight);
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    wrapper.appendChild(renderer.domElement);

    const controls = new OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.enablePan = false;

    const grid = new THREE.GridHelper(8, 16, 0xe8742c, 0x3d2618);
    scene.add(grid);

    scene.add(new THREE.AmbientLight(0xffffff, 0.7));
    const pointLight = new THREE.PointLight(0xe8742c, 15, 20);
    pointLight.position.set(0, 3, 0);
    scene.add(pointLight);

    const coreMat = new THREE.MeshStandardMaterial({
        color: 0xe8742c,
        emissive: 0xc4561b,
        emissiveIntensity: 0.4,
        roughness: 0.25
    });
    const core = new THREE.Mesh(new THREE.OctahedronGeometry(0.85, 0), coreMat);
    core.position.y = 1.2;
    scene.add(core);

    const ring = new THREE.Mesh(
        new THREE.RingGeometry(1.4, 1.46, 48),
        new THREE.MeshBasicMaterial({ color: 0x38bdf8, side: THREE.DoubleSide, transparent: true, opacity: 0.6 })
    );
    ring.rotation.x = -Math.PI / 2;
    ring.position.y = 0.05;
    scene.add(ring);

    const espDot = document.getElementById('esp-dot');
    function syncNodeColor() {
        if (!espDot) return;
        if (espDot.classList.contains('bg-emerald-500')) {
            coreMat.color.setHex(0x22c55e);
            coreMat.emissive.setHex(0x16a34a);
        } else if (espDot.classList.contains('bg-red-500')) {
            coreMat.color.setHex(0xf43f5e);
            coreMat.emissive.setHex(0xe11d48);
        }
    }

    let pulse = 0;
    function animate() {
        requestAnimationFrame(animate);
        syncNodeColor();
        core.rotation.y += 0.015;
        pulse = (pulse + 0.015) % 1;
        ring.scale.setScalar(0.6 + pulse * 1.6);
        ring.material.opacity = (1 - pulse) * 0.65;
        controls.update();
        renderer.render(scene, camera);
    }
    animate();

    new ResizeObserver(() => {
        if (!wrapper.clientWidth || !wrapper.clientHeight) return;
        camera.aspect = wrapper.clientWidth / wrapper.clientHeight;
        camera.updateProjectionMatrix();
        renderer.setSize(wrapper.clientWidth, wrapper.clientHeight);
    }).observe(wrapper);
}
