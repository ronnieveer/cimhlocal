<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useToast } from '@/composables/useToast'
import { useUserFilterOptions } from '@/composables/useUserFilterOptions'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-bank',
  },
})

const usersList = useUserFilterOptions()

// 👉 Table columns - toggleable / pinnable through the shared DataTable bar.
const columns = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'bankID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Bank Name', key: 'bankName' },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110, class: 'cimh-table__user-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell', minWidth: '100px', maxWidth: '130px' },
]

const table = useDataTable({
  tableId: 'masters-bank',
  endpoint: '/banks',
  primaryKey: 'bankID',
  defaultSort: { key: 'bankID', order: 'desc' },
  sortColumns: {
    bankID: 'bankID',
    bankName: 'bankName',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  columns,
  filters: [
    { key: 'bankID', label: 'ID', type: 'text', opParam: 'bankIDOp' },
    { key: 'bankName', label: 'Bank Name', type: 'text', opParam: 'bankNameOp' },
    {
      key: 'modifiedBy',
      label: 'Modified By',
      type: 'multiSelect',
      param: 'modifiedUser',
      options: () => usersList.value,
      accessor: row => row.modifiedUser,
    },
    {
      key: 'createdDate',
      label: 'Created Date',
      type: 'dateRange',
      fromParam: 'createdFrom',
      toParam: 'createdTo',
      accessor: row => row.createdDateTime,
    },
    {
      key: 'modifiedDate',
      label: 'Modified Date',
      type: 'dateRange',
      fromParam: 'modifiedFrom',
      toParam: 'modifiedTo',
      accessor: row => row.modifiedDateTime,
    },
  ],
  searchPlaceholder: 'Search Bank',
  reportTitle: 'Bank Master Report',
  selectedReportTitle: 'Bank Master - Selected Records Report',
  bulkDeleteNoun: 'bank',
})

const {
  refresh,
  search,
  page,
  itemsPerPage,
  statusFilter,
  filters,
} = table

// 👉 URL-driven table state: search, filters, page and page size stay in the
//    query string so a filtered view can be shared or bookmarked.
const route = useRoute()
const router = useRouter()

let syncTimer = null

const syncToUrl = () => {
  clearTimeout(syncTimer)
  syncTimer = setTimeout(() => {
    const query = {}

    if (search.value) query.search = search.value
    if (statusFilter.value && statusFilter.value !== 'active') query.status = statusFilter.value
    if (filters.values.bankID) query.bankID = filters.values.bankID
    if (filters.values.bankName) query.bankName = filters.values.bankName
    if (filters.values.modifiedBy.length) query.modifiedBy = filters.values.modifiedBy.join(',')
    if (filters.values.createdDate) query.createdFrom = filters.values.createdDate
    if (filters.values.createdDateTo) query.createdTo = filters.values.createdDateTo
    if (filters.values.modifiedDate) query.modifiedFrom = filters.values.modifiedDate
    if (filters.values.modifiedDateTo) query.modifiedTo = filters.values.modifiedDateTo
    if (page.value > 1) query.page = page.value
    if (itemsPerPage.value !== 10) query.perPage = itemsPerPage.value

    router.replace({ query })
  }, 300)
}

const initFromUrl = () => {
  const q = route.query

  if (q.search) search.value = String(q.search)

  if (q.status) statusFilter.value = String(q.status)

  if (q.bankID) {
    filters.values.bankID = String(q.bankID)
    filters.addFilter('bankID')
  }

  if (q.bankName) {
    filters.values.bankName = String(q.bankName)
    filters.addFilter('bankName')
  }

  if (q.modifiedBy) {
    filters.values.modifiedBy = String(q.modifiedBy).split(',').map(value => Number(value))
    filters.addFilter('modifiedBy')
  }

  if (q.createdFrom || q.createdTo) {
    filters.values.createdDate = q.createdFrom ? String(q.createdFrom) : ''
    filters.values.createdDateTo = q.createdTo ? String(q.createdTo) : ''
    filters.addFilter('createdDate')
  }

  if (q.modifiedFrom || q.modifiedTo) {
    filters.values.modifiedDate = q.modifiedFrom ? String(q.modifiedFrom) : ''
    filters.values.modifiedDateTo = q.modifiedTo ? String(q.modifiedTo) : ''
    filters.addFilter('modifiedDate')
  }

  if (q.page) page.value = Number(q.page)
  if (q.perPage) itemsPerPage.value = Number(q.perPage)
}

onMounted(() => {
  nextTick(() => {
    initFromUrl()
  })
})

watch([search, statusFilter, page, itemsPerPage, filters.values], () => {
  syncToUrl()
}, { deep: true })

onBeforeUnmount(() => clearTimeout(syncTimer))

// 👉 Add / Edit dialog
const isRelationFormDialogVisible = ref(false)
const isSavingRelation = ref(false)
const relationBeingEdited = ref(null)
const relationFormModel = ref({ bankName: '', status: 1 })

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (relationBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (relationBeingEdited.value ? `/banks/${relationBeingEdited.value.bankID}` : '/banks')),
  data: relationFormModel,
  payload: () => (relationBeingEdited.value ? { ...relationFormModel.value, version: relationVersion.value } : relationFormModel.value),
  validationTimeout: 500,
})

const relationFormRef = ref(null)

// Stable idempotency key per dialog session - reused across retries so a
// repeated submit after a timeout/network failure is deduplicated server-side
// instead of inserting the record twice.
const relationSubmitKey = ref('')

// Optimistic concurrency: immutable snapshot of the editable fields as loaded
// from the server + the version that snapshot was created at. The form is
// compared against this snapshot (never against a mutated reference) and the
// server rejects the save with 409 if the version moved meanwhile.
const relationOriginal = ref(null)
const relationVersion = ref(null)

const relationChangedFields = computed(() => {
  if (!relationOriginal.value)
    return []

  return Object.keys(relationOriginal.value).filter(key =>
    normalizeForCompare(relationFormModel.value[key]) !== normalizeForCompare(relationOriginal.value[key]),
  )
})

const isRelationDirty = computed(() => relationChangedFields.value.length > 0)

// null and empty string are equivalent for nullable CIMH text fields
const normalizeForCompare = value => (value === null || value === '' ? null : value)

// What can actually be edited on a bank record - mirrored on the backend
const editableRelationFields = ['bankName', 'status']

const relationSnapshotOf = record => {
  const snapshot = {}

  editableRelationFields.forEach(field => { snapshot[field] = record[field] })

  return snapshot
}

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()

// 👉 Toast notifications (top-right, auto-close after 3s, holds on hover)
const fireSuccessAlert = text => toastSuccess(text)

const fireErrorAlert = text => toastError(text)

const openAddRelationForm = () => {
  relationBeingEdited.value = null
  relationFormModel.value = { bankName: '', status: 1 }
  relationOriginal.value = null
  relationVersion.value = null
  relationSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isRelationFormDialogVisible.value = true
}

// Load the record afresh from the server when editing opens: the snapshot and
// its version must be authoritative for the optimistic-concurrency check.
const openEditRelationForm = async bank => {
  try {
    const { bank: fresh } = await $api(`/banks/${bank.bankID}`)

    relationBeingEdited.value = fresh
    relationFormModel.value = relationSnapshotOf(fresh)
    relationOriginal.value = relationSnapshotOf(fresh)
    relationVersion.value = fresh.version
  }
  catch {
    fireErrorAlert('Unable to load the record. Please try again.')

    return
  }

  relationSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isRelationFormDialogVisible.value = true
}

// Warn before discarding unsaved edits (Cancel / ESC / outside click). When
// dirty the dialog is persistent, so this is the only close path.
const closeRelationForm = async () => {
  if (isRelationDirty.value) {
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

  isRelationFormDialogVisible.value = false
  relationSubmitKey.value = ''
}

// Dialog closed by any means - drop the per-session idempotency key so the
// next submission starts a fresh logical transaction.
watch(isRelationFormDialogVisible, visible => {
  if (!visible) {
    cancelPrecog()
    clearPrecogErrors()
    relationSubmitKey.value = ''
  }
})

// A conflict appeared while saving: offer to adopt the latest server state,
// otherwise keep the user's local edits untouched.
const handleRelationConflict = async latest => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    icon: 'warning',
    title: 'Record modified by another user',
    text: 'This record was modified by another user while you were editing it. Your changes were not saved.',
    showCancelButton: true,
    confirmButtonText: 'Reload Latest Record',
    cancelButtonText: 'Cancel',
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
  })

  if (isConfirmed && latest) {
    relationBeingEdited.value = latest
    relationFormModel.value = relationSnapshotOf(latest)
    relationOriginal.value = relationSnapshotOf(latest)
    relationVersion.value = latest.version
    relationSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
    fireSuccessAlert('Loaded the latest version of the record.')
  }
}

const saveRelation = async () => {
  if (isSavingRelation.value)
    return

  // No actual change -> no API request, no audit-field churn.
  if (relationBeingEdited.value && !isRelationDirty.value) {
    toastInfo('No changes to save.')

    return
  }

  const { valid } = await relationFormRef.value?.validate()

  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSavingRelation.value = true
  try {
    const headers = { 'Idempotency-Key': relationSubmitKey.value }

    if (relationBeingEdited.value) {
      const { bank: saved } = await $api(`/banks/${relationBeingEdited.value.bankID}`, {
        method: 'PUT',
        body: { ...relationFormModel.value, version: relationVersion.value },
        headers,
      })

      // The server response is the new source of truth - database-normalised
      // values, server timestamps and the bumped version.
      relationFormModel.value = relationSnapshotOf(saved)
      relationOriginal.value = relationSnapshotOf(saved)
      relationVersion.value = saved.version
      fireSuccessAlert('Bank details updated successfully.')
    }
    else {
      await $api('/banks', { method: 'POST', body: relationFormModel.value, headers })
      fireSuccessAlert('New bank details added successfully.')
    }

    closeRelationForm()
    await refresh()
  }
  catch (err) {
    const responseData = err?.response?._data

    setPrecogErrors(responseData?.errors || {})

    if (err?.response?.status === 409) {
      await handleRelationConflict(responseData?.bank)

      return
    }

    // Validation/network failures keep the user's entered values untouched.
    fireErrorAlert(responseData?.errors?.bankName?.[0] || responseData?.message || 'Unable to save bank details.')
  }
  finally {
    isSavingRelation.value = false
  }
}

const deleteRelation = async bank => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete bank "${bank.bankName}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/banks/${bank.bankID}`, { method: 'DELETE' })
    fireSuccessAlert('Record deleted successfully.')
    await refresh()
  }
  catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete bank.')
  }
}
</script>

<template>
  <VRow>
    <VCol cols="12">
      <CimhDataTable
        :table="table"
        title="Bank Master"
        subject="masters-bank"
        search-placeholder="Search Bank"
      >
        <template #toolbar-actions>
          <VTooltip
            v-if="$can('create', 'masters-bank')"
            location="top"
            open-delay="0"
          >
            <template #activator="{ props: tooltipProps }">
              <VBtn
                v-bind="tooltipProps"
                prepend-icon="tabler-plus"
                color="primary"
                @click="openAddRelationForm"
              >
                Add Bank
              </VBtn>
            </template>
            <span>Add Bank</span>
          </VTooltip>
        </template>

        <template #cell-actions="{ row }">
          <div class="d-flex align-center gap-x-1">
            <IconBtn
              v-if="$can('update', 'masters-bank')"
              title="Edit Row"
              color="#00BAD1"
              @click="openEditRelationForm(row)"
            >
              <VIcon
                size="22"
                icon="tabler-pencil"
              />
            </IconBtn>

            <IconBtn
              v-if="$can('delete', 'masters-bank')"
              title="Delete Row"
              color="#FF4C51"
              @click="deleteRelation(row)"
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

    <!-- Add / Edit bank -->
    <VDialog
      v-model="isRelationFormDialogVisible"
      max-width="480"
      :persistent="isRelationDirty"
    >
      <VCard class="bank-form-card">
        <VCardItem class="pa-6 pb-3">
          <template #prepend>
            <VAvatar
              color="primary"
              variant="tonal"
              size="42"
              rounded
            >
              <VIcon
                icon="tabler-building-bank"
                size="24"
              />
            </VAvatar>
          </template>

          <VCardTitle class="ps-3">
            {{ relationBeingEdited ? 'Edit Bank' : 'Add Bank' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ relationBeingEdited ? 'Update the details of this bank.' : 'Fill in the details to add a new bank.' }}
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="closeRelationForm">
              <VIcon
                icon="tabler-x"
                size="22"
              />
            </IconBtn>
          </template>
        </VCardItem>

        <VDivider />

        <VCardText class="pa-6">
          <VForm
            ref="relationFormRef"
            @submit.prevent="saveRelation"
          >
            <VTextField
              v-model="relationFormModel.bankName"
              :error-messages="precogErrors.bankName"
              label="Bank Name"
              placeholder="e.g. State Bank of India"
              autocomplete="off"
              density="comfortable"
              :rules="[requiredValidator, alphaSpaceValidator]"
              @update:model-value="validatePrecog('bankName')"
              @blur="validatePrecog('bankName', { immediate: true })"
            />

            <div class="d-flex align-center gap-2 mt-6">
              <div class="text-sm font-weight-medium">
                Status : {{ relationFormModel.status === 1 ? 'Active' : 'Inactive' }}
              </div>
              <VSwitch
                v-model="relationFormModel.status"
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
                @click="closeRelationForm"
              >
                Cancel
              </VBtn>
              <VBtn
                type="submit"
                :loading="isSavingRelation"
              >
                {{ relationBeingEdited ? 'Update' : 'Save' }}
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VDialog>
  </VRow>
</template>

<style scoped>
.bank-form-card :deep(.v-card-text) {
  padding: 24px !important;
}
</style>
