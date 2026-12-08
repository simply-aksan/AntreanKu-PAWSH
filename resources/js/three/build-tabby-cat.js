import * as THREE from 'three';
import {
    CAT_PALETTE,
    createBodyTexture,
    createContactShadowTexture,
    createHeadTexture,
    createLegTexture,
    createPlanarEyeTexture,
    createTailTexture,
} from './cat-textures.js';

/**
 * Build a smoothly sculpted rounded-triangular cat ear geometry with concave front cup.
 */
function createSculptedEarGeometry() {
    const shape = new THREE.Shape();
    shape.moveTo(-0.155, -0.02);
    shape.quadraticCurveTo(-0.165, 0.16, -0.025, 0.31);
    shape.quadraticCurveTo(0.0, 0.34, 0.025, 0.31);
    shape.quadraticCurveTo(0.165, 0.16, 0.155, -0.02);
    shape.quadraticCurveTo(0.0, -0.06, -0.155, -0.02);

    const geom = new THREE.ExtrudeGeometry(shape, {
        depth: 0.042,
        bevelEnabled: true,
        bevelSegments: 5,
        steps: 2,
        bevelSize: 0.032,
        bevelThickness: 0.032,
        curveSegments: 24,
    });

    geom.center();

    const pos = geom.attributes.position;
    for (let i = 0; i < pos.count; i++) {
        const x = pos.getX(i);
        const y = pos.getY(i);
        const z = pos.getZ(i);
        const taper = Math.max(0.45, 1.0 - (y + 0.15) * 1.15);
        pos.setZ(i, z * taper);
        if (z > 0.005) {
            const cup = Math.max(0, 1 - (x * x) / 0.018) * Math.max(0, 1 - ((y + 0.02) * (y + 0.02)) / 0.025);
            pos.setZ(i, pos.getZ(i) - cup * 0.024);
        }
    }
    geom.computeVertexNormals();
    return geom;
}

/**
 * Create a distortion-free gently domed circular eye surface with planar front UVs.
 */
function createDomedEyeGeometry(radius) {
    const geo = new THREE.CircleGeometry(radius, 36);
    const pos = geo.attributes.position;
    for (let i = 0; i < pos.count; i++) {
        const x = pos.getX(i);
        const y = pos.getY(i);
        const rNorm = Math.min(1, Math.hypot(x, y) / radius);
        // Gentle spherical bulge forward along +Z so eye wraps naturally onto head curve
        const bulge = Math.cos(rNorm * Math.PI * 0.5) * radius * 0.36;
        pos.setZ(i, bulge);
    }
    geo.computeVertexNormals();
    return geo;
}

/**
 * Build a cute rounded inverted-triangle kitten nose geometry.
 */
function createCatNoseGeometry() {
    const shape = new THREE.Shape();
    shape.moveTo(0, -0.026);
    shape.quadraticCurveTo(-0.044, 0.008, -0.036, 0.024);
    shape.quadraticCurveTo(0, 0.036, 0.036, 0.024);
    shape.quadraticCurveTo(0.044, 0.008, 0, -0.026);

    const geom = new THREE.ExtrudeGeometry(shape, {
        depth: 0.018,
        bevelEnabled: true,
        bevelSegments: 4,
        steps: 1,
        bevelSize: 0.014,
        bevelThickness: 0.016,
        curveSegments: 18,
    });
    geom.center();
    return geom;
}

/**
 * Build a tapered organic TubeGeometry along a 3D CatmullRomCurve3 using custom radiusFn(u).
 */
function createTaperedTube(curve, tubularSegments, radialSegments, radiusFn) {
    const frames = curve.computeFrenetFrames(tubularSegments, false);
    const positions = [];
    const normals = [];
    const uvs = [];
    const indices = [];

    const p = new THREE.Vector3();
    const n = new THREE.Vector3();
    const v = new THREE.Vector3();

    for (let i = 0; i <= tubularSegments; i++) {
        const u = i / tubularSegments;
        curve.getPointAt(u, p);
        const N = frames.normals[i];
        const B = frames.binormals[i];
        const r = radiusFn(u);

        for (let j = 0; j <= radialSegments; j++) {
            const theta = (j / radialSegments) * Math.PI * 2;
            const sin = Math.sin(theta);
            const cos = -Math.cos(theta);

            n.set(
                cos * N.x + sin * B.x,
                cos * N.y + sin * B.y,
                cos * N.z + sin * B.z
            ).normalize();

            v.copy(p).addScaledVector(n, r);
            positions.push(v.x, v.y, v.z);
            normals.push(n.x, n.y, n.z);
            uvs.push(u, j / radialSegments);
        }
    }

    const row = radialSegments + 1;
    for (let i = 0; i < tubularSegments; i++) {
        for (let j = 0; j < radialSegments; j++) {
            const a = i * row + j;
            const b = (i + 1) * row + j;
            const c = (i + 1) * row + (j + 1);
            const d = i * row + (j + 1);
            indices.push(a, b, d);
            indices.push(b, c, d);
        }
    }

    const geom = new THREE.BufferGeometry();
    geom.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
    geom.setAttribute('normal', new THREE.Float32BufferAttribute(normals, 3));
    geom.setAttribute('uv', new THREE.Float32BufferAttribute(uvs, 2));
    geom.setIndex(indices);
    return geom;
}

/**
 * Create a cute sculpted paw with 3 rounded toes and pink paw pads underneath.
 */
function createPawGroup(creamMat, pawPadMat, darkLineMat) {
    const paw = new THREE.Group();

    const base = new THREE.Mesh(new THREE.SphereGeometry(0.112, 24, 18), creamMat);
    base.scale.set(1.0, 0.66, 1.24);
    base.position.set(0, 0.070, 0.022);
    base.castShadow = true;
    base.receiveShadow = true;
    paw.add(base);

    const toeOffsets = [
        { x: -0.056, z: 0.110, s: 0.88 },
        { x: 0.0, z: 0.128, s: 0.96 },
        { x: 0.056, z: 0.110, s: 0.88 },
    ];

    toeOffsets.forEach(({ x, z, s }) => {
        const toe = new THREE.Mesh(new THREE.SphereGeometry(0.043 * s, 16, 12), creamMat);
        toe.scale.set(0.95, 0.84, 1.14);
        toe.position.set(x, 0.046, z);
        toe.castShadow = true;
        paw.add(toe);

        const bean = new THREE.Mesh(new THREE.SphereGeometry(0.022 * s, 12, 10), pawPadMat);
        bean.scale.set(1.0, 0.4, 1.15);
        bean.position.set(x, 0.009, z - 0.008);
        paw.add(bean);
    });

    [-0.028, 0.028].forEach((x) => {
        const crease = new THREE.Mesh(new THREE.CapsuleGeometry(0.004, 0.042, 4, 8), darkLineMat);
        crease.rotation.x = Math.PI * 0.42;
        crease.position.set(x, 0.054, 0.130);
        paw.add(crease);
    });

    const mainPad = new THREE.Mesh(new THREE.SphereGeometry(0.046, 16, 12), pawPadMat);
    mainPad.scale.set(1.15, 0.32, 1.0);
    mainPad.position.set(0, 0.008, 0.018);
    paw.add(mainPad);

    return paw;
}

/**
 * Construct the procedural Cute Orange Tabby Cat 3D model aligned to all 4 reference views
 * (+Y up, +Z forward toward viewer, +X cat's left).
 */
export function buildTabbyCatModel() {
    const root = new THREE.Group();
    root.name = 'PawshTabbyCat';

    const textures = {
        head: createHeadTexture(),
        body: createBodyTexture(),
        tail: createTailTexture(),
        leg: createLegTexture(),
        eye: createPlanarEyeTexture(),
        shadow: createContactShadowTexture(),
    };

    const headMat = new THREE.MeshStandardMaterial({ map: textures.head, roughness: 0.82, metalness: 0.02 });
    const bodyMat = new THREE.MeshStandardMaterial({ map: textures.body, roughness: 0.84, metalness: 0.02 });
    const legMat = new THREE.MeshStandardMaterial({ map: textures.leg, roughness: 0.84, metalness: 0.02 });
    const tailMat = new THREE.MeshStandardMaterial({ map: textures.tail, roughness: 0.82, metalness: 0.02 });
    const gingerSolidMat = new THREE.MeshStandardMaterial({ color: CAT_PALETTE.furBase, roughness: 0.82, metalness: 0.02 });
    const creamMat = new THREE.MeshStandardMaterial({ color: CAT_PALETTE.cream, roughness: 0.85, metalness: 0.01 });
    const innerEarMat = new THREE.MeshStandardMaterial({ color: CAT_PALETTE.innerEar, roughness: 0.78, metalness: 0.02 });
    const noseMat = new THREE.MeshStandardMaterial({ color: CAT_PALETTE.nosePink, roughness: 0.38, metalness: 0.04 });
    const darkLineMat = new THREE.MeshStandardMaterial({ color: CAT_PALETTE.outlineDark, roughness: 0.62, metalness: 0.04 });
    const whiskerMat = new THREE.MeshStandardMaterial({ color: CAT_PALETTE.whiskerBrown, roughness: 0.65, metalness: 0.02 });
    const eyeMat = new THREE.MeshStandardMaterial({ map: textures.eye, roughness: 0.08, metalness: 0.06 });
    const collarMat = new THREE.MeshStandardMaterial({ color: CAT_PALETTE.collarBrown, roughness: 0.72, metalness: 0.08 });
    const bellMat = new THREE.MeshStandardMaterial({ color: CAT_PALETTE.bellSilver, roughness: 0.24, metalness: 0.78 });
    const pawPadMat = new THREE.MeshStandardMaterial({ color: CAT_PALETTE.pawPadPink, roughness: 0.55, metalness: 0.02 });

    const bodyRig = new THREE.Group();
    bodyRig.name = 'CatBodyRig';
    root.add(bodyRig);

    /* ==================== 1. SLEEK SCULPTED TORSO & NECK ==================== */
    const torsoGroup = new THREE.Group();
    bodyRig.add(torsoGroup);

    // Rotate geometry BEFORE sculpting so u=0.5 faces +Z while elongation stays cleanly on Z!
    const torsoGeo = new THREE.SphereGeometry(0.42, 48, 36);
    torsoGeo.rotateY(-Math.PI * 0.5);
    const tPos = torsoGeo.attributes.position;
    for (let i = 0; i < tPos.count; i++) {
        let x = tPos.getX(i);
        let y = tPos.getY(i);
        let z = tPos.getZ(i);

        // Compact width narrower than head (~0.68 wide), plump upright depth, authentic length along Z (~1.16 long)
        x *= 0.79;
        y *= 0.75;
        z *= 1.38;

        // Soft graceful underbelly curve & slightly rounded haunches in back (-Z)
        if (y < 0) {
            y *= 0.90 + 0.12 * Math.cos(z * 2.0);
        }
        if (z < -0.15) {
            x *= 1.0 + Math.min(0.06, Math.abs(z) * 0.08);
        }

        tPos.setXYZ(i, x, y, z);
    }
    torsoGeo.computeVertexNormals();

    const torsoMesh = new THREE.Mesh(torsoGeo, bodyMat);
    torsoMesh.position.set(0, 0.67, -0.04);
    torsoMesh.castShadow = true;
    torsoMesh.receiveShadow = true;
    torsoGroup.add(torsoMesh);

    // Soft creamy chest bib blending seamlessly into front chest
    const chestRuff = new THREE.Mesh(new THREE.SphereGeometry(0.22, 26, 20), creamMat);
    chestRuff.scale.set(0.98, 1.05, 0.85);
    chestRuff.position.set(0, 0.66, 0.38);
    chestRuff.castShadow = true;
    torsoGroup.add(chestRuff);

    // Seamless full neck connecting shoulders up into skull with zero collar gap
    const neckMesh = new THREE.Mesh(new THREE.CylinderGeometry(0.245, 0.285, 0.36, 28), gingerSolidMat);
    neckMesh.position.set(0, 0.90, 0.36);
    neckMesh.rotation.x = 0.22;
    neckMesh.castShadow = true;
    torsoGroup.add(neckMesh);

    /* ==================== 2. SNUG LEATHER COLLAR & METALLIC BELL ==================== */
    const collarGroup = new THREE.Group();
    collarGroup.position.set(0, 0.88, 0.37);
    collarGroup.rotation.x = 0.34;
    torsoGroup.add(collarGroup);

    const collarRing = new THREE.Mesh(new THREE.TorusGeometry(0.248, 0.044, 18, 44), collarMat);
    collarRing.rotation.x = Math.PI * 0.5;
    collarRing.scale.set(1.0, 1.06, 1.0);
    collarRing.castShadow = true;
    collarGroup.add(collarRing);

    const bellPivot = new THREE.Group();
    bellPivot.position.set(0, -0.025, 0.282);
    collarGroup.add(bellPivot);

    const bellLoop = new THREE.Mesh(new THREE.TorusGeometry(0.025, 0.008, 10, 20), bellMat);
    bellLoop.position.set(0, -0.01, 0);
    bellPivot.add(bellLoop);

    const bellSphere = new THREE.Mesh(new THREE.SphereGeometry(0.080, 28, 22), bellMat);
    bellSphere.position.set(0, -0.088, 0.01);
    bellSphere.castShadow = true;
    bellPivot.add(bellSphere);

    const bellBand = new THREE.Mesh(new THREE.TorusGeometry(0.079, 0.011, 10, 28), bellMat);
    bellBand.rotation.x = Math.PI * 0.5;
    bellBand.position.set(0, -0.088, 0.01);
    bellPivot.add(bellBand);

    const bellHole = new THREE.Mesh(new THREE.SphereGeometry(0.016, 12, 10), darkLineMat);
    bellHole.scale.set(1.0, 1.0, 0.5);
    bellHole.position.set(0, -0.118, 0.082);
    bellPivot.add(bellHole);

    const bellSlit = new THREE.Mesh(new THREE.BoxGeometry(0.064, 0.0085, 0.012), darkLineMat);
    bellSlit.position.set(0, -0.132, 0.076);
    bellPivot.add(bellSlit);

    /* ==================== 3. SCULPTED HEAD, SNOUT, EYES, EARS & WHISKERS ==================== */
    const headPivot = new THREE.Group();
    headPivot.position.set(0, 1.28, 0.45);
    bodyRig.add(headPivot);

    // Rotate geometry BEFORE sculpting so u=0.5 faces +Z while cheeks widen cleanly on X!
    const headGeo = new THREE.SphereGeometry(0.45, 52, 40);
    headGeo.rotateY(-Math.PI * 0.5);
    const hPos = headGeo.attributes.position;
    for (let i = 0; i < hPos.count; i++) {
        let x = hPos.getX(i);
        let y = hPos.getY(i);
        let z = hPos.getZ(i);

        // Chibi head proportions: wide plush cheeks (X), slightly compact vertical (Y), cute rounded depth (Z)
        x *= 1.14;
        y *= 0.94;
        z *= 0.93;

        // Plush low chubby cheeks matching Reference Front View
        if (y < 0.06 && y > -0.32) {
            const cheekFactor = Math.exp(-Math.pow((y + 0.10) / 0.15, 2));
            x *= 1.0 + 0.11 * cheekFactor;
        }

        // Gentle protruding cute feline snout profile (visible in Reference Side View!)
        if (z > 0.15 && y < 0.04 && y > -0.28) {
            const snoutFactor = Math.exp(-Math.pow(x / 0.24, 2)) * Math.exp(-Math.pow((y + 0.11) / 0.14, 2));
            z += snoutFactor * 0.095;
        }

        // Soften chin bottom
        if (y < -0.29) {
            y = -0.29 + (y + 0.29) * 0.72;
        }

        hPos.setXYZ(i, x, y, z);
    }
    headGeo.computeVertexNormals();

    const headMesh = new THREE.Mesh(headGeo, headMat);
    headMesh.castShadow = true;
    headMesh.receiveShadow = true;
    headPivot.add(headMesh);

    // Soft creamy puffy whisker pads protruding cleanly on front muzzle
    [-1, 1].forEach((side) => {
        const pad = new THREE.Mesh(new THREE.SphereGeometry(0.102, 22, 18), creamMat);
        pad.scale.set(1.12, 0.82, 0.85);
        pad.position.set(side * 0.088, -0.125, 0.445);
        headPivot.add(pad);
    });

    const chin = new THREE.Mesh(new THREE.SphereGeometry(0.082, 18, 14), creamMat);
    chin.scale.set(1.22, 0.70, 0.82);
    chin.position.set(0, -0.198, 0.410);
    headPivot.add(chin);

    // Prominent adorable coral-pink triangular nose (clearly visible in Front, Side, and 3/4 views!)
    const nose = new THREE.Mesh(createCatNoseGeometry(), noseMat);
    nose.position.set(0, -0.058, 0.518);
    nose.rotation.x = 0.10;
    headPivot.add(nose);

    // Crisp symmetrical ":3" / "w" cat smile cleanly hugging the whisker pads
    const philtrumCurve = new THREE.CatmullRomCurve3([
        new THREE.Vector3(0, -0.086, 0.525),
        new THREE.Vector3(0, -0.132, 0.528),
    ]);
    headPivot.add(new THREE.Mesh(new THREE.TubeGeometry(philtrumCurve, 8, 0.0075, 8, false), darkLineMat));

    [-1, 1].forEach((side) => {
        const smileCurve = new THREE.CatmullRomCurve3([
            new THREE.Vector3(0, -0.132, 0.527),
            new THREE.Vector3(side * 0.052, -0.164, 0.522),
            new THREE.Vector3(side * 0.115, -0.150, 0.495),
            new THREE.Vector3(side * 0.148, -0.122, 0.468),
        ]);
        headPivot.add(new THREE.Mesh(new THREE.TubeGeometry(smileCurve, 18, 0.008, 8, false), darkLineMat));
    });

    // Distortion-free glossy expressive eyes + smooth blinking eyelids (mirrored Left & Right!)
    const eyelids = [];
    const domedEyeGeo = createDomedEyeGeometry(0.114);
    [-1, 1].forEach((side) => {
        const eyeGroup = new THREE.Group();
        eyeGroup.position.set(side * 0.192, 0.032, 0.395);
        eyeGroup.rotation.y = side * 0.24;
        eyeGroup.rotation.x = -0.03;
        headPivot.add(eyeGroup);

        const eyeMesh = new THREE.Mesh(domedEyeGeo, eyeMat);
        eyeMesh.scale.set(1.03, 1.07, 1.0);
        eyeGroup.add(eyeMesh);

        // Smooth curved upper lash rim tucked seamlessly onto eye perimeter (no poking tips)
        const lashCurve = new THREE.CatmullRomCurve3([
            new THREE.Vector3(-side * 0.086, 0.064, 0.015),
            new THREE.Vector3(0, 0.116, 0.020),
            new THREE.Vector3(side * 0.088, 0.060, 0.014),
        ]);
        eyeGroup.add(new THREE.Mesh(new THREE.TubeGeometry(lashCurve, 16, 0.011, 8, false), darkLineMat));

        // Blinking upper eyelid cover (hidden while open so eyes stay 100% wide & sparkly!)
        const lidGeo = createDomedEyeGeometry(0.118);
        const lid = new THREE.Mesh(lidGeo, gingerSolidMat);
        lid.position.set(0, 0.002, 0.012);
        lid.scale.set(1.06, 0.01, 1.05);
        lid.visible = false;
        eyeGroup.add(lid);
        eyelids.push(lid);
    });

    // Symmetric Rounded-Triangular Cat Ears (Mirrored Left & Right)
    const earGeo = createSculptedEarGeometry();
    const earPivots = {};
    [
        { key: 'leftEar', side: 1 },
        { key: 'rightEar', side: -1 },
    ].forEach(({ key, side }) => {
        const earPivot = new THREE.Group();
        earPivot.position.set(side * 0.315, 0.33, 0.03);
        earPivot.rotation.z = -side * 0.27;
        earPivot.rotation.y = side * 0.14;
        earPivot.rotation.x = 0.08;
        headPivot.add(earPivot);

        const outerEar = new THREE.Mesh(earGeo, gingerSolidMat);
        outerEar.position.set(0, 0.135, 0);
        outerEar.castShadow = true;
        earPivot.add(outerEar);

        const innerEar = new THREE.Mesh(earGeo, innerEarMat);
        innerEar.scale.set(0.66, 0.68, 0.55);
        innerEar.position.set(0, 0.12, 0.032);
        earPivot.add(innerEar);

        const fluff = new THREE.Mesh(new THREE.SphereGeometry(0.050, 14, 10), creamMat);
        fluff.scale.set(1.2, 0.65, 0.65);
        fluff.position.set(-side * 0.02, 0.018, 0.048);
        earPivot.add(fluff);

        earPivots[key] = earPivot;
    });

    // 3 Delicate Gently Curved Whiskers on Each Cheek (Mirrored Left & Right)
    [-1, 1].forEach((side) => {
        const whiskerSpecs = [
            { y0: -0.095, y1: -0.082, z1: 0.36, len: 0.29 },
            { y0: -0.122, y1: -0.138, z1: 0.34, len: 0.32 },
            { y0: -0.148, y1: -0.194, z1: 0.32, len: 0.28 },
        ];

        whiskerSpecs.forEach(({ y0, y1, z1, len }) => {
            const curve = new THREE.CatmullRomCurve3([
                new THREE.Vector3(side * 0.20, y0, 0.42),
                new THREE.Vector3(side * (0.20 + len * 0.55), (y0 + y1) * 0.5 + 0.012, (0.42 + z1) * 0.5 + 0.018),
                new THREE.Vector3(side * (0.20 + len), y1, z1),
            ]);
            headPivot.add(new THREE.Mesh(new THREE.TubeGeometry(curve, 14, 0.0028, 6, false), whiskerMat));
        });
    });

    /* ==================== 4. FOUR SEAMLESS LEGS & CUTE PAWS ==================== */
    // Front Legs (Mirrored Left & Right)
    [-1, 1].forEach((side) => {
        const legGroup = new THREE.Group();
        bodyRig.add(legGroup);

        const shoulder = new THREE.Mesh(new THREE.SphereGeometry(0.148, 22, 18), gingerSolidMat);
        shoulder.scale.set(0.88, 1.18, 1.05);
        shoulder.position.set(side * 0.195, 0.56, 0.28);
        shoulder.castShadow = true;
        legGroup.add(shoulder);

        const frontCurve = new THREE.CatmullRomCurve3([
            new THREE.Vector3(side * 0.195, 0.58, 0.28),
            new THREE.Vector3(side * 0.19, 0.33, 0.30),
            new THREE.Vector3(side * 0.185, 0.08, 0.31),
        ]);
        const frontLegGeo = createTaperedTube(frontCurve, 22, 18, (u) => 0.122 - u * 0.022);
        const uv = frontLegGeo.attributes.uv;
        for (let i = 0; i < uv.count; i++) {
            const oldU = uv.getX(i);
            const oldV = uv.getY(i);
            uv.setXY(i, oldV, oldU);
        }
        const frontLeg = new THREE.Mesh(frontLegGeo, legMat);
        frontLeg.castShadow = true;
        frontLeg.receiveShadow = true;
        legGroup.add(frontLeg);

        const paw = createPawGroup(creamMat, pawPadMat, darkLineMat);
        paw.position.set(side * 0.185, 0.0, 0.31);
        legGroup.add(paw);
    });

    // Hind Legs (Blended haunch -> feline hock -> sturdy lower shin & white paw, Mirrored Left & Right)
    [-1, 1].forEach((side) => {
        const hindGroup = new THREE.Group();
        bodyRig.add(hindGroup);

        const thigh = new THREE.Mesh(new THREE.SphereGeometry(0.175, 24, 18), gingerSolidMat);
        thigh.scale.set(0.76, 1.15, 1.12);
        thigh.position.set(side * 0.195, 0.54, -0.35);
        thigh.castShadow = true;
        hindGroup.add(thigh);

        const hindCurve = new THREE.CatmullRomCurve3([
            new THREE.Vector3(side * 0.195, 0.54, -0.35),
            new THREE.Vector3(side * 0.195, 0.38, -0.46),
            new THREE.Vector3(side * 0.192, 0.23, -0.49),
            new THREE.Vector3(side * 0.19, 0.08, -0.39),
        ]);
        const hindLegGeo = createTaperedTube(hindCurve, 26, 18, (u) => 0.132 - u * 0.032);
        const uv = hindLegGeo.attributes.uv;
        for (let i = 0; i < uv.count; i++) {
            const oldU = uv.getX(i);
            const oldV = uv.getY(i);
            uv.setXY(i, oldV, oldU);
        }
        const hindLeg = new THREE.Mesh(hindLegGeo, legMat);
        hindLeg.castShadow = true;
        hindLeg.receiveShadow = true;
        hindGroup.add(hindLeg);

        const paw = createPawGroup(creamMat, pawPadMat, darkLineMat);
        paw.position.set(side * 0.19, 0.0, -0.39);
        hindGroup.add(paw);
    });

    /* ==================== 5. SEAMLESSLY ATTACHED S-CURVED RINGED TAIL ==================== */
    // Embedded cleanly inside the rear torso (-0.50) so ZERO air gap exists from any angle!
    const tailPivot = new THREE.Group();
    tailPivot.position.set(0, 0.72, -0.50);
    bodyRig.add(tailPivot);

    const tailCurve = new THREE.CatmullRomCurve3([
        new THREE.Vector3(0.0, 0.0, 0.08),      // Anchored firmly inside rump!
        new THREE.Vector3(0.02, -0.02, -0.14),  // Smooth emergence out of rump
        new THREE.Vector3(0.07, 0.14, -0.27),   // Gentle graceful side-back swoop
        new THREE.Vector3(0.05, 0.44, -0.25),   // Upright S-rise
        new THREE.Vector3(0.01, 0.70, -0.28),   // Upper curve near ear height
        new THREE.Vector3(-0.02, 0.80, -0.39),  // Cute softly hooked cream tip
    ]);

    const tailGeo = createTaperedTube(tailCurve, 44, 20, (u) => {
        const base = 0.086;
        const mid = 0.094;
        const tip = 0.070;
        if (u < 0.5) {
            return base + (mid - base) * (u / 0.5);
        }
        return mid - (mid - tip) * ((u - 0.5) / 0.5);
    });

    const tailMesh = new THREE.Mesh(tailGeo, tailMat);
    tailMesh.castShadow = true;
    tailMesh.receiveShadow = true;
    tailPivot.add(tailMesh);

    const tipPoint = tailCurve.getPointAt(1.0);
    const tailCap = new THREE.Mesh(new THREE.SphereGeometry(0.070, 20, 16), creamMat);
    tailCap.position.copy(tipPoint);
    tailCap.castShadow = true;
    tailPivot.add(tailCap);

    /* ==================== 6. GROUND CONTACT SHADOW ==================== */
    const shadowPlane = new THREE.Mesh(
        new THREE.PlaneGeometry(1.75, 2.15),
        new THREE.MeshBasicMaterial({
            map: textures.shadow,
            transparent: true,
            depthWrite: false,
        })
    );
    shadowPlane.rotation.x = -Math.PI * 0.5;
    shadowPlane.position.set(0, 0.002, -0.02);
    root.add(shadowPlane);

    // Balanced vertical centering so paws sit cleanly above bottom pills and ears clear the top edge
    root.position.set(0, -0.82, 0.02);

    return {
        group: root,
        parts: {
            bodyRig,
            headPivot,
            leftEar: earPivots.leftEar,
            rightEar: earPivots.rightEar,
            eyelids,
            tailPivot,
            bellPivot,
        },
        dispose: () => {
            Object.values(textures).forEach((tex) => tex.dispose());
            root.traverse((obj) => {
                if (obj.isMesh) {
                    obj.geometry?.dispose();
                    if (Array.isArray(obj.material)) {
                        obj.material.forEach((m) => m.dispose());
                    } else {
                        obj.material?.dispose();
                    }
                }
            });
        },
    };
}
