<?php

require 'include.inc.php';
require 'mrbs_sql.inc.php';
require 'show_booking.inc.php';
require 'edit_entry.inc.php';
if ( isset($zemtu->active) ) require 'zemtu.inc.php';


# helper function: check for forbidden booking times due to
# missing DST end hour in certain calendar displays as well as
# in reports (where time zone-less time specifications are used)
function isTimestampInDstEndHour($t) {
  # get symbolic local time spec without time zone spec
  list($hr,  $min, $sec,
       $mon, $day, $yr) = explode(' ', date('H i s m d Y', $t));

  if ( $min == 0 && $sec == 0 )
    # time is full hour -> does not count as "within DST end hour"
    return false;
  elseif ( $t == mktime($hr,  $min, $sec, $mon, $day, $yr) )
    # converting local time back to timestamp yields same time -> no DST end
    return false;
  else
    # converting local time back to timestamp yields different time
    # -> within DST end hour
    return true;
} # function isTimestampInDstEndHour()


# JavaScript code for warning at unintended page leaving
$unloadMessage = $lang['leave_page_warning'];

$javascript = <<<EOT
  /* not, for the time being ...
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


# variables no longer used, but not yet thoroughly removed from the code;
# initialize to prevent undefined variable warnings
$hour = $minute = $type = $edit_type = null;


#
# get all form data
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
  # yet to be improved ...
  $name        = check_arg('name', '/^.+$/u', $user);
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

  # Caution - here, daylight saving time is respected implicitly,
  # obeying these rules (according to own observation):
  #   - last Sunday of March:   2:00 AM = 3:00 AM
  #   - last Sunday of October: winter time starts at 2:00 AM - a booking
  #     ending at or after 2:00 AM thus always comprises the first
  #     2:00 to 3:00 AM hour
  $starttime = mktime($starthour,  $startminute, 0,
		      $startmonth, $startday,    $startyear);
  $trip_end  = mktime($endhour,    $endminute,   0,
		      $endmonth,   $endday,      $endyear);

  # e-car charging duration calculation (yet to be amended later)
  $endtime = $trip_end + ( is_array($ecar_charge_duration ?? null)
                           ? # value is given per vehicle
                             # -> pick the current one, if specified
                             $ecar_charge_duration[$room_id] ?? 0
                           : # value is specified globally for all vehicles
                             # (i.e. as integer) or not at all (-> default = 0)
                             $ecar_charge_duration ?? 0 );
// }

$duration = $trip_end - $starttime;

# room and user master data is always needed
$room      = db_query("SELECT * FROM `room`
			WHERE club = '$club'
			  and id   = $room_id",
		      DB_RETURN_SINGLE_ROW_ASSOC);
$entryUser = db_query("SELECT * FROM `user`
			WHERE club = '$userclub'
			  AND id   = '" . db_escape_string($name) . "'",
		      DB_RETURN_SINGLE_ROW_ASSOC);


if ( $oldId ) {
  # retrieve details of old booking
  if ( ! $b_old = selectSingleBooking($oldId) )
    # as soon as the Unicode transition is done (and the message text
    # no longer contains HTML entities), the
    # ['msgHtml' => ...] construct can be removed
    printError(['msgHtml' => langMsg('old_id_invalid', $oldId)]);
  
  # incomplete - what was that for?!
#  # in the case of a booking change: room and user master data of the old
#  # booking also, as far as they differ from the new ones
#  if ( $b_old['name'] == $name )
#    $entryUserOld = $entryUser;
#  else
#    $entryUserOld = db_query("SELECT * FROM `user`
#			       WHERE club = '$userclub'
#				 AND id   = '" . db_escape_string($name) . "'",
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


# initialize check sequence with empty messages
$errmsg = $wrnmsg = $confmsg = '';

#
# first check for fatal errors in input data
#
if     ( $room == NULL )
  $errmsg = $lang['room_invalid'];

elseif ( $entryUser == NULL )
  $errmsg = langMsg('user_invalid', $name);

# chosen day number matching chosen month?
elseif ( date('m', $starttime) != $startmonth )
  $errmsg = $lang['start_invalid'] . ": $startday.$startmonth.$startyear";

elseif ( date('m', $trip_end)   != $endmonth )
  $errmsg = $lang['end_invalid']   . ": $endday.$endmonth.$endyear";

elseif ( $starttime == $trip_end ) {
  $datePattern =
      (new IntlDatePatternGenerator)->getBestPattern('EEEEYYYYMMddHHmm');
  $errmsg = "$lang[start_end_equal]: " . timeString($starttime, $datePattern);
}

elseif ( $starttime > $trip_end ) {
  $datePattern = (new IntlDatePatternGenerator)->getBestPattern('YYYYMMdd');
  $errmsg = langMsg('end_before_start',
                    timeString($starttime, "$datePattern, HH:mm"),
                    timeString($trip_end,  "$datePattern, HH:mm"));
}

elseif ( $duration > $max_booking_period &&
	 authGetUserLevel() < USER_LEVEL_ADMIN )
  $errmsg = langMsg('duration_exceeds_limit',
                    durationString($duration),
                    durationString($max_booking_period));

# inhibit start and end times that fall into the first of the two ambiguous
# DST end hours, as to prevent problems with calendar displays
# that pretend a 24 hours day
elseif ( isTimestampInDstEndHour($starttime) )
  $errmsg = langMsg('timestamp_in_dst_end_hour', $lang['start_time']);
elseif ( isTimestampInDstEndHour($trip_end) )
  $errmsg = langMsg('timestamp_in_dst_end_hour', $lang['end_time']);
elseif ( isTimestampInDstEndHour($endtime) )
  $errmsg = langMsg('timestamp_in_dst_end_hour', $lang['charge_end_time']);

#elseif ( isset($zemtu->active) && $room['zemtu_id'] ) {
#  # vehicle with on-board computer -> some additional preconditions
#  if ( $entryUser[zemtu_auth_token] == '' )
#    $errmsg = "User \"$name\" has no Zemtu auth token";
#
#  elseif ( isset($b_old)

#
# before checking for time conflicts, set lock unless confirmation pending
#
if ( $errmsg )
  # error occurred, no booking will be made anyway -> don't lock
  $roomLockSet = false;
elseif ( $confirm_booking && ! $confirmed ) 
  # confirmation pending, booking won't be made in this run -> don't lock
  $roomLockSet = false;
else
  # no confirmation pending ->
  # booking is to be made in this run, thus set lock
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
  if ( $club != $userclub                 && # external access
       isset($extAccess->usageCond->link) && # usage conditions known
       ! $cond_acc ) {                       # usage conditions not accepted
    $errmsg = $lang['err_use_acc'];
  }
}

#
# finally check for plausibility (from now on only warnings, no more errors)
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
    $wrnmsg  = langMsg('booking_start_far_future', $warn_future_days);
    $confmsg = $lang['confirm_booking_fut'];
  }

  # for admins, treat duration excession as warning
  if ( $duration > $max_booking_period ) {
    $wrnmsg  = ( $wrnmsg ? $wrnmsg . '<br>' : '' ) .
               langMsg('duration_exceeds_limit',
                       durationString($duration),
                       durationString($max_booking_period));
    $confmsg = $lang['confirm_booking_long'];
  }
}

if ( $errmsg ||
     (($wrnmsg || $confirm_booking) && ! $confirmed) ) {
  # normal confirmation, warning or error pending -> display according form
  #
  # release booking lock first if set
  if ( $roomLockSet ) releaseLock(LOCK_ROOM_FOR_BOOKING, $room_id);

  print_header(['javascript' => $javascript]);

  # the heading and error/warning message, if present
  if ( $errmsg )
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
    # normal confirmation without warning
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
    <INPUT TYPE=HIDDEN NAME="name"
                       VALUE="<?= $htmlEntit($name) ?>">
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
    <INPUT TYPE=HIDDEN NAME="type"        VALUE="<?= $type     ?? null ?>">
    <INPUT TYPE=HIDDEN NAME="rep_type"    VALUE="<?= $rep_type ?? null ?>">
    <INPUT TYPE=HIDDEN NAME="room_id"     VALUE="<?= $room_id     ?>">
    <INPUT TYPE=HIDDEN NAME="create_by"
                       VALUE="<?= $htmlEntit($create_by ?? '') ?>">
    <INPUT TYPE=HIDDEN NAME="edit_type"   VALUE="<?= $edit_type ?? null ?>">
    <INPUT TYPE=HIDDEN NAME="confirmed"   VALUE="1">
    <?= $cond_acc ? "<INPUT TYPE=HIDDEN NAME=\"acc\" VALUE=\"on\" >\n" : '' ?>
    <?= $oldId ? "<INPUT TYPE=HIDDEN NAME=\"id\" VALUE=\"$oldId\">\n" : '' ?>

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
	  <a href="<?= "calendar.php$gl->url_args" ?>" 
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
} # error, warning, or confirmation pending


#
# arrived here -> no more user interaction necessary, make booking now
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

    # release lock, irrespective of result
    releaseLock(LOCK_ROOM_FOR_BOOKING, $room_id);

    # react on problems that arose during booking creation
    if ( $created_id == -1 )
      # no longer: concurrent booking problem
      # now: number assignment failed
      printError($lang['number_assignment_failed']);
  /*
  }
  */


  #
  # create according Zemtu booking where necessary
  #
  if ( isset($zemtu->active) && $room['zemtu_id'] ) {
    list($zemtuEntryId, $zemtuErrMsg) =
		   zemtuCreateEntry($starttime,
				    $endtime,
				    $room['zemtu_id'],
				    $created_id,
				    $entryUser['zemtu_auth_token']);
    if ( $zemtuErrMsg ) {
      # could not create Zemtu booking -> delete our own previously
      # created booking tracklessly
      db_query("DELETE FROM `entry`
		 WHERE club = '$club'
		   AND id   = $created_id");
      logmsg(err, 1, "creating Zemtu reservation failed: \"$zemtuErrMsg\" " .
		     "-- newly created booking $created_id deleted");
      # insert here later:
      # - error handling
      # - logging (in both protocols)

      # error message
      #printError($lang['number_assignment_failed']);
      print_header();
      echo '<h2>' . $lang['problem'] . '</h2>' .
	   '<p>' . $lang['zemtu_booking_failed'] . ':</p>' .
	   '<p>' . $htmlEntit($zemtuErrMsg) . '</p>' .
	   "<p><a href=\"calendar.php$club_url&area=$room[area_id]" .
	   '&day='   . date('d', $starttime) .
	   '&month=' . date('m', $starttime) .
	   '&year='  . date('Y', $starttime) .
	   "\">$lang[returncal]</a>\n";
      require 'trailer.inc.php';
      echo "</body></html>\n";
      exit;
    }

    # arrived here -> Zemtu booking created successfully;
    # now store its number in our own booking
    logmsg(inf, 1, "created Zemtu reservation $zemtuEntryId");
    if ( db_query("update `entry`
		      set zemtu_id = $zemtuEntryId
		    where club = '$club'
		      and id   = $created_id") ) {
      # everything okay
    } else {
      logmsg(err, 1, "couldn't store Zemtu reservation ID $zemtuEntryId" .
		     " in booking $created_id");
      print_header();
      echo '<h2>' . $lang['problem'] . '</h2>' .
	   '<p>' . langMsg('storing_zemtu_booking_number_failed',
                           $zemtuEntryId, $created_id) . '</p>';
      require 'trailer.inc.php';
      echo "</body></html>\n";
      exit;
    }
  } # create according Zemtu booking where necessary
  
  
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
    send_http_header("Location: calendar.php$club_url&area=$room[area_id]" .
				"&year=$startyear&month=$startmonth" .
				"&day=$startday" .
				"&newid=$created_id" . $storno_url_suffix);
    exit;
  }
/*
}
*/

if ( ! empty($err) )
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
      <li><a href="<?= "calendar.php$gl->url_args" ?>"
	     ><?= $lang['cancel_booking'] ?> <?= $lang['returncal'] ?></a>
  </ul>
<?php require 'trailer.inc.php'; ?>

</BODY></HTML>

<?php

}

?>
