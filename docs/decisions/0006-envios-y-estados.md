# 6. Envíos: qué pasa cuando el transportista no responde

**Contexto.** Crear un envío real puede costar dinero al usuario. Si la respuesta del transportista se pierde por el camino, no sabemos si lo ha registrado o no. Además, no hay procesos en segundo plano que vayan preguntando por los estados.

**Elección.**
- **El envío se guarda antes de llamar al transportista, como «sin confirmar».** Si responde, pasa a «creado». Si lo rechaza, se borra. Si no responde, se queda así y el usuario puede preguntar qué ha pasado. Se descartó reintentar de forma automática, porque podría crear y cobrar el envío dos veces, y también guardarlo solo al final, porque un envío pagado podría no aparecer en la app.
- **El identificador del envío viaja al transportista como referencia.** Sirve para buscarlo después. Si pasados 5 minutos no lo tiene, el envío se marca como fallido.
- **Los estados se consultan cuando el usuario pulsa «Actualizar el estado».** Consultarlos solos exigiría un proceso permanente, que no cabe en el plan gratuito.
- **Un solo sitio cambia el estado** (`ChangeShipmentStatus`): bloquea la fila, comprueba que el cambio es válido y lo apunta en el historial. La base de datos impide modificar una línea del historial ya escrita.
- **Los transportistas ficticios tienen su propia tabla**, como si fuera su servidor. Así se puede perder una respuesta y comprobar que el envío se recupera.
- **Las páginas que guarda el navegador van cifradas** y al cerrar sesión se tira la clave. Sin esto, el botón «atrás» enseñaría direcciones o credenciales.

**Consecuencias.**
- El estado que se ve puede ir por detrás del real hasta que se actualiza.
- Un transportista real solo puede recuperar un envío «sin confirmar» si deja buscar por nuestra referencia. Hay que comprobarlo con cada uno.
