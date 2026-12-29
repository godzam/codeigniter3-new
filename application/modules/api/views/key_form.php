<?php defined('BASEPATH') OR exit('No direct script access allowed');
/**
 * @var array<string, mixed>|null $key          stored key when editing
 * @var array<string, mixed> $values            name, rate_limit, expires_on, abilities
 * @var array<string, string> $errors
 * @var array<int, array<string, mixed>> $modules modules with an API
 */
$e = static function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$invalid = static function ($field) use ($errors) { return isset($errors[$field]) ? ' is-invalid' : ''; };
$names = ['read' => 'Read', 'create' => 'Add', 'edit' => 'Edit', 'delete' => 'Delete'];
?>
<?php echo form_open($key === null ? 'admin/api/create' : 'admin/api/edit/'.(int) $key['id']) ?>
	<div class="row g-4">
		<div class="col-lg-4">
			<div class="card"><div class="card-body">
				<div class="mb-3">
					<label for="k-name" class="form-label">Name</label>
					<input type="text" class="form-control<?php echo $invalid('name') ?>" id="k-name" name="name" maxlength="60" value="<?php echo $e($values['name']) ?>" placeholder="Mobile app" required>
					<?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?php echo $e($errors['name']) ?></div><?php endif ?>
					<div class="form-text">Shown in the audit log for every change made with this key.</div>
				</div>
				<div class="mb-3">
					<label for="k-rate" class="form-label">Requests per minute</label>
					<input type="number" class="form-control<?php echo $invalid('rate_limit') ?>" id="k-rate" name="rate_limit" min="1" max="<?php echo \App\Api\Access::MAX_RATE ?>" value="<?php echo $e($values['rate_limit']) ?>" required>
					<?php if (isset($errors['rate_limit'])): ?><div class="invalid-feedback"><?php echo $e($errors['rate_limit']) ?></div><?php endif ?>
				</div>
				<div>
					<label for="k-expires" class="form-label">Last day it works <span class="text-body-secondary">(optional)</span></label>
					<input type="date" class="form-control<?php echo $invalid('expires_on') ?>" id="k-expires" name="expires_on" value="<?php echo $e($values['expires_on']) ?>">
					<?php if (isset($errors['expires_on'])): ?><div class="invalid-feedback"><?php echo $e($errors['expires_on']) ?></div><?php endif ?>
				</div>
			</div></div>
		</div>
		<div class="col-lg-8">
			<h2 class="h5 mb-2">What this key may do</h2>
			<?php if (isset($errors['abilities'])): ?><div class="alert alert-danger py-2"><?php echo $e($errors['abilities']) ?></div><?php endif ?>
			<div class="card"><ul class="list-group list-group-flush">
				<?php foreach ($modules as $module): $slug = $module['slug']; ?>
					<li class="list-group-item bg-transparent d-flex flex-wrap justify-content-between gap-2 py-3">
						<span><i class="bi <?php echo $e($module['icon']) ?> me-2 text-body-secondary"></i><strong><?php echo $e($module['title']) ?></strong> <code class="small"><?php echo $e($slug) ?></code></span>
						<span>
							<?php foreach (\App\Crud\Definition::apiActions($module) as $action): $id = 'k-'.$slug.'-'.$action; ?>
								<span class="form-check form-check-inline mb-0">
									<input class="form-check-input" type="checkbox" id="<?php echo $e($id) ?>" name="abilities[<?php echo $e($slug) ?>][]" value="<?php echo $e($action) ?>"<?php echo in_array($action, (array) ($values['abilities'][$slug] ?? []), true) ? ' checked' : '' ?>>
									<label class="form-check-label" for="<?php echo $e($id) ?>"><?php echo $e($names[$action]) ?></label>
								</span>
							<?php endforeach ?>
						</span>
					</li>
				<?php endforeach ?>
			</ul></div>
			<div class="form-text mt-2">Applies to every record of the module. What a module offers at all is set in the Generator.</div>
		</div>
	</div>
	<div class="d-flex gap-2 py-3">
		<button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i><?php echo $key === null ? 'Create key' : 'Save key' ?></button>
		<a href="<?php echo site_url('admin/api') ?>" class="btn btn-outline-secondary">Cancel</a>
	</div>
<?php echo form_close() ?>
