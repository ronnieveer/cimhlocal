<script setup>
import { menuInfo } from '@/utils/menuInfo'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-titleprefix',
  },
})
</script>

<template>
  <div>
    <PageTitle
      title="Title Prefix Master"
      :info="menuInfo('masters-titleprefix')"
      :breadcrumbs="['Masters', 'Title Prefix Master']"
    />

    <ModulePlaceholder />
  </div>
</template>