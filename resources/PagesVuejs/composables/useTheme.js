import { ref } from 'vue';

const STORAGE_KEY = 'tocare.theme';

// Estado único no módulo: todos os consumidores veem o mesmo tema.
const theme = ref(document.documentElement.dataset.theme || 'light');

function apply(value) {
    document.documentElement.dataset.theme = value;

    const meta = document.querySelector('meta[name="theme-color"]');
    if (meta) {
        meta.setAttribute('content', value === 'dark' ? '#0b1220' : '#ffffff');
    }
}

function setTheme(value) {
    if (value !== 'light' && value !== 'dark') {
        return;
    }

    theme.value = value;
    apply(value);

    // localStorage pode ser bloqueado (modo privado, quota); o tema ainda funciona na sessão.
    try {
        localStorage.setItem(STORAGE_KEY, value);
    } catch (e) {
        /* preferência não persistida */
    }
}

function toggleTheme() {
    setTheme(theme.value === 'dark' ? 'light' : 'dark');
}

export function useTheme() {
    return { theme, setTheme, toggleTheme };
}
