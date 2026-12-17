<?php

return [
    'configuration' => [
        'index' => [
            'sales' => [
                'payment-methods' => [
                    'tabbypayment' => [
                        'name' => 'Gateway di Pagamento Tabby',
                        'title' => 'Paga in 4 rate, senza interessi, senza commissioni',
                        'description' => 'Paga in 4 rate, senza interessi, senza commissioni',
                        'info' => 'Il modulo di pagamento Tabby permette ai clienti di effettuare acquisti e pagarli a rate.',

                        'fields' => [
                            'accepted-currencies' => 'Valute Accettate',
                            'accepted-currencies-info' => 'Aggiungi codice valuta separato da virgola, ad esempio USD, INR, ...',
                            'logo' => 'Logo',
                            'logo-information' => 'Dimensione consigliata: 55 x 45 pixel.',
                            'title' => 'Titolo',
                            'description' => 'Descrizione',
                            'public' => 'Chiave Pubblica',
                            'secret' => 'Chiave Segreta',
                            'status' => 'Stato',
                            'live-mode' => 'Modalità Live',
                            'sort-order' => 'Ordinamento',
                            'info' => 'Applicabile in modalità produzione',
                            'sandbox-info' => 'Applicabile in modalità sandbox',
                            'merchant-code' => 'Codice Commerciante',
                            'merchant-info' => 'Codice Commerciante',
                            'mock-mode' => 'Modalità Simulata',
                            'mock-mode-info' => 'Simula Tabby in locale invece di chiamare le API, così le schermate di pagamento, ordine, rimborso e webhook possono essere testate senza credenziali. Viene ignorata quando la Modalità Live è attiva. Non abilitarla mai su uno store in produzione.',
                            'mock-rejection' => 'Motivo di rifiuto simulato',
                            'mock-rejection-info' => 'Rifiuto restituito dalla chiamata di pagamento simulata. Lascia «Nessuno» per ottenere un pagamento approvato.',

                            'mock-rejections' => [
                                'none' => 'Nessuno (approva il pagamento)',
                                'amount-too-high' => 'Importo dell\'ordine troppo alto',
                                'amount-too-low' => 'Importo dell\'ordine troppo basso',
                                'not-available' => 'Non disponibile',
                            ],

                            'mock-webhook-delivery' => 'Consegna webhook simulata',
                            'mock-webhook-delivery-info' => 'Come il gateway simulato consegna le notifiche che Tabby invierebbe. I pagamenti vengono incassati dal gestore delle notifiche, quindi disattivando questa opzione resta il ritorno del browser come unico percorso. Le consegne vanno ai webhook registrati in Tabby -> Webhook; registrane prima uno, altrimenti non viene notificato nulla.',

                            'mock-webhook-deliveries' => [
                                'inline' => 'Nel processo (funziona ovunque)',
                                'http' => 'Tramite HTTP (richiede un server che risponda a richieste simultanee)',
                                'off' => 'Non consegnare',
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ],

    'shop' => [
        'error' => 'Qualcosa è andato storto!',
        'cancel' => 'Hai annullato il pagamento. Riprova o scegli un altro metodo di pagamento',
        'failure' => 'Spiacenti, Tabby non può approvare questo acquisto, utilizza un metodo di pagamento alternativo per il tuo ordine',
        'not-available' => 'Spiacenti, Tabby non può approvare questo acquisto, utilizza un metodo di pagamento alternativo per il tuo ordine',
        'order-amount-too-high' => 'Pagamento Tabby non disponibile a causa dell\'importo elevato',
        'order-amount-low' => 'Pagamento Tabby non disponibile a causa dell\'importo basso.',
        'not-enough-limit' => 'Limite insufficiente',
        'currency-not-supported' => 'Non è possibile pagare con Tabby in questa valuta. Passa a :currencies oppure scegli un altro metodo di pagamento.',

        'mock' => [
            'title' => 'Pagamento Tabby (simulato)',
            'heading' => 'Pagamento Tabby simulato',
            'notice' => 'La Modalità Simulata è attiva, quindi questa pagina sostituisce il checkout ospitato da Tabby. Non viene inviato nulla a Tabby e non si muove denaro. Disattiva la Modalità Simulata prima di andare in produzione.',
            'payment-id' => 'ID pagamento',
            'reference' => 'Riferimento ordine',
            'status' => 'Stato del pagamento',
            'amount' => 'Importo da pagare',
            'choose' => 'Scegli lo scenario che vuoi testare',
            'no-webhook' => 'Non è registrato alcun webhook, quindi il gateway simulato non ha nulla da notificare, esattamente come non lo avrebbe Tabby. I pagamenti vengono incassati dal gestore delle notifiche, quindi registrane uno in Tabby -> Webhook nel pannello di amministrazione prima di testare il flusso del denaro.',
            'settled' => 'Ciò che il gateway simulato ha registrato',
            'captured' => 'Incassi',
            'refunded' => 'Rimborsi',
            'deliver' => 'Consegna ora la notifica di autorizzazione',
            'deliver-info' => 'Invia l\'autorizzazione che Tabby avrebbe inviato, come se fosse arrivata in ritardo. Usala dopo lo scenario «la notifica non arriva mai» per verificare che una consegna tardiva non incassi né fatturi una seconda volta.',
            'delivered' => 'La notifica di autorizzazione è stata consegnata. Controlla il log e l\'ordine per vedere cosa ne ha fatto il negozio.',
            'tab-closed-done' => 'L\'acquirente non è mai tornato. Tabby ha notificato il negozio: verifica se esiste un ordine per questo pagamento.',
            'unknown-payment' => 'Nessun pagamento Tabby simulato trovato per questa richiesta. Potrebbe essere stato creato prima dello svuotamento della cache: riavvia il pagamento.',

            'scenarios' => [
                'approve' => 'Approva il pagamento',
                'approve-info' => 'Il percorso abituale: Tabby notifica il negozio e poi riporta l\'acquirente tramite l\'URL di successo. È l\'ordine più frequente in un acquisto reale.',
                'approve-tab-closed' => 'Approva, poi chiudi la scheda',
                'approve-tab-closed-info' => 'Tabby notifica il negozio ma l\'acquirente non torna mai. Tabby lo documenta come caso di test obbligatorio: il pagamento viene comunque incassato, quindi verifica se il negozio finisce per avere un ordine corrispondente.',
                'approve-no-webhook' => 'Approva, la notifica non arriva mai',
                'approve-no-webhook-info' => 'L\'acquirente torna tramite l\'URL di successo ma non viene notificato nulla: è così che appare una consegna ritardata o persa. Il ritorno del browser deve completare l\'acquisto da solo.',
                'approve-duplicate-webhook' => 'Approva, la notifica viene consegnata due volte',
                'approve-duplicate-webhook-info' => 'Tabby avverte che lo stesso evento può essere consegnato due volte. La seconda consegna non deve incassare, fatturare o addebitare nulla una seconda volta.',
                'reject' => 'Rifiuta il pagamento',
                'reject-info' => 'Lascia il pagamento in stato REJECTED e torna tramite l\'URL di errore, come se Tabby rifiutasse l\'acquisto al passaggio dell\'OTP.',
                'cancel' => 'Annulla il pagamento',
                'cancel-info' => 'Lascia il pagamento in stato EXPIRED e torna tramite l\'URL di annullamento, come un acquirente che abbandona Tabby con il pulsante indietro.',
                'unauthorized-return' => 'Torna alla pagina di successo senza autorizzare',
                'unauthorized-return-info' => 'Caso limite: ritorno tramite l\'URL di successo mentre il pagamento è ancora in stato REJECTED, per verificare il gestore di successo di fronte a un ritorno non pagato.',
            ],
        ],
    ],

    'sales' => [
        'refunds' => [
            'create' => [
                'sendbox-error' => 'Richiesta API non riuscita',
            ],
        ],

    ],

    'admin' => [
        'webhook' => [
            'title' => 'Webhook Tabby',
            'generate' => 'Genera webhook',
            'generate-msg' => 'Webhook generato con successo',
            'generate-error' => 'Registrazione del webhook non riuscita. Controlla le chiavi Tabby e che l\'URL di notifica sia raggiungibile via HTTPS.',
            'datagrid' => [
                'id' => 'ID webhook',
                'url' => 'URL webhook',
                'code' => 'Codice',
                'env-status' => 'Tipo di webhook',
                'test' => 'Test',
                'production' => 'Produzione',
                'created-at' => 'Creato il',
            ],
        ],
    ],
];
