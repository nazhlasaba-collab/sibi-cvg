# MANUAL DE USUARIO DEL SOFTWARE
## [SIBI WEB – REGULARIZACIÓN Y ADJUDICACIÓN DE TIERRAS URBANAS Y BIENES INMUEBLES]

**Metodología de Ciclo de Vida de Software**  
**Versión:** 2.0.0  
**Fecha:** Noviembre 2026  
**Destinatarios:** Personal administrativo, analistas de regularización, peritos técnicos de campo, inspectores, consultoría jurídica y administradores del sistema.

---

### Objetivo del Sistema
El presente documento tiene como objetivo detallar la interacción paso a paso y la funcionalidad operativa del **Sistema de Información de Bienes Inmuebles (SIBI WEB)**, guiando al usuario a través de cada ventana, ficha, botón, campo obligatorio y validación del flujo de regularización y adjudicación de tierras urbanas y rurales.

---

### 1. ALCANCE DEL SISTEMA
El sistema abarca el ciclo de vida integral de los expedientes de regularización de tenencia de tierras:
- Recepción y registro geográfico de solicitudes de adjudicación.
- Identificación civil del solicitante y conformación de la carga familiar adjudicataria.
- Cotejo y aprobación de recaudos físicos del expediente.
- Inspección técnica catastral, peritaje de linderos, levantamiento de bienhechurías y avalúo del suelo.
- Generación automatizada del documento oficial de adjudicación, visado legal, remisión a registro inmobiliario y protocolización.
- Gestión institucional de Comités de Tierras Urbanas (CTU), catálogo catastral territorial y autoridades firmantes.

---

### 2. INGRESO AL SISTEMA
Solo el personal debidamente autorizado e incorporado en el directorio de usuarios institucionales puede acceder al sistema a través de **SIBI WEB**.

#### 2.1 Pantalla de Inicio de Sesión
El usuario debe abrir su navegador web (Google Chrome, Mozilla Firefox o Microsoft Edge) e ingresar la dirección URL oficial:
`http://localhost:5173/sign_in`

![Pantalla de Inicio de Sesión](docs/imagenes/01_login.png)

#### Pasos para el ingreso:
1. En el campo **Usuario**, el usuario debe ingresar su nombre de usuario asignado (ejemplo: `nazhla.saba`).
2. En el campo **Contraseña**, ingresar la clave secreta institucional.
3. El usuario debe hacer clic sobre el botón **Ingresar**.

#### Especificación de Botones y Controles de la Pantalla:
- **Campo Usuario (\*):** Campo obligatorio de texto donde se digita el identificador de la cuenta.
- **Campo Contraseña (\*):** Campo obligatorio enmascarado para la seguridad de la contraseña.
- **Botón Ingresar.-** Permite validar las credenciales contra la base de datos de seguridad. Si los datos son válidos, el sistema autoriza el ingreso y redirige automáticamente al **Panel Principal (Dashboard)**.

> [!NOTE]
> Si el usuario comete un error al escribir sus datos, el sistema mostrará la notificación de error: *"Usuario o contraseña incorrectos"*. Tras múltiples intentos fallidos, el usuario debe acudir a la Coordinación de Tecnología para su desbloqueo.

---

### 3. ROL USUARIO Y NAVEGACIÓN GENERAL

#### ROL USUARIO.-
- Permite registrar, consultar, editar y tramitar expedientes de regularización de tierras.
- Permite registrar inspecciones técnicas de campo y avalúos catastrales.
- Permite redactar títulos de adjudicación, gestionar su visado y protocolización.

#### Navegación General del Sistema:
Al iniciar sesión, el usuario visualiza el entorno principal compuesto por una barra lateral izquierda de navegación y la cabecera superior.

![Panel Principal del Sistema](docs/imagenes/02a_dashboard.png)

#### Menú de Navegación Lateral:
- **Ingresar a Solicitudes / Bandeja Principal:** Da acceso directo a la gestión de expedientes de regularización.
- **Ingresar a CTU:** Gestión de Comités de Tierras Urbanas comunitarios.
- **Ingresar a Usuarios:** Administración de operadores y asignación de permisos (solo administradores).
- **Ingresar a Autoridades:** Configuración del cuadro de autoridades firmantes (Presidente y Gerentes).
- **Ingresar a Catastro:** Configuración de la división político-territorial (Estados, Municipios, Parroquias, Sectores/UD).
- **Cabecera Superior:** Muestra la fecha actual y la tarjeta con el nombre del usuario conectado (*Nazhla Zielinski*), su rol activo y el botón de salida (**Cerrar Sesión**).

---

### 4. BANDEJA GENERAL DE SOLICITUDES

Para consultar las solicitudes o dar de alta un nuevo trámite, el usuario debe hacer clic en la opción **Solicitudes** del menú lateral izquierdo.

**Ruta:** `Ingresar a Solicitudes / Bandeja Principal`

![Bandeja Principal de Solicitudes](docs/imagenes/02_solicitudes_bandeja.png)

#### En la ventana principal clic en botón "+ Nueva Solicitud"

#### Especificación de Botones y Controles:
- **Botón + Nueva Solicitud.-** Ubicado en la esquina superior derecha, permite abrir la ventana de registro de expedientes en su asistente de tres fichas.
- **Buscador General.-** Permite filtrar dinámicamente por número de expediente (`2026SU0010`), cédula de identidad o nombre del solicitante.
- **Filtro de Estado.-** Menú desplegable que permite acotar el listado según el estatus del flujo:
  - *Recibida:* Solicitud inicial pendiente de verificación documental.
  - *Aprobada:* Expediente con recaudos completos listo para inspección.
  - *En Inspección:* Orden de campo abierta con perito asignado.
  - *Inspección Culminada:* Peritaje físico cerrado y aprobado.
  - *Doc. Generado / Visado / En Registro / Protocolizado:* Fases jurídicas y notariales.
  - *En Observación:* Solicitud pausada por conflicto catastral.
- **Botones de Acción por Fila (Columna Acciones):**
  - **Botón Ver / Editar (ícono lápiz/ojo).-** Permite consultar y modificar los datos cargados en las tres fichas del trámite.
  - **Botón Inspección (ícono portapapeles).-** Permite saltar directamente al módulo de inspección técnica de campo para ese expediente.
  - **Botón Documentación (ícono documento).-** Permite acceder a la generación del título legal de adjudicación.

---

### 5. REGISTRO DE NUEVA SOLICITUD (ASISTENTE DE TRES FICHAS)

Al hacer clic en el botón **+ Nueva Solicitud**, el sistema despliega el asistente secuencial de tramitación.

La ventana de registro cuenta con tres Fichas:
1. **Ficha Paso 1: Solicitud** (Datos del trámite y ubicación territorial).
2. **Ficha Paso 2: Solicitante** (Datos civiles del titular y carga familiar).
3. **Ficha Paso 3: Expediente** (Revisión y validación de recaudos físicos).

---

#### 5.1 Ficha Paso 1: Solicitud
Permite registrar los datos generales de la regularización y la ubicación del predio.

**Ingresar todos los campos obligatorios (\*).**

![Ficha Paso 1: Solicitud y Ubicación](docs/imagenes/03_nueva_solicitud.png)

#### Campos editables de la Ficha Paso 1:
- **Fecha de Solicitud (\*):** Fecha oficial en la cual el usuario consigna el trámite.
- **Tipo de Solicitud (\*):** Selector para definir si el inmueble es **Urbano** (genera nomenclatura `SU`) o **Rural** (genera `SR`).
- **Tipo de Regularización (\*):** Selección entre uso **Residencial** o **Comercial**.
- **Forma de Adjudicación:** Si es comercial, seleccionar *Venta Común* o *Venta a Contado*; si es residencial, el sistema establece *No Aplica*.
- **División Geográfica en Cascada (\*):**
  - Seleccionar **Estado** $\rightarrow$ el sistema filtra los **Municipios** disponibles.
  - Seleccionar **Municipio** $\rightarrow$ el sistema habilita las **Parroquias**.
  - Seleccionar **Parroquia** $\rightarrow$ seleccionar el **Sector / Unidad de Desarrollo (UD)**.
- **Comité de Tierras Urbanas (CTU) (\*):** Al seleccionar el sector, el sistema lista los CTU vinculados a esa demarcación comunitaria. Si existe uno solo, el sistema lo preselecciona automáticamente.
- **Manzana (\*) y Parcela (\*):** Códigos numéricos o alfanuméricos de la parcela solicitada.
- **Urbanización / Sector y Observaciones:** Datos descriptivos de referencia geográfica.

#### Especificación de Botones:
- **Botón Guardar y continuar.-** Permite validar todos los campos obligatorios de la Ficha 1, guardar la solicitud en base de datos, generar el código único del expediente (ej. `2026SU0010`) y avanzar automáticamente a la **Ficha Paso 2: Solicitante**.

---

#### 5.2 Ficha Paso 2: Solicitante y Adjudicatarios
Permite registrar los datos civiles del beneficiario titular del derecho y gestionar el grupo familiar que conformará la titularidad.

**Ingresar todos los campos obligatorios (\*).**

![Ficha Paso 2: Datos del Solicitante](docs/imagenes/04_solicitante.png)

#### Pasos para registrar al solicitante:
1. **Tipo de Persona (\*):** Seleccionar **Natural** o **Jurídica**.
2. **Cédula de Identidad (\*):** Seleccionar la nacionalidad (**V** o **E**) e ingresar el número de cédula. Si la persona ya existe en la base de datos, el sistema recuperará automáticamente sus nombres y apellidos.
3. **Datos Personales:** Completar **Nombres (\*)**, **Apellidos (\*)**, **Estado Civil**, **Ocupación**, **Teléfono (\*)**, **Sexo**, **Fecha de Nacimiento**, **Dirección Principal (\*)** y **Dirección Alternativa**.
4. Si se seleccionó persona jurídica, se debe ingresar la Razón Social, RIF, datos del Representante Legal y Tomo/Registro Mercantil.
5. El usuario debe hacer clic en el botón **Guardar Solicitante**.

---

#### 5.3 Ficha Adjudicatarios / Carga Familiar
En la parte inferior de la Ficha 2, se ubica la sección para vincular al cónyuge, hijos u otros copropietarios al expediente de adjudicación.

![Modal para Añadir Adjudicatario](docs/imagenes/05_adjudicatarios.png)

#### Pasos para añadir un adjudicatario:
1. En la tabla de adjudicatarios, hacer clic en el botón **+ Añadir adjudicatario**.
2. En la ventana modal emergente:
   - Digitar la **Cédula de Identidad (\*)** y presionar la tecla tabulador o el ícono de búsqueda.
   - Completar **Nombres (\*)** y **Apellidos (\*)**.
   - Seleccionar el tipo de **Parentesco (\*)** (Cónyuge, Hijo/a, Hermano/a, Padre/Madre, etc.).
   - Marcar la casilla **"¿Es adjudicatario principal?"** si el beneficiario compartirá la titularidad formal en el título legal emitido.
3. Clic en el botón **Guardar** del modal.
4. El sistema incorporará al familiar en la tabla del grupo adjudicatario.

#### Especificación de Botones de la Sección:
- **Botón + Añadir adjudicatario.-** Permite desplegar el formulario modal para registrar un nuevo integrante familiar.
- **Botón Guardar (en Modal).-** Valida los campos ingresados, asocia al familiar con el expediente y cierra la ventana emergente.
- **Botón Cancelar (en Modal).-** Cierra la ventana emergente descartando los datos sin guardar.
- **Botón Continuar al Paso 3.-** Ubicado en la esquina inferior derecha, valida los datos del solicitante y avanza a la **Ficha Paso 3: Expediente**.

---

#### 5.4 Ficha Paso 3: Expediente y Verificación de Requisitos
Permite cotejar y validar físicamente los documentos normativos aportados por el solicitante en su carpeta física.

![Ficha Paso 3: Verificación de Requisitos](docs/imagenes/06_expediente_requisitos.png)

#### Procedimiento de validación:
1. El analista verifica la presencia y legalidad de cada documento consignado en la carpeta física.
2. En la columna de verificación, el usuario marca la casilla de selección (**checkbox**) de cada requisito consignado:
   - *Copia legible de Cédula de Identidad (\* - Indispensable)*
   - *Constancia de Residencia emitida por la autoridad local (\* - Indispensable)*
   - *Planilla formal de solicitud de tierras*
   - *Croquis demostrativo de ubicación*
   - *Título Supletorio o Justificativo de Bienhechurías*
   - *Documentos de Compra-Venta previos*
   - *Recibos de servicios públicos (electricidad, agua)*
3. **Regla de Aprobación del Trámite:** El sistema valida que todos los recaudos marcados con asterisco (*Indispensables*) se encuentren tildados.
4. Para finalizar el registro, clic en el botón **Guardar requisitos**.

#### Especificación de Botones:
- **Botón Guardar requisitos.-** Guarda la lista de recaudos validados. Si todos los recaudos obligatorios han sido consignados, el sistema emite el mensaje de éxito y actualiza automáticamente el estatus general del trámite a **Solicitud Aprobada**, habilitando el pase a la **Inspección Técnica**.

---

### 6. MÓDULO DE INSPECCIÓN TÉCNICA DE CAMPO

Una vez que el trámite se encuentra en estatus **Aprobado**, se habilita la fase de peritaje técnico y levantamiento catastral en campo.

**Ruta:** Desde la bandeja de solicitudes, clic en el ícono de portapapeles de la solicitud (URL: `/inspections/:applicationId`).

![Módulo de Inspección Técnica de Campo](docs/imagenes/07_inspeccion_tecnica.png)

#### En la ventana de inspecciones clic en botón "+ Nueva Inspección"

#### El módulo de inspección técnica cuenta con cinco (5) Fases secuenciales:
1. **Ficha Información Básica y Catastro:**
   - Permite asentar los componentes del código catastral oficial: Ámbito (AMB), Manzana (MANZ), Parcela (PAR), Subparcela (SBP), Nivel y Unidad.
   - Permite registrar la dirección exacta de ubicación del predio.
   - `Botón Guardar Información Básica.-` Valida que no exista duplicidad catastral con otra solicitud activa.
2. **Ficha Linderos:**
   - Permite registrar el tipo de lindero (**Franco** o **No Franco**) y la colindancia física en los 4 rumbos: **Norte**, **Sur**, **Este** y **Oeste**.
   - `Botón Guardar Linderos.-` Almacena la delimitación perimetral.
3. **Ficha Bienhechurías y Ocupantes:**
   - Permite registrar la condición del ocupante (**Propietario / Pisatario / Arrendatario**).
   - Permite describir los materiales de construcción predominantes de la vivienda o local.
   - `Botón Guardar Bienhechurías.-` Registra las edificaciones existentes.
4. **Ficha Terreno y Avalúo:**
   - Permite verificar la existencia de servicios públicos (vialidad, agua, luz, aseo, transporte).
   - Permite ingresar el **Área del Terreno ($m^2$)** y el **Precio Unitario ($Bs/m^2$)**. El sistema calcula automáticamente el **Precio Total del Inmueble**.
   - `Botón Guardar Terreno.-` Almacena el cálculo económico oficial.
5. **Ficha Datos Operativos y Culminación:**
   - Permite asignar al **Técnico Inspector** que realizó el levantamiento y al **Coordinador** supervisor.
   - Permite registrar el número de acta de inspección.

#### Especificación de Botones del Módulo de Inspección:
- **Botón + Nueva Inspección.-** Permite crear una nueva orden de inspección técnica con su fecha programada de visita.
- **Botón Editar Inspección (ícono lápiz).-** Permite acceder al formulario de llenado de las 5 fases técnicas.
- **Botón Culminar Inspección.-** Permite dar por concluido el peritaje técnico. El sistema valida que todas las 5 fases se encuentren completas, cierra la inspección y actualiza el estado general a **Inspección Culminada**.

---

### 7. MÓDULO DE DOCUMENTACIÓN LEGAL, VISADO Y PROTOCOLIZACIÓN

Una vez culminada la inspección, el expediente pasa al departamento legal para la redacción y formalización del título de adjudicación.

**Ruta:** Desde la bandeja de solicitudes, clic en el ícono de documento de la solicitud (URL: `/documentation/:applicationId`).

![Módulo de Documentación Legal y Protocolización](docs/imagenes/08_documentacion.png)

#### La ventana de documentación cuenta con cuatro (4) Fichas:

#### 7.1 Ficha Documento (Generación de Título y Descarga de PDF)
- Permite seleccionar la plantilla legal oficial según el tipo de solicitud (Urbano o Rural) y número de beneficiarios (Individual o Cónyuges/Copresidentes).
- El sistema compila y redacta automáticamente el texto legal, insertando los nombres de las autoridades, datos del solicitante, metros cuadrados en letras y números, precio total y linderos exactos.
- **Botón Guardar Documento y Generar PDF.-** Permite consolidar la redacción legal y renderizar el documento PDF oficial con membretes institucionales, marcas de agua y áreas de firma.
- **Botón Descargar PDF / Imprimir.-** Permite abrir o imprimir el documento PDF generado para su firma física.

#### 7.2 Ficha Visado Legal
- Utilizada por los abogados de Consultoría Jurídica tras la revisión física del título emitido.
- Se debe ingresar la **Fecha de Revisión** y la **Fecha de Visado**.
- **Botón Visar Documento.-** Registra la aprobación jurídica y cambia el estado del trámite a **Doc. Adjudicación Visado**.

#### 7.3 Ficha Envío a Registro
- Utilizada al remitir formalmente el expediente firmado a la Notaría o Registro Público Inmobiliario.
- Se debe ingresar la **Fecha de Envío**.
- **Botón Confirmar Envío.-** Actualiza el estado a **Doc. Adjudicación en Registro**.

#### 7.4 Ficha Protocolización
- Utilizada al recibir el documento protocolizado por parte del Registro Público.
- Se deben completar los datos registrales definitivos: **Fecha de Protocolización**, **Número de Registro**, **Protocolo**, **Tomo**, **Folios (inicial y final)**, **Trimestre**, **Año** y **Oficina de Registro**.
- **Botón Completar Protocolización.-** Permite asentar definitivamente el título legal en el sistema. El trámite finaliza exitosamente alcanzando el estatus **Doc. Adjudicación Protocolizado**.

---

### 8. MÓDULOS DE ADMINISTRACIÓN Y CONFIGURACIÓN

Los usuarios con rol de **Administrador** disponen de herramientas para el mantenimiento de catálogos y parámetros del sistema.

---

#### 8.1 Gestión de Comités de Tierras Urbanas (CTU)
**Ruta:** `Ingresar a CTU` en la barra lateral.

![Módulo de Comités de Tierras Urbanas](docs/imagenes/09_ctu.png)

#### Especificación de Botones:
- **Botón + Nuevo CTU.-** Ubicado en la parte superior derecha, permite abrir el formulario de registro para dar de alta una nueva organización comunitaria de tierras (Código, Nombre, Representante, Teléfono).
- **Botón Asociar Sectores (en tabla).-** Permite vincular el comité a uno o varios sectores (Unidades de Desarrollo - UD) para que aparezca habilitado automáticamente al momento de registrar nuevas solicitudes en esa comunidad.
- **Botón Editar CTU.-** Permite modificar los datos de contacto y el estatus activo del comité.

---

#### 8.2 Administración de Usuarios y Roles
**Ruta:** `Ingresar a Usuarios` en la barra lateral.

![Módulo de Administración de Usuarios](docs/imagenes/10_usuarios.png)

#### Especificación de Botones:
- **Botón + Nuevo Usuario.-** Permite crear una nueva cuenta de operador, estableciendo su nombre, correo, usuario, contraseña inicial y rol asignado:
  - *Administrador:* Acceso irrestricto a todos los módulos y catálogos.
  - *Analista:* Registro y tramitación de solicitudes y expedientes.
  - *Técnico / Inspector:* Gestión y carga de inspecciones de campo.
  - *Supervisor:* Aprobación y visado de documentos.
- **Toggle de Estado (Activo / Inactivo).-** Permite revocar o restaurar el acceso de un funcionario al sistema sin eliminar su historial de auditoría.

---

#### 8.3 Gestión de Autoridades Firmantes
**Ruta:** `Ingresar a Autoridades` en la barra lateral.

![Módulo de Gestión de Autoridades Firmantes](docs/imagenes/11_autoridades.png)

#### Especificación de Botones:
- **Botón + Nueva Autoridad.-** Permite registrar a los titulares firmantes (Presidente o Directores Generales), indicando su cédula, nombres, apellidos, género (Presidente o Presidenta) y el número de Gaceta o Resolución de nombramiento.
- **Toggle Activo.-** Permite definir cuál es la autoridad en funciones que se estampará de forma predeterminada en los títulos legales generados.

---

#### 8.4 Catastro y División Territorial
**Ruta:** `Ingresar a Catastro` en la barra lateral.

![Módulo de Catastro y División Geográfica](docs/imagenes/12_catastro.png)

#### Especificación de Botones:
- **Selectores de Nivel en Cascada.-** Permite navegar jerárquicamente por: Estado $\rightarrow$ Municipio $\rightarrow$ Parroquia $\rightarrow$ Sector / UD $\rightarrow$ Ámbito.
- **Botón + Nuevo Sector / UD.-** Permite incorporar nuevas unidades de desarrollo con sus correspondientes códigos catastrales para habilitar la recepción de solicitudes en nuevas zonas urbanizadas.

---

### 9. GUÍA RÁPIDA DE MENSAJES Y SOLUCIÓN DE PROBLEMAS

| Mensaje en Pantalla | Causa del Problema | Acción que debe realizar el Usuario |
| :--- | :--- | :--- |
| **"Usuario o contraseña incorrectos"** | Datos de autenticación erróneos. | Verificar el teclado (bloqueo de mayúsculas) y volver a escribir la contraseña. |
| **"El sector/UD no tiene un CTU asociado"** | El sector seleccionado no cuenta con un comité asignado en el catálogo. | Acudir al menú *CTU*, buscar el comité respectivo y presionar el botón *Asociar Sectores*. |
| **"Faltan requisitos indispensables para aprobar la solicitud"** | No se han marcado todos los recaudos marcados con asterisco (*). | Revisar la carpeta física, acceder a la *Ficha Paso 3: Expediente* y marcar todos los recaudos indispensables entregados. |
| **"El código catastral ya pertenece a la solicitud [ID]"** | Existe conflicto o duplicidad territorial con otra solicitud existente. | Verificar los números de manzana y parcela. Si es un litigio o solapamiento real, utilizar el botón *Pasar a Observación*. |
| **"Debe culminar la inspección anterior antes de crear una nueva"** | Ya existe una orden técnica en proceso para el mismo trámite. | Abrir la inspección en curso, completar las 5 fases y hacer clic en *Culminar Inspección*. |
| **"Debe generar el documento antes de visarlo"** | Se intentó visar sin haber generado previamente el texto y su PDF. | En la *Ficha Documento*, revisar los datos del título y presionar *Guardar Documento y Generar PDF*. |
