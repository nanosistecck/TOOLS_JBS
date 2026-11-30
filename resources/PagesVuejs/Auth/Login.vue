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

<style scoped>
.login-page {
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 100vh;
  padding: 24px 16px;
  color: var(--text);
  background:
    radial-gradient(900px 420px at 12% 0%, rgba(0, 80, 160, 0.18), transparent 60%),
    radial-gradient(800px 420px at 92% 100%, rgba(0, 80, 160, 0.12), transparent 60%),
    var(--surface);
}

.login-card {
  width: 100%;
  max-width: 420px;
  padding: 32px;
  text-align: center;
}

.login-brand {
  margin-bottom: 24px;
}

.login-card :deep(.app-logo) {
  color: var(--text) !important;
  font-size: 1.75rem;
  letter-spacing: -0.02em;
}

.login-tagline {
  margin: 6px 0 0;
  color: var(--text-muted);
  font-size: 0.875rem;
}

.btn-docs {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  min-height: 44px;
  padding: 0 16px;
  border: 1px solid var(--border);
  border-radius: 10px;
  background: transparent;
  color: var(--text);
  font-size: 0.9375rem;
  font-weight: 600;
  text-decoration: none;
  cursor: pointer;
  transition: background 160ms ease, border-color 160ms ease, transform 160ms ease;
}

.btn-docs:hover {
  background: var(--surface-glass);
  border-color: var(--accent-strong);
  transform: translateY(-1px);
}

.btn-docs:focus-visible,
.password-toggle:focus-visible {
  outline: 2px solid var(--focus);
  outline-offset: 3px;
}

.btn-docs--primary {
  background: var(--accent);
  border-color: var(--accent);
  color: var(--on-accent);
}

.btn-docs--primary:hover {
  background: var(--accent-strong);
  border-color: var(--accent-strong);
}

.google-btn {
  width: 100%;
}

.google-btn img {
  width: 20px;
  height: 20px;
}

.login-divider {
  margin: 20px 0;
  border: 0;
  border-top: 1px solid var(--border);
}

.docs-alert {
  margin-bottom: 16px;
  padding: 12px 16px;
  border: 1px solid var(--border);
  border-left: 3px solid var(--accent);
  border-radius: 10px;
  background: var(--surface-glass);
  color: var(--text);
  font-size: 0.875rem;
  text-align: left;
}

.docs-alert--success {
  border-left-color: var(--accent-strong);
}

.docs-alert--error {
  border-left-color: var(--error);
  color: var(--error);
}

.login-field {
  position: relative;
  margin-bottom: 14px;
}

.login-field .form-control {
  width: 100%;
  min-height: 48px;
  padding: 0 44px;
  border: 1px solid var(--border);
  border-radius: 10px;
  background: var(--surface-raised);
  color: var(--text);
  font-size: 0.95rem;
  text-align: left;
}

.login-field .form-control::placeholder {
  color: var(--text-muted);
  opacity: 0.8;
}

.login-field .form-control:focus {
  border-color: var(--accent-strong);
  box-shadow: 0 0 0 3px var(--surface-glass);
  color: var(--text);
}

.login-field .form-control:focus-visible {
  outline: 2px solid var(--focus);
  outline-offset: 2px;
}

.login-icon {
  position: absolute;
  top: 50%;
  left: 14px;
  transform: translateY(-50%);
  color: var(--text-muted);
  pointer-events: none;
}

.password-toggle {
  position: absolute;
  top: 50%;
  right: 10px;
  transform: translateY(-50%);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  padding: 0;
  border: 0;
  border-radius: 8px;
  background: transparent;
  color: var(--text-muted);
  cursor: pointer;
}

.login-check {
  margin: 4px 0 18px;
  text-align: left;
  font-size: 0.875rem;
  color: var(--text-muted);
}

.login-check .form-check-input {
  border-color: var(--border);
  background-color: var(--surface-raised);
}

.login-check .form-check-input:checked {
  background-color: var(--accent);
  border-color: var(--accent);
}

.login-submit {
  width: 100%;
  min-height: 48px;
  font-size: 1rem;
}

.login-links {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: center;
  gap: 8px;
  margin-top: 18px;
  font-size: 0.875rem;
}

.login-links a {
  color: var(--accent-strong);
  text-decoration: none;
}

.login-links a:hover {
  text-decoration: underline;
}

@media (max-width: 575.98px) {
  .login-page { padding: 16px; }
  .login-card { padding: 24px 20px; }
}
</style>
