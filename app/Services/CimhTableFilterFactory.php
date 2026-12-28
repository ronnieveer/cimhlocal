<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;

/**
 * Declarative, reusable filter definitions for CimhTableList.
 *
 * A master controller declares only the whitelisted request key, the filter
 * type and the real DB column. The factory returns the closure map consumed by
 * CimhTableList::applyFilters(), so every operator/range rule lives in exactly
 * one place instead of being copied into each controller.
 *
 * Definition shape (per request key):
 *   ['type' => 'text',      'column' => 'bankName']                     // LIKE operators
 *   ['type' => 'number',    'column' => 'rate']                        // numeric operators + range
 *   ['type' => 'exact',     'column' => 'status']                      // integer equality
 *   ['type' => 'in',        'column' => 'modifiedUser']                // whereIn (multi-select)
 *   ['type' => 'dateFrom',  'column' => 'createdDateTime']             // >= date
 *   ['type' => 'dateTo',    'column' => 'createdDateTime']             // <= date (end of day)
 *   ['type' => 'relation',  'relation' => 'grade', 'column' => 'gradeName'] // whereHas + LIKE operators
 *
 * Operator and upper-bound request params follow the flat frontend convention:
 * <key>Op and <key>To, overridable per definition via opParam / toParam.
 */
class CimhTableFilterFactory
{
    /**
     * Build the closure map consumed by CimhTableList::applyFilters().
     *
     * @param  array<string, array<string, mixed>>  $definitions
     * @return array<string, \Closure>
     */
    public static function make(array $definitions): array
    {
        $filters = [];

        foreach ($definitions as $key => $definition) {
            $filters[$key] = self::build($key, $definition);
        }

        return $filters;
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private static function build(string $key, array $definition): \Closure
    {
        $type = $definition['type'] ?? 'text';
        $column = $definition['column'] ?? $key;
        $columns = $definition['columns'] ?? null;
        $opParam = $definition['opParam'] ?? "{$key}Op";
        $toParam = $definition['toParam'] ?? "{$key}To";
        $defaultOp = $definition['op'] ?? null;

        if ($type === 'text' && is_array($columns) && $columns) {
            return function (Builder $q, mixed $value) use ($columns, $opParam, $defaultOp) {
                $values = is_array($value) ? array_values($value) : [$value];
                $requestedOps = request($opParam, $defaultOp ?? 'contains');
                $ops = is_array($requestedOps) ? array_values($requestedOps) : [$requestedOps];

                foreach ($values as $index => $item) {
                    self::applyMultiText($q, $columns, $item, $ops[$index] ?? $ops[0] ?? 'contains');
                }
            };
        }

        return match ($type) {
            'text' => fn (Builder $q, mixed $value) => self::applyTextMulti(
                $q, $column, $value, request($opParam, $defaultOp ?? 'contains'),
            ),
            'number' => fn (Builder $q, mixed $value) => self::applyNumberMulti(
                $q, $column, $value, request($opParam, $defaultOp ?? 'equals'), request($toParam),
            ),
            'exact' => fn (Builder $q, mixed $value) => $q->where($column, (int) $value),
            'in' => fn (Builder $q, mixed $value) => $q->whereIn(
                $column,
                is_array($value) ? array_map('intval', $value) : [(int) $value],
            ),
            'dateFrom' => function (Builder $q, mixed $value) use ($column) {
                foreach ((array) $value as $item) {
                    if ($item !== null && $item !== '') {
                        $q->where($column, '>=', $item);
                    }
                }
            },
            'dateTo' => function (Builder $q, mixed $value) use ($column) {
                foreach ((array) $value as $item) {
                    if ($item !== null && $item !== '') {
                        $q->where($column, '<=', $item.' 23:59:59');
                    }
                }
            },
            'relation' => fn (Builder $q, mixed $value) => self::applyRelation(
                $q,
                (string) $definition['relation'],
                $column,
                $value,
                request($opParam, $defaultOp ?? 'contains'),
            ),
            default => fn (Builder $q, mixed $value) => self::applyText(
                $q, $column, $value, request($opParam, 'contains'),
            ),
        };
    }

    private static function applyRelation(Builder $q, string $relation, string $column, mixed $value, ?string $op): void
    {
        $q->whereHas($relation, function (Builder $rq) use ($column, $value, $op) {
            self::applyText($rq, $column, $value, $op);
        });
    }

    /**
     * Apply one or more Excel-like text conditions to a column (ANDed).
     */
    public static function applyTextMulti(Builder $q, string $column, mixed $value, mixed $op): void
    {
        $values = is_array($value) ? array_values($value) : [$value];
        $ops = is_array($op) ? array_values($op) : [$op];

        foreach ($values as $index => $item) {
            $itemOp = $ops[$index] ?? $ops[0] ?? 'contains';
            self::applyText($q, $column, $item, is_string($itemOp) ? $itemOp : 'contains');
        }
    }

    /**
     * Apply one of the Excel-like text conditions to a column.
     */
    public static function applyText(Builder $q, string $column, mixed $value, ?string $op): void
    {
        $v = (string) $value;

        if ($v === '') {
            return;
        }

        switch ($op) {
            case 'notContains':
                $q->where($column, 'not like', '%'.$v.'%');
                break;
            case 'startsWith':
                $q->where($column, 'like', $v.'%');
                break;
            case 'notStartsWith':
                $q->where($column, 'not like', $v.'%');
                break;
            case 'endsWith':
                $q->where($column, 'like', '%'.$v);
                break;
            case 'notEndsWith':
                $q->where($column, 'not like', '%'.$v);
                break;
            case 'equals':
                $q->where($column, '=', $v);
                break;
            case 'notEquals':
                $q->where($column, '!=', $v);
                break;
            default:
                $q->where($column, 'like', '%'.$v.'%');
                break;
        }
    }

    /**
     * Apply one of the Excel-like text conditions across several columns (OR).
     */
    public static function applyMultiText(Builder $q, array $columns, mixed $value, ?string $op): void
    {
        $v = (string) $value;

        if ($v === '' || empty($columns)) {
            return;
        }

        $q->where(function (Builder $nested) use ($columns, $v, $op) {
            foreach (array_values($columns) as $index => $column) {
                if ($index === 0) {
                    self::applyText($nested, $column, $v, $op);
                } else {
                    $nested->orWhere(function (Builder $inner) use ($column, $v, $op) {
                        self::applyText($inner, $column, $v, $op);
                    });
                }
            }
        });
    }

    /**
     * Apply one or more numeric conditions to a column (ANDed).
     */
    public static function applyNumberMulti(Builder $q, string $column, mixed $value, mixed $op, mixed $to = null): void
    {
        $values = is_array($value) ? array_values($value) : [$value];
        $ops = is_array($op) ? array_values($op) : [$op];
        $tos = is_array($to) ? array_values($to) : [$to];

        foreach ($values as $index => $item) {
            $itemOp = $ops[$index] ?? $ops[0] ?? 'equals';
            $itemTo = $tos[$index] ?? (is_array($to) ? null : $to);
            self::applyNumber($q, $column, $item, is_string($itemOp) ? $itemOp : 'equals', $itemTo);
        }
    }

    public static function applyNumber(Builder $q, string $column, mixed $value, ?string $op, mixed $to = null): void
    {
        if ($value === null || $value === '') {
            return;
        }

        // Keep the submitted numeric text as-is so decimal columns (rates,
        // amounts) are not truncated. Eloquent binds these as parameters, so
        // no raw user input is ever interpolated into SQL.
        $from = $value;
        $upper = ($to === null || $to === '') ? null : $to;

        switch ($op) {
            case 'notEquals':
                $q->where($column, '!=', $from);
                break;
            case 'greaterThan':
                $q->where($column, '>', $from);
                break;
            case 'lessThan':
                $q->where($column, '<', $from);
                break;
            case 'greaterThanOrEquals':
                $q->where($column, '>=', $from);
                break;
            case 'lessThanOrEquals':
                $q->where($column, '<=', $from);
                break;
            case 'between':
                $q->where($column, '>=', $from);

                if ($upper !== null) {
                    $q->where($column, '<=', $upper);
                }
                break;
            case 'notBetween':
                if ($upper === null) {
                    $q->where($column, '<', $from);
                    break;
                }

                $q->where(fn ($nested) => $nested
                    ->where($column, '<', $from)
                    ->orWhere($column, '>', $upper));
                break;
            default:
                $q->where($column, '=', $from);
                break;
        }
    }
}
