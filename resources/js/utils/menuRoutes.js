/**
 * Legacy Chaitanya menus/forms are keyed by WinForms-style names such as
 * `bankmasterform`, while this Vue app routes by names such as `masters-bank`.
 *
 * Keeping the translation here means the backend can keep using the original
 * legacy subjects for authorization while the frontend can resolve real routes
 * and add matching CASL aliases for the same page.
 */
const LEGACY_ROUTE_NAMES = {
  'dashboard': 'dashboard',
  'usermasterform': 'acl-users',
  'locationmasterform': 'masters-location',
  'empmasterform': 'salary-emp-details',
  'departmentmasterform': 'masters-department',
  'salarymasterform': 'masters-salarymaster',
  'designationmasterform': 'masters-designation',
  'relationmasterform': 'masters-relation',
  'educationtypemasterform': 'masters-educationtype',
  'grademasterform': 'masters-grade',
  'statemasterform': 'masters-state',
  'centermasterform': 'masters-center',
  'doctypemasterform': 'masters-doctype',
  'userrolemasterform': 'acl-roles',
  'menumasterform': 'acl-menus',
  'formmasterform': 'acl-forms',
  'formbuttonmasterform': 'acl-buttons',
  'pfmasterform': null,
  'ptmasterform': null,
  'advschedulingform': 'salary-advscheduling',
  'empleavedetailsform': 'salary-emp-leave-details',
  'monthlysaltransactionform': 'salary-monthly-salary',
  'empsalarymasterform': 'salary-emp-salary-master',
  'leavetypemasterform': 'masters-leavetype',
  'shiftmanagementform': null,
  'shiftallocationform': null,
  'empotherdeduction': 'salary-emp-other-deduction',
  'empattendanceform': 'salary-emp-attendance',
  'patientmasterform': 'patients-list',
  'patientvoucherform': 'patients-voucher',
  'patientvouchermanageform': 'patients-voucher',
  'medicinetypemasterform': 'masters-medicinetype',
  'vouchertypemasterform': 'masters-vouchertype',
  'patientadmissionform': 'patients-admission',
  'patientreceiptform': 'patients-receipt',
  'patientchequedetailsform': null,
  'patientdischargesummaryform': 'patients-dischargesummary',
  'patientdischargeintimationform': 'patients-admission',
  'redepositdishonourchequeform': null,
  'patientdischargeform': 'patients-admission',
  'bankmasterform': 'masters-bank',
  'banktransaction': 'masters-bank',
  'patientrefundform': null,
  'journalvoucherform': 'patients-journalvoucher',
  'paymentrefundintimation': null,
  'singlebillgeneration': 'patients-allbillgeneration',
  'referedbymasterform': 'masters-referenceby',
  'countrymasterform': 'masters-country',
  'citymasterform': 'masters-city',
  'bloodgroupmasterform': 'masters-bloodgroup',
  'titleprefixmasterform': 'masters-titleprefix',
  'patientexpensesmasterform': 'masters-patientexpenses',
  'patientleavesform': 'patients-leave',
  'empseperationmasterform': 'salary-emp-separation',
  'empseperation': 'salary-emp-separation',
  'empadvancesvoucher': 'salary-empadvancereturnvoucher',
  'empadvancereport': 'reports',
  'empcontractreport': 'reports-empcontractreport',
  'empleavereport': 'reports',
  'medicinemasterform': 'masters-medicinemaster',
  'salaryremarksform': 'salary-salary-remarks',
  'payreceiveform': 'office-payment-receive',
  'vehiclemasterform': 'masters-vehicle',
  'vehiclevouchermaster': null,
  'travellingbillmaster': 'office-travelling-bill',
  'cashdenominationform': 'patients-cashdenomination',
  'suppliermasterform': 'masters-supplier',
  'cashdenominationofcform': 'office-cash-denomination',
  'patientallbillgeneration': 'patients-allbillgeneration',
  'patientoutstandingreport': 'patients-outstandingreport',
  'emplistreport': 'reports',
  'patientadmdischargereportform': 'reports',
  'inventorypurchaseform': 'inventory-purchase',
  'inventoryrequestfromcenterform': 'inventory-request',
  'inventoryissuetocenterform': 'inventory-issue',
  'inventorystockmasterform': 'inventory-stock',
  'inventoryreturnmaster': 'inventory-return',
  'backupform': null,
  'patientpostmailform': 'reports',
  'headwisevoucherreport': 'reports',
  'doctormasterform': 'masters-doctor',
  'doctorreferencereport': 'reports',
  'voucherparticularmasterform': 'masters-voucherparticular',
  'cashinhandform': 'office-cashinhand',
  'empsalaryreport': 'reports',
  'agencymasterform': 'masters-agency',
  'empcontractreportform': 'reports-empcontractreport',
  'empsalaryincrementreportform': 'reports-empsalaryincrementreport',
  'allempsalaryreportform': 'reports',
  'payrollmaster': 'hr-payroll',
  'itemmasterform': 'masters-item',
  'empextraworkform': 'salary-emp-extra-work',
  'patientmanagementmasterform': 'patients-list',
  'empreportsform': 'reports',
  'empadvances': 'salary-advscheduling',
  'officemanagement': 'office-payment-receive',
  'inventorymgmt': 'inventory-purchase',
  'backupmaster': null,
  'patientmgmtreports': 'reports',
  'payrollform': 'hr-payroll',
  'payrollmgmtform': 'hr-payroll',

}

const normalize = value => (typeof value === 'string' ? value.trim().toLowerCase() : '')

/** Resolve a legacy menu/form action to this app's route name. */
export const routeForLegacyAction = action => LEGACY_ROUTE_NAMES[normalize(action)] || null

/**
 * Backend rules use legacy form names; pages use route names as their subject.
 * Emit both so a grant stated in either vocabulary authorizes the same page.
 */
export const expandAbilityRules = rules => {
  if (!Array.isArray(rules))
    return []

  const expanded = []

  for (const rule of rules) {
    if (!rule || !rule.action || !rule.subject)
      continue

    if (!expanded.some(item => item.action === rule.action && item.subject === rule.subject))
      expanded.push(rule)

    const routeName = routeForLegacyAction(rule.subject)

    if (routeName && routeName !== rule.subject
      && !expanded.some(item => item.action === rule.action && item.subject === routeName)) {
      expanded.push({ ...rule, subject: routeName })
    }
  }

  return expanded
}
