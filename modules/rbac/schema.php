<?php

declare(strict_types=1);

use App\Foundation\Schema\Schema;
use App\Foundation\Schema\TableDefinition;

return Schema::make('rbac')
    ->version('1.0.0')
    ->table('roles', function (TableDefinition $t): void {
        $t->bigId('id');
        $t->string('name', 100);
        $t->string('slug', 100);
        $t->string('description', 255)->nullable();
        $t->unique(['slug']);
    })
    ->table('permissions', function (TableDefinition $t): void {
        $t->bigId('id');
        $t->string('name', 100);
        $t->string('slug', 100);
        $t->string('description', 255)->nullable();
        $t->unique(['slug']);
    })
    ->table('role_user', function (TableDefinition $t): void {
        $t->bigInt('user_id');
        $t->bigInt('role_id');
        $t->primary(['user_id', 'role_id']);
    })
    ->table('permission_role', function (TableDefinition $t): void {
        $t->bigInt('permission_id');
        $t->bigInt('role_id');
        $t->primary(['permission_id', 'role_id']);
    });