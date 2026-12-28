import { isEmpty, isEmptyArray, isNullOrUndefined } from './helpers'

// 👉 Required Validator
export const requiredValidator = value => {
  if (isNullOrUndefined(value) || isEmptyArray(value) || value === false)
    return 'This field is required'
  
  return !!String(value).trim().length || 'This field is required'
}

// 👉 Email Validator
export const emailValidator = value => {
  if (isEmpty(value))
    return true
  const re = /^(?:[^<>()[\]\\.,;:\s@"]+(?:\.[^<>()[\]\\.,;:\s@"]+)*|".+")@(?:\[\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}\]|(?:[a-z\-\d]+\.)+[a-z]{2,})$/i
  if (Array.isArray(value))
    return value.every(val => re.test(String(val))) || 'The Email field must be a valid email'
  
  return re.test(String(value)) || 'The Email field must be a valid email'
}

// 👉 Password Validator
export const passwordValidator = password => {
  const regExp = /(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[!@#$%&*()]).{8,}/
  const validPassword = regExp.test(password)
  
  return validPassword || 'Field must contain at least one uppercase, lowercase, special character and digit with min 8 chars'
}

// 👉 Confirm Password Validator
export const confirmedValidator = (value, target) => value === target || 'The Confirm Password field confirmation does not match'

// 👉 Between Validator
export const betweenValidator = (value, min, max) => {
  const valueAsNumber = Number(value)
  
  return (Number(min) <= valueAsNumber && Number(max) >= valueAsNumber) || `Enter number between ${min} and ${max}`
}

// 👉 Integer Validator
export const integerValidator = value => {
  if (isEmpty(value))
    return true
  if (Array.isArray(value))
    return value.every(val => /^-?\d+$/.test(String(val))) || 'This field must be an integer'
  
  return /^-?\d+$/.test(String(value)) || 'This field must be an integer'
}

// 👉 Regex Validator
export const regexValidator = (value, regex) => {
  if (isEmpty(value))
    return true
  let regeX = regex
  if (typeof regeX === 'string')
    regeX = new RegExp(regeX)
  if (Array.isArray(value))
    return value.every(val => regexValidator(val, regeX))
  
  return regeX.test(String(value)) || 'The Regex field format is invalid'
}

// 👉 Alpha Validator
export const alphaValidator = value => {
  if (isEmpty(value))
    return true
  
  return /^[A-Z]*$/i.test(String(value)) || 'The Alpha field may only contain alphabetic characters'
}

// 👉 Alpha + space Validator
export const alphaSpaceValidator = value => {
  if (isEmpty(value))
    return true
  
  return /^[A-Z ]+$/i.test(String(value)) || 'Only alphabets and spaces allowed'
}

// 👉 Alpha-numeric + space Validator
export const alphaNumericSpaceValidator = value => {
  if (isEmpty(value))
    return true
  
  return /^[A-Z0-9 ]+$/i.test(String(value)) || 'Only alphabets, numbers and spaces allowed'
}

// 👉 URL Validator
export const urlValidator = value => {
  if (isEmpty(value))
    return true
  const re = /^https?:\/\/[^\s$.?#].\S*$/
  
  return re.test(String(value)) || 'URL is invalid'
}

// 👉 Length Validator
export const lengthValidator = (value, length) => {
  if (isEmpty(value))
    return true
  
  return String(value).length === length || `"The length of the Characters field must be ${length} characters."`
}

// 👉 Alpha-dash Validator
export const alphaDashValidator = value => {
  if (isEmpty(value))
    return true
  const valueAsString = String(value)
  
  return /^[\w-]*$/.test(valueAsString) || 'All Character are not valid'
}

// dY`% Phone Validator (allows digits, spaces, +, -, parentheses)
export const phoneValidator = value => {
  if (isEmpty(value))
    return true

  const valueAsString = String(value).trim()

  return /^[0-9+\-\s()]{7,20}$/.test(valueAsString) || 'Enter a valid phone number'
}

// dY`% Indian Pincode Validator (6 digits)
export const pincodeValidator = value => {
  if (isEmpty(value))
    return true

  return /^\d{6}$/.test(String(value).trim()) || 'Enter a valid 6-digit pincode'
}

// dY`% PAN Validator (ABCDE1234F)
export const panValidator = value => {
  if (isEmpty(value))
    return true

  return /^[A-Z]{5}[0-9]{4}[A-Z]$/i.test(String(value).trim()) || 'Enter a valid PAN number'
}

// dY`% Aadhaar Validator (12 digits)
export const aadhaarValidator = value => {
  if (isEmpty(value))
    return true

  const digits = String(value).replace(/\s+/g, '')

  return /^\d{12}$/.test(digits) || 'Enter a valid 12-digit Aadhaar number'
}

// dY`% IFSC Validator (e.g. SBIN0001234)
export const ifscValidator = value => {
  if (isEmpty(value))
    return true

  return /^[A-Z]{4}0[A-Z0-9]{6}$/i.test(String(value).trim()) || 'Enter a valid IFSC code'
}

// dY`% Bank Account Number Validator (digits, 9-18 chars)
export const bankAccountValidator = value => {
  if (isEmpty(value))
    return true

  return /^\d{9,18}$/.test(String(value).trim()) || 'Enter a valid bank account number'
}

// dY`% Name with punctuation Validator (letters, spaces, &, ., ', -)
export const nameWithPunctuationValidator = value => {
  if (isEmpty(value))
    return true

  return /^[A-Za-z\s&.'-]+$/.test(String(value).trim()) || "Only letters, spaces, &, ., ' and - are allowed"
}
