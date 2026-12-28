<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue'
import ChatComposerInput from '@core/components/ChatComposerInput.vue'
import MessengerAttachmentPreview from './MessengerAttachmentPreview.vue'

const props = defineProps({
  modelValue: { type: String, default: '' },
  conversation: { type: Object, default: null },
  participants: { type: Array, default: () => [] },
  currentUserId: { type: [String, Number, null], default: null },
  canManage: { type: Boolean, default: false },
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
])

const composerRef = ref(null)
const fileInput = ref(null)
const fileAccept = ref('image/*')
const mentionState = ref(null)
const activeMentionIndex = ref(0)
const typingTimer = ref(null)

const localValue = computed({
  get: () => props.modelValue,
  set: value => emit('update:modelValue', value),
})

const canSend = computed(() => {
  if (props.disabled || props.sending)
    return false

  return Boolean(localValue.value.trim()) || props.pendingAttachments.length > 0
})

const eligibleParticipants = computed(() => props.participants.filter(participant => {
  if (participant?.status != null && Number(participant.status) !== 1)
    return false

  const id = participant?.user_id ?? participant?.user?.id

  return id != null && String(id) !== String(props.currentUserId)
}))

const mentionCandidates = computed(() => {
  const query = String(mentionState.value?.query || '').toLowerCase()

  const users = eligibleParticipants.value
    .map(participant => {
      const user = participant.user || {}

      return {
        id: participant.user_id ?? user.id,
        name: user.name || participant.name || 'Member',
        user_name: user.user_name || participant.user_name || '', // eslint-disable-line camelcase
        avatar_url: user.avatar_url || participant.avatar_url || null, // eslint-disable-line camelcase
        role: participant.role || 'member',
        all: false,
      }
    })
    .filter(user => !query
      || user.name.toLowerCase().includes(query)
      || String(user.user_name).toLowerCase().includes(query))
    .slice(0, 8)
    .map(user => ({ ...user, label: user.user_name || user.name }))

  if (props.canManage && (!query || 'all'.includes(query))) {
    users.unshift({ id: 0, name: 'Everyone', 'user_name': 'all', role: 'all', all: true, label: 'all' })
  }

  return users
})

const showMentionMenu = computed(() => Boolean(mentionState.value) && mentionCandidates.value.length > 0 && !props.disabled)

const textareaElement = () => composerRef.value?.textareaElement?.() || null

const focusComposer = () => composerRef.value?.focus?.()

const triggerTyping = () => {
  if (typingTimer.value)
    return

  emit('typing')
  typingTimer.value = setTimeout(() => {
    typingTimer.value = null
  }, 1500)
}

const updateMentionState = () => {
  const element = textareaElement()
  const caret = element?.selectionStart ?? localValue.value.length
  const before = localValue.value.slice(0, caret)
  const match = before.match(/(^|\s)@([^\s@]*)$/u)

  if (!match) {
    mentionState.value = null
    activeMentionIndex.value = 0

    return
  }

  mentionState.value = {
    start: caret - match[2].length - 1,
    end: caret,
    query: match[2],
  }
  activeMentionIndex.value = 0
}

const insertMention = async item => {
  const state = mentionState.value
  if (!state)
    return

  const token = item.all ? '@all' : `@${item.label}`
  const element = textareaElement()
  const caret = element?.selectionStart ?? state.end
  const nextValue = `${localValue.value.slice(0, state.start)}${token} ${localValue.value.slice(caret)}`

  emit('update:modelValue', nextValue)
  mentionState.value = null
  activeMentionIndex.value = 0

  await nextTick()

  const nextCaret = state.start + token.length + 1

  element?.focus?.()
  element?.setSelectionRange?.(nextCaret, nextCaret)
}

const structuredMentions = () => {
  const body = localValue.value
  const mentions = []

  if (props.canManage && /(?<!\S)@all(?=[\s.,!?]|$)/iu.test(body)) {
    mentions.push({ all: true, name: 'all', user_name: 'all' }) // eslint-disable-line camelcase
  }

  eligibleParticipants.value.forEach(participant => {
    const user = participant.user || {}
    const token = user.user_name || user.name

    if (!token)
      return

    const pattern = new RegExp(`(^|\\s)@${token.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}(?=\\s|[.,!?]|$)`, 'iu')
    if (!pattern.test(body))
      return

    mentions.push({
      // eslint-disable-next-line camelcase
      user_id: participant.user_id ?? user.id,
      name: user.name,
      // eslint-disable-next-line camelcase
      user_name: user.user_name ?? null,
    })
  })

  const seen = new Set()

  return mentions.filter(mention => {
    const key = mention.all ? 'all' : String(mention.user_id)
    if (seen.has(key))
      return false

    seen.add(key)

    return true
  })
}

const send = () => {
  if (!canSend.value)
    return

  emit('send', {
    body: localValue.value.trim(),
    mentions: props.conversation?.type === 'group' ? structuredMentions() : [],
  })
}

const onKeydown = event => {
  if (showMentionMenu.value) {
    if (event.key === 'ArrowDown') {
      event.preventDefault()
      activeMentionIndex.value = (activeMentionIndex.value + 1) % mentionCandidates.value.length

      return
    }
    if (event.key === 'ArrowUp') {
      event.preventDefault()
      activeMentionIndex.value = (activeMentionIndex.value - 1 + mentionCandidates.value.length) % mentionCandidates.value.length

      return
    }
    if (event.key === 'Enter' || event.key === 'Tab') {
      event.preventDefault()
      insertMention(mentionCandidates.value[activeMentionIndex.value])

      return
    }
    if (event.key === 'Escape') {
      event.preventDefault()
      mentionState.value = null

      return
    }
  }

  if (event.key === 'Enter' && !event.shiftKey) {
    event.preventDefault()
    send()
  }
}

watch(localValue, value => {
  if (value)
    triggerTyping()
  else
    mentionState.value = null
})

watch(() => props.conversation?.id, focusComposer, { immediate: true })

const openFilePicker = accept => {
  fileAccept.value = accept
  nextTick(() => fileInput.value?.click())
}

const onFilesSelected = event => {
  const files = Array.from(event.target?.files || [])
  if (files.length)
    emit('addAttachments', files)

  event.target.value = ''
}

onBeforeUnmount(() => {
  if (typingTimer.value)
    clearTimeout(typingTimer.value)
})
</script>

<template>
  <VForm
    class="chat-message-form pa-3"
    @submit.prevent="send"
  >
    <div
      v-if="props.replyTo || props.editingMessage || props.pendingAttachments.length"
      class="mb-2"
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

    <div class="position-relative">
      <div
        v-if="showMentionMenu"
        class="mention-menu elevation-2"
      >
        <div class="mention-menu-title text-xs text-medium-emphasis px-3 py-2">
          Mention a member
        </div>
        <VList density="compact">
          <VListItem
            v-for="(item, index) in mentionCandidates"
            :key="item.all ? 'all' : item.id"
            :active="index === activeMentionIndex"
            color="primary"
            @click="insertMention(item)"
            @mouseenter="activeMentionIndex = index"
          >
            <template #prepend>
              <VAvatar
                size="28"
                :color="item.all ? 'primary' : undefined"
                :variant="item.avatar_url ? undefined : 'tonal'"
              >
                <VIcon
                  v-if="item.all"
                  icon="tabler-users"
                  size="16"
                />
                <VImg
                  v-else-if="item.avatar_url"
                  :src="item.avatar_url"
                  :alt="item.name"
                />
                <span v-else>{{ String(item.name || '?').slice(0, 1).toUpperCase() }}</span>
              </VAvatar>
            </template>
            <VListItemTitle class="text-body-2">
              {{ item.all ? 'Everyone (@all)' : item.name }}
            </VListItemTitle>
            <VListItemSubtitle v-if="!item.all && item.user_name">
              @{{ item.user_name }}
            </VListItemSubtitle>
          </VListItem>
        </VList>
      </div>

      <input
        ref="fileInput"
        type="file"
        multiple
        class="d-none"
        :accept="fileAccept"
        @change="onFilesSelected"
      >

      <ChatComposerInput
        ref="composerRef"
        :model-value="localValue"
        :placeholder="props.disabled ? 'You do not have permission to write here' : 'Type your message...'"
        :disabled="props.disabled"
        :loading="props.sending"
        :can-send="canSend"
        :rows="1"
        :max-rows="4"
        @update:model-value="value => emit('update:modelValue', value)"
        @submit="send"
        @input="updateMentionState"
        @click="updateMentionState"
        @keyup="updateMentionState"
        @keydown="onKeydown"
      >
        <template #prepend>
          <VMenu location="top start">
            <template #activator="{ props: menuProps }">
              <VBtn
                v-bind="menuProps"
                icon
                variant="text"
                :disabled="props.disabled || props.sending"
                aria-label="Add attachments"
                title="Attach a file"
              >
                <VIcon icon="tabler-paperclip" />
              </VBtn>
            </template>
            <VList density="compact">
              <VListItem @click="openFilePicker('image/*')">
                <template #prepend>
                  <VIcon icon="tabler-photo" />
                </template>
                <VListItemTitle>Image</VListItemTitle>
              </VListItem>
              <VListItem @click="openFilePicker('.pdf,.doc,.docx,.txt,.csv,.xls,.xlsx')">
                <template #prepend>
                  <VIcon icon="tabler-file" />
                </template>
                <VListItemTitle>Document</VListItemTitle>
              </VListItem>
            </VList>
          </VMenu>
        </template>
      </ChatComposerInput>
    </div>
  </VForm>
</template>

<style scoped lang="scss">
.chat-message-form {
  position: relative;
  border-top: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
  background: rgb(var(--v-theme-surface));
}

.mention-menu {
  position: absolute;
  bottom: calc(100% + 8px);
  left: 12px;
  z-index: 5;
  width: min(320px, calc(100% - 24px));
  max-height: 280px;
  overflow-y: auto;
  border-radius: 12px;
  background: rgb(var(--v-theme-surface));
}

.mention-menu-title {
  border-bottom: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
}
</style>
