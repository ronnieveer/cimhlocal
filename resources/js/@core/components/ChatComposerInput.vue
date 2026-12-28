<script setup>
import { computed, nextTick, ref } from 'vue'

const props = defineProps({
  modelValue: { type: String, default: '' },
  placeholder: { type: String, default: 'Type your message...' },
  disabled: { type: Boolean, default: false },
  loading: { type: Boolean, default: false },
  canSend: { type: Boolean, default: true },
  rows: { type: [Number, String], default: 1 },
  maxRows: { type: [Number, String], default: 4 },
})

const emit = defineEmits([
  'update:modelValue',
  'submit',
  'click',
  'focus',
  'blur',
  'input',
  'keyup',
  'keydown',
])

const inputRef = ref(null)
const inputHighlighted = ref(false)

const localValue = computed({
  get: () => props.modelValue,
  set: value => emit('update:modelValue', value),
})

const textareaElement = () => inputRef.value?.$el?.querySelector?.('textarea') || inputRef.value?.$el || null

const focus = async () => {
  if (props.disabled || props.loading)
    return

  inputHighlighted.value = true

  await nextTick()

  const element = textareaElement()

  element?.focus?.()

  const caret = element?.value?.length ?? 0

  element?.setSelectionRange?.(caret, caret)
}

const onFocus = event => {
  inputHighlighted.value = true
  emit('focus', event)
}

const onBlur = event => {
  inputHighlighted.value = false
  emit('blur', event)
}

defineExpose({ focus, textareaElement })
</script>

<template>
  <div
    class="chat-composer-input"
    :class="{ 'is-highlighted': inputHighlighted }"
  >
    <VTextarea
      ref="inputRef"
      v-model="localValue"
      variant="outlined"
      density="comfortable"
      class="chat-composer-field"
      :placeholder="props.placeholder"
      :rows="props.rows"
      :max-rows="props.maxRows"
      auto-grow
      hide-details
      :disabled="props.disabled || props.loading"
      @click="event => emit('click', event)"
      @focus="onFocus"
      @blur="onBlur"
      @input="event => emit('input', event)"
      @keyup="event => emit('keyup', event)"
      @keydown="event => emit('keydown', event)"
    >
      <template #prepend-inner>
        <div class="d-flex align-center">
          <slot name="prepend" />
        </div>
      </template>

      <template #append-inner>
        <VBtn
          type="button"
          icon
          color="primary"
          variant="text"
          size="small"
          :disabled="props.disabled || props.loading || !props.canSend"
          :loading="props.loading"
          aria-label="Send message"
          @click="emit('submit')"
        >
          <VIcon
            icon="tabler-send"
            size="20"
          />
        </VBtn>
      </template>
    </VTextarea>
  </div>
</template>

<style scoped lang="scss">
.chat-composer-input {
  width: 100%;
}

.chat-composer-field {
  :deep(.v-field) {
    border-radius: 12px !important;
    transition: box-shadow 180ms ease, background-color 180ms ease;
  }

  :deep(.v-field__input) {
    font-size: 0.9375rem !important;
    line-height: 1.375rem !important;
    padding-block: 0.5rem;
  }

  :deep(textarea) {
    overflow-y: auto !important;
    resize: none;
    scrollbar-width: thin;
  }

  :deep(textarea::-webkit-scrollbar) {
    width: 6px;
  }

  :deep(textarea::-webkit-scrollbar-thumb) {
    border-radius: 999px;
    background: rgba(var(--v-theme-on-surface), 0.22);
  }

  :deep(.v-field__prepend-inner),
  :deep(.v-field__append-inner) {
    align-items: center;
    padding-block-start: 0;
  }

  :deep(.v-field__prepend-inner) {
    padding-inline-start: 4px;
  }

  :deep(.v-field__append-inner) {
    padding-inline-end: 2px;
  }

  &.is-highlighted {
    :deep(.v-field) {
      background: rgb(var(--v-theme-surface));
      box-shadow: 0 0 0 2px rgba(var(--v-theme-primary), 0.2),
        0 8px 20px rgba(var(--v-theme-primary), 0.08) !important;
    }

    :deep(.v-field__outline) {
      --v-field-border-opacity: 1;

      color: rgb(var(--v-theme-primary));
    }
  }
}
</style>
