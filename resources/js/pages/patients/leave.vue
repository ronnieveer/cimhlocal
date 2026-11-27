<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import Swal from 'sweetalert2'
import { useToast } from '@/composables/useToast'
import { useUnsavedChangesGuard } from '@/composables/useUnsavedChangesGuard'

definePage({
  meta: {
    action: 'read',
    subject: 'patient-leave',
  },
})

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()
const fireSuccessAlert = text => toastSuccess(text)
const fireErrorAlert = text => toastError(text)

const { confirmLeave } = useUnsavedChangesGuard()

const columns = [
  { title: 'ID', key: 'patientLeaveID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Patient', key: 'patientName', width: 180 },
  { title: 'Shift To', key: 'shiftTo', width: 140 },
  { title: 'From Date', key: 'fromDate', width: 120 },
  { title: 'To Date', key: 'toDate', width: 120 },
  { title: 'Status', key: 'status', align: 'center', width: 90, class: 'cimh-table__status-cell' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 110, class: 'cimh-table__actions-cell' },
]

const table = useDataTable({
  tableId: 'patient-leave',
  endpoint: '/patient-leaves',
  primaryKey: 'patientLeaveID',
  defaultSort: { key: 'patientLeaveID', order: 'desc' },
  sortColumns: {
    patientLeaveID: 'patientLeaveID',
    fromDate: 'fromDate',
    toDate: 'toDate',
    status: 'status',
  },
  columns,
  searchPlaceholder: 'Search Leave',
  reportTitle: 'Patient Leave Report',
  bulkDeleteNoun: 'leave',
})

const { refresh } = table

const isDrawerOpen = ref(false)
const isSaving = ref(false)
const recordBeingEdited = ref(null)

const patientOptions = ref([])

const loadOptions = async () => {
  try {
    const pts = await $api('/patients', { params: { 'per_page': 200 } })

    patientOptions.value = (pts?.data || []).map(p => ({ title: `${p.firstName || ''} ${p.middleName || ''} ${p.surname || ''}`.trim() || `Patient #${p.patientID}`, value: p.patientID }))
  } catch (e) {
    fireErrorAlert('Unable to load patients.')
  }
}

onMounted(loadOptions)

const shiftToOptions = [
  { title: 'Home', value: 'Home' },
  { title: 'Other Hospital', value: 'Other Hospital' },
  { title: 'Deceased', value: 'Deceased' },
  { title: 'Other', value: 'Other' },
]

const formModel = ref({
  patientID: null,
  shiftTo: '',
  fromDate: new Date().toISOString().slice(0, 10),
  toDate: new Date().toISOString().slice(0, 10),
  remark: '',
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
  url: computed(() => (recordBeingEdited.value ? `/patient-leaves/${recordBeingEdited.value.patientLeaveID}` : '/patient-leaves')),
  data: formModel,
  payload: () => (recordBeingEdited.value ? { ...formModel.value, version: version.value } : formModel.value),
  validationTimeout: 500,
})

watch(isDrawerOpen, visible => {
  if (!visible) {
    cancelPrecog()
    clearPrecogErrors()
  }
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
    patientID: null,
    shiftTo: '',
    fromDate: new Date().toISOString().slice(0, 10),
    toDate: new Date().toISOString().slice(0, 10),
    remark: '',
    status: 1,
  }
}

const openAdd = () => {
  recordBeingEdited.value = null
  resetForm()
  original.value = null
  version.value = null
  isDrawerOpen.value = true
}

const openEdit = async row => {
  try {
    const { leave } = await $api(`/patient-leaves/${row.patientLeaveID}`)

    recordBeingEdited.value = leave
    formModel.value = {
      patientID: leave.patientID,
      shiftTo: leave.shiftTo,
      fromDate: leave.fromDate?.slice?.(0, 10) ?? leave.fromDate,
      toDate: leave.toDate?.slice?.(0, 10) ?? leave.toDate,
      remark: leave.remark,
      status: leave.status,
    }
    original.value = JSON.parse(JSON.stringify(formModel.value))
    version.value = leave.version
  } catch {
    fireErrorAlert('Unable to load the record. Please try again.')
    
    return
  }
  isDrawerOpen.value = true
}

const closeForm = async () => {
  if (isDirty.value) {
    const ok = await confirmLeave()
    if (!ok) return
  }
  isDrawerOpen.value = false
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
      await $api(`/patient-leaves/${recordBeingEdited.value.patientLeaveID}`, { method: 'PUT', body })
      fireSuccessAlert('Leave updated successfully.')
    } else {
      await $api('/patient-leaves', { method: 'POST', body })
      fireSuccessAlert('Leave saved successfully.')
    }
    isDrawerOpen.value = false
    await refresh()
  } catch (err) {
    setPrecogErrors(err?.response?._data?.errors || {})
    fireErrorAlert(err?.response?._data?.message || 'Unable to save leave.')
  } finally {
    isSaving.value = false
  }
}

const deleteLeave = async row => {
  const { isConfirmed } = await Swal.fire({
    title: 'Are you sure?',
    text: `Delete leave #${row.patientLeaveID}?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed) return
  try {
    await $api(`/patient-leaves/${row.patientLeaveID}`, { method: 'DELETE' })
    fireSuccessAlert('Leave deleted.')
    await refresh()
  } catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete.')
  }
}

const statusLabel = v => (v === 1 ? 'Active' : v === 0 ? 'Inactive' : 'Deleted')
</script>

<template>
  <div>
    <PageTitle title="Patient Leave" />

    <VRow>
      <VCol cols="12">
        <CimhDataTable
          :table="table"
          title="Patient Leave"
          subject="patient-leave"
          search-placeholder="Search Leave"
        >
          <template #toolbar-actions>
            <VBtn
              v-if="$can('create', 'patient-leave')"
              prepend-icon="tabler-plus"
              color="primary"
              @click="openAdd"
            >
              Add Leave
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
                v-if="$can('update', 'patient-leave')"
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
                v-if="$can('delete', 'patient-leave')"
                title="Delete"
                color="#FF4C51"
                @click="deleteLeave(row)"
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

    <!-- Right-side drawer form -->
    <VNavigationDrawer
      v-model="isDrawerOpen"
      location="right"
      temporary
      width="460"
    >
      <div class="pa-6">
        <div class="d-flex align-center justify-space-between mb-4">
          <div class="d-flex align-center gap-2">
            <VAvatar
              color="primary"
              variant="tonal"
              size="42"
              rounded
            >
              <VIcon
                icon="tabler-calendar-off"
                size="24"
              />
            </VAvatar>
            <div>
              <h6 class="text-h6 mb-0">
                {{ recordBeingEdited ? 'Edit Leave' : 'Add Leave' }}
              </h6>
              <p class="text-body-2 text-disabled mb-0">
                Patient leave details.
              </p>
            </div>
          </div>
          <IconBtn @click="closeForm">
            <VIcon
              icon="tabler-x"
              size="22"
            />
          </IconBtn>
        </div>

        <VDivider class="mb-4" />

        <VForm
          ref="formRef"
          @submit.prevent="save"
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
          <AppSelect
            v-model="formModel.shiftTo"
            :error-messages="precogErrors.shiftTo"
            label="Shift To"
            :items="shiftToOptions"
            density="comfortable"
            :rules="[requiredValidator]"
            class="mt-4"
            @update:model-value="validatePrecog('shiftTo')"
            @blur="validatePrecog('shiftTo', { immediate: true })"
          />
          <VRow class="mt-2">
            <VCol
              cols="12"
              md="6"
            >
              <AppTextField
                v-model="formModel.fromDate"
                :error-messages="precogErrors.fromDate"
                label="From Date"
                type="date"
                density="comfortable"
                :rules="[requiredValidator]"
                @update:model-value="validatePrecog('fromDate')"
                @blur="validatePrecog('fromDate', { immediate: true })"
              />
            </VCol>
            <VCol
              cols="12"
              md="6"
            >
              <AppTextField
                v-model="formModel.toDate"
                :error-messages="precogErrors.toDate"
                label="To Date"
                type="date"
                density="comfortable"
                :rules="[requiredValidator]"
                @update:model-value="validatePrecog('toDate')"
                @blur="validatePrecog('toDate', { immediate: true })"
              />
            </VCol>
          </VRow>
          <AppTextField
            v-model="formModel.remark"
            :error-messages="precogErrors.remark"
            label="Remark"
            density="comfortable"
            class="mt-4"
            @update:model-value="validatePrecog('remark')"
            @blur="validatePrecog('remark', { immediate: true })"
          />
          <div class="d-flex align-center gap-2 mt-4">
            <div class="text-sm font-weight-medium">
              Status : {{ formModel.status === 1 ? 'Active' : 'Inactive' }}
            </div>
            <VSwitch
              v-model="formModel.status"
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
      </div>
    </VNavigationDrawer>
  </div>
</template>

<style scoped>
.agency-form-card :deep(.v-card-text) {
  padding: 24px !important;
}
</style>
