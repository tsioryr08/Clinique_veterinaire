<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class ServiceViewTest extends TestCase
{
    public function testAdminCanViewServiceDetailsWithoutBookingAction(): void
    {
        $html = $this->renderServiceDetails(['id' => 1, 'email' => 'admin@example.mg', 'role' => 'admin']);

        $this->assertStringContainsString('Vaccination', $html);
        $this->assertStringNotContainsString('Prendre rendez-vous pour ce service', $html);
        $this->assertStringNotContainsString('href="/rdv?service=vaccination"', $html);
    }

    public function testCustomerCanStillBookFromServiceDetails(): void
    {
        $html = $this->renderServiceDetails(['id' => 2, 'email' => 'client@example.mg', 'role' => 'user']);

        $this->assertStringContainsString('Prendre rendez-vous pour ce service', $html);
        $this->assertStringContainsString('href="/rdv?service=vaccination"', $html);
    }

    /**
     * @param array{id:int,email:string,role:string} $user
     */
    private function renderServiceDetails(array $user): string
    {
        \App\Utils\Translator::activate('fr');

        $clinic_name = 'Clinique';
        $base_url = '/';
        $service = [
            'name' => 'Vaccination',
            'slug' => 'vaccination',
            'image' => null,
            'category_name' => 'Prévention',
            'price_from' => 20000,
            'duration_minutes' => 30,
            'description' => 'Vaccination annuelle.',
        ];
        $options = [];

        ob_start();
        require __DIR__ . '/../../app/views/services/show.php';
        $html = ob_get_clean();
        self::assertIsString($html);

        return $html;
    }
}
