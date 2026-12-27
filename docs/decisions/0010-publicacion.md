# 10. Cómo se publica

**Contexto.** La app corre en Vercel dentro de un contenedor con PHP, y sus tablas están en Neon. Si se publica código que usa una tabla que aún no existe, la web falla. Y si varios contenedores arrancan a la vez, no pueden cambiar todos la base de datos.

**Elección.**
- **Publica GitHub Actions, en este orden:** tests, base de datos y aviso a Vercel. Se descartó que Vercel publique solo con cada cambio, porque lo haría sin esperar a los tests ni a las migraciones. También se descartó migrar al arrancar el contenedor.
- **No hay versiones de prueba por rama.** Necesitarían su propia base de datos y su propia clave: con las de producción, una rama a medias podría estropear datos reales.
- **Lo que no es secreto va en `Dockerfile.vercel`**, a la vista y con historial. En Vercel solo se ponen los secretos.
- **La dirección directa de Neon se deduce de la del pooler.** Antes eran dos variables más, fáciles de confundir.
- **El archivo se llama `Dockerfile.vercel`** porque, con otro nombre, Vercel ve el `package.json` y toma el proyecto por uno de Vite, sin PHP.

**Consecuencias.**
- Entre la migración y la publicación pasan unos minutos en los que el código antiguo usa las tablas nuevas. Por eso no se renombra ni se borra una columna en un solo paso.
- Volver a la versión anterior desde Vercel no deshace los cambios de la base de datos.
- Vercel tiene los contenedores en fase beta.
- La imagen se ha probado en local con un pooler y HTTPS delante. Neon, R2, Gmail y la IP real del visitante solo se pueden comprobar con la app publicada.
