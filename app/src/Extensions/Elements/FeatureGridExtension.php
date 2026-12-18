<?php

declare(strict_types=1);

namespace App\Extensions\Elements;

use SilverStripe\Core\Extension;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;
use YouWillLikeIT\Elements\Elements\ElementFeatureGrid;

/**
 * Feature list presentation:
 * - cards: framed cards on white (ad formats, reasons);
 * - steps: numbered columns with a gold rule (planning steps);
 * - checklist: compact list with check marks in columns.
 *
 * @property string $Variant
 * @property string $Columns
 * @extends Extension<ElementFeatureGrid>
 */
class FeatureGridExtension extends Extension
{
    private static array $db = [
        'Variant' => "Enum('cards,steps,checklist','cards')",
        'Columns' => "Enum('2,3,4','3')",
    ];

    private static array $defaults = [
        'Variant' => 'cards',
        'Columns' => '3',
    ];

    protected function updateFieldLabels(array &$labels): void
    {
        $labels['Variant'] = _t(self::class . '.Variant', 'Darstellung');
        $labels['Columns'] = _t(self::class . '.Columns', 'Spalten (Desktop)');
    }

    protected function updateCMSFields(FieldList $fields): void
    {
        $fields->removeByName(['Variant', 'Columns']);
        $fields->addFieldsToTab('Root.Settings', [
            DropdownField::create('Variant', _t(self::class . '.Variant', 'Darstellung'), [
                'cards' => _t(self::class . '.Cards', 'Karten'),
                'steps' => _t(self::class . '.Steps', 'Nummerierte Schritte'),
                'checklist' => _t(self::class . '.Checklist', 'Checkliste'),
            ]),
            DropdownField::create('Columns', _t(self::class . '.Columns', 'Spalten (Desktop)'), ['2' => '2', '3' => '3', '4' => '4']),
        ]);
    }

    public function getColumnClass(): string
    {
        return match ((string) $this->getOwner()->Columns) {
            '2' => 'row-cols-1 row-cols-md-2',
            '4' => 'row-cols-1 row-cols-sm-2 row-cols-lg-4',
            default => 'row-cols-1 row-cols-md-2 row-cols-lg-3',
        };
    }

    public function getItemHeadingTag(): string
    {
        $owner = $this->getOwner();

        return $owner->Heading() ? $owner->getChildHeadingTag() : $owner->getHeadingTag();
    }
}
