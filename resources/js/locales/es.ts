export default {
    common: {
        back: 'Volver',
        breadcrumb: 'Ruta de navegación',
        cancel: 'Cancelar',
        close: 'Cerrar',
        confirm: 'Confirmar',
        continue: 'Continuar',
        copied: 'Copiado',
        copy: 'Copiar',
        error: 'Algo ha fallado.',
        loading: 'Cargando',
        more: 'Más',
        save: 'Guardar',
        suggestions:
            '1 sugerencia. Usa las flechas para elegirla. | {n} sugerencias. Usa las flechas para elegir una.',
    },
    fields: {
        confirmPassword: 'Repite la contraseña',
        currentPassword: 'Contraseña actual',
        email: 'Email',
        emailPlaceholder: "nombre{'@'}ejemplo.com",
        hidePassword: 'Ocultar la contraseña',
        name: 'Nombre',
        namePlaceholder: 'Nombre y apellidos',
        newPassword: 'Contraseña nueva',
        password: 'Contraseña',
        passwordHint:
            'Al menos 12 caracteres. Comprobamos que no haya aparecido en filtraciones conocidas.',
        showPassword: 'Mostrar la contraseña',
    },
    nav: {
        carriers: 'Transportistas',
        dashboard: 'Resumen',
        home: 'Ir a la portada',
        logOut: 'Cerrar sesión',
        main: 'Panel',
        menu: 'Menú',
        menuDescription: 'Menú de navegación en el móvil.',
        settings: 'Ajustes',
        shipments: 'Envíos',
        toggleMenu: 'Abrir o cerrar el menú',
    },
    countries: {
        ES: 'España',
        PT: 'Portugal',
        FR: 'Francia',
    },
    address: {
        name: 'Nombre o empresa',
        contacts: 'Personas y empresas de tus envíos',
        street: 'Dirección',
        streetPlaceholder: 'Calle, número y población',
        streets: 'Direcciones',
        source: 'CartoCiudad CC-BY 4.0 scne.es',
        postal_code: 'Código postal',
        city: 'Población',
        country: 'País',
        phone: 'Teléfono',
        email: 'Email (opcional)',
    },
    dashboard: {
        counts: 'Envíos por estado',
        latest: 'Últimos envíos',
        noCarriers: 'Activa tu primer transportista',
        noCarriersText:
            'Para crear envíos necesitas al menos un transportista activo. Se activa con las credenciales de tu contrato.',
        seeAll: 'Ver todos',
    },
    carriers: {
        activate: 'Activar',
        active: 'Activo',
        deactivate: 'Desactivar',
        fictional: 'Ficticio',
        goActivate: 'Ir a transportistas',
        inactive: 'Sin activar',
        seeCredentials: 'Ver credenciales',
        untested: 'No probado',
        trademarks:
            'Los nombres de los transportistas reales son de sus empresas. Orxata Shipping no tiene relación con ninguna de ellas.',
        verifiedAt: 'Última comprobación de las credenciales: {date}',
        index: {
            description:
                'Activa los que uses con las credenciales de tu contrato. Si desactivas uno, sus credenciales quedan guardadas.',
        },
        connect: {
            breadcrumb: 'Activar',
            title: 'Activar {carrier}',
            description:
                'Antes de guardar las credenciales comprobamos que el transportista las acepta.',
            storage:
                'Las guardamos cifradas y solo las usamos para gestionar tus envíos. Puedes verlas cuando quieras confirmando tu contraseña.',
            submit: 'Comprobar y activar',
        },
        credentials: {
            breadcrumb: 'Credenciales',
            title: 'Credenciales de {carrier}',
            description:
                'Solo tú puedes verlas en tu cuenta. No las compartas.',
            change: 'Cambiar las credenciales',
        },
    },
    shipments: {
        status: {
            unconfirmed: 'Sin confirmar',
            created: 'Creado',
            picked_up: 'Recogido',
            in_transit: 'En camino',
            delivered: 'Entregado',
            cancelled: 'Cancelado',
            failed: 'Fallido',
        },
        fields: {
            carrier: 'Transportista',
            createdAt: 'Fecha',
            parcels: 'Bultos',
            price: 'Precio',
            recipient: 'Destinatario',
            reference: 'Referencia',
            sender: 'Remitente',
            status: 'Estado',
            trackingNumber: 'Seguimiento',
            weight: 'Peso',
        },
        index: {
            empty: 'Todavía no hay envíos',
            emptyText: 'Cuando crees el primero, aparecerá aquí con su estado.',
            newer: 'Más recientes',
            older: 'Más antiguos',
            pages: 'Páginas de envíos',
        },
        create: {
            title: 'Nuevo envío',
            package: 'Paquete',
            quote: 'Calcular el precio',
            quoteFailed: 'No se ha podido calcular el precio. Prueba otra vez.',
            quoteUnknown:
                'Este transportista no dice el precio por adelantado.',
            reference: 'Tu referencia (opcional)',
            submit: 'Crear el envío',
            weight: 'Peso total (kg)',
        },
        show: {
            title: 'Detalle del envío',
            heading: 'Envío para {name}, {city}',
            createdAt: 'Creado el {date}',
            facts: 'Datos del envío',
            history: 'Historial',
            label: 'Descargar la etiqueta',
            noHistory: 'Todavía no hay ningún cambio confirmado.',
            refresh: 'Actualizar el estado',
            simulate: 'Simular avance',
            cancel: 'Cancelar el envío',
            cancelTitle: '¿Cancelar este envío?',
            cancelText:
                'Se lo pediremos a {carrier}. No se puede deshacer: si cambias de idea, tendrás que crear otro.',
            unconfirmed: 'El transportista no ha respondido',
            unconfirmedText:
                'No sabemos si ha registrado el envío. No crees otro igual, porque podrías pagarlo dos veces: espera un momento y pulsa «Actualizar el estado».',
            inactive: '{carrier} no está activado',
            inactiveText: 'Puedes ver el envío, pero no gestionarlo.',
        },
        pickup: {
            title: 'Recogida',
            description:
                'El transportista pasará por la dirección del remitente.',
            date: 'Día',
            from: 'Desde las',
            until: 'Hasta las',
            submit: 'Pedir la recogida',
            requested:
                'Solicitada para el {date}, de {from} a {until}. Referencia: {reference}.',
        },
    },
    home: {
        title: 'Inicio',
        heading: 'Tus envíos, con todos tus transportistas en un solo sitio',
        description:
            'Conecta los contratos que ya tienes con cada transportista y gestiona los envíos desde un panel o desde tu web, con una sola API.',
        dashboard: 'Ir al panel',
        logIn: 'Entrar',
        register: 'Crear cuenta',
    },
    auth: {
        login: {
            title: 'Entra en tu cuenta',
            description: 'Escribe tu email y tu contraseña',
            forgot: '¿Has olvidado la contraseña?',
            remember: 'Mantener la sesión iniciada',
            submit: 'Entrar',
            noAccount: '¿No tienes cuenta?',
            register: 'Crea una',
        },
        register: {
            title: 'Crea tu cuenta',
            description: 'Te enviaremos un correo para confirmar tu dirección',
            submit: 'Crear cuenta',
            hasAccount: '¿Ya tienes cuenta?',
            logIn: 'Entra',
        },
        forgot: {
            title: '¿Has olvidado la contraseña?',
            description: 'Te enviaremos un enlace para elegir una nueva',
            submit: 'Enviar el enlace',
            backTo: 'O vuelve a',
            logIn: 'entrar',
        },
        reset: {
            title: 'Elige una contraseña nueva',
            description:
                'Al cambiarla se cerrarán las sesiones que tengas abiertas',
            submit: 'Cambiar la contraseña',
        },
        confirm: {
            title: 'Confirma tu contraseña',
            description:
                'Vas a entrar en una zona protegida. Escribe tu contraseña para seguir.',
            submit: 'Confirmar',
        },
        verify: {
            title: 'Confirma tu correo',
            description:
                'Te hemos enviado un mensaje con un enlace. Púlsalo para activar tu cuenta.',
            sent: 'Te hemos enviado un enlace nuevo a tu dirección de correo.',
            resend: 'Volver a enviar el correo',
        },
        twoFactor: {
            title: 'Verificación en dos pasos',
            codeTitle: 'Código de verificación',
            codeDescription:
                'Escribe el código de 6 cifras de tu aplicación de autenticación.',
            recoveryTitle: 'Código de recuperación',
            recoveryDescription:
                'Escribe uno de los códigos de recuperación que guardaste.',
            recoveryLabel: 'Código de recuperación',
            or: 'o bien',
            useCode: 'usa un código de tu aplicación',
            useRecovery: 'usa un código de recuperación',
        },
    },
    settings: {
        title: 'Ajustes',
        description: 'Gestiona tu perfil y la seguridad de tu cuenta',
        profile: {
            nav: 'Perfil',
            title: 'Perfil',
            description:
                'Cambia tu nombre y tu email. Si cambias el email, tendrás que confirmarlo.',
            unverified: 'Todavía no has confirmado tu email.',
            resend: 'Volver a enviar el correo de confirmación.',
        },
        delete: {
            title: 'Borrar la cuenta',
            description: 'Borra tu cuenta y todos sus datos',
            warning: 'Cuidado',
            warningText: 'Esta acción no se puede deshacer.',
            confirmTitle: '¿Seguro que quieres borrar tu cuenta?',
            confirmText:
                'Se borrarán para siempre la cuenta y todos sus datos. Escribe tu contraseña para confirmarlo.',
        },
        security: {
            nav: 'Seguridad',
            title: 'Seguridad',
            passwordTitle: 'Cambiar la contraseña',
            passwordDescription:
                'Usa una contraseña larga que no tengas en ningún otro sitio. Al cambiarla se cerrarán tus otras sesiones.',
        },
        twoFactor: {
            title: 'Verificación en dos pasos',
            description:
                'Protege tu cuenta con un código además de la contraseña',
            disabledText:
                'Al activarla, para entrar te pediremos también un código de 6 cifras. Lo genera una aplicación de autenticación en tu móvil.',
            enabledText:
                'Está activada. Para entrar te pedimos el código de tu aplicación de autenticación.',
            enable: 'Activar',
            disable: 'Desactivar',
            continueSetup: 'Seguir con la activación',
            setupTitle: 'Activa la verificación en dos pasos',
            setupDescription:
                'Escanea el código QR con tu aplicación de autenticación, o escribe la clave a mano.',
            enabledTitle: 'Verificación en dos pasos activada',
            enabledDescription:
                'Escanea el código QR o escribe la clave en tu aplicación de autenticación.',
            verifyTitle: 'Comprueba el código',
            verifyDescription:
                'Escribe el código de 6 cifras que muestra tu aplicación',
            qrAlt: 'Código QR para la aplicación de autenticación',
            manual: 'o escribe la clave a mano',
            setupKey: 'Clave para la aplicación de autenticación',
            qrError: 'No se ha podido cargar el código QR.',
            setupKeyError: 'No se ha podido cargar la clave.',
        },
        recovery: {
            title: 'Códigos de recuperación',
            description:
                'Sirven para entrar si pierdes el móvil. Guárdalos en un gestor de contraseñas.',
            show: 'Ver los códigos',
            hide: 'Ocultar los códigos',
            regenerate: 'Generar códigos nuevos',
            note: 'Cada código sirve una sola vez y al usarlo se cambia por otro. Si generas códigos nuevos, los anteriores dejan de servir.',
            error: 'No se han podido cargar los códigos de recuperación.',
        },
        appearance: {
            nav: 'Apariencia',
            title: 'Apariencia',
            description: 'Elige cómo quieres ver la aplicación',
            light: 'Claro',
            dark: 'Oscuro',
            system: 'Como el sistema',
        },
    },
};
