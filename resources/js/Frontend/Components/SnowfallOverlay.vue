<script setup>
import { ref, watch, onMounted, onUnmounted } from 'vue';
import { useFestiveSnow } from '../Composables/useFestiveSnow';

// Preserve snowflake positions across Inertia route transitions
const persistedFlakes = [];

const { isFestiveSeason, snowEnabled } = useFestiveSnow();
const canvasRef = ref(null);

let animationFrameId = null;
let lastTimestamp = 0;
let width = 0;
let height = 0;

// Vivid icy-blue & glacier frost palettes tuned to shine on both white and photo/dark backgrounds
const ICE_PALETTES = [
    {
        outer: '#0EA5E9', // Vivid sky ice
        mid: '#38BDF8',
        inner: '#F0F9FF',
        glow: 'rgba(14, 165, 233, 0.55)',
    },
    {
        outer: '#2B70B4', // Worldine brand frost blue
        mid: '#60A5FA',
        inner: '#EFF6FF',
        glow: 'rgba(43, 112, 180, 0.50)',
    },
    {
        outer: '#0284C7', // Deep glacier blue
        mid: '#7DD3FC',
        inner: '#FFFFFF',
        glow: 'rgba(56, 189, 248, 0.58)',
    },
    {
        outer: '#3B82F6', // Royal winter frost
        mid: '#93C5FD',
        inner: '#FFFFFF',
        glow: 'rgba(96, 165, 250, 0.52)',
    },
];

// Cached high-DPI offscreen sprites for crisp, detailed, 60fps rendering
let crystalSprites = [];
let softSprites = [];

function buildCrystalSprite(variant, palette) {
    const size = 96;
    const center = size / 2;
    const r = 34;

    const offscreen = document.createElement('canvas');
    offscreen.width = size;
    offscreen.height = size;
    const ctx = offscreen.getContext('2d');
    if (!ctx) return offscreen;

    ctx.translate(center, center);
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';

    const drawGeometry = () => {
        ctx.beginPath();

        // 6 symmetrical snowflake arms
        for (let i = 0; i < 6; i++) {
            const angle = (i * Math.PI) / 3;
            const cos = Math.cos(angle);
            const sin = Math.sin(angle);

            // Main arm
            ctx.moveTo(0, 0);
            ctx.lineTo(cos * r, sin * r);

            if (variant === 0) {
                // Classic ornate dendrite: two tiers of chevron branches
                const b1 = r * 0.42;
                const l1 = r * 0.28;
                const b2 = r * 0.72;
                const l2 = r * 0.22;

                for (const sign of [-1, 1]) {
                    const a = angle + sign * (Math.PI / 3.4);
                    ctx.moveTo(cos * b1, sin * b1);
                    ctx.lineTo(cos * b1 + Math.cos(a) * l1, sin * b1 + Math.sin(a) * l1);

                    ctx.moveTo(cos * b2, sin * b2);
                    ctx.lineTo(cos * b2 + Math.cos(a) * l2, sin * b2 + Math.sin(a) * l2);
                }
            } else if (variant === 1) {
                // Starburst frost: bold outer branches + inner crystal plate
                const b = r * 0.6;
                const l = r * 0.3;
                for (const sign of [-1, 1]) {
                    const a = angle + sign * (Math.PI / 3.6);
                    ctx.moveTo(cos * b, sin * b);
                    ctx.lineTo(cos * b + Math.cos(a) * l, sin * b + Math.sin(a) * l);
                }

                // Small diamond tip
                const tipBase = r * 0.84;
                const tipSide = r * 0.12;
                const perpX = -sin * tipSide;
                const perpY = cos * tipSide;
                ctx.moveTo(cos * r, sin * r);
                ctx.lineTo(cos * tipBase + perpX, sin * tipBase + perpY);
                ctx.moveTo(cos * r, sin * r);
                ctx.lineTo(cos * tipBase - perpX, sin * tipBase - perpY);
            } else {
                // Delicate fern crystal: triple chevron branches
                const tiers = [
                    [0.34, 0.22],
                    [0.58, 0.26],
                    [0.78, 0.17],
                ];
                for (const [posFrac, lenFrac] of tiers) {
                    const bp = r * posFrac;
                    const bl = r * lenFrac;
                    for (const sign of [-1, 1]) {
                        const a = angle + sign * (Math.PI / 3.2);
                        ctx.moveTo(cos * bp, sin * bp);
                        ctx.lineTo(cos * bp + Math.cos(a) * bl, sin * bp + Math.sin(a) * bl);
                    }
                }
            }
        }

        // Inner frost hexagon ring connecting the 6 arms
        const hexR = variant === 1 ? r * 0.34 : r * 0.25;
        for (let i = 0; i < 6; i++) {
            const a = (i * Math.PI) / 3;
            const hx = Math.cos(a) * hexR;
            const hy = Math.sin(a) * hexR;
            if (i === 0) ctx.moveTo(hx, hy);
            else ctx.lineTo(hx, hy);
        }
        ctx.closePath();
    };

    // Pass 1: Vivid icy-blue outer body + frosty halo
    ctx.save();
    ctx.strokeStyle = palette.outer;
    ctx.lineWidth = 4.6;
    ctx.shadowColor = palette.glow;
    ctx.shadowBlur = 10;
    drawGeometry();
    ctx.stroke();
    ctx.restore();

    // Pass 2: Bright mid-glacier layer
    ctx.save();
    ctx.strokeStyle = palette.mid;
    ctx.lineWidth = 2.6;
    drawGeometry();
    ctx.stroke();
    ctx.restore();

    // Pass 3: Crisp luminous snow-white highlight core
    ctx.save();
    ctx.strokeStyle = palette.inner;
    ctx.lineWidth = 1.2;
    drawGeometry();
    ctx.stroke();
    ctx.restore();

    // Sparkling center jewel
    ctx.save();
    ctx.fillStyle = '#FFFFFF';
    ctx.shadowColor = palette.glow;
    ctx.shadowBlur = 6;
    ctx.beginPath();
    ctx.arc(0, 0, 3.2, 0, Math.PI * 2);
    ctx.fill();
    ctx.restore();

    return offscreen;
}

function buildSoftSprite(palette) {
    const size = 48;
    const center = size / 2;
    const r = 18;

    const offscreen = document.createElement('canvas');
    offscreen.width = size;
    offscreen.height = size;
    const ctx = offscreen.getContext('2d');
    if (!ctx) return offscreen;

    const grad = ctx.createRadialGradient(center, center, 1, center, center, r);
    grad.addColorStop(0, '#FFFFFF');
    grad.addColorStop(0.32, palette.mid);
    grad.addColorStop(0.68, palette.outer);
    grad.addColorStop(1, 'rgba(56, 189, 248, 0)');

    ctx.fillStyle = grad;
    ctx.beginPath();
    ctx.arc(center, center, r, 0, Math.PI * 2);
    ctx.fill();

    return offscreen;
}

function ensureSpritesReady() {
    if (crystalSprites.length > 0) return;

    for (let v = 0; v < 3; v++) {
        for (const palette of ICE_PALETTES) {
            crystalSprites.push(buildCrystalSprite(v, palette));
        }
    }

    for (const palette of ICE_PALETTES) {
        softSprites.push(buildSoftSprite(palette));
    }
}

function getTargetFlakeCount(viewportWidth) {
    if (viewportWidth < 640) return 28;
    if (viewportWidth < 1024) return 42;
    return 56;
}

function createFlake(w, h, startRandomY = true) {
    const isCrystal = Math.random() < 0.72;
    const depth = 0.65 + Math.random() * 0.7; // parallax depth factor

    return {
        x: Math.random() * w,
        y: startRandomY ? Math.random() * h : -28 - Math.random() * 40,
        radius: isCrystal
            ? (9.5 + Math.random() * 9.5) * depth
            : (3.8 + Math.random() * 3.8) * depth,
        speedY: (22 + Math.random() * 32) * depth,
        swayAmplitude: (16 + Math.random() * 26) * depth,
        swayFrequency: 0.4 + Math.random() * 0.7,
        swayPhase: Math.random() * Math.PI * 2,
        driftX: (Math.random() - 0.5) * 12,
        rotation: Math.random() * Math.PI * 2,
        rotationSpeed: (Math.random() - 0.5) * 0.85,
        baseOpacity: isCrystal
            ? 0.76 + Math.random() * 0.22
            : 0.62 + Math.random() * 0.3,
        shimmerSpeed: 1.2 + Math.random() * 1.8,
        shimmerPhase: Math.random() * Math.PI * 2,
        isCrystal,
        spriteIndex: isCrystal
            ? Math.floor(Math.random() * (ICE_PALETTES.length * 3))
            : Math.floor(Math.random() * ICE_PALETTES.length),
    };
}

function syncFlakeCount(w, h) {
    const target = getTargetFlakeCount(w);
    while (persistedFlakes.length < target) {
        persistedFlakes.push(createFlake(w, h, true));
    }
    if (persistedFlakes.length > target) {
        persistedFlakes.length = target;
    }
}

function resizeCanvas() {
    const canvas = canvasRef.value;
    if (!canvas) return;

    const dpr = Math.min(window.devicePixelRatio || 1, 2);
    width = window.innerWidth;
    height = window.innerHeight;

    canvas.width = Math.floor(width * dpr);
    canvas.height = Math.floor(height * dpr);
    canvas.style.width = `${width}px`;
    canvas.style.height = `${height}px`;

    const ctx = canvas.getContext('2d');
    if (ctx) {
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    }

    syncFlakeCount(width, height);
}

function stopLoop() {
    if (animationFrameId !== null) {
        cancelAnimationFrame(animationFrameId);
        animationFrameId = null;
    }
    lastTimestamp = 0;
}

function clearCanvas() {
    const canvas = canvasRef.value;
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    if (ctx) {
        ctx.clearRect(0, 0, width, height);
    }
}

function renderFrame(timestamp) {
    if (!isFestiveSeason.value || !snowEnabled.value || document.hidden) {
        stopLoop();
        return;
    }

    const canvas = canvasRef.value;
    if (!canvas) {
        stopLoop();
        return;
    }

    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    if (!lastTimestamp) lastTimestamp = timestamp;
    const dt = Math.min((timestamp - lastTimestamp) / 1000, 0.05);
    lastTimestamp = timestamp;

    ctx.clearRect(0, 0, width, height);

    const timeSec = timestamp / 1000;

    for (let i = 0; i < persistedFlakes.length; i++) {
        const f = persistedFlakes[i];

        f.y += f.speedY * dt;
        f.x +=
            (f.driftX +
                Math.sin(timeSec * f.swayFrequency + f.swayPhase) *
                    f.swayAmplitude *
                    0.48) *
            dt;
        f.rotation += f.rotationSpeed * dt;

        // Wrap cleanly around viewport edges
        if (f.y > height + 32) {
            persistedFlakes[i] = createFlake(width, height, false);
            continue;
        }
        if (f.x > width + 32) {
            f.x = -28;
        } else if (f.x < -32) {
            f.x = width + 28;
        }

        const shimmer =
            0.88 + 0.12 * Math.sin(timeSec * f.shimmerSpeed + f.shimmerPhase);
        const drawSize = f.radius * 2.4;

        ctx.save();
        ctx.globalAlpha = Math.min(1, f.baseOpacity * shimmer);
        ctx.translate(f.x, f.y);

        if (f.isCrystal) {
            ctx.rotate(f.rotation);
            const sprite = crystalSprites[f.spriteIndex % crystalSprites.length];
            ctx.drawImage(sprite, -drawSize / 2, -drawSize / 2, drawSize, drawSize);
        } else {
            const sprite = softSprites[f.spriteIndex % softSprites.length];
            ctx.drawImage(sprite, -drawSize / 2, -drawSize / 2, drawSize, drawSize);
        }

        ctx.restore();
    }

    animationFrameId = requestAnimationFrame(renderFrame);
}

function startLoop() {
    if (!isFestiveSeason.value || !snowEnabled.value || document.hidden) return;
    if (animationFrameId !== null) return;
    ensureSpritesReady();
    resizeCanvas();
    lastTimestamp = 0;
    animationFrameId = requestAnimationFrame(renderFrame);
}

function handleVisibilityChange() {
    if (document.hidden) {
        stopLoop();
    } else if (isFestiveSeason.value && snowEnabled.value) {
        startLoop();
    }
}

watch([isFestiveSeason, snowEnabled], ([festive, enabled]) => {
    if (festive && enabled) {
        startLoop();
    } else {
        stopLoop();
        clearCanvas();
    }
});

onMounted(() => {
    ensureSpritesReady();
    window.addEventListener('resize', resizeCanvas, { passive: true });
    document.addEventListener('visibilitychange', handleVisibilityChange);

    if (isFestiveSeason.value && snowEnabled.value) {
        startLoop();
    }
});

onUnmounted(() => {
    stopLoop();
    window.removeEventListener('resize', resizeCanvas);
    document.removeEventListener('visibilitychange', handleVisibilityChange);
});
</script>

<template>
    <Teleport to="body">
        <canvas
            v-if="isFestiveSeason"
            ref="canvasRef"
            aria-hidden="true"
            class="fixed inset-0 z-40 pointer-events-none select-none transition-opacity duration-500"
            :class="snowEnabled ? 'opacity-100' : 'opacity-0'"
        />
    </Teleport>
</template>
