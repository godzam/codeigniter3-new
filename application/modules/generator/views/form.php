<?php defined('BASEPATH') OR exit('No direct script access allowed');
/**
 * @var array<string, mixed>|null $module  stored module when editing
 * @var array<string, mixed> $values       title, slug, table, icon, fields
 * @var array<string, string> $errors      "slug", "fields.2.name", ...
 * @var array<int, string> $locked         existing column names (cannot be renamed or re-typed)
 * @var array<string, string> $types
 * @var array<int, array<string, mixed>> $rule_catalog  validation rules the builder offers
 */
$e = static function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$editing = $module !== null;
$invalid = static function ($field) use ($errors) { return isset($errors[$field]) ? ' is-invalid' : ''; };
$config = [
	'fields' => array_values((array) ($values['fields'] ?? [])),
	'locked' => $locked,
	'types' => $types,
	'rules' => $rule_catalog,
	'errors' => $errors,
];
?>
<?php if (isset($errors['form'])): ?><div class="alert alert-danger"><?php echo $e($errors['form']) ?></div><?php endif ?>

<?php echo form_open($editing ? 'admin/generator/edit/'.rawurlencode($module['slug']) : 'admin/generator/create', [
	'id' => 'generator-form',
	'data-config' => $e(json_encode($config, JSON_UNESCAPED_UNICODE)),
]) ?>
	<input type="hidden" name="module_json" id="module-json">

	<div class="card mb-4">
		<div class="card-body">
			<div class="row g-3">
				<div class="col-12 col-md-6">
					<label for="g-title" class="form-label">Title</label>
					<input type="text" class="form-control<?php echo $invalid('title') ?>" id="g-title" maxlength="60" value="<?php echo $e($values['title']) ?>" placeholder="Products" required>
					<?php if (isset($errors['title'])): ?><div class="invalid-feedback"><?php echo $e($errors['title']) ?></div><?php endif ?>
				</div>
				<div class="col-12 col-md-6">
					<label for="g-icon" class="form-label">Menu icon</label>
					<div class="input-group">
						<span class="input-group-text"><i class="bi <?php echo $e($values['icon'] ?: 'bi-table') ?>" id="g-icon-preview"></i></span>
						<input type="text" class="form-control font-monospace<?php echo $invalid('icon') ?>" id="g-icon" maxlength="64" value="<?php echo $e($values['icon']) ?>" placeholder="bi-box-seam" autocomplete="off" spellcheck="false" data-icon-picker="<?php echo $e(asset_url('vendor/bootstrap-icons/icons.json')) ?>">
						<?php if (isset($errors['icon'])): ?><div class="invalid-feedback"><?php echo $e($errors['icon']) ?></div><?php endif ?>
					</div>
					<div class="form-text"><a href="https://icons.getbootstrap.com" target="_blank" rel="noopener">Bootstrap Icons</a> class name.</div>
				</div>
				<div class="col-12 col-md-6">
					<label for="g-slug" class="form-label">Key</label>
					<input type="text" class="form-control font-monospace<?php echo $invalid('slug') ?>" id="g-slug" maxlength="30" value="<?php echo $e($values['slug']) ?>" placeholder="products" autocomplete="off" spellcheck="false"<?php echo $editing ? ' disabled' : '' ?>>
					<?php if (isset($errors['slug'])): ?><div class="invalid-feedback"><?php echo $e($errors['slug']) ?></div><?php endif ?>
					<div class="form-text">Used in the URL (<code>admin/c/<span id="g-slug-hint"><?php echo $e($values['slug'] ?: 'key') ?></span></code>) and as the permission prefix. <?php echo $editing ? 'Cannot be changed.' : 'Cannot be changed later.' ?></div>
				</div>
				<div class="col-12 col-md-6">
					<label for="g-table" class="form-label">Table name</label>
					<input type="text" class="form-control font-monospace<?php echo $invalid('table') ?>" id="g-table" maxlength="60" value="<?php echo $e($values['table']) ?>" placeholder="same as the key" autocomplete="off" spellcheck="false"<?php echo $editing ? ' disabled' : '' ?>>
					<?php if (isset($errors['table'])): ?><div class="invalid-feedback"><?php echo $e($errors['table']) ?></div><?php endif ?>
					<div class="form-text">Created now with an <code>id</code>, your fields, <code>created_at</code> and <code>updated_at</code>.</div>
				</div>
				<div class="col-12 col-md-6">
					<div class="form-label mb-1">What can be done with the records</div>
					<div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" id="g-act-view" checked disabled><label class="form-check-label" for="g-act-view">View</label></div>
					<?php foreach (['create' => 'Add', 'edit' => 'Edit', 'delete' => 'Delete'] as $action => $label):
						$on = in_array($action, (array) ($values['actions'] ?? \App\Crud\Definition::ACTIONS), true); ?>
						<div class="form-check form-check-inline">
							<input class="form-check-input g-action" type="checkbox" id="g-act-<?php echo $e($action) ?>" value="<?php echo $e($action) ?>"<?php echo $on ? ' checked' : '' ?>>
							<label class="form-check-label" for="g-act-<?php echo $e($action) ?>"><?php echo $e($label) ?></label>
						</div>
					<?php endforeach ?>
					<div class="form-text">Untick to make the module add-only, read-only, ... A switched-off action does not exist for anybody and does not appear on the Roles page. Each switched-on action is still a permission per role.</div>
				</div>
				<div class="col-12 col-md-6">
					<div class="form-label mb-1">Download the list as</div>
					<?php foreach (\App\Export\Exporter::FORMATS as $format => $label):
						$can = isset($formats_available[$format]);
						$on = in_array($format, (array) ($values['export'] ?? []), true); ?>
						<div class="form-check form-check-inline">
							<input class="form-check-input g-export" type="checkbox" id="g-export-<?php echo $e($format) ?>" value="<?php echo $e($format) ?>"<?php echo $on ? ' checked' : '' ?><?php echo $can ? '' : ' disabled' ?>>
							<label class="form-check-label" for="g-export-<?php echo $e($format) ?>"><?php echo $e($label) ?><?php echo $can ? '' : ' (not installed)' ?></label>
						</div>
					<?php endforeach ?>
					<div class="form-text">Off by default. Exports follow the search box, are limited per format (<?php echo $e(implode(', ', array_map(static function ($f) { return strtoupper($f).' '.number_format(\App\Export\Exporter::limit($f)); }, array_keys($formats_available)))) ?> rows), and need the <code>export</code> permission of this module.</div>
				</div>
				<div class="col-12">
					<div class="form-label mb-1">REST API</div>
					<?php foreach (['read' => 'Read', 'create' => 'Add', 'edit' => 'Edit', 'delete' => 'Delete'] as $action => $label):
						$on = in_array($action, (array) ($values['api'] ?? []), true); ?>
						<div class="form-check form-check-inline">
							<input class="form-check-input g-api" type="checkbox" id="g-api-<?php echo $e($action) ?>" value="<?php echo $e($action) ?>"<?php echo $on ? ' checked' : '' ?>>
							<label class="form-check-label" for="g-api-<?php echo $e($action) ?>"><?php echo $e($label) ?></label>
						</div>
					<?php endforeach ?>
					<div class="form-text">Off by default. Lets apps use this module at <code>api/v1/key</code> with an API key. The endpoints and their <a href="<?php echo site_url('api/docs') ?>" target="_blank" rel="noopener">documentation</a> are generated from the fields below. Every field except passwords can be read. Add, Edit and Delete also have to be ticked above.</div>
				</div>
			</div>
		</div>
	</div>

	<div class="d-flex justify-content-between align-items-center mb-2">
		<h2 class="h5 mb-0">Fields</h2>
		<button type="button" class="btn btn-outline-primary btn-sm" id="g-add"><i class="bi bi-plus-lg me-1"></i>Add field</button>
	</div>
	<?php if (isset($errors['fields'])): ?><div class="alert alert-danger py-2"><?php echo $e($errors['fields']) ?></div><?php endif ?>
	<div id="g-fields" class="vstack gap-3 mb-4"></div>

	<?php if ($editing): ?>
		<p class="small text-body-secondary">Existing fields keep their name and type (the column already exists). New fields add columns. To remove a field or change a type, delete the module and create it again.</p>
	<?php endif ?>

	<div class="d-flex gap-2 pb-3">
		<button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i><?php echo $editing ? 'Save module' : 'Create module' ?></button>
		<a href="<?php echo site_url('admin/generator') ?>" class="btn btn-outline-secondary">Cancel</a>
	</div>
<?php echo form_close() ?>
