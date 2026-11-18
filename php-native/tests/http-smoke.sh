#!/usr/bin/env bash
set -euo pipefail

port=18765
docroot="${DOCROOT:-php-native/public}"
log_file="$(mktemp)"
php -S "127.0.0.1:${port}" -t "$docroot" >"$log_file" 2>&1 &
server_pid=$!

cleanup() {
    kill "$server_pid" 2>/dev/null || true
    wait "$server_pid" 2>/dev/null || true
    rm -f "$log_file"
}
trap cleanup EXIT

for _ in $(seq 1 30); do
    if curl --silent --fail "http://127.0.0.1:${port}/" >/dev/null; then
        break
    fi
    sleep 0.2
done

assert_status() {
    local expected="$1"
    local path="$2"
    local actual
    actual="$(curl --silent --show-error --output /dev/null --write-out '%{http_code}' "http://127.0.0.1:${port}${path}")"
    if [[ "$actual" != "$expected" ]]; then
        echo "Expected HTTP ${expected} for ${path}, got ${actual}" >&2
        cat "$log_file" >&2
        exit 1
    fi
}

assert_status 200 /
assert_status 200 /auth/register.php
assert_status 200 /auth/login.php
assert_status 303 /admin/index.php
assert_status 405 /auth/logout.php
assert_status 422 "/api/reverse-geocode.php?lat=0&lon=0"

echo "Native PHP HTTP smoke tests passed."
