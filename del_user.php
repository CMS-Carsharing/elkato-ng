<?php

require 'include.inc.php';

getAuthorised(USER_LEVEL_ADMIN);

#set_area_if_unset(); # what for here?
set_date_if_unset();

$userid         = toUpperCaseGermanDoubleS(check_arg('userid'));
$userid_for_sql = db_escape_string($userid);


# This is gonna blast away something. We want them to be really
# really sure that this is what they want to do.

# We are sposed to delete a user
if ( check_arg('confirm', '/^Y$/') )
{
  # They have confirmed it already, so go blast!
  # here the open bookings of the user to be deleted should be deleted first
  db_query("delete from `entry`
	     where club     = '$club'
	       and userclub = '$club'
	       and name     = '$userid_for_sql'");
  logmsg(adm, 1, "Deleted all bookings for user $userid");
  
  # Now take out the user itself
  db_query("delete from `user`
	     where club = '$club'
	       and id   = '$userid_for_sql'");
  logmsg(adm, 1, "Deleted user $userid");
  log_admin('delete', 'user', '', $userid, '',
	    new clUser(array('club'          => $club,
			     'id'            => $userid)));
  # everything processed successfully
  flush_realtime_backup(); # CAUTION: errors sending the mail are not
			   # reacted upon!
  
  # Go back to the admin page
  send_http_header("Location: user_admin.php$club_url");
}
else
{
  print_header();
  
  # We tell them how bad what theyre about to do is
  # Find out how many bookings would be deleted
  $sql = "select name, start_time, end_time, storno
	    from `entry`
	   where club     = '$club'
	     and userclub = '$club'
	     and name     = '$userid_for_sql'";
  $res = db_query($sql);
  
  if ( $res->num_rows > 0 )
  {
    echo '<h3>' . $lang['del_booking_info'] . "</h3>\n<ul>";
    
    while ( $row = $res->fetch_assoc() )
    {
      echo '<LI>' . timeString($row['start_time']) . ' - ' .
		    timeString($row['end_time']) . ': ' . $row['name'] .
		    ($row['storno'] ? ' (' . $lang['cancelled'] . ')' : '') .
		    "\n";
    }
    
    echo '</ul>';
  }
  
  ?>
    <center>
    <H1><?= $lang['are_you_sure'] ?></h1>
    <H1><a
	 href="del_user.php<?= $club_url ?>&userid=<?= urlencode($userid) ?>&confirm=Y"
	><?= $lang['YES'] ?></a>
	&nbsp;&nbsp;&nbsp;
	<a href=user_admin.php<?= $club_url ?>><?= $lang['NO'] ?></a></h1>
    </center>
  <?php
  require 'trailer.inc.php';
}
