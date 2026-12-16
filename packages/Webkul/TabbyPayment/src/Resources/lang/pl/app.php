<?php

return [
    'configuration' => [
        'index' => [
            'sales' => [
                'payment-methods' => [
                    'tabbypayment' => [
                        'name' => 'Brama Płatności Tabby',
                        'title' => 'Płać w 4 ratach, bez odsetek, bez opłat',
                        'description' => 'Płać w 4 ratach, bez odsetek, bez opłat',
                        'info' => 'Moduł płatności Tabby umożliwia klientom dokonywanie zakupów i opłacanie ich w ratach.',

                        'fields' => [
                            'accepted-currencies' => 'Akceptowane waluty',
                            'accepted-currencies-info' => 'Dodaj kody walut oddzielone przecinkami, np. USD, INR, ...',
                            'logo' => 'Logo',
                            'logo-information' => 'Zalecany rozmiar: 55 x 45 pikseli.',
                            'title' => 'Tytuł',
                            'description' => 'Opis',
                            'public' => 'Klucz publiczny',
                            'secret' => 'Klucz prywatny',
                            'status' => 'Status',
                            'live-mode' => 'Tryb na żywo',
                            'sort-order' => 'Kolejność sortowania',
                            'info' => 'Dotyczy trybu produkcyjnego',
                            'sandbox-info' => 'Dotyczy trybu piaskownicy',
                            'merchant-code' => 'Kod handlowca',
                            'merchant-info' => 'Kod handlowca',
                            'mock-mode' => 'Tryb symulacji',
                            'mock-mode-info' => 'Symuluje Tabby lokalnie zamiast wywoływać API, dzięki czemu ekrany kasy, zamówienia, zwrotu i webhooków można testować bez danych uwierzytelniających. Jest ignorowany, gdy włączony jest tryb na żywo. Nigdy nie włączaj go w działającym sklepie.',
                            'mock-rejection' => 'Symulowany powód odrzucenia',
                            'mock-rejection-info' => 'Odrzucenie zgłaszane przez symulowane wywołanie płatności. Pozostaw „Brak”, aby płatność została zatwierdzona.',

                            'mock-rejections' => [
                                'none' => 'Brak (zatwierdź płatność)',
                                'amount-too-high' => 'Kwota zamówienia zbyt wysoka',
                                'amount-too-low' => 'Kwota zamówienia zbyt niska',
                                'not-available' => 'Niedostępne',
                            ],

                            'mock-webhook-delivery' => 'Symulowane dostarczanie webhooków',
                            'mock-webhook-delivery-info' => 'Sposób, w jaki symulowana brama dostarcza powiadomienia, które wysyłałby Tabby. Płatności są pobierane przez obsługę powiadomień, więc wyłączenie tej opcji pozostawia powrót przeglądarki jako jedyną ścieżkę. Dostawy trafiają do webhooków zarejestrowanych w Tabby -> Webhooki; zarejestruj najpierw jeden, inaczej nic nie zostanie powiadomione.',

                            'mock-webhook-deliveries' => [
                                'inline' => 'W procesie (działa wszędzie)',
                                'http' => 'Przez HTTP (wymaga serwera obsługującego równoczesne żądania)',
                                'off' => 'Nie dostarczaj',
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ],

    'shop' => [
        'error' => 'Coś poszło nie tak!',
        'cancel' => 'Anulowałeś płatność. Spróbuj ponownie lub wybierz inną metodę płatności',
        'failure' => 'Przepraszamy, Tabby nie może zatwierdzić tego zakupu, skorzystaj z innej metody płatności dla swojego zamówienia',
        'not-available' => 'Przepraszamy, Tabby nie może zatwierdzić tego zakupu, skorzystaj z innej metody płatności dla swojego zamówienia',
        'order-amount-too-high' => 'Płatność Tabby niedostępna ze względu na zbyt wysoką kwotę',
        'order-amount-low' => 'Płatność Tabby niedostępna ze względu na zbyt niską kwotę.',
        'not-enough-limit' => 'Niewystarczający limit',
        'currency-not-supported' => 'Nie można zapłacić przez Tabby w tej walucie. Przełącz na :currencies lub wybierz inną metodę płatności.',

        'mock' => [
            'title' => 'Płatność Tabby (symulacja)',
            'heading' => 'Symulowana płatność Tabby',
            'notice' => 'Tryb symulacji jest włączony, więc ta strona zastępuje hostowaną stronę płatności Tabby. Nic nie jest wysyłane do Tabby i żadne pieniądze się nie przemieszczają. Wyłącz tryb symulacji przed uruchomieniem sklepu na żywo.',
            'payment-id' => 'Identyfikator płatności',
            'reference' => 'Numer referencyjny zamówienia',
            'status' => 'Status płatności',
            'amount' => 'Kwota do zapłaty',
            'choose' => 'Wybierz scenariusz, który chcesz przetestować',
            'no-webhook' => 'Nie zarejestrowano żadnego webhooka, więc symulowana brama nie ma czego powiadomić — dokładnie tak samo jak Tabby. Płatności są pobierane przez obsługę powiadomień, więc przed testowaniem ścieżki płatności zarejestruj webhooka w panelu administracyjnym w Tabby -> Webhooki.',
            'settled' => 'Co zarejestrowała symulowana brama',
            'captured' => 'Pobrania',
            'refunded' => 'Zwroty',
            'deliver' => 'Dostarcz powiadomienie o autoryzacji teraz',
            'deliver-info' => 'Wysyła autoryzację, którą wysłałby Tabby, tak jakby dotarła z opóźnieniem. Użyj tego po scenariuszu „powiadomienie nigdy nie dociera”, aby sprawdzić, że spóźniona dostawa nie pobiera ani nie fakturuje po raz drugi.',
            'delivered' => 'Powiadomienie o autoryzacji zostało dostarczone. Sprawdź dziennik i zamówienie, aby zobaczyć, co sklep z nim zrobił.',
            'tab-closed-done' => 'Kupujący nigdy nie wrócił. Tabby powiadomił sklep — sprawdź, czy dla tej płatności istnieje zamówienie.',
            'unknown-payment' => 'Nie znaleziono symulowanej płatności Tabby dla tego żądania. Mogła zostać utworzona przed wyczyszczeniem pamięci podręcznej — rozpocznij płatność ponownie.',

            'scenarios' => [
                'approve' => 'Zatwierdź płatność',
                'approve-info' => 'Zwykła ścieżka: Tabby powiadamia sklep, a następnie odsyła kupującego przez adres URL powodzenia. Tak najczęściej przebiega prawdziwy zakup.',
                'approve-tab-closed' => 'Zatwierdź, a potem zamknij kartę',
                'approve-tab-closed-info' => 'Tabby powiadamia sklep, ale kupujący nigdy nie wraca. Tabby opisuje to jako wymagany przypadek testowy — płatność i tak zostaje pobrana, więc sprawdź, czy w sklepie powstaje dla niej zamówienie.',
                'approve-no-webhook' => 'Zatwierdź, powiadomienie nigdy nie dociera',
                'approve-no-webhook-info' => 'Kupujący wraca przez adres URL powodzenia, ale nic nie jest powiadamiane — tak wygląda opóźniona lub zagubiona dostawa. Powrót przeglądarki musi sam dokończyć zakup.',
                'approve-duplicate-webhook' => 'Zatwierdź, powiadomienie dostarczone dwukrotnie',
                'approve-duplicate-webhook-info' => 'Tabby ostrzega, że to samo zdarzenie może zostać dostarczone dwa razy. Druga dostawa nie może niczego pobrać, zafakturować ani obciążyć po raz drugi.',
                'reject' => 'Odrzuć płatność',
                'reject-info' => 'Pozostawia płatność w stanie REJECTED i wraca przez adres URL niepowodzenia, tak jakby Tabby odrzucił zakup na etapie kodu jednorazowego.',
                'cancel' => 'Anuluj płatność',
                'cancel-info' => 'Pozostawia płatność w stanie EXPIRED i wraca przez adres URL anulowania, tak jak kupujący opuszczający Tabby przyciskiem wstecz.',
                'unauthorized-return' => 'Powrót na stronę powodzenia bez autoryzacji',
                'unauthorized-return-info' => 'Przypadek brzegowy: powrót przez adres URL powodzenia, gdy płatność wciąż ma stan REJECTED, dzięki czemu można sprawdzić obsługę powodzenia przy nieopłaconym powrocie.',
            ],
        ],
    ],

    'sales' => [
        'refunds' => [
            'create' => [
                'sendbox-error' => 'Żądanie API nie powiodło się',
            ],
        ],

    ],

    'admin' => [
        'webhook' => [
            'title' => 'Webhook Tabby',
            'generate' => 'Wygeneruj webhooka',
            'generate-msg' => 'Webhook został pomyślnie wygenerowany',
            'generate-error' => 'Rejestracja webhooka nie powiodła się. Sprawdź klucze Tabby oraz to, czy adres URL powiadomień jest osiągalny przez HTTPS.',
            'datagrid' => [
                'id' => 'Identyfikator webhooka',
                'url' => 'Adres URL webhooka',
                'code' => 'Kod',
                'env-status' => 'Typ webhooka',
                'test' => 'Testowy',
                'production' => 'Produkcyjny',
                'created-at' => 'Utworzono',
            ],
        ],
    ],
];
