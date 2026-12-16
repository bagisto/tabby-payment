<?php

return [
    'configuration' => [
        'index' => [
            'sales' => [
                'payment-methods' => [
                    'tabbypayment' => [
                        'name' => 'Gateway de Pagamento Tabby',
                        'title' => 'Pague em 4 vezes, sem juros, sem taxas',
                        'description' => 'Pague em 4 parcelas, sem juros, sem taxas',
                        'info' => 'O módulo de pagamento Tabby permite que os clientes façam compras e paguem em parcelas.',

                        'fields' => [
                            'accepted-currencies' => 'Moedas Aceitas',
                            'accepted-currencies-info' => 'Adicione os códigos de moeda separados por vírgula, por exemplo, USD, INR, ...',
                            'logo' => 'Logotipo',
                            'logo-information' => 'Tamanho recomendado: 55 x 45 pixels.',
                            'title' => 'Título',
                            'description' => 'Descrição',
                            'public' => 'Chave Pública',
                            'secret' => 'Chave Secreta',
                            'status' => 'Status',
                            'live-mode' => 'Modo ao Vivo',
                            'sort-order' => 'Ordenação',
                            'info' => 'Aplicável em modo de produção',
                            'sandbox-info' => 'Aplicável em modo de sandbox',
                            'merchant-code' => 'Código do Comerciante',
                            'merchant-info' => 'Código do Comerciante',
                            'mock-mode' => 'Modo Simulado',
                            'mock-mode-info' => 'Simula o Tabby localmente em vez de chamar a API, para que as telas de checkout, pedido, reembolso e webhook possam ser testadas sem credenciais. É ignorado enquanto o Modo ao Vivo estiver ativo. Nunca ative isso em uma loja em produção.',
                            'mock-rejection' => 'Motivo de recusa simulado',
                            'mock-rejection-info' => 'Recusa informada pela chamada de checkout simulada. Mantenha em «Nenhum» para que o pagamento seja aprovado.',

                            'mock-rejections' => [
                                'none' => 'Nenhum (aprovar o pagamento)',
                                'amount-too-high' => 'Valor do pedido muito alto',
                                'amount-too-low' => 'Valor do pedido muito baixo',
                                'not-available' => 'Não disponível',
                            ],

                            'mock-webhook-delivery' => 'Entrega de webhook simulada',
                            'mock-webhook-delivery-info' => 'Como o gateway simulado entrega as notificações que o Tabby enviaria. Os pagamentos são capturados pelo manipulador de notificações, então desativar isso deixa o retorno do navegador como único caminho. As entregas vão para os webhooks registrados em Tabby -> Webhooks; registre um primeiro, caso contrário nada será notificado.',

                            'mock-webhook-deliveries' => [
                                'inline' => 'No processo (funciona em qualquer ambiente)',
                                'http' => 'Por HTTP (requer um servidor que responda a requisições simultâneas)',
                                'off' => 'Não entregar',
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ],

    'shop' => [
        'error' => 'Algo deu errado!',
        'cancel' => 'Você cancelou o pagamento. Tente novamente ou escolha outra forma de pagamento',
        'failure' => 'Desculpe, o Tabby não pode aprovar esta compra; utilize outra forma de pagamento para o seu pedido',
        'not-available' => 'Desculpe, o Tabby não pode aprovar esta compra; utilize outra forma de pagamento para o seu pedido',
        'order-amount-too-high' => 'Pagamento com Tabby indisponível devido ao valor alto',
        'order-amount-low' => 'Pagamento com Tabby indisponível devido ao valor baixo.',
        'not-enough-limit' => 'Limite insuficiente',
        'currency-not-supported' => 'Não é possível pagar com o Tabby nesta moeda. Mude para :currencies ou escolha outra forma de pagamento.',

        'mock' => [
            'title' => 'Checkout Tabby (simulado)',
            'heading' => 'Checkout Tabby simulado',
            'notice' => 'O Modo Simulado está ativo, portanto esta página substitui o checkout hospedado do Tabby. Nada é enviado ao Tabby e nenhum dinheiro é movimentado. Desative o Modo Simulado antes de entrar em produção.',
            'payment-id' => 'ID do pagamento',
            'reference' => 'Referência do pedido',
            'status' => 'Status do pagamento',
            'amount' => 'Valor a pagar',
            'choose' => 'Escolha o cenário que deseja testar',
            'no-webhook' => 'Nenhum webhook está registrado, então o gateway simulado não tem o que notificar — exatamente como o Tabby também não teria. Os pagamentos são capturados pelo manipulador de notificações, então registre um em Tabby -> Webhooks no painel administrativo antes de testar o fluxo do dinheiro.',
            'settled' => 'O que o gateway simulado registrou',
            'captured' => 'Capturas',
            'refunded' => 'Reembolsos',
            'deliver' => 'Entregar a notificação de autorização agora',
            'deliver-info' => 'Envia a autorização que o Tabby teria enviado, como se tivesse chegado com atraso. Use após o cenário «a notificação nunca chega» para verificar se uma entrega tardia não captura nem fatura uma segunda vez.',
            'delivered' => 'A notificação de autorização foi entregue. Verifique o log e o pedido para ver o que a loja fez com ela.',
            'tab-closed-done' => 'O comprador nunca voltou. O Tabby notificou a loja — verifique se existe um pedido para este pagamento.',
            'unknown-payment' => 'Nenhum pagamento Tabby simulado foi encontrado para esta requisição. Ele pode ter sido criado antes da limpeza do cache — inicie o checkout novamente.',

            'scenarios' => [
                'approve' => 'Aprovar o pagamento',
                'approve-info' => 'O percurso habitual: o Tabby notifica a loja e depois devolve o comprador pela URL de sucesso. Essa é a ordem mais comum em uma compra real.',
                'approve-tab-closed' => 'Aprovar e fechar a aba',
                'approve-tab-closed-info' => 'O Tabby notifica a loja, mas o comprador nunca volta. O Tabby documenta isso como um caso de teste obrigatório — o pagamento é capturado mesmo assim, então verifique se a loja acaba com um pedido para ele.',
                'approve-no-webhook' => 'Aprovar, a notificação nunca chega',
                'approve-no-webhook-info' => 'O comprador volta pela URL de sucesso, mas nada é notificado, que é a aparência de uma entrega atrasada ou perdida. O retorno do navegador precisa concluir a compra sozinho.',
                'approve-duplicate-webhook' => 'Aprovar, a notificação é entregue duas vezes',
                'approve-duplicate-webhook-info' => 'O Tabby alerta que o mesmo evento pode ser entregue duas vezes. A segunda entrega não deve capturar, faturar nem cobrar nada uma segunda vez.',
                'reject' => 'Recusar o pagamento',
                'reject-info' => 'Deixa o pagamento em REJECTED e retorna pela URL de falha, o mesmo que o Tabby recusar a compra na etapa do código OTP.',
                'cancel' => 'Cancelar o pagamento',
                'cancel-info' => 'Deixa o pagamento em EXPIRED e retorna pela URL de cancelamento, o mesmo que um comprador abandonar o Tabby com o botão voltar.',
                'unauthorized-return' => 'Voltar para a página de sucesso sem autorizar',
                'unauthorized-return-info' => 'Caso limite: retorna pela URL de sucesso enquanto o pagamento ainda está em REJECTED, para que o manipulador de sucesso possa ser testado com um retorno não pago.',
            ],
        ],
    ],

    'sales' => [
        'refunds' => [
            'create' => [
                'sendbox-error' => 'Falha na solicitação da API',
            ],
        ],

    ],

    'admin' => [
        'webhook' => [
            'title' => 'Webhook do Tabby',
            'generate' => 'Gerar webhook',
            'generate-msg' => 'Webhook gerado com sucesso',
            'generate-error' => 'Falha ao registrar o webhook. Verifique as chaves do Tabby e se a URL de notificação está acessível via HTTPS.',
            'datagrid' => [
                'id' => 'ID do webhook',
                'url' => 'URL do webhook',
                'code' => 'Código',
                'env-status' => 'Tipo de webhook',
                'test' => 'Teste',
                'production' => 'Produção',
                'created-at' => 'Criado em',
            ],
        ],
    ],
];
