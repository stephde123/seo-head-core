# SEO Head Core

Kleines WordPress-Plugin für [seo-head.de](https://www.seo-head.de/).

- räumt den `<head>` auf (RSD, WLW, Shortlink, Generator, X-Pingback)
- `sizes` für Bilder in der Inhaltsbreite
- Inhaltsverzeichnis ab drei H2
- Shortcodes `[sh_reading_time]`, `[sh_related]`, `[sh_date]`
- IndexNow beim Veröffentlichen (Key in der Option `shc_indexnow_key`)
- KI-Bot-Checker: `[sh_ki_check]` und `GET /wp-json/seohead/v1/ki-check?domain=…`
- Bildgrößen-Check als Bookmarklet: `[sh_bildcheck]`, Code in `assets/bildcheck.js`
- Link-Check als Bookmarklet: `[sh_linkcheck]`, Code in `assets/linkcheck.js`. Markiert Links nach nofollow, ugc und sponsored
- Person-Schema für Yoast um `sameAs` ergänzen (Option `shc_person_sameas`)

Läuft mit einem Block-Theme und Yoast SEO. Nicht für den allgemeinen Einsatz gebaut, aber vielleicht nützlich als Vorlage.

Lizenz: GPL-2.0-or-later
