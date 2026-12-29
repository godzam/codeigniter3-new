<?php

namespace App\Api;

use App\Crud\FieldTypes;

/**
 * Translates between what API clients send and receive (typed JSON) and what the
 * CRUD generator stores and validates (strings, JSON lists, upload paths).
 */
final class Payload
{
    /**
     * Prepares a request body for App\Crud\RecordValidator.
     *
     * "fields" lists the fields the client sent. A field that was not sent is left
     * alone on an update, so clients can send only what changes. A record read
     * from the API can be sent back as it is: id, the timestamps, "_labels" and
     * the unchanged address of an upload are skipped.
     *
     * @param array<string, mixed>      $module
     * @param array<string, mixed>      $body
     * @param array<string, mixed>      $files   $_FILES
     * @param array<string, mixed>|null $current the record as the API shows it (see record()), when updating
     *
     * @return array{input: array<string, mixed>, fields: array<int, string>, remove: array<int, string>, errors: array<string, string>}
     */
    public static function read(array $module, array $body, array $files, ?array $current = null)
    {
        $fields = array_column($module['fields'], null, 'name');
        $input = [];
        $sent = [];
        $remove = [];
        $errors = [];

        foreach ($body as $name => $value) {
            $name = (string) $name;
            if (in_array($name, FieldTypes::RESERVED_COLUMNS, true) || $name === '_labels') {
                continue;
            }
            if (!isset($fields[$name])) {
                $errors[$name] = 'Unknown field.';

                continue;
            }

            $field = $fields[$name];
            if (FieldTypes::isUpload($field['type'])) {
                if ($value === null || $value === '') {
                    $remove[] = $name;
                    $sent[] = $name;
                } elseif ($current === null || $value !== $current[$name]) {
                    $errors[$name] = $field['label'].' is a file: send it as multipart/form-data.';
                }

                continue;
            }

            $sent[] = $name;
            if ($field['type'] === FieldTypes::MULTISELECT) {
                $list = $value === null || $value === '' ? [] : (is_array($value) ? $value : [$value]);
                foreach ($list as $choice) {
                    if (!is_string($choice) && !is_int($choice) && !is_float($choice)) {
                        $errors[$name] = $field['label'].' must be a list of values.';
                    }
                }
                $input[$name] = $list;
            } elseif (is_int($value) || is_float($value)) {
                $input[$name] = (string) $value;
            } elseif ($value === null || is_string($value)) {
                $input[$name] = $value;
            } else {
                $errors[$name] = $field['label'].' is not valid.';
            }
        }

        foreach ($files as $name => $file) {
            $name = (string) $name;
            if (!isset($fields[$name]) || !FieldTypes::isUpload($fields[$name]['type'])) {
                $errors[$name] = isset($fields[$name]) ? $fields[$name]['label'].' is not a file.' : 'Unknown field.';
            } elseif (is_array($file['error'] ?? null)) {
                $errors[$name] = $fields[$name]['label'].' takes one file.';
            } else {
                $sent[] = $name;
            }
        }

        return ['input' => $input, 'fields' => array_values(array_unique($sent)), 'remove' => $remove, 'errors' => $errors];
    }

    /**
     * A stored row as the API returns it. Password fields are left out.
     *
     * @param array<string, mixed>                 $module
     * @param array<string, mixed>                 $row
     * @param array<string, array<string, string>> $labels field => (value => label) for fields with choices
     * @param string                               $files  address of the uploads folder, with a trailing slash
     *
     * @return array<string, mixed>
     */
    public static function record(array $module, array $row, array $labels, $files)
    {
        $out = ['id' => (int) $row['id']];
        $names = [];

        foreach ($module['fields'] as $f) {
            if ($f['type'] === FieldTypes::PASSWORD) {
                continue;
            }

            $value = $row[$f['name']] ?? null;
            $value = $value === '' ? null : $value;
            $known = $labels[$f['name']] ?? [];

            if ($f['type'] === FieldTypes::MULTISELECT) {
                $list = $value === null ? [] : json_decode((string) $value, true);
                $value = array_map('strval', array_values(is_array($list) ? $list : []));
                $names[$f['name']] = array_map(static function ($v) use ($known) {
                    return (string) ($known[$v] ?? $v);
                }, $value);
            } elseif ($value !== null) {
                if ($f['type'] === FieldTypes::NUMBER) {
                    $value = !empty($f['integer']) ? (int) $value : (float) $value;
                } elseif (FieldTypes::isUpload($f['type'])) {
                    $value = $files.$value;
                } else {
                    $value = (string) $value;
                }
                if (FieldTypes::hasOptions($f['type'])) {
                    $names[$f['name']] = (string) ($known[$value] ?? $value);
                }
            } elseif (FieldTypes::hasOptions($f['type'])) {
                $names[$f['name']] = null;
            }

            $out[$f['name']] = $value;
        }

        foreach (['created_at', 'updated_at'] as $name) {
            $out[$name] = empty($row[$name]) ? null : date(DATE_ATOM, (int) strtotime((string) $row[$name]));
        }
        if ($names !== []) {
            $out['_labels'] = $names;
        }

        return $out;
    }
}
