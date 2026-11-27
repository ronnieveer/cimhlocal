<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useToast } from '@/composables/useToast'
import { useUserFilterOptions } from '@/composables/useUserFilterOptions'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-contacttype',
  },
})

const usersList = useUserFilterOptions()

const columns = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'contactTypeID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Contact Type', key: 'contactType' },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110, class: 'cimh-table__user-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell', minWidth: '100px', maxWidth: '130px' },
]

const table = useDataTable({
  tableId: 'masters-contacttype',
  endpoint: '/contacttypes',
  primaryKey: 'contactTypeID',
  defaultSort: { key: 'contactType', order: 'asc' },
  sortColumns: {
    contactTypeID: 'contactTypeID',
    contactType: 'contactType',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  columns,
  filters: [
    { key: 'contactTypeID', label: 'ID', type: 'text', opParam: 'contactTypeIDOp' },
    { key: 'contactType', label: 'Contact Type', type: 'text', opParam: 'contactTypeOp' },
    { key: 'modifiedBy', label: 'User', type: 'multiSelect', param: 'modifiedUser', options: () => usersList.value, accessor: row => row.modifiedUser },
  ],
  searchPlaceholder: 'Search Contact Type',
  reportTitle: 'Contact Type Master Report',
  selectedReportTitle: 'Contact Type Master - Selected Records Report',
  bulkDeleteNoun: 'contact type',
})

const { refresh } = table

// 👉 Add / Edit dialog
const isContacttypeFormDialogVisible = ref(false)
const isSavingContacttype = ref(false)
const contacttypeBeingEdited = ref(null)
const contacttypeFormModel = ref({ contactType: '', status: 1 })

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (contacttypeBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (contacttypeBeingEdited.value ? `/contacttypes/${contacttypeBeingEdited.value.contactTypeID}` : '/contacttypes')),
  data: contacttypeFormModel,
  payload: () => (contacttypeBeingEdited.value ? { ...contacttypeFormModel.value, version: contacttypeVersion.value } : contacttypeFormModel.value),
  validationTimeout: 500,
})

const contacttypeFormRef = ref(null)

const contacttypeSubmitKey = ref('')

const contacttypeOriginal = ref(null)
const contacttypeVersion = ref(null)

const contacttypeChangedFields = computed(() => {
  if (!contacttypeOriginal.value)
    return []

  return Object.keys(contacttypeOriginal.value).filter(key =>
    normalizeForCompare(contacttypeFormModel.value[key]) !== normalizeForCompare(contacttypeOriginal.value[key]),
  )
})

const isContacttypeDirty = computed(() => contacttypeChangedFields.value.length > 0)

const normalizeForCompare = value => (value === null || value === '' ? null : value)

const editableContacttypeFields = ['contactType', 'status']

const contacttypeSnapshotOf = record => {
  const snapshot = {}

  editableContacttypeFields.forEach(field => { snapshot[field] = record[field] })

  return snapshot
}

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()

const fireSuccessAlert = text => toastSuccess(text)

const fireErrorAlert = text => toastError(text)

const openAddContacttypeForm = () => {
  contacttypeBeingEdited.value = null
  contacttypeFormModel.value = { contactType: '', status: 1 }
  contacttypeOriginal.value = null
  contacttypeVersion.value = null
  contacttypeSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isContacttypeFormDialogVisible.value = true
}

const openEditContacttypeForm = async contacttype => {
  try {
    const { contacttype: fresh } = await $api(`/contacttypes/${contacttype.contactTypeID}`)

    contacttypeBeingEdited.value = fresh
    contacttypeFormModel.value = contacttypeSnapshotOf(fresh)
    contacttypeOriginal.value = contacttypeSnapshotOf(fresh)
    contacttypeVersion.value = fresh.version
  }
  catch {
    fireErrorAlert('Unable to load the record. Please try again.')

    return
  }

  contacttypeSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isContacttypeFormDialogVisible.value = true
}

const closeContacttypeForm = async () => {
  if (isContacttypeDirty.value) {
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

  isContacttypeFormDialogVisible.value = false
  contacttypeSubmitKey.value = ''
}

watch(isContacttypeFormDialogVisible, visible => {
  if (!visible) {
    cancelPrecog()
    clearPrecogErrors()
    contacttypeSubmitKey.value = ''
  }
})

const handleContacttypeConflict = async latest => {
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
    contacttypeBeingEdited.value = latest
    contacttypeFormModel.value = contacttypeSnapshotOf(latest)
    contacttypeOriginal.value = contacttypeSnapshotOf(latest)
    contacttypeVersion.value = latest.version
    contacttypeSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
    fireSuccessAlert('Loaded the latest version of the record.')
  }
}

const saveContacttype = async () => {
  if (isSavingContacttype.value)
    return

  if (contacttypeBeingEdited.value && !isContacttypeDirty.value) {
    toastInfo('No changes to save.')

    return
  }

  const { valid } = await contacttypeFormRef.value?.validate()

  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSavingContacttype.value = true
  try {
    const headers = { 'Idempotency-Key': contacttypeSubmitKey.value }

    if (contacttypeBeingEdited.value) {
      const { contacttype: saved } = await $api(`/contacttypes/${contacttypeBeingEdited.value.contactTypeID}`, {
        method: 'PUT',
        body: { ...contacttypeFormModel.value, version: contacttypeVersion.value },
        headers,
      })

      contacttypeFormModel.value = contacttypeSnapshotOf(saved)
      contacttypeOriginal.value = contacttypeSnapshotOf(saved)
      contacttypeVersion.value = saved.version
      fireSuccessAlert('Contact type updated successfully.')
    }
    else {
      await $api('/contacttypes', { method: 'POST', body: contacttypeFormModel.value, headers })
      fireSuccessAlert('New contact type added successfully.')
    }

    closeContacttypeForm()
    await refresh()
  }
  catch (err) {
    const responseData = err?.response?._data

    setPrecogErrors(responseData?.errors || {})

    if (err?.response?.status === 409) {
      await handleContacttypeConflict(responseData?.contacttype)

      return
    }

    fireErrorAlert(responseData?.errors?.contactType?.[0] || responseData?.message || 'Unable to save contact type.')
  }
  finally {
    isSavingContacttype.value = false
  }
}

const deleteContacttype = async contacttype => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete contact type "${contacttype.contactType}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/contacttypes/${contacttype.contactTypeID}`, { method: 'DELETE' })
    fireSuccessAlert('Record deleted successfully.')
    await refresh()
  }
  catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete contact type.')
  }
}
</script>

<template>
  <VRow>
    <VCol cols="12">
      <CimhDataTable
        :table="table"
        title="Contact Type Master"
        subject="masters-contacttype"
        search-placeholder="Search Contact Type"
      >
        <template #toolbar-actions>
          <VTooltip
            v-if="$can('create', 'masters-contacttype')"
            location="top"
            open-delay="0"
          >
            <template #activator="{ props: tooltipProps }">
              <VBtn
                v-bind="tooltipProps"
                prepend-icon="tabler-plus"
                color="primary"
                @click="openAddContacttypeForm"
              >
                Add
              </VBtn>
            </template>
            <span>Add</span>
          </VTooltip>
        </template>

        <template #cell-actions="{ row }">
          <div class="d-flex align-center gap-x-1">
            <IconBtn
              v-if="$can('update', 'masters-contacttype')"
              title="Edit Row"
              color="#00BAD1"
              @click="openEditContacttypeForm(row)"
            >
              <VIcon
                size="22"
                icon="tabler-pencil"
              />
            </IconBtn>
            <IconBtn
              v-if="$can('delete', 'masters-contacttype')"
              title="Delete Row"
              color="#FF4C51"
              @click="deleteContacttype(row)"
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

    <!-- Add / Edit Contact Type -->
    <VDialog
      v-model="isContacttypeFormDialogVisible"
      max-width="480"
      :persistent="isContacttypeDirty"
    >
      <VCard class="contacttype-form-card">
        <VCardItem class="pa-6 pb-3">
          <template #prepend>
            <VAvatar
              color="primary"
              variant="tonal"
              size="42"
              rounded
            >
              <VIcon
                icon="tabler-user-plus"
                size="24"
              />
            </VAvatar>
          </template>

          <VCardTitle class="ps-3">
            {{ contacttypeBeingEdited ? 'Edit Contact Type' : 'Add Contact Type' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ contacttypeBeingEdited ? 'Update the details of this contact type.' : 'Fill in the details to add a new contact type.' }}
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="closeContacttypeForm">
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
            ref="contacttypeFormRef"
            @submit.prevent="saveContacttype"
          >
            <VTextField
              v-model="contacttypeFormModel.contactType"
              :error-messages="precogErrors.contactType"
              label="Contact Type"
              placeholder="e.g. Job"
              autocomplete="off"
              density="comfortable"
              :rules="[requiredValidator, alphaSpaceValidator]"
              @update:model-value="validatePrecog('contactType')"
              @blur="validatePrecog('contactType', { immediate: true })"
            />

            <div class="d-flex align-center gap-2 mt-6">
              <div class="text-sm font-weight-medium">
                Status : {{ contacttypeFormModel.status === 1 ? 'Active' : 'Inactive' }}
              </div>
              <VSwitch
                v-model="contacttypeFormModel.status"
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
                @click="closeContacttypeForm"
              >
                Cancel
              </VBtn>
              <VBtn
                type="submit"
                :loading="isSavingContacttype"
              >
                {{ contacttypeBeingEdited ? 'Update' : 'Save' }}
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VDialog>
  </VRow>
</template>

<style scoped>
.contacttype-form-card :deep(.v-card-text) {
  padding: 24px !important;
}

/* Reserve the hint line so showing it on focus never shifts the toolbar;
   the note text is only revealed while the search box is focused. */
.search-field :deep(.v-input__details) {
  min-height: 18px;
  padding-top: 0;
}
</style>