<?php

declare(strict_types=1);

namespace App\Seed;

use App\Elements\ElementAdSlot;
use App\Elements\ElementArticleTeasers;
use App\Elements\ElementDestinationGrid;
use App\Elements\ElementOffers;
use App\Pages\ContactPage;
use App\Pages\DestinationHolderPage;
use App\Pages\HomePage;
use App\Pages\LegalPage;
use DNADesign\ElementalUserForms\Model\ElementForm;
use Page;
use SilverStripe\Blog\Model\Blog;
use SilverStripe\UserForms\Model\EditableFormField\EditableCheckbox;
use SilverStripe\UserForms\Model\EditableFormField\EditableDropdown;
use SilverStripe\UserForms\Model\EditableFormField\EditableEmailField;
use SilverStripe\UserForms\Model\EditableFormField\EditableTextField;
use YouWillLikeIT\Elements\Elements\ElementCallToAction;
use YouWillLikeIT\Elements\Elements\ElementFeatureGrid;
use YouWillLikeIT\Elements\Elements\ElementHero;
use YouWillLikeIT\Elements\Elements\ElementTextMedia;

/**
 * Seed content of hole-in-one.reisen: settings, page tree, blocks, forms, ad placements, offers, redirects.
 * Destinations and magazine articles come from app/content/** (ContentImporter).
 */
final class SiteContent
{
    /**
     * @return array{fields: array<string, mixed>, schema: array<string, string>}
     */
    public static function siteConfig(): array
    {
        return [
            'fields' => [
                'Title' => 'Hole in One',
                'Tagline' => 'Luxus-Golfreisen',
                'LegalName' => 'You Will Like IT',
                'Street' => 'Gustav-Radbruch-Str. 72',
                'PostalCode' => '28329',
                'City' => 'Bremen',
                'Phone' => '+49 176 56 707 355',
                'Email' => 'info@youwilllikeit.eu',
                'FooterText' => 'Unabhängiges Online-Magazin für Golfreisen: Destinationen, Plätze und Golfhotels weltweit.',
                'AffiliateNote' => '* Werbelink: Bei einer Buchung über diesen Link erhalten wir eine Provision. Für Sie ändert sich der Preis nicht.',
                'AdSensePublisherID' => '',
            ],
            'schema' => [
                'SchemaOrganisationName' => 'Hole in One',
                'SchemaOrganisationLegalName' => 'You Will Like IT',
                'SchemaOrganisationEmail' => 'info@youwilllikeit.eu',
                'SchemaOrganisationPhone' => '+49 176 56 707 355',
                'SchemaOrganisationStreetAddress' => 'Gustav-Radbruch-Str. 72',
                'SchemaOrganisationLocality' => 'Bremen',
                'SchemaOrganisationPostalCode' => '28329',
                'SchemaOrganisationCountry' => 'DE',
            ],
        ];
    }

    /**
     * Page tree in order. Keys are referenced by blocks, links and redirects.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function pages(): array
    {
        return [
            'home' => [
                'class' => HomePage::class, 'segment' => 'home', 'sort' => 1,
                'fields' => [
                    'Title' => 'Startseite', 'MenuTitle' => 'Start', 'ShowInMenus' => false,
                    'MetaTitle' => 'Luxus-Golfreisen: Destinationen, Plätze & Golfhotels',
                    'MetaDescription' => 'Luxus-Golfreisen planen: Destinationen weltweit, die besten Golfplätze, beste Reisezeit und Golfhotels – unabhängig recherchiert vom Magazin Hole in One.',
                ],
            ],
            'destinationen' => [
                'class' => DestinationHolderPage::class, 'segment' => 'destinationen', 'sort' => 2,
                'fields' => [
                    'Title' => 'Destinationen',
                    'MetaTitle' => 'Golfreiseziele weltweit: 15 Destinationen im Überblick',
                    'MetaDescription' => 'Golfreiseziele für jede Jahreszeit: Algarve, Schottland, Mauritius, Dubai und mehr – mit den besten Plätzen, Reisezeit und Anreise. Nach Region und Monat filtern.',
                ],
            ],
            'magazin' => [
                'class' => Blog::class, 'segment' => 'magazin', 'sort' => 3,
                'fields' => [
                    'Title' => 'Magazin',
                    'Lead' => 'Reiseplanung, Platzporträts und Golfwissen – damit Ihre nächste Golfreise so gut wird wie der Platz, auf dem sie endet.',
                    'Content' => '',
                    'PostsPerPage' => 12,
                    'MetaTitle' => 'Golfreise-Magazin: Tipps, Plätze & Reisezeiten',
                    'MetaDescription' => 'Das Golfreise-Magazin von Hole in One: Checklisten zur Reiseplanung, beste Reisezeiten, Linksgolf, Golfhotels mit eigenem Platz und außergewöhnliche Plätze.',
                ],
            ],
            'angebote' => [
                'class' => Page::class, 'segment' => 'angebote', 'sort' => 4,
                'fields' => [
                    'Title' => 'Reiseangebote', 'MenuTitle' => 'Reiseangebote',
                    'MetaTitle' => 'Golfreise-Angebote unserer Partner',
                    'MetaDescription' => 'Golfreise-Angebote und Golfpakete ausgewählter Partner: Hotel, Greenfees und Transfers – transparent als Anzeige gekennzeichnet, ohne Aufpreis für Sie.',
                ],
            ],
            'ueber-uns' => [
                'class' => Page::class, 'segment' => 'ueber-uns', 'sort' => 5,
                'fields' => [
                    'Title' => 'Über uns',
                    'MetaTitle' => 'Über Hole in One – das Magazin für Golfreisen',
                    'MetaDescription' => 'Hole in One ist ein unabhängiges Online-Magazin für Golfreisen. So recherchieren wir, so finanzieren wir uns und so kennzeichnen wir Werbung.',
                ],
            ],
            'werben' => [
                'class' => Page::class, 'segment' => 'werben', 'sort' => 6,
                'fields' => [
                    'Title' => 'Werben', 'ShowInMenus' => false,
                    'MetaTitle' => 'Werbung für Golfreisen: Werbeformate & Mediadaten',
                    'MetaDescription' => 'Werben auf Hole in One: Banner, Angebotsplatzierungen und Destination-Partnerschaften für Reiseagenturen, Golfresorts und Hotels. Mediadaten anfragen.',
                ],
            ],
            'kontakt' => [
                'class' => ContactPage::class, 'segment' => 'kontakt', 'sort' => 7,
                'fields' => [
                    'Title' => 'Kontakt', 'ShowInMenus' => false,
                    'MetaTitle' => 'Kontakt – Hole in One',
                    'MetaDescription' => 'Kontakt zur Redaktion von Hole in One: Hinweise zu Destinationen und Plätzen, Korrekturen, Kooperationen und Fragen zu Werbung auf dem Golfreise-Magazin.',
                ],
            ],
            'transparenz' => [
                'class' => LegalPage::class, 'segment' => 'transparenz', 'sort' => 8,
                'fields' => [
                    'Title' => 'Werbung & Transparenz', 'MenuTitle' => 'Werbung & Transparenz',
                    'MetaTitle' => 'Werbung & Transparenz – Hole in One',
                    'MetaDescription' => 'Wie Hole in One sich finanziert: Werbeplätze, Affiliate-Links und Partnerangebote, wie wir sie kennzeichnen und warum sie unsere Inhalte nicht beeinflussen.',
                    'Content' => self::transparency(),
                ],
            ],
            'impressum' => [
                'class' => LegalPage::class, 'segment' => 'impressum', 'sort' => 9, 'draft' => true,
                'fields' => [
                    'Title' => 'Impressum', 'NoIndex' => true,
                    'MetaDescription' => 'Impressum von Hole in One, dem Online-Magazin für Golfreisen: Anbieterkennzeichnung, Kontakt und verantwortliche Person nach § 5 DDG und § 18 MStV.',
                    'Content' => self::imprint(),
                ],
            ],
            'datenschutz' => [
                'class' => LegalPage::class, 'segment' => 'datenschutz', 'sort' => 10, 'draft' => true,
                'fields' => [
                    'Title' => 'Datenschutz', 'NoIndex' => true,
                    'MetaDescription' => 'Datenschutzerklärung von Hole in One: welche Daten beim Besuch, bei Formularen, Werbung und Affiliate-Links verarbeitet werden und welche Rechte Sie haben.',
                    'Content' => '<p><strong>[ENTWURF]</strong> Datenschutzerklärung bitte über einen Generator (z. B. jurafox, wie auf youwilllikeit.eu) erstellen und hier einbinden. Sie muss abdecken: Hosting/Server-Logs, Kontakt- und Werbeformular, Google AdSense mit Einwilligung (TCF), Affiliate-Links, eingebundene Schriften (lokal, keine Weitergabe).</p>',
                ],
            ],
        ];
    }

    /**
     * Blocks per page key → area relation → list of blocks.
     *
     * @return array<string, array<string, array<int, array<string, mixed>>>>
     */
    public static function blocks(): array
    {
        return [
            'home' => ['ElementalArea' => [
                [
                    'type' => ElementHero::class,
                    'fields' => [
                        'Variant' => 'home', 'ShowSearch' => true, 'ShowBreadcrumbs' => false,
                        'Eyebrow' => 'Das Magazin für Golfreisen der Extraklasse',
                        'Title' => 'Luxus-Golfreisen zu den schönsten Plätzen der Welt', 'TitleAccent' => 'schönsten',
                        'HeadingLevel' => 'h1',
                        'Lead' => 'Von den Klippen der Algarve bis zu den Links Schottlands: Wir stellen Destinationen, Plätze und Golfhotels vor, die eine Reise wert sind – unabhängig recherchiert, mit allem, was Sie für die Planung brauchen.',
                        'Background' => 'dark', 'Spacing' => 'none',
                    ],
                ],
                ['type' => ElementAdSlot::class, 'fields' => ['Title' => 'Werbeplatz unter dem Hero', 'Placement' => 'leaderboard', 'Spacing' => 'sm']],
                [
                    'type' => ElementDestinationGrid::class,
                    'fields' => [
                        'Eyebrow' => 'Destinationen', 'Title' => 'Wohin geht die nächste Golfreise?', 'HeadingLevel' => 'h2',
                        'Mode' => 'all', 'Limit' => 8, 'CardStyle' => 'portrait',
                    ],
                    'links' => [['page' => 'destinationen', 'text' => 'Alle Destinationen ansehen']],
                ],
                [
                    'type' => ElementArticleTeasers::class,
                    'fields' => [
                        'Eyebrow' => 'Magazin', 'Title' => 'Wissen für die Reiseplanung', 'HeadingLevel' => 'h2',
                        'Limit' => 3, 'Layout' => 'feature', 'ShowSidebarAd' => true, 'Background' => 'light',
                    ],
                    'links' => [['page' => 'magazin', 'text' => 'Alle Artikel']],
                ],
                [
                    'type' => ElementOffers::class,
                    'fields' => [
                        'Eyebrow' => 'Reiseangebote unserer Partner', 'Title' => 'Golfpakete, ausgewählt für Sie', 'HeadingLevel' => 'h2',
                        'Mode' => 'all', 'Limit' => 3,
                    ],
                ],
                [
                    'type' => ElementFeatureGrid::class,
                    'fields' => [
                        'Eyebrow' => 'Reiseplanung', 'Title' => 'In drei Schritten zur Golfreise', 'HeadingLevel' => 'h2',
                        'Intro' => 'Die meisten Golfreisen entscheiden sich an drei Fragen. Unsere Ratgeber helfen bei jeder.',
                        'Variant' => 'steps', 'Columns' => '3',
                    ],
                    'items' => [
                        ['title' => 'Reisezeit wählen', 'text' => 'Wann ist wo Golfwetter? Unser Monatsüberblick zeigt, welche Ziele im Winter, Frühjahr oder Herbst passen.', 'link' => ['article' => 'beste-reisezeit-golfurlaub', 'text' => 'Zur Reisezeit-Übersicht']],
                        ['title' => 'Destination finden', 'text' => 'Klippen, Links oder Wüstenplatz: Jede Destination mit Plätzen, Anreise und Charakter auf einen Blick.', 'link' => ['page' => 'destinationen', 'text' => 'Destinationen vergleichen']],
                        ['title' => 'Reise vorbereiten', 'text' => 'Startzeiten, Handicap-Nachweis, Golfbag im Flugzeug: die Checkliste für eine entspannte Anreise.', 'link' => ['article' => 'golfreise-planen-checkliste', 'text' => 'Zur Checkliste']],
                    ],
                ],
                [
                    'type' => ElementCallToAction::class,
                    'fields' => [
                        'Eyebrow' => 'Für Reiseagenturen & Resorts', 'Title' => 'Erreichen Sie Golfer, die ihre nächste Reise planen', 'HeadingLevel' => 'h2',
                        'Content' => 'Banner, Partnerangebote und Destination-Partnerschaften – direkt neben den passenden Inhalten.',
                        'Background' => 'none', 'Spacing' => 'md',
                    ],
                    'links' => [['page' => 'werben', 'text' => 'Werbeformate ansehen'], ['page' => 'werben', 'anchor' => 'anfrage', 'text' => 'Mediadaten anfragen']],
                ],
            ]],
            'destinationen' => ['ElementalArea' => [
                [
                    'type' => ElementHero::class,
                    'fields' => [
                        'Variant' => 'compact', 'ShowBreadcrumbs' => true,
                        'Eyebrow' => 'Golfreiseziele weltweit', 'Title' => 'Golfreiseziele für jede Jahreszeit', 'HeadingLevel' => 'h1',
                        'Lead' => 'Von Links an der Nordsee bis zu Resortplätzen am Indischen Ozean: Wählen Sie eine Weltregion oder Ihren Reisemonat – die Karten zeigen, wo dann Golfwetter ist.',
                        'Background' => 'dark', 'Spacing' => 'none',
                    ],
                ],
                [
                    'type' => ElementDestinationGrid::class,
                    'fields' => [
                        'Title' => 'Alle Destinationen', 'ShowTitle' => false, 'HeadingLevel' => 'h2',
                        'Mode' => 'all', 'ShowFilter' => true, 'AdEvery' => 6, 'CardStyle' => 'landscape', 'Spacing' => 'sm',
                    ],
                ],
            ]],
            'angebote' => ['ElementalArea' => [
                [
                    'type' => ElementHero::class,
                    'fields' => [
                        'Variant' => 'compact', 'ShowBreadcrumbs' => true,
                        'Eyebrow' => 'Partnerangebote', 'Title' => 'Golfreise-Angebote unserer Partner', 'HeadingLevel' => 'h1',
                        'Lead' => 'Golfpakete mit Hotel, Greenfees und Transfers, die zu unseren Destinationen passen. Alle Angebote sind als Anzeige gekennzeichnet.',
                        'Background' => 'dark', 'Spacing' => 'none',
                    ],
                ],
                [
                    'type' => ElementOffers::class,
                    'fields' => ['Title' => 'Aktuelle Angebote', 'HeadingLevel' => 'h2', 'Mode' => 'all', 'Limit' => 0],
                ],
                [
                    'type' => ElementTextMedia::class,
                    'fields' => [
                        'Eyebrow' => 'Transparenz', 'Title' => 'Wie diese Angebote auf die Seite kommen', 'HeadingLevel' => 'h2',
                        'Content' => '<p>Die Angebote stammen von Reiseveranstaltern und Buchungsportalen, mit denen wir zusammenarbeiten. Buchen Sie über einen Link mit Sternchen, erhalten wir eine Provision – Ihr Preis bleibt gleich.</p><p>Unsere Destinations- und Platzporträts entstehen unabhängig davon. Welche Plätze wir empfehlen, entscheidet die Redaktion, nicht ein Partner.</p>',
                        'Background' => 'light',
                    ],
                    'links' => [['page' => 'transparenz', 'text' => 'Mehr zu Werbung & Transparenz']],
                ],
            ]],
            'ueber-uns' => ['ElementalArea' => [
                [
                    'type' => ElementHero::class,
                    'fields' => [
                        'Variant' => 'compact', 'ShowBreadcrumbs' => true,
                        'Eyebrow' => 'Über uns', 'Title' => 'Ein Magazin für Golfer, die gern reisen', 'HeadingLevel' => 'h1',
                        'Lead' => 'Hole in One stellt Golfreiseziele, Plätze und Golfhotels vor – mit Fakten aus erster Hand und klar getrennter Werbung.',
                        'Background' => 'dark', 'Spacing' => 'none',
                    ],
                ],
                [
                    'type' => ElementTextMedia::class,
                    'fields' => [
                        'Title' => 'So arbeiten wir', 'HeadingLevel' => 'h2',
                        'Content' => '<p>Jede Destination und jeder Platz beruht auf Primärquellen: den Websites der Golfanlagen, der Tourismusverbände und der Fluggesellschaften. Unter jeder Platzliste steht, wann wir die Angaben zuletzt geprüft haben und woher sie stammen.</p><p>Wir schreiben unsere Texte selbst. Bewertungen oder Ranglisten anderer Magazine übernehmen wir nicht; wo wir auf eine Rangliste verweisen, nennen wir die Quelle.</p><p>Sie haben einen Fehler gefunden oder einen Platz, der hierher gehört? Schreiben Sie uns – wir prüfen jeden Hinweis.</p>',
                    ],
                    'links' => [['page' => 'kontakt', 'text' => 'Hinweis an die Redaktion']],
                ],
                [
                    'type' => ElementFeatureGrid::class,
                    'fields' => [
                        'Title' => 'Wie wir uns finanzieren', 'HeadingLevel' => 'h2', 'Variant' => 'cards', 'Columns' => '3', 'Background' => 'light',
                    ],
                    'items' => [
                        ['title' => 'Werbeplätze', 'text' => 'Banner von Reiseagenturen, Resorts oder Google AdSense. Immer mit „Anzeige“ gekennzeichnet und vom Inhalt getrennt.'],
                        ['title' => 'Werbelinks', 'text' => 'Bei manchen Angeboten erhalten wir eine Provision, wenn Sie buchen. Diese Links tragen ein Sternchen.'],
                        ['title' => 'Unabhängige Inhalte', 'text' => 'Partner kaufen keine Empfehlungen. Was in Platzlisten und Artikeln steht, entscheidet die Redaktion.'],
                    ],
                    'itemLink' => null,
                ],
            ]],
            'werben' => ['ElementalArea' => [
                [
                    'type' => ElementHero::class,
                    'fields' => [
                        'Variant' => 'compact', 'ShowBreadcrumbs' => true,
                        'Eyebrow' => 'Für Reiseagenturen, Resorts & Hotels', 'Title' => 'Werben auf Hole in One', 'HeadingLevel' => 'h1',
                        'Lead' => 'Ihre Golfreise dort, wo Golfer ihre nächste Destination auswählen: neben passenden Destinationen, Platzporträts und Ratgebern.',
                        'Background' => 'dark', 'Spacing' => 'none',
                    ],
                    'links' => [['page' => 'werben', 'anchor' => 'anfrage', 'text' => 'Mediadaten anfragen']],
                ],
                [
                    'type' => ElementFeatureGrid::class,
                    'fields' => [
                        'Eyebrow' => 'Werbeformate', 'Title' => 'So können Sie bei uns werben', 'HeadingLevel' => 'h2', 'Variant' => 'cards', 'Columns' => '3',
                    ],
                    'items' => [
                        ['title' => 'Leaderboard', 'text' => '970 × 90 px auf dem Desktop, 320 × 100 px mobil – unter dem Startseiten-Hero und in der Destinationsübersicht.'],
                        ['title' => 'Banner im Inhalt', 'text' => '728 × 90 px (mobil 300 × 250 px) mitten in Destinations- und Magazintexten, wo Leser gerade planen.'],
                        ['title' => 'Seitenleiste', 'text' => '300 × 600 px neben Magazinartikeln und Startseite, 300 × 250 px neben jeder Destination.'],
                        ['title' => 'Partnerangebot', 'text' => 'Ihr Golfpaket als Angebotskarte mit Bild, Leistungen und Preis „ab“ – auf der Angebotsseite und bei passenden Destinationen.'],
                        ['title' => 'Destination-Partnerschaft', 'text' => 'Exklusive Platzierung Ihrer Angebote auf einer Destination, z. B. als Spezialist für Schottland oder die Algarve.'],
                        ['title' => 'Kennzeichnung', 'text' => 'Alle Formate erscheinen als „Anzeige“. Redaktionelle Inhalte bleiben unabhängig – das schützt die Glaubwürdigkeit, von der auch Ihre Anzeige lebt.'],
                    ],
                ],
                [
                    'type' => ElementForm::class,
                    'form' => 'advertising',
                    'fields' => [
                        'Eyebrow' => 'Anfrage', 'Title' => 'Mediadaten und Preise anfragen', 'ShowTitle' => true,
                        'Intro' => 'Nennen Sie uns kurz Ihr Angebot und Ihren Zeitraum. Wir antworten mit Mediadaten, freien Terminen und Preisen.',
                        'ShowContactColumn' => true, 'Background' => 'light', 'AnchorName' => 'anfrage',
                    ],
                ],
            ]],
            'kontakt' => ['ElementalArea' => [
                [
                    'type' => ElementHero::class,
                    'fields' => [
                        'Variant' => 'compact', 'ShowBreadcrumbs' => true,
                        'Eyebrow' => 'Kontakt', 'Title' => 'Schreiben Sie der Redaktion', 'HeadingLevel' => 'h1',
                        'Lead' => 'Hinweise zu Plätzen, Korrekturen, Kooperationen – wir lesen jede Nachricht.',
                        'Background' => 'dark', 'Spacing' => 'none',
                    ],
                ],
                [
                    'type' => ElementForm::class,
                    'form' => 'contact',
                    'fields' => ['Title' => 'Nachricht senden', 'ShowTitle' => true, 'ShowContactColumn' => true],
                ],
            ]],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function forms(): array
    {
        $privacy = [
            'key' => 'privacy', 'class' => EditableCheckbox::class,
            'data' => ['Name' => 'Datenschutz', 'Title' => 'Ich bin einverstanden, dass meine Angaben zur Bearbeitung der Anfrage gespeichert werden.', 'Required' => true,
                'CustomErrorMessage' => 'Bitte bestätigen Sie die Einwilligung.'],
        ];

        return [
            'contact' => [
                'submit' => 'Nachricht senden',
                'complete' => '<p>Danke für Ihre Nachricht. Wir melden uns in der Regel innerhalb von zwei Werktagen.</p>',
                'subject' => 'Neue Nachricht über hole-in-one.reisen',
                'from' => 'noreply@hole-in-one.reisen',
                'fields' => [
                    ['key' => 'name', 'class' => EditableTextField::class, 'data' => ['Name' => 'Name', 'Title' => 'Name', 'Required' => true, 'Autocomplete' => 'name', 'CustomErrorMessage' => 'Bitte geben Sie Ihren Namen an.']],
                    ['key' => 'email', 'class' => EditableEmailField::class, 'data' => ['Name' => 'EMail', 'Title' => 'E-Mail', 'Required' => true, 'Autocomplete' => 'email', 'CustomErrorMessage' => 'Bitte geben Sie eine gültige E-Mail-Adresse an.']],
                    ['key' => 'topic', 'class' => EditableDropdown::class, 'data' => ['Name' => 'Thema', 'Title' => 'Thema', 'Required' => true, 'UseEmptyString' => true, 'EmptyString' => 'Bitte wählen', 'CustomErrorMessage' => 'Bitte wählen Sie ein Thema.'],
                        'options' => ['Hinweis oder Korrektur', 'Vorschlag für eine Destination oder einen Platz', 'Kooperation', 'Werbung', 'Sonstiges']],
                    ['key' => 'message', 'class' => EditableTextField::class, 'data' => ['Name' => 'Nachricht', 'Title' => 'Nachricht', 'Required' => true, 'Rows' => 6, 'CustomErrorMessage' => 'Bitte schreiben Sie uns eine Nachricht.']],
                    $privacy,
                ],
            ],
            'advertising' => [
                'submit' => 'Mediadaten anfragen',
                'complete' => '<p>Danke für Ihre Anfrage. Sie erhalten Mediadaten und freie Termine in der Regel innerhalb von zwei Werktagen.</p>',
                'subject' => 'Werbeanfrage über hole-in-one.reisen',
                'from' => 'noreply@hole-in-one.reisen',
                'fields' => [
                    ['key' => 'name', 'class' => EditableTextField::class, 'data' => ['Name' => 'Name', 'Title' => 'Name', 'Required' => true, 'Autocomplete' => 'name', 'CustomErrorMessage' => 'Bitte geben Sie Ihren Namen an.']],
                    ['key' => 'company', 'class' => EditableTextField::class, 'data' => ['Name' => 'Firma', 'Title' => 'Firma / Reiseveranstalter', 'Required' => true, 'Autocomplete' => 'organization', 'CustomErrorMessage' => 'Bitte geben Sie Ihre Firma an.']],
                    ['key' => 'email', 'class' => EditableEmailField::class, 'data' => ['Name' => 'EMail', 'Title' => 'E-Mail', 'Required' => true, 'Autocomplete' => 'email', 'CustomErrorMessage' => 'Bitte geben Sie eine gültige E-Mail-Adresse an.']],
                    ['key' => 'format', 'class' => EditableDropdown::class, 'data' => ['Name' => 'Format', 'Title' => 'Interesse an', 'Required' => true, 'UseEmptyString' => true, 'EmptyString' => 'Bitte wählen', 'CustomErrorMessage' => 'Bitte wählen Sie ein Format.'],
                        'options' => ['Banner (Leaderboard, Inhalt, Seitenleiste)', 'Partnerangebot', 'Destination-Partnerschaft', 'Noch offen – bitte beraten']],
                    ['key' => 'message', 'class' => EditableTextField::class, 'data' => ['Name' => 'Nachricht', 'Title' => 'Zeitraum, Destinationen, Budget (optional)', 'Required' => false, 'Rows' => 5]],
                    $privacy,
                ],
            ],
        ];
    }

    /**
     * Ad placements with the house ad ("Eigenwerbung") as running direct campaign: links to /werben until
     * a paid campaign or AdSense replaces it.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function adSlots(): array
    {
        return [
            ['Placement' => 'leaderboard', 'Title' => 'Leaderboard', 'image' => 'house-leaderboard.png', 'mobile' => 'house-mobile-banner.png'],
            ['Placement' => 'incontent', 'Title' => 'Im Text', 'image' => 'house-incontent.png', 'mobile' => 'house-rectangle.png'],
            ['Placement' => 'sidebar', 'Title' => 'Seitenleiste hoch', 'image' => 'house-skyscraper.png', 'mobile' => 'house-rectangle.png'],
            ['Placement' => 'rectangle', 'Title' => 'Rechteck', 'image' => 'house-rectangle.png', 'mobile' => 'house-rectangle.png'],
        ];
    }

    /**
     * Example offers – inactive until a partner link is entered (Werbung › Angebote).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function offers(): array
    {
        return [
            ['Title' => '7 Nächte Algarve mit 5 Greenfees', 'Provider' => '[Partner eintragen]', 'Text' => 'Fünf-Sterne-Resort, Frühstück, Transfers zu den Plätzen', 'destinations' => ['algarve']],
            ['Title' => 'Schottland: Links-Rundreise', 'Provider' => '[Partner eintragen]', 'Text' => 'Hotels und Startzeiten an fünf Links an der Ostküste', 'destinations' => ['schottland']],
            ['Title' => 'Mauritius: Golf & Strand im Winter', 'Provider' => '[Partner eintragen]', 'Text' => 'Beachresort mit Greenfee-Paket und Halbpension', 'destinations' => ['mauritius']],
        ];
    }

    /**
     * Old URLs of the previous site → page key or "article:<slug>" / "destination:<slug>".
     *
     * @return array<string, string>
     */
    public static function redirects(): array
    {
        $germany = 'destination:deutschland';
        $unusual = 'article:aussergewoehnliche-golfplaetze';
        $redirects = [
            '/golfatlas' => $germany,
            '/golfatlas/deutschland' => $germany,
            '/aussergewoehnlich' => $unusual,
            '/aussergewoehnlich/la-paz-golf-club' => $unusual,
            '/aussergewoehnlich/koolau-golf-club' => $unusual,
            '/exzentrisch' => $unusual,
            '/exzentrisch/pinehurst-golf-resort' => $unusual,
            '/exzentrisch/mission-hills-dongguan' => $unusual,
            '/news' => 'magazin',
            '/news/new-blog-post' => 'magazin',
            '/news/new-blog-post-2' => 'magazin',
            '/blog.html' => 'magazin',
        ];
        foreach ([
            'baden-wuerttemberg', 'bayern', 'brandenburg-und-berlin', 'hessen', 'mecklenburg-vorpommern', 'niedersachsen-und-bremen',
            'nordrhein-westfalen', 'rheinland-pfalz', 'saarland', 'sachsen-und-sachsen-anhalt', 'schleswig-holstein-und-hamburg', 'thueringen',
        ] as $state) {
            $redirects['/golfatlas/deutschland/' . $state] = $germany;
        }
        foreach ([
            'niedersachsen-und-bremen/golf-club-st-dionys-e-v', 'niedersachsen-und-bremen/golf-club-st-dionys-e-v-2',
            'baden-wuerttemberg/country-club-schloss-langenstein', 'baden-wuerttemberg/heitlinger-genusswelten',
            'baden-wuerttemberg/baden-hills-golf-und-curling-club-e-v', 'baden-wuerttemberg/golfclub-obere-alp-e-v',
        ] as $club) {
            $redirects['/golfatlas/deutschland/' . $club] = $germany;
        }

        return $redirects;
    }

    private static function transparency(): string
    {
        return <<<'HTML'
<p>Hole in One ist kostenlos. Damit das so bleibt, zeigen wir Werbung und arbeiten mit Partnern zusammen. Hier steht, wie – und wo die Grenze zu unseren redaktionellen Inhalten verläuft.</p>
<h2>Werbeplätze</h2>
<p>Banner erscheinen auf festen Werbeplätzen und tragen immer die Kennzeichnung „Anzeige“. Sie stammen entweder direkt von Reiseagenturen, Resorts und Hotels oder werden über Google AdSense ausgeliefert. Personalisierte Werbung von Google sehen Sie nur, wenn Sie im Einwilligungsdialog zugestimmt haben.</p>
<h2>Werbelinks und Partnerangebote</h2>
<p>Angebotskarten und einige Links führen zu Reiseveranstaltern oder Buchungsportalen. Buchen Sie dort, erhalten wir eine Provision. Für Sie ändert sich der Preis nicht. Diese Links sind mit einem Sternchen (*) oder als „Anzeige“ gekennzeichnet.</p>
<h2>Redaktionelle Unabhängigkeit</h2>
<p>Welche Destinationen und Plätze wir vorstellen und wie wir sie beschreiben, entscheidet allein die Redaktion. Partner können Werbeplätze buchen, aber keine Platzierung in Platzlisten oder Artikeln. Wir veröffentlichen keine gekauften Bewertungen.</p>
<h2>Fakten und Quellen</h2>
<p>Angaben zu Plätzen (Löcher, Architekt, Lage) stammen aus den offiziellen Quellen der Anlagen. Unter jeder Platzliste steht das Datum der letzten Prüfung. Preise und Gebühren ändern sich – bitte prüfen Sie sie vor der Buchung beim Anbieter.</p>
HTML;
    }

    private static function imprint(): string
    {
        return <<<'HTML'
<p><strong>[ENTWURF – vor Veröffentlichung prüfen und ergänzen]</strong></p>
<h2>Angaben gemäß § 5 DDG</h2>
<p>You Will Like IT<br>Inhaber: [Name des Inhabers]<br>Gustav-Radbruch-Str. 72<br>28329 Bremen</p>
<h2>Kontakt</h2>
<p>Telefon: +49 176 56 707 355<br>E-Mail: info@youwilllikeit.eu</p>
<h2>Umsatzsteuer</h2>
<p>[USt-IdNr. oder Hinweis auf Kleinunternehmerregelung]</p>
<h2>Verantwortlich für den Inhalt nach § 18 Abs. 2 MStV</h2>
<p>[Name], Anschrift wie oben</p>
HTML;
    }
}
