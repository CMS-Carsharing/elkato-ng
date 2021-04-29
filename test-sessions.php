<?php
#
# NEUER ANLAUF
#

ini_set('default_charset', 'UTF-8');
ini_set('session.save_path',       'elbu/var/sess');
ini_set('session.gc_maxlifetime',  31536000); # 1 Jahr
ini_set('session.cookie_lifetime', 31536000); # 1 Jahr
ini_set('session.use_strict_mode', true);
ini_set('session.cookie_httponly', 'on');
# dies nachher davon abhängig machen, ob DEV-System
#ini_set('session.cookie_secure',   'on');


$guestAllowed['vat'] = true;
$guestAllowed['zat'] = false;
$sessionTimeout      = 30; # Sekunden


# Gruppenkontext ermitteln und festhalten
$club       = $_GET['club']     ?? null;
$userclub   = $_GET['userclub'] ?? $club;
$linkPrefix = "$_SERVER[PHP_SELF]?club=$club&userclub=$userclub";

# Gültigkeit des Gruppenkürzels prüfen
if ( empty($club) )
  $clubErrMsg = 'Es wurde keine Gruppe zur Anmeldung gewählt.';
else {
  # Gültigkeit der Gruppe + Usergruppe prüfen (hier nur als Beispiel)
  switch ( $club ) {
    case 'vat':
    case 'zat':
      # Gruppe gültig
      $clubErrMsg = null;
      break;

    default:
      $clubErrMsg = ($club == $userclub
                      ? "Die Gruppe \"$club\""
                      : "Die Kombination aus Gruppe \"$club\" " .
                        "und Nutzergruppe \"$userclub\"" ) .
                    ' in diesem Buchungssystem nicht gültig.';
  }
}

if ( ! empty($clubErrMsg) ) {
  # hier bei Gelegenheit eine globale Fehlerseite aufrufen
  # (braucht's die vielleicht noch sonstwo?)
  ?>
    <!doctype html><html><body>
      <p><?= $clubErrMsg ?></p>
      <p>Bitte erkundigen Sie sich bei Ihrer Gruppe nach der richtigen
         Webadresse für das Buchungssystem.</p>
    </html></body>
  <?php
  exit;
}


function deleteSession() {
  session_destroy(); # Session-Datei schließen und löschen
  # Daten im Programm löschen: wohl nicht nötig, da das Array beim
  # Öffnen einer neuen Session zunächst geleert wird, sodass keine Daten der
  # alten in der neuen Session landen
  #unset($_SESSION);
  setcookie(session_name(), '', time() - 3600); # Cookie löschen
} # function deleteSession()


$debugMsgs   = [];
$errorMsgs   = [];
$successMsgs = [];

# Session-Situation erfassen
if ( isset($_COOKIE[session_name()]) ) {
  session_start();

  if ( $_SESSION ) {
    # Session ist nichtleer, war also schon vorher da
    # -> prüfen, ob noch nicht abgelaufen
    $sessLastAccessTime = $_SESSION['lastAccessTime'] ?? 0;
    $sessStayLoggedIn   = $_SESSION['stayLoggedIn']   ?? false;
    $debugMsgs[]        = 'Session zuletzt verwendet: ' .
                          date('c', $sessLastAccessTime) .
                          "; angemeldet bleiben = $sessStayLoggedIn";

    if ( $sessStayLoggedIn or
         $sessLastAccessTime + $sessionTimeout >= time() )
      # Session noch gültig
      if ( ! empty($_SESSION['loginPending']) )
        $sessionState = 'login';
      else
        $sessionState = 'valid';
    else {
      # Session abgelaufen; auch gleich löschen, da sie sowieso nicht mehr
      # gebraucht wird (dabei nehmen wir in Kauf, dass wir dann nicht mehr
      # merken, wenn diese Session einer anderen Gruppe zugeordnet war,
      # und keine entsprechende Meldung zeigen können)
      deleteSession();
      $sessionState = 'timeout';
    }
  }
  else {
    # Session ist leer, also neu erzeugt, Cookie also abgelaufen
    # neue, unbenutzte Session gleich wieder runterreißen
    deleteSession();
    $sessionState = 'invalid';
  }
}
else { # kein Session-Cookie bekommen
  $sessionState = 'none';
}

$debugMsgs[] = "0 sessionState: $sessionState";


# Session-Aktionsargument erfassen
$sessActionArg = $_REQUEST['sessAction'] ?? '';
$debugMsgs[]   = "0 sessActionArg: $sessActionArg";


# Entscheidungsmatrix für Session-Aktionen
switch ( $sessionState ) {
  case 'login':
    switch ( $sessActionArg ) {
      # können bei Refresh auf Login-Formular vorkommen,
      # da dieses ja aus diversen Situationen heraus implizit aufgerufen wird
      case '':
      case 'logout':
      case 'loginForm':   $pageAction = 'loginForm';   break;

      # das eigentliche Login -> Gültigkeit prüfen (weiter unten)
      case 'loginData':   $pageAction = 'checkLogin';  break;
        
      case 'actAsGuest':  $pageAction = 'guest';
    }
    break;

  case 'valid':
    switch ( $sessActionArg ) {
      case '':        $pageAction  = 'loggedIn';   break;
      case 'logout':  $pageAction  = 'logout';     break;
    }
    break;

  case 'invalid':
  case 'timeout':
    switch ( $sessActionArg ) {
      case '':
        # da ein (wenn auch ungültiges) Session-Cookie existiert(e), muss der
        # Anwender vorher angemeldet gewesen sein; daher jetzt erneutes Login
        # anbieten, auch wenn Gastzugang erlaubt
        $errorMsgs[] = ($sessionState == 'invalid'
                          ? 'Session ungültig oder abgelaufen'
                          : 'Session abgelaufen') .
                       '; bitte neu anmelden';
        $pageAction  = 'loginForm';
        break;

      case 'loginForm':
        # da wir nicht wissen, ob die abgelaufene Session eine normale oder
        # eine Login-Session war, einfach nochmal Login anbieten - und zwar
        # ohne Fehlermeldung, weil Anwender ja ohnehin eine neue Session will
        $pageAction = 'loginForm';
        break;
        
      case 'loginData':
        # Login ist nur bei gültiger Login-Session erlaubt (um Verwirrung
        # bei wohl nicht völlig auszuschließendem Refresh auf die eingereichten
        # Login-Daten auszuschließen)
        $errorMsgs[] = 'Zeit zur Eingabe der Login-Daten abgelaufen; ' .
                       'bitte noch einmal versuchen';
        $pageAction = 'loginForm';
        break;
        
      case 'logout':
        # Logout ist auch aus abgelaufener Session folgenlos möglich, also
        # nicht als Fehler aufrühren
        $pageAction = 'logout';
        break;
        
      case 'actAsGuest': # dito
        $pageAction = 'guest';
    }
    break;

  case 'none':
    switch ( $sessActionArg ) {
      case '':
      # bei Browser-Back mit anschließendem Refresh möglich
      case 'logout':      $pageAction = 'guestOrLogin';      break;
      case 'loginForm':   $pageAction = 'loginForm';         break;
      case 'loginData':   $pageAction = 'cookiesForbidden';  break;
      # bei verbotenden Cookies statt Login möglich
      case 'actAsGuest':  $pageAction = 'guest';
    }
} # switch ( $sessionState )


if ( ! isset($pageAction) ) { # darf nicht passieren
  $errorMsgs[] = "Interner Session-Fehler bei Status \"$sessionState\", " .
                 "Session-Argument \"$sessActionArg\"";
  if ( $sessionState == 'valid' )
    # bestehende Session beibehalten
    $pageAction  = 'loggedIn'; 
  else
    $pageAction  = 'guestOrLogin';
}

$debugMsgs[] = "pre1 pageAction: $pageAction";


# 1. Runde: ggf Umschreiben des Session-Status und der Seitenaktion
switch ( $pageAction ) {
  case 'loggedIn':
    # prüfen, ob Session-Daten zur aufgerufenen Gruppe passen
    # SPÄTER: Superuser gruppenübergreifende Session erlauben
    if ( $userclub == $_SESSION['userclub'] ) {
      # Gruppe passt -> restliche Session-Daten lesen
      $user = $_SESSION['user'];
    }
    else {
      # Aufruf einer anderen Gruppe kommt einem Logout gleich
      deleteSession();
      $sessionState  = 'none';
      $errorMsgs[]   = 'Wechsel der Gruppe erfordert neue Anmeldung';
      $pageAction    = 'loginForm';
    }
    break;

  case 'checkLogin':
    # Logindaten empfangen -> jetzt prüfen
    $user      = $_POST['authUser']       ?? '';
    $passwd    = $_POST['authPasswd']     ?? '';
    $logSessId = $_POST['loginSessionId'] ?? '';

    # erstmal die Fehlersituationen durchgehen
    # Prüfung der mitgegebenen Login-Session-ID verhindert, dass sich ein
    # Nachnutzer unerlaubterweise mit den Login-Daten einer vorigen Session
    # anmeldet, die noch in der Browser-Seitenhistorie verborgen sind
    # (mittels Zurückblättern bis zur ersten Seite nach dem Login und dann
    # Refresh - das würde die POST-Daten des Login-Formulars nochmal senden)
    if ( $logSessId != session_id() ) {
      $errorMsgs[] = 'Login-Session abgelaufen; bitte Login neu eingeben';
      $pageAction  = 'loginForm';
    }
    # die eigentliche Login-Validierung
    elseif ( $user != 'user' or $passwd != 'pass' ) { # erstmal nur als Bsp.
      $errorMsgs[] = 'Login ungültig';
      $pageAction  = 'loginForm';
    }
    else { # Login erfolgreich
      $pageAction = 'loginSuccessful';
  
      # Login-Session beenden, sofern noch nicht abgelaufen
      if ( $sessionState == 'login' ) deleteSession();
  
      # eigentliche Session öffnen
      session_start();
      $sessionState             = 'valid';
      $_SESSION['user']         = $user;
      $_SESSION['userclub']     = $userclub;
      $_SESSION['stayLoggedIn'] = $_POST['stayLoggedIn'] ?? false;

      # für später
      $_SESSION['csrfToken']    = bin2hex(random_bytes(20));
    }
    break;

  case 'logout':
    # bestehende Session beenden, sofern nicht bereits abgelaufen
    if ( $sessionState == 'valid' )  deleteSession();
    $sessionState  = 'none';
    $successMsgs[] = 'Sie sind nun abgemeldet';
    $pageAction    = 'loginForm'; # immer, auch wenn Gast erlaubt
    break;

  case 'guest': # explizit "als Gast" gewählt
    if ( $guestAllowed[$club] ) {
      # bestehende Session beenden, falls aus Login herausgesprungen
      if ( $sessionState == 'login' ) {
        deleteSession();
        $sessionState = 'none';
      }
      # prüfen, ob zuvor gewählte Aktion erlaubt,
      # und andernfalls auf erlaubte umleiten (hier nur als Beispiel)
      $successMsgs[] = 'Gast ggf. auf erlaubte Aktion umgeleitet';
    }
    else {
      # Gast gar nicht erlaubt -> Login verlangen
      # (dürfte eigentlich nicht vorkommen - nur, wenn während einer
      # Benutzeraktion Gast von erlaubt auf verboten geändert wird)
      $errorMsgs[] = 'Gastzugang nicht erlaubt';
      $pageAction  = 'loginForm';
    }
    break;

  case 'guestOrLogin':
    if ( $guestAllowed[$club] )
      # entscheiden, ob angefragte Aktion für Gast erlaubt ist
      # (hier nur als Beispiel)
      if ( isset($_GET['loginRequired']) )
        $pageAction    = 'loginForm';
      else
        $pageAction    = 'guest';
    else
      # Gast gar nicht erlaubt -> Login verlangen
      $pageAction  = 'loginForm';
}

$debugMsgs[] = "pre2 sessionState: $sessionState";
$debugMsgs[] = "pre2 pageAction: $pageAction";

  
# 2. Runde: ggf Umschreiben des Session-Status vor dem Login-Formular
if ( $pageAction == 'loginForm' ) {
  switch ( $sessionState ) {
    case 'login':
      # nichts tun, aktuelle Login-Session beibehalten
      # (kommt beim Refresh auf das Login-Formular sowie falschem Login vor)
      break;

    case 'none':
    case 'invalid':
    case 'timeout':
      # neue Login-Session öffnen
      session_start();
      $sessionState = 'login';
      $_SESSION['loginPending'] = true;
      break;

    default: # darf nicht passieren
      $errorMsgs[] = "Ungültiger Session-Status \"$sessionState\" bei Login";
  }

  # außerdem: Zieladresse nach erfolgreichem Login = Adresse des aktuellen
  # Requests (damit begonnene Navigation nach dem Login fortgesetzt wird),
  # aber ohne das sessAction-Argument (sonst würde etwa nach erfolgreichem
  # Login gleich wieder ein Logout durchgeführt)
  $postLoginGetArgs = $_GET;
  unset($postLoginGetArgs['sessAction']);
  $checkLoginUrl = "$_SERVER[PHP_SELF]?" . 
                   http_build_query($postLoginGetArgs);
}

$debugMsgs[] = "post2 sessionState: $sessionState";
$debugMsgs[] = "post2 pageAction: $pageAction";


# Session-Aktionen erledigt -> Session schließen, um Datei gleich freizugeben
if ( $sessionState != 'none' ) {
  $_SESSION['lastAccessTime'] = time(); # letzte Zugriffszeit aktualisieren
  session_write_close();
}


# Seitenaktionen, die ein Redirect erfordern
if ( $pageAction == 'loginSuccessful' ) {
  # - Redirect nach erfolgreichem Login verhindert, dass bei einem Refresh
  #   die Login-Daten nochmal gesendet werden, was mit einer (für den Benutzer
  #   dann unverständlichen) Fehlermeldung enden würde
  # - wir leiten dorthin um, wo der Benutzer ursprünglich hinwollte; die
  #   (möglicherweise implizit ausgelöste) Login-Prozedur bricht also die
  #   gewählte Navigation nicht ab
  $redirectUrl = $_SERVER['REQUEST_URI'];
  header("Location: $redirectUrl");
}


?>
<!doctype html>
<html>
<head>
  <meta name="viewport" content="initial-scale=1">
  <style>
    ul li p { margin: 0 }
  </style>
</head>
<body>
  <p><b>
    Gruppe = <?= $club ?><!--
    --><?= $club == $userclub ? '' : ", Nutzergruppe = $userclub" ?>
  </b></p>
  <?php
    if ( $debugMsgs and false ) {
      ?>
        <div style="background-color: #ffff80">
          <ul>
            <?php
              foreach ( $debugMsgs as $debugMsg )
                echo "<li><p>$debugMsg</p></li>\n";
            ?>
          </ul>
        </div>
      <?php
    }
    if ( $errorMsgs ) {
      ?>
        <div style="background-color: #ff8080">
          <ul>
            <?php
              foreach ( $errorMsgs as $errMsg )
                echo "<li><p>$errMsg</p></li>\n";
            ?>
          </ul>
        </div>
      <?php
    }
    if ( $successMsgs ) {
      ?>
        <div style="background-color: #80ff80">
          <ul>
            <?php
              foreach ( $successMsgs as $succMsg )
                echo "<li><p>$succMsg</p></li>\n";
            ?>
          </ul>
        </div>
      <?php
    }
    switch ( $pageAction ) {
      case 'loginForm':
        ?>
          <form method=POST action="<?= $checkLoginUrl ?>">
            <p>Anmelden an Gruppe <?= $userclub ?></p>
            <p>Benutzer: <input type=text     name=authUser> (user)</p>
            <p>Passwort: <input type=password name=authPasswd> (pass)</p>
            <p><input type=checkbox name=stayLoggedIn>&nbsp;angemeldet
               bleiben (bitte nicht auf öffentlich zugänglichen Rechnern)</p>
            <input type=hidden name=sessAction     value=loginData>
            <input type=hidden name=loginSessionId value=<?= session_id() ?>>
            <button type=submit>Los!</button>
          </form>
        <?php
          if ( $guestAllowed[$club] ) {
            ?>
              <p>oder
                 <a href="<?= $linkPrefix ?>&sessAction=actAsGuest">
                   als Gast weitermachen</a></p>
            <?php
          }
        break;

      case 'loginSuccessful':
        # Dummy-Seite für den Fall, dass Umleitung unterdrückt
        ?>
          <p>Login erfolgreich; Umleitung nach
             <a href="<?= $redirectUrl ?>"><?= $redirectUrl ?></a></p>
        <?php
        break;

      case 'loggedIn':
      case 'guest':
        if ( $pageAction == 'guest' ) {
          ?><p>Unterwegs bei <?= $userclub ?> als Gast</p><?php
        } else {
          ?><p>Angemeldet an <?= $userclub ?> als <?= $user ?>
            (<?= $_SESSION['stayLoggedIn'] ? 'dauerhafte' : 'temporäre' ?>
            Session)</p><?php
        }
        ?>
          <p>diese Aktivität darf
             <?= $_GET['loginRequired'] ?? false
                   ? 'nur ein angemeldeter Nutzer'
                   : 'ein Gast' ?></p>
          <p>
            <a href="<?= $linkPrefix ?>">darf ein Gast</a>,
            <a href="<?= $_SERVER['PHP_SELF'] ?>?club=vat">bei vat</a>,
            <a href="<?= $_SERVER['PHP_SELF'] ?>?club=zat">bei zat</a>,
            <a href="<?= $_SERVER['PHP_SELF'] ?>?club=zat&userclub=vat">
               bei vat@zat</a>
          </p>
          <p>
            <a href="<?= $linkPrefix ?>&loginRequired=1">
               darf nur ein angemeldeter Nutzer</a>,
            <a href="<?= $_SERVER['PHP_SELF'] ?>?club=vat&loginRequired=1">
               bei vat</a>,
            <a href="<?= $_SERVER['PHP_SELF'] ?>?club=zat&loginRequired=1">
               bei zat</a>,
            <a href="<?= $_SERVER['PHP_SELF']
                         ?>?club=zat&userclub=vat&loginRequired=1">
               bei vat@zat</a>
          </p>
        <?php
        if ( $pageAction == 'guest' ) {
          ?><p><a href="<?= $linkPrefix ?>&sessAction=loginForm">
               Anmelden</a></p><?php
        } else {
          ?><p><a href="<?= $linkPrefix ?>&sessAction=logout">Abmelden
               </a></p><?php
        }
        break;

      case 'cookiesForbidden':
        ?>
          <p>Bitte Cookies aktivieren, dann
             <a href="<?= $linkPrefix ?>&sessAction=loginForm">
             nochmal versuchen</a></p>
        <?php
        if ( $guestAllowed[$club] ) {
          ?>
            <p>oder
               <a href="<?= $linkPrefix ?>&sessAction=actAsGuest">
                 als Gast weitermachen</a></p>
          <?php
        }
        break;

      default:
        ?>
          <p>Ungültige $pageAction: "<?= $pageAction ?>"</p>
        <?php
    }
  ?>
</body>
</html>


<?php

exit;
#
# ALTER ANLAUF
#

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
