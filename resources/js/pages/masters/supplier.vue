<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useToast } from '@/composables/useToast'
import { useUserFilterOptions } from '@/composables/useUserFilterOptions'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-supplier',
  },
})

const usersList = useUserFilterOptions()

const columns = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'SupplierID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Supplier Name', key: 'SupplierName' },
  { title: 'City', key: 'City', width: 130 },
  { title: 'Phone 1', key: 'ContactPersonPhone1', width: 140 },
  { title: 'Email', key: 'ContactPersonEmail', width: 200 },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110, class: 'cimh-table__user-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell', minWidth: '100px', maxWidth: '130px' },
]

const table = useDataTable({
  tableId: 'masters-supplier',
  endpoint: '/suppliers',
  primaryKey: 'SupplierID',
  defaultSort: { key: 'SupplierName', order: 'asc' },
  sortColumns: {
    SupplierID: 'SupplierID',
    SupplierName: 'SupplierName',
    City: 'City',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  columns,
  filters: [
    { key: 'SupplierID', label: 'ID', type: 'text', opParam: 'SupplierIDOp' },
    { key: 'SupplierName', label: 'Supplier Name', type: 'text', opParam: 'SupplierNameOp' },
    { key: 'City', label: 'City', type: 'text', opParam: 'CityOp' },
    { key: 'ContactPersonPhone1', label: 'Phone', type: 'text', opParam: 'ContactPersonPhone1Op' },
    { key: 'ContactPersonEmail', label: 'Email', type: 'text', opParam: 'ContactPersonEmailOp' },
    { key: 'modifiedBy', label: 'User', type: 'multiSelect', param: 'modifiedUser', options: () => usersList.value, accessor: row => row.modifiedUser },
  ],
  searchPlaceholder: 'Search Supplier',
  reportTitle: 'Supplier Master Report',
  selectedReportTitle: 'Supplier Master - Selected Records Report',
  bulkDeleteNoun: 'supplier',
})

const { refresh } = table

// 👉 Add / Edit form view
const showSupplierListView = ref(true)
const showSupplierFormView = ref(false)
const isSavingSupplier = ref(false)
const supplierBeingEdited = ref(null)
const phoneRule = value => regexValidator(value, /^[0-9+\-() ]+$/) || 'Only numbers, spaces and + - ( ) are allowed'

// When bank name is entered the branch, IFSC and account number become mandatory
const bankDetailsRequired = computed(() => String(supplierFormModel.value.bankName ?? '').trim() !== '')

const bankRequiredRule = value => {
  if (!bankDetailsRequired.value)
    return true

  if (String(value ?? '').trim() === '')
    return 'Required when bank name is provided'

  return true
}

const supplierFormModel = ref({
  SupplierName: '',
  SupplierAddress: '',
  City: '',
  Pincode: '',
  ContactPersonName: '',
  ContactPersonDesignation: '',
  ContactPersonPhone1: '',
  ContactPersonPhone2: '',
  ContactPersonEmail: '',
  bankName: '',
  branchname: '',
  accno: '',
  ifsccode: '',
  panno: '',
  adharno: '',
  status: 1,
})

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (supplierBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (supplierBeingEdited.value ? `/suppliers/${supplierBeingEdited.value.SupplierID}` : '/suppliers')),
  data: supplierFormModel,
  payload: () => (supplierBeingEdited.value ? { ...supplierFormModel.value, version: supplierVersion.value } : supplierFormModel.value),
  validationTimeout: 500,
})

const supplierFormRef = ref(null)

const supplierSubmitKey = ref('')

const supplierOriginal = ref(null)
const supplierVersion = ref(null)

const supplierChangedFields = computed(() => {
  if (!supplierOriginal.value)
    return []

  return Object.keys(supplierOriginal.value).filter(key =>
    normalizeForCompare(supplierFormModel.value[key]) !== normalizeForCompare(supplierOriginal.value[key]),
  )
})

const isSupplierDirty = computed(() => supplierChangedFields.value.length > 0)

const normalizeForCompare = value => (value === null || value === '' ? null : value)

const editableSupplierFields = [
  'SupplierName',
  'SupplierAddress',
  'City',
  'Pincode',
  'ContactPersonName',
  'ContactPersonDesignation',
  'ContactPersonPhone1',
  'ContactPersonPhone2',
  'ContactPersonEmail',
  'bankName',
  'branchname',
  'accno',
  'ifsccode',
  'panno',
  'adharno',
  'status',
]

const supplierSnapshotOf = record => {
  const snapshot = {}

  editableSupplierFields.forEach(field => { snapshot[field] = record[field] })

  return snapshot
}

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()

const fireSuccessAlert = text => toastSuccess(text)

const fireErrorAlert = text => toastError(text)

const resetSupplierForm = () => {
  supplierFormModel.value = {
    SupplierName: '',
    SupplierAddress: '',
    City: '',
    Pincode: '',
    ContactPersonName: '',
    ContactPersonDesignation: '',
    ContactPersonPhone1: '',
    ContactPersonPhone2: '',
    ContactPersonEmail: '',
    bankName: '',
    branchname: '',
    accno: '',
    ifsccode: '',
    panno: '',
    adharno: '',
    status: 1,
  }
}

const openAddSupplierForm = () => {
  supplierBeingEdited.value = null
  resetSupplierForm()
  supplierOriginal.value = null
  supplierVersion.value = null
  supplierSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  showSupplierListView.value = false
  showSupplierFormView.value = true
}

const openEditSupplierForm = async supplier => {
  try {
    const { supplier: fresh } = await $api(`/suppliers/${supplier.SupplierID}`)

    supplierBeingEdited.value = fresh
    supplierFormModel.value = supplierSnapshotOf(fresh)
    supplierOriginal.value = supplierSnapshotOf(fresh)
    supplierVersion.value = fresh.version
  }
  catch {
    fireErrorAlert('Unable to load the record. Please try again.')

    return
  }

  supplierSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  showSupplierListView.value = false
  showSupplierFormView.value = true
}

const closeSupplierForm = async () => {
  if (isSupplierDirty.value) {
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

  showSupplierFormView.value = false
  showSupplierListView.value = true
  supplierSubmitKey.value = ''
}

watch(showSupplierFormView, visible => {
  if (!visible)
    supplierSubmitKey.value = ''
})

const handleSupplierConflict = async latest => {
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
    supplierBeingEdited.value = latest
    supplierFormModel.value = supplierSnapshotOf(latest)
    supplierOriginal.value = supplierSnapshotOf(latest)
    supplierVersion.value = latest.version
    supplierSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
    fireSuccessAlert('Loaded the latest version of the record.')
  }
}

const saveSupplier = async () => {
  if (isSavingSupplier.value)
    return

  if (supplierBeingEdited.value && !isSupplierDirty.value) {
    toastInfo('No changes to save.')

    return
  }

  const { valid } = await supplierFormRef.value?.validate()

  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSavingSupplier.value = true
  try {
    const headers = { 'Idempotency-Key': supplierSubmitKey.value }

    if (supplierBeingEdited.value) {
      const { supplier: saved } = await $api(`/suppliers/${supplierBeingEdited.value.SupplierID}`, {
        method: 'PUT',
        body: { ...supplierFormModel.value, version: supplierVersion.value },
        headers,
      })

      supplierFormModel.value = supplierSnapshotOf(saved)
      supplierOriginal.value = supplierSnapshotOf(saved)
      supplierVersion.value = saved.version
      fireSuccessAlert('Supplier updated successfully.')
    }
    else {
      await $api('/suppliers', { method: 'POST', body: supplierFormModel.value, headers })
      fireSuccessAlert('New supplier added successfully.')
    }

    closeSupplierForm()
    await refresh()
  }
  catch (err) {
    setPrecogErrors(err?.response?._data?.errors || {})

    const responseData = err?.response?._data

    if (err?.response?.status === 409) {
      await handleSupplierConflict(responseData?.supplier)

      return
    }

    fireErrorAlert(responseData?.errors?.SupplierName?.[0] || responseData?.message || 'Unable to save supplier.')
  }
  finally {
    isSavingSupplier.value = false
  }
}

const deleteSupplier = async supplier => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete supplier "${supplier.SupplierName}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/suppliers/${supplier.SupplierID}`, { method: 'DELETE' })
    fireSuccessAlert('Record deleted successfully.')
    await refresh()
  }
  catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete supplier.')
  }
}
</script>

<template>
  <VRow>
    <VCol cols="12">
      <CimhDataTable
        v-if="showSupplierListView"
        key="supplier-list"
        :table="table"
        title="Supplier Master"
        subject="masters-supplier"
        search-placeholder="Search Supplier"
      >
        <template #toolbar-actions>
          <VTooltip
            v-if="$can('create', 'masters-supplier')"
            location="top"
            open-delay="0"
          >
            <template #activator="{ props: tooltipProps }">
              <VBtn
                v-bind="tooltipProps"
                prepend-icon="tabler-plus"
                color="primary"
                @click="openAddSupplierForm"
              >
                Add Supplier
              </VBtn>
            </template>
            <span>Add Supplier</span>
          </VTooltip>
        </template>

        <template #cell-actions="{ row }">
          <div class="d-flex align-center gap-x-1">
            <IconBtn
              v-if="$can('update', 'masters-supplier')"
              title="Edit Row"
              color="#00BAD1"
              @click="openEditSupplierForm(row)"
            >
              <VIcon
                size="22"
                icon="tabler-pencil"
              />
            </IconBtn>
            <IconBtn
              v-if="$can('delete', 'masters-supplier')"
              title="Delete Row"
              color="#FF4C51"
              @click="deleteSupplier(row)"
            >
              <VIcon
                size="22"
                icon="tabler-trash"
              />
            </IconBtn>
          </div>
        </template>
      </CimhDataTable>

      <!-- Add / Edit Supplier -->
      <VCard
        v-else-if="showSupplierFormView"
        key="supplier-form"
        class="supplier-form-card"
      >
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
            {{ supplierBeingEdited ? 'Edit Supplier' : 'Add Supplier' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ supplierBeingEdited ? 'Update the details of this supplier.' : 'Fill in the details to add a new supplier.' }}
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="closeSupplierForm">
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
            ref="supplierFormRef"
            @submit.prevent="saveSupplier"
          >
            <div class="text-sm font-weight-semibold text-primary">
              Supplier Details
            </div>

            <VRow class="mt-1">
              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="supplierFormModel.SupplierName"
                  :error-messages="precogErrors.SupplierName"
                  label="Supplier Name"
                  placeholder="e.g. Sunrise Distributors"
                  autocomplete="off"
                  density="comfortable"
                  :rules="[requiredValidator, alphaNumericSpaceValidator]"
                  @update:model-value="validatePrecog('SupplierName')"
                  @blur="validatePrecog('SupplierName', { immediate: true })"
                />
              </VCol>

              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="supplierFormModel.City"
                  :error-messages="precogErrors.City"
                  label="City"
                  placeholder="e.g. Port Blair"
                  autocomplete="off"
                  density="comfortable"
                  :rules="[requiredValidator, alphaSpaceValidator]"
                  @update:model-value="validatePrecog('City')"
                  @blur="validatePrecog('City', { immediate: true })"
                />
              </VCol>

              <VCol cols="12">
                <VTextField
                  v-model="supplierFormModel.SupplierAddress"
                  :error-messages="precogErrors.SupplierAddress"
                  label="Supplier Address"
                  placeholder="Full address"
                  autocomplete="off"
                  density="comfortable"
                  :rules="[requiredValidator]"
                  @update:model-value="validatePrecog('SupplierAddress')"
                  @blur="validatePrecog('SupplierAddress', { immediate: true })"
                />
              </VCol>

              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model.number="supplierFormModel.Pincode"
                  :error-messages="precogErrors.Pincode"
                  label="Pincode"
                  type="number"
                  min="100000"
                  max="999999"
                  placeholder="e.g. 744101"
                  density="comfortable"
                  @update:model-value="validatePrecog('Pincode')"
                  @blur="validatePrecog('Pincode', { immediate: true })"
                />
              </VCol>
            </VRow>

            <VDivider class="my-5" />

            <div class="text-sm font-weight-semibold text-primary">
              Contact Person
            </div>

            <VRow class="mt-1">
              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="supplierFormModel.ContactPersonName"
                  :error-messages="precogErrors.ContactPersonName"
                  label="Contact Person Name"
                  placeholder="e.g. Ramesh Kumar"
                  autocomplete="off"
                  density="comfortable"
                  :rules="[alphaNumericSpaceValidator]"
                  @update:model-value="validatePrecog('ContactPersonName')"
                  @blur="validatePrecog('ContactPersonName', { immediate: true })"
                />
              </VCol>

              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="supplierFormModel.ContactPersonDesignation"
                  :error-messages="precogErrors.ContactPersonDesignation"
                  label="Contact Person Designation"
                  placeholder="e.g. Sales Manager"
                  autocomplete="off"
                  density="comfortable"
                  :rules="[alphaNumericSpaceValidator]"
                  @update:model-value="validatePrecog('ContactPersonDesignation')"
                  @blur="validatePrecog('ContactPersonDesignation', { immediate: true })"
                />
              </VCol>

              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="supplierFormModel.ContactPersonPhone1"
                  :error-messages="precogErrors.ContactPersonPhone1"
                  label="Contact Person Phone 1"
                  placeholder="e.g. 94342009301"
                  autocomplete="off"
                  density="comfortable"
                  :rules="[phoneRule]"
                  @update:model-value="validatePrecog('ContactPersonPhone1')"
                  @blur="validatePrecog('ContactPersonPhone1', { immediate: true })"
                />
              </VCol>

              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="supplierFormModel.ContactPersonPhone2"
                  :error-messages="precogErrors.ContactPersonPhone2"
                  label="Contact Person Phone 2"
                  placeholder="e.g. 03192-233449"
                  autocomplete="off"
                  density="comfortable"
                  :rules="[phoneRule]"
                  @update:model-value="validatePrecog('ContactPersonPhone2')"
                  @blur="validatePrecog('ContactPersonPhone2', { immediate: true })"
                />
              </VCol>

              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="supplierFormModel.ContactPersonEmail"
                  :error-messages="precogErrors.ContactPersonEmail"
                  label="Contact Person Email"
                  placeholder="e.g. ramesh@sunrise.com"
                  autocomplete="off"
                  density="comfortable"
                  :rules="[emailValidator]"
                  @update:model-value="validatePrecog('ContactPersonEmail')"
                  @blur="validatePrecog('ContactPersonEmail', { immediate: true })"
                />
              </VCol>
            </VRow>

            <VDivider class="my-5" />

            <div class="text-sm font-weight-semibold text-primary">
              Bank &amp; KYC Details
            </div>

            <VRow class="mt-1">
              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="supplierFormModel.bankName"
                  :error-messages="precogErrors.bankName"
                  label="Bank Name"
                  placeholder="e.g. State Bank of India"
                  autocomplete="off"
                  density="comfortable"
                  @update:model-value="validatePrecog('bankName')"
                  @blur="validatePrecog('bankName', { immediate: true })"
                />
              </VCol>

              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="supplierFormModel.branchname"
                  :error-messages="precogErrors.branchname"
                  label="Branch Name"
                  placeholder="e.g. Andheri West"
                  autocomplete="off"
                  density="comfortable"
                  :rules="[bankRequiredRule]"
                  @update:model-value="validatePrecog('branchname')"
                  @blur="validatePrecog('branchname', { immediate: true })"
                />
              </VCol>

              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="supplierFormModel.accno"
                  :error-messages="precogErrors.accno"
                  label="Account Number"
                  placeholder="Bank account number"
                  autocomplete="off"
                  density="comfortable"
                  :rules="[bankRequiredRule, value => regexValidator(value, /^[A-Za-z0-9]*$/)]"
                  @update:model-value="validatePrecog('accno')"
                  @blur="validatePrecog('accno', { immediate: true })"
                />
              </VCol>

              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="supplierFormModel.ifsccode"
                  :error-messages="precogErrors.ifsccode"
                  label="IFSC Code"
                  placeholder="e.g. SBIN0001234"
                  autocomplete="off"
                  density="comfortable"
                  :rules="[bankRequiredRule, value => regexValidator(value, /^[A-Za-z0-9]*$/)]"
                  @update:model-value="validatePrecog('ifsccode')"
                  @blur="validatePrecog('ifsccode', { immediate: true })"
                />
              </VCol>

              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="supplierFormModel.panno"
                  :error-messages="precogErrors.panno"
                  label="PAN Number"
                  placeholder="e.g. ABCDE1234F"
                  autocomplete="off"
                  density="comfortable"
                  :rules="[value => regexValidator(value, /^[A-Za-z0-9]*$/)]"
                  @update:model-value="validatePrecog('panno')"
                  @blur="validatePrecog('panno', { immediate: true })"
                />
              </VCol>

              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="supplierFormModel.adharno"
                  :error-messages="precogErrors.adharno"
                  label="Aadhaar Number"
                  placeholder="e.g. 123456789012"
                  autocomplete="off"
                  density="comfortable"
                  :rules="[value => regexValidator(value, /^[A-Za-z0-9]*$/)]"
                  @update:model-value="validatePrecog('adharno')"
                  @blur="validatePrecog('adharno', { immediate: true })"
                />
              </VCol>
            </VRow>

            <div class="d-flex align-center gap-2 mt-6">
              <div class="text-sm font-weight-medium">
                Status : {{ supplierFormModel.status === 1 ? 'Active' : 'Inactive' }}
              </div>
              <VSwitch
                v-model="supplierFormModel.status"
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
                @click="closeSupplierForm"
              >
                Cancel
              </VBtn>
              <VBtn
                type="submit"
                :loading="isSavingSupplier"
              >
                {{ supplierBeingEdited ? 'Update' : 'Save' }}
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VCol>
  </VRow>
</template>

<style scoped>
.supplier-form-card :deep(.v-card-text) {
  padding: 24px !important;
}

/* Reserve the hint line so showing it on focus never shifts the toolbar;
   the note text is only revealed while the search box is focused. */
.search-field :deep(.v-input__details) {
  min-height: 18px;
  padding-top: 0;
}
</style>
