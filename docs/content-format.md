# Content-Format (JSON) – Destinationen, Resorts, Magazinartikel

Neue Inhalte für hole-in-one.reisen entstehen als JSON-Dateien (z. B. mit dem Claude-Skill **golf-content-ingest**)
und werden mit dem Import-Task ins CMS übernommen:

```bash
vendor/bin/sake tasks:import-content --file=app/content/inbox/algarve.json            # als Entwurf
vendor/bin/sake tasks:import-content --dir=app/content/inbox --publish                # alle, veröffentlicht
```

- Abgleich über `slug` (+ übergeordnete Seite): vorhandene Seiten werden aktualisiert, ihre Plätze und Blöcke
  (Abschnitte, FAQ) ersetzt. Reihenfolge im Ordner: Destinationen → Resorts → Artikel.
- Ohne `--publish` bleibt alles Entwurf: im CMS prüfen, dann veröffentlichen.
- Bilder: Datei nach `app/content/images/` legen und im JSON per `image.file` referenzieren. Nur Bilder mit
  Nutzungsrecht (eigene, Pressebereich mit Freigabe, Unsplash/Pexels). `credit` ist Pflicht.
- Die Seed-Inhalte (15 Destinationen, 8 Artikel) liegen in `app/content/destinations` und `app/content/articles`
  und werden bei jedem `tasks:seed-site` neu eingelesen.

## Gemeinsame Pflichtfelder

| Feld | Regel |
|---|---|
| `type` | `destination` · `resort` · `article` |
| `slug` | URL-Segment, nur `a-z 0-9 -` |
| `title` | Seitentitel (H1) |
| `metaTitle` | ≤ 60 Zeichen, Haupt-Keyword vorne |
| `metaDescription` | 120–160 Zeichen |
| `sources` | Liste `{ "title", "url" }` – Primärquellen der Fakten |
| `factsCheckedAt` | `YYYY-MM-DD` (nicht bei Artikeln) |

HTML-Felder (`intro`, `sections[].html`, `body`) erlauben `p, h2, h3, ul/ol/li, strong, em, a, table, blockquote`
und `ul.list-check` (Häkchen-Liste). Interne Links als Pfad (`/destinationen/algarve`).

## `destination`

```json
{
  "type": "destination", "slug": "algarve", "title": "Algarve", "menuTitle": "Algarve",
  "country": "Portugal", "region": "europe", "sort": 1, "featured": false,
  "metaTitle": "…", "metaDescription": "…",
  "teaser": "max. 200 Zeichen, steht auf den Karten",
  "facts": { "bestTime": "Feb – Mai, Sep – Nov", "flight": "ca. 3 Std. ab Frankfurt nach Faro",
             "climate": "Winter tagsüber 15 – 18 °C", "character": "Klippen, Pinien, Parkland" },
  "months": { "ideal": [2,3,4,5,9,10,11], "good": [1,12], "hot": [6,7,8], "rainy": [], "cool": [], "closed": [] },
  "intro": "<p>…</p>",
  "courses": [ { "name": "…", "holes": 18, "par": 72, "architect": "…", "location": "…", "text": "1–2 Sätze", "website": "https://…" } ],
  "sections": [ { "title": "Wo übernachten?", "html": "<p>…</p>" } ],
  "faq": [ ["Frage?", "Antwort."] ],
  "image": { "file": "algarve.jpg", "alt": "…", "credit": "Foto: … (Lizenz)" },
  "sources": [ { "title": "…", "url": "https://…" } ],
  "factsCheckedAt": "2026-12-17"
}
```

`region`: `europe` · `africa` (Afrika & Indischer Ozean) · `asia` (Asien & Orient) · `americas` · `oceania`.
`months`: nicht genannte Monate gelten als „gut“. `par` nur, wenn aus einer Quelle belegt (sonst weglassen).
`featured: true` = „Destination des Monats“ im Startseiten-Hero (nur eine).

## `resort`

```json
{
  "type": "resort", "slug": "monte-rei", "destination": "algarve",
  "title": "…", "metaTitle": "…", "metaDescription": "…",
  "teaser": "…", "location": "Vila Nova de Cacela, Ost-Algarve", "website": "https://…", "hotelStars": 0,
  "highlights": ["…", "…"], "intro": "<p>…</p>",
  "courses": [ … wie oben … ], "sections": [], "faq": [],
  "image": null, "sources": [ … ], "factsCheckedAt": "2026-12-17"
}
```

Die Destination (`destination` = ihr slug) muss existieren. Plätze der Destination mit gleichem Namen verlinken
danach mit „Profil“ auf das Resort. Beispiel: `docs/examples/resort-monte-rei.json`.

## `article`

```json
{
  "type": "article", "slug": "linksgolf-erklaert", "title": "…",
  "category": "Reiseplanung | Plätze & Rankings | Golfwissen", "date": "2026-12-12",
  "relatedDestination": "schottland",
  "metaTitle": "…", "metaDescription": "…",
  "summary": "1–2 Sätze, Vorspann und Kartentext",
  "body": "<p>…</p><h2>…</h2><p>…</p>",
  "image": { "file": "…", "alt": "…", "credit": "…" },
  "sources": []
}
```

Ab drei `<h2>` erscheint ein Inhaltsverzeichnis; der Werbeplatz „Im Text“ steht vor der zweiten `<h2>`.
Empfohlene Länge: 800–1.500 Wörter.

## Redaktionelle Regeln

- Nur eigene Texte. Fremde Artikel (z. B. andere Golfmagazine) dienen höchstens als Themenidee, nie als Textvorlage.
- Fakten (Löcher, Par, Architekt, Eröffnungsjahr, Turniere) nur aus Primärquellen; im Zweifel weglassen.
- Keine erfundenen Zahlen, Bewertungen, Preise oder Zitate. Preise und Gebühren nur mit Stand-Datum.
- Keine Bewertungs-/Sterne-Markup (kein Review-Schema).
