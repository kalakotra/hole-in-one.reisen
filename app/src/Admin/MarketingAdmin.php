<?php

declare(strict_types=1);

namespace App\Admin;

use App\Models\AdSlot;
use App\Models\Offer;
use SilverStripe\Admin\ModelAdmin;
use SilverStripe\Forms\GridField\GridFieldConfig;
use Symbiote\GridFieldExtensions\GridFieldOrderableRows;

/**
 * "Werbung": ad placements (direct campaigns / AdSense) and affiliate/partner offers.
 */
class MarketingAdmin extends ModelAdmin
{
    private static string $url_segment = 'werbung';

    private static string $menu_title = 'Werbung';

    private static string $menu_icon_class = 'font-icon-chart-line';

    private static array $managed_models = [
        'werbeplaetze' => [
            'dataClass' => AdSlot::class,
            'title' => 'Werbeplätze',
        ],
        'angebote' => [
            'dataClass' => Offer::class,
            'title' => 'Angebote (Affiliate)',
        ],
    ];

    public $showImportForm = false;

    protected function getGridFieldConfig(): GridFieldConfig
    {
        $config = parent::getGridFieldConfig();
        if ($this->modelClass === Offer::class) {
            $config->addComponent(GridFieldOrderableRows::create('Sort'));
        }

        return $config;
    }
}
