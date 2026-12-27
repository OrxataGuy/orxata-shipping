# 4. Registro y recuperación sin revelar quién tiene cuenta

**Contexto.** El registro de Fortify avisa si un email ya está en uso y la recuperación de contraseña dice si no lo encuentra. Con eso, cualquiera puede averiguar quién tiene cuenta. Además, Fortify no limita los intentos en ninguno de los dos.

**Opciones.**
- Dejar Fortify como viene y limitar los intentos. Es lo más corto, pero la información se sigue filtrando, solo que más despacio.
- Responder siempre lo mismo y contar la verdad por correo, que solo lee el dueño de la dirección.

**Elección.** La segunda.
- El registro es propio (`RegisterUser`). La pantalla siempre dice "revisa tu correo". Si la cuenta es nueva, llega el enlace para confirmarla; si ya existía, un aviso.
- La recuperación sigue siendo la de Fortify, con las respuestas cambiadas y un límite de intentos.
- Las dos tardan como mínimo 2,5 segundos. Enviar un correo lleva un rato, y una respuesta rápida delataría que no se ha enviado nada.
- Si el correo falla, se registra el error y la pantalla no cambia.

**Consecuencias.**
- Después de registrarse hay que iniciar sesión, porque entrar directamente también revelaría que la cuenta es nueva.
- Los envíos se hacen dentro de la petición, porque no hay workers. Si el servidor de correo tarda más de 2,5 segundos, la diferencia de tiempo vuelve a notarse.
- Queda un hueco conocido: al cambiar el email del perfil, el formulario sí dice si está en uso. Hace falta tener una cuenta y solo se permiten 10 cambios por hora.
