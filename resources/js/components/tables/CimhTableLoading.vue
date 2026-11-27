<script setup>
defineProps({
  colspan: { type: Number, required: true },
  columns: { type: Array, default: () => [] },
  selectColumn: { type: Boolean, default: false },
  skeletonRows: { type: Number, default: 10 },
})
</script>

<template>
  <tr>
    <td :colspan="colspan">
      <div class="cimh-table__state">
        <VProgressCircular
          indeterminate
          color="primary"
          size="28"
        />
        <span>Loading…</span>
      </div>
    </td>
  </tr>
</template>