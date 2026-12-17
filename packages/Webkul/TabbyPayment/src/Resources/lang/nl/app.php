<?php

return [
    'configuration' => [
        'index' => [
            'sales' => [
                'payment-methods' => [
                    'tabbypayment' => [
                        'name' => 'Tabby Betaal Gateway',
                        'title' => 'Betaal in 4 termijnen, geen rente, geen kosten',
                        'description' => 'Betaal in 4 termijnen, geen rente, geen kosten',
                        'info' => 'De Tabby-betaalmodule stelt klanten in staat aankopen te doen en deze in termijnen te betalen.',

                        'fields' => [
                            'accepted-currencies' => 'Geaccepteerde valuta\'s',
                            'accepted-currencies-info' => 'Voeg valutacodes toe gescheiden door komma\'s bijv. USD,EUR,...',
                            'logo' => 'Logo',
                            'logo-information' => 'Aanbevolen formaat: 55 x 45 pixels.',
                            'title' => 'Titel',
                            'description' => 'Omschrijving',
                            'public' => 'Publieke Sleutel',
                            'secret' => 'Geheime Sleutel',
                            'status' => 'Status',
                            'live-mode' => 'Live Modus',
                            'sort-order' => 'Sorteren',
                            'info' => 'Van toepassing in productiemodus',
                            'sandbox-info' => 'Van toepassing in sandbox-modus',
                            'merchant-code' => 'Handelaarscode',
                            'merchant-info' => 'Handelaarscode',
                            'mock-mode' => 'Simulatiemodus',
                            'mock-mode-info' => 'Simuleert Tabby lokaal in plaats van de API aan te roepen, zodat de schermen voor afrekenen, bestellen, terugbetalen en webhooks zonder inloggegevens getest kunnen worden. Wordt genegeerd zolang de Live Modus aanstaat. Schakel dit nooit in op een live webshop.',
                            'mock-rejection' => 'Gesimuleerde weigeringsreden',
                            'mock-rejection-info' => 'De weigering die de gesimuleerde afrekenaanroep teruggeeft. Laat op „Geen” staan voor een goedgekeurde betaling.',

                            'mock-rejections' => [
                                'none' => 'Geen (betaling goedkeuren)',
                                'amount-too-high' => 'Bestelbedrag te hoog',
                                'amount-too-low' => 'Bestelbedrag te laag',
                                'not-available' => 'Niet beschikbaar',
                            ],

                            'mock-webhook-delivery' => 'Gesimuleerde webhookbezorging',
                            'mock-webhook-delivery-info' => 'Hoe de gesimuleerde gateway de meldingen bezorgt die Tabby zou versturen. Betalingen worden geïnd door de meldingsverwerker, dus als u dit uitschakelt blijft alleen de terugkeer via de browser over. Bezorgingen gaan naar de webhooks die zijn geregistreerd onder Tabby -> Webhooks; registreer er eerst een, anders wordt er niets gemeld.',

                            'mock-webhook-deliveries' => [
                                'inline' => 'In het proces (werkt overal)',
                                'http' => 'Via HTTP (vereist een server die gelijktijdige verzoeken beantwoordt)',
                                'off' => 'Niet bezorgen',
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ],

    'shop' => [
        'error' => 'Er is iets misgegaan!',
        'cancel' => 'U heeft de betaling afgebroken. Probeer het opnieuw of kies een andere betaalmethode',
        'failure' => 'Helaas kan Tabby deze aankoop niet goedkeuren, gebruik een andere betaalmethode voor uw bestelling',
        'not-available' => 'Helaas kan Tabby deze aankoop niet goedkeuren, gebruik een andere betaalmethode voor uw bestelling',
        'order-amount-too-high' => 'Tabby-betaling niet beschikbaar vanwege het hoge bedrag',
        'order-amount-low' => 'Tabby-betaling niet beschikbaar vanwege het lage bedrag.',
        'not-enough-limit' => 'Onvoldoende limiet',
        'currency-not-supported' => 'Met Tabby kan niet in deze valuta worden betaald. Schakel over naar :currencies of kies een andere betaalmethode.',

        'mock' => [
            'title' => 'Tabby-afrekenen (gesimuleerd)',
            'heading' => 'Gesimuleerd Tabby-afrekenen',
            'notice' => 'De simulatiemodus staat aan, dus deze pagina vervangt de gehoste afrekenpagina van Tabby. Er wordt niets naar Tabby gestuurd en er gaat geen geld heen en weer. Schakel de simulatiemodus uit voordat u live gaat.',
            'payment-id' => 'Betaal-ID',
            'reference' => 'Bestelreferentie',
            'status' => 'Betaalstatus',
            'amount' => 'Te betalen bedrag',
            'choose' => 'Kies het scenario dat u wilt testen',
            'no-webhook' => 'Er is geen webhook geregistreerd, dus de gesimuleerde gateway heeft niets te melden — precies zoals Tabby niets zou hebben. Betalingen worden geïnd door de meldingsverwerker, registreer er dus eerst een onder Tabby -> Webhooks in het beheerpaneel voordat u het geldtraject test.',
            'settled' => 'Wat de gesimuleerde gateway heeft vastgelegd',
            'captured' => 'Incasso\'s',
            'refunded' => 'Terugbetalingen',
            'deliver' => 'Bezorg de autorisatiemelding nu',
            'deliver-info' => 'Verstuurt de autorisatie die Tabby zou hebben verstuurd, alsof die te laat binnenkwam. Gebruik dit na het scenario „melding komt nooit aan” om te controleren dat een late bezorging niet een tweede keer int of factureert.',
            'delivered' => 'De autorisatiemelding is bezorgd. Bekijk het logboek en de bestelling om te zien wat de winkel ermee heeft gedaan.',
            'tab-closed-done' => 'De koper is nooit teruggekomen. Tabby heeft de winkel gemeld — controleer of er een bestelling voor deze betaling bestaat.',
            'unknown-payment' => 'Er is geen gesimuleerde Tabby-betaling gevonden voor dit verzoek. Mogelijk is die aangemaakt voordat de cache werd geleegd — start het afrekenen opnieuw.',

            'scenarios' => [
                'approve' => 'Betaling goedkeuren',
                'approve-info' => 'De gebruikelijke route: Tabby meldt het aan de winkel en stuurt de koper daarna terug via de succes-URL. Zo verloopt een echte aankoop meestal.',
                'approve-tab-closed' => 'Goedkeuren en dan het tabblad sluiten',
                'approve-tab-closed-info' => 'Tabby meldt het aan de winkel, maar de koper komt nooit terug. Tabby noemt dit een verplichte testcase — de betaling wordt toch geïnd, controleer dus of de winkel er uiteindelijk een bestelling voor heeft.',
                'approve-no-webhook' => 'Goedkeuren, melding komt nooit aan',
                'approve-no-webhook-info' => 'De koper keert terug via de succes-URL maar er wordt niets gemeld, zo ziet een vertraagde of verloren bezorging eruit. De terugkeer via de browser moet de aankoop zelfstandig afronden.',
                'approve-duplicate-webhook' => 'Goedkeuren, melding wordt twee keer bezorgd',
                'approve-duplicate-webhook-info' => 'Tabby waarschuwt dat dezelfde gebeurtenis twee keer bezorgd kan worden. De tweede bezorging mag niets een tweede keer innen, factureren of afschrijven.',
                'reject' => 'Betaling weigeren',
                'reject-info' => 'Laat de betaling op REJECTED staan en keert terug via de fout-URL, net alsof Tabby de aankoop bij de OTP-stap weigert.',
                'cancel' => 'Betaling annuleren',
                'cancel-info' => 'Laat de betaling op EXPIRED staan en keert terug via de annuleer-URL, net als een koper die Tabby met de terugknop verlaat.',
                'unauthorized-return' => 'Terug naar de succespagina zonder autorisatie',
                'unauthorized-return-info' => 'Randgeval: terugkeer via de succes-URL terwijl de betaling nog op REJECTED staat, zodat de succesverwerker getest kan worden tegen een onbetaalde terugkeer.',
            ],
        ],
    ],

    'sales' => [
        'refunds' => [
            'create' => [
                'sendbox-error' => 'API-aanvraag mislukt',
            ],
        ],

    ],

    'admin' => [
        'webhook' => [
            'title' => 'Tabby-webhook',
            'generate' => 'Webhook genereren',
            'generate-msg' => 'Webhook succesvol gegenereerd',
            'generate-error' => 'Registratie van de webhook is mislukt. Controleer de Tabby-sleutels en of de meldings-URL bereikbaar is via HTTPS.',
            'datagrid' => [
                'id' => 'Webhook-ID',
                'url' => 'Webhook-URL',
                'code' => 'Code',
                'env-status' => 'Webhooktype',
                'test' => 'Test',
                'production' => 'Productie',
                'created-at' => 'Aangemaakt op',
            ],
        ],
    ],
];
