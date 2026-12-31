#!/usr/bin/env bash
set -euo pipefail

# Terminal-only cPanel production updater (zero manual file upload, zero zip).
# Usage from cPanel Terminal:
#   cd ~/ggstore_app && bash cpanel/update-cpanel.sh
# For private repos, export GITHUB_TOKEN="ghp_..." before running, or configure SSH deploy key.

main() {
    local APP_DIR="${APP_DIR:-$HOME/ggstore_app}"
    local PUBLIC_DIR="${PUBLIC_DIR:-$HOME/public_html}"
    local REPO_URL="${REPO_URL:-https://github.com/NETKING77/webtopup}"
    local BRANCH="${BRANCH:-master}"
    local PHP_BIN="${PHP_BIN:-/usr/local/bin/php}"

    if [[ ! -x "$PHP_BIN" ]]; then
        PHP_BIN="$(command -v php)"
    fi

    if [[ ! -f "$APP_DIR/artisan" || ! -f "$APP_DIR/.env" ]]; then
        echo "[ERROR] Expected Laravel app with .env at $APP_DIR" >&2
        exit 1
    fi

    cd "$APP_DIR"
    echo "==> APP_DIR    : $APP_DIR"
    echo "==> PUBLIC_DIR : $PUBLIC_DIR"
    echo "==> REPO       : $REPO_URL ($BRANCH)"
    echo "==> PHP        : $("$PHP_BIN" -r 'echo PHP_VERSION;')"

    local OLD_LOCK_HASH=""
    if [[ -f "$APP_DIR/composer.lock" ]]; then
        OLD_LOCK_HASH="$("$PHP_BIN" -r 'echo hash_file("sha256", $argv[1]);' "$APP_DIR/composer.lock")"
    fi

    local SYNC_COMMIT="tarball"

    if command -v git >/dev/null 2>&1; then
        echo "==> Syncing via git ($BRANCH)..."
        if [[ ! -d "$APP_DIR/.git" ]]; then
            git -c "safe.directory=$APP_DIR" init -q
            git -c "safe.directory=$APP_DIR" remote add origin "${REPO_URL}.git"
        else
            git -c "safe.directory=$APP_DIR" remote set-url origin "${REPO_URL}.git"
        fi

        local -a GIT_AUTH_ARGS=()
        if [[ -n "${GITHUB_TOKEN:-}" ]]; then
            local AUTH_B64
            AUTH_B64="$(printf 'x-access-token:%s' "$GITHUB_TOKEN" | base64 | tr -d '\r\n')"
            GIT_AUTH_ARGS=(-c "http.extraheader=Authorization: Basic ${AUTH_B64}")
        fi

        git -c "safe.directory=$APP_DIR" "${GIT_AUTH_ARGS[@]}" fetch --depth 1 origin "$BRANCH"
        git -c "safe.directory=$APP_DIR" reset --hard "origin/$BRANCH"
        SYNC_COMMIT="$(git -c "safe.directory=$APP_DIR" rev-parse --short HEAD)"
        chmod +x "$APP_DIR/cpanel/update-cpanel.sh" 2>/dev/null || true
    elif command -v curl >/dev/null 2>&1 && command -v tar >/dev/null 2>&1; then
        echo "==> git not found; syncing via curl tarball ($BRANCH)..."
        local TMP_DIR
        TMP_DIR="$(mktemp -d "${TMPDIR:-/tmp}/ggstore_sync.XXXXXX")"
        trap 'rm -rf "${TMP_DIR:-}"' EXIT

        local TAR_FILE="$TMP_DIR/repo.tar.gz"
        local -a CURL_ARGS=(-fsSL)
        if [[ -n "${GITHUB_TOKEN:-}" ]]; then
            CURL_ARGS+=(-H "Authorization: Bearer ${GITHUB_TOKEN}")
        fi

        curl "${CURL_ARGS[@]}" "${REPO_URL}/archive/refs/heads/${BRANCH}.tar.gz" -o "$TAR_FILE"
        tar -xzf "$TAR_FILE" -C "$TMP_DIR"

        local EXTRACTED_DIR=""
        for d in "$TMP_DIR"/*; do
            if [[ -d "$d" && -f "$d/artisan" ]]; then
                EXTRACTED_DIR="$d"
                break
            fi
        done

        if [[ -z "$EXTRACTED_DIR" || ! -f "$EXTRACTED_DIR/public/build/manifest.json" ]]; then
            echo "[ERROR] Downloaded archive invalid or missing public/build/manifest.json; live files untouched." >&2
            exit 1
        fi

        local -a SYNC_DIRS=(app config cpanel database lang resources routes)
        for dir in "${SYNC_DIRS[@]}"; do
            if [[ -d "$EXTRACTED_DIR/$dir" ]]; then
                if command -v rsync >/dev/null 2>&1; then
                    rsync -a --delete "$EXTRACTED_DIR/$dir/" "$APP_DIR/$dir/"
                else
                    mkdir -p "$APP_DIR/$dir"
                    cp -a "$EXTRACTED_DIR/$dir/." "$APP_DIR/$dir/"
                fi
            fi
        done

        for f in artisan composer.json composer.lock package.json bootstrap/app.php bootstrap/providers.php; do
            if [[ -f "$EXTRACTED_DIR/$f" ]]; then
                cp -f "$EXTRACTED_DIR/$f" "$APP_DIR/$f"
            fi
        done

        mkdir -p "$APP_DIR/public"
        local APP_BUILD_NEW="$APP_DIR/public/_build_new_$$"
        rm -rf "$APP_BUILD_NEW"
        cp -a "$EXTRACTED_DIR/public/build" "$APP_BUILD_NEW"
        rm -rf "$APP_DIR/public/build"
        mv "$APP_BUILD_NEW" "$APP_DIR/public/build"
        chmod +x "$APP_DIR/cpanel/update-cpanel.sh" 2>/dev/null || true

        rm -rf "$TMP_DIR"
        trap - EXIT
    else
        echo "[ERROR] Neither git nor curl+tar is available in this cPanel shell." >&2
        exit 1
    fi

    if [[ ! -f "$APP_DIR/.env" ]]; then
        echo "[ERROR] .env missing after sync!" >&2
        exit 1
    fi

    mkdir -p \
        "$APP_DIR/storage/app/public" \
        "$APP_DIR/storage/framework/cache/data" \
        "$APP_DIR/storage/framework/sessions" \
        "$APP_DIR/storage/framework/views" \
        "$APP_DIR/storage/logs" \
        "$APP_DIR/bootstrap/cache"

    local NEW_LOCK_HASH=""
    if [[ -f "$APP_DIR/composer.lock" ]]; then
        NEW_LOCK_HASH="$("$PHP_BIN" -r 'echo hash_file("sha256", $argv[1]);' "$APP_DIR/composer.lock")"
    fi

    if [[ -n "$NEW_LOCK_HASH" && "$NEW_LOCK_HASH" != "$OLD_LOCK_HASH" ]]; then
        echo "==> composer.lock changed; running production composer install (--no-scripts)..."
        local COMPOSER_BIN
        COMPOSER_BIN="$(command -v composer || true)"
        if [[ -n "$COMPOSER_BIN" ]]; then
            "$COMPOSER_BIN" install --no-dev --optimize-autoloader --no-scripts --no-interaction
            "$PHP_BIN" artisan package:discover --ansi
        elif [[ -f "$APP_DIR/composer.phar" ]]; then
            "$PHP_BIN" "$APP_DIR/composer.phar" install --no-dev --optimize-autoloader --no-scripts --no-interaction
            "$PHP_BIN" artisan package:discover --ansi
        else
            echo "[WARN] composer.lock changed but composer was not found in PATH."
        fi
    fi

    echo "==> Validating & atomically swapping frontend build to $PUBLIC_DIR/build ..."
    if [[ ! -f "$APP_DIR/public/build/manifest.json" ]]; then
        echo "[ERROR] $APP_DIR/public/build/manifest.json missing; live $PUBLIC_DIR/build untouched." >&2
        exit 1
    fi

    local ENTRY_COUNT
    ENTRY_COUNT="$("$PHP_BIN" -r '
        $dir = $argv[1];
        $m = json_decode((string) file_get_contents($dir."/manifest.json"), true);
        if (!is_array($m) || !isset($m["resources/js/app.ts"]["file"])) { fwrite(STDERR, "Invalid manifest.json\n"); exit(1); }
        $appJs = $dir."/".$m["resources/js/app.ts"]["file"];
        if (!is_file($appJs)) { fwrite(STDERR, "Missing app.ts bundle: $appJs\n"); exit(1); }
        echo count($m);
    ' "$APP_DIR/public/build")"

    local TS="$$_$(date +%s)"
    local STAGE_DIR="$PUBLIC_DIR/_build_new_${TS}"
    local OLD_DIR="$PUBLIC_DIR/_build_old_${TS}"
    local LIVE_DIR="$PUBLIC_DIR/build"

    rm -rf "$STAGE_DIR"
    cp -a "$APP_DIR/public/build" "$STAGE_DIR"

    if [[ ! -f "$STAGE_DIR/manifest.json" ]]; then
        rm -rf "$STAGE_DIR"
        echo "[ERROR] Staged manifest missing; live $LIVE_DIR untouched." >&2
        exit 1
    fi

    local MOVED_OLD=0
    if [[ -d "$LIVE_DIR" ]]; then
        mv "$LIVE_DIR" "$OLD_DIR"
        MOVED_OLD=1
    fi

    if ! mv "$STAGE_DIR" "$LIVE_DIR"; then
        if [[ "$MOVED_OLD" -eq 1 ]]; then
            mv "$OLD_DIR" "$LIVE_DIR" || true
        fi
        rm -rf "$STAGE_DIR"
        echo "[ERROR] Swap failed; rolled back live build." >&2
        exit 1
    fi

    if [[ "$MOVED_OLD" -eq 1 ]]; then
        rm -rf "$OLD_DIR"
    fi

    if [[ ! -L "$PUBLIC_DIR/storage" ]]; then
        rm -rf "$PUBLIC_DIR/storage"
        ln -s "$APP_DIR/storage/app/public" "$PUBLIC_DIR/storage"
    fi

    echo "==> Running migrations & refreshing Laravel caches..."
    "$PHP_BIN" artisan migrate --force --no-interaction
    "$PHP_BIN" artisan optimize:clear
    "$PHP_BIN" artisan optimize

    echo "CPANEL_UPDATE_OK commit=${SYNC_COMMIT} manifest_entries=${ENTRY_COUNT}"
}

main "$@"
exit $?
