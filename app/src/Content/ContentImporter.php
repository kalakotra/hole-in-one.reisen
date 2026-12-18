<?php

declare(strict_types=1);

namespace App\Content;

use App\Models\Course;
use App\Pages\DestinationHolderPage;
use App\Pages\DestinationPage;
use App\Pages\ResortPage;
use DNADesign\Elemental\Models\ElementalArea;
use InvalidArgumentException;
use RuntimeException;
use SilverStripe\Assets\Folder;
use SilverStripe\Assets\Image;
use SilverStripe\Blog\Model\Blog;
use SilverStripe\Blog\Model\BlogCategory;
use SilverStripe\Blog\Model\BlogPost;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Control\Director;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\ORM\FieldType\DBDatetime;
use YouWillLikeIT\Elements\Elements\ElementFaq;
use YouWillLikeIT\Elements\Elements\ElementTextMedia;
use YouWillLikeIT\Elements\Models\FaqItem;

/**
 * Imports content JSON (format: docs/content-format.md) as destination pages, resort profiles or magazine
 * articles. Used by the seed task (app/content/**) and by `sake tasks:import-content` for new content
 * produced with the "Content-Ingest" skill.
 *
 * Idempotent: records are matched by URL segment (+ parent). Existing pages are updated; their blocks
 * (sections, FAQ) and courses are replaced. Without $publish, changes stay in draft.
 */
class ContentImporter
{
    use Injectable;

    public const IMAGE_DIRS = ['app/content/images', 'app/seed/images'];

    /** @var array<string, string> file name => title of images that were referenced but not found */
    private array $missingImages = [];

    public function __construct(private bool $publish = false)
    {
    }

    /**
     * @return array<string, string>
     */
    public function getMissingImages(): array
    {
        return $this->missingImages;
    }

    /**
     * @return string one-line result, e.g. "Destination algarve aktualisiert (veröffentlicht)"
     */
    public function importFile(string $path): string
    {
        if (!is_file($path)) {
            throw new InvalidArgumentException('Datei nicht gefunden: ' . $path);
        }
        $data = json_decode((string) file_get_contents($path), true, 64, JSON_THROW_ON_ERROR);
        if (!is_array($data)) {
            throw new InvalidArgumentException('Kein JSON-Objekt: ' . $path);
        }

        return $this->import($data);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function import(array $data): string
    {
        $this->require($data, ['type', 'slug', 'title', 'metaTitle', 'metaDescription']);
        $slug = (string) $data['slug'];
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            throw new InvalidArgumentException('Ungültiger slug „' . $slug . '“ (nur a–z, 0–9, Bindestrich).');
        }

        return match ((string) $data['type']) {
            'destination' => $this->destination($data),
            'resort' => $this->resort($data),
            'article' => $this->article($data),
            default => throw new InvalidArgumentException('Unbekannter type „' . $data['type'] . '“ (destination|resort|article).'),
        };
    }

    // ---------------------------------------------------------------------

    /**
     * @param array<string, mixed> $data
     */
    private function destination(array $data): string
    {
        $this->require($data, ['country', 'region', 'teaser', 'intro']);
        $holder = DestinationHolderPage::get()->first();
        if (!$holder) {
            throw new RuntimeException('Keine Destinationsübersicht vorhanden – zuerst tasks:seed-site ausführen.');
        }
        if (!array_key_exists((string) $data['region'], DestinationPage::regionNames())) {
            throw new InvalidArgumentException('Unbekannte region „' . $data['region'] . '“ (' . implode('|', array_keys(DestinationPage::regionNames())) . ').');
        }

        /** @var DestinationPage $page */
        [$page, $isNew] = $this->findOrCreate(DestinationPage::class, (string) $data['slug'], $holder->ID);
        $facts = (array) ($data['facts'] ?? []);
        $page->update([
            'Title' => $data['title'],
            'MenuTitle' => $data['menuTitle'] ?? $data['title'],
            'MetaTitle' => $data['metaTitle'],
            'MetaDescription' => $data['metaDescription'],
            'Country' => $data['country'],
            'WorldRegion' => $data['region'],
            'Teaser' => $data['teaser'],
            'Intro' => $data['intro'],
            'BestTime' => $facts['bestTime'] ?? '',
            'FlightInfo' => $facts['flight'] ?? '',
            'Climate' => $facts['climate'] ?? '',
            'Character' => $facts['character'] ?? '',
            'MonthRatings' => $this->monthRatings($data['months'] ?? null),
            'FactsCheckedAt' => $data['factsCheckedAt'] ?? null,
            'Sources' => $this->sourcesText($data['sources'] ?? []),
            'IsFeatured' => (bool) ($data['featured'] ?? false),
        ]);
        if (isset($data['sort'])) {
            $page->Sort = (int) $data['sort'];
        }
        $this->applyImage($page, $data['image'] ?? null, 'Destinationen', 'Image', 'ImageAlt', 'ImageCredit');
        $page->write();

        $this->replaceCourses($page, (array) ($data['courses'] ?? []));
        $this->replaceBlocks($page, (array) ($data['sections'] ?? []), (array) ($data['faq'] ?? []));

        return $this->finish($page, 'Destination', $isNew);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function resort(array $data): string
    {
        $this->require($data, ['destination', 'teaser', 'intro']);
        $destination = DestinationPage::get()->filter('URLSegment', (string) $data['destination'])->first();
        if (!$destination) {
            throw new RuntimeException('Destination „' . $data['destination'] . '“ existiert nicht – zuerst die Destination importieren.');
        }

        /** @var ResortPage $page */
        [$page, $isNew] = $this->findOrCreate(ResortPage::class, (string) $data['slug'], $destination->ID);
        $page->update([
            'Title' => $data['title'],
            'MenuTitle' => $data['menuTitle'] ?? $data['title'],
            'MetaTitle' => $data['metaTitle'],
            'MetaDescription' => $data['metaDescription'],
            'Teaser' => $data['teaser'],
            'Intro' => $data['intro'],
            'Location' => $data['location'] ?? '',
            'Website' => $data['website'] ?? '',
            'HotelStars' => (int) ($data['hotelStars'] ?? 0),
            'Highlights' => implode("\n", array_map('strval', (array) ($data['highlights'] ?? []))),
            'FactsCheckedAt' => $data['factsCheckedAt'] ?? null,
            'Sources' => $this->sourcesText($data['sources'] ?? []),
        ]);
        $this->applyImage($page, $data['image'] ?? null, 'Resorts', 'Image', 'ImageAlt', 'ImageCredit');
        $page->write();

        $this->replaceCourses($page, (array) ($data['courses'] ?? []));
        $this->replaceBlocks($page, (array) ($data['sections'] ?? []), (array) ($data['faq'] ?? []));

        // Link the destination's course entries of this resort to the new profile page.
        foreach ((array) ($data['courses'] ?? []) as $courseData) {
            $match = Course::get()->filter(['PageID' => $destination->ID, 'Name' => (string) ($courseData['name'] ?? '')])->first();
            if ($match && (int) $match->ProfilePageID !== (int) $page->ID) {
                $match->ProfilePageID = $page->ID;
                $match->write();
                if ($this->publish) {
                    $match->publishSingle();
                }
            }
        }

        return $this->finish($page, 'Resort', $isNew);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function article(array $data): string
    {
        $this->require($data, ['category', 'summary', 'body']);
        $blog = Blog::get()->first();
        if (!$blog) {
            throw new RuntimeException('Kein Magazin (Blog) vorhanden – zuerst tasks:seed-site ausführen.');
        }

        /** @var BlogPost $post */
        [$post, $isNew] = $this->findOrCreate(BlogPost::class, (string) $data['slug'], $blog->ID);
        $post->update([
            'Title' => $data['title'],
            'MenuTitle' => $data['menuTitle'] ?? $data['title'],
            'MetaTitle' => $data['metaTitle'],
            'MetaDescription' => $data['metaDescription'],
            'Summary' => '<p>' . htmlspecialchars((string) $data['summary'], ENT_QUOTES) . '</p>',
            'Content' => $data['body'],
            'Sources' => $this->sourcesText($data['sources'] ?? []),
            'ShowInMenus' => false,
        ]);
        if (!$post->PublishDate || isset($data['date'])) {
            $post->PublishDate = isset($data['date']) ? $data['date'] . ' 09:00:00' : DBDatetime::now()->Rfc2822();
        }
        if (!empty($data['relatedDestination'])) {
            $post->RelatedDestinationID = (int) (DestinationPage::get()->filter('URLSegment', (string) $data['relatedDestination'])->first()?->ID ?? 0);
        }
        $this->applyImage($post, $data['image'] ?? null, 'Magazin', 'FeaturedImage', 'FeaturedImageAlt', 'ImageCredit');
        $post->write();

        $category = BlogCategory::get()->filter(['BlogID' => $blog->ID, 'Title' => (string) $data['category']])->first();
        if (!$category) {
            $category = BlogCategory::create(['Title' => (string) $data['category']]);
            $category->BlogID = $blog->ID;
            $category->write();
        }
        $post->Categories()->removeAll();
        $post->Categories()->add($category);

        return $this->finish($post, 'Artikel', $isNew);
    }

    // ---------------------------------------------------------------------

    /**
     * @template T of SiteTree
     * @param class-string<T> $class
     * @return array{0: T, 1: bool}
     */
    private function findOrCreate(string $class, string $slug, int $parentID): array
    {
        $existing = SiteTree::get()->filter(['URLSegment' => $slug, 'ParentID' => $parentID])->first();
        if ($existing && !$existing instanceof $class) {
            throw new RuntimeException('Unter „' . $slug . '“ liegt bereits eine Seite eines anderen Typs (' . $existing->ClassName . ').');
        }
        $page = $existing ?? $class::create();
        $page->URLSegment = $slug;
        $page->ParentID = $parentID;

        return [$page, !$existing];
    }

    private function finish(SiteTree $page, string $label, bool $isNew): string
    {
        if ($this->publish) {
            $page->publishRecursive();
        }

        return sprintf('%s „%s“ %s (%s) – %s', $label, $page->Title, $isNew ? 'angelegt' : 'aktualisiert',
            $this->publish ? 'veröffentlicht' : 'Entwurf', '/' . ltrim((string) $page->RelativeLink(), '/'));
    }

    /**
     * @param array<string, mixed> $data
     * @param array<int, string> $keys
     */
    private function require(array $data, array $keys): void
    {
        foreach ($keys as $key) {
            if (!isset($data[$key]) || $data[$key] === '' || $data[$key] === []) {
                throw new InvalidArgumentException('Pflichtfeld „' . $key . '“ fehlt.');
            }
        }
        if (isset($data['metaTitle']) && mb_strlen((string) $data['metaTitle']) > 60) {
            throw new InvalidArgumentException('metaTitle ist länger als 60 Zeichen: „' . $data['metaTitle'] . '“');
        }
        if (isset($data['metaDescription'])) {
            $length = mb_strlen((string) $data['metaDescription']);
            if ($length < 120 || $length > 160) {
                throw new InvalidArgumentException('metaDescription muss 120–160 Zeichen haben (hat ' . $length . ').');
            }
        }
    }

    /**
     * months: {"ideal":[3,4],"good":[..],"hot":[..],"rainy":[..],"cool":[..],"closed":[..]} → 12 characters.
     */
    private function monthRatings(mixed $months): string
    {
        if (is_string($months) && preg_match('/^[ighrcx]{12}$/', $months)) {
            return $months;
        }
        $ratings = array_fill(1, 12, 'g');
        $map = ['ideal' => 'i', 'good' => 'g', 'hot' => 'h', 'rainy' => 'r', 'cool' => 'c', 'closed' => 'x'];
        foreach ((array) $months as $key => $list) {
            if (!isset($map[$key])) {
                continue;
            }
            foreach ((array) $list as $month) {
                if ((int) $month >= 1 && (int) $month <= 12) {
                    $ratings[(int) $month] = $map[$key];
                }
            }
        }

        return implode('', $ratings);
    }

    /**
     * @param array<int, array{title?: string, url?: string}|string> $sources
     */
    private function sourcesText(array $sources): string
    {
        $lines = [];
        foreach ($sources as $source) {
            if (is_string($source)) {
                $lines[] = $source;
            } elseif (is_array($source) && !empty($source['url'])) {
                $lines[] = trim(($source['title'] ?? '') . ' | ' . $source['url'], ' |');
            }
        }

        return implode("\n", $lines);
    }

    /**
     * @param array<int, array<string, mixed>> $courses
     */
    private function replaceCourses(SiteTree $page, array $courses): void
    {
        foreach (Course::get()->filter('PageID', $page->ID) as $existing) {
            $existing->doArchive();
        }
        foreach (array_values($courses) as $i => $def) {
            if (empty($def['name'])) {
                continue;
            }
            $course = Course::create([
                'Name' => $def['name'],
                'Holes' => (int) ($def['holes'] ?? 18),
                'Par' => (int) ($def['par'] ?? 0),
                'Architect' => $def['architect'] ?? '',
                'Location' => $def['location'] ?? '',
                'Text' => $def['text'] ?? '',
                'Website' => $def['website'] ?? '',
                'Sort' => $i + 1,
            ]);
            $course->PageID = $page->ID;
            $course->write();
        }
    }

    /**
     * Free sections become text blocks, FAQ entries one FAQ block (FAQPage schema). Existing blocks are replaced.
     *
     * @param array<int, array{title?: string, html?: string, image?: array<string, string>}> $sections
     * @param array<int, array{0: string, 1: string}|array{q: string, a: string}> $faq
     */
    private function replaceBlocks(SiteTree $page, array $sections, array $faq): void
    {
        $area = $page->ElementalArea();
        if (!$area || !$area->exists()) {
            $area = ElementalArea::create();
            $area->OwnerClassName = $page->ClassName;
            $area->write();
            $page->ElementalAreaID = $area->ID;
            $page->write();
        }
        foreach ($area->Elements() as $element) {
            $element->doArchive();
        }

        $sort = 1;
        foreach ($sections as $section) {
            if (empty($section['html'])) {
                continue;
            }
            $block = ElementTextMedia::create([
                'Title' => $section['title'] ?? '',
                'ShowTitle' => !empty($section['title']),
                'Content' => $section['html'],
                'HeadingLevel' => 'h2',
                'Sort' => $sort++,
            ]);
            $block->ParentID = $area->ID;
            if (!empty($section['image']['file'])) {
                $image = $this->image((string) $section['image']['file'], 'Destinationen', (string) ($section['image']['alt'] ?? ''));
                if ($image) {
                    $block->ImageID = $image->ID;
                    $block->ImageAlt = (string) ($section['image']['alt'] ?? '');
                }
            }
            $block->write();
        }

        if ($faq) {
            $block = ElementFaq::create([
                'Title' => 'Häufige Fragen',
                'ShowTitle' => true,
                'HeadingLevel' => 'h2',
                'Sort' => $sort++,
            ]);
            $block->ParentID = $area->ID;
            $block->write();
            foreach (array_values($faq) as $i => $entry) {
                [$question, $answer] = isset($entry['q']) ? [$entry['q'], $entry['a'] ?? ''] : [$entry[0] ?? '', $entry[1] ?? ''];
                if ($question === '') {
                    continue;
                }
                $item = FaqItem::create([
                    'Question' => $question,
                    'Answer' => str_starts_with(trim((string) $answer), '<') ? $answer : '<p>' . htmlspecialchars((string) $answer, ENT_QUOTES) . '</p>',
                    'Sort' => $i + 1,
                ]);
                $item->ParentID = $block->ID;
                $item->write();
            }
        }
    }

    /**
     * @param array{file?: string, alt?: string, credit?: string}|null $image
     */
    private function applyImage(SiteTree $page, ?array $image, string $folder, string $relation, string $altField, string $creditField): void
    {
        if (!$image || empty($image['file'])) {
            return;
        }
        $file = $this->image((string) $image['file'], $folder, (string) ($image['alt'] ?? $page->Title));
        if ($file) {
            $page->setField($relation . 'ID', $file->ID);
            $page->setField($altField, (string) ($image['alt'] ?? ''));
            $page->setField($creditField, (string) ($image['credit'] ?? ''));
        }
    }

    private function image(string $fileName, string $folder, string $title): ?Image
    {
        $fileName = basename($fileName);
        $target = $folder . '/' . $fileName;
        $existing = Image::get()->filter('FileFilename', $target)->first();
        if ($existing) {
            return $existing;
        }

        foreach (self::IMAGE_DIRS as $dir) {
            $source = Director::baseFolder() . '/' . $dir . '/' . $fileName;
            if (is_file($source)) {
                Folder::find_or_make($folder);
                $image = Image::create();
                $image->setFromLocalFile($source, $target);
                $image->Title = $title;
                $image->write();
                $image->publishSingle();

                return $image;
            }
        }

        $this->missingImages[$fileName] = $title;

        return null;
    }
}
