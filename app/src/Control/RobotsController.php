<?php

declare(strict_types=1);

namespace App\Control;

use SilverStripe\Control\Controller;
use SilverStripe\Control\Director;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;

/**
 * /robots.txt with the absolute sitemap URL of the current environment.
 * Non-live environments (dev, test) disallow everything so staging is never indexed.
 */
class RobotsController extends Controller
{
    private static array $allowed_actions = ['index'];

    public function index(HTTPRequest $request): HTTPResponse
    {
        $lines = Director::isLive()
            ? ['User-agent: *', 'Disallow: /admin/', 'Disallow: /Security/', '', 'Sitemap: ' . Director::absoluteURL('/sitemap.xml')]
            : ['User-agent: *', 'Disallow: /'];

        return HTTPResponse::create(implode("\n", $lines) . "\n")->addHeader('Content-Type', 'text/plain; charset=utf-8');
    }
}
