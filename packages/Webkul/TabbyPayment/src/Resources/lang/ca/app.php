<?php

return [
    'configuration' => [
        'index' => [
            'sales' => [
                'payment-methods' => [
                    'tabbypayment' => [
                        'name' => 'Passarel·la de Pagament Tabby',
                        'title' => 'Paga en 4, sense interessos, sense comissions',
                        'description' => 'Paga en 4 quotes, sense interessos, sense comissions',
                        'info' => 'El mòdul de pagament Tabby permet als clients fer compres i pagar-les a terminis.',

                        'fields' => [
                            'accepted-currencies' => 'Monedes acceptades',
                            'accepted-currencies-info' => 'Afegeix codis de moneda separats per comes, per exemple, USD, INR, ...',
                            'logo' => 'Logotip',
                            'logo-information' => 'Mida recomanada: 55 x 45 píxels.',
                            'title' => 'Títol',
                            'description' => 'Descripció',
                            'public' => 'Clau Pública',
                            'secret' => 'Clau Secreta',
                            'status' => 'Estat',
                            'live-mode' => 'Mode Real',
                            'sort-order' => 'Ordenar',
                            'info' => 'Aplicable en mode de producció',
                            'sandbox-info' => 'Aplicable en mode de proves',
                            'merchant-code' => 'Codi de Comerciant',
                            'merchant-info' => 'Codi de Comerciant',
                            'mock-mode' => 'Mode Simulat',
                            'mock-mode-info' => 'Simula Tabby localment en lloc de cridar l\'API, de manera que les pantalles de pagament, comanda, devolució i webhook es poden provar sense credencials. S\'ignora mentre el Mode Real està actiu. No l\'activis mai en una botiga en producció.',
                            'mock-rejection' => 'Motiu de Rebuig Simulat',
                            'mock-rejection-info' => 'Rebuig comunicat per la crida de pagament simulada. Mantén-lo a "Cap" per obtenir un pagament aprovat.',

                            'mock-rejections' => [
                                'none' => 'Cap (aprovar el pagament)',
                                'amount-too-high' => 'Import de la comanda massa alt',
                                'amount-too-low' => 'Import de la comanda massa baix',
                                'not-available' => 'No disponible',
                            ],

                            'mock-webhook-delivery' => 'Lliurament de Webhook Simulat',
                            'mock-webhook-delivery-info' => 'Com lliura la passarel·la simulada les notificacions que enviaria Tabby. Els pagaments es cobren mitjançant el gestor de notificacions, així que desactivar-ho deixa el retorn del navegador com a únic camí. Els lliuraments van als webhooks registrats a Tabby -> Webhooks; registra\'n un primer o no es notificarà res.',

                            'mock-webhook-deliveries' => [
                                'inline' => 'En el mateix procés (funciona a tot arreu)',
                                'http' => 'Per HTTP (cal un servidor que respongui peticions concurrents)',
                                'off' => 'No lliurar',
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ],

    'shop' => [
        'error' => 'Alguna cosa ha anat malament!',
        'cancel' => 'Has cancel·lat el pagament. Torna-ho a provar o tria un altre mètode de pagament',
        'failure' => 'Ho sentim, Tabby no pot aprovar aquesta compra; utilitza un altre mètode de pagament per a la teva comanda',
        'not-available' => 'Ho sentim, Tabby no pot aprovar aquesta compra; utilitza un altre mètode de pagament per a la teva comanda',
        'order-amount-too-high' => 'Pagament amb Tabby no disponible per un import massa alt',
        'order-amount-low' => 'Pagament amb Tabby no disponible per un import massa baix.',
        'not-enough-limit' => 'Límit insuficient',
        'currency-not-supported' => 'No es pot pagar amb Tabby en aquesta moneda. Canvia a :currencies o tria un altre mètode de pagament.',

        'mock' => [
            'title' => 'Pagament Tabby (Simulat)',
            'heading' => 'Pagament Tabby simulat',
            'notice' => 'El Mode Simulat està actiu, així que aquesta pàgina substitueix la pàgina de pagament allotjada de Tabby. No s\'envia res a Tabby i no es mou cap diner. Desactiva el Mode Simulat abans de passar a producció.',
            'payment-id' => 'ID del Pagament',
            'reference' => 'Referència de la Comanda',
            'status' => 'Estat del Pagament',
            'amount' => 'Import a Pagar',
            'choose' => 'Tria l\'escenari que vols provar',
            'no-webhook' => 'No hi ha cap webhook registrat, així que la passarel·la simulada no té res a notificar, exactament com no en tindria Tabby. Els pagaments es cobren mitjançant el gestor de notificacions, així que registra\'n un a Tabby -> Webhooks al panell d\'administració abans de provar el camí dels diners.',
            'settled' => 'El que ha registrat la passarel·la simulada',
            'captured' => 'Cobraments',
            'refunded' => 'Devolucions',
            'deliver' => 'Lliurar ara la notificació d\'autorització',
            'deliver-info' => 'Envia l\'autorització que hauria enviat Tabby, com si hagués arribat tard. Utilitza-ho després de l\'escenari "la notificació no arriba mai" per comprovar que un lliurament tardà no cobra ni factura una segona vegada.',
            'delivered' => 'La notificació d\'autorització s\'ha lliurat. Revisa el registre i la comanda per veure què n\'ha fet la botiga.',
            'tab-closed-done' => 'El comprador no ha tornat mai. Tabby ha notificat la botiga; comprova si existeix una comanda per a aquest pagament.',
            'unknown-payment' => 'No s\'ha trobat cap pagament Tabby simulat per a aquesta petició. Pot ser que es creés abans de buidar la memòria cau: torna a començar el pagament.',

            'scenarios' => [
                'approve' => 'Aprovar el pagament',
                'approve-info' => 'El recorregut habitual: Tabby notifica la botiga i després retorna el comprador per l\'URL d\'èxit. Aquest és l\'ordre que té més sovint una compra real.',
                'approve-tab-closed' => 'Aprovar i després tancar la pestanya',
                'approve-tab-closed-info' => 'Tabby notifica la botiga però el comprador no torna mai. Tabby documenta això com un cas de prova obligatori: el pagament es cobra igualment, així que comprova si la botiga acaba amb una comanda per a ell.',
                'approve-no-webhook' => 'Aprovar, la notificació no arriba mai',
                'approve-no-webhook-info' => 'El comprador torna per l\'URL d\'èxit però no es notifica res, que és l\'aspecte que té un lliurament endarrerit o perdut. El retorn del navegador ha de completar la compra pel seu compte.',
                'approve-duplicate-webhook' => 'Aprovar, la notificació es lliura dues vegades',
                'approve-duplicate-webhook-info' => 'Tabby adverteix que el mateix esdeveniment es pot lliurar dues vegades. El segon lliurament no ha de cobrar, facturar ni carregar res una segona vegada.',
                'reject' => 'Rebutjar el pagament',
                'reject-info' => 'Deixa el pagament com a REJECTED i retorna per l\'URL d\'error, igual que si Tabby refusés la compra al pas de l\'OTP.',
                'cancel' => 'Cancel·lar el pagament',
                'cancel-info' => 'Deixa el pagament com a EXPIRED i retorna per l\'URL de cancel·lació, igual que un comprador que abandona Tabby amb el botó enrere.',
                'unauthorized-return' => 'Tornar a la pàgina d\'èxit sense autoritzar',
                'unauthorized-return-info' => 'Cas límit: retorna per l\'URL d\'èxit mentre el pagament encara és REJECTED, de manera que el gestor d\'èxit es pot provar contra un retorn no pagat.',
            ],
        ],
    ],

    'sales' => [
        'refunds' => [
            'create' => [
                'sendbox-error' => 'La petició a l\'API ha fallat',
            ],
        ],

    ],

    'admin' => [
        'webhook' => [
            'title' => 'Webhook de Tabby',
            'generate' => 'Generar Webhook',
            'generate-msg' => 'Webhook generat correctament',
            'generate-error' => 'El registre del webhook ha fallat. Comprova les claus de Tabby i que l\'URL de notificació sigui accessible per HTTPS.',
            'datagrid' => [
                'id' => 'ID del Webhook',
                'url' => 'URL del Webhook',
                'code' => 'Codi',
                'env-status' => 'Tipus de Webhook',
                'test' => 'Prova',
                'production' => 'Producció',
                'created-at' => 'Creat el',
            ],
        ],
    ],
];
