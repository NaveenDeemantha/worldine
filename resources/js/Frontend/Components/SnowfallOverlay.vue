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

// Icy-blue & frost palette tuned for visibility on both white and photo/dark backgrounds
const ICE_COLORS = [
    { stroke: 'rgba(56, 189, 248, 0.85)', core: 'rgba(224, 242, 254, 0.95)', glow: 'rgba(56, 189, 248, 0.45)' }, // Sky frost
    { stroke: 'rgba(96, 165, 250, 0.82)', core: 'rgba(239, 246, 255, 0.95)', glow: 'rgba(96, 165, 250, 0.40)' }, // Icy blue
    { stroke: 'rgba(43, 112, 180, 0.72)', core: 'rgba(186, 230, 253, 0.90)', glow: 'rgba(125, 211, 252, 0.42)' }, // Brand ice blue
    { stroke: 'rgba(125, 211, 252, 0.88)', core: 'rgba(255, 255, 255, 0.96)', glow: 'rgba(56, 189, 248, 0.45)' }, // Bright glacier
];

function getTargetFlakeCount(viewportWidth) {
    if (viewportWidth < 640) return 22;
    if (viewportWidth < 1024) return 32;
    return 44;
}

function createFlake(w, h, startRandomY = true) {
    const isCrystal = Math.random() < 0.48;
    const palette = ICE_COLORS[Math.floor(Math.random() * ICE_COLORS.length)];
    const depth = 0.55 + Math.random() * 0.75; // parallax depth factor

    return {
        x: Math.random() * w,
        y: startRandomY ? Math.random() * h : -14 - Math.random() * 30,
        radius: isCrystal
            ? (4.2 + Math.random() * 4.8) * depth
            : (1.8 + Math.random() * 2.8) * depth,
        speedY: (20 + Math.random() * 30) * depth,
        swayAmplitude: (12 + Math.random() * 22) * depth,
        swayFrequency: 0.45 + Math.random() * 0.75,
        swayPhase: Math.random() * Math.PI * 2,
        driftX: (Math.random() - 0.5) * 10,
        rotation: Math.random() * Math.PI * 2,
        rotationSpeed: (Math.random() - 0.5) * 0.75,
        opacity: isCrystal
            ? 0.45 + Math.random() * 0.42
            : 0.35 + Math.random() * 0.45,
        isCrystal,
        palette,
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

function drawCrystal(ctx, flake) {
    const r = flake.radius;
    const branchLen = r * 0.36;
    const branchPos = r * 0.6;

    ctx.save();
    ctx.translate(flake.x, flake.y);
    ctx.rotate(flake.rotation);
    ctx.globalAlpha = flake.opacity;
    ctx.strokeStyle = flake.palette.stroke;
    ctx.lineWidth = Math.max(0.85, r * 0.14);
    ctx.lineCap = 'round';
    ctx.shadowColor = flake.palette.glow;
    ctx.shadowBlur = 4;

    ctx.beginPath();
    for (let i = 0; i < 6; i++) {
        const angle = (i * Math.PI) / 3;
        const cos = Math.cos(angle);
        const sin = Math.sin(angle);

        // Main spoke
        ctx.moveTo(0, 0);
        ctx.lineTo(cos * r, sin * r);

        // Delicate V-branches near the tip
        const bx = cos * branchPos;
        const by = sin * branchPos;

        const leftAngle = angle - Math.PI / 5;
        const rightAngle = angle + Math.PI / 5;

        ctx.moveTo(bx, by);
        ctx.lineTo(bx + Math.cos(leftAngle) * branchLen, by + Math.sin(leftAngle) * branchLen);

        ctx.moveTo(bx, by);
        ctx.lineTo(bx + Math.cos(rightAngle) * branchLen, by + Math.sin(rightAngle) * branchLen);
    }
    ctx.stroke();

    // Subtle crisp white/ice center glint
    ctx.fillStyle = flake.palette.core;
    ctx.beginPath();
    ctx.arc(0, 0, Math.max(0.9, r * 0.16), 0, Math.PI * 2);
    ctx.fill();

    ctx.restore();
}

function drawSoftFlake(ctx, flake) {
    const r = flake.radius;
    ctx.save();
    ctx.globalAlpha = flake.opacity;

    const grad = ctx.createRadialGradient(
        flake.x,
        flake.y,
        0,
        flake.x,
        flake.y,
        r * 1.4
    );
    grad.addColorStop(0, flake.palette.core);
    grad.addColorStop(0.45, flake.palette.stroke);
    grad.addColorStop(1, 'rgba(186, 230, 253, 0)');

    ctx.fillStyle = grad;
    ctx.beginPath();
    ctx.arc(flake.x, flake.y, r * 1.4, 0, Math.PI * 2);
    ctx.fill();
    ctx.restore();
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
    const dt = Math.min((timestamp - lastTimestamp) / 1000, 0.05); // clamp delta for smooth tab resume
    lastTimestamp = timestamp;

    ctx.clearRect(0, 0, width, height);

    const timeSec = timestamp / 1000;

    for (let i = 0; i < persistedFlakes.length; i++) {
        const f = persistedFlakes[i];

        f.y += f.speedY * dt;
        f.x += (f.driftX + Math.sin(timeSec * f.swayFrequency + f.swayPhase) * f.swayAmplitude * 0.45) * dt;
        f.rotation += f.rotationSpeed * dt;

        // Wrap cleanly around viewport edges
        if (f.y > height + 18) {
            persistedFlakes[i] = createFlake(width, height, false);
            continue;
        }
        if (f.x > width + 18) {
            f.x = -16;
        } else if (f.x < -18) {
            f.x = width + 16;
        }

        if (f.isCrystal) {
            drawCrystal(ctx, f);
        } else {
            drawSoftFlake(ctx, f);
        }
    }

    animationFrameId = requestAnimationFrame(renderFrame);
}

function startLoop() {
    if (!isFestiveSeason.value || !snowEnabled.value || document.hidden) return;
    if (animationFrameId !== null) return;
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

watch(
    [isFestiveSeason, snowEnabled],
    ([festive, enabled]) => {
        if (festive && enabled) {
            startLoop();
        } else {
            stopLoop();
            clearCanvas();
        }
    }
);

onMounted(() => {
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
