/**
 * Query-level helpers for the CIMH table architecture
 * (see plan/CIMHHighPerform.pdf, spec sections 18 / 36 / 37).
 *
 * - buildQueryKey / buildChunkKey : deterministic cache + dedup identities.
 * - createPendingGate             : prevents duplicate HTTP requests for the
 *                                   same chunk (scroll + prefetch racing).
 * - normalizeParams               : strips empty/undefined query params so the
 *                                   cache key stays stable.
 */

export const buildQueryKey = ({
  subject,
  search,
  sortKey,
  sortOrder,
  params = {},
}) => {
  const parts = [subject]

  if (search?.trim())
    parts.push(`q:${search.trim().toLowerCase()}`)

  if (sortKey)
    parts.push(`s:${sortKey}:${sortOrder}`)

  for (const key of Object.keys(params).sort()) {
    const value = params[key]

    if (value === undefined || value === null || value === '')
      continue

    parts.push(`${key}:${value}`)
  }

  return parts.join('|')
}

export const buildChunkKey = cursor => cursor || '__first__'

export const normalizeParams = params => {
  const out = {}

  for (const key of Object.keys(params)) {
    const value = params[key]

    if (value === undefined || value === null || value === '')
      continue

    out[key] = value
  }

  return out
}

export const createPendingGate = () => {
  const pending = new Map()

  return {
    has: key => pending.has(key),

    get: key => pending.get(key),

    /** Register an in-flight promise; returns false when a promise exists. */
    start: (key, promise) => {
      if (pending.has(key))
        return false

      pending.set(key, promise)

      return true
    },

    finish: key => {
      pending.delete(key)
    },

    cancelAll: () => {
      pending.clear()
    },
  }
}