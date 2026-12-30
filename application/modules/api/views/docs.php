<?php defined('BASEPATH') OR exit('No direct script access allowed');
/**
 * The generated API documentation. Everything comes from the module definitions.
 *
 * @var array<int, array<string, mixed>> $modules modules with an API
 * @var string $base          https://example.com/api/v1
 * @var string $uploads       address of the uploads folder
 * @var bool $is_developer    signed in as super admin
 */
use App\Api\ListQuery;
use App\Api\OpenApi;
use App\Crud\Definition;
use App\Crud\FieldTypes;

$e = static function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$json = static function ($v) { return (string) json_encode($v, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION); };
$quote = static function ($v) { return "'".str_replace("'", "'\\''", (string) $v)."'"; };
$tones = ['GET' => 'primary', 'POST' => 'success', 'PATCH' => 'warning', 'DELETE' => 'danger'];

/**
 * One endpoint: method, address, description, a curl command, the answer and a "Try it" form.
 */
$endpoint = static function ($method, $path, $summary, $body, $status, $answer, array $form = []) use ($e, $json, $quote, $tones, $base) {
	static $n = 0;
	$id = 'try-'.(++$n);
	$curl = 'curl'.($method === 'GET' ? '' : ' -X '.$method).' '.$quote($base.$path)." \\\n  -H 'Authorization: Bearer YOUR_API_KEY'";
	if ($form !== []) {
		foreach ($form as $name => $value) { $curl .= " \\\n  -F ".$quote($name.'='.$value); }
	} elseif ($body !== null) {
		$curl .= " \\\n  -H 'Content-Type: application/json' \\\n  -d ".$quote($json($body));
	}
	?>
	<details class="card mb-2 api-endpoint">
		<summary class="card-body py-3 d-flex flex-wrap align-items-center gap-2">
			<span class="pill pill-<?php echo $tones[$method] ?>"><?php echo $method ?></span>
			<code class="text-break"><?php echo $e(preg_replace('#/1$#', '/{id}', strtok($path, '?'))) ?></code>
			<span class="text-body-secondary small ms-md-auto"><?php echo $e($summary) ?></span>
		</summary>
		<div class="card-body border-top">
			<div class="d-flex justify-content-between align-items-center mb-1"><strong class="small">Request</strong><button type="button" class="btn btn-sm btn-link p-0" data-copy="#<?php echo $id ?>-curl">Copy</button></div>
			<pre class="api-code" id="<?php echo $id ?>-curl"><?php echo $e($curl) ?></pre>
			<strong class="small">Answer</strong> <code class="small"><?php echo (int) $status ?></code>
			<?php if ($answer !== null): ?><pre class="api-code mt-1"><?php echo $e($json($answer)) ?></pre><?php else: ?><p class="small text-body-secondary">No content.</p><?php endif ?>
			<?php if ($form === []): ?>
				<form class="api-try mt-3" data-method="<?php echo $method ?>">
					<label class="form-label" for="<?php echo $id ?>-path">Try it</label>
					<div class="input-group">
						<span class="input-group-text"><?php echo $method ?></span>
						<input type="text" class="form-control font-monospace" id="<?php echo $id ?>-path" name="path" value="<?php echo $e($path) ?>" autocomplete="off" spellcheck="false">
						<button type="submit" class="btn btn-primary">Send</button>
					</div>
					<?php if ($body !== null): ?>
						<textarea class="form-control font-monospace small mt-2" name="body" rows="<?php echo min(14, substr_count($json($body), "\n") + 1) ?>" aria-label="Request body" spellcheck="false"><?php echo $e($json($body)) ?></textarea>
					<?php endif ?>
					<?php if ($method !== 'GET'): ?><div class="form-text">This changes real records.</div><?php endif ?>
					<pre class="api-code mt-2" data-role="result" aria-live="polite" hidden></pre>
				</form>
			<?php endif ?>
		</div>
	</details>
	<?php
};
?>
<div class="row g-4" id="api-docs" data-base="<?php echo $e($base) ?>">
	<nav class="col-lg-3" aria-label="API contents">
		<div class="api-toc">
			<h1 class="h4">API documentation</h1>
			<ul class="nav flex-column small">
				<li><a class="nav-link px-0 py-1" href="#start">Getting started</a></li>
				<li><a class="nav-link px-0 py-1" href="#errors">Errors</a></li>
				<?php foreach ($modules as $module): ?><li><a class="nav-link px-0 py-1" href="#<?php echo $e($module['slug']) ?>"><i class="bi <?php echo $e($module['icon']) ?> me-1"></i><?php echo $e($module['title']) ?></a></li><?php endforeach ?>
			</ul>
		</div>
	</nav>

	<div class="col-lg-9" style="min-width:0">
		<section id="start" class="mb-5">
			<h2 class="h4">Getting started</h2>
			<p>All addresses start with <code class="text-break"><?php echo $e($base) ?></code>. Send your API key with every request:</p>
			<pre class="api-code">Authorization: Bearer YOUR_API_KEY</pre>
			<p>If your client cannot set that header, use <code>X-API-Key: YOUR_API_KEY</code>. Keep the key on a server or in an app you control; never put it in a public web page.<?php if ($is_developer): ?> Keys are made under <a href="<?php echo site_url('admin/api') ?>">API</a> in the admin.<?php endif ?></p>
			<p>Send and receive JSON. To use Postman, Insomnia or a code generator, import the <a href="<?php echo site_url('api/openapi') ?>">OpenAPI file</a>.</p>
			<div class="card"><div class="card-body">
				<label for="api-key" class="form-label">API key for "Try it"</label>
				<input type="password" class="form-control font-monospace" id="api-key" placeholder="ak_…" autocomplete="off" spellcheck="false">
				<div class="form-text">Stays in this page and is forgotten when you close it.</div>
			</div></div>
		</section>

		<section id="errors" class="mb-5">
			<h2 class="h4">Errors</h2>
			<pre class="api-code"><?php echo $e($json(['status' => 422, 'error' => 'Unprocessable Content', 'message' => 'Some values were refused.', 'errors' => ['name' => 'Name is required.']])) ?></pre>
			<div class="table-responsive"><table class="table small">
				<thead><tr><th>Status</th><th>Meaning</th></tr></thead>
				<tbody><?php foreach (OpenApi::ERRORS as $code => $meaning): ?><tr><td><code><?php echo $code ?></code></td><td><?php echo $e($meaning) ?></td></tr><?php endforeach ?></tbody>
			</table></div>
		</section>

		<?php if ($modules === []): ?>
			<div class="alert alert-info">No module has an API yet.<?php if ($is_developer): ?> Open one in the <a href="<?php echo site_url('admin/generator') ?>">Generator</a> and tick what its REST API may do.<?php endif ?></div>
		<?php endif ?>

		<?php foreach ($modules as $module):
			$slug = $module['slug'];
			$path = '/'.$slug;
			$actions = Definition::apiActions($module);
			$record = OpenApi::exampleRecord($module, $uploads);
			$input = OpenApi::exampleInput($module);
			$files = array_values(array_filter($module['fields'], static function ($f) { return FieldTypes::isUpload($f['type']); }));
			$searchable = ListQuery::searchable($module);
			?>
			<section id="<?php echo $e($slug) ?>" class="mb-5">
				<h2 class="h4"><i class="bi <?php echo $e($module['icon']) ?> me-2 text-body-secondary"></i><?php echo $e($module['title']) ?></h2>

				<?php
				if (in_array('read', $actions, true)) {
					$endpoint('GET', $path.'?page=1&per_page=20&sort=-id', 'List records', null, 200, ['data' => [$record], 'meta' => ['page' => 1, 'per_page' => 20, 'total' => 1, 'total_is_minimum' => false, 'last_page' => 1]]);
					$endpoint('GET', $path.'/1', 'Get one record', null, 200, ['data' => $record]);
				}
				if (in_array('create', $actions, true)) {
					$endpoint('POST', $path, 'Add a record', $input, 201, ['data' => $record]);
				}
				if (in_array('edit', $actions, true)) {
					$change = $input === [] ? ['id' => 1] : array_slice($input, 0, 1, true);
					$endpoint('PATCH', $path.'/1', 'Change the fields you send', $change, 200, ['data' => $record]);
					if ($files !== []) {
						$endpoint('POST', $path.'/1', 'Change a record, with a file', null, 200, ['data' => $record], [$files[0]['name'] => '@/path/to/file.'.$files[0]['upload']['types'][0]]);
					}
				}
				if (in_array('delete', $actions, true)) {
					$endpoint('DELETE', $path.'/1', 'Delete a record', null, 204, null);
				}
				?>

				<h3 class="h6 mt-4">Fields</h3>
				<div class="table-responsive"><table class="table small align-middle">
					<thead><tr><th>Name</th><th>Type</th><th>Required</th><th>About</th></tr></thead>
					<tbody>
						<?php foreach ($module['fields'] as $f): $schema = OpenApi::field($f); $choices = $schema['enum'] ?? ($schema['items']['enum'] ?? []); ?>
							<tr>
								<td><code><?php echo $e($f['name']) ?></code></td>
								<td class="text-nowrap"><?php echo $e($schema['type'].(isset($schema['format']) ? ' ('.$schema['format'].')' : '')) ?></td>
								<td><?php echo $f['required'] ? 'yes' : 'no' ?></td>
								<td>
									<?php echo $e($schema['description']) ?>
									<?php foreach (['minimum' => 'Min', 'maximum' => 'Max', 'minLength' => 'Min length', 'maxLength' => 'Max length'] as $k => $label): if (isset($schema[$k])): ?><?php echo $label.' '.$e($schema[$k]).'. ' ?><?php endif; endforeach ?>
									<?php if ($choices !== []): ?>One of: <?php foreach ($choices as $c): ?><code><?php echo $e($c) ?></code> <?php endforeach ?><?php endif ?>
								</td>
							</tr>
						<?php endforeach ?>
					</tbody>
				</table></div>
				<?php if ($files !== [] && in_array('create', $actions, true)): ?><p class="small">To add a record with a file, send every field to <code>POST <?php echo $e($path) ?></code> as <code>multipart/form-data</code> instead of JSON.</p><?php endif ?>

				<?php if (in_array('read', $actions, true)): ?>
					<h3 class="h6 mt-4">List parameters</h3>
					<div class="table-responsive"><table class="table small">
						<tbody>
							<tr><td><code>page</code>, <code>per_page</code></td><td>Up to <?php echo ListQuery::MAX_PER_PAGE ?> records per page, <?php echo ListQuery::PER_PAGE ?> by default.</td></tr>
							<?php if ($searchable !== []): ?><tr><td><code>q</code></td><td>Search in <?php echo $e(implode(', ', $searchable)) ?>.</td></tr><?php endif ?>
							<tr><td><code>sort</code></td><td><code>-id</code> is newest first. Separate several with commas. Fields: <?php echo $e(implode(', ', ListQuery::sortable($module))) ?>.</td></tr>
							<tr><td><code>filter[field]</code></td><td>Exact match, for example <code>filter[id]=1</code>. Fields: <?php echo $e(implode(', ', ListQuery::filterable($module))) ?>.</td></tr>
						</tbody>
					</table></div>
				<?php endif ?>
			</section>
		<?php endforeach ?>
	</div>
</div>
