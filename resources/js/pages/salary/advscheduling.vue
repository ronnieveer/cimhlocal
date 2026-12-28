<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import Swal from 'sweetalert2'
import { useToast } from '@/composables/useToast'
import { useUnsavedChangesGuard } from '@/composables/useUnsavedChangesGuard'

definePage({
  meta: {
    action: 'read',
    subject: 'adv-scheduling',
  },
})

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()
const fireSuccessAlert = text => toastSuccess(text)
const fireErrorAlert = text => toastError(text)

const { confirmLeave } = useUnsavedChangesGuard()

const columns = [
  { title: 'ID', key: 'advSchedulingMasterID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Employee', key: 'employeeName', width: 150 },
  { title: 'Center', key: 'centerName', width: 130 },
  { title: 'Advance Month', key: 'fromDate', width: 110, value: row => row.fromDate?.slice?.(0, 7) || '—' },
  { title: 'Total Advance', key: 'advAmtTaken', align: 'end', width: 110, value: row => formatMoney(row.advAmtTaken) },
  { title: 'Monthly Deduction', key: 'returnAmtPerMonth', align: 'end', width: 120, value: row => formatMoney(row.returnAmtPerMonth) },
  { title: 'Returned', key: 'returnedAdvance', align: 'end', width: 100, value: row => formatMoney(row.returnedAdvance) },
  { title: 'Pending', key: 'pendingAdvance', align: 'end', width: 100, value: row => formatMoney(row.pendingAdvance) },
  { title: 'Status', key: 'status', align: 'center', width: 90, class: 'cimh-table__status-cell' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 110, class: 'cimh-table__actions-cell' },
]

const historyHeaders = [
  { title: 'Month', key: 'fromDate' },
  { title: 'Total Taken', key: 'advAmtTaken' },
  { title: 'Monthly Deduction', key: 'returnAmtPerMonth' },
  { title: 'Returned', key: 'returnedAdvance' },
  { title: 'Pending', key: 'pendingAdvance' },
  { title: 'Status', key: 'status' },
]

const table = useDataTable({
  tableId: 'adv-scheduling',
  endpoint: '/adv-schedulings',
  primaryKey: 'advSchedulingMasterID',
  defaultSort: { key: 'advSchedulingMasterID', order: 'desc' },
  sortColumns: {
    advSchedulingMasterID: 'advSchedulingMasterID',
    advAmtTaken: 'advAmtTaken',
    returnAmtPerMonth: 'returnAmtPerMonth',
    fromDate: 'fromDate',
    status: 'status',
  },
  columns,
  filters: [
    {
      key: 'advanceStatus',
      label: 'Advance Status',
      type: 'select',
      param: 'advanceStatus',
      options: [{ title: 'Pending', value: 'pending' }, { title: 'Completed', value: 'completed' }],
      accessor: row => (Number(row.pendingAdvance) > 0 ? 'pending' : 'completed'),
      match: (row, value) => (Number(row.pendingAdvance) > 0 ? 'pending' : 'completed') === value,
    },
    {
      key: 'empID',
      label: 'Employee',
      type: 'select',
      param: 'empID',
      options: () => empOptions.value,
      accessor: row => row.empID,
    },
  ],
  searchPlaceholder: 'Search Advance Scheduling',
  reportTitle: 'Advance Scheduling Report',
  bulkDeleteNoun: 'advance scheduling',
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

const advanceHistory = ref([])
const historyLoading = ref(false)

const loadAdvanceHistory = async () => {
  const empID = formModel.value?.empID

  if (!empID) {
    advanceHistory.value = []

    return
  }

  historyLoading.value = true
  try {
    const response = await $api(`/adv-schedulings/employee/${empID}/history`)

    advanceHistory.value = response?.history || []
  } catch {
    advanceHistory.value = []
  } finally {
    historyLoading.value = false
  }
}

const formModel = ref({
  empID: null,
  advAmtTaken: 0,
  advAmtTakenDate: new Date().toISOString().slice(0, 10),
  returnAmtPerMonth: 0,
  fromDate: new Date().toISOString().slice(0, 10),
  toDate: '',
  revisedDate: '',
  remark: '',
  status: 1,
})

const advanceMonth = computed({
  get: () => formModel.value.fromDate?.slice?.(0, 7) || '',
  set: value => {
    formModel.value.fromDate = value ? `${value}-01` : ''
  },
})

const formPendingAdvance = computed(() => Number(recordBeingEdited.value?.pendingAdvance || 0))
const formReturnedAdvance = computed(() => Number(recordBeingEdited.value?.returnedAdvance || 0))

watch(() => formModel.value.empID, loadAdvanceHistory)

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (recordBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (recordBeingEdited.value ? `/adv-schedulings/${recordBeingEdited.value.advSchedulingMasterID}` : '/adv-schedulings')),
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
    advAmtTaken: 0,
    advAmtTakenDate: new Date().toISOString().slice(0, 10),
    returnAmtPerMonth: 0,
    fromDate: new Date().toISOString().slice(0, 10),
    toDate: '',
    revisedDate: '',
    remark: '',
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
    const { schedule } = await $api(`/adv-schedulings/${row.advSchedulingMasterID}`)

    recordBeingEdited.value = schedule
    formModel.value = {
      empID: schedule.empID,
      advAmtTaken: schedule.advAmtTaken,
      advAmtTakenDate: schedule.advAmtTakenDate?.slice?.(0, 10) ?? schedule.advAmtTakenDate,
      returnAmtPerMonth: schedule.returnAmtPerMonth,
      fromDate: schedule.fromDate?.slice?.(0, 10) ?? schedule.fromDate,
      toDate: schedule.toDate?.slice?.(0, 10) ?? schedule.toDate ?? '',
      revisedDate: schedule.revisedDate?.slice?.(0, 10) ?? schedule.revisedDate ?? '',
      remark: schedule.remark,
      status: schedule.status,
    }
    original.value = JSON.parse(JSON.stringify(formModel.value))
    version.value = schedule.version
    await loadAdvanceHistory()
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
      await $api(`/adv-schedulings/${recordBeingEdited.value.advSchedulingMasterID}`, { method: 'PUT', body })
      fireSuccessAlert('Advance scheduling updated successfully.')
    } else {
      await $api('/adv-schedulings', { method: 'POST', body })
      fireSuccessAlert('Advance scheduling saved successfully.')
    }
    closeForm()
    await refresh()
  } catch (err) {
    setPrecogErrors(err?.response?._data?.errors || {})
    fireErrorAlert(err?.response?._data?.message || 'Unable to save advance scheduling.')
  } finally {
    isSaving.value = false
  }
}

const deleteSchedule = async row => {
  const { isConfirmed } = await Swal.fire({
    title: 'Are you sure?',
    text: `Delete advance scheduling #${row.advSchedulingMasterID}?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed) return
  try {
    await $api(`/adv-schedulings/${row.advSchedulingMasterID}`, { method: 'DELETE' })
    fireSuccessAlert('Advance scheduling deleted.')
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
      :title="recordBeingEdited ? 'Edit Advance Scheduling' : 'Add Advance Scheduling'"
    />

    <VRow v-if="viewMode === 'list'">
      <VCol cols="12">
        <CimhDataTable
          :table="table"
          title="Advance Scheduling"
          subject="adv-scheduling"
          search-placeholder="Search Advance Scheduling"
        >
          <template #toolbar-actions>
            <VBtn
              v-if="$can('create', 'adv-scheduling')"
              prepend-icon="tabler-plus"
              color="primary"
              @click="openAdd"
            >
              Add
            </VBtn>
          </template>
          <template #cell-fromDate="{ row }">
            {{ row.fromDate ? String(row.fromDate).slice(0, 7) : '—' }}
          </template>
          <template #cell-pendingAdvance="{ row }">
            <VChip
              :color="Number(row.pendingAdvance) > 0 ? 'warning' : 'success'"
              size="small"
              label
            >
              {{ formatMoney(row.pendingAdvance) }}
            </VChip>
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
                v-if="$can('update', 'adv-scheduling')"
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
                v-if="$can('delete', 'adv-scheduling')"
                title="Delete"
                color="#FF4C51"
                @click="deleteSchedule(row)"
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
        md="8"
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
                  icon="tabler-calendar-event"
                  size="24"
                />
              </VAvatar>
            </template>
            <VCardTitle class="ps-3">
              {{ recordBeingEdited ? 'Edit Advance Scheduling' : 'Add Advance Scheduling' }}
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
              <VRow class="mt-2">
                <VCol
                  cols="12"
                  md="6"
                >
                  <AppTextField
                    :model-value="formatMoney(formReturnedAdvance)"
                    label="Already Returned"
                    readonly
                    density="comfortable"
                    persistent-hint
                    hint="Salary deductions and return vouchers"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="6"
                >
                  <AppTextField
                    :model-value="formatMoney(formPendingAdvance)"
                    label="Pending Advance"
                    readonly
                    density="comfortable"
                    color="warning"
                  />
                </VCol>
              </VRow>
              <VRow class="mt-4">
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.advAmtTaken"
                    :error-messages="precogErrors.advAmtTaken"
                    label="Advance Amount Taken"
                    type="number"
                    density="comfortable"
                    :rules="[requiredValidator]"
                    @update:model-value="validatePrecog('advAmtTaken')"
                    @blur="validatePrecog('advAmtTaken', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.advAmtTakenDate"
                    :error-messages="precogErrors.advAmtTakenDate"
                    label="Advance Taken Date"
                    type="date"
                    density="comfortable"
                    :rules="[requiredValidator]"
                    @update:model-value="validatePrecog('advAmtTakenDate')"
                    @blur="validatePrecog('advAmtTakenDate', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.returnAmtPerMonth"
                    :error-messages="precogErrors.returnAmtPerMonth"
                    label="Return Amount Per Month"
                    type="number"
                    density="comfortable"
                    :rules="[requiredValidator]"
                    @update:model-value="validatePrecog('returnAmtPerMonth')"
                    @blur="validatePrecog('returnAmtPerMonth', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="advanceMonth"
                    :error-messages="precogErrors.fromDate"
                    label="Advance From Month"
                    type="month"
                    density="comfortable"
                    :rules="[requiredValidator]"
                    @update:model-value="validatePrecog('fromDate')"
                    @blur="validatePrecog('fromDate', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.toDate"
                    :error-messages="precogErrors.toDate"
                    label="To Date"
                    type="date"
                    density="comfortable"
                    @update:model-value="validatePrecog('toDate')"
                    @blur="validatePrecog('toDate', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.revisedDate"
                    :error-messages="precogErrors.revisedDate"
                    label="Revised Date"
                    type="date"
                    density="comfortable"
                    @update:model-value="validatePrecog('revisedDate')"
                    @blur="validatePrecog('revisedDate', { immediate: true })"
                  />
                </VCol>
                <VCol cols="12">
                  <AppTextField
                    v-model="formModel.remark"
                    :error-messages="precogErrors.remark"
                    label="Remark"
                    density="comfortable"
                    @update:model-value="validatePrecog('remark')"
                    @blur="validatePrecog('remark', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppSelect
                    v-model="formModel.status"
                    label="Status"
                    :items="[{title:'Inactive',value:0},{title:'Active',value:1}]"
                    density="comfortable"
                  />
                </VCol>
              </VRow>

              <VDivider class="mt-6" />
              <div class="mt-4">
                <div class="text-subtitle-2 mb-2">
                  Previous advances for this employee
                  <span
                    v-if="historyLoading"
                    class="text-caption text-medium-emphasis"
                  >
                    (loading...)
                  </span>
                </div>
                <VDataTable
                  :headers="historyHeaders"
                  :items="advanceHistory"
                  density="compact"
                  hide-default-footer
                  no-data-text="No previous advances found."
                >
                  <template #item.fromDate="{ item }">
                    {{ item.fromDate ? String(item.fromDate).slice(0, 7) : '—' }}
                  </template>
                  <template #item.advAmtTaken="{ item }">
                    {{ formatMoney(item.advAmtTaken) }}
                  </template>
                  <template #item.returnAmtPerMonth="{ item }">
                    {{ formatMoney(item.returnAmtPerMonth) }}
                  </template>
                  <template #item.returnedAdvance="{ item }">
                    {{ formatMoney(item.returnedAdvance) }}
                  </template>
                  <template #item.pendingAdvance="{ item }">
                    {{ formatMoney(item.pendingAdvance) }}
                  </template>
                  <template #item.status="{ item }">
                    {{ item.status === 1 ? 'Active' : item.status === 0 ? 'Inactive' : 'Deleted' }}
                  </template>
                </VDataTable>
              </div>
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
