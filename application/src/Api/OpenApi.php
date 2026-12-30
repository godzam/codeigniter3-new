<?php

namespace App\Api;

use App\Crud\Definition;
use App\Crud\FieldTypes;

/**
 * The documentation of the generated APIs, built from the module definitions, so
 * it is always up to date. document() is an OpenAPI 3.0 description that Postman,
 * Insomnia and code generators can import; the /api/docs page uses the same
 * field descriptions and examples.
 */
final class OpenApi
{
    private const JSON_TYPE = 'application/json';

    /**
     * @param array<int, array<string, mixed>> $modules only the ones to describe
     * @param string                           $title
     * @param string                           $server  e.g. https://example.com/api/v1
     *
     * @return array<string, mixed>
     */
    public static function document(array $modules, $title, $server)
    {
        $paths = [];
        $schemas = [
            'Error' => ['type' => 'object', 'properties' => [
                'status' => ['type' => 'integer', 'example' => 422],
                'error' => ['type' => 'string', 'example' => 'Unprocessable Content'],
                'message' => ['type' => 'string'],
                'errors' => ['type' => 'object', 'description' => 'Message per field, when values were refused.', 'additionalProperties' => ['type' => 'string']],
            ]],
            'Meta' => ['type' => 'object', 'properties' => [
                'page' => ['type' => 'integer'],
                'per_page' => ['type' => 'integer'],
                'total' => ['type' => 'integer'],
                'total_is_minimum' => ['type' => 'boolean', 'description' => 'True when there are more records than were counted.'],
                'last_page' => ['type' => 'integer'],
            ]],
        ];
        $tags = [];

        foreach ($modules as $module) {
            $slug = $module['slug'];
            $actions = Definition::apiActions($module);
            if ($actions === []) {
                continue;
            }

            $tags[] = ['name' => $module['title']];
            $schemas[$slug] = self::recordSchema($module);
            $schemas[$slug.'_input'] = self::inputSchema($module, true);
            $schemas[$slug.'_changes'] = self::inputSchema($module, false);

            $one = self::json(['type' => 'object', 'properties' => ['data' => self::ref($slug)]]);
            $operation = static function ($id, $summary, array $rest, array $errors) use ($module, $slug) {
                $responses = $rest['responses'];
                foreach (array_merge([401, 403, 429], $errors) as $status) {
                    $responses[(string) $status] = ['description' => self::ERRORS[$status], 'content' => self::json(self::ref('Error'))];
                }
                ksort($responses);

                return ['tags' => [$module['title']], 'operationId' => $id.'_'.$slug, 'summary' => $summary, 'responses' => (object) $responses] + $rest;
            };

            if (in_array('read', $actions, true)) {
                $paths['/'.$slug]['get'] = $operation('list', 'List records', [
                    'parameters' => self::listParameters($module),
                    'responses' => ['200' => ['description' => 'OK', 'content' => self::json(['type' => 'object', 'properties' => [
                        'data' => ['type' => 'array', 'items' => self::ref($slug)],
                        'meta' => self::ref('Meta'),
                    ]])]],
                ], [400]);
                $paths['/'.$slug.'/{id}']['get'] = $operation('get', 'Get one record', [
                    'responses' => ['200' => ['description' => 'OK', 'content' => $one]],
                ], [404]);
            }
            if (in_array('create', $actions, true)) {
                $paths['/'.$slug]['post'] = $operation('create', 'Add a record', [
                    'requestBody' => ['required' => true, 'content' => self::bodies($module, $slug.'_input')],
                    'responses' => ['201' => ['description' => 'Added', 'content' => $one]],
                ], [400, 422]);
            }
            if (in_array('edit', $actions, true)) {
                $responses = ['200' => ['description' => 'Saved', 'content' => $one]];
                $paths['/'.$slug.'/{id}']['patch'] = $operation('update', 'Change a record (only the fields you send)', [
                    'requestBody' => ['required' => true, 'content' => self::json(self::ref($slug.'_changes'))],
                    'responses' => $responses,
                ], [400, 404, 422]);
                if (self::hasUploads($module)) {
                    $paths['/'.$slug.'/{id}']['post'] = $operation('upload', 'Change a record, with files', [
                        'requestBody' => ['required' => true, 'content' => ['multipart/form-data' => ['schema' => self::ref($slug.'_changes')]]],
                        'responses' => $responses,
                    ], [400, 404, 422]);
                }
            }
            if (in_array('delete', $actions, true)) {
                $paths['/'.$slug.'/{id}']['delete'] = $operation('delete', 'Delete a record', [
                    'responses' => ['204' => ['description' => 'Deleted']],
                ], [404]);
            }
            if (isset($paths['/'.$slug.'/{id}'])) {
                $paths['/'.$slug.'/{id}']['parameters'] = [['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]];
            }
        }

        return [
            'openapi' => '3.0.3',
            'info' => ['title' => $title.' API', 'version' => '1'],
            'servers' => [['url' => $server]],
            'security' => [['bearer' => []], ['apiKey' => []]],
            'tags' => $tags,
            'paths' => (object) $paths,
            'components' => [
                'securitySchemes' => [
                    'bearer' => ['type' => 'http', 'scheme' => 'bearer'],
                    'apiKey' => ['type' => 'apiKey', 'in' => 'header', 'name' => 'X-API-Key'],
                ],
                'schemas' => $schemas,
            ],
        ];
    }

    /** What each error status means. */
    public const ERRORS = [
        400 => 'The request could not be read: invalid JSON or an unknown parameter.',
        401 => 'No API key, or one that does not exist or has expired.',
        403 => 'This API key may not do this.',
        404 => 'No such record or module.',
        405 => 'The module does not offer this method.',
        413 => 'The upload is larger than the server accepts.',
        422 => 'Some values were refused; "errors" has a message per field.',
        429 => 'Too many requests with this key; wait the seconds in the Retry-After header.',
    ];

    /**
     * JSON schema of one field, in plain words where a schema cannot say it.
     *
     * @param array<string, mixed> $field
     *
     * @return array<string, mixed>
     */
    public static function field(array $field)
    {
        $notes = [$field['label'].'.'];
        $schema = ['type' => 'string'];

        switch ($field['type']) {
            case FieldTypes::TEXT:
            case FieldTypes::TEXTAREA:
                $schema['maxLength'] = (int) $field['maxlength'];
                break;
            case FieldTypes::NUMBER:
                $schema = ['type' => !empty($field['integer']) ? 'integer' : 'number'];
                if (isset($field['min'])) {
                    $schema['minimum'] = $field['min'];
                }
                if (isset($field['max'])) {
                    $schema['maximum'] = $field['max'];
                }
                if (empty($field['integer'])) {
                    $notes[] = 'Up to 2 decimals.';
                }
                break;
            case FieldTypes::EMAIL:
                $schema['format'] = 'email';
                break;
            case FieldTypes::DATE:
                $schema['format'] = 'date';
                break;
            case FieldTypes::PASSWORD:
                $schema += ['format' => 'password', 'minLength' => (int) $field['min_length'], 'maxLength' => 72, 'writeOnly' => true];
                $notes[] = 'Never returned.';
                break;
            case FieldTypes::IMAGE:
            case FieldTypes::FILE:
                $schema['format'] = 'uri';
                $notes[] = 'Address of the file. Send a file ('.implode(', ', $field['upload']['types']).', up to '.(int) $field['upload']['max_kb'].' KB) as multipart/form-data; null removes it.';
                break;
        }

        if (FieldTypes::hasOptions($field['type'])) {
            if ($field['options']['mode'] === 'static') {
                $schema['enum'] = array_map('strval', array_column($field['options']['items'], 'value'));
            } else {
                $notes[] = 'A value of "'.$field['options']['value_column'].'" in "'.$field['options']['table'].'".';
            }
            if ($field['type'] === FieldTypes::MULTISELECT) {
                $schema = ['type' => 'array', 'items' => $schema];
            }
        }

        if (!empty($field['unique'])) {
            $notes[] = 'Must be unique.';
        }
        foreach ($field['rules'] ?? [] as $rule) {
            $notes[] = 'Rule: '.$rule['rule'].((string) $rule['param'] === '' ? '' : ' '.$rule['param']).'.';
        }
        if ((string) ($field['help'] ?? '') !== '') {
            $notes[] = (string) $field['help'];
        }
        $schema['description'] = implode(' ', $notes);

        return $schema;
    }

    /**
     * A plausible value for the examples.
     *
     * @param array<string, mixed> $field
     *
     * @return mixed
     */
    public static function example(array $field)
    {
        switch ($field['type']) {
            case FieldTypes::NUMBER:
                $n = max($field['min'] ?? 1, min($field['max'] ?? 10, 10));

                return !empty($field['integer']) ? (int) ceil($n) : (float) $n;
            case FieldTypes::EMAIL:
                return 'ann@example.com';
            case FieldTypes::DATE:
                return '2027-01-31';
            case FieldTypes::PASSWORD:
                return str_pad('secret-word', (int) $field['min_length'], '-1');
            case FieldTypes::SELECT:
            case FieldTypes::RADIO:
                return self::firstOption($field);
            case FieldTypes::MULTISELECT:
                return [self::firstOption($field)];
            case FieldTypes::IMAGE:
            case FieldTypes::FILE:
                return null;
            default:
                return mb_substr('Example '.mb_strtolower($field['label']), 0, (int) $field['maxlength']);
        }
    }

    /**
     * An example body for adding a record. Files are left out: JSON cannot carry them.
     *
     * @param array<string, mixed> $module
     *
     * @return array<string, mixed>
     */
    public static function exampleInput(array $module)
    {
        $out = [];
        foreach ($module['fields'] as $f) {
            if (!FieldTypes::isUpload($f['type'])) {
                $out[$f['name']] = self::example($f);
            }
        }

        return $out;
    }

    /**
     * An example of a record as the API returns it.
     *
     * @param array<string, mixed> $module
     * @param string               $files address of the uploads folder, with a trailing slash
     *
     * @return array<string, mixed>
     */
    public static function exampleRecord(array $module, $files)
    {
        $row = ['id' => 1, 'created_at' => '2027-01-31 09:30:00', 'updated_at' => '2027-01-31 09:30:00'];
        $labels = [];
        foreach ($module['fields'] as $f) {
            $value = FieldTypes::isUpload($f['type'])
                ? 'crud/'.$module['slug'].'/example.'.$f['upload']['types'][0]
                : self::example($f);
            $row[$f['name']] = is_array($value) ? json_encode($value) : $value;
            if (FieldTypes::hasOptions($f['type'])) {
                $labels[$f['name']] = $f['options']['mode'] === 'static' ? array_column($f['options']['items'], 'label', 'value') : [];
            }
        }

        return Payload::record($module, $row, $labels, $files);
    }

    /**
     * @param array<string, mixed> $module
     */
    public static function hasUploads(array $module)
    {
        foreach ($module['fields'] as $f) {
            if (FieldTypes::isUpload($f['type'])) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed> $module
     *
     * @return array<string, mixed>
     */
    private static function recordSchema(array $module)
    {
        $properties = ['id' => ['type' => 'integer']];
        $labels = [];
        foreach ($module['fields'] as $f) {
            if ($f['type'] === FieldTypes::PASSWORD) {
                continue;
            }
            $properties[$f['name']] = self::field($f) + ['nullable' => $f['type'] !== FieldTypes::MULTISELECT];
            if (isset($properties[$f['name']]['enum']) && $properties[$f['name']]['nullable']) {
                $properties[$f['name']]['enum'][] = null;
            }
            if (FieldTypes::hasOptions($f['type'])) {
                $labels[$f['name']] = $f['type'] === FieldTypes::MULTISELECT
                    ? ['type' => 'array', 'items' => ['type' => 'string']]
                    : ['type' => 'string', 'nullable' => true];
            }
        }
        $properties['created_at'] = ['type' => 'string', 'format' => 'date-time', 'nullable' => true];
        $properties['updated_at'] = ['type' => 'string', 'format' => 'date-time', 'nullable' => true];
        if ($labels !== []) {
            $properties['_labels'] = ['type' => 'object', 'description' => 'Readable text of the fields with choices.', 'properties' => $labels];
        }

        return ['type' => 'object', 'properties' => $properties];
    }

    /**
     * @param array<string, mixed> $module
     *
     * @return array<string, mixed>
     */
    private static function inputSchema(array $module, $creating)
    {
        $properties = [];
        $required = [];
        foreach ($module['fields'] as $f) {
            $properties[$f['name']] = self::field($f);
            if (FieldTypes::isUpload($f['type'])) {
                $properties[$f['name']]['format'] = 'binary';
            }
            if ($creating && !empty($f['required'])) {
                $required[] = $f['name'];
            }
        }

        // An empty "required" list is not valid OpenAPI.
        return ['type' => 'object', 'properties' => $properties] + ($required === [] ? [] : ['required' => $required]);
    }

    /**
     * @param array<string, mixed> $module
     *
     * @return array<int, array<string, mixed>>
     */
    private static function listParameters(array $module)
    {
        $out = [
            ['name' => 'page', 'in' => 'query', 'schema' => ['type' => 'integer', 'minimum' => 1, 'default' => 1]],
            ['name' => 'per_page', 'in' => 'query', 'schema' => ['type' => 'integer', 'minimum' => 1, 'maximum' => ListQuery::MAX_PER_PAGE, 'default' => ListQuery::PER_PAGE]],
            ['name' => 'sort', 'in' => 'query', 'schema' => ['type' => 'string'], 'example' => '-id', 'description' => 'Comma separated, "-" for descending: '.implode(', ', ListQuery::sortable($module)).'.'],
        ];
        if (ListQuery::searchable($module) !== []) {
            $out[] = ['name' => 'q', 'in' => 'query', 'schema' => ['type' => 'string', 'maxLength' => 100], 'description' => 'Search in: '.implode(', ', ListQuery::searchable($module)).'.'];
        }
        foreach (ListQuery::filterable($module) as $name) {
            $out[] = ['name' => 'filter['.$name.']', 'in' => 'query', 'schema' => ['type' => 'string'], 'description' => 'Only records with exactly this '.$name.'; empty = records without one.'];
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $module
     *
     * @return array<string, mixed>
     */
    private static function bodies(array $module, $schema)
    {
        $out = self::json(self::ref($schema));
        if (self::hasUploads($module)) {
            $out['multipart/form-data'] = ['schema' => self::ref($schema)];
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $schema
     *
     * @return array<string, mixed>
     */
    private static function json(array $schema)
    {
        return [self::JSON_TYPE => ['schema' => $schema]];
    }

    /**
     * @return array<string, string>
     */
    private static function ref($schema)
    {
        return ['$ref' => '#/components/schemas/'.$schema];
    }

    /**
     * @param array<string, mixed> $field
     */
    private static function firstOption(array $field)
    {
        return $field['options']['mode'] === 'static' ? (string) $field['options']['items'][0]['value'] : '1';
    }
}
