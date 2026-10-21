#!/usr/bin/env bash
# PostToolUse (Edit|Write): format the edited file with the project's own tools.
# Never blocks: skips silently when the tool is not installed yet.

f=$(jq -r '.tool_input.file_path // .tool_response.filePath // empty')
[ -n "$f" ] && [ -f "$f" ] || exit 0

root="${CLAUDE_PROJECT_DIR:-$(pwd)}"

case "$f" in
  "$root"/backend/*.php)
    pint="$root/backend/vendor/bin/pint"
    [ -x "$pint" ] && (cd "$root/backend" && "$pint" --quiet "$f")
    ;;
  "$root"/frontend/src/*.ts|"$root"/frontend/src/*.tsx)
    eslint="$root/frontend/node_modules/.bin/eslint"
    [ -x "$eslint" ] && (cd "$root/frontend" && "$eslint" --fix "$f" >/dev/null)
    ;;
esac

exit 0
