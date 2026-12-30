<?php defined('BASEPATH') OR exit('No direct script access allowed');
/**
 * @var bool $available     the migration has run
 * @var bool $has_api       at least one module has an API
 * @var string|null $new_key the key that was just created, shown this once
 */
$e = static function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
?>
<?php if (!$available): ?>
	<div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-1"></i>The API keys table does not exist yet. Run <code>php index.php console migrate</code>.</div>
<?php else: ?>
	<?php if ($new_key): ?>
		<div class="alert alert-success">
			<label for="new-key" class="fw-semibold mb-2">Your new key. Copy it now: it is not stored and cannot be shown again.</label>
			<div class="input-group">
				<input type="text" class="form-control font-monospace" id="new-key" value="<?php echo $e($new_key) ?>" readonly>
				<button type="button" class="btn btn-success" data-copy="#new-key"><i class="bi bi-clipboard me-1"></i>Copy</button>
			</div>
		</div>
	<?php endif ?>
	<?php if (!$has_api): ?>
		<div class="alert alert-info">No module has an API yet. Open a module in the <a href="<?php echo site_url('admin/generator') ?>">Generator</a> and tick what its REST API may do.</div>
	<?php endif ?>

	<div class="d-flex justify-content-end gap-2 mb-3">
		<a href="<?php echo site_url('api/docs') ?>" class="btn btn-outline-secondary text-nowrap"><i class="bi bi-book me-1"></i>Documentation</a>
		<?php if ($has_api): ?><a href="<?php echo site_url('admin/api/create') ?>" class="btn btn-primary text-nowrap"><i class="bi bi-plus-lg me-1"></i>New key</a><?php endif ?>
	</div>

	<div class="card">
		<div class="card-body p-2 p-sm-3">
			<?php echo datatable_table('api-keys-table', 'admin/api/data', [
				['Name', ['priority' => 1]],
				['Key', ['priority' => 4, 'orderable' => false]],
				['May do', ['priority' => 5, 'orderable' => false]],
				['Last used', ['priority' => 6]],
				['', ['priority' => 2, 'orderable' => false, 'class' => 'text-end text-nowrap']],
			], ['empty' => 'No keys yet.']) ?>
		</div>
	</div>
<?php endif ?>
