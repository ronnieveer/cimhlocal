<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import Swal from 'sweetalert2'
import { useToast } from '@/composables/useToast'
import { useUnsavedChangesGuard } from '@/composables/useUnsavedChangesGuard'

definePage({
  meta: {
    action: 'read',
    subject: 'inventory-return',
  },
})

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()
const fireSuccessAlert = text => toastSuccess(text)
const fireErrorAlert = text => toastError(text)

const { confirmLeave } = useUnsavedChangesGuard()

const columns = [
  { title: 'ID', key: 'invReturnID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Return No', key: 'returnNo', width: 120 },
  { title: 'Return Date', key: 'returnDate', width: 120 },
  { title: 'Center', key: 'centerName', width: 160 },
  { title: 'Reason', key: 'returnReason', width: 140 },
  { title: 'Items', key: 'details_count', align: 'center', width: 70 },
  { title: 'Qty', key: 'details_sum_quantity', align: 'center', width: 70 },
  { title: 'Status', key: 'status', align: 'center', width: 100, class: 'cimh-table__status-cell' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 110, class: 'cimh-table__actions-cell' },
]

const table = useDataTable({
  tableId: 'inventory-return',
  endpoint: '/inventory-returns',
  primaryKey: 'invReturnID',
  defaultSort: { key: 'invReturnID', order: 'desc' },
  sortColumns: {
    invReturnID: 'invReturnID',
    returnDate: 'returnDate',
    status: 'status',
  },
  columns,
  searchPlaceholder: 'Search Return',
  reportTitle: 'Inventory Return Report',
  bulkDeleteNoun: 'return',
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

const emptyDetail = () => ({ medicineID: null, batchNo: '', expiryDate: '', quantity: 1 })

const formModel = ref({
  returnDate: new Date().toISOString().slice(0, 10),
  centerID: null,
  returnNo: '',
  returnReason: '',
  remarks: '',
  status: 2,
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
  url: computed(() => (recordBeingEdited.value ? `/inventory-returns/${recordBeingEdited.value.invReturnID}` : '/inventory-returns')),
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
    returnDate: new Date().toISOString().slice(0, 10),
    centerID: null,
    returnNo: '',
    returnReason: '',
    remarks: '',
    status: 2,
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
    const { return: rec } = await $api(`/inventory-returns/${row.invReturnID}`)

    recordBeingEdited.value = rec
    formModel.value = {
      returnDate: rec.returnDate?.slice?.(0, 10) ?? rec.returnDate,
      centerID: rec.centerID,
      returnNo: rec.returnNo,
      returnReason: rec.returnReason,
      remarks: rec.remarks,
      status: rec.status,
      details: (rec.details || []).map(d => ({
        invReturnDetailID: d.invReturnDetailID,
        medicineID: d.medicineID,
        batchNo: d.batchNo,
        expiryDate: d.expiryDate?.slice?.(0, 10) ?? d.expiryDate,
        quantity: d.quantity,
      })),
    }
    if (!formModel.value.details.length) formModel.value.details = [emptyDetail()]
    original.value = JSON.parse(JSON.stringify(formModel.value))
    version.value = rec.version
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
      await $api(`/inventory-returns/${recordBeingEdited.value.invReturnID}`, { method: 'PUT', body })
      fireSuccessAlert('Return updated successfully.')
    } else {
      await $api('/inventory-returns', { method: 'POST', body })
      fireSuccessAlert('Return saved successfully.')
    }
    closeForm()
    await refresh()
  } catch (err) {
    setPrecogErrors(err?.response?._data?.errors || {})
    fireErrorAlert(err?.response?._data?.message || 'Unable to save return.')
  } finally {
    isSaving.value = false
  }
}

const deleteReturn = async row => {
  const { isConfirmed } = await Swal.fire({
    title: 'Are you sure?',
    text: `Delete return #${row.invReturnID}?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed) return
  try {
    await $api(`/inventory-returns/${row.invReturnID}`, { method: 'DELETE' })
    fireSuccessAlert('Return deleted.')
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
      :title="recordBeingEdited ? 'Edit Return' : 'Add Return'"
    />

    <VRow v-if="viewMode === 'list'">
      <VCol cols="12">
        <CimhDataTable
          :table="table"
          title="Inventory Return"
          subject="inventory-return"
          search-placeholder="Search Return"
        >
          <template #toolbar-actions>
            <VBtn
              v-if="$can('create', 'inventory-return')"
              prepend-icon="tabler-plus"
              color="primary"
              @click="openAdd"
            >
              Add Return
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
                v-if="$can('update', 'inventory-return')"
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
                v-if="$can('delete', 'inventory-return')"
                title="Delete"
                color="#FF4C51"
                @click="deleteReturn(row)"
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
                  icon="tabler-arrow-back-up"
                  size="24"
                />
              </VAvatar>
            </template>
            <VCardTitle class="ps-3">
              {{ recordBeingEdited ? 'Edit Return' : 'Add Return' }}
            </VCardTitle>
            <VCardSubtitle class="ps-3">
              Return header and medicine details.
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
                    v-model="formModel.returnDate"
                    :error-messages="precogErrors.returnDate"
                    label="Return Date"
                    type="date"
                    density="comfortable"
                    :rules="[requiredValidator]"
                    @update:model-value="validatePrecog('returnDate')"
                    @blur="validatePrecog('returnDate', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.returnNo"
                    :error-messages="precogErrors.returnNo"
                    label="Return No"
                    density="comfortable"
                    @update:model-value="validatePrecog('returnNo')"
                    @blur="validatePrecog('returnNo', { immediate: true })"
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
                  <AppTextField
                    v-model="formModel.returnReason"
                    :error-messages="precogErrors.returnReason"
                    label="Return Reason"
                    density="comfortable"
                    @update:model-value="validatePrecog('returnReason')"
                    @blur="validatePrecog('returnReason', { immediate: true })"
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
                <VCol cols="12">
                  <AppTextField
                    v-model="formModel.remarks"
                    :error-messages="precogErrors.remarks"
                    label="Remarks"
                    density="comfortable"
                    @update:model-value="validatePrecog('remarks')"
                    @blur="validatePrecog('remarks', { immediate: true })"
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
                    md="4"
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
                      v-model="row.batchNo"
                      label="Batch No"
                      density="compact"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="2"
                  >
                    <AppTextField
                      v-model="row.expiryDate"
                      label="Expiry"
                      type="date"
                      density="compact"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="2"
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
                    md="1"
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
