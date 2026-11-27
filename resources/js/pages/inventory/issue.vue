<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import Swal from 'sweetalert2'
import { useToast } from '@/composables/useToast'
import { useUnsavedChangesGuard } from '@/composables/useUnsavedChangesGuard'

definePage({
  meta: {
    action: 'read',
    subject: 'inventory-issue',
  },
})

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()
const fireSuccessAlert = text => toastSuccess(text)
const fireErrorAlert = text => toastError(text)

const { confirmLeave } = useUnsavedChangesGuard()

const columns = [
  { title: 'ID', key: 'invIssueID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Issue Date', key: 'issueDate', width: 120 },
  { title: 'Request ID', key: 'invRequestID', width: 90 },
  { title: 'Center', key: 'centerName', width: 160 },
  { title: 'Items', key: 'details_count', align: 'center', width: 70 },
  { title: 'Qty', key: 'details_sum_quantity', align: 'center', width: 70 },
  { title: 'Status', key: 'status', align: 'center', width: 100, class: 'cimh-table__status-cell' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 110, class: 'cimh-table__actions-cell' },
]

const table = useDataTable({
  tableId: 'inventory-issue',
  endpoint: '/inventory-issues',
  primaryKey: 'invIssueID',
  defaultSort: { key: 'invIssueID', order: 'desc' },
  sortColumns: {
    invIssueID: 'invIssueID',
    issueDate: 'issueDate',
    status: 'status',
  },
  columns,
  searchPlaceholder: 'Search Issue',
  reportTitle: 'Inventory Issue Report',
  bulkDeleteNoun: 'issue',
})

const { refresh } = table

const viewMode = ref('list')
const isSaving = ref(false)
const recordBeingEdited = ref(null)

const centerOptions = ref([])
const medicineOptions = ref([])

const loadOptions = async () => {
  try {
    const [ctr, med] = await Promise.all([
      $api('/centers'),
      $api('/medicines'),
    ])

    centerOptions.value = (ctr?.centers || ctr?.data || []).map(c => ({ title: c.CenterName || c.centerName, value: c.CenterID || c.centerID || c.id }))
    medicineOptions.value = (med?.medicines || med?.data || []).map(m => ({ title: m.medicineName || m.MedicineName, value: m.medicineMasterID || m.MedicineMasterID || m.id }))
  } catch (e) {
    fireErrorAlert('Unable to load lookup options.')
  }
}

onMounted(loadOptions)

const emptyDetail = () => ({ medicineID: null, quantity: 1 })

const formModel = ref({
  issueDate: new Date().toISOString().slice(0, 10),
  invRequestID: null,
  centerID: null,
  status: 1,
  details: [emptyDetail()],
})

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (recordBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (recordBeingEdited.value ? `/inventory-issues/${recordBeingEdited.value.invIssueID}` : '/inventory-issues')),
  data: formModel,
  payload: () => (recordBeingEdited.value ? { ...formModel.value, version: version.value } : formModel.value),
  validationTimeout: 500,
})

const formRef = ref(null)
const original = ref(null)
const version = ref(null)

const isDirty = computed(() => {
  if (!original.value) return true

  return JSON.stringify(formModel.value) !== JSON.stringify(original.value)
})

const resetForm = () => {
  formModel.value = {
    issueDate: new Date().toISOString().slice(0, 10),
    invRequestID: null,
    centerID: null,
    status: 1,
    details: [emptyDetail()],
  }
}

const openAdd = () => {
  recordBeingEdited.value = null
  resetForm()
  original.value = null
  version.value = null
  viewMode.value = 'form'
}

const openEdit = async row => {
  try {
    const { issue } = await $api(`/inventory-issues/${row.invIssueID}`)

    recordBeingEdited.value = issue
    formModel.value = {
      issueDate: issue.issueDate?.slice?.(0, 10) ?? issue.issueDate,
      invRequestID: issue.invRequestID,
      centerID: issue.centerID,
      status: issue.status,
      details: (issue.details || []).map(d => ({
        invIssueDetailID: d.invIssueDetailID,
        medicineID: d.medicineID,
        quantity: d.quantity,
      })),
    }
    if (!formModel.value.details.length) formModel.value.details = [emptyDetail()]
    original.value = JSON.parse(JSON.stringify(formModel.value))
    version.value = issue.version
  } catch {
    fireErrorAlert('Unable to load the record. Please try again.')
    
    return
  }
  viewMode.value = 'form'
}

const closeForm = async () => {
  if (isDirty.value) {
    const ok = await confirmLeave()
    if (!ok) return
  }
  viewMode.value = 'list'
}

const addDetailRow = () => formModel.value.details.push(emptyDetail())

const removeDetailRow = idx => {
  if (formModel.value.details.length > 1) formModel.value.details.splice(idx, 1)
}

const save = async () => {
  if (isSaving.value) return
  const { valid } = await formRef.value?.validate()
  if (!valid) return
  cancelPrecog()
  clearPrecogErrors()
  isSaving.value = true
  try {
    const body = { ...formModel.value }
    if (recordBeingEdited.value) body.version = version.value
    if (recordBeingEdited.value) {
      await $api(`/inventory-issues/${recordBeingEdited.value.invIssueID}`, { method: 'PUT', body })
      fireSuccessAlert('Issue updated successfully.')
    } else {
      await $api('/inventory-issues', { method: 'POST', body })
      fireSuccessAlert('Issue saved successfully.')
    }
    closeForm()
    await refresh()
  } catch (err) {
    setPrecogErrors(err?.response?._data?.errors || {})
    fireErrorAlert(err?.response?._data?.message || 'Unable to save issue.')
  } finally {
    isSaving.value = false
  }
}

const deleteIssue = async row => {
  const { isConfirmed } = await Swal.fire({
    title: 'Are you sure?',
    text: `Delete issue #${row.invIssueID}?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed) return
  try {
    await $api(`/inventory-issues/${row.invIssueID}`, { method: 'DELETE' })
    fireSuccessAlert('Issue deleted.')
    await refresh()
  } catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete.')
  }
}

const statusLabel = v => (v === 1 ? 'Complete' : v === 2 ? 'Draft' : 'Deleted')
</script>

<template>
  <div>
    <PageTitle
      v-if="viewMode === 'form'"
      :title="recordBeingEdited ? 'Edit Issue' : 'Add Issue'"
    />

    <VRow v-if="viewMode === 'list'">
      <VCol cols="12">
        <CimhDataTable
          :table="table"
          title="Inventory Issue"
          subject="inventory-issue"
          search-placeholder="Search Issue"
        >
          <template #toolbar-actions>
            <VBtn
              v-if="$can('create', 'inventory-issue')"
              prepend-icon="tabler-plus"
              color="primary"
              @click="openAdd"
            >
              Add Issue
            </VBtn>
          </template>
          <template #cell-status="{ row }">
            <VChip
              :color="row.status === 1 ? 'success' : row.status === 2 ? 'warning' : 'error'"
              size="small"
              label
            >
              {{ statusLabel(row.status) }}
            </VChip>
          </template>
          <template #cell-actions="{ row }">
            <div class="d-flex align-center gap-x-1">
              <IconBtn
                v-if="$can('update', 'inventory-issue')"
                title="Edit"
                color="#00BAD1"
                @click="openEdit(row)"
              >
                <VIcon
                  size="22"
                  icon="tabler-pencil"
                />
              </IconBtn>
              <IconBtn
                v-if="$can('delete', 'inventory-issue')"
                title="Delete"
                color="#FF4C51"
                @click="deleteIssue(row)"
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
    </VRow>

    <VRow v-else>
      <VCol cols="12">
        <VCard>
          <VCardItem class="pa-6 pb-3">
            <template #prepend>
              <VAvatar
                color="primary"
                variant="tonal"
                size="42"
                rounded
              >
                <VIcon
                  icon="tabler-truck-delivery"
                  size="24"
                />
              </VAvatar>
            </template>
            <VCardTitle class="ps-3">
              {{ recordBeingEdited ? 'Edit Issue' : 'Add Issue' }}
            </VCardTitle>
            <VCardSubtitle class="ps-3">
              Issue header and medicine details.
            </VCardSubtitle>
            <template #append>
              <IconBtn @click="closeForm">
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
              ref="formRef"
              @submit.prevent="save"
            >
              <VRow>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.issueDate"
                    :error-messages="precogErrors.issueDate"
                    label="Issue Date"
                    type="date"
                    density="comfortable"
                    :rules="[requiredValidator]"
                    @update:model-value="validatePrecog('issueDate')"
                    @blur="validatePrecog('issueDate', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.invRequestID"
                    :error-messages="precogErrors.invRequestID"
                    label="Request ID"
                    type="number"
                    density="comfortable"
                    @update:model-value="validatePrecog('invRequestID')"
                    @blur="validatePrecog('invRequestID', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppSelect
                    v-model="formModel.centerID"
                    :error-messages="precogErrors.centerID"
                    label="Center"
                    :items="centerOptions"
                    density="comfortable"
                    :rules="[requiredValidator]"
                    @update:model-value="validatePrecog('centerID')"
                    @blur="validatePrecog('centerID', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppSelect
                    v-model="formModel.status"
                    label="Status"
                    :items="[{title:'Draft',value:2},{title:'Complete',value:1}]"
                    density="comfortable"
                  />
                </VCol>
              </VRow>

              <VDivider class="mt-6 mb-4" />
              <div class="text-subtitle-1 font-weight-medium mb-2">
                Medicine Details
              </div>

              <div
                v-for="(row, idx) in formModel.details"
                :key="idx"
                class="mb-4 pa-3"
                style="border:1px solid rgba(var(--v-border-color),var(--v-border-opacity));border-radius:8px;"
              >
                <VRow>
                  <VCol
                    cols="12"
                    md="6"
                  >
                    <AppSelect
                      v-model="row.medicineID"
                      label="Medicine"
                      :items="medicineOptions"
                      density="compact"
                      :rules="[requiredValidator]"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <AppTextField
                      v-model="row.quantity"
                      label="Quantity"
                      type="number"
                      density="compact"
                      :rules="[requiredValidator]"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="2"
                    class="d-flex align-center"
                  >
                    <IconBtn
                      v-if="formModel.details.length > 1"
                      color="#FF4C51"
                      title="Remove"
                      @click="removeDetailRow(idx)"
                    >
                      <VIcon
                        size="20"
                        icon="tabler-trash"
                      />
                    </IconBtn>
                  </VCol>
                </VRow>
              </div>

              <VBtn
                size="small"
                variant="tonal"
                color="primary"
                prepend-icon="tabler-plus"
                class="mb-4"
                @click="addDetailRow"
              >
                Add Medicine Row
              </VBtn>

              <VDivider class="mt-2" />
              <div class="d-flex justify-center gap-2 mt-4">
                <VBtn
                  type="button"
                  color="error"
                  @click="closeForm"
                >
                  Cancel
                </VBtn>
                <VBtn
                  type="submit"
                  :loading="isSaving"
                >
                  {{ recordBeingEdited ? 'Update' : 'Save' }}
                </VBtn>
              </div>
            </VForm>
          </VCardText>
        </VCard>
      </VCol>
    </VRow>
  </div>
</template>

<style scoped>
.agency-form-card :deep(.v-card-text) {
  padding: 24px !important;
}
</style>
