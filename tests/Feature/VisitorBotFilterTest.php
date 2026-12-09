<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VisitorLog;
use App\Models\WhatsappTrack;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class VisitorBotFilterTest extends TestCase
{
    use DatabaseTransactions;

    public function test_bot_user_agents_and_crawler_ips_are_ignored(): void
    {
        $beforeCount = VisitorLog::count();

        $botUserAgents = [
            'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
            'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; bingbot/2.0; +http://www.bing.com/bingbot.htm) Chrome/116.0.1938.76 Safari/537.36',
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.4 Safari/605.1.15 (Applebot/0.1)',
            'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko); compatible; GPTBot/1.0; +https://openai.com/gptbot',
            'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/122.0.0.0 Safari/537.36',
            'curl/8.5.0',
            'python-requests/2.31.0',
            '',
        ];

        foreach ($botUserAgents as $ua) {
            $this->withHeaders([
                'User-Agent'      => $ua,
                'Accept-Language' => 'en-US,en;q=0.9',
            ])->postJson(route('track.visitor'), [
                'page_url' => 'http://localhost/wafid-appointment',
                'referrer' => '',
            ])->assertStatus(200)
              ->assertJson(['status' => 'bot_ignored']);
        }

        // Spoofed Chrome UA from official Googlebot / Bingbot IP ranges
        foreach (['66.249.79.2', '40.77.167.51', '52.167.144.163'] as $crawlerIp) {
            $this->withServerVariables(['REMOTE_ADDR' => $crawlerIp])
                ->withHeaders([
                    'User-Agent'      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
                    'Accept-Language' => 'en-US,en;q=0.9',
                ])->postJson(route('track.visitor'), [
                    'page_url' => 'http://localhost/',
                    'referrer' => '',
                ])->assertStatus(200)
                  ->assertJson(['status' => 'bot_ignored']);
        }

        // Prefetch request
        $this->withHeaders([
            'User-Agent'      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
            'Accept-Language' => 'en-US,en;q=0.9',
            'Sec-Purpose'     => 'prefetch',
        ])->postJson(route('track.visitor'), [
            'page_url' => 'http://localhost/',
        ])->assertStatus(200)
          ->assertJson(['status' => 'bot_ignored']);

        // Missing Accept-Language
        $this->withHeaders([
            'User-Agent'      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
            'Accept-Language' => '',
        ])->postJson(route('track.visitor'), [
            'page_url' => 'http://localhost/',
        ])->assertStatus(200)
          ->assertJson(['status' => 'bot_ignored']);

        $this->assertEquals($beforeCount, VisitorLog::count());
    }

    public function test_real_browser_visitor_is_tracked_and_admin_is_ignored(): void
    {
        $beforeCount = VisitorLog::count();

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->withHeaders([
                'User-Agent'      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
                'Accept-Language' => 'en-US,en;q=0.9',
            ])->postJson(route('track.visitor'), [
                'page_url' => 'http://localhost/wafid-appointment',
                'referrer' => 'https://www.google.com/',
            ])->assertStatus(200)
              ->assertJson(['status' => 'tracked']);

        $this->assertEquals($beforeCount + 1, VisitorLog::count());

        // Whatsapp click tracking also filters bots and allows humans
        $waBefore = WhatsappTrack::count();

        $this->withHeaders([
            'User-Agent'      => 'Googlebot/2.1',
            'Accept-Language' => 'en-US,en;q=0.9',
        ])->postJson(route('track.whatsapp'))
          ->assertStatus(200)
          ->assertJson(['status' => 'bot_ignored']);

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->withHeaders([
                'User-Agent'      => 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Mobile Safari/537.36',
                'Accept-Language' => 'en-PK,en;q=0.9',
            ])->postJson(route('track.whatsapp'))
              ->assertStatus(200)
              ->assertJson(['status' => 'tracked']);

        $this->assertEquals($waBefore + 1, WhatsappTrack::count());

        // Authenticated admin is still ignored
        $user = User::first();
        $this->actingAs($user)
            ->postJson(route('track.visitor'), [
                'page_url' => 'http://localhost/',
            ])->assertStatus(200)
              ->assertJson(['status' => 'admin_ignored']);
    }
}
