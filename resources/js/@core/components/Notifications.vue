<script setup>
import { PerfectScrollbar } from 'vue3-perfect-scrollbar'

const props = defineProps({
  notifications: {
    type: Array,
    required: true,
  },
  badgeProps: {
    type: Object,
    required: false,
    default: undefined,
  },
  location: {
    type: null,
    required: false,
    default: 'bottom end',
  },
  loading: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits([
  'read',
  'unread',
  'remove',
  'click:notification',
  'read:all',
  'open',
])

const activeTab = ref('system')
const menuOpen = ref(false)

const systemNotifications = computed(() => props.notifications.filter(item => (item.source ?? 'system') === 'system'))
const chatNotifications = computed(() => props.notifications.filter(item => item.source === 'chat'))

const activeNotifications = computed(() => (
  activeTab.value === 'chat' ? chatNotifications.value : systemNotifications.value
))

const unseenCount = list => list.filter(item => item.isSeen === false).length

const systemUnseen = computed(() => unseenCount(systemNotifications.value))
const chatUnseen = computed(() => unseenCount(chatNotifications.value))
const totalUnseenNotifications = computed(() => systemUnseen.value + chatUnseen.value)
const activeUnseen = computed(() => unseenCount(activeNotifications.value))
const hasUnseenNotifications = computed(() => totalUnseenNotifications.value > 0)
const hasUnreadInActiveTab = computed(() => activeUnseen.value > 0)

const emptyMessage = computed(() => (
  activeTab.value === 'chat' ? 'No chat notifications yet.' : 'No system notifications yet.'
))

const showMarkAll = computed(() => (
  activeTab.value === 'chat' ? hasUnreadInActiveTab.value : activeNotifications.value.length > 0
))

const markAllTooltip = computed(() => (
  activeTab.value === 'chat' || hasUnreadInActiveTab.value ? 'Mark all as read' : 'Mark all as unread'
))

watch(menuOpen, open => {
  if (open)
    emit('open')
})

const markAllReadOrUnread = () => {
  if (activeTab.value === 'chat') {
    if (hasUnreadInActiveTab.value)
      emit('read:all', 'chat')

    return
  }

  if (hasUnreadInActiveTab.value) {
    emit('read:all', 'system')

    return
  }

  emit('unread', 'system', systemNotifications.value.map(item => item.id))
}

const toggleReadUnread = notification => {
  if (!notification.isSeen) {
    emit('read', notification.source ?? 'system', [notification.id])

    return
  }

  if ((notification.source ?? 'system') === 'system')
    emit('unread', 'system', [notification.id])
}

const onNotificationClick = notification => {
  emit('click:notification', notification)
  menuOpen.value = false
}
</script>

<template>
  <IconBtn id="notification-btn">
    <VBadge
      v-bind="props.badgeProps"
      :model-value="hasUnseenNotifications"
      color="error"
      dot
      offset-x="2"
      offset-y="3"
    >
      <VIcon
        icon="tabler-bell"
        :class="{ 'notification-bell-vibrate': hasUnseenNotifications }"
      />
    </VBadge>

    <VTooltip
      activator="parent"
      location="bottom"
      open-delay="0"
    >
      <span>Notifications</span>
    </VTooltip>

    <VMenu
      v-model="menuOpen"
      activator="parent"
      width="400px"
      :location="props.location"
      offset="12px"
      :close-on-content-click="false"
    >
      <VCard class="d-flex flex-column">
        <!-- 👉 Header -->
        <VCardItem class="notification-section">
          <VCardTitle class="text-h6">
            Notifications
          </VCardTitle>

          <template #append>
            <VChip
              v-show="totalUnseenNotifications"
              size="small"
              color="primary"
              class="me-2"
            >
              {{ totalUnseenNotifications }} New
            </VChip>
            <IconBtn
              v-show="showMarkAll"
              size="34"
              @click="markAllReadOrUnread"
            >
              <VIcon
                size="20"
                color="high-emphasis"
                :icon="activeTab === 'chat' || hasUnreadInActiveTab ? 'tabler-mail' : 'tabler-mail-opened'"
              />

              <VTooltip
                activator="parent"
                location="start"
              >
                {{ markAllTooltip }}
              </VTooltip>
            </IconBtn>
          </template>
        </VCardItem>

        <!-- 👉 Notification types -->
        <VTabs
          v-model="activeTab"
          density="compact"
          grow
          show-arrows="false"
          class="notification-tabs"
        >
          <VTab value="system">
            <VIcon
              icon="tabler-bell"
              size="18"
              class="me-1"
            />
            System
            <VChip
              v-if="systemUnseen"
              size="x-small"
              color="primary"
              variant="flat"
              class="ms-2"
            >
              {{ systemUnseen }}
            </VChip>
          </VTab>

          <VTab value="chat">
            <VIcon
              icon="tabler-message-circle"
              size="18"
              class="me-1"
            />
            Chat
            <VChip
              v-if="chatUnseen"
              size="x-small"
              color="primary"
              variant="flat"
              class="ms-2"
            >
              {{ chatUnseen }}
            </VChip>
          </VTab>
        </VTabs>

        <VProgressLinear
          v-if="props.loading"
          indeterminate
          color="primary"
          height="2"
        />

        <VDivider />

        <!-- 👉 Notifications list -->
        <PerfectScrollbar
          :options="{ wheelPropagation: false }"
          style="max-block-size: 23.75rem;"
        >
          <VList class="notification-list rounded-0 py-0">
            <template
              v-for="(notification, index) in activeNotifications"
              :key="`${notification.source}-${notification.id}`"
            >
              <VDivider v-if="index > 0" />
              <VListItem
                link
                lines="one"
                min-height="66px"
                class="list-item-hover-class"
                @click="onNotificationClick(notification)"
              >
                <!-- Slot: Prepend -->
                <!-- Handles Avatar: Image, Icon, Text -->
                <div class="d-flex align-start gap-3">
                  <VAvatar
                    :color="notification.color && !notification.img ? notification.color : undefined"
                    :variant="notification.img ? undefined : 'tonal'"
                  >
                    <span v-if="notification.text">{{ avatarText(notification.text) }}</span>
                    <VImg
                      v-if="notification.img"
                      :src="notification.img"
                    />
                    <VIcon
                      v-if="notification.icon"
                      :icon="notification.icon"
                    />
                  </VAvatar>

                  <div>
                    <p class="text-sm font-weight-medium mb-1">
                      {{ notification.title }}
                    </p>
                    <p
                      v-if="notification.subtitle"
                      class="text-body-2 mb-2"
                      style=" letter-spacing: 0.4px !important; line-height: 18px;"
                    >
                      {{ notification.subtitle }}
                    </p>
                    <p
                      class="text-sm text-disabled mb-0"
                      style=" letter-spacing: 0.4px !important; line-height: 18px;"
                    >
                      {{ notification.time }}
                    </p>
                  </div>
                  <VSpacer />

                  <div class="d-flex flex-column align-end">
                    <VIcon
                      size="10"
                      icon="tabler-circle-filled"
                      :color="!notification.isSeen ? 'primary' : '#a8aaae'"
                      :class="`${notification.isSeen ? 'visible-in-hover' : ''}`"
                      class="mb-2"
                      @click.stop="toggleReadUnread(notification)"
                    />

                    <VIcon
                      v-if="notification.source !== 'chat'"
                      size="20"
                      icon="tabler-x"
                      class="visible-in-hover"
                      @click.stop="$emit('remove', notification.id)"
                    />
                  </div>
                </div>
              </VListItem>
            </template>

            <VListItem
              v-show="!activeNotifications.length && !props.loading"
              class="text-center text-medium-emphasis notification-empty"
              style="block-size: 72px;"
            >
              <VListItemTitle>{{ emptyMessage }}</VListItemTitle>
            </VListItem>
          </VList>
        </PerfectScrollbar>
      </VCard>
    </VMenu>
  </IconBtn>
</template>

<style lang="scss">
.notification-section {
  padding-block: 0.75rem;
  padding-inline: 1rem;
}

.notification-tabs {
  border-block-end: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));

  .v-chip {
    font-size: 0.6875rem;
  }
}

.notification-empty {
  justify-content: center;
}

// Bell vibration while there are unviewed notifications: rings for a moment,
// pauses, repeats - stops as soon as every notification is seen.
@keyframes notification-bell-vibrate {
  0% {
    transform: rotate(0deg);
  }

  5% {
    transform: rotate(14deg);
  }

  10% {
    transform: rotate(-14deg);
  }

  15% {
    transform: rotate(10deg);
  }

  20% {
    transform: rotate(-10deg);
  }

  25% {
    transform: rotate(4deg);
  }

  30% {
    transform: rotate(0deg);
  }

  100% {
    transform: rotate(0deg);
  }
}

.notification-bell-vibrate {
  animation: notification-bell-vibrate 2.5s ease-in-out infinite;
  transform-origin: top center;

  @media (prefers-reduced-motion: reduce) {
    animation: none;
  }
}

.list-item-hover-class {
  .visible-in-hover {
    display: none;
  }

  &:hover {
    .visible-in-hover {
      display: block;
    }
  }
}

.notification-list.v-list {
  .v-list-item {
    border-radius: 0 !important;
    margin: 0 !important;
    padding-block: 0.75rem !important;
  }
}

// Badge Style Override for Notification Badge
.notification-badge {
  .v-badge__badge {
    /* stylelint-disable-next-line liberty/use-logical-spec */
    min-width: 18px;
    padding: 0;
    block-size: 18px;
  }
}
</style>
