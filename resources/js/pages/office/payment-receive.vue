<script setup>
import { menuInfo } from '@/utils/menuInfo'

definePage({
  meta: {
    action: 'read',
    subject: 'office-payment-receive',
  },
})
</script>

<template>
  <div>
    <PageTitle
      title="Payment / Receive Voucher"
      :info="menuInfo('office-payment-receive')"
    />

    <ModulePlaceholder />
  </div>
</template>
