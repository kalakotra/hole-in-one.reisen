<?php

declare(strict_types=1);

namespace App\Pages;

use App\Models\Course;
use App\Models\Offer;
use Page;
use SilverStripe\Assets\Image;
use SilverStripe\Core\Validation\ValidationResult;
use SilverStripe\Forms\DateField;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldGroup;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\GridField\GridField;
use SilverStripe\Forms\GridField\GridFieldConfig_RecordEditor;
use SilverStripe\Forms\GridField\GridFieldConfig_RelationEditor;
use SilverStripe\Forms\HeaderField;
use SilverStripe\Forms\HTMLEditor\HTMLEditorField;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Forms\TextareaField;
use SilverStripe\Forms\TextField;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\ORM\DataList;
use SilverStripe\ORM\HasManyList;
use SilverStripe\ORM\ManyManyList;
use Symbiote\GridFieldExtensions\GridFieldOrderableRows;
use YouWillLikeIT\Elements\Traits\HasAccessibleImage;

/**
 * Golf destination (country or region). Fixed layout from its own fields: title image, facts bar, overview,
 * course list, travel-time chart, affiliate box; free blocks (text, FAQ, offers, ads) after the fixed sections.
 *
 * @property string $Country
 * @property string $WorldRegion
 * @property string $Teaser
 * @property string $Intro
 * @property string $BestTime
 * @property string $FlightInfo
 * @property string $Climate
 * @property string $Character
 * @property string $MonthRatings 12 characters, one per month: i = ideal, g = good, h = hot, r = rainy, x = closed/not advised
 * @property string $ImageAlt
 * @property string $ImageCredit
 * @property string $FactsCheckedAt
 * @property string $Sources
 * @property bool $IsFeatured
 * @method Image Image()
 * @method HasManyList<Course> Courses()
 * @method ManyManyList<Offer> Offers()
 */
class DestinationPage extends Page
{
    use HasAccessibleImage;

    private static string $table_name = 'App_DestinationPage';

    private static string $cms_icon_class = 'font-icon-p-map';

    private static string $singular_name = 'Destination';

    private static string $plural_name = 'Destinationen';

    private static string $class_description = 'Golfreiseziel mit Faktenleiste, Plätzen, Reisezeit und Angeboten';

    private static bool $can_be_root = false;

    private static array $allowed_children = [
        ResortPage::class,
    ];

    private static string $default_child = ResortPage::class;

    /**
     * World regions (key => label). Keys are used in URLs (?region=…) and in the import JSON.
     *
     * @var array<string, string>
     */
    private static array $world_regions = [
        'europe' => 'Europa',
        'africa' => 'Afrika & Indischer Ozean',
        'asia' => 'Asien & Orient',
        'americas' => 'Amerika & Karibik',
        'oceania' => 'Ozeanien',
    ];

    /**
     * @var array<string, string>
     */
    private static array $month_rating_labels = [
        'i' => 'Ideal',
        'g' => 'Gut',
        'h' => 'Heiß',
        'r' => 'Regenzeit',
        'c' => 'Kühl',
        'x' => 'Nicht empfohlen',
    ];

    private static array $db = [
        'Country' => 'Varchar(80)',
        'WorldRegion' => "Enum('europe,africa,asia,americas,oceania','europe')",
        'Teaser' => 'Varchar(200)',
        'Intro' => 'HTMLText',
        'BestTime' => 'Varchar(80)',
        'FlightInfo' => 'Varchar(80)',
        'Climate' => 'Varchar(80)',
        'Character' => 'Varchar(80)',
        'MonthRatings' => 'Varchar(12)',
        'ImageAlt' => 'Varchar(255)',
        'ImageCredit' => 'Varchar(255)',
        'FactsCheckedAt' => 'Date',
        'Sources' => 'Text',
        'IsFeatured' => 'Boolean',
    ];

    private static array $has_one = [
        'Image' => Image::class,
    ];

    private static array $has_many = [
        'Courses' => Course::class . '.Page',
    ];

    private static array $belongs_many_many = [
        'Offers' => Offer::class . '.Destinations',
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

    private static array $defaults = [
        'MonthRatings' => 'gggggggggggg',
    ];

    /**
     * @return array<string, string>
     */
    public static function regionNames(): array
    {
        return (array) static::config()->get('world_regions');
    }

    /**
     * @return array<int, string>
     */
    public static function monthNames(): array
    {
        return [
            1 => 'Januar', 2 => 'Februar', 3 => 'März', 4 => 'April', 5 => 'Mai', 6 => 'Juni',
            7 => 'Juli', 8 => 'August', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Dezember',
        ];
    }

    /**
     * Regions with at least one published, visible destination, with counts (filters, footer).
     */
    public static function regionList(): ArrayList
    {
        $list = ArrayList::create();
        foreach (self::regionNames() as $key => $label) {
            $count = self::get()->filter(['WorldRegion' => $key, 'ShowInMenus' => true])->count();
            if ($count > 0) {
                $list->push(ArrayData::create(['Key' => $key, 'Title' => $label, 'Count' => $count]));
            }
        }

        return $list;
    }

    /**
     * Visible destinations good for a month (rating ideal or good), optionally of one region.
     *
     * @return DataList<DestinationPage>
     */
    public static function filtered(?string $region = null, int $month = 0): DataList
    {
        $list = self::get()->filter('ShowInMenus', true);
        if ($region && array_key_exists($region, self::regionNames())) {
            $list = $list->filter('WorldRegion', $region);
        }
        if ($month >= 1 && $month <= 12) {
            $ids = [];
            foreach ($list as $destination) {
                if (in_array($destination->ratingFor($month), ['i', 'g'], true)) {
                    $ids[] = $destination->ID;
                }
            }
            $list = $list->filter('ID', $ids ?: [0]);
        }

        return $list;
    }

    public function fieldLabels($includerelations = true)
    {
        $labels = parent::fieldLabels($includerelations);
        $labels['Country'] = _t(self::class . '.Country', 'Land');
        $labels['WorldRegion'] = _t(self::class . '.WorldRegion', 'Weltregion');
        $labels['Teaser'] = _t(self::class . '.Teaser', 'Kurztext für Karten');
        $labels['Intro'] = _t(self::class . '.Intro', 'Überblick');
        $labels['BestTime'] = _t(self::class . '.BestTime', 'Beste Reisezeit');
        $labels['FlightInfo'] = _t(self::class . '.FlightInfo', 'Anreise');
        $labels['Climate'] = _t(self::class . '.Climate', 'Klima');
        $labels['Character'] = _t(self::class . '.Character', 'Charakter der Plätze');
        $labels['MonthRatings'] = _t(self::class . '.MonthRatings', 'Golfwetter nach Monat');
        $labels['Image'] = _t(self::class . '.Image', 'Titelbild');
        $labels['ImageAlt'] = _t(self::class . '.ImageAlt', 'Alternativtext des Titelbilds');
        $labels['ImageCredit'] = _t(self::class . '.ImageCredit', 'Bildquelle / Lizenz');
        $labels['FactsCheckedAt'] = _t(self::class . '.FactsCheckedAt', 'Fakten geprüft am');
        $labels['Sources'] = _t(self::class . '.Sources', 'Quellen');
        $labels['IsFeatured'] = _t(self::class . '.IsFeatured', 'Als „Destination des Monats“ zeigen');
        $labels['Courses'] = _t(self::class . '.Courses', 'Golfplätze');
        $labels['Offers'] = _t(self::class . '.Offers', 'Angebote');

        return $labels;
    }

    public function getCMSFields()
    {
        $this->beforeUpdateCMSFields(function (FieldList $fields): void {
            $fields->removeByName(['Country', 'WorldRegion', 'Teaser', 'Intro', 'BestTime', 'FlightInfo', 'Climate', 'Character',
                'MonthRatings', 'Image', 'ImageAlt', 'ImageCredit', 'FactsCheckedAt', 'Sources', 'IsFeatured', 'Courses', 'Offers']);

            [$image, $alt] = $this->imageFields('Destinationen', $this->fieldLabel('Image'), $this->fieldLabel('ImageAlt'));
            $fields->addFieldsToTab('Root.Destination', [
                HeaderField::create('DestinationBasics', _t(self::class . '.Basics', 'Grunddaten'), 3),
                TextField::create('Country', $this->fieldLabel('Country')),
                DropdownField::create('WorldRegion', $this->fieldLabel('WorldRegion'), self::regionNames()),
                TextareaField::create('Teaser', $this->fieldLabel('Teaser'))->setRows(2)
                    ->setDescription(_t(self::class . '.TeaserHint', 'Ein Satz, max. 200 Zeichen. Steht auf den Destinations-Karten.')),
                \SilverStripe\Forms\CheckboxField::create('IsFeatured', $this->fieldLabel('IsFeatured'))
                    ->setDescription(_t(self::class . '.IsFeaturedHint', 'Erscheint als Karte im Startseiten-Hero. Nur eine Destination markieren.')),
                $image,
                $alt,
                TextField::create('ImageCredit', $this->fieldLabel('ImageCredit'))
                    ->setDescription(_t(self::class . '.ImageCreditHint', 'Pflicht bei fremden Bildern, z. B. „Foto: Monte Rei Golf & Country Club (Pressebereich)“.')),
                HeaderField::create('DestinationFacts', _t(self::class . '.FactsHeader', 'Faktenleiste'), 3),
                TextField::create('BestTime', $this->fieldLabel('BestTime'))->setDescription('z. B. „Feb – Mai, Sep – Nov“'),
                TextField::create('FlightInfo', $this->fieldLabel('FlightInfo'))->setDescription('z. B. „ca. 3 Std. ab Frankfurt nach Faro“'),
                TextField::create('Climate', $this->fieldLabel('Climate'))->setDescription('z. B. „Winter 15 – 18 °C“'),
                TextField::create('Character', $this->fieldLabel('Character'))->setDescription('z. B. „Klippen, Pinien, Parkland“'),
                $this->monthRatingsField(),
                DateField::create('FactsCheckedAt', $this->fieldLabel('FactsCheckedAt')),
                TextareaField::create('Sources', $this->fieldLabel('Sources'))->setRows(4)
                    ->setDescription(_t(self::class . '.SourcesHint', 'Eine Quelle pro Zeile: „Titel | https://…“. Wird unter den Plätzen angezeigt.')),
            ]);

            $fields->addFieldToTab('Root.Main', HTMLEditorField::create('Intro', $this->fieldLabel('Intro'))->setRows(12), 'ElementalArea');

            if ($this->isInDB()) {
                $courses = GridFieldConfig_RecordEditor::create(30)->addComponent(GridFieldOrderableRows::create('Sort'));
                $fields->addFieldToTab('Root.Golfplätze', GridField::create('Courses', $this->fieldLabel('Courses'), $this->Courses(), $courses));
                $fields->addFieldToTab('Root.Angebote', GridField::create('Offers', $this->fieldLabel('Offers'), $this->Offers(), GridFieldConfig_RelationEditor::create(20)));
            } else {
                $fields->addFieldToTab('Root.Golfplätze', LiteralField::create('CoursesNote', '<p class="alert alert-info">'
                    . _t(self::class . '.SaveFirst', 'Seite zuerst speichern, dann Golfplätze und Angebote zuordnen.') . '</p>'));
            }
        });

        return parent::getCMSFields();
    }

    /**
     * Twelve dropdowns (one per month) bound to the 12-character MonthRatings string via MonthRating1…12.
     */
    private function monthRatingsField(): FieldGroup
    {
        $options = (array) $this->config()->get('month_rating_labels');
        $dropdowns = [];
        foreach (self::monthNames() as $number => $name) {
            $dropdowns[] = DropdownField::create('MonthRating' . $number, mb_substr($name, 0, 3), $options);
        }

        return FieldGroup::create($this->fieldLabel('MonthRatings'), $dropdowns)
            ->setDescription(_t(self::class . '.MonthRatingsHint', 'Für die Reisezeit-Grafik und den Monatsfilter. „Ideal“ und „Gut“ zählen als passend.'));
    }

    public function onBeforeWrite(): void
    {
        parent::onBeforeWrite();

        $ratings = str_split(str_pad((string) $this->MonthRatings, 12, 'g'));
        $changed = false;
        foreach (range(1, 12) as $month) {
            $value = $this->record['MonthRating' . $month] ?? null;
            if (is_string($value) && $value !== '' && array_key_exists($value, (array) $this->config()->get('month_rating_labels'))) {
                $ratings[$month - 1] = $value;
                $changed = true;
            }
            unset($this->record['MonthRating' . $month]);
        }
        if ($changed) {
            $this->MonthRatings = implode('', array_slice($ratings, 0, 12));
        }
    }

    /**
     * Virtual fields MonthRating1…12 for the CMS dropdowns (read from / written to MonthRatings).
     */
    public function hasField(string $fieldName): bool
    {
        return parent::hasField($fieldName) || (bool) preg_match('/^MonthRating(1[0-2]|[1-9])$/', $fieldName);
    }

    public function getField(string $field): mixed
    {
        if (preg_match('/^MonthRating(1[0-2]|[1-9])$/', $field, $m) && !array_key_exists($field, $this->record)) {
            return $this->ratingFor((int) $m[1]);
        }

        return parent::getField($field);
    }

    public function validate(): ValidationResult
    {
        $result = parent::validate();
        $this->validateImageAlt($result);
        if (mb_strlen((string) $this->Teaser) > 200) {
            $result->addFieldError('Teaser', _t(self::class . '.TeaserTooLong', 'Bitte höchstens 200 Zeichen.'));
        }

        return $result;
    }

    public function ratingFor(int $month): string
    {
        $ratings = str_pad((string) $this->MonthRatings, 12, 'g');

        return $ratings[$month - 1] ?? 'g';
    }

    public function getRegionTitle(): string
    {
        return self::regionNames()[(string) $this->WorldRegion] ?? '';
    }

    /**
     * Short kicker for cards: country, or the world region when the destination is a country itself.
     */
    public function getCardEyebrow(): string
    {
        return $this->Country && $this->Country !== $this->Title ? (string) $this->Country : $this->getRegionTitle();
    }

    public function getEyebrowText(): string
    {
        return trim(implode(' · ', array_filter([(string) $this->Country, $this->getRegionTitle()])), ' ·');
    }

    /**
     * Months for the travel-time chart and its legend (only ratings that occur).
     */
    public function getSeasonMonths(): ArrayList
    {
        $labels = (array) $this->config()->get('month_rating_labels');
        $list = ArrayList::create();
        foreach (self::monthNames() as $number => $name) {
            $rating = $this->ratingFor($number);
            $list->push(ArrayData::create([
                'Short' => mb_substr($name, 0, 3),
                'Name' => $name,
                'Rating' => $rating,
                'RatingLabel' => $labels[$rating] ?? '',
            ]));
        }

        return $list;
    }

    public function getSeasonLegend(): ArrayList
    {
        $labels = (array) $this->config()->get('month_rating_labels');
        $used = array_unique(str_split(str_pad((string) $this->MonthRatings, 12, 'g')));
        $list = ArrayList::create();
        foreach ($labels as $key => $label) {
            if (in_array($key, $used, true)) {
                $list->push(ArrayData::create(['Rating' => $key, 'Label' => $label]));
            }
        }

        return $list;
    }

    /**
     * Text alternative for the travel-time chart.
     */
    public function getSeasonSummary(): string
    {
        $parts = [];
        foreach ($this->getSeasonMonths() as $month) {
            $parts[] = $month->Name . ': ' . $month->RatingLabel;
        }

        return implode(', ', $parts);
    }

    public function getHasSeason(): bool
    {
        return (string) $this->MonthRatings !== '' && (string) $this->MonthRatings !== 'gggggggggggg';
    }

    /**
     * @return HasManyList<Course>
     */
    public function getSortedCourses(): HasManyList
    {
        return $this->Courses()->sort('Sort');
    }

    /**
     * Active affiliate/partner offers assigned to this destination.
     */
    public function getActiveOffers(): \SilverStripe\Model\List\SS_List
    {
        return Offer::activeList($this->Offers());
    }

    public function getSourceList(): ArrayList
    {
        return self::parseSources((string) $this->Sources);
    }

    public static function parseSources(string $sources): ArrayList
    {
        $list = ArrayList::create();
        foreach (preg_split('/\R/', $sources) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            [$title, $url] = array_pad(array_map('trim', explode('|', $line, 2)), 2, '');
            if ($url === '' && preg_match('#^https?://#', $title)) {
                $url = $title;
                $title = (string) parse_url($title, PHP_URL_HOST);
            }
            $list->push(ArrayData::create(['Title' => $title, 'URL' => preg_match('#^https?://#', $url) ? $url : '']));
        }

        return $list;
    }

    /**
     * Other destinations of the same region (fallback: any), for "Ähnliche Destinationen".
     *
     * @return DataList<DestinationPage>
     */
    public function getRelatedDestinations(int $limit = 3): DataList
    {
        $same = self::get()->filter(['ShowInMenus' => true, 'WorldRegion' => $this->WorldRegion])->exclude('ID', $this->ID)->sort('Sort');
        if ($same->count() >= $limit) {
            return $same->limit($limit);
        }

        return self::get()->filter('ShowInMenus', true)->exclude('ID', $this->ID)->sort('Sort')->limit($limit);
    }

    /**
     * Child resort profiles (visible).
     *
     * @return DataList<ResortPage>
     */
    public function getResorts(): DataList
    {
        return ResortPage::get()->filter(['ParentID' => $this->ID, 'ShowInMenus' => true])->sort('Sort');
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
