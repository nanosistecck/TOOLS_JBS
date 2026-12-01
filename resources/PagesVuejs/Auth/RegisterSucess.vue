<template>
  <AppHead title="Cadastro realizado com sucesso" />
  <div class="login-page">
    <div class="login-card glass-panel">
      <div class="login-brand">
        <LogoInicial />
        <p class="login-tagline">Sua conta está pronta para acessar as ferramentas e documentos.</p>
      </div>
      <h1 class="h5 mb-4">Cadastro realizado com sucesso!</h1>
      <Link :href="route('index.home')" class="btn-docs btn-docs--primary login-submit">Acessar ferramentas</Link>
      <div class="login-links">
        <a :href="route('site.about')">Sobre o Tools Forms</a>
      </div>
    </div>
  </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<style scoped src="../../css/Componentes/auth.css"></style>
