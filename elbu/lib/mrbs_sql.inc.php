<?php

require 'enqueue.inc.php';

/** mrbsCheckFree()
 * 
 * Check to see if the time period specified is free
 * 
 * $room_id   - Which room are we checking
 * $starttime - The start of period
 * $endtime   - The end of the period
 * $ignore    - Any values to ignore (can be a single value, or an array)
 * 
 * Returns:
 *   nothing   - The area is free
 *   something - An error occured, the return value is human readable
 */
function mrbsCheckFree($room_id, $starttime, $endtime, $ignore)
{
  global $club, $club_url, $db_conn;
  
  logmsg(ent, 2, "--> mrbsCheckFree($room_id, " . logTime($starttime) . ', '.
		 logTime($endtime) . ", $ignore)");
  $sql = "SELECT *
	    FROM `entry`
	   WHERE club = '$club'
	     AND NOT ($starttime >= end_time OR $endtime <= start_time)
	     AND room_id = $room_id
	     AND storno  = 0";
			 
  /* too complicated - RainerD
  (
    ($starttime <= start_time AND $endtime   > start_time)
   OR
    ($endtime   >= end_time   AND $starttime < end_time  )
   OR
    ($starttime >= start_time AND $endtime  <= end_time  )
  )
  AND (room_id = $room_id) AND (storno = 0)";
  */
  // AND (room_id = $room_id)";
  // check only booked entries
  
  if ( isset($ignore) )
  {
    $sql .= " AND id <> $ignore";
    
    $res = db_query("SELECT repeat_id FROM `entry`
		      WHERE club = '$club'
			AND id   = $ignore");
    
    if ( $db_conn->error ) {
      logmsg(ent, 2, "<-- mrbsCheckFree($db_conn->error)");
      return $db_conn->error;
    }
    
    if ( $res->num_rows > 0 )
    {
      $row = $res->fetch_row();
      
      if ( $row[0] > 0 )
	$sql .= " AND repeat_id <> $row[0]";
    }
  }
  
  # get overlapping bookings
  $res = db_query($sql);
  
  if ( $db_conn->error ) {
    logmsg(ent, 2, "<-- mrbsCheckFree($db_conn->error)");
    return $db_conn->error;
  }
  
  if ( $res->num_rows == 0 ) {
    # no overlaps -> empty return value means success
    logmsg(ent, 2, "<-- mrbsCheckFree()");
    return;
  }
  
  $err = '';
  
  # arrived here -> found overlaps, list them now in return value
  while ( $row = $res->fetch_assoc() )
    $err .= "<LI><A HREF=view_entry.php$club_url&id=" . $row['id'] . '>' .
	    timeString($row['start_time']) . ' &ndash; ' .
	    timeString($row['end_time']) .
	    (authCheckBookingReadDetails($row) ? ": $row[name]" : '') .
	    '</A>';
  
  logmsg(ent, 2, "<-- mrbsCheckFree($err)");
  return $err;
}

/** mrbsDelEntry()
 * 
 * Delete an entry, or optionally all entrys.
 * 
 * $id     - The entry to delete
 * $series - If set, delete the series, except user modified entrys
 * $all    - If set, include user modified entrys in the series delete
 * $newid  - If set, the ID of the booking superseding the current one
 *
 * Returns:
 *   0        - An error occured
 *   non-zero - The entry was deleted
 */
function mrbsDelEntry($id, $series, $all, $newid = -1)
{
  global $user, $club, $now;
  
  logmsg(ent, 2, "--> mrbsDelEntry($id, $series, $all, $newid)");
  $res = db_query("SELECT repeat_id FROM `entry`
		    WHERE club = '$club'
		      AND id = $id");
  if ( $res->num_rows < 1 ) {
    logmsg(ent, 2, "<-- mrbsDelEntry(0)");
    return 0;
  }

  # preset action tags for logging
  if ( $newid > 0 ) {
    # booking is being replaced
    $delete_action = "chgdel";  $storno_action = "chgsto";
  } else {
    $delete_action = "delete";  $storno_action = "storno";
  }
  
  $row       = $res->fetch_row();
  $repeat_id = $row[0];
  
  $sql = "SELECT * from `entry_complete`
	   WHERE club = '$club'
	     and " . ( $series ? "repeat_id = $repeat_id" : "id = $id" );
  $res = db_query($sql);
  
  $removed = $stornoed = $tolate = 0;
  
  while( $row = $res->fetch_assoc() )
  {
    # this check is completely broken; see comment on getWritable() in
    # mrbs_auth.inc.php
    if ( ! getWritable($row['create_by'], $user, $row['name']) )
      continue;
    
    if ( ($row['entry_type'] == 2) && ! $all )
      continue;

    if ( $row['storno'] > 0 )        # already storno'ed
      continue;

    if ( $row['start_time'] < $now )
      # booking begins in the past, please note to user
      $tolate++;

    if ( do_storno($row['start_time'], $row['end_time'],
		   $newid, $row['room_id']) ) {
      # during the following DB action, the booking's timestamp field
      # is implicitly updated to reflect the time of cancellation
      $num_del = db_query("UPDATE `entry`
			      SET storno    = '" . ( $newid > 0
						     ? '2' : '1' ) . "',
				  create_by = '" . db_escape_string($user) . "'
			    WHERE club = '$club'
			      AND id   = $row[id]");
      $stornoed++;
      # here, $row still contains the previous "last change" information
      # which is intended for logging
      log_booking($storno_action, $row);
    } else {
      $num_del = db_query("DELETE FROM `entry`
			    WHERE club = '$club'
			      AND id   = $row[id]");
      log_booking($delete_action, $row);
    }
    if ( $num_del > 0 )
      $removed++;
  }
  
  $res = db_query("SELECT id
		     FROM `entry`
		    WHERE club      = '$club'
		      AND repeat_id = $repeat_id
		      AND storno    = 0");
  if ( $res->num_rows < 1 ) {
    db_query("DELETE FROM `repeat` WHERE club = '$club'
				     AND id   = $repeat_id");
    logmsg(trs, 1, "DR:$owner:$repeat_id::$row[6]:");
  }
  
  logmsg(ent, 2, "<-- mrbsDelEntry($removed, $stornoed, $tolate)");
  return array ($removed, $stornoed, $tolate);
}

/** mrbsCreateSingleEntry()
 * 
 * Create a single (non-repeating) entry in the database
 * 
 * $starttime   - Start time of entry
 * $endtime     - End time of entry
 * $entry_type  - Entry type
 * $repeat_id   - Repeat ID
 * $room_id     - Room ID
 * $name        - Name
 * $type        - Type (Internal/External)
 * $description - Description
 * $ignore      - id of old booking, if new entry shall supersede such a one
 * 
 * Returns:
 *   0        - An error occured while inserting the entry
 *   non-zero - The entry's ID
 */
function mrbsCreateSingleEntry($starttime,
			       $trip_end,
			       $endtime,
			       $entry_type,
			       $repeat_id,
			       $room_id,
			       $name,
			       $type,
			       $description,
			       $ignore)
{
  global $user, $club, $userclub, $debug_concurrent_booking_check;

  logmsg(ent, 2, "--> mrbsCreateSingleEntry($starttime, $trip_end, $endtime, " .
		 "$entry_type, $repeat_id, $room_id, $name, " .
		 "$type, $description)");
  
  # explicit number assignment: get a managed number
  if ( ($id = getNumberFromRange(NUMBER_RANGE_ENTRY)) == 0 ) {
    logmsg(err, 1, 'could not retrieve booking number from range');
    logmsg(ent, 2, "<-- mrbsCreateSingleEntry(-2)");
    return -1;
  }
  
  $sql = "INSERT INTO `entry`
		 (club,
		  id,
		  start_time,
		  trip_end,
		  end_time,
		  entry_type,
		  repeat_id,
		  room_id,
		  create_by,
		  name,
		  userclub,
		  type,
		  description)
	  VALUES ('$club',
		  $id,
		  $starttime,
		  $trip_end,
		  $endtime,
		  $entry_type,
		  $repeat_id,
		  $room_id,
		  '" . db_escape_string($user) . "',
		  '" . db_escape_string($name) . "',
		  '$userclub',
		  '$type',
		  '" . db_escape_string($description) . "')";
  $res = db_query($sql);

 /*
  * using explicit locks, this is no longer necessary
  *
  # test whether another booker has overtaken in the meantime
  if ( $debug_concurrent_booking_check ) sleep(5);
  if ( $row = mysql_fetch_assoc(
		db_query("SELECT id FROM `entry`
			   WHERE club     = '$club'
			     AND NOT ($starttime >= end_time OR
					$endtime <= start_time)
			     AND room_id  = $room_id
			     AND      id != $id
			     AND      id != $ignore
			     AND storno   = 0")) ) {
    # undo the booking
    if ( $debug_concurrent_booking_check ) sleep(5);
    db_query("DELETE from `entry` WHERE club = '$club' AND id = $id");

    logmsg(err, 1, "Concurrent booking: my id = $id, other id = " .
		   $row['id']);
    logmsg(ent, 2, "<-- mrbsCreateSingleEntry(-1)");
    return -1;
  }
  *
  *
  */

  if ( $ignore > 0 )
    # correction of old booking
    log_booking('change', selectSingleBooking($id), $ignore);
  else
    log_booking('create', selectSingleBooking($id));

  logmsg(ent, 2, "<-- mrbsCreateSingleEntry($id)");
  return $id;
}

/** mrbsCreateRepeatEntry()
 * 
 * Creates a repeat entry in the data base
 * 
 * $starttime   - Start time of entry
 * $endtime     - End time of entry
 * $rep_type    - The repeat type
 * $rep_enddate - When the repeating ends
 * $rep_opt     - Any options associated with the entry
 * $room_id     - Room ID
 * $creator     - Creator
 * $name        - Name
 * $type        - Type (Internal/External)
 * $description - Description
 * 
 * Returns:
 *   0        - An error occured while inserting the entry
 *   non-zero - The entry's ID
 */
function mrbsCreateRepeatEntry($starttime, $endtime, $rep_type, $rep_enddate, $rep_opt,
                               $room_id, $creator, $name, $type, $description)
{
  global $club;
  
  $name        = db_escape_string($name);
  $description = db_escape_string($description);
  
  logmsg(ent, 2, "-->mrbsCreateRepeatEntry($starttime, $endtime, " .
		 "$rep_type, $rep_enddate, $rep_opt, $room_id, $creator, " .
		 "$name, $type, $description)");

  $sql = "INSERT INTO `repeat`
		 (club,
		  start_time, end_time,  rep_type, end_date,  rep_opt,
		  room_id,    create_by, type,     name,      description)
	  VALUES ('$club',
		  '$starttime', '$endtime', '$rep_type', '$rep_enddate',
		  '$rep_opt',   '$room_id', '$creator',    '$type',
		  '$name',      '$description')";
  
  mysql_query($sql);
  $id = mysql_insert_id();
  logmsg(trs, 1, "IR:$creator:$id:$startime:$endtime:$room_id:$name:$description:$rep_type:$rep_enddate:$rep_opt:$type:");
  logmsg(ent, 2, "<-- mrbsCreateRepeatEntry($id)");
  return $id;
}

/** mrbsGetRepeatEntryList
 * 
 * Returns a list of the repeating entrys
 * 
 * $time     - The start time
 * $enddate  - When the repeat ends
 * $rep_type - What type of repeat is it
 * $rep_opt  - The repeat entrys
 * $max_ittr - After going through this many entrys assume an error has occured
 * 
 * Returns:
 *   empty     - The entry does not repeat
 *   an array  - This is a list of start times of each of the repeat entrys
 */
function mrbsGetRepeatEntryList($time, $enddate, $rep_type, $rep_opt, $max_ittr)
{
  $sec   = date("s", $time);
  $min   = date("i", $time);
  $hour  = date("G", $time);
  $day   = date("d", $time);
  $month = date("m", $time);
  $year  = date("Y", $time);
  
  for ( $entrys = "", $i = 0; $i < $max_ittr; $i++ )
  {
    $time = mktime($hour, $min, $sec, $month, $day, $year);
    if ( $time > $enddate )
      break;
    
    $entrys[$i] = $time;
    
    switch ( $rep_type ) 
    {
      // Daily repeat
      case 1:
	$day += 1;
	break;
      
      // Weekly repeat
      case 2:
	$cur_day = date("w", $entrys[$i]);
	
	for ( $j = ($cur_day + 1) % 7;
	      ($j != $cur_day) && !$rep_opt[$j];
	      $j = ($j + 1) % 7 )
	  $day += 1;
	
	$day += 1;
	
	break;
      
      // Monthly repeat
      case 3:
	$month += 1;
	break;

      // Yearly repeat
      case 4:
	$year += 1;
	break;
      
      // Unknown repeat option
      default:
	return;
    }
  }
  
  return $entrys;
}

/** mrbsCreateRepeatingEntrys()
 * 
 * Creates a repeat entry in the data base + all the repeating entrys
 * 
 * $starttime   - Start time of entry
 * $endtime     - End time of entry
 * $rep_type    - The repeat type
 * $rep_enddate - When the repeating ends
 * $rep_opt     - Any options associated with the entry
 * $room_id     - Room ID
 * $creator     - Creator
 * $name        - Name
 * $type        - Type (Internal/External)
 * $description - Description
 * 
 * Returns:
 *   0        - An error occured while inserting the entry
 *   non-zero - The entry's ID
 */
function mrbsCreateRepeatingEntrys($starttime, $endtime, $rep_type, $rep_enddate, $rep_opt,
                                   $room_id, $creator, $name, $type, $description)
{
  global $max_rep_entrys;

  logmsg(ent, 2, "--> mrbsCreateRepeatingEntrys($starttime, $endtime, " .
		 "$rep_type, $rep_enddate, $rep_opt, $room_id, $creator, " .
		 "$name, $type, $description)");
  
  $reps = mrbsGetRepeatEntryList($starttime, $rep_enddate, $rep_type, $rep_opt, $max_rep_entrys);
  if ( count($reps) > $max_rep_entrys )
    return 0;
  
  if ( empty($reps) )
  {
    logmsg(inf, 1, "    mrbsCreateRepeatingEntrys:$creator:0:$starttime:");
    mrbsCreateSingleEntry($starttime, $endtime, 0, 0, $room_id, $creator, $name, $type, $description);
    return;
  }
  
  $ent = mrbsCreateRepeatEntry($starttime, $endtime, $rep_type, $rep_enddate, $rep_opt, $room_id, $creator, $name, $type, $description);
  if ( ! $ent )
    return 0;
  
  $diff = $endtime - $starttime;
  
  for ( $i = 0; $i < count($reps); $i++ )
    logmsg(inf, 1, "    mrbsCreateRepeatingEntrys:$creator:$ent:$reps[$i]:");
    mrbsCreateSingleEntry($reps[$i], $reps[$i] + $diff, 1, $ent, $room_id, $creator, $name, $type, $description);
  
  logmsg(ent, 2, "<-- mrbsCreateRepeatingEntrys($ent)");
  return $ent;
}

/* mrbsGetEntryInfo()
 *
 * Get the booking's entrys
 * 
 * $id = The ID for which to get the info for.
 * 
 * Returns:
 *    nothing = The ID does not exist
 *    array   = The bookings info
 */
/* ist obsolet
function mrbsGetEntryInfo($id)
{
  global $club;
  
  $sql = "SELECT start_time, end_time, entry_type, repeat_id, room_id,
		 timestamp, create_by, name, type, description
	    FROM `entry`
	   WHERE club = '$club'
	     AND ID   = $id";
  
  $res = mysql_query($sql);
  
  if ( mysql_num_rows($res) < 0 )
    return;
  
  $row = mysql_fetch_row($res);
  
  $ret["start_time"]  = $row[0];
  $ret["end_time"]    = $row[1];
  $ret["entry_type"]  = $row[2];
  $ret["repeat_id"]   = $row[3];
  $ret["room_id"]     = $row[4];
  $ret["timestamp"]   = $row[5];
  $ret["create_by"]   = $row[6];
  $ret["name"]        = $row[7];
  $ret["type"]        = $row[8];
  $ret["description"] = $row[9];
  
  return $ret;
}
*/

?>
