# Changelog

Alle nennenswerten Änderungen an diesem Projekt werden hier dokumentiert.

## [1.5.4] - 2026-12-30

### Hinzugefügt
- Selbstgehosteter Plugin-Updater (`includes/core/class-updater.php`) über statische `update.json` von GitHub Releases (12 Stunden Transient-Cache, ohne GitHub-API-Calls, ohne Dritt-Libraries, Download-Host-Allowlist)
- `Update URI`-Header und zentrale Konstante `LEAN_SEO_UPDATE_URL`
- `composer.json`, `phpcs.xml.dist` und CI-Workflow `.github/workflows/ci.yml` (PHP 8.0/8.2/8.4 `php -l`, WPCS und PHPCompatibilityWP)
- Versionsabgleich, automatische `update.json`-Erzeugung und WPCS-Gate in `.github/workflows/release.yml`
- Datenschutzhinweise zum GitHub-Releases-Versionsabgleich in `README.md`, `readme.txt` und WP-Datenschutz-Vorlage

### Behoben
- Passwortschutz-Lecks in `meta description`, OpenGraph, `VariableReplacer` und IndexNow geschlossen
- `_lean_seo_*`-Metafelder aus öffentlichen REST-Antworten ausgeblendet (Gutenberg-Editor behält Zugriff über `edit_post`)
- `%XX`-Kodierungen in Redirect-Pfaden, 404-Einträgen und `prefill_source` über `RedirectManager::sanitize_uri_value()` erhalten sowie Hex-Ziffern normalisiert
- Zustandsändernde Admin-Aktionen (Weiterleitung löschen, 404 leeren/löschen, IndexNow-Schlüssel neu erzeugen) von GET auf POST umgestellt
- Double-Escaping in `pre_get_document_title` und `WP_HTML_Tag_Processor::set_attribute()`, HTML-Entitäten in `/llms.txt`, Backreference-Problem in `ImageSeo`, Null-Check in `JsonLdGraph`, protokollrelative Links in `LinkOptimizer` und Term-Meta-Bereinigung in `uninstall.php` behoben
- `business_type`-Allowlist in `SettingsSanitizer` und Host-Prüfung bei manueller IndexNow-Einreichung ergänzt

### Geändert
- Plugin vollständig auf WordPress Coding Standards umgestellt (Dateinamen `class-*.php` / `trait-*.php`, `includes/class-plugin.php`, `includes/template-tags.php`, einheitliches `@package CaroMate\LeanSEO`, 0 PHPCS-Fehler/Warnungen)

## [1.5.3] - 2026-12-22

### Behoben
- Tab-Navigation auf der Einstellungsseite repariert: `assets/js/admin.js` hatte durch die vereinheitlichte Klasse `.lean-seo-tabs` alle Tab-Links per `e.preventDefault()` blockiert und ist jetzt auf In-Page-Hash-Tabs (`.lean-seo-metabox-wrapper .lean-seo-tabs a[href^="#"]`) eingegrenzt

## [1.5.2] - 2026-12-22

### Behoben
- 301-Weiterleitung von `/sitemap.xml` und `/wp-sitemap.xml` auf `/sitemap_index.xml` ergänzt (verhindert 404 bei deaktivierter WordPress-Core-Sitemap)
- 301-Weiterleitung für Sitemap-Aufrufe über nicht-kanonische Hosts (z. B. `www` vs. non-`www`) ergänzt
- Veraltetes `<image:title>`-Element aus der Bild-Sitemap entfernt und protokollrelative Bild-URLs (`//...`) korrekt mit dem Website-Schema aufgelöst
- `assets/xsl/sitemap.xsl` auf XSLT `1.0`, 1-basiertes `substring(sitemap:lastmod,1,10)` und unterverzeichnis-sicheren Zurück-Link korrigiert

## [1.5.1] - 2026-12-09

### Geändert
- Erstveröffentlichung als öffentliches GitHub-Repository.
- IndexNow auf explizites Opt-in umgestellt (standardmäßig deaktiviert).
- 404-Protokoll komplett ohne IP-Speicherung und ohne pro-Pfad-Transients umgesetzt (DSGVO- und DB-Schutz).
- `/llms.txt` respektiert `blog_public = 0` und schließt passwortgeschützte Seiten aus.
- REST-API-`sanitize_callback` für alle 12 `_lean_seo_*`-Post-Meta-Felder ergänzt.
- DOM-XSS-Risiko in der Medienvorschau (`admin.js`) behoben.
- Weiterleitungs-Trefferzähler gedrosselt (max. 1 Write pro Minute/Regel) und optional abschaltbar gemacht; 3-Hop-Loop-Schutz und Statuscode-Allowlist ergänzt.
- `uninstall.php` um Multisite-Unterstützung, `$wpdb->esc_like()` und optionale Post-Meta-Löschung erweitert.
- Body-Font im Admin-Backend von Geist auf Instrument Sans umgestellt.
- CSS-Klassen und Code-Präfixe durchgängig auf `lean-seo-*` vereinheitlicht.
- `Settings.php` in Controller, `SettingsSanitizer` und 7 Tab-Views aufgeteilt.
