<script setup>
import { useAuthStore } from '@/stores/auth'
import { useRouter } from 'vue-router'

definePage({
  meta: {
    // Mandatory landing page for every authenticated user - the router guard
    // lets anyone signed in through, regardless of ACL grants.
    homePage: true,
  },
})

const authStore = useAuthStore()
const router = useRouter()

const userName = computed(() => authStore.user?.name || 'User')

const statsCards = [
  { title: 'Patients Today', value: '—', icon: 'tabler-heartbeat', color: 'primary' },
  { title: 'Appointments', value: '—', icon: 'tabler-calendar-event', color: 'success' },
  { title: 'IPD Occupancy', value: '—', icon: 'tabler-bed', color: 'info' },
  { title: 'Stock Alerts', value: '—', icon: 'tabler-alert-triangle', color: 'warning' },
]

const quickLinks = [
  { title: 'Patients', icon: 'tabler-users', to: { name: 'patients-list' }, color: 'primary' },
  { title: 'Appointments', icon: 'tabler-calendar-event', to: { name: 'appointments' }, color: 'success' },
  { title: 'Agency Master', icon: 'tabler-building-store', to: { name: 'masters-agency' }, color: 'info' },
  { title: 'Reports', icon: 'tabler-report', to: { name: 'reports' }, color: 'warning' },
]
</script>

<template>
  <div>
    <PageTitle title="Dashboard" />

    <VRow class="match-height">
      <!-- Welcome card -->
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
                Welcome back, {{ userName }}!
              </h5>
              <p class="text-body-2 text-disabled mb-0">
                Here is an overview of today's hospital activity.
              </p>
            </div>
          </VCardText>
        </VCard>
      </VCol>

      <!-- Stats cards -->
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

      <!-- Quick actions -->
      <VCol cols="12">
        <VCard>
          <VCardItem class="pb-2">
            <VCardTitle>Quick actions</VCardTitle>
            <VCardSubtitle>Jump to frequently used modules</VCardSubtitle>
          </VCardItem>
          <VDivider />
          <VCardText class="d-flex flex-wrap gap-3 py-4">
            <VBtn
              v-for="link in quickLinks"
              :key="link.title"
              :color="link.color"
              variant="tonal"
              :prepend-icon="link.icon"
              @click="router.push(link.to)"
            >
              {{ link.title }}
            </VBtn>
          </VCardText>
        </VCard>
      </VCol>

      <!-- Widgets placeholder -->
      <VCol cols="12">
        <EmptyState
          icon="tabler-chart-area-line-filled"
          title="Hospital Dashboard Widgets"
          description="Live statistics, charts and quick actions for each module will appear here as the modules are built out."
        />
      </VCol>
    </VRow>
  </div>
</template>