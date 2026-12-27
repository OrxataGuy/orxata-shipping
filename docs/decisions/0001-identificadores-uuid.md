# 1. UUID v7 como identificador

**Contexto.** Los identificadores salen en direcciones web y en la API. También el del usuario, que viaja en el enlace para verificar el correo. Con números correlativos, cualquiera sabría cuántos usuarios y envíos hay y podría probar con los siguientes.

**Opciones.**
- Número interno y un UUID público aparte: dos identificadores por fila que hay que traducir en cada consulta.
- ULID: ordenado por fecha, pero PostgreSQL no tiene un tipo propio y lo guarda como texto de 26 caracteres.
- UUID v7: ordenado por fecha y con tipo propio en PostgreSQL, de 16 bytes.

**Elección.** UUID v7 como clave primaria, con el trait `HasUuids` de Laravel.

**Consecuencias.** Al ir ordenado, sirve también para paginar con cursor. Deja ver la fecha de creación de cada fila, que aquí no es un dato sensible. No sustituye a los permisos: un recurso ajeno devuelve 404 aunque se conozca su identificador.
