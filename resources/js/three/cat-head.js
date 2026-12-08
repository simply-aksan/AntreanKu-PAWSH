import * as THREE from 'three';
import {
    createCatNoseGeometry,
    createDomedEyeGeometry,
    createSculptedEarGeometry,
} from './cat-geometry-helpers.js';

/**
 * Construct the sculpted head, snout, nose, ":3" smile, eyes + blinking eyelids,
 * symmetrical ears, and curved whiskers.
 */
export function buildCatHead(materials) {
    const {
        headMat,
        gingerSolidMat,
        creamMat,
        innerEarMat,
        noseMat,
        darkLineMat,
        whiskerMat,
        eyeMat,
    } = materials;

    const headPivot = new THREE.Group();
    headPivot.position.set(0, 1.28, 0.45);

    const headGeo = new THREE.SphereGeometry(0.45, 52, 40);
    headGeo.rotateY(-Math.PI * 0.5);
    const hPos = headGeo.attributes.position;
    for (let i = 0; i < hPos.count; i++) {
        let x = hPos.getX(i);
        let y = hPos.getY(i);
        let z = hPos.getZ(i);

        x *= 1.14;
        y *= 0.94;
        z *= 0.93;

        if (y < 0.06 && y > -0.32) {
            const cheekFactor = Math.exp(-Math.pow((y + 0.10) / 0.15, 2));
            x *= 1.0 + 0.11 * cheekFactor;
        }

        if (z > 0.15 && y < 0.04 && y > -0.28) {
            const snoutFactor = Math.exp(-Math.pow(x / 0.24, 2)) * Math.exp(-Math.pow((y + 0.11) / 0.14, 2));
            z += snoutFactor * 0.095;
        }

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

    const nose = new THREE.Mesh(createCatNoseGeometry(), noseMat);
    nose.position.set(0, -0.058, 0.518);
    nose.rotation.x = 0.10;
    headPivot.add(nose);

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

        const lashCurve = new THREE.CatmullRomCurve3([
            new THREE.Vector3(-side * 0.086, 0.064, 0.015),
            new THREE.Vector3(0, 0.116, 0.020),
            new THREE.Vector3(side * 0.088, 0.060, 0.014),
        ]);
        eyeGroup.add(new THREE.Mesh(new THREE.TubeGeometry(lashCurve, 16, 0.011, 8, false), darkLineMat));

        const lidGeo = createDomedEyeGeometry(0.118);
        const lid = new THREE.Mesh(lidGeo, gingerSolidMat);
        lid.position.set(0, 0.002, 0.012);
        lid.scale.set(1.06, 0.01, 1.05);
        lid.visible = false;
        eyeGroup.add(lid);
        eyelids.push(lid);
    });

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

    return {
        headPivot,
        leftEar: earPivots.leftEar,
        rightEar: earPivots.rightEar,
        eyelids,
    };
}
