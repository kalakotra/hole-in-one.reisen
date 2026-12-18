<?php

declare(strict_types=1);

namespace App\Extensions;

use SilverStripe\AssetAdmin\Forms\UploadField;
use SilverStripe\Assets\Image;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\EmailField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\TextareaField;
use SilverStripe\Forms\TextField;
use SilverStripe\SiteConfig\SiteConfig;

/**
 * Publisher data (footer, contact block, imprint), advertising settings (AdSense publisher ID, affiliate note)
 * and social defaults. The organisation entity (JSON-LD) comes from the schema manager's own fields.
 *
 * @property string $LegalName
 * @property string $Street
 * @property string $PostalCode
 * @property string $City
 * @property string $Phone
 * @property string $Email
 * @property string $FooterText
 * @property string $AdSensePublisherID
 * @property string $AffiliateNote
 * @method Image DefaultOGImage()
 *
 * @extends Extension<SiteConfig>
 */
class SiteConfigExtension extends Extension
{
    private static array $db = [
        'LegalName' => 'Varchar(150)',
        'Street' => 'Varchar(150)',
        'PostalCode' => 'Varchar(10)',
        'City' => 'Varchar(100)',
        'Phone' => 'Varchar(40)',
        'Email' => 'Varchar(150)',
        'FooterText' => 'Text',
        'AdSensePublisherID' => 'Varchar(40)',
        'AffiliateNote' => 'Text',
    ];

    private static array $has_one = [
        'DefaultOGImage' => Image::class,
    ];

    private static array $owns = [
        'DefaultOGImage',
    ];

    private static string $phone_country_prefix = '+49';

    protected function updateCMSFields(FieldList $fields): void
    {
        $fields->addFieldsToTab('Root.Kontakt', [
            TextField::create('LegalName', _t(self::class . '.LegalName', 'Betreiber (Footer, Impressum)'))
                ->setDescription(_t(self::class . '.LegalNameHint', 'Leer = Website-Name.')),
            TextField::create('Street', _t(self::class . '.Street', 'Straße und Hausnummer')),
            TextField::create('PostalCode', _t(self::class . '.PostalCode', 'PLZ')),
            TextField::create('City', _t(self::class . '.City', 'Ort')),
            TextField::create('Phone', _t(self::class . '.Phone', 'Telefon')),
            EmailField::create('Email', _t(self::class . '.Email', 'E-Mail (auch Empfänger der Formulare)')),
        ]);

        $fields->addFieldsToTab('Root.Footer', [
            TextareaField::create('FooterText', _t(self::class . '.FooterText', 'Kurztext im Footer'))->setRows(2),
        ]);

        $fields->addFieldsToTab('Root.Werbung', [
            TextField::create('AdSensePublisherID', _t(self::class . '.AdSensePublisherID', 'AdSense Publisher-ID'))
                ->setDescription(_t(self::class . '.AdSensePublisherIDHint', 'Format „ca-pub-1234567890123456“. Leer = AdSense aus. Vorher im AdSense-Konto unter „Datenschutz & Mitteilungen“ die DSGVO-Einwilligung (zertifiziertes CMP) aktivieren.')),
            TextareaField::create('AffiliateNote', _t(self::class . '.AffiliateNote', 'Hinweis zu Werbelinks'))
                ->setRows(2)
                ->setDescription(_t(self::class . '.AffiliateNoteHint', 'Steht unter jedem Angebotsblock, z. B. „* Werbelink: Bei einer Buchung erhalten wir eine Provision …“')),
        ]);

        $fields->addFieldsToTab('Root.SEO', [
            UploadField::create('DefaultOGImage', _t(self::class . '.DefaultOGImage', 'Standard-Social-Media-Bild'))
                ->setFolderName('SEO')
                ->setAllowedFileCategories('image/supported')
                ->setDescription(_t(self::class . '.DefaultOGImageHint', '1200 × 630 px')),
        ]);
    }

    protected function updateValidate(\SilverStripe\Core\Validation\ValidationResult $result): void
    {
        $id = trim((string) $this->getOwner()->AdSensePublisherID);
        if ($id !== '' && !preg_match('/^ca-pub-\d{10,20}$/', $id)) {
            $result->addFieldError('AdSensePublisherID', _t(self::class . '.AdSenseInvalid', 'Format: ca-pub- gefolgt von Ziffern.'));
        }
    }

    public function getFooterName(): string
    {
        return (string) ($this->getOwner()->LegalName ?: $this->getOwner()->Title);
    }

    public function getPhoneLink(): string
    {
        $digits = preg_replace('/[^\d+]/', '', (string) $this->getOwner()->Phone) ?? '';
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '+')) {
            return 'tel:' . $digits;
        }
        if (str_starts_with($digits, '00')) {
            return 'tel:+' . substr($digits, 2);
        }

        return 'tel:' . $this->getOwner()->config()->get('phone_country_prefix') . ltrim($digits, '0');
    }

    public function getHasAddress(): bool
    {
        return trim((string) $this->getOwner()->Street) !== '' && trim((string) $this->getOwner()->City) !== '';
    }
}
