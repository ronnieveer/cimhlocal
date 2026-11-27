import { onScopeDispose, ref, unref } from 'vue'
import { $api } from '@/utils/api'

const DEFAULT_VALIDATION_TIMEOUT = 500

/**
 * Live validation backed by Laravel Precognition, sent through the existing
 * $api client so auth, CSRF and base URL handling stay in one place.
 *
 * `data`, `method` and `url` may be refs, which lets one form instance switch
 * between create and update endpoints.
 */
export function usePrecognitiveValidation({
  method = 'POST',
  url,
  data,
  payload,
  validationTimeout = DEFAULT_VALIDATION_TIMEOUT,
}) {
  const errors = ref({})
  const validating = ref(false)

  let timer = null
  let queuedFields = []
  let requestId = 0

  const unique = fields => [...new Set(fields.filter(Boolean))]

  const clearErrors = () => {
    errors.value = {}
  }

  const setErrors = validationErrors => {
    errors.value = { ...(validationErrors || {}) }
  }

  const forgetError = field => {
    if (!(field in errors.value))
      return

    const next = { ...errors.value }

    delete next[field]
    errors.value = next
  }

  const cancelPending = () => {
    clearTimeout(timer)
    timer = null
    queuedFields = []
  }

  const validateNow = async fields => {
    const targets = unique(fields)

    if (!targets.length)
      return

    const currentId = ++requestId

    validating.value = true

    try {
      await $api(unref(url), {
        method: unref(method).toUpperCase(),
        body: typeof payload === 'function' ? payload() : unref(payload ?? data),
        headers: {
          Precognition: 'true',
          'Precognition-Validate-Only': targets.join(','),

          // $api normally adds an Idempotency-Key to every mutating request;
          // validation probes must never claim one.
          'Idempotency-Key': '',
        },
      })

      if (currentId === requestId)
        targets.forEach(forgetError)
    }
    catch (err) {
      if (currentId !== requestId)
        return

      const serverErrors = err?.response?._data?.errors

      if (!serverErrors)
        return

      const next = { ...errors.value }

      targets.forEach(field => {
        if (serverErrors[field])
          next[field] = serverErrors[field]
        else
          delete next[field]
      })
      errors.value = next
    }
    finally {
      if (currentId === requestId)
        validating.value = false
    }
  }

  /**
   * Queue fields for a debounced validation request. `immediate` flushes the
   * queue now, which is useful on blur when the user stops interacting.
   */
  const validate = (fields, { immediate = false } = {}) => {
    const targets = unique(Array.isArray(fields) ? fields : [fields])

    if (!targets.length)
      return

    queuedFields = unique([...queuedFields, ...targets])
    clearTimeout(timer)

    if (immediate) {
      const toValidate = queuedFields

      queuedFields = []
      timer = null

      return validateNow(toValidate)
    }

    timer = setTimeout(() => {
      const toValidate = queuedFields

      queuedFields = []
      timer = null
      validateNow(toValidate)
    }, validationTimeout)
  }

  onScopeDispose(cancelPending)

  return {
    errors,
    validating,
    validate,
    validateNow,
    forgetError,
    clearErrors,
    setErrors,
    cancelPending,
  }
}
