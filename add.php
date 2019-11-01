<?php

require 'include.inc.php';
require 'enqueue.inc.php';

getAuthorised(USER_LEVEL_ADMIN);


# This file is for adding new areas/rooms
$type          = check_arg('type',          '/^(area|room)$/');
$area          = check_arg('area',          '/^\d+$/', 1);
$display_order = check_arg('display_order', '/^\d+$/', 1);
$name          = check_arg('name');
$description   = check_arg('description');

# we need to do different things depending on if its a room
# or an area

if ( $type == 'area' )
  if ( $name == '' )
    $err = 'Bitte zuerst einen Namen eingeben!';

  # explizite Nummernvergabe: Holen einer verwalteten Nummer
  elseif ( ($area = getNumberFromRange(NUMBER_RANGE_AREA)) == 0 )
    $err = 'could not retrieve area number from range';

  else {
    # alle Fehlermöglichkeiten geprüft -> los geht's
    if ( db_query("insert into `area`
			  ( club,       id,
			    area_name,  display_order)
		   values ('$club',    $area,
			   '" . addslashes($name) . "', $display_order)") ) {
      logmsg(adm, 1, "Area \"$name\" added; id = $area");
      log_admin('create', 'area', $area, "$name/$display_order", '',
		 new clArea(array('club'          => $club,
				  'id'            => $area,
				  'area_name'     => $name,
				  'display_order' => $display_order)));
      # everything processed successfully
      flush_realtime_backup(); # CAUTION: errors sending the mail are not
			       # reacted upon!
    } else
      $err = $db_conn->error;
  }

elseif ( $type == 'room' )
  if ( $name == '' )
    $err = 'Bitte zuerst einen Namen eingeben!';

  # explizite Nummernvergabe: Holen einer verwalteten Nummer
  elseif ( ($ins_id = getNumberFromRange(NUMBER_RANGE_ROOM)) == 0 )
    $err = 'could not retrieve room number from range';

  else {
    # $sql = "insert into ${club}_room
    #                (room_name, area_id, description, capacity)
    #         values ('" . addslashes($name) . "',        $area,
    #                 '" . addslashes($description) . "', $capacity)";
    if ( db_query("insert into `room`
			  (club,        id,
			   room_name,   area_id,
			   description, display_order)
		   values ('$club', $ins_id,
			   '" . addslashes($name) . "',
			   $area,
			   '" . addslashes($description) . "',
			   $display_order)") ) {
      logmsg(adm, 1, "Added room \"$name\" with description " .
		     "\"$description\" to area $area, id = $ins_id");
      log_admin('create', 'resource', $ins_id, $name,
		"$description/$display_order",
		new clRoom(array('club'          => $club,
				 'id'            => $ins_id,
				 'room_name'     => $name,
				 'area_id'       => $area,
				 'description'   => $description,
				 'display_order' => $display_order)));
      # everything processed successfully
      flush_realtime_backup(); # CAUTION: errors sending the mail are not
			       # reacted upon!
    } else
      $err = $db_conn->error;
  }

else
  $err = "Unbekannter Eintragstyp \"$type\"!";

if ( empty($err) )
  send_http_header("Location: admin.php$club_url&area=$area");
else {
  # hier müsste gelegentlich ein vernünftiges Formular erstellt werden
  logmsg(adm, 1, "Add error: $err");
  echo $err;
}

?>
