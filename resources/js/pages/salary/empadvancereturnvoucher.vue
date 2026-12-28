<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import Swal from 'sweetalert2'
import { useToast } from '@/composables/useToast'
import { useUnsavedChangesGuard } from '@/composables/useUnsavedChangesGuard'

definePage({
  meta: {
    action: 'read',
    subject: 'emp-adv-return-voucher',
  },
})

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()
const fireSuccessAlert = text => toastSuccess(text)
const fireErrorAlert = text => toastError(text)

const { confirmLeave } = useUnsavedChangesGuard()

const columns = [
  { title: 'ID', key: 'advReturnVoucherID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Employee', key: 'employeeName', width: 150 },
  { title: 'Center', key: 'centerName', width: 130 },
  { title: 'Voucher Date', key: 'voucherDate', width: 120 },
  { title: 'Payment Type', key: 'paymentTypeLabel', width: 120 },
  { title: 'Amount', key: 'voucherAmount', align: 'end', width: 110, value: row => formatMoney(row.voucherAmount) },
  { title: 'Status', key: 'status', align: 'center', width: 90, class: 'cimh-table__status-cell' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 110, class: 'cimh-table__actions-cell' },
]

const table = useDataTable({
  tableId: 'emp-adv-return-voucher',
  endpoint: '/emp-adv-return-vouchers',
  primaryKey: 'advReturnVoucherID',
  defaultSort: { key: 'advReturnVoucherID', order: 'desc' },
  sortColumns: {
    advReturnVoucherID: 'advReturnVoucherID',
    voucherDate: 'voucherDate',
    voucherAmount: 'voucherAmount',
    status: 'status',
  },
  columns,
  filters: [
    {
      key: 'empID',
      label: 'Employee',
      type: 'select',
      param: 'empID',
      options: () => empOptions.value,
      accessor: row => row.empID,
    },
    {
      key: 'paymentType',
      label: 'Payment Type',
      type: 'select',
      param: 'paymentType',
      options: [
        { title: 'Cash', value: 1 },
        { title: 'Cheque', value: 2 },
        { title: 'Bank Transfer', value: 3 },
      ],
      accessor: row => Number(row.paymentType),
    },
  ],
  searchPlaceholder: 'Search Advance Voucher',
  reportTitle: 'Employee Advance Return Voucher Report',
  bulkDeleteNoun: 'advance voucher',
})

const { refresh } = table

const viewMode = ref('list')
const isSaving = ref(false)
const recordBeingEdited = ref(null)

const empOptions = ref([])

const loadOptions = async () => {
  try {
    const emps = await $api('/employees')

    empOptions.value = (emps?.employees || emps?.data || []).map(e => ({ title: `${e.empFirstName || ''} ${e.empLastName || ''}`.trim() || `Emp #${e.empID}`, value: e.empID || e.EmpID || e.id }))
  } catch (e) {
    fireErrorAlert('Unable to load employees.')
  }
}

onMounted(loadOptions)

const employeePendingAdvance = ref(0)

const loadEmployeePending = async () => {
  const empID = formModel.value?.empID

  if (!empID) {
    employeePendingAdvance.value = 0

    return
  }

  try {
    const response = await $api(`/adv-schedulings/employee/${empID}/history`)

    employeePendingAdvance.value = (response?.history || []).reduce(
      (sum, row) => sum + Number(row.pendingAdvance || 0),
      0,
    )
  } catch {
    employeePendingAdvance.value = 0
  }
}

const formModel = ref({
  empID: null,
  voucherDate: new Date().toISOString().slice(0, 10),
  paymentType: 1,
  bankName: '',
  chequeNo: '',
  chequeDate: '',
  voucherAmount: 0,
  remarks: '',
  status: 1,
})

watch(() => formModel.value.empID, loadEmployeePending)

const paymentTypeOptions = [
  { title: 'Cash', value: 1 },
  { title: 'Cheque', value: 2 },
  { title: 'Bank Transfer', value: 3 },
]

const showBankFields = computed(() => Number(formModel.value.paymentType) !== 1)

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (recordBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (recordBeingEdited.value ? `/emp-adv-return-vouchers/${recordBeingEdited.value.advReturnVoucherID}` : '/emp-adv-return-vouchers')),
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
    empID: null,
    voucherDate: new Date().toISOString().slice(0, 10),
    paymentType: 1,
    bankName: '',
    chequeNo: '',
    chequeDate: '',
    voucherAmount: 0,
    remarks: '',
    status: 1,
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
    const { voucher } = await $api(`/emp-adv-return-vouchers/${row.advReturnVoucherID}`)

    recordBeingEdited.value = voucher
    formModel.value = {
      empID: voucher.empID,
      voucherDate: voucher.voucherDate?.slice?.(0, 10) ?? voucher.voucherDate,
      paymentType: voucher.paymentType,
      bankName: voucher.bankName,
      chequeNo: voucher.chequeNo,
      chequeDate: voucher.chequeDate?.slice?.(0, 10) ?? voucher.chequeDate ?? '',
      voucherAmount: voucher.voucherAmount,
      remarks: voucher.remarks,
      status: voucher.status,
    }
    original.value = JSON.parse(JSON.stringify(formModel.value))
    version.value = voucher.version
    await loadEmployeePending()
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
      await $api(`/emp-adv-return-vouchers/${recordBeingEdited.value.advReturnVoucherID}`, { method: 'PUT', body })
      fireSuccessAlert('Advance voucher updated successfully.')
    } else {
      await $api('/emp-adv-return-vouchers', { method: 'POST', body })
      fireSuccessAlert('Advance voucher saved successfully.')
    }
    closeForm()
    await refresh()
  } catch (err) {
    setPrecogErrors(err?.response?._data?.errors || {})
    fireErrorAlert(err?.response?._data?.message || 'Unable to save advance voucher.')
  } finally {
    isSaving.value = false
  }
}

const deleteVoucher = async row => {
  const { isConfirmed } = await Swal.fire({
    title: 'Are you sure?',
    text: `Delete advance voucher #${row.advReturnVoucherID}?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed) return
  try {
    await $api(`/emp-adv-return-vouchers/${row.advReturnVoucherID}`, { method: 'DELETE' })
    fireSuccessAlert('Advance voucher deleted.')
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
      :title="recordBeingEdited ? 'Edit Advance Voucher' : 'Add Advance Voucher'"
    />

    <VRow v-if="viewMode === 'list'">
      <VCol cols="12">
        <CimhDataTable
          :table="table"
          title="Employee Advance Return Voucher"
          subject="emp-adv-return-voucher"
          search-placeholder="Search Advance Voucher"
        >
          <template #toolbar-actions>
            <VBtn
              v-if="$can('create', 'emp-adv-return-voucher')"
              prepend-icon="tabler-plus"
              color="primary"
              @click="openAdd"
            >
              Add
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
                v-if="$can('update', 'emp-adv-return-voucher')"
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
                v-if="$can('delete', 'emp-adv-return-voucher')"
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
        md="6"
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
                  icon="tabler-cash"
                  size="24"
                />
              </VAvatar>
            </template>
            <VCardTitle class="ps-3">
              {{ recordBeingEdited ? 'Edit Advance Voucher' : 'Add Advance Voucher' }}
            </VCardTitle>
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
              <AppSelect
                v-model="formModel.empID"
                :error-messages="precogErrors.empID"
                label="Employee"
                :items="empOptions"
                density="comfortable"
                :rules="[requiredValidator]"
                @update:model-value="validatePrecog('empID')"
                @blur="validatePrecog('empID', { immediate: true })"
              />
              <AppTextField
                :model-value="formatMoney(employeePendingAdvance)"
                label="Employee Pending Advance"
                readonly
                density="comfortable"
                class="mt-2"
                persistent-hint
                hint="Read-only total from active advance schedules"
              />
              <AppTextField
                v-model="formModel.voucherDate"
                :error-messages="precogErrors.voucherDate"
                label="Voucher Date"
                type="date"
                density="comfortable"
                :rules="[requiredValidator]"
                class="mt-4"
                @update:model-value="validatePrecog('voucherDate')"
                @blur="validatePrecog('voucherDate', { immediate: true })"
              />
              <AppSelect
                v-model="formModel.paymentType"
                :error-messages="precogErrors.paymentType"
                label="Payment Type"
                :items="paymentTypeOptions"
                density="comfortable"
                class="mt-4"
                @update:model-value="validatePrecog('paymentType')"
                @blur="validatePrecog('paymentType', { immediate: true })"
              />
              <AppTextField
                v-if="showBankFields"
                v-model="formModel.bankName"
                :error-messages="precogErrors.bankName"
                label="Bank Name"
                density="comfortable"
                class="mt-4"
                @update:model-value="validatePrecog('bankName')"
                @blur="validatePrecog('bankName', { immediate: true })"
              />
              <AppTextField
                v-if="showBankFields"
                v-model="formModel.chequeNo"
                :error-messages="precogErrors.chequeNo"
                :label="Number(formModel.paymentType) === 3 ? 'Bank Reference / UTR No' : 'Cheque No'"
                density="comfortable"
                class="mt-4"
                @update:model-value="validatePrecog('chequeNo')"
                @blur="validatePrecog('chequeNo', { immediate: true })"
              />
              <AppTextField
                v-if="Number(formModel.paymentType) === 2"
                v-model="formModel.chequeDate"
                :error-messages="precogErrors.chequeDate"
                label="Cheque Date"
                type="date"
                density="comfortable"
                class="mt-4"
                @update:model-value="validatePrecog('chequeDate')"
                @blur="validatePrecog('chequeDate', { immediate: true })"
              />
              <AppTextField
                v-model="formModel.voucherAmount"
                :error-messages="precogErrors.voucherAmount"
                label="Voucher Amount"
                type="number"
                density="comfortable"
                :rules="[requiredValidator]"
                class="mt-4"
                @update:model-value="validatePrecog('voucherAmount')"
                @blur="validatePrecog('voucherAmount', { immediate: true })"
              />
              <AppTextField
                v-model="formModel.remarks"
                :error-messages="precogErrors.remarks"
                label="Remarks"
                density="comfortable"
                class="mt-4"
                @update:model-value="validatePrecog('remarks')"
                @blur="validatePrecog('remarks', { immediate: true })"
              />
              <AppSelect
                v-model="formModel.status"
                label="Status"
                :items="[{title:'Inactive',value:0},{title:'Active',value:1}]"
                density="comfortable"
                class="mt-4"
              />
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
