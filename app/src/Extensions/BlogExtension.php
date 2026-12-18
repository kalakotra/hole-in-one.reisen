<?php

declare(strict_types=1);

namespace App\Extensions;

use SilverStripe\Blog\Model\Blog;
use SilverStripe\Blog\Model\BlogCategory;
use SilverStripe\Control\Controller;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\TextareaField;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;

/**
 * Magazine holder: lead text for the page header and the category filter links.
 *
 * @property string $Lead
 * @extends Extension<Blog>
 */
class BlogExtension extends Extension
{
    private static array $db = [
        'Lead' => 'Text',
    ];

    protected function updateCMSFields(FieldList $fields): void
    {
        $fields->addFieldToTab('Root.Main', TextareaField::create('Lead', _t(self::class . '.Lead', 'Einleitung im Kopfbereich'))->setRows(3), 'Content');
    }

    /**
     * "Alle" + every category with articles; the current one (URL /magazin/category/<slug>) is marked.
     */
    public function getCategoryFilters(): ArrayList
    {
        $owner = $this->getOwner();
        $request = Controller::curr()?->getRequest();
        $currentSlug = $request && $request->param('Action') === 'category' ? (string) $request->param('ID') : '';
        $list = ArrayList::create();
        $list->push(ArrayData::create(['Title' => _t(self::class . '.All', 'Alle'), 'Link' => $owner->Link(), 'Current' => $currentSlug === '']));
        foreach ($owner->Categories()->sort('Title') as $category) {
            /** @var BlogCategory $category */
            if (!$category->BlogPosts()->exists()) {
                continue;
            }
            $list->push(ArrayData::create([
                'Title' => $category->Title,
                'Link' => $category->getLink(),
                'Current' => $currentSlug === $category->URLSegment,
            ]));
        }

        return $list;
    }
}
