<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import Swal from 'sweetalert2'
import { useToast } from '@/composables/useToast'
import { useUnsavedChangesGuard } from '@/composables/useUnsavedChangesGuard'

definePage({
  meta: {
    action: 'read',
    subject: 'patient-discharge-summary',
  },
})

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()
const fireSuccessAlert = text => toastSuccess(text)
const fireErrorAlert = text => toastError(text)

const { confirmLeave } = useUnsavedChangesGuard()

const columns = [
  { title: 'ID', key: 'dischargeSummaryID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Patient', key: 'patientName', width: 180 },
  { title: 'Admission ID', key: 'admissionID', width: 90 },
  { title: 'Discharge Date', key: 'dischargeSummaryDate', width: 120 },
  { title: 'Status', key: 'status', align: 'center', width: 90, class: 'cimh-table__status-cell' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 130, class: 'cimh-table__actions-cell' },
]

const table = useDataTable({
  tableId: 'patient-discharge-summary',
  endpoint: '/patient-discharge-summaries',
  primaryKey: 'dischargeSummaryID',
  defaultSort: { key: 'dischargeSummaryID', order: 'desc' },
  sortColumns: {
    dischargeSummaryID: 'dischargeSummaryID',
    dischargeSummaryDate: 'dischargeSummaryDate',
    status: 'status',
  },
  columns,
  searchPlaceholder: 'Search Discharge Summary',
  reportTitle: 'Discharge Summary Report',
  bulkDeleteNoun: 'discharge summary',
})

const { refresh } = table

const viewMode = ref('list')
const isSaving = ref(false)
const recordBeingEdited = ref(null)

const patientOptions = ref([])
const doctorOptions = ref([])
const empOptions = ref([])

const loadOptions = async () => {
  try {
    const [pts, docs, emps] = await Promise.all([
      $api('/patients', { params: { 'per_page': 200 } }),
      $api('/doctors'),
      $api('/employees'),
    ])

    patientOptions.value = (pts?.data || []).map(p => ({ title: `${p.firstName || ''} ${p.middleName || ''} ${p.surname || ''}`.trim() || `Patient #${p.patientID}`, value: p.patientID }))
    doctorOptions.value = (docs?.doctors || docs?.data || []).map(d => ({ title: d.doctorName || d.DoctorName, value: d.doctorID || d.DoctorID || d.id }))
    empOptions.value = (emps?.employees || emps?.data || []).map(e => ({ title: `${e.empFirstName || ''} ${e.empLastName || ''}`.trim() || `Emp #${e.empID}`, value: e.empID || e.EmpID || e.id }))
  } catch (e) {
    fireErrorAlert('Unable to load lookup options.')
  }
}

onMounted(loadOptions)

const formModel = ref({
  admissionID: null,
  patientID: null,
  RegNo: '',
  admdate: '',
  admTime: '',
  dischargeSummaryDate: new Date().toISOString().slice(0, 10),
  dischargeTime: '',
  consultant: null,
  empID: null,
  patientAge: null,
  symptoms: '',
  finalDiagnosis: '',
  treatmentGiven: '',
  responseTowardsTreatment: '',
  axis1: '',
  axis2: '',
  axis3: '',
  axis4: '',
  axis5: '',
  rxGiven: '',
  conditionAtTimeOfDcharge: '',
  adviceOfDcharge: '',
  investigationReports: '',
  drReference: '',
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
  url: computed(() => (recordBeingEdited.value ? `/patient-discharge-summaries/${recordBeingEdited.value.dischargeSummaryID}` : '/patient-discharge-summaries')),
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
    admissionID: null,
    patientID: null,
    RegNo: '',
    admdate: '',
    admTime: '',
    dischargeSummaryDate: new Date().toISOString().slice(0, 10),
    dischargeTime: '',
    consultant: null,
    empID: null,
    patientAge: null,
    symptoms: '',
    finalDiagnosis: '',
    treatmentGiven: '',
    responseTowardsTreatment: '',
    axis1: '',
    axis2: '',
    axis3: '',
    axis4: '',
    axis5: '',
    rxGiven: '',
    conditionAtTimeOfDcharge: '',
    adviceOfDcharge: '',
    investigationReports: '',
    drReference: '',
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
    const { summary } = await $api(`/patient-discharge-summaries/${row.dischargeSummaryID}`)

    recordBeingEdited.value = summary
    formModel.value = {
      admissionID: summary.admissionID,
      patientID: summary.patientID,
      RegNo: summary.RegNo,
      admdate: summary.admdate?.slice?.(0, 10) ?? summary.admdate ?? '',
      admTime: summary.admTime ?? '',
      dischargeSummaryDate: summary.dischargeSummaryDate?.slice?.(0, 10) ?? summary.dischargeSummaryDate,
      dischargeTime: summary.dischargeTime ?? '',
      consultant: summary.consultant,
      empID: summary.empID,
      patientAge: summary.patientAge,
      symptoms: summary.symptoms,
      finalDiagnosis: summary.finalDiagnosis,
      treatmentGiven: summary.treatmentGiven,
      responseTowardsTreatment: summary.responseTowardsTreatment,
      axis1: summary.axis1,
      axis2: summary.axis2,
      axis3: summary.axis3,
      axis4: summary.axis4,
      axis5: summary.axis5,
      rxGiven: summary.rxGiven,
      conditionAtTimeOfDcharge: summary.conditionAtTimeOfDcharge,
      adviceOfDcharge: summary.adviceOfDcharge,
      investigationReports: summary.investigationReports,
      drReference: summary.drReference,
      status: summary.status,
    }
    original.value = JSON.parse(JSON.stringify(formModel.value))
    version.value = summary.version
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
      await $api(`/patient-discharge-summaries/${recordBeingEdited.value.dischargeSummaryID}`, { method: 'PUT', body })
      fireSuccessAlert('Discharge summary updated successfully.')
    } else {
      await $api('/patient-discharge-summaries', { method: 'POST', body })
      fireSuccessAlert('Discharge summary saved successfully.')
    }
    closeForm()
    await refresh()
  } catch (err) {
    setPrecogErrors(err?.response?._data?.errors || {})
    fireErrorAlert(err?.response?._data?.message || 'Unable to save discharge summary.')
  } finally {
    isSaving.value = false
  }
}

const deleteSummary = async row => {
  const { isConfirmed } = await Swal.fire({
    title: 'Are you sure?',
    text: `Delete discharge summary #${row.dischargeSummaryID}?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed) return
  try {
    await $api(`/patient-discharge-summaries/${row.dischargeSummaryID}`, { method: 'DELETE' })
    fireSuccessAlert('Discharge summary deleted.')
    await refresh()
  } catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete.')
  }
}

const downloadPdf = row => {
  window.open(`/api/patient-discharge-summaries/${row.dischargeSummaryID}/pdf`, '_blank')
}

const statusLabel = v => (v === 1 ? 'Active' : v === 0 ? 'Inactive' : 'Deleted')
</script>

<template>
  <div>
    <PageTitle
      v-if="viewMode === 'form'"
      :title="recordBeingEdited ? 'Edit Discharge Summary' : 'Add Discharge Summary'"
    />

    <VRow v-if="viewMode === 'list'">
      <VCol cols="12">
        <CimhDataTable
          :table="table"
          title="Patient Discharge Summary"
          subject="patient-discharge-summary"
          search-placeholder="Search Discharge Summary"
        >
          <template #toolbar-actions>
            <VBtn
              v-if="$can('create', 'patient-discharge-summary')"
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
                v-if="$can('update', 'patient-discharge-summary')"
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
                title="Download PDF"
                color="#28C76F"
                @click="downloadPdf(row)"
              >
                <VIcon
                  size="22"
                  icon="tabler-file-type-pdf"
                />
              </IconBtn>
              <IconBtn
                v-if="$can('delete', 'patient-discharge-summary')"
                title="Delete"
                color="#FF4C51"
                @click="deleteSummary(row)"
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
                  icon="tabler-file-text"
                  size="24"
                />
              </VAvatar>
            </template>
            <VCardTitle class="ps-3">
              {{ recordBeingEdited ? 'Edit Discharge Summary' : 'Add Discharge Summary' }}
            </VCardTitle>
            <VCardSubtitle class="ps-3">
              Discharge summary details.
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
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.admissionID"
                    :error-messages="precogErrors.admissionID"
                    label="Admission ID"
                    type="number"
                    density="comfortable"
                    :rules="[requiredValidator]"
                    @update:model-value="validatePrecog('admissionID')"
                    @blur="validatePrecog('admissionID', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.RegNo"
                    :error-messages="precogErrors.RegNo"
                    label="Reg No"
                    density="comfortable"
                    @update:model-value="validatePrecog('RegNo')"
                    @blur="validatePrecog('RegNo', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.admdate"
                    :error-messages="precogErrors.admdate"
                    label="Admission Date"
                    type="date"
                    density="comfortable"
                    @update:model-value="validatePrecog('admdate')"
                    @blur="validatePrecog('admdate', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.admTime"
                    :error-messages="precogErrors.admTime"
                    label="Admission Time"
                    density="comfortable"
                    @update:model-value="validatePrecog('admTime')"
                    @blur="validatePrecog('admTime', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.dischargeSummaryDate"
                    :error-messages="precogErrors.dischargeSummaryDate"
                    label="Discharge Date"
                    type="date"
                    density="comfortable"
                    :rules="[requiredValidator]"
                    @update:model-value="validatePrecog('dischargeSummaryDate')"
                    @blur="validatePrecog('dischargeSummaryDate', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.dischargeTime"
                    :error-messages="precogErrors.dischargeTime"
                    label="Discharge Time"
                    density="comfortable"
                    @update:model-value="validatePrecog('dischargeTime')"
                    @blur="validatePrecog('dischargeTime', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppSelect
                    v-model="formModel.consultant"
                    :error-messages="precogErrors.consultant"
                    label="Consultant"
                    :items="doctorOptions"
                    density="comfortable"
                    @update:model-value="validatePrecog('consultant')"
                    @blur="validatePrecog('consultant', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppSelect
                    v-model="formModel.empID"
                    :error-messages="precogErrors.empID"
                    label="Employee"
                    :items="empOptions"
                    density="comfortable"
                    @update:model-value="validatePrecog('empID')"
                    @blur="validatePrecog('empID', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.patientAge"
                    :error-messages="precogErrors.patientAge"
                    label="Patient Age"
                    type="number"
                    density="comfortable"
                    @update:model-value="validatePrecog('patientAge')"
                    @blur="validatePrecog('patientAge', { immediate: true })"
                  />
                </VCol>
                <VCol cols="12">
                  <AppTextField
                    v-model="formModel.symptoms"
                    :error-messages="precogErrors.symptoms"
                    label="Symptoms"
                    density="comfortable"
                    @update:model-value="validatePrecog('symptoms')"
                    @blur="validatePrecog('symptoms', { immediate: true })"
                  />
                </VCol>
                <VCol cols="12">
                  <AppTextField
                    v-model="formModel.finalDiagnosis"
                    :error-messages="precogErrors.finalDiagnosis"
                    label="Final Diagnosis"
                    density="comfortable"
                    @update:model-value="validatePrecog('finalDiagnosis')"
                    @blur="validatePrecog('finalDiagnosis', { immediate: true })"
                  />
                </VCol>
                <VCol cols="12">
                  <AppTextField
                    v-model="formModel.treatmentGiven"
                    :error-messages="precogErrors.treatmentGiven"
                    label="Treatment Given"
                    density="comfortable"
                    @update:model-value="validatePrecog('treatmentGiven')"
                    @blur="validatePrecog('treatmentGiven', { immediate: true })"
                  />
                </VCol>
                <VCol cols="12">
                  <AppTextField
                    v-model="formModel.responseTowardsTreatment"
                    :error-messages="precogErrors.responseTowardsTreatment"
                    label="Response Towards Treatment"
                    density="comfortable"
                    @update:model-value="validatePrecog('responseTowardsTreatment')"
                    @blur="validatePrecog('responseTowardsTreatment', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="6"
                >
                  <AppTextField
                    v-model="formModel.axis1"
                    :error-messages="precogErrors.axis1"
                    label="Axis 1"
                    density="comfortable"
                    @update:model-value="validatePrecog('axis1')"
                    @blur="validatePrecog('axis1', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="6"
                >
                  <AppTextField
                    v-model="formModel.axis2"
                    :error-messages="precogErrors.axis2"
                    label="Axis 2"
                    density="comfortable"
                    @update:model-value="validatePrecog('axis2')"
                    @blur="validatePrecog('axis2', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="6"
                >
                  <AppTextField
                    v-model="formModel.axis3"
                    :error-messages="precogErrors.axis3"
                    label="Axis 3"
                    density="comfortable"
                    @update:model-value="validatePrecog('axis3')"
                    @blur="validatePrecog('axis3', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="6"
                >
                  <AppTextField
                    v-model="formModel.axis4"
                    :error-messages="precogErrors.axis4"
                    label="Axis 4"
                    density="comfortable"
                    @update:model-value="validatePrecog('axis4')"
                    @blur="validatePrecog('axis4', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="6"
                >
                  <AppTextField
                    v-model="formModel.axis5"
                    :error-messages="precogErrors.axis5"
                    label="Axis 5"
                    density="comfortable"
                    @update:model-value="validatePrecog('axis5')"
                    @blur="validatePrecog('axis5', { immediate: true })"
                  />
                </VCol>
                <VCol cols="12">
                  <AppTextField
                    v-model="formModel.rxGiven"
                    :error-messages="precogErrors.rxGiven"
                    label="Rx Given"
                    density="comfortable"
                    @update:model-value="validatePrecog('rxGiven')"
                    @blur="validatePrecog('rxGiven', { immediate: true })"
                  />
                </VCol>
                <VCol cols="12">
                  <AppTextField
                    v-model="formModel.conditionAtTimeOfDcharge"
                    :error-messages="precogErrors.conditionAtTimeOfDcharge"
                    label="Condition at Discharge"
                    density="comfortable"
                    @update:model-value="validatePrecog('conditionAtTimeOfDcharge')"
                    @blur="validatePrecog('conditionAtTimeOfDcharge', { immediate: true })"
                  />
                </VCol>
                <VCol cols="12">
                  <AppTextField
                    v-model="formModel.adviceOfDcharge"
                    :error-messages="precogErrors.adviceOfDcharge"
                    label="Advice on Discharge"
                    density="comfortable"
                    @update:model-value="validatePrecog('adviceOfDcharge')"
                    @blur="validatePrecog('adviceOfDcharge', { immediate: true })"
                  />
                </VCol>
                <VCol cols="12">
                  <AppTextField
                    v-model="formModel.investigationReports"
                    :error-messages="precogErrors.investigationReports"
                    label="Investigation Reports"
                    density="comfortable"
                    @update:model-value="validatePrecog('investigationReports')"
                    @blur="validatePrecog('investigationReports', { immediate: true })"
                  />
                </VCol>
                <VCol cols="12">
                  <AppTextField
                    v-model="formModel.drReference"
                    :error-messages="precogErrors.drReference"
                    label="Dr Reference"
                    density="comfortable"
                    @update:model-value="validatePrecog('drReference')"
                    @blur="validatePrecog('drReference', { immediate: true })"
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
