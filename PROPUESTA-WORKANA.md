# Propuesta — Desarrollador Backend / Integraciones

> Texto para enviar en la postulación de Workana. Reemplazá lo que está
> entre [corchetes] con tus datos reales antes de enviar.

---

## Versión corta (recomendada para el mensaje de Workana)

Hola, [nombre del cliente]:

Leí el proyecto con atención y es exactamente el tipo de trabajo que hago:
integraciones entre sistemas de gestión, APIs REST, webhooks y automatizaciones.

Para que no se queden con palabras, **armé una demo funcional específica para
este proyecto**. Es un backend en PHP que implementa los puntos que mencionan:

- Conector con un ERP externo e **importación de Clientes, Ventas, Stock y
  Presupuestos** (con mapeo de campos y deduplicación).
- Exportación de datos hacia el sistema externo.
- **Sincronización de estados de presupuestos**: al aprobar un presupuesto se
  genera la venta, se descuenta el stock, se notifica al cliente y se disparan
  los webhooks, todo encadenado y automático.
- **Endpoints REST** y **webhooks** entrantes/salientes (firmados con HMAC).
- Integración de **mensajería tipo Botmaker** (mensajes y campañas de WhatsApp).
- Log de integraciones para debugging y auditoría.

Puedo mostrársela en una llamada y recorrer el código en vivo.

**Experiencia:** [X años] trabajando en integraciones reales entre plataformas.
[1-2 ejemplos concretos: ej. "integré un sistema de facturación con la API de
MercadoLibre" / "sincronicé stock entre un ERP y una tienda online"].

**Tecnologías:** PHP, APIs REST, JSON, MySQL/MariaDB, webhooks, cURL, Git;
manejo de debugging y análisis de integraciones complejas.

**Disponibilidad:** [ej. 25-30 hs semanales, puedo arrancar esta semana].

Me interesa mucho la idea de una relación a largo plazo con los desarrollos
que tienen planificados. Quedo atento para coordinar una llamada.

Saludos,
[Tu nombre]

---

## Puntos solicitados en el aviso (checklist)

| Lo que piden | Cómo lo cubre la propuesta |
|---|---|
| Experiencia concreta en integraciones/API | Párrafo "Experiencia" + la demo funcional |
| Ejemplos de proyectos similares | Completar con 1-2 casos reales propios |
| Tecnologías habituales | Párrafo "Tecnologías" |
| Disponibilidad aproximada | Párrafo "Disponibilidad" |

## Consejos para enviarla

- Adjuntá la demo: enviá el proyecto comprimido o subilo a un repositorio
  (GitHub/GitLab) y compartí el enlace. Mencioná que se ejecuta con un solo
  comando (`start.ps1`).
- Si podés, grabá un video corto (2-3 min) recorriendo el panel: aprobar un
  presupuesto y mostrar la cadena de automatización genera mucho impacto.
- Personalizá el saludo con el nombre real del cliente si figura.
- No copies y pegues: ajustá el tono a tu forma de escribir.
