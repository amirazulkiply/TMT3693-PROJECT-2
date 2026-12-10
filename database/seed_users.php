<?php
declare(strict_types=1);

/**
 * Creates the two test accounts for the lecturer (run once, safe to run again):
 *   php database/seed_users.php
 * Passwords are hashed with bcrypt before they reach the database; no plain text is stored.
 * Change the passwords below before you deploy, and write the final ones in the submission package.
 */
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Models\User;
use App\Services\UserValidator;
use App\Core\Database;

$accounts = [
    [
        'role' => 'admin', 'password' => 'Kraf@Admin2026',
        'data' => ['full_name' => 'KrafBorneo Administrator', 'email' => 'admin@krafborneo.test', 'contact_no' => '0128765431',
                   'address' => 'Lot 1, Jalan Datuk Mohammad Musa, UNIMAS', 'postcode' => '94300', 'city' => 'Kota Samarahan', 'state' => 'Sarawak'],
    ],
    [
        'role' => 'member', 'password' => 'Kraf@Sarawak2026',
        'data' => ['full_name' => 'Siti Aminah binti Ali', 'email' => 'member@krafborneo.test', 'contact_no' => '0128765432',
                   'address' => 'Lot 12, Jalan Muara Tuang, Kota Samarahan', 'postcode' => '94300', 'city' => 'Kota Samarahan', 'state' => 'Sarawak'],
    ],
];

foreach ($accounts as $a) {
    [$clean, $errors] = UserValidator::profile($a['data']);
    $clean['email'] = $a['data']['email'];
    $errors += UserValidator::password($a['password'], $a['password']);
    if ($errors) {
        fwrite(STDERR, "Seed data for {$clean['email']} breaks a field rule: " . json_encode($errors) . "\n");
        exit(1);
    }
    $hash = UserValidator::hash($a['password']);
    $existing = User::findByEmail($clean['email']);
    if ($existing) {
        $st = Database::pdo()->prepare('UPDATE users SET password_hash = ?, role = ?, status = "active" WHERE user_id = ?');
        $st->execute([$hash, $a['role'], $existing['user_id']]);
        echo "Updated  {$a['role']}: {$clean['email']}\n";
    } else {
        User::create($clean, $hash, $a['role']);
        echo "Created  {$a['role']}: {$clean['email']}\n";
    }
}
echo "Done. Passwords are listed in the file you are reading; do not reuse real passwords here.\n";
