<script setup>
import { menuInfo } from '@/utils/menuInfo'

definePage({
  meta: {
    action: 'read',
    subject: 'billing-invoices',
  },
})
</script>

<template>
  <div>
    <PageTitle
      title="Invoices"
      :info="menuInfo('billing-invoices')"
    />

    <ModulePlaceholder />
  </div>
</template>