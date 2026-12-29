<?php

defined('BASEPATH') or exit('No direct script access allowed');

use App\Api\OpenApi;
use App\Crud\Definition;

/**
 * The generated documentation of the REST API.
 *
 *   GET  /api/docs           a page with every endpoint, its fields, examples and a "Try it" form
 *   GET  /api/openapi   the same as OpenAPI 3.0, for Postman, Insomnia, code generators, ...
 *
 * Only super admins see it, until Settings -> REST API makes it public.
 *
 * @property Template $template
 * @property Crud_store $crud_store
 * @property Settings $settings
 * @property CI_Output $output
 */
class Api_docs extends MX_Controller
{
    public function __construct()
    {
        parent::__construct();

        if (!$this->settings->get('api_docs_public')) {
            require_login();
            if (!is_super_admin()) {
                abort(403, 'The API documentation is not public.');
            }
        }
    }

    public function index()
    {
        $this->template
            ->set_title('API documentation')
            ->add_foot('<script src="'.asset_url('js/api.js').'"></script>')
            ->render('docs', [
                'modules' => $this->modules(),
                'base' => rtrim(site_url('api/v1'), '/'),
                'uploads' => base_url('uploads/'),
                'is_developer' => is_super_admin(),
            ], 'public');
    }

    public function openapi()
    {
        $this->output
            ->set_header('Cache-Control: no-store')
            ->set_header('Content-Disposition: inline; filename="openapi.json"')
            ->set_content_type('application/json', 'utf-8')
            ->set_output((string) json_encode(
                OpenApi::document($this->modules(), (string) app_setting('app_name'), rtrim(site_url('api/v1'), '/')),
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT
            ));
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
