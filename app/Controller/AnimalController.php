<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Auth;
use App\Utils\AuditLog;
use App\Utils\PhotoProcessor;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\UploadedFile;

/**
 * Animaux. Un Utilisateur ne voit/modifie que les animaux de SA fiche client
 * (filtrage par jointure SQL sur customers.user_id, jamais par un if après
 * coup) ; le Gestionnaire et l'Administrateur voient et gèrent tous les
 * animaux, pour n'importe quel client.
 */
class AnimalController
{
    public const SPECIES = ['Chien', 'Chat', 'Oiseau', 'Autre'];

    private const SORTS = [
        'nom' => 'a.name',
        'espece' => 'a.species',
        'date' => 'a.birth_date',
    ];

    private const PER_PAGE = 10;
    private const MAX_PHOTOS_PER_ANIMAL = 3;
    private const MAX_PHOTOS_PER_UPLOAD = 3;

    private Engine $app;
    private Auth $auth;
    private SimplePdo $db;

    public function __construct(Engine $app, Auth $auth, SimplePdo $db)
    {
        $this->app = $app;
        $this->auth = $auth;
        $this->db = $db;
    }

    private function isManager(): bool
    {
        return $this->auth->hasRole('manager', 'admin');
    }

    /** Fiche client de l'utilisateur connecté, ou null s'il n'en a pas encore. */
    private function ownCustomerId(): ?int
    {
        $uid = (int) ($this->auth->user()['id'] ?? 0);
        $row = $this->db->fetchRow('SELECT id FROM customers WHERE user_id = ? AND deleted_at IS NULL', [$uid]);
        return $row !== null ? (int) $row['id'] : null;
    }

    public function index(): void
    {
        $manager = $this->isManager();
        $customerId = null;
        if (!$manager) {
            $customerId = $this->ownCustomerId();
            if ($customerId === null) {
                $this->auth->flash('err', 'Merci de renseigner vos coordonnées avant d\'accéder à vos animaux.');
                $this->app->redirect('/profil');
                return;
            }
        }

        $q = $this->app->request()->query;
        $search = trim((string) ($q->q ?? ''));
        $sortKey = (string) ($q->tri ?? 'nom');
        $col = self::SORTS[$sortKey] ?? self::SORTS['nom']; // liste blanche : jamais d'entrée brute dans le SQL
        $tri = array_key_exists($sortKey, self::SORTS) ? $sortKey : 'nom';
        $dir = ((string) ($q->ordre ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';
        $ordre = strtolower($dir);

        $where = 'a.deleted_at IS NULL AND c.deleted_at IS NULL';
        $params = [];
        if (!$manager) {
            $where .= ' AND c.id = ?';
            $params[] = $customerId;
        }
        if ($search !== '') {
            $where .= " AND (a.name LIKE ? ESCAPE '\\' OR a.species LIKE ? ESCAPE '\\')";
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
            $params[] = $like;
            $params[] = $like;
        }

        $total = (int) $this->db->fetchField(
            "SELECT COUNT(*) FROM animals a JOIN customers c ON c.id = a.customer_id WHERE $where",
            $params
        );
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = max(1, (int) ($q->page ?? 1));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * self::PER_PAGE;

        $sql = "SELECT a.id, a.name, a.species, a.breed, a.birth_date, a.customer_id,
                       c.first_name AS owner_first_name, c.last_name AS owner_last_name,
                       (SELECT p.id FROM animal_photos p WHERE p.animal_id = a.id AND p.deleted_at IS NULL
                        ORDER BY p.id ASC LIMIT 1) AS first_photo_id
                FROM animals a JOIN customers c ON c.id = a.customer_id
                WHERE $where
                ORDER BY $col $dir, a.id ASC
                LIMIT ? OFFSET ?";
        $rows = $this->db->fetchAll($sql, array_merge($params, [self::PER_PAGE, $offset]));

        $this->app->render('animaux/index', $this->auth->view([
            'animals' => array_map(static fn ($r) => is_array($r) ? $r : $r->getData(), $rows),
            'manager' => $manager,
            'search' => $search,
            'tri' => $tri,
            'ordre' => $ordre,
            'page' => $page,
            'totalPages' => $totalPages,
            'totalCount' => $total,
        ]));
    }

    public function show(string $id): void
    {
        $animal = $this->findAccessible((int) $id);
        if ($animal === null) {
            $this->app->halt(404, 'Animal introuvable.');
            return;
        }
        $this->app->render('animaux/show', $this->auth->view([
            'animal' => $animal,
            'photos' => $this->photosFor((int) $animal['id']),
        ]));
    }

    public function createForm(): void
    {
        if (!$this->isManager() && $this->ownCustomerId() === null) {
            $this->auth->flash('err', 'Merci de renseigner vos coordonnées avant d\'ajouter un animal.');
            $this->app->redirect('/profil');
            return;
        }
        $this->app->render('animaux/form', $this->auth->view([
            'errors' => [],
            'old' => [],
            'animal' => null,
            'customers' => $this->isManager() ? $this->allCustomers() : [],
            'photos' => [],
        ]));
    }

    public function store(): void
    {
        $d = $this->app->request()->data;
        if (!$this->auth->validCsrf($d->csrf ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }
        $manager = $this->isManager();
        if ($manager) {
            $customerId = $this->validCustomerId($d->customer_id ?? null);
        } else {
            $customerId = $this->ownCustomerId();
            if ($customerId === null) {
                $this->app->redirect('/profil');
                return;
            }
        }

        $f = [
            'name' => trim((string) ($d->name ?? '')),
            'species' => trim((string) ($d->species ?? '')),
            'breed' => trim((string) ($d->breed ?? '')),
            'birth_date' => trim((string) ($d->birth_date ?? '')),
        ];
        $errors = self::validate($f);
        if ($manager && $customerId === null) {
            $errors['customer_id'] = 'Client invalide.';
        }
        if ($errors !== []) {
            $this->app->render('animaux/form', $this->auth->view([
                'errors' => $errors,
                'old' => $f + ['customer_id' => $d->customer_id ?? null],
                'animal' => null,
                'customers' => $manager ? $this->allCustomers() : [],
                'photos' => [],
            ]));
            return;
        }

        $animalId = (int) $this->db->insert('animals', [
            'customer_id' => $customerId,
            'name' => $f['name'],
            'species' => $f['species'],
            'breed' => $f['breed'] !== '' ? $f['breed'] : null,
            'birth_date' => $f['birth_date'] !== '' ? $f['birth_date'] : null,
        ]);

        $photoErrors = $this->handleUploadedPhotos($animalId, 0);
        $message = 'Animal ajouté.';
        if ($photoErrors !== []) {
            $message .= ' Mais : ' . implode(' ', $photoErrors);
        }
        $this->auth->flash($photoErrors === [] ? 'ok' : 'err', $message);
        $this->app->redirect('/animaux/' . $animalId);
    }

    public function editForm(string $id): void
    {
        $animal = $this->findAccessible((int) $id);
        if ($animal === null) {
            $this->app->halt(404, 'Animal introuvable.');
            return;
        }
        $this->app->render('animaux/form', $this->auth->view([
            'errors' => [],
            'old' => $animal,
            'animal' => $animal,
            'customers' => $this->isManager() ? $this->allCustomers() : [],
            'photos' => $this->photosFor((int) $animal['id']),
        ]));
    }

    public function update(string $id): void
    {
        $animal = $this->findAccessible((int) $id);
        if ($animal === null) {
            $this->app->halt(404, 'Animal introuvable.');
            return;
        }
        $d = $this->app->request()->data;
        if (!$this->auth->validCsrf($d->csrf ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }

        $manager = $this->isManager();
        $customerId = (int) $animal['customer_id']; // par défaut : propriétaire inchangé
        if ($manager) {
            $customerId = $this->validCustomerId($d->customer_id ?? null);
        }

        $f = [
            'name' => trim((string) ($d->name ?? '')),
            'species' => trim((string) ($d->species ?? '')),
            'breed' => trim((string) ($d->breed ?? '')),
            'birth_date' => trim((string) ($d->birth_date ?? '')),
        ];
        $errors = self::validate($f);
        if ($manager && $customerId === null) {
            $errors['customer_id'] = 'Client invalide.';
        }
        if ($errors !== []) {
            $this->app->render('animaux/form', $this->auth->view([
                'errors' => $errors,
                'old' => $f + ['id' => $animal['id'], 'customer_id' => $d->customer_id ?? $animal['customer_id']],
                'animal' => $animal,
                'customers' => $manager ? $this->allCustomers() : [],
                'photos' => $this->photosFor((int) $animal['id']),
            ]));
            return;
        }

        $this->db->update('animals', [
            'customer_id' => $customerId,
            'name' => $f['name'],
            'species' => $f['species'],
            'breed' => $f['breed'] !== '' ? $f['breed'] : null,
            'birth_date' => $f['birth_date'] !== '' ? $f['birth_date'] : null,
        ], 'id = ?', [(int) $animal['id']]);

        $photoErrors = $this->handleUploadedPhotos((int) $animal['id'], $this->photoCount((int) $animal['id']));
        $message = 'Animal mis à jour.';
        if ($photoErrors !== []) {
            $message .= ' Mais : ' . implode(' ', $photoErrors);
        }
        $this->auth->flash($photoErrors === [] ? 'ok' : 'err', $message);
        $this->app->redirect('/animaux/' . (int) $animal['id']);
    }

    /**
     * Un animal, visible par l'utilisateur courant (Gestionnaire/Admin : tous ;
     * Utilisateur : seulement ceux de sa fiche client, vérifié dans la clause WHERE).
     *
     * @return array<string,mixed>|null
     */
    private function findAccessible(int $id): ?array
    {
        $sql = 'SELECT a.id, a.name, a.species, a.breed, a.birth_date, a.customer_id,
                       c.first_name AS owner_first_name, c.last_name AS owner_last_name
                FROM animals a JOIN customers c ON c.id = a.customer_id
                WHERE a.id = ? AND a.deleted_at IS NULL AND c.deleted_at IS NULL';
        $params = [$id];
        if (!$this->isManager()) {
            $customerId = $this->ownCustomerId();
            if ($customerId === null) {
                return null;
            }
            $sql .= ' AND c.id = ?';
            $params[] = $customerId;
        }
        $row = $this->db->fetchRow($sql, $params);
        return $row !== null ? $row->getData() : null;
    }

    /** @return array<int,array<string,mixed>> */
    private function allCustomers(): array
    {
        $rows = $this->db->fetchAll(
            'SELECT id, first_name, last_name FROM customers WHERE deleted_at IS NULL ORDER BY last_name, first_name'
        );
        return array_map(static fn ($r) => is_array($r) ? $r : $r->getData(), $rows);
    }

    private function validCustomerId(mixed $raw): ?int
    {
        $id = (int) $raw;
        if ($id <= 0) {
            return null;
        }
        $row = $this->db->fetchRow('SELECT id FROM customers WHERE id = ? AND deleted_at IS NULL', [$id]);
        return $row !== null ? $id : null;
    }

    /**
     * @param array<string,string> $f
     * @return array<string,string>
     */
    public static function validate(array $f): array
    {
        $e = [];
        if ($f['name'] === '' || mb_strlen($f['name']) > 80) {
            $e['name'] = 'Nom obligatoire (80 caractères max).';
        }
        if (!in_array($f['species'], self::SPECIES, true)) {
            $e['species'] = 'Espèce invalide.';
        }
        if ($f['breed'] !== '' && mb_strlen($f['breed']) > 80) {
            $e['breed'] = 'Race trop longue (80 max).';
        }
        if ($f['birth_date'] !== '') {
            if (
                preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $f['birth_date'], $m) !== 1
                || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])
            ) {
                $e['birth_date'] = 'Date de naissance invalide (format AAAA-MM-JJ).';
            } elseif ($f['birth_date'] > date('Y-m-d')) {
                $e['birth_date'] = 'La date de naissance ne peut pas être dans le futur.';
            }
        }
        return $e;
    }

    /**
     * Sert une photo d'animal (fichier hors de public/), avec contrôle d'accès :
     * Utilisateur -> seulement les photos de ses propres animaux (jointure SQL),
     * Gestionnaire/Administrateur -> toutes. Photo inexistante/supprimée/d'un
     * autre propriétaire : 404, jamais de distinction d'erreur révélée.
     */
    public function photo(string $id): void
    {
        $sql = 'SELECT p.filename
                FROM animal_photos p
                JOIN animals a ON a.id = p.animal_id
                JOIN customers c ON c.id = a.customer_id
                WHERE p.id = ? AND p.deleted_at IS NULL AND a.deleted_at IS NULL AND c.deleted_at IS NULL';
        $params = [(int) $id];
        if (!$this->isManager()) {
            $customerId = $this->ownCustomerId();
            if ($customerId === null) {
                $this->app->halt(404, 'Photo introuvable.');
                return;
            }
            $sql .= ' AND c.id = ?';
            $params[] = $customerId;
        }

        $row = $this->db->fetchRow($sql, $params);
        if ($row === null) {
            $this->app->halt(404, 'Photo introuvable.');
            return;
        }

        $filename = (string) $row['filename'];
        $path = $this->storageDir() . DIRECTORY_SEPARATOR . $filename;
        if (!is_file($path)) {
            $this->app->halt(404, 'Photo introuvable.');
            return;
        }

        $mime = str_ends_with($filename, '.webp') ? 'image/webp' : 'image/jpeg';
        $this->app->response()
            ->header('Content-Type', $mime)
            ->header('X-Content-Type-Options', 'nosniff')
            ->header('Cache-Control', 'private, max-age=3600')
            ->write((string) file_get_contents($path));
    }

    /**
     * Supprime une photo (suppression logique + fichier physique retiré du disque,
     * puisqu'une fois masquée en base elle ne sert plus à rien sur le disque).
     * Réservé au propriétaire de l'animal ou au Gestionnaire/Administrateur.
     */
    public function deletePhoto(string $id): void
    {
        $d = $this->app->request()->data;
        if (!$this->auth->validCsrf($d->csrf ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }

        $sql = 'SELECT p.id, p.filename, p.animal_id
                FROM animal_photos p
                JOIN animals a ON a.id = p.animal_id
                JOIN customers c ON c.id = a.customer_id
                WHERE p.id = ? AND p.deleted_at IS NULL AND a.deleted_at IS NULL AND c.deleted_at IS NULL';
        $params = [(int) $id];
        if (!$this->isManager()) {
            $customerId = $this->ownCustomerId();
            if ($customerId === null) {
                $this->app->halt(404, 'Photo introuvable.');
                return;
            }
            $sql .= ' AND c.id = ?';
            $params[] = $customerId;
        }

        $row = $this->db->fetchRow($sql, $params);
        if ($row === null) {
            $this->app->halt(404, 'Photo introuvable.');
            return;
        }

        $photo = $row->getData();
        $this->db->update('animal_photos', ['deleted_at' => date('c')], 'id = ?', [(int) $photo['id']]);
        $path = $this->storageDir() . DIRECTORY_SEPARATOR . (string) $photo['filename'];
        if (is_file($path)) {
            @unlink($path);
        }

        $this->auth->flash('ok', 'Photo supprimée.');
        $this->app->redirect('/animaux/' . (int) $photo['animal_id']);
    }

    /** Confirmation avant suppression (logique) : même accès que la fiche (propriétaire ou Gestionnaire/Admin). */
    public function confirmDelete(string $id): void
    {
        $animal = $this->findAccessible((int) $id);
        if ($animal === null) {
            $this->app->halt(404, 'Animal introuvable.');
            return;
        }
        $this->app->render('animaux/delete', $this->auth->view(['animal' => $animal]));
    }

    /**
     * Suppression logique (deleted_at) : l'historique des rendez-vous liés à cet
     * animal reste consultable, la suppression définitive (réservée à l'admin,
     * avec blocage si des rendez-vous existent) se fait depuis la corbeille.
     */
    public function delete(string $id): void
    {
        $animal = $this->findAccessible((int) $id);
        if ($animal === null) {
            $this->app->halt(404, 'Animal introuvable.');
            return;
        }
        $d = $this->app->request()->data;
        if (!$this->auth->validCsrf($d->csrf ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }
        $this->db->update('animals', ['deleted_at' => date('c')], 'id = ? AND deleted_at IS NULL', [(int) $animal['id']]);
        $actor = $this->auth->user();
        AuditLog::record(
            $this->db,
            AuditLog::ANIMAL_SOFT_DELETED,
            'animal',
            (int) $animal['id'],
            (string) $animal['name'],
            $actor !== null ? (int) $actor['id'] : null,
            $actor['email'] ?? null
        );
        $this->auth->flash('ok', 'Animal supprimé.');
        $this->app->redirect('/animaux');
    }

    private function storageDir(): string
    {
        return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'animals';
    }

    /** @return array<int,array<string,mixed>> */
    private function photosFor(int $animalId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT id, original_name FROM animal_photos WHERE animal_id = ? AND deleted_at IS NULL ORDER BY id ASC',
            [$animalId]
        );
        return array_map(static fn ($r) => is_array($r) ? $r : $r->getData(), $rows);
    }

    private function photoCount(int $animalId): int
    {
        return (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM animal_photos WHERE animal_id = ? AND deleted_at IS NULL',
            [$animalId]
        );
    }

    /**
     * Traite les photos éventuellement envoyées (champ "photos[]"), facultatif et
     * jamais bloquant pour l'enregistrement de l'animal lui-même (déjà fait par
     * l'appelant). Retourne les messages des photos refusées, pour information.
     *
     * @return array<int,string>
     */
    private function handleUploadedPhotos(int $animalId, int $existingCount): array
    {
        $files = $this->app->request()->getUploadedFiles()['photos'] ?? [];
        if ($files instanceof UploadedFile) {
            $files = [$files];
        }
        if ($files === []) {
            return [];
        }

        $hasRealFile = false;
        foreach ($files as $f) {
            if ($f->getError() !== UPLOAD_ERR_NO_FILE) {
                $hasRealFile = true;
                break;
            }
        }
        if (!$hasRealFile) {
            return [];
        }

        if (!PhotoProcessor::available()) {
            return ["Les photos n'ont pas pu être enregistrées : le serveur ne peut pas traiter les images pour le moment (module GD manquant). L'animal a bien été enregistré sans photo."];
        }

        $errors = [];
        $slot = $existingCount;
        foreach ($files as $i => $file) {
            if ($i >= self::MAX_PHOTOS_PER_UPLOAD) {
                $errors[] = $file->getClientFilename() . ' : ignorée, maximum ' . self::MAX_PHOTOS_PER_UPLOAD . ' photos par envoi.';
                continue;
            }
            if ($slot >= self::MAX_PHOTOS_PER_ANIMAL) {
                $errors[] = $file->getClientFilename() . ' : ignorée, maximum ' . self::MAX_PHOTOS_PER_ANIMAL . ' photos par animal.';
                continue;
            }

            $result = PhotoProcessor::process($file, $this->storageDir());
            if ($result['skip']) {
                continue;
            }
            if (!$result['ok']) {
                $errors[] = (string) $result['error'];
                continue;
            }

            $this->db->insert('animal_photos', [
                'animal_id' => $animalId,
                'filename' => $result['filename'],
                'original_name' => $result['original_name'],
            ]);
            $slot++;
        }

        return $errors;
    }
}
