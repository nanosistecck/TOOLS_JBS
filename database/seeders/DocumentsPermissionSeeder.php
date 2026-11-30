<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class DocumentsPermissionSeeder extends Seeder
{
    public function run(): void
    {
        Permission::firstOrCreate(
            ['name' => 'documents.templates.manage'],
            ['description' => 'Gerenciar modelos de documentos Word']
        );
    }
}
