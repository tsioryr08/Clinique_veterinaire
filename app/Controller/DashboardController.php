<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Auth;
use DateTimeImmutable;
use flight\database\SimplePdo;
use flight\Engine;

/**
 * Manager dashboard for appointment volume and collected revenue.
 *
 * Alertes : calculées entièrement en SQL (COUNT), jamais en récupérant toutes
 * les lignes pour les compter en PHP.
 * - Stock bas : voir ServiceAdminController::LOW_STOCK_THRESHOLD /
 *   PHARMACY_SERVICE_SLUG, réutilisés ici pour ne pas dupliquer la règle.
 * - Commandes en retard : rendez-vous dont la date de début est déjà passée
 *   et dont le statut n'est ni "delivered" ni "cancelled" (un rendez-vous
 *   "draft" ou "validated" qui n'a pas été traité à temps). Même critère que
 *   le filtre "retard" de OrderController::index().
 */
class DashboardController
{
    private Engine $app;
    private Auth $auth;
    private SimplePdo $db;

    public function __construct(Engine $app, Auth $auth, SimplePdo $db)
    {
        $this->app = $app;
        $this->auth = $auth;
        $this->db = $db;
    }

    public function index(): void
    {
        if (!$this->auth->hasRole('manager', 'admin')) {
            $this->app->halt(403, 'Accès interdit : droits insuffisants.');
            return;
        }

        $query = $this->app->request()->query;
        $today = new DateTimeImmutable('today');
        $defaultFrom = $today->modify('first day of this month')->format('Y-m-d');
        $defaultTo = $today->format('Y-m-d');
        $fromValue = $this->queryString($query, 'du');
        $toValue = $this->queryString($query, 'au');
        $from = $this->validDate($fromValue) ?? $defaultFrom;
        $to = $this->validDate($toValue) ?? $defaultTo;
        $formFrom = $fromValue !== '' && $this->validDate($fromValue) === null ? $fromValue : $from;
        $formTo = $toValue !== '' && $this->validDate($toValue) === null ? $toValue : $to;
        $errors = [];
        if ($fromValue !== '' && $this->validDate($fromValue) === null) {
            $errors['du'] = 'Date de début invalide.';
        }
        if ($toValue !== '' && $this->validDate($toValue) === null) {
            $errors['au'] = 'Date de fin invalide.';
        }
        if ($from > $to) {
            $errors['du'] = 'La date de début doit précéder la date de fin.';
            $from = $defaultFrom;
            $to = $defaultTo;
        }

        $exclusiveTo = DateTimeImmutable::createFromFormat('!Y-m-d', $to);
        if ($exclusiveTo === false) {
            $exclusiveTo = $today;
        }
        $endExclusive = $exclusiveTo->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
        $startInclusive = $from . ' 00:00:00';

        $lowStockCount = (int) $this->db->fetchField(
            "SELECT COUNT(*)
             FROM service_options so
             JOIN services s ON s.id = so.service_id
             WHERE s.slug = ? AND s.deleted_at IS NULL
               AND so.stock_quantity IS NOT NULL AND so.stock_quantity <= ?",
            [ServiceAdminController::PHARMACY_SERVICE_SLUG, ServiceAdminController::LOW_STOCK_THRESHOLD]
        );
        $lateOrdersCount = (int) $this->db->fetchField(
            "SELECT COUNT(*)
             FROM orders o
             JOIN order_appointments a ON a.order_id = o.id
             WHERE o.deleted_at IS NULL AND a.starts_at < ?
               AND a.status NOT IN ('delivered', 'cancelled')",
            [date('Y-m-d H:i:s')]
        );

        $todayCount = (int) $this->db->fetchField(
            "SELECT COUNT(DISTINCT o.id)
             FROM orders o
             JOIN order_appointments a ON a.order_id = o.id
             WHERE o.deleted_at IS NULL AND a.status <> 'cancelled'
               AND a.starts_at >= ? AND a.starts_at < ?",
            [$today->format('Y-m-d') . ' 00:00:00', $today->modify('+1 day')->format('Y-m-d') . ' 00:00:00']
        );
        $summary = $this->db->fetchRow(
            "SELECT COUNT(DISTINCT CASE WHEN a.status = 'draft' THEN o.id END) AS pending_count,
                    COALESCE(SUM(CASE WHEN a.payment_status = 'paid' AND a.status <> 'cancelled'
                                      THEN ol.unit_price * ol.quantity ELSE 0 END), 0) AS revenue
             FROM orders o
             JOIN order_appointments a ON a.order_id = o.id
             LEFT JOIN order_lines ol ON ol.order_id = o.id
             WHERE o.deleted_at IS NULL AND a.starts_at >= ? AND a.starts_at < ?",
            [$startInclusive, $endExclusive]
        );
        // Main chart query aggregates the same non-deleted appointments and line snapshots as the summary.
        $dailyRows = $this->db->fetchAll(
            "SELECT DATE(a.starts_at) AS booking_date,
                    COUNT(DISTINCT CASE WHEN a.status <> 'cancelled' THEN o.id END) AS booking_count,
                    COALESCE(SUM(CASE WHEN a.payment_status = 'paid' AND a.status <> 'cancelled'
                                      THEN ol.unit_price * ol.quantity ELSE 0 END), 0) AS revenue
             FROM orders o
             JOIN order_appointments a ON a.order_id = o.id
             LEFT JOIN order_lines ol ON ol.order_id = o.id
             WHERE o.deleted_at IS NULL AND a.starts_at >= ? AND a.starts_at < ?
             GROUP BY DATE(a.starts_at)
             ORDER BY DATE(a.starts_at)",
            [$startInclusive, $endExclusive]
        );
        $daily = array_map(static fn ($row) => is_array($row) ? $row : $row->getData(), $dailyRows);
        $maxRevenue = 0;
        foreach ($daily as $point) {
            $maxRevenue = max($maxRevenue, (int) $point['revenue']);
        }
        $rawStep = max(1000.0, $maxRevenue / 4);
        $magnitude = pow(10, floor(log10($rawStep)));
        $normalizedStep = $rawStep / $magnitude;
        if ($normalizedStep <= 1) {
            $stepMultiplier = 1;
        } elseif ($normalizedStep <= 2) {
            $stepMultiplier = 2;
        } elseif ($normalizedStep <= 5) {
            $stepMultiplier = 5;
        } else {
            $stepMultiplier = 10;
        }
        $chartStep = (int) ($stepMultiplier * $magnitude);
        $chartMax = $chartStep * 4;
        $chartArea = ['left' => 105, 'right' => 900, 'top' => 28, 'bottom' => 300];
        $chartYTicks = [];
        for ($i = 0; $i <= 4; $i++) {
            $chartYTicks[] = [
                'value' => $chartStep * $i,
                'y' => $chartArea['bottom'] - (int) round($i * ($chartArea['bottom'] - $chartArea['top']) / 4),
            ];
        }

        $periodStartDate = new DateTimeImmutable($from);
        $periodEndDate = new DateTimeImmutable($to);
        $periodDays = (int) $periodStartDate->diff($periodEndDate)->days;
        $xTickCount = min(5, $periodDays + 1);
        $chartXTicks = [];
        for ($i = 0; $i < $xTickCount; $i++) {
            $offset = $xTickCount > 1 ? (int) round($periodDays * $i / ($xTickCount - 1)) : 0;
            $date = $periodStartDate->modify('+' . $offset . ' days');
            $chartXTicks[] = [
                'x' => $periodDays > 0
                    ? $chartArea['left'] + (int) round($offset * ($chartArea['right'] - $chartArea['left']) / $periodDays)
                    : (int) round(($chartArea['left'] + $chartArea['right']) / 2),
                'label' => $date->format('d/m/Y'),
            ];
        }

        $pointCount = count($daily);
        $chartPoints = [];
        foreach ($daily as $point) {
            $pointDate = new DateTimeImmutable((string) $point['booking_date']);
            $dayOffset = (int) $periodStartDate->diff($pointDate)->days;
            $x = $periodDays > 0
                ? $chartArea['left'] + (int) round($dayOffset * ($chartArea['right'] - $chartArea['left']) / $periodDays)
                : (int) round(($chartArea['left'] + $chartArea['right']) / 2);
            $y = $chartArea['bottom'] - (int) round(
                ((int) $point['revenue'] / $chartMax) * ($chartArea['bottom'] - $chartArea['top'])
            );
            $chartPoints[] = [
                'x' => $x,
                'y' => $y,
                'date' => (string) $point['booking_date'],
                'revenue' => (int) $point['revenue'],
                'booking_count' => (int) $point['booking_count'],
            ];
        }

        $summaryData = $summary !== null ? $summary->getData() : [];
        $this->app->render('dashboard/index', $this->auth->view([
            'from' => $formFrom,
            'to' => $formTo,
            'periodFrom' => $from,
            'periodTo' => $to,
            'errors' => $errors,
            'lowStockCount' => $lowStockCount,
            'lateOrdersCount' => $lateOrdersCount,
            'todayCount' => $todayCount,
            'pendingCount' => (int) ($summaryData['pending_count'] ?? 0),
            'revenue' => (int) ($summaryData['revenue'] ?? 0),
            'chartPoints' => $chartPoints,
            'chartArea' => $chartArea,
            'chartYTicks' => $chartYTicks,
            'chartXTicks' => $chartXTicks,
            'chartPolyline' => implode(' ', array_map(
                static fn (array $point): string => $point['x'] . ',' . $point['y'],
                $chartPoints
            )),
        ]));
    }

    private function validDate(string $date): ?string
    {
        if ($date === '') {
            return null;
        }
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date ? $date : null;
    }

    private function queryString(object $query, string $key): string
    {
        $value = $query->{$key} ?? '';
        return is_scalar($value) ? (string) $value : '';
    }
}
