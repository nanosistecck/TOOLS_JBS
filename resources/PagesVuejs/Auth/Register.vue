<template>
  <AppHead title="Cadastrar nova conta" />
  <div class="login-page">
    <div class="login-card glass-panel">
      <div class="login-brand">
        <LogoInicial />
        <p class="login-tagline">Crie sua conta para acessar as ferramentas e documentos.</p>
      </div>
      <button @click="loginWithGoogle" class="btn-docs google-btn" type="button">
        <img src="https://developers.google.com/identity/images/g-logo.png" alt="" width="20" />
        Cadastrar com Google
      </button>
      <hr class="login-divider" />
      <div v-if="status" :class="['docs-alert', status === 'success' ? 'docs-alert--success' : 'docs-alert--error']" role="alert">
        <div v-html="message"></div>
      </div>
      <div v-if="aviso" class="docs-alert docs-alert--error" role="alert">{{ aviso }}</div>
      <div v-if="Object.keys(form.errors).length" class="docs-alert docs-alert--error" role="alert">
        <div v-for="(error, field) in form.errors" :key="field">{{ error }}</div>
      </div>
      <form @submit.prevent="submitLogin">
      <div class="login-field">
        <label class="visually-hidden" for="register-name">Seu nome</label>
        <span class="login-icon" aria-hidden="true"><i class="bi bi-person"></i></span>
        <input id="register-name" v-model="form.name" type="text" class="form-control" placeholder="Seu nome" autocomplete="name" required />
      </div>
      <div class="login-field">
        <label class="visually-hidden" for="register-email">Email</label>
        <span class="login-icon" aria-hidden="true"><i class="bi bi-envelope"></i></span>
        <input id="register-email" v-model="form.email" type="email" class="form-control" placeholder="Email" autocomplete="email" @blur="validarEmail" required />
      </div>
      <div class="login-field">
        <label class="visually-hidden" for="register-password">Senha</label>
        <span class="login-icon" aria-hidden="true"><i class="bi bi-lock"></i></span>
        <input id="register-password" v-model="form.password" :type="showPassword ? 'text' : 'password'" class="form-control" placeholder="Senha" autocomplete="new-password" minlength="8" title="A senha deve ter no mínimo 8 caracteres" required />
        <button class="password-toggle" type="button" :aria-label="showPassword ? 'Ocultar senha' : 'Mostrar senha'" @click="togglePassword">
          <i :class="showPassword ? 'bi bi-eye-slash' : 'bi bi-eye'" aria-hidden="true"></i>
        </button>
      </div>
      <div class="login-field">
        <label class="visually-hidden" for="register-password_confirmation">Confirme a senha</label>
        <span class="login-icon" aria-hidden="true"><i class="bi bi-lock"></i></span>
        <input id="register-password_confirmation" v-model="form.password_confirmation" :type="showPassword_confirmation ? 'text' : 'password'" class="form-control" placeholder="Confirme a senha" autocomplete="new-password" minlength="8" title="A senha deve ter no mínimo 8 caracteres" required />
        <button class="password-toggle" type="button" :aria-label="showPassword_confirmation ? 'Ocultar confirmação de senha' : 'Mostrar confirmação de senha'" @click="togglepassword_confirmation">
          <i :class="showPassword_confirmation ? 'bi bi-eye-slash' : 'bi bi-eye'" aria-hidden="true"></i>
        </button>
      </div>
        <button type="submit" class="btn-docs btn-docs--primary login-submit" :disabled="form.processing">{{ form.processing ? 'Criando conta…' : 'Criar conta' }}</button>
      </form>
      <div class="login-links">
        <Link :href="route('login')">Voltar para o login</Link>
        <span aria-hidden="true">|</span>
        <Link :href="route('password.request')">Esqueci minha senha</Link>
      </div>
      <p class="text-center mt-3 mb-0"><a :href="route('site.about')">Sobre o Tools Forms</a></p>
    </div>
  </div>
</template>

<script setup>
import { ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
    status: String, // "success" ou "error"
    message: String // Texto da mensagem
});

// Formulário usando useForm do Inertia.js
const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '', // Laravel espera esse campo para confirmar a senha
});


const showPassword = ref(false);
const showPassword_confirmation = ref(false);

const togglePassword = () => {
  showPassword.value = !showPassword.value;
};

const togglepassword_confirmation = () => {
  showPassword_confirmation.value = !showPassword_confirmation.value;
};


const aviso = ref(null); // Armazena a mensagem de erro

const validarEmail = () => {
  const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/; // Expressão regular para validar e-mails

  if (!emailRegex.test(form.email)) {
    aviso.value = 'Por favor, insira um e-mail válido.';
  } else {
    aviso.value = '';
  }
};

// Observa mudanças na senha para validar automaticamente
watch([() => form.password, () => form.password_confirmation], () => {
    if (form.password.length < 8){
        aviso.value = 'A senha deve ser no minimo 8 caracteres.';
    }else
    if (form.password !== form.password_confirmation) {
        aviso.value = 'As senhas devem ser iguais!';
    } else {
        aviso.value = null; // Remove o aviso se as senhas forem iguais
    }
});

// Função para validar e enviar o formulário
const submitLogin = () => {
    if (aviso.value) return; // Impede o envio caso as senhas estejam erradas

    form.post('/register', {
            preserveScroll: true,
            onSuccess: (response) => {
                //
            },
            onError: (errors) => {
                //
            }
        });
};

// Função para login com Google
const loginWithGoogle = () => {
    window.location.href = '/auth/google';
};
</script>

<style scoped src="../../css/Componentes/auth.css"></style>
