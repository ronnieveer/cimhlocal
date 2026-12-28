<script setup>
import { useToast } from '@/composables/useToast'
import { formatTableCellText } from '@/utils/textCase'
import Swal from 'sweetalert2'

definePage({
  meta: {
    action: 'read',
    subject: 'patients-master',
  },
})

const usersList = useUserFilterOptions()

const columns = [
  { title: '#', key: '__select', sortable: false },
  { title: 'ID', key: 'patientID', width: '7%', class: 'cimh-table__cell-fixed' },
  { title: 'Patient Name', key: 'patientName' },
  { title: 'Center', key: 'centerName' },
  { title: 'Relative Name', key: 'relativeName' },
  { title: 'Relation', key: 'relationName' },
  { title: 'Contact Nos', key: 'contactNos' },
  { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110, class: 'cimh-table__user-cell', minWidth: '100px', maxWidth: '130px' },
  { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell', minWidth: '100px', maxWidth: '130px' },
]

const table = useDataTable({
  tableId: 'patients-master',
  endpoint: '/patients',
  primaryKey: 'patientID',
  defaultSort: { key: 'patientID', order: 'desc' },
  sortColumns: {
    patientID: 'patientID',
    registrationNo: 'registrationNo',
    firstName: 'firstName',
    surname: 'surname',
    patientGender: 'patientGender',
    currentCity: 'currentCity',
    status: 'status',
    modifiedUser: 'modifiedUser',
  },
  columns,
  filters: [
    { key: 'patientID', label: 'ID', type: 'text', opParam: 'patientIDOp' },
    { key: 'patientName', label: 'Patient Name', type: 'text', opParam: 'patientNameOp', accessor: row => `${row.firstName ?? ''} ${row.middleName ?? ''} ${row.surname ?? ''}`.trim() },
    { key: 'center', label: 'Center', type: 'multiSelect', param: 'AccountCenterID', options: () => centers.value, accessor: row => row.AccountCenterID },
    { key: 'modifiedBy', label: 'User', type: 'multiSelect', param: 'modifiedUser', options: () => usersList.value, accessor: row => row.modifiedUser },
  ],
  searchPlaceholder: 'Search Patient',
  reportTitle: 'Patient Details Report',
  selectedReportTitle: 'Patient Details - Selected Records Report',
  bulkDeleteNoun: 'patient',
})

const { refresh } = table

const centers = ref([])
const titlePrefixes = ref([])
const countries = ref([])
const states = ref([])
const cities = ref([])
const bloodGroups = ref([])
const educationTypes = ref([])
const relations = ref([])
const contactTypes = ref([])

const toOptions = (list, titleKey, valueKey) => (Array.isArray(list) ? list : [])
  .filter(item => Number(item.status ?? 1) === 1)
  .map(item => ({ title: String(item[titleKey] ?? ''), value: item[valueKey] }))

onMounted(async () => {
  try {
    const payload = await $api('/patients/dependencies')

    centers.value = toOptions(payload.centers, 'centerName', 'centerID')
    titlePrefixes.value = toOptions(payload.titlePrefixes, 'titleName', 'titleID')
    countries.value = toOptions(payload.countries, 'countryName', 'countryID')
    states.value = toOptions(payload.states, 'stateName', 'stateID')
    cities.value = toOptions(payload.cities, 'cityName', 'cityID')
    bloodGroups.value = toOptions(payload.bloodGroups, 'bloodGroupName', 'bloodGroupID')
    educationTypes.value = toOptions(payload.educationTypes, 'educationTypeName', 'educationTypeID')
    relations.value = toOptions(payload.relations, 'relationName', 'relationID')
    contactTypes.value = toOptions(payload.contactTypes, 'contactType', 'contactTypeID')
  } catch {
    // dropdowns stay empty on failure
  }
})

const viewMode = ref('list')
const isSavingPatient = ref(false)
const patientBeingEdited = ref(null)
const patientFormRef = ref(null)
const patientSubmitKey = ref('')
const patientOriginal = ref(null)
const patientVersion = ref(null)
const activeTab = ref('personal')

const newFamily = () => ({ patientFamilyDetailID: null, titlePrefix1: '', personName: '', contactNo: '', contactNo1: '', contactPriority: 0, famRelationID: null, famAddress: '', famCity: '', famPincode: null, famState: '', famCountry: '', famMobileNo: '', famPhoneResi: '', famPhoneOffice: '', famEmailID: '', famFirstName: '', famFatherName: '', famSurname: '', famContactType1: null, famContactNo1: null, famContactType2: null, famContactNo2: null })
const newPsychiatric = () => ({ psychiatricDetailID: null, doctorName: '', durationOfIllness: 0, monthYear: 0, currentSymptoms: '', diagnosis: '', examinedDate: '', examinedTime: '', AMPM: 0, psyDataRemarks: '' })
const newNominee = () => ({ nomineeDetailsID: null, nomineeName: '', relationID: null, nomineeAddress: '', nomineeMobNo: null, nomineePriority: 0, status: 1 })

const form = reactive({
  patientID: null,
  AccountCenterID: null,
  registrationNo: '',
  srno: '',
  hospNo: '',
  firstAdmissionDate: '',
  titlePrefix: '',
  firstName: '',
  middleName: '',
  surname: '',
  patientDOB: '',
  patientAge: null,
  patientGender: 'Male',
  patientMarritalStatus: '',
  currentCountry: 'India',
  currentState: '',
  currentCity: '',
  patientBloodGroup: '',
  permanentAddress: '',
  currentAddress: '',
  permanentPincode: '',
  currentPincode: '',
  permanentContactType1: null,
  permanentContact1: '',
  permanentContactType2: null,
  permanentContact2: '',
  patientEmailID: '',
  contactMethod: 0,
  patientEduQualification: null,
  patientOccupation: '',
  patientFlag: 0,
  flagRemarks: '',
  status: 1,
  version: null,
  family: [],
  psychiatric: [],
  nominee: [],
})

const { success: toastSuccess, error: toastError } = useToast()
const fireSuccessAlert = text => toastSuccess(text)
const fireErrorAlert = text => toastError(text)

const resetForm = () => {
  form.patientID = null
  form.AccountCenterID = null
  form.registrationNo = ''
  form.srno = ''
  form.hospNo = ''
  form.firstAdmissionDate = ''
  form.titlePrefix = ''
  form.firstName = ''
  form.middleName = ''
  form.surname = ''
  form.patientDOB = ''
  form.patientAge = null
  form.patientGender = 'Male'
  form.patientMarritalStatus = ''
  form.currentCountry = 'India'
  form.currentState = ''
  form.currentCity = ''
  form.patientBloodGroup = ''
  form.permanentAddress = ''
  form.currentAddress = ''
  form.permanentPincode = ''
  form.currentPincode = ''
  form.permanentContactType1 = null
  form.permanentContact1 = ''
  form.permanentContactType2 = null
  form.permanentContact2 = ''
  form.patientEmailID = ''
  form.contactMethod = 0
  form.patientEduQualification = null
  form.patientOccupation = ''
  form.patientFlag = 0
  form.flagRemarks = ''
  form.status = 1
  form.version = null
  form.family = []
  form.psychiatric = []
  form.nominee = []
  patientBeingEdited.value = null
  patientOriginal.value = null
  patientVersion.value = null
  activeTab.value = 'personal'
}

const openAddView = () => {
  resetForm()
  patientSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  viewMode.value = 'form'
}

const openEditView = async patient => {
  try {
    const { patient: fresh } = await $api(`/patients/${patient.patientID}`)

    patientBeingEdited.value = fresh
    form.patientID = fresh.patientID
    form.AccountCenterID = fresh.AccountCenterID
    form.registrationNo = fresh.registrationNo ?? ''
    form.srno = fresh.srno ?? ''
    form.hospNo = fresh.hospNo ?? ''
    form.firstAdmissionDate = fresh.firstAdmissionDate ?? ''
    form.titlePrefix = fresh.titlePrefix ?? ''
    form.firstName = fresh.firstName ?? ''
    form.middleName = fresh.middleName ?? ''
    form.surname = fresh.surname ?? ''
    form.patientDOB = fresh.patientDOB ?? ''
    form.patientAge = fresh.patientAge
    form.patientGender = fresh.patientGender ?? 'Male'
    form.patientMarritalStatus = fresh.patientMarritalStatus ?? ''
    form.currentCountry = fresh.currentCountry ?? 'India'
    form.currentState = fresh.currentState ?? ''
    form.currentCity = fresh.currentCity ?? ''
    form.patientBloodGroup = fresh.patientBloodGroup ?? ''
    form.permanentAddress = fresh.permanentAddress ?? ''
    form.currentAddress = fresh.currentAddress ?? ''
    form.permanentPincode = fresh.permanentPincode ?? ''
    form.currentPincode = fresh.currentPincode ?? ''
    form.permanentContactType1 = fresh.permanentContactType1
    form.permanentContact1 = fresh.permanentContact1 ?? ''
    form.permanentContactType2 = fresh.permanentContactType2
    form.permanentContact2 = fresh.permanentContact2 ?? ''
    form.patientEmailID = fresh.patientEmailID ?? ''
    form.contactMethod = fresh.contactMethod ?? 0
    form.patientEduQualification = fresh.patientEduQualification
    form.patientOccupation = fresh.patientOccupation ?? ''
    form.patientFlag = fresh.patientFlag ?? 0
    form.flagRemarks = fresh.flagRemarks ?? ''
    form.status = fresh.status ?? 1
    form.version = fresh.version
    form.family = (fresh.familyDetails || []).map(row => ({ ...newFamily(), ...row, patientFamilyDetailID: row.patientFamilyDetailID }))
    form.psychiatric = (fresh.psychiatricDetails || []).map(row => ({ ...newPsychiatric(), ...row, psychiatricDetailID: row.psychiatricDetailID }))
    form.nominee = (fresh.nomineeDetails || []).map(row => ({ ...newNominee(), ...row, nomineeDetailsID: row.nomineeDetailsID }))
    patientOriginal.value = { firstName: form.firstName, surname: form.surname }
    patientVersion.value = fresh.version
  } catch {
    fireErrorAlert('Unable to load the patient. Please try again.')

    return
  }

  patientSubmitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  viewMode.value = 'form'
}

const savePatient = async () => {
  const { valid } = await patientFormRef.value?.validate()
  if (!valid) return

  isSavingPatient.value = true
  try {
    const payload = {
      AccountCenterID: form.AccountCenterID,
      registrationNo: form.registrationNo,
      srno: form.srno,
      hospNo: form.hospNo,
      firstAdmissionDate: form.firstAdmissionDate || null,
      titlePrefix: form.titlePrefix,
      firstName: form.firstName,
      middleName: form.middleName,
      surname: form.surname,
      patientDOB: form.patientDOB || null,
      patientAge: form.patientAge,
      patientGender: form.patientGender,
      patientMarritalStatus: form.patientMarritalStatus,
      currentCountry: form.currentCountry,
      currentState: form.currentState,
      currentCity: form.currentCity,
      patientBloodGroup: form.patientBloodGroup,
      permanentAddress: form.permanentAddress,
      currentAddress: form.currentAddress,
      permanentPincode: form.permanentPincode,
      currentPincode: form.currentPincode,
      permanentContactType1: form.permanentContactType1,
      permanentContact1: form.permanentContact1,
      permanentContactType2: form.permanentContactType2,
      permanentContact2: form.permanentContact2,
      patientEmailID: form.patientEmailID,
      contactMethod: form.contactMethod,
      patientEduQualification: form.patientEduQualification,
      patientOccupation: form.patientOccupation,
      patientFlag: form.patientFlag,
      flagRemarks: form.flagRemarks,
      status: form.status,
    }

    let patientID = form.patientID
    if (patientBeingEdited.value) {
      payload.version = form.version
      await $api(`/patients/${patientID}`, { method: 'PUT', body: payload })
    } else {
      const created = await $api('/patients', { method: 'POST', body: payload })

      patientID = created.patient.patientID
      form.patientID = patientID
    }

    if (form.family.length) {
      await $api(`/patients/${patientID}/family`, { method: 'POST', body: { family: form.family } })
    }
    if (form.psychiatric.length) {
      await $api(`/patients/${patientID}/psychiatric`, { method: 'POST', body: { psychiatric: form.psychiatric } })
    }
    if (form.nominee.length) {
      await $api(`/patients/${patientID}/nominee`, { method: 'POST', body: { nominee: form.nominee } })
    }

    fireSuccessAlert(patientBeingEdited.value ? 'Patient updated successfully.' : 'Patient created successfully.')
    viewMode.value = 'list'
    await refresh()
  } catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to save patient.')
  } finally {
    isSavingPatient.value = false
  }
}

const deletePatient = async patient => {
  const { isConfirmed } = await Swal.fire({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete patient "${patient.firstName} ${patient.surname}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed) return

  try {
    await $api(`/patients/${patient.patientID}`, { method: 'DELETE' })
    fireSuccessAlert('Patient deleted successfully.')
    await refresh()
  } catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete patient.')
  }
}

const addFamilyRow = () => form.family.push(newFamily())
const removeFamilyRow = index => form.family.splice(index, 1)
const addPsychiatricRow = () => form.psychiatric.push(newPsychiatric())
const removePsychiatricRow = index => form.psychiatric.splice(index, 1)
const addNomineeRow = () => form.nominee.push(newNominee())
const removeNomineeRow = index => form.nominee.splice(index, 1)

const copyPermanentAddress = () => {
  form.currentAddress = form.permanentAddress
  form.currentPincode = form.permanentPincode
}

const goBackToList = () => {
  viewMode.value = 'list'
}
</script>

<template>
  <VRow v-if="viewMode === 'list'">
    <VCol cols="12">
      <CimhDataTable
        :table="table"
        title="Patient Details"
        subject="patients-master"
        search-placeholder="Search Patient"
      >
        <template #toolbar-actions>
          <VTooltip
            v-if="$can('create', 'patients-master')"
            location="top"
            open-delay="0"
          >
            <template #activator="{ props: tooltipProps }">
              <VBtn
                v-bind="tooltipProps"
                prepend-icon="tabler-plus"
                color="primary"
                @click="openAddView"
              >
                Add Patient
              </VBtn>
            </template>
            <span>Add Patient</span>
          </VTooltip>
        </template>

        <template #cell-patientName="{ row }">
          {{ formatTableCellText(`${row.titlePrefix ?? ''} ${row.firstName ?? ''} ${row.middleName ?? ''} ${row.surname ?? ''}`.trim()) }}
        </template>

        <template #cell-centerName="{ row }">
          {{ formatTableCellText(row.center?.centerName ?? '') }}
        </template>

        <template #cell-relativeName="{ row }">
          {{ formatTableCellText(row.familyDetails?.[0]?.personName ?? '') }}
        </template>

        <template #cell-relationName="{ row }">
          {{ formatTableCellText(row.familyDetails?.[0]?.relation?.relationName ?? '') }}
        </template>

        <template #cell-contactNos="{ row }">
          {{ [row.familyDetails?.[0]?.contactNo, row.familyDetails?.[0]?.contactNo1, row.familyDetails?.[0]?.famMobileNo].filter(Boolean).join(', ') }}
        </template>

        <template #cell-actions="{ row }">
          <div class="d-flex align-center gap-x-1">
            <IconBtn
              v-if="$can('update', 'patients-master')"
              title="Edit Row"
              color="#00BAD1"
              @click="openEditView(row)"
            >
              <VIcon
                size="22"
                icon="tabler-pencil"
              />
            </IconBtn>
            <IconBtn
              v-if="$can('delete', 'patients-master')"
              title="Delete Row"
              color="#FF4C51"
              @click="deletePatient(row)"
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
                icon="tabler-user"
                size="24"
              />
            </VAvatar>
          </template>
          <VCardTitle class="ps-3">
            {{ patientBeingEdited ? 'Edit Patient' : 'Add Patient' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ patientBeingEdited ? 'Update personal, family, psychiatric and nominee details.' : 'Fill in the details to add a new patient.' }}
          </VCardSubtitle>

          <template #append>
            <IconBtn @click="goBackToList">
              <VIcon
                icon="tabler-arrow-back"
                size="22"
              />
            </IconBtn>
          </template>
        </VCardItem>

        <VDivider />

        <VCardText class="pa-6">
          <VForm
            ref="patientFormRef"
            @submit.prevent="savePatient"
          >
            <VTabs
              v-model="activeTab"
              color="primary"
              class="mb-4"
            >
              <VTab value="personal">
                <VIcon
                  icon="tabler-user"
                  size="18"
                  class="me-1"
                />
                Personal
              </VTab>
              <VTab value="family">
                <VIcon
                  icon="tabler-users"
                  size="18"
                  class="me-1"
                />
                Family
              </VTab>
              <VTab value="psychiatric">
                <VIcon
                  icon="tabler-brain"
                  size="18"
                  class="me-1"
                />
                Psychiatric
              </VTab>
              <VTab value="nominee">
                <VIcon
                  icon="tabler-user-check"
                  size="18"
                  class="me-1"
                />
                Nominee
              </VTab>
            </VTabs>

            <VWindow v-model="activeTab">
              <VWindowItem value="personal">
                <VRow>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VTextField
                      v-model="form.registrationNo"
                      label="Registration No"
                      readonly
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VTextField
                      v-model="form.srno"
                      label="Old S/W ID"
                      readonly
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VTextField
                      v-model="form.hospNo"
                      label="Hospital No"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VTextField
                      v-model="form.firstAdmissionDate"
                      label="Admission Date"
                      type="date"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VSelect
                      v-model="form.titlePrefix"
                      label="Title"
                      :items="titlePrefixes"
                      item-title="title"
                      item-value="value"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VTextField
                      v-model="form.firstName"
                      label="First Name"
                      required
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VTextField
                      v-model="form.middleName"
                      label="Father Name"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VTextField
                      v-model="form.surname"
                      label="Surname"
                      required
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VTextField
                      v-model="form.patientDOB"
                      label="Date of Birth"
                      type="date"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VTextField
                      v-model="form.patientAge"
                      label="Age"
                      type="number"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VSelect
                      v-model="form.patientGender"
                      label="Gender"
                      :items="['Male','Female','Other']"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VSelect
                      v-model="form.patientMarritalStatus"
                      label="Marital Status"
                      :items="['Single','Married','Widowed','Divorced']"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VSelect
                      v-model="form.currentCountry"
                      label="Country"
                      :items="countries"
                      item-title="title"
                      item-value="value"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VSelect
                      v-model="form.currentState"
                      label="State"
                      :items="states"
                      item-title="title"
                      item-value="value"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VSelect
                      v-model="form.currentCity"
                      label="City"
                      :items="cities"
                      item-title="title"
                      item-value="value"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VSelect
                      v-model="form.patientBloodGroup"
                      label="Blood Group"
                      :items="bloodGroups"
                      item-title="title"
                      item-value="value"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VSelect
                      v-model="form.patientEduQualification"
                      label="Education"
                      :items="educationTypes"
                      item-title="title"
                      item-value="value"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VTextField
                      v-model="form.patientOccupation"
                      label="Occupation"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VTextarea
                      v-model="form.permanentAddress"
                      label="Permanent Address"
                      rows="3"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VTextarea
                      v-model="form.currentAddress"
                      label="Current Address"
                      rows="3"
                    />
                    <VBtn
                      size="small"
                      variant="text"
                      @click="copyPermanentAddress"
                    >
                      Same as Permanent
                    </VBtn>
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VTextField
                      v-model="form.permanentPincode"
                      label="Permanent Pincode"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VTextField
                      v-model="form.currentPincode"
                      label="Current Pincode"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VSelect
                      v-model="form.permanentContactType1"
                      label="Contact Type 1"
                      :items="contactTypes"
                      item-title="title"
                      item-value="value"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VTextField
                      v-model="form.permanentContact1"
                      label="Contact 1"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VSelect
                      v-model="form.permanentContactType2"
                      label="Contact Type 2"
                      :items="contactTypes"
                      item-title="title"
                      item-value="value"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VTextField
                      v-model="form.permanentContact2"
                      label="Contact 2"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VTextField
                      v-model="form.patientEmailID"
                      label="Email"
                      type="email"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VSelect
                      v-model="form.contactMethod"
                      label="Contact Method"
                      :items="[{title:'Phone',value:1},{title:'Email',value:2},{title:'Both',value:3}]"
                      item-title="title"
                      item-value="value"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VSelect
                      v-model="form.AccountCenterID"
                      label="Center"
                      :items="centers"
                      item-title="title"
                      item-value="value"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VSelect
                      v-model="form.patientFlag"
                      label="Flag"
                      :items="[{title:'No',value:0},{title:'Yes',value:1}]"
                      item-title="title"
                      item-value="value"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VTextField
                      v-model="form.flagRemarks"
                      label="Flag Remarks"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VSwitch
                      v-model="form.status"
                      :true-value="1"
                      :false-value="0"
                      label="Active"
                      color="success"
                    />
                  </VCol>
                </VRow>
              </VWindowItem>

              <VWindowItem value="family">
                <div class="mb-3">
                  <VBtn
                    size="small"
                    prepend-icon="tabler-plus"
                    @click="addFamilyRow"
                  >
                    Add Family
                  </VBtn>
                </div>
                <div
                  v-for="(row, index) in form.family"
                  :key="index"
                  class="border rounded pa-3 mb-3"
                >
                  <VRow>
                    <VCol
                      cols="12"
                      md="3"
                    >
                      <VSelect
                        v-model="row.titlePrefix1"
                        label="Title"
                        :items="titlePrefixes"
                        item-title="title"
                        item-value="value"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="3"
                    >
                      <VTextField
                        v-model="row.personName"
                        label="Person Name"
                        required
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="3"
                    >
                      <VSelect
                        v-model="row.famRelationID"
                        label="Relation"
                        :items="relations"
                        item-title="title"
                        item-value="value"
                        required
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="3"
                    >
                      <VSelect
                        v-model="row.contactPriority"
                        label="Priority"
                        :items="[{title:'Primary',value:1},{title:'Secondary',value:2}]"
                        item-title="title"
                        item-value="value"
                      />
                    </VCol>
                    <VCol cols="12">
                      <VTextarea
                        v-model="row.famAddress"
                        label="Address"
                        rows="2"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="3"
                    >
                      <VTextField
                        v-model="row.famCity"
                        label="City"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="3"
                    >
                      <VTextField
                        v-model="row.famState"
                        label="State"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="3"
                    >
                      <VTextField
                        v-model="row.famCountry"
                        label="Country"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="3"
                    >
                      <VTextField
                        v-model="row.famPincode"
                        label="Pincode"
                        type="number"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="3"
                    >
                      <VTextField
                        v-model="row.famMobileNo"
                        label="Mobile"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="3"
                    >
                      <VTextField
                        v-model="row.famPhoneResi"
                        label="Phone Resi"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="3"
                    >
                      <VTextField
                        v-model="row.famPhoneOffice"
                        label="Phone Office"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="3"
                    >
                      <VTextField
                        v-model="row.famEmailID"
                        label="Email"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="3"
                    >
                      <VSelect
                        v-model="row.famContactType1"
                        label="Contact Type 1"
                        :items="contactTypes"
                        item-title="title"
                        item-value="value"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="3"
                    >
                      <VTextField
                        v-model="row.famContactNo1"
                        label="Contact No 1"
                        type="number"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="3"
                    >
                      <VSelect
                        v-model="row.famContactType2"
                        label="Contact Type 2"
                        :items="contactTypes"
                        item-title="title"
                        item-value="value"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="3"
                    >
                      <VTextField
                        v-model="row.famContactNo2"
                        label="Contact No 2"
                        type="number"
                      />
                    </VCol>
                    <VCol cols="12">
                      <VBtn
                        size="small"
                        color="error"
                        variant="text"
                        @click="removeFamilyRow(index)"
                      >
                        Remove
                      </VBtn>
                    </VCol>
                  </VRow>
                </div>
                <div
                  v-if="!form.family.length"
                  class="text-medium-emphasis"
                >
                  No family details added.
                </div>
              </VWindowItem>

              <VWindowItem value="psychiatric">
                <div class="mb-3">
                  <VBtn
                    size="small"
                    prepend-icon="tabler-plus"
                    @click="addPsychiatricRow"
                  >
                    Add Psychiatric
                  </VBtn>
                </div>
                <div
                  v-for="(row, index) in form.psychiatric"
                  :key="index"
                  class="border rounded pa-3 mb-3"
                >
                  <VRow>
                    <VCol
                      cols="12"
                      md="3"
                    >
                      <VTextField
                        v-model="row.doctorName"
                        label="Doctor Name"
                        required
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="3"
                    >
                      <VTextField
                        v-model="row.durationOfIllness"
                        label="Duration"
                        type="number"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="3"
                    >
                      <VSelect
                        v-model="row.monthYear"
                        label="Month/Year"
                        :items="[{title:'Month',value:0},{title:'Year',value:1}]"
                        item-title="title"
                        item-value="value"
                      />
                    </VCol>
                    <VCol cols="12">
                      <VTextarea
                        v-model="row.currentSymptoms"
                        label="Current Symptoms"
                        rows="2"
                      />
                    </VCol>
                    <VCol cols="12">
                      <VTextarea
                        v-model="row.diagnosis"
                        label="Diagnosis"
                        rows="2"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="3"
                    >
                      <VTextField
                        v-model="row.examinedDate"
                        label="Examined Date"
                        type="date"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="3"
                    >
                      <VTextField
                        v-model="row.examinedTime"
                        label="Examined Time"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="3"
                    >
                      <VSelect
                        v-model="row.AMPM"
                        label="AM/PM"
                        :items="[{title:'AM',value:0},{title:'PM',value:1}]"
                        item-title="title"
                        item-value="value"
                      />
                    </VCol>
                    <VCol cols="12">
                      <VTextarea
                        v-model="row.psyDataRemarks"
                        label="Remarks"
                        rows="2"
                      />
                    </VCol>
                    <VCol cols="12">
                      <VBtn
                        size="small"
                        color="error"
                        variant="text"
                        @click="removePsychiatricRow(index)"
                      >
                        Remove
                      </VBtn>
                    </VCol>
                  </VRow>
                </div>
                <div
                  v-if="!form.psychiatric.length"
                  class="text-medium-emphasis"
                >
                  No psychiatric details added.
                </div>
              </VWindowItem>

              <VWindowItem value="nominee">
                <div class="mb-3">
                  <VBtn
                    size="small"
                    prepend-icon="tabler-plus"
                    @click="addNomineeRow"
                  >
                    Add Nominee
                  </VBtn>
                </div>
                <div
                  v-for="(row, index) in form.nominee"
                  :key="index"
                  class="border rounded pa-3 mb-3"
                >
                  <VRow>
                    <VCol
                      cols="12"
                      md="3"
                    >
                      <VTextField
                        v-model="row.nomineeName"
                        label="Nominee Name"
                        required
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="3"
                    >
                      <VSelect
                        v-model="row.relationID"
                        label="Relation"
                        :items="relations"
                        item-title="title"
                        item-value="value"
                        required
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="3"
                    >
                      <VTextField
                        v-model="row.nomineeMobNo"
                        label="Mobile"
                        type="number"
                      />
                    </VCol>
                    <VCol cols="12">
                      <VTextarea
                        v-model="row.nomineeAddress"
                        label="Address"
                        rows="2"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="3"
                    >
                      <VSelect
                        v-model="row.nomineePriority"
                        label="Priority"
                        :items="[{title:'Primary',value:1},{title:'Secondary',value:2}]"
                        item-title="title"
                        item-value="value"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="3"
                    >
                      <VSwitch
                        v-model="row.status"
                        :true-value="1"
                        :false-value="0"
                        label="Active"
                        color="success"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="3"
                    >
                      <VBtn
                        size="small"
                        color="error"
                        variant="text"
                        @click="removeNomineeRow(index)"
                      >
                        Remove
                      </VBtn>
                    </VCol>
                  </VRow>
                </div>
                <div
                  v-if="!form.nominee.length"
                  class="text-medium-emphasis"
                >
                  No nominee details added.
                </div>
              </VWindowItem>
            </VWindow>

            <VDivider class="mt-4" />

            <div class="d-flex justify-center gap-2 mt-4">
              <VBtn
                type="button"
                color="error"
                variant="outlined"
                @click="goBackToList"
              >
                Cancel
              </VBtn>
              <VBtn
                type="submit"
                :loading="isSavingPatient"
              >
                {{ patientBeingEdited ? 'Update' : 'Save' }}
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VCol>
  </VRow>
</template>
