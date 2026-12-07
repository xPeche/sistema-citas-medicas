# Sistema de citas médicas

## Fase 1. Análisis del esquema real

Se validó el script SQL entregado y se confirmó que el modelo de dominio real incluye estas entidades principales:

- Persona
- Paciente
- Medico
- CitaMedica
- Calendario
- ConsultaMedica
- Enfermedad
- HistorialClinico
- Receta
- Factura
- FacturaDetallada
- CitaMedicaDetallada

### Matriz de correspondencia

| Clase UML | Tabla real | Observación |
|---|---|---|
| Persona | Persona | Clase base de Paciente y Medico |
| Paciente | Paciente | Hereda de Persona por FK `codigo` |
| Medico | Medico | Hereda de Persona por FK `codigo` |
| CitaMedica | CitaMedica | Relación real con paciente y médico |
| Calendario | Calendario | Relación directa con `numeroCita` |
| ConsultaMedica | ConsultaMedica | Relación directa con `numeroCita` |
| Enfermedad | Enfermedad | Tabla independiente |
| HistorialClinico | HistorialClinico | Relación con paciente y enfermedad |
| Receta | Receta | Mantiene `medicamento` como texto |
| Factura | Factura | Relación directa con `numeroCita` |
| FacturaDetallada | FacturaDetallada | Relación con `idFactura` |
| CitaMedicaDetallada | CitaMedicaDetallada | Relación con `idConsultaMedica` |

### Discrepancias y decisiones

1. No existe tabla `Medicina`; la referencia a la entidad “Medicina” en el UML no está implementada en el esquema actual. Se conserva el diseño sin crear una tabla nueva hasta decisión formal.
2. El esquema clínico original no incluía autenticación. El sistema activo agrega usuarios y perfiles mediante [database/migrations/001_perfiles_y_agenda.sql](database/migrations/001_perfiles_y_agenda.sql); la antigua propuesta [database/migrations/001_auth_roles.sql](database/migrations/001_auth_roles.sql) no corresponde al modelo actual.
3. El esquema incluye `Calendario` directamente ligado a `CitaMedica`, no a `Receta`.
4. El proyecto se basa en la estructura real y no crea columnas o tablas inventadas.

## Fase 2. Diseño de la arquitectura

La aplicación usa una estructura cliente-servidor modular con PHP y PDO:

- `public/` → punto de entrada y assets
- `app/Core` → conexión y sesión
- `app/Models` → acceso a datos
- `app/Controllers` → procesamiento de requests
- `app/Services` → validación de negocio
- `app/Middleware` → autenticación
- `views/` → vistas HTML
- `database/` → schema, migraciones y seeds
- `tests/` → smoke tests de conexión

## Funcionalidad y seguridad actual

Este proyecto ya incluye:

- conexión centralizada a MySQL/MariaDB
- dashboard principal
- módulos de pacientes, médicos y citas
- búsqueda global de pacientes, médicos y citas, con resultados y restricciones por rol
- interfaz administrativa con estilo profesional
- autenticación con cuentas activas almacenadas en `Usuario` (sin acceso alterno de demostración en el controlador)
- protección CSRF para formularios y cierre de sesión mediante POST
- cookies de sesión `HttpOnly`, `SameSite=Lax` y `Secure` cuando se sirve sobre HTTPS
- registro de accesos y cambios clínicos en `AuditLog`
- edición de pacientes con controles por rol y vínculo médico-paciente
- edición de correo y teléfono por el propio paciente, sin permiso para modificar datos clínicos ni demográficos
- lectura de consultas y recetas limitada al paciente propietario, o al médico responsable
- cancelación propia de citas por el paciente con 24 horas de anticipación y sin pago registrado; las citas pagadas deben gestionarse con la clínica
- validación de cruces de horarios y transacciones al cancelar o reagendar citas
- estructura preparada para ampliar módulos de consultas, historial, recetas y facturación

### Ejecutar localmente

1. En una base local vacía, importar [database/schema.sql](database/schema.sql).
2. Aplicar [database/migrations/001_perfiles_y_agenda.sql](database/migrations/001_perfiles_y_agenda.sql), [database/migrations/002_auditoria.sql](database/migrations/002_auditoria.sql), [database/migrations/003_password_reset_tokens.sql](database/migrations/003_password_reset_tokens.sql) y [database/migrations/004_curp_pacientes.sql](database/migrations/004_curp_pacientes.sql).
3. Importar [database/seeds/demo_data.sql](database/seeds/demo_data.sql) solo para desarrollo local.
4. Ajustar las credenciales de base de datos mediante variables `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` y `DB_PASS` o [config/database.php](config/database.php).
5. Iniciar Apache/MySQL con XAMPP y servir `public/` con PHP.
6. El seed local crea cuentas demo con contraseñas conocidas; cámbialas antes de cualquier entorno compartido.

Al importar archivos SQL desde el cliente de línea de comandos, usa `--default-character-set=utf8mb4` para conservar correctamente los acentos.

### Registro y recuperación de contraseña

- Los pacientes pueden crear una cuenta desde la pantalla de inicio de sesión. El alta pública permite registrar datos de contacto, fecha de nacimiento y CURP; no acepta diagnósticos, síntomas, pagos ni roles privilegiados.
- Los nuevos pacientes se identifican con CURP (18 caracteres); se valida su formato y que la fecha de nacimiento coincida. La migración agrega el CURP sin convertir los números de registro social existentes, porque no se pueden transformar de forma fiable. Los perfiles previos deben actualizar su CURP confirmado desde la edición del paciente.
- Para pruebas locales, define `APP_ENV=local` (el servidor de desarrollo integrado de PHP también activa el modo local). La pantalla de recuperación mostrará el enlace de un solo uso durante 30 minutos; los tokens se almacenan en la base de datos como hashes.
- El proyecto no tiene un proveedor de correo configurado. Antes de habilitar recuperación fuera de desarrollo, integra un servicio SMTP transaccional y entrega el enlace por correo. No uses `APP_ENV=local` en un entorno compartido o público.
- Las contraseñas deben tener entre 10 y 72 caracteres. Al terminar el restablecimiento, el token queda invalidado.

> [database/migrations/001_auth_roles.sql](database/migrations/001_auth_roles.sql) es una propuesta antigua que no corresponde al modelo activo. No la ejecutes sobre la base actual.

## Fase 4. Pruebas

Pruebas disponibles:

```bash
php tests/db_smoke_test.php
php tests/app_workflow_test.php
```

La segunda prueba necesita las migraciones y datos demo locales; valida autenticación, registro y recuperación de pacientes, alcance médico-paciente, acceso a consultas, protección de cancelación, CSRF, auditoría y reglas de solapamiento.

## Fase 5. Instalación y despliegue

### Requisitos

- Servidor PHP + MySQL/MariaDB; XAMPP se recomienda solo para desarrollo local
- PHP 8.x
- Extensión PDO para MySQL
- Navegador moderno

### Lista de verificación antes de producción

1. Publicar exclusivamente detrás de HTTPS y configurar `display_errors=Off` y `log_errors=On`; proteger los logs y no colocarlos dentro de `public/`.
2. No importar seeds demo en producción. Crear cuentas nominales, reemplazar cualquier contraseña de demostración y usar un usuario MySQL dedicado con privilegios mínimos (no `root`).
3. Guardar credenciales fuera del código y del directorio web; revisar permisos de lectura del archivo de configuración y del entorno del servicio. Si TLS termina antes de PHP, configurar `SESSION_COOKIE_SECURE=1`.
4. Programar respaldos cifrados fuera del servidor web. En Windows, una copia lógica manual se puede generar desde CMD con:

   ```cmd
   C:\xampp\mysql\bin\mysqldump.exe --user=USUARIO_BACKUP --password --single-transaction sistema_citas_medicas > C:\ruta-segura\sistema_citas_medicas.sql
   ```

   `--password` solicitará la contraseña. Guarda el respaldo en una ubicación protegida y prueba periódicamente su restauración en una base separada.
5. Definir retención, cifrado, acceso y recuperación de respaldos según las obligaciones aplicables a datos de salud.
6. Agregar limitación de intentos de inicio de sesión en el proxy o gateway de producción; esta aplicación aún no incorpora un limitador distribuido.
7. Completar revisión legal/de privacidad, monitoreo, recuperación ante incidentes y pruebas de autorización antes de introducir datos clínicos reales.

## Siguientes pasos recomendados

1. Implementar recuperación segura de contraseña y segundo factor si el riesgo del despliegue lo requiere.
2. Terminar CRUD y permisos detallados para consultas, historial, facturación y recetas.
3. Añadir pruebas automatizadas de navegador e integración en una base exclusiva de pruebas.

## Proyecto base

Este repositorio está preparado como base funcional para continuar con la implementación completa del sistema bajo los requisitos clínicos y de seguridad definidos.
