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
  "$root"/frontend/src/*.ts|"$root"/frontend/src/*.tsx|"$root"/frontend/src/*.css)
    bin="$root/frontend/node_modules/.bin"
    [ -x "$bin/prettier" ] || exit 0
    (
      cd "$root/frontend" || exit 0
      # The machine default Node is too old; use the version pinned in .nvmrc.
      if [ -s "${NVM_DIR:-$HOME/.nvm}/nvm.sh" ]; then
        . "${NVM_DIR:-$HOME/.nvm}/nvm.sh" >/dev/null 2>&1 && nvm use --silent >/dev/null 2>&1
      fi
      "$bin/prettier" --write --log-level=silent "$f"
      case "$f" in
        *.ts|*.tsx) "$bin/eslint" --fix "$f" >/dev/null 2>&1 ;;
      esac
    )
    ;;
esac

exit 0
