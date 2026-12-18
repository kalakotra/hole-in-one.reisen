<?php

declare(strict_types=1);

namespace App\Extensions\Elements;

use DNADesign\Elemental\Models\BaseElement;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\TextField;
use SilverStripe\View\Parsers\URLSegmentFilter;

/**
 * Fixed anchor per block ("#anfrage"). Elemental calls getAnchorTitle(); without a name Elemental's
 * "e<ID>" is used.
 *
 * @property string $AnchorName
 * @extends Extension<BaseElement>
 */
class AnchorExtension extends Extension
{
    private static array $db = [
        'AnchorName' => 'Varchar(40)',
    ];

    protected function updateFieldLabels(array &$labels): void
    {
        $labels['AnchorName'] = _t(self::class . '.AnchorName', 'Sprungmarke');
    }

    protected function updateCMSFields(FieldList $fields): void
    {
        $fields->removeByName(['AnchorName']);
        $fields->addFieldsToTab('Root.Settings', [
            TextField::create('AnchorName', _t(self::class . '.AnchorName', 'Sprungmarke'))
                ->setDescription(_t(self::class . '.AnchorNameHint', 'Kleinbuchstaben ohne Leerzeichen, z. B. „preise“ → Link „#preise“.')),
        ]);
    }

    protected function onBeforeWrite(): void
    {
        $owner = $this->getOwner();
        $name = trim((string) $owner->AnchorName);
        $owner->AnchorName = $name === '' ? '' : URLSegmentFilter::create()->filter($name);
    }

    public function getAnchorTitle(): string
    {
        $owner = $this->getOwner();
        if ($owner->AnchorName) {
            return (string) $owner->AnchorName;
        }

        return '';
    }
}
