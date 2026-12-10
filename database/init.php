<?php
// Usage : php database/init.php
// Assemble schema/*.sql -> schema.sql, seed/*.sql -> seed.sql, les deux -> maquette.sql, puis crée la base SQLite.
declare(strict_types=1);

$dir = __DIR__;
$join = static function (string $folder) use ($dir): string {
    $files = glob($dir . '/' . $folder . '/*.sql') ?: [];
    sort($files, SORT_STRING);
    $out = '';
    foreach ($files as $f) {
        $out .= '-- >>> ' . basename($f) . "\n" . file_get_contents($f) . "\n";
    }
    return $out;
};

$schema = $join('schema');
$seed = $join('seed');
file_put_contents($dir . '/schema.sql', $schema);
file_put_contents($dir . '/seed.sql', $seed);
file_put_contents($dir . '/maquette.sql', "-- SCHEMA\n" . $schema . "\n-- DONNEES\n" . $seed);

$path = $dir . '/clinique.sqlite';
if (is_file($path)) {
    unlink($path);
}
$pdo = new PDO('sqlite:' . $path, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec('PRAGMA foreign_keys = ON');
$pdo->exec($schema);
$pdo->exec($seed);

foreach (['users', 'customers', 'animals'] as $t) {
    echo $t . ' : ' . $pdo->query("SELECT COUNT(*) FROM $t")->fetchColumn() . " lignes\n";
}
echo "Base creee : database/clinique.sqlite\n";
