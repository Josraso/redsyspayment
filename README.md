# 📦 Módulo de Pago Redsys para Dolibarr

## 📋 Descripción
Módulo profesional que integra la pasarela de pago **Redsys** con **Dolibarr ERP/CRM**, permitiendo a tus clientes pagar facturas directamente con tarjeta de crédito/débito a través de un enlace seguro.

## ✨ Características

- ✅ **Integración completa** con la pasarela Redsys
- 💳 **Enlaces de pago seguros** generados automáticamente para cada factura
- 🔄 **Actualización automática** del estado de facturas tras el pago
- 📊 **Panel de control** para visualizar el historial de transacciones
- 🔐 **Cumplimiento PCI DSS** - Los datos de tarjetas nunca tocan tu servidor
- 🌍 **Modo pruebas y producción** configurables
- 📱 **Interfaz responsive** optimizada para móviles
- 🔔 **Notificaciones automáticas** mediante webhook
- 📈 **Estadísticas de pagos** de los últimos 30 días
- 🛡️ **Validación de firmas digitales** SHA-256

## 🚀 Requisitos

- **Dolibarr**: Versión 11.0 o superior
- **PHP**: 7.0 o superior
- **MySQL/MariaDB**: 5.5 o superior
- **Módulos Dolibarr requeridos**:
  - Facturación (modFacture)
  - Bancos (modBanque)
- **Cuenta Redsys**: Activa con credenciales de comercio

## 📥 Instalación

### 1. Descargar el módulo
```bash
cd /path/to/dolibarr/htdocs/custom/
git clone https://github.com/tu-usuario/redsyspayment.git
```

### 2. Activar el módulo
1. Accede a Dolibarr como administrador
2. Ve a **Configuración → Módulos/Aplicaciones**
3. Busca "**Redsys Payment**" en la sección Interfaces con sistemas externos
4. Haz clic en **Activar**

### 3. Configurar el módulo
1. Ve a **Configuración → Módulos → Redsys Payment → Configurar**
2. Completa los siguientes campos:

#### Para modo PRUEBAS:
- **Modo de pruebas**: Sí
- **Código de comercio**: `999008881`
- **Clave secreta**: `sq7HjrUOBfKmC576ILgskD5srU870gJ7`
- **Terminal**: `001`
- **Nombre del comercio**: Tu nombre de tienda

#### Para modo PRODUCCIÓN:
- **Modo de pruebas**: No
- **Código de comercio**: Proporcionado por tu banco
- **Clave secreta**: Proporcionada por tu banco
- **Terminal**: Normalmente `001`
- **Nombre del comercio**: Tu nombre de tienda

3. Selecciona la **cuenta bancaria** donde se registrarán los cobros
4. Haz clic en **Guardar**

## 🎯 Uso

### Para el administrador:

1. **Generar enlace de pago**:
   - Abre una factura validada (no pagada)
   - Verás una sección "**Pago con Tarjeta**" con el enlace
   - Copia el enlace con el botón verde
   - Envía el enlace al cliente por email/WhatsApp/etc

2. **Ver historial de pagos**:
   - Ve a **Configuración → Módulos → Redsys → Ver historial de pagos**
   - Filtra por estado, referencia o fecha
   - Visualiza estadísticas de los últimos 30 días

### Para el cliente:

1. Recibe el enlace de pago
2. Haz clic para acceder al formulario seguro
3. Introduce los datos de la tarjeta
4. Confirma el pago
5. Recibe confirmación instantánea

## 🧪 Tarjetas de Prueba

Usar **SOLO** en modo pruebas:

| Tipo | Número | Caducidad | CVV |
|------|--------|-----------|-----|
| VISA | `4548 8120 4940 0004` | 12/49 | 123 |
| Mastercard | `5453 0100 0000 0070` | 12/49 | 123 |
| AMEX | `3740 0000 0000 002` | 12/49 | 1234 |

## 🔧 Configuración Avanzada

### URLs de Notificación (Automáticas)

El módulo configura automáticamente estas URLs:
- **URL OK**: `https://tu-dominio.com/custom/redsyspayment/payment_ok.php`
- **URL KO**: `https://tu-dominio.com/custom/redsyspayment/payment_ko.php`
- **URL Notificación**: `https://tu-dominio.com/custom/redsyspayment/payment_notify.php`

### Verificar Configuración

Accede a: `https://tu-dominio.com/custom/redsyspayment/verify_config.php`

### Debug de Transacciones

Para debug, añade a la URL de pago:
- `&debug_redsys=1` - Ver parámetros enviados a Redsys
- `&debug_hash=1` - Ver cálculo del hash de seguridad

## 📁 Estructura de Archivos

```
/custom/redsyspayment/
├── admin/
│   ├── setup.php           # Configuración del módulo
│   ├── payments.php         # Historial de pagos
│   └── about.php           # Información del módulo
├── class/
│   ├── actions_redsyspayment.class.php  # Hook para facturas
│   └── redsys.class.php                 # Clase principal (legacy)
├── core/
│   └── modules/
│       └── modRedsysPayment.class.php   # Descriptor del módulo
├── lib/
│   ├── apiRedsys.php                    # API oficial de Redsys
│   └── redsyspayment.lib.php           # Funciones auxiliares
├── sql/
│   └── *.sql                            # Esquemas de base de datos
├── payment_form.php         # Formulario de pago
├── payment_notify.php       # Webhook para notificaciones
├── payment_ok.php          # Página de éxito
├── payment_ko.php          # Página de error
└── verify_config.php       # Verificación de configuración
```

## 🗄️ Base de Datos

El módulo crea la tabla `llx_redsys_payment_requests` con:
- Registro de todas las transacciones
- Estados: `pending`, `paid`, `rejected`
- Códigos de respuesta y autorización
- Trazabilidad completa

## 🐛 Solución de Problemas

### Error SIS0042
- **Causa**: Clave secreta incorrecta
- **Solución**: Verificar que la clave esté exactamente como la proporciona el banco

### La factura no se marca como pagada
- **Verificar**: 
  1. Logs en `redsys_notifications.log`
  2. Que el webhook sea accesible públicamente
  3. Permisos de escritura en la base de datos

### Enlaces de pago no funcionan
- **Verificar**:
  1. Módulo activado
  2. Configuración completa
  3. Factura validada y no pagada

## 📊 Códigos de Respuesta Redsys

| Código | Significado |
|--------|------------|
| 0000-0099 | ✅ Transacción autorizada |
| 0101 | Tarjeta caducada |
| 0129 | CVV incorrecto |
| 0180 | Tarjeta no válida |
| 0184 | Error de autenticación |
| 0190 | Denegación sin especificar |

## 🔒 Seguridad

- ✅ Validación SHA-256 de todas las transacciones
- ✅ Hash de seguridad en enlaces de pago
- ✅ No se almacenan datos sensibles de tarjetas
- ✅ Cumplimiento PCI DSS
- ✅ Comunicación cifrada SSL/TLS

## 📝 Licencia

Este módulo se distribuye bajo licencia **GPL v3+**. Ver archivo LICENSE para más detalles.

## 🤝 Contribuir

Las contribuciones son bienvenidas:
1. Fork el proyecto
2. Crea tu rama (`git checkout -b feature/NuevaCaracteristica`)
3. Commit tus cambios (`git commit -m 'Añadir nueva característica'`)
4. Push a la rama (`git push origin feature/NuevaCaracteristica`)
5. Abre un Pull Request

## 🆘 Soporte

Para soporte y consultas:
- 📧 Email: tu-email@ejemplo.com
- 🐛 Issues: [GitHub Issues](https://github.com/tu-usuario/redsyspayment/issues)
- 📖 Wiki: [Documentación](https://github.com/tu-usuario/redsyspayment/wiki)

## 📜 Changelog

### v1.0.0 (2024-09-16)
- ✅ Versión inicial
- ✅ Integración completa con Redsys
- ✅ Panel de control de pagos
- ✅ Actualización automática de facturas
- ✅ Modo pruebas y producción
- ✅ Interfaz responsive

## ⚠️ Disclaimer

Este módulo no está afiliado oficialmente con Redsys. Redsys es una marca registrada de Redsys Servicios de Procesamiento, S.L.

---

**Desarrollado con ❤️ para la comunidad Dolibarr**
