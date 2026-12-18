<?php

declare(strict_types=1);

namespace App\Elements;

use App\Pages\DestinationPage;
use SilverStripe\Control\Controller;
use SilverStripe\Forms\CheckboxField;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\GridField\GridField;
use SilverStripe\Forms\GridField\GridFieldAddExistingAutocompleter;
use SilverStripe\Forms\GridField\GridFieldAddNewButton;
use SilverStripe\Forms\GridField\GridFieldConfig_RelationEditor;
use SilverStripe\Forms\NumericField;
use SilverStripe\Forms\TextareaField;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Model\List\SS_List;
use SilverStripe\ORM\ManyManyList;
use Symbiote\GridFieldExtensions\GridFieldOrderableRows;
use YouWillLikeIT\Elements\Elements\ElementBase;

/**
 * Destination cards: all, one world region, or hand-picked. Optional filter bar (world region + travel month,
 * plain GET links/form – works without JavaScript) and a leaderboard ad after every n cards.
 *
 * @property string $Intro
 * @property string $Mode
 * @property string $Region
 * @property int $Limit
 * @property bool $ShowFilter
 * @property int $AdEvery
 * @property string $CardStyle
 * @method ManyManyList<DestinationPage> Destinations()
 */
class ElementDestinationGrid extends ElementBase
{
    private static string $table_name = 'App_ElementDestinationGrid';

    private static string $icon = 'font-icon-block-layout';

    private static string $singular_name = 'Destinations-Karten';

    private static string $plural_name = 'Destinations-Karten';

    private static string $class_description = 'Karten der Destinationen, optional mit Filter nach Region und Reisemonat';

    private static array $db = [
        'Intro' => 'Text',
        'Mode' => "Enum('all,region,selected','all')",
        'Region' => 'Varchar(20)',
        'Limit' => 'Int',
        'ShowFilter' => 'Boolean',
        'AdEvery' => 'Int',
        'CardStyle' => "Enum('portrait,landscape','portrait')",
    ];

    private static array $many_many = [
        'Destinations' => DestinationPage::class,
    ];

    private static array $many_many_extraFields = [
        'Destinations' => [
            'SortOrder' => 'Int',
        ],
    ];

    private static array $defaults = [
        'Mode' => 'all',
        'Limit' => 0,
        'AdEvery' => 0,
        'CardStyle' => 'portrait',
    ];

    public function fieldLabels($includerelations = true): array
    {
        $labels = parent::fieldLabels($includerelations);
        $labels['Intro'] = _t(self::class . '.Intro', 'Einleitung');
        $labels['Mode'] = _t(self::class . '.Mode', 'Welche Destinationen?');
        $labels['Region'] = _t(self::class . '.Region', 'Weltregion');
        $labels['Limit'] = _t(self::class . '.Limit', 'Höchstzahl');
        $labels['ShowFilter'] = _t(self::class . '.ShowFilter', 'Filter nach Region und Reisemonat anzeigen');
        $labels['AdEvery'] = _t(self::class . '.AdEvery', 'Werbeplatz „Leaderboard“ nach jeder n-ten Karte');
        $labels['CardStyle'] = _t(self::class . '.CardStyle', 'Kartenformat');
        $labels['Destinations'] = _t(self::class . '.Destinations', 'Ausgewählte Destinationen');

        return $labels;
    }

    public function getCMSFields(): FieldList
    {
        $this->beforeUpdateCMSFields(function (FieldList $fields): void {
            $fields->removeByName(['Destinations', 'Mode', 'Region', 'Limit', 'ShowFilter', 'AdEvery', 'CardStyle']);
            $fields->replaceField('Intro', TextareaField::create('Intro', $this->fieldLabel('Intro'))->setRows(3));

            $fields->addFieldsToTab('Root.Main', [
                DropdownField::create('Mode', $this->fieldLabel('Mode'), [
                    'all' => _t(self::class . '.ModeAll', 'Alle (Reihenfolge wie im Seitenbaum)'),
                    'region' => _t(self::class . '.ModeRegion', 'Eine Weltregion'),
                    'selected' => _t(self::class . '.ModeSelected', 'Nur ausgewählte'),
                ]),
                DropdownField::create('Region', $this->fieldLabel('Region'), DestinationPage::regionNames())
                    ->setEmptyString(_t(self::class . '.ChooseRegion', '– Region wählen –'))
                    ->displayIf('Mode')->isEqualTo('region')->end(),
                NumericField::create('Limit', $this->fieldLabel('Limit'))
                    ->setDescription(_t(self::class . '.LimitHint', '0 = alle.')),
                CheckboxField::create('ShowFilter', $this->fieldLabel('ShowFilter'))
                    ->setDescription(_t(self::class . '.ShowFilterHint', 'Für die Übersichtsseite. Filter arbeitet über die Adresse (?region=…&month=…).')),
                NumericField::create('AdEvery', $this->fieldLabel('AdEvery'))
                    ->setDescription(_t(self::class . '.AdEveryHint', '0 = kein Werbeplatz. Erscheint nur, wenn unter „Werbung“ etwas läuft.')),
                DropdownField::create('CardStyle', $this->fieldLabel('CardStyle'), [
                    'portrait' => _t(self::class . '.Portrait', 'Hochformat, 4 Spalten'),
                    'landscape' => _t(self::class . '.Landscape', 'Querformat, 3 Spalten, mit Kurztext'),
                ]),
            ]);

            if ($this->isInDB()) {
                $config = GridFieldConfig_RelationEditor::create(30)
                    ->removeComponentsByType(GridFieldAddNewButton::class)
                    ->addComponent(GridFieldOrderableRows::create('SortOrder'));
                $config->getComponentByType(GridFieldAddExistingAutocompleter::class)?->setSearchFields(['Title', 'Country']);
                $fields->addFieldToTab('Root.Main', GridField::create('Destinations', $this->fieldLabel('Destinations'), $this->Destinations(), $config)
                    ->displayIf('Mode')->isEqualTo('selected')->end());
            }
        });

        return parent::getCMSFields();
    }

    public function getSummary(): string
    {
        return match ((string) $this->Mode) {
            'selected' => _t(self::class . '.SummarySelected', '{count} ausgewählte Destinationen', ['count' => $this->Destinations()->count()]),
            'region' => DestinationPage::regionNames()[(string) $this->Region] ?? '',
            default => _t(self::class . '.SummaryAll', 'Alle Destinationen'),
        } . ($this->ShowFilter ? ' · ' . _t(self::class . '.WithFilter', 'mit Filter') : '');
    }

    public function getActiveRegion(): string
    {
        if (!$this->ShowFilter) {
            return '';
        }
        $region = (string) Controller::curr()->getRequest()->getVar('region');

        return array_key_exists($region, DestinationPage::regionNames()) ? $region : '';
    }

    public function getActiveMonth(): int
    {
        if (!$this->ShowFilter) {
            return 0;
        }
        $month = (int) Controller::curr()->getRequest()->getVar('month');

        return $month >= 1 && $month <= 12 ? $month : 0;
    }

    public function getActiveMonthName(): string
    {
        return DestinationPage::monthNames()[$this->getActiveMonth()] ?? '';
    }

    /**
     * @return SS_List<DestinationPage>
     */
    public function getDestinationList(): SS_List
    {
        if ($this->Mode === 'selected') {
            $list = $this->Destinations()->filter('ShowInMenus', true)->sort('SortOrder');
        } else {
            $region = $this->getActiveRegion() ?: ($this->Mode === 'region' ? (string) $this->Region : null);
            $list = DestinationPage::filtered($region ?: null, $this->getActiveMonth())->sort('Sort');
        }

        return (int) $this->Limit > 0 ? $list->limit((int) $this->Limit) : $list;
    }

    /**
     * Cards with an "ad after this card" flag (every AdEvery cards, never after the last one).
     */
    public function getCards(): ArrayList
    {
        $cards = ArrayList::create();
        $list = $this->getDestinationList();
        $total = $list->count();
        $every = max(0, (int) $this->AdEvery);
        $position = 0;
        foreach ($list as $destination) {
            $position++;
            $cards->push(ArrayData::create([
                'Destination' => $destination,
                'AdAfter' => $every > 0 && $position % $every === 0 && $position < $total,
            ]));
        }

        return $cards;
    }

    /**
     * Region filter links (Alle + regions with counts), each with the current month kept.
     */
    public function getRegionFilters(): ArrayList
    {
        $base = $this->getPage()?->Link() ?? '';
        $month = $this->getActiveMonth();
        $active = $this->getActiveRegion();
        $list = ArrayList::create();
        $total = DestinationPage::get()->filter('ShowInMenus', true)->count();
        $list->push(ArrayData::create([
            'Title' => _t(self::class . '.All', 'Alle'),
            'Count' => $total,
            'Link' => $base . ($month ? '?month=' . $month : ''),
            'Current' => $active === '',
        ]));
        foreach (DestinationPage::regionList() as $region) {
            $query = http_build_query(array_filter(['region' => $region->Key, 'month' => $month ?: null]));
            $list->push(ArrayData::create([
                'Title' => $region->Title,
                'Count' => $region->Count,
                'Link' => $base . '?' . $query,
                'Current' => $active === $region->Key,
            ]));
        }

        return $list;
    }

    public function getMonthFilterOptions(): ArrayList
    {
        $current = $this->getActiveMonth();
        $list = ArrayList::create();
        foreach (DestinationPage::monthNames() as $number => $name) {
            $list->push(ArrayData::create(['Value' => $number, 'Title' => $name, 'Selected' => $number === $current]));
        }

        return $list;
    }

    public function getFilterAction(): string
    {
        return $this->getPage()?->Link() ?? '';
    }

    /**
     * Heading level of the cards: one below the block heading, or the block's own level when it is hidden.
     */
    public function getItemHeadingTag(): string
    {
        return $this->Heading() ? $this->getChildHeadingTag() : $this->getHeadingTag();
    }
}
