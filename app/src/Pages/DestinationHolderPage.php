<?php

declare(strict_types=1);

namespace App\Pages;

use Page;

/**
 * Destination overview (/destinationen). Blocks only: compact hero + destination grid with region/month filter.
 * Children are the destinations; regions are a field, not a page level.
 */
class DestinationHolderPage extends Page
{
    private static string $table_name = 'App_DestinationHolderPage';

    private static string $cms_icon_class = 'font-icon-p-map';

    private static string $singular_name = 'Destinationsübersicht';

    private static string $plural_name = 'Destinationsübersichten';

    private static string $class_description = 'Übersicht aller Destinationen (nur einmal verwenden)';

    private static array $allowed_children = [
        DestinationPage::class,
    ];

    private static string $default_child = DestinationPage::class;

    public function canCreate($member = null, $context = []): bool
    {
        return !self::get()->exists() && parent::canCreate($member, $context);
    }
}
