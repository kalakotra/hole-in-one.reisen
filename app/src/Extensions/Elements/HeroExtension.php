<?php

declare(strict_types=1);

namespace App\Extensions\Elements;

use App\Pages\DestinationHolderPage;
use App\Pages\DestinationPage;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\CheckboxField;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\TextField;
use YouWillLikeIT\Elements\Elements\ElementHero;

/**
 * Hero variants (always on forest green):
 * - home: large heading with accent words, destination search (region + month), image with the
 *   "Destination des Monats" card (featured destination);
 * - compact: subpages, breadcrumbs, heading + lead.
 *
 * @property string $Variant
 * @property string $TitleAccent
 * @property bool $ShowSearch
 * @property bool $ShowBreadcrumbs
 * @extends Extension<ElementHero>
 */
class HeroExtension extends Extension
{
    private static array $db = [
        'Variant' => "Enum('home,compact','compact')",
        'TitleAccent' => 'Varchar(60)',
        'ShowSearch' => 'Boolean',
        'ShowBreadcrumbs' => 'Boolean',
    ];

    private static array $defaults = [
        'Variant' => 'compact',
        'ShowBreadcrumbs' => true,
    ];

    protected function updateFieldLabels(array &$labels): void
    {
        $labels['Variant'] = _t(self::class . '.Variant', 'Variante');
        $labels['TitleAccent'] = _t(self::class . '.TitleAccent', 'Hervorgehobenes Wort der Überschrift');
        $labels['ShowSearch'] = _t(self::class . '.ShowSearch', 'Destinationssuche anzeigen');
        $labels['ShowBreadcrumbs'] = _t(self::class . '.ShowBreadcrumbs', 'Brotkrumen-Navigation anzeigen');
    }

    protected function updateCMSFields(FieldList $fields): void
    {
        $owner = $this->getOwner();
        $fields->removeByName(['Variant', 'TitleAccent', 'ShowSearch', 'ShowBreadcrumbs']);

        $fields->insertAfter(
            'Title',
            TextField::create('TitleAccent', $owner->fieldLabel('TitleAccent'))
                ->setDescription(_t(self::class . '.TitleAccentHint', 'Optional. Ein Wort oder eine Wortgruppe aus der Überschrift, die kursiv in Gold erscheint (genau wie in der Überschrift geschrieben).')),
        );

        $fields->addFieldsToTab('Root.Settings', [
            DropdownField::create('Variant', $owner->fieldLabel('Variant'), [
                'home' => _t(self::class . '.VariantHome', 'Startseite (groß, mit Bild und „Destination des Monats“)'),
                'compact' => _t(self::class . '.VariantCompact', 'Unterseite (kompakt)'),
            ]),
            CheckboxField::create('ShowSearch', $owner->fieldLabel('ShowSearch'))
                ->setDescription(_t(self::class . '.ShowSearchHint', 'Formular „Weltregion + Reisemonat“, führt zur Destinationsübersicht.')),
            CheckboxField::create('ShowBreadcrumbs', $owner->fieldLabel('ShowBreadcrumbs')),
        ]);
    }

    /**
     * Title as HTML with the accent words wrapped in <em> (escaped; only the first occurrence).
     */
    public function getTitleHTML(): string
    {
        $owner = $this->getOwner();
        $title = htmlspecialchars((string) $owner->Title, ENT_QUOTES);
        $accent = trim((string) $owner->TitleAccent);
        if ($accent === '') {
            return $title;
        }
        $escaped = htmlspecialchars($accent, ENT_QUOTES);
        $position = mb_strpos($title, $escaped);
        if ($position === false) {
            return $title;
        }

        return mb_substr($title, 0, $position) . '<em class="hero__accent">' . $escaped . '</em>' . mb_substr($title, $position + mb_strlen($escaped));
    }

    public function getFeaturedDestination(): ?DestinationPage
    {
        return DestinationPage::get()->filter(['IsFeatured' => true, 'ShowInMenus' => true])->first();
    }

    public function getSearchAction(): string
    {
        return DestinationHolderPage::get()->first()?->Link() ?? '';
    }
}
