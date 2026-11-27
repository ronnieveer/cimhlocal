<script setup>
import { marked } from 'marked'
import DOMPurify from 'dompurify'

const props = defineProps({
  role: { type: String, required: true },
  content: { type: String, default: '' },
  message: { type: Object, default: null },
})

const emit = defineEmits(['edit', 'feedback'])

const feedbackRating = ref(props.message?.feedback_rating || null)
const feedbackBusy = ref(false)

async function sendFeedback(rating) {
  if (feedbackBusy.value || !props.message?.id)
    return

  const newRating = feedbackRating.value === rating ? null : rating

  feedbackBusy.value = true

  try {
    const res = await $api(`/ai/messages/${props.message.id}/feedback`, {
      method: 'POST',
      body: { rating: newRating },
    })

    feedbackRating.value = res.feedback_rating
  }
  catch {
    // silently ignore - feedback is best-effort
  }
  finally {
    feedbackBusy.value = false
  }
}

const attachments = computed(() => {
  return Array.isArray(props.message?.attachments) ? props.message.attachments : []
})

marked.use({
  gfm: true,
  breaks: false,
  smartypants: true,
})

const isCopied = ref(false)

const renderedHtml = computed(() => {
  let text = props.content || ''

  // Un-escape HTML entities that may have been double-encoded, so that
  // characters like ' " ... appear correctly in the rendered output.
  const entityHolder = document.createElement('div')

  entityHolder.textContent = text
  text = entityHolder.textContent || text

  const raw = marked.parse(text, { async: false })

  return DOMPurify.sanitize(String(raw), {
    ADD_TAGS: ['sup', 'sub', 'abbr'],
    ADD_ATTR: ['target', 'rel'],
  })
})

async function copyText(text) {
  if (navigator.clipboard?.writeText) {
    try {
      await navigator.clipboard.writeText(text)

      return true
    }
    catch {
      // fall through to the legacy path
    }
  }

  const area = document.createElement('textarea')

  area.value = text
  area.style.position = 'fixed'
  area.style.opacity = '0'
  document.body.appendChild(area)
  area.focus()
  area.select()

  let ok = false

  try {
    ok = document.execCommand('copy')
  }
  catch {
    ok = false
  }

  area.remove()

  return ok
}

async function copyMessage() {
  const ok = await copyText(props.content)

  if (!ok)
    return

  isCopied.value = true
  setTimeout(() => {
    isCopied.value = false
  }, 1600)
}

function attachmentIcon(attachment) {
  const extension = (attachment.original_name?.split('.').pop() || '').toLowerCase()

  if (['png', 'jpeg', 'jpg', 'gif', 'webp'].includes(extension))
    return 'tabler-photo'

  if (extension === 'pdf')
    return 'tabler-file-type-pdf'

  if (['csv', 'xlsx', 'xls'].includes(extension))
    return 'tabler-file-spreadsheet'

  if (extension === 'docx' || extension === 'txt')
    return 'tabler-file-text'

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

function onContentClick(event) {
  const anchor = event.target?.closest?.('a')

  if (!anchor)
    return

  const href = anchor.getAttribute('href') || ''

  if (href.includes('/api/ai/downloads/') || href.includes('/api/ai/attachments/')) {
    event.preventDefault()

    downloadFile(href)
  }
  else if (anchor.hostname !== window.location.hostname) {
    anchor.target = '_blank'
    anchor.rel = 'noopener noreferrer'
  }
}

async function downloadFile(href) {
  try {
    const response = await fetch(href)

    if (response.status === 403 || response.status === 410) {
      window.alert('The download link has expired or you no longer have access to it.')

      return
    }

    if (!response.ok) {
      window.alert('The file could not be downloaded. Please try again.')

      return
    }

    const blob = await response.blob()
    const disposition = response.headers.get('content-disposition') || ''
    const match = disposition.match(/filename\*\?UTF-8''([^;]+)/) || disposition.match(/filename="?([^";]+)"?/)
    const filename = decodeURIComponent((match?.[1] || 'download').trim())
    const url = URL.createObjectURL(blob)
    const anchor = document.createElement('a')

    anchor.href = url
    anchor.download = filename
    document.body.appendChild(anchor)
    anchor.click()
    anchor.remove()
    URL.revokeObjectURL(url)
  }
  catch {
    window.alert('The file could not be downloaded. Please try again.')
  }
}
</script>

<template>
  <div
    class="ai-message d-flex"
    :class="role === 'user' ? 'justify-end' : 'justify-start'"
  >
    <div
      class="ai-message-bubble"
      :class="role === 'user' ? 'ai-message-bubble--user' : 'ai-message-bubble--assistant'"
    >
      <div
        class="ai-message-content"
        @click="onContentClick"
        v-html="renderedHtml"
      />

      <div
        v-if="attachments.length"
        class="d-flex flex-wrap ga-2 mt-2"
      >
        <a
          v-for="attachment in attachments"
          :key="attachment.token"
          class="ai-attachment-chip"
          @click.prevent="downloadFile(attachment.url)"
        >
          <VIcon
            :icon="attachmentIcon(attachment)"
            size="14"
            class="me-1"
          />
          <span class="text-truncate">{{ attachment.original_name }}</span>
          <span class="text-xs text-medium-emphasis ms-1">{{ formatBytes(attachment.size) }}</span>
        </a>
      </div>

      <div class="d-flex justify-end mt-1 ga-1">
        <template v-if="role === 'assistant'">
          <VTooltip text="Helpful">
            <template #activator="{ props: upProps }">
              <VBtn
                v-bind="upProps"
                icon
                size="x-small"
                variant="text"
                :color="feedbackRating === 'up' ? 'success' : undefined"
                :disabled="feedbackBusy"
                aria-label="Thumbs up"
                @click="sendFeedback('up')"
              >
                <VIcon
                  :icon="feedbackRating === 'up' ? 'tabler-thumb-up-filled' : 'tabler-thumb-up'"
                  size="16"
                />
              </VBtn>
            </template>
          </VTooltip>

          <VTooltip text="Not helpful">
            <template #activator="{ props: downProps }">
              <VBtn
                v-bind="downProps"
                icon
                size="x-small"
                variant="text"
                :color="feedbackRating === 'down' ? 'error' : undefined"
                :disabled="feedbackBusy"
                aria-label="Thumbs down"
                @click="sendFeedback('down')"
              >
                <VIcon
                  :icon="feedbackRating === 'down' ? 'tabler-thumb-down-filled' : 'tabler-thumb-down'"
                  size="16"
                />
              </VBtn>
            </template>
          </VTooltip>
        </template>

        <VTooltip
          v-if="role === 'user'"
          text="Edit"
        >
          <template #activator="{ props: editTooltipProps }">
            <VBtn
              v-bind="editTooltipProps"
              icon
              size="x-small"
              :variant="role === 'user' ? 'tonal' : 'text'"
              :color="role === 'user' ? 'on-primary' : undefined"
              aria-label="Edit message"
              @click="emit('edit', message)"
            >
              <VIcon
                icon="tabler-pencil"
                size="16"
              />
            </VBtn>
          </template>
        </VTooltip>

        <VTooltip :text="isCopied ? 'Copied' : 'Copy'">
          <template #activator="{ props: copyTooltipProps }">
            <VBtn
              v-bind="copyTooltipProps"
              icon
              size="x-small"
              :variant="role === 'user' ? 'tonal' : 'text'"
              :color="isCopied ? 'success' : (role === 'user' ? 'on-primary' : undefined)"
              aria-label="Copy message"
              @click="copyMessage"
            >
              <VIcon
                :icon="isCopied ? 'tabler-check' : 'tabler-copy'"
                size="16"
              />
            </VBtn>
          </template>
        </VTooltip>
      </div>
    </div>
  </div>
</template>

<style scoped lang="scss">
.ai-message {
  max-width: 100%;
}

.ai-attachment-chip {
  display: inline-flex;
  align-items: center;
  max-width: 220px;
  padding: 4px 10px;
  border-radius: 6px;
  border: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
  background: rgba(var(--v-theme-surface), 0.85);
  color: inherit;
  cursor: pointer;
  text-decoration: none;
  font-size: 0.8rem;
  line-height: 1.3;
  word-break: break-word;

  &:hover {
    background: rgba(var(--v-theme-surface-variant), 0.7);
  }
}

.ai-message-bubble {
  max-width: 100%;
  min-width: 0;
  padding: 10px 12px;
  border-radius: 12px;
  font-size: 0.9rem;
  overflow-wrap: anywhere;

  &--user {
    border-top-right-radius: 4px;
    background: rgb(var(--v-theme-primary));
    color: rgb(var(--v-theme-on-primary));
  }

  &--assistant {
    border-top-left-radius: 4px;
    border: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
    background: rgb(var(--v-theme-surface));
  }
}

:deep(.ai-message-content) {
  line-height: 1.55;
  white-space: normal;

  p {
    margin: 0 0 0.5rem;

    &:last-child {
      margin-bottom: 0;
    }
  }

  ul,
  ol {
    margin: 0.25rem 0;
    padding-inline-start: 1.1rem;
  }

  li {
    margin: 0.15rem 0;
  }

  code {
    padding: 0.1em 0.35em;
    border-radius: 4px;
    background: rgba(var(--v-theme-surface-variant), 0.7);
    font-size: 0.85em;
  }

  pre {
    padding: 0.6rem;
    border-radius: 8px;
    overflow-x: auto;
    background: rgba(var(--v-theme-surface-variant), 0.7);

    code {
      padding: 0;
      background: transparent;
    }
  }

  table {
    border-collapse: collapse;
    margin: 0.4rem 0;
    font-size: 0.85em;

    th,
    td {
      padding: 4px 10px;
      border: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
    }

    th {
      background: rgba(var(--v-theme-surface-variant), 0.7);
    }
  }

  blockquote {
    margin: 0.4rem 0;
    padding: 0.1rem 0.8rem;
    border-left: 3px solid rgba(var(--v-theme-primary), 0.5);

    // Inherit the bubble's readable text color. The theme does not define
    // `on-surface-variant`, so Vuetify's built-in value is nearly invisible
    // on both the light and dark message bubbles.
    color: inherit;
  }

  a {
    color: rgb(var(--v-theme-primary));
    word-break: break-all;
  }

  hr {
    margin: 0.6rem 0;
    border: none;
    border-top: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
  }

  sup {
    font-size: 0.75em;
    vertical-align: super;
  }

  sub {
    font-size: 0.75em;
    vertical-align: sub;
  }
}
</style>