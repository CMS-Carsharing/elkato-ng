<?php

require 'include.inc.php';
#require 'mrbs_sql.inc.php';

getAuthorised(USER_LEVEL_ADMIN);

set_area_if_unset();
set_date_if_unset();

$type = check_arg('type', '/^(room|area)$/', 'room');


# This is gonna blast away something. We want them to be really
# really sure that this is what they want to do.

if ( $type == 'room' )
{
  $room = check_arg('room', '/^\d+$/', -1);
  
  # We are sposed to delete a room
  if ( check_arg('confirm', '/^Y$/') )
  {
    # They have confirmed it already, so go blast!
    # First take out all appointments for this room
    db_query("delete from `entry`
	       where club    = '$club'
		 and room_id = $room");
    logmsg(adm, 1, "Deleted all bookings for room $room");
    
    # Now take out the room itself
    $room_name = getRoomName($room);
    db_query("delete from `room`
	       where club = '$club'
		 and id   = $room");
    logmsg(adm, 1, "Deleted room $room");
    log_admin('delete', 'resource', $room, $room_name, '',
	      new clRoom(array('club'          => $club,
			       'id'            => $room,
			       'room_name'     => $room_name)));
    # everything processed successfully
    flush_realtime_backup(); # CAUTION: errors sending the mail are not
			     # reacted upon!
    
    # Go back to the admin page
    send_http_Header("Location: admin.php$club_url&area=$area");
  }
  else
  {
    print_header();
    
    # We tell them how bad what theyre about to do is
    # Find out how many appointments would be deleted
    
    $sql = "select name, start_time, end_time
	      from `entry`
	     where club    = '$club'
	       and room_id = $room";
    $res = db_query($sql);
    
    if ( $res->num_rows > 0 )
    {
      echo '<h3>' . $lang['del_booking_info'] . "</h3>\n<ul>";
      
      while ( $row = $res->fetch_assoc() )
      {
	echo '<LI>' . timeString($row['start_time']) . ' - ' .
		      timeString($row['end_time']) . ': ' . $row['name'] .
		      "\n";
      }
      
      echo '</ul>';
    }
    
    ?>
      <center>
      <H1><?= $lang['are_you_sure'] ?></h1>
      <H1><a
	   href="del.php<?= $club_url ?>&area=<?= $area ?>&type=room&room=<?= $room ?>&confirm=Y"
	  ><?= $lang['YES'] ?></a>
	  &nbsp;&nbsp;&nbsp;
	  <a href=admin.php<?= $club_url ?>&area=<?= $area ?>><?= $lang['NO'] ?></a></h1>
      </center>
    <?php
    require 'trailer.inc.php';
  }
}

if ( $type == 'area' )
{
  $area = check_arg('area', '/^\d+$/', -1);

  # We are only going to let them delete an area if there are
  # no rooms. its easier
  if ( db_query("select count(*) from `room`
		  where club    = '$club'
		    and area_id = $area",
		DB_RETURN_SINGLE_VALUE) == 0 )
  {
    # OK, nothing there, lets blast it away
    $area_name = getAreaName($area);
    db_query("delete from `area`
	       where club = '$club'
		 and id   = $area");
    logmsg(adm, 1, "Deleted area $area");
    log_admin('delete', 'area', $area, $area_name, '',
	      new clArea(array('club'          => $club,
			       'id'            => $area,
			       'area_name'     => $area_name)));
    # everything processed successfully
    flush_realtime_backup(); # CAUTION: errors sending the mail are not
			     # reacted upon!
    
    # Redirect back to the admin page
    send_http_header("Location: admin.php$club_url");
  }
  else
  {
    # There are rooms left in the area
    print_header();

    echo '<h3>' . $lang['del_rooms_first'] . "</h3>\n<p>\n" .
	 "<a href=admin.php$club_url&area=$area>" .
	 $lang['back_to_admin'] . "</a>\n";

    require 'trailer.inc.php';
  }
}

?>

</body>
</html>
