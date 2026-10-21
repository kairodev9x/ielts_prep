#!/usr/bin/env bash
# PreToolUse (Edit|Write): block writes to .env files (secrets). .env.example is allowed.

f=$(jq -r '.tool_input.file_path // empty')
name=$(basename "$f")

case "$name" in
  .env.example) exit 0 ;;
  .env|.env.*)
    echo "Không được sửa $name (chứa secret). Sửa .env.example và nhờ người dùng cập nhật .env." >&2
    exit 2
    ;;
esac

exit 0
