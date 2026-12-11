<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Auth;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use DateTimeImmutable;
use Throwable;

/** Public four-step appointment booking flow for existing veterinary services. */
class BookingController
{
    private const DRAFT_KEY = 'booking_draft';
    private const SLOT_STEP_MINUTES = 15;

    private Engine $app;
    private Auth $auth;
    private SimplePdo $db;
    private Session $session;

    public function __construct(Engine $app, Auth $auth, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->auth = $auth;
        $this->db = $db;
        $this->session = $session;
    }

    public function start(): void
    {
        $user = $this->auth->user();
        if ($user !== null && $user['role'] === 'admin') {
            $this->auth->flash('err', 'La réservation en ligne est réservée aux comptes clients.');
            $this->app->redirect('/');
            return;
        }
        if ($user === null) {
            $slug = $this->scalarString($this->app->request()->query->service ?? '');
            $service = $slug !== '' ? ServiceController::findActiveBySlug($this->db, $slug) : null;
            $this->app->render('rdv', $this->auth->view(['service' => $service]));
            return;
        }

        $stepValue = filter_var($this->scalarString($this->app->request()->query->step ?? '1'), FILTER_VALIDATE_INT);
        $step = max(1, min(4, $stepValue === false ? 1 : $stepValue));
        $draft = $this->currentDraft();
        if ($step > 1 && !$this->hasSelectedServices($draft)) {
            $step = 1;
        }

        if ($step === 1) {
            $slug = $this->scalarString($this->app->request()->query->service ?? '');
            $prefill = $slug !== '' ? ServiceController::findActiveBySlug($this->db, $slug) : null;
            $this->renderStepOne($draft, [], $prefill === null ? null : (int) $prefill['id']);
            return;
        }
        if ($step === 2) {
            $this->renderStepTwo($draft, []);
            return;
        }
        if ($step === 3) {
            $this->renderStepThree($draft, [], $this->scalarString($this->app->request()->query->date ?? ''));
            return;
        }
        $this->renderStepFour($draft, []);
    }

    public function submit(): void
    {
        $user = $this->auth->user();
        if ($user !== null && $user['role'] === 'admin') {
            $this->auth->flash('err', 'La réservation en ligne est réservée aux comptes clients.');
            $this->app->redirect('/');
            return;
        }
        if ($user === null) {
            $this->app->redirect('/login?redirect=' . rawurlencode('/rdv'));
            return;
        }
        $data = $this->app->request()->data;
        if (!$this->auth->validCsrf($data->csrf ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }

        $stepValue = filter_var($this->scalarString($data->step ?? ''), FILTER_VALIDATE_INT);
        $step = $stepValue === false ? 0 : $stepValue;
        $draft = $this->currentDraft();
        if ($step === 1) {
            $this->acceptServices($draft, $data);
            return;
        }
        if (!$this->hasSelectedServices($draft)) {
            $this->renderStepOne($draft, ['services' => 'Choisissez au moins un service.']);
            return;
        }
        if ($step === 2) {
            $this->acceptAnimal($draft, $data);
            return;
        }
        if (!isset($draft['animal_id'])) {
            $this->renderStepTwo($draft, ['animal_id' => 'Choisissez un animal avant de continuer.']);
            return;
        }
        if ($step === 3) {
            $this->acceptSlot($draft, $data);
            return;
        }
        if ($step === 4) {
            $this->confirmBooking($draft, $data, $user);
            return;
        }

        $this->app->halt(400, 'Étape de réservation invalide.');
    }

    /**
     * @param array<string,mixed> $draft
     * @param array<string,string> $errors
     */
    private function renderStepOne(array $draft, array $errors, ?int $prefillServiceId = null): void
    {
        $rows = $this->db->fetchAll(
            'SELECT s.id, s.slug, s.name, s.short_description,
                    CASE WHEN (SELECT MIN(so.price) FROM service_options so WHERE so.service_id = s.id) < s.price_from
                         THEN (SELECT MIN(so.price) FROM service_options so WHERE so.service_id = s.id)
                         ELSE s.price_from END AS price_from,
                    s.duration_minutes, c.name AS category_name
             FROM services s
             LEFT JOIN service_category_links l ON l.service_id = s.id
             LEFT JOIN service_categories c ON c.id = l.category_id AND c.is_active = 1 AND c.deleted_at IS NULL
             WHERE s.is_active = 1 AND s.deleted_at IS NULL AND s.duration_minutes > 0
             ORDER BY s.sort_order, s.name'
        );
        $services = array_map(static fn ($row) => is_array($row) ? $row : $row->getData(), $rows);
        $optionsByService = [];
        foreach ($services as $service) {
            $options = $this->db->fetchAll(
                'SELECT id, label, price FROM service_options WHERE service_id = ? ORDER BY sort_order, id',
                [(int) $service['id']]
            );
            $optionsByService[(int) $service['id']] = array_map(
                static fn ($row) => is_array($row) ? $row : $row->getData(),
                $options
            );
        }

        $this->app->render('booking/step1', $this->auth->view([
            'services' => $services,
            'optionsByService' => $optionsByService,
            'selectedServices' => $draft['service_ids'] ?? ($prefillServiceId === null ? [] : [$prefillServiceId]),
            'selectedOptions' => $draft['option_ids'] ?? [],
            'errors' => $errors,
            'step' => 1,
        ]));
    }

    /**
     * @param array<string,mixed> $draft
     * @param array<string,string> $errors
     */
    private function renderStepTwo(array $draft, array $errors): void
    {
        $customer = $this->customerForCurrentUser();
        $animals = [];
        if ($customer !== null) {
            $rows = $this->db->fetchAll(
                'SELECT id, name, species, breed FROM animals
                 WHERE customer_id = ? AND deleted_at IS NULL ORDER BY name, id',
                [(int) $customer['id']]
            );
            $animals = array_map(static fn ($row) => is_array($row) ? $row : $row->getData(), $rows);
        }
        $this->app->render('booking/step2', $this->auth->view([
            'animals' => $animals,
            'selectedAnimal' => $draft['animal_id'] ?? null,
            'hasCustomer' => $customer !== null,
            'errors' => $errors,
            'step' => 2,
        ]));
    }

    /**
     * @param array<string,mixed> $draft
     * @param array<string,string> $errors
     */
    private function renderStepThree(array $draft, array $errors, string $requestedDate): void
    {
        $selection = $this->selectedLines($draft);
        $duration = $selection['duration'];
        $date = $this->validDate($requestedDate) ? $requestedDate : $this->nextBookableDate($duration);
        $slots = $duration > 0 ? $this->availableSlots($date, $duration) : [];
        $this->app->render('booking/step3', $this->auth->view([
            'date' => $date,
            'slots' => $slots,
            'duration' => $duration,
            'errors' => $errors,
            'step' => 3,
        ]));
    }

    /**
     * @param array<string,mixed> $draft
     * @param array<string,string> $errors
     */
    private function renderStepFour(array $draft, array $errors): void
    {
        $selection = $this->selectedLines($draft);
        if ($selection['lines'] === [] || !isset($draft['animal_id'], $draft['starts_at'])) {
            $this->app->redirect('/rdv?step=1');
            return;
        }
        $animal = $this->animalForCurrentUser((int) $draft['animal_id']);
        if ($animal === null) {
            $this->app->redirect('/rdv?step=2');
            return;
        }
        $draft['confirmation_token'] = $draft['confirmation_token'] ?? bin2hex(random_bytes(24));
        $this->session->set(self::DRAFT_KEY, $draft);
        $this->app->render('booking/step4', $this->auth->view([
            'lines' => $selection['lines'],
            'total' => $selection['total'],
            'duration' => $selection['duration'],
            'animal' => $animal,
            'startsAt' => $draft['starts_at'],
            'token' => $draft['confirmation_token'],
            'errors' => $errors,
            'step' => 4,
        ]));
    }

    /**
     * @param array<string,mixed> $draft
     */
    private function acceptServices(array $draft, object $data): void
    {
        $rawIds = $data->service_ids ?? [];
        $rawOptions = $data->option_ids ?? [];
        $ids = [];
        if (is_array($rawIds)) {
            foreach ($rawIds as $rawId) {
                $id = is_scalar($rawId) ? filter_var($rawId, FILTER_VALIDATE_INT) : false;
                if ($id !== false && $id > 0) {
                    $ids[] = $id;
                }
            }
        }
        $ids = array_values(array_unique($ids));
        if ($ids === []) {
            $this->renderStepOne($draft, ['services' => 'Choisissez au moins un service.']);
            return;
        }

        $optionIds = [];
        if (is_array($rawOptions)) {
            foreach ($ids as $id) {
                $option = $rawOptions[$id] ?? '';
                $optionValue = is_scalar($option) ? filter_var($option, FILTER_VALIDATE_INT) : false;
                if ($optionValue !== false && $optionValue > 0) {
                    $optionIds[$id] = $optionValue;
                }
            }
        }
        $draft = [
            'service_ids' => $ids,
            'option_ids' => $optionIds,
            'confirmation_token' => bin2hex(random_bytes(24)),
        ];
        $selection = $this->selectedLines($draft);
        if ($selection['errors'] !== []) {
            $this->renderStepOne($draft, $selection['errors']);
            return;
        }
        $this->session->set(self::DRAFT_KEY, $draft);
        $this->app->redirect('/rdv?step=2');
    }

    /**
     * @param array<string,mixed> $draft
     */
    private function acceptAnimal(array $draft, object $data): void
    {
        $animalId = filter_var($data->animal_id ?? null, FILTER_VALIDATE_INT);
        if ($animalId === false || $animalId < 1 || $this->animalForCurrentUser((int) $animalId) === null) {
            $this->renderStepTwo($draft, ['animal_id' => 'Choisissez un animal qui vous appartient.']);
            return;
        }
        $draft['animal_id'] = (int) $animalId;
        $this->session->set(self::DRAFT_KEY, $draft);
        $this->app->redirect('/rdv?step=3');
    }

    /**
     * @param array<string,mixed> $draft
     */
    private function acceptSlot(array $draft, object $data): void
    {
        $selection = $this->selectedLines($draft);
        $start = trim($this->scalarString($data->starts_at ?? ''));
        if ($selection['errors'] !== [] || !$this->isValidBookableSlot($start, $selection['duration'])) {
            $this->renderStepThree($draft, ['starts_at' => 'Ce créneau est invalide ou n’est plus disponible. Choisissez-en un autre.'], substr($start, 0, 10));
            return;
        }
        $startDate = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $start);
        if ($startDate === false) {
            $this->renderStepThree($draft, ['starts_at' => 'Date ou heure invalide.'], '');
            return;
        }
        $draft['starts_at'] = $startDate->format('Y-m-d H:i:s');
        $draft['ends_at'] = $startDate->modify('+' . $selection['duration'] . ' minutes')->format('Y-m-d H:i:s');
        $this->session->set(self::DRAFT_KEY, $draft);
        $this->app->redirect('/rdv?step=4');
    }

    /**
     * @param array<string,mixed> $draft
     * @param array<string,mixed> $user
     */
    private function confirmBooking(array $draft, object $data, array $user): void
    {
        $savedToken = $draft['confirmation_token'] ?? null;
        $submittedToken = $data->confirmation_token ?? null;
        if (!is_string($savedToken) || !is_string($submittedToken) || !hash_equals($savedToken, $submittedToken)) {
            $this->renderStepFour($draft, ['confirmation_token' => 'La confirmation a expiré. Vérifiez le récapitulatif et réessayez.']);
            return;
        }
        $selection = $this->selectedLines($draft);
        if ($selection['errors'] !== [] || $selection['lines'] === []
            || !isset($draft['animal_id'], $draft['starts_at'], $draft['ends_at'])
        ) {
            $this->app->redirect('/rdv?step=1');
            return;
        }
        $animal = $this->animalForCurrentUser((int) $draft['animal_id']);
        $customer = $this->customerForCurrentUser();
        if ($animal === null || $customer === null || (int) $animal['customer_id'] !== (int) $customer['id']) {
            $this->app->redirect('/rdv?step=2');
            return;
        }

        $this->db->beginTransaction();
        try {
            if ($this->hasOverlap((string) $draft['starts_at'], (string) $draft['ends_at'])) {
                $this->db->rollBack();
                $this->renderStepThree($draft, ['starts_at' => 'Ce créneau vient d’être réservé. Choisissez-en un autre.'], substr((string) $draft['starts_at'], 0, 10));
                return;
            }
            $orderId = (int) $this->db->insert('orders', ['customer_id' => (int) $customer['id']]);
            $this->db->insert('order_appointments', [
                'order_id' => $orderId,
                'animal_id' => (int) $animal['id'],
                'created_by' => (int) $user['id'],
                'starts_at' => (string) $draft['starts_at'],
                'ends_at' => (string) $draft['ends_at'],
                'status' => 'draft',
                'payment_method' => 'on_site',
                'payment_status' => 'unpaid',
            ]);
            foreach ($selection['lines'] as $line) {
                $this->db->insert('order_lines', [
                    'order_id' => $orderId,
                    'service_id' => $line['service_id'],
                    'service_option_id' => $line['service_option_id'],
                    'service_name' => $line['service_name'],
                    'option_label' => $line['option_label'],
                    'unit_price' => $line['unit_price'],
                    'duration_minutes' => $line['duration_minutes'],
                    'quantity' => 1,
                ]);
            }
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }

        $this->session->delete(self::DRAFT_KEY);
        $this->auth->flash('ok', 'Demande de rendez-vous enregistrée. Elle est en attente de confirmation.');
        $this->app->redirect('/commandes/' . $orderId);
    }

    /**
     * @param array<string,mixed> $draft
     * @return array{lines:array<int,array<string,mixed>>,total:int,duration:int,errors:array<string,string>}
     */
    private function selectedLines(array $draft): array
    {
        $lines = [];
        $total = 0;
        $duration = 0;
        $errors = [];
        $ids = $draft['service_ids'] ?? [];
        $options = $draft['option_ids'] ?? [];
        if (!is_array($ids) || !is_array($options)) {
            return ['lines' => [], 'total' => 0, 'duration' => 0, 'errors' => ['services' => 'La sélection a expiré.']];
        }
        foreach ($ids as $rawId) {
            $id = (int) $rawId;
            $service = $this->db->fetchRow(
                'SELECT id, name, price_from, duration_minutes FROM services
                 WHERE id = ? AND is_active = 1 AND deleted_at IS NULL AND duration_minutes > 0',
                [$id]
            );
            if ($service === null) {
                $errors['services'] = 'Un des services sélectionnés n’est plus disponible.';
                continue;
            }
            $serviceData = $service->getData();
            $optionId = isset($options[$id]) ? (int) $options[$id] : null;
            $optionLabel = null;
            $price = (int) $serviceData['price_from'];
            if ($optionId !== null) {
                $option = $this->db->fetchRow(
                    'SELECT id, label, price FROM service_options WHERE id = ? AND service_id = ?',
                    [$optionId, $id]
                );
                if ($option === null) {
                    $errors['services'] = 'Une option de tarif n’est plus disponible.';
                    continue;
                }
                $optionData = $option->getData();
                $optionLabel = (string) $optionData['label'];
                $price = (int) $optionData['price'];
            }
            $lineDuration = (int) $serviceData['duration_minutes'];
            $lines[] = [
                'service_id' => $id,
                'service_option_id' => $optionId,
                'service_name' => (string) $serviceData['name'],
                'option_label' => $optionLabel,
                'unit_price' => $price,
                'duration_minutes' => $lineDuration,
            ];
            $total += $price;
            $duration += $lineDuration;
        }
        return ['lines' => $lines, 'total' => $total, 'duration' => $duration, 'errors' => $errors];
    }

    /**
     * @param array<string,mixed> $draft
     */
    private function hasSelectedServices(array $draft): bool
    {
        return isset($draft['service_ids']) && is_array($draft['service_ids']) && $draft['service_ids'] !== [];
    }

    /** @return array<string,mixed> */
    private function currentDraft(): array
    {
        $draft = $this->session->get(self::DRAFT_KEY);
        return is_array($draft) ? $draft : [];
    }

    /** @return array<string,mixed>|null */
    private function customerForCurrentUser(): ?array
    {
        $user = $this->auth->user();
        if ($user === null) {
            return null;
        }
        $row = $this->db->fetchRow(
            'SELECT id FROM customers WHERE user_id = ? AND deleted_at IS NULL',
            [(int) $user['id']]
        );
        return $row !== null ? $row->getData() : null;
    }

    /** @return array<string,mixed>|null */
    private function animalForCurrentUser(int $animalId): ?array
    {
        $customer = $this->customerForCurrentUser();
        if ($customer === null) {
            return null;
        }
        $row = $this->db->fetchRow(
            'SELECT id, customer_id, name, species, breed FROM animals
             WHERE id = ? AND customer_id = ? AND deleted_at IS NULL',
            [$animalId, (int) $customer['id']]
        );
        return $row !== null ? $row->getData() : null;
    }

    /**
     * @return array<int,string>
     */
    private function availableSlots(string $date, int $duration): array
    {
        $window = $this->openingWindow($date);
        if ($window === null || $duration < 1) {
            return [];
        }
        $busy = $this->db->fetchAll(
            'SELECT a.starts_at, a.ends_at
             FROM order_appointments a
             JOIN orders o ON o.id = a.order_id
             WHERE o.deleted_at IS NULL AND a.status IN (?, ?)
               AND a.starts_at < ? AND a.ends_at > ?',
            ['draft', 'validated', $window['close'], $window['open']]
        );
        $busyRanges = array_map(static fn ($row) => is_array($row) ? $row : $row->getData(), $busy);
        $slots = [];
        $cursor = new DateTimeImmutable($window['open']);
        $closing = new DateTimeImmutable($window['close']);
        while ($cursor->modify('+' . $duration . ' minutes') <= $closing) {
            $end = $cursor->modify('+' . $duration . ' minutes');
            if ($cursor > new DateTimeImmutable() && (int) $cursor->format('i') % self::SLOT_STEP_MINUTES === 0) {
                $overlaps = false;
                foreach ($busyRanges as $range) {
                    if ((string) $range['starts_at'] < $end->format('Y-m-d H:i:s')
                        && (string) $range['ends_at'] > $cursor->format('Y-m-d H:i:s')
                    ) {
                        $overlaps = true;
                        break;
                    }
                }
                if (!$overlaps) {
                    $slots[] = $cursor->format('Y-m-d H:i');
                }
            }
            $cursor = $cursor->modify('+' . self::SLOT_STEP_MINUTES . ' minutes');
        }
        return $slots;
    }

    private function isValidBookableSlot(string $start, int $duration): bool
    {
        $dateTime = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $start);
        if ($dateTime === false || $dateTime->format('Y-m-d H:i') !== $start || $dateTime <= new DateTimeImmutable()) {
            return false;
        }
        $window = $this->openingWindow($dateTime->format('Y-m-d'));
        if ($window === null || (int) $dateTime->format('i') % self::SLOT_STEP_MINUTES !== 0) {
            return false;
        }
        $end = $dateTime->modify('+' . $duration . ' minutes');
        if ($dateTime < new DateTimeImmutable($window['open']) || $end > new DateTimeImmutable($window['close'])) {
            return false;
        }
        return !$this->hasOverlap($dateTime->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s'));
    }

    private function hasOverlap(string $startsAt, string $endsAt): bool
    {
        return (int) $this->db->fetchField(
            'SELECT COUNT(*)
             FROM order_appointments a
             JOIN orders o ON o.id = a.order_id
             WHERE o.deleted_at IS NULL AND a.status IN (?, ?)
               AND a.starts_at < ? AND a.ends_at > ?',
            ['draft', 'validated', $endsAt, $startsAt]
        ) > 0;
    }

    /** @return array{open:string,close:string}|null */
    private function openingWindow(string $date): ?array
    {
        $dateTime = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($dateTime === false || $dateTime->format('Y-m-d') !== $date) {
            return null;
        }
        $day = (int) $dateTime->format('N');
        if ($day === 7) {
            return null;
        }
        $opening = $date . ' 08:00:00';
        $closing = $date . ($day === 6 ? ' 12:00:00' : ' 17:00:00');
        return ['open' => $opening, 'close' => $closing];
    }

    private function validDate(string $date): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date && $date >= date('Y-m-d');
    }

    private function scalarString(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    private function nextBookableDate(int $duration): string
    {
        $date = new DateTimeImmutable('today');
        for ($offset = 0; $offset < 8; $offset++) {
            $candidate = $date->modify('+' . $offset . ' days')->format('Y-m-d');
            if ($this->availableSlots($candidate, $duration) !== []) {
                return $candidate;
            }
        }
        return $date->modify('+1 day')->format('Y-m-d');
    }
}
