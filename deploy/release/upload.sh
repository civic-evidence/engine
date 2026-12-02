#!/bin/sh
# SPDX-FileCopyrightText: 2026 Piantando S.r.l. Societa Benefit and contributors
# SPDX-License-Identifier: EUPL-1.2
# Uploads a release package to the folder of an installed instance over SFTP.
# Usage: deploy/release/upload.sh PACKAGE_DIR
# Environment: SFTP_HOST, SFTP_PORT (default 22), SFTP_USER, SFTP_PASSWORD,
# SFTP_PATH (folder of the site on the server), SFTP_KNOWN_HOSTS (public key
# lines of the server, as printed by ssh-keyscan).
# The script only creates folders and writes files: it never deletes or renames
# anything on the server, and it never writes .env, uploads/ or img/.
# The server key is always checked against SFTP_KNOWN_HOSTS.
set -eu
[ $# -eq 1 ] || { echo "Usage: $0 PACKAGE_DIR" >&2; exit 2; }
pkg=$1
die() { echo "$1" >&2; exit 1; }
if [ ! -f "$pkg/version.txt" ] || [ ! -f "$pkg/composer.json" ]; then die "Not a release package: $pkg"; fi
for v in SFTP_HOST SFTP_USER SFTP_PASSWORD SFTP_PATH SFTP_KNOWN_HOSTS; do
  eval "val=\${$v:-}"
  [ -n "$val" ] || die "Missing setting: $v"
done
port=${SFTP_PORT:-22}
case "$port" in *[!0-9]*|"") die "SFTP_PORT is not a number" ;; esac
nl='
'
case "$SFTP_PATH" in *\"*|*\\*|*"$nl"*) die "SFTP_PATH holds a character that is not allowed" ;; esac
case "$SFTP_HOST$SFTP_USER" in *[[:space:]]*|-*) die "SFTP_HOST or SFTP_USER is not valid" ;; esac

# The package must not hold what belongs to the server
for p in .env uploads img; do
  [ ! -e "$pkg/$p" ] || die "The package holds $p: refusing to upload"
done
# File names go into an SFTP batch between double quotes
if find "$pkg" \( -name '*"*' -o -name '*\\*' -o -name "*$nl*" \) | grep -q .; then
  die "A file name in the package holds a character that is not allowed"
fi

umask 077
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT INT TERM
printf '%s\n' "$SFTP_KNOWN_HOSTS" > "$tmp/known_hosts"
# The password reaches ssh through an askpass program, never through the command line
cat > "$tmp/askpass" <<'ASK'
#!/bin/sh
printf '%s\n' "$SFTP_PASSWORD"
ASK
chmod 700 "$tmp/askpass"
export SFTP_PASSWORD
run_sftp() {
  # BatchMode=no comes before -b so that password authentication stays available;
  # the batch still stops at the first failed command
  SSH_ASKPASS="$tmp/askpass" SSH_ASKPASS_REQUIRE=force sftp -F /dev/null \
    -o BatchMode=no -o StrictHostKeyChecking=yes -o UserKnownHostsFile="$tmp/known_hosts" \
    -o GlobalKnownHostsFile=/dev/null -o PubkeyAuthentication=no \
    -o PreferredAuthentications=password,keyboard-interactive -o NumberOfPasswordPrompts=1 \
    -o ConnectTimeout=20 -o ServerAliveInterval=15 -o ServerAliveCountMax=4 \
    -P "$port" -b "$1" "$SFTP_USER@$SFTP_HOST" > "$2" 2>&1
}

# Logs of this workflow can be public: the output of sftp may hold paths and
# names of the server, so only a general reason is printed
reason() {
  if grep -qi 'host key verification failed\|no .* host key is known\|REMOTE HOST IDENTIFICATION' "$1"; then echo "the key of the server does not match SFTP_KNOWN_HOSTS"
  elif grep -qi 'permission denied' "$1" && ! grep -q '^sftp> ' "$1"; then echo "user or password refused"
  elif grep -qi 'permission denied' "$1"; then echo "the server refused to write (permissions)"
  elif grep -qi 'not found\|no such file' "$1"; then echo "SFTP_PATH is not the folder of an installed instance (.env or composer.json missing)"
  elif grep -qi 'timed out\|connection refused\|could not resolve\|no route' "$1"; then echo "the server cannot be reached (host or port)"
  elif grep -qi 'quota\|no space' "$1"; then echo "no space left on the server"
  else echo "connection closed by the server"; fi
}

# 1. The remote folder must be an installed instance of the same application
{
  printf 'cd "%s"\n' "$SFTP_PATH"
  printf 'ls -1 ".env"\n'
  printf 'get "composer.json" "%s"\n' "$tmp/remote-composer.json"
} > "$tmp/check.batch"
if ! run_sftp "$tmp/check.batch" "$tmp/check.log"; then
  die "Nothing was uploaded: $(reason "$tmp/check.log")"
fi
name_of() { python3 -c 'import json,sys; print(json.load(open(sys.argv[1])).get("name",""))' "$1" 2>/dev/null || true; }
local_name=$(name_of "$pkg/composer.json")
remote_name=$(name_of "$tmp/remote-composer.json")
if [ -z "$local_name" ] || [ "$local_name" != "$remote_name" ]; then
  die "Nothing was uploaded: the remote folder does not hold $local_name"
fi

# 2. Folders first, then files, version.txt last: it marks a completed upload
{
  printf 'cd "%s"\n' "$SFTP_PATH"
  (cd "$pkg" && find . -mindepth 1 -type d | LC_ALL=C sort | sed 's|^\./||') | while IFS= read -r d; do
    # "-" lets the batch go on when the folder already exists
    printf -- '-mkdir "%s"\n' "$d"
  done
  (cd "$pkg" && find . -type f ! -path ./version.txt | LC_ALL=C sort | sed 's|^\./||') | while IFS= read -r f; do
    printf 'put "%s/%s" "%s"\n' "$pkg" "$f" "$f"
  done
  printf 'put "%s/version.txt" "version.txt"\n' "$pkg"
} > "$tmp/upload.batch"
files=$(grep -c '^put ' "$tmp/upload.batch")
echo "Uploading $files files of $local_name"
if ! run_sftp "$tmp/upload.batch" "$tmp/upload.log"; then
  done_n=$(grep -c '^sftp> put ' "$tmp/upload.log" || true)
  # Failed mkdir lines are expected (folders that exist): only the last lines count
  tail -n 3 "$tmp/upload.log" > "$tmp/upload.tail"
  die "Upload interrupted at file $done_n of $files ($(reason "$tmp/upload.tail")): version.txt was not updated; start the release again"
fi
echo "Upload completed: $files files"
