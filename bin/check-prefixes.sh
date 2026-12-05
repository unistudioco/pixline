#!/usr/bin/env bash
# Fail if a NovaKit identifier, or the plugin's old name, slipped into Pixline.
#
# Pixline is ported from NovaKit Core's motion system. Every name is
# renamed on the way in (engineer plan §3): `nk_motion_*` → `pixline_*`,
# `data-nk-` → `data-pixline-`, `NovaKit\Core\` → `Pixline\`, text domain
# `novakit-core` → `pixline-for-elementor`. A leftover is a real bug — a control
# key the engine never reads, a hook nobody fires, a string in the wrong text
# domain. This check finds them.
#
# The plugin was called NovaMotion until 2026-12-05 (renamed for WordPress.org,
# D-72). Its names (NovaMotion, novamotion, nm-, nm_, nm:, nmp_) must not come
# back either.
#
# Usage: bin/check-prefixes.sh
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

PATHS=()
for p in pixline-for-elementor.php uninstall.php readme.txt src views assets/src tests; do
	[[ -e "$p" ]] && PATHS+=("$p")
done

# \bnk[_:-] catches nk_, nk-, data-nk-, --nk-, .nk- and DOM event names such as
# nk:intro-done, but not "link-" or "bank_".
PATTERN='\bnk[_:-]|\bNK_|NovaKit|novakit|nkCore|nkMotion|[Nn]ova[Mm]otion|NOVAMOTION|(^|[^A-Za-z0-9]|\\[a-z])nm(pk?)?[_:-]'

# tests/control-keys.json is the rename map itself (source control key →
# Pixline key, for the editor port and the one-off demo converter): its
# left-hand side IS the NovaKit name. It never ships (/tests is in .distignore).
if matches=$(grep -rnIE "$PATTERN" "${PATHS[@]}" 2>/dev/null | grep -v '^tests/control-keys\.json:'); then
	echo "Prefix check failed — NovaKit or NovaMotion names found (rename them, engineer plan §3):"
	echo "$matches" | sed 's/^/  /'
	exit 1
fi

echo "Prefix check: no NovaKit or NovaMotion names in ${PATHS[*]}."
