# hole-in-one.reisen

Golfreise-Magazin (Luxus-Golfreisen): Destinationen, Resortprofile, Magazin, Partnerangebote und Werbeplätze.
SilverStripe 6.3 · Elemental · `youwilllikeit/silverstripe-elements` 2.x · Bootstrap 5.3 (SCSS) · Vite · nur Deutsch.

## Installation

```bash
composer install
composer vendor-expose
composer build-assets            # npm ci && npm run build → app/client/dist
cp .env.example .env              # Datenbank, Admin, MAILER_DSN eintragen
vendor/bin/sake db:build --flush
vendor/bin/sake tasks:seed-site   # Seiten, Blöcke, 15 Destinationen, 8 Artikel, Werbeplätze, Weiterleitungen
```

Der Seed ist wiederholbar. Feste Seiten behalten ihre Blöcke (`--reset-blocks` baut sie neu);
Destinationen und Artikel werden aus `app/content/**` jedes Mal neu eingelesen – Änderungen an diesen Inhalten
deshalb im JSON pflegen oder den Seed danach nicht mehr laufen lassen.

Entwicklung: `npm run dev` (Vite auf Port 5173, DDEV-kompatibel).

## Neue Inhalte importieren

Neue Destinationen, Resorts und Artikel kommen als JSON (Format: `docs/content-format.md`), z. B. aus dem
Claude-Skill „golf-content-ingest“:

```bash
vendor/bin/sake tasks:import-content --file=app/content/inbox/neue-destination.json   # Entwurf
vendor/bin/sake tasks:import-content --dir=app/content/inbox --publish
```

## Struktur

| Bereich | Umsetzung |
|---|---|
| Destinationen | `App\Pages\DestinationHolderPage` (/destinationen, Filter Region + Reisemonat per GET) → `DestinationPage` (Fakten, Plätze, Reisezeit-Grafik, Blöcke, Angebote) → `ResortPage` |
| Magazin | silverstripe/blog unter /magazin (Kategorien: Reiseplanung, Plätze & Rankings, Golfwissen); `BlogPostExtension`: Inhaltsverzeichnis, Lesezeit, Werbeplatz zwischen den Abschnitten |
| Werbung | CMS › **Werbung**: `AdSlot` je Platzierung (leaderboard, incontent, sidebar, rectangle) – Direktkampagne mit Laufzeit oder AdSense; `Offer` = Affiliate-/Partnerangebote |
| Blöcke | Modul-Elemente (Hero, TextMedia, FeatureGrid, Faq, CTA) + `ElementDestinationGrid`, `ElementArticleTeasers`, `ElementOffers`, `ElementAdSlot`, `ElementForm` |
| SEO | Meta-Felder, Canonical, OG, `wilr/silverstripe-googlesitemaps`, JSON-LD über schema-manager (Organization, WebSite, WebPage, Breadcrumb, TouristDestination + GolfCourse, BlogPosting, FAQPage), `/robots.txt` (nur live indexierbar) |

## Werbung einrichten

1. **Direktkampagne** (Reiseagentur, Resort): Werbung › Werbeplätze › Platzierung öffnen, Banner (Desktop + mobil),
   Alternativtext, Werbekunde, Ziel-Link und Laufzeit eintragen. Bis dahin läuft die Eigenwerbung „Werben auf Hole in One“.
2. **AdSense**: Konto freischalten lassen (Impressum und Datenschutz müssen online sein), im AdSense-Konto unter
   „Datenschutz & Mitteilungen“ die DSGVO-Einwilligung (Google-zertifiziertes CMP, TCF) aktivieren, dann
   Einstellungen › Werbung › Publisher-ID eintragen und je Platzierung die Anzeigenblock-ID. Modus „Automatisch“
   zeigt AdSense nur, wenn keine Direktkampagne läuft. Das AdSense-Skript lädt erst nach dem Seitenaufbau.
3. **Affiliate-Angebote**: Werbung › Angebote: Anbieter, Titel, Leistungen, Preis ab, Bild, Partnerlink, Destinationen,
   „Aktiv“. Die drei Beispiel-Angebote sind inaktiv, bis ein Partnerlink eingetragen ist.
4. `ads.txt`: Nach AdSense-Freigabe die Zeile von Google als `public/ads.txt` hinterlegen.

## Go-live-Checkliste

- [ ] `.env`: `SS_ENVIRONMENT_TYPE="live"`, Datenbank, `MAILER_DSN`, `SS_SEND_ALL_EMAILS_FROM`
- [ ] Admin-Passwort ändern, Redakteurs-Konten anlegen
- [ ] **Impressum** und **Datenschutz** ausfüllen (Entwürfe; z. B. per jurafox-Skript) und veröffentlichen
- [ ] Bilder mit Nutzungsrecht für Destinationen, Artikel und Hero hochladen (Bildquelle-Feld ausfüllen)
- [ ] Fakten (Plätze, Zugangsregeln) vor Veröffentlichung stichprobenartig prüfen
- [ ] Werbung: Direktkampagnen / AdSense / Partnerlinks wie oben
- [ ] Google Search Console: Domain bestätigen, `/sitemap.xml` einreichen
- [ ] Weiterleitungen der alten URLs testen (z. B. `/golfatlas/deutschland/bayern` → `/destinationen/deutschland`)
- [ ] Lighthouse und axe auf dem Live-System prüfen
