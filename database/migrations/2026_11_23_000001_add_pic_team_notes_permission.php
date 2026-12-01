<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('permissions')->insertOrIgnore([
            'slug' => 'pic_team_notes.manage',
            'name' => 'Kelola catatan PIC',
            'module' => 'pic_team_notes',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $permissionId = DB::table('permissions')->where('slug', 'pic_team_notes.manage')->value('id');
        $roles = DB::table('roles')->whereIn('slug', ['pic', 'admin_event', 'system_admin', 'developer'])->pluck('id');

        foreach ($roles as $roleId) {
            DB::table('permission_role')->insertOrIgnore([
                'permission_id' => $permissionId,
                'role_id' => $roleId,
            ]);
        }

        $fjpViewId = DB::table('permissions')->where('slug', 'fjp.view')->value('id');
        $adminEventRoleId = DB::table('roles')->where('slug', 'admin_event')->value('id');

        if ($fjpViewId !== null && $adminEventRoleId !== null) {
            DB::table('permission_role')->insertOrIgnore([
                'permission_id' => $fjpViewId,
                'role_id' => $adminEventRoleId,
            ]);
        }
    }

    public function down(): void
    {
        $permissionId = DB::table('permissions')->where('slug', 'pic_team_notes.manage')->value('id');

        if ($permissionId !== null) {
            DB::table('permission_role')->where('permission_id', $permissionId)->delete();
            DB::table('permissions')->where('id', $permissionId)->delete();
        }
    }
};
