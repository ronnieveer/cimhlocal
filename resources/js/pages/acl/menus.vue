<script setup>
import { PerfectScrollbar } from 'vue3-perfect-scrollbar'
import { menuInfo } from '@/utils/menuInfo'

definePage({
  meta: {
    action: 'read',
    subject: 'acl-menus',
  },
})

const menus = ref([])
const loading = ref(false)

// 👉 Table search + pagination (invoice-list style)
const searchQuery = ref('')
const itemsPerPage = ref(10)
const page = ref(1)

// 👉 Status filter: active (default) | inactive | all
const statusFilter = ref('active')

// 👉 Table columns - toggleable through the "columns" filter menu
const allHeaders = [
  { title: 'Menu', key: 'menuName' },
  { title: 'Parent', key: 'parent' },
  { title: 'Heading', key: 'headingName' },
  { title: 'Icon', key: 'iconClass' },
  { title: 'Route / Action', key: 'hrefAction' },
  { title: 'Index', key: 'indexNo' },
  { title: 'Children', key: 'children_count' },
  { title: 'Status', key: 'status' },
  { title: 'Actions', key: 'actions', sortable: false },
]

const hiddenColumns = ref([])

const visibleHeaders = computed(() =>
  allHeaders.filter(h => !hiddenColumns.value.includes(h.key)),
)

const toggleColumn = key => {
  hiddenColumns.value = hiddenColumns.value.includes(key)
    ? hiddenColumns.value.filter(k => k !== key)
    : [...hiddenColumns.value, key]
}

const dialog = ref(false)
const saving = ref(false)
const editing = ref(null)
const form = ref({ menuName: '', headingName: '', parentMenuID: null, iconClass: '', hrefAction: '', description: '', indexNo: 0, status: 1 })

const snackbar = ref({ show: false, text: '', color: 'success' })

const showToast = (text, color = 'success') => {
  snackbar.value = { show: false, text, color }
  requestAnimationFrame(() => {
    snackbar.value = { show: true, text, color }
  })
}

const fetchMenus = async () => {
  loading.value = true
  try {
    const res = await $api('/menus')

    menus.value = res.menus
  }
  catch {
    showToast('Failed to load menus.', 'error')
  }
  finally {
    loading.value = false
  }
}

const parentOptions = computed(() =>
  menus.value
    .filter(m => m.parentMenuID === null && m.menuID !== editing.value?.menuID)
    .map(m => ({ title: m.menuName, value: m.menuID })),
)

// 👉 Table rows: status-filtered, always newest (highest menuID) first.
//    Kept separate from `menus` so the Add/Edit dialog's parent list still
//    contains every menu regardless of the active filter.
const filteredMenus = computed(() => {
  let list = menus.value

  if (statusFilter.value === 'active')
    list = list.filter(m => Number(m.status) === 1)
  else if (statusFilter.value === 'inactive')
    list = list.filter(m => Number(m.status) !== 1)

  return [...list].sort((a, b) => b.menuID - a.menuID)
})

const openCreate = () => {
  editing.value = null
  form.value = { menuName: '', headingName: '', parentMenuID: null, iconClass: '', hrefAction: '', description: '', indexNo: menus.value.length + 1, status: 1 }
  dialog.value = true
}

const openEdit = menu => {
  editing.value = menu
  form.value = {
    menuName: menu.menuName,
    headingName: menu.headingName || '',
    parentMenuID: menu.parentMenuID || null,
    iconClass: menu.iconClass || '',
    hrefAction: menu.hrefAction || '',
    description: menu.description || '',
    indexNo: menu.indexNo ?? 0,
    status: menu.status === 2 ? 1 : menu.status,
  }
  dialog.value = true
}

// ℹ️ Route / action is optional for top-level menus (e.g. Dashboard) and
// required for children - the field's rules handle that per selection.

const save = async () => {
  if (!form.value.menuName.trim())
    return showToast('Menu name is required.', 'error')

  saving.value = true
  try {
    if (editing.value)
      await $api(`/menus/${editing.value.menuID}`, { method: 'PUT', body: form.value })
    else
      await $api('/menus', { method: 'POST', body: form.value })

    showToast('Menu saved.')
    dialog.value = false
    await fetchMenus()
  }
  catch (err) {
    showToast(err?.response?._data?.message || 'Failed to save menu.', 'error')
  }
  finally {
    saving.value = false
  }
}

const toggleStatus = async menu => {
  try {
    await $api(`/menus/${menu.menuID}/status`, { method: 'POST', body: { status: menu.status === 1 ? 0 : 1 } })
    await fetchMenus()
  }
  catch {
    showToast('Failed to update menu status.', 'error')
  }
}

const remove = async menu => {
  if (!window.confirm(`Delete menu "${menu.menuName}" and its forms?`))
    return
  try {
    await $api(`/menus/${menu.menuID}`, { method: 'DELETE' })
    showToast('Menu deleted.')
    await fetchMenus()
  }
  catch (err) {
    showToast(err?.response?._data?.message || 'Failed to delete menu.', 'error')
  }
}

fetchMenus()
</script>

<template>
  <VRow>
    <VCol cols="12">
      <PageTitle
        title="Menus"
        no-margin
        :breadcrumbs="['Access Control', 'Menus']"
        :info="menuInfo('acl-menus')"
      >
        <template #actions>
          <VTooltip
            v-if="$can('create', 'acl-menus')"
            location="top"
            open-delay="0"
          >
            <template #activator="{ props: tooltipProps }">
              <VBtn
                v-bind="tooltipProps"
                prepend-icon="tabler-plus"
                @click="openCreate"
              >
                Add Menu
              </VBtn>
            </template>
            <span>Add Menu</span>
          </VTooltip>
        </template>
      </PageTitle>
    </VCol>

    <VCol cols="12">
      <VCard>
        <VCardText class="d-flex align-center flex-wrap gap-4">
          <!-- 👉 Left: table name + rows per page -->
          <h6 class="text-h6 mb-0">
            Menus List
          </h6>

          <!-- 👉 Rows per page -->
          <AppSelect
            v-model="itemsPerPage"
            :items="[5, 10, 25, 50, 100, { title: 'All', value: -1 }]"
            density="compact"
            style="inline-size: 6.5rem;"
            hide-details
          />

          <VSpacer />

          <!-- 👉 Middle: status filter -->
          <AppSelect
            v-model="statusFilter"
            :items="[
              { title: 'Active', value: 'active' },
              { title: 'Inactive', value: 'inactive' },
              { title: 'All', value: 'all' },
            ]"
            density="compact"
            style="inline-size: 7rem;"
            hide-details
          />

          <VSpacer />

          <!-- 👉 Right: search box + column filter -->
          <div style="inline-size: 14rem;">
            <AppTextField
              v-model="searchQuery"
              placeholder="Search Menu"
              density="compact"
            />
          </div>

          <!-- 👉 Show / hide columns -->
          <VMenu close-on-content-click="false">
            <template #activator="{ props: menuProps }">
              <VTooltip location="top" open-delay="0">
                <template #activator="{ props: tooltipProps }">
                  <IconBtn v-bind="{ ...menuProps, ...tooltipProps }">
                    <VIcon icon="tabler-filter" />
                  </IconBtn>
                </template>
                <span>Show / hide columns</span>
              </VTooltip>
            </template>

            <!-- Max 5 column names visible at once, vertical scroll for the rest -->
            <PerfectScrollbar
              :options="{ wheelPropagation: false }"
              style="max-block-size: 12.5rem;"
            >
              <VList
                density="compact"
                class="py-1"
              >
                <VListItem
                  v-for="header in allHeaders"
                  :key="header.key"
                  :title="header.title"
                  :class="{ 'text-disabled': hiddenColumns.includes(header.key) }"
                >
                  <template #prepend>
                    <VCheckboxBtn
                      :model-value="!hiddenColumns.includes(header.key)"
                      @update:model-value="toggleColumn(header.key)"
                    />
                  </template>
                </VListItem>
              </VList>
            </PerfectScrollbar>
          </VMenu>
        </VCardText>

        <VDivider />

        <VCardText class="pa-0">
          <VDataTable
            v-model:items-per-page="itemsPerPage"
            :search="searchQuery"
            :items="filteredMenus"
            :headers="visibleHeaders"
            :loading="loading"
            items-per-page-text="Menus per page:"
            density="compact"
          >
            <template #item.menuName="{ item }">
              <span class="font-weight-medium">{{ item.menuName }}</span>
            </template>

            <template #item.parent="{ item }">
              <span class="text-xs">{{ item.parent?.menuName || '—' }}</span>
            </template>

            <template #item.headingName="{ item }">
              <VChip
                v-if="item.headingName"
                color="primary"
                variant="tonal"
                size="small"
              >
                {{ item.headingName }}
              </VChip>
              <span v-else>—</span>
            </template>

            <template #item.iconClass="{ item }">
              <VIcon
                v-if="item.iconClass"
                :icon="item.iconClass"
                size="18"
              />
              <span v-else>—</span>
            </template>

            <template #item.hrefAction="{ item }">
              <code class="text-xs">{{ item.hrefAction || '—' }}</code>
            </template>

            <template #item.status="{ item }">
              <VChip
                :color="Number(item.status) === 1 ? 'success' : Number(item.status) === 2 ? 'secondary' : 'error'"
                size="small"
              >
                {{ Number(item.status) === 1 ? 'Active' : Number(item.status) === 2 ? 'Deleted' : 'Inactive' }}
              </VChip>
            </template>

            <template #item.actions="{ item }">
              <!-- Plain IconBtns with instant tooltips, invoice-list style -->
              <div class="d-flex align-center gap-x-1">
                <VTooltip location="top" open-delay="0">
                  <template #activator="{ props: tooltipProps }">
                    <IconBtn
                      v-bind="tooltipProps"
                      size="small"
                      @click="toggleStatus(item)"
                    >
                      <VIcon
                        size="18"
                        :icon="item.status === 1 ? 'tabler-circle-x' : 'tabler-circle-check'"
                      />
                    </IconBtn>
                  </template>
                  <span>{{ item.status === 1 ? 'Deactivate menu' : 'Activate menu' }}</span>
                </VTooltip>

                <VTooltip
                  v-if="$can('update', 'acl-menus')"
                  location="top"
                  open-delay="0"
                >
                  <template #activator="{ props: tooltipProps }">
                    <IconBtn
                      v-bind="tooltipProps"
                      size="small"
                      @click="openEdit(item)"
                    >
                      <VIcon
                        size="18"
                        icon="tabler-pencil"
                      />
                    </IconBtn>
                  </template>
                  <span>Edit menu</span>
                </VTooltip>

                <VTooltip
                  v-if="$can('delete', 'acl-menus')"
                  location="top"
                  open-delay="0"
                >
                  <template #activator="{ props: tooltipProps }">
                    <IconBtn
                      v-bind="tooltipProps"
                      size="small"
                      @click="remove(item)"
                    >
                      <VIcon
                        size="18"
                        icon="tabler-trash"
                      />
                    </IconBtn>
                  </template>
                  <span>Delete menu</span>
                </VTooltip>
              </div>
            </template>

            <!-- Pagination footer -->
            <template #bottom>
              <TablePagination
                v-model:page="page"
                :items-per-page="itemsPerPage"
                :total-items="filteredMenus.length"
              />
            </template>
          </VDataTable>
        </VCardText>
      </VCard>
    </VCol>

    <!-- Add / Edit menu -->
    <VDialog
      v-model="dialog"
      max-width="560"
    >
      <VCard :title="editing ? 'Edit Menu' : 'Add Menu'">
        <VCardText>
          <VForm @submit.prevent="save">
            <VRow>
              <VCol cols="12">
                <VTextField
                  v-model="form.menuName"
                  label="Menu name"
                  :rules="[requiredValidator]"
                />
              </VCol>
              <VCol cols="12">
                <VSelect
                  v-model="form.parentMenuID"
                  label="Parent menu (leave empty for top level)"
                  :items="parentOptions"
                  clearable
                />
              </VCol>
              <VCol
                v-if="!form.parentMenuID"
                cols="12"
              >
                <!-- Section heading: top-level menus only -->
                <VTextField
                  v-model="form.headingName"
                  label="Heading name (optional)"
                  placeholder="e.g. Masters"
                  hint="Shown as a section title above this menu in the sidebar. Leave empty to show no heading."
                  persistent-hint
                />
              </VCol>
              <VCol cols="12">
                <VTextarea
                  v-model="form.description"
                  label="Description"
                  placeholder="Shown as the (i) hover tooltip on this menu's page header"
                  rows="3"
                  auto-grow
                  :counter="1000"
                  :rules="[v => !v || v.length <= 1000 || 'Maximum 1000 characters']"
                  persistent-hint
                />
              </VCol>
              <VCol cols="12">
                <VTextField
                  v-model="form.iconClass"
                  label="Icon class (e.g. tabler-home)"
                />
              </VCol>
              <VCol cols="12">
                <!-- Route / action: required for child menus, optional for top level -->
                <VTextField
                  v-model="form.hrefAction"
                  :label="form.parentMenuID ? 'Route name / action' : 'Route name / action (optional for top level)'"
                  placeholder="e.g. dashboard"
                  :rules="form.parentMenuID ? [requiredValidator] : []"
                />
              </VCol>
              <VCol cols="12">
                <VTextField
                  v-model.number="form.indexNo"
                  label="Sort index"
                  type="number"
                />
              </VCol>
              <VCol cols="12">
                <VSwitch
                  v-model="form.status"
                  label="Active"
                  :true-value="1"
                  :false-value="0"
                />
              </VCol>
            </VRow>
            <div class="d-flex justify-end gap-2 mt-4">
              <VBtn
                type="button"
                variant="tonal"
                @click="dialog = false"
              >
                Cancel
              </VBtn>
              <VBtn
                type="submit"
                :loading="saving"
              >
                Save
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VDialog>

    <VSnackbar
      v-model="snackbar.show"
      :color="snackbar.color"
      location="bottom"
    >
      {{ snackbar.text }}
    </VSnackbar>
  </VRow>
</template>
