<script setup>
definePage({
  meta: {
    action: 'read',
    subject: 'inventory-stock',
  },
})

const columns = [
  { title: 'ID', key: 'medicineMasterID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Medicine', key: 'medicineName', width: 220 },
  { title: 'Category', key: 'medicineCategoryName', width: 140 },
  { title: 'Type', key: 'medicineTypeName', width: 120 },
  { title: 'Current Stock', key: 'currentStock', align: 'center', width: 110 },
  { title: 'Status', key: 'status', align: 'center', width: 90, class: 'cimh-table__status-cell' },
]

const table = useDataTable({
  tableId: 'inventory-stock',
  endpoint: '/inventory-stock-levels',
  primaryKey: 'medicineMasterID',
  defaultSort: { key: 'medicineName', order: 'asc' },
  sortColumns: {
    medicineMasterID: 'medicineMasterID',
    medicineName: 'medicineName',
    currentStock: 'currentStock',
    status: 'status',
  },
  columns,
  searchPlaceholder: 'Search Medicine',
  reportTitle: 'Inventory Stock Report',
  bulkDeleteNoun: 'stock',
})

const { refresh } = table
</script>

<template>
  <VRow>
    <VCol cols="12">
      <CimhDataTable
        :table="table"
        title="Inventory Stock"
        subject="inventory-stock"
        search-placeholder="Search Medicine"
      />
    </VCol>
  </VRow>
</template>