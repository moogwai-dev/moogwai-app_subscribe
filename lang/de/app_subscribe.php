<?php

global $CFG;
require_once($CFG->dirroot.'/app/subscribe/lib.php');

$string['pluginname'] = 'Abonnementdienst';

// Capabilities.
$string['subscribe:managesubscribe'] = 'Instanzen des Abonnementdienstes verwalten';
$string['subscribe:manageplan'] = 'Pläne, Planelemente und Angebote verwalten';
$string['subscribe:managesubscriptions'] = 'Abonnements der Nutzer verwalten';
$string['subscribe:viewall'] = 'Alle Pläne, Angebote und Abonnements ansehen (nur Lesezugriff)';
$string['subscribe:viewplan'] = 'Einen Abonnementplan ansehen';
$string['subscribe:viewoffer'] = 'Ein Abonnementangebot ansehen';
$string['subscribe:applytooffer'] = 'Ein Angebot abonnieren';

// Privacy.
$string['privacy:metadata:subscription'] = 'Die Abonnements der Nutzer für die Angebote der Abonnementpläne.';
$string['privacy:metadata:subscription:userid'] = 'Der abonnierende Nutzer.';
$string['privacy:metadata:subscription:planid'] = 'Der abonnierte Plan.';
$string['privacy:metadata:subscription:offerid'] = 'Das im Plan gewählte Angebot.';
$string['privacy:metadata:subscription:durationtime'] = 'Die abonnierte Laufzeit in Monaten.';
$string['privacy:metadata:subscription:timecreated'] = 'Der Zeitpunkt des ersten Abschlusses des Abonnements.';
$string['privacy:metadata:subscription:timemodified'] = 'Der Beginn des laufenden Abonnementzeitraums.';
$string['privacy:metadata:subscription:admin_suspended'] = 'Gibt an, ob das Abonnement von einem Administrator gesperrt wurde.';
$string['privacy:metadata:subscription:shopbillitemid'] = 'Die Rechnungsposition des Shops, mit der das Abonnement bezahlt wurde (die Abrechnungsdaten werden vom Shop gehalten).';
$string['privacy:metadata:subscription:deleted'] = 'Gibt an, ob das Abonnement widerrufen wurde.';
$string['privacy:metadata:history'] = 'Der Verlauf der Angebots- und Laufzeitänderungen der Nutzerabonnements.';
$string['privacy:metadata:history:subscriptionid'] = 'Das geänderte Abonnement.';
$string['privacy:metadata:history:fromofferid'] = 'Das vorherige Angebot.';
$string['privacy:metadata:history:fromdurationtime'] = 'Die vorherige Laufzeit.';
$string['privacy:metadata:history:toofferid'] = 'Das neue Angebot.';
$string['privacy:metadata:history:todurationtime'] = 'Die neue Laufzeit.';
$string['privacy:metadata:history:timemodified'] = 'Der Zeitpunkt der Änderung.';
$string['privacy:metadata:subscribe'] = 'Die Instanzen des Abonnementdienstes und der Nutzer, der sie erstellt hat.';
$string['privacy:metadata:subscribe:ownerid'] = 'Der Nutzer, der die Instanz des Abonnementdienstes erstellt hat.';
$string['privacy:metadata:subscribe:name'] = 'Der Name der Instanz des Abonnementdienstes.';
$string['privacy:metadata:subscribe:timecreated'] = 'Der Zeitpunkt der Erstellung der Instanz des Abonnementdienstes.';

$string['addsubscribe'] = 'Instanz des Abonnementdienstes hinzufügen';
$string['editsubscribe'] = 'Instanz des Abonnementdienstes bearbeiten';

$string['available'] = 'Verfügbar';
$string['addsubscription'] = 'Nutzerabonnement hinzufügen';
$string['editsubscription'] = 'Nutzerabonnement aktualisieren';
$string['apparence'] = 'Erscheinungsbild';
$string['backoffice'] = 'Backoffice';
$string['disabled'] = 'Deaktiviert';
$string['gotobackoffice'] = 'Abonnementdienste verwalten';
$string['services'] = 'Dienste';
$string['features'] = 'Funktionen';
$string['subscribe'] = 'Jetzt abonnieren!';
$string['subscribes'] = 'Instanzen des Abonnementdienstes';
$string['noinstances'] = 'Keine Instanz des Abonnementdienstes verfügbar';
$string['nosubscriptions'] = 'Sie haben auf dieser Website kein Abonnement.';
$string['seemore'] = 'Mehr erfahren!';
$string['noplans'] = 'Zurzeit ist kein aktiver Plan verfügbar!';
$string['plan'] = 'Abonnementplan';
$string['plans'] = 'Abonnementpläne';
$string['planitems'] = 'Planelemente';
$string['newplan'] = 'Neuer Plan';
$string['addplan'] = 'Plan hinzufügen';
$string['editplan'] = 'Plan bearbeiten';
$string['exportasyaml'] = 'Als YAML exportieren';
$string['offer'] = 'Planangebot';
$string['offername'] = 'Name des Angebots';
$string['offers'] = 'Angebote';
$string['newoffer'] = 'Neues Angebot';
$string['addoffer'] = 'Angebot hinzufügen';
$string['editoffer'] = 'Angebot aktualisieren';
$string['planitem'] = 'Planelement';
$string['addplanitem'] = 'Planelement hinzufügen';
$string['editplanitem'] = 'Planelement bearbeiten';
$string['go'] = 'Los';
$string['itemtype'] = 'Elementtyp';
$string['itemvaluetype'] = 'Werttyp';
$string['itemname'] = 'Elementname';
$string['feature'] = 'Funktion';
$string['service'] = 'Dienst';
$string['noplanavailable'] = 'Kein Plan für Abonnements verfügbar';
$string['newinstance'] = 'Neue Instanz des Abonnementdienstes';
$string['newplanitem'] = 'Neues Planelement';
$string['updateplanitem'] = 'Planelement aktualisieren';
$string['enabled'] = 'Aktiviert';
$string['duration'] = 'Laufzeit';
$string['startingdate'] = 'Startdatum';
$string['managesubscriptions'] = 'Nutzerabonnements verwalten';
$string['subscriptions'] = 'Abonnements';
$string['mysubscriptions'] = 'Meine Abonnements';
$string['shop'] = 'Zugeordnete Shop-Instanz';
$string['shortname'] = 'Kurzname';
$string['shortname_help'] = 'Der Kurzname wird für Webservices benötigt. Er darf höchstens 16 Zeichen lang sein und keine Leerzeichen oder Sonderzeichen außer \'_\' enthalten.';
$string['owner'] = 'Eigentümer der Instanz';
$string['subscribeinstance'] = 'Instanz';
$string['offerbgcolor'] = 'Hintergrundfarbe des Angebots';
$string['offerbgcolor_desc'] = 'Wählen Sie eine Hintergrundfarbe für das Angebot ';
$string['offercolor'] = 'Textfarbe des Angebots';
$string['offercolor_desc'] = 'Wählen Sie eine Textfarbe für das Angebot ';
$string['int'] = 'Ganzzahl';
$string['float'] = 'Dezimalzahl';
$string['bool'] = 'Wahr-/Falsch-Wert';
$string['string'] = 'Textwert';
$string['suspended'] = 'Gesperrt';
$string['subscribeuser'] = 'Nutzer abonnieren';
$string['subscribers'] = 'Abonnenten';
$string['todate'] = 'Bis ';
$string['fromdate'] = 'Ab ';
$string['minengagement'] = 'Mindestlaufzeit ';
$string['monthlyrate'] = 'Monatlicher Preis ';
$string['yearlydiscountadmin'] = 'Jahresrabatt ';
$string['yearlydiscount'] = 'Sparen Sie {$a} % mit einem Jahresabonnement!';
$string['onemonthoption'] = 'Ein Monat';
$string['threemonthsoption'] = 'Drei Monate';
$string['oneyearoption'] = 'Ein Jahr';
$string['to'] = 'Bis zu ';
$string['freeoffertext'] = 'Sie sind dabei, ein kostenloses Angebot zu wählen. Dieses Angebot ist zeitlich unbegrenzt, und Sie können Ihr Konto jederzeit löschen.';

$string['managerrolename'] = 'Abonnementverwalter';
$string['managerroledesc'] = 'Rolle zur Verwaltung der Abonnementangebote und zur Überwachung der Abonnements';
$string['subscriberrolename'] = 'Abonnent';
$string['subscriberroledesc'] = 'Rolle der Abonnenten';
$string['confirmdeletesubscribe'] = 'Möchten Sie die Instanz des Abonnementdienstes „{$a}“ wirklich löschen?';
$string['confirmdeleteplan'] = 'Möchten Sie den Plan „{$a}“ wirklich löschen? Seine Elemente, Angebote und Abonnements werden ebenfalls gelöscht.';
$string['errormonthlyrate'] = 'Der monatliche Preis muss ein positiver Betrag sein (0 für ein kostenloses Angebot).';
$string['errormonthlyratedecimals'] = 'Der monatliche Preis darf höchstens 2 Dezimalstellen haben.';
$string['matrix'] = 'Planmatrix';
$string['matrix_desc'] = 'Jede Zeile ist ein Planelement, jede Spalte ein Angebot des Plans. Klicken Sie auf einen Wert, um ihn zu ändern. Elemente und Angebote werden auf ihren eigenen Seiten verwaltet.';
$string['matrixnooffers'] = 'Dieser Plan hat noch kein Angebot: Fügen Sie Angebote hinzu, um die Matrix zu füllen.';
$string['matrixnoitems'] = 'Dieser Plan hat noch kein Element: Fügen Sie Planelemente hinzu, um die Matrix zu füllen.';
$string['editmatrix'] = 'Planmatrix bearbeiten';
$string['notset'] = 'Nicht festgelegt';
$string['free'] = 'Kostenlos';
$string['month'] = 'Monat';
$string['unavailable'] = 'Nicht verfügbar';
$string['planitemspasted'] = '{$a} Planelement(e) eingefügt. Die Angebotswerte müssen in diesem Plan festgelegt werden.';
$string['confirmdeleteplanitem'] = 'Möchten Sie das Planelement „{$a}“ wirklich löschen?';
$string['confirmdeleteoffer'] = 'Möchten Sie das Angebot „{$a}“ wirklich löschen?';
$string['enddate'] = 'Enddatum';
$string['active'] = 'Aktiv';
$string['expired'] = 'Abgelaufen';

$string['cachedef_pro'] = 'Zwischenspeicher für einige Optionen und Daten der Pro-Angebote';

// App binding, offer roles and seats.
$string['cachedef_uservalues'] = 'Werte der Planelemente, auf die jeder Nutzer Anspruch hat';
$string['syncseatstask'] = 'Abgleich der Plätze und der Angebotsrollen';
$string['privacy:metadata:subscription:ownerid'] = 'Der Nutzer, der den Platz bezahlt hat und ihn (neu) zuweisen kann.';
$string['privacy:metadata:subscription:timestart'] = 'Der Beginn des laufenden Gültigkeitszeitraums des Platzes.';
$string['privacy:metadata:subscription:timeend'] = 'Das Ende des laufenden Gültigkeitszeitraums des Platzes.';

$string['noapp'] = 'Keine (Dienste außerhalb von Moogwai)';
$string['appcomponent'] = 'Bediente App';
$string['appcomponent_help'] = 'Die App, die dieser Abonnementdienst verkauft. Die App deklariert in ihrem Manifest (db/subscribe.php)
die Schlüssel der Planelemente, die sie liest, und die Rollen, auf die Angebote führen können. Es werden nur installierte Apps angeboten, die ein Manifest mitliefern.';
$string['appcomponentlocked'] = 'Die bediente App kann nicht geändert werden, solange Plätze aktiv sind.';
$string['autoassignbuyer'] = 'Ersten Platz dem Käufer geben';
$string['autoassignbuyer_help'] = 'Wenn aktiviert, wird der erste Platz eines Kaufs, der keinem benannten Teilnehmer zugewiesen ist,
dem Käufer zugewiesen. Die übrigen Plätze bleiben unzugewiesen, und der Käufer weist sie auf der Seite „Meine Plätze“ zu.';

$string['offerrole'] = 'Vergebene Rolle';
$string['offerrole_help'] = 'Die App-Rolle, die die Abonnenten dieses Angebots im Kontext der App erhalten. Es werden nur Rollen angeboten, die
im Manifest der App deklariert sind und auf der Website existieren.';
$string['norole'] = 'Keine Rolle (nur Werte)';
$string['missingrole'] = '{$a} (fehlende Rolle)';
$string['errorofferrole'] = 'Die Rolle {$a} existiert nicht oder ist von der App nicht deklariert: Das Angebot kann nicht verfügbar gemacht werden.';

$string['errorseatnotfree'] = 'Dieser Platz ist bereits zugewiesen.';
$string['errorseatuser'] = 'Dieser Nutzer existiert nicht.';
$string['errorseatalreadyinplan'] = 'Dieser Nutzer hat in diesem Plan bereits einen aktiven Platz.';
$string['errorseatusernotfound'] = 'Kein eindeutiges Konto für „{$a}“ gefunden.';

$string['coverage'] = 'Abdeckung der App';
$string['coveragenoapp'] = 'Dieser Abonnementdienst bedient keine App.';
$string['coverageapp'] = 'Bediente App: {$a}';
$string['coveragenomanifest'] = 'Die App {$a} liefert kein Manifest (db/subscribe.php) mit: Es ist noch kein Schlüssel und keine Rolle deklariert.';
$string['coveragefeatures'] = 'Schlüssel der Planelemente';
$string['coveragedeclared'] = 'Von der App deklariert';
$string['coverageok'] = 'Implementiert und verkauft';
$string['coveragetypemismatch'] = 'Der Werttyp weicht von der Deklaration der App ab';
$string['coveragenotsold'] = 'Implementiert, in keinem Plan';
$string['coveragenotimplemented'] = 'Verkauft, von der App nicht implementiert';
$string['coverageservice'] = 'Dienst (außerhalb der App)';
$string['importfeaturesinto'] = 'Fehlende deklarierte Schlüssel zum Plan hinzufügen';
$string['importfeatures'] = 'Importieren';
$string['featuresimported'] = '{$a} Planelement(e) importiert. Prüfen Sie ihre öffentlichen Bezeichnungen.';
$string['coverageroles'] = 'Angebotsrollen';
$string['coverageroleexists'] = 'Vorhanden';
$string['coveragerolemissing'] = 'Von der App nicht erstellt';
$string['coverageappcontext'] = 'Im Kontext der App zuweisbar';
$string['coveragerolecontext'] = 'Die Rolle ist auf Ebene des App-Kontexts nicht erlaubt';
$string['coverageoffers'] = 'Zu prüfende Angebote';
$string['coverageofferwithoutrole'] = 'keine Rolle vergeben';
$string['coverageofferroleundeclared'] = 'die Rolle {$a} ist von der App nicht deklariert';

$string['myseats'] = 'Meine Plätze';
$string['noseats'] = 'Sie haben keinen Platz gekauft.';
$string['myseats_help'] = 'Die Plätze, die Sie gekauft haben. Weisen Sie einen freien Platz zu, indem Sie den Benutzernamen oder die E-Mail-Adresse eines bestehenden Kontos eingeben.
Das Freigeben eines Platzes entzieht ihn sofort seinem Inhaber und macht ihn für jemand anderen verfügbar.';
$string['beneficiary'] = 'Inhaber';
$string['unassignedseat'] = 'Nicht zugewiesener Platz';
$string['seatwho'] = 'Benutzername oder E-Mail';
$string['assignseat'] = 'Platz zuweisen';
$string['releaseseat'] = 'Freigeben';
$string['confirmreleaseseat'] = 'Diesen Platz {$a} wieder entziehen? Der durch den Platz gewährte Zugang endet sofort.';
$string['confirmdeletesubscription'] = 'Möchten Sie das Abonnement von {$a} wirklich löschen? Der Platz und der damit gewährte Zugang werden entfernt.';
$string['seatassigned'] = 'Der Platz wurde zugewiesen.';
$string['seatreleased'] = 'Der Platz ist wieder frei.';
$string['offerrolenoapp'] = 'Dieser Abonnementdienst bedient noch keine App. <a href="{$a}">Wählen Sie die bediente App</a>, um dem Angebot eine Rolle zu geben.';
$string['appnotregistered'] = 'nicht in der App-Tabelle registriert';
$string['errorseatoffer'] = 'Dieses Angebot existiert nicht.';
$string['errorseatowner'] = 'Der Eigentümer existiert nicht.';
$string['errorseatperiod'] = 'Das Ende des Zeitraums muss nach seinem Beginn liegen.';
$string['subscribeservice'] = 'API zur Registrierung von Abonnements';

$string['errorsubscriptionoverlap'] = 'Dieser Nutzer hat bereits ein Abonnement für dieses Angebot in einem sich überschneidenden Zeitraum. Bearbeiten Sie das bestehende Abonnement, um seine Daten zu ändern.';

$string['stripe'] = 'Stripe-Endpoint';
$string['stripe_desc'] = 'Endpoint für Stripe-Webhooks: /app/subscribe/stripe/webhook.php. Ein Stripe-Checkout wird verarbeitet, wenn sein Produkt die Metadaten „subscribe_code“ (oder sein Preis den Lookup-Key) mit dem Code eines Subscribe-Angebots trägt: APPSUBSCRIBE_OFFER&lt;offerid&gt;_M&lt;Monate&gt;.';
$string['stripe_apikey'] = 'Geheimer Stripe-API-Schlüssel';
$string['stripe_apikey_desc'] = 'Geheimer Schlüssel (sk_...), mit dem die Positionen des Checkouts gelesen werden.';
$string['stripe_webhooksecret'] = 'Signaturgeheimnis des Webhooks';
$string['stripe_webhooksecret_desc'] = 'Signaturgeheimnis (whsec_...) des Stripe-Webhook-Endpoints.';
$string['stripe_serviceuser'] = 'Dienstnutzer (Benutzername)';
$string['stripe_serviceuser_desc'] = 'Konto, unter dem der Endpoint läuft. Es benötigt die Berechtigung app/subscribe:managesubscriptions in den Plänen (z. B. ein Abonnementverwalter).';
$string['stripe_createusers'] = 'Fehlende Konten erstellen';
$string['stripe_createusers_desc'] = 'Ein bezahlter Checkout, dessen E-Mail-Adresse keinem Konto entspricht, legt dieses Konto an (manuelle Authentifizierung, erzwungene Passwortänderung bei der ersten Anmeldung, Standard-E-Mail für neue Konten). Andernfalls schlagen solche Checkouts fehl, bis das Konto existiert.';

// Notifications.
$string['messageprovider:seatassigned'] = 'Mir wurde ein Abonnementplatz zugewiesen';
$string['messageprovider:seatrevoked'] = 'Mir wurde ein Abonnementplatz entzogen';
$string['messageprovider:seatexpired'] = 'Ein Abonnement ist beendet';
$string['messageprovider:seatexpiring'] = 'Ein Abonnement endet bald';
$string['notifications'] = 'Benachrichtigungen';
$string['expiryreminderdays'] = 'Ablauferinnerung (Tage)';
$string['expiryreminderdays_desc'] = 'Inhaber und Eigentümer werden so viele Tage vor dem Ende eines Abonnements benachrichtigt. Standard ist 7. Mit 0 deaktivieren.';
$string['seatassigned_subject'] = 'Ihnen wurde ein Abonnement zugewiesen: {$a->offer}';
$string['seatassigned_body'] = 'Ihnen wurde ein Platz für das Angebot „{$a->offer}“ zugewiesen. Er ist gültig bis {$a->date}.';
$string['seatrevoked_subject'] = 'Ihr Abonnement wurde entzogen: {$a->offer}';
$string['seatrevoked_body'] = 'Ihr Platz für das Angebot „{$a->offer}“ wurde entzogen.';
$string['seatexpired_subject'] = 'Ihr Abonnement ist beendet: {$a->offer}';
$string['seatexpired_body'] = 'Ihr Abonnement des Angebots „{$a->offer}“ endete am {$a->date}.';
$string['seatexpired_owner_subject'] = 'Ein von Ihnen gehaltenes Abonnement ist beendet: {$a->offer}';
$string['seatexpired_owner_body'] = 'Der Platz von {$a->user} für das Angebot „{$a->offer}“ endete am {$a->date}.';
$string['seatexpiring_subject'] = 'Ihr Abonnement endet bald: {$a->offer}';
$string['seatexpiring_body'] = 'Ihr Abonnement des Angebots „{$a->offer}“ endet am {$a->date}.';
$string['seatexpiring_owner_subject'] = 'Ein von Ihnen gehaltenes Abonnement endet bald: {$a->offer}';
$string['seatexpiring_owner_body'] = 'Der Platz von {$a->user} für das Angebot „{$a->offer}“ endet am {$a->date}.';
$string['seatunassigned'] = 'niemand (nicht zugewiesener Platz)';
