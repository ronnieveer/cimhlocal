<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import Swal from 'sweetalert2'
import { useToast } from '@/composables/useToast'
import { useUnsavedChangesGuard } from '@/composables/useUnsavedChangesGuard'

definePage({
  meta: {
    action: 'read',
    subject: 'cash-in-hand',
  },
})

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()
const fireSuccessAlert = text => toastSuccess(text)
const fireErrorAlert = text => toastError(text)

const { confirmLeave } = useUnsavedChangesGuard()

const columns = [
  { title: 'ID', key: 'transactionID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Date', key: 'transactionDate', width: 120 },
  { title: 'Particular', key: 'particularName', width: 180 },
  { title: 'Center', key: 'centerName', width: 140 },
  { title: 'Amount', key: 'amount', align: 'end', width: 110 },
  { title: 'Status', key: 'status', align: 'center', width: 90, class: 'cimh-table__status-cell' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 110, class: 'cimh-table__actions-cell' },
]

const table = useDataTable({
  tableId: 'cash-in-hand',
  endpoint: '/cash-in-hand',
  primaryKey: 'transactionID',
  defaultSort: { key: 'transactionID', order: 'desc' },
  sortColumns: {
    transactionID: 'transactionID',
    transactionDate: 'transactionDate',
    amount: 'amount',
    status: 'status',
  },
  columns,
  searchPlaceholder: 'Search Cash In Hand',
  reportTitle: 'Cash In Hand Report',
  bulkDeleteNoun: 'cash in hand',
})

const { refresh } = table

const viewMode = ref('list')
const isSaving = ref(false)
const recordBeingEdited = ref(null)

const centerOptions = ref([])
const particularOptions = ref([])

const loadOptions = async () => {
  try {
    const [ctr, parts] = await Promise.all([
      $api('/centers'),
      $api('/voucherparticulars'),
    ])

    centerOptions.value = (ctr?.centers || ctr?.data || []).map(c => ({ title: c.CenterName || c.centerName, value: c.CenterID || c.centerID || c.id }))
    particularOptions.value = (parts?.voucherParticulars || parts?.data || []).map(p => ({ title: p.voucherParticularName || p.VoucherParticularName, value: p.voucherParticularID || p.VoucherParticularID || p.id }))
  } catch (e) {
    fireErrorAlert('Unable to load lookup options.')
  }
}

onMounted(loadOptions)

const formModel = ref({
  transactionDate: new Date().toISOString().slice(0, 10),
  payreceiveflag: 1,
  voucherParticularID: null,
  accountID: null,
  centerID: null,
  narration: '',
  amount: 0,
  status: 1,
})

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (recordBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (recordBeingEdited.value ? `/cash-in-hand/${recordBeingEdited.value.transactionID}` : '/cash-in-hand')),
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
    transactionDate: new Date().toISOString().slice(0, 10),
    payreceiveflag: 1,
    voucherParticularID: null,
    accountID: null,
    centerID: null,
    narration: '',
    amount: 0,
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
    const { transaction } = await $api(`/cash-in-hand/${row.transactionID}`)

    recordBeingEdited.value = transaction
    formModel.value = {
      transactionDate: transaction.transactionDate?.slice?.(0, 10) ?? transaction.transactionDate,
      payreceiveflag: transaction.payreceiveflag,
      voucherParticularID: transaction.voucherParticularID,
      accountID: transaction.accountID,
      centerID: transaction.centerID,
      narration: transaction.narration,
      amount: transaction.amount,
      status: transaction.status,
    }
    original.value = JSON.parse(JSON.stringify(formModel.value))
    version.value = transaction.version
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
      await $api(`/cash-in-hand/${recordBeingEdited.value.transactionID}`, { method: 'PUT', body })
      fireSuccessAlert('Cash in hand updated successfully.')
    } else {
      await $api('/cash-in-hand', { method: 'POST', body })
      fireSuccessAlert('Cash in hand saved successfully.')
    }
    closeForm()
    await refresh()
  } catch (err) {
    setPrecogErrors(err?.response?._data?.errors || {})
    fireErrorAlert(err?.response?._data?.message || 'Unable to save cash in hand.')
  } finally {
    isSaving.value = false
  }
}

const deleteEntry = async row => {
  const { isConfirmed } = await Swal.fire({
    title: 'Are you sure?',
    text: `Delete entry #${row.transactionID}?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed) return
  try {
    await $api(`/cash-in-hand/${row.transactionID}`, { method: 'DELETE' })
    fireSuccessAlert('Entry deleted.')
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
      :title="recordBeingEdited ? 'Edit Cash In Hand' : 'Add Cash In Hand'"
    />

    <VRow v-if="viewMode === 'list'">
      <VCol cols="12">
        <CimhDataTable
          :table="table"
          title="Cash In Hand"
          subject="cash-in-hand"
          search-placeholder="Search Cash In Hand"
        >
          <template #toolbar-actions>
            <VBtn
              v-if="$can('create', 'cash-in-hand')"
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
                v-if="$can('update', 'cash-in-hand')"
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
                v-if="$can('delete', 'cash-in-hand')"
                title="Delete"
                color="#FF4C51"
                @click="deleteEntry(row)"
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
              {{ recordBeingEdited ? 'Edit Cash In Hand' : 'Add Cash In Hand' }}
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
              <AppTextField
                v-model="formModel.transactionDate"
                :error-messages="precogErrors.transactionDate"
                label="Transaction Date"
                type="date"
                density="comfortable"
                :rules="[requiredValidator]"
                @update:model-value="validatePrecog('transactionDate')"
                @blur="validatePrecog('transactionDate', { immediate: true })"
              />
              <AppSelect
                v-model="formModel.payreceiveflag"
                :error-messages="precogErrors.payreceiveflag"
                label="Pay/Receive"
                :items="[{title:'Pay',value:1},{title:'Receive',value:2}]"
                density="comfortable"
                class="mt-4"
                @update:model-value="validatePrecog('payreceiveflag')"
                @blur="validatePrecog('payreceiveflag', { immediate: true })"
              />
              <AppSelect
                v-model="formModel.voucherParticularID"
                :error-messages="precogErrors.voucherParticularID"
                label="Particular"
                :items="particularOptions"
                density="comfortable"
                :rules="[requiredValidator]"
                class="mt-4"
                @update:model-value="validatePrecog('voucherParticularID')"
                @blur="validatePrecog('voucherParticularID', { immediate: true })"
              />
              <AppSelect
                v-model="formModel.centerID"
                :error-messages="precogErrors.centerID"
                label="Center"
                :items="centerOptions"
                density="comfortable"
                class="mt-4"
                @update:model-value="validatePrecog('centerID')"
                @blur="validatePrecog('centerID', { immediate: true })"
              />
              <AppTextField
                v-model="formModel.narration"
                :error-messages="precogErrors.narration"
                label="Narration"
                density="comfortable"
                class="mt-4"
                @update:model-value="validatePrecog('narration')"
                @blur="validatePrecog('narration', { immediate: true })"
              />
              <AppTextField
                v-model="formModel.amount"
                :error-messages="precogErrors.amount"
                label="Amount"
                type="number"
                density="comfortable"
                :rules="[requiredValidator]"
                class="mt-4"
                @update:model-value="validatePrecog('amount')"
                @blur="validatePrecog('amount', { immediate: true })"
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
