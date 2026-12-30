<?php

namespace App\Services;

class UserAgentParser
{
    private const BOTS = '~(?<!cu)bot\b|bot[/;_-]|crawl|spider|slurp|facebookexternalhit|facebookcatalog|meta-external|mediapartners|'
        .'google-|googleother|inspectiontool|lighthouse|pagespeed|headless|phantomjs|puppeteer|playwright|selenium|'
        .'curl|wget|python|java/|okhttp|go-http|axios|node-fetch|undici|guzzle|symfony|libwww|httpclient|scrapy|postman|'
        .'uptime|pingdom|monitor|scanner|validator|archiver|^whatsapp|^mozilla/5\.0$|^mozilla/4\.0$~i';

    /** Checked in order: browsers built on Chrome or Safari also carry those names */
    private const BROWSERS = [
        'Facebook' => '~FBAN|FBAV|FB_IAB~',
        'Instagram' => '~Instagram~',
        'TikTok' => '~TikTok|musical_ly|BytedanceWebview~i',
        'Edge' => '~Edg(e|A|iOS)?/~',
        'Opera' => '~OPR/|Opera|OPiOS~',
        'Samsung Internet' => '~SamsungBrowser~',
        'UC Browser' => '~UCBrowser|UBrowser~',
        'Mi Browser' => '~MiuiBrowser~',
        'Yandex' => '~YaBrowser~',
        'Vivaldi' => '~Vivaldi~',
        'Firefox' => '~Firefox/|FxiOS~',
        'Chrome' => '~Chrome/|CriOS|Chromium~',
        'Safari' => '~Safari/|iPhone|iPad~',
        'Internet Explorer' => '~MSIE|Trident/~',
    ];

    private const SYSTEMS = [
        'iPadOS' => '~iPad~',
        'iOS' => '~iPhone|iPod~',
        'Android' => '~Android~',
        'ChromeOS' => '~CrOS~',
        'Windows' => '~Windows~',
        'macOS' => '~Macintosh|Mac OS X~',
        'Linux' => '~Linux|X11~',
    ];

    public function isBot(?string $userAgent): bool
    {
        $userAgent = trim((string) $userAgent);

        return $userAgent === '' || preg_match(self::BOTS, $userAgent) === 1;
    }

    /**
     * @return array{device: string, os: string, browser: string}
     */
    public function parse(string $userAgent): array
    {
        return [
            'device' => $this->device($userAgent),
            'os' => $this->match(self::SYSTEMS, $userAgent),
            'browser' => $this->match(self::BROWSERS, $userAgent),
        ];
    }

    private function device(string $userAgent): string
    {
        // Android tablets leave out the word "Mobile"
        if (preg_match('~iPad|Tablet|PlayBook|Silk/|Android(?!.*Mobile)~i', $userAgent)) {
            return 'tablet';
        }

        return preg_match('~Mobi|iPhone|iPod|Android~i', $userAgent) ? 'mobile' : 'desktop';
    }

    /**
     * @param  array<string, string>  $patterns
     */
    private function match(array $patterns, string $userAgent): string
    {
        foreach ($patterns as $name => $pattern) {
            if (preg_match($pattern, $userAgent)) {
                return $name;
            }
        }

        return 'Other';
    }
}
