#!/usr/bin/env bash
# Upload a local folder to the server through cPanel's own HTTPS API (port 2083).
# Afrihost blocks SSH and FTP logins from GitHub, so this uses a cPanel API token.
#
#   cpanel-upload.sh <local folder> <server folder> [replace]
#
# The local folder's contents end up inside <server folder>. With "replace",
# the server folder is deleted first so removed files don't linger.
# Needs env: CPANEL_HOST, CPANEL_USER, and CPANEL_TOKEN, CPANEL_PASSWORD or FTP_USERNAME + FTP_PASSWORD.
set -euo pipefail
SRC="${1%/}"; DEST="${2%/}"; MODE="${3:-}"
: "${CPANEL_HOST:?}" "${CPANEL_USER:?}"
API="https://${CPANEL_HOST}:2083"
# An API token if there is one, otherwise the cPanel login password.
if [ -n "${CPANEL_TOKEN:-}" ]; then
  AUTH="Authorization: cpanel ${CPANEL_USER}:${CPANEL_TOKEN}"
elif [ -n "${CPANEL_PASSWORD:-}" ]; then
  AUTH="Authorization: Basic $(printf '%s:%s' "$CPANEL_USER" "$CPANEL_PASSWORD" | base64 -w0)"
elif [ -n "${FTP_USERNAME:-}" ] && [ -n "${FTP_PASSWORD:-}" ]; then
  # FTPS fallback. The FTP account's home is /home/<cpanel user>.
  command -v lftp >/dev/null || { sudo apt-get -qq update >/dev/null && sudo apt-get -qq install -y lftp >/dev/null; }
  REL="${DEST#/home/*/}"
  DEL=""; [ "$MODE" = replace ] && DEL="--delete"
  echo "Uploading $SRC to $REL over FTPS"
  lftp -u "$FTP_USERNAME,$FTP_PASSWORD" -e "set ftp:ssl-force true; set ssl:verify-certificate yes; set net:max-retries 2; mkdir -pf $REL; mirror -R $DEL --parallel=4 --verbose=1 $SRC/ $REL/; quit" "$CPANEL_HOST"
  echo "Done: $DEST"; exit 0
else
  echo "::error::Add the CPANEL_PASSWORD secret (or FTP_USERNAME and FTP_PASSWORD) in Settings → Secrets and variables → Actions."; exit 1
fi
PARENT="$(dirname "$DEST")"; NAME="$(basename "$DEST")"
ZIP="nimbo-upload-$$.zip"

check() { # $1 = json, $2 = what
  if ! python3 -c 'import json,sys
d=json.loads(sys.argv[1])
if "status" in d:
    ok = d["status"]==1
else:
    c=d.get("cpanelresult",{})
    ok = c.get("event",{}).get("result")==1 and not c.get("error") and all(x.get("result",1)==1 for x in (c.get("data") or []) if isinstance(x,dict))
sys.exit(0 if ok else 1)' "$1"; then
    echo "::error::$2 failed: $1"; exit 1
  fi
}
api2() { # module func, then key=value pairs
  local mod="$1" fn="$2"; shift 2
  local args=(-sS --fail-with-body -G -H "$AUTH" "$API/json-api/cpanel" \
    --data-urlencode "cpanel_jsonapi_user=$CPANEL_USER" --data-urlencode "cpanel_jsonapi_apiversion=2" \
    --data-urlencode "cpanel_jsonapi_module=$mod" --data-urlencode "cpanel_jsonapi_func=$fn")
  for kv in "$@"; do args+=(--data-urlencode "$kv"); done
  curl "${args[@]}"
}

# Zip so the archive holds one top folder named like the destination.
TMP="$(mktemp -d)"; cp -a "$SRC" "$TMP/$NAME"
( cd "$TMP" && zip -qr "$OLDPWD/$ZIP" "$NAME" )
echo "Packed $(du -h "$ZIP" | cut -f1) from $SRC"

echo "Making sure $PARENT exists"
api2 Fileman mkdir "path=$(dirname "$PARENT")" "name=$(basename "$PARENT")" >/dev/null || true

echo "Uploading to $PARENT"
R=$(curl -sS -H "$AUTH" "$API/execute/Fileman/upload_files" -F "dir=$PARENT" -F "overwrite=1" -F "file-1=@$ZIP")
check "$R" "Upload"

if [ "$MODE" = replace ]; then
  echo "Removing the old $DEST"
  api2 Fileman fileop op=unlink "sourcefiles=$DEST" >/dev/null || true
fi

echo "Unpacking"
R=$(api2 Fileman fileop op=extract "sourcefiles=$PARENT/$ZIP" "destfiles=$PARENT")
check "$R" "Unpacking"
api2 Fileman fileop op=unlink "sourcefiles=$PARENT/$ZIP" >/dev/null || true
rm -rf "$TMP" "$ZIP"
echo "Done: $DEST"
