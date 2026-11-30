<?php

namespace Tests\Feature;

use App\Models\DocumentSubmission;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentPolicyTest extends TestCase
{
    use RefreshDatabase;

    private function submissionFor(User $user): DocumentSubmission
    {
        return DocumentSubmission::create([
            'user_id' => $user->id,
            'form_type' => 'mdb_garantia',
            'producer_name' => 'JOÃO SILVA',
            'producer_cpf' => '12345678900',
            'raw_data' => ['nomeProdutor' => 'João Silva'],
            'values' => ['nomeProdutor' => 'JOÃO SILVA'],
            'status' => 'ready',
        ]);
    }

    public function test_owner_can_access_own_submission(): void
    {
        $user = User::factory()->create();
        $submission = $this->submissionFor($user);

        $this->assertTrue($user->can('view', $submission));
        $this->assertTrue($user->can('download', $submission));
        $this->assertTrue($user->can('update', $submission));
    }

    public function test_other_user_cannot_access_submission(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $submission = $this->submissionFor($owner);

        $this->assertFalse($other->can('view', $submission));
        $this->assertFalse($other->can('download', $submission));
        $this->assertFalse($other->can('update', $submission));
    }

    public function test_manage_templates_requires_permission(): void
    {
        $user = User::factory()->create();
        $this->assertFalse($user->can('manageTemplates', DocumentSubmission::class));

        $permission = Permission::firstOrCreate(['name' => 'documents.templates.manage']);
        $role = \App\Models\Role::firstOrCreate(['name' => 'gestor-documentos']);
        $role->permissions()->syncWithoutDetaching([$permission->id]);
        $user->assignRole($role);

        $this->assertTrue($user->fresh()->can('manageTemplates', DocumentSubmission::class));
    }
}
