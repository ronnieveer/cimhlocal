<script setup>
import { PerfectScrollbar } from 'vue3-perfect-scrollbar'

import {
  isRangeFilterOperator,
  numberFilterOperators,
  textFilterOperators,
} from '@/utils/tableFilterConditions'

const props = defineProps({
  table: { type: Object, required: true },
  showFilters: { type: Boolean, default: true },
  showColumnManager: { type: Boolean, default: true },
  showAddFilterButton: { type: Boolean, default: true },
})

const table = props.table
const filters = table.filters

const entryOf = key => filters.configOf?.(key) ?? filters.byKey[key]
const baseKeyOf = key => filters.baseKeyOf?.(key) ?? key

const entryPlaceholder = entry => entry?.placeholder
  ?? `Filter by ${String(entry?.label ?? '').toLowerCase()}`

const isRange = (entry, instanceId) => entry?.type === 'number'
  ? isRangeFilterOperator(filters.operators[instanceId ?? entry.key])
  : false
</script>

<template>
  <div class="d-flex align-center flex-wrap gap-2 px-4 py-2">
    <!-- 👉 Show / hide + pin columns -->
    <VMenu
      v-if="showColumnManager"
      :close-on-content-click="false"
    >
      <template #activator="{ props: menuProps }">
        <VTooltip
          location="top"
          open-delay="0"
        >
          <template #activator="{ props: tooltipProps }">
            <IconBtn v-bind="{ ...menuProps, ...tooltipProps }">
              <VIcon
                size="22"
                icon="tabler-eye"
              />
            </IconBtn>
          </template>
          <span>Show / hide columns</span>
        </VTooltip>
      </template>

      <PerfectScrollbar
        :options="{ wheelPropagation: false }"
        style="max-block-size: 12.5rem;"
      >
        <VList class="py-1">
          <VListItem
            title="Reset columns"
            prepend-icon="tabler-rotate-2"
            @click="table.resetColumns"
          />

          <VDivider />

          <VListItem
            v-for="header in table.allHeaders.value"
            :key="header.key"
            :title="header.title"
            :class="{ 'text-disabled': table.hiddenColumns.value.includes(header.key) }"
          >
            <template #prepend>
              <VCheckboxBtn
                :model-value="!table.hiddenColumns.value.includes(header.key)"
                :disabled="!table.canHideColumn(header.key)"
                @click.stop
                @update:model-value="table.toggleColumn(header.key)"
              />
            </template>

            <template
              v-if="header.key !== '__select'"
              #append
            >
              <VTooltip
                location="top"
                open-delay="0"
              >
                <template #activator="{ props: tooltipProps }">
                  <IconBtn
                    v-bind="tooltipProps"
                    size="small"
                    @click.stop="table.toggleFixedColumn(header.key)"
                  >
                    <VIcon
                      size="18"
                      :icon="table.fixedColumns.value.includes(header.key) ? 'tabler-pin-filled' : 'tabler-pin'"
                      :color="table.fixedColumns.value.includes(header.key) ? 'primary' : undefined"
                    />
                  </IconBtn>
                </template>
                <span>{{ table.fixedColumns.value.includes(header.key) ? 'Unpin column' : 'Pin column' }}</span>
              </VTooltip>
            </template>
          </VListItem>
        </VList>
      </PerfectScrollbar>
    </VMenu>

    <template v-if="showFilters">
      <!-- 👉 Add filter -->
      <VMenu
        v-if="showAddFilterButton"
        :close-on-content-click="false"
      >
        <template #activator="{ props: menuProps }">
          <VTooltip
            location="top"
            open-delay="0"
          >
            <template #activator="{ props: tooltipProps }">
              <IconBtn v-bind="{ ...menuProps, ...tooltipProps }">
                <VIcon
                  size="22"
                  icon="tabler-filter"
                />
              </IconBtn>
            </template>
            <span>Filters</span>
          </VTooltip>
        </template>

        <VCard
          min-width="320"
          class="pa-4"
          border
        >
          <div class="d-flex flex-column gap-2">
            <div class="text-caption text-medium-emphasis px-2 py-1 font-weight-medium">
              Add Filter
            </div>

            <VDivider />

            <VList
              class="py-1"
              density="compact"
            >
              <VListItem
                v-for="filter in filters.config"
                :key="filter.key"
                :disabled="filters.canAddFilter ? !filters.canAddFilter(filter.key) : filters.isActive(filter.key)"
                @click="(filters.canAddFilter ? filters.canAddFilter(filter.key) : !filters.isActive(filter.key)) && filters.addFilter(filter.key)"
              >
                <template #prepend>
                  <div class="filter-prepend-slot">
                    <VIcon
                      :icon="(filters.canAddFilter ? filters.canAddFilter(filter.key) : !filters.isActive(filter.key)) ? 'tabler-plus' : 'tabler-ban'"
                      size="18"
                    />
                  </div>
                </template>

                <VListItemTitle>{{ filter.label }}</VListItemTitle>

                <template
                  v-if="filters.activeCount?.(filter.key)"
                  #append
                >
                  <VChip
                    size="x-small"
                    color="primary"
                    variant="tonal"
                  >
                    {{ filters.activeCount(filter.key) }}/{{ filters.maxFiltersPerColumn ?? 4 }}
                  </VChip>
                </template>
              </VListItem>
            </VList>
          </div>
        </VCard>
      </VMenu>

      <span class="text-caption text-medium-emphasis">
        Filters:
      </span>

      <VChip
        v-if="table.status"
        size="small"
      >
        Status: {{ table.statusLabel.value }}
      </VChip>

      <!-- 👉 Active filter chips; each chip also edits its filter -->
      <VMenu
        v-for="key in filters.activeKeys.value"
        :key="key"
        v-model="filters.openMenus[key]"
        :close-on-content-click="false"
      >
        <template #activator="{ props: menuProps }">
          <VChip
            v-bind="menuProps"
            size="small"
            closable
            :class="filters.chipClass(key)"
            @click:close="filters.removeFilter(key)"
          >
            {{ table.filterChipText(key) }}
          </VChip>
        </template>

        <VCard
          min-width="280"
          class="pa-3"
          border
        >
          <div class="d-flex flex-column gap-3">
            <template v-if="entryOf(key)?.type === 'text'">
              <AppSelect
                v-model="filters.operators[key]"
                :items="textFilterOperators"
                density="compact"
                hide-details
                prepend-inner-icon="tabler-filter"
              />
              <AppTextField
                v-model="filters.values[key]"
                density="compact"
                hide-details
                prepend-inner-icon="tabler-search"
                :placeholder="entryPlaceholder(entryOf(key))"
              />
            </template>

            <template v-else-if="entryOf(key)?.type === 'number'">
              <AppSelect
                v-model="filters.operators[key]"
                :items="numberFilterOperators"
                density="compact"
                hide-details
                prepend-inner-icon="tabler-filter"
              />
              <AppTextField
                v-model="filters.values[key]"
                density="compact"
                hide-details
                type="number"
                prepend-inner-icon="tabler-search"
                :placeholder="isRange(entryOf(key), key) ? 'From value' : entryPlaceholder(entryOf(key))"
              />
              <AppTextField
                v-if="isRange(entryOf(key), key)"
                v-model="filters.values[filters.toKeyOf(entryOf(key), key)]"
                density="compact"
                hide-details
                type="number"
                prepend-inner-icon="tabler-arrow-right"
                placeholder="To value"
              />
            </template>

            <template v-else-if="entryOf(key)?.type === 'dateRange'">
              <AppTextField
                v-model="filters.values[key]"
                type="date"
                label="From"
                density="compact"
                hide-details
                prepend-inner-icon="tabler-calendar"
              />
              <AppTextField
                v-model="filters.values[filters.toKeyOf(entryOf(key), key)]"
                type="date"
                label="To"
                density="compact"
                hide-details
                prepend-inner-icon="tabler-calendar"
              />
            </template>

            <AppSelect
              v-else-if="entryOf(key)?.type === 'select'"
              v-model="filters.values[key]"
              :items="filters.resolveOptions(entryOf(key))"
              :label="entryOf(key)?.label"
              density="compact"
              hide-details
              clearable
              prepend-inner-icon="tabler-filter"
            />

            <AppSelect
              v-else-if="entryOf(key)?.type === 'multiSelect'"
              v-model="filters.values[key]"
              :items="filters.resolveOptions(entryOf(key))"
              :label="entryOf(key)?.label"
              density="compact"
              hide-details
              multiple
              chips
              prepend-inner-icon="tabler-filter"
            />
          </div>
        </VCard>
      </VMenu>

      <VBtn
        v-if="filters.activeKeys.value.length"
        size="small"
        variant="text"
        color="primary"
        @click="table.resetAllFilters"
      >
        Clear all
      </VBtn>
    </template>
  </div>
</template>

<style scoped>
/* Keep dropdown column text aligned whether or not the + icon is shown */
.filter-prepend-slot {
  inline-size: 18px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  margin-inline-end: 8px;
}

/* Disabled filter rows stay hoverable so the disabled icon can appear */
.filter-item-disabled {
  pointer-events: auto !important;
  opacity: 0.55;
}

/* Ban icon is always visible for already-added filters */
.disabled-hover-icon {
  opacity: 1;
  transition: color 0.15s ease;
}

/* On hover, highlight the disabled filter row (text + ban icon) in red */
.filter-item-disabled:hover {
  opacity: 1;
}

.filter-item-disabled:hover :deep(.v-list-item-title),
.filter-item-disabled:hover .disabled-hover-icon {
  color: rgb(var(--v-theme-error)) !important;
}
</style>
