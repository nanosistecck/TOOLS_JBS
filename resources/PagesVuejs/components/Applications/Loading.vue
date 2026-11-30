<template>
  <div v-if="carregamento.isLoading">
    <div class="loading-overlay">
      <div class="loading-panel glass-panel">
        <LoadingMark :size="84" label="Preparando ferramentas" />
        <p class="loading-text">Preparando ferramentas…</p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import LoadingMark from './LoadingMark.vue';

const carregamento = reactive({ isLoading: false });
const showLoading = () => { carregamento.isLoading = true; };
const hideLoading = () => { carregamento.isLoading = false; };

router.on('start', showLoading);
router.on('finish', hideLoading);
</script>

<style scoped>
.loading-overlay {
  position: fixed;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 24px;
  background: var(--surface-glass);
  backdrop-filter: blur(14px);
  -webkit-backdrop-filter: blur(14px);
  z-index: 9999;
}

.loading-panel {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 32px;
  padding: 32px 40px;
  text-align: center;
}

.loading-text {
  margin: 0;
  color: var(--text-muted);
  font-size: 0.875rem;
  font-weight: 600;
  letter-spacing: 0.01em;
}

@media (prefers-reduced-motion: reduce) {
  .loading-overlay {
    backdrop-filter: none;
    -webkit-backdrop-filter: none;
    background: var(--surface);
  }
}
</style>
