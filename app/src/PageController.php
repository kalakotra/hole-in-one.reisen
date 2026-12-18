<?php

declare(strict_types=1);

use App\Pages\DestinationPage;
use SilverStripe\CMS\Controllers\ContentController;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;

/**
 * @template T of Page
 * @extends ContentController<T>
 */
class PageController extends ContentController
{
    /**
     * Month options for search forms (hero search, destination filter). Selected value from ?month=.
     */
    public function MonthOptions(): ArrayList
    {
        $current = (int) $this->getRequest()->getVar('month');
        $list = ArrayList::create();
        foreach (DestinationPage::monthNames() as $number => $name) {
            $list->push(ArrayData::create(['Value' => $number, 'Title' => $name, 'Selected' => $number === $current]));
        }

        return $list;
    }

    /**
     * World-region options for search forms. Selected value from ?region=.
     */
    public function RegionOptions(): ArrayList
    {
        $current = (string) $this->getRequest()->getVar('region');
        $list = ArrayList::create();
        foreach (DestinationPage::regionNames() as $key => $name) {
            $list->push(ArrayData::create(['Value' => $key, 'Title' => $name, 'Selected' => $key === $current]));
        }

        return $list;
    }
}
