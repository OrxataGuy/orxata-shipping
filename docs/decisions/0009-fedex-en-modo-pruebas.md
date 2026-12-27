# 9. FedEx, de momento solo en modo pruebas

**Contexto.** El autor no tiene contrato con ningún transportista, y crear un envío real cuesta dinero. Se buscó quién deja probar su API sin ser cliente. Correos, Correos Express, SEUR, GLS, MRW y DHL Express solo dan acceso de pruebas a clientes o a quien lo solicita. FedEx tiene un portal donde uno mismo crea un proyecto y obtiene claves de prueba.

**Elección.**
- **Solo se conecta al entorno de pruebas de FedEx**, con su dirección fija en el código. Se descartó un interruptor entre pruebas y producción: un error al pulsarlo costaría dinero, y nadie ha probado todavía el modo real.
- **Es otro transportista del catálogo**, `fedex-test`, marcado como «no probado». Así sus envíos nunca se mezclarán con los del FedEx real.
- **Pide dos parejas de claves.** FedEx no deja que el seguimiento comparta proyecto con el resto de sus API.
- **Un bulto y dentro de España.** Con varios bultos la etiqueta llega de otra manera, y fuera de España cambian los servicios y puede hacer falta aduana.
- **Los tests usan un FedEx de mentira** (`tests/Support/FakeFedex.php`) hecho a partir de su documentación. Pasa los mismos tests que los demás transportistas y nunca se llama al de verdad.

**Consecuencias.**
- El entorno de pruebas contesta con ejemplos fijos: el precio, la etiqueta y el seguimiento tienen el formato real, pero no son los del envío. La pantalla para activarlo lo avisa. Sirve para probar la conexión, no para enviar.
- Repite números de seguimiento, así que la base de datos solo exige que sean únicos en los demás transportistas.
- FedEx solo da la etiqueta al crear el envío. Si esa respuesta se pierde, el envío se recupera, pero sin etiqueta.
- El número de cuenta no se puede comprobar al activarlo. Si está mal, lo dirá FedEx al crear el primer envío.

**Antes de activar el modo real** hay que probar con una cuenta de verdad cuánto tarda FedEx en encontrar un envío por nuestra referencia. Ahora, si a los 5 minutos no lo encuentra, el envío se da por fallido, y se busca solo en los últimos 30 días. Con dinero de por medio, equivocarse ahí haría pagar un envío que la app da por perdido.
