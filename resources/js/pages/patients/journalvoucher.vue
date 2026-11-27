<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import Swal from 'sweetalert2'
import { useToast } from '@/composables/useToast'
import { useUnsavedChangesGuard } from '@/composables/useUnsavedChangesGuard'

definePage({
  meta: {
    action: 'read',
    subject: 'journal-voucher',
  },
})

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()
const fireSuccessAlert = text => toastSuccess(text)
const fireErrorAlert = text => toastError(text)

const { confirmLeave } = useUnsavedChangesGuard()

const columns = [
  { title: 'ID', key: 'jvID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'JV Date', key: 'jvDate', width: 120 },
  { title: 'JV Type', key: 'jvTypeName', width: 140 },
  { title: 'Amount', key: 'jvAmount', align: 'end', width: 110 },
  { title: 'Status', key: 'status', align: 'center', width: 90, class: 'cimh-table__status-cell' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 110, class: 'cimh-table__actions-cell' },
]

const table = useDataTable({
  tableId: 'journal-voucher',
  endpoint: '/journal-vouchers',
  primaryKey: 'jvID',
  defaultSort: { key: 'jvID', order: 'desc' },
  sortColumns: {
    jvID: 'jvID',
    jvDate: 'jvDate',
    status: 'status',
  },
  columns,
  searchPlaceholder: 'Search Journal Voucher',
  reportTitle: 'Journal Voucher Report',
  bulkDeleteNoun: 'journal voucher',
})

const { refresh } = table

const viewMode = ref('list')
const isSaving = ref(false)
const recordBeingEdited = ref(null)

const patientOptions = ref([])
const jvTypeOptions = ref([])
const receiptTypeOptions = ref([])

const loadOptions = async () => {
  try {
    const [pts, jts, rts] = await Promise.all([
      $api('/patients', { params: { 'per_page': 200 } }),
      $api('/jv-types'),
      $api('/patient-receipt-amount-bifurcation-types'),
    ])

    patientOptions.value = (pts?.data || []).map(p => ({ title: `${p.firstName || ''} ${p.middleName || ''} ${p.surname || ''}`.trim() || `Patient #${p.patientID}`, value: p.patientID }))
    jvTypeOptions.value = (jts?.jvTypes || jts?.data || []).map(j => ({ title: j.jvTypeName || j.JvTypeName, value: j.jvTypeID || j.JvTypeID || j.id }))
    receiptTypeOptions.value = (rts?.data || []).map(r => ({ title: r.receiptTypeName || r.ReceiptTypeName, value: r.receiptTypeID || r.ReceiptTypeID || r.id }))
  } catch (e) {
    fireErrorAlert('Unable to load lookup options.')
  }
}

onMounted(loadOptions)

const formModel = ref({
  jvDate: new Date().toISOString().slice(0, 10),
  jvTypeID: null,
  outstandingAmt: 0,
  jvAmount: 0,
  remark: '',
  status: 1,
  patientID: null,
  transferFromID: null,
  transferToID: null,
  transferAmt: 0,
})

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (recordBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (recordBeingEdited.value ? `/journal-vouchers/${recordBeingEdited.value.jvID}` : '/journal-vouchers')),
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
    jvDate: new Date().toISOString().slice(0, 10),
    jvTypeID: null,
    outstandingAmt: 0,
    jvAmount: 0,
    remark: '',
    status: 1,
    patientID: null,
    transferFromID: null,
    transferToID: null,
    transferAmt: 0,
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
    const { voucher } = await $api(`/journal-vouchers/${row.jvID}`)

    recordBeingEdited.value = voucher
    formModel.value = {
      jvDate: voucher.jvDate?.slice?.(0, 10) ?? voucher.jvDate,
      jvTypeID: voucher.jvTypeID,
      outstandingAmt: voucher.outstandingAmt,
      jvAmount: voucher.jvAmount,
      remark: voucher.remark,
      status: voucher.status,
      patientID: voucher.details?.[0]?.patientID ?? null,
      transferFromID: voucher.details?.[0]?.receiptTypeID ?? null,
      transferToID: voucher.details?.[1]?.receiptTypeID ?? null,
      transferAmt: voucher.details?.[0]?.amount ?? 0,
    }
    original.value = JSON.parse(JSON.stringify(formModel.value))
    version.value = voucher.version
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
      await $api(`/journal-vouchers/${recordBeingEdited.value.jvID}`, { method: 'PUT', body })
      fireSuccessAlert('Journal voucher updated successfully.')
    } else {
      await $api('/journal-vouchers', { method: 'POST', body })
      fireSuccessAlert('Journal voucher saved successfully.')
    }
    closeForm()
    await refresh()
  } catch (err) {
    setPrecogErrors(err?.response?._data?.errors || {})
    fireErrorAlert(err?.response?._data?.message || 'Unable to save journal voucher.')
  } finally {
    isSaving.value = false
  }
}

const deleteVoucher = async row => {
  const { isConfirmed } = await Swal.fire({
    title: 'Are you sure?',
    text: `Delete journal voucher #${row.jvID}?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed) return
  try {
    await $api(`/journal-vouchers/${row.jvID}`, { method: 'DELETE' })
    fireSuccessAlert('Journal voucher deleted.')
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
      :title="recordBeingEdited ? 'Edit Journal Voucher' : 'Add Journal Voucher'"
    />

    <VRow v-if="viewMode === 'list'">
      <VCol cols="12">
        <CimhDataTable
          :table="table"
          title="Journal Voucher"
          subject="journal-voucher"
          search-placeholder="Search Journal Voucher"
        >
          <template #toolbar-actions>
            <VBtn
              v-if="$can('create', 'journal-voucher')"
              prepend-icon="tabler-plus"
              color="primary"
              @click="openAdd"
            >
              Add Journal Voucher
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
                v-if="$can('update', 'journal-voucher')"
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
                v-if="$can('delete', 'journal-voucher')"
                title="Delete"
                color="#FF4C51"
                @click="deleteVoucher(row)"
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
      <VCol
        cols="12"
        md="8"
      >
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
                  icon="tabler-file-invoice"
                  size="24"
                />
              </VAvatar>
            </template>
            <VCardTitle class="ps-3">
              {{ recordBeingEdited ? 'Edit Journal Voucher' : 'Add Journal Voucher' }}
            </VCardTitle>
            <VCardSubtitle class="ps-3">
              Journal voucher details.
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
                    v-model="formModel.jvDate"
                    :error-messages="precogErrors.jvDate"
                    label="JV Date"
                    type="date"
                    density="comfortable"
                    :rules="[requiredValidator]"
                    @update:model-value="validatePrecog('jvDate')"
                    @blur="validatePrecog('jvDate', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppSelect
                    v-model="formModel.jvTypeID"
                    :error-messages="precogErrors.jvTypeID"
                    label="JV Type"
                    :items="jvTypeOptions"
                    density="comfortable"
                    :rules="[requiredValidator]"
                    @update:model-value="validatePrecog('jvTypeID')"
                    @blur="validatePrecog('jvTypeID', { immediate: true })"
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
                    :rules="[requiredValidator]"
                    @update:model-value="validatePrecog('patientID')"
                    @blur="validatePrecog('patientID', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppSelect
                    v-model="formModel.transferFromID"
                    :error-messages="precogErrors.transferFromID"
                    label="Transfer From (Receipt Type)"
                    :items="receiptTypeOptions"
                    density="comfortable"
                    :rules="[requiredValidator]"
                    @update:model-value="validatePrecog('transferFromID')"
                    @blur="validatePrecog('transferFromID', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppSelect
                    v-model="formModel.transferToID"
                    :error-messages="precogErrors.transferToID"
                    label="Transfer To (Receipt Type)"
                    :items="receiptTypeOptions"
                    density="comfortable"
                    :rules="[requiredValidator]"
                    @update:model-value="validatePrecog('transferToID')"
                    @blur="validatePrecog('transferToID', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.transferAmt"
                    :error-messages="precogErrors.transferAmt"
                    label="Transfer Amount"
                    type="number"
                    density="comfortable"
                    :rules="[requiredValidator]"
                    @update:model-value="validatePrecog('transferAmt')"
                    @blur="validatePrecog('transferAmt', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.outstandingAmt"
                    :error-messages="precogErrors.outstandingAmt"
                    label="Outstanding Amount"
                    type="number"
                    density="comfortable"
                    @update:model-value="validatePrecog('outstandingAmt')"
                    @blur="validatePrecog('outstandingAmt', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.jvAmount"
                    :error-messages="precogErrors.jvAmount"
                    label="JV Amount"
                    type="number"
                    density="comfortable"
                    @update:model-value="validatePrecog('jvAmount')"
                    @blur="validatePrecog('jvAmount', { immediate: true })"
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
                <VCol cols="12">
                  <AppTextField
                    v-model="formModel.remark"
                    :error-messages="precogErrors.remark"
                    label="Remark"
                    density="comfortable"
                    @update:model-value="validatePrecog('remark')"
                    @blur="validatePrecog('remark', { immediate: true })"
                  />
                </VCol>
              </VRow>

              <VDivider class="mt-6" />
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
