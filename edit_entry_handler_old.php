<?php

require 'include.inc.php';
require 'mrbs_sql.inc.php';
require 'show_booking.inc.php';

getAuthorised();

set_area_if_unset();
set_date_if_unset();


# $description always comes already slashed (HTTP forms feature?!)
$description = stripslashes(check_arg('description'));
logmsg(inf, 1, $description);

# get booking owner parameter
$name = check_arg('name', '/^.+$/', $user); # muß noch verbessert werden ...

# our own authorization mechanism
if ( ($id    = check_arg('id', '/^\d+$/')) &&
     ($b_old = selectSingleBooking($id))      ) {
  # correction of existing booking
  if ( $userclub != $b_old['club']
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
		   $b_old['name'] . '@' . $b_old['club'] .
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


/*
if ( isset($all_day) && ($all_day == 'yes') )
{
  $starttime = mktime(0, 0, 0, $month, $day,     $year);
  $endtime   = mktime(0, 0, 0, $month, $day + 1, $year);
}
else
{
*/
  # alle Formulardaten holen
  $hour      = check_arg('hour',      '/^\d{1,2}$/', 0);
  $minute    = check_arg('minute',    '/^\d{1,2}$/', 0);
  $endhour   = check_arg('endhour',   '/^\d{1,2}$/', $hour);
  $endminute = check_arg('endminute', '/^\d{1,2}$/', $minute);
  $endmonth  = check_arg('endmonth',  '/^\d{1,2}$/', $month);
  $endday    = check_arg('endday',    '/^\d{1,2}$/', $day);
  $endyear   = check_arg('endyear',   '/^\d{1,4}$/', $year);
  $room_id   = check_arg('room_id',   '/^\d+$/',     -1);
  
  $retday    = check_arg('retday',    '/^\d{1,2}$/', $day);
  $retmonth  = check_arg('retmonth',  '/^\d{1,2}$/', $month);
  $retyear   = check_arg('retyear',   '/^\d{1,4}$/', $year);
  $retarea   = check_arg('retarea',   '/^\d{1,4}$/', 0);
  
  $starttime = mktime($hour,    $minute,    0, $month,    $day,    $year);
  $endtime   = mktime($endhour, $endminute, 0, $endmonth, $endday, $endyear);
// }

$duration = $endtime - $starttime;

#
# first check for fatal errors in input data
#
if     ( mysql_num_rows(db_query("select * from ${club}_room
				   where id = $room_id"))  < 1)
  $errmsg = $lang['room_invalid'];

elseif ( date('m', $starttime) != $month )
  $errmsg = $lang['start_invalid'] . ": $day.$month.$year";

elseif ( date('m', $endtime)   != $endmonth )
  $errmsg = $lang['end_invalid']   . ": $endday.$endmonth.$endyear";

elseif ( $starttime == $endtime )
  $errmsg = $lang['start_end_equal'] . 
	    strftime(': %H:%M - %A, %d %B %Y', $starttime);

elseif ( $starttime > $endtime )
  $errmsg = $lang['start_time_1'] . ' (' . strftime('%x, %H:%M', $starttime) .
	    ') ' . $lang['later_than_end_time']. ' (' .
	    strftime('%x, %H:%M', $endtime) . ').';

elseif ( $duration > $max_booking_period &&
	 authGetUserLevel() < USER_LEVEL_ADMIN)
  $errmsg = $lang['booking_duration'] . ' (' .
	    durationString($duration) . ') ' .
	    $lang['exceeds_dur_limit'] . ' (' .
	    durationString($max_booking_period) . ').';

#
# next check for schedule conflicts
#
elseif ( $conflicts = mrbsCheckFree($room_id, $starttime, $endtime,
				    isset($id) ? $id : -1) )
  $errmsg = $lang['conflict'] . "\n<UL>\n" . $conflicts . "\n</UL>";


#
# finally check for plausibility
#
else {
  if     ( $endtime   < $now ) {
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

if ( $errmsg || (($wrnmsg || $confirm_booking) &&
		 ! check_arg('confirmed', '/^1?$/', 0)) )
{
  print_header();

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
    echo "<H2>$lang[confirm_booking_hd]</H2>\n";

  # the booking data summary
  ?>
  <p>
  <table border cellpadding=4><tr><td>
   <table border=0>
    <tr><td><b><?= $lang['room']       ?>:</b></td>
	<td>   <?= htmlentities(stripslashes(getRoomNameDescr($room_id)))
		?></td></tr>
    <tr><td><b><?= $lang['namebooker'] ?>:</b></td>
	<td>   <?= htmlentities(stripslashes("$name (" .
					     getUserDescr($name) . ')'))?>
	</td></tr>
    <tr><td><b><?= $lang['start_date'] ?>:</b></td>
	<td>   <?= timeString($starttime, 3) ?></td></tr>
    <tr><td><b><?= $lang['end_date'] ?>:</b></td>
	<td>   <?= timeString($endtime, 3) ?> </td></tr>
    <tr><td><b><?= $lang['duration'] ?>:</b></td>
	<td>   <?= durationString($duration) ?></td></tr>
    <tr><td><b><?= $lang['description'] ?>:</b></td>
	<td>   <?= htmlentities(stripslashes($description)) ?></td></tr>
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
    <?= $club_input ?>
    <INPUT TYPE=HIDDEN NAME="name"        VALUE="<?= $name        ?>">
    <INPUT TYPE=HIDDEN NAME="description"
		       VALUE="<?= htmlentities(addslashes($description)) ?>">
    <INPUT TYPE=HIDDEN NAME="day"         VALUE="<?= $day         ?>">
    <INPUT TYPE=HIDDEN NAME="month"       VALUE="<?= $month       ?>">
    <INPUT TYPE=HIDDEN NAME="year"        VALUE="<?= $year        ?>">
    <INPUT TYPE=HIDDEN NAME="hour"        VALUE="<?= $hour        ?>">
    <INPUT TYPE=HIDDEN NAME="minute"      VALUE="<?= $minute      ?>">
    <INPUT TYPE=HIDDEN NAME="endday"      VALUE="<?= $endday      ?>">
    <INPUT TYPE=HIDDEN NAME="endmonth"    VALUE="<?= $endmonth    ?>">
    <INPUT TYPE=HIDDEN NAME="endyear"     VALUE="<?= $endyear     ?>">
    <INPUT TYPE=HIDDEN NAME="endhour"     VALUE="<?= $endhour     ?>">
    <INPUT TYPE=HIDDEN NAME="endminute"   VALUE="<?= $endminute   ?>">
    <INPUT TYPE=HIDDEN NAME="type"        VALUE="<?= $type        ?>">
    <INPUT TYPE=HIDDEN NAME="rep_type"    VALUE="<?= $rep_type    ?>">
    <INPUT TYPE=HIDDEN NAME="returl"      VALUE="<?= $returl      ?>">
    <INPUT TYPE=HIDDEN NAME="retday"      VALUE="<?= $retday      ?>">
    <INPUT TYPE=HIDDEN NAME="retmonth"    VALUE="<?= $retmonth    ?>">
    <INPUT TYPE=HIDDEN NAME="retyear"     VALUE="<?= $retyear     ?>">
    <INPUT TYPE=HIDDEN NAME="retarea"     VALUE="<?= $retarea     ?>">
    <INPUT TYPE=HIDDEN NAME="room_id"     VALUE="<?= $room_id     ?>">
    <INPUT TYPE=HIDDEN NAME="create_by"   VALUE="<?= $create_by   ?>">
    <INPUT TYPE=HIDDEN NAME="rep_id"      VALUE="<?= $rep_id      ?>">
    <INPUT TYPE=HIDDEN NAME="edit_type"   VALUE="<?= $edit_type   ?>">
    <INPUT TYPE=HIDDEN NAME="confirmed"   VALUE="1">
    <?= isset($id) ? "<INPUT TYPE=HIDDEN NAME=\"id\" VALUE=\"$id\">\n" : '' ?>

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
		  document.write("<a href=\"javascript:submit()\">")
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
	    document.write("<a href=\"javascript:history.back()\">")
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
	    document.write("<a href=\"javascript:submit()\">")
	    document.write("<?= $confmsg ?></a>")
	  //--></script>
	  <noscript>
	    <input type="submit" value="<?= $confmsg ?>">
	  </noscript>
      <?php } ?>
	<li id=cancel_link>
	  <a href="<?= "$viewphp$club_url&day=$retday&month=$retmonth" .
		       "&year=$retyear&area=$retarea" ?>"><!--
	  --><?= $lang['cancel_booking'] ?> <?= $lang['returncal'] ?></a>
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
  exit_and_log();
}


#
# here the real entry handling begins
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
      $tmp = mrbsCheckFree($room_id, $reps[$i], $reps[$i] + $diff-1, isset($id) ? $id : -1);
      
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
  $err = mrbsCheckFree($room_id, $starttime, $endtime-1, isset($id) ? $id : -1);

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
    $res = mysql_query("SELECT repeat_id FROM ${club}_entry WHERE id='$id'");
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
    if ( ($created_id =
	  mrbsCreateSingleEntry($starttime, $endtime, $entry_type,
				$repeat_id, $room_id,
				$name, $type, $description,
				( isset($id) ? $id : -1 ))) == -1 )
    {
      # concurrent booking problem
      print_header();
      echo '<h2>' . $lang['problem'] . '</h2>' .
	   $lang['concur_booking_msg'] .
	   "<p><a href=\"$viewphp$club_url&area=" .
	   mrbsGetRoomArea($room_id) .
	   '&day='   . date('d', $starttime) .
	   '&month=' . date('m', $starttime) .
	   '&year='  . date('Y', $starttime) .
	   "\">$lang[returncal]</a>\n";
      require 'trailer.inc.php';
      echo "</body></html>\n";
      exit_and_log();
    }
  /*
  }
  */
  
  $area = getRoomArea($room_id);
  
  # Delete the original entry
  if ( isset($id) )
  {
    list ($removed, $stornoed, $tolate) =
      mrbsDelEntry($id, ($edit_type == 'series'), 0, $created_id);

    if ( $stornoed > 0 ) {
      #showStornoMessage($day, $month, $year, $area,
      #                  $removed, $stornoed, $tolate);
      $storno_url_suffix = "&cancelid=$id";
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
    # Now its all done go back to the day view
    send_http_header("Location: $viewphp$club_url$date_url&area=$area" .
		     "&newid=$created_id" . $storno_url_suffix);
    exit_and_log();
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
      <li><a href="<?= "$viewphp$club_url&area=$area" .
		       "&day=$retday&month=$retmonth&year=$retyear" ?>"
	     ><?= $lang['cancel_booking'] ?><?= $lang['returncal'] ?></a>
  </ul>
<?php require 'trailer.inc.php'; ?>

</BODY></HTML>

<?php

}
exit_and_log();

?>
