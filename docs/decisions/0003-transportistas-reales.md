# 3. Transportistas reales con las credenciales de cada usuario

**Contexto.** El primer planteamiento usaba solo transportistas inventados. Eso enseña el diseño, pero la app no sirve para enviar nada. Los transportistas españoles no dan una clave única: cada uno pide contrato y sus propios datos (usuario, contraseña, código de cliente, número de cuenta…).

**Opciones.**
- Seguir solo con transportistas inventados: fácil de probar, sin utilidad real.
- Tener nosotros los contratos y revender envíos: obliga a cobrar y a facturar. No cabe en un proyecto gratuito.
- Usar un agregador, como Packlink o Sendcloud: una sola clave, pero la integración interesante la hacen ellos.
- Que cada usuario ponga las credenciales de su contrato y la app haga de intermediaria.

**Elección.** La última. Primero FedEx, Correos y Correos Express. Después SEUR y DHL, y GLS si se puede. Garbí y Llevant se quedan para la demo y los tests, porque quien visita la demo no tiene contrato con nadie.

**Consecuencias.**
- Cada adaptador declara qué credenciales necesita y cómo se comprueban.
- Las credenciales se guardan cifradas con la clave de la aplicación. Protege si se filtra la base de datos, pero no frente a quien tenga también esa clave: el servidor tiene que poder leerlas para usarlas. La página de privacidad lo dice así.
- Un envío real cuesta dinero, así que no se reintenta a ciegas si no hay respuesta.
- El autor no tiene contratos. Lo que no se haya probado con credenciales aparece como no probado, en la app y en el README.
