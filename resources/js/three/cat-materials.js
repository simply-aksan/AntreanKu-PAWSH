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
 * Create shared PBR textures and materials for the tabby cat model.
 */
export function buildCatBodyMaterials() {
    const textures = {
        head: createHeadTexture(),
        body: createBodyTexture(),
        tail: createTailTexture(),
        leg: createLegTexture(),
        eye: createPlanarEyeTexture(),
        shadow: createContactShadowTexture(),
    };

    const materials = {
        headMat: new THREE.MeshStandardMaterial({ map: textures.head, roughness: 0.82, metalness: 0.02 }),
        bodyMat: new THREE.MeshStandardMaterial({ map: textures.body, roughness: 0.84, metalness: 0.02 }),
        legMat: new THREE.MeshStandardMaterial({ map: textures.leg, roughness: 0.84, metalness: 0.02 }),
        tailMat: new THREE.MeshStandardMaterial({ map: textures.tail, roughness: 0.82, metalness: 0.02 }),
        gingerSolidMat: new THREE.MeshStandardMaterial({ color: CAT_PALETTE.furBase, roughness: 0.82, metalness: 0.02 }),
        creamMat: new THREE.MeshStandardMaterial({ color: CAT_PALETTE.cream, roughness: 0.85, metalness: 0.01 }),
        innerEarMat: new THREE.MeshStandardMaterial({ color: CAT_PALETTE.innerEar, roughness: 0.78, metalness: 0.02 }),
        noseMat: new THREE.MeshStandardMaterial({ color: CAT_PALETTE.nosePink, roughness: 0.38, metalness: 0.04 }),
        darkLineMat: new THREE.MeshStandardMaterial({ color: CAT_PALETTE.outlineDark, roughness: 0.62, metalness: 0.04 }),
        whiskerMat: new THREE.MeshStandardMaterial({ color: CAT_PALETTE.whiskerBrown, roughness: 0.65, metalness: 0.02 }),
        eyeMat: new THREE.MeshStandardMaterial({ map: textures.eye, roughness: 0.08, metalness: 0.06 }),
        collarMat: new THREE.MeshStandardMaterial({ color: CAT_PALETTE.collarBrown, roughness: 0.72, metalness: 0.08 }),
        bellMat: new THREE.MeshStandardMaterial({ color: CAT_PALETTE.bellSilver, roughness: 0.24, metalness: 0.78 }),
        pawPadMat: new THREE.MeshStandardMaterial({ color: CAT_PALETTE.pawPadPink, roughness: 0.55, metalness: 0.02 }),
    };

    return { textures, materials };
}

/**
 * Create the soft radial contact shadow plane beneath the cat's paws.
 */
export function createContactShadowPlane(shadowTexture) {
    const plane = new THREE.Mesh(
        new THREE.PlaneGeometry(1.75, 2.15),
        new THREE.MeshBasicMaterial({
            map: shadowTexture,
            transparent: true,
            depthWrite: false,
        })
    );
    plane.rotation.x = -Math.PI * 0.5;
    plane.position.set(0, 0.002, -0.02);

    return plane;
}
