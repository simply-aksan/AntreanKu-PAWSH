import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { buildTabbyCatModel } from './three/build-tabby-cat.js';

let activeCleanup = null;
let pendingMountFrame = null;

/**
 * Mount the interactive Three.js PAWSH! Orange Tabby Cat mascot inside the container.
 */
function mountPawshCatViewer(container) {
    if (!container || container.dataset.threeMounted === 'true') {
        return;
    }

    container.dataset.threeMounted = 'true';

    const scene = new THREE.Scene();
    scene.background = null; // Transparent so warm cream card surface shows through cleanly

    const width = container.clientWidth || 380;
    const height = container.clientHeight || 320;

    const camera = new THREE.PerspectiveCamera(34, width / height, 0.1, 50);
    // Well-framed hero 3/4 view with generous clearance below angle pills and above bottom badges
    camera.position.set(2.45, 0.72, 4.15);

    const renderer = new THREE.WebGLRenderer({
        antialias: true,
        alpha: true,
        powerPreference: 'high-performance',
    });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.setSize(width, height, false);
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.08;
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;

    renderer.domElement.style.width = '100%';
    renderer.domElement.style.height = '100%';
    renderer.domElement.style.display = 'block';
    renderer.domElement.style.cursor = 'grab';
    renderer.domElement.setAttribute('aria-label', 'Model 3D interaktif kucing oren PAWSH! yang dapat diputar dan dizoom');

    container.replaceChildren(renderer.domElement);

    // Warm Botanical Studio Lighting Rig
    const hemiLight = new THREE.HemisphereLight(0xfffaf0, 0xe8dcc4, 1.35);
    hemiLight.position.set(0, 5, 0);
    scene.add(hemiLight);

    const keyLight = new THREE.DirectionalLight(0xfffcf5, 1.55);
    keyLight.position.set(3.2, 5.4, 4.2);
    keyLight.castShadow = true;
    keyLight.shadow.mapSize.width = 1024;
    keyLight.shadow.mapSize.height = 1024;
    keyLight.shadow.camera.near = 1;
    keyLight.shadow.camera.far = 14;
    keyLight.shadow.camera.left = -2;
    keyLight.shadow.camera.right = 2;
    keyLight.shadow.camera.top = 2.2;
    keyLight.shadow.camera.bottom = -2;
    keyLight.shadow.bias = -0.0008;
    scene.add(keyLight);

    const fillLight = new THREE.DirectionalLight(0xd8f3dc, 0.55);
    fillLight.position.set(-3.5, 2.0, 2.2);
    scene.add(fillLight);

    const rimLight = new THREE.DirectionalLight(0xffebc2, 0.78);
    rimLight.position.set(-1.5, 3.2, -4.0);
    scene.add(rimLight);

    // Build Procedural Tabby Cat
    const cat = buildTabbyCatModel();
    scene.add(cat.group);

    // Smooth OrbitControls (Drag to rotate, scroll/pinch to zoom, gentle auto-rotate)
    const controls = new OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.dampingFactor = 0.065;
    controls.enablePan = false;
    controls.minDistance = 2.6;
    controls.maxDistance = 6.4;
    controls.minPolarAngle = Math.PI * 0.16;
    controls.maxPolarAngle = Math.PI * 0.54;
    controls.target.set(0, 0.14, 0.02);
    controls.autoRotate = true;
    controls.autoRotateSpeed = 1.35;
    controls.update();

    let resumeAutoRotateTimer = null;
    const onControlStart = () => {
        renderer.domElement.style.cursor = 'grabbing';
        controls.autoRotate = false;
        if (resumeAutoRotateTimer) {
            clearTimeout(resumeAutoRotateTimer);
        }
    };
    const onControlEnd = () => {
        renderer.domElement.style.cursor = 'grab';
        resumeAutoRotateTimer = setTimeout(() => {
            controls.autoRotate = true;
        }, 4500);
    };
    controls.addEventListener('start', onControlStart);
    controls.addEventListener('end', onControlEnd);

    // Cute interactive click-hop & purr bounce (only on tap/click, not drag)
    let pointerDownPos = { x: 0, y: 0 };
    let hopProgress = 1.0;
    const onPointerDown = (e) => {
        pointerDownPos = { x: e.clientX, y: e.clientY };
    };
    const onPointerUp = (e) => {
        const dx = e.clientX - pointerDownPos.x;
        const dy = e.clientY - pointerDownPos.y;
        if (Math.hypot(dx, dy) < 6) {
            hopProgress = 0.0;
        }
    };
    renderer.domElement.addEventListener('pointerdown', onPointerDown);
    renderer.domElement.addEventListener('pointerup', onPointerUp);

    // Responsive ResizeObserver
    const resizeObserver = new ResizeObserver((entries) => {
        for (const entry of entries) {
            const w = Math.max(1, Math.floor(entry.contentRect.width));
            const h = Math.max(1, Math.floor(entry.contentRect.height));
            camera.aspect = w / h;
            camera.updateProjectionMatrix();
            renderer.setSize(w, h, false);
        }
    });
    resizeObserver.observe(container);

    // Pause GPU loop cleanly when scrolled out of viewport
    let isVisible = true;
    const intersectionObserver = new IntersectionObserver(
        (entries) => {
            isVisible = entries[0]?.isIntersecting ?? true;
        },
        { threshold: 0.05 }
    );
    intersectionObserver.observe(container);

    // Camera preset helper (used by interactive angle pills and verification)
    const setCameraPreset = (preset) => {
        controls.autoRotate = false;
        if (resumeAutoRotateTimer) {
            clearTimeout(resumeAutoRotateTimer);
        }

        const presets = {
            front: [0.0, 0.34, 4.75],
            side: [4.75, 0.32, -0.05],
            back: [0.0, 0.38, -4.75],
            threeQuarter: [2.45, 0.72, 4.15],
        };
        const coords = presets[preset] || presets.threeQuarter;
        camera.position.set(coords[0], coords[1], coords[2]);
        controls.target.set(0, 0.14, 0.02);
        controls.update();
        renderer.render(scene, camera);

        // Resume gentle auto-rotate after user finishes inspecting the selected preset
        resumeAutoRotateTimer = setTimeout(() => {
            controls.autoRotate = true;
        }, 6500);
    };

    window.__pawshCatViewer = { setCameraPreset };

    // Wire up interactive angle switcher buttons if present in the 3D card
    const presetButtons = document.querySelectorAll('[data-cat-view]');
    const onPresetClick = (event) => {
        const btn = event.currentTarget;
        const view = btn.getAttribute('data-cat-view');
        if (view) {
            setCameraPreset(view);
            presetButtons.forEach((b) => {
                const isActive = b === btn;
                b.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                b.style.backgroundColor = isActive ? '#FFBA08' : '#FFFFFF';
            });
        }
    };
    presetButtons.forEach((btn) => btn.addEventListener('click', onPresetClick));

    // Animation loop: gentle breathing, S-tail sway, eye blink, ear twitch, bell swing, click hop
    const clock = new THREE.Clock();
    let nextBlinkTime = 2.6;
    let blinkElapsed = -1;
    let nextTwitchTime = 4.2;
    let twitchElapsed = -1;
    let twitchSide = 1;

    renderer.setAnimationLoop(() => {
        if (!isVisible || document.hidden) {
            clock.getDelta();
            return;
        }

        const dt = Math.min(clock.getDelta(), 0.05);
        const t = clock.elapsedTime;
        const { bodyRig, headPivot, leftEar, rightEar, eyelids, tailPivot, bellPivot } = cat.parts;

        // 1. Soft breathing & interactive happy click-hop
        let hopY = 0;
        let hopSquash = 1;
        if (hopProgress < 1.0) {
            hopProgress = Math.min(1.0, hopProgress + dt * 2.4);
            hopY = Math.sin(hopProgress * Math.PI) * 0.22;
            hopSquash = 1.0 + Math.sin(hopProgress * Math.PI * 2) * 0.04;
        }
        const breath = Math.sin(t * 2.1) * 0.012;
        bodyRig.position.y = hopY + breath;
        bodyRig.scale.set(1 / Math.sqrt(hopSquash), hopSquash, 1 / Math.sqrt(hopSquash));

        // 2. Cute subtle head tilt & curiosity sway
        headPivot.rotation.z = Math.sin(t * 0.95) * 0.045;
        headPivot.rotation.y = Math.sin(t * 0.6) * 0.06;
        headPivot.rotation.x = Math.sin(t * 1.4) * 0.025 - hopY * 0.25;

        // 3. Playful S-curve tail gentle sway
        tailPivot.rotation.y = Math.sin(t * 2.2) * 0.16;
        tailPivot.rotation.z = Math.sin(t * 2.2 - 0.5) * 0.09;
        tailPivot.rotation.x = Math.sin(t * 1.1) * 0.04;

        // 4. Subtle silver bell pendulum swing
        bellPivot.rotation.z = Math.sin(t * 2.1 + 0.6) * 0.07 + (hopY > 0 ? Math.sin(t * 20) * 0.18 : 0);

        // 5. Natural crisp eye blink every 3.4 - 5.4s (eyes stay 100% wide open between blinks!)
        if (blinkElapsed < 0 && t >= nextBlinkTime) {
            blinkElapsed = 0;
            nextBlinkTime = t + 3.4 + ((Math.sin(t * 12.9898) * 43758.5453) % 1 + 1) * 1.1;
        }
        if (blinkElapsed >= 0) {
            blinkElapsed += dt;
            const blinkDuration = 0.16;
            if (blinkElapsed >= blinkDuration) {
                blinkElapsed = -1;
                eyelids.forEach((lid) => {
                    lid.visible = false;
                    lid.scale.y = 0.01;
                });
            } else {
                const phase = Math.sin((blinkElapsed / blinkDuration) * Math.PI);
                eyelids.forEach((lid) => {
                    lid.visible = true;
                    lid.scale.y = Math.max(0.05, phase * 1.08);
                });
            }
        }

        // 6. Occasional cute single-ear twitch
        if (twitchElapsed < 0 && t >= nextTwitchTime) {
            twitchElapsed = 0;
            twitchSide = Math.sin(t * 7.3) >= 0 ? 1 : -1;
            nextTwitchTime = t + 4.5 + Math.abs(Math.sin(t * 3.7)) * 3.0;
        }
        const baseEarZLeft = -0.28;
        const baseEarZRight = 0.28;
        if (twitchElapsed >= 0) {
            twitchElapsed += dt;
            const twitchDur = 0.26;
            if (twitchElapsed >= twitchDur) {
                twitchElapsed = -1;
                leftEar.rotation.z = baseEarZLeft;
                rightEar.rotation.z = baseEarZRight;
            } else {
                const flick = Math.sin((twitchElapsed / twitchDur) * Math.PI * 2) * 0.13;
                if (twitchSide > 0) {
                    leftEar.rotation.z = baseEarZLeft - flick;
                } else {
                    rightEar.rotation.z = baseEarZRight + flick;
                }
            }
        }

        controls.update();
        renderer.render(scene, camera);
    });

    activeCleanup = () => {
        if (resumeAutoRotateTimer) {
            clearTimeout(resumeAutoRotateTimer);
        }
        renderer.setAnimationLoop(null);
        controls.removeEventListener('start', onControlStart);
        controls.removeEventListener('end', onControlEnd);
        controls.dispose();
        renderer.domElement.removeEventListener('pointerdown', onPointerDown);
        renderer.domElement.removeEventListener('pointerup', onPointerUp);
        presetButtons.forEach((btn) => btn.removeEventListener('click', onPresetClick));
        resizeObserver.disconnect();
        intersectionObserver.disconnect();
        cat.dispose();
        renderer.dispose();
        delete container.dataset.threeMounted;
        if (window.__pawshCatViewer) {
            delete window.__pawshCatViewer;
        }
    };
}

export function cleanupCatViewer() {
    if (pendingMountFrame !== null) {
        cancelAnimationFrame(pendingMountFrame);
        pendingMountFrame = null;
    }

    if (activeCleanup) {
        activeCleanup();
        activeCleanup = null;
    }
}

export function initCatViewerIfPresent() {
    const container = document.getElementById('pawsh-cat-3d');
    if (activeCleanup && (!container || container.dataset.threeMounted !== 'true')) {
        cleanupCatViewer();
    }

    if (!container || container.dataset.threeMounted === 'true') {
        return;
    }

    if (pendingMountFrame !== null) {
        cancelAnimationFrame(pendingMountFrame);
    }

    // Defer WebGL initialization by 1 animation frame so SPA DOM paint completes in <16ms
    pendingMountFrame = requestAnimationFrame(() => {
        pendingMountFrame = null;
        const freshContainer = document.getElementById('pawsh-cat-3d');
        if (freshContainer && freshContainer.dataset.threeMounted !== 'true') {
            mountPawshCatViewer(freshContainer);
        }
    });
}
