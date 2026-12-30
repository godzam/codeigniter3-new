#!/usr/bin/env bash
# End-to-end check of the REST API generator against a running app with a
# migrated and seeded (throwaway!) database:
#   bash tests-app/api-smoke.sh http://127.0.0.1:8080
set -euo pipefail

base="$1"
jar="$(mktemp)"
out="$(mktemp)"
fail() { echo "FAIL: $1"; cat "$out"; exit 1; }

page() { curl -s -b "$jar" -c "$jar" "$base/$1"; }
# post <path> <page with the form> <curl data arguments...>
post() {
  local path="$1" token
  token="$(page "$2" | sed -n 's/.*name="csrf_token" value="\([^"]*\)".*/\1/p' | sed -n 1p)"
  shift 2
  curl -s -o "$out" -b "$jar" -c "$jar" --data-urlencode "csrf_token=$token" "$@" "$base/$path"
}
# api <expected status> <text the answer must contain> <path> <curl arguments...>
api() {
  local want="$1" text="$2" path="$3" code
  shift 3
  code="$(curl -s -g -o "$out" -w '%{http_code}' -H "Authorization: Bearer $key" "$@" "$base/api/v1/$path")"
  [ "$code" = "$want" ] || fail "$path answered $code instead of $want"
  grep -qF -- "$text" "$out" || fail "$path did not answer with $text"
  echo "OK: $want $path"
}

post login login -d email=admin@example.com -d password=password
post admin/generator/create admin/generator/create --data-urlencode 'module_json={
  "title": "API items", "slug": "api_items", "api": ["read", "create", "edit"],
  "fields": [
    {"name": "name", "label": "Name", "type": "text", "required": true, "unique": true, "list": true},
    {"name": "price", "label": "Price", "type": "number", "min": 0},
    {"name": "pin", "label": "Pin", "type": "password"}
  ]}'
post admin/api/create admin/api/create -d name=CI -d rate_limit=100 -d expires_on= \
  -d 'abilities[api_items][]=read' -d 'abilities[api_items][]=create' -d 'abilities[api_items][]=edit'
key="$(page admin/api | sed -n 's/.*id="new-key" value="\([^"]*\)".*/\1/p')"
[ -n "$key" ] || fail "no API key was made"

json='Content-Type: application/json'
api 201 '"price":9.5' api_items -H "$json" -d '{"name": "Cap", "price": 9.5, "pin": "12345678"}'
if grep -q pin "$out"; then fail "a password field was returned"; fi
id="$(sed 's/.*"id":\([0-9]*\).*/\1/' "$out")"
api 422 'already taken' api_items -H "$json" -d '{"name": "Cap"}'
api 422 'Unknown field' api_items -H "$json" -d '{"name": "Hat", "prise": 1}'
api 200 '"price":12.0' "api_items/$id" -X PATCH -H "$json" -d '{"price": 12}'
api 200 '"name":"Cap"' "api_items/$id"
api 200 '"total":1' 'api_items?q=cap&sort=-price&filter[price]=12'
api 400 'Unknown parameter' 'api_items?price=12'
api 400 'JSON object' api_items -H "$json" -d 'nope'
api 405 'does not accept DELETE' "api_items/$id" -X DELETE
api 404 'no API called' nothing
page api/docs > "$out"
grep -qF '/api/v1/api_items' "$out" || fail "the module is not in the documentation"
page api/openapi | php -r 'exit(isset(json_decode(stream_get_contents(STDIN), true)["paths"]["/api_items"]["post"]) ? 0 : 1);' || fail "the module is not in the OpenAPI file"
key=wrong
api 401 'valid API key' api_items
echo "OK: REST API"
