<?php

global $CFG;
require_once($CFG->dirroot.'/app/subscribe/lib.php');

$string['pluginname'] = 'Service d\'abonnement';

// Capabilities.
$string['subscribe:managesubscribe'] = 'Gérer les instances du service d\'abonnement';
$string['subscribe:manageplan'] = 'Gérer les plans, les éléments de plan et les offres';
$string['subscribe:managesubscriptions'] = 'Gérer les abonnements des utilisateurs';
$string['subscribe:viewall'] = 'Voir tous les plans, offres et abonnements (lecture seule)';
$string['subscribe:viewplan'] = 'Voir un plan d\'abonnement';
$string['subscribe:viewoffer'] = 'Voir une offre d\'abonnement';
$string['subscribe:applytooffer'] = 'Souscrire à une offre';

// Privacy.
$string['privacy:metadata:subscription'] = 'Les abonnements des utilisateurs aux offres des plans d\'abonnement.';
$string['privacy:metadata:subscription:userid'] = 'L\'utilisateur abonné.';
$string['privacy:metadata:subscription:planid'] = 'Le plan souscrit.';
$string['privacy:metadata:subscription:offerid'] = 'L\'offre choisie dans le plan.';
$string['privacy:metadata:subscription:durationtime'] = 'La durée souscrite, en mois.';
$string['privacy:metadata:subscription:timecreated'] = 'La date de première souscription.';
$string['privacy:metadata:subscription:timemodified'] = 'La date de début de la période d\'abonnement en cours.';
$string['privacy:metadata:subscription:admin_suspended'] = 'Indique si l\'abonnement a été suspendu par un administrateur.';
$string['privacy:metadata:subscription:shopbillitemid'] = 'La ligne de facture de la boutique qui a payé l\'abonnement (les données de facturation sont détenues par la boutique).';
$string['privacy:metadata:subscription:deleted'] = 'Indique si l\'abonnement a été révoqué.';
$string['privacy:metadata:history'] = 'L\'historique des changements d\'offre et de durée des abonnements des utilisateurs.';
$string['privacy:metadata:history:subscriptionid'] = 'L\'abonnement modifié.';
$string['privacy:metadata:history:fromofferid'] = 'L\'offre précédente.';
$string['privacy:metadata:history:fromdurationtime'] = 'La durée précédente.';
$string['privacy:metadata:history:toofferid'] = 'La nouvelle offre.';
$string['privacy:metadata:history:todurationtime'] = 'La nouvelle durée.';
$string['privacy:metadata:history:timemodified'] = 'La date du changement.';
$string['privacy:metadata:subscribe'] = 'Les instances du service d\'abonnement, et l\'utilisateur qui les a créées.';
$string['privacy:metadata:subscribe:ownerid'] = 'L\'utilisateur qui a créé l\'instance du service d\'abonnement.';
$string['privacy:metadata:subscribe:name'] = 'Le nom de l\'instance du service d\'abonnement.';
$string['privacy:metadata:subscribe:timecreated'] = 'La date de création de l\'instance du service d\'abonnement.';

$string['addsubscribe'] = 'Ajouter une instance de service d\'abonnement';
$string['editsubscribe'] = 'Modifier l\'instance de service d\'abonnement';

$string['available'] = 'Disponible';
$string['addsubscription'] = 'Ajouter un abonnement utilisateur';
$string['editsubscription'] = 'Mettre à jour l\'abonnement utilisateur';
$string['apparence'] = 'Apparence';
$string['backoffice'] = 'Backoffice';
$string['disabled'] = 'Désactivé';
$string['gotobackoffice'] = 'Gérer les services d\'abonnement';
$string['services'] = 'Services';
$string['features'] = 'Fonctionnalités';
$string['subscribe'] = 'Je m\'abonne !';
$string['subscribes'] = 'Instances de service d\'abonnement';
$string['noinstances'] = 'Aucune instance de service d\'abonnement disponible';
$string['nosubscriptions'] = 'Vous n\'avez aucun abonnement sur ce site.';
$string['seemore'] = 'En savoir plus !';
$string['noplans'] = 'Aucun plan actif disponible pour le moment !';
$string['plan'] = 'Plan d\'abonnement';
$string['plans'] = 'Plans d\'abonnement';
$string['planitems'] = 'Éléments de plan';
$string['newplan'] = 'Nouveau plan';
$string['addplan'] = 'Ajouter un plan';
$string['editplan'] = 'Modifier le plan';
$string['exportasyaml'] = 'Exporter en YAML';
$string['offer'] = 'Offre du plan';
$string['offername'] = 'Nom de l\'offre';
$string['offers'] = 'Offres';
$string['newoffer'] = 'Nouvelle offre';
$string['addoffer'] = 'Ajouter une offre';
$string['editoffer'] = 'Mettre à jour l\'offre';
$string['planitem'] = 'Élément de plan';
$string['addplanitem'] = 'Ajouter un élément de plan';
$string['editplanitem'] = 'Modifier l\'élément de plan';
$string['go'] = 'Valider';
$string['itemtype'] = 'Type d\'élément';
$string['itemvaluetype'] = 'Type de valeur';
$string['itemname'] = 'Nom de l\'élément';
$string['feature'] = 'Fonctionnalité';
$string['service'] = 'Service';
$string['noplanavailable'] = 'Aucun plan disponible pour les abonnements';
$string['newinstance'] = 'Nouvelle instance de service d\'abonnement';
$string['newplanitem'] = 'Nouvel élément de plan';
$string['updateplanitem'] = 'Mettre à jour l\'élément de plan';
$string['enabled'] = 'Activé';
$string['duration'] = 'Durée';
$string['startingdate'] = 'Date de début';
$string['managesubscriptions'] = 'Gérer les abonnements des utilisateurs';
$string['subscriptions'] = 'Abonnements';
$string['mysubscriptions'] = 'Mes abonnements';
$string['shop'] = 'Instance de boutique rattachée';
$string['shortname'] = 'Nom court';
$string['shortname_help'] = 'Le nom court est requis pour les web services. Il fait 16 caractères au maximum et ne doit contenir ni espace ni caractère spécial, hormis \'_\'.';
$string['owner'] = 'Propriétaire de l\'instance';
$string['subscribeinstance'] = 'Instance';
$string['offerbgcolor'] = 'Couleur de fond de l\'offre';
$string['offerbgcolor_desc'] = 'Choisissez une couleur de fond pour l\'offre ';
$string['offercolor'] = 'Couleur du texte de l\'offre';
$string['offercolor_desc'] = 'Choisissez une couleur de texte pour l\'offre ';
$string['int'] = 'Valeur entière';
$string['float'] = 'Valeur décimale';
$string['bool'] = 'Valeur vrai / faux';
$string['string'] = 'Valeur texte';
$string['suspended'] = 'Suspendu';
$string['subscribeuser'] = 'Abonner un utilisateur';
$string['subscribers'] = 'Abonnés';
$string['todate'] = 'Jusqu\'au ';
$string['fromdate'] = 'Du ';
$string['minengagement'] = 'Durée minimale d\'engagement ';
$string['monthlyrate'] = 'Tarif mensuel ';
$string['yearlydiscountadmin'] = 'Remise annuelle ';
$string['yearlydiscount'] = 'Économisez {$a} % en vous abonnant pour une année complète !';
$string['onemonthoption'] = 'Un mois';
$string['threemonthsoption'] = 'Trois mois';
$string['oneyearoption'] = 'Un an';
$string['to'] = 'Jusqu\'à ';
$string['freeoffertext'] = 'Vous êtes sur le point de choisir une offre gratuite. Cette offre est sans limite de durée, et vous restez libre de supprimer votre compte à tout moment.';

$string['managerrolename'] = 'Gestionnaire d\'abonnements';
$string['managerroledesc'] = 'Rôle chargé de gérer les offres d\'abonnement et de suivre les abonnements';
$string['subscriberrolename'] = 'Abonné';
$string['subscriberroledesc'] = 'Rôle des abonnés';
$string['confirmdeletesubscribe'] = 'Voulez-vous vraiment supprimer l\'instance de service d\'abonnement « {$a} » ?';
$string['confirmdeleteplan'] = 'Voulez-vous vraiment supprimer le plan « {$a} » ? Ses éléments, ses offres et ses abonnements seront également supprimés.';
$string['errormonthlyrate'] = 'Le tarif mensuel doit être un montant positif (0 pour une offre gratuite).';
$string['errormonthlyratedecimals'] = 'Le tarif mensuel accepte 2 décimales au maximum.';
$string['matrix'] = 'Matrice du plan';
$string['matrix_desc'] = 'Chaque ligne est un élément de plan, chaque colonne une offre du plan. Cliquez sur une valeur pour la modifier. Les éléments et les offres se gèrent dans leurs propres pages.';
$string['matrixnooffers'] = 'Ce plan n\'a pas encore d\'offre : ajoutez des offres pour remplir la matrice.';
$string['matrixnoitems'] = 'Ce plan n\'a pas encore d\'élément : ajoutez des éléments de plan pour remplir la matrice.';
$string['editmatrix'] = 'Modifier la matrice du plan';
$string['notset'] = 'Non défini';
$string['free'] = 'Gratuit';
$string['month'] = 'mois';
$string['unavailable'] = 'Indisponible';
$string['planitemspasted'] = '{$a} élément(s) de plan collé(s). Les valeurs des offres doivent être définies dans ce plan.';
$string['confirmdeleteplanitem'] = 'Voulez-vous vraiment supprimer l\'élément de plan « {$a} » ?';
$string['confirmdeleteoffer'] = 'Voulez-vous vraiment supprimer l\'offre « {$a} » ?';
$string['enddate'] = 'Date de fin';
$string['active'] = 'Actif';
$string['expired'] = 'Expiré';

$string['cachedef_pro'] = 'Met en cache certaines options et données liées aux offres pro';

// App binding, offer roles and seats.
$string['cachedef_uservalues'] = 'Valeurs des éléments de plan auxquelles chaque utilisateur a droit';
$string['syncseatstask'] = 'Réconciliation des sièges et des rôles d\'offre';
$string['privacy:metadata:subscription:ownerid'] = 'L\'utilisateur qui a payé le siège et peut le (ré)attribuer.';
$string['privacy:metadata:subscription:timestart'] = 'Le début de la période de validité en cours du siège.';
$string['privacy:metadata:subscription:timeend'] = 'La fin de la période de validité en cours du siège.';

$string['noapp'] = 'Aucune (services hors Moogwai)';
$string['appcomponent'] = 'Application servie';
$string['appcomponent_help'] = 'L\'application que ce service d\'abonnement vend. L\'application déclare dans son manifeste (db/subscribe.php)
les clés d\'éléments de plan qu\'elle lit et les rôles sur lesquels les offres peuvent aboutir. Seules les applications installées qui fournissent un manifeste sont proposées.';
$string['appcomponentlocked'] = 'L\'application servie ne peut pas être changée tant que des sièges sont actifs.';
$string['autoassignbuyer'] = 'Donner le premier siège à l\'acheteur';
$string['autoassignbuyer_help'] = 'Si cette option est activée, le premier siège d\'un achat qui n\'est pas attribué à un participant désigné
est attribué à l\'acheteur. Les autres sièges restent non attribués, et l\'acheteur les attribue depuis la page « Mes sièges ».';

$string['offerrole'] = 'Rôle donné';
$string['offerrole_help'] = 'Le rôle d\'application sur lequel aboutissent les abonnés à cette offre, dans le contexte de l\'application. Seuls les rôles déclarés
par le manifeste de l\'application et existant sur le site sont proposés.';
$string['norole'] = 'Aucun rôle (valeurs uniquement)';
$string['missingrole'] = '{$a} (rôle manquant)';
$string['errorofferrole'] = 'Le rôle {$a} n\'existe pas ou n\'est pas déclaré par l\'application : l\'offre ne peut pas être rendue disponible.';

$string['errorseatnotfree'] = 'Ce siège est déjà attribué.';
$string['errorseatuser'] = 'Cet utilisateur n\'existe pas.';
$string['errorseatalreadyinplan'] = 'Cet utilisateur détient déjà un siège actif dans ce plan.';
$string['errorseatusernotfound'] = 'Aucun compte unique trouvé pour « {$a} ».';

$string['coverage'] = 'Couverture de l\'application';
$string['coveragenoapp'] = 'Ce service d\'abonnement ne sert aucune application.';
$string['coverageapp'] = 'Application servie : {$a}';
$string['coveragenomanifest'] = 'L\'application {$a} ne fournit aucun manifeste (db/subscribe.php) : aucune clé ni aucun rôle n\'est encore déclaré.';
$string['coveragefeatures'] = 'Clés d\'éléments de plan';
$string['coveragedeclared'] = 'Déclarée par l\'application';
$string['coverageok'] = 'Implémentée et vendue';
$string['coveragetypemismatch'] = 'Le type de valeur diffère de la déclaration de l\'application';
$string['coveragenotsold'] = 'Implémentée, dans aucun plan';
$string['coveragenotimplemented'] = 'Vendue, non implémentée par l\'application';
$string['coverageservice'] = 'Service (hors application)';
$string['importfeaturesinto'] = 'Ajouter au plan les clés déclarées qui manquent';
$string['importfeatures'] = 'Importer';
$string['featuresimported'] = '{$a} élément(s) de plan importé(s). Vérifiez leurs libellés publics.';
$string['coverageroles'] = 'Rôles d\'offre';
$string['coverageroleexists'] = 'Existe';
$string['coveragerolemissing'] = 'Non créé par l\'application';
$string['coverageappcontext'] = 'Attribuable dans le contexte de l\'application';
$string['coveragerolecontext'] = 'Le rôle n\'est pas autorisé au niveau du contexte de l\'application';
$string['coverageoffers'] = 'Offres à vérifier';
$string['coverageofferwithoutrole'] = 'aucun rôle donné';
$string['coverageofferroleundeclared'] = 'le rôle {$a} n\'est pas déclaré par l\'application';

$string['myseats'] = 'Mes sièges';
$string['noseats'] = 'Vous n\'avez acheté aucun siège.';
$string['myseats_help'] = 'Les sièges que vous avez achetés. Attribuez un siège libre en saisissant l\'identifiant ou l\'adresse e-mail d\'un compte existant.
Libérer un siège le retire immédiatement à son titulaire et le rend disponible pour quelqu\'un d\'autre.';
$string['beneficiary'] = 'Titulaire';
$string['unassignedseat'] = 'Siège non attribué';
$string['seatwho'] = 'Identifiant ou e-mail';
$string['assignseat'] = 'Attribuer le siège';
$string['releaseseat'] = 'Libérer';
$string['confirmreleaseseat'] = 'Reprendre ce siège à {$a} ? L\'accès donné par le siège s\'arrête immédiatement.';
$string['confirmdeletesubscription'] = 'Voulez-vous vraiment supprimer l\'abonnement de {$a} ? Le siège et l\'accès qu\'il procure seront retirés.';
$string['seatassigned'] = 'Le siège a été attribué.';
$string['seatreleased'] = 'Le siège est de nouveau libre.';
$string['offerrolenoapp'] = 'Ce service d\'abonnement ne sert encore aucune application. <a href="{$a}">Choisissez l\'application servie</a> pour donner un rôle à l\'offre.';
$string['appnotregistered'] = 'non enregistrée dans la table des applications';
$string['errorseatoffer'] = 'Cette offre n\'existe pas.';
$string['errorseatowner'] = 'L\'utilisateur propriétaire n\'existe pas.';
$string['errorseatperiod'] = 'La fin de la période doit être postérieure à son début.';
$string['subscribeservice'] = 'API d\'enregistrement des abonnements';

$string['errorsubscriptionoverlap'] = 'Cet utilisateur a déjà un abonnement à cette offre sur une période qui chevauche celle-ci. Modifiez l\'abonnement existant pour changer ses dates.';

$string['stripe'] = 'Endpoint Stripe';
$string['stripe_desc'] = 'Endpoint des webhooks Stripe : /app/subscribe/stripe/webhook.php. Un checkout Stripe est traité si son produit porte la métadonnée « subscribe_code » (ou son prix la clé de recherche) égale au code d\'une offre Subscribe : APPSUBSCRIBE_OFFER&lt;offerid&gt;_M&lt;mois&gt;.';
$string['stripe_apikey'] = 'Clé secrète API Stripe';
$string['stripe_apikey_desc'] = 'Clé secrète (sk_...) utilisée pour lire les lignes du checkout.';
$string['stripe_webhooksecret'] = 'Secret de signature du webhook';
$string['stripe_webhooksecret_desc'] = 'Secret de signature (whsec_...) de l\'endpoint webhook Stripe.';
$string['stripe_serviceuser'] = 'Utilisateur de service (identifiant)';
$string['stripe_serviceuser_desc'] = 'Compte sous lequel tourne l\'endpoint. Il lui faut la capacité app/subscribe:managesubscriptions dans les plans (ex. gestionnaire d\'abonnements).';
$string['stripe_createusers'] = 'Créer les comptes manquants';
$string['stripe_createusers_desc'] = 'Un checkout payé dont l\'email ne correspond à aucun compte crée ce compte (authentification manuelle, changement de mot de passe forcé à la première connexion, mail standard de nouveau compte). Sinon, ces checkouts échouent tant que le compte n\'existe pas.';

// Notifications.
$string['messageprovider:seatassigned'] = 'Un siège d\'abonnement m\'a été attribué';
$string['messageprovider:seatrevoked'] = 'Un siège d\'abonnement m\'a été retiré';
$string['messageprovider:seatexpired'] = 'Un abonnement est terminé';
$string['messageprovider:seatexpiring'] = 'Un abonnement se termine bientôt';
$string['notifications'] = 'Notifications';
$string['expiryreminderdays'] = 'Rappel d\'expiration (jours)';
$string['expiryreminderdays_desc'] = 'Les titulaires et les propriétaires sont prévenus ce nombre de jours avant la fin d\'un abonnement. 7 par défaut. Mettre 0 pour désactiver.';
$string['seatassigned_subject'] = 'Un abonnement vous a été attribué : {$a->offer}';
$string['seatassigned_body'] = 'Un siège pour l\'offre « {$a->offer} » vous a été attribué. Il est valable jusqu\'au {$a->date}.';
$string['seatrevoked_subject'] = 'Votre abonnement a été retiré : {$a->offer}';
$string['seatrevoked_body'] = 'Votre siège pour l\'offre « {$a->offer} » a été retiré.';
$string['seatexpired_subject'] = 'Votre abonnement est terminé : {$a->offer}';
$string['seatexpired_body'] = 'Votre abonnement à l\'offre « {$a->offer} » s\'est terminé le {$a->date}.';
$string['seatexpired_owner_subject'] = 'Un abonnement que vous détenez est terminé : {$a->offer}';
$string['seatexpired_owner_body'] = 'Le siège détenu par {$a->user} pour l\'offre « {$a->offer} » s\'est terminé le {$a->date}.';
$string['seatexpiring_subject'] = 'Votre abonnement se termine bientôt : {$a->offer}';
$string['seatexpiring_body'] = 'Votre abonnement à l\'offre « {$a->offer} » se termine le {$a->date}.';
$string['seatexpiring_owner_subject'] = 'Un abonnement que vous détenez se termine bientôt : {$a->offer}';
$string['seatexpiring_owner_body'] = 'Le siège détenu par {$a->user} pour l\'offre « {$a->offer} » se termine le {$a->date}.';
$string['seatunassigned'] = 'personne (siège non attribué)';
