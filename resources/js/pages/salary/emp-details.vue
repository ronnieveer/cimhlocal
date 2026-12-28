<script setup>
import { PerfectScrollbar } from 'vue3-perfect-scrollbar'
import { employeeLabel } from '@/utils/employeeLabel'
import { menuInfo } from '@/utils/menuInfo'
import { useToast } from '@/composables/useToast'
import { useUserFilterOptions } from '@/composables/useUserFilterOptions'
import { formatTableCellText } from '@/utils/textCase'
import { useAuthStore } from '@/stores/auth'
import { usePageAuthorization } from '@/composables/usePageAuthorization'

const confirmAction = async options => (await import('sweetalert2')).default.fire(options)

definePage({
  meta: {
    action: 'read',
    subject: 'salary-emp-details',
  },
})

// 👉 Page-level authorization check (defense-in-depth, in addition to the
// router guard and the backend middleware). If the user is not authorized,
// the page content will not render — they are redirected to not-authorized
// by the router before this point.
const { authorized: pageAuthorized, reason: pageAuthReason } = usePageAuthorization()

const viewMode = ref('list')
const usersList = useUserFilterOptions()
const authStore = useAuthStore()
const ability = useAbility()
const canViewSalary = computed(() => ability.can('read', 'salary-emp-salary-master'))
const canCreateSalary = computed(() => ability.can('create', 'salary-emp-salary-master'))
const canUpdateSalary = computed(() => ability.can('update', 'salary-emp-salary-master'))
const canEditSalary = computed(() => (form.salary.empSalMasterID ? canUpdateSalary.value : canCreateSalary.value))
const employeeNameDetail = computed(() => authStore.employeeNameDetail)

// Matches emp-salary-master: 1 = Bank, 2 = Cash, 0 = not chosen yet.
const salaryModeOptions = [
  { title: 'Bank', value: 1 },
  { title: 'Cash', value: 2 },
]

let exportCellValueImpl = (row, key) => row[key] ?? ''

const table = useDataTable({
  tableId: 'salary-emp-details',
  endpoint: '/salary-emp-details',
  primaryKey: 'empID',
  defaultSort: { key: 'empID', order: 'desc' },
  sortColumns: {
    empID: 'empID',
    empCode: 'empCode',
    empFirstName: 'empFirstName',
    empLastName: 'empLastName',
    dateOfBirth: 'dateOfBirth',
    status: 'status',
    modifiedDateTime: 'modifiedDateTime',
    modifiedUser: 'modifiedUser',
  },
  columns: [
    { title: '#', key: '__select', sortable: false },
    { title: 'ID', key: 'empID', width: '7%', class: 'cimh-table__cell-fixed' },
    { title: 'Employee', key: 'employee', sortKey: 'empFirstName', width: 200 },
    { title: 'Center', key: 'center', sortable: false, width: 160 },
    { title: 'Department', key: 'department', sortable: false, width: 160 },
    { title: 'Designation', key: 'designation', sortable: false, width: 160 },
    { title: 'Joining Date', key: 'joiningDate', sortable: false, align: 'center', width: 130 },
    { title: 'Status', key: 'status', align: 'center', width: 110, class: 'cimh-table__status-cell' },
    { title: 'User', key: 'modifiedBy', sortKey: 'modifiedUser', align: 'center', width: 110, class: 'cimh-table__user-cell' },
    { title: 'Actions', key: 'actions', sortable: false, align: 'left', width: 120, class: 'cimh-table__actions-cell' },
  ],
  filters: [
    { key: 'empID', label: 'ID', type: 'text', opParam: 'empIDOp' },
    { key: 'employee', label: 'Employee', type: 'text', opParam: 'employeeOp', accessor: row => employeeLabel(row) },
    { key: 'center', label: 'Center', type: 'multiSelect', param: 'centerID', options: () => centerOptions.value, accessor: row => workDetailOf(row)?.centerID },
    { key: 'department', label: 'Department', type: 'multiSelect', param: 'departmentID', options: () => departmentOptions.value, accessor: row => workDetailOf(row)?.departmentID },
    { key: 'designation', label: 'Designation', type: 'multiSelect', param: 'designationID', options: () => designationOptions.value, accessor: row => workDetailOf(row)?.designationID },
    { key: 'joiningDate', label: 'Joining Date', type: 'dateRange', fromParam: 'joiningDateFrom', toParam: 'joiningDateTo', accessor: row => row.joiningDate },
    { key: 'modifiedBy', label: 'User', type: 'multiSelect', param: 'modifiedUser', options: () => usersList.value, accessor: row => row.modifiedUser },
  ],
  searchPlaceholder: 'Search Employee',
  reportTitle: 'Employee Master Report',
  selectedReportTitle: 'Selected Employees Report',
  bulkDeleteNoun: 'employee',
  exportCellValue: (row, key) => exportCellValueImpl(row, key),
})

const { refresh } = table
const empTable = table.table

onBeforeUnmount(() => empTable.stop())

// 👉 Lookup options for the form (loaded once)
const genderOptions = [
  { title: 'Male', value: 1 },
  { title: 'Female', value: 2 },
]

const maritalOptions = [
  { title: 'Single', value: 1 },
  { title: 'Married', value: 2 },
  { title: 'Divorced', value: 3 },
  { title: 'Widowed', value: 4 },
]

const residentOptions = [
  { title: 'Residential', value: 1 },
  { title: 'Non Residential', value: 2 },
]

const yesNoOptions = [
  { title: 'No', value: 0 },
  { title: 'Yes', value: 1 },
]

const centerOptions = ref([])
const centerAddressById = ref(new Map())
const gradeOptions = ref([])
const stateOptions = ref([])
const countryOptions = ref([])
const companyOptions = ref([])
const agencyOptionsRef = ref([])
const departmentOptions = ref([])
const designationOptions = ref([])
const bankOptions = ref([])
const bloodGroupOptions = ref([])
const qualificationOptions = ref([])
const educationTypeOptions = ref([])
const docTypeOptions = ref([])
const relationOptions = ref([])

// center_master.companyMasterID and designation_master.departmentID are the only
// parent links the masters actually define, so only those two drive auto-selection.
const centerCompanyLinks = ref(new Map())
const designationDepartmentLinks = ref(new Map())

// designationID -> addCLflag default carried by the designation master
const designationCLFlags = ref(new Map())

const titleOf = (options, id) => options.find(o => o.value === Number(id))?.title ?? ''
const centerTitleById = id => titleOf(centerOptions.value, id)
const gradeTitleById = id => titleOf(gradeOptions.value, id)
const stateTitleById = id => titleOf(stateOptions.value, id)
const companyTitleById = id => titleOf(companyOptions.value, id)
const agencyTitleById = id => titleOf(agencyOptionsRef.value, id)
const departmentTitleById = id => titleOf(departmentOptions.value, id)
const designationTitleById = id => titleOf(designationOptions.value, id)
const bankTitleById = id => titleOf(bankOptions.value, id)
const bloodGroupTitleById = id => titleOf(bloodGroupOptions.value, id)
const qualificationTitleById = id => titleOf(qualificationOptions.value, id)
const educationTypeTitleById = id => titleOf(educationTypeOptions.value, id)
const docTypeTitleById = id => titleOf(docTypeOptions.value, id)
const relationTitleById = id => titleOf(relationOptions.value, id)
const genderTitleById = id => genderOptions.find(o => o.value === Number(id))?.title ?? id
const maritalTitleById = id => maritalOptions.find(o => o.value === Number(id))?.title ?? id
const residentTitleById = id => residentOptions.find(o => o.value === Number(id))?.title ?? id

const toOptions = (list, titleKey, valueKey) => (Array.isArray(list) ? list : [])
  .filter(item => Number(item.status) === 1)
  .map(item => ({ title: String(item[titleKey] ?? ''), value: item[valueKey] }))

const toLinks = (list, childKey, parentKey) => new Map(
  (Array.isArray(list) ? list : [])
    .filter(item => Number(item.status) === 1 && item[parentKey] !== null && item[parentKey] !== undefined)
    .map(item => [Number(item[childKey]), Number(item[parentKey])]),
)

// Only overwrite the child when the parent still exists and is active, so a
// centre or designation pointing at a retired master cannot silently blank a
// field the user had already chosen.
const applyLinkedSelection = (childKey, links, parentOptions, parentKey) => {
  const parentId = links.get(Number(form.work[childKey]))

  if (!parentId) return

  if (parentOptions.value.some(option => Number(option.value) === parentId))
    form.work[parentKey] = parentId
}

const onCenterChange = () => applyLinkedSelection('centerID', centerCompanyLinks.value, companyOptions, 'companyMasterID')

// Picking a designation pre-fills the employee-level "Add CL" switch from the
// designation master default. It stays editable afterwards, so this only runs
// when the designation itself changes. Clearing the designation resets it to No.
const applyDesignationCLFlag = () => {
  const flag = designationCLFlags.value.get(Number(form.work.designationID))

  form.work.addCLflag = Number(flag) === 1 ? 1 : 0
}

const onDesignationChange = () => {
  applyLinkedSelection('designationID', designationDepartmentLinks.value, departmentOptions, 'departmentID')
  applyDesignationCLFlag()
}

let dependenciesPromise = null

const ensureDependenciesLoaded = async () => {
  if (dependenciesPromise)
    return dependenciesPromise

  dependenciesPromise = (async () => {
    try {
      const payload = await $api('/salary-emp-details/dependencies?skip_cities=1')

      centerOptions.value = toOptions(payload.centers, 'centerName', 'centerID')
      centerAddressById.value = new Map(
        (Array.isArray(payload.centers) ? payload.centers : [])
          .map(item => [Number(item.centerID), { address: item.centerAddr ?? '', pincode: item.centerPincode ?? null }]),
      )
      gradeOptions.value = toOptions(payload.grades, 'gradeName', 'gradeID')
      stateOptions.value = toOptions(payload.states, 'stateName', 'stateID')
      countryOptions.value = toOptions(payload.countries, 'countryName', 'countryID')
      companyOptions.value = toOptions(payload.companies, 'companyShortName', 'companyID')
      agencyOptionsRef.value = toOptions(payload.agencies, 'agencyName', 'agencyID')
      departmentOptions.value = toOptions(payload.departments, 'departmentName', 'departmentID')
      designationOptions.value = toOptions(payload.designations, 'designationName', 'designationID')
      bankOptions.value = toOptions(payload.banks, 'bankName', 'bankID')
      bloodGroupOptions.value = toOptions(payload.bloodGroups, 'bloodGroupName', 'bloodGroupID')
      qualificationOptions.value = toOptions(payload.qualifications, 'educationTypeName', 'educationTypeID')
      educationTypeOptions.value = toOptions(payload.educationTypes, 'educationTypeName', 'educationTypeID')
      docTypeOptions.value = toOptions(payload.docTypes, 'docTypeName', 'docTypeID')
      relationOptions.value = toOptions(payload.relations, 'relationName', 'relationID')
      centerCompanyLinks.value = toLinks(payload.centers, 'centerID', 'companyMasterID')
      designationDepartmentLinks.value = toLinks(payload.designations, 'designationID', 'departmentID')
      designationCLFlags.value = new Map(
        (Array.isArray(payload.designations) ? payload.designations : [])
          .filter(item => Number(item.status) === 1)
          .map(item => [Number(item.designationID), Number(item.addCLflag) === 1 ? 1 : 0]),
      )
    }
    catch {
      dependenciesPromise = null

      // dropdowns stay empty on failure so the list view still works
    }
  })()

  return dependenciesPromise
}

onMounted(() => {
  // Prefetch after the initial list render so the first Add/Edit open is instant.
  setTimeout(() => { void ensureDependenciesLoaded() }, 1200)
})



// 👉 Form model + tab helpers
const newContact = () => ({ mobNo1: null, mobNo2: null, residenceNo1: null, emailID1: '', countryID: null, stateID: null, city: '', currentAddress: '', permanentAddress: '', currentPincode: null, permanentPincode: null })
const newBank = () => ({ bankName: null, bankBranch: '', IFSCCode: '', bankAccNo: '' })
const newWork = () => ({ centerID: null, companyMasterID: null, agencyID: null, gradeID: null, departmentID: null, designationID: null, joiningDate: '', addCLflag: 0 })
const newPf = () => ({ UANNo: '', PFEnrollmentDate: '' })
const newContract = () => ({ contractDate: '', contractType: 1, contractStartDate: '', contractEndDate: '', incrementDate: '', isIncrement: 0, contractRenewalDate: '', probationPeriod: 0, monthYear: 0, remark: '', addCLflag: 0, allowCL: 0, lastWorkingDate: '', isContinueContract: 0, status: 1 })
const newEdu = () => ({ educationTypeID: null, instituteName: '', location: '' })

// docKey is the document's stable identity. The employee's document rows are
// deleted and recreated on every save, so their primary key changes each time and
// cannot be used to attach files; the key is generated here, survives the
// round-trip, and is what emp_doc_files is keyed on. Always exactly 36 characters
// because the server validates size:36.
const newDocKey = () => crypto.randomUUID?.()
  ?? `d${Date.now().toString(36)}${Math.random().toString(36).slice(2, 12)}`.padEnd(36, '0').slice(0, 36)

const newDoc = () => ({ docKey: newDocKey(), docTypeID: null, docName: '' })
const newFamily = () => ({ personFullName: '', relationID: null, address: '', mobileNo: null })

const newSalary = () => ({
  empSalMasterID: null, empID: null, gradeID: null,
  basicSalAmt: '', DA: '', CONV: '',
  PF: 0, PT: 0, ESI: 0, cut25: 0, LWF: 0,
  totalSalAmt: 0, salaryMode: null, effectiveFrom: '', status: 1, version: null,
})

// The two "same as" helpers copy once, like the legacy form: checking fills the
// destination and unchecking clears it, rather than keeping the fields in sync.
const copyCenterAddress = ref(false)
const copyCurrentAddress = ref(false)

const onCopyCenterAddress = checked => {
  if (checked) {
    const center = centerAddressById.value.get(Number(form.work.centerID))

    form.contact.currentAddress = center?.address ?? ''
    form.contact.currentPincode = center?.pincode ?? null
  }
  else {
    form.contact.currentAddress = ''
    form.contact.currentPincode = null
  }
}

const onCopyCurrentAddress = checked => {
  if (checked) {
    form.contact.permanentAddress = form.contact.currentAddress
    form.contact.permanentPincode = form.contact.currentPincode
  }
  else {
    form.contact.permanentAddress = ''
    form.contact.permanentPincode = null
  }
}

const form = reactive({
  version: null,
  empCode: '', empFirstName: '', empLastName: '', empFatherName: '', empMotherName: '',
  gender: 1, marritalStatus: 1, dateOfBirth: '', dateOfMarriage: '', spouseName: '',
  bloodGroup: null, adharNo: '', panNo: '', qualification: null, drivingLicenseNo: '',
  residentType: 1, agencyemp: 0, status: 1,
  contact: newContact(), bank: newBank(), work: newWork(), pf: newPf(), salary: newSalary(),
  contracts: [], education: [], docs: [], family: [],
})

// docKey => array of uploaded file summaries. Ref rather than part of form.docs so
// the files stay out of the save payload entirely.
const docFilesByKey = ref({})

const formRef = ref(null)
const activeTab = ref('personal')
const isSaving = ref(false)
const recordBeingEdited = ref(null)
const submitKey = ref('')
const originalJson = ref('')
const salaryJson = ref('')

const tabDetailLabels = {
  personal: 'Personal Details',
  work: 'Work Details',
  salary: 'Salary Details',
  contact: 'Contact Details',
  family: 'Family Details',
  bank: 'Bank Details',
  pf: 'PF Details',
  education: 'Education Details',
  docs: 'Documents',
}

// Only these fields are editable in the Salary tab, matching the readonly
// Employee/Grade/Effective From row of the Employee Salary Master form.
const salaryEditableFields = ['basicSalAmt', 'DA', 'CONV', 'PF', 'PT', 'ESI', 'cut25', 'LWF', 'salaryMode']
const salaryCompareFields = ['empID', 'gradeID', ...salaryEditableFields, 'effectiveFrom', 'status', 'empSalMasterID', 'version']

const salaryTotal = computed(() => (
  Number(form.salary.basicSalAmt || 0)
  + Number(form.salary.DA || 0)
  + Number(form.salary.CONV || 0)
).toFixed(2))

const normalizeForCompare = value => (value === null || value === undefined || value === '' ? null : value)

const salarySnapshot = () => {
  const out = {}

  salaryCompareFields.forEach(key => { out[key] = normalizeForCompare(form.salary[key]) })

  return out
}

const loadSalaryIntoForm = row => {
  form.salary = row ? { ...newSalary(), ...row } : newSalary()
  salaryJson.value = JSON.stringify(salarySnapshot())
}

const editableSalaryValues = () => {
  const out = {}

  salaryEditableFields.forEach(key => { out[key] = normalizeForCompare(form.salary[key]) })

  return out
}

const isSalaryDirty = computed(() => salaryJson.value !== ''
  && salaryJson.value !== JSON.stringify(salarySnapshot()))

const salaryBasicRules = computed(() => (
  canEditSalary.value && (form.salary.empSalMasterID || isSalaryDirty.value)
    ? [requiredValidator]
    : []
))

const salaryEmployeeTitle = computed(() => {
  if (recordBeingEdited.value)
    return `${employeeLabel(recordBeingEdited.value)}${form.empCode ? ` (${form.empCode})` : ''}`

  const name = `${form.empFirstName ?? ''} ${form.empLastName ?? ''}`.trim()

  return name || 'Save employee first'
})

const saveButtonLabel = computed(() => {
  const action = recordBeingEdited.value ? 'Update' : 'Save'

  return `${action} ${tabDetailLabels[activeTab.value] ?? 'Employee'}`
})

const hasValue = value => value !== null && value !== undefined && String(value).trim() !== ''

// The other tabs may be opened and filled in at any time, but none of them can be
// persisted until the employee's own required fields are present. Mirrors the
// required personal fields enforced by the API, so the button never enables a save
// the backend would reject.
const hasRequiredPersonalDetails = computed(() => hasValue(form.empFirstName)
  && hasValue(form.gender)
  && hasValue(form.marritalStatus)
  && hasValue(form.dateOfBirth)
  && hasValue(form.bloodGroup)
  && hasValue(form.residentType))

const hasSignificant = value => {
  if (Array.isArray(value)) return value.length > 0
  if (value && typeof value === 'object') return Object.values(value).some(v => v !== null && v !== '')
  
  return value !== null && value !== ''
}

// The form always keeps one empty contract row on screen, so hasSignificant()
// cannot decide which contract rows to send: it reports an untouched row as
// significant because contractType carries a non-empty default, which would post
// a blank contract and fail validation (contractDate, contractStartDate and
// contractEndDate are all required server-side).
//
// A row counts as filled once the user has entered either of the two dates that
// must be there anyway. Used for both the save payload and the dirty check, so a
// freshly opened form with a blank row is not reported as modified.
// Short message used by the dense grid and the Work tab. The shared
// requiredValidator says "This field is required"; repeated under every column of
// a twelve-column contract row that makes the grid unreadable, so these two rule
// sets - and only these two - use the compact wording.
const requiredField = value => (!!String(value ?? '').trim().length || 'Required Field')

// A contract row becomes compulsory as soon as EITHER date is entered - at that
// point it is a real contract and has to be completed. Until then it is the empty
// row the Work tab keeps on screen, and it must never block an employee save:
// Vuetify's VWindowItem latches `isBooted` the first time a tab is selected
// (node_modules/vuetify/lib/composables/lazy.js) without ever resetting it, so once
// the Work tab has been opened the row stays mounted inside the parent VForm and
// formRef.validate() keeps running its rules from any other tab.
//
// Both dates, not just one, are what makes the row worth keeping - and the API
// enforces the same pairing with required_with on the two date fields - but the
// trigger is OR rather than AND on purpose: keying it on "both present" made a row
// where the user had typed only a Start Date silently disappear from the save
// payload, so the contract never got added.
const isContractInProgress = contract => !!(contract?.contractDate || contract?.contractStartDate)

// Once the row is a real contract, every field is compulsory except the remark and
// the Last Working Date (that one only applies to a contract that actually ends).
const contractRules = contract => (isContractInProgress(contract) ? [requiredField] : [])

// Only rows that are actually being entered are sent; the empty placeholder row is
// left out. Keyed off the same test the rules use, so what validation demands and
// what gets persisted cannot disagree.
const hasContractInput = contract => isContractInProgress(contract)

// Required rules for a Work tab field. The whole tab is optional - an employee with
// no work details stays saveable - but the moment any one of these is filled the
// record has to be complete, so all six are asked for together. Mirrors the rule
// the API applies with required_with:work, and the pattern the Bank tab already
// uses for its own conditional pair.
const workRules = () => (hasSignificant(form.work) ? [requiredField] : [])

const cleanValue = value => (value === '' ? null : value)

const cleanRow = row => {
  const out = {}
  for (const [k, v] of Object.entries(row)) out[k] = cleanValue(v)
  
  return out
}

// The legacy Work tab posted the Year dropdown as cntYear, which the server
// stored in contractType. The form therefore keeps contractType as the only Year
// value and mirrors it into the legacy contractYear column when saving, so the
// two columns can never disagree.
//
// The same tab had one "Allow CL" select written to every contract row. The
// employee-level Add CL switch now owns contract.allowCL, while contract.addCLflag
// stays an independent per-row flag.
const contractPayload = () => form.contracts
  .filter(hasContractInput)
  .map(row => {
    const contractType = normaliseContractType(row.contractType)

    return {
      ...cleanRow(row),
      contractType,
      contractYear: contractType,
      allowCL: Number(form.work.addCLflag) === 1 ? 1 : 0,
    }
  })

const formSnapshotObj = () => ({
  empCode: form.empCode, empFirstName: form.empFirstName, empLastName: form.empLastName,
  empFatherName: form.empFatherName, empMotherName: cleanValue(form.empMotherName),
  gender: form.gender, marritalStatus: form.marritalStatus, dateOfBirth: form.dateOfBirth,
  dateOfMarriage: cleanValue(form.dateOfMarriage), spouseName: cleanValue(form.spouseName),
  bloodGroup: form.bloodGroup, adharNo: cleanValue(form.adharNo), panNo: cleanValue(form.panNo),
  qualification: form.qualification, drivingLicenseNo: cleanValue(form.drivingLicenseNo),
  residentType: form.residentType, agencyemp: form.agencyemp, status: form.status,
  contact: hasSignificant(form.contact) ? cleanRow(form.contact) : null,
  bank: hasSignificant(form.bank) ? cleanRow(form.bank) : null,
  work: hasSignificant(form.work) ? cleanRow(form.work) : null,
  pf: hasSignificant(form.pf) ? cleanRow(form.pf) : null,
  contracts: contractPayload(),
  education: form.education.filter(hasSignificant).map(cleanRow),
  docs: form.docs.filter(hasSignificant).map(cleanRow),
  family: form.family.filter(hasSignificant).map(cleanRow),
})

const hasEmployeeChanges = computed(() => originalJson.value !== '' && originalJson.value !== JSON.stringify(formSnapshotObj()))
const isDirty = computed(() => hasEmployeeChanges.value || isSalaryDirty.value)

const pick = (source, fallback, keys) => {
  const out = {}

  keys.forEach(k => { out[k] = source && source[k] !== undefined && source[k] !== null ? source[k] : fallback[k] })
  
  return out
}

const loadIntoForm = payload => {
  // The rows themselves are about to be replaced, so any pencil marks left over
  // from the previous record would otherwise keep pointing at discarded rows.
  unlockedContracts.clear()

  form.version = payload.version ?? null
  form.empCode = payload.empCode ?? ''
  form.empFirstName = payload.empFirstName ?? ''
  form.empLastName = payload.empLastName ?? ''
  form.empFatherName = payload.empFatherName ?? ''
  form.empMotherName = payload.empMotherName ?? ''
  form.gender = payload.gender ?? 1
  form.marritalStatus = payload.marritalStatus ?? 1
  form.dateOfBirth = payload.dateOfBirth ?? ''
  form.dateOfMarriage = payload.dateOfMarriage ?? ''
  form.spouseName = payload.spouseName ?? ''
  form.bloodGroup = payload.bloodGroup != null ? Number(payload.bloodGroup) : null
  form.adharNo = payload.adharNo ?? ''
  form.panNo = payload.panNo ?? ''
  form.qualification = payload.qualification ?? null
  form.drivingLicenseNo = payload.drivingLicenseNo ?? ''
  form.residentType = payload.residentType ?? 1
  form.agencyemp = payload.agencyemp ?? 0
  form.status = payload.status ?? 1
  form.contact = pick(payload.contact, newContact(), ['mobNo1', 'mobNo2', 'residenceNo1', 'emailID1', 'countryID', 'stateID', 'city', 'currentAddress', 'permanentAddress', 'currentPincode', 'permanentPincode'])
  copyCenterAddress.value = false
  copyCurrentAddress.value = false
  form.bank = pick(payload.bank, newBank(), ['bankName', 'bankBranch', 'IFSCCode', 'bankAccNo'])
  form.work = pick(payload.work, newWork(), ['centerID', 'companyMasterID', 'agencyID', 'gradeID', 'departmentID', 'designationID', 'joiningDate', 'addCLflag'])
  form.pf = pick(payload.pf, newPf(), ['UANNo', 'PFEnrollmentDate'])
  form.contracts = (payload.contracts || []).map(row => {
    const contract = { ...newContract(), ...pick(row, newContract(), Object.keys(newContract())) }

    contract.contractType = contractTypeFromRow(row)

    return contract
  })

  // Applied here rather than in a watcher so the flag is cleared synchronously,
  // before openEditView snapshots the form - otherwise loading a record that
  // already had the flag set would report itself as having unsaved changes.
  enforceFirstContract()

  // An employee with no contract rows yet still gets one on screen, so the grid
  // is never empty and the dates can be filled in straight away.
  if (!form.contracts.length) form.contracts = [createContractRow()]
  form.education = (payload.education || []).map(row => ({ ...newEdu(), ...pick(row, newEdu(), Object.keys(newEdu())) }))
  form.docs = (payload.docs || []).map(row => ({ ...newDoc(), ...pick(row, newDoc(), Object.keys(newDoc())) }))

  // Files arrive as one flat list for the whole employee, keyed by the document's
  // docKey. Kept out of the doc rows themselves so they are never swept into the
  // save payload - files are uploaded one call at a time, not with the form.
  docFilesByKey.value = (payload.docFiles || []).reduce((grouped, file) => {
    (grouped[file.docKey] ||= []).push(file)

    return grouped
  }, {})
  form.family = (payload.family || []).map(row => ({ ...newFamily(), ...pick(row, newFamily(), Object.keys(newFamily())) }))
  loadSalaryIntoForm(payload.salary)
}

const resetForm = () => {
  unlockedContracts.clear()
  form.version = null
  form.empCode = ''
  form.empFirstName = ''
  form.empLastName = ''
  form.empFatherName = ''
  form.empMotherName = ''
  form.gender = 1
  form.marritalStatus = 1
  form.dateOfBirth = ''
  form.dateOfMarriage = ''
  form.spouseName = ''
  form.bloodGroup = null
  form.adharNo = ''
  form.panNo = ''
  form.qualification = null
  form.drivingLicenseNo = ''
  form.residentType = 1
  form.agencyemp = 0
  form.status = 1
  form.contact = newContact()
  copyCenterAddress.value = false
  copyCurrentAddress.value = false
  form.bank = newBank()
  form.work = newWork()
  form.pf = newPf()
  form.salary = newSalary()
  form.contracts = [createContractRow()]
  form.education = []
  form.docs = []
  form.family = []
  recordBeingEdited.value = null
  originalJson.value = ''
  salaryJson.value = ''
  activeTab.value = 'personal'
}

const { success: toastSuccess, error: toastError, info: toastInfo } = useToast()
const fireSuccessAlert = text => toastSuccess(text)
const fireErrorAlert = text => toastError(text)

const firstError = (errors, fallback) => {
  if (errors && typeof errors === 'object') {
    const first = Object.values(errors)[0]
    if (Array.isArray(first) && first.length) return first[0]
    if (typeof first === 'string') return first
  }
  
  return fallback || 'Unable to save record.'
}

// Header label while editing. Shows the person's name rather than the
// generated employee code, which is easier to recognise across the tabs.
const editedEmployeeName = computed(() => `${form.empFirstName ?? ''} ${form.empLastName ?? ''}`.trim())

const openAddView = () => {
  resetForm()
  submitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
  originalJson.value = JSON.stringify(formSnapshotObj())
  salaryJson.value = JSON.stringify(salarySnapshot())
  viewMode.value = 'form'
  void ensureDependenciesLoaded()
}

const openEditView = async record => {
  try {
    const [payload] = await Promise.all([
      $api(`/salary-emp-details/${record.empID}`),
      ensureDependenciesLoaded(),
    ])

    loadIntoForm(payload.employee)
    recordBeingEdited.value = payload.employee
  }
  catch {
    fireErrorAlert('Unable to load the employee. Please try again.')

    return
  }

  originalJson.value = JSON.stringify(formSnapshotObj())
  submitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`

  // Always reopen on the Personal tab (resetForm does this for Add), otherwise
  // the form would come back on whichever tab was last open.
  activeTab.value = 'personal'
  viewMode.value = 'form'
}

const goBackToList = async () => {
  if (isDirty.value) {
    const { isConfirmed } = await confirmAction({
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

    if (!isConfirmed) return
  }

  viewMode.value = 'list'
  submitKey.value = ''
}

const handleConflict = async () => {
  const { isConfirmed } = await confirmAction({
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

  if (isConfirmed && recordBeingEdited.value) {
    try {
      const { employee } = await $api(`/salary-emp-details/${recordBeingEdited.value.empID}`)
      const pendingSalary = isSalaryDirty.value ? editableSalaryValues() : null

      loadIntoForm(employee)
      if (pendingSalary) Object.assign(form.salary, pendingSalary)
      recordBeingEdited.value = employee
      originalJson.value = JSON.stringify(formSnapshotObj())
      submitKey.value = crypto.randomUUID?.() ?? `f-${Date.now()}-${Math.random()}`
      fireSuccessAlert('Loaded the latest version of the record.')
    }
    catch {
      fireErrorAlert('Unable to reload the record.')
    }
  }
}

// Salary is persisted through its own master endpoints so their validation,
// optimistic locking, activity logging and can:create/update gates apply.
// loadIntoForm() is called first with the employee response so a just-provisioned
// or grade-synced salary row (and its current version) is never overwritten.
const persistSalary = async edits => {
  const current = form.salary

  if (!current.empID) {
    throw new Error('Save the employee before saving salary details.')
  }

  if (current.empSalMasterID) {
    const { empSalary } = await $api(`/salary-emp-salaries/${current.empSalMasterID}`, {
      method: 'PUT',
      body: { ...current, ...edits, version: current.version },
    })

    loadSalaryIntoForm(empSalary)

    return
  }

  if (!current.gradeID) {
    throw new Error('Select a grade in Work Details before saving salary details.')
  }

  const { empSalary } = await $api('/salary-emp-salaries', {
    method: 'POST',
    body: {
      empID: current.empID,
      gradeID: current.gradeID,
      effectiveFrom: cleanValue(current.effectiveFrom),
      status: current.status ?? 1,
      ...edits,
    },
  })

  loadSalaryIntoForm(empSalary)
}

const save = async () => {
  if (isSaving.value) return

  if (!hasRequiredPersonalDetails.value) {
    toastError('Fill the required personal details before saving.')

    return
  }

  if (isSalaryDirty.value && !canEditSalary.value) {
    toastError('You do not have permission to update salary details.')

    return
  }

  const pendingSalary = isSalaryDirty.value && canEditSalary.value ? editableSalaryValues() : null

  if (recordBeingEdited.value && !hasEmployeeChanges.value && !pendingSalary) {
    toastInfo('No changes to save.')
    
    return
  }

  const { valid, errors } = await formRef.value?.validate() ?? {}

  if (!valid) {
    // Never swallow this: a silent return is what made an unsavable form look
    // like a broken save button. The offending field may sit on a tab the user is
    // not looking at, so say how many are wrong rather than naming one.
    const count = Array.isArray(errors) ? errors.length : 0

    toastError(count
      ? `${count} field${count === 1 ? '' : 's'} need${count === 1 ? 's' : ''} attention. Check every tab before saving.`
      : 'Please correct the highlighted fields.')

    return
  }

  const body = {
    // empCode is deliberately not sent: it is generated on the server from the
    // Application Settings prefix + the new empID and can never be set or changed
    // by the client.
    empFirstName: form.empFirstName,
    empLastName: form.empLastName,
    empFatherName: form.empFatherName,
    empMotherName: cleanValue(form.empMotherName),
    gender: form.gender,
    marritalStatus: form.marritalStatus,
    dateOfBirth: form.dateOfBirth,
    dateOfMarriage: cleanValue(form.dateOfMarriage),
    spouseName: cleanValue(form.spouseName),
    bloodGroup: form.bloodGroup,
    adharNo: cleanValue(form.adharNo),
    panNo: cleanValue(form.panNo),
    qualification: form.qualification,
    drivingLicenseNo: cleanValue(form.drivingLicenseNo),
    residentType: form.residentType,
    agencyemp: form.agencyemp,
    status: form.status,
    contact: hasSignificant(form.contact) ? cleanRow(form.contact) : null,
    bank: hasSignificant(form.bank) ? cleanRow(form.bank) : null,
    work: hasSignificant(form.work) ? cleanRow(form.work) : null,
    pf: hasSignificant(form.pf) ? cleanRow(form.pf) : null,
    contracts: contractPayload(),
    education: form.education.filter(hasSignificant).map(cleanRow),
    docs: form.docs.filter(hasSignificant).map(cleanRow),
    family: form.family.filter(hasSignificant).map(cleanRow),
  }

  const wasCreated = !recordBeingEdited.value
  const savedEmployee = hasEmployeeChanges.value || wasCreated

  isSaving.value = true
  try {
    const headers = { 'Idempotency-Key': submitKey.value }

    if (savedEmployee) {
      const { employee } = recordBeingEdited.value
        ? await $api(`/salary-emp-details/${recordBeingEdited.value.empID}`, {
          method: 'PUT',
          body: { ...body, version: form.version },
          headers,
        })
        : await $api('/salary-emp-details', { method: 'POST', body, headers })

      // Reload from the response so the optimistic-lock version and anything the
      // server generated come back, but stay on the form: saving an edit no longer
      // throws the user back to the list. loadIntoForm() deliberately leaves
      // activeTab alone, so the tab they were working in survives the save, and the
      // list is not re-fetched because it is not on screen.
      loadIntoForm(employee)
      recordBeingEdited.value = employee
      originalJson.value = JSON.stringify(formSnapshotObj())
    }

    if (pendingSalary) {
      Object.assign(form.salary, pendingSalary)

      try {
        await persistSalary(pendingSalary)
      }
      catch (err) {
        Object.assign(form.salary, pendingSalary)
        throw err
      }
    }

    fireSuccessAlert(wasCreated && !pendingSalary
      ? 'New employee added successfully.'
      : savedEmployee && pendingSalary
        ? `${wasCreated ? 'New employee' : 'Employee'} and salary details ${wasCreated ? 'added' : 'updated'} successfully.`
        : pendingSalary
          ? 'Salary details updated successfully.'
          : 'Employee updated successfully.')

    // A fresh key for the next save. Reusing this one would let replay
    // protection swallow a second save of the same form.
    submitKey.value = ''

    if (wasCreated) {
      // A newly added employee has no id in the form yet, so go back to the list,
      // where it now appears - unless salary edits need a moment on the form.
      if (!pendingSalary) viewMode.value = 'list'
      await refresh()
    }
  }
  catch (err) {
    const responseData = err?.response?._data

    if (err?.response?.status === 409) {
      await handleConflict()
      
      return
    }

    fireErrorAlert(firstError(responseData?.errors, responseData?.message || err?.message))
  }
  finally {
    isSaving.value = false
  }
}

const deleteRecord = async record => {
  const { isConfirmed } = await confirmAction({
    zIndex: 100000,
    title: 'Are you sure?',
    text: `Delete employee "${employeeLabel(record)}"?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed) return

  try {
    await $api(`/salary-emp-details/${record.empID}`, { method: 'DELETE' })
    fireSuccessAlert('Employee deleted successfully.')
    await refresh()
  }
  catch (err) {
    fireErrorAlert(err?.response?._data?.message || 'Unable to delete employee.')
  }
}


const formatMoney = value => Number(value || 0).toFixed(2)

const ddmmyyyy = value => {
  const parts = String(value ?? '').slice(0, 10).match(/^(\d{4})-(\d{2})-(\d{2})$/)

  return parts ? `${parts[3]}-${parts[2]}-${parts[1]}` : ''
}

const capitalFirstName = name => name ? name.charAt(0).toUpperCase() + name.slice(1) : '—'

// Laravel serialises eager-loaded relations in snake_case (the User column
// already reads `modified_by`). Accept the camelCase spelling as well so this
// stays correct if the API's JSON casing is normalised later.
const workDetailOf = row => row.work_details?.[0] ?? row.workDetails?.[0] ?? null

const hasWorkDetails = row => {
  const work = workDetailOf(row)

  return !!work && hasSignificant({
    centerID: work.centerID,
    departmentID: work.departmentID,
    designationID: work.designationID,
    joiningDate: work.joiningDate,
  })
}

const contactDetailOf = row => row.contact_details?.[0] ?? row.contactDetails?.[0] ?? null
const employeeName = row => formatTableCellText(`${row.empFirstName ?? ''} ${row.empLastName ?? ''}`.trim())

const employeeSubLines = row => {
  const contact = contactDetailOf(row)
  const selected = employeeNameDetail.value

  if (selected === 'none')
    return []

  if (selected === 'email') {
    const email = formatTableCellText(contact?.emailID1 ?? '')

    return email ? [email] : []
  }

  if (selected === 'mobile') {
    const mobile = contact?.mobNo1

    return mobile ? [String(mobile)] : []
  }

  return [String(row.empCode || row.empID)]
}

exportCellValueImpl = (row, key) => {
  let value

  if (key === 'empID') value = row.empID
  else if (key === 'employee') value = employeeLabel(row)
  else if (key === 'joiningDate') value = ddmmyyyy(row.joiningDate)
  else if (key === 'center') value = centerTitleById(workDetailOf(row)?.centerID) ?? ''
  else if (key === 'department') value = departmentTitleById(workDetailOf(row)?.departmentID) ?? ''
  else if (key === 'designation') value = designationTitleById(workDetailOf(row)?.designationID) ?? ''
  else if (key === 'status') value = Number(row.status) === 1 ? 'Active' : 'Inactive'
  else if (key === 'modifiedBy') value = row.modified_by?.user_name ?? ''
  else value = row[key] ?? ''

  return typeof value === 'string' ? formatTableCellText(value) : value
}

const createContractRow = () => {
  const contract = newContract()

  markContractAsNew(contract)

  return contract
}

// The new row goes to the front of the array rather than the end. contractsByRecency
// already floats an undated row to the top of the grid, so inserting at 0 keeps the
// array in the same newest-first order the user sees, and it is that array order the
// save payload is built from.
const addContract = () => {
  unlockedContracts.clear()
  form.contracts.unshift(createContractRow())
}

// The Work tab always shows one contract row, so removing the last one puts a
// fresh empty row back rather than leaving the grid empty. It is still marked as
// new, so its dates derive as soon as a start date is entered, and it is left out
// of the save payload while it is blank (see hasContractInput).
// Saved contracts follow the legacy deletion rules: inactive rows, rows with a
// last working date, and contracts that have run past their first anniversary
// (their increment date is later than start + 1 year) may not be removed from the
// grid. Rows added in this session are always removable because they do not exist
// on the server yet.
const contractDeleteBlockedReason = contract => {
  if (!contract || contract[NEW_CONTRACT_FLAG]) return ''

  if (Number(contract.status) === 0) return 'This contract is inactive and cannot be removed.'

  if (contract.lastWorkingDate) return 'This contract has a last working date and cannot be removed.'

  if (contract.contractStartDate && contract.incrementDate) {
    const firstAnniversary = addYearsToDate(contract.contractStartDate, 1)

    if (firstAnniversary && contract.incrementDate > firstAnniversary) return 'This contract is active and cannot be removed.'
  }

  return ''
}

const removeContract = async index => {
  const contract = form.contracts[index]
  const blockedReason = contractDeleteBlockedReason(contract)

  if (blockedReason) {
    fireErrorAlert(blockedReason)

    return
  }

  const { isConfirmed } = await confirmAction({
    zIndex: 100000,
    title: 'Delete contract?',
    text: 'This contract entry will be removed from the employee record when you save.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffffff',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'Yes, delete it!',
  })

  if (!isConfirmed)
    return

  form.contracts.splice(index, 1)

  if (!form.contracts.length) form.contracts.push(createContractRow())
}

// 👉 Contract duration (1 or 2 years). The legacy form posted this dropdown as
//    cntYear and stored it in contractType; the start date plus this value drive
//    the three dependent dates. Those dates stay editable afterwards so a user
//    can override any of them without touching the dropdown again.
const contractYearOptions = [
  { title: '1 Yr', value: 1 },
  { title: '2 Yrs', value: 2 },
]

// The dropdown is not clearable, so a row must always carry a real value. Legacy
// rows may hold 0 in contractType or in the mirrored contractYear column; resolve
// anything that is not 1 or 2 to 1 so the select and the date derivation agree.
const normaliseContractType = value => ([1, 2].includes(Number(value)) ? Number(value) : 1)

const contractTypeFromRow = row => {
  const fromType = normaliseContractType(row?.contractType)
  const fromYear = normaliseContractType(row?.contractYear)

  // Before the dropdown was bound to contractType, this module wrote the selected
  // year to contractYear while contractType stayed at its default. Prefer a real
  // contractYear so those saved rows keep their duration; legacy rows hold 0 there
  // and fall back to contractType.
  return [1, 2].includes(Number(row?.contractYear)) ? fromYear : fromType
}

// Shifts a YYYY-MM-DD string by whole years. Working on the parts (instead of
// a Date object) keeps the value free of timezone drift, and a day that does
// not exist in the target year (29 Feb) is clamped to the last day of that
// month instead of rolling over into March.
const addYearsToDate = (value, years) => {
  const match = String(value ?? '').match(/^(\d{4})-(\d{2})-(\d{2})$/)

  if (!match) return ''

  const [, year, month, day] = match.map(Number)
  const lastDay = new Date(year + years, month, 0).getDate()

  return [
    String(year + years).padStart(4, '0'),
    String(month).padStart(2, '0'),
    String(Math.min(day, lastDay)).padStart(2, '0'),
  ].join('-')
}

// Shifts a YYYY-MM-DD string by whole days (UTC, so no timezone drift).
const shiftDays = (value, days) => {
  const match = String(value ?? '').match(/^(\d{4})-(\d{2})-(\d{2})$/)

  if (!match) return ''

  const [, year, month, day] = match.map(Number)
  const shifted = new Date(Date.UTC(year, month - 1, day))

  shifted.setUTCDate(shifted.getUTCDate() + days)

  return shifted.toISOString().slice(0, 10)
}

// Only a contract row that is still new derives its dates. `loadIntoForm`
// rebuilds every saved row as a fresh object, so anything that has been
// through the server never carries the flag and keeps its stored dates when
// the start date or the year is edited.
//
// The flag lives on the row as a NON-ENUMERABLE key on purpose. `cleanRow`
// copies a row with Object.entries, so an ordinary key would be posted to the
// API as contract data. Reading it through the object (rather than holding a
// WeakSet of raw rows) also keeps the check working no matter whether the
// caller was handed the raw row or the reactive proxy Vue passes to the
// template - keying a WeakSet on the raw row made this lookup miss for every
// row, because the proxy is a different object identity.
const NEW_CONTRACT_FLAG = 'isNewContract'

// Saved contracts the user has explicitly re-enabled for editing through the
// row's Edit pencil. See isContractLocked.
//
// Held in a reactive Set rather than as a non-enumerable property on the row.
// Object.defineProperty() on a reactive proxy never reaches Vue's `set` trap -
// BaseReactiveHandler intercepts get/set/deleteProperty/has/ownKeys but has no
// defineProperty - so the value was written straight to the raw object WITHOUT
// triggering a re-render, leaving the row disabled however many times the pencil
// was clicked. A reactive Set tracks on has() and triggers on add()/delete(), and
// both unwrap the row through toRaw, so a lookup by the proxy the template passes
// in still matches. Nothing is written onto the row either way, so it cannot leak
// into the posted contract data the way an ordinary enumerable key would.
const unlockedContracts = reactive(new Set())

const isContractUnlocked = contract => !!contract && unlockedContracts.has(contract)

const markContractAsNew = contract => Object.defineProperty(contract, NEW_CONTRACT_FLAG, { value: true, enumerable: false })

const applyContractDates = contract => {
  if (!contract?.[NEW_CONTRACT_FLAG]) return

  const contractType = normaliseContractType(contract.contractType)

  if (!contract.contractStartDate) return

  const anniversary = addYearsToDate(contract.contractStartDate, contractType)

  contract.contractType = contractType
  contract.contractEndDate = shiftDays(anniversary, -1)
  contract.contractRenewalDate = anniversary
  contract.incrementDate = addYearsToDate(contract.contractStartDate, 1)

  // 1-year contracts have no increment; 2-year contracts can opt into a 2nd-year increment.
  if (contractType === 1) {
    contract.isIncrement = 0
  }
}

const onContractTypeChange = contract => {
  applyContractDates(contract)

  if (normaliseContractType(contract?.contractType) === 1 && contract?.[NEW_CONTRACT_FLAG]) {
    contract.isIncrement = 0
  }
}

// The legacy grid copied the End Date into the Renewal Date whenever the user
// edited the End Date, after the start date had derived the anniversary. Keep
// that second step for new rows only: saved rows are locked while a renewal is
// being entered, and an unlocked saved row keeps its stored dates.
const onContractEndDateChange = contract => {
  if (!contract?.[NEW_CONTRACT_FLAG]) return

  contract.contractRenewalDate = contract.contractEndDate
}

// Latest contract first. Built as a derived view rather than by reordering
// form.contracts, so the array that gets saved keeps its original order and
// each row still carries its true index for removal.
//
// Sorted by start date instead of being reversed because form.contracts is not
// in a dependable order: the server returns the contracts with no ORDER BY
// (EmpMaster::contractDetails), and syncMany re-creates the rows in the posted
// array order on every save, handing out fresh primary keys - so reversing the
// array flips its meaning after each save and the oldest contract ends up first.
// Ordering by the date instead keeps the latest contract on top across reloads.
//
// Rows added through Add Contract are pinned above every saved contract, so a
// newly added contract is the first row in the grid whatever date it is given -
// typing a start date moves it within the added group, never down into the saved
// history. Most recently added sits first, which is the order addContract leaves
// them in (it unshifts onto the front of the array).
//
// Saved contracts follow, latest first, so the remaining rows read as a
// decreasing sequence by start date. Saved rows with no start date (only possible
// on legacy data) sink to the very bottom rather than floating to the top, since
// a row with nothing to sort on cannot be identified as the newest.
const contractsByRecency = computed(() => {
  const rows = form.contracts.map((contract, index) => ({ contract, index }))

  const added = rows.filter(row => row.contract[NEW_CONTRACT_FLAG])
  const saved = rows.filter(row => !row.contract[NEW_CONTRACT_FLAG])

  const dated = []
  const undated = []

  saved.forEach(row => (row.contract.contractStartDate ? dated : undated).push(row))

  dated.sort((a, b) => (a.contract.contractStartDate < b.contract.contractStartDate ? 1 : -1))

  return [...added, ...dated, ...undated]
})

// Rank runs downwards (N, N-1 ... 1) so the latest contract carries the highest
// number at the top of the grid.
const contractRank = row => form.contracts.length - row

// Saved contract rows are read-only until the user clicks the row's Edit pencil.
// Only rows created through Add Contract (or the blank placeholder) carry
// NEW_CONTRACT_FLAG: `loadIntoForm` rebuilds every saved row as a plain object.
// Those new rows are editable straight away; saved rows are unlocked one at a
// time through `unlockedContracts`, and clicking the pencil again re-locks them.
//
// Like NEW_CONTRACT_FLAG the unlock mark is kept off the row itself, so it is
// never posted to the API as contract data by cleanRow's Object.entries copy.
// Disabled is used rather than readonly so the whole row behaves the same way,
// which a readonly switch and select cannot do.
const isContractLocked = contract => !contract?.[NEW_CONTRACT_FLAG] && !isContractUnlocked(contract)

// A row created by Add Contract is already editable, so the pencil has nothing to
// switch on there.
const canToggleContractEdit = contract => !!contract && !contract[NEW_CONTRACT_FLAG]

const toggleContractEdit = contract => {
  if (!canToggleContractEdit(contract)) return

  if (unlockedContracts.has(contract)) unlockedContracts.delete(contract)
  else unlockedContracts.add(contract)
}

// Makes the lock state readable at a glance: a dimmed row is a saved contract
// held read-only because a new one is pending, a tinted row is one the user has
// re-opened through its pencil.
const contractRowClass = contract => {
  if (isContractLocked(contract)) return 'contract-row--locked'
  if (isContractUnlocked(contract)) return 'contract-row--editing'

  return ''
}

// An employee's original contract cannot be a continuation, so the Is Cnt switch
// is disabled on it and its value is forced back to 0.
//
// The first contract is identified by the EARLIEST start date rather than by
// position: the grid is displayed newest-first, and the server returns the
// contracts with no ORDER BY (EmpMaster::contractDetails), so neither the array
// order nor the row order reliably identifies the original contract. Rows with
// no start date yet are skipped so a half-filled row cannot become "first".
const firstContract = computed(() => {
  const dated = form.contracts.filter(contract => !!contract.contractStartDate)

  if (!dated.length) return null

  return dated.reduce((earliest, contract) =>
    contract.contractStartDate < earliest.contractStartDate ? contract : earliest,
  )
})

const isFirstContract = contract => !!firstContract.value && firstContract.value === contract

const enforceFirstContract = () => {
  if (firstContract.value) firstContract.value.isContinueContract = 0
}

// Runs after the v-model has already stored the new start date, so the earliest
// start date is up to date by the time the flag is cleared.
const onContractStartDateChange = contract => {
  applyContractDates(contract)
  enforceFirstContract()
}

// Remark popup. The grid cell is a single-line box too small for a real note, so
// clicking it opens a multi-line editor. The popup binds straight to the row's
// remark, so the text is written as it is typed and clicking outside just closes
// it - there is nothing to lose and no Save step.
//
// The column is TEXT and the API validates remark as nullable|string with no max,
// so no length cap is applied here either.
const isRemarkPopupVisible = ref(false)
const remarkTarget = ref(null)

const openRemarkPopup = contract => {
  if (isContractLocked(contract)) return

  remarkTarget.value = contract
  isRemarkPopupVisible.value = true
}

const addEducation = () => form.education.push(newEdu())
const removeEducation = index => form.education.splice(index, 1)
const addDoc = () => form.docs.push(newDoc())
const removeDoc = index => form.docs.splice(index, 1)

// Files cannot be uploaded before the employee exists: the upload is keyed by
// empID and the server requires it to be a real row. A new employee gets its id
// on the first successful save, so the control stays disabled until then.
const canUploadDocFiles = computed(() => !!recordBeingEdited.value?.empID)

const docFiles = key => docFilesByKey.value[key] ?? []

// Hidden file input per document, keyed by docKey so each card drives its own.
const docFileInputs = reactive({})

const DOC_FILE_MAX_BYTES = 10 * 1024 * 1024
const DOC_FILE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'pdf']

const formatDocFileSize = bytes => {
  const size = Number(bytes) || 0

  if (size < 1024) return `${size} B`
  if (size < 1024 * 1024) return `${Math.round(size / 1024)} KB`

  return `${(size / (1024 * 1024)).toFixed(1)} MB`
}

const docFileIcon = file => (file.extension === 'pdf' ? 'tabler-file-type-pdf' : 'tabler-photo')

// Fetched through $api rather than linked directly: the API authenticates with an
// Authorization header that a plain <a href> would not carry, and the file must
// never be addressable by URL - the response is turned into a blob and released
// again straight after.
const readDocFileBlob = async file => $api(`/salary-emp-docs/${file.empDocFileID}/download`, { responseType: 'blob' })

const downloadDocFile = async file => {
  try {
    const url = URL.createObjectURL(await readDocFileBlob(file))
    const link = document.createElement('a')

    link.href = url
    link.download = file.originalName
    link.click()
    URL.revokeObjectURL(url)
  }
  catch {
    fireErrorAlert('Unable to download the file.')
  }
}

const previewDocFile = async file => {
  try {
    const url = URL.createObjectURL(await readDocFileBlob(file))

    window.open(url, '_blank', 'noopener')
  }
  catch {
    fireErrorAlert('Unable to open the file.')
  }
}

const onDocFilesSelected = async (event, record) => {
  const selected = Array.from(event.target.files ?? [])

  event.target.value = ''

  if (!selected.length) return

  record.uploadingFiles = true

  try {
    for (const file of selected) {
      const extension = (file.name.split('.').pop() ?? '').toLowerCase()

      if (!DOC_FILE_EXTENSIONS.includes(extension)) {
        fireErrorAlert(`${file.name} is not a JPG, JPEG, PNG or PDF file.`)

        continue
      }

      if (file.size > DOC_FILE_MAX_BYTES) {
        fireErrorAlert(`${file.name} is larger than 10 MB.`)

        continue
      }

      const body = new FormData()

      body.append('empID', String(recordBeingEdited.value.empID))
      body.append('docKey', record.docKey)
      body.append('docName', record.docName ?? '')
      body.append('file', file)

      try {
        const { docFile } = await $api('/salary-emp-docs/upload', { method: 'POST', body })

        docFilesByKey.value = {
          ...docFilesByKey.value,
          [record.docKey]: [...docFiles(record.docKey), docFile],
        }
      }
      catch (err) {
        const responseData = err?.response?._data

        fireErrorAlert(firstError(responseData?.errors, responseData?.message) ?? `Unable to upload ${file.name}.`)
      }
    }
  }
  finally {
    record.uploadingFiles = false
  }
}

const removeDocFile = async (file, record) => {
  try {
    await $api(`/salary-emp-docs/${file.empDocFileID}`, { method: 'DELETE' })

    docFilesByKey.value = {
      ...docFilesByKey.value,
      [record.docKey]: docFiles(record.docKey).filter(row => row.empDocFileID !== file.empDocFileID),
    }

    fireSuccessAlert('File removed.')
  }
  catch (err) {
    const responseData = err?.response?._data

    fireErrorAlert(responseData?.message ?? 'Unable to remove the file.')
  }
}

const addFamily = () => form.family.push(newFamily())
const removeFamily = index => form.family.splice(index, 1)
</script>

<template>
  <VRow>
    <VCol cols="12">
      <!-- ======================= LIST VIEW ======================= -->
      <template v-if="viewMode === 'list'">
        <VRow>
          <VCol cols="12">
            <CimhDataTable
              :table="table"
              title="Employee Details"
              subject="salary-emp-details"
              search-placeholder="Search Employee"
              :row-class="row => Number(row.agencyemp) === 1 ? 'agency-row' : undefined"
            >
              <template #toolbar-actions>
                <VTooltip
                  v-if="$can('create', 'salary-emp-details')"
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
                      Add Employee
                    </VBtn>
                  </template>
                  <span>Add Employee</span>
                </VTooltip>
              </template>

              <template #cell-employee="{ row }">
                <div class="d-flex align-center gap-x-3">
                  <VAvatar
                    size="34"
                    color="primary"
                    variant="tonal"
                  >
                    <span class="text-sm">{{ avatarText(employeeName(row)) }}</span>
                  </VAvatar>
                  <div class="d-flex flex-column">
                    <div class="d-flex align-center gap-x-1">
                      <span class="text-body-2 font-weight-medium employee-name-cell">{{ employeeName(row) }}</span>
                      <VTooltip
                        v-if="!hasWorkDetails(row)"
                        location="top"
                        open-delay="0"
                      >
                        <template #activator="{ props: tooltipProps }">
                          <VIcon
                            v-bind="tooltipProps"
                            icon="tabler-info-triangle-inverted"
                            color="#F5B400"
                            size="18"
                            class="work-details-warning"
                            aria-label="Work details not added, salary cannot be generated"
                          />
                        </template>
                        <span>Work details not added, salary cannot be generated.</span>
                      </VTooltip>
                    </div>
                    <span
                      v-for="(line, index) in employeeSubLines(row)"
                      :key="index"
                      class="text-caption text-medium-emphasis"
                    >{{ line }}</span>
                  </div>
                </div>
              </template>

              <template #cell-center="{ row }">
                {{ formatTableCellText(centerTitleById(workDetailOf(row)?.centerID)) || '—' }}
              </template>

              <template #cell-department="{ row }">
                {{ formatTableCellText(departmentTitleById(workDetailOf(row)?.departmentID)) || '—' }}
              </template>

              <template #cell-designation="{ row }">
                {{ formatTableCellText(designationTitleById(workDetailOf(row)?.designationID)) || '—' }}
              </template>

              <template #cell-joiningDate="{ row }">
                {{ ddmmyyyy(workDetailOf(row)?.joiningDate) || '—' }}
              </template>

              <template #cell-status="{ row }">
                <VChip
                  v-if="Number(row.status) === 1"
                  label
                  size="small"
                  color="success"
                >
                  Active
                </VChip>
                <VChip
                  v-else
                  label
                  size="small"
                  color="error"
                >
                  Inactive
                </VChip>
              </template>

              <template #cell-actions="{ row }">
                <div class="d-flex align-center gap-x-1">
                  <IconBtn
                    v-if="$can('update', 'salary-emp-details')"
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
                    v-if="$can('delete', 'salary-emp-details')"
                    title="Delete Row"
                    color="#FF4C51"
                    @click="deleteRecord(row)"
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
      </template>

      <!-- ======================= FORM VIEW ======================= -->
      <VCard v-else>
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
            {{ recordBeingEdited ? `Edit Employee — ${editedEmployeeName}` : 'Add Employee' }}
          </VCardTitle>
          <VCardSubtitle class="ps-3">
            {{ recordBeingEdited ? 'Update personal, contact, bank, contract, work, PF, education, documents and family details.' : 'Fill in the details to add a new employee.' }}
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
            ref="formRef"
            @submit.prevent="save"
          >
            <div class="emp-tabs-shell">
              <VTabs
                v-model="activeTab"
                class="emp-tabs-glass"
                density="comfortable"
                height="44"
                slider-color="transparent"
              >
                <VTab
                  value="personal"
                  class="emp-tab"
                  prepend-icon="tabler-user"
                >
                  Personal
                </VTab>
                <VTab
                  value="work"
                  class="emp-tab"
                  prepend-icon="tabler-briefcase"
                >
                  Work
                </VTab>
                <VTab
                  v-if="canViewSalary"
                  value="salary"
                  class="emp-tab"
                  prepend-icon="tabler-report-money"
                >
                  Salary
                </VTab>
                <VTab
                  value="contact"
                  class="emp-tab"
                  prepend-icon="tabler-phone"
                >
                  Contact
                </VTab>
                <VTab
                  value="family"
                  class="emp-tab"
                  prepend-icon="tabler-users"
                >
                  Family
                </VTab>
                <VTab
                  value="bank"
                  class="emp-tab"
                  prepend-icon="tabler-building-bank"
                >
                  Bank
                </VTab>
                <VTab
                  value="pf"
                  class="emp-tab"
                  prepend-icon="tabler-shield-lock"
                >
                  PF
                </VTab>
                <VTab
                  value="education"
                  class="emp-tab"
                  prepend-icon="tabler-school"
                >
                  Education
                </VTab>
                <VTab
                  value="docs"
                  class="emp-tab"
                  prepend-icon="tabler-file"
                >
                  Documents
                </VTab>
              </VTabs>
            </div>

            <VWindow
              v-model="activeTab"
              class="emp-form-window mt-4"
              crossfade
              :transition-duration="180"
            >
              <!-- Personal -->
              <VWindowItem value="personal">
                <VRow>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <AppTextField
                      v-model="form.empCode"
                      label="Employee Code"
                      :placeholder="recordBeingEdited ? '' : 'Generated automatically on save'"
                      hint="Generated from Application Settings &rarr; Emp Initial Code + employee ID. It cannot be edited."
                      persistent-hint
                      maxlength="20"
                      density="comfortable"
                      readonly
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                    class="d-flex align-center"
                  >
                    <div class="d-flex align-center gap-2">
                      <div class="text-sm font-weight-medium">
                        Employee Status : {{ form.status === 1 ? 'Active' : 'Inactive' }}
                      </div>
                      <VSwitch
                        v-model="form.status"
                        :true-value="1"
                        :false-value="0"
                        density="compact"
                        color="success"
                      />
                    </div>
                  </VCol>
                </VRow>
                <VRow>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <AppTextField
                      v-model="form.empFirstName"
                      label="First Name"
                      placeholder="First name"
                      maxlength="20"
                      density="comfortable"
                      :rules="[requiredValidator]"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <AppTextField
                      v-model="form.empMotherName"
                      label="Mother's Name"
                      placeholder="Mother's name"
                      maxlength="20"
                      density="comfortable"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <AppTextField
                      v-model="form.empFatherName"
                      label="Father's Name"
                      placeholder="Father's name"
                      maxlength="20"
                      density="comfortable"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <AppTextField
                      v-model="form.empLastName"
                      label="Last Name"
                      placeholder="Last name"
                      maxlength="20"
                      density="comfortable"
                    />
                  </VCol>
                </VRow>
                <VRow>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <AppSelect
                      v-model="form.gender"
                      :items="genderOptions"
                      label="Gender"
                      placeholder="Select gender"
                      :rules="[requiredValidator]"
                      density="comfortable"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <div class="d-flex flex-wrap gap-3">
                      <AppTextField
                        v-model="form.dateOfBirth"
                        label="Date of Birth"
                        type="date"
                        density="comfortable"
                        :rules="[requiredValidator]"
                        class="flex-grow-1"
                        style="min-inline-size: 10rem;"
                      />
                      <AppSelect
                        v-model="form.bloodGroup"
                        :items="bloodGroupOptions"
                        label="Blood Group"
                        placeholder="Select"
                        :rules="[requiredValidator]"
                        density="comfortable"
                        style="max-inline-size: 9rem;"
                      />
                    </div>
                  </VCol>
                </VRow>
                <VRow>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <AppSelect
                      v-model="form.residentType"
                      :items="residentOptions"
                      label="Resident Type"
                      placeholder="Select resident type"
                      :rules="[requiredValidator]"
                      density="comfortable"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <AppSelect
                      v-model="form.marritalStatus"
                      :items="maritalOptions"
                      label="Marital Status"
                      placeholder="Select marital status"
                      :rules="[requiredValidator]"
                      density="comfortable"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <AppTextField
                      v-model="form.dateOfMarriage"
                      label="Date of Marriage"
                      type="date"
                      density="comfortable"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <AppTextField
                      v-model="form.spouseName"
                      label="Spouse Name"
                      placeholder="Spouse name"
                      maxlength="20"
                      density="comfortable"
                    />
                  </VCol>
                </VRow>
                <VRow>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <AppSelect
                      v-model="form.qualification"
                      :items="qualificationOptions"
                      label="Qualification"
                      placeholder="Select highest qualification"
                      clearable
                      density="comfortable"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <AppTextField
                      v-model="form.adharNo"
                      label="Aadhaar No"
                      placeholder="Aadhaar number"
                      maxlength="15"
                      density="comfortable"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <AppTextField
                      v-model="form.panNo"
                      label="PAN No"
                      placeholder="PAN number"
                      maxlength="10"
                      uppercase
                      density="comfortable"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <AppTextField
                      v-model="form.drivingLicenseNo"
                      label="Driving License No"
                      placeholder="Driving license number"
                      maxlength="15"
                      density="comfortable"
                    />
                  </VCol>
                </VRow>
              </VWindowItem>

              <!-- Work -->
              <VWindowItem value="work">
                <VRow>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <AppSelect
                      v-model="form.work.centerID"
                      :items="centerOptions"
                      label="Center"
                      placeholder="Select center"
                      clearable
                      density="comfortable"
                      :rules="workRules()"
                      @update:model-value="onCenterChange"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <AppSelect
                      v-model="form.work.companyMasterID"
                      :items="companyOptions"
                      label="Company"
                      placeholder="Select company"
                      clearable
                      density="comfortable"
                      :rules="workRules()"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <AppSelect
                      v-model="form.work.designationID"
                      :items="designationOptions"
                      label="Designation"
                      placeholder="Select designation"
                      clearable
                      density="comfortable"
                      :rules="workRules()"
                      @update:model-value="onDesignationChange"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <AppSelect
                      v-model="form.work.departmentID"
                      :items="departmentOptions"
                      label="Department"
                      placeholder="Select department"
                      clearable
                      density="comfortable"
                      :rules="workRules()"
                    />
                  </VCol>
                </VRow>
                <VRow>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <AppSelect
                      v-model="form.work.gradeID"
                      :items="gradeOptions"
                      label="Grade"
                      placeholder="Select grade"
                      clearable
                      density="comfortable"
                      :rules="workRules()"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <AppSelect
                      v-model="form.work.agencyID"
                      :items="agencyOptionsRef"
                      label="Agency"
                      placeholder="Select agency"
                      clearable
                      density="comfortable"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <AppTextField
                      v-model="form.work.joiningDate"
                      label="Joining Date"
                      type="date"
                      density="comfortable"
                      :rules="workRules()"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                    class="d-flex align-center"
                  >
                    <div class="d-flex align-center gap-2">
                      <div class="text-sm font-weight-medium">
                        Add CL : {{ form.work.addCLflag === 1 ? 'Yes' : 'No' }}
                      </div>
                      <VSwitch
                        v-model="form.work.addCLflag"
                        :true-value="1"
                        :false-value="0"
                        density="compact"
                        color="success"
                      />
                    </div>
                  </VCol>
                </VRow>

                <div class="d-flex align-center justify-space-between flex-wrap gap-3 mt-4">
                  <div>
                    <div class="text-h6">
                      Employee Contracts
                    </div>
                    <div class="text-body-2 text-medium-emphasis">
                      Add and manage contract periods, increments, and contract dates.
                    </div>
                  </div>

                  <div class="d-flex justify-end gap-2">
                    <AppRulesBtn
                      page-key="salary-emp-details"
                      tab-key="work"
                    />

                    <VTooltip
                      location="bottom end"
                      open-delay="0"
                    >
                      <template #activator="{ props: tooltipProps }">
                        <VBtn
                          v-bind="tooltipProps"
                          prepend-icon="tabler-plus"
                          color="primary"
                          variant="tonal"
                          size="small"
                          @click="addContract"
                        >
                          Add New Contract
                        </VBtn>
                      </template>
                      <span>Saved contracts are read-only until you click the pencil on a row to edit it.</span>
                    </VTooltip>
                  </div>
                </div>

                <div class="cimh-table-wrap mt-4">
                  <table
                    class="cimh-table cimh-table--borderless"
                    style="inline-size: 100%;"
                  >
                    <thead>
                      <tr>
                        <th
                          scope="col"
                          style="inline-size: 28px;"
                        >
                          #
                        </th>
                        <th scope="col">
                          CNT DT
                        </th>
                        <th scope="col">
                          Start DT
                        </th>
                        <th scope="col">
                          Period
                        </th>
                        <th scope="col">
                          Incr DT
                        </th>
                        <th
                          scope="col"
                          class="contract-switch-cell contract-increment-cell"
                        >
                          Is Incr
                        </th>
                        <th scope="col">
                          CNT End DT
                        </th>
                        <th scope="col">
                          Last Work Day
                        </th>
                        <th
                          scope="col"
                          class="contract-remark-cell"
                        >
                          Remark
                        </th>
                        <th
                          scope="col"
                          class="contract-iscnt-cell"
                        >
                          IS CON
                        </th>
                        <th
                          scope="col"
                          class="cimh-table__actions-cell contract-actions-cell"
                          style="text-align: end;"
                        >
                          Actions
                        </th>
                      </tr>
                    </thead>

                    <tbody>
                      <tr
                        v-for="({ contract, index }, row) in contractsByRecency"
                        :key="index"
                        :class="contractRowClass(contract)"
                      >
                        <td style="text-align: center;">
                          {{ contractRank(row) }}
                        </td>

                        <td>
                          <AppTextField
                            v-model="contract.contractDate"
                            class="contract-date-field"
                            type="date"
                            density="comfortable"
                            hide-details="auto"
                            :rules="contractRules(contract)"
                            :disabled="isContractLocked(contract)"
                          />
                        </td>
                        <td>
                          <AppTextField
                            v-model="contract.contractStartDate"
                            class="contract-date-field"
                            type="date"
                            density="comfortable"
                            hide-details="auto"
                            :rules="contractRules(contract)"
                            :disabled="isContractLocked(contract)"
                            @update:model-value="onContractStartDateChange(contract)"
                          />
                        </td>
                        <td>
                          <AppSelect
                            v-model="contract.contractType"
                            :items="contractYearOptions"
                            placeholder="Period"
                            density="comfortable"
                            hide-details="auto"
                            class="contract-year-field"
                            :rules="contractRules(contract)"
                            :disabled="isContractLocked(contract)"
                            @update:model-value="onContractTypeChange(contract)"
                          />
                        </td>

                        <td>
                          <AppTextField
                            v-model="contract.incrementDate"
                            class="contract-date-field"
                            type="date"
                            density="comfortable"
                            hide-details="auto"
                            :rules="contractRules(contract)"
                            :disabled="isContractLocked(contract)"
                          />
                        </td>

                        <td class="contract-switch-cell contract-increment-cell">
                          <VCheckbox
                            v-if="normaliseContractType(contract.contractType) === 2"
                            v-model="contract.isIncrement"
                            :true-value="1"
                            :false-value="0"
                            :disabled="isContractLocked(contract)"
                            color="success"
                            density="compact"
                            hide-details
                            title="Second year increment"
                          />
                          <span
                            v-else
                            class="text-medium-emphasis text-caption"
                          >
                            N/A
                          </span>
                        </td>

                        <td>
                          <AppTextField
                            v-model="contract.contractEndDate"
                            class="contract-date-field"
                            type="date"
                            density="comfortable"
                            hide-details="auto"
                            :rules="contractRules(contract)"
                            :disabled="isContractLocked(contract)"
                            @update:model-value="onContractEndDateChange(contract)"
                          />
                        </td>

                        <td>
                          <AppTextField
                            v-model="contract.lastWorkingDate"
                            class="contract-date-field"
                            type="date"
                            density="comfortable"
                            hide-details="auto"
                            :disabled="isContractLocked(contract)"
                          />
                        </td>

                        <td
                          class="contract-remark-cell"
                          @click="openRemarkPopup(contract)"
                        >
                          <AppTextField
                            v-model="contract.remark"
                            class="contract-remark-field"
                            placeholder="Click to add a remark"
                            density="comfortable"
                            hide-details="auto"
                            readonly
                            :disabled="isContractLocked(contract)"
                          />
                        </td>

                        <td class="contract-switch-cell contract-iscnt-cell">
                          <VSwitch
                            v-model="contract.isContinueContract"
                            :true-value="1"
                            :false-value="0"
                            :disabled="isContractLocked(contract) || isFirstContract(contract)"
                            color="success"
                            density="compact"
                            hide-details
                          />
                        </td>

                        <td class="cimh-table__actions-cell contract-actions-cell">
                          <div class="d-flex align-center justify-end gap-x-0">
                            <IconBtn
                              v-if="canToggleContractEdit(contract)"
                              color="#00BAD1"
                              :title="isContractUnlocked(contract) ? 'Lock Contract' : 'Edit Contract'"
                              :variant="isContractUnlocked(contract) ? 'tonal' : 'text'"
                              @click="toggleContractEdit(contract)"
                            >
                              <VIcon
                                size="20"
                                icon="tabler-pencil"
                              />
                            </IconBtn>

                            <IconBtn
                              color="#FF4C51"
                              title="Remove Contract"
                              :disabled="isContractLocked(contract)"
                              @click="removeContract(index)"
                            >
                              <VIcon
                                size="20"
                                icon="tabler-trash"
                              />
                            </IconBtn>
                          </div>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>

                <!--
                  Remark editor: binds straight to the row, so clicking outside
                  closes without losing anything typed.
                -->
                <VDialog
                  v-model="isRemarkPopupVisible"
                  max-width="640"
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
                            icon="tabler-file-pencil"
                            size="24"
                          />
                        </VAvatar>
                      </template>

                      <VCardTitle class="ps-3">
                        Contract Remark
                      </VCardTitle>
                      <VCardSubtitle class="ps-3">
                        Saved as you type. Click outside to close.
                      </VCardSubtitle>

                      <template #append>
                        <IconBtn @click="isRemarkPopupVisible = false">
                          <VIcon
                            icon="tabler-x"
                            size="22"
                          />
                        </IconBtn>
                      </template>
                    </VCardItem>

                    <VDivider />

                    <VCardText class="pa-6">
                      <VTextarea
                        v-if="remarkTarget"
                        v-model="remarkTarget.remark"
                        placeholder="Write the remark for this contract..."
                        rows="6"
                        auto-grow
                        density="comfortable"
                        hide-details="auto"
                      />
                    </VCardText>
                  </VCard>
                </VDialog>
              </VWindowItem>

              <!-- Salary -->
              <VWindowItem
                v-if="canViewSalary"
                value="salary"
              >
                <VAlert
                  v-if="!recordBeingEdited"
                  type="info"
                  variant="tonal"
                  class="mb-4"
                >
                  Save the employee first. Salary details will be saved for this employee after the employee record exists.
                </VAlert>

                <VAlert
                  v-else-if="!form.salary.empSalMasterID"
                  type="warning"
                  variant="tonal"
                  class="mb-4"
                >
                  No salary record found for this employee. Fill the details below and click Save to create it.
                </VAlert>

                <!-- Row 1: employee, grade and effective date, read-only like Salary Master. -->
                <div class="d-flex flex-wrap gap-4">
                  <AppSelect
                    :model-value="form.salary.empID ?? recordBeingEdited?.empID ?? null"
                    :items="recordBeingEdited ? [{ title: salaryEmployeeTitle, value: recordBeingEdited.empID }] : []"
                    label="Employee"
                    placeholder="Employee"
                    readonly
                    density="comfortable"
                    class="flex-1-1-0"
                  />

                  <AppSelect
                    :model-value="form.salary.gradeID ?? form.work.gradeID ?? null"
                    :items="gradeOptions"
                    label="Grade"
                    placeholder="Select a Grade"
                    readonly
                    density="comfortable"
                    class="flex-1-1-0"
                  />

                  <AppTextField
                    :model-value="form.salary.effectiveFrom || form.work.joiningDate || ''"
                    label="Effective From"
                    type="date"
                    readonly
                    density="comfortable"
                    class="flex-1-1-0"
                  />
                </div>

                <!-- Three labelled columns: Basic 25%, Allowances 25%, Deductions 33.3333%. -->
                <div class="d-flex flex-wrap ga-6 mt-6">
                  <div style="flex: 0 0 25%;">
                    <div class="cimh-form-column-title mb-3">
                      Basic
                    </div>

                    <VTextField
                      v-model.number="form.salary.basicSalAmt"
                      label="Basic Salary Amount"
                      class="cimh-number-field"
                      type="number"
                      min="0"
                      step="0.01"
                      placeholder="e.g. 6000"
                      density="comfortable"
                      :rules="salaryBasicRules"
                      :readonly="!canEditSalary"
                    />
                  </div>

                  <div style="flex: 0 0 25%;">
                    <div class="cimh-form-column-title mb-3">
                      Allowances
                    </div>

                    <VTextField
                      v-model.number="form.salary.DA"
                      label="DA"
                      class="cimh-number-field"
                      type="number"
                      min="0"
                      step="0.01"
                      placeholder="e.g. 2000"
                      density="comfortable"
                      :readonly="!canEditSalary"
                    />

                    <VTextField
                      v-model.number="form.salary.CONV"
                      label="CONV"
                      class="cimh-number-field mt-3"
                      type="number"
                      min="0"
                      step="0.01"
                      placeholder="e.g. 0"
                      density="comfortable"
                      :readonly="!canEditSalary"
                    />
                  </div>

                  <div style="flex: 0 0 33.3333%;">
                    <div class="cimh-form-column-title mb-3">
                      Deductions
                    </div>

                    <div class="d-flex flex-wrap ga-4">
                      <div class="flex-1-1-0">
                        <div class="d-flex align-center justify-start ga-3">
                          <div class="text-sm font-weight-medium">
                            PF
                          </div>
                          <VSwitch
                            v-model="form.salary.PF"
                            :true-value="1"
                            :false-value="0"
                            density="compact"
                            color="success"
                            :readonly="!canEditSalary"
                          />
                        </div>

                        <div class="d-flex align-center justify-start ga-3 mt-3">
                          <div class="text-sm font-weight-medium">
                            PT
                          </div>
                          <VSwitch
                            v-model="form.salary.PT"
                            :true-value="1"
                            :false-value="0"
                            density="compact"
                            color="success"
                            :readonly="!canEditSalary"
                          />
                        </div>
                      </div>

                      <div class="flex-1-1-0">
                        <div class="d-flex align-center justify-start ga-3">
                          <div class="text-sm font-weight-medium">
                            ESI
                          </div>
                          <VSwitch
                            v-model="form.salary.ESI"
                            :true-value="1"
                            :false-value="0"
                            density="compact"
                            color="success"
                            :readonly="!canEditSalary"
                          />
                        </div>

                        <div class="d-flex align-center justify-start ga-3 mt-3">
                          <div class="text-sm font-weight-medium">
                            LWF
                          </div>
                          <VSwitch
                            v-model="form.salary.LWF"
                            :true-value="1"
                            :false-value="0"
                            density="compact"
                            color="success"
                            :readonly="!canEditSalary"
                          />
                        </div>
                      </div>

                      <div class="flex-1-1-0">
                        <div class="d-flex align-center justify-start ga-3">
                          <div class="text-sm font-weight-medium">
                            Cut 25%
                          </div>
                          <VSwitch
                            v-model="form.salary.cut25"
                            :true-value="1"
                            :false-value="0"
                            density="compact"
                            color="success"
                            :readonly="!canEditSalary"
                          />
                        </div>
                      </div>
                    </div>
                  </div>
                </div>

                <VDivider class="mt-6" />

                <div class="d-flex flex-wrap gap-4 mt-6">
                  <div
                    style="flex: 0 0 33.3333%;"
                    aria-hidden="true"
                  />

                  <div style="flex: 0 0 25%;">
                    <div class="text-sm font-weight-medium text-disabled mb-2">
                      Gross Salary
                    </div>

                    <div class="d-flex align-center justify-space-between pa-3 rounded-lg bg-surface">
                      <div class="text-h6 font-weight-medium">
                        {{ salaryTotal }}
                      </div>
                    </div>
                  </div>

                  <div style="flex: 0 0 33.3333%;">
                    <div class="text-sm font-weight-medium text-disabled mb-2">
                      Salary Mode
                    </div>

                    <AppSelect
                      v-model="form.salary.salaryMode"
                      :items="salaryModeOptions"
                      placeholder="Select Bank or Cash"
                      clearable
                      density="comfortable"
                      :readonly="!canEditSalary"
                    />
                  </div>
                </div>
              </VWindowItem>

              <!-- Contact -->
              <VWindowItem value="contact">
                <VRow>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <AppTextField
                      v-model.number="form.contact.mobNo1"
                      label="Mobile No 1"
                      type="number"
                      min="0"
                      placeholder="Mobile number"
                      density="comfortable"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <AppTextField
                      v-model.number="form.contact.mobNo2"
                      label="Mobile No 2"
                      type="number"
                      min="0"
                      placeholder="Mobile number"
                      density="comfortable"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <AppTextField
                      v-model.number="form.contact.residenceNo1"
                      label="Residence No"
                      type="number"
                      min="0"
                      placeholder="Residence number"
                      density="comfortable"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <AppTextField
                      v-model="form.contact.emailID1"
                      label="Email"
                      placeholder="Email address"
                      type="email"
                      maxlength="50"
                      density="comfortable"
                    />
                  </VCol>
                </VRow>
                <VRow>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <AppSelect
                      v-model="form.contact.countryID"
                      :items="countryOptions"
                      label="Country"
                      placeholder="Select country"
                      clearable
                      density="comfortable"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <AppSelect
                      v-model="form.contact.stateID"
                      :items="stateOptions"
                      label="State"
                      placeholder="Select state"
                      clearable
                      density="comfortable"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <AppTextField
                      v-model="form.contact.city"
                      label="City"
                      placeholder="City"
                      maxlength="30"
                      density="comfortable"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <AppTextField
                      v-model.number="form.contact.currentPincode"
                      label="Current Pincode"
                      type="number"
                      min="0"
                      placeholder="Pincode"
                      density="comfortable"
                    />
                  </VCol>
                </VRow>
                <VRow>
                  <VCol cols="12">
                    <VTextarea
                      v-model="form.contact.currentAddress"
                      label="Current Address"
                      placeholder="Residential address"
                      auto-grow
                      rows="2"
                      density="comfortable"
                    />
                    <VCheckbox
                      v-model="copyCenterAddress"
                      label="Same As Center Address"
                      density="compact"
                      hide-details
                      :disabled="!form.work.centerID"
                      @update:model-value="onCopyCenterAddress"
                    />
                  </VCol>
                </VRow>

                <VDivider class="my-4" />

                <VRow>
                  <VCol
                    cols="12"
                    md="9"
                  >
                    <VTextarea
                      v-model="form.contact.permanentAddress"
                      label="Permanent Address"
                      placeholder="Permanent address"
                      auto-grow
                      rows="2"
                      density="comfortable"
                    />
                    <VCheckbox
                      v-model="copyCurrentAddress"
                      label="Same As Current Address"
                      density="compact"
                      hide-details
                      @update:model-value="onCopyCurrentAddress"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <AppTextField
                      v-model.number="form.contact.permanentPincode"
                      label="Permanent Pincode"
                      type="number"
                      min="0"
                      placeholder="Pincode"
                      density="comfortable"
                    />
                  </VCol>
                </VRow>
              </VWindowItem>

              <!-- Family -->
              <VWindowItem value="family">
                <VBtn
                  prepend-icon="tabler-plus"
                  color="primary"
                  variant="tonal"
                  size="small"
                  @click="addFamily"
                >
                  Add Family Member
                </VBtn>

                <div
                  v-if="!form.family.length"
                  class="text-body-2 text-disabled mt-4"
                >
                  No family members added yet.
                </div>

                <VCard
                  v-for="(member, index) in form.family"
                  :key="index"
                  variant="outlined"
                  class="mt-4 pa-4"
                >
                  <div class="d-flex align-center justify-space-between mb-2">
                    <span class="text-sm font-weight-medium">Family Member {{ index + 1 }}</span>
                    <IconBtn
                      color="#FF4C51"
                      title="Remove"
                      @click="removeFamily(index)"
                    >
                      <VIcon
                        size="20"
                        icon="tabler-trash"
                      />
                    </IconBtn>
                  </div>

                  <VRow>
                    <VCol
                      cols="12"
                      sm="6"
                      md="4"
                    >
                      <AppTextField
                        v-model="member.personFullName"
                        label="Full Name"
                        placeholder="Full name"
                        maxlength="50"
                        :rules="[requiredValidator]"
                        density="comfortable"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      sm="6"
                      md="4"
                    >
                      <AppSelect
                        v-model="member.relationID"
                        :items="relationOptions"
                        label="Relation"
                        placeholder="Select relation"
                        :rules="[requiredValidator]"
                        clearable
                        density="comfortable"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      sm="6"
                      md="4"
                    >
                      <AppTextField
                        v-model.number="member.mobileNo"
                        label="Mobile No"
                        type="number"
                        min="0"
                        placeholder="Mobile number"
                        density="comfortable"
                      />
                    </VCol>
                  </VRow>
                  <VTextarea
                    v-model="member.address"
                    label="Address"
                    placeholder="Address"
                    auto-grow
                    rows="2"
                    density="comfortable"
                    class="mt-4"
                  />
                </VCard>
              </VWindowItem>

              <!-- Bank -->
              <VWindowItem value="bank">
                <VRow>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <AppSelect
                      v-model="form.bank.bankName"
                      :items="bankOptions"
                      label="Bank Name"
                      placeholder="Select bank"
                      :rules="hasSignificant(form.bank) ? [requiredValidator] : []"
                      clearable
                      density="comfortable"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <AppTextField
                      v-model="form.bank.bankBranch"
                      label="Bank Branch"
                      placeholder="Branch name"
                      maxlength="100"
                      :rules="hasSignificant(form.bank) ? [requiredValidator] : []"
                      density="comfortable"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <AppTextField
                      v-model="form.bank.IFSCCode"
                      label="IFSC Code"
                      placeholder="IFSC code"
                      maxlength="15"
                      uppercase
                      density="comfortable"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    sm="6"
                    lg="3"
                  >
                    <AppTextField
                      v-model="form.bank.bankAccNo"
                      label="Bank Account No"
                      placeholder="Account number"
                      maxlength="20"
                      density="comfortable"
                    />
                  </VCol>
                </VRow>
              </VWindowItem>

              <!-- PF -->
              <VWindowItem value="pf">
                <VRow>
                  <VCol
                    cols="12"
                    md="6"
                  >
                    <VRow>
                      <VCol
                        cols="12"
                        sm="6"
                      >
                        <AppTextField
                          v-model="form.pf.UANNo"
                          label="UAN No"
                          placeholder="Universal Account Number"
                          maxlength="16"
                          density="comfortable"
                        />
                      </VCol>
                      <VCol
                        cols="12"
                        sm="6"
                      >
                        <AppTextField
                          v-model="form.pf.PFEnrollmentDate"
                          label="PF Enrollment Date"
                          type="date"
                          density="comfortable"
                        />
                      </VCol>
                    </VRow>
                  </VCol>
                </VRow>
                <VRow>
                  <VCol
                    cols="12"
                    md="6"
                  />
                </VRow>
              </VWindowItem>

              <!-- Education -->
              <VWindowItem value="education">
                <VBtn
                  prepend-icon="tabler-plus"
                  color="primary"
                  variant="tonal"
                  size="small"
                  @click="addEducation"
                >
                  Add Qualification
                </VBtn>

                <div
                  v-if="!form.education.length"
                  class="text-body-2 text-disabled mt-4"
                >
                  No education details added yet.
                </div>

                <VCard
                  v-for="(record, index) in form.education"
                  :key="index"
                  variant="outlined"
                  class="mt-4 pa-4"
                >
                  <div class="d-flex align-center justify-space-between mb-2">
                    <span class="text-sm font-weight-medium">Qualification {{ index + 1 }}</span>
                    <IconBtn
                      color="#FF4C51"
                      title="Remove"
                      @click="removeEducation(index)"
                    >
                      <VIcon
                        size="20"
                        icon="tabler-trash"
                      />
                    </IconBtn>
                  </div>

                  <VRow>
                    <VCol
                      cols="12"
                      sm="6"
                      md="4"
                    >
                      <AppSelect
                        v-model="record.educationTypeID"
                        :items="educationTypeOptions"
                        label="Qualification Type"
                        placeholder="Select qualification"
                        :rules="[requiredValidator]"
                        clearable
                        density="comfortable"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      sm="6"
                      md="4"
                    >
                      <AppTextField
                        v-model="record.instituteName"
                        label="Institute Name"
                        placeholder="Institute name"
                        maxlength="100"
                        density="comfortable"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      sm="6"
                      md="4"
                    >
                      <AppTextField
                        v-model="record.location"
                        label="Location"
                        placeholder="Institute location"
                        maxlength="50"
                        density="comfortable"
                      />
                    </VCol>
                  </VRow>
                </VCard>
              </VWindowItem>

              <!-- Documents -->
              <VWindowItem value="docs">
                <VBtn
                  prepend-icon="tabler-plus"
                  color="primary"
                  variant="tonal"
                  size="small"
                  @click="addDoc"
                >
                  Add Document
                </VBtn>

                <div
                  v-if="!form.docs.length"
                  class="text-body-2 text-disabled mt-4"
                >
                  No documents added yet.
                </div>

                <VCard
                  v-for="(record, index) in form.docs"
                  :key="index"
                  variant="outlined"
                  class="mt-4 pa-4"
                >
                  <div class="d-flex align-center justify-space-between mb-2">
                    <span class="text-sm font-weight-medium">Document {{ index + 1 }}</span>
                    <IconBtn
                      color="#FF4C51"
                      title="Remove"
                      @click="removeDoc(index)"
                    >
                      <VIcon
                        size="20"
                        icon="tabler-trash"
                      />
                    </IconBtn>
                  </div>

                  <VRow>
                    <VCol
                      cols="12"
                      sm="6"
                    >
                      <AppSelect
                        v-model="record.docTypeID"
                        :items="docTypeOptions"
                        label="Document Type"
                        placeholder="Select document type"
                        :rules="[requiredValidator]"
                        clearable
                        density="comfortable"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      sm="6"
                    >
                      <AppTextField
                        v-model="record.docName"
                        label="Document Name / No"
                        placeholder="Document name or number"
                        maxlength="50"
                        density="comfortable"
                      />
                    </VCol>
                  </VRow>

                  <VDivider class="my-4" />

                  <div class="d-flex flex-wrap align-center justify-space-between ga-2">
                    <span class="text-sm font-weight-medium">Files</span>

                    <input
                      :ref="el => (docFileInputs[record.docKey] = el)"
                      type="file"
                      multiple
                      class="d-none"
                      accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                      @change="onDocFilesSelected($event, record)"
                    >

                    <VBtn
                      variant="tonal"
                      color="primary"
                      size="small"
                      prepend-icon="tabler-upload"
                      :disabled="!canUploadDocFiles"
                      :loading="record.uploadingFiles"
                      @click="docFileInputs[record.docKey]?.click()"
                    >
                      Upload Files
                    </VBtn>
                  </div>

                  <div
                    v-if="!canUploadDocFiles"
                    class="text-caption text-medium-emphasis mt-2"
                  >
                    Save the employee first, then files can be attached.
                  </div>
                  <div
                    v-else
                    class="text-caption text-medium-emphasis mt-2"
                  >
                    JPG, JPEG, PNG or PDF up to 10MB.
                  </div>

                  <div
                    v-if="docFiles(record.docKey).length"
                    class="d-flex flex-column ga-2 mt-3"
                  >
                    <div
                      v-for="file in docFiles(record.docKey)"
                      :key="file.empDocFileID"
                      class="d-flex align-center ga-3 px-3 py-2 rounded border"
                    >
                      <VIcon
                        size="20"
                        :icon="docFileIcon(file)"
                        color="primary"
                      />

                      <span class="text-body-2 text-truncate flex-grow-1">{{ file.originalName }}</span>

                      <span class="text-caption text-medium-emphasis">{{ formatDocFileSize(file.sizeBytes) }}</span>

                      <VBtn
                        v-if="file.extension !== 'pdf'"
                        icon
                        variant="text"
                        size="small"
                        title="Preview"
                        aria-label="Preview"
                        @click="previewDocFile(file)"
                      >
                        <VIcon
                          size="18"
                          icon="tabler-eye"
                        />
                      </VBtn>

                      <VBtn
                        icon
                        variant="text"
                        size="small"
                        title="Download"
                        aria-label="Download"
                        @click="downloadDocFile(file)"
                      >
                        <VIcon
                          size="18"
                          icon="tabler-download"
                        />
                      </VBtn>

                      <IconBtn
                        color="#FF4C51"
                        title="Remove File"
                        @click="removeDocFile(file, record)"
                      >
                        <VIcon
                          size="18"
                          icon="tabler-trash"
                        />
                      </IconBtn>
                    </div>
                  </div>

                  <div
                    v-else
                    class="text-body-2 text-disabled mt-3"
                  >
                    No files uploaded for this document.
                  </div>
                </VCard>
              </VWindowItem>
            </VWindow>

            <VDivider class="mt-6" />

            <div class="d-flex justify-center align-center gap-2 mt-4">
              <VBtn
                type="button"
                color="error"
                @click="goBackToList"
              >
                Cancel
              </VBtn>
              <VBtn
                type="submit"
                :loading="isSaving"
                :disabled="!hasRequiredPersonalDetails"
              >
                {{ saveButtonLabel }}
              </VBtn>
              <span
                v-if="!hasRequiredPersonalDetails"
                class="text-caption text-disabled"
              >
                Complete the required personal details to enable saving.
              </span>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VCol>
  </VRow>
</template>

<style scoped>
.emp-tabs-shell {
  display: inline-flex;
  align-items: center;
  max-width: 100%;
  margin: 0 0 8px;
  padding: 6px;
  border: 1px solid rgba(var(--v-theme-on-surface), 0.08);
  border-radius: 9999px;
  background: rgba(var(--v-theme-on-surface), 0.045);
  -webkit-backdrop-filter: blur(14px) saturate(120%);
  backdrop-filter: blur(14px) saturate(120%);
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.6);
}

:deep(.emp-tabs-glass) {
  min-height: 44px;
  border-bottom: 0 !important;
  background: transparent;
}

:deep(.emp-tabs-glass .v-slide-group__container) {
  border-bottom: 0 !important;
}

:deep(.emp-tabs-glass .v-slide-group__content) {
  gap: 14px;
}

:deep(.emp-tab) {
  min-block-size: 38px;
  min-inline-size: 0;
  margin: 2px;
  padding-inline: 24px !important;
  border-radius: 9999px !important;
  color: rgba(var(--v-theme-on-surface), 0.7);
  font-weight: 500;
  letter-spacing: 0.01em;
  text-transform: none;
  transition: background-color 0.2s cubic-bezier(0.4, 0, 0.2, 1), color 0.2s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.2s cubic-bezier(0.4, 0, 0.2, 1), transform 0.2s cubic-bezier(0.4, 0, 0.2, 1);
}

:deep(.emp-form-window .v-window__container) {
  transition: height 0.18s cubic-bezier(0.4, 0, 0.2, 1);
}

:deep(.emp-form-window .v-window-crossfade-transition-enter-active),
:deep(.emp-form-window .v-window-crossfade-transition-leave-active) {
  transition-duration: 180ms;
  transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
}

@media (prefers-reduced-motion: reduce) {
  :deep(.emp-tab),
  :deep(.emp-form-window .v-window__container),
  :deep(.emp-form-window .v-window-crossfade-transition-enter-active),
  :deep(.emp-form-window .v-window-crossfade-transition-leave-active) {
    transition-duration: 0s;
  }
}

:deep(.emp-tab:hover:not(.v-tab--selected)) {
  background: rgba(var(--v-theme-primary), 0.08);
  color: rgb(var(--v-theme-on-surface));
}

:deep(.emp-tab.v-tab--selected) {
  background: rgb(var(--v-theme-primary)) !important;
  box-shadow: 0 2px 6px rgba(var(--v-theme-primary), 0.28);
  color: rgb(var(--v-theme-on-primary)) !important;
  font-weight: 600;
}

:deep(.emp-tab .v-tab__slider),
:deep(.emp-tab:hover .v-tab__slider),
:deep(.emp-tab:focus-visible .v-tab__slider),
:deep(.emp-tab--selected .v-tab__slider) {
  display: none !important;
  block-size: 0 !important;
  opacity: 0 !important;
}

:deep(.emp-tab .v-btn__overlay),
:deep(.emp-tab .v-btn__underlay) {
  border-radius: 9999px;
}

.v-theme--dark .emp-tabs-shell {
  border-color: rgba(255, 255, 255, 0.08);
  background: rgba(255, 255, 255, 0.07);
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.06);
}

.v-theme--dark .emp-tab {
  color: rgba(var(--v-theme-on-surface), 0.78);
}

.v-theme--dark .emp-tab:hover:not(.v-tab--selected) {
  background: rgba(var(--v-theme-primary), 0.16);
  color: rgb(var(--v-theme-on-surface));
}

.v-theme--dark .emp-tab.v-tab--selected {
  background: rgb(var(--v-theme-primary)) !important;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.24);
  color: rgb(var(--v-theme-on-primary)) !important;
}

@media (max-width: 960px) {
  .emp-tabs-shell {
    display: flex;
    inline-size: 100%;
  }
}

.search-field :deep(.v-input__details) {
  min-height: 18px;
  padding-top: 0;
}

/* Contract-grid column widths, gutters and row states live in
   resources/styles/styles.scss under the `.cimh-table--borderless` prefix rather
   than here. They are grid layout, not component styling, and the borderless grid
   is this contract grid only - keeping them global also means they no longer
   depend on a scope attribute reaching AppTextField's root element, which is what
   silently stopped them matching. */
.contract-row--locked .contract-date-field,
.contract-row--locked .contract-remark-field {
  opacity: 0.6;
}

.contract-row--editing {
  background-color: rgba(var(--v-theme-primary), 0.05);
}

/* Legacy parity: agency employees are called out in red in the employee list. */
.agency-row > td {
  color: rgb(var(--v-theme-error));
}

.employee-name-cell {
  color: rgb(var(--v-theme-on-background));
}

.agency-row .employee-name-cell {
  color: inherit;
}
</style>
