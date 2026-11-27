<script setup>
defineProps({
  colspan: { type: Number, required: true },
})
</script>

<template>
  <tr>
    <td :colspan="colspan">
      <slot>
        <div class="cimh-table__state">
          <VIcon
            icon="tabler-inbox"
            size="20"
          />
          <span>No data found</span>
          <slot name="action" />
        </div>
      </slot>
    </td>
  </tr>
</template>