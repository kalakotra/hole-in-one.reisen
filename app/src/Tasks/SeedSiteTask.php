<?php

declare(strict_types=1);

namespace App\Tasks;

use App\Content\ContentImporter;
use App\Models\AdSlot;
use App\Models\Offer;
use App\Pages\DestinationPage;
use App\Seed\SiteContent;
use DNADesign\Elemental\Models\BaseElement;
use DNADesign\Elemental\Models\ElementalArea;
use DNADesign\ElementalUserForms\Model\ElementForm;
use SilverStripe\Assets\Folder;
use SilverStripe\Assets\Image;
use SilverStripe\Blog\Model\BlogPost;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Control\Director;
use SilverStripe\Dev\BuildTask;
use SilverStripe\LinkField\Models\Link;
use SilverStripe\LinkField\Models\SiteTreeLink;
use SilverStripe\ORM\DataObject;
use SilverStripe\PolyExecution\PolyOutput;
use SilverStripe\RedirectedURLs\Model\RedirectedURL;
use SilverStripe\SiteConfig\SiteConfig;
use SilverStripe\UserForms\Model\EditableFormField;
use SilverStripe\UserForms\Model\EditableFormField\EditableEmailField;
use SilverStripe\UserForms\Model\EditableFormField\EditableFormStep;
use SilverStripe\UserForms\Model\EditableFormField\EditableMultipleOptionField;
use SilverStripe\UserForms\Model\EditableFormField\EditableOption;
use SilverStripe\UserForms\Model\Recipient\EmailRecipient;
use SilverStripe\Versioned\Versioned;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use YouWillLikeIT\Elements\Elements\ElementBase;
use YouWillLikeIT\Elements\Elements\ElementFeatureGrid;
use YouWillLikeIT\Elements\Models\FeatureItem;

/**
 * Creates settings, page tree, blocks, forms, ad placements (house ad), example offers, the 15 destinations
 * and 8 magazine articles (app/content/**) and the redirects of the old URLs for hole-in-one.reisen.
 * Idempotent: pages are matched by URL segment + parent; blocks of fixed pages are only created for empty areas
 * (--reset-blocks rebuilds them). Destinations/articles are re-imported from their JSON each run.
 *
 * Run: vendor/bin/sake tasks:seed-site
 */
class SeedSiteTask extends BuildTask
{
    protected static string $commandName = 'seed-site';

    protected string $title = 'Hole in One: Inhalte anlegen';

    protected static string $description = 'Legt Einstellungen, Seiten, Blöcke, Formulare, Werbeplätze, Destinationen, Magazinartikel und Weiterleitungen für hole-in-one.reisen an.';

    private const IMAGE_SOURCE = 'app/seed/images';

    private const CONTENT_SOURCE = 'app/content';

    private PolyOutput $output;

    private bool $resetBlocks = false;

    /** @var array<string, SiteTree> */
    private array $pages = [];

    /** @var array<string, string> */
    private array $missingImages = [];

    public function getOptions(): array
    {
        return [
            new InputOption('reset-blocks', null, InputOption::VALUE_NONE, 'Vorhandene Blöcke der festen Seiten löschen und neu anlegen'),
        ];
    }

    protected function execute(InputInterface $input, PolyOutput $output): int
    {
        $this->output = $output;
        $this->resetBlocks = (bool) $input->getOption('reset-blocks');

        Versioned::withVersionedMode(function (): void {
            Versioned::set_stage(Versioned::DRAFT);
            $this->seedSiteConfig();
            $this->seedPages();
            $this->publishPages();
            $this->importContent();
            $this->seedBlocks();
            $this->publishPages();
            $this->seedAdSlots();
            $this->seedOffers();
            $this->seedRedirects();
        });

        if ($this->missingImages) {
            $output->writeln('');
            $output->writeln('<comment>Fehlende Bilder (in ' . self::IMAGE_SOURCE . ' bzw. app/content/images ablegen, dann Task erneut ausführen):</comment>');
            foreach ($this->missingImages as $file => $title) {
                $output->writeln('  - ' . $file . ' (' . $title . ')');
            }
        }

        $output->writeln('<info>Fertig.</info>');

        return Command::SUCCESS;
    }

    // ---------------------------------------------------------------------

    private function seedSiteConfig(): void
    {
        $config = SiteConfig::current_site_config();
        $data = SiteContent::siteConfig();
        $config->update($data['fields']);

        $themeImages = Director::baseFolder() . '/themes/holeinone/images/';
        $logo = $this->image('logo-512.png', 'Site', 'Hole in One Logo', $themeImages . 'icon-512.png');
        $og = $this->image('og-default.jpg', 'SEO', 'Hole in One – Luxus-Golfreisen', $themeImages . 'og-default.jpg');
        if ($og) {
            $config->DefaultOGImageID = $og->ID;
        }
        foreach ($data['schema'] as $field => $value) {
            if ($config->hasField($field)) {
                $config->setField($field, $value);
            }
        }
        if ($logo && $config->hasField('SchemaOrganisationLogoID')) {
            $config->SchemaOrganisationLogoID = $logo->ID;
        }

        $config->write();
        $this->output->writeln('Einstellungen gespeichert.');
    }

    private function seedPages(): void
    {
        foreach (SiteContent::pages() as $key => $def) {
            $page = $this->findOrCreatePage($def['class'], $def['segment'], null);
            $page->update($def['fields']);
            $page->Sort = $def['sort'];
            $page->write();
            $this->pages[$key] = $page;
        }

        $this->output->writeln(count($this->pages) . ' Seiten angelegt/aktualisiert.');
    }

    /**
     * @param class-string<SiteTree> $class
     */
    private function findOrCreatePage(string $class, string $segment, ?SiteTree $parent): SiteTree
    {
        $parentID = $parent?->ID ?? 0;
        $existing = SiteTree::get()->filter(['URLSegment' => $segment, 'ParentID' => $parentID])->first();

        if ($existing && $existing->ClassName !== $class) {
            $existing = $existing->newClassInstance($class);
        }

        $page = $existing ?? $class::create();
        $page->URLSegment = $segment;
        $page->ParentID = $parentID;

        return $page;
    }

    private function publishPages(): void
    {
        SiteConfig::current_site_config()->publishRecursive();
        foreach (SiteContent::pages() as $key => $def) {
            if (empty($def['draft'])) {
                $this->pages[$key]->publishRecursive();
            }
        }
    }

    /**
     * Destinations, then resorts, then articles from app/content/**.json (published).
     */
    private function importContent(): void
    {
        $base = Director::baseFolder() . '/' . self::CONTENT_SOURCE;
        $files = array_merge(
            glob($base . '/destinations/*.json') ?: [],
            glob($base . '/resorts/*.json') ?: [],
            glob($base . '/articles/*.json') ?: [],
        );
        $importer = ContentImporter::create(true);
        foreach ($files as $file) {
            $this->output->writeln($importer->importFile($file));
        }
        $this->missingImages += $importer->getMissingImages();
        $this->output->writeln(count($files) . ' Inhalte importiert.');
    }

    // ---------------------------------------------------------------------

    private function seedBlocks(): void
    {
        foreach (SiteContent::blocks() as $pageKey => $areas) {
            $page = $this->pages[$pageKey] ?? null;
            if (!$page) {
                continue;
            }

            foreach ($areas as $relation => $blocks) {
                $area = $this->area($page, $relation);
                if ($area->Elements()->exists()) {
                    if (!$this->resetBlocks) {
                        continue;
                    }
                    foreach ($area->Elements() as $element) {
                        $element->doArchive();
                    }
                }

                foreach ($blocks as $i => $block) {
                    $this->createBlock($area, $block, $i + 1);
                }
            }
        }

        $this->output->writeln('Blöcke angelegt.');
    }

    private function area(SiteTree $page, string $relation): ElementalArea
    {
        $area = $page->getComponent($relation);
        if (!$area || !$area->exists()) {
            $area = ElementalArea::create();
            $area->OwnerClassName = $page->ClassName;
            $area->write();
            $page->setField($relation . 'ID', $area->ID);
            $page->write();
        }

        return $area;
    }

    /**
     * @param array<string, mixed> $block
     */
    private function createBlock(ElementalArea $area, array $block, int $sort): BaseElement
    {
        $type = $block['type'];
        /** @var BaseElement $element */
        $element = $type::create();
        $element->ParentID = $area->ID;
        $element->Sort = $sort;
        $element->update($block['fields'] ?? []);
        $element->write();

        if ($element instanceof ElementBase) {
            foreach (($block['links'] ?? []) as $i => $linkDef) {
                $link = $this->link($linkDef);
                $link->OwnerID = $element->ID;
                $link->OwnerClass = $element->ClassName;
                $link->OwnerRelation = 'CTALinks';
                $link->Sort = $i + 1;
                $link->write();
            }
        }

        if ($element instanceof ElementFeatureGrid) {
            $this->featureItems($element, $block['items'] ?? []);
        }
        if ($element instanceof ElementForm) {
            $this->form($element, (string) ($block['form'] ?? 'contact'));
        }

        return $element;
    }

    /**
     * @param array<int, array<string, mixed>> $items
     */
    private function featureItems(ElementFeatureGrid $grid, array $items): void
    {
        foreach ($items as $i => $def) {
            $item = FeatureItem::create([
                'Title' => $def['title'],
                'Text' => $def['text'] ?? '',
                'Sort' => $i + 1,
            ]);
            $item->ParentID = $grid->ID;
            $item->write();

            if (isset($def['link'])) {
                $this->attachHasOne($item, 'Link', $this->link($def['link']));
                $item->write();
            }
        }
    }

    /**
     * Form fields are written before the form, and the first step is created explicitly, so userforms'
     * createInitialFormStep() keeps the order (see registry: userforms pitfalls).
     */
    private function form(ElementForm $form, string $key): void
    {
        $config = SiteConfig::current_site_config();
        $def = SiteContent::forms()[$key];

        $step = EditableFormStep::create(['Title' => 'Schritt 1', 'Sort' => 1]);
        $step->ParentID = $form->ID;
        $step->ParentClass = $form->ClassName;
        $step->write();

        /** @var array<string, EditableFormField> $fields */
        $fields = [];
        foreach ($def['fields'] as $i => $fieldDef) {
            /** @var EditableFormField $field */
            $field = $fieldDef['class']::create($fieldDef['data'] + ['Sort' => $i + 2]);
            $field->ParentID = $form->ID;
            $field->ParentClass = $form->ClassName;
            $field->write();

            if ($field instanceof EditableMultipleOptionField) {
                foreach ($fieldDef['options'] ?? [] as $o => $option) {
                    $opt = EditableOption::create(['Title' => $option, 'Value' => $option, 'Sort' => $o + 1]);
                    $opt->ParentID = $field->ID;
                    $opt->write();
                }
            }
            $fields[$fieldDef['key']] = $field;
        }

        $form->SubmitButtonText = $def['submit'];
        $form->OnCompleteMessage = $def['complete'];
        $form->write();

        $recipient = EmailRecipient::create([
            'EmailAddress' => $config->Email,
            'EmailSubject' => $def['subject'],
            'EmailFrom' => $def['from'],
            'EmailBodyHtml' => '<p>' . $def['subject'] . '</p>',
        ]);
        $recipient->FormID = $form->ID;
        $recipient->FormClass = $form->ClassName;
        if (isset($fields['email']) && $fields['email'] instanceof EditableEmailField) {
            $recipient->SendEmailFromFieldID = $fields['email']->ID;
        }
        $recipient->write();
    }

    // ---------------------------------------------------------------------

    /**
     * Placements with the house ad as running direct campaign (link: /werben). Existing placements are kept.
     */
    private function seedAdSlots(): void
    {
        $count = 0;
        foreach (SiteContent::adSlots() as $def) {
            if (AdSlot::get()->filter('Placement', $def['Placement'])->exists()) {
                continue;
            }
            $slot = AdSlot::create([
                'Title' => $def['Title'],
                'Placement' => $def['Placement'],
                'Mode' => 'auto',
                'Advertiser' => 'Hole in One (Eigenwerbung)',
                'ImageAlt' => 'Werben auf Hole in One – Golfer erreichen, die ihre nächste Reise planen. Mediadaten anfragen.',
            ]);
            $image = $this->image($def['image'], 'Werbung', 'Eigenwerbung ' . $def['Title']);
            $mobile = $this->image($def['mobile'], 'Werbung', 'Eigenwerbung mobil');
            $slot->ImageID = $image?->ID ?? 0;
            $slot->MobileImageID = $mobile?->ID ?? 0;
            if (!$image) {
                $slot->ImageAlt = '';
                $slot->Advertiser = '';
            }
            $slot->write();
            $this->attachHasOne($slot, 'Link', $this->link(['page' => 'werben', 'text' => 'Werben auf Hole in One']));
            $slot->write();
            $slot->publishRecursive();
            $count++;
        }

        $this->output->writeln($count . ' Werbeplätze angelegt (Eigenwerbung bis zur ersten Kampagne).');
    }

    /**
     * Example offers, inactive (no partner link yet). Existing offers with the same title are kept.
     */
    private function seedOffers(): void
    {
        foreach (SiteContent::offers() as $i => $def) {
            if (Offer::get()->filter('Title', $def['Title'])->exists()) {
                continue;
            }
            $offer = Offer::create([
                'Title' => $def['Title'],
                'Provider' => $def['Provider'],
                'Text' => $def['Text'],
                'Active' => false,
                'Sort' => $i + 1,
            ]);
            $offer->write();
            foreach ($def['destinations'] as $slug) {
                $destination = DestinationPage::get()->filter('URLSegment', $slug)->first();
                if ($destination) {
                    $offer->Destinations()->add($destination);
                }
            }
            $offer->publishRecursive();
        }

        $this->output->writeln('Beispiel-Angebote angelegt (inaktiv bis Partnerlink eingetragen).');
    }

    private function seedRedirects(): void
    {
        foreach (SiteContent::redirects() as $from => $target) {
            $page = $this->target($target);
            if (!$page) {
                $this->output->writeln('<comment>Weiterleitung ' . $from . ': Ziel ' . $target . ' fehlt.</comment>');
                continue;
            }
            $redirect = RedirectedURL::singleton()->findByFrom($from) ?? RedirectedURL::create();
            $redirect->setFrom($from);
            $redirect->RedirectionType = 'Internal';
            $redirect->LinkToID = $page->ID;
            $redirect->RedirectCode = 301;
            $redirect->write();
        }

        $this->output->writeln(count(SiteContent::redirects()) . ' Weiterleitungen angelegt.');
    }

    // ---------------------------------------------------------------------

    /**
     * "page key" | "article:<slug>" | "destination:<slug>"
     */
    private function target(string $key): ?SiteTree
    {
        if (str_starts_with($key, 'article:')) {
            return BlogPost::get()->filter('URLSegment', substr($key, 8))->first();
        }
        if (str_starts_with($key, 'destination:')) {
            return DestinationPage::get()->filter('URLSegment', substr($key, 12))->first();
        }

        return $this->pages[$key] ?? null;
    }

    /**
     * @param array<string, mixed> $def ['page' => key, 'anchor' => ?, 'text' => …] | ['article' => slug] | ['destination' => slug]
     */
    private function link(array $def): Link
    {
        $page = match (true) {
            isset($def['article']) => $this->target('article:' . $def['article']),
            isset($def['destination']) => $this->target('destination:' . $def['destination']),
            default => $this->pages[$def['page']] ?? null,
        };
        $link = SiteTreeLink::create();
        $link->PageID = $page?->ID ?? 0;
        if (isset($def['anchor'])) {
            $link->Anchor = $def['anchor'];
        }
        $link->LinkText = $def['text'];
        $link->write();

        return $link;
    }

    private function attachHasOne(DataObject $owner, string $relation, Link $link): void
    {
        $link->OwnerID = $owner->ID;
        $link->OwnerClass = $owner->ClassName;
        $link->OwnerRelation = $relation;
        $link->write();
        $owner->setField($relation . 'ID', $link->ID);
    }

    private function image(string $fileName, string $folder, string $title, ?string $sourcePath = null): ?Image
    {
        $target = $folder . '/' . $fileName;
        $existing = Image::get()->filter('FileFilename', $target)->first();
        if ($existing) {
            return $existing;
        }

        $source = $sourcePath ?? Director::baseFolder() . '/' . self::IMAGE_SOURCE . '/' . $fileName;
        if (!is_file($source)) {
            $this->missingImages[$fileName] = $title;
            return null;
        }

        Folder::find_or_make($folder);
        $image = Image::create();
        $image->setFromLocalFile($source, $target);
        $image->Title = $title;
        $image->write();
        $image->publishSingle();

        return $image;
    }
}
