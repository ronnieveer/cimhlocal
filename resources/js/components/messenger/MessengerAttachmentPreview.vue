<script setup>
import { messengerService } from '@/services/messenger'

const props = defineProps({
  attachments: { type: Array, default: () => [] },
  removable: { type: Boolean, default: false },
  compact: { type: Boolean, default: false },
})

const emit = defineEmits(['remove'])

const isImage = attachment => {
  const mime = String(attachment?.mime_type || attachment?.mime || '').toLowerCase()
  const kind = String(attachment?.kind || '').toLowerCase()

  return kind === 'image' || mime.startsWith('image/')
}

const attachmentName = attachment => attachment?.name || attachment?.filename || 'Attachment'

const attachmentUrl = attachment => {
  if (attachment?.download_url)
    return attachment.download_url

  if (attachment?.id)
    return messengerService.getAttachmentDownloadUrl(attachment.id)

  return null
}

const iconFor = attachment => {
  if (isImage(attachment))
    return 'tabler-photo'

  const mime = String(attachment?.mime_type || '').toLowerCase()
  if (mime.includes('pdf'))
    return 'tabler-file-type-pdf'
  if (mime.includes('spreadsheet') || mime.includes('excel'))
    return 'tabler-file-spreadsheet'

  return 'tabler-paperclip'
}
</script>

<template>
  <div
    v-if="props.attachments.length"
    class="d-flex flex-wrap gap-2"
  >
    <VCard
      v-for="attachment in props.attachments"
      :key="attachment.id || attachment.name"
      variant="outlined"
      :width="props.compact ? 180 : 220"
      class="messenger-attachment"
    >
      <VImg
        v-if="isImage(attachment) && attachmentUrl(attachment)"
        :src="attachmentUrl(attachment)"
        :alt="attachmentName(attachment)"
        height="120"
        cover
      >
        <template #placeholder>
          <div class="d-flex align-center justify-center fill-height">
            <VProgressCircular
              indeterminate
              size="20"
              width="2"
            />
          </div>
        </template>
      </VImg>

      <VCardText class="py-2 px-3 d-flex align-center gap-2">
        <VIcon
          :icon="iconFor(attachment)"
          size="18"
        />
        <div class="text-body-2 text-truncate flex-grow-1">
          <a
            v-if="attachmentUrl(attachment)"
            :href="attachmentUrl(attachment)"
            target="_blank"
            rel="noopener noreferrer"
            class="text-decoration-none"
          >
            {{ attachmentName(attachment) }}
          </a>
          <span v-else>{{ attachmentName(attachment) }}</span>
        </div>
        <VBtn
          v-if="props.removable"
          icon
          variant="text"
          size="x-small"
          aria-label="Remove attachment"
          @click="emit('remove', attachment)"
        >
          <VIcon
            icon="tabler-x"
            size="16"
          />
        </VBtn>
      </VCardText>
    </VCard>
  </div>
</template>

<style scoped>
.messenger-attachment {
  max-width: 100%;
}
</style>
