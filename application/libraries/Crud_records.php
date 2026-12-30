<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH.'src/autoload.php';

use App\Crud\FieldTypes;
use App\Crud\RecordValidator;

/**
 * Saves and deletes records of generated modules: validation, uploads and the
 * audit log. Shared by the admin pages (modules/crud) and the REST API
 * (modules/api), so both follow the same rules. Permission checks are the
 * caller's job.
 *
 * @property Crud_store $crud_store
 * @property Crud_rules $crud_rules
 * @property Audit $audit
 */
class Crud_records
{
    /** @var CI_Controller&object{crud_store: Crud_store, crud_rules: Crud_rules, audit: Audit} */
    protected $CI;

    public function __construct()
    {
        $this->CI = &get_instance();
        $this->CI->load->library('crud_rules');
    }

    /**
     * Creates a record, or updates $existing.
     *
     * @param array<string, mixed>       $module
     * @param array<string, mixed>|null  $existing the stored row when updating
     * @param array<string, mixed>       $input    submitted values, as a form posts them
     * @param array<string, mixed>       $files    $_FILES
     * @param array<int, string>         $remove   upload fields to clear
     * @param array<int, string>|null    $only     check and change just these fields; null = all of them
     * @param array<string, mixed>|null  $actor    for the audit log; null = the signed-in user
     *
     * @return array{id: int, errors: array<string, string>} nothing was saved when there are errors
     */
    public function save(array $module, $existing, array $input, array $files, array $remove, $only = null, $actor = null)
    {
        $store = $this->CI->crud_store;
        $id = $existing === null ? 0 : (int) $existing['id'];

        $fields = $only === null ? $module['fields'] : array_values(array_filter($module['fields'], static function ($f) use ($only) {
            return in_array($f['name'], $only, true);
        }));

        // Which upload fields get a new file, or are cleared.
        $uploads = [];
        foreach ($fields as $f) {
            if (!FieldTypes::isUpload($f['type'])) {
                continue;
            }
            $file = $files[$f['name']] ?? null;
            if (is_array($file) && !is_array($file['error'] ?? null) && (int) $file['error'] !== UPLOAD_ERR_NO_FILE) {
                $uploads[$f['name']] = 'new';
            } elseif (in_array($f['name'], $remove, true)) {
                $uploads[$f['name']] = 'remove';
            }
        }

        $result = RecordValidator::validate(
            ['fields' => $fields] + $module,
            $input,
            $existing,
            $uploads,
            function ($field, $values) use ($store) {
                return $store->existing_values($field, $values);
            },
            function ($column, $value, $ignoreId) use ($store, $module) {
                return $store->value_taken($module, $column, $value, $ignoreId);
            },
            function ($field, $value, $input) use ($module) {
                return $this->CI->crud_rules->check($module, $field, $value, $input);
            }
        );
        $values = $result['values'];
        $errors = $result['errors'];

        // Store new files only when everything else is fine.
        $uploader = $store->uploader();
        $stored = [];
        if ($errors === []) {
            foreach ($fields as $f) {
                if (($uploads[$f['name']] ?? null) !== 'new') {
                    continue;
                }
                $saved = $uploader->store($files[$f['name']], $f, $module['slug']);
                if ($saved['error'] !== null) {
                    $errors[$f['name']] = $saved['error'];
                } else {
                    $stored[] = $saved['path'];
                    $values[$f['name']] = $saved['path'];
                }
            }
        }

        if ($errors !== []) {
            foreach ($stored as $path) {
                $uploader->delete($path);
            }

            return ['id' => $id, 'errors' => $errors];
        }

        foreach ($uploads as $name => $change) {
            if ($change === 'remove') {
                $values[$name] = null;
            }
        }

        if ($existing === null) {
            $id = $store->insert_record($module, $values);
            $row = ['id' => $id] + $values;
            $this->CI->audit->created($module['slug'], $id, $this->label($module, $row), $this->audit_row($row), $this->secret_fields($module), $actor);
        } else {
            $store->update_record($module, $id, $values);
            foreach ($uploads as $name => $change) {
                $uploader->delete((string) ($existing[$name] ?? ''));
            }
            $this->CI->audit->updated($module['slug'], $id, $this->label($module, $values + $existing), $this->audit_row($existing), $this->audit_row($values + $existing), $this->secret_fields($module), $actor);
        }

        return ['id' => $id, 'errors' => []];
    }

    /**
     * Deletes a record and its uploaded files.
     *
     * @param array<string, mixed>      $module
     * @param array<string, mixed>      $row    the stored row
     * @param array<string, mixed>|null $actor
     */
    public function delete(array $module, array $row, $actor = null)
    {
        $this->CI->crud_store->delete_record($module, $row['id']);
        $this->CI->audit->deleted($module['slug'], $row['id'], $this->label($module, $row), $this->audit_row($row), $this->secret_fields($module), $actor);

        $uploader = $this->CI->crud_store->uploader();
        foreach ($module['fields'] as $f) {
            if (FieldTypes::isUpload($f['type'])) {
                $uploader->delete((string) ($row[$f['name']] ?? ''));
            }
        }
    }

    /**
     * A record without the timestamps, which only add noise to the audit log.
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    protected function audit_row(array $row)
    {
        unset($row['created_at'], $row['updated_at']);

        return $row;
    }

    /**
     * Columns that hold a secret (password fields): their values are never logged.
     *
     * @param array<string, mixed> $module
     *
     * @return array<int, string>
     */
    protected function secret_fields(array $module)
    {
        return array_column(array_filter($module['fields'], static function ($f) {
            return $f['type'] === FieldTypes::PASSWORD;
        }), 'name');
    }

    /**
     * What the audit log calls a record: its first listed text value, or "Title #id".
     *
     * @param array<string, mixed> $module
     * @param array<string, mixed> $row
     */
    protected function label(array $module, array $row)
    {
        foreach ($module['fields'] as $f) {
            if (!empty($f['list']) && in_array($f['type'], [FieldTypes::TEXT, FieldTypes::EMAIL, FieldTypes::TEXTAREA, FieldTypes::NUMBER, FieldTypes::DATE], true)
                && isset($row[$f['name']]) && trim((string) $row[$f['name']]) !== '') {
                return mb_strimwidth(trim((string) $row[$f['name']]), 0, 80, '…');
            }
        }

        return $module['title'].' #'.($row['id'] ?? '');
    }
}
