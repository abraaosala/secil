<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreatePermissionsTables extends AbstractMigration
{
    public function change(): void
    {
        // permissions table
        $permissions = $this->table('permissions', [
            'collation' => 'utf8mb4_unicode_ci',
            'id' => false,
            'primary_key' => ['id'],
        ]);
        $permissions
            ->addColumn('id', 'biginteger', ['identity' => true, 'signed' => false, 'null' => false])
            ->addColumn('name', 'string', ['limit' => 191, 'null' => false])
            ->addColumn('guard_name', 'string', ['limit' => 191, 'null' => false])
            ->addColumn('created_at', 'datetime', ['null' => true])
            ->addColumn('updated_at', 'datetime', ['null' => true])
            ->addIndex(['name', 'guard_name'], ['unique' => true])
            ->create();

        // roles table
        $roles = $this->table('roles', [
            'collation' => 'utf8mb4_unicode_ci',
            'id' => false,
            'primary_key' => ['id'],
        ]);
        $roles
            ->addColumn('id', 'biginteger', ['identity' => true, 'signed' => false, 'null' => false])
            ->addColumn('name', 'string', ['limit' => 191, 'null' => false])
            ->addColumn('guard_name', 'string', ['limit' => 191, 'null' => false])
            ->addColumn('created_at', 'datetime', ['null' => true])
            ->addColumn('updated_at', 'datetime', ['null' => true])
            ->addIndex(['name', 'guard_name'], ['unique' => true])
            ->create();

        // model_has_permissions table
        $this->table('model_has_permissions', ['collation' => 'utf8mb4_unicode_ci', 'id' => false, 'primary_key' => ['permission_id', 'model_id', 'model_type']])
            ->addColumn('permission_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('model_type', 'string', ['limit' => 191, 'null' => false])
            ->addColumn('model_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addIndex(['model_id', 'model_type'], ['name' => 'model_has_permissions_model_id_model_type_index'])
            ->addForeignKey('permission_id', 'permissions', 'id', ['delete' => 'CASCADE', 'update' => 'CASCADE'])
            ->create();

        // model_has_roles table
        $this->table('model_has_roles', ['collation' => 'utf8mb4_unicode_ci', 'id' => false, 'primary_key' => ['role_id', 'model_id', 'model_type']])
            ->addColumn('role_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('model_type', 'string', ['limit' => 191, 'null' => false])
            ->addColumn('model_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addIndex(['model_id', 'model_type'], ['name' => 'model_has_roles_model_id_model_type_index'])
            ->addForeignKey('role_id', 'roles', 'id', ['delete' => 'CASCADE', 'update' => 'CASCADE'])
            ->create();

        // role_has_permissions table
        $this->table('role_has_permissions', ['collation' => 'utf8mb4_unicode_ci', 'id' => false, 'primary_key' => ['permission_id', 'role_id']])
            ->addColumn('permission_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('role_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addForeignKey('permission_id', 'permissions', 'id', ['delete' => 'CASCADE', 'update' => 'CASCADE'])
            ->addForeignKey('role_id', 'roles', 'id', ['delete' => 'CASCADE', 'update' => 'CASCADE'])
            ->create();
    }
}
