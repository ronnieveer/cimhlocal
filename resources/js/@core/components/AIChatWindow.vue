<script setup>
import { useGenerateImageVariant } from '@core/composable/useGenerateImageVariant'
import chatBackgroundDark from '@images/pages/chat-wallpaper-dark.svg?url'
import chatBackgroundLight from '@images/pages/chat-wallpaper-light.svg?url'
import { useMessengerStore } from '@/stores/messenger'
import MessengerPopupChat from '@/components/messenger/MessengerPopupChat.vue'
import ChatComposerInput from './ChatComposerInput.vue'

const props = defineProps({
  config: { type: Object, required: true },
})

const emit = defineEmits(['close'])

const route = useRoute()
const messengerStore = useMessengerStore()

const mode = ref('messenger') // 'messenger' | 'ai' - Messenger opens first in popup
const messengerReady = ref(false)
const messengerInitError = ref('')

const initMessenger = async () => {
  if (messengerReady.value) {
    if (messengerStore.enabled && !messengerStore._echoBound)
      messengerStore.connectRealtime()

    return
  }

  try {
    await messengerStore.initialize()
    messengerReady.value = true
  }
  catch (e) {
    messengerInitError.value = e?.data?.message || e?.message || 'Unable to load messenger.'
  }
}

watch(mode, val => { if (val === 'messenger') initMessenger() })


// WhatsApp-style conversation wallpaper that follows the active theme. The chat
// window is teleported to <body>, outside the themed .v-application tree, so the
// matching base colour is applied inline instead of through a theme class.
const chatBackground = useGenerateImageVariant(chatBackgroundLight, chatBackgroundDark)

const chatBackgroundStyle = computed(() => ({
  backgroundImage: `url(${chatBackground.value})`,
  backgroundColor: 'rgb(var(--v-theme-surface))',
}))

// Config arrives asynchronously from /ai/config; the window may briefly render
// before it resolves, so fall back to an empty object instead of throwing.
const abilities = computed(() => props.config ?? {})

// The assistant drawer shows conversation history (left) plus the live chat
// (right). Capability decisions come from the server-computed `config` flags;
// writes are limited to the user's own conversation rows and re-checked on the
// backend for ownership.

const conversations = ref([])
const conversationsLoading = ref(false)
const chatsLoading = ref(false)

const activeConversation = ref(null)

// A new chat only starts when the user asks for one (or there is no previous
// chat to continue); otherwise the latest conversation resumes on open.
const isNewChat = ref(false)
const messages = ref([])
const sending = ref(false)
const draft = ref('')
const editingMessage = ref(null)

const fileInput = ref(null)
const pendingAttachments = ref([])
const attachmentError = ref('')
const MAX_ATTACHMENTS = 3
const MAX_ATTACHMENT_BYTES = 10 * 1024 * 1024
const ALLOWED_ATTACHMENT_EXTENSIONS = ['txt', 'csv', 'xlsx', 'xls', 'png', 'jpeg', 'jpg', 'pdf', 'docx']

const scrollRef = ref(null)

// The conversation list side panel. It is toggled with the header arrow on all
// screen sizes; on narrow screens opening a chat hides it automatically.
const showSidebar = ref(true)

const narrowQuery = window.matchMedia('(max-width: 720px)')
const isNarrow = ref(narrowQuery.matches)

narrowQuery.addEventListener('change', event => {
  isNarrow.value = event.matches
})

const pageContext = computed(() => {
  const name = String(route.name || '')
  const modules = ['country', 'users', 'roles', 'menus', 'forms', 'buttons', 'centers']
  const last = name.split('-').pop() || ''

  // Some pages have no module-named last segment (salary-emp-details ends in
  // "details"), so those are mapped from the full route name.
  const routeModules = { 'salary-emp-details': 'employee' }

  return {
    route: name,
    page: name,
    module: routeModules[name] ?? (modules.includes(last) ? last : ''),
  }
})

async function loadConversations() {
  if (!abilities.value.can_view && !abilities.value.can_send)
    return

  conversationsLoading.value = true
  try {
    const response = await $api('/ai/conversations')

    conversations.value = response.conversations
  }
  catch {
    // keep whatever we had
  }
  finally {
    conversationsLoading.value = false
  }
}

async function openConversation(conversation) {
  activeConversation.value = conversation
  isNewChat.value = false
  editingMessage.value = null
  if (isNarrow.value)
    showSidebar.value = false
  messages.value = []
  chatsLoading.value = true

  try {
    const response = await $api(`/ai/conversations/${conversation.id}`)

    messages.value = response.messages

    nextTick(scrollToBottom)
  }
  catch {
    messages.value.push({ id: `err-${Date.now()}`, role: 'assistant', message: 'I could not load this conversation.' })
  }
  finally {
    chatsLoading.value = false
  }
}

function newChat() {
  activeConversation.value = null
  isNewChat.value = true
  editingMessage.value = null
  messages.value = []
  if (isNarrow.value)
    showSidebar.value = false
}

function startEdit(message) {
  if (sending.value)
    return

  editingMessage.value = message
  draft.value = message.message
  scrollToBottom()
}

function cancelEdit() {
  editingMessage.value = null
  draft.value = ''
}

function openFilePicker() {
  fileInput.value?.click()
}

function onComposerKeydown(event) {
  if (event.key === 'Enter' && !event.shiftKey) {
    event.preventDefault()
    send()
  }
}

async function onFilesSelected(event) {
  const files = Array.from(event.target.files || [])

  event.target.value = ''
  attachmentError.value = ''

  for (const file of files) {
    if (pendingAttachments.value.length >= MAX_ATTACHMENTS) {
      attachmentError.value = `You can attach up to ${MAX_ATTACHMENTS} files per message.`

      break
    }

    const extension = (file.name.split('.').pop() || '').toLowerCase()

    if (!ALLOWED_ATTACHMENT_EXTENSIONS.includes(extension)) {
      attachmentError.value = `Unsupported file type: ${file.name}`

      continue
    }

    if (file.size > MAX_ATTACHMENT_BYTES) {
      attachmentError.value = `${file.name} is larger than 10 MB.`

      continue
    }

    try {
      const form = new FormData()

      form.append('attachment', file)

      const response = await $api('/ai/attachments', { method: 'POST', body: form })

      pendingAttachments.value.push(response.attachment)
    }
    catch {
      attachmentError.value = `Could not upload ${file.name}.`
    }
  }
}

function removePendingAttachment(index) {
  pendingAttachments.value.splice(index, 1)
}

function attachmentIcon(attachment) {
  const extension = (attachment.original_name?.split('.').pop() || '').toLowerCase()

  if (['png', 'jpeg', 'jpg', 'gif', 'webp'].includes(extension))
    return 'tabler-photo'

  if (extension === 'pdf')
    return 'tabler-file-type-pdf'

  if (['csv', 'xlsx', 'xls'].includes(extension))
    return 'tabler-file-spreadsheet'

  if (extension === 'docx')
    return 'tabler-file-text'

  if (extension === 'txt')
    return 'tabler-file'

  return 'tabler-file'
}

function formatBytes(bytes) {
  if (!bytes)
    return ''

  if (bytes < 1024)
    return `${bytes} B`

  const kb = bytes / 1024

  if (kb < 1024)
    return `${kb.toFixed(1)} KB`

  return `${(kb / 1024).toFixed(1)} MB`
}

async function deleteConversation(conversation) {
  try {
    await $api(`/ai/conversations/${conversation.id}`, { method: 'DELETE' })
    conversations.value = conversations.value.filter(c => c.id !== conversation.id)

    if (activeConversation.value?.id === conversation.id)
      newChat()
  }
  catch {
    // non-fatal
  }
}

async function pinConversation(conversation) {
  try {
    const response = await $api(`/ai/conversations/${conversation.id}/pin`, { method: 'PUT' })

    const updated = response.conversation
    const target = conversations.value.find(c => c.id === updated.id)

    if (target)
      Object.assign(target, updated)
    if (activeConversation.value?.id === updated.id)
      activeConversation.value['is_pinned'] = updated['is_pinned']
  }
  catch {
    // non-fatal
  }
}

async function archiveConversation(conversation) {
  try {
    await $api(`/ai/conversations/${conversation.id}/archive`, { method: 'PUT' })

    conversations.value = conversations.value.filter(c => c.id !== conversation.id)

    if (activeConversation.value?.id === conversation.id)
      newChat()
  }
  catch {
    // non-fatal
  }
}

const isRenameDialogVisible = ref(false)
const renameTarget = ref(null)
const renameModel = ref('')

function openRename(conversation) {
  renameTarget.value = conversation
  renameModel.value = conversation.title
  isRenameDialogVisible.value = true
}

async function saveRename() {
  if (!renameTarget.value)
    return

  try {
    await $api(`/ai/conversations/${renameTarget.value.id}`, { method: 'PUT', body: { title: renameModel.value } })

    const updated = conversations.value.find(c => c.id === renameTarget.value.id)

    if (updated)
      updated.title = renameModel.value
    if (activeConversation.value?.id === renameTarget.value.id)
      activeConversation.value.title = renameModel.value
  }
  catch {
    // non-fatal
  }
  finally {
    isRenameDialogVisible.value = false
    renameTarget.value = null
  }
}

async function send() {
  const text = draft.value.trim()

  if ((!text && !pendingAttachments.value.length) || sending.value)
    return

  const attachmentTokens = pendingAttachments.value.map(attachment => attachment.token)
  const attachedFiles = [...pendingAttachments.value]

  draft.value = ''
  attachmentError.value = ''
  sending.value = true

  // Edit flow: replace one of the user's own prompts and truncate
  // everything that came after it.
  if (editingMessage.value) {
    const target = editingMessage.value

    editingMessage.value = null
    messages.value.push({ id: `temp-${Date.now()}`, role: 'user', message: text })
    scrollToBottom()

    try {
      const response = await $api(`/ai/messages/${target.id}`, {
        method: 'PUT',
        body: { message: text },
      })

      messages.value = response.messages
      scrollToBottom()
    }
    catch {
      messages.value.push({ id: `err-${Date.now()}`, role: 'assistant', message: 'Sorry, I could not update your message right now. Please try again.' })
      scrollToBottom()
    }
    finally {
      sending.value = false
    }

    return
  }

  messages.value.push({ id: `temp-${Date.now()}`, role: 'user', message: text, attachments: attachedFiles })
  scrollToBottom()

  try {
    const body = {
      'conversation_id': activeConversation.value?.id ?? null,
      message: text,
      page: pageContext.value,
    }

    if (attachmentTokens.length)
      body['attachment_tokens'] = attachmentTokens

    const response = await $api('/ai/chat', {
      method: 'POST',
      body,
    })

    // A prompt sent in the active conversation stays in that conversation;
    // only a brand-new window/chat creates a new one.
    if (activeConversation.value)
      activeConversation.value.title = response.conversation.title
    else {
      activeConversation.value = response.conversation
      isNewChat.value = false
      await loadConversations()
    }

    messages.value.push(response.assistant_message)
    pendingAttachments.value = []
    scrollToBottom()
  }
  catch {
    messages.value.push({ id: `err-${Date.now()}`, role: 'assistant', message: 'Sorry, I could not respond right now. Please try again in a moment.' })
    scrollToBottom()
  }
  finally {
    sending.value = false
  }
}

function askSuggestion(text) {
  draft.value = text
  send()
}

function scrollToBottom() {
  const el = scrollRef.value

  if (el)
    el.scrollTop = el.scrollHeight
}

onMounted(async () => {
  await initMessenger()
  await loadConversations()

  // Resume the most recent conversation when one exists; otherwise (or after a
  // fresh login with no history) start in a new-chat state.
  if (conversations.value.length)
    await openConversation(conversations.value[0])
  else
    newChat()
})
</script>

<template>
  <div class="ai-chat-window elevation-6">
    <!-- Header -->
    <div
      v-if="mode === 'ai'"
      class="ai-chat-header d-flex align-center ga-2 px-4 py-3"
    >
      <VBtn
        v-if="showSidebar"
        icon
        size="small"
        variant="text"
        aria-label="Hide conversation list"
        @click="showSidebar = !showSidebar"
      >
        <VIcon :icon="showSidebar ? 'tabler-arrow-left' : 'tabler-arrow-right'" />
      </VBtn>

      <div class="flex-grow-1 d-flex align-center gap-2 min-width-0">
        <div class="text-body-1 font-weight-medium lh-sm text-truncate">
          {{ mode === 'ai' ? 'Offline Assistant' : 'Messenger' }}
        </div>
        <VBtnToggle
          v-model="mode"
          density="compact"
          mandatory
          variant="outlined"
          divided
          color="primary"
          class="ms-1 flex-shrink-0"
        >
          <VBtn
            value="ai"
            size="x-small"
            aria-label="AI Chat"
          >
            <VIcon
              icon="tabler-sparkles"
              size="16"
            />
          </VBtn>
          <VBtn
            value="messenger"
            size="x-small"
            aria-label="Messenger"
          >
            <VIcon
              icon="tabler-message-circle-2"
              size="16"
            />
          </VBtn>
        </VBtnToggle>
      </div>

      <!-- Full messenger page navigation removed from popup to keep everything inside AI Assistant -->

      <VBtn
        icon
        size="small"
        variant="text"
        title="Minimize to button"
        aria-label="Minimize assistant"
        @click="emit('close')"
      >
        <VIcon icon="tabler-chevron-down" />
      </VBtn>
    </div>

    <!-- Body -->
    <div class="ai-chat-body d-flex">
      <!-- AI mode -->
      <template v-if="mode === 'ai'">
        <div
          class="ai-chat-side"
          :class="{ 'ai-chat-side--active': showSidebar }"
        >
          <AIConversationList
            :conversations="conversations"
            :active-id="activeConversation?.id ?? null"
            :is-new-chat="isNewChat"
            :loading="conversationsLoading"
            :can-send="abilities.can_send"
            @new="newChat"
            @select="openConversation"
            @delete="deleteConversation"
            @rename="openRename"
            @pin="pinConversation"
            @archive="archiveConversation"
            @suggest="askSuggestion"
          />
        </div>

        <div class="ai-chat-pane ai-chat-pane--active">
          <div
            ref="scrollRef"
            class="ai-chat-messages"
            :style="chatBackgroundStyle"
          >
            <div class="d-flex flex-column ga-3 px-4 py-4">
              <AIMessage
                v-for="message in messages"
                :key="message.id"
                :message="message"
                :role="message.role"
                :content="message.message"
                @edit="startEdit"
              />
              <div
                v-if="!messages.length && !sending"
                class="ai-chat-welcome d-flex flex-column align-center justify-center text-center pa-6"
              >
                <VIcon
                  icon="tabler-star-filled"
                  size="36"
                  class="text-medium-emphasis mb-2"
                />
                <p class="text-sm text-medium-emphasis mb-1">
                  Start a new conversation or pick one from the list.
                </p>
                <p class="text-xs text-medium-emphasis">
                  I can only read records your role allows.
                </p>
              </div>
              <div
                v-if="sending"
                class="d-flex justify-center"
              >
                <div class="ai-typing d-flex align-center gap-2">
                  <span class="ai-typing-dot" /><span class="ai-typing-dot" /><span class="ai-typing-dot" />
                </div>
              </div>
            </div>
          </div>

          <div class="ai-chat-composer pa-3">
            <div
              v-if="!abilities.can_send"
              class="text-sm text-medium-emphasis pb-1"
            >
              You have view-only access to the assistant.
            </div>
            <template v-else>
              <div
                v-if="editingMessage"
                class="d-flex align-center ga-2 pb-2"
              >
                <VIcon
                  icon="tabler-pencil"
                  size="14"
                />
                <span class="flex-grow-1 text-sm text-medium-emphasis text-truncate">Editing prompt</span>
                <VBtn
                  icon
                  size="x-small"
                  variant="text"
                  aria-label="Cancel editing"
                  @click="cancelEdit"
                >
                  <VIcon
                    icon="tabler-x"
                    size="14"
                  />
                </VBtn>
              </div>
              <div
                v-if="pendingAttachments.length"
                class="d-flex flex-wrap align-center ga-2 pb-2"
              >
                <VChip
                  v-for="(attachment, index) in pendingAttachments"
                  :key="attachment.token"
                  closable
                  size="small"
                  @click:close="removePendingAttachment(index)"
                >
                  <VIcon
                    :icon="attachmentIcon(attachment)"
                    size="16"
                    class="me-1"
                  />
                  <span class="text-truncate">{{ attachment.original_name }}</span>
                </VChip>
              </div>
              <p
                v-if="attachmentError"
                class="text-xs text-error mb-0"
              >
                {{ attachmentError }}
              </p>
              <VForm @submit.prevent="send">
                <input
                  ref="fileInput"
                  type="file"
                  multiple
                  class="d-none"
                  accept=".txt,.csv,.xlsx,.xls,.png,.jpeg,.jpg,.pdf,.docx"
                  @change="onFilesSelected"
                >
                <ChatComposerInput
                  :model-value="draft"
                  :placeholder="editingMessage ? 'Edit your prompt and send...' : 'Ask about countries, users, roles...'"
                  :disabled="sending"
                  :loading="sending"
                  :can-send="Boolean(draft.trim()) || pendingAttachments.length > 0"
                  :rows="1"
                  :max-rows="4"
                  @update:model-value="value => draft = value"
                  @submit="send"
                  @keydown="onComposerKeydown"
                >
                  <template #prepend>
                    <VBtn
                      v-if="!editingMessage"
                      icon
                      variant="text"
                      aria-label="Attach files"
                      :disabled="sending"
                      @click="openFilePicker"
                    >
                      <VIcon icon="tabler-paperclip" />
                    </VBtn>
                  </template>
                </ChatComposerInput>
              </VForm>
            </template>
            <p class="ai-chat-disclaimer text-xs text-center mt-2 mb-0">
              <VIcon
                icon="tabler-alert-triangle"
                color="warning"
                size="16"
                class="me-1"
              />
              <span class="text-warning">Assistant can make mistakes. Check important information.</span>
            </p>
          </div>
        </div>
      </template>

      <!-- Messenger mode: the real messenger stack, rendered with the chat app layout -->
      <template v-else>
        <MessengerPopupChat
          :ready="messengerReady"
          :init-error="messengerInitError"
          @close="emit('close')"
          @switch-to-ai="mode = 'ai'"
        />
      </template>
    </div>

    <!-- Rename dialog -->
    <VDialog
      v-model="isRenameDialogVisible"
      max-width="420px"
    >
      <VCard>
        <VCardTitle>Rename conversation</VCardTitle>

        <VCardText>
          <VTextField
            v-model="renameModel"
            label="Title"
            maxlength="255"
            @keydown.enter.prevent="saveRename"
          />
        </VCardText>

        <VCardActions class="d-flex justify-end ga-2 px-4 pb-4">
          <VBtn
            variant="tonal"
            @click="isRenameDialogVisible = false"
          >
            Cancel
          </VBtn>
          <VBtn
            color="primary"
            @click="saveRename"
          >
            Save
          </VBtn>
        </VCardActions>
      </VCard>
    </VDialog>
  </div>
</template>

<style scoped lang="scss">
.ai-chat-window {
  position: fixed;
  z-index: 1900;
  right: 0;
  top: 0;
  bottom: 0;
  display: flex;
  flex-direction: column;
  width: min(900px, 100vw);
  height: 100%;
  overflow: hidden;
  background: rgb(var(--v-theme-surface));
  animation: ai-drawer-in 0.25s ease;
}

.ai-chat-header {
  border-bottom: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
  background: rgb(var(--v-theme-surface));
}

.ai-chat-body {
  flex: 1;
  min-height: 0;
}

.ai-chat-side {
  display: none;
  width: 300px;
  min-height: 0;
  border-right: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));

  &--active {
    display: block;
  }

  @media (max-width: 720px) {
    width: 100%;
    border-right: 0;
  }
}

.ai-chat-pane {
  display: flex;
  flex-direction: column;
  flex: 1;
  min-width: 0;
  min-height: 0;

  @media (max-width: 720px) {
    display: block;
    width: 100%;
  }
}

.ai-chat-messages {
  flex: 1;
  min-height: 0;
  overflow-y: auto;
  overscroll-behavior: contain;
  background-color: rgb(var(--v-theme-surface));
  background-position: top left;
  background-repeat: repeat;
  background-size: 420px 420px;

  &::-webkit-scrollbar {
    width: 6px;
  }

  &::-webkit-scrollbar-thumb {
    border-radius: 999px;
    background: rgba(0, 0, 0, 0.25);
  }

  &::-webkit-scrollbar-track {
    background: transparent;
  }
}

.ai-chat-composer {
  border-top: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
  background: rgb(var(--v-theme-surface));
}

.ai-chat-disclaimer {
  user-select: none;
}

.ai-typing-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: rgb(var(--v-theme-color));
  animation: ai-typing-bounce 1.2s infinite ease-in-out;

  &:nth-child(2) {
    animation-delay: 0.15s;
  }

  &:nth-child(3) {
    animation-delay: 0.3s;
  }
}

@keyframes ai-typing-bounce {
  0%,
  60%,
  100% {
    transform: translateY(0);
    opacity: 0.4;
  }

  30% {
    transform: translateY(-4px);
    opacity: 1;
  }
}

@keyframes ai-drawer-in {
  from {
    transform: translateX(100%);
  }

  to {
    transform: translateX(0);
  }
}
</style>