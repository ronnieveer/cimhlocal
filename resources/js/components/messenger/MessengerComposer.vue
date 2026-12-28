<script setup>
import { computed, ref, watch } from 'vue'
import MessengerAttachmentPreview from './MessengerAttachmentPreview.vue'

const props = defineProps({
  modelValue: { type: String, default: '' },
  sending: { type: Boolean, default: false },
  disabled: { type: Boolean, default: false },
  replyTo: { type: Object, default: null },
  editingMessage: { type: Object, default: null },
  pendingAttachments: { type: Array, default: () => [] },
})

const emit = defineEmits([
  'update:modelValue',
  'send',
  'typing',
  'cancelReply',
  'cancelEdit',
  'addAttachments',
  'removeAttachment',
  'openSettings',
])

const localValue = computed({
  get: () => props.modelValue,
  set: value => emit('update:modelValue', value),
})

const fileInput = ref(null)
const typingTimer = ref(null)

const canSend = computed(() => {
  if (props.disabled || props.sending)
    return false

  return Boolean(localValue.value.trim()) || props.pendingAttachments.length > 0
})

const triggerTyping = () => {
  if (typingTimer.value)
    return

  emit('typing')
  typingTimer.value = setTimeout(() => {
    typingTimer.value = null
  }, 1500)
}

watch(() => props.modelValue, value => {
  if (value)
    triggerTyping()
})

const onKeydown = event => {
  if (event.key === 'Enter' && !event.shiftKey) {
    event.preventDefault()
    send()
  }
}

const send = () => {
  if (!canSend.value)
    return

  emit('send')
}

const openFilePicker = () => {
  fileInput.value?.click()
}

const onFilesSelected = event => {
  const files = Array.from(event.target?.files || [])
  if (files.length)
    emit('addAttachments', files)

  event.target.value = ''
}
</script>

<template>
  <div class="wa-composer">
    <div
      v-if="props.replyTo || props.editingMessage || props.pendingAttachments.length"
      class="wa-composer-meta"
    >
      <VAlert
        v-if="props.replyTo"
        type="info"
        variant="tonal"
        density="compact"
        class="mb-2"
        closable
        @click:close="emit('cancelReply')"
      >
        Replying to: {{ props.replyTo.body || 'message' }}
      </VAlert>

      <VAlert
        v-if="props.editingMessage"
        type="warning"
        variant="tonal"
        density="compact"
        class="mb-2"
        closable
        @click:close="emit('cancelEdit')"
      >
        Editing message
      </VAlert>

      <MessengerAttachmentPreview
        v-if="props.pendingAttachments.length"
        :attachments="props.pendingAttachments"
        removable
        compact
        @remove="attachment => emit('removeAttachment', attachment)"
      />
    </div>

    <div class="wa-composer-row d-flex align-end ga-2">
      <VBtn
        icon
        variant="text"
        :disabled="props.disabled || props.sending"
        aria-label="Chat settings"
        @click="emit('openSettings')"
      >
        <VIcon icon="tabler-settings" />
      </VBtn>

      <VTextarea
        v-model="localValue"
        class="flex-grow-1"
        rows="1"
        max-rows="4"
        auto-grow
        hide-details
        variant="outlined"
        density="compact"
        placeholder="Type a message"
        :disabled="props.disabled"
        aria-label="Message"
        @keydown="onKeydown"
      />

      <VBtn
        icon
        variant="tonal"
        color="secondary"
        :disabled="props.disabled || props.sending"
        aria-label="Add attachments"
        title="Attach files"
        @click="openFilePicker"
      >
        <VIcon icon="tabler-paperclip" />
      </VBtn>

      <VBtn
        icon
        color="primary"
        :loading="props.sending"
        :disabled="!canSend"
        aria-label="Send message"
        @click="send"
      >
        <VIcon icon="tabler-send" />
      </VBtn>
    </div>

    <input
      ref="fileInput"
      type="file"
      multiple
      hidden
      @change="onFilesSelected"
    >
  </div>
</template>

<style scoped>
.wa-composer {
  padding: 10px 16px 14px;
  background: rgb(var(--v-theme-surface));
  border-top: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
}

.wa-composer-meta {
  margin-bottom: 8px;
}

.wa-composer-row {
  width: 100%;
}

@media (max-width: 959px) {
  .wa-composer {
    padding: 8px 10px 12px;
  }
}
</style>

