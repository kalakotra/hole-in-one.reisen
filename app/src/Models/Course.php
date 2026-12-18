<?php

declare(strict_types=1);

namespace App\Models;

use App\Pages\ResortPage;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Core\Validation\ValidationResult;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\NumericField;
use SilverStripe\Forms\TextareaField;
use SilverStripe\Forms\TextField;
use SilverStripe\Forms\TreeDropdownField;
use SilverStripe\ORM\DataObject;
use SilverStripe\Security\Member;
use SilverStripe\Versioned\Versioned;

/**
 * Golf course on a destination or resort page (course list "Die besten Golfplätze …").
 *
 * @property string $Name
 * @property int $Holes
 * @property int $Par
 * @property string $Architect
 * @property string $Location
 * @property string $Text
 * @property string $Website
 * @property int $Sort
 * @property int $PageID
 * @property int $ProfilePageID
 * @method SiteTree Page()
 * @method ResortPage ProfilePage()
 */
class Course extends DataObject
{
    private static string $table_name = 'App_Course';

    private static string $singular_name = 'Golfplatz';

    private static string $plural_name = 'Golfplätze';

    private static array $db = [
        'Name' => 'Varchar(150)',
        'Holes' => 'Int',
        'Par' => 'Int',
        'Architect' => 'Varchar(150)',
        'Location' => 'Varchar(150)',
        'Text' => 'Text',
        'Website' => 'Varchar(255)',
        'Sort' => 'Int',
    ];

    private static array $has_one = [
        'Page' => SiteTree::class,
        'ProfilePage' => ResortPage::class,
    ];

    private static array $extensions = [
        Versioned::class,
    ];

    private static string $default_sort = 'Sort ASC';

    private static array $summary_fields = [
        'Name',
        'HolesLabel',
        'Architect',
        'Location',
    ];

    private static array $defaults = [
        'Holes' => 18,
    ];

    public function fieldLabels($includerelations = true): array
    {
        $labels = parent::fieldLabels($includerelations);
        $labels['Name'] = _t(self::class . '.Name', 'Name');
        $labels['Holes'] = _t(self::class . '.Holes', 'Löcher');
        $labels['HolesLabel'] = $labels['Holes'];
        $labels['Par'] = _t(self::class . '.Par', 'Par');
        $labels['Architect'] = _t(self::class . '.Architect', 'Architekt');
        $labels['Location'] = _t(self::class . '.Location', 'Lage');
        $labels['Text'] = _t(self::class . '.Text', 'Kurzbeschreibung');
        $labels['Website'] = _t(self::class . '.Website', 'Offizielle Website');
        $labels['ProfilePage'] = _t(self::class . '.ProfilePage', 'Eigene Profilseite');

        return $labels;
    }

    public function getCMSFields(): FieldList
    {
        $this->beforeUpdateCMSFields(function (FieldList $fields): void {
            $fields->removeByName(['PageID', 'Sort', 'ProfilePageID']);
            $fields->replaceField('Holes', DropdownField::create('Holes', $this->fieldLabel('Holes'), [9 => '9', 18 => '18', 27 => '27', 36 => '36', 45 => '45', 54 => '54']));
            $fields->replaceField('Par', NumericField::create('Par', $this->fieldLabel('Par'))
                ->setDescription(_t(self::class . '.ParHint', 'Leer lassen (0), wenn nicht aus einer Quelle belegt.')));
            $fields->replaceField('Text', TextareaField::create('Text', $this->fieldLabel('Text'))->setRows(3)
                ->setDescription(_t(self::class . '.TextHint', 'Ein bis zwei Sätze: Charakter, Signature Hole, Besonderheit.')));
            $fields->replaceField('Website', TextField::create('Website', $this->fieldLabel('Website'))->setDescription('https://…'));
            $fields->addFieldToTab('Root.Main', TreeDropdownField::create('ProfilePageID', $this->fieldLabel('ProfilePage'), SiteTree::class)
                ->setFilterFunction(static fn ($node): bool => $node instanceof ResortPage || $node->Children()->exists())
                ->setDescription(_t(self::class . '.ProfilePageHint', 'Optional: Resort-/Clubseite, auf die „Profil“ verlinkt.')));
        });

        return parent::getCMSFields();
    }

    public function validate(): ValidationResult
    {
        $result = parent::validate();
        if (trim((string) $this->Name) === '') {
            $result->addFieldError('Name', _t(self::class . '.NameRequired', 'Bitte den Namen des Platzes eingeben.'));
        }
        $website = trim((string) $this->Website);
        if ($website !== '' && !preg_match('#^https?://#i', $website)) {
            $result->addFieldError('Website', _t(self::class . '.WebsiteInvalid', 'Bitte eine vollständige Adresse mit https:// angeben.'));
        }

        return $result;
    }

    public function getTitle(): string
    {
        return (string) $this->Name;
    }

    public function getHolesLabel(): string
    {
        return (int) $this->Holes > 0 ? $this->Holes . ' Löcher' : '';
    }

    /**
     * "Jack Nicklaus · 18 Löcher · Par 72 · Vila Nova de Cacela"
     */
    public function getMetaLine(): string
    {
        return implode(' · ', array_filter([
            (string) $this->Architect,
            $this->getHolesLabel(),
            (int) $this->Par > 0 ? 'Par ' . $this->Par : '',
            (string) $this->Location,
        ]));
    }

    public function getNumberLabel(): string
    {
        $position = 1;
        if ($this->PageID) {
            $position = (int) self::get()->filter('PageID', $this->PageID)->filter('Sort:LessThan', $this->Sort)->count() + 1;
        }

        return str_pad((string) $position, 2, '0', STR_PAD_LEFT);
    }

    public function getProfileLink(): string
    {
        $profile = $this->ProfilePage();

        return $profile && $profile->exists() && $profile->isPublished() ? $profile->Link() : '';
    }

    // Permissions follow the owning page.
    public function canView($member = null): bool
    {
        return $this->Page()->exists() ? $this->Page()->canView($member) : parent::canView($member);
    }

    public function canEdit($member = null): bool
    {
        return $this->Page()->exists() ? $this->Page()->canEdit($member) : parent::canEdit($member);
    }

    public function canDelete($member = null): bool
    {
        return $this->canEdit($member);
    }

    public function canCreate($member = null, $context = []): bool
    {
        return \SilverStripe\Security\Permission::checkMember($member ?? \SilverStripe\Security\Security::getCurrentUser(), 'CMS_ACCESS_CMSMain');
    }
}
