# 8. Proponer direcciones y contactos

**Contexto.** Escribir a mano una dirección completa es lento y un código postal equivocado hace que el paquete no llegue. Se quería proponer direcciones mientras se escribe y rellenar los datos de quien ya ha recibido un envío.

**Elección.**
- **Direcciones: CartoCiudad**, el buscador del Instituto Geográfico Nacional. Es oficial, gratuito y no pide clave. Se descartó Google Places, que exige tarjeta, y Photon (OpenStreetMap), que cubre más países pero en las pruebas acertó menos al buscar una calle con número y ciudad de España.
- **La consulta la hace nuestro servidor**, no el navegador. Así la web no tiene que abrir su política de seguridad (CSP) a otro dominio y el servicio no ve la IP del usuario.
- **Contactos: salen de los envíos del propio usuario.** Se descartó una agenda aparte: serían otra tabla y otra pantalla con los mismos datos.
- **Las dos búsquedas van por `POST`.** Con `GET`, lo que se escribe quedaría en la dirección de la página, y de ahí en los registros del servidor.

**Consecuencias.**
- Solo hay propuestas de direcciones en España. Las de Portugal y Francia se escriben a mano.
- Una calle larga tiene varios códigos postales: hasta que no se escribe el número, el código se queda vacío.
- Si CartoCiudad no responde, no hay propuestas, pero el formulario sigue funcionando.
- El texto de la dirección sale hacia CartoCiudad. Hay que contarlo en la página de privacidad.
- Se buscan contactos en los últimos 500 envíos. La comparación se hace en PHP para no tener en cuenta los acentos sin instalar una extensión en la base de datos; con muchos más envíos haría falta una agenda.
- PHP necesita una lista de certificados para conectar por HTTPS. En Windows no la trae configurada.
