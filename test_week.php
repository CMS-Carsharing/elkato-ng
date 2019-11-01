<?php

function logMsg($msg) {
  file_put_contents('/tmp/test.log',
		    strftime('%Y-%m-%d %H:%M:%S') . " $msg\n",
		    FILE_APPEND | LOCK_EX);
}

define('MY_SESSION_SAVE_PREFIX', '/tmp/mysess_');
$now            = time();
$sessionTimeout = 10; # Sekunden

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

if ( ! isset($_SESSION['last_visited']) ) {
  # Session wurde soeben erst neu erzeugt; noch nicht bekannt,
  # ob wirklich der erste Session-Aufruf oder ob der Browser das vorherige
  # Session-Cookie nicht akzeptiert hat
  if ( isset($_GET['check_new_session']) ) {
    # dies ist der Cookie-Check-Aufruf -> Cookies im Browser inaktiv
    # -> Fehlerseite zeigen
    unset($_GET['check_new_session']);
    $qs_separator = # geht das nicht eleganter?
      ($qs_cooked = http_build_query($_GET)) == '' ? '' : '?';
    ?>
      <html><body>
	Bitte Cookies aktivieren!<br>
	<a href="<?= "$_SERVER[PHP_SELF]$qs_separator$qs_cooked" ?>"
	>neuer Versuch</a>
      </body></html>
    <?php
  } else {
    # dies ist der erste Aufruf der Session -> zum Cookie-Check weiterleiten
    # Session implizit als "nicht neu" markieren
    $_SESSION['last_visited']  = $now;
    $_GET['check_new_session'] = 1;    # irgendwas, nur nicht NULL
    $qs_separator = # geht das nicht eleganter?
      ($qs_cooked = http_build_query($_GET)) == '' ? '' : '?';
    header("Location: $_SERVER[PHP_SELF]$qs_separator$qs_cooked");
    # HIER: logging ...
  }
  exit;
}

# bis hierher gekommen -> die Session wurde nicht gerade erst erzeugt,
# sondern war schon gespeichert -> Cookies sind also in Betrieb
if ( isset($_GET['check_new_session']) ) {
  # dieser Aufruf dient nur dazu, die Funktion des Session-Cookies zu prüfen  
  # -> Seite nochmal ohne Cookie-Check-Parameter aufrufen
  unset($_GET['check_new_session']);
  $qs_separator = # geht das nicht eleganter?
    ($qs_cooked = http_build_query($_GET)) == '' ? '' : '?';
  header("Location: $_SERVER[PHP_SELF]$qs_separator$qs_cooked");
  # HIER: logging ...
  exit;
}

# bis hierher gekommen -> Session funktioniert, kein Cookie-Check
# -> weiter mit Session-Timeout und Benutzeranmeldung

function logoutAndExit($logoutMessage) {
  # Login-Daten vergessen - nicht nötig, wenn Session gleich eh gelöscht wird
  #if ( isset($_SESSION['auth']) ) unset($_SESSION['auth']);
  
  session_destroy(); # dies löscht die Session-Datei
  # HIER NOCH: auf Fehler beim Session-Löschen reagieren

  # HIER NOCH: Session-Cookie löschen
  # (s. http://de2.php.net/manual/en/function.session-destroy.php)
  
  ?>
    <html><body>
      <h1>Abmeldung</h1>
      <p><?= $logoutMessage ?></p>
      <p><a href="<?= $_SERVER['PHP_SELF'] ?>">wieder anmelden</a></p>
    </body></html>
  <?php
  exit;
}

function showLoginPageAndExit($ivLoginMessage) {
  ?>
    <html><body>
      <h1>Anmeldung</h1>
      <?php
	if ( isset($ivLoginMessage) ) {
	  ?>
	    <p><strong><?= $ivLoginMessage ?></strong></p>
	  <?php
	}
      ?>
      <form action="<?= $_SERVER['REQUEST_URI'] ?>" method=post>
	<input type=hidden name=auth_action value=user_login>
	<p>Name:     <input type=text     name=auth_user><br>
	   Passwort: <input type=password name=auth_passwd>
	   <input type=submit></p>
      </form>
      <form action="<?= $_SERVER['REQUEST_URI'] ?>" method=post>
	<input type=hidden name=auth_action value=guest_login>
	<input type=submit value="als Gast anmelden">
      </form>
    </body></html>
  <?php
  $_SESSION['last_visited'] = $GLOBALS['now']; # Session-Zeitst. aktualisieren
  exit;
}

# Verzweigungen je nach Logout-Aktion, Login-Status und Session-Timeout
if ( $_REQUEST['action'] == 'logout' ) # Logout verlangt
  if ( isset($_SESSION['auth']) ) # angemeldet
    logoutAndExit('Sie sind nun abgemeldet.');
  else # nicht angemeldet
    logoutAndExit('Sie waren nicht an- oder bereits abgemeldet.');
else # kein Logout verlangt
  if ( isset($_SESSION['auth']) ) # angemeldet
    if ( $_SESSION['last_visited'] < $now - $sessionTimeout ) # Session-Timeout
      logoutAndExit('Ihre Sitzung ist wegen längerer Inaktivität abgelaufen.');
    else # Session noch gültig
      $_SESSION['last_visited'] = $now; # Session-Zeitstempel aktualisieren
      # (dies ist der einzige Zweig, nach dem es unten weitergeht)
  else { # nicht angemeldet -> Login-Prozedur
    # egal, wie's ausgeht: zunächst S.-Zeitstempel aktualisieren
    $_SESSION['last_visited'] = $now;
    if ( $_POST['auth_action'] == 'user_login' ) {
      # Login-Daten gesendet -> Anmeldung prüfen
      if ( $_POST['auth_user']   == 'asdf' &&
	   $_POST['auth_passwd'] == 'qwer' ) {
	# Login gültig -> in Sessiondaten schreiben
	$_SESSION['auth'] = array('user' => $_POST['auth_user']);
	
	# nochmal auf aufgerufene Seite umleiten,
	# sodass ein Browser-Refresh die POST-Daten nicht nochmal sendet
	header("Location: $_SERVER[REQUEST_URI]");
	exit;
      } else # Login ungültig (aus verschiedenen Gründen ...)
	     # -> Anmeldeseite mit entsprechender Meldung erneut zeigen
	showLoginPageAndExit('Anmeldung fehlgeschlagen');
    }
    elseif ( $_POST['auth_action'] == 'guest_login' ) {
      # Gast-Login -> in Sessiondaten schreiben
      $_SESSION['auth'] = array('guest' => true);
      
      # nochmal auf aufgerufene Seite umleiten,
      # sodass ein Browser-Refresh die POST-Daten nicht nochmal sendet
      header("Location: $_SERVER[REQUEST_URI]");
      exit;
    }
    else
      # nicht angemeldet und weder Login noch Logout verlangt
      # -> Anmeldeseite zeigen
      showLoginPageAndExit();
  } # Login-Prozedur


# Login-Daten gesendet? -> Fehler, erst abmelden
if ( isset($_POST['auth_action']) ) {
  ?>
    <html>
      <body>
	<h1>Fehler</h1>
	<p>Anmeldedaten gesendet! Erst abmelden vor erneutem Anmelden.</p>
	<p><a href="<?= $_SERVER['PHP_SELF'] ?>?action=logout"
	   >Abmelden</a>
	   <br>
	   <a href="<?= $_SERVER['REQUEST_URI'] ?>"
	   >Angemeldet bleiben und weiter</a>
	</p>
      </body>
    </html>
  <?php
}

# alle Anmelde- und Sessionformalitäten erledigt - jetzt geht's erst richtig los

?>

<html>
<body>
  <?php
    if ( isset($_SESSION['auth']['guest']) ) {
      ?> Angemeldet als Gast<br> <?php
    } else {
      ?> User = <?= $_SESSION['auth']['user'] ?><br> <?php
    }
  ?>
  Count = <?= $_SESSION['count'] ?><br>
  SID = <?= $PHPSESSID ?><br>
  <a href="<?= $_SERVER['REQUEST_URI'] ?>">nochmal</a>
  <p>
  <a href="<?= $_SERVER['PHP_SELF'] ?>?action=logout">abmelden</a>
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
