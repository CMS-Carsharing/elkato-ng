<?php
#
# Funktionen für Sperrungen und Nummernkreisverwaltung
#

# zentrale Deklaration von Sperren- und Nummernkreisnamen
define('LOCK_NUMBER_RANGE',     'NUMBER_RANGE');
define('LOCK_ROOM_FOR_BOOKING', 'ROOM_FOR_BOOKING');
define('NUMBER_RANGE_AREA',     'AREA');
define('NUMBER_RANGE_ROOM',     'ROOM');
define('NUMBER_RANGE_ENTRY',    'ENTRY');

function printLockInfo($lockObject, $lockKey) {
  # kleiner Helfer für Protokolleinträge zu Sperraktionen
  return "object '$lockObject', key '$lockKey'";
}


function setLock($lockObject, $lockKey, $waitForLock = true) {
  global $user, $club, $userclub;
  
  logmsg(ent, 2, "--> setLock('$lockObject', '$lockKey', " .
			      ( $waitForLock ? 'true' : 'false' ) . ")");
  logmsg(lck, 1,
	 'lock for ' . printLockInfo($lockObject, $lockKey) . ' requested');

  # Initialisierung
  $lockWaitLoop = 0;

  # versuchen, die Sperre zu setzen
  # (Sperrobjektnamen sollten keine SQL-Metazeichen enthalten)
  while ( ! ($result = db_query("INSERT INTO `lock`
					(club, object, object_key,
					 user, userclub)
				 VALUES ('$club',
					 '$lockObject',
					 '" . addslashes($lockKey) . "',
					 '" . addslashes($user)    . "',
					 '$userclub')",
				DB_RETURN_DUP_KEY_CHECK)) ) {
    # kein Erfolg -> Fehlerursache genauer untersuchen
    if ( isset($result) )
      # $result ist nicht NULL, sondern FALSE => Sperre also schon gesetzt
      # (diese Unterscheidung wird mit der Einführung von Exceptions obsolet)
      if ( $waitForLock )
        if ( $lockWaitLoop < 100 ) { # weiterwarten
	  logmsg(lck, 2, printLockInfo($lockObject, $lockKey) .
			 ' already locked, waiting for lock to be released');
	  $lockWaitLoop++;
	  usleep(200000); # 1/5 Sekunde sollte angemessen sein
	} else { # Timeout
	  logmsg(ent, 2, '<-- setLock(false)');
	  logmsg(lck, 1, 'timeout while waiting for release of lock for ' .
			 printLockInfo($lockObject, $lockKey));
	  # hier müsste prinzipiell noch sauberer zwischen den verschiedenen
	  # Fehlersituationen unterschieden werden (-> Exceptions)
	  return FALSE;
	}
      else { # nicht mehr warten; sofort aufgeben
	logmsg(lck, 1, printLockInfo($lockObject, $lockKey) .
		       ' already locked, lock not set');
	logmsg(ent, 2, '<-- setLock(false)');
	return FALSE;
      }
    else { # sonstiger Fehler -> Ausnahme
      logmsg(ent, 2, '<-- setLock(false)');
      logmsg(lck, 1, 'error trying to set lock for ' .
		     printLockInfo($lockObject, $lockKey));
      return FALSE;
    }
  }
  
  # bis hierher gekommen -> Erfolg, Sperreintrag gesetzt
  logmsg(ent, 2, '<-- setLock(true)');
  logmsg(lck, 1, 'lock set for ' . printLockInfo($lockObject, $lockKey));
  return TRUE;
}


function releaseLock($lockObject, $lockKey) {
  global $club;

  logmsg(ent, 2, "--> releaseLock('$lockObject', '$lockKey')");

  # Sperre löschen; falls es zu Fehlern kommen sollte, weil auch ein
  # Sperren-Nichtinhaber dies tun kann, müsste noch eine Art Sperren-ID
  # eingeführt werden, die von setLock() zurückgegeben wird und die
  # beim Aufruf von releaseLock() mitgegeben werden muss
  # (Sperrobjektnamen sollten keine SQL-Metazeichen enthalten)
  if ( db_query("DELETE FROM `lock`
		  WHERE club       = '$club'
		    AND object     = '$lockObject'
		    AND object_key = '" . addslashes($lockKey) . "'") )
    # Sperreintrag gelöscht
    logmsg(lck, 1, 'lock released for ' . printLockInfo($lockObject, $lockKey));
  else # keinen Sperreintrag gelöscht - war also keiner da, macht nix
    logmsg(lck, 1, 'no lock for ' . printLockInfo($lockObject, $lockKey) .
		   ' found to release');

  logmsg(ent, 2, '<-- releaseLock()');
}


function getNumberFromRange($nrName) {
  global $club;

  logmsg(ent, 2, "--> getNumberFromRange('$nrName')");
  
  if ( setLock(LOCK_NUMBER_RANGE, $nrName) ) {
    # zunächst versuchen, vorhandenen Nummernkreiseintrag hochzuzählen
    if ( db_query("UPDATE `number_range`
		      SET number = number + 1
		    WHERE club   = '$club'
		      AND name   = '$nrName'") )
      # hat geklappt -> hochgezählte Nummer lesen
      $result = db_query("SELECT number from `number_range`
			   WHERE club = '$club'
			     AND name = '$nrName'",
			 DB_RETURN_SINGLE_VALUE);
    else
      # Nummernkreis war noch leer -> "1" einfügen
      if ( db_query("INSERT INTO `number_range`
			    (  club,      name,  number)
		     VALUES ('$club', '$nrName', 1)") )
	# Einfügen erfolgreich
	$result = 1;
      else
	$result = 0; # Ausnahme aufgetreten (später sinnvoll behandeln)

    # Hochzählen fertig -> Sperre lösen
    releaseLock(LOCK_NUMBER_RANGE, $nrName);

  } else
    # Fehler beim Sperren des Nummernkreises
    # (besser irgendwann als Exception o.ä. abbilden)
    $result = 0;
  
  logmsg(ent, 2, "<-- getNumberFromRange($result)");
  logmsg(inf, 1, "allocated number $result from range $nrName");
  return $result;
}


?>
