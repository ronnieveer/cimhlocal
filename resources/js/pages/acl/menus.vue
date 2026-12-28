<script setup>
import { PerfectScrollbar } from 'vue3-perfect-scrollbar'
import { menuInfo } from '@/utils/menuInfo'
import { useToast } from '@/composables/useToast'
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import Swal from 'sweetalert2'
import { computed, onBeforeUnmount, ref, watch } from 'vue'

definePage({
  meta: {
    action: 'read',
    subject: 'acl-menus',
  },
})

const { success: toastSuccess, error: toastError } = useToast()

const statusFilter = ref('active')
const menuCatalogue = ref([])

const fetchMenus = async () => {
  const res = await $api('/menus')

  menuCatalogue.value = res.menus || []

  const activeStatus = table?.statusFilter?.value ?? statusFilter.value

  const list = menuCatalogue.value
    .map(menu => ({
      ...menu,
      parentLabel: menu.parent?.menuName || '—',
    }))
    .filter(menu => {
      if (activeStatus === 'all')
        return true

      return activeStatus === 'active'
        ? Number(menu.status) === 1
        : Number(menu.status) !== 1
    })

  return { data: list, meta: { mode: 'local', total: list.length } }
}

const table = useDataTable({
  tableId: 'acl-menus',
  endpoint: '/menus',
  primaryKey: 'menuID',
  defaultSort: { key: 'menuID', order: 'desc' },
  searchMode: 'local',
  localSearchKeys: ['menuName', 'parentLabel', 'headingName', 'iconClass', 'hrefAction'],
  fetchFn: fetchMenus,
  status: true,
  defaultStatus: 'active',
  columns: [
    { title: '#', key: '__select', sortable: false },
    { title: 'Menu', key: 'menuName', width: 220 },
    { title: 'Parent', key: 'parentLabel', width: 180 },
    { title: 'Heading', key: 'headingName', width: 160 },
    { title: 'Icon', key: 'iconClass', sortable: false, align: 'center', width: 120 },
    { title: 'Route / Action', key: 'hrefAction', width: 220 },
    { title: 'Index', key: 'indexNo', align: 'center', width: 90 },
    { title: 'Children', key: 'children_count', align: 'center', width: 100 },
    { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell' },
    { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell' },
  ],
  filters: [
    { key: 'menuName', label: 'Menu', type: 'text', accessor: row => row.menuName },
    { key: 'parentLabel', label: 'Parent', type: 'text', accessor: row => row.parentLabel },
    { key: 'headingName', label: 'Heading', type: 'text', accessor: row => row.headingName },
    { key: 'hrefAction', label: 'Route / Action', type: 'text', accessor: row => row.hrefAction },
  ],
  searchPlaceholder: 'Search Menu',
  reportTitle: 'Menu Report',
  selectedReportTitle: 'Menu - Selected Records Report',
  exportCellValue: (row, key) => {
    if (key === 'menuName') return row.menuName || ''
    if (key === 'parentLabel') return row.parentLabel || ''
    if (key === 'headingName') return row.headingName || ''
    if (key === 'iconClass') return row.iconClass || ''
    if (key === 'hrefAction') return row.hrefAction || ''
    if (key === 'indexNo') return row.indexNo ?? ''
    if (key === 'children_count') return row.children_count ?? 0
    if (key === 'status') return Number(row.status) === 1 ? 'Active' : 'Inactive'
    
    return row[key] ?? ''
  },
})

const { refresh } = table

watch(table.statusFilter, value => { statusFilter.value = value }, { immediate: true })
onBeforeUnmount(() => table.table.stop())

const isMenuFormDialogVisible = ref(false)
const isSavingMenu = ref(false)
const menuBeingEdited = ref(null)
const menuFormRef = ref(null)

const emptyForm = () => ({
  menuName: '',
  headingName: '',
  parentMenuID: null,
  iconClass: '',
  hrefAction: '',
  description: '',
  indexNo: 0,
  status: 1,
})

const menuFormModel = ref(emptyForm())

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (menuBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (menuBeingEdited.value ? `/menus/${menuBeingEdited.value.menuID}` : '/menus')),
  data: menuFormModel,
  payload: () => menuFormModel.value,
  validationTimeout: 500,
})

watch(isMenuFormDialogVisible, visible => {
  if (!visible) {
    cancelPrecog()
    clearPrecogErrors()
  }
})

const menuOriginal = ref(null)

const isMenuDirty = computed(() => {
  if (!menuOriginal.value)
    return false

  return JSON.stringify(menuFormModel.value) !== JSON.stringify(menuOriginal.value)
})

const parentOptions = computed(() =>
  menuCatalogue.value
    .filter(m => m.parentMenuID === null && m.menuID !== menuBeingEdited.value?.menuID)
    .map(m => ({ title: m.menuName, value: m.menuID })),
)

const openAddMenuForm = () => {
  menuBeingEdited.value = null
  menuFormModel.value = { ...emptyForm(), indexNo: menuCatalogue.value.length + 1 }
  menuOriginal.value = null
  menuFormRef.value?.resetValidation()
  isMenuFormDialogVisible.value = true
}

const openEditMenuForm = menu => {
  menuBeingEdited.value = menu
  menuFormModel.value = {
    menuName: menu.menuName,
    headingName: menu.headingName || '',
    parentMenuID: menu.parentMenuID || null,
    iconClass: menu.iconClass || '',
    hrefAction: menu.hrefAction || '',
    description: menu.description || '',
    indexNo: menu.indexNo ?? 0,
    status: Number(menu.status) === 1 ? 1 : 0,
  }
  menuOriginal.value = { ...menuFormModel.value }
  isMenuFormDialogVisible.value = true
}

const closeMenuForm = async () => {
  if (isMenuDirty.value) {
    const { isConfirmed } = await Swal.fire({
      zIndex: 100000,
      icon: 'warning',
      title: 'Unsaved changes',
      text: 'You have unsaved changes. Leave without saving?',
      showCancelButton: true,
      confirmButtonText: 'Leave',
      cancelButtonText: 'Stay',
      confirmButtonColor: '#FF4C51',
      cancelButtonColor: '#28C76F',
    })

    if (!isConfirmed)
      return
  }

  isMenuFormDialogVisible.value = false
}

const saveMenu = async () => {
  if (isSavingMenu.value)
    return

  const { valid } = await menuFormRef.value?.validate()
  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSavingMenu.value = true
  try {
    if (menuBeingEdited.value)
      await $api(`/menus/${menuBeingEdited.value.menuID}`, { method: 'PUT', body: menuFormModel.value })
    else
      await $api('/menus', { method: 'POST', body: menuFormModel.value })

    toastSuccess(menuBeingEdited.value ? 'Menu updated successfully.' : 'Menu added successfully. Button allocations were auto-granted to the default role.')
    isMenuFormDialogVisible.value = false
    await refresh()
  }
  catch (err) {
    setPrecogErrors(err?.response?._data?.errors || {})
    toastError(err?.response?._data?.message || 'Unable to save menu.')
  }
  finally {
    isSavingMenu.value = false
  }
}

const removeMenu = async menu => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete menu "${menu.menuName}" and its forms?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/menus/${menu.menuID}`, { method: 'DELETE' })
    toastSuccess('Menu deleted successfully.')
    await refresh()
  }
  catch (err) {
    toastError(err?.response?._data?.message || 'Unable to delete menu.')
  }
}
</script>

<template>
  <VRow>
    <VCol cols="12">
      <CimhDataTable
        :table="table"
        title="Menus"
        subject="acl-menus"
        search-placeholder="Search Menu"
      >
        <template #toolbar-actions>
          <VTooltip
            v-if="$can('create', 'acl-menus')"
            location="top"
            open-delay="0"
          >
            <template #activator="{ props: tooltipProps }">
              <VBtn
                v-bind="tooltipProps"
                prepend-icon="tabler-plus"
                color="primary"
                @click="openAddMenuForm"
              >
                Add Menu
              </VBtn>
            </template>
            <span>Add Menu</span>
          </VTooltip>
        </template>

        <template #cell-menuName="{ row }">
          <div class="d-flex flex-column">
            <span class="font-weight-medium">{{ row.menuName }}</span>
            <span class="text-xs text-disabled">ID: {{ row.menuID }}</span>
          </div>
        </template>

        <template #cell-iconClass="{ row }">
          <VIcon
            v-if="row.iconClass"
            :icon="row.iconClass"
            size="20"
          />
          <span v-else>—</span>
        </template>

        <template #cell-actions="{ row }">
          <div class="d-flex align-center gap-x-1">
            <IconBtn
              v-if="$can('update', 'acl-menus')"
              title="Edit Row"
              color="#00BAD1"
              @click="openEditMenuForm(row)"
            >
              <VIcon
                size="22"
                icon="tabler-pencil"
              />
            </IconBtn>
            <IconBtn
              v-if="$can('delete', 'acl-menus')"
              title="Delete Row"
              color="#FF4C51"
              @click="removeMenu(row)"
            >
              <VIcon
                size="22"
                icon="tabler-trash"
              />
            </IconBtn>
          </div>
        </template>
      </CimhDataTable>
    </VCol>

    <VDialog
      v-model="isMenuFormDialogVisible"
      max-width="720"
      :persistent="isMenuDirty && !!menuBeingEdited"
    >
      <VCard>
        <VCardItem>
          <template #prepend>
            <VAvatar
              color="primary"
              variant="tonal"
              size="42"
              rounded
            >
              <VIcon
                icon="tabler-layout-grid"
                size="24"
              />
            </VAvatar>
          </template>

          <VCardTitle class="ps-3">
            {{ menuBeingEdited ? 'Edit Menu' : 'Add Menu' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ menuBeingEdited ? menuBeingEdited.menuName : 'Fill in the details to add a new menu.' }}
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="closeMenuForm">
              <VIcon
                icon="tabler-x"
                size="22"
              />
            </IconBtn>
          </template>
        </VCardItem>

        <VDivider />

        <PerfectScrollbar style="max-block-size: 68vh;">
          <VCardText class="pa-6">
            <VForm
              ref="menuFormRef"
              @submit.prevent="saveMenu"
            >
              <VRow>
                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="menuFormModel.menuName"
                    :error-messages="precogErrors.menuName"
                    label="Menu Name"
                    autocomplete="off"
                    density="comfortable"
                    :rules="[requiredValidator]"
                    @update:model-value="validatePrecog('menuName')"
                    @blur="validatePrecog('menuName', { immediate: true })"
                  />
                </VCol>

                <VCol
                  cols="12"
                  md="6"
                >
                  <VSelect
                    v-model="menuFormModel.parentMenuID"
                    :error-messages="precogErrors.parentMenuID"
                    label="Parent Menu"
                    :items="parentOptions"
                    clearable
                    density="comfortable"
                    hint="Leave empty for a top-level menu"
                    persistent-hint
                    @update:model-value="validatePrecog('parentMenuID')"
                    @blur="validatePrecog('parentMenuID', { immediate: true })"
                  />
                </VCol>

                <VCol
                  v-if="!menuFormModel.parentMenuID"
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="menuFormModel.headingName"
                    :error-messages="precogErrors.headingName"
                    label="Heading Name (optional)"
                    placeholder="e.g. Masters"
                    density="comfortable"
                    hint="Shown as a section title above this menu in the sidebar"
                    persistent-hint
                    @update:model-value="validatePrecog('headingName')"
                    @blur="validatePrecog('headingName', { immediate: true })"
                  />
                </VCol>

                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="menuFormModel.iconClass"
                    :error-messages="precogErrors.iconClass"
                    label="Icon Class"
                    placeholder="e.g. tabler-home"
                    density="comfortable"
                    @update:model-value="validatePrecog('iconClass')"
                    @blur="validatePrecog('iconClass', { immediate: true })"
                  />
                </VCol>

                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="menuFormModel.hrefAction"
                    :error-messages="precogErrors.hrefAction"
                    label="Route Name / Action"
                    placeholder="e.g. dashboard"
                    density="comfortable"
                    :rules="menuFormModel.parentMenuID ? [requiredValidator] : []"
                    @update:model-value="validatePrecog('hrefAction')"
                    @blur="validatePrecog('hrefAction', { immediate: true })"
                  />
                </VCol>

                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model.number="menuFormModel.indexNo"
                    :error-messages="precogErrors.indexNo"
                    label="Sort Index"
                    type="number"
                    density="comfortable"
                    @update:model-value="validatePrecog('indexNo')"
                    @blur="validatePrecog('indexNo', { immediate: true })"
                  />
                </VCol>

                <VCol cols="12">
                  <VTextarea
                    v-model="menuFormModel.description"
                    :error-messages="precogErrors.description"
                    label="Description"
                    placeholder="Shown as the (i) hover tooltip on this menu's page header"
                    rows="3"
                    auto-grow
                    density="comfortable"
                    :counter="1000"
                    :rules="[v => !v || v.length <= 1000 || 'Maximum 1000 characters']"
                    @update:model-value="validatePrecog('description')"
                    @blur="validatePrecog('description', { immediate: true })"
                  />
                </VCol>
              </VRow>

              <div class="d-flex align-center gap-2 mt-6">
                <div class="text-sm font-weight-medium">
                  Status : {{ menuFormModel.status === 1 ? 'Active' : 'Inactive' }}
                </div>
                <VSwitch
                  v-model="menuFormModel.status"
                  :true-value="1"
                  :false-value="0"
                  density="compact"
                  color="success"
                />
              </div>

              <VDivider class="mt-6" />

              <div class="d-flex justify-center gap-2 mt-4">
                <VBtn
                  type="button"
                  color="error"
                  @click="closeMenuForm"
                >
                  Cancel
                </VBtn>
                <VBtn
                  type="submit"
                  :loading="isSavingMenu"
                >
                  {{ menuBeingEdited ? 'Update' : 'Save' }}
                </VBtn>
              </div>
            </VForm>
          </VCardText>
        </PerfectScrollbar>
      </VCard>
    </VDialog>
  </VRow>
</template>
