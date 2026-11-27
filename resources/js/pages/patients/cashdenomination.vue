<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useToast } from '@/composables/useToast'
import { useUnsavedChangesGuard } from '@/composables/useUnsavedChangesGuard'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'cash-denomination',
  },
})

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()
const fireSuccessAlert = text => toastSuccess(text)
const fireErrorAlert = text => toastError(text)

const { confirmLeave } = useUnsavedChangesGuard()

const columns = [
  { title: 'ID', key: 'cashDenominationID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Date', key: 'denominationDate', width: 120 },
  { title: 'Type', key: 'denominationType', width: 80 },
  { title: 'Total Amount', key: 'totalAmount', align: 'end', width: 120 },
  { title: 'Cash In Hand', key: 'cashInHand', align: 'end', width: 120 },
  { title: 'Status', key: 'status', align: 'center', width: 90, class: 'cimh-table__status-cell' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 110, class: 'cimh-table__actions-cell' },
]

const table = useDataTable({
  tableId: 'cash-denomination',
  endpoint: '/cash-denominations',
  primaryKey: 'cashDenominationID',
  defaultSort: { key: 'cashDenominationID', order: 'desc' },
  sortColumns: {
    cashDenominationID: 'cashDenominationID',
    denominationDate: 'denominationDate',
    totalAmount: 'totalAmount',
    status: 'status',
  },
  columns,
  searchPlaceholder: 'Search Cash Denomination',
  reportTitle: 'Cash Denomination Report',
  bulkDeleteNoun: 'cash denomination',
})

const { refresh } = table

const viewMode = ref('list')
const isSaving = ref(false)
const recordBeingEdited = ref(null)

const formModel = ref({
  denominationType: 1,
  denominationDate: new Date().toISOString().slice(0, 10),
  openingBal: 0,
  closingBal: 0,
  qty2000: 0, qty1000: 0, qty500: 0, qty200: 0, qty100: 0, qty50: 0, qty20: 0, qty10: 0, qty5: 0,
  amt2000: 0, amt1000: 0, amt500: 0, amt200: 0, amt100: 0, amt50: 0, amt20: 0, amt10: 0, amt5: 0, amtCoins: 0,
  totalAmount: 0,
  cashInHand: 0,
  amountReceived: 0,
  accountCenterID: 1,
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
  url: computed(() => (recordBeingEdited.value ? `/cash-denominations/${recordBeingEdited.value.cashDenominationID}` : '/cash-denominations')),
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
    denominationType: 1,
    denominationDate: new Date().toISOString().slice(0, 10),
    openingBal: 0,
    closingBal: 0,
    qty2000: 0, qty1000: 0, qty500: 0, qty200: 0, qty100: 0, qty50: 0, qty20: 0, qty10: 0, qty5: 0,
    amt2000: 0, amt1000: 0, amt500: 0, amt200: 0, amt100: 0, amt50: 0, amt20: 0, amt10: 0, amt5: 0, amtCoins: 0,
    totalAmount: 0,
    cashInHand: 0,
    amountReceived: 0,
    accountCenterID: 1,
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
    const { denomination } = await $api(`/cash-denominations/${row.cashDenominationID}`)

    recordBeingEdited.value = denomination
    formModel.value = { ...denomination }
    original.value = JSON.parse(JSON.stringify(formModel.value))
    version.value = denomination.version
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
      await $api(`/cash-denominations/${recordBeingEdited.value.cashDenominationID}`, { method: 'PUT', body })
      fireSuccessAlert('Cash denomination updated successfully.')
    } else {
      await $api('/cash-denominations', { method: 'POST', body })
      fireSuccessAlert('Cash denomination saved successfully.')
    }
    closeForm()
    await refresh()
  } catch (err) {
    setPrecogErrors(err?.response?._data?.errors || {})
    fireErrorAlert(err?.response?._data?.message || 'Unable to save cash denomination.')
  } finally {
    isSaving.value = false
  }
}

const deleteDenom = async row => {
  const { isConfirmed } = await Swal.fire({
    title: 'Are you sure?',
    text: `Delete cash denomination #${row.cashDenominationID}?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed) return
  try {
    await $api(`/cash-denominations/${row.cashDenominationID}`, { method: 'DELETE' })
    fireSuccessAlert('Cash denomination deleted.')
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
      :title="recordBeingEdited ? 'Edit Cash Denomination' : 'Add Cash Denomination'"
    />

    <VRow v-if="viewMode === 'list'">
      <VCol cols="12">
        <CimhDataTable
          :table="table"
          title="Cash Denomination"
          subject="cash-denomination"
          search-placeholder="Search Cash Denomination"
        >
          <template #toolbar-actions>
            <VBtn
              v-if="$can('create', 'cash-denomination')"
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
                v-if="$can('update', 'cash-denomination')"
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
                v-if="$can('delete', 'cash-denomination')"
                title="Delete"
                color="#FF4C51"
                @click="deleteDenom(row)"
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
                  icon="tabler-cash"
                  size="24"
                />
              </VAvatar>
            </template>
            <VCardTitle class="ps-3">
              {{ recordBeingEdited ? 'Edit Cash Denomination' : 'Add Cash Denomination' }}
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
              <VRow>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppSelect
                    v-model="formModel.denominationType"
                    :error-messages="precogErrors.denominationType"
                    label="Type"
                    :items="[{title:'Patient',value:1},{title:'Office',value:2}]"
                    density="comfortable"
                    @update:model-value="validatePrecog('denominationType')"
                    @blur="validatePrecog('denominationType', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.denominationDate"
                    :error-messages="precogErrors.denominationDate"
                    label="Date"
                    type="date"
                    density="comfortable"
                    :rules="[requiredValidator]"
                    @update:model-value="validatePrecog('denominationDate')"
                    @blur="validatePrecog('denominationDate', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.openingBal"
                    :error-messages="precogErrors.openingBal"
                    label="Opening Balance"
                    type="number"
                    density="comfortable"
                    @update:model-value="validatePrecog('openingBal')"
                    @blur="validatePrecog('openingBal', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.cashInHand"
                    :error-messages="precogErrors.cashInHand"
                    label="Cash In Hand"
                    type="number"
                    density="comfortable"
                    @update:model-value="validatePrecog('cashInHand')"
                    @blur="validatePrecog('cashInHand', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.amountReceived"
                    :error-messages="precogErrors.amountReceived"
                    label="Amount Received"
                    type="number"
                    density="comfortable"
                    @update:model-value="validatePrecog('amountReceived')"
                    @blur="validatePrecog('amountReceived', { immediate: true })"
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
                  <AppTextField
                    v-model="formModel.closingBal"
                    :error-messages="precogErrors.closingBal"
                    label="Closing Balance"
                    type="number"
                    density="comfortable"
                    @update:model-value="validatePrecog('closingBal')"
                    @blur="validatePrecog('closingBal', { immediate: true })"
                  />
                </VCol>
              </VRow>

              <VDivider class="mt-6 mb-4" />
              <div class="text-subtitle-1 font-weight-medium mb-2">
                Denomination Counts
              </div>
              <VRow>
                <VCol
                  v-for="d in [{k:'qty2000',l:'2000'},{k:'qty1000',l:'1000'},{k:'qty500',l:'500'},{k:'qty200',l:'200'},{k:'qty100',l:'100'},{k:'qty50',l:'50'},{k:'qty20',l:'20'},{k:'qty10',l:'10'},{k:'qty5',l:'5'}]"
                  :key="d.k"
                  cols="6"
                  md="2"
                >
                  <AppTextField
                    v-model="formModel[d.k]"
                    :label="d.l"
                    type="number"
                    density="compact"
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
