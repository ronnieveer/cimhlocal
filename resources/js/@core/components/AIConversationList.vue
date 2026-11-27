<script setup>
const props = defineProps({
  conversations: { type: Array, default: () => [] },
  activeId: { type: [Number, String, null], default: null },
  isNewChat: { type: Boolean, default: false },
  loading: { type: Boolean, default: false },
  canSend: { type: Boolean, default: true },
})

const emit = defineEmits(['new', 'select', 'delete', 'rename', 'pin', 'archive', 'suggest'])

const searchQuery = ref('')

const suggestions = [
  'How do I create a new user?',
  'Show me the list of countries',
  'Which modules can you access?',
]

function startOfDay(date) {
  const copy = new Date(date)

  copy.setHours(0, 0, 0, 0)

  return copy.getTime()
}

function groupLabel(timestamp) {
  const now = startOfDay(new Date())
  const day = startOfDay(new Date(timestamp))

  if (day === now)
    return 'Today'

  if (day === now - 86400000)
    return 'Yesterday'

  return 'Earlier'
}

function timeAgo(timestamp) {
  const diffSeconds = Math.round((Date.now() - new Date(timestamp).getTime()) / 1000)

  if (diffSeconds < 60)
    return 'just now'

  const minutes = Math.round(diffSeconds / 60)

  if (minutes < 60)
    return `${minutes}m ago`

  const hours = Math.round(minutes / 60)

  if (hours < 24)
    return `${hours}h ago`

  const days = Math.round(hours / 24)

  if (days < 7)
    return `${days}d ago`

  return new Date(timestamp).toLocaleDateString()
}

const filteredConversations = computed(() => {
  const query = searchQuery.value.trim().toLowerCase()

  const history = props.activeId
    ? props.conversations.filter(c => c.id !== props.activeId)
    : props.conversations

  if (!query)
    return history

  return history.filter(c => c.title.toLowerCase().includes(query))
})

const currentConversation = computed(
  () => props.conversations.find(c => c.id === props.activeId) ?? null,
)

const groupedConversations = computed(() => {
  const groups = new Map()

  for (const conversation of filteredConversations.value) {
    const label = groupLabel(conversation.updated_at)

    if (!groups.has(label))
      groups.set(label, [])

    groups.get(label).push(conversation)
  }

  return [...groups.entries()]
})

const emptyHistory = computed(() => Boolean(!loading.value && !filteredConversations.value.length && !searchQuery.value))

function onSelect(conversation) {
  emit('select', conversation)
}
</script>

<template>
  <div class="ai-conversations d-flex flex-column">
    <div class="pa-3 pb-1">
      <VBtn
        v-if="canSend"
        color="primary"
        block
        density="compact"
        prepend-icon="tabler-plus"
        @click="emit('new')"
      >
        New conversation
      </VBtn>
    </div>

    <div class="px-3 pb-2">
      <VTextField
        v-model="searchQuery"
        variant="outlined"
        density="compact"
        hide-details
        placeholder="Search history..."
        prepend-inner-icon="tabler-search"
      />
    </div>

    <div class="align-self-center my-3 text-xs text-medium-emphasis">
      {{ conversations.length }} conversation{{ conversations.length === 1 ? '' : 's' }}
    </div>

    <div class="ai-conversations-scroll flex-grow-1">
      <div class="d-flex flex-column">
        <div
          v-if="currentConversation"
          class="ai-conversations-current px-2"
        >
          <div class="ai-conversations-group px-2 py-1 text-xs font-weight-medium text-primary">
            Current chat
          </div>

          <VList
            density="compact"
            nav
          >
            <VListItem
              active
              class="ai-conversations-item ai-conversations-item--current"
            >
              <VListItemTitle class="text-body-2 font-weight-medium text-truncate">
                <span class="d-inline-flex align-center">
                  <VIcon
                    v-if="currentConversation.is_pinned"
                    icon="tabler-pin"
                    size="14"
                    class="text-primary me-1"
                  />
                  {{ currentConversation.title }}
                </span>
              </VListItemTitle>

              <VListItemSubtitle class="text-xs">
                {{ timeAgo(currentConversation.updated_at) }}
              </VListItemSubtitle>

              <template #append>
                <VMenu
                  offset-y="4"
                  max-width="150"
                >
                  <template #activator="{ props: menuProps }">
                    <VBtn
                      v-bind="menuProps"
                      icon
                      size="x-small"
                      variant="text"
                      aria-label="Conversation options"
                      @click.stop
                    >
                      <VIcon
                        icon="tabler-dots-vertical"
                        size="18"
                      />
                    </VBtn>
                  </template>

                  <VList
                    density="compact"
                    nav
                  >
                    <VListItem
                      prepend-icon="tabler-pin"
                      @click="emit('pin', currentConversation)"
                    >
                      <VListItemTitle>{{ currentConversation.is_pinned ? 'Unpin' : 'Pin' }}</VListItemTitle>
                    </VListItem>
                    <VListItem
                      prepend-icon="tabler-pencil"
                      @click="emit('rename', currentConversation)"
                    >
                      <VListItemTitle>Rename</VListItemTitle>
                    </VListItem>
                    <VListItem
                      prepend-icon="tabler-archive"
                      @click="emit('archive', currentConversation)"
                    >
                      <VListItemTitle>Archive</VListItemTitle>
                    </VListItem>
                    <VListItem
                      prepend-icon="tabler-trash"
                      class="text-error"
                      @click="emit('delete', currentConversation)"
                    >
                      <VListItemTitle>Delete</VListItemTitle>
                    </VListItem>
                  </VList>
                </VMenu>
              </template>
            </VListItem>
          </VList>
        </div>

        <div
          v-if="currentConversation || filteredConversations.length"
          class="ai-conversations-group px-4 py-1 text-xs font-weight-medium text-primary"
        >
          {{ currentConversation ? 'Previous chats' : 'All chats' }}
        </div>

        <div
          v-if="searchQuery && !filteredConversations.length"
          class="pa-4 text-center text-medium-emphasis"
        >
          No conversations match your search.
        </div>

        <template
          v-for="[label, items] in groupedConversations"
          :key="label"
        >
          <div class="ai-conversations-group px-4 py-1 text-xs font-weight-medium text-primary">
            {{ label }}
          </div>

          <VList
            density="compact"
            nav
          >
            <VListItem
              v-for="conversation in items"
              :key="conversation.id"
              :active="conversation.id === activeId"
              class="ai-conversations-item"
              @click="onSelect(conversation)"
            >
              <VListItemTitle class="text-body-2 text-truncate">
                <span class="d-inline-flex align-center">
                  <VIcon
                    v-if="conversation.is_pinned"
                    icon="tabler-pin"
                    size="14"
                    class="text-primary me-1"
                  />
                  {{ conversation.title }}
                </span>
              </VListItemTitle>

              <VListItemSubtitle class="text-xs">
                {{ timeAgo(conversation.updated_at) }}
              </VListItemSubtitle>

              <template #append>
                <VMenu
                  offset-y="4"
                  max-width="150"
                >
                  <template #activator="{ props: menuProps }">
                    <VBtn
                      v-bind="menuProps"
                      icon
                      size="x-small"
                      variant="text"
                      aria-label="Conversation options"
                      @click.stop
                    >
                      <VIcon
                        icon="tabler-dots-vertical"
                        size="18"
                      />
                    </VBtn>
                  </template>

                  <VList
                    density="compact"
                    nav
                  >
                    <VListItem
                      prepend-icon="tabler-pin"
                      @click="emit('pin', conversation)"
                    >
                      <VListItemTitle>{{ conversation.is_pinned ? 'Unpin' : 'Pin' }}</VListItemTitle>
                    </VListItem>
                    <VListItem
                      prepend-icon="tabler-pencil"
                      @click="emit('rename', conversation)"
                    >
                      <VListItemTitle>Rename</VListItemTitle>
                    </VListItem>
                    <VListItem
                      prepend-icon="tabler-archive"
                      @click="emit('archive', conversation)"
                    >
                      <VListItemTitle>Archive</VListItemTitle>
                    </VListItem>
                    <VListItem
                      prepend-icon="tabler-trash"
                      class="text-error"
                      @click="emit('delete', conversation)"
                    >
                      <VListItemTitle>Delete</VListItemTitle>
                    </VListItem>
                  </VList>
                </VMenu>
              </template>
            </VListItem>
          </VList>
        </template>
      </div>
    </div>

    <div
      v-if="!loading && !conversations.length"
      class="d-flex flex-column align-center justify-center flex-grow-1 px-4 text-center"
    >
      <VIcon
        icon="tabler-sparkles"
        size="34"
        class="text-medium-emphasis mb-2"
      />

      <p class="text-sm text-medium-emphasis mb-3">
        Ask me about the records you can access.
      </p>

      <div
        v-for="suggestion in suggestions"
        :key="suggestion"
        class="mb-2 w-100"
      >
        <VBtn
          variant="tonal"
          density="comfortable"
          size="small"
          class="w-100"
          @click="emit('suggest', suggestion)"
        >
          {{ suggestion }}
        </VBtn>
      </div>
    </div>

    <div
      v-else-if="loading"
      class="d-flex justify-center pa-6"
    >
      <VProgressCircular
        indeterminate
        size="28"
      />
    </div>
  </div>
</template>

<style scoped lang="scss">
.ai-conversations {
  height: 100%;
  min-height: 0;
}

.ai-conversations-scroll {
  overflow-y: auto;
  overscroll-behavior: contain;
  scrollbar-width: thin;
  scrollbar-color: rgba(0, 0, 0, 0.25) transparent;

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

.ai-conversations-group {
  position: sticky;
  top: 0;
  z-index: 1;
  background: rgb(var(--v-theme-surface));
}

.ai-conversations-item {
  border-radius: 8px;
  margin-inline: 0.25rem;
}

.ai-conversations-current {
  padding: 0 0.5rem 0.25rem;
  border-bottom: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));

  .ai-conversations-item--current {
    margin-inline: 0;
  }
}
</style>