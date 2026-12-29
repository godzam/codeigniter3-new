<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| -------------------------------------------------------------------------
| URI ROUTING
| -------------------------------------------------------------------------
| This file lets you re-map URI requests to specific controller functions.
|
| Typically there is a one-to-one relationship between a URL string
| and its corresponding controller class/method. The segments in a
| URL normally follow this pattern:
|
|	example.com/class/method/id/
|
| In some instances, however, you may want to remap this relationship
| so that a different class/function is called than the one
| corresponding to the URL.
|
| Please see the user guide for complete details:
|
|	https://codeigniter.com/userguide3/general/routing.html
|
| -------------------------------------------------------------------------
| RESERVED ROUTES
| -------------------------------------------------------------------------
|
| There are three reserved routes:
|
|	$route['default_controller'] = 'welcome';
|
| This route indicates which controller class should be loaded if the
| URI contains no data. In the above example, the "welcome" class
| would be loaded.
|
|	$route['404_override'] = 'errors/page_missing';
|
| This route will tell the Router which controller/method to use if those
| provided in the URL cannot be matched to a valid route.
|
|	$route['translate_uri_dashes'] = FALSE;
|
| This is not exactly a route, but allows you to automatically route
| controller and method names that contain dashes. '-' isn't a valid
| class or method name character, so it requires translation.
| When you set this option to TRUE, it will replace ALL dashes with
| underscores in the controller and method URI segments.
|
| Examples:	my-controller/index	-> my_controller/index
|		my-controller/my-method	-> my_controller/my_method
*/
$route['default_controller'] = 'welcome';
$route['404_override'] = '';
$route['translate_uri_dashes'] = FALSE;

// Shorter URLs for the auth module (application/modules/auth) — plain CI3
// routing still runs before HMVC's module dispatch, so this works exactly
// like it would without HMVC installed at all.
$route['install'] = 'install/install/index';
$route['login'] = 'auth/login';
$route['register'] = 'auth/register';
$route['logout'] = 'auth/logout';
$route['forgot-password'] = 'auth/account/forgot';
$route['reset-password/([a-f0-9]{64})'] = 'auth/account/reset/$1';
$route['verify-email/([a-f0-9]{64})'] = 'auth/account/verify/$1';
$route['resend-verification'] = 'auth/account/resend';
$route['google/login'] = 'auth/google_auth/login';
$route['google/callback'] = 'auth/google_auth/callback';

// Admin settings (application/modules/settings). The controller is called
// Admin_settings because a class named Settings would clash with the
// Settings library.
$route['admin/settings'] = 'settings/admin_settings/index';
$route['admin/settings/reset'] = 'settings/admin_settings/reset';

// Access control (application/modules/users and application/modules/roles).
$route['admin/users'] = 'users/users/index';
$route['admin/users/data'] = 'users/users/data';
$route['admin/users/role/(:num)'] = 'users/users/role/$1';
$route['admin/roles'] = 'roles/roles/index';
$route['admin/roles/data'] = 'roles/roles/data';
$route['admin/roles/create'] = 'roles/roles/create';
$route['admin/roles/edit/(:any)'] = 'roles/roles/edit/$1';
$route['admin/roles/delete/(:any)'] = 'roles/roles/delete/$1';

// ---- CRUD generator (super_admin) and the modules it makes ----------------
$route['admin/generator'] = 'generator/module_generator/index';
$route['admin/generator/data'] = 'generator/module_generator/data';
$route['admin/generator/create'] = 'generator/module_generator/create';
$route['admin/generator/edit/(:any)'] = 'generator/module_generator/edit/$1';
$route['admin/generator/delete/(:any)'] = 'generator/module_generator/delete/$1';
$route['admin/c/([a-z][a-z0-9_]*)'] = 'crud/crud/index/$1';
$route['admin/c/([a-z][a-z0-9_]*)/data'] = 'crud/crud/data/$1';
$route['admin/c/([a-z][a-z0-9_]*)/form'] = 'crud/crud/form/$1';
$route['admin/c/([a-z][a-z0-9_]*)/form/(\d+)'] = 'crud/crud/form/$1/$2';
$route['admin/c/([a-z][a-z0-9_]*)/save'] = 'crud/crud/save/$1';
$route['admin/c/([a-z][a-z0-9_]*)/delete/(\d+)'] = 'crud/crud/delete/$1/$2';
$route['admin/c/([a-z][a-z0-9_]*)/export/(csv|xlsx|pdf)'] = 'crud/crud/export/$1/$2';

// ---- Login security and the audit log ---------------------------------------
$route['admin/security'] = 'security/login_security/index';
$route['admin/security/data'] = 'security/login_security/data';
$route['admin/security/unblock/(\d+)'] = 'security/login_security/unblock/$1';
$route['admin/audit'] = 'audit/audit_log/index';
$route['admin/audit/data'] = 'audit/audit_log/data';
$route['admin/audit/(\d+)'] = 'audit/audit_log/show/$1';

// Menu builder (application/modules/menus): the admin sidebar, built without touching menu.php.
$route['admin/menus'] = 'menus/menu_builder/index';
$route['admin/menus/create'] = 'menus/menu_builder/create';
$route['admin/menus/edit/(\d+)'] = 'menus/menu_builder/edit/$1';
$route['admin/menus/delete/(\d+)'] = 'menus/menu_builder/delete/$1';
$route['admin/menus/reorder'] = 'menus/menu_builder/reorder';

// Page builder (application/modules/pages): content pages served at /page/{address}.
$route['admin/pages'] = 'pages/pages/index';
$route['admin/pages/data'] = 'pages/pages/data';
$route['admin/pages/create'] = 'pages/pages/create';
$route['admin/pages/edit/(\d+)'] = 'pages/pages/edit/$1';
$route['admin/pages/delete/(\d+)'] = 'pages/pages/delete/$1';
$route['page/([a-z0-9][a-z0-9-]{0,149})'] = 'pages/pages/view/$1';

// ---- REST API of the generated modules (application/modules/api) -----------
$route['api/v1/([a-z][a-z0-9_]*)'] = 'api/rest_api/collection/$1';
$route['api/v1/([a-z][a-z0-9_]*)/(\d+)'] = 'api/rest_api/record/$1/$2';
$route['api/v1(/.*)?'] = 'api/rest_api/missing';
$route['api/docs'] = 'api/api_docs/index';
$route['api/openapi'] = 'api/api_docs/openapi';
$route['admin/api'] = 'api/api_access/index';
$route['admin/api/data'] = 'api/api_access/data';
$route['admin/api/create'] = 'api/api_access/create';
$route['admin/api/edit/(\d+)'] = 'api/api_access/edit/$1';
$route['admin/api/delete/(\d+)'] = 'api/api_access/delete/$1';
