# Changelog

Alle nennenswerten Änderungen an diesem Projekt werden hier dokumentiert.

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
