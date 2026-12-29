#!/usr/bin/env bash
#
# Installs the ZIP from build-zip.sh the way a user would: unzip, open /install,
# submit the form. Never calls Composer. Needs an empty-password MySQL root user
# on 127.0.0.1 and uses the database "zip_install", which must not exist yet.
#
#     scripts/test-zip.sh codeigniter3-new.zip

set -euo pipefail

zip="$(realpath "$1")"
work="$(mktemp -d)"
server=''
trap '[ -z "$server" ] || kill "$server" 2>/dev/null || true; rm -rf "$work"' EXIT
fail() { echo "FAIL: $1"; [ ! -f "$work/server.log" ] || tail -20 "$work/server.log"; exit 1; }

unzip -q "$zip" -d "$work"
cd "$work/codeigniter3-new"

[ -f vendor/autoload.php ] || fail "vendor/ is missing"
[ ! -e vendor/phpunit ] || fail "development packages are in the ZIP"
for secret in .env application/config/database.php .git; do
	[ ! -e "$secret" ] || fail "$secret is in the ZIP"
done

# Every runtime package loads on this PHP version, without deprecation notices.
cat > "$work/packages.php" <<'PHP'
<?php
error_reporting(-1);
set_error_handler(static function ($no, $message, $file, $line) {
    throw new ErrorException($message, 0, $no, $file, $line);
});
require 'vendor/autoload.php';
Dotenv\Dotenv::parse('A=1');
$log = new Monolog\Logger('zip', [new Monolog\Handler\TestHandler()]);
$log->info('ok');
$pdf = new Dompdf\Dompdf();
$pdf->loadHtml('<h1>ZIP</h1>');
$pdf->render();
if (strncmp($pdf->output(), '%PDF', 4) !== 0) {
    throw new RuntimeException('dompdf did not produce a PDF');
}
PHP
php "$work/packages.php" || fail "a bundled package does not work on this PHP version"

url=http://127.0.0.1:8083
php -S 127.0.0.1:8083 -t . index.php > "$work/server.log" 2>&1 &
server=$!
jar="$work/cookies"
curl -s -o /dev/null --retry 10 --retry-delay 1 --retry-connrefused "$url/" || fail "the app does not start"

page="$(curl -s -c "$jar" -b "$jar" "$url/install")"
grep -q 'Install now' <<< "$page" || fail "the installer form is not shown"
token="$(sed -n 's/.*name="csrf_token" value="\([^"]*\)".*/\1/p' <<< "$page" | head -n1)"
[ -n "$token" ] || fail "no CSRF token in the form"

curl -s -o /dev/null -c "$jar" -b "$jar" \
	--data-urlencode "csrf_token=$token" --data-urlencode "app_name=ZIP App" \
	--data-urlencode "db_host=127.0.0.1" --data-urlencode "db_user=root" \
	--data-urlencode "db_pass=" --data-urlencode "db_name=zip_install" \
	--data-urlencode "admin_name=ZIP Admin" --data-urlencode "admin_email=zip@example.com" \
	--data-urlencode "admin_password=correct-horse-1" --data-urlencode "admin_password_confirm=correct-horse-1" \
	"$url/install"

[ -f application/config/database.php ] || fail "the installer did not save the database connection"
dashboard="$(curl -s -c "$jar" -b "$jar" "$url/dashboard")"
grep -q 'ZIP Admin' <<< "$dashboard" || fail "not signed in as the new administrator after installing"
if grep -q 'PHP Error was encountered\|uncaught Exception' <<< "$dashboard"; then fail "the dashboard shows a PHP error"; fi

echo "OK: installed from the ZIP on PHP $(php -r 'echo PHP_VERSION;') without Composer"
