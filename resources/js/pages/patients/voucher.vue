<script setup>
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'
import Swal from 'sweetalert2'
import { useToast } from '@/composables/useToast'
import { useUnsavedChangesGuard } from '@/composables/useUnsavedChangesGuard'

definePage({
  meta: {
    action: 'read',
    subject: 'patient-voucher',
  },
})

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()
const fireSuccessAlert = text => toastSuccess(text)
const fireErrorAlert = text => toastError(text)

const { confirmLeave } = useUnsavedChangesGuard()

const columns = [
  { title: 'ID', key: 'voucherMasterID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Voucher Date', key: 'voucherDate', width: 120 },
  { title: 'Patient', key: 'patientName', width: 180 },
  { title: 'Center', key: 'centerName', width: 140 },
  { title: 'Type', key: 'voucherTypeName', width: 140 },
  { title: 'Total Amount', key: 'TotalAmount', align: 'end', width: 110 },
  { title: 'Status', key: 'status', align: 'center', width: 90, class: 'cimh-table__status-cell' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 110, class: 'cimh-table__actions-cell' },
]

const table = useDataTable({
  tableId: 'patient-voucher',
  endpoint: '/patient-vouchers',
  primaryKey: 'voucherMasterID',
  defaultSort: { key: 'voucherMasterID', order: 'desc' },
  sortColumns: {
    voucherMasterID: 'voucherMasterID',
    voucherDate: 'voucherDate',
    status: 'status',
  },
  columns,
  filters: [
    { key: 'centerID', label: 'Center', type: 'select', param: 'centerID', options: () => centerOptions.value, accessor: row => row.centerID },
    { key: 'voucherTypeID', label: 'Voucher Type', type: 'select', param: 'voucherTypeID', options: () => voucherTypeOptions.value, accessor: row => row.voucherTypeID },
  ],
  searchPlaceholder: 'Search Voucher',
  reportTitle: 'Patient Voucher Report',
  bulkDeleteNoun: 'voucher',
})

const { refresh } = table

const viewMode = ref('list')
const isSaving = ref(false)
const recordBeingEdited = ref(null)

const patientOptions = ref([])
const centerOptions = ref([])
const voucherTypeOptions = ref([])
const particularOptions = ref([])

const loadOptions = async () => {
  try {
    const [pts, ctr, vts, parts] = await Promise.all([
      $api('/patients', { params: { 'per_page': 200 } }),
      $api('/centers'),
      $api('/vouchertypes'),
      $api('/voucherparticulars'),
    ])

    patientOptions.value = (pts?.data || []).map(p => ({ title: `${p.firstName || ''} ${p.middleName || ''} ${p.surname || ''}`.trim() || `Patient #${p.patientID}`, value: p.patientID }))
    centerOptions.value = (ctr?.centers || ctr?.data || []).map(c => ({ title: c.CenterName || c.centerName, value: c.CenterID || c.centerID || c.id }))
    voucherTypeOptions.value = (vts?.voucherTypes || vts?.data || []).map(v => ({ title: v.voucherTypeName || v.VoucherTypeName, value: v.voucherTypeID || v.VoucherTypeID || v.id }))
    particularOptions.value = (parts?.voucherParticulars || parts?.data || []).map(p => ({ title: p.voucherParticularName || p.VoucherParticularName, value: p.voucherParticularID || p.VoucherParticularID || p.id }))
  } catch (e) {
    fireErrorAlert('Unable to load lookup options.')
  }
}

onMounted(loadOptions)

const emptyDetail = () => ({ voucherParticularID: null, voucherNarration: '', voucherAmount: 0 })

const formModel = ref({
  centerID: null,
  voucherTypeID: null,
  voucherDate: new Date().toISOString().slice(0, 10),
  patientID: null,
  singleMultiVoucherFlag: 1,
  payReceiveFlag: 1,
  payReceiveAmt: 0,
  TotalAmount: 0,
  status: 1,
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
  url: computed(() => (recordBeingEdited.value ? `/patient-vouchers/${recordBeingEdited.value.voucherMasterID}` : '/patient-vouchers')),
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
    centerID: null,
    voucherTypeID: null,
    voucherDate: new Date().toISOString().slice(0, 10),
    patientID: null,
    singleMultiVoucherFlag: 1,
    payReceiveFlag: 1,
    payReceiveAmt: 0,
    TotalAmount: 0,
    status: 1,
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
    const { voucher } = await $api(`/patient-vouchers/${row.voucherMasterID}`)

    recordBeingEdited.value = voucher
    formModel.value = {
      centerID: voucher.centerID,
      voucherTypeID: voucher.voucherTypeID,
      voucherDate: voucher.voucherDate?.slice?.(0, 10) ?? voucher.voucherDate,
      patientID: voucher.patientID,
      singleMultiVoucherFlag: voucher.singleMultiVoucherFlag,
      payReceiveFlag: voucher.payReceiveFlag,
      payReceiveAmt: voucher.payReceiveAmt,
      TotalAmount: voucher.TotalAmount,
      status: voucher.status,
      details: (voucher.details || []).map(d => ({
        voucherDetailID: d.voucherDetailID,
        voucherParticularID: d.voucherParticularID,
        voucherNarration: d.voucherNarration,
        voucherAmount: d.voucherAmount,
      })),
    }
    if (!formModel.value.details.length) formModel.value.details = [emptyDetail()]
    original.value = JSON.parse(JSON.stringify(formModel.value))
    version.value = voucher.version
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
      await $api(`/patient-vouchers/${recordBeingEdited.value.voucherMasterID}`, { method: 'PUT', body })
      fireSuccessAlert('Voucher updated successfully.')
    } else {
      await $api('/patient-vouchers', { method: 'POST', body })
      fireSuccessAlert('Voucher saved successfully.')
    }
    closeForm()
    await refresh()
  } catch (err) {
    setPrecogErrors(err?.response?._data?.errors || {})
    fireErrorAlert(err?.response?._data?.message || 'Unable to save voucher.')
  } finally {
    isSaving.value = false
  }
}

const deleteVoucher = async row => {
  const { isConfirmed } = await Swal.fire({
    title: 'Are you sure?',
    text: `Delete voucher #${row.voucherMasterID}?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed) return
  try {
    await $api(`/patient-vouchers/${row.voucherMasterID}`, { method: 'DELETE' })
    fireSuccessAlert('Voucher deleted.')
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
      :title="recordBeingEdited ? 'Edit Voucher' : 'Add Voucher'"
    />

    <VRow v-if="viewMode === 'list'">
      <VCol cols="12">
        <CimhDataTable
          :table="table"
          title="Patient Voucher"
          subject="patient-voucher"
          search-placeholder="Search Voucher"
        >
          <template #toolbar-actions>
            <VBtn
              v-if="$can('create', 'patient-voucher')"
              prepend-icon="tabler-plus"
              color="primary"
              @click="openAdd"
            >
              Add Voucher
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
                v-if="$can('update', 'patient-voucher')"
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
                v-if="$can('delete', 'patient-voucher')"
                title="Delete"
                color="#FF4C51"
                @click="deleteVoucher(row)"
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
                  icon="tabler-receipt"
                  size="24"
                />
              </VAvatar>
            </template>
            <VCardTitle class="ps-3">
              {{ recordBeingEdited ? 'Edit Voucher' : 'Add Voucher' }}
            </VCardTitle>
            <VCardSubtitle class="ps-3">
              Voucher header and detail lines.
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
                    v-model="formModel.voucherTypeID"
                    :error-messages="precogErrors.voucherTypeID"
                    label="Voucher Type"
                    :items="voucherTypeOptions"
                    density="comfortable"
                    :rules="[requiredValidator]"
                    @update:model-value="validatePrecog('voucherTypeID')"
                    @blur="validatePrecog('voucherTypeID', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.voucherDate"
                    :error-messages="precogErrors.voucherDate"
                    label="Voucher Date"
                    type="date"
                    density="comfortable"
                    :rules="[requiredValidator]"
                    @update:model-value="validatePrecog('voucherDate')"
                    @blur="validatePrecog('voucherDate', { immediate: true })"
                  />
                </VCol>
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
                    @update:model-value="validatePrecog('patientID')"
                    @blur="validatePrecog('patientID', { immediate: true })"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <AppTextField
                    v-model="formModel.TotalAmount"
                    :error-messages="precogErrors.TotalAmount"
                    label="Total Amount"
                    type="number"
                    density="comfortable"
                    @update:model-value="validatePrecog('TotalAmount')"
                    @blur="validatePrecog('TotalAmount', { immediate: true })"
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
                Voucher Details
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
                    md="5"
                  >
                    <AppSelect
                      v-model="row.voucherParticularID"
                      label="Particular"
                      :items="particularOptions"
                      density="compact"
                      :rules="[requiredValidator]"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="4"
                  >
                    <AppTextField
                      v-model="row.voucherNarration"
                      label="Narration"
                      density="compact"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="2"
                  >
                    <AppTextField
                      v-model="row.voucherAmount"
                      label="Amount"
                      type="number"
                      density="compact"
                      :rules="[requiredValidator]"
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
                Add Detail Row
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
