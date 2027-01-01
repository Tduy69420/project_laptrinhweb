<?php

namespace Modules\Documents\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Documents\Models\DocumentAcl;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class DocumentsPermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Quyền truy cập module Documents của ERP.
        $names = ['access Documents'];

        // Danh sách quyền nghiệp vụ Documents.
        foreach (DocumentAcl::ACTIONS as $action) {
            $names[] = 'documents.' . $action;
        }

        // Tạo quyền nếu chưa tồn tại.
        foreach ($names as $name) {
            Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }

        // Xóa cache phân quyền sau khi cập nhật.
        app(PermissionRegistrar::class)
            ->forgetCachedPermissions();
    }
}