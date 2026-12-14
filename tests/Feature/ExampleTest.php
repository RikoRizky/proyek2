<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_home_page_is_public_and_exposes_updated_brand_seo_assets(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('SILADATA');
        $response->assertSee('images/siladata-logo-official.jpg', false);
        $response->assertSee('images/siladata-logo-official.png', false);
        $response->assertSee('favicon-48x48.png?v=202612', false);

        $html = $response->getContent();
        $this->assertMatchesRegularExpression('/<script type="application\/ld\+json">\s*(\{.*?\})\s*<\/script>/s', $html);
        preg_match('/<script type="application\/ld\+json">\s*(\{.*?\})\s*<\/script>/s', $html, $matches);
        $schema = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('https://schema.org', $schema['@context'] ?? null);
        $this->assertNotEmpty($schema['@graph'] ?? []);
    }
}

