<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useToast } from '@/composables/useToast'
import { useUserFilterOptions } from '@/composables/useUserFilterOptions'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-company',
  },
})

const usersList = useUserFilterOptions()

const columns = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'companyID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Company Full Name', key: 'companyFullName', align: 'start' },
  { title: 'Short Name', key: 'companyShortName', width: 160 },
  { title: 'City', key: 'city', width: 150 },
  { title: 'Phone', key: 'companyPhone1', width: 180 },
  { title: 'Email', key: 'companyEmail1', width: 220 },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110, class: 'cimh-table__user-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell', minWidth: '100px', maxWidth: '130px' },
]

const table = useDataTable({
  tableId: 'masters-company',
  endpoint: '/companies',
  primaryKey: 'companyID',
  defaultSort: { key: 'companyFullName', order: 'asc' },
  sortColumns: {
    companyID: 'companyID',
    companyFullName: 'companyFullName',
    companyShortName: 'companyShortName',
    city: 'city',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  columns,
  filters: [
    { key: 'companyID', label: 'ID', type: 'text', opParam: 'companyIDOp' },
    { key: 'companyFullName', label: 'Company Full Name', type: 'text', opParam: 'companyFullNameOp' },
    { key: 'companyShortName', label: 'Short Name', type: 'text', opParam: 'companyShortNameOp' },
    { key: 'city', label: 'City', type: 'text', opParam: 'cityOp' },
    { key: 'companyPhone1', label: 'Phone', type: 'text', opParam: 'companyPhone1Op' },
    { key: 'companyEmail1', label: 'Email', type: 'text', opParam: 'companyEmail1Op' },
    { key: 'modifiedBy', label: 'User', type: 'multiSelect', param: 'modifiedUser', options: () => usersList.value, accessor: row => row.modifiedUser },
  ],
  searchPlaceholder: 'Search Company',
  reportTitle: 'Company Master Report',
  selectedReportTitle: 'Company Master - Selected Records Report',
  bulkDeleteNoun: 'company',
})

const { refresh } = table

// 👉 Add / Edit dialog
const showCompanyListView = ref(true)
const showCompanyFormView = ref(false)
const isSavingCompany = ref(false)
const companyBeingEdited = ref(null)

const emptyCompanyForm = () => ({
  companyFullName: '',
  companyShortName: '',
  companyAddress: '',
  city: '',
  companyPhone1: '',
  companyPhone2: '',
  companyEmail1: '',
  companyEmail2: '',
  comRegNo: '',
  coacname: '',
  coacno: '',
  cobank: '',
  cobranch: '',
  coifsc: '',
  codirector: '',
  codesig: '',
  note: '',
  image: '',
  qrbank: '',
  status: 1,
})

const companyFormModel = ref(emptyCompanyForm())

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (companyBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (companyBeingEdited.value ? `/companies/${companyBeingEdited.value.companyID}` : '/companies')),
  data: companyFormModel,
  payload: () => (companyBeingEdited.value ? { ...companyFormModel.value, version: companyVersion.value } : companyFormModel.value),
  validationTimeout: 500,
})

const companyFormRef = ref(null)

const companySubmitKey = ref('')

const companyOriginal = ref(null)
const companyVersion = ref(null)

const companyChangedFields = computed(() => {
  if (!companyOriginal.value)
    return []

  return Object.keys(companyOriginal.value).filter(key =>
    normalizeForCompare(companyFormModel.value[key]) !== normalizeForCompare(companyOriginal.value[key]),
  )
})

const isCompanyDirty = computed(() => companyChangedFields.value.length > 0)

const normalizeForCompare = value => (value === null || value === '' ? null : value)

const editableCompanyFields = [
  'companyFullName',
  'companyShortName',
  'companyAddress',
  'city',
  'companyPhone1',
  'companyPhone2',
  'companyEmail1',
  'companyEmail2',
  'comRegNo',
  'coacname',
  'coacno',
  'cobank',
  'cobranch',
  'coifsc',
  'codirector',
  'codesig',
  'note',
  'image',
  'qrbank',
  'status',
]

const companySnapshotOf = record => {
  const snapshot = {}

  editableCompanyFields.forEach(field => { snapshot[field] = record[field] ?? '' })

  return snapshot
}

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()

const fireSuccessAlert = text => toastSuccess(text)

const fireErrorAlert = text => toastError(text)

const openAddCompanyForm = () => {
  companyBeingEdited.value = null
  companyFormModel.value = emptyCompanyForm()
  companyOriginal.value = null
  companyVersion.value = null
  companySubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  showCompanyListView.value = false
  showCompanyFormView.value = true
}

const openEditCompanyForm = async company => {
  try {
    const { company: fresh } = await $api(`/companies/${company.companyID}`)

    companyBeingEdited.value = fresh
    companyFormModel.value = companySnapshotOf(fresh)
    companyOriginal.value = companySnapshotOf(fresh)
    companyVersion.value = fresh.version
  }
  catch {
    fireErrorAlert('Unable to load the record. Please try again.')

    return
  }

  companySubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  showCompanyListView.value = false
  showCompanyFormView.value = true
}

const closeCompanyForm = async () => {
  if (isCompanyDirty.value) {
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

  showCompanyFormView.value = false
  showCompanyListView.value = true
  companySubmitKey.value = ''
}

watch(showCompanyFormView, visible => {
  if (!visible)
    companySubmitKey.value = ''
})

const handleCompanyConflict = async latest => {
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
    companyBeingEdited.value = latest
    companyFormModel.value = companySnapshotOf(latest)
    companyOriginal.value = companySnapshotOf(latest)
    companyVersion.value = latest.version
    companySubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
    fireSuccessAlert('Loaded the latest version of the record.')
  }
}

const phoneRule = value => regexValidator(value, /^[0-9+\-() ]+$/) || 'Only numbers, spaces and + - ( ) are allowed'

const companyImageInput = ref(null)
const isUploadingCompanyImage = ref(false)

const onCompanyImageSelected = async event => {
  const file = event.target.files?.[0]

  event.target.value = ''

  if (!file)
    return

  const formData = new FormData()

  formData.append('image', file)

  isUploadingCompanyImage.value = true

  try {
    const { image } = await $api('/companies/image', { method: 'POST', body: formData })

    companyFormModel.value.image = image
    companySubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
    fireSuccessAlert('Image uploaded successfully.')
  }
  catch (err) {
    setPrecogErrors(err?.response?._data?.errors || {})
    fireErrorAlert(err?.response?._data?.message || 'Unable to upload the image.')
  }
  finally {
    isUploadingCompanyImage.value = false
  }
}

const saveCompany = async () => {
  if (isSavingCompany.value)
    return

  if (companyBeingEdited.value && !isCompanyDirty.value) {
    toastInfo('No changes to save.')

    return
  }

  const { valid } = await companyFormRef.value?.validate()

  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSavingCompany.value = true
  try {
    const headers = { 'Idempotency-Key': companySubmitKey.value }

    if (companyBeingEdited.value) {
      const { company: saved } = await $api(`/companies/${companyBeingEdited.value.companyID}`, {
        method: 'PUT',
        body: { ...companyFormModel.value, version: companyVersion.value },
        headers,
      })

      companyFormModel.value = companySnapshotOf(saved)
      companyOriginal.value = companySnapshotOf(saved)
      companyVersion.value = saved.version
      fireSuccessAlert('Company updated successfully.')
    }
    else {
      await $api('/companies', { method: 'POST', body: companyFormModel.value, headers })
      fireSuccessAlert('New company added successfully.')
    }

    closeCompanyForm()
    await refresh()
  }
  catch (err) {
    const responseData = err?.response?._data

    if (err?.response?.status === 409) {
      await handleCompanyConflict(responseData?.company)

      return
    }

    fireErrorAlert(responseData?.errors?.companyFullName?.[0] || responseData?.message || 'Unable to save company.')
  }
  finally {
    isSavingCompany.value = false
  }
}

const deleteCompany = async company => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete company "${company.companyFullName}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/companies/${company.companyID}`, { method: 'DELETE' })
    fireSuccessAlert('Record deleted successfully.')
    await refresh()
  }
  catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete company.')
  }
}
</script>

<template>
  <VRow>
    <VCol cols="12">
      <CimhDataTable
        v-if="showCompanyListView"
        key="company-list"
        :table="table"
        title="Company Master"
        subject="masters-company"
        search-placeholder="Search Company"
      >
        <template #toolbar-actions>
          <VTooltip
            v-if="$can('create', 'masters-company')"
            location="top"
            open-delay="0"
          >
            <template #activator="{ props: tooltipProps }">
              <VBtn
                v-bind="tooltipProps"
                prepend-icon="tabler-plus"
                color="primary"
                @click="openAddCompanyForm"
              >
                Add Company
              </VBtn>
            </template>
            <span>Add Company</span>
          </VTooltip>
        </template>

        <template #cell-actions="{ row }">
          <div class="d-flex align-center gap-x-1">
            <IconBtn
              v-if="$can('update', 'masters-company')"
              title="Edit Row"
              color="#00BAD1"
              @click="openEditCompanyForm(row)"
            >
              <VIcon
                size="22"
                icon="tabler-pencil"
              />
            </IconBtn>
            <IconBtn
              v-if="$can('delete', 'masters-company')"
              title="Delete Row"
              color="#FF4C51"
              @click="deleteCompany(row)"
            >
              <VIcon
                size="22"
                icon="tabler-trash"
              />
            </IconBtn>
          </div>
        </template>
      </CimhDataTable>

      <!-- Add / Edit Company -->
      <VCard
        v-else-if="showCompanyFormView"
        key="company-form"
        class="company-form-card"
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
                icon="tabler-building"
                size="24"
              />
            </VAvatar>
          </template>

          <VCardTitle class="ps-3">
            {{ companyBeingEdited ? 'Edit Company' : 'Add Company' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ companyBeingEdited ? 'Update the details of this company.' : 'Fill in the details to add a new company.' }}
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="closeCompanyForm">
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
            ref="companyFormRef"
            @submit.prevent="saveCompany"
          >
            <div class="text-sm font-weight-semibold text-primary">
              Company Details
            </div>

            <VRow class="mt-1">
              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="companyFormModel.companyFullName"
                  :error-messages="precogErrors.companyFullName"
                  label="Company Full Name"
                  placeholder="e.g. Sunrise Pharmaceuticals Pvt Ltd"
                  autocomplete="off"
                  density="comfortable"
                  :rules="[requiredValidator]"
                  @update:model-value="validatePrecog('companyFullName')"
                  @blur="validatePrecog('companyFullName', { immediate: true })"
                />
              </VCol>

              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="companyFormModel.companyShortName"
                  :error-messages="precogErrors.companyShortName"
                  label="Company Short Name"
                  placeholder="e.g. Sunrise Pharma"
                  autocomplete="off"
                  density="comfortable"
                  :rules="[requiredValidator]"
                  @update:model-value="validatePrecog('companyShortName')"
                  @blur="validatePrecog('companyShortName', { immediate: true })"
                />
              </VCol>

              <VCol
                cols="12"
                md="6"
              >
                <VTextarea
                  v-model="companyFormModel.companyAddress"
                  :error-messages="precogErrors.companyAddress"
                  label="Company Address"
                  placeholder="Full address"
                  autocomplete="off"
                  density="comfortable"
                  :rules="[requiredValidator]"
                  rows="2"
                  auto-grow
                  @update:model-value="validatePrecog('companyAddress')"
                  @blur="validatePrecog('companyAddress', { immediate: true })"
                />
              </VCol>

              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="companyFormModel.city"
                  :error-messages="precogErrors.city"
                  label="City"
                  placeholder="e.g. Mumbai"
                  autocomplete="off"
                  density="comfortable"
                  :rules="[requiredValidator]"
                  @update:model-value="validatePrecog('city')"
                  @blur="validatePrecog('city', { immediate: true })"
                />
              </VCol>

              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="companyFormModel.comRegNo"
                  :error-messages="precogErrors.comRegNo"
                  label="Registration Number"
                  placeholder="e.g. U74990MH2000PTC"
                  autocomplete="off"
                  density="comfortable"
                  @update:model-value="validatePrecog('comRegNo')"
                  @blur="validatePrecog('comRegNo', { immediate: true })"
                />
              </VCol>

              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="companyFormModel.companyPhone1"
                  :error-messages="precogErrors.companyPhone1"
                  label="Company Phone 1"
                  placeholder="e.g. 022-12345678"
                  autocomplete="off"
                  density="comfortable"
                  :rules="[requiredValidator, phoneRule]"
                  @update:model-value="validatePrecog('companyPhone1')"
                  @blur="validatePrecog('companyPhone1', { immediate: true })"
                />
              </VCol>

              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="companyFormModel.companyPhone2"
                  :error-messages="precogErrors.companyPhone2"
                  label="Company Phone 2"
                  placeholder="e.g. +91 98765 43210"
                  autocomplete="off"
                  density="comfortable"
                  :rules="[phoneRule]"
                  @update:model-value="validatePrecog('companyPhone2')"
                  @blur="validatePrecog('companyPhone2', { immediate: true })"
                />
              </VCol>

              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="companyFormModel.companyEmail1"
                  :error-messages="precogErrors.companyEmail1"
                  label="Company Email 1"
                  placeholder="e.g. info@sunrise.com"
                  autocomplete="off"
                  density="comfortable"
                  :rules="[requiredValidator, emailValidator]"
                  @update:model-value="validatePrecog('companyEmail1')"
                  @blur="validatePrecog('companyEmail1', { immediate: true })"
                />
              </VCol>

              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="companyFormModel.companyEmail2"
                  :error-messages="precogErrors.companyEmail2"
                  label="Company Email 2"
                  placeholder="e.g. accounts@sunrise.com"
                  autocomplete="off"
                  density="comfortable"
                  :rules="[emailValidator]"
                  @update:model-value="validatePrecog('companyEmail2')"
                  @blur="validatePrecog('companyEmail2', { immediate: true })"
                />
              </VCol>
            </VRow>

            <VDivider class="my-5" />

            <div class="text-sm font-weight-semibold text-primary">
              Bank Details
            </div>

            <VRow class="mt-1">
              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="companyFormModel.coacname"
                  :error-messages="precogErrors.coacname"
                  label="Account Name"
                  placeholder="Account holder name"
                  autocomplete="off"
                  density="comfortable"
                  @update:model-value="validatePrecog('coacname')"
                  @blur="validatePrecog('coacname', { immediate: true })"
                />
              </VCol>

              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="companyFormModel.coacno"
                  :error-messages="precogErrors.coacno"
                  label="Account Number"
                  placeholder="Bank account number"
                  autocomplete="off"
                  density="comfortable"
                  @update:model-value="validatePrecog('coacno')"
                  @blur="validatePrecog('coacno', { immediate: true })"
                />
              </VCol>

              <VCol
                cols="12"
                md="4"
              >
                <VTextField
                  v-model="companyFormModel.cobank"
                  :error-messages="precogErrors.cobank"
                  label="Bank Name"
                  placeholder="e.g. State Bank of India"
                  autocomplete="off"
                  density="comfortable"
                  @update:model-value="validatePrecog('cobank')"
                  @blur="validatePrecog('cobank', { immediate: true })"
                />
              </VCol>

              <VCol
                cols="12"
                md="4"
              >
                <VTextField
                  v-model="companyFormModel.cobranch"
                  :error-messages="precogErrors.cobranch"
                  label="Branch"
                  placeholder="e.g. Andheri West"
                  autocomplete="off"
                  density="comfortable"
                  @update:model-value="validatePrecog('cobranch')"
                  @blur="validatePrecog('cobranch', { immediate: true })"
                />
              </VCol>

              <VCol
                cols="12"
                md="4"
              >
                <VTextField
                  v-model="companyFormModel.coifsc"
                  :error-messages="precogErrors.coifsc"
                  label="IFSC Code"
                  placeholder="e.g. SBIN0001234"
                  autocomplete="off"
                  density="comfortable"
                  :rules="[value => regexValidator(value, /^[A-Za-z0-9]*$/)]"
                  @update:model-value="validatePrecog('coifsc')"
                  @blur="validatePrecog('coifsc', { immediate: true })"
                />
              </VCol>

              <VCol
                cols="12"
                md="4"
              >
                <VTextField
                  v-model="companyFormModel.qrbank"
                  :error-messages="precogErrors.qrbank"
                  label="UPI / QR ID"
                  placeholder="e.g. sunrise@upi"
                  autocomplete="off"
                  density="comfortable"
                  @update:model-value="validatePrecog('qrbank')"
                  @blur="validatePrecog('qrbank', { immediate: true })"
                />
              </VCol>

              <VCol
                cols="12"
                md="8"
              >
                <div class="d-textfield-image-uploader">
                  <div class="d-flex align-center gap-4">
                    <VImg
                      v-if="companyFormModel.image"
                      :src="companyFormModel.image"
                      alt="Company image"
                      width="96"
                      height="96"
                      cover
                      class="cimh-company-image-thumb"
                    />

                    <div
                      v-else
                      class="cimh-company-image-thumb cimh-company-image-thumb--empty d-flex align-center justify-center"
                    >
                      <VIcon
                        icon="tabler-building"
                        size="32"
                        color="#B0BEC5"
                      />
                    </div>

                    <div class="d-flex flex-column gap-2">
                      <input
                        ref="companyImageInput"
                        type="file"
                        accept="image/png,image/jpeg,image/jpg,image/gif,image/webp,image/bmp"
                        class="d-none"
                        @change="onCompanyImageSelected"
                      >

                      <VBtn
                        variant="tonal"
                        color="primary"
                        prepend-icon="tabler-upload"
                        :loading="isUploadingCompanyImage"
                        @click="companyImageInput?.click()"
                      >
                        {{ companyFormModel.image ? 'Change Image' : 'Upload Image' }}
                      </VBtn>

                      <span class="text-caption text-medium-emphasis">
                        JPG, PNG, GIF, WEBP or BMP up to 2MB
                      </span>
                    </div>
                  </div>
                </div>
              </VCol>
            </VRow>

            <VDivider class="my-5" />

            <div class="text-sm font-weight-semibold text-primary">
              Director / Notes
            </div>

            <VRow class="mt-1">
              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="companyFormModel.codirector"
                  :error-messages="precogErrors.codirector"
                  label="Director"
                  placeholder="e.g. Rajesh Kumar"
                  autocomplete="off"
                  density="comfortable"
                  @update:model-value="validatePrecog('codirector')"
                  @blur="validatePrecog('codirector', { immediate: true })"
                />
              </VCol>

              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="companyFormModel.codesig"
                  :error-messages="precogErrors.codesig"
                  label="Designation"
                  placeholder="e.g. Managing Director"
                  autocomplete="off"
                  density="comfortable"
                  @update:model-value="validatePrecog('codesig')"
                  @blur="validatePrecog('codesig', { immediate: true })"
                />
              </VCol>

              <VCol cols="12">
                <VTextarea
                  v-model="companyFormModel.note"
                  :error-messages="precogErrors.note"
                  label="Note"
                  placeholder="Any additional remarks"
                  rows="2"
                  autocomplete="off"
                  density="comfortable"
                  @update:model-value="validatePrecog('note')"
                  @blur="validatePrecog('note', { immediate: true })"
                />
              </VCol>
            </VRow>

            <VDivider class="my-5" />

            <div class="d-flex align-center gap-2 mt-6">
              <div class="text-sm font-weight-medium">
                Status : {{ companyFormModel.status === 1 ? 'Active' : 'Inactive' }}
              </div>
              <VSwitch
                v-model="companyFormModel.status"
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
                @click="closeCompanyForm"
              >
                Cancel
              </VBtn>
              <VBtn
                type="submit"
                :loading="isSavingCompany"
              >
                {{ companyBeingEdited ? 'Update' : 'Save' }}
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VCol>
  </VRow>
</template>

<style scoped>
.company-master-title :deep(.text-h4) {
  color: rgb(var(--v-theme-primary)) !important;
}

.company-form-card :deep(.v-card-text) {
  padding: 24px !important;
}

/* Reserve the hint line so showing it on focus never shifts the toolbar;
   the note text is only revealed while the search box is focused. */
.search-field :deep(.v-input__details) {
  min-height: 18px;
  padding-top: 0;
}
</style>
