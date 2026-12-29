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

const activeUnseenLabel = computed(() => (
  activeUnseen.value === 1 ? '1 New' : `${activeUnseen.value} New`
))

const showMarkAll = computed(() => (
  activeTab.value === 'chat'
    ? hasUnreadInActiveTab.value
    : activeNotifications.value.length > 0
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
          <VCardTitle class="notification-title">
            Notifications
          </VCardTitle>

          <template #append>
            <VChip
              size="small"
              color="primary"
              variant="tonal"
              class="me-2 notification-count-chip"
              :class="{ 'notification-action--hidden': !activeUnseen }"
            >
              {{ activeUnseenLabel }}
            </VChip>
            <IconBtn
              size="34"
              :class="{ 'notification-action--hidden': !showMarkAll }"
              :aria-hidden="!showMarkAll"
              :tabindex="showMarkAll ? 0 : -1"
              @click="showMarkAll && markAllReadOrUnread()"
            >
              <VIcon
                size="20"
                color="high-emphasis"
                :icon="activeTab === 'chat' || hasUnreadInActiveTab ? 'tabler-mail' : 'tabler-mail-opened'"
              />

              <VTooltip
                v-if="showMarkAll"
                activator="parent"
                location="start"
              >
                {{ markAllTooltip }}
              </VTooltip>
            </IconBtn>
          </template>
        </VCardItem>

        <!-- 👉 Notification type switcher -->
        <div class="notification-switcher px-4 pb-3">
          <VBtnToggle
            v-model="activeTab"
            density="compact"
            mandatory
            variant="outlined"
            divided
            color="primary"
            class="notification-toggle"
          >
            <VBtn
              value="system"
              size="small"
              class="notification-toggle-btn"
            >
              <VIcon
                icon="tabler-bell"
                size="16"
                class="me-1"
              />
              <span>System</span>
              <VBadge
                v-if="systemUnseen"
                :content="systemUnseen"
                color="primary"
                inline
                class="ms-1"
              />
            </VBtn>
            <VBtn
              value="chat"
              size="small"
              class="notification-toggle-btn"
            >
              <VIcon
                icon="tabler-message-circle"
                size="16"
                class="me-1"
              />
              <span>Chat</span>
              <VBadge
                v-if="chatUnseen"
                :content="chatUnseen"
                color="primary"
                inline
                class="ms-1"
              />
            </VBtn>
          </VBtnToggle>
        </div>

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
          style="min-block-size: 8rem; max-block-size: 23.75rem;"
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

                  <div class="notification-content">
                    <p class="notification-item-title mb-1">
                      {{ notification.title }}
                    </p>
                    <p
                      v-if="notification.subtitle"
                      class="notification-item-subtitle mb-1"
                    >
                      {{ notification.subtitle }}
                    </p>
                    <p class="notification-item-time mb-0">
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

.notification-title {
  font-size: 1.0625rem;
  font-weight: 600;
  line-height: 1.4;
  letter-spacing: normal;
}

.notification-switcher {
  .notification-toggle {
    width: 100%;
    border-radius: 999px !important;
  }

  .notification-toggle-btn {
    flex: 1 1 0;
    border-radius: 999px !important;
    font-size: 0.8125rem;
    font-weight: 500;
    letter-spacing: normal;
    text-transform: none;
  }
}

.notification-content {
  min-width: 0;
}

.notification-item-title {
  color: rgba(var(--v-theme-on-surface), var(--v-high-emphasis-opacity));
  font-size: 0.875rem;
  font-weight: 500;
  line-height: 1.35;
}

.notification-item-subtitle {
  color: rgba(var(--v-theme-on-surface), var(--v-medium-emphasis-opacity));
  font-size: 0.8125rem;
  line-height: 1.4;
}

.notification-item-time {
  color: rgba(var(--v-theme-on-surface), 0.55);
  font-size: 0.75rem;
  line-height: 1.3;
}

.notification-action--hidden {
  opacity: 0;
  pointer-events: none;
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
