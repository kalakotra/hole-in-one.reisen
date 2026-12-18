<?php

declare(strict_types=1);

namespace App\Models;

use SilverStripe\Assets\Image;
use SilverStripe\Core\Validation\ValidationResult;
use SilverStripe\Forms\DateField;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\HeaderField;
use SilverStripe\Forms\TextField;
use SilverStripe\AssetAdmin\Forms\UploadField;
use SilverStripe\LinkField\Form\LinkField;
use SilverStripe\LinkField\Models\Link;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\Security\Permission;
use SilverStripe\SiteConfig\SiteConfig;
use SilverStripe\Versioned\Versioned;

/**
 * One ad placement (Werbeplatz) and what it shows. Hybrid:
 * - "auto": a running direct campaign (image + sponsored link, start/end date), otherwise AdSense, otherwise nothing;
 * - "direct": only the direct campaign; "adsense": only AdSense; "off": nothing.
 * Direct campaigns load no third-party code; AdSense needs the publisher ID in Settings › Werbung and a
 * Google-certified consent banner (configured in the AdSense account, "Datenschutz & Mitteilungen").
 *
 * @property string $Title
 * @property string $Placement
 * @property string $Mode
 * @property string $Advertiser
 * @property string $ImageAlt
 * @property string $StartDate
 * @property string $EndDate
 * @property string $AdSenseSlot
 * @method Image Image() desktop banner
 * @method Image MobileImage() mobile banner
 * @method Link Link()
 */
class AdSlot extends DataObject
{
    private static string $table_name = 'App_AdSlot';

    private static string $singular_name = 'Werbeplatz';

    private static string $plural_name = 'Werbeplätze';

    /**
     * Placement key => [label, desktop size, mobile size]. Sizes are the reserved boxes (no layout shift).
     *
     * @var array<string, array{0: string, 1: string, 2: string}>
     */
    private static array $placements = [
        'leaderboard' => ['Leaderboard (unter dem Hero, Listen)', '970x90', '320x100'],
        'incontent' => ['Im Text (Destinationen, Artikel)', '728x90', '300x250'],
        'sidebar' => ['Seitenleiste hoch (Startseite, Artikel)', '300x600', '300x250'],
        'rectangle' => ['Rechteck (Seitenleiste Destination)', '300x250', '300x250'],
    ];

    private static array $db = [
        'Title' => 'Varchar(120)',
        'Placement' => 'Varchar(30)',
        'Mode' => "Enum('auto,direct,adsense,off','auto')",
        'Advertiser' => 'Varchar(120)',
        'ImageAlt' => 'Varchar(255)',
        'StartDate' => 'Date',
        'EndDate' => 'Date',
        'AdSenseSlot' => 'Varchar(30)',
    ];

    private static array $has_one = [
        'Image' => Image::class,
        'MobileImage' => Image::class,
        'Link' => Link::class,
    ];

    private static array $owns = [
        'Image',
        'MobileImage',
        'Link',
    ];

    private static array $cascade_deletes = [
        'Link',
    ];

    private static array $extensions = [
        Versioned::class,
    ];

    private static array $indexes = [
        'Placement' => true,
    ];

    private static array $summary_fields = [
        'PlacementLabel',
        'ModeLabel',
        'Advertiser',
        'StartDate.Nice',
        'EndDate.Nice',
        'StatusLabel',
    ];

    private static array $defaults = [
        'Mode' => 'auto',
    ];

    /**
     * Runtime cache per request.
     *
     * @var array<string, AdSlot|false>
     */
    private static array $resolved = [];

    /**
     * Record for a placement when it would render something right now, else null.
     */
    public static function forPlacement(string $placement): ?self
    {
        if (array_key_exists($placement, self::$resolved)) {
            return self::$resolved[$placement] ?: null;
        }

        $slot = self::get()->filter('Placement', $placement)->first();
        $result = $slot && $slot->getRenderMode() !== '' ? $slot : null;
        self::$resolved[$placement] = $result ?? false;

        return $result;
    }

    /**
     * True when any placement would render AdSense (page head then loads the AdSense script).
     */
    public static function adSenseInUse(): bool
    {
        foreach (self::get() as $slot) {
            if ($slot->getRenderMode() === 'adsense') {
                return true;
            }
        }

        return false;
    }

    public static function publisherID(): string
    {
        $id = trim((string) SiteConfig::current_site_config()->AdSensePublisherID);

        return preg_match('/^ca-pub-\d{10,20}$/', $id) ? $id : '';
    }

    /**
     * @return array<string, string>
     */
    public static function placementOptions(): array
    {
        $options = [];
        foreach ((array) static::config()->get('placements') as $key => [$label, $desktop, $mobile]) {
            $options[$key] = $label . ' – ' . str_replace('x', ' × ', $desktop) . ($mobile !== $desktop ? ' / mobil ' . str_replace('x', ' × ', $mobile) : '');
        }

        return $options;
    }

    public function fieldLabels($includerelations = true): array
    {
        $labels = parent::fieldLabels($includerelations);
        $labels['Title'] = _t(self::class . '.Title', 'Interner Name');
        $labels['Placement'] = _t(self::class . '.Placement', 'Platzierung');
        $labels['PlacementLabel'] = $labels['Placement'];
        $labels['Mode'] = _t(self::class . '.Mode', 'Ausspielung');
        $labels['ModeLabel'] = $labels['Mode'];
        $labels['Advertiser'] = _t(self::class . '.Advertiser', 'Werbekunde');
        $labels['Image'] = _t(self::class . '.Image', 'Banner Desktop');
        $labels['MobileImage'] = _t(self::class . '.MobileImage', 'Banner mobil');
        $labels['ImageAlt'] = _t(self::class . '.ImageAlt', 'Alternativtext des Banners');
        $labels['Link'] = _t(self::class . '.Link', 'Ziel-Link der Kampagne');
        $labels['StartDate'] = _t(self::class . '.StartDate', 'Kampagne von');
        $labels['StartDate.Nice'] = $labels['StartDate'];
        $labels['EndDate'] = _t(self::class . '.EndDate', 'Kampagne bis');
        $labels['EndDate.Nice'] = $labels['EndDate'];
        $labels['AdSenseSlot'] = _t(self::class . '.AdSenseSlot', 'AdSense-Anzeigenblock-ID (data-ad-slot)');
        $labels['StatusLabel'] = _t(self::class . '.Status', 'Zeigt jetzt');

        return $labels;
    }

    public function getCMSFields(): FieldList
    {
        $this->beforeUpdateCMSFields(function (FieldList $fields): void {
            $fields->removeByName(['Placement', 'Mode', 'Image', 'MobileImage', 'ImageAlt', 'Link', 'LinkID', 'StartDate', 'EndDate', 'AdSenseSlot', 'Advertiser']);
            $fields->addFieldsToTab('Root.Main', [
                DropdownField::create('Placement', $this->fieldLabel('Placement'), self::placementOptions()),
                DropdownField::create('Mode', $this->fieldLabel('Mode'), [
                    'auto' => _t(self::class . '.ModeAuto', 'Automatisch: Direktkampagne, sonst AdSense'),
                    'direct' => _t(self::class . '.ModeDirect', 'Nur Direktkampagne'),
                    'adsense' => _t(self::class . '.ModeAdSense', 'Nur AdSense'),
                    'off' => _t(self::class . '.ModeOff', 'Aus'),
                ]),
                HeaderField::create('DirectHeader', _t(self::class . '.DirectHeader', 'Direktkampagne (Reiseagentur, Resort)'), 3),
                TextField::create('Advertiser', $this->fieldLabel('Advertiser')),
                UploadField::create('Image', $this->fieldLabel('Image'))->setFolderName('Werbung')->setAllowedFileCategories('image/supported')
                    ->setDescription(_t(self::class . '.ImageHint', 'Exakt im Format der Platzierung (z. B. 970 × 90 px, für scharfe Darstellung doppelte Größe).')),
                UploadField::create('MobileImage', $this->fieldLabel('MobileImage'))->setFolderName('Werbung')->setAllowedFileCategories('image/supported')
                    ->setDescription(_t(self::class . '.MobileImageHint', 'Optional, im mobilen Format. Leer = Desktop-Banner.')),
                TextField::create('ImageAlt', $this->fieldLabel('ImageAlt')),
                LinkField::create('Link', $this->fieldLabel('Link')),
                DateField::create('StartDate', $this->fieldLabel('StartDate')),
                DateField::create('EndDate', $this->fieldLabel('EndDate'))
                    ->setDescription(_t(self::class . '.DatesHint', 'Leer = unbegrenzt. Außerhalb der Laufzeit greift AdSense (Modus „Automatisch“).')),
                HeaderField::create('AdSenseHeader', 'Google AdSense', 3),
                TextField::create('AdSenseSlot', $this->fieldLabel('AdSenseSlot'))
                    ->setDescription(_t(self::class . '.AdSenseSlotHint', 'Nur Ziffern. Publisher-ID unter Einstellungen › Werbung. Consent-Banner im AdSense-Konto aktivieren.')),
            ]);
        });

        return parent::getCMSFields();
    }

    public function validate(): ValidationResult
    {
        $result = parent::validate();
        if (!array_key_exists((string) $this->Placement, (array) $this->config()->get('placements'))) {
            $result->addFieldError('Placement', _t(self::class . '.PlacementRequired', 'Bitte eine Platzierung wählen.'));
        } elseif (self::get()->filter('Placement', $this->Placement)->exclude('ID', (int) $this->ID)->exists()) {
            $result->addFieldError('Placement', _t(self::class . '.PlacementTaken', 'Für diese Platzierung gibt es schon einen Werbeplatz.'));
        }
        if ((int) $this->ImageID > 0 && trim((string) $this->ImageAlt) === '') {
            $result->addFieldError('ImageAlt', _t(self::class . '.ImageAltRequired', 'Bitte einen Alternativtext für das Banner eingeben.'));
        }
        if ((int) $this->ImageID > 0 && trim((string) $this->Advertiser) === '') {
            $result->addFieldError('Advertiser', _t(self::class . '.AdvertiserRequired', 'Bitte den Werbekunden angeben.'));
        }
        if ($this->AdSenseSlot && !preg_match('/^\d{6,20}$/', (string) $this->AdSenseSlot)) {
            $result->addFieldError('AdSenseSlot', _t(self::class . '.AdSenseSlotInvalid', 'Die Anzeigenblock-ID besteht nur aus Ziffern.'));
        }
        if ($this->StartDate && $this->EndDate && $this->EndDate < $this->StartDate) {
            $result->addFieldError('EndDate', _t(self::class . '.EndBeforeStart', 'Das Ende liegt vor dem Start.'));
        }

        return $result;
    }

    public function getHasRunningCampaign(): bool
    {
        if (!$this->Image()->exists() || !$this->Link()->exists()) {
            return false;
        }
        $today = DBDatetime::now()->Date();
        if ($this->StartDate && $this->StartDate > $today) {
            return false;
        }

        return !($this->EndDate && $this->EndDate < $today);
    }

    public function getHasAdSense(): bool
    {
        return (string) $this->AdSenseSlot !== '' && self::publisherID() !== '';
    }

    /**
     * 'direct', 'adsense' or '' (nothing to show).
     */
    public function getRenderMode(): string
    {
        return match ((string) $this->Mode) {
            'direct' => $this->getHasRunningCampaign() ? 'direct' : '',
            'adsense' => $this->getHasAdSense() ? 'adsense' : '',
            'auto' => $this->getHasRunningCampaign() ? 'direct' : ($this->getHasAdSense() ? 'adsense' : ''),
            default => '',
        };
    }

    public function getIsDirect(): bool
    {
        return $this->getRenderMode() === 'direct';
    }

    public function getIsAdSense(): bool
    {
        return $this->getRenderMode() === 'adsense';
    }

    public function getPublisher(): string
    {
        return self::publisherID();
    }

    public function getBannerImage(): ?Image
    {
        return $this->Image()->exists() ? $this->Image() : null;
    }

    public function getBannerMobileImage(): ?Image
    {
        return $this->MobileImage()->exists() ? $this->MobileImage() : $this->getBannerImage();
    }

    public function getDesktopSize(): array
    {
        $def = (array) ($this->config()->get('placements')[$this->Placement] ?? ['', '300x250', '300x250']);

        return array_map('intval', explode('x', (string) $def[1]));
    }

    public function getDesktopWidth(): int
    {
        return $this->getDesktopSize()[0];
    }

    public function getDesktopHeight(): int
    {
        return $this->getDesktopSize()[1];
    }

    public function getMobileWidth(): int
    {
        $def = (array) ($this->config()->get('placements')[$this->Placement] ?? ['', '300x250', '300x250']);

        return (int) explode('x', (string) $def[2])[0];
    }

    public function getMobileHeight(): int
    {
        $def = (array) ($this->config()->get('placements')[$this->Placement] ?? ['', '300x250', '300x250']);

        return (int) explode('x', (string) $def[2])[1];
    }

    /**
     * Banner URL cropped to the placement size (scale 1 or 2 for high-density screens).
     */
    public function bannerURL(bool $mobile, int $scale = 1): string
    {
        $image = $mobile ? $this->getBannerMobileImage() : $this->getBannerImage();
        if (!$image) {
            return '';
        }
        $width = ($mobile ? $this->getMobileWidth() : $this->getDesktopWidth()) * $scale;
        $height = ($mobile ? $this->getMobileHeight() : $this->getDesktopHeight()) * $scale;
        $resized = $image->Fill($width, $height);

        return $resized ? (string) $resized->getURL() : (string) $image->getURL();
    }

    public function getDesktopSrc(): string
    {
        return $this->bannerURL(false);
    }

    public function getDesktopSrcset(): string
    {
        return $this->bannerURL(false, 2) . ' 2x';
    }

    public function getMobileSrcset(): string
    {
        return $this->bannerURL(true) . ' 1x, ' . $this->bannerURL(true, 2) . ' 2x';
    }

    public function getURL(): string
    {
        return $this->Link()->exists() ? (string) $this->Link()->getURL() : '';
    }

    public function getPlacementLabel(): string
    {
        return self::placementOptions()[(string) $this->Placement] ?? (string) $this->Placement;
    }

    public function getModeLabel(): string
    {
        return match ((string) $this->Mode) {
            'auto' => 'Automatisch',
            'direct' => 'Nur direkt',
            'adsense' => 'Nur AdSense',
            default => 'Aus',
        };
    }

    public function getStatusLabel(): string
    {
        return match ($this->getRenderMode()) {
            'direct' => 'Direkt: ' . $this->Advertiser,
            'adsense' => 'AdSense',
            default => '–',
        };
    }

    public function canView($member = null): bool
    {
        return true;
    }

    public function canEdit($member = null): bool
    {
        return Permission::checkMember($member, 'CMS_ACCESS_App\Admin\MarketingAdmin');
    }

    public function canDelete($member = null): bool
    {
        return $this->canEdit($member);
    }

    public function canCreate($member = null, $context = []): bool
    {
        return $this->canEdit($member);
    }
}
