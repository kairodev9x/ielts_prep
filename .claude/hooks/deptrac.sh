#!/usr/bin/env bash
# PostToolUse (Edit|Write): after editing PHP under backend/src, check domain boundaries.
# Exit 2 feeds the violations back to Claude so it fixes them right away.

f=$(jq -r '.tool_input.file_path // .tool_response.filePath // empty')
root="${CLAUDE_PROJECT_DIR:-$(pwd)}"

case "$f" in
  "$root"/backend/src/*.php) ;;
  *) exit 0 ;;
esac

deptrac="$root/backend/vendor/bin/deptrac"
[ -x "$deptrac" ] && [ -f "$root/backend/deptrac.yaml" ] || exit 0

if ! out=$(cd "$root/backend" && "$deptrac" analyse --no-progress 2>&1); then
  echo "Deptrac: vi phạm ranh giới domain sau khi sửa $f. Sửa code, không sửa deptrac.yaml:" >&2
  echo "$out" | tail -n 40 >&2
  exit 2
fi

exit 0
