<?php

namespace Tests\Feature;

use App\Models\DocumentSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentSubmissionIdentityTest extends TestCase
{
    use RefreshDatabase;

    private function makeSubmission(User $user, array $values, array $raw = [], string $formType = 'mdb_garantia'): DocumentSubmission
    {
        return DocumentSubmission::create([
            'user_id' => $user->id,
            'form_type' => $formType,
            'producer_name' => $values['nomeProdutor'] ?? 'JOÃO SILVA',
            'raw_data' => $raw ?: $values,
            'values' => $values,
            'status' => 'ready',
        ]);
    }

    public function test_identity_normalizes_case_and_spaces(): void
    {
        $this->assertSame(
            DocumentSubmission::identityFor('mdb_garantia', 'JOÃO SILVA', 'FAZENDA BOA'),
            DocumentSubmission::identityFor('mdb_garantia', '  joão   silva ', ' fazenda  boa ')
        );
    }

    public function test_identity_differs_by_form_type(): void
    {
        $this->assertNotSame(
            DocumentSubmission::identityFor('mdb_garantia', 'JOÃO SILVA', 'FAZENDA BOA'),
            DocumentSubmission::identityFor('conformidade', 'JOÃO SILVA', 'FAZENDA BOA')
        );
    }

    public function test_identity_uses_values_with_raw_fallback(): void
    {
        $user = User::factory()->create();

        $fromValues = $this->makeSubmission($user, [
            'nomeProdutor' => 'JOÃO SILVA',
            'nomeTerra' => 'FAZENDA BOA',
        ]);
        $fromRaw = $this->makeSubmission($user, [
            'nomeProdutor' => 'JOÃO SILVA',
        ], [
            'nomeProdutor' => 'JOÃO SILVA',
            'nomeTerra' => 'FAZENDA BOA',
        ]);

        $this->assertSame($fromValues->identity(), $fromRaw->identity());
    }

    public function test_dedupe_keeps_latest_and_removes_older(): void
    {
        $user = User::factory()->create();
        $base = ['nomeProdutor' => 'JOÃO SILVA', 'nomeTerra' => 'FAZENDA BOA'];

        $first = $this->makeSubmission($user, $base);
        $second = $this->makeSubmission($user, $base);
        $third = $this->makeSubmission($user, $base);
        $otherFarm = $this->makeSubmission($user, [
            'nomeProdutor' => 'JOÃO SILVA',
            'nomeTerra' => 'FAZENDA OUTRA',
        ]);

        $removed = DocumentSubmission::dedupeForUser($user->id);

        $this->assertSame(2, $removed);
        $this->assertSame(2, DocumentSubmission::count());
        $this->assertNotNull(DocumentSubmission::find($third->id));
        $this->assertNotNull(DocumentSubmission::find($otherFarm->id));
        $this->assertNull(DocumentSubmission::find($first->id));
        $this->assertNull(DocumentSubmission::find($second->id));
    }
}
