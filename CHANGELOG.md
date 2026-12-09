# Changelog

Alle nennenswerten Änderungen an diesem Projekt werden hier dokumentiert.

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
