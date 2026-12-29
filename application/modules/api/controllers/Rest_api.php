<?php

defined('BASEPATH') or exit('No direct script access allowed');

use App\Api\Access;
use App\Api\ListQuery;
use App\Api\Payload;
use App\Crud\Definition;
use App\Crud\FieldTypes;

/**
 * The REST API of every generated module that has one (Generator -> REST API).
 *
 *   GET     /api/v1/{module}        list      read
 *   POST    /api/v1/{module}        add       create
 *   GET     /api/v1/{module}/{id}   one       read
 *   PATCH   /api/v1/{module}/{id}   change    edit     (PUT and POST do the same; POST can carry files)
 *   DELETE  /api/v1/{module}/{id}   delete    delete
 *
 * Every request needs an API key in a header (App\Api\Access); cookies and
 * sessions are never looked at. Errors are JSON: {status, error, message}, plus
 * "errors" per field when values were refused.
 *
 * @property Crud_store $crud_store
 * @property Crud_records $crud_records
 * @property Apikeys $apikeys
 * @property Ratelimiter $ratelimiter
 * @property Datatable $datatable
 * @property Sharedcache $sharedcache
 * @property CI_DB_query_builder $db
 * @property CI_Input&object{raw_input_stream: string} $input
 * @property CI_Output $output
 */
class Rest_api extends MX_Controller
{
    /** @var array<string, mixed> the API key of this request */
    protected $key = [];

    public function __construct()
    {
        // Every error of an API request is JSON, whatever the client says it accepts.
        $_SERVER['HTTP_ACCEPT'] = 'application/json';
        parent::__construct();

        $this->load->library(['apikeys', 'ratelimiter', 'crud_records']);

        $key = $this->apikeys->authenticate(Access::fromRequest($_SERVER));
        if ($key === null) {
            abort(401, 'Send a valid API key: "Authorization: Bearer <key>" or "X-API-Key: <key>".', ['WWW-Authenticate' => 'Bearer']);
        }
        $this->key = $key;

        $bucket = 'api:'.$key['id'];
        if (!$this->ratelimiter->attempt($bucket, (int) $key['rate_limit'], 60)) {
            abort(429, 'Too many requests. This key may send '.(int) $key['rate_limit'].' per minute.', ['Retry-After' => (string) max(1, $this->ratelimiter->retry_after($bucket))]);
        }

        // API clients keep no cookies, so "this key just wrote" is remembered here: until the
        // read server has caught up, the key reads from the write server.
        $sticky = $this->db->writer_sticky_seconds();
        if ($sticky > 0 && $this->db->has_writer()) {
            $this->load->library('sharedcache');
            $written = 'db_writer_api_'.$key['id'];
            if (!in_array($this->input->method(), ['get', 'head', 'options'], true)) {
                $this->sharedcache->save($written, 1, $sticky);
            } elseif ($this->sharedcache->get($written)) {
                $this->db->use_writer();
            }
        }
    }

    public function collection($slug = '')
    {
        $module = $this->module($slug);

        switch ($this->method($module, ['GET' => 'read', 'POST' => 'create'])) {
            case 'read':
                $this->index($module);
                break;
            default:
                $this->create($module);
        }
    }

    public function record($slug = '', $id = '0')
    {
        $module = $this->module($slug);
        $action = $this->method($module, ['GET' => 'read', 'PATCH' => 'edit', 'PUT' => 'edit', 'POST' => 'edit', 'DELETE' => 'delete']);

        $row = strlen((string) $id) <= 18 ? $this->crud_store->find_record($module, $id) : null;
        if (!$row) {
            abort(404, 'There is no record '.$id.' in '.$module['slug'].'.');
        }

        switch ($action) {
            case 'read':
                $this->send(200, ['data' => $this->present($module, [$row])[0]]);
                break;
            case 'edit':
                $this->update($module, $row);
                break;
            default:
                $this->crud_records->delete($module, $row, $this->actor());
                $this->output->set_status_header(204)->set_header('Cache-Control: no-store')->set_content_type('application/json', 'utf-8');
        }
    }

    public function missing()
    {
        abort(404, 'There is no such API address. See '.site_url('api/docs').'.');
    }

    // ------------------------------------------------------------------ Actions

    /**
     * @param array<string, mixed> $module
     */
    protected function index(array $module)
    {
        $cap = $this->datatable->count_cap();
        $query = ListQuery::parse((array) $this->input->get(null, false), $module, $cap);
        if ($query['errors'] !== []) {
            $this->refuse(400, 'Bad Request', 'Some parameters are not valid.', $query['errors']);

            return;
        }

        $page = $this->crud_store->page($module, $query, $cap);
        $this->send(200, [
            'data' => $this->present($module, $page['rows']),
            'meta' => [
                'page' => $query['page'],
                'per_page' => $query['per_page'],
                'total' => $page['total'],
                'total_is_minimum' => $page['total'] >= $cap,
                'last_page' => max(1, (int) ceil($page['total'] / $query['per_page'])),
            ],
        ]);
    }

    /**
     * @param array<string, mixed> $module
     */
    protected function create(array $module)
    {
        $payload = Payload::read($module, $this->body(), $_FILES);
        $this->save($module, null, $payload, null);
    }

    /**
     * @param array<string, mixed> $module
     * @param array<string, mixed> $row
     */
    protected function update(array $module, array $row)
    {
        $payload = Payload::read($module, $this->body(), $_FILES, $this->present($module, [$row])[0]);
        // Rules such as "matches" may look at a field that was not sent.
        $payload['input'] += array_diff_key($row, array_flip(FieldTypes::RESERVED_COLUMNS));
        $this->save($module, $row, $payload, $payload['fields']);
    }

    /**
     * @param array<string, mixed>      $module
     * @param array<string, mixed>|null $row
     * @param array<string, mixed>      $payload
     * @param array<int, string>|null   $only
     */
    protected function save(array $module, $row, array $payload, $only)
    {
        $errors = $payload['errors'];
        $id = 0;
        if ($errors === []) {
            $result = $this->crud_records->save($module, $row, $payload['input'], $_FILES, $payload['remove'], $only, $this->actor());
            $errors = $result['errors'];
            $id = $result['id'];
        }
        if ($errors !== []) {
            $this->refuse(422, 'Unprocessable Content', 'Some values were refused.', $errors);

            return;
        }

        $saved = $this->crud_store->find_record($module, $id);
        if ($saved === null) {
            log_message('error', 'API: a record of "'.$module['slug'].'" could not be saved.');
            abort(500, 'The record could not be saved.');
        }

        // A key that may not read gets the id only: an update would otherwise show it the rest of the record.
        $data = Access::allows($this->key['abilities'], $module, 'read') ? $this->present($module, [$saved])[0] : ['id' => $id];
        if ($row === null) {
            $this->output->set_header('Location: '.site_url('api/v1/'.$module['slug'].'/'.$id));
        }
        $this->send($row === null ? 201 : 200, ['data' => $data]);
    }

    // ------------------------------------------------------------------ Request

    /**
     * @return array<string, mixed> the module, when it has an API
     */
    protected function module($slug)
    {
        $module = $this->crud_store->find($slug);
        if ($module === null || Definition::apiActions($module) === []) {
            abort(404, 'There is no API called "'.$slug.'".');
        }

        return $module;
    }

    /**
     * Turns the HTTP method into an action, and checks that the module offers it
     * and the key may use it.
     *
     * @param array<string, mixed>  $module
     * @param array<string, string> $actions HTTP method => action
     *
     * @return string
     */
    protected function method(array $module, array $actions)
    {
        $method = strtoupper((string) $this->input->method());
        $method = $method === 'HEAD' ? 'GET' : $method;
        $offered = array_intersect($actions, Definition::apiActions($module));

        if (!isset($offered[$method])) {
            abort(405, 'This address does not accept '.$method.'.', ['Allow' => implode(', ', array_keys($offered))]);
        }
        if (!Access::allows($this->key['abilities'], $module, $offered[$method])) {
            abort(403, 'This API key may not "'.$offered[$method].'" '.$module['slug'].'.');
        }

        return $offered[$method];
    }

    /**
     * The request body: JSON, or a form (needed for files).
     *
     * @return array<string, mixed>
     */
    protected function body()
    {
        $type = strtolower(trim(explode(';', (string) ($_SERVER['CONTENT_TYPE'] ?? ''))[0]));
        $isPost = $this->input->method() === 'post';

        if ($type === 'multipart/form-data') {
            if (!$isPost) {
                abort(415, 'PHP can only read multipart/form-data from a POST request. Use POST for this address instead.');
            }
            if ($_POST === [] && $_FILES === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
                abort(413, 'The upload is larger than this server accepts.');
            }

            return (array) $this->input->post(null, false);
        }
        if ($type === 'application/x-www-form-urlencoded') {
            return (array) ($isPost ? $this->input->post(null, false) : $this->input->input_stream(null, false));
        }

        $raw = (string) $this->input->raw_input_stream;
        $body = json_decode($raw, true);
        if (!is_array($body) || ($body !== [] && array_is_list($body)) || ltrim($raw)[0] !== '{') {
            abort(400, 'The body must be a JSON object, such as {"name": "value"}.');
        }

        return $body;
    }

    /**
     * Who the audit log names for a change made with this key.
     *
     * @return array<string, mixed>
     */
    protected function actor()
    {
        return ['name' => 'API key: '.$this->key['name']];
    }

    // ----------------------------------------------------------------- Response

    /**
     * Rows as the API returns them, with the labels of all of them looked up in
     * one query per field.
     *
     * @param array<string, mixed>             $module
     * @param array<int, array<string, mixed>> $rows
     *
     * @return array<int, array<string, mixed>>
     */
    protected function present(array $module, array $rows)
    {
        $labels = [];
        foreach ($module['fields'] as $f) {
            if (!FieldTypes::hasOptions($f['type'])) {
                continue;
            }
            $values = [];
            foreach ($rows as $row) {
                $raw = (string) ($row[$f['name']] ?? '');
                $values = array_merge($values, $f['type'] === FieldTypes::MULTISELECT ? (array) json_decode($raw, true) : [$raw]);
            }
            $labels[$f['name']] = $this->crud_store->labels($f, array_map('strval', $values));
        }

        return array_map(static function ($row) use ($module, $labels) {
            return Payload::record($module, $row, $labels, base_url('uploads/'));
        }, $rows);
    }

    /**
     * @param array<string, string> $errors
     */
    protected function refuse($status, $error, $message, array $errors)
    {
        $this->send($status, ['status' => $status, 'error' => $error, 'message' => $message, 'errors' => $errors]);
    }

    /**
     * @param array<string, mixed> $payload
     */
    protected function send($status, array $payload)
    {
        $this->output
            ->set_status_header($status)
            ->set_header('Cache-Control: no-store')
            ->set_content_type('application/json', 'utf-8')
            ->set_output((string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_INVALID_UTF8_SUBSTITUTE));
    }
}
