<script setup>
defineProps({
    size: { type: Number, default: 72 },
    label: { type: String, default: '' },
});
</script>

<template>
  <div
    class="loading-mark"
    :style="{ '--mark-size': size + 'px' }"
    :role="label ? 'status' : undefined"
    :aria-label="label || undefined"
  >
    <svg viewBox="0 0 100 100" aria-hidden="true">
      <circle class="mark-track" cx="50" cy="50" r="40" />
      <circle class="mark-arc" cx="50" cy="50" r="40" />
      <circle class="mark-arc mark-arc--inner" cx="50" cy="50" r="30" />
    </svg>

    <span class="material-symbols-outlined mark-icon" aria-hidden="true">build</span>

    <div class="mark-bars" aria-hidden="true">
      <i></i><i></i><i></i>
    </div>
  </div>
</template>

<style scoped>
.loading-mark {
  position: relative;
  display: grid;
  place-items: center;
  width: var(--mark-size);
  height: var(--mark-size);
}

.loading-mark svg {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  overflow: visible;
}

.mark-track,
.mark-arc {
  fill: none;
  stroke-width: 4;
}

.mark-track {
  stroke: var(--border);
}

.mark-arc {
  stroke: var(--accent-strong);
  stroke-linecap: round;
  stroke-dasharray: 64 200;
  transform-origin: 50px 50px;
  animation: mark-orbit 1.4s linear infinite;
}

.mark-arc--inner {
  stroke: var(--accent);
  stroke-width: 3;
  stroke-dasharray: 28 190;
  animation: mark-orbit 2.2s linear infinite reverse;
}

.mark-icon {
  color: var(--accent-strong);
  font-size: calc(var(--mark-size) * 0.34);
  line-height: 1;
}

.mark-bars {
  position: absolute;
  bottom: -18px;
  display: flex;
  gap: 4px;
}

.mark-bars i {
  display: block;
  width: 18px;
  height: 3px;
  border-radius: 999px;
  background: var(--accent);
  opacity: 0.35;
  animation: mark-pulse 1.2s ease-in-out infinite;
}

.mark-bars i:nth-child(2) { animation-delay: 0.15s; }
.mark-bars i:nth-child(3) { animation-delay: 0.3s; }

@keyframes mark-orbit {
  to { transform: rotate(360deg); }
}

@keyframes mark-pulse {
  0%, 100% { opacity: 0.25; transform: scaleX(0.7); }
  50% { opacity: 1; transform: scaleX(1); }
}

@media (prefers-reduced-motion: reduce) {
  .mark-arc,
  .mark-arc--inner,
  .mark-bars i {
    animation: none;
  }

  .mark-arc {
    stroke-dasharray: 90 200;
  }

  .mark-bars i {
    opacity: 0.8;
  }
}
</style>
