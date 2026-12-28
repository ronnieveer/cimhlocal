<script setup>
import { computed, ref, watch } from 'vue'
import { PerfectScrollbar } from 'vue3-perfect-scrollbar'
import { WALLPAPER_PRESETS } from '@/utils/messengerWallpaper'
import { presenceColor, presenceLabel, resolvePresenceStatus } from '@/utils/messengerPresence'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  conversation: { type: Object, default: null },
  currentUser: { type: Object, default: () => ({}) },
  currentUserId: { type: [String, Number, null], default: null },
  kind: { type: String, default: 'conversation' }, // self | conversation | member
  member: { type: Object, default: null },
  canManage: { type: Boolean, default: false },
  preferences: { type: Object, default: () => ({}) },
  presenceMap: { type: Object, default: () => ({}) },
  onlineUserIds: { type: Array, default: () => [] },
  now: { type: Number, default: () => Date.now() },
})

const emit = defineEmits([
  'update:modelValue',
  'close',
  'rename',
  'updateDescription',
  'uploadAvatar',
  'uploadProfileAvatar',
  'removeProfileAvatar',
  'addMembers',
  'updateRole',
  'removeMember',
  'setGroupWallpaper',
  'setWallpaper',
  'updatePresenceStatus',
  'updateRetention',
])

const asObject = value => (value && typeof value === 'object' && !Array.isArray(value) ? value : {})

const avatarInput = ref(null)
const titleModel = ref('')
const descriptionModel = ref('')

const isOpen = computed({
  get: () => props.modelValue,
  set: value => emit('update:modelValue', value),
})

const isSelf = computed(() => props.kind === 'self')
const isMember = computed(() => props.kind === 'member')
const isGroup = computed(() => props.conversation?.type === 'group' || props.conversation?.type === 'ticket')

const displayUser = computed(() => {
  if (isSelf.value)
    return props.currentUser || {}
  if (isMember.value)
    return props.member?.user || props.member || {}

  if (props.conversation?.type === 'dm')
    return props.conversation.avatar_user || {}

  return {}
})

const displayName = computed(() => {
  if (isMember.value)
    return displayUser.value?.name || 'Member'
  if (isSelf.value)
    return props.currentUser?.name || props.currentUser?.full_name || 'Your profile'
  if (props.conversation?.type === 'dm')
    return displayUser.value?.name || props.conversation?.title || 'Direct message'

  return props.conversation?.title || 'Conversation'
})

const displayRole = computed(() => {
  if (isSelf.value)
    return props.currentUser?.role_name || props.currentUser?.role || 'Member'
  if (isMember.value)
    return props.member?.role || 'member'
  if (isGroup.value)
    return `${activeParticipants.value.length} members`

  return displayUser.value?.user_name ? `@${displayUser.value.user_name}` : 'Direct message'
})

const resolveUserStatus = user => {
  const source = asObject(user)
  const details = asObject(props.presenceMap[String(source.id ?? source.user_id)])

  return resolvePresenceStatus({
    user: { ...source, ...details },
    presence: source.presence ?? details.status ?? null,
    onlineUserIds: props.onlineUserIds,
    now: props.now,
  })
}

const displayStatus = computed(() => resolveUserStatus(displayUser.value))

const selectedPresenceStatus = computed(() => {
  const value = String(props.preferences?.global?.presence_status ?? 'online')

  return ['busy', 'dnd', 'do_not_disturb'].includes(value) ? 'busy' : 'online'
})

const avatarText = value => {
  const parts = String(value || 'C').trim().split(/\s+/).filter(Boolean)

  return parts.slice(0, 2).map(part => part[0]?.toUpperCase() || '').join('') || 'C'
}

const avatarUrlFor = value => value?.user?.avatar_url || value?.user?.avatar || value?.avatar_url || value?.avatar || null

const title = computed(() => {
  if (isSelf.value)
    return 'Profile'
  if (isMember.value)
    return 'Member details'
  if (isGroup.value)
    return 'Group info'

  return 'Contact info'
})

const activeParticipants = computed(() => (props.conversation?.participants || []).filter(participant => (
  participant?.status == null || Number(participant.status) === 1
)))

const admins = computed(() => (props.conversation?.admins || []).length
  ? props.conversation.admins
  : activeParticipants.value.filter(participant => ['owner', 'admin'].includes(participant.role)))

const creator = computed(() => props.conversation?.created_by_user || props.conversation?.created_by || null)

const permissions = computed(() => {
  const list = props.conversation?.group_permissions || []
  const currentRole = props.conversation?.role || 'member'

  return list.filter(permission => permission.role === currentRole || permission.role === props.member?.role)
})

const personalWallpaper = computed(() => {
  if (isSelf.value)
    return props.preferences?.global?.wallpaper ?? null

  const conversations = props.preferences?.conversations || {}
  const key = props.conversation?.id == null ? null : String(props.conversation.id)

  return conversations[key]?.wallpaper ?? props.conversation?.wallpaper ?? null
})

const groupWallpaper = computed(() => props.conversation?.group_wallpaper ?? null)
const groupAvatarUrl = computed(() => props.conversation?.avatar_url || null)

const retentionOptions = [
  { title: 'Never Delete', value: null },
  { title: '1 Day', value: 1 },
  { title: '7 Days', value: 7 },
  { title: '15 Days', value: 15 },
  { title: '1 Month', value: 30 },
  { title: '3 Months', value: 90 },
  { title: '6 Months', value: 180 },
  { title: '12 Months', value: 365 },
  { title: '24 Months', value: 730 },
]

const retentionValue = computed(() => {
  const value = props.conversation?.message_retention_days
  const numeric = Number(value)

  return Number.isFinite(numeric) && numeric > 0 ? numeric : null
})

watch(() => props.conversation?.id, () => {
  titleModel.value = props.conversation?.title || ''
  descriptionModel.value = props.conversation?.description || ''
}, { immediate: true })

watch(() => props.modelValue, open => {
  if (!open)
    return

  titleModel.value = props.conversation?.title || ''
  descriptionModel.value = props.conversation?.description || ''
})

const roleLabel = role => {
  if (role === 'owner')
    return 'Owner'
  if (role === 'admin')
    return 'Admin'
  if (role === 'moderator')
    return 'Moderator'

  return 'Member'
}

const isAdmin = participant => ['owner', 'admin'].includes(participant?.role)
const isCurrentUser = participant => String(participant?.user_id ?? participant?.user?.id) === String(props.currentUserId)

const saveTitle = () => {
  const value = titleModel.value.trim()
  if (value && value !== props.conversation?.title)
    emit('rename', value)
}

const saveDescription = () => {
  const value = descriptionModel.value.trim()
  if (value !== (props.conversation?.description || ''))
    emit('updateDescription', value)
}

const triggerAvatarUpload = () => avatarInput.value?.click()

const onAvatarSelected = event => {
  const file = event.target?.files?.[0]
  if (file)
    emit(isSelf.value ? 'uploadProfileAvatar' : 'uploadAvatar', file)

  event.target.value = ''
}
</script>

<template>
  <VNavigationDrawer
    v-model="isOpen"
    absolute
    temporary
    touchless
    location="end"
    width="420"
    class="chat-profile-drawer"
    :scrim="false"
  >
    <VCard class="h-100 d-flex flex-column">
      <div class="d-flex align-center justify-space-between px-4 pt-3">
        <div class="text-h6">
          {{ title }}
        </div>
        <IconBtn
          aria-label="Close details"
          @click="emit('close')"
        >
          <VIcon icon="tabler-x" />
        </IconBtn>
      </div>

      <div class="text-center px-6 pt-4">
        <VBadge
          dot
          location="bottom right"
          offset-x="3"
          offset-y="3"
          bordered
          :color="presenceColor(displayStatus)"
          :model-value="!isGroup"
        >
          <VAvatar
            size="84"
            color="primary"
            variant="tonal"
          >
            <VImg
              v-if="(isGroup && groupAvatarUrl) || (!isGroup && displayUser?.avatar_url)"
              :src="isGroup ? groupAvatarUrl : displayUser.avatar_url"
              :alt="displayName"
            />
            <VIcon
              v-else-if="isGroup"
              icon="tabler-users"
              size="40"
            />
            <span
              v-else
              class="text-3xl"
            >{{ avatarText(displayName) }}</span>
          </VAvatar>
        </VBadge>
        <h5 class="text-h5 mt-4">
          {{ displayName }}
        </h5>
        <p class="text-capitalize text-body-1 text-medium-emphasis mb-0">
          {{ displayRole }}
        </p>
        <p
          v-if="!isGroup"
          class="text-caption mb-0"
          :class="`text-${presenceColor(displayStatus)}`"
        >
          {{ presenceLabel(displayStatus) }}
        </p>

        <div class="d-flex align-center justify-center ga-2 mt-3">
          <VBtn
            v-if="(isGroup && props.canManage) || isSelf"
            size="x-small"
            variant="tonal"
            prepend-icon="tabler-camera"
            @click="triggerAvatarUpload"
          >
            {{ isGroup ? 'Change image' : 'Change photo' }}
          </VBtn>
          <VBtn
            v-if="isSelf && displayUser?.avatar_url"
            size="x-small"
            variant="text"
            color="error"
            @click="emit('removeProfileAvatar')"
          >
            Remove
          </VBtn>
        </div>
        <input
          ref="avatarInput"
          type="file"
          accept="image/png,image/jpeg,image/webp,image/gif"
          class="d-none"
          @change="onAvatarSelected"
        >
      </div>

      <PerfectScrollbar
        class="flex-grow-1 px-6 py-4"
        :options="{ wheelPropagation: false }"
      >
        <template v-if="isSelf">
          <div class="mb-6">
            <div class="text-xs text-disabled mb-1">
              ACCOUNT
            </div>
            <div class="d-flex align-center pa-2">
              <VIcon
                icon="tabler-mail"
                size="20"
                class="me-3"
              />
              <span class="text-body-2">{{ props.currentUser?.email || '—' }}</span>
            </div>
            <div class="d-flex align-center pa-2">
              <VIcon
                icon="tabler-at"
                size="20"
                class="me-3"
              />
              <span class="text-body-2">{{ props.currentUser?.user_name || '—' }}</span>
            </div>
          </div>
          <div class="mb-6">
            <div class="text-xs text-disabled mb-2">
              CHAT STATUS
            </div>
            <VSelect
              :model-value="selectedPresenceStatus"
              :items="[
                { title: 'Active', value: 'online' },
                { title: 'Busy / DND', value: 'busy' },
              ]"
              density="compact"
              variant="outlined"
              hide-details
              @update:model-value="value => emit('updatePresenceStatus', value)"
            />
          </div>
          <div class="mb-6">
            <div class="text-xs text-disabled mb-2">
              YOUR CHAT WALLPAPER
            </div>
            <div class="d-flex flex-wrap ga-2">
              <VBtn
                v-for="preset in WALLPAPER_PRESETS"
                :key="String(preset.value)"
                size="small"
                :variant="personalWallpaper === preset.value ? 'flat' : 'tonal'"
                :color="personalWallpaper === preset.value ? 'primary' : undefined"
                @click="emit('setWallpaper', preset.value)"
              >
                <span
                  class="wallpaper-swatch me-2"
                  :style="{ background: preset.swatch }"
                />
                {{ preset.label }}
              </VBtn>
            </div>
          </div>
        </template>

        <template v-else-if="isMember">
          <div class="mb-6">
            <div class="text-xs text-disabled mb-1">
              CONTACT
            </div>
            <div class="d-flex align-center pa-2">
              <VIcon
                icon="tabler-mail"
                size="20"
                class="me-3"
              />
              <span class="text-body-2">{{ displayUser?.email || '—' }}</span>
            </div>
            <div class="d-flex align-center pa-2">
              <VIcon
                icon="tabler-at"
                size="20"
                class="me-3"
              />
              <span class="text-body-2">{{ displayUser?.user_name ? `@${displayUser.user_name}` : '—' }}</span>
            </div>
          </div>
        </template>

        <template v-else-if="isGroup">
          <div class="mb-6">
            <div class="text-xs text-disabled mb-2">
              GROUP NAME
            </div>
            <VTextField
              v-if="props.canManage"
              v-model="titleModel"
              density="compact"
              variant="outlined"
              hide-details
              maxlength="255"
            />
            <p
              v-else
              class="text-body-1 mb-0"
            >
              {{ props.conversation?.title }}
            </p>
            <VBtn
              v-if="props.canManage"
              size="x-small"
              color="primary"
              class="mt-2"
              @click="saveTitle"
            >
              Save name
            </VBtn>
          </div>

          <div class="mb-6">
            <div class="text-xs text-disabled mb-2">
              DESCRIPTION
            </div>
            <VTextarea
              v-if="props.canManage"
              v-model="descriptionModel"
              density="compact"
              variant="outlined"
              hide-details
              auto-grow
              rows="2"
              maxlength="2000"
            />
            <p
              v-else
              class="text-body-2 text-medium-emphasis mb-0"
            >
              {{ props.conversation?.description || 'No description' }}
            </p>
            <VBtn
              v-if="props.canManage"
              size="x-small"
              color="primary"
              class="mt-2"
              @click="saveDescription"
            >
              Save description
            </VBtn>
          </div>

          <div
            v-if="creator"
            class="mb-6"
          >
            <div class="text-xs text-disabled mb-2">
              CREATED BY
            </div>
            <div class="d-flex align-center pa-2">
              <VAvatar
                size="32"
                color="primary"
                variant="tonal"
              >
                <VImg
                  v-if="avatarUrlFor(creator) || avatarUrlFor(props.conversation?.created_by)"
                  :src="avatarUrlFor(creator) || avatarUrlFor(props.conversation?.created_by)"
                />
                <span v-else>{{ avatarText(creator.name || props.conversation?.created_by?.name) }}</span>
              </VAvatar>
              <div class="ms-3">
                <div class="text-body-2 font-weight-medium">
                  {{ creator.name || props.conversation?.created_by?.name || 'Unknown' }}
                </div>
                <div class="text-xs text-medium-emphasis">
                  {{ props.conversation?.created_at ? new Date(props.conversation.created_at).toLocaleDateString() : '' }}
                </div>
              </div>
            </div>
          </div>

          <div class="mb-6">
            <div class="text-xs text-disabled mb-2">
              ADMINS
            </div>
            <div
              v-for="admin in admins"
              :key="`admin-${admin.id || admin.user_id}`"
              class="d-flex align-center pa-2"
            >
              <VBadge
                dot
                location="bottom right"
                offset-x="2"
                offset-y="2"
                bordered
                :color="presenceColor(resolveUserStatus(admin))"
              >
                <VAvatar
                  size="32"
                  color="primary"
                  variant="tonal"
                >
                  <VImg
                    v-if="avatarUrlFor(admin)"
                    :src="avatarUrlFor(admin)"
                  />
                  <span v-else>{{ avatarText(admin.name || admin.user?.name) }}</span>
                </VAvatar>
              </VBadge>
              <div class="ms-3 flex-grow-1">
                <div class="text-body-2 font-weight-medium">
                  {{ admin.name || admin.user?.name || 'Admin' }}
                </div>
                <div class="text-xs text-medium-emphasis">
                  {{ roleLabel(admin.role) }}
                </div>
              </div>
            </div>
          </div>

          <div class="mb-6">
            <div class="d-flex align-center justify-space-between mb-2">
              <div class="text-xs text-disabled">
                MEMBERS ({{ activeParticipants.length }})
              </div>
              <VBtn
                v-if="props.canManage"
                size="x-small"
                variant="text"
                prepend-icon="tabler-user-plus"
                @click="emit('addMembers')"
              >
                Add member
              </VBtn>
            </div>
            <div
              v-for="participant in activeParticipants"
              :key="participant.id"
              class="d-flex align-center pa-2"
            >
              <VBadge
                dot
                location="bottom right"
                offset-x="2"
                offset-y="2"
                bordered
                :color="presenceColor(resolveUserStatus(participant.user))"
              >
                <VAvatar
                  size="32"
                  :color="isAdmin(participant) ? 'primary' : undefined"
                  variant="tonal"
                >
                  <VImg
                    v-if="avatarUrlFor(participant)"
                    :src="avatarUrlFor(participant)"
                  />
                  <span v-else>{{ avatarText(participant.user?.name || 'Member') }}</span>
                </VAvatar>
              </VBadge>
              <div class="ms-3 flex-grow-1 min-width-0">
                <div class="text-body-2 font-weight-medium text-truncate">
                  {{ participant.user?.name || 'Member' }}
                  <span
                    v-if="isCurrentUser(participant)"
                    class="text-disabled"
                  >(you)</span>
                </div>
                <div class="text-xs text-medium-emphasis">
                  {{ participant.user?.user_name ? `@${participant.user.user_name}` : '—' }}
                </div>
              </div>
              <VSelect
                v-if="props.canManage && !isCurrentUser(participant)"
                :model-value="participant.role"
                :items="['owner', 'admin', 'moderator', 'member']"
                density="compact"
                variant="outlined"
                hide-details
                class="role-select"
                @update:model-value="value => emit('updateRole', participant, value)"
              />
              <IconBtn
                v-if="props.canManage && !isCurrentUser(participant)"
                size="small"
                variant="text"
                color="error"
                :aria-label="`Remove ${participant.user?.name || 'member'}`"
                @click="emit('removeMember', participant)"
              >
                <VIcon icon="tabler-user-minus" />
              </IconBtn>
              <VChip
                v-else
                size="x-small"
                variant="tonal"
              >
                {{ roleLabel(participant.role) }}
              </VChip>
            </div>
          </div>

          <div class="mb-6">
            <div class="text-xs text-disabled mb-2">
              PERMISSIONS
            </div>
            <div
              v-if="permissions.length"
              class="d-flex flex-wrap ga-2"
            >
              <VChip
                v-for="permission in permissions"
                :key="`${permission.role}-${permission.permission_key}`"
                size="x-small"
                :color="permission.allowed ? 'success' : 'error'"
                variant="tonal"
              >
                {{ permission.permission_key.replaceAll('_', ' ') }}
              </VChip>
            </div>
            <p
              v-else
              class="text-body-2 text-medium-emphasis mb-0"
            >
              {{ props.conversation?.permissions?.can_write === false ? 'Read only' : 'Can send messages and mention members' }}
            </p>
          </div>

          <div
            v-if="props.canManage"
            class="mb-6"
          >
            <div class="text-xs text-disabled mb-2">
              GROUP WALLPAPER
            </div>
            <div class="d-flex flex-wrap ga-2">
              <VBtn
                v-for="preset in WALLPAPER_PRESETS"
                :key="String(preset.value)"
                size="small"
                :variant="groupWallpaper === preset.value ? 'flat' : 'tonal'"
                :color="groupWallpaper === preset.value ? 'primary' : undefined"
                @click="emit('setGroupWallpaper', preset.value)"
              >
                <span
                  class="wallpaper-swatch me-2"
                  :style="{ background: preset.swatch }"
                />
                {{ preset.label }}
              </VBtn>
            </div>
          </div>

          <div
            v-if="props.canManage"
            class="mb-6"
          >
            <div class="text-xs text-disabled mb-2">
              MESSAGE RETENTION
            </div>
            <VSelect
              :model-value="retentionValue"
              :items="retentionOptions"
              item-title="title"
              item-value="value"
              density="compact"
              variant="outlined"
              hide-details
              @update:model-value="value => emit('updateRetention', value)"
            />
            <p class="text-xs text-medium-emphasis mt-2 mb-0">
              Automatically deletes regular messages for all group members. System events are kept.
            </p>
          </div>
        </template>

        <template v-else>
          <div class="mb-6">
            <div class="text-xs text-disabled mb-1">
              CONTACT
            </div>
            <div class="d-flex align-center pa-2">
              <VIcon
                icon="tabler-mail"
                size="20"
                class="me-3"
              />
              <span class="text-body-2">{{ displayUser?.email || '—' }}</span>
            </div>
            <div class="d-flex align-center pa-2">
              <VIcon
                icon="tabler-at"
                size="20"
                class="me-3"
              />
              <span class="text-body-2">{{ displayUser?.user_name ? `@${displayUser.user_name}` : '—' }}</span>
            </div>
          </div>
          <div class="mb-6">
            <div class="text-xs text-disabled mb-2">
              THIS CHAT WALLPAPER
            </div>
            <div class="d-flex flex-wrap ga-2">
              <VBtn
                v-for="preset in WALLPAPER_PRESETS"
                :key="String(preset.value)"
                size="small"
                :variant="personalWallpaper === preset.value ? 'flat' : 'tonal'"
                :color="personalWallpaper === preset.value ? 'primary' : undefined"
                @click="emit('setWallpaper', preset.value)"
              >
                <span
                  class="wallpaper-swatch me-2"
                  :style="{ background: preset.swatch }"
                />
                {{ preset.label }}
              </VBtn>
            </div>
          </div>
        </template>
      </PerfectScrollbar>
    </VCard>
  </VNavigationDrawer>
</template>

<style scoped lang="scss">
.chat-profile-drawer {
  border-inline-start: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));

  :deep(.v-navigation-drawer__content) {
    display: flex;
    flex-direction: column;
  }
}

.wallpaper-swatch {
  display: inline-block;
  width: 14px;
  height: 14px;
  border: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
  border-radius: 4px;
}

.role-select {
  max-width: 110px;
  margin-inline-end: 4px;
}

.min-width-0 {
  min-width: 0;
}
</style>
