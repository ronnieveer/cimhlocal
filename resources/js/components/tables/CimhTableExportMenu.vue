<script setup>
const props = defineProps({
  table: { type: Object, required: true },
  location: { type: String, default: 'bottom end' },
  selectedOnly: { type: Boolean, default: false },
})

const run = (exporter, rows, title) => exporter(rows, title)
</script>

<template>
  <VMenu
    v-if="!selectedOnly"
    :location="props.location"
  >
    <template #activator="{ props: menuProps }">
      <VBtn
        v-bind="menuProps"
        color="success"
        variant="tonal"
        prepend-icon="tabler-file-export"
      >
        Export
      </VBtn>
    </template>

    <VList class="py-1">
      <VListSubheader>Export Selected Records</VListSubheader>
      <VListItem
        prepend-icon="tabler-file-spreadsheet"
        title="Excel"
        :disabled="!table.selectedIds.value.size"
        @click="run(table.exportToExcel, table.selectedExportRows.value, table.selectedTitle)"
      />
      <VListItem
        prepend-icon="tabler-file-type-pdf"
        title="PDF"
        :disabled="!table.selectedIds.value.size"
        @click="run(table.exportToPdf, table.selectedExportRows.value, table.selectedTitle)"
      />

      <VDivider class="my-1" />

      <VListSubheader>Export Report (All Records)</VListSubheader>
      <VListItem
        prepend-icon="tabler-file-spreadsheet"
        title="Excel"
        @click="run(table.exportToExcel, table.exportRows.value, undefined)"
      />
      <VListItem
        prepend-icon="tabler-file-type-pdf"
        title="PDF"
        @click="run(table.exportToPdf, table.exportRows.value, undefined)"
      />
    </VList>
  </VMenu>

  <VMenu
    v-else
    :location="props.location"
  >
    <template #activator="{ props: menuProps }">
      <VListItem
        v-bind="menuProps"
        prepend-icon="tabler-file-export"
        title="Export"
        base-color="success"
      >
        <template #append>
          <VIcon
            icon="tabler-chevron-right"
            size="18"
          />
        </template>
      </VListItem>
    </template>

    <VList class="py-1">
      <VListSubheader>Export Selected Records</VListSubheader>
      <VListItem
        prepend-icon="tabler-file-spreadsheet"
        title="Excel"
        :disabled="!table.selectedIds.value.size"
        @click="run(table.exportToExcel, table.selectedExportRows.value, table.selectedTitle)"
      />
      <VListItem
        prepend-icon="tabler-file-type-pdf"
        title="PDF"
        :disabled="!table.selectedIds.value.size"
        @click="run(table.exportToPdf, table.selectedExportRows.value, table.selectedTitle)"
      />

      <VDivider class="my-1" />

      <VListSubheader>Export Report (All Records)</VListSubheader>
      <VListItem
        prepend-icon="tabler-file-spreadsheet"
        title="Excel"
        @click="run(table.exportToExcel, table.exportRows.value, undefined)"
      />
      <VListItem
        prepend-icon="tabler-file-type-pdf"
        title="PDF"
        @click="run(table.exportToPdf, table.exportRows.value, undefined)"
      />
    </VList>
  </VMenu>
</template>
