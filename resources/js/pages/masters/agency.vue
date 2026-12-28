<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useToast } from '@/composables/useToast'
import { useUserFilterOptions } from '@/composables/useUserFilterOptions'
import { useUnsavedChangesGuard } from '@/composables/useUnsavedChangesGuard'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-agency',
  },
})

const usersList = useUserFilterOptions()

const columns = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'agencyID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Agency Name', key: 'agencyName' },
  { title: 'City', key: 'city', width: 130 },
  { title: 'Contact Person', key: 'contactPersonName', width: 160 },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110, class: 'cimh-table__user-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell', minWidth: '100px', maxWidth: '130px' },
]

const table = useDataTable({
  tableId: 'masters-agency',
  endpoint: '/agencies',
  primaryKey: 'agencyID',
  defaultSort: { key: 'agencyName', order: 'asc' },
  sortColumns: {
    agencyID: 'agencyID',
    agencyName: 'agencyName',
    city: 'city',
    contactPersonName: 'contactPersonName',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  columns,
  filters: [
    { key: 'agencyID', label: 'ID', type: 'text', opParam: 'agencyIDOp' },
    { key: 'agencyName', label: 'Agency', type: 'text', opParam: 'agencyNameOp' },
    { key: 'city', label: 'City', type: 'text', opParam: 'cityOp' },
    { key: 'contactPersonName', label: 'Contact Person', type: 'text', opParam: 'contactPersonNameOp' },
    { key: 'modifiedBy', label: 'User', type: 'multiSelect', param: 'modifiedUser', options: () => usersList.value, accessor: row => row.modifiedUser },
  ],
  searchPlaceholder: 'Search Agency',
  reportTitle: 'Agency Master Report',
  selectedReportTitle: 'Agency Master - Selected Records Report',
  bulkDeleteNoun: 'agency',
})

const { refresh } = table

const viewMode = ref('list')
const isSavingAgency = ref(false)
const isLoadingAgency = ref(false)
const deletingAgencyId = ref(null)
const agencyBeingEdited = ref(null)

const createEmptyAgencyForm = () => ({
  agencyName: '',
  agencyAddress: '',
  city: '',
  pincode: '',
  contactPersonName: '',
  contactPersonDesignation: '',
  contactPersonPhone1: '',
  contactPersonPhone2: '',
  contactPersonEmail: '',
  bankName: '',
  branchname: '',
  accno: '',
  ifsccode: '',
  panno: '',
  adharno: '',
  status: 1,
})

const agencyFormModel = ref(createEmptyAgencyForm())

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (agencyBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (agencyBeingEdited.value ? `/agencies/${agencyBeingEdited.value.agencyID}` : '/agencies')),
  data: agencyFormModel,
  payload: () => (agencyBeingEdited.value ? { ...agencyFormModel.value, version: agencyVersion.value } : agencyFormModel.value),
  validationTimeout: 500,
})

const agencyFormRef = ref(null)

const agencySubmitKey = ref('')

const agencyOriginal = ref(null)
const agencyVersion = ref(null)

const agencyChangedFields = computed(() => {
  if (!agencyOriginal.value)
    return []

  return Object.keys(agencyOriginal.value).filter(key =>
    normalizeForCompare(agencyFormModel.value[key]) !== normalizeForCompare(agencyOriginal.value[key]),
  )
})

const isAgencyDirty = computed(() => agencyChangedFields.value.length > 0)

const normalizeForCompare = value => {
  if (value === null || value === undefined || value === '')
    return null

  if (typeof value === 'string')
    return value.trim()

  if (typeof value === 'boolean')
    return value ? 1 : 0

  return value
}

const editableAgencyFields = [
  'agencyName',
  'agencyAddress',
  'city',
  'pincode',
  'contactPersonName',
  'contactPersonDesignation',
  'contactPersonPhone1',
  'contactPersonPhone2',
  'contactPersonEmail',
  'bankName',
  'branchname',
  'accno',
  'ifsccode',
  'panno',
  'adharno',
  'status',
]

const agencySnapshotOf = record => {
  const snapshot = {}

  editableAgencyFields.forEach(field => {
    const value = record?.[field]

    snapshot[field] = typeof value === 'number' ? value : (value ?? '')
  })

  return snapshot
}

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()

const fireSuccessAlert = text => toastSuccess(text)

const fireErrorAlert = text => toastError(text)

const { confirmLeave } = useUnsavedChangesGuard()

const resetAgencyForm = () => {
  agencyFormModel.value = createEmptyAgencyForm()
}

const openAddAgencyForm = () => {
  agencyBeingEdited.value = null
  resetAgencyForm()
  agencyOriginal.value = null
  agencyVersion.value = null
  agencySubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  viewMode.value = 'form'
}

const openEditAgencyForm = async agency => {
  if (isLoadingAgency.value)
    return

  isLoadingAgency.value = true
  try {
    const { agency: fresh } = await $api(`/agencies/${agency.agencyID}`)

    agencyBeingEdited.value = fresh
    agencyFormModel.value = agencySnapshotOf(fresh)
    agencyOriginal.value = agencySnapshotOf(fresh)
    agencyVersion.value = fresh.version
    agencySubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
    viewMode.value = 'form'
  }
  catch {
    fireErrorAlert('Unable to load the record. Please try again.')
  }
  finally {
    isLoadingAgency.value = false
  }
}

const closeAgencyForm = async () => {
  if (isAgencyDirty.value) {
    const isConfirmed = await confirmLeave()

    if (!isConfirmed)
      return
  }

  cancelPrecog()
  clearPrecogErrors()
  viewMode.value = 'list'
  agencySubmitKey.value = ''
}

const handleAgencyConflict = async latest => {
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

  if (!isConfirmed)
    return { reloaded: false }

  if (!latest) {
    fireErrorAlert('Unable to load the latest version of this record. Please refresh and try again.')

    return { reloaded: false, error: true }
  }

  cancelPrecog()
  clearPrecogErrors()
  agencyBeingEdited.value = latest
  agencyFormModel.value = agencySnapshotOf(latest)
  agencyOriginal.value = agencySnapshotOf(latest)
  agencyVersion.value = latest.version
  agencySubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  fireSuccessAlert('Loaded the latest version of the record.')

  return { reloaded: true }
}

const saveAgency = async () => {
  if (isSavingAgency.value)
    return

  if (agencyBeingEdited.value && !isAgencyDirty.value) {
    toastInfo('No changes to save.')

    return
  }

  if (!agencyFormRef.value)
    return

  const { valid } = await agencyFormRef.value.validate()

  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSavingAgency.value = true
  try {
    const headers = { 'Idempotency-Key': agencySubmitKey.value }

    if (agencyBeingEdited.value) {
      const { agency: saved } = await $api(`/agencies/${agencyBeingEdited.value.agencyID}`, {
        method: 'PUT',
        body: { ...agencyFormModel.value, version: agencyVersion.value },
        headers,
      })

      agencyFormModel.value = agencySnapshotOf(saved)
      agencyOriginal.value = agencySnapshotOf(saved)
      agencyVersion.value = saved.version
      fireSuccessAlert('Agency updated successfully.')
    }
    else {
      await $api('/agencies', { method: 'POST', body: agencyFormModel.value, headers })
      fireSuccessAlert('New agency added successfully.')
    }

    closeAgencyForm()
    await refresh()
  }
  catch (err) {
    setPrecogErrors(err?.response?._data?.errors || {})

    const responseData = err?.response?._data

    if (err?.response?.status === 409) {
      await handleAgencyConflict(responseData?.agency)

      return
    }

    fireErrorAlert(responseData?.errors?.agencyName?.[0] || responseData?.message || 'Unable to save agency.')
  }
  finally {
    isSavingAgency.value = false
  }
}

const deleteAgency = async agency => {
  if (deletingAgencyId.value === agency.agencyID)
    return

  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete agency "${agency.agencyName}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  deletingAgencyId.value = agency.agencyID
  try {
    await $api(`/agencies/${agency.agencyID}`, { method: 'DELETE' })
    fireSuccessAlert('Record deleted successfully.')
    await refresh()
  }
  catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete agency.')
  }
  finally {
    deletingAgencyId.value = null
  }
}
</script>

<template>
  <div>
    <!-- List view -->
    <VRow v-if="viewMode === 'list'">
      <VCol cols="12">
        <CimhDataTable
          :table="table"
          title="Agency Master"
          subject="masters-agency"
          search-placeholder="Search Agency"
        >
          <template #toolbar-actions>
            <VTooltip
              v-if="$can('create', 'masters-agency')"
              location="top"
              open-delay="0"
            >
              <template #activator="{ props: tooltipProps }">
                <VBtn
                  v-bind="tooltipProps"
                  prepend-icon="tabler-plus"
                  color="primary"
                  @click="openAddAgencyForm"
                >
                  Add Agency
                </VBtn>
              </template>
              <span>Add Agency</span>
            </VTooltip>
          </template>

          <template #cell-actions="{ row }">
            <div class="d-flex align-center gap-x-1">
              <IconBtn
                v-if="$can('update', 'masters-agency')"
                title="Edit Row"
                color="#00BAD1"
                @click="openEditAgencyForm(row)"
              >
                <VIcon
                  size="22"
                  icon="tabler-pencil"
                />
              </IconBtn>
              <IconBtn
                v-if="$can('delete', 'masters-agency')"
                title="Delete Row"
                color="#FF4C51"
                @click="deleteAgency(row)"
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
                  icon="tabler-briefcase"
                  size="24"
                />
              </VAvatar>
            </template>

            <VCardTitle class="ps-3">
              {{ agencyBeingEdited ? 'Edit Agency' : 'Add Agency' }}
            </VCardTitle>
            <VCardSubtitle class="ps-3">
              {{ agencyBeingEdited ? 'Update the details of this agency.' : 'Fill in the details to add a new agency.' }}
            </VCardSubtitle>

            <template #append>
              <IconBtn @click="closeAgencyForm">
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
              ref="agencyFormRef"
              @submit.prevent="saveAgency"
            >
              <VRow>
                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="agencyFormModel.agencyName"
                    :error-messages="precogErrors.agencyName"
                    label="Agency Name"
                    placeholder="e.g. Port Blair Travels"
                    autocomplete="off"
                    density="comfortable"
                    :rules="[requiredValidator, nameWithPunctuationValidator]"
                    @update:model-value="validatePrecog('agencyName')"
                    @blur="validatePrecog('agencyName', { immediate: true })"
                  />
                </VCol>

                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="agencyFormModel.city"
                    :error-messages="precogErrors.city"
                    label="City"
                    placeholder="e.g. Port Blair"
                    autocomplete="off"
                    density="comfortable"
                    :rules="[requiredValidator, alphaSpaceValidator]"
                    @update:model-value="validatePrecog('city')"
                    @blur="validatePrecog('city', { immediate: true })"
                  />
                </VCol>

                <VCol cols="12">
                  <VTextField
                    v-model="agencyFormModel.agencyAddress"
                    :error-messages="precogErrors.agencyAddress"
                    label="Agency Address"
                    placeholder="Full address"
                    autocomplete="off"
                    density="comfortable"
                    :rules="[requiredValidator]"
                    @update:model-value="validatePrecog('agencyAddress')"
                    @blur="validatePrecog('agencyAddress', { immediate: true })"
                  />
                </VCol>

                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="agencyFormModel.contactPersonName"
                    :error-messages="precogErrors.contactPersonName"
                    label="Contact Person Name"
                    placeholder="e.g. Ramesh Kumar"
                    autocomplete="off"
                    density="comfortable"
                    :rules="[requiredValidator, nameWithPunctuationValidator]"
                    @update:model-value="validatePrecog('contactPersonName')"
                    @blur="validatePrecog('contactPersonName', { immediate: true })"
                  />
                </VCol>

                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="agencyFormModel.contactPersonDesignation"
                    :error-messages="precogErrors.contactPersonDesignation"
                    label="Contact Person Designation"
                    placeholder="e.g. Sales Manager"
                    autocomplete="off"
                    density="comfortable"
                    :rules="[requiredValidator, nameWithPunctuationValidator]"
                    @update:model-value="validatePrecog('contactPersonDesignation')"
                    @blur="validatePrecog('contactPersonDesignation', { immediate: true })"
                  />
                </VCol>

                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="agencyFormModel.contactPersonPhone1"
                    :error-messages="precogErrors.contactPersonPhone1"
                    label="Contact Person Phone 1"
                    placeholder="e.g. 94342009301"
                    type="tel"
                    inputmode="tel"
                    autocomplete="off"
                    density="comfortable"
                    :rules="[phoneValidator]"
                    @update:model-value="validatePrecog('contactPersonPhone1')"
                    @blur="validatePrecog('contactPersonPhone1', { immediate: true })"
                  />
                </VCol>

                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="agencyFormModel.contactPersonPhone2"
                    :error-messages="precogErrors.contactPersonPhone2"
                    label="Contact Person Phone 2"
                    placeholder="e.g. 03192-233449"
                    type="tel"
                    inputmode="tel"
                    autocomplete="off"
                    density="comfortable"
                    :rules="[phoneValidator]"
                    @update:model-value="validatePrecog('contactPersonPhone2')"
                    @blur="validatePrecog('contactPersonPhone2', { immediate: true })"
                  />
                </VCol>

                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="agencyFormModel.contactPersonEmail"
                    :error-messages="precogErrors.contactPersonEmail"
                    label="Contact Person Email"
                    placeholder="e.g. ramesh@agency.com"
                    autocomplete="off"
                    density="comfortable"
                    :rules="[emailValidator]"
                    @update:model-value="validatePrecog('contactPersonEmail')"
                    @blur="validatePrecog('contactPersonEmail', { immediate: true })"
                  />
                </VCol>

                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="agencyFormModel.pincode"
                    :error-messages="precogErrors.pincode"
                    label="Pincode"
                    type="text"
                    inputmode="numeric"
                    maxlength="6"
                    placeholder="e.g. 744101"
                    autocomplete="off"
                    density="comfortable"
                    :rules="[pincodeValidator]"
                    @update:model-value="validatePrecog('pincode')"
                    @blur="validatePrecog('pincode', { immediate: true })"
                  />
                </VCol>

                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="agencyFormModel.bankName"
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
                    v-model="agencyFormModel.branchname"
                    :error-messages="precogErrors.branchname"
                    label="Branch Name"
                    placeholder="e.g. Andheri West"
                    autocomplete="off"
                    density="comfortable"
                    @update:model-value="validatePrecog('branchname')"
                    @blur="validatePrecog('branchname', { immediate: true })"
                  />
                </VCol>

                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="agencyFormModel.accno"
                    :error-messages="precogErrors.accno"
                    label="Account Number"
                    placeholder="Bank account number"
                    autocomplete="off"
                    inputmode="numeric"
                    maxlength="18"
                    density="comfortable"
                    :rules="[bankAccountValidator]"
                    @update:model-value="validatePrecog('accno')"
                    @blur="validatePrecog('accno', { immediate: true })"
                  />
                </VCol>

                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="agencyFormModel.ifsccode"
                    :error-messages="precogErrors.ifsccode"
                    label="IFSC Code"
                    placeholder="e.g. SBIN0001234"
                    autocomplete="off"
                    maxlength="11"
                    autocapitalize="characters"
                    density="comfortable"
                    :rules="[ifscValidator]"
                    @update:model-value="agencyFormModel.ifsccode = String($event || '').toUpperCase(); validatePrecog('ifsccode')"
                    @blur="validatePrecog('ifsccode', { immediate: true })"
                  />
                </VCol>

                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="agencyFormModel.panno"
                    :error-messages="precogErrors.panno"
                    label="PAN Number"
                    placeholder="e.g. ABCDE1234F"
                    autocomplete="off"
                    maxlength="10"
                    autocapitalize="characters"
                    density="comfortable"
                    :rules="[panValidator]"
                    @update:model-value="agencyFormModel.panno = String($event || '').toUpperCase(); validatePrecog('panno')"
                    @blur="validatePrecog('panno', { immediate: true })"
                  />
                </VCol>

                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="agencyFormModel.adharno"
                    :error-messages="precogErrors.adharno"
                    label="Aadhaar Number"
                    placeholder="e.g. 123456789012"
                    autocomplete="off"
                    inputmode="numeric"
                    maxlength="12"
                    density="comfortable"
                    :rules="[aadhaarValidator]"
                    @update:model-value="validatePrecog('adharno')"
                    @blur="validatePrecog('adharno', { immediate: true })"
                  />
                </VCol>
              </VRow>

              <div class="d-flex align-center gap-2 mt-6">
                <div class="text-sm font-weight-medium">
                  Status : {{ agencyFormModel.status === 1 ? 'Active' : 'Inactive' }}
                </div>
                <VSwitch
                  v-model="agencyFormModel.status"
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
                  @click="closeAgencyForm"
                >
                  Cancel
                </VBtn>
                <VBtn
                  type="submit"
                  :loading="isSavingAgency"
                >
                  {{ agencyBeingEdited ? 'Update' : 'Save' }}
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

.search-field :deep(.v-input__details) {
  min-block-size: 18px;
  padding-block-start: 0;
}
</style>
