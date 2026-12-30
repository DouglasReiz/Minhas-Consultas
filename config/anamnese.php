<?php

/*
 * Perguntas da ficha de anamnese de Auriculoterapia.
 * Tipos: text, textarea, yesno (Sim/Não + detalhe), select, scale (0–10).
 * Para alterar a ficha basta editar este arquivo — o formulário público, a
 * validação e a tela de avaliação do terapeuta leem tudo daqui.
 */

return [
    'sections' => [
        [
            'title' => 'Queixa principal',
            'questions' => [
                ['key' => 'queixa_principal', 'label' => 'Qual é a sua principal queixa / o que o trouxe até aqui?', 'type' => 'textarea', 'required' => true],
                ['key' => 'tempo_queixa', 'label' => 'Há quanto tempo isso acontece?', 'type' => 'text', 'required' => true],
                ['key' => 'intensidade_dor', 'label' => 'Se houver dor, qual a intensidade hoje? (0 = nenhuma, 10 = máxima)', 'type' => 'scale', 'required' => false],
                ['key' => 'objetivo', 'label' => 'O que você espera alcançar com o tratamento?', 'type' => 'textarea', 'required' => false],
            ],
        ],
        [
            'title' => 'Histórico de saúde',
            'questions' => [
                ['key' => 'doencas', 'label' => 'Possui alguma doença diagnosticada?', 'type' => 'yesno', 'required' => true, 'detail' => 'Quais?'],
                ['key' => 'medicamentos', 'label' => 'Faz uso de medicamentos?', 'type' => 'yesno', 'required' => true, 'detail' => 'Quais e em que dose?'],
                ['key' => 'cirurgias', 'label' => 'Já realizou cirurgias?', 'type' => 'yesno', 'required' => true, 'detail' => 'Quais e quando?'],
                ['key' => 'orgaos_transplantados', 'label' => 'Possui orgãos transplantados?', 'type' => 'yesno', 'required' => true, 'detail' => 'Quais e quando?'],
                ['key' => 'alergias', 'label' => 'Possui alergias (medicamentos, alimentos, metais, esparadrapo/micropore)?', 'type' => 'yesno', 'required' => true, 'detail' => 'A quê?'],
                ['key' => 'gestante', 'label' => 'Está grávida ou suspeita de gravidez?', 'type' => 'select', 'required' => true, 'options' => ['Não se aplica', 'Não', 'Sim', 'Talvez']],
                ['key' => 'marcapasso', 'label' => 'Usa marcapasso ou outro dispositivo implantado?', 'type' => 'yesno', 'required' => true, 'detail' => 'Qual?'],
                ['key' => 'orelha_lesao', 'label' => 'Possui lesões, inflamação, infecção ou piercings nas orelhas?', 'type' => 'yesno', 'required' => true, 'detail' => 'Quais e quando?'],
            ],
        ],
        [
            'title' => 'Observações',
            'questions' => [
                ['key' => 'observacoes', 'label' => 'Há algo mais que você gostaria que o(a) terapeuta soubesse?', 'type' => 'textarea', 'required' => false],
                ['key' => 'disponibilidade', 'label' => 'Melhores dias e horários para atendimento', 'type' => 'textarea', 'required' => false],
            ],
        ],
    ],

    'consent_text' => 'Declaro que as informações são verdadeiras e autorizo o tratamento dos meus dados pessoais e de saúde '
        .'pelo(a) terapeuta, exclusivamente para fins de avaliação e acompanhamento do atendimento, conforme a Lei Geral de '
        .'Proteção de Dados (LGPD).',
];
