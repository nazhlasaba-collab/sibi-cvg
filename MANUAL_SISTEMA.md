# Manual del Sistema: Sistema de Información de Bienes Inmuebles (SIBI)

**Destinatarios:** Analistas de Sistemas, Desarrolladores de Software, Administradores de Bases de Datos y Personal de Soporte TI.  
**Versión de Documentación:** 1.0.0  
**Fecha de Emisión:** Noviembre 2026  
**Entorno de Aplicación:** API Backend Laravel 12 / PHP 8.3 / PostgreSQL  

---

## 1. Arquitectura General y Entorno de Ejecución

El **Sistema de Información de Bienes Inmuebles (SIBI)** está diseñado como un backend de servicios desacoplado (API RESTful) sobre el framework **Laravel 12**, implementando el protocolo de autenticación y autorización mediante tokens de portador (**Laravel Sanctum**) y control de acceso basado en roles (**Spatie Laravel Permission**).

### 1.1 Arquitectura de Bases de Datos Híbrida (Multi-Conexión)
El sistema opera concurrentemente sobre dos conexiones de bases de datos relacionales en **PostgreSQL**:
1. **Conexión `ambiente` (Base de Datos Corporativa / Maestro Central):**
   - Centraliza el catálogo maestro de usuarios corporativos (`users`), registro de sistemas de la corporación (`systems`), la relación usuario-sistema (`system_user`), roles y permisos asignados (`roles`, `permissions`, `model_has_roles`), así como la infraestructura político-territorial normalizada (`states`, `municipalities`, `parishes`, `sectors`).
   - SIBI está registrado en esta base de datos bajo el identificador de sistema `REAL_ESTATE_SYSTEM_ID = 6`.
2. **Conexión `sibi` (Base de Datos Transaccional Especializada de Bienes Inmuebles):**
   - Alberga el ciclo de vida completo de regularización de tierras y adjudicación: solicitudes (`application`), solicitantes (`applicants`), entidades jurídicas (`legal_entities`), asignación de cargas y adjudicatarios (`adjudicators`), catálogo y consignación de requisitos de expediente (`requirements`, `application_expedients`), estatus transaccionales (`statuses`, `application_statuses`), auditoría de eliminaciones (`application_deletion_histories`), inspecciones técnicas (`inspections`), códigos catastrales (`cadastral_codes`, `cadastral_code_observations`), linderos (`boundaries`), bienhechurías (`improvements`, `benefactions`, `occupants`), características físicas y económicas del suelo (`land_data`), datos operativos del personal de campo (`operational_data`, `technicians`, `coordinators`), comités de tierras urbanas (`ctus`, `ctu_sectors`), tradición legal inmobiliaria (`legal_tradition`, `legal_tradition_sectors`), autoridades firmantes (`authorities`), formatos dinámicos (`document_formats`, `format_authorities`), documentos redactados (`documentations`) y protocolización registral (`protocolizations`).

```
+---------------------------------------------------------------------------------------+
|                                    CLIENTE (FRONTEND SPA)                             |
+---------------------------------------------------------------------------------------+
                                           | HTTP JSON + Bearer Token + Header: x-system_id
                                           v
+---------------------------------------------------------------------------------------+
|                                 API REST SIBI (LARAVEL 12)                            |
|  - Routing: routes/api.php                                                            |
|  - Middleware: auth:sanctum, system, role, module                                     |
|  - Controladores: ApplicationController, InspectionController, DocumentationController|
|  - Servicios: AdjudicationDocument (Motor de Sustitución), SpanishNumber              |
|  - Exportación: Barryvdh DomPDF                                                       |
+---------------------------------------------------------------------------------------+
                     |                                              |
     Conexión pgsql: ambiente                        Conexión pgsql: sibi
                     v                                              v
+-------------------------------------------+  +----------------------------------------+
|      DB AMBIENTE (Catálogo Corporativo)   |  |        DB SIBI (Operación Tierra)      |
| - users, systems, system_user             |  | - application, applicants, adjudicators|
| - roles, permissions                      |  | - inspections, cadastral_codes, plots  |
| - states, municipalities, parishes        |  | - boundaries, improvements, land_data  |
| - sectors (UD - Unidades de Desarrollo)   |  | - documentations, protocolizations     |
+-------------------------------------------+  +----------------------------------------+
```

---

## 2. Requisitos del Servidor y Entorno

### 2.1 Requisitos de Software
- **Lenguaje de Programación:** PHP `>= 8.3.0` (con CLI y FPM).
- **Extensiones PHP Obligatorias:**
  - `pdo_pgsql` y `pgsql` (Conectores nativos PostgreSQL).
  - `openssl`, `mbstring`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`.
  - `fileinfo`, `curl`.
  - `gd` o `imagick` (para soporte de Intervention Image y renderizado de firmas/croquis).
- **Motor de Base de Datos:** PostgreSQL `>= 14.0` con extensiones de ordenamiento insensible a mayúsculas/minúsculas y soporte UTF-8.
- **Gestor de Paquetes:** Composer `>= 2.7.0`.
- **Servidor Web:** Nginx `>= 1.20` o Apache `>= 2.4` con módulo `mod_rewrite` habilitado.

### 2.2 Paquetes y Librerías Principales (`composer.json`)
- `laravel/framework: ^12.0`: Núcleo de la aplicación.
- `laravel/sanctum: ^4.0`: Autenticación API Tokenable basada en base de datos.
- `spatie/laravel-permission: ^6.0`: Gestión granular de roles y permisos.
- `barryvdh/laravel-dompdf: ^3.0`: Motor de renderizado de títulos y actas de adjudicación en PDF.
- `darkaonline/l5-swagger: ^8.0`: Documentación interactiva OpenAPI/Swagger.
- `firebase/php-jwt: ^6.10`: Gestión de tokens criptográficos.
- `intervention/image: ^2.7`: Procesamiento de gráficos y croquis.
- `maatwebsite/excel: ^3.1` & `phpoffice/phpspreadsheet: ^1.29`: Exportación/importación tabular de reportes.

---

## 3. Instalación y Puesta en Marcha Paso a Paso

1. **Obtener el Repositorio de Código:**
   ```bash
   git clone <URL_REPOSITORIO>/api-sibi.git
   cd api-sibi
   ```

2. **Instalación de Dependencias PHP:**
   ```bash
   composer install --no-interaction --prefer-dist --optimize-autoloader
   ```

3. **Configuración del Archivo de Entorno (`.env`):**
   Copiar la plantilla base y ajustar credenciales:
   ```bash
   cp .env.example .env
   ```
   Configurar los parámetros de las dos conexiones PostgreSQL:
   ```env
   APP_NAME="SIBI - Bienes Inmuebles"
   APP_ENV=local
   APP_KEY=base64:ZeLX93G0tmTKcP6H5tG+utvm4eP0NpV4VzWI5aLSvgU=
   APP_DEBUG=true
   APP_URL=http://localhost:8000

   # Base de Datos Transaccional SIBI
   DB_CONNECTION=sibi
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=db_sibi
   DB_USERNAME=postgres
   DB_PASSWORD=postgres_password

   # Base de Datos Corporativa AMBIENTE
   DB_HOST_AMBIENTE=127.0.0.1
   DB_PORT_AMBIENTE=5432
   DB_DATABASE_AMBIENTE=db_ambiente
   DB_USERNAME_AMBIENTE=postgres
   DB_PASSWORD_AMBIENTE=postgres_password
   ```

4. **Generación de Llave Criptográfica:**
   ```bash
   php artisan key:generate
   ```

5. **Ejecución de Migraciones de Base de Datos:**
   ```bash
   php artisan migrate --database=sibi
   ```

6. **Poblado de Tablas y Catálogos Maestros (Seeders):**
   El comando ejecuta los seeders en orden de precedencia:
   ```bash
   php artisan db:seed --class=DatabaseSeeder
   ```
   *Seeders ejecutados:*
   - `ApplicationTypeSeeder`: Tipos de Solicitud (Urbana = 1, Rural = 2).
   - `RegularizationTypeSeeder`: Tipos de Regularización (Comercial = 1, Residencial = 2).
   - `AdjudicationSeeder`: Formas de Adjudicación (Venta Común = 1, Venta a Contado = 2, No Aplica = 3).
   - `StatusSeeder`: Los 14 estados operativos del flujo.
   - `ExpedienteSeeder`: Catálogo legal de los 12 requisitos exigidos a personas naturales y jurídicas.
   - `OperationalStaffSeeder`: Personal técnico e inspectores preconfigurados.
   - `DocumentFormatSeeder`: Plantillas legales de adjudicación singular/plural y urbana/rural.
   - `AuthoritySeeder`: Presidente y Gerentes con resoluciones de firma activa.

7. **Creación del Enlace Simbólico de Almacenamiento:**
   Permite guardar y despachar los expedientes y PDF generados en `storage/app/documentation/`:
   ```bash
   php artisan storage:link
   ```

8. **Puesta en Servicio del Servidor Local:**
   ```bash
   php artisan serve --port=8000
   ```

---

## 4. Estructura del Proyecto

```
api-sibi/
├── app/
│   ├── Enums/
│   │   ├── CurrentUseEnum.php            # Tipos de uso de terreno (Residencial, Comercial, etc.)
│   │   └── InspectionStatusEnum.php      # Estados de inspección (iniciada, culminada)
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── ApiController.php         # Controlador base (paginación, orden, serialización)
│   │   │   ├── AuthController.php        # Autenticación, sesión por token y system_id
│   │   │   ├── UserController.php        # Gestión de cuentas y roles en DB ambiente
│   │   │   ├── ApplicationController.php # Maestro de Solicitudes, filtros y código SU/SR
│   │   │   ├── ApplicantController.php   # Solicitantes (Personas Naturales y Jurídicas)
│   │   │   ├── AdjudicatorController.php # Adjudicatarios y cargas familiares
│   │   │   ├── ExpedientController.php   # Matriz de requisitos y verificación indispensable
│   │   │   ├── InspectionController.php  # Inspecciones técnicas (5 submódulos integrados)
│   │   │   ├── DocumentationController.php# Generación de título, visado, registro, protocolizado
│   │   │   ├── CtuController.php         # Comités de Tierras Urbanas y vinculación con UD
│   │   │   ├── RequirementController.php # Administración del catálogo de recaudos
│   │   │   ├── AuthorityController.php   # Autoridades firmantes corporativas
│   │   │   ├── LegalTraditionController.php # Oficinas de registro inmobiliario y tradición
│   │   │   ├── CadastralCodeController.php  # API Geográfica (Estados, Municipios, Parroquias, UD)
│   │   │   ├── DocumentFormatController.php # Plantillas dinámicas de texto legal
│   │   │   └── StatusController.php      # Catálogo y control de estados de solicitud
│   │   ├── Requests/                     # FormRequests con reglas de validación específicas
│   │   └── Traits/                       # ResponseTrait para respuestas estándar JSON
│   ├── Models/                           # Modelos Eloquent mapeados a DB sibi y DB ambiente
│   ├── Services/
│   │   └── AdjudicationDocument.php      # Motor de sustitución de tags (<$variable$>)
│   └── Support/
│       └── SpanishNumber.php             # Conversor de áreas y montos en letras (KaTeX/Castellano)
├── config/
│   ├── database.php                      # Conexiones multi-base 'sibi' y 'ambiente'
│   └── sanctum.php                       # Configuración de expiración y guards
├── database/
│   ├── migrations/                       # Esquemas DDL para tablas relacionales
│   └── seeders/                          # Catálogos base precargados
├── resources/
│   └── views/
│       └── pdf/
│           └── adjudication.blade.php    # Plantilla tipográfica oficial para DomPDF
└── routes/
    ├── api.php                           # Endpoints REST y asignación de middlewares
    └── web.php                           # Rutas por defecto del framework
```

---

## 5. Arquitectura de Base de Datos y Diagrama Entidad-Relación

### 5.1 Diagrama Entidad-Relación (Mermaid)

```mermaid
erDiagram
    users ||--o{ system_user : "posee roles en sistema"
    systems ||--o{ system_user : "habilita acceso"
    system_user ||--o{ personal_access_tokens : "emite token"

    states ||--o{ municipalities : "contiene"
    municipalities ||--o{ parishes : "contiene"
    parishes ||--o{ sectors : "divide en UD"

    sectors ||--o{ ctu_sectors : "vincula"
    ctus ||--o{ ctu_sectors : "agrupa sectores"
    sectors ||--o{ legal_tradition_sectors : "ampara"
    legal_tradition ||--o{ legal_tradition_sectors : "jurisdiccion registral"

    application }|--|| application_types : "tipo SU/SR"
    application }|--|| regularization_types : "modalidad"
    application }|--|| adjudications : "forma de adjudicacion"
    application }|--o| ctus : "adscrita a CTU"
    application }|--|| sectors : "ubicada en sector UD"

    application ||--o| applicants : "solicitante titular"
    applicants ||--o| legal_entities : "datos mercantiles si es J"

    application ||--o{ adjudicators : "adjudicatarios adicionales"
    applicants ||--o{ adjudicators : "es adjudicatario"

    application ||--o{ application_expedients : "consigna recaudos"
    requirements ||--o{ application_expedients : "evaluado en"

    application ||--o{ application_statuses : "historial de estados"
    statuses ||--o{ application_statuses : "registra estatus"

    application ||--o{ inspections : "inspecciones en sitio"
    inspections ||--o| cadastral_codes : "codigo catastral asignado"
    cadastral_codes ||--o{ plots : "datos del inmueble/calle"
    inspections ||--o| boundaries : "linderos perimetrales"
    inspections ||--o{ improvements : "bienhechurias levantadas"
    improvements ||--o| occupants : "pisatario / ocupante"
    inspections ||--o| land_data : "servicios y avaluo del suelo"
    inspections ||--o| operational_data : "acta de campo y firmas"

    application ||--o| documentations : "documento de adjudicacion"
    document_formats ||--o{ documentations : "basado en formato"
    document_formats }|--|{ authorities : "autoridad firmante"
    documentations ||--o| protocolizations : "protocolo de registro publico"
    application ||--o{ application_deletion_histories : "auditoria de eliminacion"
```

### 5.2 Diccionario Técnico de Tablas Claves

#### Conexión `ambiente`:
- **`users`:** Cuentas maestras (`id`, `fullname`, `name`, `email`, `password`, `status`).
- **`system_user`:** Tabla pivote con guard `system_user` para Sanctum y Spatie Roles (`id`, `system_id`, `user_id`, `status`).
- **`states`, `municipalities`, `parishes`, `sectors`:** Jerarquía territorial codificada según nomenclatura oficial (`code`, `name`).

#### Conexión `sibi`:
- **`application`:** Entidad central del trámite.
  - `id`: Clave primaria de texto alfanumérico generado con formato `[AÑO][TIPO][CONSECUTIVO]` (Ej: `2026SU0001` para Urbano o `2026SR0001` para Rural).
  - Llaves foráneas: `ctu_id`, `regularization_type_id`, `adjudication_id`, `application_type_id`, `state_id`, `municipality_id`, `parish_id`, `sector_id`, `neighborhood_id`, `user_id`.
  - Atributos físicos: `manzana`, `parcela`, `urb_o_sector`, `sector_text`, `date`, `notes`.
- **`applicants`:** Personas naturales o jurídicas solicitantes.
  - `applicant_type` / `person_type`: Enum ('N': Natural, 'J': Jurídica).
  - Identificación: `cedula_prefix` (V, E, J), `cedula`, `rif_prefix`, `rif`, `first_name`, `last_name`, `marital_status`, `occupation`, `phone`, `gender`, `address`.
- **`legal_entities`:** Complemento mercantil para solicitantes tipo 'J' (`business_name`, `representative_name`, `representative_id`, `representative_position`, `commercial_registry`, `volume`, `fiscal_address`).
- **`adjudicators`:** Integrantes del grupo adjudicatario (`application_id`, `applicant_id`, `relationship_id`, `is_principal`).
- **`requirements` & `application_expedients`:**
  - `requirements`: `id`, `description`, `applicant_type` ('N', 'J', 'T'), `is_required` ('S', 'N'), `is_active` (boolean).
  - `application_expedients`: Matriz pivote que almacena `application_id`, `requirement_id` y `user_id` del analista receptor.
- **`statuses` & `application_statuses`:**
  - Control de avance del flujo: 14 estados secuenciales. `ApplicationStatus::record()` registra la traza histórica con fecha y observación técnica.
- **`inspections`:** Inspección física de campo.
  - `id` (int serial), `application_id`, `inspection_date`, `start_date`, `end_date`, `status` ('iniciada', 'culminada'), `cadastral_observation` (boolean).
- **`cadastral_codes`:** Estructura oficial del código catastral.
  - Segmentos: `state_code` (2), `municipality_code` (2), `parish_code` (2), `sector_code` (3), `amb` (ámbito), `manz` (manzana), `par` (parcela), `sbp` (subparcela), `niv` (nivel), `und` (unidad).
- **`boundaries`:** Linderos del predio (`boundary_type`: 'F' Franco, 'NF' No Franco; `north`, `south`, `east`, `west`, `sketch_path`).
- **`improvements`:** Edificaciones y bienhechurías levantadas (`description`, `occupant_occupation`: 'PR', 'NP', 'AR', 'AC', 'OT'; datos de documento de bienhechuría).
- **`land_data`:** Avalúo y dotación de infraestructura urbana.
  - Servicios: `road_service`, `electricity_service`, `water_service`, `transport_service`, `phone_service`.
  - Avalúo: `topography`, `current_use`, `zoning`, `unit_price`, `land_area`, `total_price` (calculado automáticamente como `unit_price * land_area`).
- **`operational_data`:** Cierre técnico de la inspección (`technician_id`, `coordinator_id`, `committee_number`, `occupant_full_name`, `occupant_id_number`).
- **`documentations`:** Redacción final y ciclo legal de adjudicación.
  - `format_id`, `document` (cuerpo HTML/texto con variables reemplazadas), `pdf_path`, `generation_date`, `generation_time`, `review_date` (visado), `sent_to_notary_date` (remisión a registro), `is_notarized` ('S'/'N').
- **`protocolizations`:** Asiento legal registral definitivo (`registration_number`, `volume`, `protocol`, `registry_entry`, `registered`, `folio`, `quarter`, `year`, `municipality`, `office`).

---

## 6. Resumen de Controladores, Endpoints y Lógica de Negocio

Todas las rutas privadas exigen los headers HTTP:
- `Authorization: Bearer <TOKEN_SANCTUM>`
- `x-system_id: 6`
- `Accept: application/json`

### 6.1 Autenticación y Cuentas (`AuthController`, `UserController`)
- `POST /api/sign_in`: Autentica credenciales en `ambiente.users`, valida pertenencia activa en `system_user` con `x-system_id`, genera el token Sanctum y retorna los roles del usuario.
- `GET /api/is_authenticated`: Valida la integridad del token portador y refresca el estado del actor.
- `POST /api/sign_out`: Revoca y destruye el token en `personal_access_tokens`.
- `GET|POST /api/users`, `GET|PUT /api/users/{id}`, `PATCH /api/users/{id}/status`: CRUD de operadores del sistema restringido al rol `admin`. Sincroniza la cuenta en la base `ambiente` y su rol Spatie correspondiente.

### 6.2 Solicitudes (`ApplicationController`)
- `GET /api/application`: Búsqueda avanzada con filtros por ID (`ilike`), cédula del solicitante, nombre completo, rango de fechas, estado, municipio, parroquia, código catastral y paginación.
- `POST /api/application`: Crea el expediente preliminar. Valida consistencia geográfica (`state_id` -> `municipality_id` -> `parish_id` -> `sector_id`), comprueba pertenencia de CTU activo y genera el ID autonumérico (`SU` o `SR`). Registra automáticamente el estado `1` (Solicitud Recibida).
- `GET /api/application/{id}/progress`: Evalúa los flags booleanos de completitud: `solicitud`, `solicitante`, `expediente`, y autorizaciones para continuar (`can_solicitante`, `can_expediente`).
- `DELETE /api/application/{id}`: Soft delete con auditoría. Realiza una instantánea completa (JSON snapshot) del trámite en `application_deletion_histories` indicando usuario ejecutor y motivo.

### 6.3 Solicitantes y Cargas Familiares (`ApplicantController`, `AdjudicatorController`)
- `POST /api/application/{id}/person`: Asocia o actualiza la persona solicitante (cédula única con prefijo V/E/J). Actualiza la traza del estado `1` con el ID del solicitante.
- `POST /api/application/{id}/person/legal-entity`: Registra los datos mercantiles y de representación legal para solicitantes tipo `J`.
- `GET|POST /api/application/{id}/adjudicators`: Administra la lista de adjudicatarios y beneficiarios de la solicitud. Si se marca `is_principal = true`, desmarca automáticamente cualquier otro adjudicatario principal previo.

### 6.4 Verificación de Requisitos de Expediente (`ExpedientController`)
- `GET /api/requirements`: Devuelve el catálogo de 12 recaudos, indicando cuáles son obligatorios según el tipo de persona ('N', 'J', 'T').
- `PUT /api/expedients/{id}/requirements`: Recibe la lista de IDs consignados. Sincroniza la tabla pivote `application_expedients`.
- **Regla de Negocio Crítica (Aprobación Automática):** Evalúa si la solicitud cuenta con todos los recaudos indispensables (`hasAllMandatoryRequirements()`). Si es afirmativo, transiciona automáticamente la solicitud al estado `2` (Solicitud Aprobada), habilitando la fase técnica de inspección.

### 6.5 Inspección Técnica de Terreno (`InspectionController`)
Exige que la solicitud esté en estado `2` (Solicitud Aprobada). Cada submódulo es un paso prerrequisito del siguiente:
1. `POST /api/application/{id}/inspections`: Inicia el expediente de campo (estado `3` Proceso de Inspección). Solo permite una inspección activa simultánea por solicitud.
2. `POST|PUT /api/inspections/{id}/basic-info`: Guarda código catastral y datos de ubicación de la parcela. Detecta conflictos catastrales: si el código ya pertenece a otra solicitud activa, bloquea con error `409 Conflict` o permite pasar a `POST /api/inspections/{id}/observation`, cambiando el estado a `14` (Solicitud en observación).
3. `POST /api/inspections/{id}/boundaries`: Guarda linderos (Norte, Sur, Este, Oeste) y tipo de lindero ('F'/'NF'). Exige información básica registrada.
4. `POST /api/inspections/{id}/improvements`: Registra las bienhechurías y vincula o crea al ocupante en `occupants`. Exige linderos registrados.
5. `POST /api/inspections/{id}/land-data`: Registra servicios públicos disponibles, topografía, uso actual y calcula automáticamente el monto total del terreno (`unit_price * land_area`). Exige bienhechurías registradas.
6. `POST /api/inspections/{id}/operational-data` y `POST /api/inspections/{id}/culminate`: Asigna al técnico y coordinador, asocia la cédula y nombre del pisatario firmante y culmina la inspección. Transiciona la solicitud al estado `4` (Inspección Culminada).

### 6.6 Documentación, Visado y Protocolización (`DocumentationController`)
1. `GET /api/application/{id}/documentation`: Carga la plantilla activa según el tipo de predio (Urbano/Rural) y forma (Singular/Plural) mediante el servicio `AdjudicationDocument`, reemplazando variables de la solicitud, autoridades y montos en letras.
2. `POST|PUT /api/application/{id}/documentation`: Guarda el texto legal definitivo y compila el PDF mediante DomPDF en `storage/app/documentation/{id}.pdf`. Pasa a estado `5` (Doc. Adjudicación Generado).
3. `POST /api/application/{id}/documentation/visa`: Registra fecha de revisión, fecha de visado legal y abogado revisor. Pasa a estado `6` (Doc. Adjudicación Visado).
4. `POST /api/application/{id}/documentation/send-to-registry`: Asienta la fecha formal de envío a la oficina de registro público. Pasa a estado `7` (Doc. Adjudicación en registro).
5. `POST /api/application/{id}/documentation/protocolize`: Registra los datos registrales definitivos (Tomo, Folio, Protocolo, etc.) en `protocolizations` y marca `is_notarized = 'S'`. Pasa a estado `8` (Doc. Adjudicación Protocolizado).
6. `GET /api/application/{id}/documentation.pdf`: Descarga binaria del título oficial con firmas tipográficas.

---

## 7. Mantenimiento, Seguridad y Solución de Problemas

### 7.1 Mantenimiento de Caché y Configuración
Al modificar variables en `.env` o actualizar código de producción:
```bash
php artisan config:clear
php artisan route:clear
php artisan cache:clear
php artisan view:clear
```

### 7.2 Monitoreo de Logs
Los registros de actividad y errores se almacenan en `storage/logs/laravel.log`. La generación de PDF registra eventos clave con el canal `stack`:
```bash
tail -f storage/logs/laravel.log
```

### 7.3 Verificación de Transacciones y Fallos Comunes
- **Error `401 Unauthorized` / "No autenticado":**
  - Ocurre si no se envía el header `Authorization: Bearer <token>` o el token fue purgado de `personal_access_tokens`.
- **Error `403 Forbidden` / "El sistema del header no coincide con la sesión":**
  - El cliente debe enviar obligatoriamente `x-system_id: 6`. Si el usuario no tiene rol activo en `system_user` para ese sistema, la petición es rechazada por el middleware `system`.
- **Error `409 Conflict` en Inspección ("El código catastral ya pertenece a la solicitud X"):**
  - Mecanismo de salvaguarda de propiedad: dos predios no pueden tener el mismo código catastral. Si la solicitud previa fue eliminada, el sistema recupera la titularidad del código automáticamente. Si está activa, debe resolverse la duplicidad o recurrir a `observation()`.
- **Error al generar PDF (`500 Server Error` en DomPDF):**
  - Verificar permisos de escritura en `storage/app/documentation/` (`chmod 775`).
  - Asegurar la presencia de la fuente tipográfica predeterminada (`DejaVu Serif`).
