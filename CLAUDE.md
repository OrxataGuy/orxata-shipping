# Orxata Shipping

Plataforma que reúne varios transportistas en un panel y una API. Es la infraestructura de en medio: cada usuario pone las credenciales de su contrato con cada transportista y la app las usa para sus gestiones. Producción: `https://shipping.orxataguy.com`. Es un proyecto de portfolio: prima la claridad sobre la cantidad de funciones.

## Stack

Laravel, Fortify, Sanctum, Vue 3, Inertia, TypeScript, Tailwind, PostgreSQL (Neon), Cloudflare R2 y Vercel con Docker y FrankenPHP.

## Comandos

- Primera vez: `composer setup`
- Arrancar servicios: `docker compose up -d`
- Desarrollo: `composer run dev`
- Tests: `php artisan test`
- Un test: `php artisan test --filter=Nombre`
- Análisis de PHP: `vendor/bin/phpstan analyse`
- Formato de PHP: `vendor/bin/pint`
- Frontend: `npm run lint`, `npm run format`, `npm run type-check` y `npm run build`
- Todas las comprobaciones, como en GitHub Actions: `composer check`

## Antes de cada cambio

1. Lee el código relacionado y sigue los patrones que ya existen.
2. Si el cambio afecta a varios módulos, al modelo de datos, a la seguridad o a la API, propón un plan breve y espera confirmación.
3. Si la petición es ambigua y equivocarse sale caro, pregunta. Si no, elige lo más sencillo y dilo.
4. Haz solo lo pedido. Si ves otra mejora, menciónala sin aplicarla.

## Un cambio está terminado cuando

- Tiene tests del caso normal, de los errores y de los permisos.
- Pasan los tests, PHPStan, Pint, ESLint, la comprobación de tipos y la compilación.
- Están al día `openapi.yaml`, los ejemplos de "Conecta tu web", `.env.example` y la documentación, si les afecta.
- Has dicho qué has comprobado y qué no. Nunca digas que algo funciona sin haberlo ejecutado.

No borres, omitas ni debilites un test para que pase. Un error corregido lleva un test que lo reproduce.

## Arquitectura

- Controladores finos: validar, autorizar, llamar a una acción y responder.
- La lógica de negocio vive en `app/Actions`. El panel y la API usan **las mismas acciones**.
- Los transportistas viven en `app/Carriers` y solo se accede a ellos por `CarrierAdapter`. Fuera de esa carpeta no se pregunta qué transportista es.
- Los cambios de estado de un envío pasan por un único punto, que valida la transición y registra el evento.
- El dinero se guarda en céntimos enteros. Las fechas, en UTC.
- No crees abstracciones para un solo uso ni para necesidades futuras.
- Vue con Composition API y `<script setup lang="ts">`. Sin `any`. Los textos van en los archivos de traducción.
- Código y commits en inglés. Interfaz y documentación en castellano.

## Seguridad: no negociable

- Todo recurso con dueño tiene Policy y un test con un segundo usuario. Un recurso ajeno devuelve 404.
- Toda ruta de la API comprueba permiso **y** transportista de la clave, también en los listados.
- Las claves de nuestra API se guardan como hash y se muestran una vez.
- Las credenciales de los transportistas se guardan cifradas. Su dueño puede verlas confirmando la contraseña. No salen en logs, errores, listados ni en la API. Nunca digas que no podemos leerlas: el servidor las descifra para usarlas.
- Nunca escribas secretos en el código, los logs, los tests, los commits o el chat. No leas ni muestres `.env`.
- Entrada validada con Form Requests. Nada de `$request->all()` ni de SQL con datos concatenados.
- No uses `v-html` con datos de usuarios.
- No relajes la CSP, el CSRF, los límites de peticiones, el 2FA ni las cookies para resolver un error. Explica el problema y pregunta.
- La cookie de sesión no se comparte con otros subdominios: `SESSION_DOMAIN` va vacío.

## Límites de la infraestructura

- El disco de producción es temporal: los archivos van a R2.
- No hay workers ni planificador. Las tareas programadas usan Vercel Cron con un secreto.
- La app usa la conexión con pooler de Neon y las migraciones, la directa. Las dos salen de `DB_URL`.
- Publica GitHub Actions: tests, migraciones y aviso a Vercel. Con `DEPLOY_ENABLED` activado, un `push` a `main` publica (`docs/DEPLOY.md`).
- Sin `config:cache` ni `optimize` al construir la imagen.
- Todo debe caber en los planes gratuitos. Avisa antes de añadir algo que pueda costar dinero.
- El plan gratuito de Vercel es para uso no comercial: no añadas anuncios ni pagos sin avisar de que hay que cambiar de plan.

## Base de datos

- No edites una migración que ya esté en `main`: crea otra.
- Las migraciones deben ser compatibles con la versión publicada. Para renombrar o borrar una columna: añadir, migrar datos, cambiar el código y borrar en otro despliegue.
- No ejecutes `migrate:fresh`, `db:wipe` ni nada destructivo fuera del entorno local.
- Evita consultas N+1 y pagina todos los listados.

## API

- No rompas `/api/v1`. Añadir campos opcionales es válido; quitar, renombrar o cambiar su significado exige una versión nueva.
- Errores siempre en `application/problem+json`.

## Transportistas

- Reales: FedEx, Correos y Correos Express. Después, SEUR y DHL, y GLS si se puede. Se usa solo su nombre, sin logotipos, y con un aviso visible de que no hay relación con esas empresas.
- Ficticios: Garbí Express y Llevant Cargo, solo para la demo y los tests. El usuario de la demo no puede guardar credenciales reales.
- Crear un envío real puede costar dinero al usuario. Si el transportista no responde, el envío queda sin confirmar y no se reintenta a ciegas.
- Los tests y GitHub Actions nunca llaman a un transportista real.
- No digas que un transportista real funciona hasta haberlo probado con credenciales. Mientras tanto, márcalo como no probado.

### Añadir un transportista

1. Lee su documentación oficial. Crea su adaptador en `app/Carriers`, con los campos de sus credenciales, y regístralo.
2. Pásale los tests comunes de `CarrierAdapter` y añade los de sus particularidades.
3. Añádelo al catálogo y comprueba que sale en el panel, las claves y "Conecta tu web".

## Pide permiso antes de

- Añadir una dependencia o un servicio externo. Explica por qué no basta con lo que hay.
- Desplegar, tocar producción, hacer `push` o reescribir el historial de git.
- Borrar datos o archivos que no hayas creado en la tarea.
- Actualizar una versión mayor.

## Git

- Una rama por cambio y commits pequeños con Conventional Commits.
- No hagas commit si fallan las comprobaciones.

## Decisiones

El autor tiene que poder defender este código en una entrevista. Cuando tomes una decisión técnica relevante:

- Guárdala en `docs/decisions/` en menos de una página: contexto, opciones, elección y consecuencias.
- Al terminar, explica en dos o tres frases qué has elegido y qué has descartado.

No inventes métricas, usuarios, clientes ni testimonios en la web, el README o los datos de ejemplo.

## Siguientes iteraciones

1. Gráficas en el resumen
2. Webhooks firmados para los cambios de estado, sin depender de un worker permanente
3. Interfaz en valenciano y en inglés
4. Comparador de precios entre transportistas
5. Importación de envíos por CSV

No empieces ninguna sin que se pida.
