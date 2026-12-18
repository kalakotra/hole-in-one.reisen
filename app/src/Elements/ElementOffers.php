<?php

declare(strict_types=1);

namespace App\Elements;

use App\Models\Offer;
use App\Pages\DestinationPage;
use App\Pages\ResortPage;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\GridField\GridField;
use SilverStripe\Forms\GridField\GridFieldAddNewButton;
use SilverStripe\Forms\GridField\GridFieldConfig_RelationEditor;
use SilverStripe\Forms\NumericField;
use SilverStripe\Forms\TextareaField;
use SilverStripe\Model\List\SS_List;
use SilverStripe\ORM\ManyManyList;
use SilverStripe\SiteConfig\SiteConfig;
use Symbiote\GridFieldExtensions\GridFieldOrderableRows;
use YouWillLikeIT\Elements\Elements\ElementBase;

/**
 * Affiliate/partner offers as cards, each labelled "Anzeige" with a sponsored link and the affiliate note
 * from the settings. Source: all running offers, the offers of the current destination, or a selection.
 * Renders nothing when no offer is running.
 *
 * @property string $Intro
 * @property string $Mode
 * @property int $Limit
 * @method ManyManyList<Offer> Offers()
 */
class ElementOffers extends ElementBase
{
    private static string $table_name = 'App_ElementOffers';

    private static string $icon = 'font-icon-tags';

    private static string $singular_name = 'Angebote';

    private static string $plural_name = 'Angebote';

    private static string $class_description = 'Affiliate- und Partnerangebote, als Anzeige gekennzeichnet';

    private static array $db = [
        'Intro' => 'Text',
        'Mode' => "Enum('all,page,selected','all')",
        'Limit' => 'Int',
    ];

    private static array $many_many = [
        'Offers' => Offer::class,
    ];

    private static array $many_many_extraFields = [
        'Offers' => [
            'SortOrder' => 'Int',
        ],
    ];

    private static array $defaults = [
        'Mode' => 'all',
        'Limit' => 3,
    ];

    public function fieldLabels($includerelations = true): array
    {
        $labels = parent::fieldLabels($includerelations);
        $labels['Intro'] = _t(self::class . '.Intro', 'Einleitung');
        $labels['Mode'] = _t(self::class . '.Mode', 'Welche Angebote?');
        $labels['Limit'] = _t(self::class . '.Limit', 'Höchstzahl');
        $labels['Offers'] = _t(self::class . '.Offers', 'Ausgewählte Angebote');

        return $labels;
    }

    public function getCMSFields(): FieldList
    {
        $this->beforeUpdateCMSFields(function (FieldList $fields): void {
            $fields->removeByName(['Offers', 'Mode', 'Limit']);
            $fields->replaceField('Intro', TextareaField::create('Intro', $this->fieldLabel('Intro'))->setRows(3));
            $fields->addFieldsToTab('Root.Main', [
                DropdownField::create('Mode', $this->fieldLabel('Mode'), [
                    'all' => _t(self::class . '.ModeAll', 'Alle laufenden Angebote'),
                    'page' => _t(self::class . '.ModePage', 'Angebote der Destination dieser Seite'),
                    'selected' => _t(self::class . '.ModeSelected', 'Nur ausgewählte'),
                ])->setDescription(_t(self::class . '.ModeHint', 'Angebote verwalten unter „Werbung › Angebote“.')),
                NumericField::create('Limit', $this->fieldLabel('Limit'))->setDescription(_t(self::class . '.LimitHint', '0 = alle.')),
            ]);
            if ($this->isInDB()) {
                $config = GridFieldConfig_RelationEditor::create(20)
                    ->removeComponentsByType(GridFieldAddNewButton::class)
                    ->addComponent(GridFieldOrderableRows::create('SortOrder'));
                $fields->addFieldToTab('Root.Main', GridField::create('Offers', $this->fieldLabel('Offers'), $this->Offers(), $config)
                    ->displayIf('Mode')->isEqualTo('selected')->end());
            }
        });

        return parent::getCMSFields();
    }

    public function getSummary(): string
    {
        return match ((string) $this->Mode) {
            'page' => _t(self::class . '.SummaryPage', 'Angebote der Destination'),
            'selected' => _t(self::class . '.SummarySelected', '{count} ausgewählte Angebote', ['count' => $this->Offers()->count()]),
            default => _t(self::class . '.SummaryAll', 'Alle laufenden Angebote'),
        };
    }

    /**
     * @return SS_List<Offer>
     */
    public function getOfferList(): SS_List
    {
        $list = match ((string) $this->Mode) {
            'selected' => Offer::activeList($this->Offers()->sort('SortOrder')),
            'page' => $this->pageOffers(),
            default => Offer::activeList(Offer::get()),
        };

        return (int) $this->Limit > 0 ? $list->limit((int) $this->Limit) : $list;
    }

    private function pageOffers(): SS_List
    {
        $page = $this->getPage();
        if ($page instanceof ResortPage) {
            $page = $page->Destination();
        }

        return $page instanceof DestinationPage ? $page->getActiveOffers() : Offer::activeList(Offer::get()->filter('ID', 0));
    }

    /**
     * True when no offer is running (the holder then renders no empty section).
     */
    public function getIsEmptyOffers(): bool
    {
        return !$this->getOfferList()->exists();
    }

    public function getAffiliateNote(): string
    {
        return (string) SiteConfig::current_site_config()->AffiliateNote;
    }

    public function getItemHeadingTag(): string
    {
        return $this->Heading() ? $this->getChildHeadingTag() : $this->getHeadingTag();
    }
}
