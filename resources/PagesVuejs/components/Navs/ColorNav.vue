<template>
    <div></div>
</template>

<script setup>
import { computed, watchEffect } from 'vue';
import { useTheme } from '@PagesVuejs/composables/useTheme.js';

const props = defineProps(['color']);
const { theme } = useTheme();

const themeColor = computed(() =>
    theme.value === 'dark' ? '#0b1220' : '#ffffff'
);

// Função para alterar a cor do navegador
const setThemeColor = (color) => {
  const metaTag = document.querySelector('meta[name="theme-color"]');
  if (metaTag) {
    metaTag.setAttribute("content", color);
  } else {
    console.warn("Meta tag 'theme-color' não encontrada.");
  }
};

// Sem cor explícita, acompanha o tema (evita sobrescrever o bootstrap do tema).
watchEffect(() => {
  setThemeColor(props.color || themeColor.value);
});
</script>
