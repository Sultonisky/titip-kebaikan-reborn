#!/usr/bin/env bash
# Fail if git-tracked paths look like real people data, secrets, or local backups.
set -euo pipefail

root="$(git rev-parse --show-toplevel 2>/dev/null || pwd)"
cd "$root"

blocked_regexes=(
  '(^|/)\.env($|\.)'
  '(^|/)bak/'
  '\.bak$'
  '\.(sql|dump)$'
  '(^|/)data/.*\.(xlsx|xls|xlsm|ods|csv|tsv)$'
  '(^|/)(exports|imports|uploads)/.*\.(xlsx|xls|xlsm|ods|csv|tsv|zip)$'
  '(^|/)backend/storage/app/private/'
  'service[-_]?account.*\.json$'
  'credentials\.json$'
  '(^|/).*credentials.*\.(json|ini|yml|yaml)$'
  '\.(pem|p12|pfx)$'
  # SSH / VPS / deploy keys — private AND public stay out of git (use Actions secrets)
  '(^|/)\.ssh/'
  '(^|/)id_(rsa|ed25519|ecdsa|dsa)(|\.pub)$'
  '(^|/).*_(rsa|ed25519|ecdsa|dsa)(|\.pub)$'
  '(^|/)(deploy|vps|server|github|ci|actions?)[_-]?.*(key|ssh)(|\.pub)$'
  '(^|/).*ed25519.*\.(key|pem|pub)$'
  '0_Deploy .+\.txt$'
  'Deploy Production\.txt$'
)

allowed_regexes=(
  '(^|/)\.env\.example$'
  '(^|/)backend/storage/app/private/\.gitignore$'
  '(^|/)backend/tests/Fixtures/.*_(sample|invalid)\.(csv|json)$'
)

is_allowed() {
  local path="$1"
  local re
  for re in "${allowed_regexes[@]}"; do
    if [[ "$path" =~ $re ]]; then
      return 0
    fi
  done
  return 1
}

if ! git rev-parse --is-inside-work-tree >/dev/null 2>&1; then
  echo "Sensitive-path check skipped: not a git repository yet."
  echo "Run git init at the monorepo root, then re-run this script."
  exit 0
fi

fail=0
while IFS= read -r path; do
  [[ -z "$path" ]] && continue
  if is_allowed "$path"; then
    continue
  fi
  for re in "${blocked_regexes[@]}"; do
    if [[ "$path" =~ $re ]]; then
      echo "BLOCKED tracked path: $path  (matched /$re/)"
      fail=1
      break
    fi
  done
done < <(git ls-files -z | tr '\0' '\n')

if [[ "$fail" -ne 0 ]]; then
  echo
  echo "Sensitive-path check failed. Keep real PII, credentials, payment dumps, and bak/ out of git."
  echo "See AGENTS.md → Keep It Out of Git."
  exit 1
fi

echo "Sensitive-path check passed."
