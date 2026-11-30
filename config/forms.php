<?php

/*
|--------------------------------------------------------------------------
| Definições dos formulários de documentos
|--------------------------------------------------------------------------
|
| Fonte única de verdade para validação, transformação e tags do Word.
| As views Vue atuais permanecem; este arquivo substitui os setValue()
| espalhados nos controllers.
|
*/

return [

    'mdb_garantia' => [
        'title' => 'Modelo B / Carta de Garantia',
        'page' => 'Pages/word/index',
        'storage_folder' => 'mdb_garantia',
        'variants' => [
            'limpo' => 'modelos',
            'ass_g' => 'modelos_g',
            'digital' => 'modelos_d',
        ],
        'fields' => [
            'nomeProdutor' => [
                'label' => 'Nome do produtor',
                'type' => 'text',
                'rules' => ['required', 'string'],
                'outputs' => ['nomeProdutor' => ['upper' => true]],
            ],
            'cpf' => [
                'label' => 'CPF',
                'type' => 'text',
                'rules' => ['required', 'string'],
                'outputs' => [
                    'cpf' => ['cpf_format' => true],
                    'cpfAss' => ['cpf_numbers' => true],
                    'cpfLimpo' => ['cpf_numbers' => true],
                ],
            ],
            'sif' => [
                'label' => 'SIF',
                'type' => 'text',
                'rules' => ['required', 'string'],
                'outputs' => ['sif' => []],
            ],
            'nomeTerra' => [
                'label' => 'Nome da terra',
                'type' => 'text',
                'rules' => ['required', 'string'],
                'outputs' => ['nomeTerra' => ['upper' => true]],
            ],
            'municipio' => [
                'label' => 'Município',
                'type' => 'text',
                'rules' => ['required', 'string'],
                'outputs' => ['municipio' => ['upper' => true]],
            ],
            'estado' => [
                'label' => 'Estado',
                'type' => 'text',
                'rules' => ['required', 'string'],
                'default' => 'PARÁ',
                'outputs' => ['estado' => ['upper' => true]],
            ],
            'totalAbater' => [
                'label' => 'Total para abater',
                'type' => 'number',
                'rules' => ['nullable', 'numeric'],
                'outputs' => ['totalAbater' => ['default' => '_______']],
            ],
            'dataAbate' => [
                'label' => 'Data do abate',
                'type' => 'date',
                'rules' => ['nullable', 'date'],
                'outputs' => [
                    'diaAbate' => ['date' => 'd/m/Y', 'empty' => '_____/____/______'],
                    'dataAbate' => ['date' => 'd/m/Y', 'empty' => '_____/____/______'],
                ],
            ],
            'dataEmbarque' => [
                'label' => 'Data do embarque',
                'type' => 'date',
                'rules' => ['nullable', 'date'],
                'outputs' => [
                    'D_Embarque' => ['date' => 'd/m/Y', 'empty' => '_____/_____/______'],
                    'dataEmbarque' => ['date' => 'd/m/Y', 'empty' => '_____/_____/______'],
                ],
            ],
            'numeroGTAs' => [
                'label' => 'Número dos GTAs',
                'type' => 'textarea',
                'rules' => ['nullable', 'string'],
                'outputs' => [
                    'numeroGTAs' => [
                        'gtas' => true,
                        'default' => '___________________________________________________________________',
                    ],
                ],
            ],
            'dataAssinatura' => [
                'label' => 'Data da assinatura',
                'type' => 'date',
                'rules' => ['required', 'date'],
                'outputs' => ['dataAssinatura' => ['date' => 'd/m/Y']],
            ],
            'frigorifico' => [
                'label' => 'Frigorífico',
                'type' => 'text',
                'rules' => ['nullable', 'string'],
                'outputs' => [],
            ],
            'modelo' => [
                'label' => 'Modelo',
                'type' => 'select',
                'rules' => ['required', 'string', 'max:60'],
                'outputs' => [],
            ],
        ],
        'computed' => [
            'dateAss' => ['from' => 'dataAssinatura', 'date' => 'Y.m.d'],
            'horaMs' => ['now_time' => true],
            'hora' => ['now_time' => true],
        ],
        'filename' => ['parts' => ['nomeProdutor']],
    ],

    'conformidade' => [
        'title' => 'Declaração de conformidade',
        'page' => 'Pages/word/conformidade',
        'storage_folder' => 'conformidade_ntbr',
        'variants' => ['padrao' => 'modelos'],
        'fields' => [
            'gta' => [
                'label' => 'GTA / Série',
                'type' => 'textarea',
                'rules' => ['required', 'string'],
                'outputs' => ['gta' => ['upper' => true]],
            ],
            'cpf' => [
                'label' => 'CPF',
                'type' => 'text',
                'rules' => ['nullable', 'string'],
                'outputs' => [],
            ],
            'nomeProdutor' => [
                'label' => 'Nome do produtor',
                'type' => 'text',
                'rules' => ['required', 'string'],
                'outputs' => ['nomeProdutor' => ['upper' => true]],
            ],
            'nomeFazenda' => [
                'label' => 'Nome da fazenda',
                'type' => 'text',
                'rules' => ['required', 'string'],
                'outputs' => ['nomeFazenda' => ['upper' => true]],
            ],
            'municipio' => [
                'label' => 'Município',
                'type' => 'text',
                'rules' => ['required', 'string'],
                'outputs' => ['municipio' => ['upper' => true]],
            ],
            'dataAtual' => [
                'label' => 'Data atual',
                'type' => 'date',
                'rules' => ['required', 'date'],
                'outputs' => [
                    'dataAtual' => [
                        'date' => 'd \\d\\e F \\d\\e Y',
                        'locale' => 'pt_BR',
                    ],
                ],
            ],
        ],
        'computed' => [],
        'filename' => ['parts' => ['nomeProdutor', 'dataAtual:Y.m.d']],
    ],

];
