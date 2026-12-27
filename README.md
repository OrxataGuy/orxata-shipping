# Orxata Shipping

Un panel para gestionar envíos con varios transportistas desde el mismo sitio. Cada usuario pone las credenciales de su contrato con cada transportista, y la app las usa para pedir precio, crear el envío, sacar la etiqueta, pedir la recogida y seguir el paquete.

> **En construcción.** Funcionan las cuentas, los transportistas, los envíos y las etiquetas. Faltan la API pública y la demo, y todavía no está publicado en `shipping.orxataguy.com`. Es un proyecto de portfolio, sin relación con ninguna empresa de transporte.

![Lista de envíos con su transportista, su estado y su precio](docs/screenshots/envios.png)

## El problema

Cada transportista tiene su propia web, sus claves, sus formatos y sus nombres para los estados. Quien trabaja con dos o tres acaba copiando direcciones de una web a otra, y conectar una tienda obliga a programar la misma integración varias veces.

Orxata Shipping se pone en medio: por fuera siempre se trabaja igual, y por dentro un adaptador traduce lo que pide cada transportista.

## Qué hace

- **Cuentas** con verificación de correo, segundo factor (2FA) y límite de intentos.
- **Transportistas** que cada usuario activa con sus credenciales. Se comprueban antes de guardarlas y se guardan cifradas.
- **Envíos** con precio, recogida, cancelación, seguimiento e historial de estados.
- **Etiquetas** en PDF para pegar en el paquete.
- **Direcciones y contactos** que se proponen al escribir y rellenan el resto del formulario.

| Detalle de un envío | Direcciones propuestas |
| --- | --- |
| ![Detalle de un envío con sus datos, su historial y el botón de la etiqueta](docs/screenshots/envio.png) | ![Formulario de envío con direcciones propuestas al escribir la calle](docs/screenshots/direcciones.png) |

### Transportistas

| Transportista | Estado |
| --- | --- |
| Garbí Express y Llevant Cargo | Ficticios. Para la demo y los tests. |
| FedEx (pruebas) | Conectado solo a su entorno de pruebas, y **sin probar todavía con claves**. No crea envíos reales. |
| Correos, Correos Express, SEUR, DHL y GLS | Previstos. Solo dan acceso de pruebas a clientes o a quien lo solicita. |

## Arquitectura

```mermaid
flowchart LR
    navegador["Navegador<br>Vue + Inertia"] --> controladores["Controladores<br>validan y autorizan"]
    controladores --> acciones["Acciones<br>lógica de negocio"]
    api["API pública<br>(pendiente)"] -.-> acciones
    acciones --> estados["Cambio de estado<br>un único punto"]
    acciones --> adaptador["CarrierAdapter<br>la misma interfaz para todos"]
    acciones --> cartociudad["CartoCiudad<br>direcciones"]
    estados --> postgres[("PostgreSQL")]
    adaptador --> ficticios["Garbí y Llevant<br>ficticios"]
    adaptador --> fedex["FedEx<br>entorno de pruebas"]
    acciones --> archivos[("Etiquetas<br>disco o Cloudflare R2")]
```

- La lógica vive en `app/Actions`. El panel y la futura API usan las mismas acciones.
- Cada transportista es una carpeta de `app/Carriers`. El resto del código no sabe cuál está usando.
- Todos los adaptadores pasan **los mismos tests** (`tests/Feature/Carriers/CarrierAdapterTest.php`).

**Stack:** Laravel 13, Fortify, Vue 3, Inertia, TypeScript, Tailwind y PostgreSQL. Tests con Pest, análisis con Larastan y comprobaciones en GitHub Actions.

## Decisiones técnicas

Cada una tiene su nota en [`docs/decisions`](docs/decisions), con el contexto y las consecuencias.

| Decisión | Qué se descartó |
| --- | --- |
| [Si el transportista no responde, el envío queda «sin confirmar»](docs/decisions/0006-envios-y-estados.md) y se busca después por nuestra referencia | Reintentar solo: podría crear y cobrar el envío dos veces |
| [Cada usuario usa sus propias credenciales](docs/decisions/0003-transportistas-reales.md) | Un agregador de envíos, o revender envíos con contratos propios |
| [FedEx solo en modo pruebas](docs/decisions/0009-fedex-en-modo-pruebas.md) | Un interruptor entre pruebas y producción |
| [La etiqueta la da el transportista y se guarda en privado](docs/decisions/0007-etiquetas.md) | Enlaces firmados, que funcionan para cualquiera que los tenga |
| [Las direcciones se buscan en CartoCiudad](docs/decisions/0008-direcciones-y-contactos.md) desde el servidor | Google Places y Photon |
| [El registro no revela quién tiene cuenta](docs/decisions/0004-registro-sin-revelar-emails.md) | El comportamiento de serie, que lo dice en pantalla |
| [CSP con nonce y cookie que no se comparte entre subdominios](docs/decisions/0005-cabeceras-y-sesiones.md) | `unsafe-inline` y renderizado en el servidor |
| [UUID v7 como identificador](docs/decisions/0001-identificadores-uuid.md) | Números correlativos y ULID |
| [Sin passkeys](docs/decisions/0002-sin-passkeys.md) | Dos caminos de acceso, uno de ellos sin 2FA |
| [Primero la base de datos y después el código](docs/decisions/0010-publicacion.md), y solo si pasan los tests | Que Vercel publique con cada cambio, o migrar al arrancar el servidor |

## Arrancarlo en local

Hace falta PHP 8.5 con las extensiones `pdo_pgsql`, `intl`, `zip`, `gd` y `fileinfo`, Composer, Node 24 y Docker.

```bash
composer setup      # dependencias, .env, base de datos y compilación
composer run dev    # http://localhost:8400
```

Los correos no salen a internet: se leen en <http://localhost:35080>. Regístrate, abre ahí el enlace de verificación y activa Garbí Express con una clave como `GARBI-1234`.

**En Windows**, PHP no trae la lista de certificados que necesita para conectarse por HTTPS, y sin ella no salen direcciones propuestas ni funciona FedEx. Si tienes Git instalado, añade esto a tu `php.ini`:

```ini
curl.cainfo = "C:/Program Files/Git/mingw64/etc/ssl/certs/ca-bundle.crt"
openssl.cafile = "C:/Program Files/Git/mingw64/etc/ssl/certs/ca-bundle.crt"
```

### Comprobaciones

```bash
php artisan test    # solo los tests
composer check      # todo, como en GitHub Actions
```

Los tests usan PostgreSQL, se niegan a arrancar si la base de datos no es la local de pruebas y nunca llaman a un servicio real.

Para publicarlo, sigue [`docs/DEPLOY.md`](docs/DEPLOY.md).

### Forzar errores del transportista

Con los transportistas ficticios, el código postal del destinatario decide qué falla:

| Código postal | Qué pasa |
| --- | --- |
| `99901` | El transportista no responde y no registra nada |
| `99902` | Registra el envío, pero su respuesta se pierde |
| `99903` | El paquete no se llega a entregar |

## Limitaciones conocidas

- Ningún transportista real se ha probado con credenciales.
- El entorno de pruebas de FedEx contesta con ejemplos fijos: el precio, la etiqueta y el seguimiento no son los del envío creado.
- El estado de un envío solo se actualiza al pulsar un botón. No hay procesos en segundo plano, porque el plan gratuito de Vercel no los permite.
- El servidor tiene que poder descifrar las credenciales de los transportistas para usarlas. El cifrado protege si se filtra la base de datos, pero no si se filtra también la clave de la aplicación.
- Las direcciones propuestas son solo de España.

## Uso de IA

El código se ha escrito con ayuda de Claude Code a partir de un encargo del autor, con reglas de arquitectura y seguridad que están en [`CLAUDE.md`](CLAUDE.md).

<!-- Huecos para el autor. No rellenar con nada inventado. -->

- **Qué delegué:** _pendiente de escribir por el autor._
- **Qué corregí y por qué:** _pendiente de escribir por el autor._
- **Qué decidí yo:** _pendiente de escribir por el autor._
