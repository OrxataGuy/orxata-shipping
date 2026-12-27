# 2. Sin passkeys

**Contexto.** El kit de Laravel trae activado el acceso con passkeys. El proyecto exige que el segundo factor (2FA) no se pueda saltar.

**Opciones.**
- Dejarlas: es cómodo, pero quien entra con una passkey no pasa por el código del 2FA. Habría dos caminos de acceso que probar y explicar.
- Quitarlas y quedarse con contraseña y 2FA.

**Elección.** Quitarlas con el propio instalador del kit.

**Consecuencias.** Hay un solo camino de acceso, y los tests del 2FA lo cubren entero. Se pueden añadir más adelante, decidiendo antes cómo conviven con el 2FA.
