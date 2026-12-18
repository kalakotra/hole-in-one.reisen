<?php

declare(strict_types=1);

namespace App\Elements;

use SilverStripe\Blog\Model\BlogCategory;
use SilverStripe\Blog\Model\BlogPost;
use SilverStripe\Forms\CheckboxField;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\NumericField;
use SilverStripe\Forms\TextareaField;
use SilverStripe\Model\List\SS_List;
use SilverStripe\ORM\FieldType\DBDatetime;
use YouWillLikeIT\Elements\Elements\ElementBase;

/**
 * Magazine teasers: newest articles, optionally of one category. Layout "feature" = one large teaser plus a
 * list, "grid" = equal cards. Optional tall ad (placement "sidebar") beside the teasers.
 *
 * @property string $Intro
 * @property int $CategoryID
 * @property int $Limit
 * @property string $Layout
 * @property bool $ShowSidebarAd
 * @method BlogCategory Category()
 */
class ElementArticleTeasers extends ElementBase
{
    private static string $table_name = 'App_ElementArticleTeasers';

    private static string $icon = 'font-icon-news';

    private static string $singular_name = 'Magazin-Teaser';

    private static string $plural_name = 'Magazin-Teaser';

    private static string $class_description = 'Neueste Magazinartikel, optional einer Kategorie';

    private static array $db = [
        'Intro' => 'Text',
        'Limit' => 'Int',
        'Layout' => "Enum('feature,grid','feature')",
        'ShowSidebarAd' => 'Boolean',
    ];

    private static array $has_one = [
        'Category' => BlogCategory::class,
    ];

    private static array $defaults = [
        'Limit' => 3,
        'Layout' => 'feature',
    ];

    public function fieldLabels($includerelations = true): array
    {
        $labels = parent::fieldLabels($includerelations);
        $labels['Intro'] = _t(self::class . '.Intro', 'Einleitung');
        $labels['Category'] = _t(self::class . '.Category', 'Nur Kategorie');
        $labels['Limit'] = _t(self::class . '.Limit', 'Anzahl Artikel');
        $labels['Layout'] = _t(self::class . '.Layout', 'Darstellung');
        $labels['ShowSidebarAd'] = _t(self::class . '.ShowSidebarAd', 'Werbeplatz „Seitenleiste“ daneben');

        return $labels;
    }

    public function getCMSFields(): FieldList
    {
        $this->beforeUpdateCMSFields(function (FieldList $fields): void {
            $fields->removeByName(['CategoryID', 'Limit', 'Layout', 'ShowSidebarAd']);
            $fields->replaceField('Intro', TextareaField::create('Intro', $this->fieldLabel('Intro'))->setRows(3));
            $fields->addFieldsToTab('Root.Main', [
                DropdownField::create('CategoryID', $this->fieldLabel('Category'), BlogCategory::get()->sort('Title')->map('ID', 'Title'))
                    ->setEmptyString(_t(self::class . '.AllCategories', 'Alle Kategorien')),
                NumericField::create('Limit', $this->fieldLabel('Limit')),
                DropdownField::create('Layout', $this->fieldLabel('Layout'), [
                    'feature' => _t(self::class . '.LayoutFeature', 'Ein großer Artikel, weitere als Liste'),
                    'grid' => _t(self::class . '.LayoutGrid', 'Gleich große Karten'),
                ]),
                CheckboxField::create('ShowSidebarAd', $this->fieldLabel('ShowSidebarAd')),
            ]);
        });

        return parent::getCMSFields();
    }

    public function getSummary(): string
    {
        $category = $this->Category();

        return _t(self::class . '.Summary', '{count} neueste Artikel', ['count' => (int) $this->Limit ?: 3])
            . ($category && $category->exists() ? ' · ' . $category->Title : '');
    }

    /**
     * @return SS_List<BlogPost>
     */
    public function getArticles(): SS_List
    {
        $list = BlogPost::get()->filter('PublishDate:LessThanOrEqual', DBDatetime::now()->Rfc2822())->sort('PublishDate', 'DESC');
        $category = $this->Category();
        if ($category && $category->exists()) {
            $list = $list->filter('Categories.ID', $category->ID);
        }

        return $list->limit(max(1, (int) $this->Limit ?: 3));
    }

    public function getFirstArticle(): ?BlogPost
    {
        return $this->getArticles()->first();
    }

    /**
     * @return SS_List<BlogPost>
     */
    public function getFurtherArticles(): SS_List
    {
        $first = $this->getFirstArticle();

        return $first ? $this->getArticles()->exclude('ID', $first->ID) : $this->getArticles();
    }

    public function getItemHeadingTag(): string
    {
        return $this->Heading() ? $this->getChildHeadingTag() : $this->getHeadingTag();
    }
}
