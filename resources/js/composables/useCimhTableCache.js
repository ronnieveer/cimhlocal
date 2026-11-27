/**
 * Client-side chunk cache for the CIMH table architecture.
 * (see plan/CIMHHighPerform.pdf, spec sections 17 / 18 / 35 / 52).
 *
 * Already-fetched chunks are reused when the user scrolls back, and the cache
 * is keyed by the full query state so records from different queries are never
 * mixed. A simple LRU-ish eviction keeps browser memory bounded (spec §52):
 * only the most recent `maxChunks` chunks per query are retained.
 *
 * This is an in-memory cache only - never IndexedDB/localStorage (spec §61).
 * The database remains the source of truth (spec §91).
 */

export const createCimhTableCache = (options = {}) => {
  const maxChunks = options.maxChunks ?? 20

  // queryKey -> Map(chunkKey -> rows)
  const store = new Map()

  // queryKey -> chunkKeys in insertion order (LRU eviction)
  const order = new Map()

  const has = (queryKey, chunkKey) => Boolean(store.get(queryKey)?.has(chunkKey))

  const get = (queryKey, chunkKey) => store.get(queryKey)?.get(chunkKey)

  const set = (queryKey, chunkKey, rows) => {
    if (!store.has(queryKey)) {
      store.set(queryKey, new Map())
      order.set(queryKey, [])
    }

    const chunks = store.get(queryKey)
    const chunkOrder = order.get(queryKey)

    if (!chunks.has(chunkKey))
      chunkOrder.push(chunkKey)

    chunks.set(chunkKey, rows)

    // Evict the oldest chunks of this query once the budget is exceeded.
    while (chunkOrder.length > maxChunks) {
      const oldest = chunkOrder.shift()

      chunks.delete(oldest)
    }
  }

  const chunks = queryKey => Array.from(store.get(queryKey)?.values() ?? [])

  const clear = queryKey => {
    store.delete(queryKey)
    order.delete(queryKey)
  }

  const clearAll = () => {
    store.clear()
    order.clear()
  }

  return { has, get, set, chunks, clear, clearAll }
}