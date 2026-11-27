/**
 * useCimhTable - reusable main state controller for the CIMH table
 * architecture (see plan/CIMHHighPerform.pdf, spec sections 51-62 / 94 / 101).
 *
 * The server decides the mode on every NEW query state (spec §7):
 *   - "local"  -> the API returned the complete lightweight result set; this
 *                 composable performs search/sort/pagination in-browser and
 *                 NEVER issues another request for those operations.
 *   - "server" -> the API returns cursor-based chunks; search/sort/filters are
 *                 sent to Laravel, `loadMore()` fetches the next chunk on
 *                 demand (IntersectionObserver sentinel) with request
 *                 deduplication, in-chunk caching and stale-request guards.
 *
 * Server mode keeps a BOUNDED in-memory window (spec §52): only the most
 * recent `maxChunks` (default 20) chunks are retained in RAM. Older chunks are
 * evicted and a `droppedPrefix` row-gap keeps the rendered scroll position
 * stable; `loadEarlier()` transparently re-fetches evicted chunks from Laravel
 * when the user scrolls back toward them (spec §53). The database remains the
 * source of truth and no data is ever persisted client-side (spec §61).
 *
 * Correctness rule (spec §94): never treat a partial client cache as a
 * complete dataset -> partial data always searches server-side.
 */

import { $api } from '@/utils/api'
import { createCimhTableCache } from '@/composables/useCimhTableCache'

import {
  buildChunkKey,
  buildQueryKey,
  createPendingGate,
  normalizeParams,
} from '@/composables/useCimhTableQuery'

export const useCimhTable = (options = {}) => {
  const {
    endpoint,
    primaryKey = 'id',
    defaultSort = { key: primaryKey, order: 'desc' },
    serverParams = () => ({}),
    searchMode = 'local',
    localSearchKeys = [],
    sortColumns = null,
    chunkSize = 500,
    searchDebounceMs = 350,
    minSearchChars = 3,
    maxChunks = 20,
    fetchFn = $api,
  } = options

  // ---------------------------------------------------------------------------
  // Public query state
  const search = ref('')
  const sort = ref({ ...defaultSort })
  const itemsPerPage = ref(10)
  const page = ref(1)

  // "All" rows per page (-1) = infinite scroll. Any numeric rows-per-page uses
  // classic page navigation, which Laravel answers with offset pagination.
  const isInfiniteScroll = computed(() => itemsPerPage.value === -1)
  const isScrollMode = computed(() => mode.value === 'server' && isInfiniteScroll.value)

  // ---------------------------------------------------------------------------
  // Server-answerable state
  const mode = ref('local')
  const total = ref(0)
  const hasMore = ref(false)
  const queryId = ref('')

  // Server-mode search only reaches the API once the term is long enough
  // (minSearchChars, default 3); shorter terms are treated as "no search" so
  // the API never scans with a 1-2 character LIKE. The mode is decided by the
  // server (meta.mode): small tables return all rows and search client-side.
  const effectiveSearch = computed(() =>
    mode.value === 'server' && search.value.trim().length >= minSearchChars
      ? search.value.trim()
      : '')

  const initialLoading = ref(true)
  const loadingMore = ref(false)
  const errorMessage = ref(null)
  const loadMoreError = ref(null)

  // ---------------------------------------------------------------------------
  // Data holders (per mode)
  const localRows = ref([])
  const offsetRows = ref([])
  const lastPage = ref(1)

  // Server mode: bounded sliding window of chunks (spec §52). Each chunk keeps
  // the request cursor, its rows and the next cursor so evicted chunks can be
  // re-fetched by walking the keyset from the top (spec §53).
  const serverChunks = ref([])
  const droppedPrefix = ref(0)
  const loadingEarlier = ref(false)
  const loadEarlierError = ref(null)

  let nextCursor = null
  let stopped = false

  // Backoff table for transient fetch failures (ms, jittered). Two automatic
  // retries keep a network blip invisible; exhausting them is terminal and
  // the loaders surface their manual retry strip.
  const RETRY_DELAYS = [600, 1500]

  const fetchWithBackoff = async (runAttempt, isAborted = null) => {
    for (let attempt = 0; attempt <= RETRY_DELAYS.length; attempt++) {
      try {
        return await runAttempt()
      }
      catch (error) {
        if (attempt === RETRY_DELAYS.length || stopped || (isAborted && isAborted()))
          throw error

        const delay = RETRY_DELAYS[attempt] * (0.85 + (Math.random() * 0.3))

        await new Promise(resolve => setTimeout(resolve, delay))
      }
    }
  }

  const serverRows = computed(() => serverChunks.value.flatMap(chunk => chunk.rows))

  const hasEarlier = computed(() => mode.value === 'server' && droppedPrefix.value > 0)

  // Chunk cache + pending-request gate for server mode
  const cache = createCimhTableCache({ maxChunks })
  const pending = createPendingGate()

  // ---------------------------------------------------------------------------
  // Versioning: every query-state change bumps the version so responses from
  // an older query can never overwrite the current result set (spec §37-38).
  let version = 0

  const currentVersion = () => version

  const invalidateVersion = () => {
    version++
  }

  // ---------------------------------------------------------------------------
  // Query identity helpers
  const paramsKey = computed(() => {
    const normalized = normalizeParams(serverParams())

    return JSON.stringify(normalized)
  })

  const queryKey = () =>
    buildQueryKey({
      subject: endpoint,
      search: effectiveSearch.value,
      sortKey: sortColumns ? sort.value.key : '',
      sortOrder: sortColumns ? sort.value.order : '',
      params: normalizeParams(serverParams()),
    })

  // ---------------------------------------------------------------------------
  // Fetching
  const buildListRequest = ({ cursor = null } = {}) => {
    const query = normalizeParams(serverParams())

    if (isInfiniteScroll.value) {
      query['per_chunk'] = chunkSize
    }
    else {
      query['per_page'] = itemsPerPage.value
      query.page = page.value
    }

    if (mode.value === 'server' && effectiveSearch.value)
      query.search = effectiveSearch.value

    if (sortColumns && sort.value.key) {
      query['sort_column'] = sort.value.key
      query['sort_direction'] = sort.value.order
    }

    if (cursor)
      query.cursor = cursor

    return { query }
  }

  const resetWindow = () => {
    serverChunks.value = []
    nextCursor = null
    droppedPrefix.value = 0
    hasMore.value = false
    loadingEarlier.value = false
    loadEarlierError.value = null
  }

  const applyFirstChunk = body => {
    mode.value = body.meta.mode === 'server' ? 'server' : 'local'
    total.value = body.meta.total ?? body.data.length
    queryId.value = body.meta.query_id ?? ''
    nextCursor = body.meta.next_cursor ?? null
    hasMore.value = Boolean(body.meta.has_more)

    if (mode.value === 'local') {
      localRows.value = body.data
      serverChunks.value = []
      offsetRows.value = []
    }
    else if (isInfiniteScroll.value) {
      serverChunks.value = [{
        key: buildChunkKey(null),
        cursor: null,
        rows: body.data,
        nextCursor,
      }]
      localRows.value = []
      offsetRows.value = []
    }
    else {
      offsetRows.value = body.data
      lastPage.value = body.meta.last_page ?? 1
      localRows.value = []
      serverChunks.value = []

      // Echo the effective page back so the UI follows a server-side clamp.
      if (typeof body.meta.page === 'number')
        page.value = body.meta.page
    }
  }

  // Spec §52: never let the in-memory window grow indefinitely. Once it exceeds
  // `maxChunks`, evict the oldest chunks and remember the dropped row count so
  // `loadEarlier()` can restore them on scroll-back.
  const enforceWindowCap = () => {
    while (serverChunks.value.length > maxChunks) {
      const evicted = serverChunks.value.shift()

      droppedPrefix.value += evicted.rows.length
    }
  }

  const appendChunk = ({ cursor, rows, nextCursor: chunkNextCursor }) => {
    serverChunks.value.push({
      key: buildChunkKey(cursor),
      cursor,
      rows,
      nextCursor: chunkNextCursor,
    })
    enforceWindowCap()
  }

  const refresh = async () => {
    invalidateVersion()

    const versionAtRequest = currentVersion()

    initialLoading.value = true
    errorMessage.value = null

    // A chunk/version race (query changed while a chunk was in flight) can
    // leave loadingMore stuck - that would silently deadlock loadMore() for
    // every later query state, including the next "All" switch.
    loadingMore.value = false
    loadMoreError.value = null
    localRows.value = []
    offsetRows.value = []
    resetWindow()
    cache.clear(queryKey())
    pending.cancelAll()

    try {
      const body = await fetchWithBackoff(
        () => fetchFn(endpoint, buildListRequest()),
        () => versionAtRequest !== currentVersion(),
      )

      if (versionAtRequest !== currentVersion())
        return // a newer query replaced this one; discard (spec §37)

      applyFirstChunk(body)

      if (mode.value === 'server')
        cache.set(queryKey(), buildChunkKey(null), {
          rows: body.data,
          'next_cursor': nextCursor,
        })
    }
    catch (error) {
      if (versionAtRequest === currentVersion())
        errorMessage.value = error
    }
    finally {
      if (versionAtRequest === currentVersion())
        initialLoading.value = false
    }
  }

  const loadMore = async () => {
    if (mode.value !== 'server' || !isInfiniteScroll.value || initialLoading.value || loadingMore.value || !hasMore.value)
      return

    // A new attempt (scroll trigger or the strip's manual Retry) always clears
    // the terminal error before re-requesting.
    loadMoreError.value = null

    const fetchCursor = nextCursor
    const chunkKey = buildChunkKey(fetchCursor)

    // Reuse already-fetched chunks when re-entering cached data (spec §17).
    const cached = cache.get(queryKey(), chunkKey)

    if (cached) {
      appendChunk({
        cursor: fetchCursor,
        rows: cached.rows,
        nextCursor: cached.next_cursor,
      })
      nextCursor = cached.next_cursor
      hasMore.value = Boolean(cached.next_cursor)

      return
    }

    const requestKey = `${queryKey()}|${chunkKey}`
    const versionAtRequest = currentVersion()

    if (!pending.start(requestKey, true))
      return // identical chunk already in flight (spec §36)

    loadingMore.value = true

    try {
      const body = await fetchWithBackoff(
        () => fetchFn(endpoint, buildListRequest({ cursor: fetchCursor })),
        () => versionAtRequest !== currentVersion(),
      )

      pending.finish(requestKey)

      if (versionAtRequest !== currentVersion())
        return

      cache.set(queryKey(), chunkKey, {
        rows: body.data,
        'next_cursor': body.meta.next_cursor,
      })
      appendChunk({
        cursor: fetchCursor,
        rows: body.data,
        nextCursor: body.meta.next_cursor,
      })
      nextCursor = body.meta.next_cursor
      hasMore.value = Boolean(body.meta.has_more)
    }
    catch (error) {
      pending.finish(requestKey)

      if (versionAtRequest === currentVersion())
        loadMoreError.value = error
    }
    finally {
      // Always unwind the busy flag (even when the version changed and the
      // result above was discarded): a skipped reset would deadlock the
      // NEXT query state by making loadMore() return early forever.
      loadingMore.value = false
    }
  }

  // Spec §53: when the user scrolls back into evicted territory, transparently
  // re-fetch from Laravel by walking the keyset cursor from the top until the
  // boundary chunk immediately before the current head is reached. Requests are
  // individually deduplicated and version-guarded like every other chunk.
  const loadEarlier = async () => {
    if (mode.value !== 'server' || !isInfiniteScroll.value || initialLoading.value || loadingEarlier.value || loadingMore.value || !hasEarlier.value)
      return

    const versionAtRequest = currentVersion()
    const requestKey = `${queryKey()}|earlier`
    const headCursor = serverChunks.value[0]?.cursor ?? null

    if (!pending.start(requestKey, true))
      return

    loadingEarlier.value = true
    loadEarlierError.value = null

    const restored = []
    let cursor = null

    try {
      while (true) {
        const key = buildChunkKey(cursor)
        const cached = cache.get(queryKey(), key)

        let rows
        let chunkNextCursor

        if (cached) {
          rows = cached.rows
          chunkNextCursor = cached.next_cursor
        }
        else {
          const body = await fetchWithBackoff(
            () => fetchFn(endpoint, buildListRequest({ cursor })),
            () => versionAtRequest !== currentVersion(),
          )

          chunkNextCursor = body.meta.next_cursor
          rows = body.data
          cache.set(queryKey(), key, {
            rows,
            'next_cursor': chunkNextCursor,
          })
        }

        restored.push({ cursor, rows, nextCursor: chunkNextCursor })

        // Boundary chunk: the one right before the current window head.
        if (chunkNextCursor === headCursor)
          break

        if (!chunkNextCursor)
          break

        if (restored.length > maxChunks)
          break // safety valve - never walk further than one window (spec §52)

        cursor = chunkNextCursor
      }

      if (versionAtRequest !== currentVersion())
        return

      serverChunks.value.unshift(...restored)

      const restoredRows = restored.reduce((sum, chunk) => sum + chunk.rows.length, 0)

      droppedPrefix.value = Math.max(0, droppedPrefix.value - restoredRows)
      enforceWindowCap()
    }
    catch (error) {
      if (versionAtRequest === currentVersion())
        loadEarlierError.value = error
    }
    finally {
      pending.finish(requestKey)

      // Same rule as loadMore(): the busy flag is always unwound; only the
      // restored rows above stay version-guarded.
      loadingEarlier.value = false
    }
  }

  // ---------------------------------------------------------------------------
  // Query-state watches
  // Server-mode search is debounced (spec §21) and only fires when the term is
  // long enough (>= minSearchChars); falling back below the minimum clears the
  // filter with a fresh request that carries no search term.
  let queryChangeTimer = null
  let searchAboveMin = false

  const scheduleRefetch = (delay = 0) => {
    clearTimeout(queryChangeTimer)
    queryChangeTimer = setTimeout(refresh, delay)
  }

  watch(search, () => {
    const aboveMin = search.value.trim().length >= minSearchChars

    // While the table is still answering locally, the term is filtered
    // client-side; just remember that a pending server search exists so the
    // mode watcher below can re-send it once the server decides server mode.
    if (mode.value !== 'server') {
      searchAboveMin = aboveMin
      
      return
    }

    if (aboveMin) {
      searchAboveMin = true
      scheduleRefetch(searchDebounceMs)
    }
    else if (searchAboveMin) {
      searchAboveMin = false
      scheduleRefetch(0)
    }
  })

  watch(mode, () => {
    if (mode.value === 'server' && searchAboveMin) {
      scheduleRefetch(0)
    }
  })

  watch(
    () => paramsKey.value,
    () => {
      if (mode.value === 'server' && !isInfiniteScroll.value)
        page.value = 1
      scheduleRefetch(0)
    },
  )

  watch(
    () => [sort.value.key, sort.value.order],
    () => {
      if (mode.value === 'server' && sortColumns)
        scheduleRefetch(0)
    },
  )

  // In local mode, search / page-size / filter changes reset to page 1 with no
  // network request.
  watch(
    () => [search.value, itemsPerPage.value, paramsKey.value],
    () => {
      if (mode.value === 'local')
        page.value = 1
    },
  )

  // Server offset (paged) mode: rows-per-page and page-number navigation fetch
  // the requested page from Laravel.
  watch(itemsPerPage, () => {
    if (mode.value === 'server' && !isInfiniteScroll.value)
      page.value = 1
    scheduleRefetch(0)
  })
  watch(page, () => {
    if (mode.value === 'server' && !isInfiniteScroll.value)
      scheduleRefetch(0)
  })

  // ---------------------------------------------------------------------------
  // Local mode derived data (search / sort / paginate fully client-side)
  const filteredLocal = computed(() => {
    let list = localRows.value

    const query = search.value.trim().toLowerCase()

    // Match the keyword against every cell of the row (all keys, including the
    // primary-key, status and nested relation cells such as modified_by.user_name),
    // exactly like the server-side search, so the user can find any value no
    // matter which column it lives in.
    const rowValues = (value, acc = []) => {
      if (value === null || value === undefined)
        return acc
      if (typeof value === 'object' && typeof value !== 'number' && typeof value !== 'string')
        Object.values(value).forEach(inner => rowValues(inner, acc))
      else
        acc.push(String(value))

      return acc
    }

    if (query) {
      list = list.filter(row =>
        rowValues(row).some(value => value.toLowerCase().includes(query)),
      )
    }

    return list
  })

  const sortedLocal = computed(() => {
    const { key, order } = sort.value

    return [...filteredLocal.value].sort((a, b) => {
      const av = a[key]
      const bv = b[key]

      const cmp = typeof av === 'number' && typeof bv === 'number'
        ? av - bv
        : String(av ?? '').localeCompare(String(bv ?? ''))

      return order === 'asc' ? cmp : -cmp
    })
  })

  /** Rows for the current page (local/offset) or the bounded window ("All"). */
  const rows = computed(() => {
    if (mode.value === 'server')
      return isInfiniteScroll.value ? serverRows.value : offsetRows.value

    const size = itemsPerPage.value

    if (size === -1)
      return sortedLocal.value

    const start = (page.value - 1) * size

    return sortedLocal.value.slice(start, start + size)
  })

  /** Total count for pagination / status display. */
  const visibleTotal = computed(() =>
    mode.value === 'local' ? filteredLocal.value.length : total.value)

  const pageCount = computed(() => {
    if (mode.value === 'server' && !isInfiniteScroll.value)
      return lastPage.value

    if (mode.value !== 'local' || itemsPerPage.value === -1)
      return 1

    return Math.ceil(filteredLocal.value.length / itemsPerPage.value)
  })

  const setSort = keyOrPayload => {
    if (typeof keyOrPayload === 'object' && keyOrPayload !== null) {
      if (keyOrPayload.key === null) {
        // Clear sort - reset to default
        sort.value = { key: null, order: 'desc' }
      } else {
        sort.value = { key: keyOrPayload.key, order: keyOrPayload.order ?? 'desc' }
      }
    }
    else {
      const key = keyOrPayload
      const order = sort.value.key === key ? (sort.value.order === 'asc' ? 'desc' : 'asc') : 'desc'

      sort.value = { key, order }
    }
  }

  // ---------------------------------------------------------------------------
  // CRUD helpers - keep the local result set in sync after create/update/delete
  const upsertRow = row => {
    if (mode.value !== 'local')
      return

    const index = localRows.value.findIndex(r => r[primaryKey] === row[primaryKey])

    if (index === -1)
      localRows.value.push(row)
    else
      localRows.value[index] = row
  }

  const removeRow = rowOrId => {
    if (mode.value !== 'local')
      return

    const id = typeof rowOrId === 'object' ? rowOrId[primaryKey] : rowOrId

    localRows.value = localRows.value.filter(r => r[primaryKey] !== id)
  }

  // ---------------------------------------------------------------------------
  const stop = () => {
    clearTimeout(queryChangeTimer)

    // Also cuts any in-flight backoff retry loop loose.
    stopped = true
  }

  // Initial load determines the mode (spec §7)
  refresh()

  return {
    // state
    mode,
    total,
    hasMore,
    queryId,
    initialLoading,
    loadingMore,
    loadingEarlier,
    errorMessage,
    loadMoreError,
    loadEarlierError,

    // server-mode bounded window (spec §52/§53)
    hasEarlier,
    droppedPrefix,

    // true only while "All" rows-per-page switches to infinite scroll
    isScrollMode,

    // query controls
    search,
    sort,
    setSort,
    itemsPerPage,
    page,

    // data
    rows,
    filteredLocal,
    sortedLocal,
    visibleTotal,
    pageCount,

    // actions
    refresh,
    loadMore,
    loadEarlier,
    upsertRow,
    removeRow,
    stop,
  }
}