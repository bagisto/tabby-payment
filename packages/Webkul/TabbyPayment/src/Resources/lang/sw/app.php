<?php

return [
    'configuration' => [
        'index' => [
            'sales' => [
                'payment-methods' => [
                    'tabbypayment' => [
                        'name' => 'Lango la Malipo la Tabby',
                        'title' => 'Lipa kwa awamu 4, bila riba, bila ada',
                        'description' => 'Lipa kwa awamu 4, bila riba, bila ada',
                        'info' => 'Moduli ya malipo ya Tabby huwawezesha wateja kufanya manunuzi na kuyalipia kwa awamu.',

                        'fields' => [
                            'accepted-currencies' => 'Sarafu zinazokubaliwa',
                            'accepted-currencies-info' => 'Ongeza misimbo ya sarafu iliyotenganishwa kwa koma mf. USD,INR,...',
                            'logo' => 'Nembo',
                            'logo-information' => 'Ukubwa unaopendekezwa: pikseli 55 x 45.',
                            'title' => 'Kichwa',
                            'description' => 'Maelezo',
                            'public' => 'Ufunguo wa Umma',
                            'secret' => 'Ufunguo wa Siri',
                            'status' => 'Hali',
                            'live-mode' => 'Hali ya Moja kwa Moja',
                            'sort-order' => 'Mpangilio',
                            'info' => 'Inatumika katika hali ya uzalishaji',
                            'sandbox-info' => 'Inatumika katika hali ya majaribio',
                            'merchant-code' => 'Msimbo wa Mfanyabiashara',
                            'merchant-info' => 'Msimbo wa Mfanyabiashara',
                            'mock-mode' => 'Hali ya Kuigiza',
                            'mock-mode-info' => 'Huiga Tabby ndani ya mfumo badala ya kuita API, ili skrini za malipo, oda, marejesho na webhook ziweze kujaribiwa bila vitambulisho. Hupuuzwa wakati Hali ya Moja kwa Moja imewashwa. Usiiwashe kamwe kwenye duka halisi.',
                            'mock-rejection' => 'Sababu ya Kukataliwa ya Kuigiza',
                            'mock-rejection-info' => 'Kukataliwa kunakoripotiwa na simu ya malipo ya kuigiza. Iache kwenye "Hakuna" ili malipo yaidhinishwe.',

                            'mock-rejections' => [
                                'none' => 'Hakuna (idhinisha malipo)',
                                'amount-too-high' => 'Kiasi cha oda ni kikubwa mno',
                                'amount-too-low' => 'Kiasi cha oda ni kidogo mno',
                                'not-available' => 'Haipatikani',
                            ],

                            'mock-webhook-delivery' => 'Uwasilishaji wa Webhook wa Kuigiza',
                            'mock-webhook-delivery-info' => 'Jinsi lango la kuigiza linavyowasilisha arifa ambazo Tabby ingezituma. Malipo hukamilishwa na kidhibiti cha arifa, hivyo kuzima hii kunaacha kurudi kwa kivinjari kuwa njia pekee. Uwasilishaji huenda kwenye webhook zilizosajiliwa chini ya Tabby -> Webhooks; sajili moja kwanza la sivyo hakuna anayearifiwa.',

                            'mock-webhook-deliveries' => [
                                'inline' => 'Ndani ya mchakato (inafanya kazi kila mahali)',
                                'http' => 'Kupitia HTTP (inahitaji seva inayojibu maombi ya wakati mmoja)',
                                'off' => 'Usiwasilishe',
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ],

    'shop' => [
        'error' => 'Kuna kitu kimeenda vibaya!',
        'cancel' => 'Umesitisha malipo. Tafadhali jaribu tena au chagua njia nyingine ya malipo',
        'failure' => 'Samahani, Tabby haiwezi kuidhinisha ununuzi huu, tafadhali tumia njia mbadala ya malipo kwa oda yako',
        'not-available' => 'Samahani, Tabby haiwezi kuidhinisha ununuzi huu, tafadhali tumia njia mbadala ya malipo kwa oda yako',
        'order-amount-too-high' => 'Malipo ya Tabby hayapatikani kwa sababu kiasi ni kikubwa',
        'order-amount-low' => 'Malipo ya Tabby hayapatikani kwa sababu kiasi ni kidogo.',
        'not-enough-limit' => 'Kikomo hakitoshi',
        'currency-not-supported' => 'Tabby haiwezi kulipwa kwa sarafu hii. Badilisha hadi :currencies, au chagua njia nyingine ya malipo.',

        'mock' => [
            'title' => 'Malipo ya Tabby (Yaliyoigizwa)',
            'heading' => 'Malipo ya Tabby yaliyoigizwa',
            'notice' => 'Hali ya Kuigiza imewashwa, hivyo ukurasa huu unachukua nafasi ya ukurasa wa malipo wa Tabby. Hakuna kinachotumwa kwa Tabby na hakuna pesa inayohamishwa. Zima Hali ya Kuigiza kabla ya kuanza kutumia duka.',
            'payment-id' => 'ID ya Malipo',
            'reference' => 'Rejea ya Oda',
            'status' => 'Hali ya Malipo',
            'amount' => 'Kiasi Kinacholipwa',
            'choose' => 'Chagua hali unayotaka kujaribu',
            'no-webhook' => 'Hakuna webhook iliyosajiliwa, hivyo lango la kuigiza halina cha kuarifu — kama Tabby isingekuwa na cha kuarifu. Malipo hukamilishwa na kidhibiti cha arifa, kwa hiyo sajili moja chini ya Tabby -> Webhooks kwenye paneli ya msimamizi kabla ya kujaribu mtiririko wa pesa.',
            'settled' => 'Kile lango la kuigiza lilichorekodi',
            'captured' => 'Makusanyo',
            'refunded' => 'Marejesho',
            'deliver' => 'Wasilisha arifa ya idhini sasa',
            'deliver-info' => 'Hutuma arifa ya idhini ambayo Tabby ingetuma, kana kwamba imechelewa kufika. Itumie baada ya hali ya "arifa haifiki" kuhakikisha kuwa uwasilishaji uliochelewa hauchukui malipo wala kutoa ankara mara ya pili.',
            'delivered' => 'Arifa ya idhini imewasilishwa. Angalia kumbukumbu na oda ili kuona duka lilifanya nini nayo.',
            'tab-closed-done' => 'Mnunuzi hakurudi kamwe. Tabby imeliarifu duka — angalia kama oda ipo kwa malipo haya.',
            'unknown-payment' => 'Hakuna malipo ya Tabby yaliyoigizwa yaliyopatikana kwa ombi hili. Huenda yaliundwa kabla akiba haijafutwa — anza malipo upya.',

            'scenarios' => [
                'approve' => 'Idhinisha malipo',
                'approve-info' => 'Safari ya kawaida: Tabby inaliarifu duka, kisha inamrudisha mnunuzi kupitia URL ya mafanikio. Huu ndio mpangilio ambao ununuzi halisi huwa nao mara nyingi.',
                'approve-tab-closed' => 'Idhinisha, kisha funga kichupo',
                'approve-tab-closed-info' => 'Tabby inaliarifu duka lakini mnunuzi harudi kamwe. Tabby inaeleza hili kama kesi ya majaribio inayohitajika — malipo bado yanakusanywa, kwa hiyo angalia kama duka linaishia na oda kwa ajili yake.',
                'approve-no-webhook' => 'Idhinisha, arifa haifiki',
                'approve-no-webhook-info' => 'Mnunuzi anarudi kupitia URL ya mafanikio lakini hakuna kinachoarifiwa, ndivyo uwasilishaji uliochelewa au uliopotea unavyoonekana. Kurudi kwa kivinjari lazima kukamilishe ununuzi peke yake.',
                'approve-duplicate-webhook' => 'Idhinisha, arifa inawasilishwa mara mbili',
                'approve-duplicate-webhook-info' => 'Tabby inaonya kuwa tukio hilohilo linaweza kuwasilishwa mara mbili. Uwasilishaji wa pili hauruhusiwi kukusanya, kutoa ankara wala kutoza chochote mara ya pili.',
                'reject' => 'Kataa malipo',
                'reject-info' => 'Huacha malipo yakiwa REJECTED na kurudi kupitia URL ya kushindwa, sawa na Tabby kukataa ununuzi katika hatua ya OTP.',
                'cancel' => 'Ghairi malipo',
                'cancel-info' => 'Huacha malipo yakiwa EXPIRED na kurudi kupitia URL ya kughairi, sawa na mnunuzi kuiacha Tabby kwa kitufe cha kurudi nyuma.',
                'unauthorized-return' => 'Rudi kwenye mafanikio bila kuidhinisha',
                'unauthorized-return-info' => 'Kesi ya pembeni: hurudi kupitia URL ya mafanikio huku malipo yakiwa bado REJECTED, ili kidhibiti cha mafanikio kikaguliwe dhidi ya kurudi bila malipo.',
            ],
        ],
    ],

    'sales' => [
        'refunds' => [
            'create' => [
                'sendbox-error' => 'Ombi la API limeshindwa',
            ],
        ],

    ],

    'admin' => [
        'webhook' => [
            'title' => 'Webhook ya Tabby',
            'generate' => 'Tengeneza Webhook',
            'generate-msg' => 'Webhook imetengenezwa kwa mafanikio',
            'generate-error' => 'Usajili wa webhook umeshindwa. Angalia funguo za Tabby na kwamba URL ya arifa inafikika kupitia HTTPS.',
            'datagrid' => [
                'id' => 'ID ya Webhook',
                'url' => 'URL ya Webhook',
                'code' => 'Msimbo',
                'env-status' => 'Aina ya Webhook',
                'test' => 'Majaribio',
                'production' => 'Uzalishaji',
                'created-at' => 'Ilitengenezwa',
            ],
        ],
    ],
];
