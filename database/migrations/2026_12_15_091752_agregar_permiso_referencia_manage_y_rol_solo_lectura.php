<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const PERMISOS_DE_LECTURA = [
        'solicitudes.view',
        'historico.view',
        'solicitudes.analytics',
        'dashboard.view',
        'inbox.view',
        'clinicas.view',
    ];

    public function up(): void
    {
        $gestionar = Permission::query()->updateOrCreate(
            ['name' => 'referencia.manage', 'guard_name' => 'web'],
            [
                'display_name' => 'Gestionar referencias (escritura)',
                'description' => 'Permite aceptar, negar, editar, eliminar, responder correos, gestionar clínicas y exportar. Sin este permiso el usuario solo puede consultar',
            ],
        );

        // Los roles que ya operaban conservan exactamente lo que podían hacer.
        Role::query()
            ->whereHas('permissions', fn ($q) => $q->whereIn('name', self::PERMISOS_DE_LECTURA))
            ->get()
            ->each(fn (Role $rol) => $rol->givePermissionTo($gestionar));

        $soloLectura = Role::query()->updateOrCreate(
            ['name' => 'solo-lectura', 'guard_name' => 'web'],
            [
                'display_name' => 'Solo lectura',
                'description' => 'Consulta todas las pantallas operativas sin poder modificar, responder ni exportar',
                'is_active' => true,
            ],
        );
        $soloLectura->syncPermissions(Permission::query()->whereIn('name', self::PERMISOS_DE_LECTURA)->pluck('name')->all());

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Role::query()->where('name', 'solo-lectura')->delete();
        Permission::query()->where('name', 'referencia.manage')->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
