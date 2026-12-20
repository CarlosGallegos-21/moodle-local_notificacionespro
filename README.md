# Notificaciones Pro para Moodle

[English guide](README.en.md) · [Descargar ZIP instalable](https://github.com/CarlosGallegos-21/moodle-local_notificacionespro/releases/download/v0.2.1-alpha/local_notificacionespro_2026121802.zip) · [Reportar un problema](https://github.com/CarlosGallegos-21/moodle-local_notificacionespro/issues)

**0.2.1 alfa · Moodle 5.0.4 · GPL v3 o posterior**  
Carlos Antonio Gallegos García

Cada estudiante puede ver qué actividades tiene pendientes, abrirlas desde el aviso o elegir cuándo quiere volver a verlo. El equipo docente puede consultar el progreso del curso y simular los recordatorios antes de enviarlos.

![Ventana del estudiante con acceso directo a la actividad pendiente](docs/desktop.png)

## Desde el día de la matrícula

Con **0 días de espera**, los avisos pueden aparecer en el primer ingreso si el curso ya empezó y hay actividades accesibles pendientes. Los envíos por correo respetan el horario programado. Al actualizar, la espera general de un día pasa a cero. Los ajustes específicos de cada curso se conservan.

## Recordarme más tarde

En el móvil, el estudiante puede elegir entre 15 minutos, 1 hora, 3 horas y 24 horas. El aplazamiento solo afecta a la ventana.

![Opciones de aplazamiento en pantalla móvil](docs/mobile.png)

## Seguimiento del curso

El panel reúne pendientes, atrasos y progreso. Usa **Simular recordatorios** para comprobar los resultados en un curso de prueba.

![Panel con datos de demostración](docs/admin.png)

## Instalación rápida

Descarga el ZIP instalable de la versión publicada. Para instalar con Git, clona el repositorio en `local/notificacionespro` dentro de la raíz web de Moodle. Haz una copia de seguridad antes de actualizar y completa la instalación desde Administración del sitio.
## Uso

Instala el ZIP como complemento local en Administración del sitio → Extensiones. No necesita otros plugins de terceros. El modo simulación está activo desde la instalación. Si Moodle bloquea los correos con noemailever, el plugin bloquea todos los envíos salientes. La ventana del estudiante se mantiene disponible.

En Administración del sitio → Extensiones → Extensiones locales → Notificaciones Pro abre la configuración general. Selecciona un curso en Ámbito y pulsa Abrir para ver Seguimiento, Configuración e Historial. El docente editor también puede acceder desde la navegación del curso si dispone del permiso local/notificacionespro:manage. El informe completo exige acceso a todos los grupos cuando el curso está en grupos separados.

1. Activa la finalización en el curso y configura las condiciones de cada actividad. La selección manual permite elegir un subconjunto de las actividades con finalización y página propia. Sin condiciones no se puede determinar de forma fiable si el estudiante terminó.
2. Configura los días de espera desde la fecha más reciente entre el inicio del curso y la matrícula activa. Elige cero para ver avisos de inmediato. Elige días y hora de los mensajes diarios según la zona horaria del sitio. El envío se programa desde esa hora hasta el fin de ese día. Los horarios locales del curso se heredan hasta guardar una configuración propia. Una vez guardada es una copia que puedes restablecer. Los canales deshabilitados globalmente permanecen bloqueados.
3. Elige un correo diario consolidado o por curso. El resumen consolidado usa los textos de los cursos incluidos, separados en un único mensaje. Los demás canales se procesan por curso. La opción integrada de campanita y móvil crea un único mensaje de Moodle. Los usuarios pueden cambiar sus preferencias en Moodle.
4. Configura la ventana en inicio de sesión, Área personal / Mis cursos y entrada al curso. La frecuencia es por alumno y curso. Los días de envío no restringen la ventana. El botón Probar ventana permite verla como administrador. Los estudiantes acceden al listado en /local/notificacionespro/pending.php. Las actividades ocultas, bloqueadas o finalizadas se omiten. Las evaluaciones con finalización de tipo reprobado se muestran como no aprobadas. El estado se recalcula al volver a la página.
5. La fecha mostrada proviene del vencimiento de la tarea o cierre del cuestionario, considerando extensiones y excepciones, o de la fecha prevista de finalización. La fecha prevista es orientativa. El porcentaje solo cuenta las actividades supervisadas visibles y accesibles. Un curso fuera de sus fechas o sin seguimiento no genera avisos.
6. Personaliza asunto, texto plano y resumen semanal con los botones de variables. El informe semanal agrega totales por curso para administradores y docentes con permisos de informes o gestión. El Excel incluye progreso y actividades por estudiante. El historial registra hasta 90 días y muestra los últimos 100 eventos. Los correos consolidados se consultan globalmente. Aceptado indica que la plataforma o el proveedor aceptó la operación, sin confirmar la lectura.
7. Simular recordatorios anticipa la ejecución diaria y semanal sin enviar, incluso antes de la hora prevista. Respeta la matrícula y los días de espera para los alumnos. La simulación por curso registra el correo del curso individualmente. Repetir una ejecución del mismo tipo y periodo omite duplicados. Los registros de prueba no impiden los envíos reales.

## Canales y requisitos

Mantén el modo simulación hasta probar cada canal en un entorno controlado. Para evitar que salgan mensajes al instalar en otro laboratorio, puedes agregar $CFG->local_notificacionespro_sandbox = true; en config.php antes de cargar lib/setup.php. No entregues credenciales a los usuarios ni las incluyas en el ZIP.

- Correo usa la configuración de correo saliente de Moodle. La campanita usa su sistema de mensajería.
- Móvil necesita el procesador Airnotifier, configuración del sitio y dispositivos registrados. Consulta https://docs.moodle.org/501/en/Mobile_app_notifications
- Telegram requiere un bot con la variable de entorno NP_TELEGRAM_TOKEN. El usuario debe abrir el chat y el administrador verificar su identificador de chat privado. Consulta https://core.telegram.org/bots/api#sendmessage
- WhatsApp utiliza Cloud API. Configura NP_WA_TOKEN, NP_WA_VERSION (versión válida de Graph con prefijo v), NP_WA_PHONE_ID, NP_WA_LANG, NP_WA_TEMPLATE y NP_WA_REPORT_TEMPLATE. Las plantillas aprobadas deben aceptar un parámetro de texto en el cuerpo. El texto se limita a 750 caracteres en WhatsApp y 3900 en Telegram. Consulta https://www.postman.com/meta/whatsapp-business-platform/request/o65u5m5/send-message-template-text
- Las variables de entorno deben estar disponibles para el proceso cron. En config.php registra únicamente contactos cuya identidad y consentimiento hayas comprobado. Ejemplo ficticio para el usuario Moodle 42 antes de cargar lib/setup.php

```php
$CFG->local_notificacionespro_contacts[42] = [
    'consent' => true,
    'telegram' => '123456789',
    'whatsapp' => '15550100123',
];
```

Elimina el canal no autorizado y retira el contacto al revocar el permiso o eliminar al usuario. La tabla externa de contactos no se elimina a través del plugin. Los textos pueden transmitir datos académicos a terceros. Revisa la política de tu institución y adapta el contenido. WhatsApp y otros proveedores pueden tener tarifas propias.

## Automatización

Configura el cron normal de Moodle en el servidor. La tarea local_notificacionespro\task\reminders se comprueba cada 15 minutos. En el laboratorio existe un proceso aparte que simula solo esta tarea mientras el servidor de prueba está en marcha. No copies ese proceso a producción.

## Estado

Probado en un laboratorio Moodle 5.0.4 con PHP 8.3 y MariaDB 10.11. Es una primera versión en español. Quedan pendientes las pruebas reales de proveedores, escalabilidad y otras versiones y bases de datos. Para Marketplace faltan la internacionalización completa en inglés, revisión de estándares, pruebas automatizadas y publicación. Este ZIP no ha sido aprobado por Moodle ni se ha desplegado en producción.


## Apariencia y recordatorios aplazados

Desde Notificaciones Pro → Toda la plataforma → Apariencia, el administrador puede subir un logo PNG o JPG de hasta 2 MB y 8 megapíxeles. PHP necesita GD para procesar imágenes. La imagen se reduce a un máximo de 420 × 120 píxeles, manteniendo la proporción. Elige encabezado, botón principal y color de progreso. Los cambios se muestran en vivo y se aplican a todos los cursos al pulsar Guardar apariencia.

El alumno puede aplazar la ventana 15 minutos, una hora, tres horas o 24 horas. Se guarda la fecha de reactivación en su cuenta de Moodle. Durante ese plazo no se muestra la ventana en otros cursos. Al vencer el tiempo se consultan otra vez los pendientes en la pestaña activa o al volver a la plataforma. Si no quedan pendientes, no se muestra el aviso. La acción no modifica la programación de correo ni de otros canales. Cerrar con la X mantiene la frecuencia normal.
0.2.1 — Espera predeterminada de 0 días desde la fecha más reciente entre matrícula e inicio del curso. La actualización cambia la espera global de 1 a 0 y conserva los ajustes por curso. Los envíos programados mantienen su horario y el modo de prueba.

