<script setup>
import { menuInfo } from '@/utils/menuInfo'

definePage({
  meta: {
    action: 'read',
    subject: 'office-cash-denomination',
  },
})
</script>

<template>
  <div>
    <PageTitle
      title="Cash Denomination - Office"
      :info="menuInfo('office-cash-denomination')"
    />

    <ModulePlaceholder />
  </div>
</template>
