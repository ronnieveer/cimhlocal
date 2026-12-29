<script setup>
import { menuInfo } from '@/utils/menuInfo'
import { formatTableCellText } from '@/utils/textCase'

const props = defineProps({
  table: { type: Object, required: true },
  title: { type: String, default: '' },
  subject: { type: String, default: '' },
  searchPlaceholder: { type: String, default: 'Search' },
  headerTitleCase: { type: Boolean, default: false },
  showFilters: { type: Boolean, default: true },
  cardClass: { type: String, default: '' },
  pagination: { type: Boolean, default: true },
  config: { type: Object, default: () => ({}) },
  rowClass: { type: Function, default: null },
})

const table = props.table
const wrap = ref(null)

// Per-page config with shared defaults. Options: searchable, filterable,
// sortable, columnVisibility, pagination, selectable, exportable, statusFilter,
// pageSizeSelector. Existing individual props (showFilters / pagination) stay
// supported as additional opt-outs.
const config = computed(() => ({
  searchable: true,
  filterable: true,
  sortable: true,
  columnVisibility: true,
  pagination: true,
  selectable: true,
  exportable: true,
  statusFilter: true,
  pageSizeSelector: true,
  filterTriggerInHeader: true,
  ...props.config,
}))

const selectable = computed(() => config.value.selectable && table.showSelectColumn.value)
const filterKeys = computed(() => (table.filters?.config ?? []).map(filter => filter.key))
const activeFilterKeys = computed(() => table.filters?.activeKeys?.value ?? [])

const addColumnFilter = key => {
  table.filters?.addFilter?.(key)
}

const cellText = (row, column) => {
  if (column.value)
    return formatTableCellText(column.value(row))

  if (column.key === 'modifiedBy')
    return formatTableCellText(row.modified_by?.user_name) || '—'

  const value = row[column.key]

  return value === null || value === undefined || value === '' ? '—' : formatTableCellText(value)
}

const isStatus = column => column.key === 'status'

const cellStyle = column => {
  const style = {}

  if (column.isSticky) {
    style.left = column.stickyLeft
    style.zIndex = 100 - (column.stickyIndex ?? 0)
  }

  if (column.align === 'right')
    style.textAlign = 'right'
  else if (column.align === 'center')
    style.textAlign = 'center'

  return Object.keys(style).length ? style : undefined
}
</script>

<template>
  <VCard :class="cardClass">
    <VCardText class="cimh-table-toolbar d-flex align-center flex-wrap gap-3">
      <div class="d-flex align-center flex-wrap gap-3">
        <slot name="title">
          <PageTitle
            v-if="title"
            no-margin
            :title="title"
            :info="subject ? menuInfo(subject) : undefined"
          />
        </slot>
      </div>

      <VSpacer />

      <div class="d-flex align-center flex-wrap gap-3 ms-auto">
        <AppSelect
          v-if="config.pageSizeSelector"
          v-model="table.itemsPerPage.value"
          :items="[5, 10, 25, 50, 100, { title: 'All', value: -1 }]"
          :sort="false"
          hide-details
          density="compact"
          style="inline-size: 5.5rem;"
        />

        <AppSelect
          v-if="config.statusFilter && table.status"
          v-model="table.statusFilter.value"
          :items="table.statusOptions"
          hide-details
          density="compact"
          style="inline-size: 7rem;"
        />

        <div
          v-if="config.searchable"
          class="search-field"
          style="inline-size: 17rem;"
        >
          <AppTextField
            v-model="table.search.value"
            density="compact"
            prepend-inner-icon="tabler-search"
            :placeholder="searchPlaceholder"
            :color="table.search.value.length >= 3 ? 'success' : 'primary'"
          />
        </div>

        <div class="d-flex align-center gap-2">
          <CimhTableExportMenu
            v-if="config.exportable && subject && $can('export', subject)"
            :table="table"
          />

          <slot name="toolbar-actions" />
        </div>
      </div>
    </VCardText>

    <VDivider />

    <CimhTableFilterBar
      :table="table"
      :show-filters="config.filterable && showFilters"
      :show-column-manager="config.columnVisibility"
      :show-add-filter-button="!config.filterTriggerInHeader"
    />

    <VDivider />

    <div class="cimh-hbar-host">
      <div
        ref="wrap"
        class="cimh-table-wrap"
      >
        <table
          class="cimh-table"
          :class="{ 'cimh-table--title-case': headerTitleCase }"
        >
          <CimhTableHeader
            :columns="table.nativeColumns.value"
            :sort="table.sort.value"
            :selectable="selectable"
            :select-all-model="table.allSelected.value"
            :select-all-indeterminate="table.someSelected.value && !table.allSelected.value"
            :sortable="config.sortable"
            header-menu
            :show-column-filter="config.filterTriggerInHeader && config.filterable && showFilters"
            :filter-keys="filterKeys"
            :active-filter-keys="activeFilterKeys"
            :max-filters-per-column="table.filters?.maxFiltersPerColumn ?? 4"
            @update:sort="table.setSort"
            @update:select-all="table.toggleSelectAll"
            @hide-column="table.hideColumn"
            @fix-column="table.toggleFixedColumn"
            @add-filter="addColumnFilter"
          />

          <CimhTableEarlier
            v-if="table.table.isScrollMode.value"
            :loading="table.table.loadingEarlier.value"
            :error="table.table.loadEarlierError.value"
            :has-earlier="table.table.hasEarlier.value"
            :prefix-count="table.table.droppedPrefix.value"
            :colspan="table.colspanCount.value"
            @load-earlier="table.table.loadEarlier()"
          />

          <CimhTableBody
            :loading="table.initialLoading.value"
            :empty="!table.rows.value.length && !table.initialLoading.value"
            :error="table.errorText.value"
            :colspan="table.colspanCount.value"
            :columns="table.visibleHeaders.value"
            :select-column="selectable"
            @retry="table.refresh"
          >
            <template
              v-if="$slots.empty"
              #empty
            >
              <slot name="empty" />
            </template>

            <template
              v-if="$slots['empty-action']"
              #empty-action
            >
              <slot name="empty-action" />
            </template>

            <CimhTableVirtualRows
              :rows="table.rows.value"
              :virtual="table.table.isScrollMode.value"
              :prefix-rows="table.table.droppedPrefix.value"
              :container="wrap"
              :colspan="table.colspanCount.value"
              :row-key="table.rowKey"
              :row-height="table.rowHeight.value"
              :overscan="12"
            >
              <template #default="{ row }">
                <tr :class="props.rowClass ? props.rowClass(row) : undefined">
                  <td
                    v-show="selectable"
                    class="cimh-table__select-cell"
                  >
                    <VCheckboxBtn
                      :model-value="table.selectedIds.value.has(row[table.rowKey])"
                      title="Select Row"
                      @update:model-value="table.toggleRowSelect(row)"
                    />
                  </td>

                  <template
                    v-for="column in table.visibleHeaders.value"
                    :key="column.key"
                  >
                    <td
                      :class="[
                        column.class,
                        { 'cimh-table__cell-sticky': column.isSticky },
                      ]"
                      :style="cellStyle(column)"
                    >
                      <slot
                        v-if="$slots[`cell-${column.key}`]"
                        :name="`cell-${column.key}`"
                        :row="row"
                        :column="column"
                      />

                      <template v-else-if="isStatus(column)">
                        <VChip
                          :color="Number(row.status) === 1 ? 'success' : 'error'"
                          size="small"
                          variant="tonal"
                        >
                          {{ Number(row.status) === 1 ? 'Active' : 'Inactive' }}
                        </VChip>
                      </template>

                      <template v-else-if="column.key === 'modifiedBy'">
                        <div class="text-truncate">
                          {{ cellText(row, column) }}
                        </div>
                      </template>

                      <template v-else-if="column.key === 'actions'">
                        <slot
                          name="cell-actions"
                          :row="row"
                          :column="column"
                        />
                      </template>

                      <template v-else-if="column.wrap">
                        <div class="cimh-table__cell-wrap-3">
                          {{ cellText(row, column) }}
                        </div>
                      </template>

                      <template v-else>
                        {{ cellText(row, column) }}
                      </template>
                    </td>
                  </template>
                </tr>
              </template>
            </CimhTableVirtualRows>
          </CimhTableBody>

          <tbody v-if="table.table.isScrollMode.value">
            <tr>
              <td :colspan="table.colspanCount.value">
                <CimhTableInfiniteLoader
                  :loading="table.table.loadingMore.value"
                  :has-more="table.table.hasMore.value"
                  :error="table.table.loadMoreError.value"
                  :scroll-container="wrap"
                  :trigger-fraction="0.65"
                  root-margin="400px 0px"
                  @load-more="table.table.loadMore()"
                />
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <div
      v-if="pagination && config.pagination"
      class="position-relative"
    >
      <TablePagination
        v-if="!table.table.isScrollMode.value"
        v-model:page="table.page.value"
        compact
        :items-per-page="table.itemsPerPage.value"
        :total-items="table.visibleTotal.value"
      />

      <!-- Bulk actions overlay: centered in the pagination footer -->
      <div
        v-if="selectable && table.selectedIds.value.size"
        class="position-absolute top-0 bottom-0 left-0 right-0 d-flex align-center justify-center flex-wrap gap-x-4 gap-y-2 px-4 pointer-events-none"
      >
        <VIcon
          icon="tabler-checkbox-checked"
          color="#545CD8"
          size="20"
        />

        <span class="text-body-2 font-weight-medium">
          {{ table.selectedIds.value.size }} selected
        </span>

        <VMenu
          location="top"
          :close-on-content-click="false"
        >
          <template #activator="{ props: menuProps }">
            <VBtn
              v-bind="menuProps"
              color="#545CD8"
              style="pointer-events: auto"
              prepend-icon="tabler-list-details"
              append-icon="tabler-chevron-down"
            >
              Actions
            </VBtn>
          </template>

          <VList class="py-1">
            <CimhTableExportMenu
              v-if="config.exportable && subject && $can('export', subject)"
              :table="table"
              selected-only
              location="right"
            />

            <VListItem
              v-if="subject && $can('delete', subject)"
              @click="table.deleteSelected"
            >
              <template #prepend>
                <VIcon
                  icon="tabler-trash"
                  color="#FF4C51"
                />
              </template>
              Delete
            </VListItem>

            <slot name="bulk-actions" />
          </VList>
        </VMenu>
      </div>
    </div>
  </VCard>
</template>

<style scoped>
/* Reserve the hint line so showing it on focus never shifts the toolbar;
   the note text is only revealed while the search box is focused. */
.search-field :deep(.v-input__details) {
  min-height: 18px;
  padding-top: 0;
}
</style>
