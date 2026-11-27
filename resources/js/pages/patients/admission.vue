<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import Swal from 'sweetalert2'
import { useToast } from '@/composables/useToast'
import { useUnsavedChangesGuard } from '@/composables/useUnsavedChangesGuard'

definePage({
  meta: {
    action: 'read',
    subject: 'patient-admission',
  },
})

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()
const fireSuccessAlert = text => toastSuccess(text)
const fireErrorAlert = text => toastError(text)

const { confirmLeave } = useUnsavedChangesGuard()

const columns = [
  { title: 'ID', key: 'admissionID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Patient', key: 'patientName', width: 180 },
  { title: 'Center', key: 'centerName', width: 140 },
  { title: 'Admission Date', key: 'admissionDate', width: 120 },
  { title: 'Status', key: 'status', align: 'center', width: 90, class: 'cimh-table__status-cell' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 110, class: 'cimh-table__actions-cell' },
]

const table = useDataTable({
  tableId: 'patient-admission',
  endpoint: '/patient-admissions',
  primaryKey: 'admissionID',
  defaultSort: { key: 'admissionID', order: 'desc' },
  sortColumns: {
    admissionID: 'admissionID',
    admissionDate: 'admissionDate',
    status: 'status',
  },
  columns,
  searchPlaceholder: 'Search Admission',
  reportTitle: 'Patient Admission Report',
  bulkDeleteNoun: 'admission',
})

const { refresh } = table

const viewMode = ref('list')
const isSaving = ref(false)
const recordBeingEdited = ref(null)

const patientOptions = ref([])
const centerOptions = ref([])
const doctorOptions = ref([])
const wardOptions = ref([])
const accomodationOptions = ref([])

const loadOptions = async () => {
  const safe = async url => { try { return await $api(url) } catch { return null } }

  const [pts, ctr, docs] = await Promise.all([
    safe('/patients?per_page=200'),
    safe('/centers'),
    safe('/doctors'),
  ])

  patientOptions.value = (pts?.data || []).map(p => ({ title: `${p.firstName || ''} ${p.middleName || ''} ${p.surname || ''}`.trim() || `Patient #${p.patientID}`, value: p.patientID }))
  centerOptions.value = (ctr?.centers || ctr?.data || []).map(c => ({ title: c.CenterName || c.centerName, value: c.CenterID || c.centerID || c.id }))
  doctorOptions.value = (docs?.doctors || docs?.data || []).map(d => ({ title: d.doctorName || d.DoctorName, value: d.doctorID || d.DoctorID || d.id }))

  // wards / accomodation types not yet exposed as endpoints; leave empty for now
}

onMounted(loadOptions)

const formModel = ref({
  patientID: null,
  centerID: null,
  empID: null,
  referedBy: null,
  doctorID: null,
  referenceCharges: 0,
  admissionDate: new Date().toISOString().slice(0, 10),
  dischargeDate: '',
  dateForDischarge: '',
  admissionStatus: 1,
  status: 1,
  movement: {
    centerID: null,
    wardID: null,
    accomodationTypeID: null,
    admissionMoveDate: new Date().toISOString().slice(0, 10),
    monthlyFees: 0,
    refundableDeposit: 0,
    nursingCharges: 0,
    admissionFees: 0,
    discMonthlyFees: 0,
    discRefundableDeposit: 0,
    discNursingCharges: 0,
    totalDiscount: 0,
    totalFees: 0,
    remarks: '',
  },
})

const {
  errors: precogErrors,
  validate: validatePrecog,
  clearErrors: clearPrecogErrors,
  setErrors: setPrecogErrors,
  cancelPending: cancelPrecog,
} = usePrecognitiveValidation({
  method: computed(() => (recordBeingEdited.value ? 'PUT' : 'POST')),
  url: computed(() => (recordBeingEdited.value ? `/patient-admissions/${recordBeingEdited.value.admissionID}` : '/patient-admissions')),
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
    patientID: null,
    centerID: null,
    empID: null,
    referedBy: null,
    doctorID: null,
    referenceCharges: 0,
    admissionDate: new Date().toISOString().slice(0, 10),
    dischargeDate: '',
    dateForDischarge: '',
    admissionStatus: 1,
    status: 1,
    movement: {
      centerID: null,
      wardID: null,
      accomodationTypeID: null,
      admissionMoveDate: new Date().toISOString().slice(0, 10),
      monthlyFees: 0,
      refundableDeposit: 0,
      nursingCharges: 0,
      admissionFees: 0,
      discMonthlyFees: 0,
      discRefundableDeposit: 0,
      discNursingCharges: 0,
      totalDiscount: 0,
      totalFees: 0,
      remarks: '',
    },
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
    const { admission } = await $api(`/patient-admissions/${row.admissionID}`)

    recordBeingEdited.value = admission
    formModel.value = {
      patientID: admission.patientID,
      centerID: admission.centerID,
      empID: admission.empID,
      referedBy: admission.referedBy,
      doctorID: admission.doctorID,
      referenceCharges: admission.referenceCharges,
      admissionDate: admission.admissionDate?.slice?.(0, 10) ?? admission.admissionDate,
      dischargeDate: admission.dischargeDate?.slice?.(0, 10) ?? admission.dischargeDate ?? '',
      dateForDischarge: admission.dateForDischarge?.slice?.(0, 10) ?? admission.dateForDischarge ?? '',
      admissionStatus: admission.admissionStatus,
      status: admission.status,
      movement: (admission.movements && admission.movements[0]) ? {
        movementID: admission.movements[0].movementID,
        centerID: admission.movements[0].centerID,
        wardID: admission.movements[0].wardID,
        accomodationTypeID: admission.movements[0].accomodationTypeID,
        admissionMoveDate: admission.movements[0].admissionMoveDate?.slice?.(0, 10) ?? admission.movements[0].admissionMoveDate,
        monthlyFees: admission.movements[0].monthlyFees,
        refundableDeposit: admission.movements[0].refundableDeposit,
        nursingCharges: admission.movements[0].nursingCharges,
        admissionFees: admission.movements[0].admissionFees,
        discMonthlyFees: admission.movements[0].discMonthlyFees,
        discRefundableDeposit: admission.movements[0].discRefundableDeposit,
        discNursingCharges: admission.movements[0].discNursingCharges,
        totalDiscount: admission.movements[0].totalDiscount,
        totalFees: admission.movements[0].totalFees,
        remarks: admission.movements[0].remarks,
      } : formModel.value.movement,
    }
    original.value = JSON.parse(JSON.stringify(formModel.value))
    version.value = admission.version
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
      await $api(`/patient-admissions/${recordBeingEdited.value.admissionID}`, { method: 'PUT', body })
      fireSuccessAlert('Admission updated successfully.')
    } else {
      await $api('/patient-admissions', { method: 'POST', body })
      fireSuccessAlert('Admission saved successfully.')
    }
    closeForm()
    await refresh()
  } catch (err) {
    setPrecogErrors(err?.response?._data?.errors || {})
    fireErrorAlert(err?.response?._data?.message || 'Unable to save admission.')
  } finally {
    isSaving.value = false
  }
}

const deleteAdmission = async row => {
  const { isConfirmed } = await Swal.fire({
    title: 'Are you sure?',
    text: `Delete admission #${row.admissionID}?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed) return
  try {
    await $api(`/patient-admissions/${row.admissionID}`, { method: 'DELETE' })
    fireSuccessAlert('Admission deleted.')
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
      :title="recordBeingEdited ? 'Edit Admission' : 'Add Admission'"
    />

    <VRow v-if="viewMode === 'list'">
      <VCol cols="12">
        <CimhDataTable
          :table="table"
          title="Patient Admission"
          subject="patient-admission"
          search-placeholder="Search Admission"
        >
          <template #toolbar-actions>
            <VBtn
              v-if="$can('create', 'patient-admission')"
              prepend-icon="tabler-plus"
              color="primary"
              @click="openAdd"
            >
              Add Admission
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
                v-if="$can('update', 'patient-admission')"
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
                v-if="$can('delete', 'patient-admission')"
                title="Delete"
                color="#FF4C51"
                @click="deleteAdmission(row)"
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
                  icon="tabler-bed"
                  size="24"
                />
              </VAvatar>
            </template>
            <VCardTitle class="ps-3">
              {{ recordBeingEdited ? 'Edit Admission' : 'Add Admission' }}
            </VCardTitle>
            <VCardSubtitle class="ps-3">
              Patient admission and movement details.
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
                  <AppTextField
                    v-model="formModel.admissionDate"
                    :error-messages="precogErrors.admissionDate"
                    label="Admission Date"
                    type="date"
                    density="comfortable"
                    :rules="[requiredValidator]"
                    @update:model-value="validatePrecog('admissionDate')"
                    @blur="validatePrecog('admissionDate', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.dischargeDate"
                    :error-messages="precogErrors.dischargeDate"
                    label="Discharge Date"
                    type="date"
                    density="comfortable"
                    @update:model-value="validatePrecog('dischargeDate')"
                    @blur="validatePrecog('dischargeDate', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.dateForDischarge"
                    :error-messages="precogErrors.dateForDischarge"
                    label="Date For Discharge"
                    type="date"
                    density="comfortable"
                    @update:model-value="validatePrecog('dateForDischarge')"
                    @blur="validatePrecog('dateForDischarge', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.referenceCharges"
                    :error-messages="precogErrors.referenceCharges"
                    label="Reference Charges"
                    type="number"
                    density="comfortable"
                    @update:model-value="validatePrecog('referenceCharges')"
                    @blur="validatePrecog('referenceCharges', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppSelect
                    v-model="formModel.doctorID"
                    :error-messages="precogErrors.doctorID"
                    label="Referred By Doctor"
                    :items="doctorOptions"
                    density="comfortable"
                    @update:model-value="validatePrecog('doctorID')"
                    @blur="validatePrecog('doctorID', { immediate: true })"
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

              <VDivider class="mt-6 mb-4" />
              <div class="text-subtitle-1 font-weight-medium mb-2">
                Movement Details
              </div>

              <VRow>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppSelect
                    v-model="formModel.movement.wardID"
                    label="Ward"
                    :items="wardOptions"
                    density="compact"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppSelect
                    v-model="formModel.movement.accomodationTypeID"
                    label="Accomodation Type"
                    :items="accomodationOptions"
                    density="compact"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.movement.admissionMoveDate"
                    label="Move Date"
                    type="date"
                    density="compact"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="3"
                >
                  <AppTextField
                    v-model="formModel.movement.monthlyFees"
                    label="Monthly Fees"
                    type="number"
                    density="compact"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="3"
                >
                  <AppTextField
                    v-model="formModel.movement.refundableDeposit"
                    label="Refundable Deposit"
                    type="number"
                    density="compact"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="3"
                >
                  <AppTextField
                    v-model="formModel.movement.nursingCharges"
                    label="Nursing Charges"
                    type="number"
                    density="compact"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="3"
                >
                  <AppTextField
                    v-model="formModel.movement.admissionFees"
                    label="Admission Fees"
                    type="number"
                    density="compact"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="3"
                >
                  <AppTextField
                    v-model="formModel.movement.discMonthlyFees"
                    label="Disc Monthly"
                    type="number"
                    density="compact"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="3"
                >
                  <AppTextField
                    v-model="formModel.movement.discRefundableDeposit"
                    label="Disc Refundable"
                    type="number"
                    density="compact"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="3"
                >
                  <AppTextField
                    v-model="formModel.movement.discNursingCharges"
                    label="Disc Nursing"
                    type="number"
                    density="compact"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="3"
                >
                  <AppTextField
                    v-model="formModel.movement.totalDiscount"
                    label="Total Discount"
                    type="number"
                    density="compact"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="3"
                >
                  <AppTextField
                    v-model="formModel.movement.totalFees"
                    label="Total Fees"
                    type="number"
                    density="compact"
                  />
                </VCol>
                <VCol cols="12">
                  <AppTextField
                    v-model="formModel.movement.remarks"
                    label="Remarks"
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
