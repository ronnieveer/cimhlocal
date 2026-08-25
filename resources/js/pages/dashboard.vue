<script setup>
import { useAuthStore } from '@/stores/auth'

definePage({
  meta: {
    // Mandatory landing page for every authenticated user - the router guard
    // lets anyone signed in through, regardless of ACL grants.
    homePage: true,
  },
})

const authStore = useAuthStore()

const userName = computed(() => authStore.user?.name || 'User')

const statsCards = [
  { title: 'Patients Today', value: '—', icon: 'tabler-heartbeat', color: 'primary' },
  { title: 'Appointments', value: '—', icon: 'tabler-calendar-event', color: 'success' },
  { title: 'IPD Occupancy', value: '—', icon: 'tabler-bed', color: 'info' },
  { title: 'Stock Alerts', value: '—', icon: 'tabler-alert-triangle', color: 'warning' },
]
</script>

<template>
  <div>
    <PageTitle
      title="Dashboard"
      :breadcrumbs="['Home', 'Dashboard']"
    />

    <VRow class="match-height">
      <!-- 👉 Welcome card -->
      <VCol cols="12">
        <VCard>
          <VCardText class="d-flex align-center flex-wrap gap-4 py-6">
            <VAvatar
              color="primary"
              variant="tonal"
              size="52"
              rounded
            >
              <VIcon
                icon="tabler-layout-dashboard"
                size="28"
              />
            </VAvatar>

            <div>
              <h5 class="text-h5 mb-1">
                Welcome back, {{ userName }}! 👋
              </h5>
              <p class="text-body-2 text-disabled mb-0">
                Here is an overview of today's hospital activity.
              </p>
            </div>
          </VCardText>
        </VCard>
      </VCol>

      <!-- 👉 Stats cards -->
      <VCol
        v-for="card in statsCards"
        :key="card.title"
        cols="12"
        sm="6"
        lg="3"
      >
        <VCard>
          <VCardText class="d-flex align-center gap-4 py-6">
            <VAvatar
              :color="card.color"
              variant="tonal"
              size="48"
              rounded
            >
              <VIcon
                :icon="card.icon"
                size="26"
              />
            </VAvatar>

            <div>
              <p class="text-body-2 text-disabled mb-1">
                {{ card.title }}
              </p>
              <h6 class="text-h6 mb-0">
                {{ card.value }}
              </h6>
            </div>
          </VCardText>
        </VCard>
      </VCol>

      <!-- 👉 Modules under construction -->
      <VCol cols="12">
        <ModulePlaceholder
          title="Hospital Dashboard Widgets"
          description="Live statistics, charts and quick actions for each module will appear here as the modules are built out."
          icon="tabler-chart-area-line-filled"
        />
      </VCol>
    </VRow>
  </div>
</template>
