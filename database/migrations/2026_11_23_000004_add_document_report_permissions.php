<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $permissions = [
            'document_reports.view' => ['Lihat laporan dokumen', 'document_reports'],
            'document_reports.create' => ['Unggah laporan dokumen', 'document_reports'],
            'document_reports.review' => ['Periksa laporan dokumen', 'document_reports'],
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
            'team' => ['document_reports.view', 'document_reports.create'],
            'admin_event' => ['document_reports.view', 'document_reports.review'],
            'system_admin' => array_keys($permissions),
            'developer' => array_keys($permissions),
        ];

        foreach ($grants as $roleSlug => $permissionSlugs) {
            $roleId = DB::table('roles')->where('slug', $roleSlug)->value('id');
            if ($roleId === null) {
                continue;
            }

            $permissionIds = DB::table('permissions')->whereIn('slug', $permissionSlugs)->pluck('id');
            foreach ($permissionIds as $permissionId) {
                DB::table('permission_role')->insertOrIgnore([
                    'role_id' => $roleId,
                    'permission_id' => $permissionId,
                ]);
            }
        }
    }

    public function down(): void
    {
        $permissionIds = DB::table('permissions')
            ->whereIn('slug', [
                'document_reports.view',
                'document_reports.create',
                'document_reports.review',
            ])
            ->pluck('id');

        DB::table('permission_role')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
    }
};
