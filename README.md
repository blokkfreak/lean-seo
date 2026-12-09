# Lean SEO

Schlankes, performantes On-Page- und technisches SEO-Plugin für WordPress — ohne Ballast, ohne KI-Module und ohne Pflicht-Cloud-Dienste.

- **Version:** 1.5.1
- **Voraussetzungen:** WordPress 6.0+, PHP 8.0+
- **Lizenz:** GPL-2.0-or-later
- **Autor:** [CaroMate.](https://caromate.de/)

---

## Funktionsumfang

- **Meta-Daten & SERP-Vorschau:** Titel- und Beschreibungsverwaltung mit Platzhaltern (`%title%`, `%sep%`, `%sitename%`, `%sitedesc%`, `%excerpt%`, `%primary_category%`, `%category%`, `%date%`, `%modified%`, `%year%`, `%month%`, `%author%`, `%customfield(name)%`), Live-Pixelbreitenmessung (Desktop/Mobil), Robots-Steuerung und Canonical-URLs.
- **Editor-Integration:** Native Gutenberg-Seitenleiste, Classic-Editor-Metabox, SEO-Status-Spalte und Quick-Edit in Beitragslisten.
- **OpenGraph:** Automatische OpenGraph-Tags mit Fallback-Kette (Beitrags-OG → Beitragsbild → Standardbild → Website-Icon).
- **Schema.org JSON-LD `@graph`:** `WebSite` (inkl. `SearchAction`), `Organization` / `LocalBusiness` / `LodgingBusiness` / `VacationRental` (inkl. Google-Rich-Results-Felder für Ferienunterkünfte), `BreadcrumbList` und `BlogPosting`.
- **XML-Sitemap:** Transient-gecachte Sitemap unter `/sitemap_index.xml` inkl. `<image:image>`-Tags, XSL-Stylesheet und Ausschluss von `noindex`- und passwortgeschützten Inhalten.
- **Weiterleitungen & 404-Protokoll:** Automatische 301-Weiterleitungen bei Slug-Änderungen, Schleifen- und Kettenschutz sowie ein datenschutzfreundliches 404-Protokoll (ohne IP-Speicherung, auf 50 Einträge begrenzt).
- **Bilder-SEO & Core Web Vitals:** Automatisches Ergänzen fehlender `alt`-/`title`-Attribute, LCP-Priorisierung (`fetchpriority="high"`, `loading="eager"`) und Lazy-Loading für Folge-Bilder.
- **Links, Crawl-Schutz & Head-Cleanup:** Steuerung externer Links (`target="_blank"`, `noopener noreferrer`, optional `nofollow` mit Whitelist), 301-Abschaltung von Autoren-/Datumsarchiven, Bereinigung unnötiger `wp_head`-Tags.
- **Robots, `llms.txt` & IndexNow (Opt-in):** Virtuelle `robots.txt`, automatisch generierte `/llms.txt` (Markdown) und optionales IndexNow-Protokoll.
- **Barrierefreiheit (WCAG / BFSG):** Live-A11y-Checkliste im Editor, Theme-Prüfung auf `outline: none`, optionaler `:focus-visible`-Fallback und Mediathek-Scanner zum direkten Nachpflegen fehlender Alt-Texte.

---

## Installation

1. Neuestes Release-ZIP herunterladen oder dieses Repository in `wp-content/plugins/lean-seo/` ablegen.
2. Plugin im WordPress-Backend unter **Plugins** aktivieren.
3. Einstellungen unter **Lean SEO** konfigurieren.

Das Plugin benötigt weder Composer noch npm/Node.js.

---

## Shortcodes & Template-Tags

| Funktion | Shortcode | PHP Template-Tag |
| --- | --- | --- |
| Breadcrumbs | `[lean_seo_breadcrumbs]` | `LeanSEO\lean_seo_breadcrumbs()` / `LeanSEO\get_lean_seo_breadcrumbs()` |
| NAP-Block (Name, Adresse, Telefon) | `[lean_seo_nap format="block"]` | `LeanSEO\Frontend\lean_seo_nap()` |
| Google-Bewertungs-Button | `[lean_seo_review_button]` | `LeanSEO\Frontend\lean_seo_review_button()` |

## Entwickler-Hooks

- `lean_seo/loaded` (Action) — feuert nach vollständiger Initialisierung aller Module.
- `lean_seo/schema/graph` (Filter) — filtert das gesamte JSON-LD `@graph`-Array vor der Ausgabe.
- `lean_seo/schema/organization` (Filter) — filtert den `Organization`/`LocalBusiness`/`VacationRental`-Knoten.
- `lean_seo/sitemap/post_types` (Filter) — steuert die Beitragstypen in der XML-Sitemap.

---

## Datenschutz & externe Dienste

- **Standardmäßig keine externen Verbindungen:** Alle Schriften (`Instrument Sans`, `Kode Mono`) werden lokal ausgeliefert. Das 404-Protokoll speichert keine IP-Adressen.
- **Optionales IndexNow (Opt-in):** Nur wenn unter **Lean SEO → Robots, KI & IndexNow** explizit aktiviert, übermittelt das Plugin veröffentlichte/aktualisierte URLs sowie die Verifizierungsdatei-URL an `https://api.indexnow.org/indexnow`. Details: [indexnow.org/terms](https://www.indexnow.org/terms) · [Datenschutz (Microsoft)](https://privacy.microsoft.com/privacystatement).

---

## Lizenzen

- Plugin-Code: [GPL-2.0-or-later](LICENSE)
- Mitgelieferte Schriften (`Instrument Sans`, `Kode Mono`): [SIL Open Font License 1.1](assets/fonts/OFL-LICENSE.txt)
