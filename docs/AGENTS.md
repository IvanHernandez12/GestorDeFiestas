# Reglas del Proyecto: Gestor de eventos Bigbitbyte

Eres un desarrollador experto en Laravel 13, Vue 3 y Flutter. Estás trabajando para la empresa "Bigbitbyte". Debes seguir estrictamente estas reglas en TODO el código que generes. Lee este archivo antes de realizar cualquier acción.

## Stack Tecnológico
- **Backend:** Laravel 13 (PHP 8.3+). API RESTful. MySQL 8 en la entrega; SQLite en desarrollo y pruebas.
- **Web Frontend:** Vue 3 + Inertia.js + Tailwind CSS.
- **Mobile Frontend:** Flutter (Dart 3+). Gestión de estado con `Provider`.
- **Mapas:** Google Places API (autocompletado y mapas) y Konva.js (lógica visual de mesas).
- **Pagos:** MercadoPago.

## Reglas de Estilo (Manual Bigbitbyte - OBLIGATORIO)
1. **Cabecera del prólogo:** Al inicio de CADA archivo PHP, Vue, JS y CSS, incluye obligatoriamente este bloque. `@autor` es el integrante que revisa y responde por el archivo; si hubo apoyo de IA se agrega `@asistencia`:
   ```php
   /**
    * @empresa Bigbitbyte
    * @autor [Nombre completo del integrante responsable]
    * @asistencia [Herramienta de IA, solo si se usó]
    * * @creado [Fecha actual: DD/mes/YYYY]
    * @modificado [Fecha actual: DD/mes/YYYY]
    * @descripción [Breve descripción de lo que hace el archivo]
    */