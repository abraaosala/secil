<?php

declare(strict_types=1);

use Phinx\Seed\AbstractSeed;

final class UserSeeder extends AbstractSeed
{
    public function getDependencies(): array
    {
        return ['RolesAndPermissionsSeeder'];
    }

    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        $adminEmail = 'admin@secil.co.ao';

        $exists = $this->fetchRow(
            sprintf("SELECT id FROM user WHERE email = '%s'", $adminEmail)
        );

        if (! $exists) {
            $this->table('user')->insert([
                'name' => 'Administrador',
                'email' => $adminEmail,
                'password' => password_hash('admin123', PASSWORD_BCRYPT),
                'created_at' => $now,
                'updated_at' => $now,
            ])->saveData();
        }
    }
}
