<?php

namespace App\Api;

use App\Crud\FieldTypes;

/**
 * The query string of a list request, checked against the module:
 *
 *   ?page=2&per_page=50&q=red shirt&sort=-price,name&filter[category]=shoes
 *
 * Column names only ever come from the module's definition. A parameter that is
 * not known is an error rather than ignored, because a mistyped filter would
 * otherwise return every record.
 */
final class ListQuery
{
    public const PER_PAGE = 20;
    public const MAX_PER_PAGE = 100;

    private const FILTERABLE = [
        FieldTypes::TEXT, FieldTypes::NUMBER, FieldTypes::EMAIL, FieldTypes::DATE, FieldTypes::SELECT, FieldTypes::RADIO,
    ];

    /**
     * @param array<string, mixed> $get
     * @param array<string, mixed> $module
     * @param int                  $deepest how many rows into a list paging may go
     *
     * @return array{page: int, per_page: int, terms: array<int, string>, sort: array<int, array{0: string, 1: string}>, filter: array<string, string|null>, errors: array<string, string>}
     */
    public static function parse(array $get, array $module, $deepest = 100000)
    {
        $errors = [];
        foreach (array_diff(array_map('strval', array_keys($get)), ['page', 'per_page', 'q', 'sort', 'filter']) as $name) {
            $errors[$name] = 'Unknown parameter. Use page, per_page, q, sort or filter[field].';
        }

        $number = static function ($name, $default, $max) use ($get, &$errors) {
            $raw = $get[$name] ?? $default;
            if (!is_scalar($raw) || !preg_match('/^[1-9]\d{0,8}$/', (string) $raw) || (int) $raw > $max) {
                $errors[$name] = 'Must be a whole number from 1 to '.$max.'.';

                return $default;
            }

            return (int) $raw;
        };
        $perPage = $number('per_page', self::PER_PAGE, self::MAX_PER_PAGE);
        $page = $number('page', 1, max(1, (int) ceil($deepest / $perPage)));

        $q = $get['q'] ?? '';
        if (!is_string($q) || mb_strlen($q) > 100) {
            $errors['q'] = 'Must be a text of up to 100 characters.';
            $q = '';
        }

        $sort = [];
        $sortable = self::sortable($module);
        $raw = $get['sort'] ?? '';
        if (!is_string($raw)) {
            $errors['sort'] = 'Must be a text such as -id.';
            $raw = '';
        }
        foreach (array_filter(array_map('trim', explode(',', $raw)), 'strlen') as $part) {
            $name = ltrim($part, '-');
            if (!in_array($name, $sortable, true)) {
                $errors['sort'] = 'Cannot sort by "'.$name.'". Available: '.implode(', ', $sortable).'.';

                continue;
            }
            $sort[] = [$name, $part[0] === '-' ? 'DESC' : 'ASC'];
        }

        $filter = [];
        $fields = array_column($module['fields'], null, 'name');
        $filterable = self::filterable($module);
        $given = $get['filter'] ?? [];
        if (!is_array($given)) {
            $errors['filter'] = 'Use filter[field]=value.';
            $given = [];
        }
        foreach ($given as $name => $value) {
            $name = (string) $name;
            if (!in_array($name, $filterable, true)) {
                $errors['filter.'.$name] = 'Cannot filter by "'.$name.'". Available: '.implode(', ', $filterable).'.';
            } elseif (!is_string($value)) {
                $errors['filter.'.$name] = 'Must be a single value.';
            } elseif ($value === '') {
                $filter[$name] = null;
            } elseif (($name === 'id' || $fields[$name]['type'] === FieldTypes::NUMBER) && !preg_match('/^-?\d{1,18}(\.\d+)?$/', $value)) {
                $errors['filter.'.$name] = 'Must be a number.'; // MySQL would compare any text as 0
            } elseif ($name !== 'id' && $fields[$name]['type'] === FieldTypes::DATE && !self::isDate($value)) {
                $errors['filter.'.$name] = 'Must be a date (YYYY-MM-DD).';
            } else {
                $filter[$name] = $value;
            }
        }

        return [
            'page' => $page,
            'per_page' => $perPage,
            'terms' => preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY) ?: [],
            'sort' => $sort,
            'filter' => $filter,
            'errors' => $errors,
        ];
    }

    /**
     * @param array<string, mixed> $module
     *
     * @return array<int, string>
     */
    public static function filterable(array $module)
    {
        return array_merge(['id'], array_column(array_filter($module['fields'], static function ($f) {
            return in_array($f['type'], self::FILTERABLE, true);
        }), 'name'));
    }

    /**
     * @param array<string, mixed> $module
     *
     * @return array<int, string>
     */
    public static function sortable(array $module)
    {
        return array_merge(self::filterable($module), ['created_at', 'updated_at']);
    }

    /**
     * The fields the q parameter looks in: the ones the admin list's search box uses.
     *
     * @param array<string, mixed> $module
     *
     * @return array<int, string>
     */
    public static function searchable(array $module)
    {
        return array_column(array_filter($module['fields'], static function ($f) {
            return !empty($f['search']);
        }), 'name');
    }

    private static function isDate($value)
    {
        $d = \DateTime::createFromFormat('!Y-m-d', $value);

        return $d && $d->format('Y-m-d') === $value;
    }
}
