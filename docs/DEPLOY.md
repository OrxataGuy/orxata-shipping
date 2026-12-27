# Publicar en Vercel

La primera vez son seis pasos. Después, cada cambio que llega a `main` se publica solo si pasan los tests.

**Los secretos se pegan directamente en las webs de Vercel y GitHub.** Nunca en el código, en el chat ni en el `.env` de tu ordenador.

## 1. Reúne los datos

| Dato | Dónde está |
| --- | --- |
| Dirección de la base de datos | Neon → tu proyecto → **Connect**, con **Connection pooling** activado. El servidor lleva `-pooler` en el nombre |
| Clave de la app | Ejecuta `php artisan key:generate --show` y copia lo que sale, con `base64:` incluido |
| Contraseña de Gmail | Cuenta de Google → **Seguridad** → **Contraseñas de aplicaciones**. No es la contraseña de la cuenta |
| Datos de R2 | Cloudflare → **R2** → el bucket (privado) y un token con permiso de lectura y escritura solo para él |

Guarda la clave de la app en tu gestor de contraseñas. **Si se pierde, las credenciales de los transportistas ya guardadas no se pueden recuperar.** No uses la misma que en tu ordenador.

## 2. Crea el proyecto en Vercel

1. **Add New → Project** y elige el repositorio `orxata-shipping`.
2. En **Framework Preset**, deja **Container**. No cambies nada más de la compilación.
3. En **Environment Variables**, añade estas, solo para **Production**:

| Variable | Valor |
| --- | --- |
| `APP_KEY` | La clave de la app |
| `DB_URL` | La dirección de Neon |
| `MAIL_USER` | La cuenta de Gmail |
| `MAIL_PASSWORD` | La contraseña de aplicación |
| `MAIL_SENDER` | La misma cuenta de Gmail |
| `R2_ACCOUNT_ID` | Identificador de la cuenta de Cloudflare |
| `R2_BUCKET` | Nombre del bucket |
| `R2_ACCESS_KEY_ID` | Del token de R2 |
| `R2_SECRET_ACCESS_KEY` | Del token de R2 |
| `CARRIERS_FICTIONAL` | `true`, si quieres que salgan Garbí Express y Llevant Cargo |

4. Pulsa **Deploy**. La web dará error al abrirla, porque la base de datos aún no tiene tablas. Es normal.

El resto de la configuración no es secreta y ya está en `Dockerfile.vercel`.

## 3. Crea el aviso para publicar

En Vercel: **Settings → Git → Deploy Hooks**. Nombre `github`, rama `main`. Copia la dirección que te da: quien la tenga puede publicar, así que trátala como una contraseña.

## 4. Configura GitHub

En el repositorio: **Settings → Secrets and variables → Actions**.

- En **Secrets**, crea `DB_URL` (la misma dirección de Neon) y `VERCEL_DEPLOY_HOOK` (la del paso 3).
- En **Variables**, crea `DEPLOY_ENABLED` con el valor `true`.

## 5. Publica

En GitHub: **Actions → tests and deploy → Run workflow**, en la rama `main`. Pasa los tests, crea las tablas en Neon y avisa a Vercel.

## 6. Pon el dominio

En Vercel: **Settings → Domains**, añade `shipping.orxataguy.com` y crea en tu proveedor de dominios el registro que te indique.

## Comprueba que funciona

1. `https://shipping.orxataguy.com/up` abre una página que dice «Application up».
2. Regístrate. Tiene que llegar el correo de confirmación. Mira también en spam.
3. Activa un transportista, crea un envío y descarga la etiqueta.
4. En Cloudflare, el PDF aparece en el bucket, dentro de `labels/`.
5. En Neon, en la tabla `sessions`, la columna `ip_address` tiene tu IP y no la misma para todo el mundo. De eso dependen los límites de intentos.

## Si algo falla

Los errores están en Vercel, en **Logs**.

| Qué ves | Causa probable |
| --- | --- |
| Error 500 en todas las páginas | Falta `APP_KEY` o `DB_URL`, o no se han creado las tablas (paso 5) |
| No llega el correo | `MAIL_PASSWORD` no es una contraseña de aplicación |
| La etiqueta se descarga, pero no está en R2 | Algún dato de R2 está mal, o el bucket se creó con jurisdicción de la UE, que usa otra dirección |
| Vercel compila con Vite | El preset no es **Container** |

Si cambias una variable en Vercel, hay que publicar otra vez para que se note.

**Volver atrás:** Vercel → **Deployments** → la versión anterior → **Instant Rollback**. No deshace los cambios de la base de datos.

## Probar la imagen en tu ordenador

```bash
docker build -f Dockerfile.vercel -t orxata-shipping .
```
