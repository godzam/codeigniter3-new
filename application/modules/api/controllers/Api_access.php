<?php

defined('BASEPATH') or exit('No direct script access allowed');

use App\Api\Access;
use App\Crud\Definition;

/**
 * API keys (Admin -> API): who may use the REST API, and for what. Super admin
 * only, like the generator: a key can reach every record of the modules it is
 * given, whatever the roles say.
 *
 * Routes (application/config/routes.php):
 *   GET       /admin/api               list
 *   GET       /admin/api/data          JSON for that list
 *   GET|POST  /admin/api/create        new key (shown once, on the next page)
 *   GET|POST  /admin/api/edit/{id}
 *   POST      /admin/api/delete/{id}   the key stops working at once
 *
 * @property Template $template
 * @property Apikeys $apikeys
 * @property Crud_store $crud_store
 * @property Audit $audit
 * @property Datatable $datatable
 * @property CI_Input $input
 * @property CI_Output $output
 * @property CI_Session $session
 */
class Api_access extends MX_Controller
{
    public function __construct()
    {
        parent::__construct();
        require_login();

        if (!is_super_admin()) {
            abort(403, 'API keys are for developers (super admin) only.');
        }

        $this->load->helper('form');
        $this->load->library('apikeys');
    }

    public function index()
    {
        $this->output->set_header('Cache-Control: no-store'); // a new key may be on the page
        $this->template
            ->set_title('API')
            ->set_subtitle('Keys that let other apps use your modules over the REST API.')
            ->set_breadcrumbs(['Home' => '', 'API' => null])
            ->add_foot('<script src="'.asset_url('js/api.js').'"></script>')
            ->render('keys', [
                'available' => $this->apikeys->available(),
                'has_api' => $this->modules() !== [],
                'new_key' => $this->session->flashdata('new_api_key'),
            ], 'admin');
    }

    public function data()
    {
        $e = static function ($v) {
            return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        };
        $modules = $this->modules();
        $today = date('Y-m-d');

        $this->datatable
            ->from(static function ($db) {
                $db->from('api_keys k');
            })
            ->select('k.id, k.name, k.hint, k.abilities, k.rate_limit, k.expires_on, k.last_used_at')
            ->column('name', 'k.name')
            ->column('key', 'k.hint', true, false)
            ->column('access', null)
            ->column('used', 'k.last_used_at', false)
            ->column('actions', null)
            ->default_order(['k.id DESC'])
            ->respond(function ($k) use ($e, $modules, $today) {
                $access = '';
                foreach (Access::abilities(json_decode((string) $k['abilities'], true), $modules) as $slug => $actions) {
                    $access .= '<div class="small"><code>'.$e($slug).'</code> '.$e(implode(', ', $actions)).'</div>';
                }

                return [
                    'name' => '<span class="fw-semibold">'.$e($k['name']).'</span>'
                        .($k['expires_on'] === null ? '' : '<div class="small text-body-secondary">'.($k['expires_on'] < $today ? '<span class="pill pill-danger">expired</span>' : 'until '.$e($k['expires_on'])).'</div>'),
                    'key' => '<code>'.$e($k['hint']).'…</code>',
                    'access' => $access === '' ? '<span class="pill pill-warning">nothing</span>' : $access,
                    'used' => $k['last_used_at'] ? '<span class="text-nowrap small">'.$e(date('M j, Y H:i', (int) strtotime($k['last_used_at']))).'</span>' : '<span class="text-body-secondary">never</span>',
                    'actions' => '<a class="btn btn-sm btn-outline-secondary" href="'.site_url('admin/api/edit/'.(int) $k['id']).'">Edit</a> '
                        .form_open('admin/api/delete/'.(int) $k['id'], ['class' => 'd-inline', 'data-confirm' => 'Delete the key "'.$k['name'].'"? Apps that use it stop working at once.'])
                        .'<button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Delete"><i class="bi bi-trash"></i></button>'.form_close(),
                ];
            });
    }

    public function create()
    {
        if (!$this->apikeys->available()) {
            flash('error', 'Run the migrations first: php index.php console migrate');
            redirect('admin/api');
        }

        if ($this->input->method() === 'post') {
            $this->save(null);

            return;
        }

        // Reading is the usual need, and harmless to start with.
        $abilities = [];
        foreach ($this->modules() as $module) {
            $abilities[$module['slug']] = ['read'];
        }
        $this->form(null, ['name' => '', 'rate_limit' => Access::DEFAULT_RATE, 'expires_on' => '', 'abilities' => $abilities], []);
    }

    public function edit($id = 0)
    {
        $key = $this->apikeys->available() ? $this->apikeys->find($id) : null;
        if ($key === null) {
            show_404();

            return;
        }

        if ($this->input->method() === 'post') {
            $this->save($key);

            return;
        }

        $this->form($key, $key, []);
    }

    public function delete($id = 0)
    {
        $key = $this->input->method() === 'post' && $this->apikeys->available() ? $this->apikeys->find($id) : null;
        if ($key === null) {
            show_404();

            return;
        }

        $this->apikeys->delete($key['id']);
        $this->audit->deleted('api', $key['id'], $key['name'], $this->audit_view($key));
        flash('success', 'The key "'.$key['name'].'" no longer works.');
        redirect('admin/api');
    }

    /**
     * @param array<string, mixed>|null $key
     */
    protected function save($key)
    {
        $text = function ($name) {
            $value = $this->input->post($name, false);

            return is_string($value) ? trim($value) : '';
        };
        $values = [
            'name' => $text('name'),
            'rate_limit' => $text('rate_limit'),
            'expires_on' => $text('expires_on'),
            'abilities' => Access::abilities($this->input->post('abilities', false), $this->modules()),
        ];

        $errors = [];
        if ($values['name'] === '' || mb_strlen($values['name']) > 60) {
            $errors['name'] = 'Enter a name of up to 60 characters.';
        }
        if (!ctype_digit($values['rate_limit']) || (int) $values['rate_limit'] < 1 || (int) $values['rate_limit'] > Access::MAX_RATE) {
            $errors['rate_limit'] = 'Enter a number from 1 to '.number_format(Access::MAX_RATE).'.';
        }
        $date = DateTime::createFromFormat('!Y-m-d', $values['expires_on']);
        if ($values['expires_on'] !== '' && (!$date || $date->format('Y-m-d') !== $values['expires_on'])) {
            $errors['expires_on'] = 'Enter a date, or leave it empty.';
        }
        if ($values['abilities'] === []) {
            $errors['abilities'] = 'Tick at least one thing this key may do.';
        }
        if ($errors !== []) {
            $this->form($key, $values, $errors);

            return;
        }

        $values['rate_limit'] = (int) $values['rate_limit'];
        $values['expires_on'] = $values['expires_on'] === '' ? null : $values['expires_on'];

        if ($key === null) {
            $created = $this->apikeys->create($values);
            $this->audit->created('api', $created['id'], $values['name'], $this->audit_view($values));
            $this->session->set_flashdata('new_api_key', $created['plain']);
        } else {
            $this->apikeys->update($key['id'], $values);
            $this->audit->updated('api', $key['id'], $values['name'], $this->audit_view($key), $this->audit_view($values));
            flash('success', 'Key saved.');
        }
        redirect('admin/api');
    }

    /**
     * @param array<string, mixed> $key
     *
     * @return array<string, mixed>
     */
    protected function audit_view(array $key)
    {
        return ['name' => $key['name'], 'rate_limit' => (int) $key['rate_limit'], 'expires_on' => $key['expires_on'], 'abilities' => $key['abilities']];
    }

    /**
     * @param array<string, mixed>|null $key
     * @param array<string, mixed>      $values
     * @param array<string, string>     $errors
     */
    protected function form($key, array $values, array $errors)
    {
        $this->template
            ->set_title($key === null ? 'New API key' : 'Edit '.$key['name'])
            ->set_breadcrumbs(['Home' => '', 'API' => 'admin/api', ($key === null ? 'New key' : 'Edit') => null])
            ->render('key_form', ['key' => $key, 'values' => $values, 'errors' => $errors, 'modules' => $this->modules()], 'admin');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function modules()
    {
        return array_values(array_filter($this->crud_store->all(), static function ($module) {
            return Definition::apiActions($module) !== [];
        }));
    }
}
