<?php

global $CFG;
require_once($CFG->dirroot.'/app/subscribe/lib.php');

$string['pluginname'] = 'Servicio de suscripción';

// Capabilities.
$string['subscribe:managesubscribe'] = 'Gestionar las instancias del servicio de suscripción';
$string['subscribe:manageplan'] = 'Gestionar los planes, los elementos de plan y las ofertas';
$string['subscribe:managesubscriptions'] = 'Gestionar las suscripciones de los usuarios';
$string['subscribe:viewall'] = 'Ver todos los planes, ofertas y suscripciones (solo lectura)';
$string['subscribe:viewplan'] = 'Ver un plan de suscripción';
$string['subscribe:viewoffer'] = 'Ver una oferta de suscripción';
$string['subscribe:applytooffer'] = 'Suscribirse a una oferta';

// Privacy.
$string['privacy:metadata:subscription'] = 'Las suscripciones de los usuarios a las ofertas de los planes de suscripción.';
$string['privacy:metadata:subscription:userid'] = 'El usuario suscrito.';
$string['privacy:metadata:subscription:planid'] = 'El plan contratado.';
$string['privacy:metadata:subscription:offerid'] = 'La oferta elegida en el plan.';
$string['privacy:metadata:subscription:durationtime'] = 'La duración contratada, en meses.';
$string['privacy:metadata:subscription:timecreated'] = 'La fecha de la primera suscripción.';
$string['privacy:metadata:subscription:timemodified'] = 'La fecha de inicio del período de suscripción en curso.';
$string['privacy:metadata:subscription:admin_suspended'] = 'Indica si la suscripción ha sido suspendida por un administrador.';
$string['privacy:metadata:subscription:shopbillitemid'] = 'La línea de factura de la tienda que pagó la suscripción (los datos de facturación los conserva la tienda).';
$string['privacy:metadata:subscription:deleted'] = 'Indica si la suscripción ha sido revocada.';
$string['privacy:metadata:history'] = 'El historial de cambios de oferta y de duración de las suscripciones de los usuarios.';
$string['privacy:metadata:history:subscriptionid'] = 'La suscripción modificada.';
$string['privacy:metadata:history:fromofferid'] = 'La oferta anterior.';
$string['privacy:metadata:history:fromdurationtime'] = 'La duración anterior.';
$string['privacy:metadata:history:toofferid'] = 'La nueva oferta.';
$string['privacy:metadata:history:todurationtime'] = 'La nueva duración.';
$string['privacy:metadata:history:timemodified'] = 'La fecha del cambio.';
$string['privacy:metadata:subscribe'] = 'Las instancias del servicio de suscripción y el usuario que las creó.';
$string['privacy:metadata:subscribe:ownerid'] = 'El usuario que creó la instancia del servicio de suscripción.';
$string['privacy:metadata:subscribe:name'] = 'El nombre de la instancia del servicio de suscripción.';
$string['privacy:metadata:subscribe:timecreated'] = 'La fecha de creación de la instancia del servicio de suscripción.';

$string['addsubscribe'] = 'Añadir una instancia de servicio de suscripción';
$string['editsubscribe'] = 'Modificar la instancia de servicio de suscripción';

$string['available'] = 'Disponible';
$string['addsubscription'] = 'Añadir una suscripción de usuario';
$string['editsubscription'] = 'Actualizar la suscripción del usuario';
$string['apparence'] = 'Apariencia';
$string['backoffice'] = 'Backoffice';
$string['disabled'] = 'Desactivado';
$string['gotobackoffice'] = 'Gestionar los servicios de suscripción';
$string['services'] = 'Servicios';
$string['features'] = 'Funcionalidades';
$string['subscribe'] = '¡Me suscribo!';
$string['subscribes'] = 'Instancias de servicio de suscripción';
$string['noinstances'] = 'No hay ninguna instancia de servicio de suscripción disponible';
$string['nosubscriptions'] = 'No tiene ninguna suscripción en este sitio.';
$string['seemore'] = '¡Saber más!';
$string['noplans'] = '¡No hay ningún plan activo disponible por el momento!';
$string['plan'] = 'Plan de suscripción';
$string['plans'] = 'Planes de suscripción';
$string['planitems'] = 'Elementos de plan';
$string['newplan'] = 'Nuevo plan';
$string['addplan'] = 'Añadir un plan';
$string['editplan'] = 'Modificar el plan';
$string['exportasyaml'] = 'Exportar en YAML';
$string['offer'] = 'Oferta del plan';
$string['offername'] = 'Nombre de la oferta';
$string['offers'] = 'Ofertas';
$string['newoffer'] = 'Nueva oferta';
$string['addoffer'] = 'Añadir una oferta';
$string['editoffer'] = 'Actualizar la oferta';
$string['planitem'] = 'Elemento de plan';
$string['addplanitem'] = 'Añadir un elemento de plan';
$string['editplanitem'] = 'Modificar el elemento de plan';
$string['go'] = 'Aceptar';
$string['itemtype'] = 'Tipo de elemento';
$string['itemvaluetype'] = 'Tipo de valor';
$string['itemname'] = 'Nombre del elemento';
$string['feature'] = 'Funcionalidad';
$string['service'] = 'Servicio';
$string['noplanavailable'] = 'No hay ningún plan disponible para las suscripciones';
$string['newinstance'] = 'Nueva instancia de servicio de suscripción';
$string['newplanitem'] = 'Nuevo elemento de plan';
$string['updateplanitem'] = 'Actualizar el elemento de plan';
$string['enabled'] = 'Activado';
$string['duration'] = 'Duración';
$string['startingdate'] = 'Fecha de inicio';
$string['managesubscriptions'] = 'Gestionar las suscripciones de los usuarios';
$string['subscriptions'] = 'Suscripciones';
$string['mysubscriptions'] = 'Mis suscripciones';
$string['shop'] = 'Instancia de tienda asociada';
$string['shortname'] = 'Nombre corto';
$string['shortname_help'] = 'El nombre corto es necesario para los servicios web. Tiene un máximo de 16 caracteres y no debe contener espacios ni caracteres especiales, salvo \'_\'.';
$string['owner'] = 'Propietario de la instancia';
$string['subscribeinstance'] = 'Instancia';
$string['offerbgcolor'] = 'Color de fondo de la oferta';
$string['offerbgcolor_desc'] = 'Elija un color de fondo para la oferta ';
$string['offercolor'] = 'Color del texto de la oferta';
$string['offercolor_desc'] = 'Elija un color de texto para la oferta ';
$string['int'] = 'Valor entero';
$string['float'] = 'Valor decimal';
$string['bool'] = 'Valor verdadero / falso';
$string['string'] = 'Valor de texto';
$string['suspended'] = 'Suspendida';
$string['subscribeuser'] = 'Suscribir a un usuario';
$string['subscribers'] = 'Suscriptores';
$string['todate'] = 'Hasta el ';
$string['fromdate'] = 'Desde el ';
$string['minengagement'] = 'Duración mínima de compromiso ';
$string['monthlyrate'] = 'Tarifa mensual ';
$string['yearlydiscountadmin'] = 'Descuento anual ';
$string['yearlydiscount'] = '¡Ahorre un {$a} % suscribiéndose por un año completo!';
$string['onemonthoption'] = 'Un mes';
$string['threemonthsoption'] = 'Tres meses';
$string['oneyearoption'] = 'Un año';
$string['to'] = 'Hasta ';
$string['freeoffertext'] = 'Está a punto de elegir una oferta gratuita. Esta oferta no tiene límite de duración, y usted es libre de eliminar su cuenta en cualquier momento.';

$string['managerrolename'] = 'Gestor de suscripciones';
$string['managerroledesc'] = 'Rol encargado de gestionar las ofertas de suscripción y de supervisar las suscripciones';
$string['subscriberrolename'] = 'Suscriptor';
$string['subscriberroledesc'] = 'Rol de los suscriptores';
$string['confirmdeletesubscribe'] = '¿Realmente desea eliminar la instancia de servicio de suscripción «{$a}»?';
$string['confirmdeleteplan'] = '¿Realmente desea eliminar el plan «{$a}»? Sus elementos, ofertas y suscripciones también se eliminarán.';
$string['errormonthlyrate'] = 'La tarifa mensual debe ser un importe positivo (0 para una oferta gratuita).';
$string['errormonthlyratedecimals'] = 'La tarifa mensual admite como máximo 2 decimales.';
$string['matrix'] = 'Matriz del plan';
$string['matrix_desc'] = 'Cada fila es un elemento de plan y cada columna una oferta del plan. Haga clic en un valor para modificarlo. Los elementos y las ofertas se gestionan en sus propias páginas.';
$string['matrixnooffers'] = 'Este plan aún no tiene ninguna oferta: añada ofertas para rellenar la matriz.';
$string['matrixnoitems'] = 'Este plan aún no tiene ningún elemento: añada elementos de plan para rellenar la matriz.';
$string['editmatrix'] = 'Modificar la matriz del plan';
$string['notset'] = 'No definido';
$string['free'] = 'Gratis';
$string['month'] = 'mes';
$string['unavailable'] = 'No disponible';
$string['planitemspasted'] = '{$a} elemento(s) de plan pegado(s). Los valores de las ofertas deben definirse en este plan.';
$string['confirmdeleteplanitem'] = '¿Realmente desea eliminar el elemento de plan «{$a}»?';
$string['confirmdeleteoffer'] = '¿Realmente desea eliminar la oferta «{$a}»?';
$string['enddate'] = 'Fecha de fin';
$string['active'] = 'Activa';
$string['expired'] = 'Caducada';

$string['cachedef_pro'] = 'Almacena en caché algunas opciones y datos relacionados con las ofertas pro';

// App binding, offer roles and seats.
$string['cachedef_uservalues'] = 'Valores de los elementos de plan a los que tiene derecho cada usuario';
$string['syncseatstask'] = 'Reconciliación de las plazas y de los roles de oferta';
$string['privacy:metadata:subscription:ownerid'] = 'El usuario que pagó la plaza y que puede (re)asignarla.';
$string['privacy:metadata:subscription:timestart'] = 'El inicio del período de validez en curso de la plaza.';
$string['privacy:metadata:subscription:timeend'] = 'El fin del período de validez en curso de la plaza.';

$string['noapp'] = 'Ninguna (servicios fuera de Moogwai)';
$string['appcomponent'] = 'Aplicación servida';
$string['appcomponent_help'] = 'La aplicación que vende este servicio de suscripción. La aplicación declara en su manifiesto (db/subscribe.php)
las claves de elementos de plan que lee y los roles en los que pueden acabar las ofertas. Solo se proponen las aplicaciones instaladas que incluyen un manifiesto.';
$string['appcomponentlocked'] = 'La aplicación servida no se puede cambiar mientras haya plazas activas.';
$string['autoassignbuyer'] = 'Dar la primera plaza al comprador';
$string['autoassignbuyer_help'] = 'Si esta opción está activada, la primera plaza de una compra que no se asigna a un participante designado
se asigna al comprador. Las demás plazas quedan sin asignar, y el comprador las asigna desde la página «Mis plazas».';

$string['offerrole'] = 'Rol otorgado';
$string['offerrole_help'] = 'El rol de aplicación en el que acaban los suscriptores a esta oferta, en el contexto de la aplicación. Solo se proponen los roles declarados
por el manifiesto de la aplicación y existentes en el sitio.';
$string['norole'] = 'Sin rol (solo valores)';
$string['missingrole'] = '{$a} (rol ausente)';
$string['errorofferrole'] = 'El rol {$a} no existe o no está declarado por la aplicación: la oferta no se puede poner a disposición.';

$string['errorseatnotfree'] = 'Esta plaza ya está asignada.';
$string['errorseatuser'] = 'Este usuario no existe.';
$string['errorseatalreadyinplan'] = 'Este usuario ya tiene una plaza activa en este plan.';
$string['errorseatusernotfound'] = 'No se ha encontrado ninguna cuenta única para «{$a}».';

$string['coverage'] = 'Cobertura de la aplicación';
$string['coveragenoapp'] = 'Este servicio de suscripción no sirve a ninguna aplicación.';
$string['coverageapp'] = 'Aplicación servida: {$a}';
$string['coveragenomanifest'] = 'La aplicación {$a} no incluye ningún manifiesto (db/subscribe.php): todavía no se ha declarado ninguna clave ni ningún rol.';
$string['coveragefeatures'] = 'Claves de elementos de plan';
$string['coveragedeclared'] = 'Declarada por la aplicación';
$string['coverageok'] = 'Implementada y vendida';
$string['coveragetypemismatch'] = 'El tipo de valor difiere de la declaración de la aplicación';
$string['coveragenotsold'] = 'Implementada, en ningún plan';
$string['coveragenotimplemented'] = 'Vendida, no implementada por la aplicación';
$string['coverageservice'] = 'Servicio (fuera de la aplicación)';
$string['importfeaturesinto'] = 'Añadir al plan las claves declaradas que faltan';
$string['importfeatures'] = 'Importar';
$string['featuresimported'] = '{$a} elemento(s) de plan importado(s). Revise sus etiquetas públicas.';
$string['coverageroles'] = 'Roles de oferta';
$string['coverageroleexists'] = 'Existe';
$string['coveragerolemissing'] = 'No creado por la aplicación';
$string['coverageappcontext'] = 'Asignable en el contexto de la aplicación';
$string['coveragerolecontext'] = 'El rol no está permitido en el nivel de contexto de la aplicación';
$string['coverageoffers'] = 'Ofertas por revisar';
$string['coverageofferwithoutrole'] = 'ningún rol otorgado';
$string['coverageofferroleundeclared'] = 'el rol {$a} no está declarado por la aplicación';

$string['myseats'] = 'Mis plazas';
$string['noseats'] = 'No ha comprado ninguna plaza.';
$string['myseats_help'] = 'Las plazas que ha comprado. Asigne una plaza libre introduciendo el nombre de usuario o el correo electrónico de una cuenta existente.
Liberar una plaza se la retira de inmediato a su titular y la deja disponible para otra persona.';
$string['beneficiary'] = 'Titular';
$string['unassignedseat'] = 'Plaza sin asignar';
$string['seatwho'] = 'Nombre de usuario o correo electrónico';
$string['assignseat'] = 'Asignar la plaza';
$string['releaseseat'] = 'Liberar';
$string['confirmreleaseseat'] = '¿Retirar esta plaza a {$a}? El acceso que da la plaza se detiene de inmediato.';
$string['confirmdeletesubscription'] = '¿Realmente desea eliminar la suscripción de {$a}? Se retirarán la plaza y el acceso que otorga.';
$string['seatassigned'] = 'La plaza ha sido asignada.';
$string['seatreleased'] = 'La plaza vuelve a estar libre.';
$string['offerrolenoapp'] = 'Este servicio de suscripción todavía no sirve a ninguna aplicación. <a href="{$a}">Elija la aplicación servida</a> para dar un rol a la oferta.';
$string['appnotregistered'] = 'no registrada en la tabla de aplicaciones';
$string['errorseatoffer'] = 'Esta oferta no existe.';
$string['errorseatowner'] = 'El usuario propietario no existe.';
$string['errorseatperiod'] = 'El fin del período debe ser posterior a su inicio.';
$string['subscribeservice'] = 'API de registro de suscripciones';

$string['errorsubscriptionoverlap'] = 'Este usuario ya tiene una suscripción a esta oferta en un período que se solapa con este. Modifique la suscripción existente para cambiar sus fechas.';

$string['stripe'] = 'Endpoint de Stripe';
$string['stripe_desc'] = 'Endpoint de los webhooks de Stripe: /app/subscribe/stripe/webhook.php. Un checkout de Stripe se procesa si su producto tiene el metadato «subscribe_code» (o su precio la clave de búsqueda) igual al código de una oferta de Subscribe: APPSUBSCRIBE_OFFER&lt;offerid&gt;_M&lt;meses&gt;.';
$string['stripe_apikey'] = 'Clave secreta de API de Stripe';
$string['stripe_apikey_desc'] = 'Clave secreta (sk_...) utilizada para leer las líneas del checkout.';
$string['stripe_webhooksecret'] = 'Secreto de firma del webhook';
$string['stripe_webhooksecret_desc'] = 'Secreto de firma (whsec_...) del endpoint webhook de Stripe.';
$string['stripe_serviceuser'] = 'Usuario de servicio (nombre de usuario)';
$string['stripe_serviceuser_desc'] = 'Cuenta bajo la que se ejecuta el endpoint. Necesita la capacidad app/subscribe:managesubscriptions en los planes (p. ej. un gestor de suscripciones).';
$string['stripe_createusers'] = 'Crear las cuentas que faltan';
$string['stripe_createusers_desc'] = 'Un checkout pagado cuyo correo electrónico no corresponde a ninguna cuenta crea esa cuenta (autenticación manual, cambio de contraseña obligatorio en el primer inicio de sesión, correo estándar de nueva cuenta). Si no, esos checkouts fallan mientras la cuenta no exista.';

// Notifications.
$string['messageprovider:seatassigned'] = 'Se me ha asignado una plaza de suscripción';
$string['messageprovider:seatrevoked'] = 'Se me ha retirado una plaza de suscripción';
$string['messageprovider:seatexpired'] = 'Una suscripción ha terminado';
$string['messageprovider:seatexpiring'] = 'Una suscripción termina pronto';
$string['notifications'] = 'Notificaciones';
$string['expiryreminderdays'] = 'Aviso de caducidad (días)';
$string['expiryreminderdays_desc'] = 'Los titulares y los propietarios reciben un aviso este número de días antes del fin de una suscripción. 7 por defecto. Ponga 0 para desactivarlo.';
$string['seatassigned_subject'] = 'Se le ha asignado una suscripción: {$a->offer}';
$string['seatassigned_body'] = 'Se le ha asignado una plaza para la oferta «{$a->offer}». Es válida hasta el {$a->date}.';
$string['seatrevoked_subject'] = 'Su suscripción ha sido retirada: {$a->offer}';
$string['seatrevoked_body'] = 'Su plaza para la oferta «{$a->offer}» ha sido retirada.';
$string['seatexpired_subject'] = 'Su suscripción ha terminado: {$a->offer}';
$string['seatexpired_body'] = 'Su suscripción a la oferta «{$a->offer}» terminó el {$a->date}.';
$string['seatexpired_owner_subject'] = 'Una suscripción que usted posee ha terminado: {$a->offer}';
$string['seatexpired_owner_body'] = 'La plaza de {$a->user} para la oferta «{$a->offer}» terminó el {$a->date}.';
$string['seatexpiring_subject'] = 'Su suscripción termina pronto: {$a->offer}';
$string['seatexpiring_body'] = 'Su suscripción a la oferta «{$a->offer}» termina el {$a->date}.';
$string['seatexpiring_owner_subject'] = 'Una suscripción que usted posee termina pronto: {$a->offer}';
$string['seatexpiring_owner_body'] = 'La plaza de {$a->user} para la oferta «{$a->offer}» termina el {$a->date}.';
$string['seatunassigned'] = 'nadie (plaza sin asignar)';
