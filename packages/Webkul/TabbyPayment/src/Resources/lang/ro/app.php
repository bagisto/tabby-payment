<?php

return [
    'configuration' => [
        'index' => [
            'sales' => [
                'payment-methods' => [
                    'tabbypayment' => [
                        'name' => 'Gateway de Plată Tabby',
                        'title' => 'Plătește în 4 rate, fără dobândă, fără comisioane',
                        'description' => 'Plătește în 4 rate, fără dobândă, fără comisioane',
                        'info' => 'Modulul de plată Tabby le permite clienților să facă achiziții și să le plătească în rate.',

                        'fields' => [
                            'accepted-currencies' => 'Accepted currencies',
                            'accepted-currencies-info' => 'Add currency code comma separated e.g. USD,INR,...',
                            'logo' => 'Logo',
                            'logo-information' => 'Dimensiune recomandată: 55 x 45 pixeli.',
                            'title' => 'Titlu',
                            'description' => 'Descriere',
                            'public' => 'Cheie Publică',
                            'secret' => 'Cheie Secretă',
                            'status' => 'Stare',
                            'live-mode' => 'Mod Live',
                            'sort-order' => 'Sortare',
                            'info' => 'Aplicabil în modul producție',
                            'sandbox-info' => 'Aplicabil în modul sandbox',
                            'merchant-code' => 'Cod Comerciant',
                            'merchant-info' => 'Cod Comerciant',
                            'mock-mode' => 'Mod Simulat',
                            'mock-mode-info' => 'Simulează Tabby local în loc să apeleze API-ul, astfel încât ecranele de finalizare a comenzii, de comandă, de rambursare și de webhook pot fi testate fără credențiale. Este ignorat cât timp Modul Live este activ. Nu îl activa niciodată într-un magazin live.',
                            'mock-rejection' => 'Motivul Respingerii Simulate',
                            'mock-rejection-info' => 'Respingerea raportată de apelul de finalizare simulat. Păstrează-l pe "Niciunul" pentru o finalizare aprobată.',

                            'mock-rejections' => [
                                'none' => 'Niciunul (aprobă finalizarea)',
                                'amount-too-high' => 'Valoarea comenzii este prea mare',
                                'amount-too-low' => 'Valoarea comenzii este prea mică',
                                'not-available' => 'Indisponibil',
                            ],

                            'mock-webhook-delivery' => 'Livrarea Webhook-ului Simulat',
                            'mock-webhook-delivery-info' => 'Modul în care gateway-ul simulat livrează notificările pe care le-ar trimite Tabby. Plățile sunt încasate de handlerul de notificări, așa că dezactivarea lasă revenirea din browser drept unica cale. Livrările merg către webhook-urile înregistrate la Tabby -> Webhook-uri; înregistrează unul mai întâi, altfel nu se notifică nimic.',

                            'mock-webhook-deliveries' => [
                                'inline' => 'În proces (funcționează peste tot)',
                                'http' => 'Prin HTTP (necesită un server care răspunde la cereri simultane)',
                                'off' => 'Nu livra',
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ],

    'shop' => [
        'error' => 'Ceva nu a mers bine!',
        'cancel' => 'Ai anulat plata. Te rugăm să încerci din nou sau să alegi altă metodă de plată',
        'failure' => 'Ne pare rău, Tabby nu poate aproba această achiziție, te rugăm să folosești o altă metodă de plată pentru comanda ta',
        'not-available' => 'Ne pare rău, Tabby nu poate aproba această achiziție, te rugăm să folosești o altă metodă de plată pentru comanda ta',
        'order-amount-too-high' => 'Plata cu Tabby nu este disponibilă din cauza valorii prea mari',
        'order-amount-low' => 'Plata cu Tabby nu este disponibilă din cauza valorii prea mici.',
        'not-enough-limit' => 'Limită insuficientă',
        'currency-not-supported' => 'Plata cu Tabby nu este posibilă în această monedă. Comută la :currencies sau alege altă metodă de plată.',

        'mock' => [
            'title' => 'Finalizare Tabby (Simulată)',
            'heading' => 'Finalizare Tabby simulată',
            'notice' => 'Modul Simulat este activ, așa că această pagină ține locul paginii de finalizare găzduite de Tabby. Nu se trimite nimic către Tabby și niciun ban nu se mișcă. Dezactivează Modul Simulat înainte de lansarea în producție.',
            'payment-id' => 'ID Plată',
            'reference' => 'Referință Comandă',
            'status' => 'Starea Plății',
            'amount' => 'Sumă de Plată',
            'choose' => 'Alege scenariul pe care vrei să îl testezi',
            'no-webhook' => 'Niciun webhook nu este înregistrat, așa că gateway-ul simulat nu are ce să notifice — exact cum nici Tabby nu ar avea. Plățile sunt încasate de handlerul de notificări, așa că înregistrează unul la Tabby -> Webhook-uri în panoul de administrare înainte de a testa traseul banilor.',
            'settled' => 'Ce a înregistrat gateway-ul simulat',
            'captured' => 'Încasări',
            'refunded' => 'Rambursări',
            'deliver' => 'Livrează acum notificarea de autorizare',
            'deliver-info' => 'Trimite autorizarea pe care ar fi trimis-o Tabby, ca și cum ar fi sosit cu întârziere. Folosește-o după scenariul "notificarea nu sosește niciodată" pentru a verifica dacă o livrare întârziată nu încasează și nu facturează a doua oară.',
            'delivered' => 'Notificarea de autorizare a fost livrată. Verifică jurnalul și comanda pentru a vedea ce a făcut magazinul cu ea.',
            'tab-closed-done' => 'Cumpărătorul nu s-a mai întors. Tabby a notificat magazinul — verifică dacă există o comandă pentru această plată.',
            'unknown-payment' => 'Nu a fost găsită nicio plată Tabby simulată pentru această cerere. Este posibil să fi fost creată înainte de golirea cache-ului — reia finalizarea comenzii.',

            'scenarios' => [
                'approve' => 'Aprobă plata',
                'approve-info' => 'Parcursul obișnuit: Tabby notifică magazinul, apoi întoarce cumpărătorul prin URL-ul de succes. Aceasta este ordinea pe care o are cel mai des o achiziție reală.',
                'approve-tab-closed' => 'Aprobă, apoi închide fila',
                'approve-tab-closed-info' => 'Tabby notifică magazinul, dar cumpărătorul nu se mai întoarce. Tabby documentează acest caz ca fiind un test obligatoriu — plata este încasată oricum, așa că verifică dacă magazinul ajunge să aibă o comandă pentru ea.',
                'approve-no-webhook' => 'Aprobă, notificarea nu sosește niciodată',
                'approve-no-webhook-info' => 'Cumpărătorul se întoarce prin URL-ul de succes, dar nu se notifică nimic, exact cum arată o livrare întârziată sau pierdută. Revenirea din browser trebuie să finalizeze achiziția pe cont propriu.',
                'approve-duplicate-webhook' => 'Aprobă, notificarea este livrată de două ori',
                'approve-duplicate-webhook-info' => 'Tabby avertizează că același eveniment poate fi livrat de două ori. A doua livrare nu trebuie să încaseze, să factureze sau să taxeze nimic a doua oară.',
                'reject' => 'Respinge plata',
                'reject-info' => 'Lasă plata în starea REJECTED și revine prin URL-ul de eșec, la fel ca atunci când Tabby refuză achiziția la pasul OTP.',
                'cancel' => 'Anulează plata',
                'cancel-info' => 'Lasă plata în starea EXPIRED și revine prin URL-ul de anulare, la fel ca un cumpărător care abandonează Tabby cu butonul înapoi.',
                'unauthorized-return' => 'Revenire la pagina de succes fără autorizare',
                'unauthorized-return-info' => 'Caz-limită: revine prin URL-ul de succes în timp ce plata este încă REJECTED, astfel încât handlerul de succes poate fi testat cu o revenire neplătită.',
            ],
        ],
    ],

    'sales' => [
        'refunds' => [
            'create' => [
                'sendbox-error' => 'Cererea către API a eșuat',
            ],
        ],

    ],

    'admin' => [
        'webhook' => [
            'title' => 'Webhook Tabby',
            'generate' => 'Generează Webhook',
            'generate-msg' => 'Webhook generat cu succes',
            'generate-error' => 'Înregistrarea webhook-ului a eșuat. Verifică cheile Tabby și dacă URL-ul de notificare este accesibil prin HTTPS.',
            'datagrid' => [
                'id' => 'ID Webhook',
                'url' => 'URL Webhook',
                'code' => 'Cod',
                'env-status' => 'Tip Webhook',
                'test' => 'Test',
                'production' => 'Producție',
                'created-at' => 'Creat La',
            ],
        ],
    ],
];
