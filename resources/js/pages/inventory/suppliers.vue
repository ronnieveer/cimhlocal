<script setup>
import { menuInfo } from '@/utils/menuInfo'

definePage({
  meta: {
    action: 'read',
    subject: 'inventory-suppliers',
  },
})
</script>

<template>
  <div>
    <PageTitle
      title="Suppliers"
      :info="menuInfo('inventory-suppliers')"
      :breadcrumbs="['Inventory', 'Suppliers']"
    />

    <ModulePlaceholder />
  </div>
</template>