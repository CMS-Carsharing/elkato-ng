<?php

require 'include.inc.php';
require 'mrbs_sql.inc.php';
if ( isset($zemtu->active) ) require 'zemtu.inc.php';

getAuthorised();

set_area_if_unset();
set_date_if_unset();

$b = selectSingleBooking($id = check_arg('id',  '/^\d+$/'));

# test whether booking still exists and is not cancelled
if ( ! $b || $b['storno'] )
{
  print_header();
  if ( $b ) { # existing, thus cancelled
    echo '<h2>' . $lang['cancelled_hd'] . '</h2>' .
	  $lang['cancelled_msg'] . "<p>\n";
    logmsg(err, 1, "Attempt to delete cancelled booking with ID $id");
  } else {    # not existing
    echo '<h2>' . $lang['not_found_hd'] . '</h2>' .
	 $lang['not_found_msg'] . "<p>\n";
    logmsg(err, 1, "Booking not found in database; entry ID $id invalid");
  }
  ?>
    <script language="JavaScript"><!--
	document.write("<a href=\"javascript:history.back()\">")
	document.write("<?= $lang['returnprev'] ?></a>")
      //--></script>
  <?php require 'trailer.inc.php'; ?>
    </body>
    </html>
  <?php
  exit;
}

# check whether we are supposed to delete this booking
if ( ! ( ( # active user and booking belong to same club (in- or external)
           # -> permission settings of user club apply
           $userclub == $b['userclub']
           && ( $auth['delete_for_others'] >= 2
                || ($auth['delete_for_others'] >= 1 && $b['create_by'] == $user)
                || $b['name'] == $user
                || authGetUserLevel() >= USER_LEVEL_PRIVILEGED ) )
         ||
         ( # active user is internal, booking is external
           # -> only admin is allowed delete
           $userclub == $club && $b['userclub'] != $club
           && authGetUserLevel(true) == USER_LEVEL_ADMIN ) ) )
  showAccessDenied();


# booking deletable; let's do it
$day   = strftime('%d', $b['start_time']);
$month = strftime('%m', $b['start_time']);
$year  = strftime('%Y', $b['start_time']);
$area  = $b['area_id'];


if ( $zemtuEntryId = $b['zemtu_id'] ) {
  # delete Zemtu booking first (no matter whether our booking shall be
  # deleted or cancelled)
  $zemtuErrMsg = '';
  
  $zemtuAuthToken =
    db_query("SELECT zemtu_auth_token FROM `user`
	       WHERE club = '$b[userclub]'
		 AND id   = '" . addslashes($b['name']) . "'",
	     DB_RETURN_SINGLE_VALUE);
  if ( ! $zemtuAuthToken )
    $zemtuErrMsg = langMsg('no_zemtu_token',
                           mb_strtoupper($b['userclub']) . "-$b[name]");

  if ( ! $zemtuErrMsg )
    $zemtuErrMsg = zemtuDeleteEntry($zemtuEntryId, $zemtuAuthToken);

  if ( $zemtuErrMsg ) {
    # deleting the Zemtu booking failed (for whatever reason)
    logmsg(err, 1, "deleting Zemtu reservation $zemtuEntryId failed: " .
		   "\"$zemtuErrMsg\" " .
		   "-- booking $id not deleted");
    print_header();
    echo '<h2>' . $lang['problem'] . '</h2>' .
	 '<p>' . langMsg('zemtu_deletion_failed', $zemtuEntryId) . '</p>' .
	 '<p>' . $htmlEntit($zemtuErrMsg) . '</p>' .
	 "<p><a href=\"calendar.php$club_url&area=$room[area_id]" .
	 "&day=$day&month=$month&year=$year\">$lang[returncal]</a>\n";
    require 'trailer.inc.php';
    echo "</body></html>\n";
    exit;
  }
  
  logmsg(inf, 1, "deleted Zemtu reservation $zemtuEntryId");
}


list ($removed, $stornoed, $tolate) = mrbsDelEntry($id, $series, 1);

#if ( $stornoed > 0 )
#{
#  showStornoMessage($day, $month, $year, $area, $removed, $stornoed, $tolate);
#  exit;
#}

if ( $removed > 0 )
{
  # everything processed successfully
  flush_realtime_backup(); # CAUTION: errors sending the mail are not
  			   # reacted upon!
  
  if ( $stornoed > 0 )
    $storno_url_suffix = "&cancelid=$id";
  else
    $storno_url_suffix = '&delstart=' . $b['start_time'] .
			 '&delend='   . $b['end_time'] .
			 '&delroom='  . $b['room_id'] .
			 '&delname='  . $b['name'];

  send_http_header("Location: calendar.php$url_args$storno_url_suffix");
  exit;
}

  
// If you got this far then we got an access denied.
showAccessDenied();
?>
