<?php

declare(strict_types=1);

namespace App\Extensions;

use App\Pages\DestinationPage;
use DOMDocument;
use DOMElement;
use DOMXPath;
use SilverStripe\Blog\Model\BlogPost;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\TextareaField;
use SilverStripe\Forms\TextField;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Model\List\SS_List;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\ORM\FieldType\DBField;
use SilverStripe\ORM\FieldType\DBHTMLText;
use SilverStripe\View\Parsers\URLSegmentFilter;

/**
 * Magazine article additions: alt text and credit for the featured image, sources, a related destination
 * (teaser box), reading time, table of contents from the H2 headings, and the body split in two halves so
 * the in-content ad can sit between them.
 *
 * @property string $FeaturedImageAlt
 * @property string $ImageCredit
 * @property string $Sources
 * @property int $RelatedDestinationID
 * @method DestinationPage RelatedDestination()
 * @extends Extension<BlogPost>
 */
class BlogPostExtension extends Extension
{
    private static array $db = [
        'FeaturedImageAlt' => 'Varchar(255)',
        'ImageCredit' => 'Varchar(255)',
        'Sources' => 'Text',
    ];

    private static array $has_one = [
        'RelatedDestination' => DestinationPage::class,
    ];

    /**
     * @var array<int, array{html: string, toc: array<int, array{id: string, title: string}>}>
     */
    private array $parsed = [];

    protected function updateCMSFields(FieldList $fields): void
    {
        $owner = $this->getOwner();
        $fields->addFieldsToTab('Root.Main', [
            TextField::create('FeaturedImageAlt', _t(self::class . '.FeaturedImageAlt', 'Alternativtext des Beitragsbilds'))
                ->setDescription(_t(self::class . '.FeaturedImageAltHint', 'Pflicht, sobald ein Beitragsbild gesetzt ist.')),
            TextField::create('ImageCredit', _t(self::class . '.ImageCredit', 'Bildquelle / Lizenz')),
        ], 'Content');

        $fields->addFieldsToTab('Root.Main', [
            DropdownField::create('RelatedDestinationID', _t(self::class . '.RelatedDestination', 'Passende Destination (Hinweisbox)'),
                DestinationPage::get()->sort('Title')->map('ID', 'Title'))
                ->setEmptyString(_t(self::class . '.None', '– keine –')),
            TextareaField::create('Sources', _t(self::class . '.Sources', 'Quellen'))->setRows(4)
                ->setDescription(_t(self::class . '.SourcesHint', 'Eine Quelle pro Zeile: „Titel | https://…“. Wird unter dem Artikel angezeigt.')),
        ]);

        if ($owner->FeaturedImageID && !$owner->FeaturedImageAlt) {
            $fields->dataFieldByName('FeaturedImageAlt')?->setRightTitle(_t(self::class . '.AltMissing', 'Bitte ausfüllen.'));
        }
    }

    protected function updateValidate(\SilverStripe\Core\Validation\ValidationResult $result): void
    {
        $owner = $this->getOwner();
        if ((int) $owner->FeaturedImageID > 0 && trim((string) $owner->FeaturedImageAlt) === '') {
            $result->addFieldError('FeaturedImageAlt', _t(self::class . '.AltRequired', 'Bitte einen Alternativtext für das Beitragsbild eingeben.'));
        }
    }

    public function getReadingMinutes(): int
    {
        $words = str_word_count(strip_tags((string) $this->getOwner()->Content), 0, 'ÄÖÜäöüß');

        return max(1, (int) round($words / 200));
    }

    /**
     * Content with id attributes on every H2 (for the table of contents), cached per request.
     *
     * @return array{html: string, toc: array<int, array{id: string, title: string}>}
     */
    private function parse(): array
    {
        $owner = $this->getOwner();
        $key = (int) $owner->ID;
        if (isset($this->parsed[$key])) {
            return $this->parsed[$key];
        }

        $html = (string) $owner->Content;
        $result = ['html' => $html, 'toc' => []];
        if (trim($html) === '') {
            return $this->parsed[$key] = $result;
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="hio-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $filter = URLSegmentFilter::create();
        $used = [];
        foreach ((new DOMXPath($doc))->query('//h2') ?: [] as $heading) {
            if (!$heading instanceof DOMElement) {
                continue;
            }
            $title = trim($heading->textContent);
            $id = $heading->getAttribute('id') ?: ($filter->filter($title) ?: 'abschnitt');
            $base = $id;
            $i = 2;
            while (isset($used[$id])) {
                $id = $base . '-' . $i++;
            }
            $used[$id] = true;
            $heading->setAttribute('id', $id);
            $result['toc'][] = ['id' => $id, 'title' => $title];
        }

        $root = $doc->getElementById('hio-root');
        $out = '';
        if ($root) {
            foreach ($root->childNodes as $child) {
                $out .= $doc->saveHTML($child);
            }
        }
        $result['html'] = $out;

        return $this->parsed[$key] = $result;
    }

    public function getTocItems(): ArrayList
    {
        return ArrayList::create(array_map(
            static fn (array $item): ArrayData => ArrayData::create(['ID' => $item['id'], 'Title' => $item['title']]),
            $this->parse()['toc']
        ));
    }

    /**
     * Table of contents only for articles with at least three sections.
     */
    public function getHasToc(): bool
    {
        return count($this->parse()['toc']) >= 3;
    }

    /**
     * Body before / after the second H2 (the in-content ad sits between). Without two H2 everything is in part 1.
     */
    public function getContentPartOne(): DBHTMLText
    {
        return $this->contentPart(0);
    }

    public function getContentPartTwo(): DBHTMLText
    {
        return $this->contentPart(1);
    }

    private function contentPart(int $part): DBHTMLText
    {
        $html = $this->parse()['html'];
        $toc = $this->parse()['toc'];
        $split = null;
        if (count($toc) >= 2) {
            $marker = '<h2 id="' . $toc[1]['id'] . '"';
            $pos = strpos($html, $marker);
            if ($pos !== false) {
                $split = $pos;
            }
        }
        $value = $split === null ? ($part === 0 ? $html : '') : ($part === 0 ? substr($html, 0, $split) : substr($html, $split));

        /** @var DBHTMLText $field */
        $field = DBField::create_field('HTMLText', $value);

        return $field;
    }

    public function getSourceList(): ArrayList
    {
        return DestinationPage::parseSources((string) $this->getOwner()->Sources);
    }

    public function getFeaturedImageAltText(): string
    {
        $owner = $this->getOwner();

        return trim((string) ($owner->FeaturedImageAlt ?: $owner->Title));
    }

    public function getPrimaryCategory(): ?\SilverStripe\Blog\Model\BlogCategory
    {
        return $this->getOwner()->Categories()->sort('Title')->first();
    }

    /**
     * Newest other articles, same category first.
     *
     * @return SS_List<BlogPost>
     */
    public function getRelatedArticles(int $limit = 3): SS_List
    {
        $owner = $this->getOwner();
        $now = DBDatetime::now()->Rfc2822();
        $base = BlogPost::get()->exclude('ID', $owner->ID)->filter('PublishDate:LessThanOrEqual', $now)->sort('PublishDate', 'DESC');
        $category = $this->getPrimaryCategory();
        $ids = $category ? $base->filter('Categories.ID', $category->ID)->limit($limit)->column('ID') : [];
        if (count($ids) < $limit) {
            $ids = array_unique(array_merge($ids, $base->exclude('ID', $ids ?: [0])->limit($limit - count($ids))->column('ID')));
        }

        return BlogPost::get()->filter('ID', $ids ?: [0])->sort('PublishDate', 'DESC');
    }

    public function getLeadImage(): ?\SilverStripe\Assets\Image
    {
        $image = $this->getOwner()->FeaturedImage();

        return $image && $image->exists() ? $image : null;
    }

    public function getCardText(): string
    {
        $owner = $this->getOwner();

        return trim(strip_tags((string) ($owner->Summary ?: $owner->MetaDescription)));
    }
}
