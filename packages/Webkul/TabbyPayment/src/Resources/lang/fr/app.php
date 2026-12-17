<?php

return [
    'configuration' => [
        'index' => [
            'sales' => [
                'payment-methods' => [
                    'tabbypayment' => [
                        'name' => 'Passerelle de paiement Tabby',
                        'title' => 'Payez en 4 fois, sans intérêts, sans frais',
                        'description' => 'Payez en 4 fois, sans intérêts, sans frais',
                        'info' => 'Le module de paiement Tabby permet aux clients d\'effectuer des achats et de les régler en plusieurs fois.',

                        'fields' => [
                            'accepted-currencies' => 'Devises acceptées',
                            'accepted-currencies-info' => 'Ajoutez les codes de devise séparés par des virgules, par exemple USD, INR, ...',
                            'logo' => 'Logo',
                            'logo-information' => 'Taille recommandée : 55 x 45 pixels.',
                            'title' => 'Titre',
                            'description' => 'Description',
                            'public' => 'Clé publique',
                            'secret' => 'Clé secrète',
                            'status' => 'Statut',
                            'live-mode' => 'Mode en direct',
                            'sort-order' => 'Tri',
                            'info' => 'Applicable en mode production',
                            'sandbox-info' => 'Applicable en mode bac à sable',
                            'merchant-code' => 'Code marchand',
                            'merchant-info' => 'Code marchand',
                            'mock-mode' => 'Mode simulation',
                            'mock-mode-info' => 'Simule Tabby en local au lieu d\'appeler l\'API, afin de tester les écrans de paiement, de commande, de remboursement et de webhook sans identifiants. Ignoré lorsque le mode en direct est activé. Ne l\'activez jamais sur une boutique en production.',
                            'mock-rejection' => 'Motif de refus simulé',
                            'mock-rejection-info' => 'Refus renvoyé par l\'appel de paiement simulé. Laissez « Aucun » pour que le paiement soit approuvé.',

                            'mock-rejections' => [
                                'none' => 'Aucun (approuver le paiement)',
                                'amount-too-high' => 'Montant de la commande trop élevé',
                                'amount-too-low' => 'Montant de la commande trop faible',
                                'not-available' => 'Non disponible',
                            ],

                            'mock-webhook-delivery' => 'Livraison de webhook simulée',
                            'mock-webhook-delivery-info' => 'Manière dont la passerelle simulée délivre les notifications que Tabby enverrait. Les paiements sont capturés par le gestionnaire de notifications : désactiver cette option ne laisse que le retour navigateur comme seul chemin. Les livraisons sont envoyées aux webhooks enregistrés sous Tabby -> Webhooks ; enregistrez-en un d\'abord, sinon rien n\'est notifié.',

                            'mock-webhook-deliveries' => [
                                'inline' => 'Dans le processus (fonctionne partout)',
                                'http' => 'Via HTTP (nécessite un serveur répondant aux requêtes simultanées)',
                                'off' => 'Ne pas livrer',
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ],

    'shop' => [
        'error' => 'Quelque chose s\'est mal passé !',
        'cancel' => 'Vous avez interrompu le paiement. Veuillez réessayer ou choisir un autre moyen de paiement',
        'failure' => 'Désolé, Tabby ne peut pas approuver cet achat, veuillez utiliser un autre moyen de paiement pour votre commande',
        'not-available' => 'Désolé, Tabby ne peut pas approuver cet achat, veuillez utiliser un autre moyen de paiement pour votre commande',
        'order-amount-too-high' => 'Paiement Tabby indisponible en raison du montant trop élevé',
        'order-amount-low' => 'Paiement Tabby indisponible en raison du montant trop faible.',
        'not-enough-limit' => 'Limite insuffisante',
        'currency-not-supported' => 'Tabby ne peut pas être utilisé dans cette devise. Passez à :currencies ou choisissez un autre moyen de paiement.',

        'mock' => [
            'title' => 'Paiement Tabby (simulé)',
            'heading' => 'Paiement Tabby simulé',
            'notice' => 'Le mode simulation est activé : cette page remplace la page de paiement hébergée par Tabby. Rien n\'est envoyé à Tabby et aucun argent ne circule. Désactivez le mode simulation avant la mise en production.',
            'payment-id' => 'Identifiant de paiement',
            'reference' => 'Référence de commande',
            'status' => 'Statut du paiement',
            'amount' => 'Montant à payer',
            'choose' => 'Choisissez le scénario que vous souhaitez tester',
            'no-webhook' => 'Aucun webhook n\'est enregistré : la passerelle simulée n\'a donc rien à notifier, exactement comme Tabby n\'aurait rien. Les paiements sont capturés par le gestionnaire de notifications ; enregistrez-en un sous Tabby -> Webhooks dans l\'administration avant de tester le parcours de paiement.',
            'settled' => 'Ce que la passerelle simulée a enregistré',
            'captured' => 'Captures',
            'refunded' => 'Remboursements',
            'deliver' => 'Livrer maintenant la notification d\'autorisation',
            'deliver-info' => 'Envoie l\'autorisation que Tabby aurait envoyée, comme si elle arrivait en retard. Utilisez-la après le scénario « la notification n\'arrive jamais » pour vérifier qu\'une livraison tardive ne capture ni ne facture une seconde fois.',
            'delivered' => 'La notification d\'autorisation a été livrée. Consultez le journal et la commande pour voir ce que la boutique en a fait.',
            'tab-closed-done' => 'L\'acheteur n\'est jamais revenu. Tabby a notifié la boutique — vérifiez qu\'une commande existe pour ce paiement.',
            'unknown-payment' => 'Aucun paiement Tabby simulé n\'a été trouvé pour cette requête. Il a peut-être été créé avant le vidage du cache — relancez le paiement.',

            'scenarios' => [
                'approve' => 'Approuver le paiement',
                'approve-info' => 'Le parcours habituel : Tabby notifie la boutique, puis renvoie l\'acheteur via l\'URL de succès. C\'est l\'ordre le plus fréquent lors d\'un achat réel.',
                'approve-tab-closed' => 'Approuver, puis fermer l\'onglet',
                'approve-tab-closed-info' => 'Tabby notifie la boutique mais l\'acheteur ne revient jamais. Tabby documente ce cas de test comme obligatoire — le paiement est tout de même capturé, vérifiez donc si la boutique finit par avoir une commande correspondante.',
                'approve-no-webhook' => 'Approuver, la notification n\'arrive jamais',
                'approve-no-webhook-info' => 'L\'acheteur revient via l\'URL de succès mais rien n\'est notifié, ce à quoi ressemble une livraison retardée ou perdue. Le retour navigateur doit finaliser l\'achat à lui seul.',
                'approve-duplicate-webhook' => 'Approuver, la notification est livrée deux fois',
                'approve-duplicate-webhook-info' => 'Tabby avertit qu\'un même événement peut être livré deux fois. La seconde livraison ne doit ni capturer, ni facturer, ni débiter une seconde fois.',
                'reject' => 'Refuser le paiement',
                'reject-info' => 'Laisse le paiement en REJECTED et revient via l\'URL d\'échec, comme si Tabby refusait l\'achat à l\'étape du code OTP.',
                'cancel' => 'Annuler le paiement',
                'cancel-info' => 'Laisse le paiement en EXPIRED et revient via l\'URL d\'annulation, comme un acheteur qui quitte Tabby avec le bouton retour.',
                'unauthorized-return' => 'Revenir à la page de succès sans autoriser',
                'unauthorized-return-info' => 'Cas limite : retour via l\'URL de succès alors que le paiement est encore en REJECTED, afin de tester le gestionnaire de succès face à un retour non payé.',
            ],
        ],
    ],

    'sales' => [
        'refunds' => [
            'create' => [
                'sendbox-error' => 'La requête API a échoué',
            ],
        ],

    ],

    'admin' => [
        'webhook' => [
            'title' => 'Webhook Tabby',
            'generate' => 'Générer un webhook',
            'generate-msg' => 'Webhook généré avec succès',
            'generate-error' => 'L\'enregistrement du webhook a échoué. Vérifiez les clés Tabby et que l\'URL de notification est accessible en HTTPS.',
            'datagrid' => [
                'id' => 'Identifiant du webhook',
                'url' => 'URL du webhook',
                'code' => 'Code',
                'env-status' => 'Type de webhook',
                'test' => 'Test',
                'production' => 'Production',
                'created-at' => 'Créé le',
            ],
        ],
    ],
];
