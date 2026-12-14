<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class DashboardViewTest extends TestCase
{
    public function testRevenueChartRendersCoordinatesAxesAndEvolutionCurve(): void
    {
        \App\Utils\Translator::activate('fr');

        $title = 'Tableau de bord';
        $base_url = '/';
        $from = '2026-12-09';
        $to = '2026-12-11';
        $periodFrom = $from;
        $periodTo = $to;
        $errors = [];
        $todayCount = 2;
        $revenue = 60000;
        $pendingCount = 1;
        $lowStockCount = 0;
        $lateOrdersCount = 0;
        $chartArea = ['left' => 105, 'right' => 900, 'top' => 28, 'bottom' => 300];
        $chartYTicks = [
            ['value' => 0, 'y' => 300],
            ['value' => 25000, 'y' => 232],
            ['value' => 50000, 'y' => 164],
            ['value' => 75000, 'y' => 96],
            ['value' => 100000, 'y' => 28],
        ];
        $chartXTicks = [
            ['x' => 105, 'label' => '09/12/2026'],
            ['x' => 503, 'label' => '10/12/2026'],
            ['x' => 900, 'label' => '11/12/2026'],
        ];
        $chartPoints = [
            ['x' => 105, 'y' => 200, 'date' => '2026-12-09', 'revenue' => 10000, 'booking_count' => 1],
            ['x' => 900, 'y' => 50, 'date' => '2026-12-11', 'revenue' => 60000, 'booking_count' => 2],
        ];
        $chartPolyline = '105,200 900,50';

        ob_start();
        require __DIR__ . '/../../app/views/dashboard/index.php';
        $html = ob_get_clean();

        $this->assertIsString($html);
        $this->assertStringContainsString('Chiffre d&#039;affaires (MGA)', $html);
        $this->assertStringContainsString('Date</text>', $html);
        $this->assertStringContainsString('class="chart-gridline"', $html);
        $this->assertStringContainsString('09/12/2026', $html);
        $this->assertStringContainsString('50 000 MGA', $html);
        $this->assertStringContainsString('<polyline points="105,200 900,50"', $html);
        $this->assertStringContainsString('class="chart-dot"', $html);
        $this->assertStringContainsString('Aucune alerte', $html);
    }

    public function testAlertsRenderWithTextIconAndLinkWhenCountsArePositive(): void
    {
        $title = 'Tableau de bord';
        $base_url = '/';
        $from = '2026-12-09';
        $to = '2026-12-11';
        $periodFrom = $from;
        $periodTo = $to;
        $errors = [];
        $todayCount = 0;
        $revenue = 0;
        $pendingCount = 0;
        $lowStockCount = 2;
        $lateOrdersCount = 3;
        $chartArea = ['left' => 105, 'right' => 900, 'top' => 28, 'bottom' => 300];
        $chartYTicks = [];
        $chartXTicks = [];
        $chartPoints = [];
        $chartPolyline = '';

        ob_start();
        require __DIR__ . '/../../app/views/dashboard/index.php';
        $html = ob_get_clean();

        $this->assertIsString($html);
        $this->assertStringContainsString('<svg', $html);
        $this->assertStringContainsString('2 articles de la pharmacie en stock bas', $html);
        $this->assertStringContainsString('href="/gestion/pharmacie?filtre=bas"', $html);
        $this->assertStringContainsString('3 rendez-vous en retard', $html);
        $this->assertStringContainsString('href="/commandes?statut=retard"', $html);
        $this->assertStringNotContainsString('Aucune alerte', $html);
    }
}
