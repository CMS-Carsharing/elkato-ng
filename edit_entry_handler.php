<?php

require 'include.inc.php';
require 'mrbs_sql.inc.php';
require 'show_booking.inc.php';
require 'edit_entry.inc.php';
if ( isset($zemtu->active) ) require 'zemtu.inc.php';


# JavaScript-Code für Warnung beim unvorgesehenen Seitenverlassen
if ( browserType('MSIE|Firefox\/[1-3]\.') )
  $unloadMessage
    = "Buchung ist noch nicht gespeichert!\\n"
    . "Wenn Sie \"OK\" wählen, verlassen Sie die Seite"
    . " und die Buchung wird NICHT gespeichert!\\n"
    . "Wählen Sie \"Abbrechen\", wenn Sie auf der Seite bleiben"
    . " und die Buchung noch speichern wollen.\\n\\n"
    . "(Der nachfolgende Text ist etwas irreführend,"
    . " lässt sich jedoch nicht unterdrücken;"
    . " Tatsache ist: Um die Buchung noch speichern zu können, müssen Sie"
    . " hier \"Abbrechen\" wählen.)";
else # alle anderen Browser, v.a. Chrome und Safari
  $unloadMessage
    = 'Wenn Sie die Seite jetzt verlassen, wird die Buchung NICHT gespeichert!';

$javascript = <<<EOT
  /* erstmal nicht ...
  function warnMsgOnPageTop() {
    var div_unload = document.createElement("div");
    div_unload.innerHTML
	= "<h1 style='text-align:center'><blink>\\n"
	+ "  Buchung ist noch nicht gespeichert!\\n"
	+ "</blink></h1>\\n"
	+ "<p><blink>Wenn Sie die Seite jetzt verlassen, wird die Buchung "
	+ '"' + document.form1.elements["arg1"].value + '"'
	+ " <strong>nicht</strong> gespeichert!</blink></p>";
	      //document.body.appendChild(div_unload, document.body.firstChild);
	      document.body.insertBefore(div_unload, document.body.firstChild);
  }
  */
  
  function preventUnload(state) {
    unloadMessage = '$unloadMessage';
    window.onbeforeunload = 
      state ? function() {
		//if ( /Firefox[\/\s](\d+)/.test(navigator.userAgent) &&
		//     new Number(RegExp.\$1) >= 4 ) {
		//  warnMsgOnPageTop();
		//}
		return unloadMessage; 
	      }
	    : null;
  }
  
  preventUnload(true);
EOT
;


getAuthorised();

set_area_if_unset();
set_date_if_unset();


#
# alle Formulardaten holen
#
/*
if ( isset($all_day) && ($all_day == 'yes') )
{
  $starttime = mktime(0, 0, 0, $startmonth, $startday,     $startyear);
  $endtime   = mktime(0, 0, 0, $startmonth, $startday + 1, $startyear);
}
else
{
*/
  # muss noch verbessert werden ...
  $name        = check_arg('name', '/^.+$/', $user);
  $room_id     = check_arg('room_id',   '/^\d+$/',     -1);
  $description = check_arg('description');

  $oldId       = check_arg('id',          '/^\d+$/'); # sonst NULL

  $startyear   = check_arg('startyear',   '/^\d{1,4}$/', $year);
  $startmonth  = check_arg('startmonth',  '/^\d{1,2}$/', $month);
  $startday    = check_arg('startday',    '/^\d{1,2}$/', $day);
  $starthour   = check_arg('starthour',   '/^\d{1,2}$/', 0);
  $startminute = check_arg('startminute', '/^\d{1,2}$/', 0);
  $endyear     = check_arg('endyear',     '/^\d{1,4}$/', $year);
  $endmonth    = check_arg('endmonth',    '/^\d{1,2}$/', $month);
  $endday      = check_arg('endday',      '/^\d{1,2}$/', $day);
  $endhour     = check_arg('endhour',     '/^\d{1,2}$/', $hour);
  $endminute   = check_arg('endminute',   '/^\d{1,2}$/', $minute);
  
  $retday      = check_arg('retday',      '/^\d{1,2}$/', $day);
  $retmonth    = check_arg('retmonth',    '/^\d{1,2}$/', $month);
  $retyear     = check_arg('retyear',     '/^\d{1,4}$/', $year);
  $retarea     = check_arg('retarea',     '/^\d{1,4}$/', 0);
  
  $confirmed   = check_arg('confirmed',     '/^1?$/',      0);
  $cond_acc    = check_arg('acc',           '/^on$/',      FALSE);

  # Obacht - hierbei wird implizit auch die Sommerzeit berücksichtigt;
  # es gilt (laut Beobachtung):
  #   - letzter Märzsonntag: 2 Uhr = 3 Uhr
  #   - letzter Oktobersonntag: ab 2 Uhr ist Winterzeit - in einer
  #     Endezeit ab 2 Uhr steckt also die erste 2-bis-3-Uhr-Stunde
  #     immer mit drin
  $starttime = mktime($starthour,  $startminute, 0,
		      $startmonth, $startday,    $startyear);
  $trip_end  = mktime($endhour,    $endminute,   0,
		      $endmonth,   $endday,      $endyear);

  # E-Auto-Ladezeitberechnung (später noch verfeinern)
  # diese Initialisierung kann später auch zentraler geschehen
  if ( ! isset($ecar_charge_duration) ) $ecar_charge_duration = 0;
  $endtime = $trip_end + $ecar_charge_duration;
// }

$duration = $trip_end - $starttime;

# die Fahrzeug- und User-Stammdaten brauchen wir in jedem Fall
$room      = db_query("SELECT * FROM `room`
			WHERE club = '$club'
			  and id   = $room_id",
		      DB_RETURN_SINGLE_ROW_ASSOC);
$entryUser = db_query("SELECT * FROM `user`
			WHERE club = '$userclub'
			  AND id   = '" . addslashes($name) . "'",
		      DB_RETURN_SINGLE_ROW_ASSOC);


if ( $oldId ) {
  # Details der alten Buchung holen
  if ( ! $b_old = selectSingleBooking($oldId) )
    # SPÄTER: sprachabhängige Meldung
    printError("alte Buchungsnummer $oldId ungültig");
  
  # unfertig - was sollte das?!
#  # im Fall einer Buchungsänderung auch die die Fahrzeug- und User-Stammdaten
#  # der alten Buchung, soweit von der neuen abweichend
#  if ( $b_old['name'] == $name )
#    $entryUserOld = $entryUser;
#  else
#    $entryUserOld = db_query("SELECT * FROM `user`
#			       WHERE club = '$userclub'
#				 AND id   = '" . addslashes($name) . "'",
#			     DB_RETURN_SINGLE_ROW_ASSOC);
#  
#  $room = db_query("SELECT * FROM `room`
#		     WHERE club = '$club'
#		       and id   = $room_id",
#		   DB_RETURN_SINGLE_ROW_ASSOC);
}

# our own authorization mechanism
if ( $oldId ) {
  # correction of existing booking
  if ( $userclub != $b_old['userclub']
       || ! ( authGetUserLevel() >= USER_LEVEL_PRIVILEGED
	      || (    (      $auth['change_for_others'] >= 2
			|| ( $auth['change_for_others'] >= 1 &&
			     $b_old['create_by'] == $user )
			||   $b_old['name'] == $user )
		   && (      $auth['create_for_others']
			||   $name == $user
			||   $name == $b_old['name'] )
		   && (      $auth['delete_for_others'] >= 2
			|| ( $auth['delete_for_others'] >= 1 &&
			     $b_old['create_by'] == $user )
			||   $b_old['name'] == $user
			||   $b_old['name'] == $name ) ) ) ) {
    logmsg(aut, 1, "User $user@$userclub has no privilege to change booking " .
		   'created by ' . $b_old['create_by'] . ' for ' .
		   $b_old['name'] . '@' . $b_old['userclub'] .
		   ", new owner should be $name@$userclub");
    showAccessDenied();
  }
} else {
  # new booking
  if ( ! (    authGetUserLevel() >= USER_LEVEL_PRIVILEGED
	   || $auth['create_for_others'] || $name == $user ) ) {
    logmsg(aut, 1, "User $user@$userclub has no privilege to create booking " .
		   "for $name@$userclub");
    showAccessDenied();
  }
}


# Sequenz von Prüfungen mit leerer Fehlermeldung initialisieren
$errmsg = '';

#
# first check for fatal errors in input data
#
if     ( $room == NULL )
  $errmsg = $lang['room_invalid'];

elseif ( $entryUser == NULL )
  $errmsg = "Ungültiger Nutzer: \"$name\"";

# ob die gewählte Tageszahl zum gewählten Monat passt
elseif ( date('m', $starttime) != $startmonth )
  $errmsg = $lang['start_invalid'] . ": $startday.$startmonth.$startyear";

elseif ( date('m', $trip_end)   != $endmonth )
  $errmsg = $lang['end_invalid']   . ": $endday.$endmonth.$endyear";

elseif ( $starttime == $trip_end )
  $errmsg = $lang['start_end_equal'] . 
	    strftime(': %H:%M - %A, %d %B %Y', $starttime);

elseif ( $starttime > $trip_end )
  $errmsg = $lang['start_time_1'] . ' (' . strftime('%x, %H:%M', $starttime) .
	    ') ' . $lang['later_than_end_time']. ' (' .
	    strftime('%x, %H:%M', $trip_end) . ').';

elseif ( $duration > $max_booking_period &&
	 authGetUserLevel() < USER_LEVEL_ADMIN )
  $errmsg = $lang['booking_duration'] . ' (' .
	    durationString($duration) . ') ' .
	    $lang['exceeds_dur_limit'] . ' (' .
	    durationString($max_booking_period) . ').';

#elseif ( isset($zemtu->active) && $room['zemtu_id'] ) {
#  # Fahrzeug mit Bordcomputer -> einige zusätzliche Voraussetzungen
#  if ( $entryUser[zemtu_auth_token] == '' )
#    $errmsg = "Nutzer \"$name\" hat kein Zemtu-Auth-Token";
#
#  elseif ( isset($b_old)

#
# vor der Terminkonfliktprüfung Sperre setzen, falls keine
# Bestätigung anhängig ist
#
if ( ! $errmsg )
  if ( $confirm_booking && ! $confirmed ) 
    # Bestätigung anhängig -> nicht sperren
    $roomLockSet = false;
  else
    # keine Bestätigung anhängig ->
    # Buchung soll in diesem Durchlauf getätigt werden, also Sperre setzen
    if ( ! ($roomLockSet = setLock(LOCK_ROOM_FOR_BOOKING, $room_id)) )
      $errmsg = $lang['locking_failed'];

#
# next check for schedule conflicts
#
if ( ! $errmsg ) {
  if ( $debug_concurrent_booking_check ) sleep(5);
  if ( $conflicts = mrbsCheckFree($room_id, $starttime, $endtime,
				  $oldId ? $oldId : -1) )
    $errmsg = $lang['conflict'] . "\n<UL>\n" . $conflicts . "\n</UL>";
}

#
# for external access, check that user has accepted the usage conditions
#
if ( ! $errmsg ) {
  if ( $club != $userclub                 && # Quernutzung
       isset($extAccess->usageCond->link) && # Nutzungsordnung bekannt
       ! $cond_acc ) {                       # NO nicht aktzeptiert
    $errmsg = $lang['err_use_acc'];
  }
}

#
# finally check for plausibility (ab hier nur noch Warnungen, keine Fehler)
#
if ( ! $errmsg ) {
  if     ( $trip_end   < $now ) {
    $wrnmsg  = $lang['booking_past_compl'];
    $confmsg = $lang['confirm_booking_past'];
  }
  
  elseif ( $starttime < $now ) {
    $wrnmsg = $lang['booking_past_part'];
    $confmsg = $lang['confirm_booking_past'];
  }
  
  elseif ( $starttime > $now + 86400 * $warn_future_days ) {
    $wrnmsg = $lang['booking_starts_after'] . " $warn_future_days " .
	      $lang['start_after_days'];
    $confmsg = $lang['confirm_booking_fut'];
  }

  # for admins, treat duration excession as warning
  if ( $duration > $max_booking_period ) {
    $wrnmsg = ( $wrnmsg ? $wrnmsg . '<br>' : '' ) .
	      $lang['booking_duration'] . ' (' .
	      durationString($duration) . ') ' .
	      $lang['exceeds_dur_limit'] . ' (' .
	      durationString($max_booking_period) . ').';
    $confmsg = $lang['confirm_booking_long'];
  }
}

if ( $errmsg ||
     (($wrnmsg || $confirm_booking) && ! $confirmed) ) {
  # normale Bestätigung, Warnung oder Fehler ist anhängig
  # -> entsprechendes Formular zeigen
  #
  # zunächst Buchungssperre lösen, falls gesetzt
  if ( $roomLockSet ) releaseLock(LOCK_ROOM_FOR_BOOKING, $room_id);

  print_header(1, 1, $javascript);

  # the heading and error/warning message, if present
  if     ( $errmsg )
    echo "<H2>$lang[problem]</H2>
	  <table cellpadding=0 cellspacing=0>
	  <tr><td valign=middle style=\"vertical-align: middle\">
		<img src=\"img/one_way.gif\">&nbsp;</td>
	      <td valign=middle style=\"vertical-align: middle\">$errmsg</td>
	  </tr></table>\n";
  elseif ( $wrnmsg )
    echo "<H2>$lang[warning]</H2>
	  <table cellpadding=0 cellspacing=0>
	  <tr><td valign=middle style=\"vertical-align: middle\">
		<img src=\"img/attention.gif\" align=middle>&nbsp;</td>
	      <td valign=middle style=\"vertical-align: middle\">
		$wrnmsg <b>$lang[are_you_sure]</b>
	      </td></tr></table>\n";
  else
    # normale Bestätigung ohne Warnung
    echo "<H2>$lang[confirm_booking_hd]</H2>\n";

  # the booking data summary
  ?>
  <p>
  <table border cellpadding=4><tr><td>
   <table border=0>
    <tr><td><b><?= $lang['room']       ?>:</b></td>
	<td>   <?= $htmlEntit("$room[room_name] ($room[description])")
		?></td></tr>
    <tr><td><b><?= $lang['namebooker'] ?>:</b></td>
	<td>   <?= $htmlEntit("$name ($entryUser[description])")?>
	</td></tr>
    <tr><td><b><?= $lang['start_date'] ?>:</b></td>
	<td>   <?= timeString($starttime, 3) ?></td></tr>
    <tr><td><b><?= $lang['end_date'] ?>:</b></td>
	<td>   <?= timeString($trip_end, 3) ?> </td></tr>
    <tr><td><b><?= $lang['duration'] ?>:</b></td>
	<td>   <?= durationString($duration) ?></td></tr>
    <?php
      if ( $endtime != $trip_end ) {
	?>
	  <tr><td><b><?= $lang['charge_to'] ?>:</b></td>
	      <td>   <?= timeString($endtime, 3) ?> </td></tr>
	<?php
      }
    ?>
    <tr><td><b><?= $lang['description'] ?>:</b></td>
	<td>   <?= $htmlEntit($description) ?></td></tr>
   </table>
  </td></tr></table>

  <!-- we have to provide the complete form data here in order to pass it
       on to the various submit calls -->
  <SCRIPT LANGUAGE="JavaScript"><!--
    function submit() {
      document.getElementById("submit_link").innerHTML
	= "<?= $lang['booking_is_being_saved'] ?>";
      document.getElementById("go_back_link").innerHTML = "";
      document.getElementById("cancel_link").innerHTML  = "";
      document.forms["main"].submit();
    }
  //--></SCRIPT>
  <FORM NAME="main" ACTION="edit_entry_handler.php" METHOD="GET">
    <?= $gl->std_input ?>
    <INPUT TYPE=HIDDEN NAME="name"        VALUE="<?= $name        ?>">
    <INPUT TYPE=HIDDEN NAME="description"
		       VALUE="<?= $htmlEntit($description) ?>">
    <INPUT TYPE=HIDDEN NAME="startday"    VALUE="<?= $startday    ?>">
    <INPUT TYPE=HIDDEN NAME="startmonth"  VALUE="<?= $startmonth  ?>">
    <INPUT TYPE=HIDDEN NAME="startyear"   VALUE="<?= $startyear   ?>">
    <INPUT TYPE=HIDDEN NAME="starthour"   VALUE="<?= $starthour   ?>">
    <INPUT TYPE=HIDDEN NAME="startminute" VALUE="<?= $startminute ?>">
    <INPUT TYPE=HIDDEN NAME="endday"      VALUE="<?= $endday      ?>">
    <INPUT TYPE=HIDDEN NAME="endmonth"    VALUE="<?= $endmonth    ?>">
    <INPUT TYPE=HIDDEN NAME="endyear"     VALUE="<?= $endyear     ?>">
    <INPUT TYPE=HIDDEN NAME="endhour"     VALUE="<?= $endhour     ?>">
    <INPUT TYPE=HIDDEN NAME="endminute"   VALUE="<?= $endminute   ?>">
    <INPUT TYPE=HIDDEN NAME="type"        VALUE="<?= $type        ?>">
    <INPUT TYPE=HIDDEN NAME="rep_type"    VALUE="<?= $rep_type    ?>">
    <INPUT TYPE=HIDDEN NAME="room_id"     VALUE="<?= $room_id     ?>">
    <INPUT TYPE=HIDDEN NAME="create_by"   VALUE="<?= $create_by   ?>">
    <INPUT TYPE=HIDDEN NAME="rep_id"      VALUE="<?= $rep_id      ?>">
    <INPUT TYPE=HIDDEN NAME="edit_type"   VALUE="<?= $edit_type   ?>">
    <INPUT TYPE=HIDDEN NAME="confirmed"   VALUE="1">
    <?= $cond_acc  ? "<INPUT TYPE=HIDDEN NAME=\"acc\" VALUE=\"on\" >\n" : '' ?>
    <?= $oldId ? "<INPUT TYPE=HIDDEN NAME=\"id\"  VALUE=\"$oldId\">\n" : '' ?>

    <!-- the proceeding buttons -->
    <p>
      <!--
      <?php if ( ! ($errmsg || $wrnmsg) ) { ?>
	<font color=red><?= $lang['booking_not_yet_saved'] ?></font>
      <?php } ?>
      -->
      <?= $lang['how_to_proceed'] ?>
    </p>
    
    <?php
      if ( ! ($errmsg || $wrnmsg) ) {
	# normal booking confirmation required
	?>
	  <ul><li id=submit_link>
		<script language="JavaScript"><!--
		  document.write("<a href=\"javascript:submit()\"" +
				 "   onclick=\"preventUnload(false)\">")
		  document.write("<?= $lang['confirm_booking'] ?></a>")
		//--></script>
		<noscript>
		  <input type="submit" value="<?= $lang['confirm_booking'] ?>">
		</noscript>
	  </ul>
	<p>
	<?php
      }
    ?>
    <!-- "step back and edit" is always needed -->
    <ul><li id=go_back_link>
	  <script language="JavaScript"><!--
	    document.write("<a href=\"javascript:history.back()\"" +
			   "   onclick=\"preventUnload(false)\">")
	    document.write("<?= $lang['correct_input'] ?></a>")
	  //--></script>
	  <noscript>
	    <strong><?= $lang['correct_input'] ?>.</strong>
	    <?= $lang['use_browser_back'] ?>
	  </noscript>
      <?php if ( $wrnmsg ) { ?>
	<!-- warning implies offer to submit anyway -->
	<li id=submit_link>
	  <script language="JavaScript"><!--
	    document.write("<a href=\"javascript:submit()\"" +
			   "   onclick=\"preventUnload(false)\">")
	    document.write("<?= $confmsg ?></a>")
	  //--></script>
	  <noscript>
	    <input type="submit" value="<?= $confmsg ?>">
	  </noscript>
      <?php } ?>
	<li id=cancel_link>
	  <a href="<?= "$viewphp$gl->url_args" ?>" 
	     onclick="preventUnload(false)"
	  ><?= $lang['cancel_booking'] ?> <?= $lang['returncal'] ?></a>
    </ul>
  </form>
  
  <?php require 'trailer.inc.php'; ?>

  </BODY></HTML>

  <?php
  if     ( $errmsg )
    logmsg(err, 1, "Booking data invalid: \"$errmsg\"");
  elseif ( $wrnmsg )
    logmsg(err, 1, "Booking data raises warning " .
		   "and must be confirmed: \"$wrnmsg\"");
  else
    logmsg(inf, 1, 'Booking data requires confirmation');
  exit;
} # Fehler, Warnung oder Bestätigung anhängig


#
# bis hierher gekommen -> keine Benutzerinteraktion mehr nötig,
# Buchung jetzt vornehmen
#
/*
 * all this repetition stuff is unnecessary for us
 *
if ( isset($rep_type) && isset($rep_end_month) && isset($rep_end_day) && isset($rep_end_year) )
{
  // Get the repeat entry settings
  $rep_enddate = mktime($hour, $minute, 0, $rep_end_month, $rep_end_day, $rep_end_year);
}
else
  $rep_type = 0;

if ( ! isset($rep_day) )
  $rep_day = '';

switch ( $rep_type )
{
  case 2:
    $rep_opt  = $rep_day[0] ? '1' : '0';
    $rep_opt .= $rep_day[1] ? '1' : '0';
    $rep_opt .= $rep_day[2] ? '1' : '0';
    $rep_opt .= $rep_day[3] ? '1' : '0';
    $rep_opt .= $rep_day[4] ? '1' : '0';
    $rep_opt .= $rep_day[5] ? '1' : '0';
    $rep_opt .= $rep_day[6] ? '1' : '0';
    break;

  default:
    $rep_opt = '';
}

# first check for any schedule conflicts
# we ask the db if there is anything which
#   starts before this and ends after the start
#   or starts between the times this starts and ends
#   where the room is the same

$reps = mrbsGetRepeatEntryList($starttime, isset($rep_enddate) ? $rep_enddate : 0, $rep_type, $rep_opt, $max_rep_entrys);
if ( ! empty($reps) )
{
  if ( count($reps) < $max_rep_entrys )
  {
    $diff = $endtime - $starttime;
    
    for ( $i = 0; $i < count($reps); $i++ )
    {
      $tmp = mrbsCheckFree($room_id, $reps[$i], $reps[$i] + $diff-1, $oldId ? $oldId : -1);
      
      if ( ! empty($tmp) )
	$err = $err . $tmp;
    }
  }
  else
  {
    $err        = $lang['too_may_entrys'] . '<P>';
    $hide_title = 1;
  }
}
else
  # this should be obsolete since the check is made already above
  $err = mrbsCheckFree($room_id, $starttime, $endtime-1, $oldId ? $oldId : -1);

if ( empty($err) )
{
  if ( $edit_type == 'series' )
  {
    mrbsCreateRepeatingEntrys($starttime, $endtime,
			      $rep_type,  $rep_enddate, $rep_opt, 
			      $room_id,   $create_by,   $name,
			      $type,      $description);
  }
  else
  {
    $res = mysql_query("SELECT repeat_id FROM `entry`
			 WHERE club = '$club'
			   AND id   = '$oldId'");
    $repeat_id = $entry_type = 0; // preset repeat_id and entry_type to 0
    if ( mysql_num_rows($res) > 0 )
    {
      $row = mysql_fetch_array($res);
      if ( ($repeat_id = $row['repeat_id']) > 0 )
	$entry_type = 2;  // This is a changed repeat booking entry
    }
//		else
//			$repeat_id = $entry_type = 0;
 *
 * end of deactivated repetition stuff
 */
 $repeat_id = $entry_type = 0;
 
    # Create the entry
    if ( $debug_concurrent_booking_check ) sleep(5);
    $created_id = mrbsCreateSingleEntry($starttime, $trip_end, $endtime,
					$entry_type,
					$repeat_id, $room_id,
					$name, $type, $description,
					$oldId ? $oldId : -1);

    # Sperre lösen - egal, wie es ausgegangen ist
    releaseLock(LOCK_ROOM_FOR_BOOKING, $room_id);

    # auf Probleme reagieren, die beim Anlegen der Buchung entstanden sind
    if ( $created_id == -1 )
      # nicht mehr: concurrent booking problem
      # jetzt: Nummernvergabe gescheitert
      printError($lang['number_assignment_failed']);
  /*
  }
  */


  #
  # Zemtu-Buchung darunterlegen, wo erforderlich
  #
  if ( isset($zemtu->active) && $room['zemtu_id'] ) {
    list($zemtuEntryId, $zemtuErrMsg) =
		   zemtuCreateEntry($starttime,
				    $endtime,
				    $room['zemtu_id'],
				    $created_id,
				    $entryUser['zemtu_auth_token']);
    if ( $zemtuErrMsg ) {
      # Zemtu-Buchung konnte nicht angelegt werden -> unsere eigene,
      # neu angelegte Buchung erstmal spurlos wieder löschen
      db_query("DELETE FROM `entry`
		 WHERE club = '$club'
		   AND id   = $created_id");
      logmsg(err, 1, "creating Zemtu reservation failed: \"$zemtuErrMsg\" " .
		     "-- newly created booking $created_id deleted");
      # hier später einfügen:
      # - Fehlerbehandlung
      # - Logging (in beiden Protokollen)

      # Fehlermeldung
      #printError($lang['number_assignment_failed']);
      print_header();
      echo '<h2>' . $lang['problem'] . '</h2>' .
	   '<p>Zemtu-Buchung konnte nicht angelegt werden:</p>' .
	   '<p>' . $htmlEntit($zemtuErrMsg) . '</p>' .
	   "<p><a href=\"$viewphp$club_url&area=$room[area_id]" .
	   '&day='   . date('d', $starttime) .
	   '&month=' . date('m', $starttime) .
	   '&year='  . date('Y', $starttime) .
	   "\">$lang[returncal]</a>\n";
      require 'trailer.inc.php';
      echo "</body></html>\n";
      exit;
    }

    # bis hierher gekommen -> Zemtu-Buchung erfolgreich angelegt;
    # jetzt noch deren Nummer in unserer eigenen Buchung vermerken
    logmsg(inf, 1, "created Zemtu reservation $zemtuEntryId");
    if ( db_query("update `entry`
		      set zemtu_id = $zemtuEntryId
		    where club = '$club'
		      and id   = $created_id") ) {
      # alles gut, hat geklappt
    } else {
      logmsg(err, 1, "couldn't store Zemtu reservation ID $zemtuEntryId" .
		     " in booking $created_id");
      print_header();
      echo '<h2>' . $lang['problem'] . '</h2>' .
	   "<p>Zemtu-Buchungs-ID $zemtuEntryId " .
	   "konnte nicht in Buchung $created_id vermerkt werden</p>";
      require 'trailer.inc.php';
      echo "</body></html>\n";
      exit;
    }
  } # Zemtu-Buchung darunterlegen, wo erforderlich
  
  
  # Delete the original entry
  if ( $oldId )
  {
    list ($removed, $stornoed, $tolate) =
      mrbsDelEntry($oldId, ($edit_type == 'series'), 0, $created_id);

    if ( $stornoed > 0 ) {
      #showStornoMessage($day, $month, $year, $area,
      #                  $removed, $stornoed, $tolate);
      $storno_url_suffix = "&cancelid=$oldId";
    } else
      # old booking could be deleted without storno
      $storno_url_suffix = "&cancelid=-1";
    
    if ( $removed < 1 ) {
      $err = 'No entries found to delete!';
    }
  } else
    # no old booking
    $storno_url_suffix = '';

  
  if ( empty($err) )
  {
    # everything processed successfully
    flush_realtime_backup(); # CAUTION: errors sending the mail are not
			     # reacted upon!
    
    # Now its all done; go back to calendar view
    # so that the new booking is visible near the top
    send_http_header("Location: $viewphp$club_url&area=$room[area_id]" .
				"&year=$startyear&month=$startmonth" .
				"&day=$startday" .
				"&newid=$created_id" . $storno_url_suffix);
    exit;
  }
/*
}
*/

if ( strlen($err) )
{
  print_header();
  
  echo '<H2>' . $lang['problem'] . '</H2>';
  if ( ! isset($hide_title) )
  {
    echo $lang['conflict'];
    echo '<UL>';
  }
  
  echo $err;
  
  if ( ! isset($hide_title) )
    echo '</UL>';

?>
  <p><?= $lang['how_to_proceed'] ?></p>
  <ul><li><script language="JavaScript"><!--
	    document.write("<a href=\"javascript:history.back()\">")
	    document.write("<?= $lang['correct_input'] ?></a>")
	  //--></script>
	  <noscript>
	    <strong><?= $lang['correct_input'] ?>.</strong>
	    <?= $lang['use_browser_back'] ?>
	  </noscript>
      <li><a href="<?= "$viewphp$gl->url_args" ?>"
	     ><?= $lang['cancel_booking'] ?> <?= $lang['returncal'] ?></a>
  </ul>
<?php require 'trailer.inc.php'; ?>

</BODY></HTML>

<?php

}

?>
