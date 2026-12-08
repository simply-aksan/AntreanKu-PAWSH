import * as THREE from 'three';
import { buildCatBodyMaterials, createContactShadowPlane } from './cat-materials.js';
import { buildCatHead } from './cat-head.js';
import { buildCatTorsoAndLimbs } from './cat-body.js';

/**
 * Assemble the complete procedural Cute Orange Tabby Cat 3D model
 * aligned to all 4 reference sheet views (+Y up, +Z forward, +X cat's left).
 */
export function buildTabbyCatModel() {
    const root = new THREE.Group();
    root.name = 'PawshTabbyCat';

    const { textures, materials } = buildCatBodyMaterials();

    const bodyRig = new THREE.Group();
    bodyRig.name = 'CatBodyRig';
    root.add(bodyRig);

    const { rig: torsoRig, tailPivot, bellPivot } = buildCatTorsoAndLimbs(materials);
    bodyRig.add(torsoRig);

    const { headPivot, leftEar, rightEar, eyelids } = buildCatHead(materials);
    bodyRig.add(headPivot);

    root.add(createContactShadowPlane(textures.shadow));
    root.position.set(0, -0.82, 0.02);

    return {
        group: root,
        parts: {
            bodyRig,
            headPivot,
            leftEar,
            rightEar,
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
