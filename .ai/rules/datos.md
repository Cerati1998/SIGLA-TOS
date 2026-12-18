---
paths:
  - 'app/Actions/**'
  - 'app/Livewire/**'
  - 'app/Models/**'
  - 'app/Services/**'
  - 'database/**'
  - 'resources/views/**'
  - 'routes/**'
---

# Base de datos y datos

## Migraciones
Todo cambio de la base de datos va por migración, el sistema debe levantar desde cero sin errores y las migraciones deben ser compatibles con MariaDB 10.6.

## Borrado
En datos maestros se desactiva en vez de borrar.

## Transacciones
Lo que escribe en varias tablas se guarda todo o nada.

## Datos personales
El DNI y el brevete solo los ven los roles que los necesitan. Nunca en URLs ni en logs.

## Desactivar con Soft Deletes
Desactivar en datos maestros se hace con Soft Deletes (`deleted_at`), no con una columna de estado. Razón: un solo dato indica si el registro está activo.

## Fotos de evidencia en el S3 de SILO
Toda foto de evidencia (dispositivos de seguridad de los lotes, certificación, checkpoint y los registros futuros que guarden evidencia) se guarda, se sirve y se borra con `PhotoStorage`, en el disco `s3` (el S3 de SILO), nunca en el disco local. Las fotos de perfil siguen en el disco `public`. Razón: decisión del usuario del 2026-12-01 (T99), para tener todas las evidencias en un solo almacenamiento privado.

## Sucursal en los registros operativos
Todo registro operativo, de trazabilidad o de inventario guarda su `branch_id`, tomado de la sucursal de la sesión al crearse. Los datos maestros y los datos generales de la aplicación no llevan sucursal. Razón: decisión del usuario del 2026-12-18 (T143), para que cada sucursal tenga y reporte solo lo suyo.
