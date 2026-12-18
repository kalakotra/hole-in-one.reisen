<?php

declare(strict_types=1);

namespace App\Elements;

use App\Models\AdSlot;
use YouWillLikeIT\Elements\Elements\ElementBase;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Model\ModelData;

/**
 * Places an ad placement (Werbeplatz) between blocks. What it shows (direct campaign, AdSense, nothing) is
 * managed under "Werbung › Werbeplätze". Renders nothing when the placement has nothing to show.
 *
 * @property string $Placement
 */
class ElementAdSlot extends ElementBase
{
    private static string $table_name = 'App_ElementAdSlot';

    private static string $icon = 'font-icon-chart-line';

    private static string $singular_name = 'Werbeplatz';

    private static string $plural_name = 'Werbeplätze';

    private static string $class_description = 'Werbeplatz zwischen Blöcken (Inhalt unter „Werbung“)';

    private static bool $inline_editable = false;

    private static bool $has_cta_links = false;

    private static array $heading_levels = ['h2'];

    private static array $db = [
        'Placement' => 'Varchar(30)',
    ];

    private static array $defaults = [
        'Placement' => 'leaderboard',
        'ShowTitle' => false,
    ];

    public function fieldLabels($includerelations = true): array
    {
        $labels = parent::fieldLabels($includerelations);
        $labels['Placement'] = _t(self::class . '.Placement', 'Platzierung');

        return $labels;
    }

    public function getCMSFields(): FieldList
    {
        $this->beforeUpdateCMSFields(function (FieldList $fields): void {
            $fields->removeByName(['Placement']);
            $fields->addFieldsToTab('Root.Main', [
                DropdownField::create('Placement', $this->fieldLabel('Placement'), AdSlot::placementOptions()),
                LiteralField::create('AdSlotNote', '<p class="alert alert-info">'
                    . _t(self::class . '.Note', 'Banner, Laufzeit und AdSense-Block werden unter „Werbung › Werbeplätze“ gepflegt. Ohne laufende Werbung bleibt der Platz unsichtbar.')
                    . '</p>'),
            ]);
        });

        return parent::getCMSFields();
    }

    public function getSummary(): string
    {
        return AdSlot::placementOptions()[(string) $this->Placement] ?? (string) $this->Placement;
    }

    public function getType(): string
    {
        return _t(self::class . '.SINGULARNAME', 'Werbeplatz');
    }

    public function getAd(): ?ModelData
    {
        return AdSlot::forPlacement((string) $this->Placement)?->customise(['Placement' => (string) $this->Placement]);
    }
}
