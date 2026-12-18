<?php


# log message classes as constants
define('adm', 'adm');
define('aut', 'aut');
define('dbg', 'dbg');
define('dbs', 'dbs');
define('ent', 'ent');
define('err', 'err');
define('inf', 'inf');
define('log', 'log');
define('lck', 'lck');
define('php', 'php');
define('trs', 'trs'); # don't remember what this was actually meant for ...

function getLoggingTimeLabel() {
  #$t = strftime('%Y%m%d %H:%M:%S', time()); # PHP < 8.0

  # this initialization of a static variable by a non-constant expression
  # works as of PHP 8.1 (although the PHP doc says it's as of 8.3,
  # see https://www.php.net/manual/en/language.variables.scope.php#language.variables.scope.static)
  static $oDateFormatter = new IntlDateFormatter(NULL,
                                                 IntlDateFormatter::FULL,
                                                 IntlDateFormatter::FULL,
                                                 NULL, NULL,
                                                 'yyyyMMdd HH:mm:ss');
  return $oDateFormatter->format(time());
}


# our own error handler
# – logs errors to application logfile
# – shows generalized error hint to user
# – prevents writing detailed error info to normal output
#   in case display_errors = On
function writeErrorToLogfile($errno, $errstr, $errfile, $errline)
{
  global $php_error_reported, $mrbs_admin_email, $lang;
  
  $errlevel = 1;

  switch ( $errno ) {
    # ?!? – there is no such error type "E_FATAL"
    #case E_FATAL:        $errclass = 'FATAL';
    #                     $errlevel = 0;              break;
    # E_ERROR errors do not trigger the registered error handler
    case E_ERROR:        $errclass = 'ERROR';
                         $errlevel = 0;              break;
    case E_WARNING:      $errclass = 'WARNING';      break;
    case E_NOTICE:       $errclass = 'NOTICE';
			 $errlevel = 2;              break;
    case E_USER_ERROR:   $errclass = 'USER_ERROR';   break;
    case E_USER_WARNING: $errclass = 'USER_WARNING'; break;
    case E_USER_NOTICE:  $errclass = 'USER_NOTICE';  
			 $errlevel = 2;              break;
    # this also works if called by exceptionHandler (see below)
    # and exception classname given in $errno
    default:             $errclass = $errno;
  }
  logmsg(php, $errlevel, "$errclass $errfile:$errline: $errstr");

  if ( ! isset($php_error_reported) && $errlevel <= 1 ) {
    echo "<a href=\"mailto:$mrbs_admin_email?subject=" .
	 $lang['prog_err'] . ' ' . getLoggingTimeLabel() .
	 '"><b><font color=red>&nbsp;' . $lang['prog_err_notice'] .
	 '&nbsp;</font></b></a>';
    $php_error_reported = 1;
  }
}

# set error handler active
$php_error_handler = set_error_handler('writeErrorToLogfile');


# same for fatal errors and uncaught exceptions
function exceptionHandler(Throwable $e) {
  writeErrorToLogfile(get_class($e), $e->getMessage(),
                      $e->getFile(), $e->getLine());
}

set_exception_handler('exceptionHandler');


function logArray($a)
# dump array contents, fetch it from output buffer and return it
# in single-lined format
{

  ob_start();
  print_r($a);
  $result = preg_replace('/\s+/u', ' ', ob_get_contents());
  ob_end_clean();

  return $result;
}


function logTime($t)
# format time for logging/debugging output
{
  #return "{$t}[" . strftime('%Y%m%d:%H%M%S', $t)     . ']'; # PHP < 8.0
  return "{$t}[" . timeString($t, 'yyyyMMdd:HHmmss') . ']';
}


#
# Write log message to centralized application logfile (UTF-8 encoded).
#
function logmsg($type, $level, $msg)
{
  global $logpath, $logfile, $logtype, $thread_num;
  
  # check level for logtype
  if ( $logtype[$type] < $level ) return;

  # open logfile
  $f = 0;
  $f = @fopen("$logpath/$logfile", 'a');
  if ( ! $f ) {
    echo 'Could not open logfile ' .
	 #"\"$logpath/$logfile\" " . # comment this line to hide path in msg.
	 "for writing - panic!\n";
    exit;
  }
  
  # log msg
  fputs($f, getLoggingTimeLabel() . " $thread_num ".
	    str_pad(strtoupper($type), 3) . $level .
	    " $msg\n");
  
  # close log file
  fclose($f);
} # function logmsg()


# logging each and every script exit--regularly, by user canceling or
# PHP timeout
function exit_and_log()
{
  # find out whether script terminated irregularly
  switch ( connection_status() ) {
    case 0:  $statusNote = ''; break; # terminated normally
    case 1:  $statusNote = 'client connection aborted'; break;
    default: $statusNote = 'script timeout reached';
  }

  logmsg(ent, 1, "<-- $_SERVER[PHP_SELF]" .
		 ( $statusNote ? " ($statusNote)" : '' ));
  exit;
}

# activating the exit logging
register_shutdown_function('exit_and_log');


function booking_logfile($y = 0, $m = 0, $c = '') {
  # assemble name of booking logfile for given month
  global $logpath, $club, $now;

  if ( ! $y )  $y = date('Y', $now);
  if ( ! $m )  $m = date('m', $now);
  if ( ! $c )  $c = $club;
  
  # return # PHP < 8.0
  #   strftime("$logpath/booking_${c}_%Y%m.log", mktime(0, 0, 0, $m, 1, $y));

  return "$logpath/booking_{$c}_" .
         timeString(mktime(0, 0, 0, $m, 1, $y), 'yMM') . '.log';
}


# wrapper function: decides whether to write one or two entries,
# depending on club/userclub equality
#
function log_booking($activity, $booking, $superseded_id = 0)
{
  global $club, $userclub, $user, $logging_format, $realtime_backup;

  # in any case, write to club's logfile
  log_booking_internal($activity, $booking, $superseded_id, $club);

  # write to userclub's logfile only if necessary
  if ( $club != $userclub )
    log_booking_internal($activity, $booking, $superseded_id, $userclub);

  # collect actions actually changing data for real-time backup
  switch ( $activity ) {
    case 'view': # these do not ...
    case 'edit': # ... change any data
      break;
    default:
      $realtime_backup['data'][] = array('action'  => $activity,
					 'booking' => $booking);
  }
}


# log_booking helper function, working on a single file
function log_booking_internal($activity, $b, $superseded_id, $c)
# $b is standardized booking record
{
  global $club, $userclub, $user, $logging_format;

  # open activity logfile
  $y = date('Y');
  $m = date('m');
  $f = fopen(booking_logfile($y, $m, $c), 'a');
  if ( ! $f ) {
    logmsg(err, 1, 'Could not open booking logfile "' .
		   booking_logfile($y, $m, $c) . '" for writing');
    return;
  }
  
  # log msg
  switch ( $logging_format ) {
    case 2:  # formerly used by CSU (now CMS)
      # set activity label
      switch ( $activity ) {
	case 'create': $act = '0'; break;
	case 'view':   $act = '1'; break;
	case 'edit':   $act = '2'; break;
	case 'change': $act = '3'; break;
	case 'chgdel': $act = '4'; break;
	case 'chgsto': $act = '5'; break;
	case 'delete': $act = '6'; break;
	case 'storno': $act = '7'; break;
	default:       $act = 'U';
      }
      # NOTE: since neither str_fit() nor str_pad() support multibyte encoding,
      # this has to be reworked completely if ever used again
      fputs($f, str_pad('LOGFILE',   7) . ',' .
		#strftime('%d.%m.%y,%H:%M:%S,', time()) . # PHP < 8.0
                timeString(time(), 'dd.MM.yy,HH:mm:ss,') .
		str_fit(mb_strtoupper($club), 15) . ',' .
		str_fit($user,      15) . ',' .
		str_fit($b['name'], 15) . ',' .
		str_fit(toUpperCaseGermanDoubleS($b['room_name']), 10) . ',' .
		"$act," .
		#strftime('%d.%m.%y,%H:%M:%S,', $b['start_time']) . # PHP < 8.0
		#strftime('%d.%m.%y,%H:%M:%S,', $b['end_time'])   . # PHP < 8.0
                timeString($b['start_time'], 'dd.MM.yy,HH:mm:ss,') .
                timeString($b['end_time'],   'dd.MM.yy,HH:mm:ss,') .
		str_pad($b['id'], 6, '0', STR_PAD_LEFT) . ',' .
		'"' . str_fit($b['description'], 25) . '"' .
		"\n");
      break;
    case  1:
    default:
      switch ( $b['storno'] ) {
	case 1:  $done_by_label = 'cancelled by'; break;
	case 2:  $done_by_label = 'replaced by'; break;
	default: $done_by_label = 'created by';
      }

      # labels printed only if different clubs involved
      # ($c is the club whose logfile is being written to)
      $ucl = ( $c    == $userclub ? '' : mb_strtoupper($userclub)  . '-' );
      $bcl = ( $club == $b['userclub']
				  ? '' : mb_strtoupper($b['userclub']) . '-' );
      $hcl = ( $c    == $club     ? '' : '->' . mb_strtoupper($club)     );
      
      fputs($f, #strftime('%d.%m.%y %H:%M:%S ', time()) . # PHP < 8.0
		timeString(time(), 'dd.MM.yy HH:mm:ss ') .
		"$ucl$user$hcl: " .
		strtoupper($activity) . ' ' .
		( $superseded_id ? "{$superseded_id}->" : '' ) .
		$b['id'] . ' ' .
		toUpperCaseGermanDoubleS($b['room_name']) . ' ' .
		#strftime('%d.%m.%y %H:%M--', $b['start_time']) . # PHP < 8.0
		#strftime('%d.%m.%y %H:%M ',  $b['end_time']) .   # PHP < 8.0
                timeString($b['start_time'], 'dd.MM.yy HH:mm--') .
                timeString($b['end_time'],   'dd.MM.yy HH:mm ') .
		$bcl . $b['name'] .
		( $activity == 'create' || $activity == 'change'
		  ? ''
		  : ", $done_by_label $bcl" .
		    $b['create_by'] . ' at ' .
		    #strftime('%d.%m.%y %H:%M:%S', $b['updated']) ) . # PHP < 8
                    timeString($b['updated'], 'dd.MM.yy HH:mm:ss') ) .
		': ' . $b['description'] .
		"\n");
  }
  fclose($f);
} # function log_booking_internal()


function log_admin($activity, $obj_type, $obj_id, $obj_name,
		   $obj_descr = '',
		   ?clMasterData $oData = null)
{
  global $club, $user, $logging_format, $realtime_backup;

  # open activity logfile
  $f = 0;
  $y = date('Y');
  $m = date('m');
  $f = fopen(booking_logfile($y, $m), 'a');
  if ( ! $f ) {
    logmsg(err, 1, 'Could not open admin logfile "' .
		   booking_logfile($y, $m) . '" for writing');
    return;
  }
  
  # log msg
  switch ( $logging_format ) {
    case 2:  # formerly used by CSU (now CMS)
      # set activity label
      switch ( $activity ) {
	case 'create':       $act = 'A'; break;
	case 'delete':       $act = 'B'; break;
	case 'view':         $act = 'C'; break;
	case 'changebefore': $act = 'D'; break;
	case 'changeafter':  $act = 'E'; break;
	default:             $act = "U($activity)";
      }
      # set display fields according to type of administered object
      switch ( $obj_type ) {
	case 'area':
	  $room_name = $obj_name;
	  $booked_for = '--AREA--';
	  break;
	case 'resource':
	  $room_name = $obj_name;
	  $booked_for = '';
	  break;
	case 'user':
	  $room_name = '';
	  $booked_for = $obj_name;
	  break;
	default:
	  $room_name = "U($obj_type)";
	  $booked_for = '';
      }
      # NOTE: since neither str_fit() nor str_pad() support multibyte encoding,
      # this has to be reworked completely if ever used again
      fputs($f, str_pad('LOGFILE',    7) . ',' .
		#strftime('%d.%m.%y,%H:%M:%S,', time()) . # PHP < 8.0
                timeString(time(), 'dd.MM.yy,HH:mm:ss,') .
		str_fit(mb_strtoupper($club), 15) . ',' .
		str_fit($user,       15) . ',' .
		str_fit($booked_for, 15) . ',' .
		str_fit(toUpperCaseGermanDoubleS($room_name), 10) . ',' .
		"$act," .
		'                 ,' .
		'                 ,' .
		str_pad($obj_id, 6, '0', STR_PAD_LEFT) . ',' .
		'"' . str_fit($obj_descr,     25) . '"' .
		"\n");
      break;
    case  1:
    default:
      fputs($f, #strftime('%d.%m.%y %H:%M:%S ', time()) . # PHP < 8.0
		timeString(time(), 'dd.MM.yy HH:mm:ss ') .
		$user . ' ADMIN: ' .
		strtoupper($activity) . ' ' .
		strtoupper($obj_type) . ' ' .
		"$obj_id " .
		toUpperCaseGermanDoubleS($obj_name) .
		( $obj_descr ? ': ' . $obj_descr : '' ) .
		"\n");
  }
  fclose($f);

  # collect actions actually changing data for real-time backup
  if ( $oData )
    switch ( $activity ) {
      # todo: review this listing again about what ever really occurs
      case 'view': # these do not ...
      case 'edit': # ... change any data
	break;
      default:
	$realtime_backup['data'][] = array('action'  => $activity,
					   'dataObj' => $oData);
    }
} # function log_admin()


## helper function for cURL extension usage
#function curlResponseHeaderCallback($resURL, $strHeader) {
#  global $curlResponseHeaders;
#
#  # add header to global array
#  $curlResponseHeaders[] = $strHeader;
#
#  # the return value expected by the caller
#  return mb_strlen($strHeader); 
#} 

function flush_realtime_backup() {
  global $club, $user, $userclub, $realtime_backup,
	 $external_booking_system, $mrbs_admin_email, $now;

  # exit immediately unless data to be backed up is present
  if ( ! isset($realtime_backup['data']) ) return;

  # do the backup only if backup e-mail parameters are set
  # (further checks for valid e-mail addresses should be added ...)
  if ( isset($realtime_backup['data']) &&
       isset($realtime_backup['recipient']) ) {
    $mail_body = #strftime('%Y-%m-%d %H:%M:%S', $now) . # PHP < 8.0
                 timeString($now, 'yyyy-MM-dd HH:mm:ss') .
		 " $user@$userclub $club $_SERVER[SERVER_NAME]\n\n";
  
    foreach ( $realtime_backup['data'] as $data_record ) {
      if ( ($b = $data_record['booking'] ?? NULL) !== NULL ) {
	$mail_subject = $realtime_backup['subject_booking'];
	$mail_body   .= "$data_record[action]:\n" .
			"  club        " . mb_strtoupper($b['club']) . "\n" .
			"  number      $b[id]\n" .
			"  room        $b[room_name]\n" .
			"  from        " . # PHP < 8.0
                                           #strftime('%a, %Y-%m-%d, %H:%M',
                                           #         $b['start_time']) . "\n";
                                           timeString($b['start_time'],
                                                      'ccc, y-MM-dd, HH:mm')
                                         . "\n";
	if ( empty($b['trip_end']) || $b['trip_end'] == $b['end_time'] )
	  $mail_body .= "  to          " . # PHP < 8.0
                                           #strftime('%a, %Y-%m-%d, %H:%M',
                                           #         $b['end_time']) . "\n";
                                           timeString($b['end_time'],
                                                      'ccc, y-MM-dd, HH:mm')
                                         . "\n";
	else
	  $mail_body .= "  to          " . # PHP < 8.0
                                           #strftime('%a, %Y-%m-%d, %H:%M',
                                           #         $b['trip_end']) . "\n" .
                                           timeString($b['trip_end'],
                                                      'ccc, y-MM-dd, HH:mm')
                                         . "\n" .
			"  charge to   " . # PHP < 8.0
                                           #strftime('%a, %Y-%m-%d, %H:%M',
                                           #         $b['end_time']) . "\n";
                                           timeString($b['end_time'],
                                                      'ccc, y-MM-dd, HH:mm')
                                         . "\n";
	$mail_body   .= "  user club   " . mb_strtoupper($b['userclub']) .
                                                                       "\n" .
			"  user        $b[name]\n" .
			"  booked by   $b[create_by]\n" .
			"  at          " . # PHP < 8.0
                                           #strftime('%a, %Y-%m-%d, %H:%M',
                                           #         $b['updated']) . "\n" .
                                           timeString($b['updated'],
                                                      'ccc, y-MM-dd, HH:mm')
                                         . "\n" .
			"  description $b[description]\n\n";
      }
      elseif ( ($oData = $data_record['dataObj'] ?? NULL) !== NULL ) {
	$mail_subject = $realtime_backup['subject_admin'];
	$mail_body   .= get_class($oData) . " $data_record[action]:\n" .
			preg_replace('/^/um', '  ',
				     $oData->writeRealtimeBackup(
                                                       $oPrevValues ?? NULL));
  
	# memorize the source record for change display at 'changeafter'
	if ( $data_record['action'] == 'changebefore' )
          $oPrevValues = $oData;
        else
          # clear before-change values in case another backup item follows
          $oPrevValues = NULL;
      }
      else { # should not happen
	$mail_subject = $realtime_backup['subject_admin']; # only as dummy
	$mail_body   .= "- no data specified -\n\n";
      }
    }
  
    # finally send the mail
    if ( ! mail($realtime_backup['recipient'], 
		$mail_subject, 
		$mail_body,
		"From: $realtime_backup[sender]") )
      trigger_error('Failed to send real-time backup e-mail', E_USER_ERROR);
  } # if <backup params are set>

  #
  # send booking changes to external system ("Mitfahrzentrale")
  #
  if ( isset($external_booking_system['url']) ) {
    # loop over recorded data an see whether bookings have been edited
    foreach ( $realtime_backup['data'] as $data_record ) {
      # consider booking records only, no admin actions
      if ( ($b = $data_record['booking']) != NULL ) {
	# preliminary filling of the Mitfahrzentrale fields only
	if ( preg_match('/^\s*(\d+)\s+(.+)/u', $b['description'], $matches) ) {
	  $b['placesAvailable'] = $matches[1];
	  $b['destination']     = $matches[2];
	} else {
	  $b['placesAvailable'] = 0;
	  $b['destination']     = '';
	}

	# sort recorded booking data by edit action
	switch ($data_record['action']) {
	  case 'chgdel':
	  case 'chgsto':
	    $oldBooking  = $b; break;
	  default:
	    $thisBooking = $b;
	    $thisAction  = $data_record['action'];
	}
      }
    }
    
    if ( isset($thisBooking) ) { # edited booking(s) pending
      # alter roles of found bookings depending on their relevance for the
      # Mitfahrzentrale
      #                  |no old b.  |old b. relev.  |old b. irrel. |
      #                  +-----------+---------------+--------------+
      # this b. relevant |as is      |as is          |create this b.|
      # this b. irrel.   |no action  |delete old b.  |no action     |
      #
      # first determine the relevance of the current booking
      $thisBookingIsRelevant = ( $thisBooking['placesAvailable'] >  0  ) &&
			       ( $thisBooking['destination']     != '' );
      # now alter the roles according to the scheme above
      if ( ! isset($oldBooking) ) {
	if ( ! $thisBookingIsRelevant )
	  # no old booking, this booking irrelevant -> do nothing
	  unset($thisBooking);
      } elseif ( $oldBooking['placesAvailable'] >  0  &&
		 $oldBooking['destination']     != '' ) {
	# old booking is relevant
	if ( ! $thisBookingIsRelevant ) {
	  # old booking is relevant, this one isn't
	  # -> same as deleting old booking
	  $thisBooking = $oldBooking;
	  $thisAction  = 'delete';
	  unset($oldBooking);
	}
      } else # old booking exists but is irrelevant
	if ( $thisBookingIsRelevant ) {
	  # only this booking is relevant -> same as creation of new booking
	  unset($oldBooking);
	  $thisAction = 'create';
	} else
	  # both bookings are irrelevant -> do nothing
	  unset($thisBooking);
    }

    # after those role alterations, once again: is there anything to do?
    if ( isset($thisBooking) ) { # edited relevant booking(s) pending
      # assemble booking data as XML document
      $writer = new XMLWriter(); 
      $writer->openMemory();
      $writer->setIndent(TRUE);
      
      $writer->startDocument('1.0', 'UTF-8');
      $writer->startElement('booking');
      switch ($thisAction) {
	case 'create': $xmlBookingType = 'new';    break;
	case 'change': $xmlBookingType = 'update'; break;
	case 'delete':
	case 'storno': $xmlBookingType = 'delete'; break;
	# shouldn't happen -- just to be sure
	default:       $xmlBookingType = $thisAction;
      }
      $writer->writeAttribute('type', $xmlBookingType);
      $writer->writeAttribute('id',   $thisBooking['id']);
      if ( isset($oldBooking) )
	$writer->writeAttribute('old_id', $oldBooking[id]);
      $writer->writeAttribute('auth', $external_booking_system['auth']);
      $writer->startElement('user');
      $writer->writeAttribute('username',
			      utf8_encode($thisBooking['name']));
      $writer->writeAttribute('description',
			      utf8_encode($thisBooking['user_descr']));
      $writer->endElement();
      $writer->startElement('start');
      # PHP < 8.0
      #$writer->writeAttribute('datetime', strftime('%d.%m.%Y, %H:%M',
      #                                            $thisBooking['start_time']));
      $writer->writeAttribute('datetime', timeString($thisBooking['start_time'],
                                                     'dd.MM.yyyy, HH:mm'));
      $writer->endElement();
      $writer->startElement('end');
      # PHP < 8.0
      #$writer->writeAttribute('datetime', strftime('%d.%m.%Y, %H:%M',
      #                                             $thisBooking['end_time']));
      $writer->writeAttribute('datetime', timeString($thisBooking['end_time'],
                                                     'dd.MM.yyyy, HH:mm'));
      $writer->endElement();
      $writer->startElement('car');
      $writer->writeAttribute('name', utf8_encode($thisBooking['room_name']));
      $writer->endElement();
      $writer->startElement('description');
      $writer->text(utf8_encode($thisBooking['description']));
      $writer->endElement();
      $writer->startElement('destination');
      $writer->text(utf8_encode($thisBooking['destination']));
      $writer->endElement();
      $writer->startElement('placesAvailable');
      $writer->writeAttribute('number', $thisBooking['placesAvailable']);
      $writer->endElement();
      $writer->endElement();
      $writer->endDocument();
      $bookingXml = $writer->outputMemory();
      
      logmsg(inf, 1, "Sending booking data to $external_booking_system[url]," .
		     " action type = $xmlBookingType");
      logmsg(dbg, 1, "Booking XML data:\n$bookingXml");
  
      #
      # send XML doc to external service
      #
      # create a new cURL resource and set all request params
      $curlRes = curl_init();
      curl_setopt_array($curlRes,
	array(CURLOPT_URL            => $external_booking_system['url'],
	      CURLOPT_HEADER         => TRUE,
	      CURLOPT_TIMEOUT        => 5, # beware our own PHP timeout
	      CURLOPT_RETURNTRANSFER => TRUE,
	      CURLOPT_SSL_VERIFYPEER => FALSE,
	      CURLOPT_SSL_VERIFYHOST => FALSE,
	      #CURLOPT_HEADERFUNCTION => 'curlResponseHeaderCallback',
	      # presumably unneeded if CURLOPT_POSTFIELDS specified
	      CURLOPT_POST           => TRUE,
	      CURLOPT_POSTFIELDS     =>
		array('data[Ride][xml]' => $bookingXml)));
      
      # send the request to the external service
      #unset($curlResponseHeaders);
      $curlResponse = curl_exec($curlRes);
  
      # test for errors: (1) of the HTTP request itself
      if ( curl_errno($curlRes) ) {
	$curlErrmsg = 'cURL error: ' . curl_error($curlRes) . "\n";
	$errmsgIncludeResponse = false;
      } else {
	# test for errors: (2) in the response header code
	$curlInfo = curl_getinfo($curlRes);
	if ( $curlInfo['http_code'] != 200 ) {
	  $curlErrmsg = "HTTP-Returncode = $curlInfo[http_code]\n";
	  $errmsgIncludeResponse = true;
	} else {
	  # test for errors: (3) in the response body
	  # (necessary at all, or does the service express application
	  #  errors as HTTP error codes?)
	  if ( preg_match('/fehler/ui', $thisBooking['description']) ) {
	    # only for testing purposes
	    $curlErrmsg = "Provozierter Test-Anwendungsfehler\n";
	    $errmsgIncludeResponse = true;
	  }
	}
      }
  
      if ( isset($curlErrmsg) ) {
	# prepare error information message
        # (TODO: reasonable language choice with regard to the error mail
        # recipient; simplest default: english only)
	$mail_body =
	  "Bei der Übertragung von Buchungsdaten nach\n" .
	  "  $external_booking_system[url]\n" .
	  "ist soeben folgender Fehler aufgetreten:\n\n" .
	  $curlErrmsg .
	  "\n\nÜbertragene XML-Daten:\n\n" .
	  $bookingXml;
	if ( $errmsgIncludeResponse )
	  $mail_body .= "\n\nAntwort auf den HTTP-Request" .
			" (mit HTTP-Headern vorweg):\n\n" .
			$curlResponse;
	# send mail with error information to external system admin
	logmsg(err, 1, $mail_body);
	if ( ! mail($external_booking_system['admin_mail'], 
		    'Fehler bei Buchungs-Uebertragung',
		    $mail_body,
		    "From: $mrbs_admin_email") )
	  trigger_error('Failed to send error info e-mail', E_USER_ERROR);
      }
      
      # close cURL resource, and free up system resources
      curl_close($curlRes);
    } # if <edited booking is pending>
  } # if <params for external booking system are set>
} # function flush_realtime_backup()

#
# output initial log msg about having started
#

logmsg(ent, 1, "--> $_SERVER[REQUEST_URI] from " .
		   "$_SERVER[REMOTE_ADDR] via " .
		   "$_SERVER[SERVER_PROTOCOL]");

# not needed because HTTP_GET_VARS are visible in the URL already
#logmsg(ent, 1, 'HTTP_POST_VARS: ' . logArray($HTTP_GET_VARS));

# for debugging only - this logging will include a changed password literally!
#if ( $HTTP_POST_VARS ) {
#  logmsg(ent, 1, 'HTTP_POST_VARS: ' . logArray($HTTP_POST_VARS));
#}

?>
