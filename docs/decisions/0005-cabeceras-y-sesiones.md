# 5. Política de contenido, sesiones e IP real

**Contexto.** La app guarda credenciales de transportistas. Un script ajeno en la página o una sesión robada darían acceso a ellas.

**Elección.**
- **CSP con un valor de un solo uso (nonce) por respuesta.** Se descartó permitir `unsafe-inline`, que es más cómodo pero deja ejecutar cualquier script que alguien consiga colar en la página.
- **Cookie con el prefijo `__Host-` cuando la web va por HTTPS.** El propio navegador impide compartirla con otros subdominios, aunque alguien rellene `SESSION_DOMAIN` por error.
- **Cambiar o recuperar la contraseña cierra las demás sesiones.** Si no, quien ya estuviera dentro seguiría dentro.
- **La IP y el HTTPS solo se leen de las cabeceras del proxy si `TRUSTED_PROXIES` lo dice.** En Vercel vale `*`, porque el contenedor solo recibe tráfico a través de su proxy. En cualquier otro sitio, vacío: si no, bastaría una cabecera falsa para saltarse los límites de intentos.
- **Sin renderizado en el servidor (SSR).** Necesitaría un proceso de Node junto a PHP.

**Consecuencias.**
- Una librería que añada estilos o scripts por su cuenta deja de funcionar hasta que reciba el nonce. Hay que mirar la consola del navegador al añadir una.
- Falta comprobar en Vercel, con la app publicada, que Laravel ve la IP real y HTTPS.
