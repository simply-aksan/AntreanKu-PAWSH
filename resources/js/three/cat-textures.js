import * as THREE from 'three';

/**
 * Shared palette sampled directly from the Cute Orange Tabby reference sheet.
 */
export const CAT_PALETTE = {
    furBase: '#F2B56C',
    furLight: '#F8CA8E',
    furWarmShadow: '#DF944B',
    stripeDark: '#C46C2D',
    stripeMid: '#D47F3D',
    cream: '#FFF4E2',
    creamSoft: '#FBE8CC',
    innerEar: '#F0A89E',
    nosePink: '#EA8D86',
    outlineDark: '#472D20',
    whiskerBrown: '#684A3A',
    collarBrown: '#7F604D',
    bellSilver: '#DED7CE',
    pawPadPink: '#E5A39B',
};

function createCanvasTexture(width, height, drawFn) {
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    const ctx = canvas.getContext('2d');
    drawFn(ctx, width, height);

    const texture = new THREE.CanvasTexture(canvas);
    texture.colorSpace = THREE.SRGBColorSpace;
    texture.anisotropy = 4;
    texture.needsUpdate = true;

    return texture;
}

function paintSubtleFurGrain(ctx, w, h, strokeColor, count = 420) {
    ctx.save();
    ctx.strokeStyle = strokeColor;
    ctx.lineCap = 'round';
    let seed = 1337;
    const rand = () => {
        seed = (seed * 16807) % 2147483647;
        return (seed - 1) / 2147483646;
    };

    for (let i = 0; i < count; i++) {
        const x = rand() * w;
        const y = rand() * h;
        const len = 8 + rand() * 14;
        const angle = (rand() - 0.5) * 0.4 + Math.PI * 0.5;
        ctx.globalAlpha = 0.07 + rand() * 0.08;
        ctx.lineWidth = 1.2 + rand() * 1.6;
        ctx.beginPath();
        ctx.moveTo(x, y);
        ctx.lineTo(x + Math.cos(angle) * len, y + Math.sin(angle) * len);
        ctx.stroke();
    }
    ctx.restore();
}

/**
 * Head fur texture mapped onto SphereGeometry after geo.rotateY(-PI/2):
 * u = 0.5 is front face (+Z), u = 0 / 1 is back of head (-Z), v = 0 crown (+Y), v = 1 chin (-Y).
 */
export function createHeadTexture() {
    return createCanvasTexture(1024, 512, (ctx, w, h) => {
        // Warm golden-orange base across entire head and cheeks
        const bgGrad = ctx.createLinearGradient(0, 0, 0, h);
        bgGrad.addColorStop(0.0, '#E9A255');
        bgGrad.addColorStop(0.55, CAT_PALETTE.furBase);
        bgGrad.addColorStop(0.84, '#F5C484');
        bgGrad.addColorStop(1.0, CAT_PALETTE.creamSoft);
        ctx.fillStyle = bgGrad;
        ctx.fillRect(0, 0, w, h);

        paintSubtleFurGrain(ctx, w, h, '#D98640', 520);

        // Localized cream muzzle & chin (strictly lower front mouth area, keeping cheeks golden-orange!)
        const muzzleGrad = ctx.createRadialGradient(w * 0.5, h * 0.72, h * 0.03, w * 0.5, h * 0.72, w * 0.115);
        muzzleGrad.addColorStop(0.0, CAT_PALETTE.cream);
        muzzleGrad.addColorStop(0.65, CAT_PALETTE.creamSoft);
        muzzleGrad.addColorStop(1.0, 'rgba(255, 244, 226, 0)');
        ctx.fillStyle = muzzleGrad;
        ctx.fillRect(0, 0, w, h);

        // Soft narrow cream nose-bridge blaze extending gently between eyes
        const blazeGrad = ctx.createRadialGradient(w * 0.5, h * 0.54, 4, w * 0.5, h * 0.54, w * 0.055);
        blazeGrad.addColorStop(0.0, 'rgba(255, 246, 232, 0.78)');
        blazeGrad.addColorStop(1.0, 'rgba(255, 246, 232, 0)');
        ctx.fillStyle = blazeGrad;
        ctx.fillRect(0, 0, w, h);

        // Subtle soft cream under-eye crescents (keeps cheeks orange while brightening eyes)
        [-0.078, 0.078].forEach((offset) => {
            const g = ctx.createRadialGradient(w * (0.5 + offset), h * 0.56, 6, w * (0.5 + offset), h * 0.56, 36);
            g.addColorStop(0.0, 'rgba(255, 246, 232, 0.55)');
            g.addColorStop(1.0, 'rgba(255, 246, 232, 0)');
            ctx.fillStyle = g;
            ctx.beginPath();
            ctx.arc(w * (0.5 + offset), h * 0.56, 36, 0, Math.PI * 2);
            ctx.fill();
        });

        ctx.save();
        ctx.fillStyle = CAT_PALETTE.stripeDark;
        ctx.globalAlpha = 0.88;

        // 3 Classic Forehead Tabby Stripes (matching Reference Front View!)
        // Center forehead tapered stripe
        ctx.beginPath();
        ctx.moveTo(w * 0.50, h * 0.40);
        ctx.quadraticCurveTo(w * 0.486, h * 0.28, w * 0.491, h * 0.14);
        ctx.lineTo(w * 0.509, h * 0.14);
        ctx.quadraticCurveTo(w * 0.514, h * 0.28, w * 0.50, h * 0.40);
        ctx.closePath();
        ctx.fill();

        // Left & right forehead curved tabby bands (1 bold band per side = 3 total)
        [-1, 1].forEach((side) => {
            ctx.beginPath();
            ctx.moveTo(w * (0.5 + side * 0.030), h * 0.41);
            ctx.quadraticCurveTo(w * (0.5 + side * 0.046), h * 0.27, w * (0.5 + side * 0.034), h * 0.14);
            ctx.lineTo(w * (0.5 + side * 0.056), h * 0.14);
            ctx.quadraticCurveTo(w * (0.5 + side * 0.068), h * 0.28, w * (0.5 + side * 0.044), h * 0.42);
            ctx.closePath();
            ctx.fill();
        });

        // 3 Back-of-head crown stripes (matching Reference Back View at u = 0 / 1)
        const drawBackStripe = (uCenter, widthU, yTop, yBot) => {
            ctx.beginPath();
            ctx.moveTo(w * uCenter, h * yBot);
            ctx.quadraticCurveTo(w * (uCenter - widthU * 0.8), h * ((yTop + yBot) * 0.5), w * (uCenter - widthU * 0.5), h * yTop);
            ctx.lineTo(w * (uCenter + widthU * 0.5), h * yTop);
            ctx.quadraticCurveTo(w * (uCenter + widthU * 0.8), h * ((yTop + yBot) * 0.5), w * uCenter, h * yBot);
            ctx.closePath();
            ctx.fill();
        };

        drawBackStripe(0.0, 0.017, 0.14, 0.44);
        drawBackStripe(1.0, 0.017, 0.14, 0.44);
        drawBackStripe(0.048, 0.015, 0.16, 0.41);
        drawBackStripe(0.952, 0.015, 0.16, 0.41);

        // 2 Sweeping Caramel Cheek Stripes per side (sitting cleanly on golden-orange cheeks!)
        [-1, 1].forEach((side) => {
            // Upper cheek stripe
            ctx.beginPath();
            ctx.moveTo(w * (0.5 + side * 0.125), h * 0.56);
            ctx.quadraticCurveTo(w * (0.5 + side * 0.195), h * 0.59, w * (0.5 + side * 0.265), h * 0.54);
            ctx.quadraticCurveTo(w * (0.5 + side * 0.195), h * 0.625, w * (0.5 + side * 0.125), h * 0.59);
            ctx.closePath();
            ctx.fill();

            // Lower cheek stripe
            ctx.beginPath();
            ctx.moveTo(w * (0.5 + side * 0.135), h * 0.645);
            ctx.quadraticCurveTo(w * (0.5 + side * 0.205), h * 0.675, w * (0.5 + side * 0.275), h * 0.625);
            ctx.quadraticCurveTo(w * (0.5 + side * 0.205), h * 0.705, w * (0.5 + side * 0.135), h * 0.675);
            ctx.closePath();
            ctx.fill();
        });
        ctx.restore();
    });
}

/**
 * Body fur texture mapped onto SphereGeometry after geo.rotateY(-PI/2):
 * u = 0.5 is front chest (+Z), u = 0/1 is rump (-Z), u = 0.25 & 0.75 are flanks.
 */
export function createBodyTexture() {
    return createCanvasTexture(1024, 512, (ctx, w, h) => {
        const grad = ctx.createLinearGradient(0, 0, 0, h);
        grad.addColorStop(0.0, '#E79D4E');
        grad.addColorStop(0.56, CAT_PALETTE.furBase);
        grad.addColorStop(0.74, '#F7CE96');
        grad.addColorStop(0.86, CAT_PALETTE.cream);
        grad.addColorStop(1.0, CAT_PALETTE.cream);
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, w, h);

        paintSubtleFurGrain(ctx, w, h, '#D98640', 550);

        // Creamy chest bib at u = 0.5 (+Z front)
        const chestGrad = ctx.createRadialGradient(w * 0.5, h * 0.64, 14, w * 0.5, h * 0.65, w * 0.15);
        chestGrad.addColorStop(0.0, CAT_PALETTE.cream);
        chestGrad.addColorStop(0.65, CAT_PALETTE.creamSoft);
        chestGrad.addColorStop(1.0, 'rgba(255, 244, 226, 0)');
        ctx.fillStyle = chestGrad;
        ctx.fillRect(0, 0, w, h);

        ctx.save();
        ctx.fillStyle = CAT_PALETTE.stripeDark;
        ctx.globalAlpha = 0.84;

        // Dorsal warm stripe along spine
        ctx.fillRect(0, 0, w, h * 0.085);

        // 5 curved tabby tiger stripes wrapping cleanly down both flanks (Side & Back views)
        const stripeSpecs = [
            { du: 0.14, yEnd: 0.56, thickness: 0.017, curve: -0.02 },
            { du: 0.22, yEnd: 0.62, thickness: 0.020, curve: -0.025 },
            { du: 0.30, yEnd: 0.64, thickness: 0.022, curve: -0.02 },
            { du: 0.38, yEnd: 0.61, thickness: 0.020, curve: 0.015 },
            { du: 0.45, yEnd: 0.54, thickness: 0.017, curve: 0.025 },
        ];

        stripeSpecs.forEach(({ du, yEnd, thickness, curve }) => {
            [-1, 1].forEach((side) => {
                const uBase = 0.5 + side * du;
                const uCtrl = uBase + side * curve;
                ctx.beginPath();
                ctx.moveTo(w * (uBase - thickness), h * 0.04);
                ctx.quadraticCurveTo(w * (uCtrl - thickness * 0.7), h * (yEnd * 0.55), w * uCtrl, h * yEnd);
                ctx.quadraticCurveTo(w * (uCtrl + thickness * 0.7), h * (yEnd * 0.55), w * (uBase + thickness), h * 0.04);
                ctx.closePath();
                ctx.fill();
            });
        });
        ctx.restore();
    });
}

/**
 * Tail ringed tabby texture: u = 0 (rump base) -> u = 1 (creamy white tip).
 */
export function createTailTexture() {
    return createCanvasTexture(512, 256, (ctx, w, h) => {
        ctx.fillStyle = CAT_PALETTE.furBase;
        ctx.fillRect(0, 0, w, h);

        paintSubtleFurGrain(ctx, w, h, '#D98640', 200);

        // 4 caramel tabby rings along the tail
        ctx.fillStyle = CAT_PALETTE.stripeDark;
        ctx.globalAlpha = 0.86;
        [0.18, 0.36, 0.53, 0.69].forEach((pos) => {
            const x = w * pos;
            const ringW = w * 0.068;
            ctx.beginPath();
            ctx.roundRect(x - ringW / 2, 0, ringW, h, 8);
            ctx.fill();
        });
        ctx.globalAlpha = 1.0;

        // Smooth transition to creamy-white tip
        const tipGrad = ctx.createLinearGradient(w * 0.74, 0, w * 0.84, 0);
        tipGrad.addColorStop(0.0, 'rgba(255, 244, 226, 0)');
        tipGrad.addColorStop(1.0, CAT_PALETTE.cream);
        ctx.fillStyle = tipGrad;
        ctx.fillRect(w * 0.74, 0, w * 0.26, h);

        ctx.fillStyle = CAT_PALETTE.cream;
        ctx.fillRect(w * 0.83, 0, w * 0.17, h);
    });
}

/**
 * Leg texture: ginger upper leg with 2 tabby bands transitioning to creamy white socks.
 */
export function createLegTexture() {
    return createCanvasTexture(256, 256, (ctx, w, h) => {
        ctx.fillStyle = CAT_PALETTE.furBase;
        ctx.fillRect(0, 0, w, h);

        paintSubtleFurGrain(ctx, w, h, '#D98640', 120);

        ctx.fillStyle = CAT_PALETTE.stripeDark;
        ctx.globalAlpha = 0.72;
        [0.24, 0.44].forEach((yPos) => {
            ctx.beginPath();
            ctx.ellipse(w * 0.5, h * yPos, w * 0.44, h * 0.055, 0, 0, Math.PI * 2);
            ctx.fill();
        });
        ctx.globalAlpha = 1.0;

        const sockGrad = ctx.createLinearGradient(0, h * 0.64, 0, h * 0.78);
        sockGrad.addColorStop(0.0, 'rgba(255, 244, 226, 0)');
        sockGrad.addColorStop(1.0, CAT_PALETTE.cream);
        ctx.fillStyle = sockGrad;
        ctx.fillRect(0, h * 0.64, w, h * 0.36);

        ctx.fillStyle = CAT_PALETTE.cream;
        ctx.fillRect(0, h * 0.77, w, h * 0.23);
    });
}

/**
 * Planar-mapped circular eye texture (zero spherical distortion!).
 * Crisp white outer sclera rim, rich chocolate-amber iris, glossy pupil, and twin catchlights.
 */
export function createPlanarEyeTexture() {
    return createCanvasTexture(512, 512, (ctx, w, h) => {
        const cx = w * 0.5;
        const cy = h * 0.5;

        // Bright clean white sclera fill
        ctx.fillStyle = '#FFFFFF';
        ctx.fillRect(0, 0, w, h);

        // Subtle warm edge shadow inside sclera
        const scleraGrad = ctx.createRadialGradient(cx, cy, w * 0.34, cx, cy, w * 0.5);
        scleraGrad.addColorStop(0.0, '#FFFFFF');
        scleraGrad.addColorStop(1.0, '#EAE0D6');
        ctx.fillStyle = scleraGrad;
        ctx.fillRect(0, 0, w, h);

        // Crisp dark brown outer eye contour ring
        ctx.strokeStyle = '#3B2318';
        ctx.lineWidth = 22;
        ctx.beginPath();
        ctx.arc(cx, cy, w * 0.47, 0, Math.PI * 2);
        ctx.stroke();

        // Large adorable centered espresso iris (leaving clean white sclera border all around)
        const irisR = w * 0.37;
        const irisGrad = ctx.createLinearGradient(cx, cy - irisR, cx, cy + irisR);
        irisGrad.addColorStop(0.0, '#2B1810');
        irisGrad.addColorStop(0.55, '#4A2C1E');
        irisGrad.addColorStop(0.84, '#7E4D2E');
        irisGrad.addColorStop(1.0, '#A56A3F');
        ctx.fillStyle = irisGrad;
        ctx.beginPath();
        ctx.arc(cx, cy, irisR, 0, Math.PI * 2);
        ctx.fill();

        // Crisp dark iris rim
        ctx.strokeStyle = '#24140D';
        ctx.lineWidth = 10;
        ctx.beginPath();
        ctx.arc(cx, cy, irisR, 0, Math.PI * 2);
        ctx.stroke();

        // Deep glossy pupil
        ctx.fillStyle = '#190E09';
        ctx.beginPath();
        ctx.arc(cx, cy - irisR * 0.03, irisR * 0.56, 0, Math.PI * 2);
        ctx.fill();

        // Primary large sparkling white catchlight (upper-left)
        ctx.fillStyle = '#FFFFFF';
        ctx.beginPath();
        ctx.ellipse(cx - irisR * 0.32, cy - irisR * 0.32, irisR * 0.26, irisR * 0.22, -0.35, 0, Math.PI * 2);
        ctx.fill();

        // Secondary tiny sparkle (lower-right)
        ctx.fillStyle = 'rgba(255, 255, 255, 0.94)';
        ctx.beginPath();
        ctx.arc(cx + irisR * 0.32, cy + irisR * 0.30, irisR * 0.095, 0, Math.PI * 2);
        ctx.fill();
    });
}

/**
 * Soft studio floor contact shadow placed cleanly beneath all 4 paws.
 */
export function createContactShadowTexture() {
    return createCanvasTexture(256, 256, (ctx, w, h) => {
        const grad = ctx.createRadialGradient(w / 2, h / 2, 12, w / 2, h / 2, w / 2);
        grad.addColorStop(0.0, 'rgba(65, 45, 30, 0.24)');
        grad.addColorStop(0.58, 'rgba(65, 45, 30, 0.10)');
        grad.addColorStop(1.0, 'rgba(65, 45, 30, 0)');
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, w, h);
    });
}
