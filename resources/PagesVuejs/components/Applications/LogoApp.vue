<template>
    <div :style="{ color: color || '#ffffff' }" class="app-logo">
        {{ appName ? "Tools Forms PRO" : "Tools Forms" }}
    </div>
    </template>

<style scoped>
.app-logo {
    font-size: 1rem;
    font-weight: bold;
}
</style>

<script setup>
import { ref } from 'vue';

// 1. Definição das Props
defineProps({
    color: {
        type: String,
        default: '#ffffff' // Define branco como cor padrão
    }
});

// 2. Acesso à Variável de Ambiente (Ajuste conforme seu setup)

// --- OPÇÃO A: Se você renomeou no .env para VITE_APP_NAME (RECOMENDADO) ---
// const appName = ref(import.meta.env.VITE_APP_NAME);

// --- OPÇÃO B: Se você conseguiu configurar o Vite para expor APP_NAME (APP_NAME) ---
const appName = ref(import.meta.env.VITE_APP_NAME);

// 3. Se as opções acima falharem, use o método de configuração 'define' do Vite, 
//    e acesse a variável globalmente definida (ex: se definida como '__APP_NAME__'):
// const appName = ref(__APP_NAME__);

</script>