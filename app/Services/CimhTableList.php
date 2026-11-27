<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Reusable high-performance list/table query service (see plan/CIMHHighPerform.pdf).
 *
 * Decision flow on the FIRST request of a query state (no cursor):
 *  1. Apply configured filters, optional half-open date range and the search term.
 *  2. Count the complete filtered result set.
 *  3. If total <= local_mode_max_records -> LOCAL MODE: return every matching
 *     lightweight row so the browser can search/sort/paginate with zero extra
 *     requests (spec sections 6-9).
 *  4. Otherwise -> SERVER MODE: apply the sort whitelist and keyset (cursor)
 *     pagination, capped chunk size, has_more + opaque next_cursor for infinite
 *     scrolling (spec sections 13-18, 24-26, 51).
 *
 * Subsequent chunk requests (cursor present) never re-run the expensive COUNT -
 * the client keeps the initial total (spec section 44).
 *
 * The response contract is ['data' => [...], 'meta' => [...]] with meta keys
 * total, mode ('local'|'server'), has_more, next_cursor, query_id, per_chunk.
 */
class CimhTableList
{
    /** Supported sort map: request key -> actual column. Never trust the raw column name. */
    protected array $sortColumns;

    /** Lightweight columns returned for list rows (never SELECT * for big tables). */
    protected array $select;

    /** Searchable columns; every configured column is OR-combined. */
    protected array $searchable;

    /** Filter map: request key -> closure(Builder $q, mixed $value). */
    protected array $filters;

    protected ?array $cursorData = null;

    public static function make(Builder $query, array $config): static
    {
        return new static($query, $config);
    }

    public function __construct(protected Builder $query, protected array $config)
    {
        $this->sortColumns = $config['sortColumns'] ?? [$this->primaryKey() => $this->primaryKey()];
        $this->select = $config['select'] ?? ['*'];
        $this->searchable = $config['searchable'] ?? [];
        $this->filters = $config['filters'] ?? [];
    }

    /**
     * @return array{data: Collection, meta: array}
     */
    public function respond(Request $request): array
    {
        $q = clone $this->query;

        $this->applyFilters($q, $request);
        $this->applyDateRange($q, $request);
        $search = (string) $request->input('search', '');

        // Safety/performance guard: extremely short terms are never searched
        // (e.g. a 1-2 character LIKE would scan almost the whole table).
        $minSearchChars = (int) config('cimh.table.min_search_chars', 3);
        if ($search !== '' && mb_strlen(trim($search)) < $minSearchChars) {
            $search = '';
        }

        $queryId = $this->queryId($request);
        $isFirstChunk = ! $request->filled('cursor');
        $isOffsetPage = $request->filled('page');
        $localModeMax = (int) config('cimh.table.local_mode_max_records', 500);

        // Local-mode decision uses the UNFILTERED row count: small datasets
        // return their full row set once (capped at localModeMax) and the
        // browser performs search/sort/pagination locally, so the search term
        // is intentionally NOT applied here. Larger tables keep server-side
        // search; the term is applied below and the total is recounted so
        // meta.total reflects the filtered result set.
        if ($isOffsetPage) {
            $total = $isFirstChunk ? $q->count() : null;

            if ($total !== null && $total <= $localModeMax) {
                return $this->localResponse($q, $total, $queryId, $localModeMax);
            }

            $this->applySearch($q, $search);

            if ($search !== '' && $total !== null) {
                $total = $q->count();
            }

            return $this->offsetResponse($q, $request, $queryId, $total);
        }

        if ($isFirstChunk) {
            $total = $q->count();

            if ($total <= $localModeMax) {
                return $this->localResponse($q, $total, $queryId, $localModeMax);
            }

            $this->applySearch($q, $search);

            if ($search !== '') {
                $total = $q->count();
            }

            return $this->serverResponse($q, $request, $queryId, $total);
        }

        $this->applySearch($q, $search);

        return $this->serverResponse($q, $request, $queryId, null);
    }

    protected function primaryKey(): string
    {
        return $this->config['primaryKey'] ?? $this->query->getModel()->getKeyName();
    }

    protected function applyFilters(Builder $q, Request $request): void
    {
        foreach ($this->filters as $key => $handler) {
            if (! $request->has($key)) {
                continue;
            }

            $value = $request->input($key);

            if ($value === '' || is_null($value)) {
                continue;
            }

            $handler($q, $value);
        }
    }

    protected function applyDateRange(Builder $q, Request $request): void
    {
        if (empty($this->config['dateColumn'])) {
            return;
        }

        $from = $request->input('date_from');
        $to = $request->input('date_to');

        if (is_string($from) && $from !== '') {
            $q->where($this->config['dateColumn'], '>=', $from);
        }

        // Half-open range: >= start AND < day_after_end avoids time-of-day
        // problems on DATETIME columns (spec section 22).
        if (is_string($to) && $to !== '') {
            $q->where($this->config['dateColumn'], '<', Carbon::parse($to)->startOfDay()->addDay());
        }
    }

    protected function applySearch(Builder $q, string $search): void
    {
        if ($search === '' || $this->searchable === []) {
            return;
        }

        $prefixOnly = ($this->config['searchMode'] ?? 'contains') === 'prefix';
        $term = $prefixOnly ? $search.'%' : '%'.$search.'%';

        // Search across the row's own data columns too, so the keyword matches
        // every cell (including the primary-key and status columns), not just
        // the single configured searchable column.
        $columns = array_values(array_unique(array_filter(
            array_merge($this->searchable, $this->select),
            fn ($col) => is_string($col),
        )));

        $q->where(function (Builder $sub) use ($term, $columns) {
            foreach ($columns as $column) {
                $sub->orWhere($column, 'like', $term);
            }

            // The grid shows the last editor as modifiedBy.user_name (or
            // createdBy.user_name), never the raw numeric FK stored in
            // modifiedUser/createdUser. Match those related names too so a
            // search by "who edited this record" actually finds the row. Only
            // relations that exist on the model are considered.
            $userColumnRelations = [
                'modifiedUser' => 'modifiedBy',
                'createdUser' => 'createdBy',
            ];
            foreach ($userColumnRelations as $fkColumn => $relation) {
                if (! in_array($fkColumn, $columns, true)) {
                    continue;
                }
                if (! method_exists($sub->getModel(), $relation)) {
                    continue;
                }
                $sub->orWhereHas($relation, fn (Builder $rq) => $rq->where('user_name', 'like', $term));
            }
        });
    }

    /**
     * @return array{data: Collection, meta: array}
     */
    protected function localResponse(Builder $q, int $total, string $queryId, int $limit): array
    {
        [$sortColumn, $sortDirection] = $this->resolveSort(null);

        $rows = $q->orderBy($sortColumn, $sortDirection)
            ->orderBy($this->primaryKey(), $sortDirection)
            ->limit($limit)
            ->get($this->select);

        return [
            'data' => $rows,
            'meta' => [
                'total' => $total,
                'mode' => 'local',
                'has_more' => false,
                'next_cursor' => null,
                'query_id' => $queryId,
                'per_chunk' => null,
            ],
        ];
    }

    /**
     * @return array{data: Collection, meta: array}
     */
    protected function serverResponse(Builder $q, Request $request, string $queryId, ?int $total): array
    {
        $pk = $this->primaryKey();
        [$sortColumn, $sortDirection] = $this->resolveSort($request);

        $chunkSize = (int) $request->input('per_chunk', config('cimh.table.chunk_size', 500));
        $chunkSize = max(1, min($chunkSize, (int) config('cimh.table.max_chunk_size', 1000)));

        $q->orderBy($sortColumn, $sortDirection)->orderBy($pk, $sortDirection);

        $this->cursorData = $this->decodeCursor($request->input('cursor'));
        if ($this->cursorData !== null) {
            $this->applyCursor($q, $sortColumn, $sortDirection);
        }

        // Fetch one extra row to learn whether another chunk exists.
        $rows = $q->limit($chunkSize + 1)->get($this->select);

        $hasMore = $rows->count() > $chunkSize;
        $kept = $hasMore ? $rows->take($chunkSize) : $rows;
        $nextCursor = null;

        if ($hasMore && $kept->isNotEmpty()) {
            $last = $kept->last();
            $nextCursor = $this->encodeCursor($last->getAttribute($sortColumn), $last->getAttribute($pk));
        }

        return [
            'data' => $kept->values(),
            'meta' => [
                'total' => $total,
                'mode' => 'server',
                'has_more' => $hasMore,
                'next_cursor' => $nextCursor,
                'query_id' => $queryId,
                'per_chunk' => $chunkSize,
            ],
        ];
    }

    /**
     * Classic offset pagination answer, used while the client is not in
     * infinite-scroll ("All") mode. Row order follows the configured sort
     * whitelist; the response mirrors the cursor contract so the browser
     * reuses the exact same meta keys.
     *
     * @return array{data: Collection, meta: array}
     */
    protected function offsetResponse(Builder $q, Request $request, string $queryId, ?int $total): array
    {
        $perPage = max(1, (int) $request->input('per_page', 10));
        $perPage = min($perPage, (int) config('cimh.table.max_chunk_size', 1000));

        if ($total === null) {
            $total = $q->count();
        }

        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = max(1, min((int) $request->input('page', 1), $lastPage));

        [$sortColumn, $sortDirection] = $this->resolveSort($request);

        $rows = $q->orderBy($sortColumn, $sortDirection)
            ->orderBy($this->primaryKey(), $sortDirection)
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get($this->select);

        return [
            'data' => $rows,
            'meta' => [
                'total' => $total,
                'mode' => 'server',
                'has_more' => $page < $lastPage,
                'next_cursor' => null,
                'query_id' => $queryId,
                'page' => $page,
                'per_page' => $perPage,
                'last_page' => $lastPage,
            ],
        ];
    }

    /**
     * Resolve the sort against the whitelist. An unrequested/invalid sort falls
     * back to the configured default; the raw column name is never trusted.
     *
     * @return array{0: string, 1: string}
     */
    protected function resolveSort(?Request $request): array
    {
        $default = $this->config['defaultSort'] ?? [$this->primaryKey(), 'desc'];
        $column = $default[0];
        $direction = strtoupper((string) ($default[1] ?? 'desc')) === 'ASC' ? 'asc' : 'desc';

        if ($request !== null && $request->filled('sort_column')) {
            $requested = (string) $request->input('sort_column');
            if (array_key_exists($requested, $this->sortColumns)) {
                $column = $this->sortColumns[$requested];
                $direction = strtolower((string) $request->input('sort_direction', 'desc')) === 'asc' ? 'asc' : 'desc';
            }
        }

        return [$column, $direction];
    }

    /**
     * Keyset condition matching the ordering: (sort col < or > cursor value)
     * OR (sort col = cursor value AND pk < or > cursor pk). Ties on the sort
     * column are broken by the primary key so ordering stays deterministic
     * while chunks are loaded (spec sections 24-25).
     */
    protected function applyCursor(Builder $q, string $sortColumn, string $direction): void
    {
        $pk = $this->primaryKey();
        $comparator = $direction === 'asc' ? '>' : '<';
        $sortValue = $this->cursorData['v'] ?? null;
        $pkValue = $this->cursorData['p'] ?? null;

        $q->where(function (Builder $sub) use ($sortColumn, $comparator, $sortValue, $pk, $pkValue) {
            $sub->where($sortColumn, $comparator, $sortValue)
                ->orWhere(function (Builder $tie) use ($sortColumn, $sortValue, $pk, $comparator, $pkValue) {
                    $tie->where($sortColumn, '=', $sortValue)
                        ->where($pk, $comparator, $pkValue);
                });
        });
    }

    protected function encodeCursor(mixed $sortValue, mixed $pk): string
    {
        $json = json_encode(['v' => $sortValue, 'p' => $pk]);

        return rtrim(strtr(base64_encode($json), '+/', '-_'), '=');
    }

    protected function decodeCursor(?string $cursor): ?array
    {
        if ($cursor === null || $cursor === '') {
            return null;
        }

        try {
            $data = json_decode((string) base64_decode(strtr($cursor, '-_', '+/')), true, 512, JSON_THROW_ON_ERROR);

            if (! is_array($data) || ! array_key_exists('v', $data) || ! array_key_exists('p', $data)) {
                return null;
            }

            return $data;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Deterministic identity for the current query state (excluding pagination).
     * Used by the client as cache key / stale-request guard (spec sections 18, 38).
     */
    protected function queryId(Request $request): string
    {
        $state = $request->query();
        unset($state['cursor'], $state['per_chunk'], $state['per_page'], $state['page'], $state['itemsPerPage']);

        ksort($state);

        return substr(hash('sha256', json_encode($state)), 0, 16);
    }
}
