#!/usr/bin/env bash
# This file is part of Moodle - https://moodle.org/
#
# Moodle is free software: you can redistribute it and/or modify
# it under the terms of the GNU General Public License as published by
# the Free Software Foundation, either version 3 of the License, or
# (at your option) any later version.
#
# Moodle is distributed in the hope that it will be useful,
# but WITHOUT ANY WARRANTY; without even the implied warranty of
# MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
# GNU General Public License for more details.
#
# You should have received a copy of the GNU General Public License
# along with Moodle.  If not, see <https://www.gnu.org/licenses/>.
#
# Clean installation and upgrade with expedientes (PA-X-005A/B, S21). It installs a disposable site with an
# earlier version of the plugin, loads FICTITIOUS expedientes, upgrades to the working copy and compares the state
# before and after. Optionally it first makes the upgrade fail (an incompatible Syllabus, a migration that throws)
# and checks that nothing is declared done nor changed, and that running the upgrade again recovers.
#
# Never run it against a real site: it drops and recreates the database and the dataroot it is given.
#
#   MOODLE_DIR=/opt/m/m45 PLUGIN_DIR=$PWD SYLLABUS_DIR=/path/to/local_syllabus \
#   DB_TYPE=pgsql DB_HOST=127.0.0.1 DB_USER=postgres DB_PASS= DB_NAME=crea_upgrade DATAROOT=/tmp/crea_upgrade \
#   tests/upgrade/run.sh clean
#   ... tests/upgrade/run.sh upgrade <ref> <seeds> [allow] [approved] [apply] [fail]
#
#   fail: 1 to make the upgrade fail first; FAIL_AT=<version> fails before that step instead of after the last one;
#   FAIL_AFTER=<text of a line of db/upgrade.php> fails right after that line, in the middle of a step.
#   After the last one, the check that the upgrade stays pending needs version.php above the last savepoint (a
#   release without a new step); when a release adds a step, use FAIL_AT with that step.
#   seeds: comma separated: s7, s10 (scripts for Antigravity in the earlier version), seed (tests/upgrade/seed.php)
#   and start (seed.php --start).
#
# @package    local_crea
# @copyright  2026 Universidad Católica Luis Amigó
# @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later

set -euo pipefail

MODE="${1:?clean o upgrade}"
REF="${2:-}"
SEEDS="${3:-}"
ALLOW="${4:-}"
APPROVED="${5:-0}"
APPLY="${6:-0}"
FAIL="${7:-0}"
PHP="${PHP:-php}"
DB_PASS="${DB_PASS:-}"
WWW="$MOODLE_DIR"
if [ -d "$MOODLE_DIR/public" ]; then
    WWW="$MOODLE_DIR/public"
fi
TARGET="$WWW/local/crea"
WORK="$(mktemp -d)"

say() {
    echo "== $*"
}

reset_site() {
    say "Base de datos ${DB_TYPE} ${DB_NAME} y dataroot nuevos"
    if [ "$DB_TYPE" = "pgsql" ]; then
        PGPASSWORD="$DB_PASS" psql -h "$DB_HOST" -U "$DB_USER" -d postgres -qc "DROP DATABASE IF EXISTS ${DB_NAME}"
        PGPASSWORD="$DB_PASS" psql -h "$DB_HOST" -U "$DB_USER" -d postgres -qc \
            "CREATE DATABASE ${DB_NAME} ENCODING 'UTF8' TEMPLATE template0"
    else
        mysql -h "$DB_HOST" -u "$DB_USER" ${DB_PASS:+-p"$DB_PASS"} -e "DROP DATABASE IF EXISTS ${DB_NAME}; \
            CREATE DATABASE ${DB_NAME} DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
    fi
    rm -rf "$DATAROOT" "$MOODLE_DIR/config.php"
    mkdir -p "$DATAROOT"
    rm -rf "$WWW/local/syllabus"
    cp -a "$SYLLABUS_DIR" "$WWW/local/syllabus"
    rm -rf "$WWW/local/syllabus/.git"
}

# Put a version of the plugin in place: the working copy (HEAD) or an earlier commit, always with tests/upgrade.
place() {
    rm -rf "$TARGET"
    mkdir -p "$TARGET"
    if [ "$1" = "HEAD" ]; then
        (cd "$PLUGIN_DIR" && tar --exclude=.git -cf - .) | tar -xf - -C "$TARGET"
    else
        # A clone, not git archive: the package leaves docs/ out (export-ignore) and the seeds live there.
        rm -rf "$WORK/base"
        git clone -q --no-checkout "$PLUGIN_DIR" "$WORK/base"
        git -C "$WORK/base" checkout -q "$1"
        (cd "$WORK/base" && tar --exclude=.git -cf - .) | tar -xf - -C "$TARGET"
        mkdir -p "$TARGET/tests/upgrade" "$TARGET/tests/classes"
        cp "$PLUGIN_DIR"/tests/upgrade/*.php "$TARGET/tests/upgrade/"
        # The fixtures of the seed as they are now (design_fixture arrived in S11; fixture was final before).
        cp "$PLUGIN_DIR"/tests/classes/fixture.php "$PLUGIN_DIR"/tests/classes/design_fixture.php "$TARGET/tests/classes/"
    fi
    say "local_crea en su lugar: $1 ($(grep -o 'version *= *[0-9]*' "$TARGET/version.php"))"
}

install_site() {
    "$PHP" "$MOODLE_DIR/admin/cli/install.php" --non-interactive --agree-license --lang=en \
        --wwwroot=http://localhost/crea --dataroot="$DATAROOT" --dbtype="$DB_TYPE" --dbhost="$DB_HOST" \
        --dbname="$DB_NAME" --dbuser="$DB_USER" --dbpass="$DB_PASS" --prefix=mdl_ \
        --fullname="Sitio de prueba CREA (ficticio)" --shortname=crea --adminuser=admin \
        --adminpass='Prueba.2026!' --adminemail=admin@example.invalid > "$WORK/install.log" 2>&1 \
        || { tail -40 "$WORK/install.log"; exit 1; }
    "$PHP" "$MOODLE_DIR/admin/cli/cfg.php" --name=debug --set=32767
    "$PHP" "$MOODLE_DIR/admin/cli/cfg.php" --name=debugdisplay --set=1
    say "Sitio instalado"
}

upgrade() {
    "$PHP" "$MOODLE_DIR/admin/cli/upgrade.php" --non-interactive > "$WORK/upgrade.log" 2>&1
}

state() {
    "$PHP" "$TARGET/tests/upgrade/state.php" "$@"
}

if [ "$MODE" = "clean" ]; then
    reset_site
    place HEAD
    install_site
    "$PHP" "$TARGET/tests/upgrade/verify.php" --clean
    exit 0
fi

reset_site
place "$REF"
install_site
for seed in ${SEEDS//,/ }; do
    case "$seed" in
        s7|s10) # The scripts for Antigravity ran where filelib was already loaded; the command line needs it.
                sed -i "s|^require_once(\$CFG->libdir . '/testing/generator/lib.php');|&\nrequire_once(\$CFG->libdir . '/filelib.php');|" \
                    "$TARGET/docs/revisiones/antigravity/datos-ficticios-$seed.php"
                # Its scope shares the idnumber of the scope B of the fixtures of seed.php.
                sed -i "s/'FICT-EDU'/'FICT-EDU-S10'/g" "$TARGET/docs/revisiones/antigravity/datos-ficticios-$seed.php"
                grep -q "filelib.php" "$TARGET/docs/revisiones/antigravity/datos-ficticios-$seed.php"
                "$PHP" "$TARGET/docs/revisiones/antigravity/datos-ficticios-$seed.php" > "$WORK/seed-$seed.log" \
                    || { cat "$WORK/seed-$seed.log"; exit 1; }
                say "Datos ficticios $seed cargados" ;;
        seed) "$PHP" "$TARGET/tests/upgrade/seed.php" ;;
        start) "$PHP" "$TARGET/tests/upgrade/seed.php" --start ;;
    esac
done
state --dump="$WORK/before.json"
# A comparison of an empty site proves nothing: the seeds must have left expedientes and stored files.
"$PHP" -r '$s = json_decode(file_get_contents($argv[1]), true); exit(count($s["tables"]["local_crea_project"] ?? []) > 0 && count($s["files"]) > 0 ? 0 : 1);' \
    "$WORK/before.json" || { echo "Los datos ficticios no dejaron expedientes ni archivos"; exit 1; }
place HEAD

if [ "$FAIL" = "1" ]; then
    say "PA-X-005B: Syllabus instalado no compatible con la dependencia declarada"
    cp "$TARGET/version.php" "$WORK/version.php"
    sed -i "s/'local_syllabus' => [0-9]*/'local_syllabus' => 2099010100/" "$TARGET/version.php"
    if upgrade; then
        cat "$WORK/upgrade.log"; echo "La actualización no debía terminar con una dependencia incompatible"; exit 1
    fi
    grep -m1 "Dependencies check failed for local_crea" "$WORK/upgrade.log"
    "$PHP" "$TARGET/tests/upgrade/verify.php" --pending
    state --dump="$WORK/dependency.json"
    state --compare="$WORK/before.json,$WORK/dependency.json"
    cp "$WORK/version.php" "$TARGET/version.php"

    say "PA-X-005B: migración que falla después de los pasos ya aplicados"
    cp "$TARGET/db/upgrade.php" "$WORK/upgrade.php"
    # Before the step of FAIL_AT (the steps before it are applied and saved) or, by default, after the last one.
    AT="^    return true;"
    if [ -n "${FAIL_AT:-}" ]; then
        AT="^    if (\$oldversion < ${FAIL_AT}) {"
    fi
    THROW="    throw new \\\\moodle_exception('generalexceptionmessage', 'error', '', 'PA-X-005B: migración fallida (prueba)');"
    if [ -n "${FAIL_AFTER:-}" ]; then
        # Right after a line inside a step: the changes before it stay applied without a savepoint (Codex F7 H5).
        sed -i "s|${FAIL_AFTER}|&\n${THROW}|" "$TARGET/db/upgrade.php"
    else
        sed -i "s|${AT}|${THROW}\n&|" "$TARGET/db/upgrade.php"
    fi
    grep -q "PA-X-005B" "$TARGET/db/upgrade.php"
    if upgrade; then
        cat "$WORK/upgrade.log"; echo "La actualización no debía terminar con una migración fallida"; exit 1
    fi
    grep -m1 "PA-X-005B" "$WORK/upgrade.log"
    "$PHP" "$TARGET/tests/upgrade/verify.php" --pending
    state --dump="$WORK/failed.json"
    state --compare="$WORK/before.json,$WORK/failed.json" --allow="$ALLOW"

    say "Recuperación: corregir la causa y volver a ejecutar la actualización"
    cp "$WORK/upgrade.php" "$TARGET/db/upgrade.php"
fi

upgrade || { cat "$WORK/upgrade.log"; exit 1; }
if grep -E "(Notice|Warning|Deprecated|Debugging|Coding error)" "$WORK/upgrade.log"; then
    echo "La actualización dejó avisos de depuración"; exit 1
fi
say "Actualización terminada"
state --dump="$WORK/after.json"
state --compare="$WORK/before.json,$WORK/after.json" --allow="$ALLOW"
VERIFY=(--upgraded --approved="$APPROVED")
if [ "$APPLY" = "1" ]; then
    VERIFY+=(--apply)
fi
"$PHP" "$TARGET/tests/upgrade/verify.php" "${VERIFY[@]}"
rm -rf "$WORK"
