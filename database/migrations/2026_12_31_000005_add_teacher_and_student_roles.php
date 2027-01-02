<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * Neue Rollen für Schulen: Lehrkraft, Verantwortliche Lehrkraft und Schüler:innen. Die Rollen erhalten vorerst keine Berechtigungen
 * (App\Modules\AccessGovernance\Support\Capabilities); sie werden in der Rollenverwaltung und bei der Annahme von Zugangsanträgen
 * vergeben. Idempotent, wie der Seeder (RoleSeeder).
 */
return new class extends Migration
{
    private const ROLES = [
        'teacher' => 'Lehrkraft',
        'responsible_teacher' => 'Verantwortliche Lehrkraft',
        'student' => 'Schüler:innen',
    ];

    public function up(): void
    {
        foreach (self::ROLES as $key => $name) {
            DB::table('roles')->updateOrInsert(
                ['key' => $key],
                ['name' => $name, 'is_system' => true, 'created_at' => now(), 'updated_at' => now()],
            );
        }
    }

    public function down(): void
    {
        $ids = DB::table('roles')->whereIn('key', array_keys(self::ROLES))->pluck('id');

        DB::table('role_assignments')->whereIn('role_id', $ids)->delete();
        DB::table('roles')->whereIn('id', $ids)->delete();
    }
};
