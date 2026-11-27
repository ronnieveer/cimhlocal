<script setup>
import { animations } from '@formkit/drag-and-drop'
import { dragAndDrop } from '@formkit/drag-and-drop/vue'
import { PerfectScrollbar } from 'vue3-perfect-scrollbar'

const props = defineProps({
  togglerIcon: {
    type: String,
    required: false,
    default: 'tabler-layout-grid-add',
  },
})

const MAX_SHORTCUTS = 6

// Catalog of destinations a user can pin into their tray
const CATALOG = [
  { icon: 'tabler-calendar', title: 'Calendar', subtitle: 'Appointments', to: { name: 'apps-calendar' } },
  { icon: 'tabler-file-dollar', title: 'Invoice App', subtitle: 'Manage Accounts', to: { name: 'apps-invoice-list' } },
  { icon: 'tabler-user', title: 'Users', subtitle: 'Manage Users', to: { name: 'acl-users' } },
  { icon: 'tabler-users', title: 'Role Management', subtitle: 'Permission', to: { name: 'acl-roles' } },
  { icon: 'tabler-world', title: 'Country Master', subtitle: 'Masters', to: { name: 'masters-country' } },
  { icon: 'tabler-map-pin', title: 'Center Master', subtitle: 'Masters', to: { name: 'masters-center' } },
  { icon: 'tabler-heartbeat', title: 'Patients', subtitle: 'Clinical', to: { name: 'patients-list' } },
  { icon: 'tabler-calendar-event', title: 'Appointments', subtitle: 'Clinical', to: { name: 'appointments' } },
  { icon: 'tabler-report-analytics', title: 'Reports', subtitle: 'Analytics', to: { name: 'reports' } },
  { icon: 'tabler-device-desktop-analytics', title: 'Dashboard', subtitle: 'Dashboard Analytics', to: { name: 'dashboards-analytics' } },
  {
    icon: 'tabler-settings',
    title: 'Settings',
    subtitle: 'Account Settings',
    to: { name: 'pages-account-settings-tab', params: { tab: 'account' } },
  },
]

const router = useRouter()
const refShortcutGrid = ref()

const loading = ref(true)
const saving = ref(false)
const localShortcuts = ref([])
const savedSnapshot = ref('[]')
const isPickerOpen = ref(false)
const snackbar = ref({ show: false, text: '', color: 'success' })

const showToast = (text, color = 'success') => {
  snackbar.value = { show: false, text, color }
  requestAnimationFrame(() => {
    snackbar.value = { show: true, text, color }
  })
}

const serialize = list => JSON.stringify(list.map(s => ({ t: s.title, r: s.to })))
const isDirty = computed(() => serialize(localShortcuts.value) !== savedSnapshot.value)

const emptySlotCount = computed(() => Math.max(0, MAX_SHORTCUTS - localShortcuts.value.length))

// Catalog entries not already pinned to the tray
const availableCatalog = computed(() =>
  CATALOG.filter(item => !localShortcuts.value.some(s => JSON.stringify(s.to) === JSON.stringify(item.to))))

// Search filter for the add-shortcut picker
const shortcutSearch = ref('')

const filteredCatalog = computed(() => {
  const q = (shortcutSearch.value || '').trim().toLowerCase()
  if (!q)
    return availableCatalog.value

  return availableCatalog.value.filter(item =>
    `${item.title} ${item.subtitle}`.toLowerCase().includes(q))
})

const loadShortcuts = async () => {
  loading.value = true

  try {
    const res = await $api('/shortcuts')

    localShortcuts.value = res.shortcuts.map(s => ({
      icon: s.iconClass,
      title: s.title,
      subtitle: s.subtitle || '',
      to: JSON.parse(s.routeTo),
    }))
  }
  catch {
    // First visit / offline: fall back to the default tray
    localShortcuts.value = CATALOG.slice(0, MAX_SHORTCUTS)
  }
  finally {
    savedSnapshot.value = serialize(localShortcuts.value)
    loading.value = false
  }
}

// 👉 drag & drop reorder (same engine as Kanban) - filled tiles only
dragAndDrop({
  parent: refShortcutGrid,
  values: localShortcuts,
  draggable: el => el.classList?.contains('shortcut-item'),
  plugins: [animations()],
})

const removeShortcut = index => {
  localShortcuts.value.splice(index, 1)
}

const addShortcut = item => {
  if (localShortcuts.value.length >= MAX_SHORTCUTS)
    return

  localShortcuts.value.push({ ...item })
  isPickerOpen.value = false
}

const saveShortcuts = async () => {
  saving.value = true

  try {
    const res = await $api('/shortcuts', {
      method: 'PUT',
      body: {
        shortcuts: localShortcuts.value.map(s => ({
          title: s.title,
          subtitle: s.subtitle || null,
          icon: s.icon,
          to: JSON.stringify(s.to),
        })),
      },
    })

    localShortcuts.value = res.shortcuts.map(s => ({
      icon: s.iconClass,
      title: s.title,
      subtitle: s.subtitle || '',
      to: JSON.parse(s.routeTo),
    }))
    savedSnapshot.value = serialize(localShortcuts.value)
    showToast('Shortcuts saved.')
  }
  catch {
    showToast('Failed to save shortcuts.', 'error')
  }
  finally {
    saving.value = false
  }
}

onMounted(loadShortcuts)
</script>

<template>
  <div>
    <IconBtn>
      <VIcon :icon="props?.togglerIcon || 'tabler-layout-grid-add'" />
      <VTooltip
        activator="parent"
        location="bottom"
      >
        <span>Shortcuts</span>
      </VTooltip>

      <VMenu
        activator="parent"
        offset="12px"
        location="bottom end"
        :close-on-content-click="false"
      >
        <VCard
          :width="$vuetify.display.smAndDown ? 330 : 380"
          max-height="560"
          class="d-flex flex-column"
          :loading="loading"
        >
          <VCardItem class="py-3">
            <div class="d-flex align-center gap-2">
              <h6 class="text-base font-weight-medium mb-0">
                {{ $t("Shortcut") }}
              </h6>

              <VTooltip
                location="bottom start"
                max-width="260"
                open-delay="150"
              >
                <template #activator="{ props: activatorProps }">
                  <VIcon
                    v-bind="activatorProps"
                    icon="tabler-info-circle"
                    size="18"
                    class="text-medium-emphasis cursor-pointer"
                  />
                </template>
                <span>Hold &amp; drag tiles to rearrange. Max {{ MAX_SHORTCUTS }} shortcuts per user — use ✕ to remove, + to add.</span>
              </VTooltip>
            </div>

            <template #append>
              <IconBtn
                size="small"
                color="primary"
                :disabled="emptySlotCount === 0"
                @click="isPickerOpen = true"
              >
                <VIcon
                  size="20"
                  icon="tabler-plus"
                />
                <VTooltip
                  activator="parent"
                  location="top"
                >
                  <span>Add shortcut</span>
                </VTooltip>
              </IconBtn>
            </template>
          </VCardItem>

          <VDivider />

          <PerfectScrollbar :options="{ wheelPropagation: false }">
            <!--
              ℹ️ Plain element on purpose: the drag library needs a real DOM
              node as parent - a component ref (VRow) won't work. 
            -->
            <div
              ref="refShortcutGrid"
              class="d-flex flex-wrap ma-0 mt-n1"
            >
              <!-- 👉 Filled, draggable tiles -->
              <VCol
                v-for="(shortcut, index) in localShortcuts"
                :key="shortcut.title"
                cols="6"
                class="text-center border-t cursor-pointer pa-6 shortcut-icon shortcut-item position-relative"
                :class="(index + 1) % 2 ? 'border-e' : ''"
                @click="router.push(shortcut.to)"
              >
                <IconBtn
                  size="x-small"
                  class="shortcut-remove"
                  color="error"
                  @click.stop="removeShortcut(index)"
                >
                  <VIcon
                    size="14"
                    icon="tabler-x"
                  />
                </IconBtn>

                <VAvatar
                  variant="tonal"
                  size="50"
                >
                  <VIcon
                    size="26"
                    color="high-emphasis"
                    :icon="shortcut.icon"
                  />
                </VAvatar>

                <h6 class="text-base font-weight-medium mt-3 mb-0">
                  {{ $t(shortcut.title) }}
                </h6>
                <p class="text-sm mb-0">
                  {{ $t(shortcut.subtitle) }}
                </p>
              </VCol>

              <!-- 👉 Empty placeholders -->
              <VCol
                v-for="n in emptySlotCount"
                :key="`empty-${n}`"
                cols="6"
                class="border-t pa-6"
                :class="(localShortcuts.length + n) % 2 ? 'border-e' : ''"
              >
                <button
                  type="button"
                  class="shortcut-empty w-100"
                  :disabled="isPickerOpen"
                  @click="isPickerOpen = true"
                >
                  <VIcon
                    size="26"
                    icon="tabler-plus"
                    class="mb-2"
                  />
                  <span class="text-sm">Add</span>
                </button>
              </VCol>
            </div>
          </PerfectScrollbar>

          <VDivider />

          <VCardText class="py-3">
            <VBtn
              block
              :disabled="!isDirty"
              :loading="saving"
              @click="saveShortcuts"
            >
              Save shortcuts
            </VBtn>
          </VCardText>
        </VCard>
      </VMenu>
    </IconBtn>

    <!-- 👉 Add-shortcut picker -->
    <VDialog
      v-model="isPickerOpen"
      max-width="420"
      @after-leave="shortcutSearch = ''"
    >
      <VCard title="Add a shortcut">
        <template #append>
          <IconBtn @click="isPickerOpen = false">
            <VIcon icon="tabler-x" />
          </IconBtn>
        </template>

        <VCardText class="pt-2">
          <VTextField
            v-model="shortcutSearch"
            placeholder="Search pages…"
            prepend-inner-icon="tabler-search"
            clearable
            density="comfortable"
            hide-details
            class="mb-3"
          />

          <VList class="picker-list pa-0">
            <VListItem
              v-for="item in filteredCatalog"
              :key="item.title"
              rounded
              class="mb-1"
              @click="addShortcut(item)"
            >
              <template #prepend>
                <VAvatar
                  variant="tonal"
                  size="36"
                >
                  <VIcon :icon="item.icon" />
                </VAvatar>
              </template>

              <VListItemTitle>{{ item.title }}</VListItemTitle>
              <VListItemSubtitle>{{ item.subtitle }}</VListItemSubtitle>
            </VListItem>

            <div
              v-if="!filteredCatalog.length"
              class="text-center text-body-2 text-disabled py-4"
            >
              {{ availableCatalog.length ? 'No pages match your search.' : 'All available pages are already pinned.' }}
            </div>
          </VList>
        </VCardText>
      </VCard>
    </VDialog>

    <VSnackbar
      v-model="snackbar.show"
      :color="snackbar.color"
      location="top end"
      timeout="2500"
    >
      {{ snackbar.text }}
    </VSnackbar>
  </div>
</template>

<style lang="scss">
.shortcut-icon:hover {
  background-color: rgba(var(--v-theme-on-surface), var(--v-hover-opacity));

  .shortcut-remove {
    opacity: 1 !important;
    pointer-events: auto;
  }
}

.shortcut-remove {
  position: absolute !important;
  inset-block-start: 6px;
  inset-inline-end: 6px;
  opacity: 0;
  pointer-events: none;
}

.shortcut-item {
  touch-action: none;

  &.dragging {
    opacity: 0.6;
  }
}

.shortcut-empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  min-block-size: 118px;
  border: 1px dashed rgba(var(--v-border-color), var(--v-border-opacity));
  border-radius: 8px;
  color: rgba(var(--v-theme-on-surface), var(--v-medium-emphasis-opacity));
  cursor: pointer;
  transition: border-color 0.15s ease;

  &:hover:not(:disabled) {
    border-color: rgb(var(--v-theme-primary));
    color: rgb(var(--v-theme-primary));
  }
}
</style>
