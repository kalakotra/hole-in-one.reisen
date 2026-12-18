<?php

declare(strict_types=1);

namespace App\Pages;

use App\Models\Course;
use Page;
use SilverStripe\Assets\Image;
use SilverStripe\Core\Validation\ValidationResult;
use SilverStripe\Forms\DateField;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\GridField\GridField;
use SilverStripe\Forms\GridField\GridFieldConfig_RecordEditor;
use SilverStripe\Forms\HeaderField;
use SilverStripe\Forms\HTMLEditor\HTMLEditorField;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Forms\TextareaField;
use SilverStripe\Forms\TextField;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Model\List\SS_List;
use SilverStripe\ORM\HasManyList;
use Symbiote\GridFieldExtensions\GridFieldOrderableRows;
use YouWillLikeIT\Elements\Traits\HasAccessibleImage;

/**
 * Golf resort or club profile below a destination: facts, courses, text, offers of the destination.
 *
 * @property string $Teaser
 * @property string $Location
 * @property string $Website
 * @property int $HotelStars
 * @property string $Highlights one per line
 * @property string $Intro
 * @property string $ImageAlt
 * @property string $ImageCredit
 * @property string $FactsCheckedAt
 * @property string $Sources
 * @method Image Image()
 * @method HasManyList<Course> Courses()
 */
class ResortPage extends Page
{
    use HasAccessibleImage;

    private static string $table_name = 'App_ResortPage';

    private static string $cms_icon_class = 'font-icon-p-post';

    private static string $singular_name = 'Resort/Golfclub';

    private static string $plural_name = 'Resorts/Golfclubs';

    private static string $class_description = 'Profil eines Golfresorts oder Golfclubs innerhalb einer Destination';

    private static bool $can_be_root = false;

    private static $allowed_children = 'none';

    private static array $db = [
        'Teaser' => 'Varchar(200)',
        'Location' => 'Varchar(120)',
        'Website' => 'Varchar(255)',
        'HotelStars' => 'Int',
        'Highlights' => 'Text',
        'Intro' => 'HTMLText',
        'ImageAlt' => 'Varchar(255)',
        'ImageCredit' => 'Varchar(255)',
        'FactsCheckedAt' => 'Date',
        'Sources' => 'Text',
    ];

    private static array $has_one = [
        'Image' => Image::class,
    ];

    private static array $has_many = [
        'Courses' => Course::class . '.Page',
    ];

    private static array $owns = [
        'Image',
        'Courses',
    ];

    private static array $cascade_deletes = [
        'Courses',
    ];

    private static array $cascade_duplicates = [
        'Courses',
    ];

    public function fieldLabels($includerelations = true)
    {
        $labels = parent::fieldLabels($includerelations);
        $labels['Teaser'] = _t(self::class . '.Teaser', 'Kurztext für Karten');
        $labels['Location'] = _t(self::class . '.Location', 'Lage');
        $labels['Website'] = _t(self::class . '.Website', 'Offizielle Website');
        $labels['HotelStars'] = _t(self::class . '.HotelStars', 'Hotelkategorie');
        $labels['Highlights'] = _t(self::class . '.Highlights', 'Highlights');
        $labels['Intro'] = _t(self::class . '.Intro', 'Beschreibung');
        $labels['Image'] = _t(self::class . '.Image', 'Titelbild');
        $labels['ImageAlt'] = _t(self::class . '.ImageAlt', 'Alternativtext des Titelbilds');
        $labels['ImageCredit'] = _t(self::class . '.ImageCredit', 'Bildquelle / Lizenz');
        $labels['FactsCheckedAt'] = _t(self::class . '.FactsCheckedAt', 'Fakten geprüft am');
        $labels['Sources'] = _t(self::class . '.Sources', 'Quellen');
        $labels['Courses'] = _t(self::class . '.Courses', 'Golfplätze');

        return $labels;
    }

    public function getCMSFields()
    {
        $this->beforeUpdateCMSFields(function (FieldList $fields): void {
            $fields->removeByName(['Teaser', 'Location', 'Website', 'HotelStars', 'Highlights', 'Intro', 'Image', 'ImageAlt',
                'ImageCredit', 'FactsCheckedAt', 'Sources', 'Courses']);

            [$image, $alt] = $this->imageFields('Resorts', $this->fieldLabel('Image'), $this->fieldLabel('ImageAlt'));
            $fields->addFieldsToTab('Root.Resort', [
                HeaderField::create('ResortBasics', _t(self::class . '.Basics', 'Grunddaten'), 3),
                TextareaField::create('Teaser', $this->fieldLabel('Teaser'))->setRows(2),
                TextField::create('Location', $this->fieldLabel('Location'))->setDescription('z. B. „Vila Nova de Cacela, Ost-Algarve“'),
                TextField::create('Website', $this->fieldLabel('Website'))->setDescription('https://…'),
                DropdownField::create('HotelStars', $this->fieldLabel('HotelStars'), [
                    0 => _t(self::class . '.NoHotel', 'Kein Hotel / unbekannt'),
                    3 => '3 Sterne', 4 => '4 Sterne', 5 => '5 Sterne',
                ]),
                TextareaField::create('Highlights', $this->fieldLabel('Highlights'))->setRows(4)
                    ->setDescription(_t(self::class . '.HighlightsHint', 'Ein Punkt pro Zeile, kurz und belegbar.')),
                $image,
                $alt,
                TextField::create('ImageCredit', $this->fieldLabel('ImageCredit')),
                DateField::create('FactsCheckedAt', $this->fieldLabel('FactsCheckedAt')),
                TextareaField::create('Sources', $this->fieldLabel('Sources'))->setRows(4)
                    ->setDescription(_t(self::class . '.SourcesHint', 'Eine Quelle pro Zeile: „Titel | https://…“.')),
            ]);

            $fields->addFieldToTab('Root.Main', HTMLEditorField::create('Intro', $this->fieldLabel('Intro'))->setRows(12), 'ElementalArea');

            if ($this->isInDB()) {
                $courses = GridFieldConfig_RecordEditor::create(30)->addComponent(GridFieldOrderableRows::create('Sort'));
                $fields->addFieldToTab('Root.Golfplätze', GridField::create('Courses', $this->fieldLabel('Courses'), $this->Courses(), $courses));
            } else {
                $fields->addFieldToTab('Root.Golfplätze', LiteralField::create('CoursesNote', '<p class="alert alert-info">'
                    . _t(self::class . '.SaveFirst', 'Seite zuerst speichern, dann Golfplätze anlegen.') . '</p>'));
            }
        });

        return parent::getCMSFields();
    }

    public function validate(): ValidationResult
    {
        $result = parent::validate();
        $this->validateImageAlt($result);
        $website = trim((string) $this->Website);
        if ($website !== '' && !preg_match('#^https?://#i', $website)) {
            $result->addFieldError('Website', _t(self::class . '.WebsiteInvalid', 'Bitte eine vollständige Adresse mit https:// angeben.'));
        }

        return $result;
    }

    public function Destination(): ?DestinationPage
    {
        $parent = $this->Parent();

        return $parent instanceof DestinationPage ? $parent : null;
    }

    public function getSortedCourses(): HasManyList
    {
        return $this->Courses()->sort('Sort');
    }

    public function getHighlightList(): ArrayList
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->Highlights) ?: [])));

        return ArrayList::create(array_map(static fn (string $line): ArrayData => ArrayData::create(['Text' => $line]), $lines));
    }

    public function getStarsLabel(): string
    {
        return (int) $this->HotelStars > 0 ? $this->HotelStars . '-Sterne-Hotel' : '';
    }

    public function getActiveOffers(): ?SS_List
    {
        return $this->Destination()?->getActiveOffers();
    }

    public function getSourceList(): ArrayList
    {
        return DestinationPage::parseSources((string) $this->Sources);
    }

    public function getEyebrowText(): string
    {
        $destination = $this->Destination();

        return $destination ? (string) $destination->Title . ($destination->Country && $destination->Country !== $destination->Title ? ' · ' . $destination->Country : '') : '';
    }

    public function getLeadImage(): ?Image
    {
        return $this->Image()->exists() ? $this->Image() : null;
    }

    public function getCardText(): string
    {
        return (string) ($this->Teaser ?: $this->MetaDescription);
    }
}
