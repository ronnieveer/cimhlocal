<script setup>
import { menuInfo } from '@/utils/menuInfo'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-relation',
  },
})
</script>

<template>
  <div>
    <PageTitle
      title="Relation Master"
      :info="menuInfo('masters-relation')"
      :breadcrumbs="['Masters', 'Relation Master']"
    />

    <ModulePlaceholder />
  </div>
</template>