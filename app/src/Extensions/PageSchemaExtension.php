<?php

declare(strict_types=1);

namespace App\Extensions;

use App\Pages\DestinationPage;
use App\Pages\ResortPage;
use DorsetDigital\SchemaManager\Control\SchemaIDs;
use DorsetDigital\SchemaManager\Model\Schema\GenericSchema;
use DorsetDigital\SchemaManager\Model\Schema\WebPageSchema;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Core\Extension;
use SilverStripe\i18n\i18n;

/**
 * Page-level structured data, added to the schema-manager graph:
 * - WebPage: inLanguage from the current locale;
 * - DestinationPage: TouristDestination with its golf courses (GolfCourse) as containsPlace;
 * - ResortPage: GolfCourse (or Resort when it has a hotel category) with address locality and website.
 * No Review/Rating markup: the magazine publishes no sourced ratings.
 *
 * @extends Extension<SiteTree>
 */
class PageSchemaExtension extends Extension
{
    /**
     * @param array<int, mixed> $entities
     */
    protected function updateSchemaManagerEntities(array &$entities): void
    {
        $page = $this->getOwner();
        $language = str_replace('_', '-', (string) i18n::get_locale());

        foreach ($entities as $entity) {
            if ($entity instanceof WebPageSchema) {
                $entity->update(['inLanguage' => $language]);
            }
        }

        if ($page instanceof DestinationPage) {
            $entities[] = GenericSchema::fromArray(self::destination($page))->setMainEntityOfPage($page->AbsoluteLink());

            return;
        }

        if ($page instanceof ResortPage) {
            $entities[] = GenericSchema::fromArray(self::resort($page))->setMainEntityOfPage($page->AbsoluteLink());
        }
    }

    /**
     * @return array<string, mixed>
     */
    public static function destination(DestinationPage $page): array
    {
        $data = [
            '@id' => SchemaIDs::forEntity('destination', 'page-' . $page->ID),
            '@type' => 'TouristDestination',
            'name' => (string) $page->Title,
            'url' => $page->AbsoluteLink(),
        ];
        $description = $page->MetaDescription ?: $page->Teaser;
        if ($description) {
            $data['description'] = (string) $description;
        }
        if ($page->Country && $page->Country !== $page->Title) {
            $data['containedInPlace'] = ['@type' => 'Country', 'name' => (string) $page->Country];
        }
        $image = $page->getLeadImage();
        if ($image) {
            $data['image'] = $image->getAbsoluteURL();
        }
        $data['touristType'] = 'Golfer';

        $places = [];
        foreach ($page->getSortedCourses() as $course) {
            $place = ['@type' => 'GolfCourse', 'name' => (string) $course->Name];
            if ($course->Website) {
                $place['url'] = (string) $course->Website;
            }
            if ($course->Location) {
                $place['address'] = ['@type' => 'PostalAddress', 'addressLocality' => (string) $course->Location];
            }
            $places[] = $place;
        }
        if ($places) {
            $data['containsPlace'] = $places;
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    public static function resort(ResortPage $page): array
    {
        $data = [
            '@id' => SchemaIDs::forEntity('resort', 'page-' . $page->ID),
            '@type' => (int) $page->HotelStars > 0 ? ['GolfCourse', 'Resort'] : 'GolfCourse',
            'name' => (string) $page->Title,
            'url' => $page->Website ?: $page->AbsoluteLink(),
        ];
        $description = $page->MetaDescription ?: $page->Teaser;
        if ($description) {
            $data['description'] = (string) $description;
        }
        if ($page->Location) {
            $data['address'] = ['@type' => 'PostalAddress', 'addressLocality' => (string) $page->Location];
        }
        $destination = $page->Destination();
        if ($destination) {
            $data['containedInPlace'] = SchemaIDs::ref(SchemaIDs::forEntity('destination', 'page-' . $destination->ID));
        }
        $image = $page->getLeadImage();
        if ($image) {
            $data['image'] = $image->getAbsoluteURL();
        }

        return $data;
    }
}
