<?php

declare(strict_types=1);

namespace App\Pages;

use Page;
use SilverStripe\Core\Validation\ValidationResult;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\TextField;

/**
 * Legal text (Impressum, Datenschutz, Transparenz). Either own text (Content) or the text of a legal-text service
 * that is written into the page by a script (jurafox: document.write), e.g.
 * https://app.jurafox.de/bot/getImpressumText/<id>/<key>?js
 * Only hosts from the config list may be embedded.
 *
 * @property string $LegalScriptURL
 */
class LegalPage extends Page
{
    private static string $table_name = 'App_LegalPage';

    private static string $cms_icon_class = 'font-icon-p-document';

    private static string $singular_name = 'Rechtstext';

    private static string $plural_name = 'Rechtstexte';

    private static string $class_description = 'Impressum, Datenschutz, Transparenz – eigener Text oder Text von jurafox';

    private static $allowed_children = 'none';

    /**
     * Hosts whose legal-text scripts may be embedded.
     *
     * @var array<int, string>
     */
    private static array $allowed_script_hosts = [
        'app.jurafox.de',
    ];

    private static array $db = [
        'LegalScriptURL' => 'Varchar(500)',
    ];

    private static array $defaults = [
        'ShowInMenus' => false,
    ];

    /**
     * @return array<string, string>
     */
    public function fieldLabels($includerelations = true)
    {
        $labels = parent::fieldLabels($includerelations);
        $labels['LegalScriptURL'] = _t(self::class . '.LegalScriptURL', 'Rechtstext von jurafox (Skript-Adresse)');

        return $labels;
    }

    /**
     * @return FieldList
     */
    public function getCMSFields()
    {
        $this->beforeUpdateCMSFields(function (FieldList $fields): void {
            $fields->addFieldToTab(
                'Root.Main',
                TextField::create('LegalScriptURL', $this->fieldLabel('LegalScriptURL'))
                    ->setDescription(_t(
                        self::class . '.LegalScriptURLHint',
                        'Adresse aus dem jurafox-Einbindungscode (src="…"), z. B. https://app.jurafox.de/bot/getImpressumText/…?js. Gesetzt = der Text kommt von jurafox, der Inhalt unten wird nur ohne JavaScript gezeigt.'
                    )),
                'Content'
            );
        });

        return parent::getCMSFields();
    }

    public function validate(): ValidationResult
    {
        $result = parent::validate();
        $url = trim((string) $this->LegalScriptURL);
        if ($url !== '' && !$this->isAllowedScriptURL($url)) {
            $result->addFieldError('LegalScriptURL', _t(
                self::class . '.LegalScriptURLInvalid',
                'Nur https-Adressen von {hosts} sind erlaubt.',
                ['hosts' => implode(', ', (array) $this->config()->get('allowed_script_hosts'))]
            ));
        }

        return $result;
    }

    /**
     * Script URL for the template, only when it passes the host check.
     */
    public function getSafeLegalScriptURL(): string
    {
        $url = trim((string) $this->LegalScriptURL);

        return $url !== '' && $this->isAllowedScriptURL($url) ? $url : '';
    }

    private function isAllowedScriptURL(string $url): bool
    {
        $parts = parse_url($url);
        if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https') {
            return false;
        }

        return in_array(strtolower((string) ($parts['host'] ?? '')), (array) $this->config()->get('allowed_script_hosts'), true);
    }
}
