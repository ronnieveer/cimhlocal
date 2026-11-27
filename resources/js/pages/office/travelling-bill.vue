<script setup>
import { menuInfo } from '@/utils/menuInfo'

definePage({
  meta: {
    action: 'read',
    subject: 'office-travelling-bill',
  },
})
</script>

<template>
  <div>
    <PageTitle
      title="Travelling Bill Form"
      :info="menuInfo('office-travelling-bill')"
    />

    <ModulePlaceholder />
  </div>
</template>
