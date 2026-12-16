<?php

return [
    'configuration' => [
        'index' => [
            'sales' => [
                'payment-methods' => [
                    'tabbypayment' => [
                        'name' => 'Pasarela de Pago Tabby',
                        'title' => 'Paga en 4 cuotas, sin intereses, sin comisiones',
                        'description' => 'Paga en 4 cuotas, sin intereses, sin comisiones',
                        'info' => 'El módulo de pago de Tabby permite a los clientes realizar compras y pagarlas en cuotas.',

                        'fields' => [
                            'accepted-currencies' => 'Monedas aceptadas',
                            'accepted-currencies-info' => 'Agregar códigos de moneda separados por comas, por ejemplo, USD, INR, ...',
                            'logo' => 'Logo',
                            'logo-information' => 'Tamaño recomendado: 55 x 45 píxeles.',
                            'title' => 'Título',
                            'description' => 'Descripción',
                            'public' => 'Clave Pública',
                            'secret' => 'Clave Secreta',
                            'status' => 'Estado',
                            'live-mode' => 'Modo en Vivo',
                            'sort-order' => 'Orden',
                            'info' => 'Aplicable en modo de producción',
                            'sandbox-info' => 'Aplicable en modo de pruebas',
                            'merchant-code' => 'Código del Comerciante',
                            'merchant-info' => 'Código del Comerciante',
                            'mock-mode' => 'Modo Simulado',
                            'mock-mode-info' => 'Simula Tabby localmente en lugar de llamar a la API, de modo que las pantallas de pago, pedido, reembolso y webhook se pueden probar sin credenciales. Se ignora mientras el Modo en Vivo esté activo. No lo actives nunca en una tienda en producción.',
                            'mock-rejection' => 'Motivo de rechazo simulado',
                            'mock-rejection-info' => 'Rechazo que devuelve la llamada de pago simulada. Déjalo en «Ninguno» para que el pago se apruebe.',

                            'mock-rejections' => [
                                'none' => 'Ninguno (aprobar el pago)',
                                'amount-too-high' => 'Importe del pedido demasiado alto',
                                'amount-too-low' => 'Importe del pedido demasiado bajo',
                                'not-available' => 'No disponible',
                            ],

                            'mock-webhook-delivery' => 'Entrega de webhook simulada',
                            'mock-webhook-delivery-info' => 'Cómo entrega la pasarela simulada las notificaciones que enviaría Tabby. Los pagos se capturan en el gestor de notificaciones, así que desactivar esto deja el retorno del navegador como única vía. Las entregas van a los webhooks registrados en Tabby -> Webhooks; registra uno primero o no se notificará nada.',

                            'mock-webhook-deliveries' => [
                                'inline' => 'En el proceso (funciona en cualquier entorno)',
                                'http' => 'Por HTTP (requiere un servidor que atienda peticiones simultáneas)',
                                'off' => 'No entregar',
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ],

    'shop' => [
        'error' => '¡Algo salió mal!',
        'cancel' => 'Has cancelado el pago. Vuelve a intentarlo o elige otro método de pago',
        'failure' => 'Lo sentimos, Tabby no puede aprobar esta compra; utiliza otro método de pago para tu pedido',
        'not-available' => 'Lo sentimos, Tabby no puede aprobar esta compra; utiliza otro método de pago para tu pedido',
        'order-amount-too-high' => 'El pago con Tabby no está disponible debido al importe elevado',
        'order-amount-low' => 'El pago con Tabby no está disponible debido al importe bajo.',
        'not-enough-limit' => 'Límite insuficiente',
        'currency-not-supported' => 'No se puede pagar con Tabby en esta moneda. Cambia a :currencies o elige otro método de pago.',

        'mock' => [
            'title' => 'Pago con Tabby (simulado)',
            'heading' => 'Pago con Tabby simulado',
            'notice' => 'El Modo Simulado está activo, por lo que esta página sustituye al pago alojado de Tabby. No se envía nada a Tabby ni se mueve dinero. Desactiva el Modo Simulado antes de pasar a producción.',
            'payment-id' => 'ID del pago',
            'reference' => 'Referencia del pedido',
            'status' => 'Estado del pago',
            'amount' => 'Importe a pagar',
            'choose' => 'Elige el escenario que quieres probar',
            'no-webhook' => 'No hay ningún webhook registrado, así que la pasarela simulada no tiene nada que notificar, igual que no lo tendría Tabby. Los pagos se capturan en el gestor de notificaciones, así que registra uno en Tabby -> Webhooks en el panel de administración antes de probar el flujo del dinero.',
            'settled' => 'Lo que registró la pasarela simulada',
            'captured' => 'Capturas',
            'refunded' => 'Reembolsos',
            'deliver' => 'Entregar ahora la notificación de autorización',
            'deliver-info' => 'Envía la autorización que Tabby habría enviado, como si llegara con retraso. Úsalo después del escenario «la notificación nunca llega» para comprobar que una entrega tardía no captura ni factura por segunda vez.',
            'delivered' => 'La notificación de autorización se ha entregado. Revisa el registro y el pedido para ver qué ha hecho la tienda con ella.',
            'tab-closed-done' => 'El comprador nunca volvió. Tabby ha notificado a la tienda: comprueba si existe un pedido para este pago.',
            'unknown-payment' => 'No se encontró ningún pago simulado de Tabby para esta solicitud. Puede que se creara antes de vaciar la caché: vuelve a iniciar el pago.',

            'scenarios' => [
                'approve' => 'Aprobar el pago',
                'approve-info' => 'El recorrido habitual: Tabby notifica a la tienda y después devuelve al comprador por la URL de éxito. Este es el orden más frecuente en una compra real.',
                'approve-tab-closed' => 'Aprobar y cerrar la pestaña',
                'approve-tab-closed-info' => 'Tabby notifica a la tienda pero el comprador nunca vuelve. Tabby lo documenta como un caso de prueba obligatorio: el pago se captura igualmente, así que comprueba si la tienda acaba teniendo un pedido para él.',
                'approve-no-webhook' => 'Aprobar, la notificación nunca llega',
                'approve-no-webhook-info' => 'El comprador vuelve por la URL de éxito pero no se notifica nada, que es el aspecto que tiene una entrega retrasada o perdida. El retorno del navegador tiene que completar la compra por sí solo.',
                'approve-duplicate-webhook' => 'Aprobar, la notificación se entrega dos veces',
                'approve-duplicate-webhook-info' => 'Tabby advierte de que el mismo evento puede entregarse dos veces. La segunda entrega no debe capturar, facturar ni cobrar nada por segunda vez.',
                'reject' => 'Rechazar el pago',
                'reject-info' => 'Deja el pago en REJECTED y vuelve por la URL de fallo, igual que si Tabby rechazara la compra en el paso del código OTP.',
                'cancel' => 'Cancelar el pago',
                'cancel-info' => 'Deja el pago en EXPIRED y vuelve por la URL de cancelación, igual que un comprador que abandona Tabby con el botón atrás.',
                'unauthorized-return' => 'Volver a la página de éxito sin autorizar',
                'unauthorized-return-info' => 'Caso límite: vuelve por la URL de éxito mientras el pago sigue en REJECTED, para poder comprobar el gestor de éxito ante un retorno sin pagar.',
            ],
        ],
    ],

    'sales' => [
        'refunds' => [
            'create' => [
                'sendbox-error' => 'La solicitud de API falló',
            ],
        ],

    ],

    'admin' => [
        'webhook' => [
            'title' => 'Webhook de Tabby',
            'generate' => 'Generar webhook',
            'generate-msg' => 'Webhook generado correctamente',
            'generate-error' => 'No se pudo registrar el webhook. Comprueba las claves de Tabby y que la URL de notificación sea accesible por HTTPS.',
            'datagrid' => [
                'id' => 'ID del webhook',
                'url' => 'URL del webhook',
                'code' => 'Código',
                'env-status' => 'Tipo de webhook',
                'test' => 'Prueba',
                'production' => 'Producción',
                'created-at' => 'Creado el',
            ],
        ],
    ],
];
