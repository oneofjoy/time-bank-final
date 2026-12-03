<?php

namespace Tests\Feature;

use Tests\TestCase;

class LandingTest extends TestCase
{
    public function test_home_redirects_to_the_static_landing_page(): void
    {
        $this->get(route('home'))->assertRedirect('/landing/index.html');
    }

    public function test_future_feature_routes_remain_unassigned(): void
    {
        foreach (['/app/materials', '/admin/settings'] as $path) {
            $this->get($path)->assertNotFound();
        }
    }

    public function test_health_check_runs_without_a_database(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_published_landing_exposes_content_and_metadata_without_javascript(): void
    {
        $html = file_get_contents(public_path('landing/index.html'));
        $this->assertStringNotContainsString('data-include=', $html);
        $this->assertSame(1, preg_match_all('/<h1\b/', $html));
        foreach (['hero', 'about', 'how-it-works', 'explore-preview', 'participate', 'experience', 'faq', 'get-started'] as $section) {
            $this->assertStringContainsString('id="'.$section.'"', $html);
        }
        foreach (['name="description"', 'property="og:title"', 'name="twitter:card"', 'rel="icon"'] as $metadata) {
            $this->assertStringContainsString($metadata, $html);
        }
        $this->assertStringContainsString('Disallow: /storage/', file_get_contents(public_path('robots.txt')));
        $sitemap = simplexml_load_file(public_path('sitemap.xml'));
        $this->assertNotFalse($sitemap);
        foreach ($sitemap->url as $url) {
            $location = (string) $url->loc;
            $this->assertStringStartsWith('https://', $location);
            $this->assertStringEndsWith('/landing/index.html', $location);
            $this->assertStringContainsString('rel="canonical" href="'.$location.'"', $html);
        }
    }
}
