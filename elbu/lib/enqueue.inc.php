<?php
#
# functions for locking and number range management
#

# central declaration of lock and number range names
define('LOCK_NUMBER_RANGE',     'NUMBER_RANGE');
define('LOCK_ROOM_FOR_BOOKING', 'ROOM_FOR_BOOKING');
define('NUMBER_RANGE_AREA',     'AREA');
define('NUMBER_RANGE_ROOM',     'ROOM');
define('NUMBER_RANGE_ENTRY',    'ENTRY');

function printLockInfo($lockObject, $lockKey) {
  # little helper for log entries about locking actions
  return "object '$lockObject', key '$lockKey'";
}


function setLock($lockObject, $lockKey, $waitForLock = true) {
  global $user, $club, $userclub;
  
  logmsg(ent, 2, "--> setLock('$lockObject', '$lockKey', " .
			      ( $waitForLock ? 'true' : 'false' ) . ")");
  logmsg(lck, 1,
	 'lock for ' . printLockInfo($lockObject, $lockKey) . ' requested');

  # initialization
  $lockWaitLoop = 0;

  # try to set the lock
  # (lock object names should not contain SQL meta characters)
  while ( ! ($result = db_query("INSERT INTO `lock`
					(club, object, object_key,
					 user, userclub)
				 VALUES ('$club',
					 '$lockObject',
					 '" . db_escape_string($lockKey) . "',
					 '" . db_escape_string($user)    . "',
					 '$userclub')",
				DB_RETURN_DUP_KEY_CHECK)) ) {
    # no success -> investigate error reason more thoroughly
    if ( isset($result) )
      # $result is not NULL but FALSE => lock thus already set
      # (this distinction will become obsolete on introducing exceptions)
      if ( $waitForLock )
        if ( $lockWaitLoop < 100 ) { # continue to wait
	  logmsg(lck, 2, printLockInfo($lockObject, $lockKey) .
			 ' already locked, waiting for lock to be released');
	  $lockWaitLoop++;
	  usleep(200000); # 1/5 second should be appropriate
	} else { # timeout
	  logmsg(ent, 2, '<-- setLock(false)');
	  logmsg(lck, 1, 'timeout while waiting for release of lock for ' .
			 printLockInfo($lockObject, $lockKey));
          # here, precisely, the different error situations should be
          # distinguished more cleanly (-> exceptions)
	  return FALSE;
	}
      else { # don't wait any longer; give up immediately
	logmsg(lck, 1, printLockInfo($lockObject, $lockKey) .
		       ' already locked, lock not set');
	logmsg(ent, 2, '<-- setLock(false)');
	return FALSE;
      }
    else { # other error -> exception
      logmsg(ent, 2, '<-- setLock(false)');
      logmsg(lck, 1, 'error trying to set lock for ' .
		     printLockInfo($lockObject, $lockKey));
      return FALSE;
    }
  }
  
  # arrived here -> success, lock entry set
  logmsg(ent, 2, '<-- setLock(true)');
  logmsg(lck, 1, 'lock set for ' . printLockInfo($lockObject, $lockKey));
  return TRUE;
}


function releaseLock($lockObject, $lockKey) {
  global $club;

  logmsg(ent, 2, "--> releaseLock('$lockObject', '$lockKey')");

  # release lock;
  # should errors occur because non-lock owners can do that also,
  # a kind of lock ID should be introduced that is returned by setLock()
  # and must be given as argument to releaseLock()
  # (lock object names should not contain SQL meta characters)
  if ( db_query("DELETE FROM `lock`
		  WHERE club       = '$club'
		    AND object     = '$lockObject'
		    AND object_key = '" . db_escape_string($lockKey) . "'") )
    # lock entry deleted
    logmsg(lck, 1, 'lock released for ' . printLockInfo($lockObject, $lockKey));
  else # no lock entry deleted--so none was pending, never mind
    logmsg(lck, 1, 'no lock for ' . printLockInfo($lockObject, $lockKey) .
		   ' found to release');

  logmsg(ent, 2, '<-- releaseLock()');
}


function getNumberFromRange($nrName) {
  global $club;

  logmsg(ent, 2, "--> getNumberFromRange('$nrName')");
  
  if ( setLock(LOCK_NUMBER_RANGE, $nrName) ) {
    # first try to increment existing number range entry
    if ( db_query("UPDATE `number_range`
		      SET number = number + 1
		    WHERE club   = '$club'
		      AND name   = '$nrName'") )
      # succeeded -> read incremented number
      $result = db_query("SELECT number from `number_range`
			   WHERE club = '$club'
			     AND name = '$nrName'",
			 DB_RETURN_SINGLE_VALUE);
    else
      # number range was still empty -> insert "1"
      if ( db_query("INSERT INTO `number_range`
			    (  club,      name,  number)
		     VALUES ('$club', '$nrName', 1)") )
	# insertion successful
	$result = 1;
      else
	$result = 0; # exception occurred (handle reasonably later)

    # incementation finished -> release lock
    releaseLock(LOCK_NUMBER_RANGE, $nrName);

  } else
    # error locking the number range
    # (better handle as exception or the like later)
    $result = 0;
  
  logmsg(ent, 2, "<-- getNumberFromRange($result)");
  logmsg(inf, 1, "allocated number $result from range $nrName");
  return $result;
}


?>
