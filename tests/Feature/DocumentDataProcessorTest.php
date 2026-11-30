<?php

namespace Tests\Feature;

use App\Services\DocumentDataProcessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DocumentDataProcessorTest extends TestCase
{
    use RefreshDatabase;

    private function garantiaInput(): array
    {
        return [
            'nomeProdutor' => 'joão silva',
            'cpf' => '123.456.789-00',
            'sif' => '5616',
            'nomeTerra' => 'fazenda boa vista',
            'municipio' => 'belém',
            'estado' => 'pará',
            'totalAbater' => null,
            'dataAbate' => '2026-11-27',
            'dataEmbarque' => '2026-11-28',
            'numeroGTAs' => '123456-N,45658-N',
            'dataAssinatura' => '2026-11-27',
            'modelo' => 'limpo',
        ];
    }

    public function test_parity_with_legacy_controller_values(): void
    {
        $values = app(DocumentDataProcessor::class)
            ->transform('mdb_garantia', $this->garantiaInput())['values'];

        $this->assertSame('JOÃO SILVA', $values['nomeProdutor']);
        $this->assertSame('123.456.789-00', $values['cpf']);
        $this->assertSame('12345678900', $values['cpfAss']);
        $this->assertSame('27/11/2026', $values['diaAbate']);
        $this->assertSame('28/11/2026', $values['D_Embarque']);
        $this->assertSame('123456-N, 45658-N', $values['numeroGTAs']);
        $this->assertSame('_______', $values['totalAbater']);
        $this->assertSame('2026.11.27', $values['dateAss']);
        $this->assertMatchesRegularExpression('/^\d{2}:\d{2}:\d{2}$/', $values['horaMs']);
    }

    public function test_emits_both_tag_conventions(): void
    {
        $values = app(DocumentDataProcessor::class)
            ->transform('mdb_garantia', $this->garantiaInput())['values'];

        $this->assertSame('12345678900', $values['cpfLimpo']);
        $this->assertSame($values['diaAbate'], $values['dataAbate']);
        $this->assertSame($values['D_Embarque'], $values['dataEmbarque']);
        $this->assertSame($values['horaMs'], $values['hora']);
    }

    public function test_raw_data_preserves_original_input(): void
    {
        $input = $this->garantiaInput();
        $result = app(DocumentDataProcessor::class)->transform('mdb_garantia', $input);

        $this->assertSame($input, $result['raw']);
    }

    public function test_empty_dates_use_legacy_placeholders(): void
    {
        $input = $this->garantiaInput();
        $input['dataAbate'] = null;
        $input['dataEmbarque'] = null;

        $values = app(DocumentDataProcessor::class)
            ->transform('mdb_garantia', $input)['values'];

        $this->assertSame('_____/____/______', $values['diaAbate']);
        $this->assertSame('_____/_____/______', $values['D_Embarque']);
    }

    public function test_conformidade_uses_portuguese_month(): void
    {
        $values = app(DocumentDataProcessor::class)->transform('conformidade', [
            'gta' => '123-N',
            'nomeProdutor' => 'joão silva',
            'nomeFazenda' => 'fazenda boa vista',
            'municipio' => 'belém',
            'dataAtual' => '2026-11-27',
        ])['values'];

        $this->assertSame('123-N', $values['gta']);
        $this->assertSame('JOÃO SILVA', $values['nomeProdutor']);
        $this->assertSame('27 de novembro de 2026', $values['dataAtual']);
    }

    public function test_validate_rejects_missing_required_field(): void
    {
        $request = request();
        $request->replace(['cpf' => '123']);

        $this->expectException(ValidationException::class);

        app(DocumentDataProcessor::class)->validate($request, 'mdb_garantia');
    }
}
