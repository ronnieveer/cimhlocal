<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import Swal from 'sweetalert2'
import { useToast } from '@/composables/useToast'
import { useUnsavedChangesGuard } from '@/composables/useUnsavedChangesGuard'

definePage({
  meta: {
    action: 'read',
    subject: 'inventory-purchase',
  },
})

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()
const fireSuccessAlert = text => toastSuccess(text)
const fireErrorAlert = text => toastError(text)

const { confirmLeave } = useUnsavedChangesGuard()

const columns = [
  { title: 'ID', key: 'invPurchaseID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Purchase Date', key: 'purchaseDate', width: 120 },
  { title: 'Supplier', key: 'supplierName', width: 160 },
  { title: 'Bill No', key: 'supplierBillNo', width: 120 },
  { title: 'Bill Date', key: 'supplierBillDate', width: 120 },
  { title: 'Items', key: 'noOfItems', align: 'center', width: 70 },
  { title: 'Qty', key: 'details_sum_quantity', align: 'center', width: 70 },
  { title: 'Amount', key: 'details_sum_amount', align: 'end', width: 110 },
  { title: 'Status', key: 'status', align: 'center', width: 100, class: 'cimh-table__status-cell' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 110, class: 'cimh-table__actions-cell' },
]

const table = useDataTable({
  tableId: 'inventory-purchase',
  endpoint: '/inventory-purchases',
  primaryKey: 'invPurchaseID',
  defaultSort: { key: 'invPurchaseID', order: 'desc' },
  sortColumns: {
    invPurchaseID: 'invPurchaseID',
    purchaseDate: 'purchaseDate',
    supplierBillNo: 'supplierBillNo',
    supplierBillDate: 'supplierBillDate',
    status: 'status',
  },
  columns,
  searchPlaceholder: 'Search Purchase',
  reportTitle: 'Inventory Purchase Report',
  bulkDeleteNoun: 'purchase',
})

const { refresh } = table

const viewMode = ref('list')
const isSaving = ref(false)
const recordBeingEdited = ref(null)

const supplierOptions = ref([])
const centerOptions = ref([])
const departmentOptions = ref([])
const medicineOptions = ref([])

const loadOptions = async () => {
  try {
    const [sup, ctr, dep, med] = await Promise.all([
      $api('/suppliers'),
      $api('/centers'),
      $api('/departments'),
      $api('/medicines'),
    ])

    supplierOptions.value = (sup?.suppliers || sup?.data || []).map(s => ({ title: s.SupplierName || s.supplierName, value: s.SupplierID || s.supplierID || s.id }))
    centerOptions.value = (ctr?.centers || ctr?.data || []).map(c => ({ title: c.CenterName || c.centerName, value: c.CenterID || c.centerID || c.id }))
    departmentOptions.value = (dep?.departments || dep?.data || []).map(d => ({ title: d.departmentName || d.DepartmentName, value: d.departmentID || d.DepartmentID || d.id }))
    medicineOptions.value = (med?.medicines || med?.data || []).map(m => ({ title: m.medicineName || m.MedicineName, value: m.medicineMasterID || m.MedicineMasterID || m.id }))
  } catch (e) {
    fireErrorAlert('Unable to load lookup options.')
  }
}

onMounted(loadOptions)

const emptyDetail = () => ({
  medicineID: null,
  pack: '',
  quantity: 1,
  batchNo: '',
  expiryDate: '',
  mrp: 0,
  rate: 0,
  amount: 0,
  taxPercent: 0,
})

const formModel = ref({
  purchaseDate: new Date().toISOString().slice(0, 10),
  supplierID: null,
  supplierBillNo: '',
  supplierBillDate: new Date().toISOString().slice(0, 10),
  centerID: null,
  departmentID: null,
  supplierGrossAmount: 0,
  supplierLessAmount: 0,
  supplierAddAmount: 0,
  supplierNetAmount: 0,
  noOfItems: 0,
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
  url: computed(() => (recordBeingEdited.value ? `/inventory-purchases/${recordBeingEdited.value.invPurchaseID}` : '/inventory-purchases')),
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
    purchaseDate: new Date().toISOString().slice(0, 10),
    supplierID: null,
    supplierBillNo: '',
    supplierBillDate: new Date().toISOString().slice(0, 10),
    centerID: null,
    departmentID: null,
    supplierGrossAmount: 0,
    supplierLessAmount: 0,
    supplierAddAmount: 0,
    supplierNetAmount: 0,
    noOfItems: 0,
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
    const { purchase } = await $api(`/inventory-purchases/${row.invPurchaseID}`)

    recordBeingEdited.value = purchase
    formModel.value = {
      purchaseDate: purchase.purchaseDate?.slice?.(0, 10) ?? purchase.purchaseDate,
      supplierID: purchase.supplierID,
      supplierBillNo: purchase.supplierBillNo,
      supplierBillDate: purchase.supplierBillDate?.slice?.(0, 10) ?? purchase.supplierBillDate,
      centerID: purchase.centerID,
      departmentID: purchase.departmentID,
      supplierGrossAmount: purchase.supplierGrossAmount,
      supplierLessAmount: purchase.supplierLessAmount,
      supplierAddAmount: purchase.supplierAddAmount,
      supplierNetAmount: purchase.supplierNetAmount,
      noOfItems: purchase.noOfItems,
      status: purchase.status,
      details: (purchase.details || []).map(d => ({
        invPurchaseDetailID: d.invPurchaseDetailID,
        medicineID: d.medicineID,
        pack: d.pack,
        quantity: d.quantity,
        batchNo: d.batchNo,
        expiryDate: d.expiryDate?.slice?.(0, 10) ?? d.expiryDate,
        mrp: d.mrp,
        rate: d.rate,
        amount: d.amount,
        taxPercent: d.taxPercent,
      })),
    }
    if (!formModel.value.details.length) formModel.value.details = [emptyDetail()]
    original.value = JSON.parse(JSON.stringify(formModel.value))
    version.value = purchase.version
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

const calcRowAmount = row => {
  row.amount = (Number(row.quantity) || 0) * (Number(row.rate) || 0)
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
      await $api(`/inventory-purchases/${recordBeingEdited.value.invPurchaseID}`, { method: 'PUT', body })
      fireSuccessAlert('Purchase updated successfully.')
    } else {
      await $api('/inventory-purchases', { method: 'POST', body })
      fireSuccessAlert('Purchase saved successfully.')
    }
    closeForm()
    await refresh()
  } catch (err) {
    setPrecogErrors(err?.response?._data?.errors || {})
    fireErrorAlert(err?.response?._data?.message || 'Unable to save purchase.')
  } finally {
    isSaving.value = false
  }
}

const deletePurchase = async row => {
  const { isConfirmed } = await Swal.fire({
    title: 'Are you sure?',
    text: `Delete purchase #${row.invPurchaseID}?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed) return
  try {
    await $api(`/inventory-purchases/${row.invPurchaseID}`, { method: 'DELETE' })
    fireSuccessAlert('Purchase deleted.')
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
      :title="recordBeingEdited ? 'Edit Purchase' : 'Add Purchase'"
    />

    <!-- List view -->
    <VRow v-if="viewMode === 'list'">
      <VCol cols="12">
        <CimhDataTable
          :table="table"
          title="Inventory Purchase"
          subject="inventory-purchase"
          search-placeholder="Search Purchase"
        >
          <template #toolbar-actions>
            <VBtn
              v-if="$can('create', 'inventory-purchase')"
              prepend-icon="tabler-plus"
              color="primary"
              @click="openAdd"
            >
              Add Purchase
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
                v-if="$can('update', 'inventory-purchase')"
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
                v-if="$can('delete', 'inventory-purchase')"
                title="Delete"
                color="#FF4C51"
                @click="deletePurchase(row)"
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

    <!-- Form view -->
    <VRow v-else>
      <VCol cols="12">
        <VCard class="agency-form-card">
          <VCardItem class="pa-6 pb-3">
            <template #prepend>
              <VAvatar
                color="primary"
                variant="tonal"
                size="42"
                rounded
              >
                <VIcon
                  icon="tabler-shopping-cart"
                  size="24"
                />
              </VAvatar>
            </template>
            <VCardTitle class="ps-3">
              {{ recordBeingEdited ? 'Edit Purchase' : 'Add Purchase' }}
            </VCardTitle>
            <VCardSubtitle class="ps-3">
              Purchase header and medicine details.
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
                    v-model="formModel.purchaseDate"
                    :error-messages="precogErrors.purchaseDate"
                    label="Purchase Date"
                    type="date"
                    density="comfortable"
                    :rules="[requiredValidator]"
                    @update:model-value="validatePrecog('purchaseDate')"
                    @blur="validatePrecog('purchaseDate', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppSelect
                    v-model="formModel.supplierID"
                    :error-messages="precogErrors.supplierID"
                    label="Supplier"
                    :items="supplierOptions"
                    density="comfortable"
                    :rules="[requiredValidator]"
                    @update:model-value="validatePrecog('supplierID')"
                    @blur="validatePrecog('supplierID', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.supplierBillNo"
                    :error-messages="precogErrors.supplierBillNo"
                    label="Supplier Bill No"
                    density="comfortable"
                    :rules="[requiredValidator]"
                    @update:model-value="validatePrecog('supplierBillNo')"
                    @blur="validatePrecog('supplierBillNo', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.supplierBillDate"
                    :error-messages="precogErrors.supplierBillDate"
                    label="Supplier Bill Date"
                    type="date"
                    density="comfortable"
                    :rules="[requiredValidator]"
                    @update:model-value="validatePrecog('supplierBillDate')"
                    @blur="validatePrecog('supplierBillDate', { immediate: true })"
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
                    v-model="formModel.departmentID"
                    :error-messages="precogErrors.departmentID"
                    label="Department"
                    :items="departmentOptions"
                    density="comfortable"
                    :rules="[requiredValidator]"
                    @update:model-value="validatePrecog('departmentID')"
                    @blur="validatePrecog('departmentID', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="3"
                >
                  <AppTextField
                    v-model="formModel.supplierGrossAmount"
                    :error-messages="precogErrors.supplierGrossAmount"
                    label="Gross Amount"
                    type="number"
                    density="comfortable"
                    @update:model-value="validatePrecog('supplierGrossAmount')"
                    @blur="validatePrecog('supplierGrossAmount', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="3"
                >
                  <AppTextField
                    v-model="formModel.supplierLessAmount"
                    :error-messages="precogErrors.supplierLessAmount"
                    label="Less Amount"
                    type="number"
                    density="comfortable"
                    @update:model-value="validatePrecog('supplierLessAmount')"
                    @blur="validatePrecog('supplierLessAmount', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="3"
                >
                  <AppTextField
                    v-model="formModel.supplierAddAmount"
                    :error-messages="precogErrors.supplierAddAmount"
                    label="Add Amount"
                    type="number"
                    density="comfortable"
                    @update:model-value="validatePrecog('supplierAddAmount')"
                    @blur="validatePrecog('supplierAddAmount', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="3"
                >
                  <AppTextField
                    v-model="formModel.supplierNetAmount"
                    :error-messages="precogErrors.supplierNetAmount"
                    label="Net Amount"
                    type="number"
                    density="comfortable"
                    @update:model-value="validatePrecog('supplierNetAmount')"
                    @blur="validatePrecog('supplierNetAmount', { immediate: true })"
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
                    md="2"
                  >
                    <AppTextField
                      v-model="row.pack"
                      label="Pack"
                      density="compact"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="2"
                  >
                    <AppTextField
                      v-model="row.batchNo"
                      label="Batch"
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
                      label="Qty"
                      type="number"
                      density="compact"
                      @update:model-value="calcRowAmount(row)"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="2"
                  >
                    <AppTextField
                      v-model="row.mrp"
                      label="MRP"
                      type="number"
                      density="compact"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="2"
                  >
                    <AppTextField
                      v-model="row.rate"
                      label="Rate"
                      type="number"
                      density="compact"
                      @update:model-value="calcRowAmount(row)"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="2"
                  >
                    <AppTextField
                      v-model="row.amount"
                      label="Amount"
                      type="number"
                      density="compact"
                      readonly
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="2"
                  >
                    <AppTextField
                      v-model="row.taxPercent"
                      label="Tax %"
                      type="number"
                      density="compact"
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
