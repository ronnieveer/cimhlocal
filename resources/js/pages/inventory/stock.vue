<script setup>
import { menuInfo } from '@/utils/menuInfo'

definePage({
  meta: {
    action: 'read',
    subject: 'inventory-stock',
  },
})
</script>

<template>
  <div>
    <PageTitle
      title="Stock"
      :info="menuInfo('inventory-stock')"
      :breadcrumbs="['Inventory', 'Stock']"
    />

    <ModulePlaceholder />
  </div>
</template>