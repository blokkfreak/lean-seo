=== Lean SEO ===
Contributors: blokkfreak
Tags: seo, schema, sitemap, redirects, opengraph
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 8.0
Stable tag: 1.5.4
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Schlankes, performantes On-Page- und technisches SEO für WordPress ohne Ballast, ohne KI-Module und ohne Pflicht-Cloud-Dienste.

== Description ==

Lean SEO deckt technisches und On-Page-SEO für WordPress ohne externe Abhängigkeiten und ohne unnötigen Funktionsballast ab.

**Funktionen im Überblick:**

* **Meta-Titel, Beschreibungen & Robots:** Platzhalter-Variablen, Live-SERP-Vorschau (Desktop & Mobil), Pixelbreiten-Messung, Canonical-URLs und vollständige Robots-Steuerung.
* **Gutenberg & Classic Editor:** Native Editor-Seitenleiste, Metabox mit Onpage- und A11y-Checkliste sowie Quick-Edit in den Beitragslisten.
* **OpenGraph:** Automatische Vorschaudaten für Messenger und soziale Netzwerke mit mehrstufiger Fallback-Kette.
* **Schema.org JSON-LD @graph:** WebSite, Organization, LocalBusiness, LodgingBusiness, VacationRental (inkl. Google-Rich-Results-Feldern für Ferienunterkünfte), BreadcrumbList und BlogPosting.
* **XML-Sitemap:** Transient-gecachte Sitemap unter `/sitemap_index.xml` inkl. Bilder-Sitemap und XSL-Stylesheet.
* **Weiterleitungen & 404-Protokoll:** Automatische 301-Weiterleitungen bei Slug-Änderungen, Schleifen-/Kettenschutz und datenschutzfreundliches 404-Protokoll ohne IP-Speicherung.
* **Bilder-SEO & Core Web Vitals:** Automatische Alt-/Title-Fallbacks und LCP-Priorisierung (`fetchpriority="high"`).
* **Robots, llms.txt & optionales IndexNow:** Virtuelle `robots.txt`, automatische `/llms.txt` (Markdown) und IndexNow per Opt-in.
* **Barrierefreiheit (WCAG / BFSG):** Live-Prüfung im Editor, Theme-Fokusring-Check und Alt-Text-Scanner für die Mediathek.

= External services =

Im Frontend stellt dieses Plugin standardmäßig **keine** Verbindungen zu externen Servern her.

Für automatische Updates direkt im WordPress-Backend führt das Plugin regelmäßig einen Versionsabgleich gegen GitHub Releases durch:

* **Dienst:** GitHub Releases (`https://github.com/blokkfreak/lean-seo/releases/latest/download/update.json`)
* **Zweck:** Prüfung auf neue Plugin-Versionen sowie Anzeige von Versionsdetails und Changelog im WordPress-Backend (12 Stunden per Transient gecacht, ohne GitHub-API-Aufrufe und ohne API-Token).
* **Übermittelte Daten:** Nur die technisch notwendige HTTPS-Abfrage durch den Webserver (ohne Besucherdaten, ohne Plugin-Telemetrie und ohne Website-Daten).
* **Datenschutzhinweise (GitHub):** https://docs.github.com/de/site-policy/privacy-policies/github-general-privacy-statement

Optional kann unter **Lean SEO -> Robots, KI & IndexNow** das **IndexNow-Protokoll** per Opt-in aktiviert werden:

* **Dienst:** IndexNow API (`https://api.indexnow.org/indexnow`)
* **Zweck:** Sofortige Benachrichtigung teilnehmender Suchmaschinen (Bing, Yandex, Seznam, Naver) bei neuen oder aktualisierten Inhalten.
* **Übermittelte Daten:** Domain (`host`), lokal generierter 32-stelliger Verifizierungsschlüssel (`key`, `keyLocation`) sowie die betroffenen öffentlichen Beitrags-URLs (`urlList`). Es werden keine personenbezogenen Besucherdaten übertragen.
* **Nutzungsbedingungen:** https://www.indexnow.org/terms
* **Datenschutzhinweise (Microsoft):** https://privacy.microsoft.com/privacystatement

== Installation ==

1. Plugin-Ordner `lean-seo` in `/wp-content/plugins/` hochladen oder über **Plugins -> Installieren** als ZIP installieren.
2. Plugin im WordPress-Backend aktivieren.
3. Einstellungen unter **Lean SEO** vornehmen.

== Frequently Asked Questions ==

= Werden externe Fonts oder Skripte geladen? =

Nein. Alle verwendeten Schriften (Instrument Sans, Kode Mono) und Skripte werden lokal aus dem Plugin-Verzeichnis geladen.

= Werden beim Deinstallieren meine SEO-Daten gelöscht? =

Plugin-Optionen, Transients und Rewrite-Regeln werden bei der Deinstallation automatisch entfernt. Beitragsbezogene SEO-Daten (Titel, Beschreibungen, Robots-Einstellungen) bleiben standardmäßig erhalten und werden nur gelöscht, wenn die Option „Alle SEO-Beitragsdaten bei Deinstallation löschen“ aktiviert ist.

== Changelog ==

= 1.5.4 =
* Selbstgehosteter Plugin-Updater über statische `update.json` von GitHub Releases (ohne GitHub-API-Calls, ohne Dritt-Libraries, 12 Stunden Cache, Download-Host-Allowlist)
* Release-Workflow erweitert: Versionsabgleich (Tag, Header, Konstante, `readme.txt`), automatische `update.json`-Erzeugung und WPCS-/PHPCompatibility-Gate
* Sicherheits- und Funktionsfixes: Passwortschutz-Checks in Meta-Description, OpenGraph, `VariableReplacer` und IndexNow; öffentliche REST-Ausgabe von `_lean_seo_*`-Metafeldern entfernt; `%XX`-Kodierung in Redirects und 404 erhalten; Admin-Aktionen auf POST umgestellt; Double-Escaping und `/llms.txt`-Reintext korrigiert; Term-Meta-Bereinigung bei Deinstallation
* Vollständiger Umbau auf WordPress Coding Standards (`class-*.php` / `trait-*.php`, einheitliches `@package CaroMate\LeanSEO`, 0 PHPCS-Fehler/Warnungen) und CI-Workflow für PHP 8.0, 8.2 und 8.4

= 1.5.3 =
* Tab-Navigation auf der Einstellungsseite repariert: `admin.js` fängt Klicks nur noch für Hash-Tabs in der Beitrags-Metabox ab

= 1.5.2 =
* 301-Weiterleitung von `/sitemap.xml` und `/wp-sitemap.xml` auf `/sitemap_index.xml` ergänzt
* 301-Weiterleitung für Sitemap-Aufrufe über nicht-kanonische Hosts (z. B. `www` vs. non-`www`) ergänzt
* Veraltetes `<image:title>` aus der Bild-Sitemap entfernt und protokollrelative Bild-URLs (`//...`) sauber aufgelöst
* XSL-Stylesheet auf XSLT 1.0, 1-basiertes `substring()` und unterverzeichnis-sicheren Index-Link korrigiert

= 1.5.1 =
* Erstveröffentlichung auf GitHub.
* IndexNow auf explizites Opt-in (Standard: deaktiviert) umgestellt.
* 404-Protokoll ohne IP-Speicherung und ohne dynamische pro-Pfad-Transients.
* Sicherheits- und Datenschutz-Härtung (REST-Meta-Sanitization, DOM-XSS-Fix, `/llms.txt`-Sichtbarkeitsprüfung, Multisite-Uninstall).
* Admin-UI-Schriftart auf Instrument Sans umgestellt und CSS-Präfixe auf `lean-seo-*` vereinheitlicht.
* Einstellungsseite modularisiert (`Settings`, `SettingsSanitizer`, Tab-Views).
