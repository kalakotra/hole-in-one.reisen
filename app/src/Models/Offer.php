<?php

declare(strict_types=1);

namespace App\Models;

use App\Pages\DestinationPage;
use SilverStripe\Assets\Image;
use SilverStripe\Core\Validation\ValidationResult;
use SilverStripe\Forms\CheckboxField;
use SilverStripe\Forms\DateField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\ListboxField;
use SilverStripe\Forms\NumericField;
use SilverStripe\Forms\TextareaField;
use SilverStripe\Forms\TextField;
use SilverStripe\LinkField\Form\LinkField;
use SilverStripe\LinkField\Models\Link;
use SilverStripe\Model\List\SS_List;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\ORM\ManyManyList;
use SilverStripe\Security\Permission;
use SilverStripe\Versioned\Versioned;
use YouWillLikeIT\Elements\Traits\HasAccessibleImage;

/**
 * Affiliate or partner offer (travel package, hotel search). Always shown with the label "Anzeige" and a
 * sponsored link. Managed under "Werbung › Angebote"; shown by ElementOffers and the destination sidebar.
 *
 * @property string $Title
 * @property string $Provider
 * @property string $Text
 * @property float $PriceFrom
 * @property string $PriceSuffix
 * @property string $ImageAlt
 * @property bool $Active
 * @property string $ValidUntil
 * @property int $Sort
 * @property int $LinkID
 * @method Image Image()
 * @method Link Link()
 * @method ManyManyList<DestinationPage> Destinations()
 */
class Offer extends DataObject
{
    use HasAccessibleImage;

    private static string $table_name = 'App_Offer';

    private static string $singular_name = 'Angebot';

    private static string $plural_name = 'Angebote';

    private static array $db = [
        'Title' => 'Varchar(150)',
        'Provider' => 'Varchar(100)',
        'Text' => 'Varchar(255)',
        'PriceFrom' => 'Decimal(10,2)',
        'PriceSuffix' => 'Varchar(40)',
        'ImageAlt' => 'Varchar(255)',
        'Active' => 'Boolean',
        'ValidUntil' => 'Date',
        'Sort' => 'Int',
    ];

    private static array $has_one = [
        'Image' => Image::class,
        'Link' => Link::class,
    ];

    private static array $many_many = [
        'Destinations' => DestinationPage::class,
    ];

    private static array $owns = [
        'Image',
        'Link',
    ];

    private static array $cascade_deletes = [
        'Link',
    ];

    private static array $cascade_duplicates = [
        'Link',
    ];

    private static array $extensions = [
        Versioned::class,
    ];

    private static string $default_sort = 'Sort ASC, ID ASC';

    private static array $summary_fields = [
        'Title',
        'Provider',
        'PriceLabel',
        'Active.Nice',
        'ValidUntil.Nice',
    ];

    private static array $defaults = [
        'PriceSuffix' => 'p. P.',
        'Active' => true,
    ];

    /**
     * Running offers of a list: active, not expired, with a link.
     */
    public static function activeList(SS_List $list): SS_List
    {
        $today = DBDatetime::now()->Date();

        return $list->filter('Active', true)
            ->filter('LinkID:GreaterThan', 0)
            ->filterAny(['ValidUntil' => null, 'ValidUntil:GreaterThanOrEqual' => $today]);
    }

    public function fieldLabels($includerelations = true): array
    {
        $labels = parent::fieldLabels($includerelations);
        $labels['Title'] = _t(self::class . '.Title', 'Titel');
        $labels['Provider'] = _t(self::class . '.Provider', 'Anbieter / Partner');
        $labels['Text'] = _t(self::class . '.Text', 'Leistungen (kurz)');
        $labels['PriceFrom'] = _t(self::class . '.PriceFrom', 'Preis ab (€)');
        $labels['PriceLabel'] = $labels['PriceFrom'];
        $labels['PriceSuffix'] = _t(self::class . '.PriceSuffix', 'Preiszusatz');
        $labels['Image'] = _t(self::class . '.Image', 'Bild');
        $labels['ImageAlt'] = _t(self::class . '.ImageAlt', 'Alternativtext');
        $labels['Active'] = _t(self::class . '.Active', 'Aktiv');
        $labels['Active.Nice'] = $labels['Active'];
        $labels['ValidUntil'] = _t(self::class . '.ValidUntil', 'Gültig bis');
        $labels['ValidUntil.Nice'] = $labels['ValidUntil'];
        $labels['Link'] = _t(self::class . '.Link', 'Werbelink (Affiliate-/Partnerlink)');
        $labels['Destinations'] = _t(self::class . '.Destinations', 'Bei Destinationen zeigen');

        return $labels;
    }

    public function getCMSFields(): FieldList
    {
        $this->beforeUpdateCMSFields(function (FieldList $fields): void {
            $fields->removeByName(['Sort', 'Image', 'ImageAlt', 'Link', 'LinkID', 'Destinations']);
            $fields->replaceField('Text', TextareaField::create('Text', $this->fieldLabel('Text'))->setRows(2));
            $fields->replaceField('PriceFrom', NumericField::create('PriceFrom', $this->fieldLabel('PriceFrom'))->setScale(2)
                ->setDescription(_t(self::class . '.PriceFromHint', 'Leer (0) = kein Preis anzeigen, z. B. bei Hotelvergleichen.')));
            $fields->replaceField('PriceSuffix', TextField::create('PriceSuffix', $this->fieldLabel('PriceSuffix'))->setDescription('z. B. „p. P.“, „pro Nacht“'));
            $fields->replaceField('Active', CheckboxField::create('Active', $this->fieldLabel('Active')));
            $fields->replaceField('ValidUntil', DateField::create('ValidUntil', $this->fieldLabel('ValidUntil'))
                ->setDescription(_t(self::class . '.ValidUntilHint', 'Leer = unbegrenzt. Danach wird das Angebot automatisch ausgeblendet.')));

            [$image, $alt] = $this->imageFields('Angebote', $this->fieldLabel('Image'), $this->fieldLabel('ImageAlt'));
            $fields->addFieldsToTab('Root.Main', [
                LinkField::create('Link', $this->fieldLabel('Link'))
                    ->setDescription(_t(self::class . '.LinkHint', 'Wird als „Anzeige“ mit rel="sponsored" ausgegeben. Ohne Link wird das Angebot nicht gezeigt.')),
                $image,
                $alt,
                ListboxField::create('Destinations', $this->fieldLabel('Destinations'), DestinationPage::get()->sort('Title')->map('ID', 'Title')),
            ]);
        });

        return parent::getCMSFields();
    }

    public function validate(): ValidationResult
    {
        $result = parent::validate();
        $this->validateImageAlt($result);
        if (trim((string) $this->Title) === '') {
            $result->addFieldError('Title', _t(self::class . '.TitleRequired', 'Bitte einen Titel eingeben.'));
        }
        if (trim((string) $this->Provider) === '') {
            $result->addFieldError('Provider', _t(self::class . '.ProviderRequired', 'Bitte den Anbieter angeben (Pflicht für die Werbekennzeichnung).'));
        }

        return $result;
    }

    public function getPriceLabel(): string
    {
        return (float) $this->PriceFrom > 0 ? number_format((float) $this->PriceFrom, 0, ',', '.') . ' €' : '';
    }

    public function getHasPrice(): bool
    {
        return (float) $this->PriceFrom > 0;
    }

    public function getURL(): string
    {
        $link = $this->Link();

        return $link && $link->exists() ? (string) $link->getURL() : '';
    }

    public function getLinkText(): string
    {
        $link = $this->Link();
        $text = $link && $link->exists() ? trim((string) $link->LinkText) : '';

        return $text !== '' ? $text : _t(self::class . '.DefaultLinkText', 'Zum Angebot');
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
