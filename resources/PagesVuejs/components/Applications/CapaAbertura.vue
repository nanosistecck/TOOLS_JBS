<script setup>
import { onMounted, ref } from 'vue';
import LoadingMark from './LoadingMark.vue';

const props = defineProps({
  type: String,
  segundos: [String, Number],
});

const typeAmostra = props.type || 'OnLoad';
const sgds = parseInt(props.segundos) || 3000;
const isLoading = ref(true);

onMounted(async () => {
  const jaViuCapa = sessionStorage.getItem('jaViuCapa');

  if (jaViuCapa) {
    isLoading.value = false;
    return;
  }

  sessionStorage.setItem('jaViuCapa', 'true');

  if (typeAmostra === 'time') {
    setTimeout(() => {
      isLoading.value = false;
    }, sgds);
  } else {
    await Promise.resolve();
    isLoading.value = false;
  }
});
</script>

<template>
  <transition name="fade">
    <div v-if="isLoading" class="splash">
      <div class="splash-grid" aria-hidden="true"></div>
      <div class="splash-content glass-panel">
        <LoadingMark :size="112" label="Carregando Tools Forms" />
        <p class="splash-title">Tools Forms</p>
        <p class="splash-subtitle">Preparando ferramentas…</p>
      </div>
    </div>
  </transition>
</template>

<style scoped>
.splash {
  position: fixed;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 24px;
  overflow: hidden;
  background:
    radial-gradient(900px 420px at 15% 0%, rgba(0, 80, 160, 0.18), transparent 60%),
    var(--surface);
  color: var(--text);
  z-index: 9999;
}

.splash-grid {
  position: absolute;
  inset: 0;
  background-image:
    linear-gradient(var(--border) 1px, transparent 1px),
    linear-gradient(90deg, var(--border) 1px, transparent 1px);
  background-size: 48px 48px;
  opacity: 0.35;
  mask-image: radial-gradient(circle at center, #000 0%, transparent 70%);
  -webkit-mask-image: radial-gradient(circle at center, #000 0%, transparent 70%);
  pointer-events: none;
}

.splash-content {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 38px;
  padding: 44px 56px;
  text-align: center;
}

.splash-title {
  margin: 0;
  font-size: 1.5rem;
  font-weight: 700;
  letter-spacing: -0.02em;
  color: var(--text);
}

.splash-subtitle {
  margin: -28px 0 0;
  color: var(--text-muted);
  font-size: 0.875rem;
}

.fade-enter-active,
.fade-leave-active {
  transition: opacity 300ms ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}

@media (prefers-reduced-motion: reduce) {
  .fade-enter-active,
  .fade-leave-active {
    transition: none;
  }
}
</style>
