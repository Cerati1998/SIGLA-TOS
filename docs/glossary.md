# Glosario · SIGLA 2.0 (TOS)

Registra el único nombre en inglés de cada término del negocio sin traducción obvia. Antes de crear un nombre en el código, consulta esta tabla; los términos nuevos se agregan cuando el usuario los aprueba.

| Término (español) | Nombre en el código (inglés) | Notas |
| --- | --- | --- |
| Sello | `seal` | Tipo de dispositivo de seguridad (H06). |
| Precinto | `container_seal` | Sello que se usa en contenedores. En H06 es un tipo aparte de `seal`, por decisión del usuario. |
| Cinta | `tape` | Tipo de dispositivo de seguridad (H06). |
| Funda | `pouch` | Bolsa del kit, con código de barras (H14). Desde T76 es un dispositivo de seguridad de la categoría `pouch` (`kind` del tipo de dispositivo): llega en un lote de su naviera y es el depósito del kit. |
| Formato (de inspección) | `inspection_sheet` | Formato de inspección que trae el kit, con su código de barras. Se guarda como `inspection_sheet_code` en la certificación (H17, aprobado por el usuario el 2026-11-17). |
| Gate out | `gate_out` | Salida de la unidad del depósito. En SIGLA 1.0 está la solicitud de retiro. |
| Remolcador | `tractor` | Unidad que jala el semirremolque (H23). |
| Semirremolque | `semi_trailer` | Unidad que lleva la carga (H23). |
| Tipo de documento | `identity` | Tabla `identities` y columna `identity_id`, catálogo SUNAT 06. |
| Tipo de dispositivo de seguridad | `security_device_type` | Tabla `security_device_types` (H06). Su clase (sello, precinto, cinta, funda u otro) es la columna `kind`. |
| Anuncio de ingreso de lotes | `security_device_announcement` | Recepción de una guía de un proveedor, para una naviera, con uno o más lotes (H37). En pantalla se dice siempre «anuncio de ingreso de lotes», para no confundirlo con otros anuncios de ingreso (de contenedores, de unidades). Antes de H37 era el origen de un solo lote. |
| Lote | `security_device_lot` | Dispositivos de seguridad de un mismo tipo y una misma serie, dentro de un anuncio de ingreso de lotes (H07, H37). |
| Dispositivo de seguridad | `security_device` | Cada unidad con su serie única y su estado (H07). |
| Inicio de serie | `series_prefix` | Letras y números con que empieza la serie, por ejemplo GSW (H07). |
| Final de serie | `series_suffix` | Letras opcionales con que termina la serie, por ejemplo la A de GWF00100A (H07). |
| Correlativo | `series_start`, `series_end` | Número que, con el prefijo de la serie y los ceros, forma la serie de un dispositivo (H07). |
| Guía (de remisión) | `dispatch_number` | Número de la guía con que llegó el lote (H07). |
| Solicitud de retiro | `gate_out_request` | Solicitud de SIGLA 1.0 que se consulta por booking y contenedor (H05). Su número es `reference`. |
| Cliente (operador) | `client` | Operador de la solicitud de retiro (H05). |
| Embarcador | `shipper` | Dueño de la carga, cliente de la naviera (H05). Desde H60 tiene su catálogo, tabla `shippers` (2026-12-14). |
| Nave | `vessel` | Buque que lleva la carga; catálogo `vessels` (H57, aprobado por el usuario el 2026-12-14). |
| Número IMO | `imo_number` | Número de 7 dígitos que identifica a una nave (H57, 2026-12-14). |
| Call sign | `call_sign` | Señal de llamada de la nave, con letras y números, como la forma la ITU (H57, 2026-12-14). |
| Tipo de nave | `VesselType` | Enum: `container`, `bulk` y `tanker`, en pantalla Container, Bulk y Tanker (H57, 2026-12-14). |
| Viaje (de la nave) | `voyage` | Número del viaje de una nave, como 643N (H58, aprobado por el usuario el 2026-12-14). |
| Anuncio de nave | `vessel_call` | La llegada de una nave en un viaje, con su ETA; tabla `vessel_calls` (H58, aprobado por el usuario el 2026-12-14). En pantalla se dice siempre «anuncio de nave», para no confundirlo con el anuncio de ingreso de lotes. |
| Fecha de retiro | `dispatched_at` | Cuándo salió la unidad del depósito, `fecha_despacho` de SIGLA 1.0 (H60). |
| Brevete | `license` | Licencia de conducir. En los conductores locales es el DNI con una letra delante (H05). |
| Carrocería | `body` | Tipo de carrocería del vehículo que trae SIGLA 1.0, como REMOLCADOR o PLATAFORMA (H05). |
| Activado para despacho | `activated_at`, `activated_by` | Marca de un dispositivo de seguridad, aparte de su estado, que se pone cuando la naviera confirma su activación: cuándo y quién lo activó (H29). |
| A granel | `bulk` | Despacho de dispositivos sueltos, sin kit (H30). |
| Asignación interna o externa | `assignment` (`internal`, `external`) | Lado al que va un dispositivo de un tipo que se reparte, como la cinta de inspección (T55). En un kit, lo da el campo donde se escanea (H14). |
| Asignación | `certification` | Vincular una solicitud de retiro con su kit crea la certificación; no hay tabla aparte (H17, aprobado por el usuario el 2026-11-20). |
| Inspección interna o externa | `inspection` (`internal`, `external`) | Las secciones de un tipo de una certificación, que se fotografían en cualquier orden o en paralelo. Usa el tipo de la sección, `CertificationSectionType` (H18, aprobado por el usuario el 2026-11-20). |
| Sección de una certificación | `certification_step` | Copia fija de una sección del catálogo en la certificación, con los dispositivos del kit colocados en ella (H18, aprobado por el usuario el 2026-11-20). |
| Foto (de una sección) | `certification_photo` | Foto de un paso, con su miniatura (H18, aprobado por el usuario el 2026-11-20). |
| Reapertura | `certification_reopening` | Volver a abrir una certificación cerrada, con su motivo (H19, aprobado por el usuario el 2026-11-20). |
| Sección de checkpoint | `checkpoint` | Tercer tipo de sección del catálogo, junto a interna y externa, en `CertificationSectionType`. No lleva dispositivos propios (H33, aprobado por el usuario el 2026-11-24). |
| Sección de reporte naviera | `shipping_report_section` | Columna del reporte que pide la naviera (H59), con su nombre en el archivo de la naviera («Damper1 Superior») y el tipo de dispositivo que toma del kit; tabla `shipping_report_sections`. No es una sección de inspección (H11) (H61, pedido por el usuario el 2026-12-14). |
| Qué pide el paso (del checkpoint) | `checkpoint_kind` (`photos`, `verification`) | Si el paso pide fotos o verifica series. Enum `CheckpointSectionKind` (H33, aprobado por el usuario el 2026-11-24). |
| Secciones que verifica | `certification_section_verifications` | Secciones internas o externas cuyas series muestra un paso de verificación. Relación `verifiedSections` (H33, aprobado por el usuario el 2026-11-24). |
| Checkpoint | `checkpoint` | Tabla `checkpoints`. Uno por certificación: nace la primera vez que alguien abre la unidad y guarda la foto del contenedor, las observaciones y quién lo cerró y cuándo (H34, aprobado por el usuario el 2026-11-24). |
| Paso del checkpoint | `checkpoint_step` | Copia de una sección de checkpoint del catálogo en el checkpoint, con su orden y lo que pide, fotos o verificación (H34, aprobado por el usuario el 2026-11-24). |
| Foto del checkpoint | `checkpoint_photo` | Foto de un paso de fotos, o foto extra del último paso, sin paso, con quién la subió y cuándo (H34, aprobado por el usuario el 2026-11-24). |
| Marca (de una serie) | `checkpoint_mark` (`is_correct`) | Correcta o incorrecta, para cada serie de un paso de verificación, con quién la marcó y cuándo (H34, aprobado por el usuario el 2026-11-24). |
| Foto del contenedor | `container_photo_path` | Columnas del checkpoint con la foto opcional del contenedor, su miniatura, quién la tomó y cuándo. No lee el número (H34, aprobado por el usuario el 2026-11-24). |
| Observaciones (del checkpoint) | `observations` | Texto opcional del último paso del checkpoint (H34, aprobado por el usuario el 2026-11-24). |
| Reinspección | `reinspection` | Tabla `reinspections`. La inicia el checkpoint con un motivo cuando hay series incorrectas; guarda quién la inició y la cerró, y cuándo. Un checkpoint puede tener varias (H35, aprobado por el usuario el 2026-11-26). |
| Dispositivo a reemplazar (de la reinspección) | `reinspection_device` | Tabla `reinspection_devices`. Cada serie incorrecta de una reinspección, con la sección de la certificación donde está y su reemplazo cuando se hace (H35, aprobado por el usuario el 2026-11-26). |
| Sección reabierta | `reopened step` | La sección de la certificación donde quedó una serie incorrecta. No es una tabla: sale de los dispositivos a reemplazar. `Reinspection::reopenedStepIds()` (H35, aprobado por el usuario el 2026-11-26). |
| En reinspección (estado) | `in_reinspection` | Estado de la certificación en Asignaciones mientras tiene una reinspección abierta. Se calcula, no se guarda. `CertificationStatus::InReinspection` (H35, aprobado por el usuario el 2026-11-26). |
| Serie reemplazada (en el checkpoint) | `checkpoint_marks.reinspection_id` | La marca de la serie nueva que trajo una reinspección: la que verifica la segunda vuelta (H35, aprobado por el usuario el 2026-11-26). |
| Marca superada | `checkpoint_marks.superseded_by_reinspection_id` | La marca incorrecta de la serie que salió. Se conserva, pero ya no cuenta para cerrar (H35, aprobado por el usuario el 2026-11-26). |
| Iniciado por (del checkpoint) | `checkpoints.started_by` | Quién abrió la unidad por primera vez en «Registrar checkpoint», cuando nace el checkpoint (H36, aprobado por el usuario el 2026-11-26). |
| Sin reinspección (del paso de verificación) | `skips_reinspection` | Una ✗ en ese paso no pide reinspección: el checkpoint se cierra con una observación obligatoria. Lo marca el admin en la sección; el paso del checkpoint lo copia (T93, aprobado por el usuario el 2026-11-27). |
| Estado del checkpoint | `CheckpointStatus` (`in_progress`, `in_reinspection`, `closed`, `closed_with_observation`) | En proceso, En reinspección, Cerrado o Cerrado con observación (este último, T93, aprobado por el usuario el 2026-11-27). Se calcula, no se guarda (H36, aprobado por el usuario el 2026-11-26). Lo empezado y sin terminar se llama «En proceso» en todo el sistema, nunca «A medias» (decisión del usuario del 2026-11-26). |
| Dispositivo extra | `extra device` | Dispositivo de un despacho a granel con motivo Operación, enlazado al kit de una certificación, usado o sin usar. Consulta `Certification::extraDevices()` (H38, aprobado por el usuario el 2026-11-24). |
| Reemplazo (de un dispositivo) | `security_device_replacement` | Cambio de un dispositivo del kit, ya colocado en una sección, por un dispositivo extra del mismo tipo, con su motivo (H38, aprobado por el usuario el 2026-11-24). |
| Modo de despacho | `dispatch_mode` (`random`, `linear`) | Si los dispositivos de una naviera salen en cualquier orden (Aleatorio) o en orden de correlativo, sin saltarse ninguno (Lineal), al armar un kit y al despachar a granel. Enum `DispatchMode` (T82, pedido por el usuario el 2026-11-25). |
| Modelo de dispositivo GPS | `gps_device_model` | Tabla `gps_device_models`, modelo `GpsDeviceModel`: el modelo de un candado, una cerradura o un GPS portátil, como Hunter Block (H39, aprobado por el usuario el 2026-11-27). |
| Marca (del modelo GPS) | `brand_id` | Un proveedor (`providers`); la relación es `brand()` (H39, aprobado por el usuario el 2026-11-27). |
| Categoría (del modelo GPS) | `category` | Enum `GpsDeviceCategory`: `container_lock` (candado para contenedor), `door_lock` (cerradura de puerta), `light_vehicle_lock` (candado para unidad liviana), `portable_lock` (candado portátil), `portable_tracker` (GPS portátil) y `hopper_control` (control de tolva). Lista fija, sin pantalla (H39, aprobado por el usuario el 2026-11-27). |
| Apertura (del modelo GPS) | `opening_type` | Enum `GpsOpeningType`: `remote` (remota), `manual` (manual) y `none` (sin apertura) (H39, aprobado por el usuario el 2026-11-27). |
| Código de producto y código de tipo (del proveedor de monitoreo) | `monitoring_product_code`, `monitoring_device_type_code` | Los que reporta la plataforma de monitoreo por cada equipo: `IdProducto` e `IdTipoDispositivo` en 24HM (H39, aprobado por el usuario el 2026-11-27). |
| Dispositivo GPS | `gps_device` | Tabla `gps_devices`, modelo `GpsDevice`: cada candado o GPS físico, como HBR140 (H40, aprobado por el usuario el 2026-11-27). |
| Código (del dispositivo GPS) | `code` | El que lleva el equipo y el `Alias` de 24HM; se guarda en mayúsculas (H40, aprobado por el usuario el 2026-11-27). |
| ID de 24HM | `monitoring_asset_id` | El `IdActivo` del dispositivo en 24HM (H40, aprobado por el usuario el 2026-11-27). |
| Propiedad (del dispositivo GPS) | `ownership` | Enum `GpsDeviceOwnership`: `own` (propio) y `rented` (alquilado) (H40, aprobado por el usuario el 2026-11-27). |
| Proveedor del alquiler | `rental_provider_id` | Un proveedor (`providers`); la relación es `rentalProvider()` (H40, aprobado por el usuario el 2026-11-27). |
| Estado (del dispositivo GPS) | `status` | Enum `GpsDeviceStatus`: `available` (Disponible), `dispatched` (Despachado; H44, aprobado por el usuario el 2026-12-02), `installed` (Instalado) y `removed` (Retirado; H45, aprobados por el usuario el 2026-12-02) e `in_maintenance` (En mantenimiento; H47, aprobado por el usuario el 2026-12-02), y `reserved` (Reservado; H53, aprobado por el usuario el 2026-12-11). Desactivado es `deleted_at` (H40, aprobado por el usuario el 2026-11-27). |
| Asignación (de un dispositivo GPS) | `gps_device_assignment` | Tabla `gps_device_assignments`, modelo `GpsDeviceAssignment`: con qué kit y en qué despacho salió el candado. Activa mientras `released_at` es null (H44, aprobado por el usuario el 2026-12-02). |
| Destino (de la asignación) | `destination` | Enum `GpsDeviceDestination`, por ahora solo `kit` (H44, aprobado por el usuario el 2026-12-02). |
| Movimiento (de un dispositivo GPS) | `gps_device_movement` | Tabla `gps_device_movements`, modelo `GpsDeviceMovement`: cada cambio de estado, con su tipo (`GpsDeviceMovementType`: `dispatch` despacho, `installation` instalación, `checkpoint_removal` retiro en el checkpoint, `annulment_reuse` y `annulment_removal` anulación con «Reutilizar» y con «Inhabilitar»; H45, aprobados por el usuario el 2026-12-02; `maintenance_departure` salida a mantenimiento y `maintenance_return` retorno de mantenimiento; H47, aprobados por el usuario el 2026-12-02; `manual_removal` retiro manual y `warehouse_return` retorno a bodega; H46, aprobados por el usuario el 2026-12-03; `reassignment_removal` el que sale por una reasignación y `reassignment_entry` el que entra; H48, aprobados por el usuario el 2026-12-03; `reservation` reserva y `reservation_release` liberación de la reserva, con su motivo; H53, aprobados por el usuario el 2026-12-11) y, si fue confirmado, asumido o manual, su origen (`GpsDeviceMovementOrigin`: `confirmed` y `assumed`; H45, aprobado por el usuario el 2026-12-02; `manual`; H46, aprobado por el usuario el 2026-12-03). No se edita ni se borra (H44, aprobado por el usuario el 2026-12-02). |
| Viaje, hito y recorrido (de un dispositivo GPS) | `trip`, `milestone`, `history` | El recorrido de un candado lo arma `DescribeGpsDeviceHistory` y no se guarda: un viaje por cada asignación a un kit, hasta que bodega confirma su retorno, con sus hitos (los movimientos del candado y la certificación, el checkpoint y las reinspecciones de su unidad), y sus mantenimientos entre viajes (H49, aprobados por el usuario el 2026-12-03). |
| Origen del retiro (de un dispositivo GPS) | `removal_origin` | Enum `GpsDeviceRemovalOrigin`: cómo quedó Retirado un candado. Se calcula desde su último retiro, no se guarda: `checkpoint_confirmed` (Checkpoint · confirmado), `checkpoint_assumed` (Checkpoint · asumido), `manual` (Manual) y `annulment` (Anulación) (H46, aprobado por el usuario el 2026-12-03), y `reassignment` (Reasignación) (H48, aprobado por el usuario el 2026-12-03). |
| Mantenimiento (de un dispositivo GPS) | `gps_device_maintenance` | Tabla `gps_device_maintenances`, modelo `GpsDeviceMaintenance`: la salida de un candado a mantenimiento y su retorno. En curso mientras `returned_on` es null (H47, aprobado por el usuario el 2026-12-02). |
| Foto de referencia | `photo_path`, `thumbnail_path` | La foto del dispositivo GPS y su miniatura, en el S3 de SILO (H40, aprobado por el usuario el 2026-11-27; T99). |
| Retención de fotos | `photo_retention_days` | Días que la empresa guarda las fotos de evidencia, de 360 a 730; vacío vale 730 (H43, aprobado por el usuario el 2026-12-01). |
| Plazo de certificación | `certification_time_limit_minutes` | Minutos que debería tardar una certificación, del inicio a su último cierre, de 10 a 240; 45 por defecto. Un dato de la empresa (H55, aprobado por el usuario el 2026-12-11). |
| Reporte | `report` (`App\Services\Reports`) | Una consulta con vista previa en pantalla que se exporta a Excel: el de certificaciones (H55) y el de despachos de kits (H56) (aprobado por el usuario el 2026-12-11). |
| Dashboard | `dashboard` | El Inicio con los indicadores y los gráficos de una sucursal y un período (H54, aprobado por el usuario el 2026-12-11). |
| Foto vencida | `purged` (`purged_at`) | Foto de evidencia cuyos archivos se borraron del S3 de SILO al vencer su retención; el registro queda con la fecha del borrado. El comando es `photos:purge-expired` (H43, aprobado por el usuario el 2026-12-01). |
| Último reporte (de 24HM) | `last_reported_at`, `last_latitude`, `last_longitude`, `last_address`, `service_status`, `operational_status`, `supply_voltage` | Lo que 24HM dice del dispositivo GPS en su último reporte: fecha y hora (UTC), posición, dirección, estados y voltaje (H42, aprobado por el usuario el 2026-11-27). |
| Última verificación | `last_checked_at` | Cuándo se consultó a 24HM por última vez con éxito (H42, aprobado por el usuario el 2026-11-27). |
| Conectividad | `GpsConnectivity` | Enum: `connected` (Conectado, reportó hace menos de 24 horas), `no_signal` (Sin señal) y `unchecked` (Sin verificar) (H42, aprobado por el usuario el 2026-11-27). |
| Cliente de 24HM | `Gps24hmClient`, `MonitoringReport` | La clase que habla con el servicio SOAP de 24HM y el último reporte que devuelve (H42, aprobado por el usuario el 2026-11-27). |
| Reporte GPS (del viaje) | `gps_trip_report` | Tabla `gps_trip_reports`, modelo `GpsTripReport`: lo que 24HM reportó de un candado desde que se instaló en una unidad hasta que se retiró. Estado: enum `GpsTripReportStatus`, `pending` (Consultando), `ready` (Listo), `empty` (Sin datos) y `failed` (Con error) (H50, aprobado por el usuario el 2026-12-03). |
| Viaje con su reporte | `GpsTrip` | La instalación, el retiro y el reporte GPS de un candado con una unidad; no se guarda (H50, aprobado por el usuario el 2026-12-03). |
| Punto, posición y evento (de 24HM) | `MonitoringPoint`, `positions`, `events` | Dónde estaba el candado en un momento; un evento lleva además su nombre, como «BARRA ABIERTA» (H50, aprobado por el usuario el 2026-12-03). |
| Trazabilidad y puntos recorridos (del PDF) | `traceability`, `rows` | La hoja final del PDF de la certificación y su tabla (H50, aprobado por el usuario el 2026-12-03). |
| Estado (de un punto) | `GpsTripPointState` | Enum: `moving` (En movimiento), `parked` (Estacionado) y `long_stop_start` (Inicio parada prolongada). Se calcula con la velocidad, no se guarda (H50, aprobado por el usuario el 2026-12-03). |
| Plataforma de monitoreo | `MonitoringPlatform` | Interfaz de la plataforma a la que reportan los dispositivos GPS; hoy la única es 24HM (`Gps24hmClient`). Otro proveedor suma su propio cliente (H42, decisión del usuario del 2026-11-27). |
