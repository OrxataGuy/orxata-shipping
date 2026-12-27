# 7. Etiquetas: quién las hace y dónde se guardan

**Contexto.** Hay que pegar una etiqueta en cada bulto. Un transportista real da su propio PDF, y algunos solo lo dan una vez, al crear el envío. Los ficticios no tienen a nadie que lo haga. La etiqueta lleva nombre, dirección y teléfono.

**Elección.**
- **El PDF lo da el adaptador**, no una pantalla nuestra. Se descartó dibujar una etiqueta propia para todos: la de un transportista real lleva códigos que solo él puede generar.
- **Se guarda la primera vez** en un almacenamiento privado (el disco en local, Cloudflare R2 en producción). Así se puede volver a imprimir aunque el transportista solo la dé una vez o el usuario lo haya desactivado. Se descartó guardarla en la base de datos, que en el plan gratuito es pequeña.
- **La descarga pasa siempre por Laravel**, que comprueba de quién es el envío. Se descartaron los enlaces firmados de R2: funcionan para cualquiera que los tenga hasta que caducan.
- **La de los transportistas ficticios se hace con Dompdf** a partir de una plantilla, en 10 × 15 cm. Se descartó abrir un navegador en el servidor para hacer el PDF, porque pesa cientos de megas. El código de barras es Code 39, que son unas pocas líneas, y así no hace falta otra dependencia.

**Consecuencias.**
- Si falla el almacenamiento, el envío no se pierde: la etiqueta se entrega igual y se vuelve a pedir la próxima vez. Con un transportista que solo la da una vez, sí se perdería.
- Al borrar la cuenta se borran también sus etiquetas.
- Un envío cancelado o sin confirmar no tiene etiqueta.
