import * as THREE from 'three';

/**
 * Build a smoothly sculpted rounded-triangular cat ear geometry with concave front cup.
 */
export function createSculptedEarGeometry() {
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
export function createDomedEyeGeometry(radius) {
    const geo = new THREE.CircleGeometry(radius, 36);
    const pos = geo.attributes.position;
    for (let i = 0; i < pos.count; i++) {
        const x = pos.getX(i);
        const y = pos.getY(i);
        const rNorm = Math.min(1, Math.hypot(x, y) / radius);
        const bulge = Math.cos(rNorm * Math.PI * 0.5) * radius * 0.36;
        pos.setZ(i, bulge);
    }
    geo.computeVertexNormals();
    return geo;
}

/**
 * Build a cute rounded inverted-triangle kitten nose geometry.
 */
export function createCatNoseGeometry() {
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
export function createTaperedTube(curve, tubularSegments, radialSegments, radiusFn) {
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
export function createPawGroup(creamMat, pawPadMat, darkLineMat) {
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
