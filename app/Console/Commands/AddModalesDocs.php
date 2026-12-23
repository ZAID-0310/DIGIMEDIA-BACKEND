<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class AddModalesDocs extends Command
{
    protected $signature = 'docs:add-modales';
    protected $description = 'Agregar documentación Swagger para endpoints de modales (leads del popup de servicios)';

    public function handle()
    {
        $jsonPath = storage_path('api-docs/api-docs.json');

        if (!File::exists($jsonPath)) {
            $this->error('Archivo api-docs.json no encontrado');
            return 1;
        }

        $json = json_decode(File::get($jsonPath), true);

        $ref = fn(string $name) => ['application/json' => ['schema' => ['$ref' => "#/components/schemas/$name"]]];
        $idParam = fn(string $desc) => ['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer'], 'description' => $desc];

        $schemas = [
            'ModalCreateRequest' => [
                'type' => 'object',
                'title' => 'Modal Create Request',
                'required' => ['nombre', 'telefono', 'correo', 'id_servicio', 'captcha_token'],
                'properties' => [
                    'nombre' => ['type' => 'string', 'example' => 'Juan Pérez', 'maxLength' => 100],
                    'telefono' => ['type' => 'string', 'example' => '987654321', 'pattern' => '^9\\d{8}$', 'description' => 'Celular peruano de 9 dígitos que empieza con 9, sin prefijo +51 (el backend agrega el 51)'],
                    'captcha_token' => ['type' => 'string', 'description' => 'Token de Cloudflare Turnstile generado por el widget del popup'],
                    'correo' => ['type' => 'string', 'format' => 'email', 'example' => 'juan@example.com', 'maxLength' => 200],
                    'id_servicio' => ['type' => 'integer', 'example' => 1, 'description' => 'Debe existir en servicios'],
                    'id_subservicio' => ['type' => 'integer', 'nullable' => true, 'example' => null, 'description' => 'Opcional. Debe existir en subservicios'],
                ]
            ],
            'ModalUpdateRequest' => [
                'type' => 'object',
                'title' => 'Modal Update Request',
                'required' => ['estado'],
                'properties' => [
                    'estado' => ['type' => 'boolean', 'example' => true, 'description' => 'true = Activo, false = Inactivo'],
                ]
            ],
            'ModalReportErrorRequest' => [
                'type' => 'object',
                'title' => 'Modal Report Error Request',
                'required' => ['error'],
                'properties' => [
                    'error' => ['type' => 'string', 'maxLength' => 500, 'example' => 'El correo rebotó'],
                ]
            ],
            'ModalWatEstadoRequest' => [
                'type' => 'object',
                'title' => 'Modal WhatsApp Estado Request',
                'required' => ['estado'],
                'properties' => [
                    'estado' => ['type' => 'integer', 'enum' => [0, 1], 'example' => 1, 'description' => '1 = enviado, 0 = no enviado (guarda el motivo en error)'],
                    'error' => ['type' => 'string', 'nullable' => true, 'maxLength' => 500, 'example' => 'Número sin WhatsApp'],
                ]
            ],
            'ModalResponse' => [
                'type' => 'object',
                'title' => 'Modal Response',
                'properties' => [
                    'id_modalservicio' => ['type' => 'integer', 'example' => 1],
                    'nombre' => ['type' => 'string', 'example' => 'Juan Pérez'],
                    'telefono' => ['type' => 'string', 'example' => '987654321'],
                    'correo' => ['type' => 'string', 'example' => 'juan@example.com'],
                    'id_servicio' => ['type' => 'integer', 'example' => 1],
                    'id_subservicio' => ['type' => 'integer', 'nullable' => true, 'example' => null],
                    'estado' => ['type' => 'boolean', 'example' => true],
                    'servicio' => ['type' => 'object', 'description' => 'Solo en listado y detalle', 'properties' => [
                        'id_servicio' => ['type' => 'integer'], 'nombre' => ['type' => 'string'],
                    ]],
                    'subservicio' => ['type' => 'object', 'description' => 'Solo en listado y detalle', 'properties' => [
                        'id_subservicio' => ['type' => 'integer'], 'nombre' => ['type' => 'string'],
                    ]],
                ]
            ],
            'ModalListResponse' => [
                'type' => 'object',
                'title' => 'Modal List Response',
                'properties' => [
                    'data' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/ModalResponse']],
                    'current_page' => ['type' => 'integer', 'example' => 1],
                    'last_page' => ['type' => 'integer', 'example' => 5],
                    'per_page' => ['type' => 'integer', 'example' => 15],
                    'total' => ['type' => 'integer', 'example' => 70],
                ]
            ],
            'ModalMensajeResponse' => [
                'type' => 'object',
                'title' => 'Modal Mensaje Response (correo o WhatsApp)',
                'properties' => [
                    'estado' => ['type' => 'integer', 'enum' => [0, 1], 'example' => 1],
                    'error' => ['type' => 'string', 'example' => ''],
                    'id_modalservicio' => ['type' => 'integer', 'example' => 1],
                    'number_message' => ['type' => 'integer', 'enum' => [1, 2, 3], 'example' => 1, 'description' => 'Posición en la secuencia de seguimiento'],
                    'fecha' => ['type' => 'string', 'format' => 'date-time'],
                ]
            ],
            'ModalSendModalesResponse' => [
                'type' => 'object',
                'title' => 'Modal Send Modales Response',
                'properties' => [
                    'mails' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/ModalMensajeResponse']],
                    'wats' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/ModalMensajeResponse']],
                    'status' => ['type' => 'integer', 'example' => 200],
                ]
            ],
        ];

        foreach ($schemas as $name => $schema) {
            if (!isset($json['components']['schemas'][$name])) {
                $json['components']['schemas'][$name] = $schema;
                $this->line("✓ Schema agregado: $name");
            }
        }

        $sec = [['sanctum' => []]];
        $errAuth = ['401' => ['description' => 'No autenticado'], '403' => ['description' => 'Sin permiso']];

        $endpoints = [
            '/modales' => [
                'post' => [
                    'operationId' => 'createModal',
                    'tags' => ['Modales'],
                    'summary' => 'Registrar lead desde el popup de servicios',
                    'description' => "Endpoint PÚBLICO (sin login, a propósito: lo usa el formulario del sitio web), protegido con Cloudflare Turnstile: sin captcha_token válido responde 422. Límite: 5 peticiones por minuto por IP.\n\n"
                        . "Flujo: guarda el lead (modalservicios) y crea 3 registros de correo (modal_emails) y 3 de WhatsApp (modal_wats) con number_message 1, 2 y 3. "
                        . "Luego encola los envíos: mensaje 1 inmediato, mensaje 2 a los 30 minutos y mensaje 3 a la hora. "
                        . "Los correos usan SendCustomEmailJob y los WhatsApp SendWhatsAppJob, que llama al servicio DIGIMEDIA-WHATSAPP con X-API-Key. "
                        . "Todo se guarda en una transacción: si falla, no queda nada. Requiere un worker de colas activo.",
                    'requestBody' => ['required' => true, 'content' => $ref('ModalCreateRequest')],
                    'responses' => [
                        '201' => ['description' => 'Modal guardado exitosamente'],
                        '400' => ['description' => 'Error de validación'],
                        '422' => ['description' => 'Falta captcha_token o la verificación de Turnstile falló'],
                        '429' => ['description' => 'Demasiadas peticiones'],
                        '500' => ['description' => 'Error del servidor'],
                    ],
                ],
                'get' => [
                    'operationId' => 'listModales',
                    'tags' => ['Modales'],
                    'summary' => 'Listar leads de modales',
                    'description' => 'Lista paginada (15 por página). Requiere permiso ver-modales.',
                    'security' => $sec,
                    'parameters' => [
                        ['name' => 'search', 'in' => 'query', 'schema' => ['type' => 'string'], 'description' => 'Texto a buscar'],
                        ['name' => 'page', 'in' => 'query', 'schema' => ['type' => 'integer', 'default' => 1]],
                    ],
                    'responses' => ['200' => ['description' => 'Lista de modales', 'content' => $ref('ModalListResponse')]] + $errAuth + ['500' => ['description' => 'Error del servidor']],
                ],
            ],
            '/modales/{id}' => [
                'get' => [
                    'operationId' => 'getModal',
                    'tags' => ['Modales'],
                    'summary' => 'Obtener un lead',
                    'description' => 'Devuelve el lead con su servicio y subservicio. Requiere permiso ver-modales.',
                    'security' => $sec,
                    'parameters' => [$idParam('ID del modal (id_modalservicio)')],
                    'responses' => ['200' => ['description' => 'Detalle del modal', 'content' => $ref('ModalResponse')]] + $errAuth + ['404' => ['description' => 'Modal no encontrado']],
                ],
                'put' => [
                    'operationId' => 'updateModal',
                    'tags' => ['Modales'],
                    'summary' => 'Cambiar estado del lead',
                    'description' => 'Solo permite cambiar estado (Activo/Inactivo). Requiere permiso editar-modales.',
                    'security' => $sec,
                    'parameters' => [$idParam('ID del modal')],
                    'requestBody' => ['required' => true, 'content' => $ref('ModalUpdateRequest')],
                    'responses' => ['200' => ['description' => 'Estado actualizado']] + $errAuth + ['404' => ['description' => 'Modal no encontrado'], '422' => ['description' => 'Error de validación']],
                ],
                'delete' => [
                    'operationId' => 'deleteModal',
                    'tags' => ['Modales'],
                    'summary' => 'Eliminar lead',
                    'description' => 'Elimina el lead junto con sus 3 correos y 3 WhatsApp, en una transacción. Requiere permiso eliminar-modales.',
                    'security' => $sec,
                    'parameters' => [$idParam('ID del modal')],
                    'responses' => ['200' => ['description' => 'Modal eliminado exitosamente']] + $errAuth + ['404' => ['description' => 'Modal no encontrado']],
                ],
            ],
            '/modales/modals_emails_wats/{id}' => [
                'get' => [
                    'operationId' => 'getModalMensajes',
                    'tags' => ['Modales'],
                    'summary' => 'Ver el seguimiento (correos y WhatsApp) de un lead',
                    'description' => 'Devuelve los 3 correos y 3 WhatsApp del lead con su estado. Requiere permiso ver-modales.',
                    'security' => $sec,
                    'parameters' => [$idParam('ID del modal')],
                    'responses' => ['200' => ['description' => 'Mensajes del lead', 'content' => $ref('ModalSendModalesResponse')]] + $errAuth + ['404' => ['description' => 'Modal no encontrado']],
                ],
            ],
            '/modales/send_mail/{id}' => [
                'get' => [
                    'operationId' => 'sendModalMail',
                    'tags' => ['Modales'],
                    'summary' => 'Reenviar manualmente un correo del seguimiento',
                    'description' => 'El {id} es el id del registro de correo (modal_emails), no del lead. Requiere permiso enviar-mensajes. Límite: 10 por minuto.',
                    'security' => $sec,
                    'parameters' => [$idParam('ID del correo (id_modal_email)')],
                    'responses' => ['200' => ['description' => 'Correo enviado', 'content' => $ref('ModalMensajeResponse')]] + $errAuth + ['404' => ['description' => 'Mensaje no encontrado'], '500' => ['description' => 'Error al enviar el correo']],
                ],
            ],
            '/modales/reportar_error/{id}' => [
                'put' => [
                    'operationId' => 'reportModalMailError',
                    'tags' => ['Modales'],
                    'summary' => 'Marcar un correo con error',
                    'description' => 'El {id} es el id del registro de correo. Deja estado 1 y guarda el texto del error. Requiere permiso enviar-mensajes.',
                    'security' => $sec,
                    'parameters' => [$idParam('ID del correo (id_modal_email)')],
                    'requestBody' => ['required' => true, 'content' => $ref('ModalReportErrorRequest')],
                    'responses' => ['200' => ['description' => 'Error reportado exitosamente']] + $errAuth + ['404' => ['description' => 'Mensaje no encontrado'], '422' => ['description' => 'Error de validación']],
                ],
            ],
            '/modales/estado_wat/{id}' => [
                'put' => [
                    'operationId' => 'changeModalWatEstado',
                    'tags' => ['Modales'],
                    'summary' => 'Cambiar estado de un WhatsApp del seguimiento',
                    'description' => 'El {id} es el id del registro de WhatsApp (modal_wats). estado 1 = enviado; estado 0 = no enviado, con el motivo en error. Requiere permiso enviar-mensajes.',
                    'security' => $sec,
                    'parameters' => [$idParam('ID del WhatsApp (id_modal_wat)')],
                    'requestBody' => ['required' => true, 'content' => $ref('ModalWatEstadoRequest')],
                    'responses' => ['200' => ['description' => 'Estado actualizado', 'content' => $ref('ModalMensajeResponse')]] + $errAuth + ['404' => ['description' => 'Mensaje no encontrado'], '422' => ['description' => 'Error de validación']],
                ],
            ],
            '/modales/send_wat/{id}' => [
                'get' => [
                    'operationId' => 'sendModalWat',
                    'tags' => ['Modales'],
                    'summary' => 'Obtener la URL de WhatsApp Web con el mensaje prellenado',
                    'description' => 'Devuelve {url} con https://wa.me/51{telefono}?text=... según servicio y number_message; el dashboard la abre en otra pestaña. '
                        . 'El {id} es el id del registro de WhatsApp. Requiere permiso enviar-mensajes.',
                    'security' => $sec,
                    'parameters' => [$idParam('ID del WhatsApp (id_modal_wat)')],
                    'responses' => ['200' => ['description' => 'URL de WhatsApp', 'content' => ['application/json' => ['schema' => ['type' => 'object', 'properties' => ['url' => ['type' => 'string', 'format' => 'uri']]]]]]] + $errAuth + ['404' => ['description' => 'Mensaje no encontrado'], '500' => ['description' => 'Configuración de mensaje inválida']],
                ],
            ],
        ];

        foreach ($endpoints as $path => $methods) {
            foreach ($methods as $method => $operation) {
                if (!isset($json['paths'][$path][$method])) {
                    $json['paths'][$path][$method] = $operation;
                    $this->line("✓ Endpoint agregado: $method $path");
                }
            }
        }

        File::put($jsonPath, json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->info('✅ Documentación de Modales actualizada exitosamente');

        return 0;
    }
}
