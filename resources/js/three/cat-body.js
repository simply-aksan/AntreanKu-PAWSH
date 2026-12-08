import * as THREE from 'three';
import { createPawGroup, createTaperedTube } from './cat-geometry-helpers.js';

/**
 * Construct torso, creamy chest bib, neck, leather collar + silver bell,
 * four sculpted legs with paws, and seamlessly attached S-curved ringed tail.
 */
export function buildCatTorsoAndLimbs(materials) {
    const {
        bodyMat,
        legMat,
        tailMat,
        gingerSolidMat,
        creamMat,
        darkLineMat,
        collarMat,
        bellMat,
        pawPadMat,
    } = materials;

    const rig = new THREE.Group();

    const torsoGeo = new THREE.SphereGeometry(0.42, 48, 36);
    torsoGeo.rotateY(-Math.PI * 0.5);
    const tPos = torsoGeo.attributes.position;
    for (let i = 0; i < tPos.count; i++) {
        let x = tPos.getX(i);
        let y = tPos.getY(i);
        let z = tPos.getZ(i);

        x *= 0.79;
        y *= 0.75;
        z *= 1.38;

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
    rig.add(torsoMesh);

    const chestRuff = new THREE.Mesh(new THREE.SphereGeometry(0.22, 26, 20), creamMat);
    chestRuff.scale.set(0.98, 1.05, 0.85);
    chestRuff.position.set(0, 0.66, 0.38);
    chestRuff.castShadow = true;
    rig.add(chestRuff);

    const neckMesh = new THREE.Mesh(new THREE.CylinderGeometry(0.245, 0.285, 0.36, 28), gingerSolidMat);
    neckMesh.position.set(0, 0.90, 0.36);
    neckMesh.rotation.x = 0.22;
    neckMesh.castShadow = true;
    rig.add(neckMesh);

    // Collar + Metallic Bell
    const collarGroup = new THREE.Group();
    collarGroup.position.set(0, 0.88, 0.37);
    collarGroup.rotation.x = 0.34;
    rig.add(collarGroup);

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

    // Front Legs (Mirrored Left & Right)
    [-1, 1].forEach((side) => {
        const legGroup = new THREE.Group();
        rig.add(legGroup);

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
            uv.setXY(i, uv.getY(i), uv.getX(i));
        }
        const frontLeg = new THREE.Mesh(frontLegGeo, legMat);
        frontLeg.castShadow = true;
        frontLeg.receiveShadow = true;
        legGroup.add(frontLeg);

        const paw = createPawGroup(creamMat, pawPadMat, darkLineMat);
        paw.position.set(side * 0.185, 0.0, 0.31);
        legGroup.add(paw);
    });

    // Hind Legs (Mirrored Left & Right)
    [-1, 1].forEach((side) => {
        const hindGroup = new THREE.Group();
        rig.add(hindGroup);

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
            uv.setXY(i, uv.getY(i), uv.getX(i));
        }
        const hindLeg = new THREE.Mesh(hindLegGeo, legMat);
        hindLeg.castShadow = true;
        hindLeg.receiveShadow = true;
        hindGroup.add(hindLeg);

        const paw = createPawGroup(creamMat, pawPadMat, darkLineMat);
        paw.position.set(side * 0.19, 0.0, -0.39);
        hindGroup.add(paw);
    });

    // S-Curved Ringed Tabby Tail anchored inside rump
    const tailPivot = new THREE.Group();
    tailPivot.position.set(0, 0.72, -0.50);
    rig.add(tailPivot);

    const tailCurve = new THREE.CatmullRomCurve3([
        new THREE.Vector3(0.0, 0.0, 0.08),
        new THREE.Vector3(0.02, -0.02, -0.14),
        new THREE.Vector3(0.07, 0.14, -0.27),
        new THREE.Vector3(0.05, 0.44, -0.25),
        new THREE.Vector3(0.01, 0.70, -0.28),
        new THREE.Vector3(-0.02, 0.80, -0.39),
    ]);

    const tailGeo = createTaperedTube(tailCurve, 44, 20, (u) => {
        if (u < 0.5) {
            return 0.086 + 0.008 * (u / 0.5);
        }
        return 0.094 - 0.024 * ((u - 0.5) / 0.5);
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

    return { rig, tailPivot, bellPivot };
}
