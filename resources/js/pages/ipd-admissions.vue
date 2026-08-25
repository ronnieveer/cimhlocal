<script setup>
import { menuInfo } from '@/utils/menuInfo'

definePage({
  meta: {
    action: 'read',
    subject: 'ipd-admissions',
  },
})
</script>

<template>
  <div>
    <PageTitle
      title="IPD Admissions"
      :info="menuInfo('ipd-admissions')"
      :breadcrumbs="['Clinical', 'IPD Admissions']"
    />

    <ModulePlaceholder />
  </div>
</template>