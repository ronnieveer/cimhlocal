<script setup>
import { menuInfo } from '@/utils/menuInfo'

definePage({
  meta: {
    action: 'read',
    subject: 'office-vehicle-voucher',
  },
})
</script>

<template>
  <div>
    <PageTitle
      title="Vehicle Voucher"
      :info="menuInfo('office-vehicle-voucher')"
    />

    <ModulePlaceholder />
  </div>
</template>
