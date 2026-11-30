<script>
let confirmDialogSequence = 0;
</script>

<script setup>
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';

const props = defineProps({
    open: { type: Boolean, default: false },
    title: { type: String, default: 'Confirmar ação' },
    message: { type: String, default: '' },
    confirmLabel: { type: String, default: 'Excluir' },
    cancelLabel: { type: String, default: 'Cancelar' },
    busy: { type: Boolean, default: false },
});

const emit = defineEmits(['confirm', 'close']);

const instance = `confirm-dialog-${++confirmDialogSequence}`;
const titleId = `${instance}-title`;
const descriptionId = `${instance}-description`;

const cancelButton = ref(null);
const confirmButton = ref(null);

let previousOverflow = '';
let previouslyFocused = null;

const close = () => {
    if (!props.busy) {
        emit('close');
    }
};

const handleKeydown = (event) => {
    if (event.key === 'Escape') {
        event.preventDefault();
        close();
        return;
    }

    if (event.key !== 'Tab') return;

    const focusable = [cancelButton.value, confirmButton.value].filter(Boolean);
    if (!focusable.length) return;

    const first = focusable[0];
    const last = focusable[focusable.length - 1];

    if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
    }
};

watch(() => props.open, async (opened) => {
    if (opened) {
        previouslyFocused = document.activeElement;
        previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        document.addEventListener('keydown', handleKeydown);
        await nextTick();
        cancelButton.value?.focus();
    } else {
        document.body.style.overflow = previousOverflow;
        document.removeEventListener('keydown', handleKeydown);
        previouslyFocused?.focus?.();
    }
});

onBeforeUnmount(() => {
    document.body.style.overflow = previousOverflow;
    document.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
<Teleport to="body">
    <div v-if="open" class="confirm-overlay" @click.self="close">
        <div
            class="confirm-panel"
            role="dialog"
            aria-modal="true"
            :aria-labelledby="titleId"
            :aria-describedby="descriptionId"
        >
            <span class="material-symbols-outlined confirm-icon" aria-hidden="true">warning</span>
            <h2 :id="titleId" class="confirm-title">{{ title }}</h2>
            <p :id="descriptionId" class="confirm-message">{{ message }}</p>

            <div class="confirm-actions">
                <button
                    ref="cancelButton"
                    type="button"
                    class="confirm-btn confirm-btn--cancel"
                    :disabled="busy"
                    @click="close"
                >{{ cancelLabel }}</button>
                <button
                    ref="confirmButton"
                    type="button"
                    class="confirm-btn confirm-btn--danger"
                    :disabled="busy"
                    @click="emit('confirm')"
                >{{ busy ? 'Excluindo…' : confirmLabel }}</button>
            </div>
        </div>
    </div>
</Teleport>
</template>

<style scoped>
.confirm-overlay {
    position: fixed;
    inset: 0;
    z-index: 2000;
    display: grid;
    place-items: center;
    padding: 20px;
    background: rgba(9, 20, 38, 0.46);
    -webkit-backdrop-filter: blur(10px);
    backdrop-filter: blur(10px);
    animation: confirm-fade 160ms ease-out;
}

.confirm-panel {
    width: min(100%, 420px);
    padding: 28px;
    border: 1px solid var(--border);
    border-radius: calc(var(--radius) + 4px);
    background: var(--surface-glass);
    box-shadow: var(--shadow);
    color: var(--text);
    text-align: center;
    -webkit-backdrop-filter: blur(var(--glass-blur));
    backdrop-filter: blur(var(--glass-blur));
    animation: confirm-rise 180ms ease-out;
}

.confirm-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 48px;
    height: 48px;
    margin-bottom: 12px;
    border: 1px solid var(--border);
    border-radius: 14px;
    background: var(--surface-raised);
    color: var(--error);
    font-size: 26px;
}

.confirm-title {
    margin: 0 0 8px;
    font-size: 1.125rem;
    font-weight: 700;
    line-height: 1.3;
    color: var(--text);
}

.confirm-message {
    margin: 0 0 24px;
    font-size: 0.9rem;
    line-height: 1.5;
    color: var(--text);
    overflow-wrap: anywhere;
}

.confirm-actions {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 10px;
}

.confirm-btn {
    min-height: 44px;
    min-width: 116px;
    padding: 0 18px;
    border: 1px solid var(--border);
    border-radius: 10px;
    background: var(--surface-raised);
    color: var(--text);
    font-size: 0.9rem;
    font-weight: 600;
    cursor: pointer;
    transition: background 160ms ease, border-color 160ms ease, transform 160ms ease;
}

.confirm-btn:hover:not(:disabled) {
    border-color: var(--accent-strong);
    transform: translateY(-1px);
}

.confirm-btn:focus-visible {
    outline: 2px solid var(--focus);
    outline-offset: 3px;
}

.confirm-btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.confirm-btn--danger {
    border-color: var(--error);
    background: var(--error);
    color: var(--on-accent);
}

.confirm-btn--danger:hover:not(:disabled) {
    border-color: var(--error);
    background: var(--error);
}

@supports not ((backdrop-filter: blur(1px)) or (-webkit-backdrop-filter: blur(1px))) {
    .confirm-overlay { background: rgba(9, 20, 38, 0.88); }
    .confirm-panel { background: var(--surface-raised); }
}

@keyframes confirm-fade {
    from { opacity: 0; }
    to { opacity: 1; }
}

@keyframes confirm-rise {
    from { opacity: 0; transform: translateY(8px) scale(0.98); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}

@media (prefers-reduced-motion: reduce) {
    .confirm-overlay,
    .confirm-panel { animation: none; }
    .confirm-btn { transition: none; }
    .confirm-btn:hover:not(:disabled) { transform: none; }
}

@media (max-width: 575.98px) {
    .confirm-overlay { padding: 14px; }
    .confirm-panel { padding: 22px 18px; }
    .confirm-actions { flex-direction: column-reverse; }
    .confirm-btn { width: 100%; }
}
</style>
