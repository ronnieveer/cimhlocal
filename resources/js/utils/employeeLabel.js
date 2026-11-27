/**
 * Display label for an employee.
 *
 * Name comes first because staff recognise people by name; the employee code is
 * the disambiguator when two people share a name. This is the single place that
 * decides the order - every list, dropdown, table cell and confirmation dialog
 * builds its employee text from here so they cannot drift apart.
 *
 * @param {{empFirstName?: string|null, empLastName?: string|null, empCode?: string|null}|null} employee
 * @returns {string}
 */
export const employeeLabel = employee => {
  if (!employee)
    return ''

  const toTitleCase = value => (value || '').toLowerCase().replace(/\b\w/g, char => char.toUpperCase())

  const name = toTitleCase(`${employee.empFirstName ?? ''} ${employee.empLastName ?? ''}`.trim())

  if (!employee.empCode)
    return name

  return name ? `${name} (${employee.empCode})` : employee.empCode
}