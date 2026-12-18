<?php

declare(strict_types=1);

use App\Models\AdSlot;
use App\Pages\ContactPage;
use App\Pages\DestinationHolderPage;
use App\Pages\DestinationPage;
use App\Pages\LegalPage;
use SilverStripe\AssetAdmin\Forms\UploadField;
use SilverStripe\Assets\Image;
use SilverStripe\Blog\Model\Blog;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Forms\CheckboxField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\TextField;
use SilverStripe\i18n\i18n;
use SilverStripe\ORM\DataList;
use SilverStripe\SiteConfig\SiteConfig;
use SilverStripe\Model\ModelData;

/**
 * Base page: SEO fields and site-wide helpers. Helpers live on the record (not the controller) because
 * element templates only see the page record.
 *
 * @property string $MetaTitle
 * @property bool $NoIndex
 * @property int $OGImageID
 * @method Image OGImage()
 */
class Page extends SiteTree
{
    private static string $table_name = 'Page';

    private static array $db = [
        'MetaTitle' => 'Varchar(70)',
        'NoIndex' => 'Boolean',
    ];

    private static array $has_one = [
        'OGImage' => Image::class,
    ];

    private static array $owns = [
        'OGImage',
    ];

    /**
     * No return type: ErrorPage, RedirectorPage, VirtualPage, Blog and BlogPost extend Page and override
     * these methods without one (SiteTree is untyped) – a typed signature here is a fatal error for them.
     *
     * @return array<string, string>
     */
    public function fieldLabels($includerelations = true)
    {
        $labels = parent::fieldLabels($includerelations);
        $labels['MetaTitle'] = _t(self::class . '.MetaTitle', 'Meta-Titel');
        $labels['OGImage'] = _t(self::class . '.OGImage', 'Social-Media-Bild');
        $labels['NoIndex'] = _t(self::class . '.NoIndex', 'Nicht von Suchmaschinen indexieren (noindex)');

        return $labels;
    }

    /**
     * @return FieldList
     */
    public function getCMSFields()
    {
        $this->beforeUpdateCMSFields(function (FieldList $fields): void {
            $fields->addFieldsToTab('Root.SEO', [
                TextField::create('MetaTitle', $this->fieldLabel('MetaTitle'))
                    ->setAttribute('maxlength', '70')
                    ->setDescription(_t(self::class . '.MetaTitleHint', 'Max. 60 Zeichen, Haupt-Keyword vorne. Leer = „Seitentitel – Website-Name“.')),
                UploadField::create('OGImage', $this->fieldLabel('OGImage'))
                    ->setFolderName('SEO')
                    ->setAllowedFileCategories('image/supported')
                    ->setDescription(_t(self::class . '.OGImageHint', '1200 × 630 px. Leer = Titelbild der Seite oder Standardbild aus den Einstellungen.')),
                CheckboxField::create('NoIndex', $this->fieldLabel('NoIndex')),
            ]);
        });

        return parent::getCMSFields();
    }

    public function getSeoTitle(): string
    {
        if ($this->MetaTitle) {
            return (string) $this->MetaTitle;
        }

        $siteTitle = (string) SiteConfig::current_site_config()->Title;

        return $siteTitle !== '' && $siteTitle !== $this->Title ? $this->Title . ' – ' . $siteTitle : (string) $this->Title;
    }

    public function getSeoDescription(): string
    {
        return (string) $this->MetaDescription;
    }

    /**
     * Social image: own OG image, then the page's lead image (destination hero, article image), then the default.
     */
    public function getSocialImage(): ?Image
    {
        if ($this->OGImage()->exists()) {
            return $this->OGImage();
        }

        $lead = $this->getLeadImage();
        if ($lead && $lead->exists()) {
            return $lead;
        }

        $default = SiteConfig::current_site_config()->DefaultOGImage();

        return $default && $default->exists() ? $default : null;
    }

    /**
     * Main picture of the page, used for social sharing. Page types with a title image override this.
     */
    public function getLeadImage(): ?Image
    {
        return null;
    }

    /**
     * Absolute URL of the page record. Not the controller's AbsoluteLink(): ContentController::Link() passes
     * $action = true, which keeps "/home" for the home page.
     */
    public function getCanonicalURL(): string
    {
        return (string) $this->AbsoluteLink();
    }

    public function getOGLocale(): string
    {
        return (string) i18n::get_locale();
    }

    public function getOGType(): string
    {
        return $this->ClassName === \App\Pages\HomePage::class ? 'website' : 'article';
    }

    /**
     * wilr/silverstripe-googlesitemaps hook (invokeWithExtensions, minimum of all results wins):
     * noindex pages are not listed in sitemap.xml.
     */
    public function alterCanIncludeInGoogleSitemap(bool $can): bool
    {
        return $can && !$this->NoIndex;
    }

    // ---------------------------------------------------------------------
    // Site-wide helpers (header, footer, cards, ads)
    // ---------------------------------------------------------------------

    public function DestinationHolder(): ?DestinationHolderPage
    {
        return DestinationHolderPage::get()->first();
    }

    public function Magazine(): ?Blog
    {
        return Blog::get()->first();
    }

    public function ContactPage(): ?ContactPage
    {
        return ContactPage::get()->first();
    }

    /**
     * Top-level page by URL segment (footer links such as "werben", "ueber-uns").
     */
    public function SectionPage(string $segment): ?SiteTree
    {
        return SiteTree::get()->filter(['URLSegment' => $segment, 'ParentID' => 0])->first();
    }

    /**
     * Legal pages for the footer, in tree order.
     *
     * @return DataList<LegalPage>
     */
    public function LegalPages(): DataList
    {
        return LegalPage::get()->filter('ParentID', 0)->sort('Sort');
    }

    /**
     * World regions with at least one visible destination (footer, filters).
     */
    public function DestinationRegions(): \SilverStripe\Model\List\ArrayList
    {
        return DestinationPage::regionList();
    }

    /**
     * AdSense publisher ID when at least one placement currently renders AdSense (head then loads the script).
     */
    public function AdSenseClient(): string
    {
        return AdSlot::adSenseInUse() ? AdSlot::publisherID() : '';
    }

    /**
     * Ad for a placement (leaderboard, incontent, sidebar, rectangle): a running direct campaign, else AdSense,
     * else nothing. Rendered with Includes/AdSlot.ss.
     */
    public function AdSlot(string $placement): ?ModelData
    {
        return AdSlot::forPlacement($placement)?->customise(['Placement' => $placement]);
    }
}
