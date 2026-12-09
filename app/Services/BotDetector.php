<?php

namespace App\Services;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;

class BotDetector
{
    /**
     * Known crawler/bot/headless User-Agent pattern (case-insensitive).
     */
    protected const BOT_USER_AGENT_REGEX = '/('
        . 'googlebot|google-inspectiontool|storebot-google|adsbot-google|mediapartners-google|apis-google|duplexweb-google|googleother'
        . '|bingbot|bingpreview|adidxbot|msnbot|applebot|yandex|baiduspider|duckduckbot|slurp|sogou|exabot|petalbot'
        . '|semrushbot|ahrefsbot|mj12bot|dotbot|rogerbot|bytespider|barkrowler|dataforseobot|serpstatbot'
        . '|facebookexternalhit|facebot|twitterbot|linkedinbot|telegrambot|discordbot|slackbot|pinterestbot|redditbot|quorabot'
        . '|gptbot|oai-searchbot|chatgpt-user|claudebot|anthropic-ai|perplexitybot|ccbot|amazonbot|meta-externalagent|cohere-ai'
        . '|headlesschrome|phantomjs|playwright|puppeteer|selenium|webdriver'
        . '|lighthouse|pagespeed|gtmetrix|pingdom|uptimerobot|statuscake'
        . '|curl\/|wget\/|python-requests|python-urllib|httpx|aiohttp|axios|node-fetch|undici|go-http-client|java\/|okhttp|libwww-perl|scrapy|postmanruntime|insomnia'
        . '|censysinspect|zgrab|masscan|nuclei'
        . '|\bbots?\b|crawler|spider|scraper'
        . ')/i';

    /**
     * Official search-engine crawler CIDR blocks (exclusively bots, never consumer ISPs).
     */
    protected const CRAWLER_CIDRS = [
        '66.249.64.0/19',  // Googlebot
        '66.249.80.0/20',  // Googlebot
        '40.77.167.0/24',  // Bingbot
        '52.167.144.0/24', // Bingbot
        '157.55.39.0/24',  // Bingbot
        '207.46.13.0/24',  // Bingbot
        '199.30.24.0/22',  // Microsoft/Bingbot
    ];

    /**
     * Determine whether an incoming request looks like an automated bot/crawler.
     */
    public static function isBotRequest(Request $request): bool
    {
        $userAgent = trim((string) $request->header('User-Agent', ''));
        if ($userAgent === '' || strlen($userAgent) < 10) {
            return true;
        }

        if (preg_match(self::BOT_USER_AGENT_REGEX, $userAgent) === 1) {
            return true;
        }

        $purpose = strtolower(
            $request->header('Sec-Purpose', '') . ' ' .
            $request->header('Purpose', '') . ' ' .
            $request->header('X-Moz', '')
        );
        if (str_contains($purpose, 'prefetch') || str_contains($purpose, 'prerender')) {
            return true;
        }

        if (trim((string) $request->header('Accept-Language', '')) === '') {
            return true;
        }

        $ip = (string) $request->ip();
        if ($ip !== '' && IpUtils::checkIp($ip, self::CRAWLER_CIDRS)) {
            return true;
        }

        return false;
    }
}
