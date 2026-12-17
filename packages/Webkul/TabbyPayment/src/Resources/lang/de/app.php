<?php

return [
    'configuration' => [
        'index' => [
            'sales' => [
                'payment-methods' => [
                    'tabbypayment' => [
                        'name' => 'Tabby Zahlungsgateway',
                        'title' => 'In 4 Raten zahlen, keine Zinsen, keine Gebühren',
                        'description' => 'In 4 Raten zahlen, keine Zinsen, keine Gebühren',
                        'info' => 'Das Tabby-Zahlungsmodul ermöglicht es Kunden, Einkäufe zu tätigen und diese in Raten zu bezahlen.',

                        'fields' => [
                            'accepted-currencies' => 'Akzeptierte Währungen',
                            'accepted-currencies-info' => 'Fügen Sie Währungscodes durch Kommas getrennt hinzu, z.B. USD, INR, ...',
                            'logo' => 'Logo',
                            'logo-information' => 'Empfohlene Größe: 55 x 45 Pixel.',
                            'title' => 'Titel',
                            'description' => 'Beschreibung',
                            'public' => 'Öffentlicher Schlüssel',
                            'secret' => 'Geheimer Schlüssel',
                            'status' => 'Status',
                            'live-mode' => 'Live-Modus',
                            'sort-order' => 'Sortierung',
                            'info' => 'Anwendbar im Produktionsmodus',
                            'sandbox-info' => 'Anwendbar im Sandbox-Modus',
                            'merchant-code' => 'Händlercode',
                            'merchant-info' => 'Händlercode',
                            'mock-mode' => 'Simulationsmodus',
                            'mock-mode-info' => 'Simuliert Tabby lokal, anstatt die API aufzurufen, sodass Kasse, Bestellung, Rückerstattung und Webhook-Ansichten ohne Zugangsdaten getestet werden können. Wird ignoriert, solange der Live-Modus aktiv ist. Aktivieren Sie ihn niemals in einem Live-Shop.',
                            'mock-rejection' => 'Simulierter Ablehnungsgrund',
                            'mock-rejection-info' => 'Ablehnung, die vom simulierten Kassenaufruf gemeldet wird. Belassen Sie die Einstellung auf „Keiner“, damit die Zahlung genehmigt wird.',

                            'mock-rejections' => [
                                'none' => 'Keiner (Zahlung genehmigen)',
                                'amount-too-high' => 'Bestellbetrag zu hoch',
                                'amount-too-low' => 'Bestellbetrag zu niedrig',
                                'not-available' => 'Nicht verfügbar',
                            ],

                            'mock-webhook-delivery' => 'Simulierte Webhook-Zustellung',
                            'mock-webhook-delivery-info' => 'Wie das simulierte Gateway die Benachrichtigungen zustellt, die Tabby senden würde. Zahlungen werden vom Benachrichtigungs-Handler eingezogen; wird dies deaktiviert, bleibt nur die Rückkehr im Browser als Weg übrig. Zustellungen gehen an die unter Tabby -> Webhooks registrierten Webhooks; registrieren Sie zuerst einen, sonst wird nichts benachrichtigt.',

                            'mock-webhook-deliveries' => [
                                'inline' => 'Im Prozess (funktioniert überall)',
                                'http' => 'Über HTTP (benötigt einen Server, der gleichzeitige Anfragen beantwortet)',
                                'off' => 'Nicht zustellen',
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ],

    'shop' => [
        'error' => 'Etwas ist schiefgelaufen!',
        'cancel' => 'Sie haben die Zahlung abgebrochen. Bitte versuchen Sie es erneut oder wählen Sie eine andere Zahlungsart',
        'failure' => 'Leider kann Tabby diesen Kauf nicht genehmigen. Bitte verwenden Sie eine andere Zahlungsart für Ihre Bestellung',
        'not-available' => 'Leider kann Tabby diesen Kauf nicht genehmigen. Bitte verwenden Sie eine andere Zahlungsart für Ihre Bestellung',
        'order-amount-too-high' => 'Tabby-Zahlung aufgrund des hohen Betrags nicht verfügbar',
        'order-amount-low' => 'Tabby-Zahlung aufgrund des niedrigen Betrags nicht verfügbar.',
        'not-enough-limit' => 'Nicht genügend Limit',
        'currency-not-supported' => 'Mit Tabby kann in dieser Währung nicht bezahlt werden. Wechseln Sie zu :currencies oder wählen Sie eine andere Zahlungsart.',

        'mock' => [
            'title' => 'Tabby-Kasse (simuliert)',
            'heading' => 'Simulierte Tabby-Kasse',
            'notice' => 'Der Simulationsmodus ist aktiv, daher ersetzt diese Seite die von Tabby gehostete Kasse. Es wird nichts an Tabby gesendet und kein Geld bewegt. Schalten Sie den Simulationsmodus aus, bevor Sie live gehen.',
            'payment-id' => 'Zahlungs-ID',
            'reference' => 'Bestellreferenz',
            'status' => 'Zahlungsstatus',
            'amount' => 'Zu zahlender Betrag',
            'choose' => 'Wählen Sie das Szenario, das Sie testen möchten',
            'no-webhook' => 'Es ist kein Webhook registriert, daher hat das simulierte Gateway nichts zu benachrichtigen — genauso wenig wie Tabby. Zahlungen werden vom Benachrichtigungs-Handler eingezogen; registrieren Sie daher zuerst einen Webhook unter Tabby -> Webhooks im Admin-Bereich, bevor Sie den Zahlungsweg testen.',
            'settled' => 'Was das simulierte Gateway erfasst hat',
            'captured' => 'Einzüge',
            'refunded' => 'Rückerstattungen',
            'deliver' => 'Autorisierungsbenachrichtigung jetzt zustellen',
            'deliver-info' => 'Sendet die Autorisierung, die Tabby gesendet hätte, so als wäre sie verspätet eingetroffen. Verwenden Sie dies nach dem Szenario „Benachrichtigung trifft nie ein“, um zu prüfen, dass eine verspätete Zustellung nicht ein zweites Mal einzieht oder in Rechnung stellt.',
            'delivered' => 'Die Autorisierungsbenachrichtigung wurde zugestellt. Prüfen Sie das Protokoll und die Bestellung, um zu sehen, was der Shop damit gemacht hat.',
            'tab-closed-done' => 'Der Käufer ist nie zurückgekehrt. Tabby hat den Shop benachrichtigt — prüfen Sie, ob für diese Zahlung eine Bestellung existiert.',
            'unknown-payment' => 'Für diese Anfrage wurde keine simulierte Tabby-Zahlung gefunden. Sie wurde möglicherweise vor dem Leeren des Caches erstellt — starten Sie den Kassenvorgang erneut.',

            'scenarios' => [
                'approve' => 'Zahlung genehmigen',
                'approve-info' => 'Der übliche Ablauf: Tabby benachrichtigt den Shop und leitet den Käufer anschließend über die Erfolgs-URL zurück. So läuft ein echter Kauf am häufigsten ab.',
                'approve-tab-closed' => 'Genehmigen, dann Tab schließen',
                'approve-tab-closed-info' => 'Tabby benachrichtigt den Shop, aber der Käufer kehrt nie zurück. Tabby führt dies als erforderlichen Testfall auf — die Zahlung wird trotzdem eingezogen, prüfen Sie also, ob der Shop am Ende eine Bestellung dafür hat.',
                'approve-no-webhook' => 'Genehmigen, Benachrichtigung trifft nie ein',
                'approve-no-webhook-info' => 'Der Käufer kehrt über die Erfolgs-URL zurück, aber es wird nichts benachrichtigt — so sieht eine verzögerte oder verlorene Zustellung aus. Die Rückkehr im Browser muss den Kauf allein abschließen.',
                'approve-duplicate-webhook' => 'Genehmigen, Benachrichtigung zweimal zugestellt',
                'approve-duplicate-webhook-info' => 'Tabby weist darauf hin, dass dasselbe Ereignis zweimal zugestellt werden kann. Die zweite Zustellung darf nichts ein zweites Mal einziehen, in Rechnung stellen oder belasten.',
                'reject' => 'Zahlung ablehnen',
                'reject-info' => 'Belässt die Zahlung auf REJECTED und kehrt über die Fehler-URL zurück – so, als würde Tabby den Kauf im OTP-Schritt ablehnen.',
                'cancel' => 'Zahlung abbrechen',
                'cancel-info' => 'Belässt die Zahlung auf EXPIRED und kehrt über die Abbruch-URL zurück – so, als würde ein Käufer Tabby über die Zurück-Schaltfläche verlassen.',
                'unauthorized-return' => 'Ohne Autorisierung zur Erfolgsseite zurückkehren',
                'unauthorized-return-info' => 'Grenzfall: Rückkehr über die Erfolgs-URL, während die Zahlung noch auf REJECTED steht, sodass der Erfolgs-Handler gegen eine unbezahlte Rückkehr geprüft werden kann.',
            ],
        ],
    ],

    'sales' => [
        'refunds' => [
            'create' => [
                'sendbox-error' => 'API-Anfrage fehlgeschlagen',
            ],
        ],

    ],

    'admin' => [
        'webhook' => [
            'title' => 'Tabby-Webhook',
            'generate' => 'Webhook erstellen',
            'generate-msg' => 'Webhook erfolgreich erstellt',
            'generate-error' => 'Webhook-Registrierung fehlgeschlagen. Prüfen Sie die Tabby-Schlüssel und ob die Benachrichtigungs-URL über HTTPS erreichbar ist.',
            'datagrid' => [
                'id' => 'Webhook-ID',
                'url' => 'Webhook-URL',
                'code' => 'Code',
                'env-status' => 'Webhook-Typ',
                'test' => 'Test',
                'production' => 'Produktion',
                'created-at' => 'Erstellt am',
            ],
        ],
    ],
];
