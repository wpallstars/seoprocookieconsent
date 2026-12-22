#!/usr/bin/env bash
# SPDX-License-Identifier: GPL-3.0-or-later
# SPDX-FileCopyrightText: 2026 Marcus Quinn
# Additional terms (GPL-3.0 section 7(b)): ATTRIBUTION.txt
# Provenance: wpas-647035161c3dc0ef. Copies, even of part, keep these lines.

plugin_preflight() {
	local build="$1"
	section "Bundled translations"
	if bash "$SCRIPT_DIR/update-translations.sh" --check "$build"; then
		ok "POT, MO and JavaScript catalogs match the release source"
	else
		err "Refresh bundled translations with scripts/update-translations.sh"
	fi
	section "Feature registration"
	if php -- "$build" <<'PHP'
<?php
$setup = (string) file_get_contents($argv[1] . '/includes/class-seoprocookieconsent-setup.php');
preg_match('/const FEATURES\s*=\s*array\((.*?)\);/s', $setup, $m);
preg_match_all('/\'(SEOProCookieConsent_[A-Za-z0-9_]+)\'/', $m[1] ?? '', $classes);
foreach ($classes[1] as $cls) {
    $file = $argv[1] . '/includes/features/class-' . str_replace('_', '-', strtolower($cls)) . '.php';
    $src  = is_readable($file) ? (string) file_get_contents($file) : '';
    if (!preg_match('/class\s+' . preg_quote($cls, '/') . '\s+extends\s+SEOProCookieConsent_(Feature|Document)\b/', $src)) {
        fwrite(STDERR, $cls . " must extend SEOProCookieConsent_Feature or SEOProCookieConsent_Document\n");
        exit(1);
    }
}
PHP
	then
		ok "every feature in SEOProCookieConsent_Setup::FEATURES extends SEOProCookieConsent_Feature"
	else
		err "one or more features in SEOProCookieConsent_Setup::FEATURES do not extend SEOProCookieConsent_Feature"
	fi
	return 0
}
