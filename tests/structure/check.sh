#!/usr/bin/env bash
# Structural rules for everything that ships (src/). Run with `composer check`.
set -uo pipefail
cd "$(dirname "$0")/../.."
fail=0
report() { echo "FAIL: $1"; shift; printf '  %s\n' "$@"; fail=1; }

# 1. No HTTP code.
hits=$(grep -rnE '\b(wp_remote_[a-z_]+|wp_safe_remote_[a-z_]+|curl_[a-z_]+|download_url|fsockopen|stream_socket_client)\s*\(' src --include='*.php' || true)
[ -n "$hits" ] && report "remote calls in src/" "$hits"

# 2. Every PHP file refuses direct access.
while IFS= read -r f; do
  grep -qE "defined\(\s*'ABSPATH'\s*\)\s*\|\|\s*exit;" "$f" || report "no ABSPATH guard" "$f"
done < <(find src -name '*.php')

# 3. Vocabulary only: no hooks, no stored data, no output. Nothing here acts by itself.
hits=$(grep -rnE '\b(add_action|add_filter|do_action|apply_filters|register_activation_hook|register_deactivation_hook|(get|add|update|delete)_(site_)?(option|transient)|(get|add|update|delete)_(user|post|term)_meta|echo|print|printf)\b\s*\(?' src --include='*.php' | grep -vE '^\S+:\s*[0-9]+:\s*(\*|//)' || true)
[ -n "$hits" ] && report "hooks, stored data or output in src/" "$hits"

# 4. No user-facing strings, so no text domain to carry.
hits=$(grep -rnE "\b(__|_e|_x|_n|_nx|_ex|esc_html__|esc_html_e|esc_html_x|esc_attr__|esc_attr_e|esc_attr_x)\s*\(" src --include='*.php' || true)
[ -n "$hits" ] && report "gettext call in src/ (foundation has no user-facing strings)" "$hits"

# 5. PHP syntax.
while IFS= read -r f; do
  php -l "$f" >/dev/null 2>&1 || report "syntax error" "$f"
done < <(find src tests/phpunit -name '*.php')

[ $fail -eq 0 ] && echo "Structure checks passed."
exit $fail
