<script setup>
const props = defineProps({
  columns: { type: Array, required: true },
  sort: { type: Object, default: () => ({ key: null, order: 'desc' }) },
  selectable: { type: Boolean, default: false },
  selectAllModel: { type: Boolean, default: false },
  selectAllIndeterminate: { type: Boolean, default: false },
  headerMenu: { type: Boolean, default: false },
  sortable: { type: Boolean, default: true },
  showColumnFilter: { type: Boolean, default: false },
  filterKeys: { type: Array, default: () => [] },
  activeFilterKeys: { type: Array, default: () => [] },
  maxFiltersPerColumn: { type: Number, default: 4 },
})

const emit = defineEmits(['update:sort', 'update:select-all', 'hideColumn', 'fixColumn', 'addFilter'])

const activeCountFor = key => props.activeFilterKeys.filter(id => id === key || String(id).startsWith(`${key}__`)).length
const canAddFilterFor = key => activeCountFor(key) < props.maxFiltersPerColumn

const toggleSort = column => {
  if (!props.sortable || column.sortable === false || props.headerMenu)
    return

  emit('update:sort', column.sortKey ?? column.key)
}

const toCssLength = value => (typeof value === 'number' ? `${value}px` : value)

// Optional minWidth / maxWidth on a column clamp its configured width, so a
// generous percentage can never grow past the maximum and a small percentage
// never collapses below the minimum.
const columnWidth = column => {
  if (!column.width)
    return undefined

  const width = toCssLength(column.width)
  const min = column.minWidth ? toCssLength(column.minWidth) : null
  const max = column.maxWidth ? toCssLength(column.maxWidth) : null

  if (min && max)
    return `clamp(${min}, ${width}, ${max})`

  if (max)
    return `min(${width}, ${max})`

  if (min)
    return `max(${min}, ${width})`

  return width
}

const columnStyle = column => [
  column.width ? { width: columnWidth(column) } : undefined,
  column.minWidth ? { minWidth: toCssLength(column.minWidth) } : undefined,
  column.maxWidth ? { maxWidth: toCssLength(column.maxWidth) } : undefined,
  column.isSticky ? { left: column.stickyLeft, zIndex: 100 - (column.stickyIndex ?? 0) } : undefined,
]

// Covers every rendered header cell: the optional select column plus the
// visible data columns. The spacer row below spans them all.
const barColspan = computed(() => Math.max(1, props.columns.length + (props.selectable ? 1 : 0)))
</script>

<template>
  <thead>
    <tr>
      <th
        v-show="selectable"
        class="cimh-table__select-cell"
        @click.stop
      >
        <VCheckboxBtn
          :model-value="selectAllModel"
          :indeterminate="selectAllIndeterminate"
          @update:model-value="emit('update:select-all', $event)"
        />
      </th>

      <th
        v-for="column in columns"
        :key="column.key"
        scope="col"
        :class="[column.class, { 'cimh-table__sortable': column.sortable !== false && !headerMenu, 'cimh-table__cell-sticky': column.isSticky }]"
        :style="columnStyle(column)"
        @click="toggleSort(column)"
      >
        <VMenu
          v-if="headerMenu && column.key !== '__select' && column.key !== 'actions'"
          location="bottom start"
          min-width="160"
          max-width="180"
          width="180"
          content-style="max-width: 180px; width: 180px;"
          content-class="cimh-header-menu"
        >
          <template #activator="{ props: menuProps }">
            <!--
              Fixed-width icon slots on both sides keep the title perfectly
              centered and stop it from shifting when the pin/sort icons
              appear or disappear.
            -->
            <span
              v-bind="menuProps"
              class="cimh-table__header-label"
              style="cursor: pointer; display: grid; grid-template-columns: 18px auto 18px; align-items: center; justify-content: center; column-gap: 2px; width: 100%; position: relative;"
            >
              <span class="cimh-table__header-icon-slot d-inline-flex align-center justify-center">
                <VIcon
                  v-if="column.isSticky"
                  icon="tabler-pin"
                  size="16"
                />
              </span>
              <span class="cimh-table__header-text">{{ column.title }}</span>
              <span class="cimh-table__header-icon-slot d-inline-flex align-center justify-center">
                <VIcon
                  v-if="sortable && sort.key === (column.sortKey ?? column.key)"
                  :icon="sort.order === 'asc' ? 'tabler-arrow-up' : 'tabler-arrow-down'"
                  size="16"
                />
              </span>
              <VIcon
                icon="tabler-chevron-down"
                size="14"
                style="position: absolute; inset-inline-end: 0; top: 50%; transform: translateY(-50%);"
              />
            </span>
          </template>

          <div
            class="border rounded"
            style="max-width: 180px; width: 180px;"
          >
            <VList class="py-1">
              <VListItem
                :disabled="!sortable || column.sortable === false || (sort.key === (column.sortKey ?? column.key) && sort.order === 'asc')"
                @click.stop="emit('update:sort', { key: column.sortKey ?? column.key, order: 'asc' })"
              >
                <template #prepend>
                  <VIcon
                    icon="tabler-arrow-up"
                    size="18"
                  />
                </template>
                <VListItemTitle>ASC</VListItemTitle>
              </VListItem>

              <VListItem
                :disabled="!sortable || column.sortable === false || (sort.key === (column.sortKey ?? column.key) && sort.order === 'desc')"
                @click.stop="emit('update:sort', { key: column.sortKey ?? column.key, order: 'desc' })"
              >
                <template #prepend>
                  <VIcon
                    icon="tabler-arrow-down"
                    size="18"
                  />
                </template>
                <VListItemTitle>DESC</VListItemTitle>
              </VListItem>

              <VListItem
                v-if="sortable && sort.key === (column.sortKey ?? column.key)"
                @click.stop="emit('update:sort', { key: null, order: 'desc' })"
              >
                <template #prepend>
                  <VIcon
                    icon="tabler-trash"
                    size="18"
                  />
                </template>
                <VListItemTitle>Clear Sort</VListItemTitle>
              </VListItem>

              <VDivider v-if="showColumnFilter && filterKeys.includes(column.key)" />

              <VListItem
                v-if="showColumnFilter && filterKeys.includes(column.key)"
                :disabled="!canAddFilterFor(column.key)"
                @click.stop="emit('addFilter', column.key)"
              >
                <template #prepend>
                  <VIcon
                    icon="tabler-filter"
                    size="18"
                  />
                </template>
                <VListItemTitle>
                  {{ canAddFilterFor(column.key) ? 'Add Filter' : 'Max Filters Added' }}
                  <span
                    v-if="activeCountFor(column.key)"
                    class="text-medium-emphasis"
                  >
                    ({{ activeCountFor(column.key) }}/{{ maxFiltersPerColumn }})
                  </span>
                </VListItemTitle>
              </VListItem>

              <VDivider />

              <VListItem @click.stop="emit('hideColumn', column.key)">
                <template #prepend>
                  <VIcon
                    icon="tabler-eye-off"
                    size="18"
                  />
                </template>
                <VListItemTitle>HIDE</VListItemTitle>
              </VListItem>

              <VListItem
                :disabled="column.key === 'actions'"
                @click.stop="emit('fixColumn', column.key)"
              >
                <template #prepend>
                  <VIcon
                    :icon="column.isSticky ? 'tabler-x' : 'tabler-pin'"
                    size="18"
                  />
                </template>
                <VListItemTitle>{{ column.isSticky ? 'UNFIX' : 'FIX' }}</VListItemTitle>
              </VListItem>
            </VList>
          </div>
        </VMenu>

        <span
          v-else
          class="cimh-table__header-label"
        >
          {{ column.title }}
          <VIcon
            v-if="sortable && sort.key === (column.sortKey ?? column.key)"
            :icon="sort.order === 'asc' ? 'tabler-arrow-up' : 'tabler-arrow-down'"
            size="16"
          />
        </span>
      </th>
    </tr>

    <!--
      Sticky band reserving the mirrored horizontal scrollbar's height. Hidden
      by default; useCimhHBar.js shows it (via the host class) only for tables
      that actually overflow horizontally, so the first data row always starts
      below the track instead of being partially covered by it.
    -->
    <tr
      class="cimh-hbar-spacer"
      aria-hidden="true"
    >
      <td :colspan="barColspan" />
    </tr>
  </thead>
</template>
