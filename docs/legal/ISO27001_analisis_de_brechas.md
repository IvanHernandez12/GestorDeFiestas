# ISO/IEC 27001:2022 — Análisis inicial de brechas

**Proyecto:** Gestor de eventos Bigbitbyte · **Elaborado:** 05/12/2026 (redactado con asistencia de IA) · **Estado:** borrador para revisión del equipo.

Bigbitbyte **no está certificado**. La certificación la emite un organismo acreditado tras auditar un sistema de gestión (SGSI) en operación. Este documento no sustituye la norma: las referencias del Anexo A deben cotejarse contra una copia oficial.

## 1. Sistema de gestión (cláusulas 4 a 10)

| Requisito | Estado | Acción | Responsable | Fecha |
|-----------|--------|--------|-------------|-------|
| 4. Alcance y partes interesadas | Falta | Redactar alcance: aplicación web, base de datos y respaldos | | |
| 5. Liderazgo y política de seguridad | Falta | Política firmada y roles asignados | | |
| 6. Evaluación y tratamiento de riesgos | Falta | Metodología, matriz de riesgos y Declaración de Aplicabilidad | | |
| 7. Recursos, competencia y documentos | Parcial | Hay manuales con control de versiones; falta plan de capacitación | | |
| 8. Operación | Falta | Ejecutar el plan de tratamiento y guardar evidencia | | |
| 9. Medición, auditoría interna y revisión por la dirección | Falta | Indicadores, auditoría interna y minuta de revisión | | |
| 10. Mejora y no conformidades | Falta | Registro de no conformidades y acciones correctivas | | |

## 2. Controles del Anexo A observados en el repositorio

| Control | Tema | Estado | Evidencia o brecha |
|---------|------|--------|--------------------|
| A.5.15 | Control de acceso | Parcial | Roles y consulta limitada a eventos propios; falta política escrita |
| A.5.17 | Información de autenticación | Parcial | Hash bcrypt, mínimo 8 caracteres; falta recuperación de contraseña |
| A.5.23 | Servicios en la nube y terceros | Falta | Evaluar Google Maps, correo y Mercado Pago |
| A.5.24–A.5.26 | Gestión de incidentes | Parcial | Procedimiento en `procedimientos_datos_e_incidentes.md`; falta ensayarlo |
| A.5.30 | Continuidad | Falta | Plan de recuperación y prueba de restauración periódica |
| A.5.34 | Privacidad y datos personales | Parcial | Aviso publicado como borrador; los mensajes de contacto se pueden eliminar; falta responsable y eliminación de los demás datos |
| A.8.5 | Autenticación segura | Parcial | Límite de intentos; falta verificación en dos pasos |
| A.8.8 | Vulnerabilidades técnicas | Falta | Revisar dependencias (`composer audit`, `npm audit`) en cada entrega |
| A.8.9 | Gestión de configuración | Parcial | Secretos en `.env`; definir configuración de producción |
| A.8.10 | Eliminación de información | Falta | Los eventos expirados se ocultan, no se borran |
| A.8.13 | Respaldos | Parcial | `database_scripts/respaldo.ps1` semanal manual |
| A.8.15–A.8.16 | Registros y monitoreo | Parcial | Bitácora por evento; falta registro de seguridad y monitoreo |
| A.8.20–A.8.24 | Redes y cifrado | Falta | HTTPS obligatorio, cabeceras de seguridad y cifrado de sesiones en producción |
| A.8.25–A.8.29 | Desarrollo seguro y pruebas | Parcial | Pruebas automáticas y revisión por pull request |
| A.8.32 | Gestión de cambios | Parcial | Rama por tarea y formato F-CCBD para la base |

Los controles físicos (A.7) y de personas (A.6) no pueden evaluarse desde el repositorio.

## 3. Ruta sugerida

1. Definir alcance, responsable de seguridad y política.
2. Evaluar riesgos y elaborar la Declaración de Aplicabilidad.
3. Cerrar brechas técnicas: HTTPS, doble factor, recuperación de contraseña, respaldos automáticos, eliminación de datos y revisión de dependencias.
4. Operar el SGSI varios meses y juntar evidencia.
5. Auditoría interna y revisión por la dirección.
6. Auditoría de certificación (etapas 1 y 2) con un organismo acreditado; después, auditorías de seguimiento.

Solo tras obtener el certificado puede anunciarse "certificado ISO/IEC 27001".
