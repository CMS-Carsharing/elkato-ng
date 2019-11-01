<?php
#phpinfo(); exit;

#?> <HTML><BODY> <?php


# dies abgekupfert aus:
# http://de2.php.net/manual/en/function.com-create-guid.php
# in DB speichern: Spaltentyp BINARY(16) (probieren!)
function guidv4()
{
  $data = openssl_random_pseudo_bytes(16);
  $data[6] = chr(ord($data[6]) & 0x0f | 0x40); // set version to 0100
  $data[8] = chr(ord($data[8]) & 0x3f | 0x80); // set bits 6-7 to 10
  # Verzicht auf die Bindestriche würde die Länge von 36 auf 32 reduzieren
  return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}



echo guidv4();

exit;

$o = new StdClass;

$o->a = 'aaa';

$a = &$o->a;

function setA() {
  global $a;
  $a = 'AAA';
}
setA();

echo "$o->a, $a";

exit;

$data = array("lift_offer"        => "true",
	      "reservation_start" => "2017-09-26T12:00:00Z",
	      "reservation_end"   => "2017-09-26T12:30:00Z",
	      "note"              => "note note",
	      "purpose"           => "0",
	      "vehicle"           => "376");
echo json_encode($data);

echo '<p>';

// create a new cURL resource
$ch = curl_init();

// set URL and other appropriate options
curl_setopt($ch, CURLOPT_URL,
		 "https://devvat.zemtu.com/api/v2/reservation/");
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_HEADER, 0);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER,
		 array('Authorization: Token ccaf1264bd6bbcbc7fd370ac0c1e8510d52ecb43',
		       'Content-Type: application/json'));
#curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

// grab URL and pass it to the browser
$response_raw = curl_exec($ch);

if ( $curl_errno = curl_errno($ch) ) {
  echo "curl-Fehler $curl_errno: " . curl_error($ch);
  exit;
}

$response_code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

if ( $response_code >= 400 ) {
  echo "HTTP-Fehler $response_code: " . htmlentities($response_raw);
  exit;
}

$response = json_decode($response_raw);

if ( ! isset($response->id) ) {
  echo "Keine Buchungs-ID in Objekt:";
  var_dump($response);
  exit;
}

$new_id = $response->id;

echo '<p>';

echo "neue ID: $new_id";

// close cURL resource, and free up system resources
curl_close($ch);

echo '<p>';

// create a new cURL resource
$ch = curl_init();

// set URL and other appropriate options
curl_setopt($ch, CURLOPT_URL,
		 "https://devvat.zemtu.com/api/v2/reservation/$new_id/");
curl_setopt($ch, CURLOPT_HEADER, 0);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER,
		 array('Authorization: Token ccaf1264bd6bbcbc7fd370ac0c1e8510d52ecb43',
		       'Content-Type: application/json'));
curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
$data["note"] = "note 2";
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

// grab URL and pass it to the browser
var_dump(json_decode(curl_exec($ch)));

// close cURL resource, and free up system resources
curl_close($ch);


echo '<p>';

// create a new cURL resource
$ch = curl_init();

// set URL and other appropriate options
curl_setopt($ch, CURLOPT_URL,
		 "https://devvat.zemtu.com/api/v2/reservation/$new_id/");
curl_setopt($ch, CURLOPT_HEADER, 0);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
curl_setopt($ch, CURLOPT_HTTPHEADER,
		 array('Authorization: Token ccaf1264bd6bbcbc7fd370ac0c1e8510d52ecb43'));

// grab URL and pass it to the browser
var_dump(json_decode(curl_exec($ch)));

// close cURL resource, and free up system resources
curl_close($ch);

#?> <BODY><HTML> <?php

exit;

# Konstantes
define('MY_SESSION_SAVE_PREFIX', '/tmp/mysess_');
$now            = time();
$sessionTimeout = 90; # Sekunden
session_save_path('/home/dura/Privates/autoteiler/elkato/var/sess');

# hier nur als Dummy
function check_arg($arg) { return $arg; }

function redirectAndExit($ivLocation = NULL) {
  # auf sich selbst umleiten, falls nichts anderes angegeben
  if ( empty($ivLocation) ) $ivLocation = $_SERVER['REQUEST_URI'];

  logMsg("leite um nach $ivLocation");
  header("Location: $ivLocation");
  exit;
}

function logMsg($msg) {
  file_put_contents('/tmp/test.log',
		    strftime('%Y-%m-%d %H:%M:%S') . " $msg\n",
		    FILE_APPEND | LOCK_EX);
}

function selfRequest() {
  # PATH_INFO lassen wir beiseite, solange nicht benutzt

  $ivArgNum  = 0;
  $ivNumArgs = func_num_args();
  $ivGetData = $_GET;
  
  while ( $ivArgNum < $ivNumArgs ) {
    # nächstes Argument = Symbol für Änderungsaktion
    switch ( func_get_arg($ivArgNum++) ) {
      case 'qsAdd':
	$ivGetData[func_get_arg($ivArgNum++)] = func_get_arg($ivArgNum++);
	break;
      case 'qsRemove':
	unset($ivGetData[func_get_arg($ivArgNum++)]);
	break;
      default:
	logMsg('unknown QS manipulation method');
    }
  }

  # Spezialbehandlung: wenn club und/oder userclub gegeben und nicht
  # verschieden, dann nur den club angeben
  if ( isset($ivGetData['userclub']) )
    if ( isset($ivGetData['club']) ) {
      if ( $ivGetData['club'] == $ivGetData['userclub'] )
	unset($ivGetData['userclub']);
    } else {
      $ivGetData['club'] = $ivGetData['userclub'];
      unset($ivGetData['userclub']);
    }


  logMsg("QS-Daten:\n" . print_r($ivGetData, true));

  # Skriptpfad und bearbeiteten Query-String zusammenbauen
  return $_SERVER['PHP_SELF'] .
	 ( empty($ivGetData) ? '' : '?' . http_build_query($ivGetData));
}


function sessOpen($savePath, $sessionName) {
  logMsg("sessOpen($savePath, $sessionName)");
}

function sessClose() {
  logMsg("sessClose()");
}

function sessRead($sessionId) {
  logMsg("sessRead($sessionId)");
  return file_get_contents(MY_SESSION_SAVE_PREFIX . $sessionId);
}

function sessWrite($sessionId, $data) {
  logMsg("sessWrite($sessionId, $data)");
  return file_put_contents(MY_SESSION_SAVE_PREFIX . $sessionId, $data);
}

function sessDestroy($sessionId) {
  logMsg("sessDestroy($sessionId)");
  return unlink(MY_SESSION_SAVE_PREFIX . $sessionId);
}

function sessGc($lifetime) {
  $expiryTime = $GLOBALS['now'] - $lifetime;
  logMsg("sessGc($lifetime) - expire sessions older than " .
	 strftime('%Y-%m-%d %H:%M:%S', $expiryTime));

  foreach ( glob(MY_SESSION_SAVE_PREFIX . '*') as $sessFile ) {
    $fileTime = filemtime($sessFile);
    $expireSess = ( $fileTime < $expiryTime );
    logMsg("  $sessFile: " . strftime('%Y-%m-%d %H:%M:%S', $fileTime) .
	   ($expireSess ? ' --> expired' : ''));
    if ( $expireSess ) unlink($expireSess);
  }
}

#session_set_save_handler('sessOpen',
#			 'sessClose',
#			 'sessRead',
#			 'sessWrite',
#			 'sessDestroy',
#			 'sessGc');

logMsg('Test gestartet');
logMsg("GET-Daten:\n"  . print_r($_GET,  true));
logMsg("POST-Daten:\n" . print_r($_POST, true));

#
# zusichern, dass Session aktiv
#
session_start();
logMsg("Session-Daten:\n" . print_r($_SESSION, true));

if ( empty($_SESSION['last_visited']) ) {
  # Session wurde soeben erst neu erzeugt; noch nicht bekannt,
  # ob wirklich der erste Session-Aufruf oder ob der Browser das vorherige
  # Session-Cookie nicht akzeptiert hat
  if ( ! empty($_GET['check_new_session']) ) {
    # dies ist der Cookie-Check-Aufruf -> Cookies im Browser inaktiv
    # -> Fehlerseite zeigen
    ?>
      <html><body>
	Bitte Cookies aktivieren!<br>
	<a href="<?= selfRequest('qsRemove', 'check_new_session') ?>"
	>neuer Versuch</a>
      </body></html>
    <?php
    exit;
  } else {
    # dies ist der erste Aufruf der Session -> zum Cookie-Check weiterleiten
    # Session implizit als "nicht neu" markieren
    $_SESSION['last_visited'] = $now;
    redirectAndExit(selfRequest('qsAdd', 'check_new_session', 1));
  }
}

# bis hierher gekommen -> die Session wurde nicht gerade erst erzeugt,
# sondern war schon gespeichert -> Cookies sind also in Betrieb
if ( ! empty($_GET['check_new_session']) )
  # dieser Aufruf dient nur dazu, die Funktion des Session-Cookies zu prüfen  
  # -> Seite nochmal ohne Cookie-Check-Parameter aufrufen
  redirectAndExit(selfRequest('qsRemove', 'check_new_session'));

# bis hierher gekommen -> Session funktioniert, kein Cookie-Check
# -> weiter mit Session-Timeout und Benutzeranmeldung

function logoutAndExit($logoutMessage) {
  global $goLogin;

  # Login-Daten vergessen - nicht nötig, wenn Session gleich eh gelöscht wird
  #if ( isset($_SESSION['login']) ) unset($_SESSION['login']);
  
  session_destroy(); # dies löscht die Session-Datei
  # HIER NOCH: auf Fehler beim Session-Löschen reagieren

  # HIER NOCH: Session-Cookie löschen
  # (s. http://de2.php.net/manual/en/function.session-destroy.php)
  
  ?>
    <html><body>
      <h1>Abmeldung</h1>
      <p><?= $logoutMessage ?></p>
      <p><a href="<?= selfRequest('qsRemove', 'logout') ?>"
	 >wieder anmelden</a></p>
    </body></html>
  <?php
  exit;
}

function showLoginPageAndExit($ivLoginMessage) {
  # erstmal bestimmen, ob Gruppe und/oder User-Gruppe vorgegeben;
  # wenn nur eins von beidem, dann das andere gleichsetzen
  if ( ! ($lvClub = check_arg($_REQUEST['club'])) ) # Club nicht vorgegeben
    if ( $lvUserclub = check_arg($_REQUEST['userclub']) )
      $lvClub = $lvUserclub;
    else # keins von beidem vorgegeben
      $lvClub = $lvUserclub = '';
  elseif ( ! ($lvUserclub = check_arg($_REQUEST['userclub'])) )
    $lvUserclub = $lvClub;

  ?>
    <html><body>
      <h1>Anmeldung</h1>
      <?php
	if ( ! empty($ivLoginMessage) ) {
	  ?>
	    <p><strong><?= $ivLoginMessage ?></strong></p>
	  <?php
	}
      ?>
      <form action="<?= selfRequest() ?>" method=post>
	<p><?php
	     if ( $lvUserclub ) {
	       ?>
		 Anmelden bei: <?= $lvUserclub ?>
		 <input type=hidden name="login_userclub"
				    value="<?= $lvUserclub ?>">
		 <?php
		   if ( $lvUserclub != $lvClub ) {
		     ?>
		       <br>Quernutzung von: <?= $lvClub ?>
			   <input type=hidden name="login_club"
					      value="<?= $lvClub ?>">
		     <?php
		   }
		 ?>
	       <?php
	     } else { # Gruppen nicht vorgegeben
	       ?>
		 Anmelden bei:
		 <select name=login_userclub>
		   <option value="vat">Vaterstetten</option>
		   <option value="zat">Zorneding</option>
		 </select>
	       <?php
	     }
	   ?></p>
	<p>Name:     <input type=text     name=login_user><br>
	   Passwort: <input type=password name=login_passwd>
	   <button type=submit
		   name=login_type
		   value=user>Anmelden</button></p>
	<p><button type=submit
		   name=login_type
		   value=guest>als Gast anmelden</button></p>
      </form>
    </body></html>
  <?php
  $_SESSION['last_visited'] = $GLOBALS['now']; # Session-Zeitst. aktualisieren
  exit;
} # function showLoginPageAndExit


function processLoginAndExit() {
  # beim Aufruf dieser Funktion enthält die Session noch keine Login-Daten
  logMsg('verarbeite Login');

  # egal, wie's ausgeht: zunächst Session-Zeitstempel aktualisieren
  $_SESSION['last_visited'] = $GLOBALS['now'];

  # keine Login-Daten gesendet -> Anmeldeseite zeigen
  if ( empty($_POST['login_type']) ) showLoginPageAndExit();
  
  # bis hierher gekommen -> Login-Daten gesendet
  # Struktur mit Login-Daten vorbereiten
  $loLogin = new stdClass;
  
  # Club und Userclub aus gegebenen Login-Daten ableiten
  if ( ! ($loLogin->userclub = $_POST['login_userclub']) )
    # keine Anmeldegruppe mitgegeben
    showLoginPageAndExit('Anmeldung fehlgeschlagen &ndash; ' .
			 'keine Anmeldegruppe angegeben');
  if ( ! ($loLogin->club = $_POST['login_club']) )
    # keine Buchungsgruppe separat angegeben -> mit Anmeldegruppe gleichsetzen
    $loLogin->club = $loLogin->userclub;

  # bis hierher gekommen -> Club und Userclub wohldefiniert
  switch ( $_POST['login_type'] ) {
    case 'user':
      # Login-Daten gesendet -> Anmeldung prüfen
      if ( $_POST['login_user']   == 'asdf' &&
	   $_POST['login_passwd'] == 'qwer' )
	# Login gültig
	$loLogin->user = $_POST['login_user'];
      else # Login ungültig (aus verschiedenen Gründen ...)
	   # -> Anmeldeseite mit entsprechender Meldung erneut zeigen
	showLoginPageAndExit('Anmeldung fehlgeschlagen');
      break;

    case 'guest':
      # Gast-Login
      $loLogin->guest = true;
      break;
      
    default: # sollte nicht passieren
      showLoginPageAndExit('Anmeldung fehlgeschlagen &ndash; ' .
			   'unbekannte Login-Art "' .
			   htmlentities($_POST['login_type']) . '"');
  } # switch ( $_POST['login_type'] )

  # bis hierher gekommen -> Login ist gültig
  # Login-Daten in Session festhalten
  $_SESSION['login'] = $loLogin;
  
  # nochmal auf aufgerufene Seite umleiten,
  # sodass ein Browser-Refresh die POST-Daten nicht nochmal sendet
  redirectAndExit(selfRequest('qsAdd', 'club',     $loLogin->club,
			      'qsAdd', 'userclub', $loLogin->userclub));
} # function processLoginAndExit


# Verzweigungen je nach Logout-Aktion, Login-Status und Session-Timeout
logMsg('entscheide Login/Logout');
if ( ! empty($_REQUEST['logout']) ) # Logout verlangt
  if ( isset($_SESSION['login']) ) # angemeldet
    logoutAndExit('Sie sind nun abgemeldet.');
  else # nicht angemeldet
    logoutAndExit('Sie waren nicht an- oder bereits abgemeldet.');
else # kein Logout verlangt
  if ( isset($_SESSION['login']) ) # angemeldet
    if ( $_SESSION['last_visited'] < $now - $sessionTimeout ) # Session-Timeout
      logoutAndExit('Ihre Sitzung ist wegen längerer Inaktivität abgelaufen.');
    else # Session noch gültig
      $_SESSION['last_visited'] = $now; # Session-Zeitstempel aktualisieren
      # (dies ist der einzige Zweig, nach dem es unten weitergeht)
  else # nicht angemeldet -> Login-Prozedur
    processLoginAndExit();

# bis hierher gekommen -> Session enthält gültiges Login;
# dieses in globale Variable holen
$goLogin = $_SESSION['login'];

logMsg('weitere Login-Nachbearbeitungen');
# einige weitere Login-Nachbearbeitungen:
# Login-Daten gesendet? -> Fehler, erst abmelden
if ( isset($_POST['login_type']) ) {
  ?>
    <html>
      <body>
	<h1>Fehler</h1>
	<p>Anmeldedaten gesendet! Erst abmelden vor erneutem Anmelden.</p>
	<p><a href="<?= selfRequest('qsAdd', 'logout', 1) ?>"
	   >Abmelden</a>
	   <br>
	   <a href="<?= selfRequest() ?>"
	   >Angemeldet bleiben und weiter</a>
	</p>
      </body>
    </html>
  <?php
  exit;
}

# abweichender Userclub gesendet? -> Fehler, erst abmelden
if ( isset($_REQUEST['userclub']) &&
     $_REQUEST['userclub'] != $goLogin->userclub ) {
  ?>
    <html>
      <body>
	<h1>Fehler</h1>
	<p>Anmeldegruppe kann nicht während einer Sitzung geändert werden!
	   Hierzu erst abmelden.</p>
	<p><a href="<?= selfRequest('qsAdd', 'logout', 1) ?>"
	   >Abmelden</a>
	   <br>
	   <a href="<?= selfRequest('qsAdd', 'userclub', $goLogin->userclub) ?>"
	   >Angemeldet bleiben und weiter</a>
	</p>
      </body>
    </html>
  <?php
  exit;
}

# abweichender Club gesendet? -> in Ordnung, dies in Login-Daten festhalten
if ( ! empty($_REQUEST['club']) && $_REQUEST['club'] != $goLogin->club )
  $_SESSION['login']->club = $goLogin->club = $_REQUEST['club'];


# alle Anmelde- und Sessionformalitäten erledigt - jetzt geht's erst richtig los

?>

<html>
<body>
  <p>
    <?= empty($goLogin->guest) ? 'User = ' . htmlentities($goLogin->user)
			       : 'Angemeldet als Gast' ?><br>
    Angemeldet bei: <?= htmlentities($goLogin->userclub) ?><br>
    <?= $goLogin->club != $goLogin->userclub
	  ? 'Quernutzung von: ' . htmlentities($goLogin->club) . '<br>'
	  : '' ?>
    Count = <?= $_SESSION['count'] ?><br>
    SID = <?= $PHPSESSID ?><br>
    <a href="<?= selfRequest() ?>">nochmal</a>
  </p>
  <p>
    <a href="<?= selfRequest('qsAdd', 'logout', 1) ?>"
	     >abmelden</a>
  </p>
</body>
</html>

<?php
$_SESSION['count'] += 1;
exit;
?>

#phpinfo();

#function exception_error_handler($errno, $errstr, $errfile, $errline ) {
#    throw new ErrorException($errstr, $errno, 0, $errfile, $errline);
#}
#set_error_handler("exception_error_handler");
#
#class clMyException extends Exception {}
#
#try {
#  echo "ja";
#  throw new clMyException('my error message');
#  $a = 1 / 0;
#  echo "nein";
#} catch (clMyException $e) {
#  echo "clMyException caught: {$e->getMessage()}";
#} catch (Exception $e) {
#  echo "Exception caught: {$e->getMessage()}";
#}

#if ( mail('rainer.dunker@web.de', 
#          'Das Mail-Subject', 
#          'Der Mail-Body',
#          'From: elkato@elkato.de') )
#  echo 'ja'; 
#else 
#  echo 'nein'; 

#require 'include.inc.php';
#
#$res = db_query("select * from `area`
#		  where club = 'vat'");
#while ( $row = $res->fetch_assoc() ) {
#  echo $row['id'] . ": " . htmlentities($row['area_name']) . "<br>\n";
#}

#$ch = curl_init('https://buchung.elkato.de/print_report.php?club=zat&room_id=4&sel_owner=all&start_day=1&start_month=1&start_year=2013&end_day=31&end_month=3&end_year=2013');
#
##curl_setopt($ch, CURLOPT_HEADER, false);
#curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
#curl_setopt($ch, CURLOPT_USERPWD, 'user:password');
#curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); 
#
#$curl_result = curl_exec($ch);
#curl_close($ch);
#
#if ( $curl_result == false ) {
#  echo 'curl-Fehler ' . curl_errno($ch) . ': ' . 
#       htmlentities(curl_error($ch));
#} else {
#  echo htmlentities($curl_result);
#}

?>

</body>
</html>
