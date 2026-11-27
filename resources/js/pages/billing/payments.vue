<script setup>
import { menuInfo } from '@/utils/menuInfo'

definePage({
  meta: {
    action: 'read',
    subject: 'billing-payments',
  },
})
</script>

<template>
  <div>
    <PageTitle
      title="Payments"
      :info="menuInfo('billing-payments')"
    />

    <ModulePlaceholder />
  </div>
</template>