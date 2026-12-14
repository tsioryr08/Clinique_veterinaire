<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class AccueilViewTest extends TestCase
{
    public function testAuthenticatedUserCanSeeServiceCatalogue(): void
    {
        \App\Utils\Translator::activate('fr');

        $user = ['email' => 'client@example.com', 'role' => 'user'];
        $firstName = 'Hanta';
        $clinic_name = 'Clinique';
        $base_url = '/';
        $categories = [];
        $selectedCategory = '';
        $services = [[
            'slug' => 'toilettage',
            'name' => 'Toilettage',
            'image' => null,
            'category_name' => 'Soins',
            'short_description' => 'Soin du pelage',
            'duration_minutes' => 60,
            'price_from' => 25000,
        ]];

        ob_start();
        require __DIR__ . '/../../app/views/accueil.php';
        $html = ob_get_clean();

        $this->assertIsString($html);
        $this->assertStringContainsString('Bonjour Hanta', $html);
        $this->assertStringNotContainsString('client@example.com', $html);
        $this->assertStringContainsString('Nos services', $html);
        $this->assertStringContainsString('Toilettage', $html);
        $this->assertStringContainsString('À partir de', $html);
    }
}
