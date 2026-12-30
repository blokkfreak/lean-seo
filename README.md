# Lean SEO

[![Release](https://img.shields.io/github/v/release/blokkfreak/lean-seo?style=flat&label=Version&color=0B5A34&labelColor=1F2937)](https://github.com/blokkfreak/lean-seo/releases/latest)
![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-334155?style=flat&labelColor=1F2937)
![PHP](https://img.shields.io/badge/PHP-8.0%2B-334155?style=flat&labelColor=1F2937)
[![Lizenz](https://img.shields.io/badge/Lizenz-GPL--2.0-334155?style=flat&labelColor=1F2937)](LICENSE)

Schlankes, performantes On-Page- und technisches SEO-Plugin für WordPress, ohne Ballast, ohne KI-Module und ohne Pflicht-Cloud-Dienste. Entwickelt von [CaroMate.](https://caromate.de/)

## Funktionsumfang

- Titel- und Beschreibungsverwaltung mit Platzhaltern (`%title%`, `%sep%`, `%sitename%`, `%sitedesc%`, `%excerpt%`, `%primary_category%`, `%category%`, `%date%`, `%modified%`, `%year%`, `%month%`, `%author%`, `%customfield(name)%`), Live-Pixelbreitenmessung (Desktop/Mobil), Robots-Steuerung und Canonical-URLs
- Native Gutenberg-Seitenleiste, Classic-Editor-Metabox, SEO-Status-Spalte und Quick-Edit in Beitragslisten
- Automatische OpenGraph-Tags mit Fallback-Kette (Beitrags-OG → Beitragsbild → Standardbild → Website-Icon)
- Schema.org JSON-LD `@graph` mit `WebSite` (inkl. `SearchAction`), `Organization`, `LocalBusiness`, `LodgingBusiness`, `VacationRental` (inkl. Google-Rich-Results-Felder für Ferienunterkünfte), `BreadcrumbList` und `BlogPosting`
- Transient-gecachte XML-Sitemap unter `/sitemap_index.xml` inkl. `<image:image>`-Tags, XSL-Stylesheet und Ausschluss von `noindex`- und passwortgeschützten Inhalten
- Automatische 301-Weiterleitungen bei Slug-Änderungen, Schleifen- und Kettenschutz sowie datenschutzfreundliches 404-Protokoll (ohne IP-Speicherung, max. 50 Einträge, automatische Löschung nach 30 Tagen)
- Automatisches Ergänzen fehlender `alt`- und `title`-Attribute an Bildern, LCP-Priorisierung (`fetchpriority="high"`, `loading="eager"`) und Lazy-Loading für Folge-Bilder
- Steuerung externer Links (`target="_blank"`, `noopener noreferrer`, optional `nofollow` mit Whitelist), 301-Abschaltung von Autoren- und Datumsarchiven sowie Bereinigung unnötiger `wp_head`-Tags
- Virtuelle `robots.txt`, automatisch generierte `/llms.txt` (Markdown) und optionales IndexNow-Protokoll per Opt-in
- Barrierefreiheits-Checkliste (WCAG / BFSG) im Editor, Theme-Prüfung auf `outline: none`, optionaler `:focus-visible`-Fallback und Mediathek-Scanner für fehlende Alt-Texte

## Installation

1. Neuestes [Release-ZIP](https://github.com/blokkfreak/lean-seo/releases/latest) herunterladen oder dieses Repository in `wp-content/plugins/lean-seo/` ablegen
2. Plugin im WordPress-Backend unter **Plugins** aktivieren
3. Einstellungen unter **Lean SEO** konfigurieren

Das Plugin benötigt im Betrieb weder Composer noch npm/Node.js (Composer und `phpcs` in `composer.json` dienen ausschließlich Entwicklung und CI).

## Shortcodes & Template-Tags

| Funktion | Shortcode | PHP Template-Tag |
| --- | --- | --- |
| Breadcrumbs | `[lean_seo_breadcrumbs]` | `LeanSEO\lean_seo_breadcrumbs()` / `LeanSEO\get_lean_seo_breadcrumbs()` |
| NAP-Block (Name, Adresse, Telefon) | `[lean_seo_nap format="block"]` | `LeanSEO\Frontend\lean_seo_nap()` |
| Google-Bewertungs-Button | `[lean_seo_review_button]` | `LeanSEO\Frontend\lean_seo_review_button()` |

## Entwickler-Hooks

- `lean_seo/loaded` (Action) wird nach dem Laden aller Module ausgeführt
- `lean_seo/schema/graph` (Filter) passt das JSON-LD `@graph`-Array vor der Ausgabe an
- `lean_seo/schema/organization` (Filter) passt den `Organization`-, `LocalBusiness`- oder `VacationRental`-Knoten an
- `lean_seo/sitemap/post_types` (Filter) steuert die Beitragstypen in der XML-Sitemap
- `lean_seo/variable_replacer/allow_custom_field` (Filter) schränkt `%customfield(name)%` auf freigegebene, nicht-geschützte Meta-Keys ein

## Datenschutz & externe Dienste

- Für die Update-Prüfung ruft das Plugin im WordPress-Backend (sowie per WP-Cron oder WP-CLI) regelmäßig die statische Datei `https://github.com/blokkfreak/lean-seo/releases/latest/download/update.json` über GitHub Releases ab (12 Stunden Transient-Cache, ohne GitHub-API-Aufruf, ohne Token, ohne Übermittlung von Besucher- oder Website-Daten)
- Im Frontend werden standardmäßig keine externen Verbindungen aufgebaut; alle Schriften (`Instrument Sans`, `Kode Mono`) werden lokal ausgeliefert
- Keine IP-Speicherung im 404-Protokoll, Referrer werden ohne Query-Parameter gespeichert und nach 30 Tagen automatisch gelöscht
- IndexNow ist standardmäßig deaktiviert und sendet erst nach explizitem Opt-in unter **Lean SEO → Robots, KI & IndexNow** veröffentlichte URLs samt Verifizierungsdatei-URL an `https://api.indexnow.org/indexnow` ([Nutzungsbedingungen](https://www.indexnow.org/terms) · [Datenschutz (Microsoft)](https://privacy.microsoft.com/privacystatement))

## Lizenzen

- Plugin-Code: [GPL-2.0-or-later](LICENSE)
- Mitgelieferte Schriften (`Instrument Sans`, `Kode Mono`): [SIL Open Font License 1.1](assets/fonts/OFL-LICENSE.txt)
