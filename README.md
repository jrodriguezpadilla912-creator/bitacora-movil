# Bitácora Móvil

Plataforma SaaS para **refaccionarias de tractocamión que también tienen taller**. Cada negocio contrata un plan y obtiene:

- un **panel web** para administrar su taller (agenda, servicios, mecánicos, refacciones, clientes y membresías), y
- una **app móvil** para sus clientes (transportistas), con la que agendan servicios, consultan el catálogo de refacciones, siguen sus citas y acumulan puntos.

La pieza central es la relación **refaccionaria ↔ taller**: cada servicio tiene un *kit* de refacciones. Al agendar una cita la app muestra lo que lleva el servicio, la tienda aparta esas piezas de su existencia y, si no hay, quedan *sobre pedido*.

---

## Contenido

1. [Funcionalidades](#funcionalidades)
2. [Arquitectura](#arquitectura)
3. [Estructura del repositorio](#estructura-del-repositorio)
4. [Desarrollo local](#desarrollo-local)
5. [Pruebas](#pruebas)
6. [Despliegue](#despliegue)
7. [Variables de entorno](#variables-de-entorno)
8. [Comandos útiles](#comandos-útiles)

---

## Funcionalidades

### Panel de administración (`/admin`)
Para el dueño de la plataforma.
- Alta y control de **negocios** (refaccionarias).
- **Planes** de suscripción, sus **periodos** (mensual, anual…) y los **módulos** que incluye cada plan.
- **Suscripciones** y **pagos**, sincronizados con Stripe.

### Panel del negocio (`/negocio/{slug}`)
Para cada refaccionaria. Es multi-inquilino: cada negocio solo ve sus propios datos.
- **Agenda** del taller por día, con el estado de cada cita (pendiente, confirmada, en servicio, terminada, cancelada, no asistió).
- **Servicios** con duración, precio y las **refacciones que lleva** (el kit).
- **Refacciones**: catálogo de la tienda con número de parte, marca, categoría, precio, existencia y foto.
- **Mecánicos** y los servicios que atiende cada uno; **horarios** del taller.
- **Clientes**, **planes de membresía** (descuentos y multiplicador de puntos) y **promociones**.
- **Personalizar negocio**: logo, colores y datos de contacto que usa la app.
- **Mi suscripción**: contratar o cambiar de plan y pagar con Stripe.

### App móvil (`movil/`)
Para los clientes del negocio. El cliente entra con el **código del negocio** (su slug) y su cuenta.
- **Agendar**: elegir servicio, ver las refacciones que lleva y su costo, marcar las que trae el cliente (“Yo la traigo”) y escoger horario disponible.
- **Catálogo** de refacciones con búsqueda, categorías, fotos y disponibilidad.
- **Mis citas**: estado de la cita, piezas apartadas o sobre pedido y total estimado.
- **Membresía** y **puntos**.
- **Avisos** y **notificaciones push** (confirmación, recordatorio, cambios de estado).

### Flujo de refacciones en una cita

```mermaid
flowchart LR
    A[Cliente agenda<br/>en la app] --> B[Se copia el kit<br/>del servicio a la cita]
    B --> C{El negocio<br/>confirma}
    C -->|Hay existencia| D[Apartada<br/>se descuenta del stock]
    C -->|No alcanza| E[Sobre pedido]
    E -->|Llega la pieza:<br/>“Apartar piezas”| D
    D --> F[Terminada]
    C -->|Cancelada /<br/>no asistió| G[Liberada<br/>regresa al stock]
```

- Al agendar, cada pieza del kit se copia a la cita con su nombre, número de parte y precio de ese momento.
- Las piezas que el cliente trae se marcan como *La trae el cliente* y no se cobran.
- Al **confirmar** (o al agendar desde el panel) se apartan dentro de una transacción con bloqueo de fila, para que dos citas no tomen la misma pieza.
- Al **cancelar** o marcar **no asistió** se liberan y regresan a la existencia.

---

## Arquitectura

```mermaid
flowchart TB
    subgraph Clientes
        APP[App móvil<br/>Expo / React Native]
        WEB[Navegador<br/>paneles Filament]
    end

    subgraph Laravel Cloud
        API[API REST /api/v1<br/>Sanctum]
        PANEL[Panel admin y panel negocio<br/>Filament 5]
        SRV[Servicios de dominio<br/>Agenda · Refacciones · Membresías · Puntos · Suscripciones]
        SCH[Scheduler<br/>recordatorios y vencimientos]
        DB[(MySQL)]
        S3[(Bucket S3<br/>logos y fotos)]
    end

    STRIPE[Stripe<br/>cobro de suscripciones]
    RESEND[Resend<br/>correo]
    EXPO[Expo Push + Firebase<br/>notificaciones]

    APP -->|Bearer token| API
    WEB --> PANEL
    API --> SRV
    PANEL --> SRV
    SCH --> SRV
    SRV --> DB
    SRV --> S3
    PANEL -->|Checkout / portal| STRIPE
    STRIPE -->|Webhooks| API
    SRV --> RESEND
    SRV --> EXPO --> APP
```

### Backend (Laravel 13 · PHP 8.4)

| Capa | Dónde | Qué hace |
|---|---|---|
| Paneles | `app/Filament/Admin`, `app/Filament/Negocio` | Filament 5. El panel de negocio usa *tenancy* por `Negocio` con el slug en la URL. |
| API | `app/Http/Controllers/Api/V1`, `app/Http/Resources`, `routes/api.php` | API REST versionada para la app, con Eloquent API Resources y autenticación por token de **Sanctum**. Limitada a 60 peticiones por minuto. |
| Dominio | `app/Services` | Toda la lógica de negocio vive aquí y la usan por igual la API, el panel y el scheduler. |
| Modelos | `app/Models`, `app/Enums` | Eloquent. Los estados (cita, pieza, membresía, pago, suscripción) son *enums* de PHP. |
| Tareas | `routes/console.php`, `app/Console/Commands` | Comandos de Artisan y tareas programadas. |
| Notificaciones | `app/Notifications`, `app/Services/NotificadorCliente.php` | Correos a los negocios (Resend) y push a los clientes (Expo). |

**Servicios de dominio principales**

| Servicio | Responsabilidad |
|---|---|
| `DisponibilidadService` | Calcula los horarios libres de un servicio según horarios del taller, mecánicos y citas existentes. |
| `AgendaService` | Ciclo de vida de la cita: agendar, confirmar, iniciar, terminar, cancelar, no asistió y recordatorios. |
| `RefaccionesService` | Copia el kit a la cita, aparta y libera existencia. |
| `MembresiaService` / `PuntosService` | Membresías de clientes, renovaciones, descuentos y puntos. |
| `SuscripcionService` / `StripeSincronizador` | Suscripción del negocio a la plataforma y sincronía con Stripe. |
| `CatalogoDemo` | Catálogo de ejemplo (servicios, refacciones con ilustración y kits). |

**Modelo de datos (resumen)**

```mermaid
erDiagram
    PLAN ||--o{ SUSCRIPCION : contrata
    NEGOCIO ||--o{ SUSCRIPCION : tiene
    NEGOCIO ||--o{ SERVICIO : ofrece
    NEGOCIO ||--o{ REFACCION : vende
    NEGOCIO ||--o{ EMPLEADO : emplea
    NEGOCIO ||--o{ CLIENTE : atiende
    SERVICIO ||--o{ SERVICIO_REFACCION : "kit"
    REFACCION ||--o{ SERVICIO_REFACCION : ""
    EMPLEADO }o--o{ SERVICIO : atiende
    CLIENTE ||--o{ CITA : agenda
    SERVICIO ||--o{ CITA : ""
    CITA ||--o{ CITA_REFACCION : "piezas"
    CLIENTE ||--o{ MEMBRESIA : ""
    CLIENTE ||--o{ MOVIMIENTO_PUNTOS : ""
```

### App móvil (Expo 58 · React Native 0.88)

| Carpeta | Contenido |
|---|---|
| `movil/src/app` | Pantallas con **Expo Router** (rutas por archivo). `(tabs)` tiene Inicio, Agendar, Catálogo, Mis citas, Membresía y Perfil. |
| `movil/src/lib` | Cliente de la API (`api.ts`), tipos, tema, fechas y registro de notificaciones. |
| `movil/src/contexto` | Sesión (token guardado en `expo-secure-store`; en web, `localStorage`) y avisos. |
| `movil/src/componentes` | Componentes reutilizables (tarjeta de cita, foto de refacción, UI base). |

La URL del servidor se toma de `EXPO_PUBLIC_API_URL`.

---

## Estructura del repositorio

```
app/
  Console/Commands/     comandos de Artisan
  Enums/                estados del dominio
  Filament/Admin/       panel del dueño de la plataforma
  Filament/Negocio/     panel de cada refaccionaria
  Http/Controllers/Api/ API v1 para la app
  Http/Resources/       respuestas JSON de la API
  Models/               modelos Eloquent
  Notifications/        correos
  Services/             lógica de negocio
config/gestor.php       ajustes propios de la plataforma
database/
  migrations/
  seeders/              CatalogoSeeder (planes), DemoSeeder (negocio de ejemplo)
  seeders/fotos-refacciones/  ilustraciones del catálogo de ejemplo
movil/                  app Expo (cliente)
routes/                 web, api y tareas programadas
tests/Feature/          pruebas PHPUnit
scripts/                utilidades locales (iniciar MySQL en Windows)
```

---

## Desarrollo local

### Requisitos
- PHP 8.4 y Composer
- MySQL 8
- Node.js 20 o superior y npm

### Backend y paneles

```bash
composer run setup        # instala dependencias, crea .env, genera APP_KEY, migra y compila assets
```

Configura en `.env` la conexión a MySQL (`DB_*`) y después:

```bash
php artisan migrate
php artisan db:seed --class=DemoSeeder   # negocio de ejemplo "Refaccionaria El Trailero"
composer run dev                          # servidor, cola, logs y Vite al mismo tiempo
```

- Panel del negocio de ejemplo: `http://localhost:8000/negocio/login`, con el usuario `demo@eltrailero.test` y la contraseña `Demo12345!`. Estos datos solo existen en tu base local.
- Administrador de la plataforma: `php artisan admin:crear`, y entras en `/admin`.

En Windows, si MySQL no está corriendo como servicio:

```powershell
powershell -ExecutionPolicy Bypass -File scripts\iniciar-mysql.ps1
```

### App móvil

```bash
cd movil
npm install
EXPO_PUBLIC_API_URL=http://localhost:8000 npx expo start --web    # en el navegador
npx expo start                                                    # en un celular con Expo Go
```

En un celular físico usa la IP de tu computadora en `EXPO_PUBLIC_API_URL` en lugar de `localhost`. En la app, el código del negocio de ejemplo es `el-trailero`.

---

## Pruebas

Las pruebas usan PHPUnit contra una base MySQL aparte, `gestor_suscripciones_test`, definida en `phpunit.xml`.

```bash
php artisan test --compact                                  # todo
php artisan test --compact tests/Feature/RefaccionesTest.php
vendor/bin/pint --dirty                                     # formato de código
```

Para la app:

```bash
cd movil
npx tsc --noEmit
npx expo lint
```

---

## Despliegue

### Backend: Laravel Cloud

La aplicación vive en **Laravel Cloud** y se despliega **automáticamente con cada push a `main`** del repositorio de GitHub.

Lo que usa el entorno de producción:

| Recurso | Uso |
|---|---|
| Base de datos MySQL | Datos de la plataforma. Las migraciones corren en cada despliegue. |
| Bucket de objetos (S3) | Logos, fotos de mecánicos y de refacciones, con `ARCHIVOS_EN_LA_NUBE=true`. Sin bucket, los archivos se guardan en el disco del servidor y se pierden al redesplegar. |
| Scheduler | Debe estar activado para las tareas programadas (ver abajo). |
| Cola | Correos y notificaciones push. |

**Primer despliegue**
1. Conectar el repositorio en Laravel Cloud y crear el entorno `production`.
2. Agregar la base de datos y el bucket, y configurar las [variables de entorno](#variables-de-entorno).
3. Activar el scheduler.
4. Desde la pestaña **Commands** del entorno:
   ```bash
   php artisan db:seed --class=CatalogoSeeder --force     # planes, periodos y módulos
   php artisan admin:crear --nombre="Tu nombre" --email=tu@correo.com
   php artisan stripe:sincronizar-planes                  # crea los precios en Stripe
   ```
5. En Stripe, crear el webhook hacia `https://<tu-dominio>/stripe/webhook` y guardar su secreto en `STRIPE_WEBHOOK_SECRET`.

**Cargar el catálogo de ejemplo en un negocio** (solo agrega lo que falta; no cambia precios ni existencias):

```bash
php artisan catalogo:demo <slug-del-negocio>
```

**Tareas programadas** (`routes/console.php`)

| Comando | Cuándo | Qué hace |
|---|---|---|
| `citas:recordatorios` | cada 15 min | Recordatorio push de las citas próximas. |
| `suscripciones:vencer` | 00:05 | Marca como vencidas las suscripciones fuera de plazo. |
| `membresias:actualizar` | 00:10 | Vence membresías y activa renovaciones programadas. |
| `suscripciones:avisar` | 09:00 | Avisa por correo que un plan está por vencer. |
| `membresias:avisar` | 10:00 | Avisa en la app que la membresía vence en 3 días. |

### App móvil: EAS Build

La APK de Android se genera con **EAS Build** de Expo. Los perfiles están en `movil/eas.json` y todos apuntan a la API de producción.

```bash
cd movil
npx eas-cli build -p android --profile preview      # APK instalable para pruebas y demos
npx eas-cli build -p android --profile production   # AAB para Google Play
```

Al terminar, EAS entrega un enlace para descargar la APK.

- Las **notificaciones push** usan Expo Push con Firebase Cloud Messaging. `movil/google-services.json` va en el repositorio porque EAS lo necesita y no es secreto.
- La **llave privada de Firebase (admin SDK)** no se sube al repositorio: se carga en Expo como credencial de FCM.
- Los cambios en la API **no requieren nueva APK**. Solo hace falta regenerarla cuando cambia el código de `movil/`.

---

## Variables de entorno

Además de las estándar de Laravel (`APP_*`, `DB_*`, `MAIL_*`, `AWS_*`…):

| Variable | Para qué |
|---|---|
| `STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET` | Cobro de suscripciones con Stripe/Cashier. |
| `CASHIER_CURRENCY`, `CASHIER_CURRENCY_LOCALE` | Moneda de cobro (MXN). |
| `RESEND_API_KEY` | Envío de correo con Resend (`MAIL_MAILER=resend`). |
| `ARCHIVOS_EN_LA_NUBE` | `true` para guardar archivos en el bucket S3. |
| `EXPO_ACCESS_TOKEN` | Token de Expo para enviar notificaciones push. |
| `GESTOR_PUSH_HABILITADO` | Activa o desactiva el envío de push. |
| `GESTOR_HORAS_RECORDATORIO` | Con cuántas horas de anticipación se recuerda una cita (24 por defecto). |
| `GESTOR_DIAS_GRACIA` | Días de acceso después de vencer mientras Stripe reintenta el cobro (5 por defecto). |
| `GESTOR_CORREO_ADMIN` | Correo que recibe avisos de la plataforma. |

Nunca subas `.env` ni llaves al repositorio. Revisa `.env.example` como referencia.

---

## Comandos útiles

| Comando | Descripción |
|---|---|
| `php artisan admin:crear` | Crea un administrador de la plataforma. |
| `php artisan catalogo:demo {slug}` | Carga el catálogo de ejemplo en un negocio. |
| `php artisan db:seed --class=DemoSeeder` | Negocio de demostración completo. **Solo para local**: reescribe datos de ejemplo. |
| `php artisan stripe:sincronizar-planes` | Crea o actualiza en Stripe los productos y precios de los planes. |
| `php artisan stripe:procesar-eventos` | Reprocesa eventos recientes de Stripe si un webhook falló. |
| `php artisan correo:prueba {email}` | Envía un correo de prueba para revisar la configuración. |
