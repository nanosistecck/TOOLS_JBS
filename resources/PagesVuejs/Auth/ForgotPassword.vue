<template>
  <AppHead title="Recuperar senha" />
  <div class="login-page">
    <div class="login-card glass-panel">
      <div class="login-brand">
        <LogoInicial />
        <p class="login-tagline">Digite seu e-mail para receber um link de redefinição de senha.</p>
      </div>
      <div v-if="status" :class="['docs-alert', status === 'success' ? 'docs-alert--success' : 'docs-alert--error']" role="alert">
        <div v-html="message"></div>
      </div>
      <form @submit.prevent="submitForgotPassword">
        <div class="login-field">
          <label class="visually-hidden" for="forgot-email">Email</label>
          <span class="login-icon" aria-hidden="true"><i class="bi bi-envelope"></i></span>
          <input id="forgot-email" v-model="form.email" class="form-control" name="email" type="email" placeholder="Email" autocomplete="email" :aria-invalid="!!form.errors.email" :aria-describedby="form.errors.email ? 'forgot-email-error' : undefined" required />
        </div>
        <div v-if="form.errors.email" id="forgot-email-error" class="docs-alert docs-alert--error" role="alert">{{ form.errors.email }}</div>
        <button type="submit" class="btn-docs btn-docs--primary login-submit" :disabled="form.processing">{{ form.processing ? 'Enviando…' : 'Enviar link' }}</button>
      </form>
      <div class="login-links">
        <Link :href="route('login')">Voltar para o login</Link>
        <span aria-hidden="true">|</span>
        <Link :href="route('register')">Criar conta</Link>
      </div>
      <p class="text-center mt-3 mb-0"><a :href="route('site.about')">Sobre o Tools Forms</a></p>
    </div>
  </div>
</template>

<script setup>
import { useForm } from '@inertiajs/vue3';

defineProps({ status: String, message: String });
const form = useForm({ email: '' });
const submitForgotPassword = () => {
  form.post('/forgot-password');
};
</script>

<style scoped src="../../css/Componentes/auth.css"></style>
