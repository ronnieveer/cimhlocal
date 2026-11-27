<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import Swal from 'sweetalert2'
import { useToast } from '@/composables/useToast'
import { useUnsavedChangesGuard } from '@/composables/useUnsavedChangesGuard'

definePage({
  meta: {
    action: 'read',
    subject: 'patient-receipt',
  },
})

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()
const fireSuccessAlert = text => toastSuccess(text)
const fireErrorAlert = text => toastError(text)

const { confirmLeave } = useUnsavedChangesGuard()

const columns = [
  { title: 'ID', key: 'receiptID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Receipt No', key: 'receiptNo', width: 120 },
  { title: 'Receipt Date', key: 'receiptDate', width: 120 },
  { title: 'Patient', key: 'patientName', width: 180 },
  { title: 'Center', key: 'centerName', width: 140 },
  { title: 'Total Amount', key: 'totalAmount', align: 'end', width: 110 },
  { title: 'Status', key: 'status', align: 'center', width: 90, class: 'cimh-table__status-cell' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 110, class: 'cimh-table__actions-cell' },
]

const table = useDataTable({
  tableId: 'patient-receipt',
  endpoint: '/patient-receipts',
  primaryKey: 'receiptID',
  defaultSort: { key: 'receiptID', order: 'desc' },
  sortColumns: {
    receiptID: 'receiptID',
    receiptDate: 'receiptDate',
    status: 'status',
  },
  columns,
  searchPlaceholder: 'Search Receipt',
  reportTitle: 'Patient Receipt Report',
  bulkDeleteNoun: 'receipt',
})

const { refresh } = table

const viewMode = ref('list')
const isSaving = ref(false)
const recordBeingEdited = ref(null)

const patientOptions = ref([])
const centerOptions = ref([])

const loadOptions = async () => {
  try {
    const [pts, ctr] = await Promise.all([
      $api('/patients', { params: { 'per_page': 200 } }),
      $api('/centers'),
    ])

    patientOptions.value = (pts?.data || []).map(p => ({ title: `${p.firstName || ''} ${p.middleName || ''} ${p.surname || ''}`.trim() || `Patient #${p.patientID}`, value: p.patientID }))
    centerOptions.value = (ctr?.centers || ctr?.data || []).map(c => ({ title: c.CenterName || c.centerName, value: c.CenterID || c.centerID || c.id }))
  } catch (e) {
    fireErrorAlert('Unable to load lookup options.')
  }
}

onMounted(loadOptions)

const emptyDetail = () => ({ receiptType: 1, amount: 0 })

const formModel = ref({
  receiptDate: new Date().toISOString().slice(0, 10),
  patientID: null,
  patientFamName: '',
  centerID: null,
  billTypeFlag: 1,
  paymentTypeID: 1,
  referenceNo: '',
  referenceDate: '',
  bankName: '',
  branchName: '',
  totalAmount: 0,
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
  url: computed(() => (recordBeingEdited.value ? `/patient-receipts/${recordBeingEdited.value.receiptID}` : '/patient-receipts')),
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
    receiptDate: new Date().toISOString().slice(0, 10),
    patientID: null,
    patientFamName: '',
    centerID: null,
    billTypeFlag: 1,
    paymentTypeID: 1,
    referenceNo: '',
    referenceDate: '',
    bankName: '',
    branchName: '',
    totalAmount: 0,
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
    const { receipt } = await $api(`/patient-receipts/${row.receiptID}`)

    recordBeingEdited.value = receipt
    formModel.value = {
      receiptDate: receipt.receiptDate?.slice?.(0, 10) ?? receipt.receiptDate,
      patientID: receipt.patientID,
      patientFamName: receipt.patientFamName,
      centerID: receipt.centerID,
      billTypeFlag: receipt.billTypeFlag,
      paymentTypeID: receipt.paymentTypeID,
      referenceNo: receipt.referenceNo,
      referenceDate: receipt.referenceDate?.slice?.(0, 10) ?? receipt.referenceDate ?? '',
      bankName: receipt.bankName,
      branchName: receipt.branchName,
      totalAmount: receipt.totalAmount,
      status: receipt.status,
      details: (receipt.details || []).map(d => ({
        receiptDetailID: d.receiptDetailID,
        receiptType: d.receiptType,
        amount: d.amount,
      })),
    }
    if (!formModel.value.details.length) formModel.value.details = [emptyDetail()]
    original.value = JSON.parse(JSON.stringify(formModel.value))
    version.value = receipt.version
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
      await $api(`/patient-receipts/${recordBeingEdited.value.receiptID}`, { method: 'PUT', body })
      fireSuccessAlert('Receipt updated successfully.')
    } else {
      await $api('/patient-receipts', { method: 'POST', body })
      fireSuccessAlert('Receipt saved successfully.')
    }
    closeForm()
    await refresh()
  } catch (err) {
    setPrecogErrors(err?.response?._data?.errors || {})
    fireErrorAlert(err?.response?._data?.message || 'Unable to save receipt.')
  } finally {
    isSaving.value = false
  }
}

const deleteReceipt = async row => {
  const { isConfirmed } = await Swal.fire({
    title: 'Are you sure?',
    text: `Delete receipt #${row.receiptID}?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed) return
  try {
    await $api(`/patient-receipts/${row.receiptID}`, { method: 'DELETE' })
    fireSuccessAlert('Receipt deleted.')
    await refresh()
  } catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete.')
  }
}

const statusLabel = v => (v === 1 ? 'Active' : v === 0 ? 'Inactive' : 'Deleted')
</script>

<template>
  <div>
    <PageTitle
      v-if="viewMode === 'form'"
      :title="recordBeingEdited ? 'Edit Receipt' : 'Add Receipt'"
    />

    <VRow v-if="viewMode === 'list'">
      <VCol cols="12">
        <CimhDataTable
          :table="table"
          title="Patient Receipt"
          subject="patient-receipt"
          search-placeholder="Search Receipt"
        >
          <template #toolbar-actions>
            <VBtn
              v-if="$can('create', 'patient-receipt')"
              prepend-icon="tabler-plus"
              color="primary"
              @click="openAdd"
            >
              Add Receipt
            </VBtn>
          </template>
          <template #cell-status="{ row }">
            <VChip
              :color="row.status === 1 ? 'success' : 'error'"
              size="small"
              label
            >
              {{ statusLabel(row.status) }}
            </VChip>
          </template>
          <template #cell-actions="{ row }">
            <div class="d-flex align-center gap-x-1">
              <IconBtn
                v-if="$can('update', 'patient-receipt')"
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
                v-if="$can('delete', 'patient-receipt')"
                title="Delete"
                color="#FF4C51"
                @click="deleteReceipt(row)"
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
                  icon="tabler-receipt"
                  size="24"
                />
              </VAvatar>
            </template>
            <VCardTitle class="ps-3">
              {{ recordBeingEdited ? 'Edit Receipt' : 'Add Receipt' }}
            </VCardTitle>
            <VCardSubtitle class="ps-3">
              Receipt header and detail lines.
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
                    v-model="formModel.receiptDate"
                    :error-messages="precogErrors.receiptDate"
                    label="Receipt Date"
                    type="date"
                    density="comfortable"
                    :rules="[requiredValidator]"
                    @update:model-value="validatePrecog('receiptDate')"
                    @blur="validatePrecog('receiptDate', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppSelect
                    v-model="formModel.patientID"
                    :error-messages="precogErrors.patientID"
                    label="Patient"
                    :items="patientOptions"
                    density="comfortable"
                    @update:model-value="validatePrecog('patientID')"
                    @blur="validatePrecog('patientID', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.patientFamName"
                    :error-messages="precogErrors.patientFamName"
                    label="Patient Family Name"
                    density="comfortable"
                    @update:model-value="validatePrecog('patientFamName')"
                    @blur="validatePrecog('patientFamName', { immediate: true })"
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
                    v-model="formModel.referenceNo"
                    :error-messages="precogErrors.referenceNo"
                    label="Reference No"
                    density="comfortable"
                    @update:model-value="validatePrecog('referenceNo')"
                    @blur="validatePrecog('referenceNo', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.referenceDate"
                    :error-messages="precogErrors.referenceDate"
                    label="Reference Date"
                    type="date"
                    density="comfortable"
                    @update:model-value="validatePrecog('referenceDate')"
                    @blur="validatePrecog('referenceDate', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.bankName"
                    :error-messages="precogErrors.bankName"
                    label="Bank Name"
                    density="comfortable"
                    @update:model-value="validatePrecog('bankName')"
                    @blur="validatePrecog('bankName', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.branchName"
                    :error-messages="precogErrors.branchName"
                    label="Branch Name"
                    density="comfortable"
                    @update:model-value="validatePrecog('branchName')"
                    @blur="validatePrecog('branchName', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.totalAmount"
                    :error-messages="precogErrors.totalAmount"
                    label="Total Amount"
                    type="number"
                    density="comfortable"
                    @update:model-value="validatePrecog('totalAmount')"
                    @blur="validatePrecog('totalAmount', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppSelect
                    v-model="formModel.status"
                    label="Status"
                    :items="[{title:'Inactive',value:0},{title:'Active',value:1}]"
                    density="comfortable"
                  />
                </VCol>
              </VRow>

              <VDivider class="mt-6 mb-4" />
              <div class="text-subtitle-1 font-weight-medium mb-2">
                Receipt Details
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
                    <AppTextField
                      v-model="row.receiptType"
                      label="Receipt Type"
                      type="number"
                      density="compact"
                      :rules="[requiredValidator]"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="4"
                  >
                    <AppTextField
                      v-model="row.amount"
                      label="Amount"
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
                Add Detail Row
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
