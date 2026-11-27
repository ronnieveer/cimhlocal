<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import { useToast } from '@/composables/useToast'
import { useUserFilterOptions } from '@/composables/useUserFilterOptions'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-grade',
  },
})

const usersList = useUserFilterOptions()

const columns = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'gradeID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Grade', key: 'gradeName' },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110, class: 'cimh-table__user-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell', minWidth: '100px', maxWidth: '130px' },
]

const table = useDataTable({
  tableId: 'masters-grade',
  endpoint: '/grades',
  primaryKey: 'gradeID',
  defaultSort: { key: 'gradeName', order: 'asc' },
  sortColumns: {
    gradeID: 'gradeID',
    gradeName: 'gradeName',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  columns,
  filters: [
    { key: 'gradeID', label: 'ID', type: 'text', opParam: 'gradeIDOp' },
    { key: 'gradeName', label: 'Grade', type: 'text', opParam: 'gradeNameOp' },
    { key: 'modifiedBy', label: 'User', type: 'multiSelect', param: 'modifiedUser', options: () => usersList.value, accessor: row => row.modifiedUser },
  ],
  searchPlaceholder: 'Search Grade',
  reportTitle: 'Grade Master Report',
  selectedReportTitle: 'Grade Master - Selected Records Report',
  bulkDeleteNoun: 'grade',
})

const { refresh } = table

// 👉 Add / Edit dialog
const isGradeFormDialogVisible = ref(false)
const isSavingGrade = ref(false)
const gradeBeingEdited = ref(null)
const gradeFormModel = ref({ gradeName: '', status: 1 })

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (gradeBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (gradeBeingEdited.value ? `/grades/${gradeBeingEdited.value.gradeID}` : '/grades')),
  data: gradeFormModel,
  payload: () => (gradeBeingEdited.value ? { ...gradeFormModel.value, version: gradeVersion.value } : gradeFormModel.value),
  validationTimeout: 500,
})

const gradeFormRef = ref(null)

const gradeSubmitKey = ref('')

const gradeOriginal = ref(null)
const gradeVersion = ref(null)

const gradeChangedFields = computed(() => {
  if (!gradeOriginal.value)
    return []

  return Object.keys(gradeOriginal.value).filter(key =>
    normalizeForCompare(gradeFormModel.value[key]) !== normalizeForCompare(gradeOriginal.value[key]),
  )
})

const isGradeDirty = computed(() => gradeChangedFields.value.length > 0)

const normalizeForCompare = value => (value === null || value === '' ? null : value)

const editableGradeFields = ['gradeName', 'status']

const gradeSnapshotOf = record => {
  const snapshot = {}

  editableGradeFields.forEach(field => { snapshot[field] = record[field] })

  return snapshot
}

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()

const fireSuccessAlert = text => toastSuccess(text)

const fireErrorAlert = text => toastError(text)

const openAddGradeForm = () => {
  gradeBeingEdited.value = null
  gradeFormModel.value = { gradeName: '', status: 1 }
  gradeOriginal.value = null
  gradeVersion.value = null
  gradeSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isGradeFormDialogVisible.value = true
}

const openEditGradeForm = async grade => {
  try {
    const { grade: fresh } = await $api(`/grades/${grade.gradeID}`)

    gradeBeingEdited.value = fresh
    gradeFormModel.value = gradeSnapshotOf(fresh)
    gradeOriginal.value = gradeSnapshotOf(fresh)
    gradeVersion.value = fresh.version
  }
  catch {
    fireErrorAlert('Unable to load the record. Please try again.')

    return
  }

  gradeSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  isGradeFormDialogVisible.value = true
}

const closeGradeForm = async () => {
  if (isGradeDirty.value) {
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

  isGradeFormDialogVisible.value = false
  gradeSubmitKey.value = ''
}

watch(isGradeFormDialogVisible, visible => {
  if (!visible) {
    cancelPrecog()
    clearPrecogErrors()
    gradeSubmitKey.value = ''
  }
})

const handleGradeConflict = async latest => {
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
    gradeBeingEdited.value = latest
    gradeFormModel.value = gradeSnapshotOf(latest)
    gradeOriginal.value = gradeSnapshotOf(latest)
    gradeVersion.value = latest.version
    gradeSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
    fireSuccessAlert('Loaded the latest version of the record.')
  }
}

const saveGrade = async () => {
  if (isSavingGrade.value)
    return

  if (gradeBeingEdited.value && !isGradeDirty.value) {
    toastInfo('No changes to save.')

    return
  }

  const { valid } = await gradeFormRef.value?.validate()

  if (!valid)
    return

  cancelPrecog()
  clearPrecogErrors()
  isSavingGrade.value = true
  try {
    const headers = { 'Idempotency-Key': gradeSubmitKey.value }

    if (gradeBeingEdited.value) {
      const { grade: saved } = await $api(`/grades/${gradeBeingEdited.value.gradeID}`, {
        method: 'PUT',
        body: { ...gradeFormModel.value, version: gradeVersion.value },
        headers,
      })

      gradeFormModel.value = gradeSnapshotOf(saved)
      gradeOriginal.value = gradeSnapshotOf(saved)
      gradeVersion.value = saved.version
      fireSuccessAlert('Grade updated successfully.')
    }
    else {
      await $api('/grades', { method: 'POST', body: gradeFormModel.value, headers })
      fireSuccessAlert('New grade added successfully.')
    }

    closeGradeForm()
    await refresh()
  }
  catch (err) {
    const responseData = err?.response?._data

    setPrecogErrors(responseData?.errors || {})

    if (err?.response?.status === 409) {
      await handleGradeConflict(responseData?.grade)

      return
    }

    fireErrorAlert(responseData?.errors?.gradeName?.[0] || responseData?.message || 'Unable to save grade.')
  }
  finally {
    isSavingGrade.value = false
  }
}

const deleteGrade = async grade => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete grade "${grade.gradeName}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  try {
    await $api(`/grades/${grade.gradeID}`, { method: 'DELETE' })
    fireSuccessAlert('Record deleted successfully.')
    await refresh()
  }
  catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete grade.')
  }
}
</script>

<template>
  <VRow>
    <VCol cols="12">
      <CimhDataTable
        :table="table"
        title="Grade Master"
        subject="masters-grade"
        search-placeholder="Search Grade"
      >
        <template #toolbar-actions>
          <VTooltip
            v-if="$can('create', 'masters-grade')"
            location="top"
            open-delay="0"
          >
            <template #activator="{ props: tooltipProps }">
              <VBtn
                v-bind="tooltipProps"
                prepend-icon="tabler-plus"
                color="primary"
                @click="openAddGradeForm"
              >
                Add Grade
              </VBtn>
            </template>
            <span>Add Grade</span>
          </VTooltip>
        </template>

        <template #cell-actions="{ row }">
          <div class="d-flex align-center gap-x-1">
            <IconBtn
              v-if="$can('update', 'masters-grade')"
              title="Edit Row"
              color="#00BAD1"
              @click="openEditGradeForm(row)"
            >
              <VIcon
                size="22"
                icon="tabler-pencil"
              />
            </IconBtn>
            <IconBtn
              v-if="$can('delete', 'masters-grade')"
              title="Delete Row"
              color="#FF4C51"
              @click="deleteGrade(row)"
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

    <!-- Add / Edit Grade -->
    <VDialog
      v-model="isGradeFormDialogVisible"
      max-width="480"
      :persistent="isGradeDirty"
    >
      <VCard class="grade-form-card">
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
            {{ gradeBeingEdited ? 'Edit Grade' : 'Add Grade' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ gradeBeingEdited ? 'Update the details of this grade.' : 'Fill in the details to add a new grade.' }}
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="closeGradeForm">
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
            ref="gradeFormRef"
            @submit.prevent="saveGrade"
          >
            <VTextField
              v-model="gradeFormModel.gradeName"
              :error-messages="precogErrors.gradeName"
              label="Grade Name"
              placeholder="e.g. Senior"
              autocomplete="off"
              density="comfortable"
              :rules="[requiredValidator, alphaSpaceValidator]"
              @update:model-value="validatePrecog('gradeName')"
              @blur="validatePrecog('gradeName', { immediate: true })"
            />

            <div class="d-flex align-center gap-2 mt-6">
              <div class="text-sm font-weight-medium">
                Status : {{ gradeFormModel.status === 1 ? 'Active' : 'Inactive' }}
              </div>
              <VSwitch
                v-model="gradeFormModel.status"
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
                @click="closeGradeForm"
              >
                Cancel
              </VBtn>
              <VBtn
                type="submit"
                :loading="isSavingGrade"
              >
                {{ gradeBeingEdited ? 'Update' : 'Save' }}
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VDialog>
  </VRow>
</template>

<style scoped>
.grade-form-card :deep(.v-card-text) {
  padding: 24px !important;
}

/* Reserve the hint line so showing it on focus never shifts the toolbar;
   the note text is only revealed while the search box is focused. */
.search-field :deep(.v-input__details) {
  min-height: 18px;
  padding-top: 0;
}
</style>