<?php
#
# NEUER ANLAUF
#

# PHP-Initialisierung
# kann wegfallen, sobald PHP-Default auf UTF-8 umgestellt
ini_set('default_charset', 'UTF-8');

# NACHHER GGF. ÄNDERN
ini_set('session.save_path',       'elbu/var/sess');
ini_set('session.gc_maxlifetime',  31536000); # 1 Jahr
ini_set('session.cookie_lifetime', 31536000); # 1 Jahr
ini_set('session.use_strict_mode', true);
ini_set('session.cookie_httponly', 'on');
# NACHHER AKTIVIEREN - davon abhängig, ob DEV-System
#ini_set('session.cookie_secure',   'on');

# Session-Konfiguration der Anwendung
# NACHHER 1 JAHR
$sessionTimeout      = 30; # Sekunden

# Enums
define('LOGIN_STATUS_USER',                  0);
define('LOGIN_STATUS_GUEST_WITH_SESSION',    1);
define('LOGIN_STATUS_GUEST_WITHOUT_SESSION', 2);

# diese Werte werden auch wörtlich als Typkennzeichnung in den Ajax-Daten
# verwendet
define('MESSAGE_TYPE_SUCCESS', 'S');
define('MESSAGE_TYPE_ERROR',   'E');
define('MESSAGE_TYPE_DEBUG',   'D');

# initialer Zustand vor dem Session-Öffnen
$loginStatus   = LOGIN_STATUS_GUEST_WITHOUT_SESSION;
$messageList   = [];

# hier nur als Beispiel
$guestAllowed['vat'] = true;
$guestAllowed['zat'] = false;


#
# Funktionen
#
function pushMessage($msgType, $msgText) {
  global $messageList;

  $messageList[] = [ 'type' => $msgType,
                     'text' => $msgText ];
} # function pushMessage()


function outputMessages($format = 'HTML') {
  global $messageList, $ajaxData;

  switch ( $format ) {
    case 'HTML':
      if ( empty($messageList) ) return;

      # Hintergrundfarbe je nach Nachrichtentyp
      # (wäre in CSS sicher eleganter aufgehoben)
      static $msgTypeColor = [ MESSAGE_TYPE_SUCCESS => '#80ff80',
                               MESSAGE_TYPE_ERROR   => '#ff8080',
                               MESSAGE_TYPE_DEBUG   => '#ffff80' ];

      # Meldungsausgabe zunächst in String puffern, weil erst nach dem
      # Durchgehen der Liste feststeht, ob überhaupt etwas auszugeben ist
      # - explizit in Variable statt ob_start(); das wäre zu riskant, denn
      #   Ausgabepuffer könnte bereits im Aufrufkontext aktiv sein
      $msgHTML = '';
      foreach ( $messageList as $msg ) {
        # Ausgabe nach Meldungsart filtern
        switch ( $msg['type'] ) {
          case MESSAGE_TYPE_DEBUG: $displayMsg = false; break;
          default:                 $displayMsg = true;
        }

        if ( $displayMsg )
          $msgHTML .= '<li style="background-color: ' .
                      $msgTypeColor[$msg['type']] .
                      '"><p>' . htmlentities($msg['text']) .
                      "</p></li>\n";
      } # Schleife über Meldungen

      # Meldungsbereich insgesamt nur ausgeben, wenn überhaupt anzuzeigende
      # Meldungen da
      if ( ! empty($msgHTML) ) {
        ?>
          <ul style="border: 1px solid black">
            <?= $msgHTML ?>
          </ul>
        <?php
      }
      
      break;

    case 'JSON':
      foreach ( $messageList as $msg )
        # Ausgabe nach Meldungsart filtern
        switch ( $msg['type'] ) {
          case MESSAGE_TYPE_DEBUG:
            # nichts tun, Nachricht wegfiltern
            break;
          default:
            # Nachricht in Ausgabelisteübernehmen
            $ajaxData['messages'][] = $msg;
        }
  }

  $messageList = []; # Meldungen zurücksetzen
} # function outputMessages()


# gedacht für fundamentale Fehler, die die Ausführung der Anwendung komplett
# verhindern: Datenbank nicht da, System gesperrt, ungültige Gruppe, ...
function raiseErrorAndExit($responseCode, $errMsg) {
  global $isAjaxRequest, $ajaxData;

  # erstmal Struktur vereinheitlichen: String -> 1-element-Array
  if ( ! is_array($errMsg) ) $errMsg[] = $errMsg;

  # Fehlermeldung(en) - ggf. mehrere Absätze - zu HTML zusammenbauen
  $errMsgHtml = '';
  foreach ( $errMsg as $msgPara )
    $errMsgHtml .= '<p>' . htmlentities($msgPara) . "</p>\n";

  
  http_response_code($responseCode);

  if ( $isAjaxRequest ) {
    header('Content-Type: application/json');
    $ajaxData['errorHTML'] = $errMsgHtml;
    echo json_encode($ajaxData);
  }
  else {
    # Webseite, kein Ajax
    ?>
      <!doctype html><html><body>
        <?= $errMsgHtml ?>
      </html></body>
    <?php
  }

  exit;
} # function raiseErrorAndExit()


function deleteSession() {
  session_destroy(); # Session-Datei schließen und löschen
  # Daten im Programm löschen: wohl nicht nötig, da das Array beim
  # Öffnen einer neuen Session zunächst geleert wird, sodass keine Daten der
  # alten in der neuen Session landen
  #unset($_SESSION);
  setcookie(session_name(), '', time() - 3600); # Cookie löschen
} # function deleteSession()


function appendUrlArgs($urlPrefix, $data) {
  if ( empty($data) )
    return $urlPrefix;
  else
    return $urlPrefix .
           # Argument-Separator (b.a.w. schnell und unelegant)
           ( strpos($urlPrefix, '?') === false ? '?' : '&' ) .
           http_build_query($data);
} # function appendUrlArgs()


function checkLogin($userclub, $user, $passwd) {
  # Login-Check gegen .htpasswd-Datei
  # (somit identische Quelle wie für Basic Authentication)
  $p = popen("htpasswd -v /c/work/.htpasswd $user", "w");
  # FUNKTIONIERT NICHT - warum?!
  if ( $p === false ) {
    pushMessage(MESSAGE_TYPE_ERROR, 'Problem bei externer Passwortprüfung');
    return false;
  }

  fwrite($p, $passwd);
  $exit_code = pclose($p);

  if ( $exit_code === 0 ) # erstmal nur als Bsp.
    return true;
  else
    return false;
} # function checkLogin()


function openUserSession($optionalArgs = []) {
  global $guestAllowed, $linkPrefix, $user, $club, $userclub,
         $isAjaxRequest, $ajaxData,
         $loginStatus, $sessionTimeout, $messageList;
  # process optional arguments
  # (as of PHP 8, this should be replaced by real named arguments)
  #
  # set defaults
  $optionalArgs += [
    'loginBehaviour' => null
  ];  
  extract($optionalArgs, EXTR_REFS); # unwrap into local variables

  
  # Session-Situation erfassen
  if ( isset($_COOKIE[session_name()]) ) {
    session_start();
  
    if ( $_SESSION ) {
      # Session ist nichtleer, war also schon vorher da
      # -> prüfen, ob noch nicht abgelaufen
      $sessLastAccessTime = $_SESSION['lastAccessTime'] ?? 0;
      $sessStayLoggedIn   = $_SESSION['stayLoggedIn']   ?? false;
      pushMessage(MESSAGE_TYPE_DEBUG,
                  'Session zuletzt verwendet: ' .
                  date('c', $sessLastAccessTime) .
                  "; angemeldet bleiben = $sessStayLoggedIn");
  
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
  
  pushMessage(MESSAGE_TYPE_DEBUG, "0 sessionState: $sessionState");
  
  
  # Session-Aktionsargument erfassen
  $sessActionArg = $_REQUEST['sessionAction'] ?? '';
  pushMessage(MESSAGE_TYPE_DEBUG, "0 sessActionArg: $sessActionArg");
  
  
  # Entscheidungsmatrix für Session-Aktionen
  switch ( $sessionState ) {
    case 'login':
      switch ( $sessActionArg ) {
        # können bei Refresh auf Login-Formular vorkommen,
        # da dieses ja aus diversen Situationen heraus implizit aufgerufen wird
        case '':
        case 'logout':
        case 'loginForm':   $sessionAction = 'loginForm';   break;
  
        # das eigentliche Login -> Gültigkeit prüfen (weiter unten)
        case 'loginData':   $sessionAction = 'checkLogin';  break;
          
        case 'actAsGuest':  $sessionAction = 'guest';
      }
      break;
  
    case 'valid':
      switch ( $sessActionArg ) {
        case '':        $sessionAction  = 'loggedIn';   break;
        case 'logout':  $sessionAction  = 'logout';     break;
      }
      break;
  
    case 'invalid':
    case 'timeout':
      switch ( $sessActionArg ) {
        case '':
          # da ein (wenn auch ungültiges) Session-Cookie existiert(e), muss der
          # Anwender vorher angemeldet gewesen sein; daher jetzt erneutes Login
          # anbieten, auch wenn Gastzugang erlaubt
          pushMessage(MESSAGE_TYPE_ERROR,
                      ($sessionState == 'invalid'
                         ? 'Session ungültig oder abgelaufen'
                         : 'Session abgelaufen') .
                      '; bitte neu anmelden');
          $sessionAction  = 'loginForm';
          break;
  
        case 'loginForm':
          # da wir nicht wissen, ob die abgelaufene Session eine normale oder
          # eine Login-Session war, einfach nochmal Login anbieten - und zwar
          # ohne Fehlermeldung, weil Anwender ja ohnehin eine neue Session will
          $sessionAction = 'loginForm';
          break;
          
        case 'loginData':
          # Login ist nur bei gültiger Login-Session erlaubt (um Verwirrung
          # bei wohl nicht völlig auszuschließendem Refresh auf die eingereichten
          # Login-Daten auszuschließen)
          pushMessage(MESSAGE_TYPE_ERROR,
                      'Zeit zur Eingabe der Login-Daten abgelaufen; ' .
                      'bitte noch einmal versuchen');
          $sessionAction = 'loginForm';
          break;
          
        case 'logout':
          # Logout ist auch aus abgelaufener Session folgenlos möglich, also
          # nicht als Fehler aufrühren
          $sessionAction = 'logout';
          break;
          
        case 'actAsGuest': # dito
          $sessionAction = 'guest';
      }
      break;
  
    case 'none':
      switch ( $sessActionArg ) {
        case '':
        # bei Browser-Back mit anschließendem Refresh möglich
        case 'logout':      $sessionAction = 'guestOrLogin';      break;
        case 'loginForm':   $sessionAction = 'loginForm';         break;
        case 'loginData':   $sessionAction = 'cookiesForbidden';  break;
        # bei verbotenden Cookies statt Login möglich
        case 'actAsGuest':  $sessionAction = 'guest';
      }
  } # switch ( $sessionState )
  
  
  if ( ! isset($sessionAction) ) { # darf nicht passieren
    pushMessage(MESSAGE_TYPE_ERROR,
                "Interner Session-Fehler bei Status \"$sessionState\", " .
                "Session-Argument \"$sessActionArg\"");
    if ( $sessionState == 'valid' )
      # bestehende Session beibehalten
      $sessionAction  = 'loggedIn'; 
    else
      $sessionAction  = 'guestOrLogin';
  }
  
  pushMessage(MESSAGE_TYPE_DEBUG, "pre1 sessionAction: $sessionAction");
  
  
  # 1. Runde: ggf Umschreiben des Session-Status und der Seitenaktion
  switch ( $sessionAction ) {
    case 'loggedIn':
      # prüfen, ob Session-Daten zur aufgerufenen Gruppe passen
      # SPÄTER: Superuser gruppenübergreifende Session erlauben
      if ( $userclub == $_SESSION['userclub'] ) {
        # Gruppe passt -> restliche Session-Daten lesen
        $user = $_SESSION['user'];

        if ( isset($_SESSION['messages']) ) {
          # Meldungen von einer vorherigen Weiterleitung _vor_ in diesem
          # Skriptaufruf bereits entstande Meldungen hängen
          $messageList = array_merge($_SESSION['messages'], $messageList);
          unset($_SESSION['messages']);
        }
      }
      else {
        # Aufruf einer anderen Gruppe kommt einem Logout gleich
        deleteSession();
        $sessionState  = 'none';
        pushMessage(MESSAGE_TYPE_ERROR,
                    'Wechsel der Gruppe erfordert neue Anmeldung');
        $sessionAction = 'loginForm';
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
        pushMessage(MESSAGE_TYPE_ERROR,
                    'Login-Session abgelaufen; bitte Login neu eingeben');
        $sessionAction  = 'loginForm';
      }
      # die eigentliche Login-Validierung
      elseif ( ! checkLogin($userclub, $user, $passwd) ) {
        pushMessage(MESSAGE_TYPE_ERROR, 'Login ungültig');
        $sessionAction  = 'loginForm';
      }
      else { # Login erfolgreich
        $sessionAction = 'loginSuccessful';
        pushMessage(MESSAGE_TYPE_SUCCESS,
                    "Sie sind nun angemeldet als Benutzer $user");
    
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
      pushMessage(MESSAGE_TYPE_SUCCESS, 'Sie sind nun abgemeldet');
      $sessionAction    = 'loginForm'; # immer, auch wenn Gast erlaubt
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
        pushMessage(MESSAGE_TYPE_SUCCESS,
                    'Gast ggf. auf erlaubte Aktion umgeleitet');
      }
      else {
        # Gast gar nicht erlaubt -> Login verlangen
        # (dürfte eigentlich nicht vorkommen - nur, wenn während einer
        # Benutzeraktion Gast von erlaubt auf verboten geändert wird)
        pushMessage(MESSAGE_TYPE_ERROR, 'Gastzugang nicht erlaubt');
        $sessionAction  = 'loginForm';
      }
      break;
  
    case 'guestOrLogin':
      if ( $guestAllowed[$club] )
        # entscheiden, ob angefragte Aktion für Gast erlaubt ist
        # (hier nur als Beispiel)
        if ( empty($loginBehaviour) )
          $sessionAction = 'guest';
        else
          $sessionAction = 'loginForm';
      else
        # Gast gar nicht erlaubt -> Login verlangen
        $sessionAction  = 'loginForm';
  }
  
  pushMessage(MESSAGE_TYPE_DEBUG, "pre2 sessionState: $sessionState");
  pushMessage(MESSAGE_TYPE_DEBUG, "pre2 sessionAction: $sessionAction");
  
    
  # 2. Runde: ggf Umschreiben des Session-Status vor dem Login-Formular
  if ( $sessionAction == 'loginForm' ) {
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
        pushMessage(MESSAGE_TYPE_ERROR,
                    "Ungültiger Session-Status \"$sessionState\" bei Login");
    }
  
    # außerdem: Zieladresse nach erfolgreichem Login = Adresse des aktuellen
    # Requests (damit begonnene Navigation nach dem Login fortgesetzt wird),
    # aber ohne das sessionAction-Argument (sonst würde etwa nach erfolgreichem
    # Login gleich wieder ein Logout durchgeführt)
    $postLoginGetArgs = $_GET;
    unset($postLoginGetArgs['sessionAction']);
    $checkLoginUrl = "$_SERVER[PHP_SELF]?" . 
                     http_build_query($postLoginGetArgs);
  }
  
  pushMessage(MESSAGE_TYPE_DEBUG, "post2 sessionState: $sessionState");
  pushMessage(MESSAGE_TYPE_DEBUG, "post2 sessionAction: $sessionAction");
  
  
  # Sessionaktionen mit besonderer Behandlung
  $noSessionDialog = false;
  switch ( $sessionAction ) {
    # "Aktionen", die keine weiteren Session-Aktionen erfordern
    # -> nur Zustand global setzen und Session-Behandlung sofort beenden
    case 'loggedIn':
      $loginStatus     = LOGIN_STATUS_USER;
      $noSessionDialog = true;
      break;
      
    case 'guest':
      $loginStatus     = LOGIN_STATUS_GUEST_WITHOUT_SESSION;
      $noSessionDialog = true;
      break;

    # Sessionaktion, die ein Redirect erfordert
    case 'loginSuccessful':
      if ( $isAjaxRequest ) {
        # kein Redirect; stattdessen wie "schon vorher eingeloggt" behandeln
        $loginStatus     = LOGIN_STATUS_USER;
        $noSessionDialog = true;
      }
      else {
        # - Redirect nach erfolgreichem Login verhindert, dass bei einem Refresh
        #   die Login-Daten nochmal gesendet werden, was mit einer (für den
        #   Benutzer dann unverständlichen) Fehlermeldung enden würde
        # - wir leiten dorthin um, wo der Benutzer ursprünglich hinwollte; die
        #   (möglicherweise implizit ausgelöste) Login-Prozedur bricht also die
        #   gewählte Navigation nicht ab
        $redirectUrl = $_SERVER['REQUEST_URI'];
        header("Location: $redirectUrl");
        
        # anhängige Meldungen in Session sichern
        $_SESSION['messages'] = $messageList;
      }
  } # Sessionaktionen mit besonderer Behandlung


  # Session-Aktionen erledigt -> Session schließen, um Datei gleich freizugeben
  if ( $sessionState != 'none' ) {
    $_SESSION['lastAccessTime'] = time(); # letzte Zugriffszeit aktualisieren
    session_write_close();
  }
  
  
  if ( $isAjaxRequest ) {
    # Gruppenkontext in jedem Fall festhalten
    $ajaxData['sessionData'] = [ 'club'     => $club,
                                 'userclub' => $userclub ];
    $sessionData = &$ajaxData['sessionData'];

    if ( $noSessionDialog ) {
      # Login gültig oder Gastzugang erlaubt -> Situation festhalten
      switch ( $loginStatus ) {
        case LOGIN_STATUS_USER:
          $sessionData['loginStatus'] = 'loggedIn';
          $sessionData['user']        = $user;
          break;
        case LOGIN_STATUS_GUEST_WITH_SESSION:
          $sessionData['loginStatus'] = 'guestWithSession';
          break;
        case LOGIN_STATUS_GUEST_WITHOUT_SESSION:
          $sessionData['loginStatus'] = 'guestWithoutSession';
      }
    }
    else { # Login-Dialog nötig; macht der Client selbst,
           # hier nur die passenden Steuerinformationen senden
      $sessionData += [ 'loginStatus'    => 'loginRequired',
                        'loginSessionId' => session_id() ];

      outputMessages('JSON'); # Nachrichten in JSON umschaufeln

      # JSON-Response senden und nicht mehr zum Aufrufer zurückkehren
      http_response_code(401); # Unauthorized
      header('Content-Type: application/json');
      echo json_encode($ajaxData);
      exit;
    }
  } # Ajax-Request
  

  else { # Webseite, kein Ajax
    # alles fertig, falls kein Sessionaktionsdialog mehr folgt
    if ( $noSessionDialog ) return true;

    # bis hierher gekommen -> Login-Aktion mit eigenem Dialog ist nötig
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
        outputMessages();
  
        switch ( $sessionAction ) {
          case 'loginForm':
            ?>
              <form method=POST action="<?= $checkLoginUrl ?>">
                <p>Anmelden an Gruppe <?= $userclub ?></p>
                <p>Benutzer: <input type=text     name=authUser> (user)</p>
                <p>Passwort: <input type=password name=authPasswd> (pass)</p>
                <p><input type=checkbox name=stayLoggedIn>&nbsp;angemeldet
                   bleiben (bitte nicht auf öffentlich zugänglichen
                   Rechnern)</p>
                <input type=hidden name=sessionAction     value=loginData>
                <input type=hidden name=loginSessionId
                       value=<?= session_id() ?>>
                <button type=submit>Los!</button>
              </form>
            <?php
              if ( $guestAllowed[$club] ) {
                ?>
                  <p>oder
                     <a href="<?= $linkPrefix ?>&sessionAction=actAsGuest">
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
    
          case 'cookiesForbidden':
            ?>
              <p>Bitte Cookies aktivieren, dann
                 <a href="<?= $linkPrefix ?>&sessionAction=loginForm">
                 nochmal versuchen</a></p>
            <?php
            if ( $guestAllowed[$club] ) {
              ?>
                <p>oder
                   <a href="<?= $linkPrefix ?>&sessionAction=actAsGuest">
                     als Gast weitermachen</a></p>
              <?php
            }
            break;
    
          default:
            ?>
              <p>Ungültige $sessionAction: "<?= $sessionAction ?>"</p>
            <?php
        }
      ?>
    </body>
    </html>
    
    <?php

    exit; # nach Login-Dialog aussteigen
  } # Webseite, Session-Aktion nötig
} # function openUserSession()


#
# hier geht's los
#
# Aufrufart ermitteln und festhalten (auch für Verwendung in Funktionen)
if ( $isAjaxRequest = ! empty($_GET['ajax']) )
  # Ajax-Daten mit Grundlegendem initialisieren
  $ajaxData = ['requestTime' => date('c'),
               'messages'    => []];


# Gruppenkontext ermitteln und festhalten
$club       = $_GET['club']     ?? null;
$userclub   = $_GET['userclub'] ?? $club;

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
                      ? "Das Gruppenkürzel \"$club\""
                      : "Die Kombination aus Gruppenkürzel \"$club\" " .
                        "und Nutzergruppenkürzel \"$userclub\"" ) .
                    ' in diesem Buchungssystem nicht gültig.';
  }
}

if ( ! empty($clubErrMsg) )
  raiseErrorAndExit(403, [$clubErrMsg,
                          'Bitte erkundigen Sie sich bei Ihrer ' .
                          'Carsharing-Gruppe nach ' .
                          'der richtigen Webadresse für das Buchungssystem.']);


# NACHHER AN ANWENDUNG ANPASSEN
#$linkPrefix = $_SERVER['PHP_SELF'];
$linkPrefix = "$_SERVER[PHP_SELF]?club=$club&userclub=$userclub";


# kommt nur zurück, wenn eingeloggt oder Gast
openUserSession(['loginBehaviour' => $_GET['loginBehaviour'] ?? null]);


#
# grundlegende Verzweigung: Webseite vs. Ajax-Service
#
if ( $isAjaxRequest ) {
  #
  # Ajax
  #
  # Beispieldaten
  $ajaxData['applData'] = [ 'bla' => 'blubb' ];

  # Nachrichten in JSON umschaufeln
  # (können auch noch welche vom Login-Procedere sein)
  outputMessages('JSON');

  header('Content-Type: application/json');
  http_response_code(400); # nur zum Testen
  echo json_encode($ajaxData);
}

else {
  #
  # Webseite
  #
  ?>
  
  <!doctype html>
  <html>
  <head>
    <meta name="viewport" content="initial-scale=1">
    <style>
      /* The Modal (background) */
      .modal {
        display:  none;  /* Hidden by default */
        position: fixed; /* Stay in place */
        z-index:  1; /* Sit on top */
        left:     0;
        top:      0;
        width:    100%; /* Full width */
        height:   100%; /* Full height */
        overflow: auto; /* Enable scroll if needed */
        background-color: rgb(0,0,0); /* Fallback color */
        background-color: rgba(0,0,0,0.4); /* Black w/ opacity */
      }
      
      /* Modal Content/Box */
      .modal-content {
        display:          none;  /* Hidden by default */
        /* background-color: #fefefe; */
        background-color: #ffffff;
        margin:           15% auto; /* 15% from the top and centered */
        padding:          20px;
        border:           1px solid #888;
        width:  80%; /* Could be more or less, depending on screen size */
      }

      ul li p { margin: 0 }
    </style>

    <script>
      function showErrorModal(msgHTML) {
        showModalGeneral(msgHTML +
          '<p><button type=button onClick="hideModal()">Mist!</button></p>');
      } // function showErrorModal()

      function showModalGeneral(innerHTML) {
        document.getElementById("modalMessage").innerHTML = innerHTML;
        // "initial" bewirkt hier nicht dasselbe wie "gar nicht gesetzt",
        // also eine Anzeige des <DIV> als Block - ?!?
        document.getElementById("modal-content-general").style.display
                                                          = "block";
        document.getElementById("myModal").style.display  = "block";
      } // function showModalGeneral()

      function hideModal() {
        document.getElementById("myModal").style.display  = "none";
        document.getElementById("modal-content-general").style.display = "none";
        document.getElementById("modal-login-form").style.display = "none";
        document.getElementById("modalMessage").innerHTML = "";
      } // function hideModal()

      function getDataFromAjaxResponse(oAjax) {
        // endet mit true, wenn Response fertig und User-Session gültig
        // und Programm somit sinnvoll fortgesetzt werden kann, sonst mit false

        // uninteressante Zwischendurch-Aufrufe während der Requestabwicklung
        // abfangen
        if ( oAjax.readyState < 4 ) return false;

        var responseContentType = oAjax.getResponseHeader("Content-Type");
        var responseIsJSON      = responseContentType == "application/json";

        if ( oAjax.status == 200 && responseIsJSON ) {
          alert("alles klar; Response: " + oAjax.responseText);
          return JSON.parse(oAjax.responseText);
        }

        else if ( oAjax.status == 401 && responseIsJSON ) {
          // Login oder ggf. Gastwahl angefordert

          // "initial" bewirkt hier nicht dasselbe wie "gar nicht gesetzt",
          // also eine Anzeige des <DIV> als Block - ?!?
          document.getElementById("modal-login-form").style.display = "block";
          document.getElementById("myModal").style.display  = "block";
          return false;
        }

        else if ( oAjax.status == 403 && responseIsJSON ) {
          // Serverskript läuft, meldet aber ein hier nicht behebbares Problem;
          // in CSS-Popup als HTML ausgeben
          showErrorModal(JSON.parse(oAjax.responseText).errorHTML);
          return false;
        }

        else {
          // irgend sonst ein Fehler
          showErrorModal("<p>Ajax-Fehler " + oAjax.status + ": " +
                         oAjax.statusText + ", Content-Type: " +
                         responseContentType + ", Response:</p>" +
                         // wenn HTML, wäre dann ein iFrame machbar + eleganter?
                         "<p>" + htmlEntities(oAjax.responseText) + "</p>");
          return false;
        }
      } // function getDataFromAjaxResponse()

      function htmlEntities(str) {
        return String(str).replace(/&/g, '&amp;')
                          .replace(/</g, '&lt;')
                          .replace(/>/g, '&gt;')
                          .replace(/"/g, '&quot;');
      } // function htmlEntities()
      
      function loadData(loginBehaviour) {
        var oAjax = new XMLHttpRequest();
        oAjax.onreadystatechange = function() {
            // nur weitermachen, wenn Daten erfolgreich geholt
            var responseData = getDataFromAjaxResponse(this);
            if ( responseData === false ) return;

            alert('Response da: ' + responseData.applData.bla);

            /*
            if ( responseData.errorMsg !== undefined ) {
              alert("PHP-Fehler: " + responseData.errorMsg);
              return;
            }
            */

            /*            
            // Hinweis auf Synchronisierung ausblenden
            // (bevor gleich ggf. Meldungen kommen)
            document.getElementById("myModal").style.display = "none";

            else {
              // neuer Text geliefert -> in Textfeld kippen
              document.getElementById("editBox").value = responseData.contents;
            }
            */
          } // der onReadyStateChange-Handler

        // Parameter für den Ajax-Aufruf zusammenstellen
        // vgl. https://code-boxx.com/build-query-string-javascript/
        var oQuery = new URLSearchParams({ ajax:           1,
                                           loginBehaviour: loginBehaviour });
        var ajaxUrl = "<?= $linkPrefix ?>";
        ajaxUrl += (ajaxUrl.indexOf("?") >= 0 ? "&" : "?") + oQuery.toString();

        //alert(ajaxUrl);
        oAjax.open("GET", ajaxUrl, true);
        oAjax.send();

        // Reaktion auf die Response erfolgt im obigen
        // onreadystatechange-Callback
      } // function loadData()
    </script>
  </head>
  <body>
    <p><b>
      Gruppe = <?= $club ?><!--
      --><?= $club == $userclub ? '' : ", Nutzergruppe = $userclub" ?>
    </b></p>
  
    <?php outputMessages(); ?>
  
    <?php if ( $loginStatus != LOGIN_STATUS_USER ) { ?>
      <p>Unterwegs bei <?= $userclub ?> als Gast</p>
    <?php } else { ?>
      <p>Angemeldet an <?= $userclub ?> als <?= $user ?>
         (<?= $_SESSION['stayLoggedIn'] ? 'dauerhafte' : 'temporäre' ?> Session)
      </p>
    <?php } ?>
    
    <p>diese Aktivität darf
       <?= $_GET['loginBehaviour'] ?? false == 'required'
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
      <a href="<?= $linkPrefix ?>&loginBehaviour=required">
         darf nur ein angemeldeter Nutzer</a>,
      <a href="<?= $_SERVER['PHP_SELF'] ?>?club=vat&loginBehaviour=required">
         bei vat</a>,
      <a href="<?= $_SERVER['PHP_SELF'] ?>?club=zat&loginBehaviour=required">
         bei zat</a>,
      <a href="<?= $_SERVER['PHP_SELF']
                   ?>?club=zat&userclub=vat&loginBehaviour=required">
         bei vat@zat</a>
    </p>
    
    <?php if ( $loginStatus != LOGIN_STATUS_USER ) { ?>
      <p><a href="<?= $linkPrefix ?>&sessionAction=loginForm">Anmelden</a>
      </p>
    <?php } else { ?>
      <p><a href="<?= $linkPrefix ?>&sessionAction=logout">Abmelden</a></p>
    <?php } ?>

    <h1>Ajax</h1>
    <p>Daten holen:
       <a href="#" onClick="loadData(0)">
         als Gast erlaubt</a>,
       <a href="#" onClick="loadData('loginRequired')">
         nur als angemeldeter Nutzer erlaubt</a></p>

    <div id="myModal" class="modal">
      <!-- container for unspecific modal content -->
      <div class="modal-content" id="modal-content-general">
        <p id="modalMessage"/>
      </div>
      <!-- modal login form -->
      <div class="modal-content" id="modal-login-form">
        <form method=POST action="<?= $checkLoginUrl ?>">
          <p>Anmelden an Gruppe <?= $userclub ?></p>
          <p>Benutzer: <input type=text     name=authUser></p>
          <p>Passwort: <input type=password name=authPasswd></p>
          <p><input type=checkbox name=stayLoggedIn>&nbsp;angemeldet
             bleiben (bitte nicht auf öffentlich zugänglichen
             Rechnern)</p>
          <input type=hidden name=sessionAction     value=loginData>
          <input type=hidden name=loginSessionId
                 value=<?= session_id() ?>>
          <button type=submit>Los!</button>
        </form>
        <?php if ( $guestAllowed[$club] ) { ?>
          <p>oder
             <a href="<?= $linkPrefix ?>&sessionAction=actAsGuest">
               als Gast weitermachen</a></p>
        <?php } ?>
      </div>
    </div>
  </body>
  </html>

  <?php
} # Webseite
