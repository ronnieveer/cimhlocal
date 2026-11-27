<script setup>
defineProps({
  loading: { type: Boolean, default: false },
  empty: { type: Boolean, default: false },
  error: { type: String, default: '' },
  colspan: { type: Number, required: true },
  columns: { type: Array, default: () => [] },
  selectColumn: { type: Boolean, default: false },
  skeletonRows: { type: Number, default: 10 },
})

defineEmits(['retry'])
</script>

<template>
  <tbody>
    <CimhTableLoading
      v-if="loading"
      :colspan="colspan"
      :columns="columns"
      :select-column="selectColumn"
      :skeleton-rows="skeletonRows"
    />

    <tr v-else-if="error">
      <td :colspan="colspan">
        <div class="cimh-table__state">
          <VIcon
            icon="tabler-alert-triangle"
            size="20"
          />
          <span>{{ error }}</span>
          <VBtn
            size="small"
            variant="tonal"
            @click="$emit('retry')"
          >
            Retry
          </VBtn>
        </div>
      </td>
    </tr>

    <CimhTableEmpty
      v-else-if="empty"
      :colspan="colspan"
    >
      <template
        v-if="$slots.empty"
        #default
      >
        <slot name="empty" />
      </template>
      <template
        v-if="$slots['empty-action']"
        #action
      >
        <slot name="empty-action" />
      </template>
    </CimhTableEmpty>

    <slot v-else />
  </tbody>
</template>