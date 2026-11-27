<?php

namespace App\Support;

/**
 * Month names for reports and exports.
 *
 * emp_extra_work_details stores the month as a bare 1-12 integer, and nothing
 * else in the project turned that into a readable name. Kept here so the label on
 * a report and the label in the UI cannot drift apart - this is the PHP
 * counterpart of resources/js/utils/monthYear.js.
 *
 * There is no financial-year logic in this project: month and year are plain
 * calendar values, so this is deliberately not April-March aware.
 */
final class MonthYear
{
    private const NAMES = [
        1 => 'January',
        2 => 'February',
        3 => 'March',
        4 => 'April',
        5 => 'May',
        6 => 'June',
        7 => 'July',
        8 => 'August',
        9 => 'September',
        10 => 'October',
        11 => 'November',
        12 => 'December',
    ];

    public static function monthName(int $month): string
    {
        return self::NAMES[$month] ?? '';
    }

    /** @return array<int, string> keyed 1-12 */
    public static function all(): array
    {
        return self::NAMES;
    }
}
