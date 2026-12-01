<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $permissions = [
            'team_schedules.view' => ['Lihat pembagian tim event', 'team_schedules'],
            'team_schedules.manage' => ['Kelola jadwal pembagian tim', 'team_schedules'],
            'team_schedules.assign_members' => ['Membagikan anggota tim event', 'team_schedules'],
        ];

        foreach ($permissions as $slug => [$name, $module]) {
            DB::table('permissions')->insertOrIgnore([
                'slug' => $slug,
                'name' => $name,
                'module' => $module,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $grants = [
            'permitter' => ['team_schedules.view', 'team_schedules.manage'],
            'pic' => ['team_schedules.view', 'team_schedules.assign_members'],
            'admin_event' => ['team_schedules.view'],
            'system_admin' => array_keys($permissions),
            'developer' => array_keys($permissions),
        ];

        foreach ($grants as $roleSlug => $permissionSlugs) {
            $roleId = DB::table('roles')->where('slug', $roleSlug)->value('id');

            if ($roleId === null) {
                continue;
            }

            $permissionIds = DB::table('permissions')
                ->whereIn('slug', $permissionSlugs)
                ->pluck('id');

            foreach ($permissionIds as $permissionId) {
                DB::table('permission_role')->insertOrIgnore([
                    'permission_id' => $permissionId,
                    'role_id' => $roleId,
                ]);
            }
        }
    }

    public function down(): void
    {
        $permissionIds = DB::table('permissions')
            ->whereIn('slug', [
                'team_schedules.view',
                'team_schedules.manage',
                'team_schedules.assign_members',
            ])
            ->pluck('id');

        DB::table('permission_role')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
    }
};
