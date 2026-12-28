<script setup>
import { useAuthStore } from '@/stores/auth'
import { useToast } from '@/composables/useToast'

const authStore = useAuthStore()
const { success: toastSuccess, error: toastError } = useToast()

const centers = computed(() => authStore.centers)
const activeCenter = computed(() => authStore.activeCenter)

const centerLabel = center => [center?.companyShortName, center?.centerName].filter(Boolean).join(' - ')

const switchCenter = async center => {
  if (center.centerID === authStore.activeCenterId)
    return

  try {
    await authStore.switchCenter(center.centerID)
    toastSuccess(`Center changed to ${center.centerName}.`)
  }
  catch {
    toastError('Unable to change the active center.')
  }
}
</script>

<template>
  <!-- Single center: show name as plain text, no dropdown -->
  <span
    v-if="centers.length === 1"
    class="d-flex align-center"
  >
    <span class="center-label font-weight-medium ms-1">
      <VIcon
        size="17"
        icon="tabler-map-pin"
        class="me-0.5"
      />
      {{ activeCenter?.companyShortName }} - {{ activeCenter?.centerName }}
    </span>
  </span>

  <!-- Multiple centers: show dropdown menu -->
  <div
    v-else
    class="center-switcher-wrapper"
  >
    <VMenu
      offset="12px"
      location="bottom"
    >
      <template #activator="{ props }">
        <button
          v-bind="props"
          type="button"
          class="me-1"
          :aria-label="`Active center: ${centerLabel(activeCenter)}`"
          style="color: rgba(var(--v-theme-on-surface), var(--v-high-emphasis-opacity)); caret-color: rgba(var(--v-theme-on-surface), var(--v-high-emphasis-opacity)); background: none; border: none; padding: 0; cursor: pointer; display: inline-flex; align-items: center;"
        >
          <VIcon
            size="22"
            icon="tabler-map-pin"
          />

          <span class="center-label d-none d-md-inline-flex ms-1 font-weight-medium">
            {{ centerLabel(activeCenter) }}
          </span>

          <VTooltip
            activator="parent"
            open-delay="0"
            scroll-strategy="close"
          >
            <span>Change center</span>
          </VTooltip>
        </button>
      </template>

      <VList
        min-width="250"
        max-height="320"
        class="py-2"
      >
        <VListItem
          v-for="center in centers"
          :key="center.centerID"
          :active="center.centerID === authStore.activeCenterId"
          color="primary"
          @click="switchCenter(center)"
        >
          <template #prepend>
            <VIcon icon="tabler-map-pin" />
          </template>

          <VListItemTitle>
            {{ centerLabel(center) }}{{ center.is_main ? ' (Main)' : '' }}
          </VListItemTitle>
        </VListItem>
      </VList>
    </VMenu>
  </div>
</template>

<style scoped>
.center-label {
  font-size: 20px;
  color: #b22222;
  transition: color 0.2s ease;
}

.center-label:hover {
  color: #b22222;
}

.center-switcher-wrapper button .v-icon {
  color: #b22222;
}

.center-switcher-wrapper button:hover .center-label,
.center-switcher-wrapper button:hover .v-icon {
  color: #b22222;
}

.v-theme--dark .center-label {
  color: rgb(var(--v-theme-primary));
}

.v-theme--dark .center-label:hover {
  color: #ffffff;
}

.v-theme--dark .center-switcher-wrapper button .v-icon {
  color: rgb(var(--v-theme-primary));
}

.v-theme--dark .center-switcher-wrapper button:hover .center-label,
.v-theme--dark .center-switcher-wrapper button:hover .v-icon {
  color: #ffffff;
}

.center-switcher-wrapper {
  position: relative;
}
</style>