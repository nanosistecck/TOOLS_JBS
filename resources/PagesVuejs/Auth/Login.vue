<template>
<AppHead title="Login" />
<div class="login-page">
  <div class="login-card glass-panel">
    <div class="login-brand">
      <LogoInicial />
      <p class="login-tagline">Acesse suas ferramentas e documentos.</p>
    </div>

    <button @click="loginWithGoogle" class="btn-docs google-btn" type="button">
      <img src="https://developers.google.com/identity/images/g-logo.png" alt="" width="20" />
      Entrar com Google
    </button>

    <hr class="login-divider" />

    <div v-if="status" :class="['docs-alert', status === 'success' ? 'docs-alert--success' : 'docs-alert--error']" role="alert">
      <div v-html="message"></div>
    </div>

    <form @submit.prevent="submitLogin">
      <div class="login-field">
        <label class="visually-hidden" for="email">Email</label>
        <span class="login-icon" aria-hidden="true"><i class="bi bi-person"></i></span>
        <input id="email" v-model="form.email" type="email" class="form-control" placeholder="Email" autocomplete="username" required />
      </div>

      <div class="login-field">
        <label class="visually-hidden" for="password">Senha</label>
        <span class="login-icon" aria-hidden="true"><i class="bi bi-lock"></i></span>
        <input
          id="password"
          :type="showPassword ? 'text' : 'password'"
          v-model="form.password"
          class="form-control"
          placeholder="Senha"
          minlength="8"
          autocomplete="current-password"
          title="A senha deve ter no mínimo 8 caracteres"
          required
        />
        <button class="password-toggle" type="button" :aria-label="showPassword ? 'Ocultar senha' : 'Mostrar senha'" @click="togglePassword">
          <i :class="showPassword ? 'bi bi-eye-slash' : 'bi bi-eye'" aria-hidden="true"></i>
        </button>
      </div>

      <div class="form-check login-check">
        <input v-model="form.remember" class="form-check-input" type="checkbox" id="rememberMe">
        <label class="form-check-label" for="rememberMe">Manter-me conectado</label>
      </div>

      <button type="submit" class="btn-docs btn-docs--primary login-submit">Entrar</button>
    </form>

    <div class="login-links">
      <Link :href="route('password.request')">Esqueci minha senha</Link>
      <span aria-hidden="true">|</span>
      <Link :href="route('register')">Criar conta</Link>
    </div>
    <p class="text-center mt-3 mb-0"><a :href="route('site.about')">Sobre o Tools Forms</a></p>
  </div>
</div>
</template>

<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';

const props = defineProps({
    status: String,
    message: String,
});

const showPassword = ref(false);

const togglePassword = () => {
  showPassword.value = !showPassword.value;
};

const form = ref({
  email: '',
  password: '',
  remember: false,
});

const submitLogin = () => {
  router.post('/login', form.value);
};

const loginWithGoogle = () => {
  window.location.href = '/auth/google';
};
</script>

<style scoped src="../../css/Componentes/auth.css"></style>
