<?php

require_once 'include.inc.php';
require_once 'week_day.inc.php';

# helper constant expressing "some time after this day has passed"
define('ETERNITY', mktime(0, 0, 0, 1, 1, 2037));

# "local" helper functions
function print_free_url($roomid, $begintime, $endtime) {
  global $gl, $default_end_hour, $resolution;

  $d = date('d', $begintime);
  $m = date('m', $begintime);
  $y = date('Y', $begintime);
  
  $default_end   = mktime($default_end_hour,   0, 0, $m, $d, $y);
  $end   = min($endtime,   max($default_end,   $begintime + $resolution));
  # If $end falls exactly on midnight, the day is not incremented.
  # This is considered so unlikely to happen in practice that there's
  # no need to handle this case here.
  
  echo "<a href=\"edit_entry.php$gl->url_args&room=$roomid" .
		 '&start=' . date('YmdHi', $begintime) .
		 '&end='   . date('YmdHi', $end) . '">' .
       '<img src=img/new.gif border=0></a>';
}


# no longer here since this script is an include only
#getAuthorised();
#set_date_if_unset();
#set_area_if_unset();
#setCurrentViewtype();


displayCalendarViewHeader();


# Define the start of day and end of day (default is 7-7)
$am7 = mktime($morningstarts, 00, 0, $month, $day, $year);
$pm7 = mktime($eveningends,    0, 0, $month, $day, $year);

#y? are year, month and day of yesterday
#t? are year, month and day of tomorrow

$i  = mktime(0,0,0,$month,$day-1,$year);
$yy = date('Y',$i);
$ym = date('m',$i);
$yd = date('d',$i);

$i= mktime(0,0,0,$month,$day+1,$year);
$ty = date('Y',$i);
$tm = date('m',$i);
$td = date('d',$i);

#Show Go to day before and after links
echo "<table width=100%><tr><td><a href=day.php$club_url$area_url&year=$yy&month=$ym&day=$yd>&lt;&lt; $lang[daybefore]</a></td>
      <td align=center><a href=day.php$club_url$area_url>$lang[gototoday]</a></td>
      <td align=right><a href=day.php$club_url$area_url&year=$ty&month=$tm&day=$td>$lang[dayafter] &gt;&gt;</a></td></tr></table>";


#We want to build an array containing all the data we want to show
#and then spit it out. 

#Get all appointments for today in the area that we care about
$sql = "SELECT room_id, start_time, end_time, id,
	       'I' as type, name, description, userclub, create_by
	  FROM `entry_complete`
	 WHERE club    = '$club'
	   AND area_id = $area
	   AND (
		 start_time BETWEEN $am7       AND $pm7 OR
		 end_time   BETWEEN $am7       AND $pm7 OR
		 $am7       BETWEEN start_time AND end_time
	       )
	   AND storno = 0";
$res = db_query($sql);

while ( $row = $res->fetch_row() )
{
  # Each row weve got here is an appointment. add the details to the array
  # Loop from the start of the booking to the end, adding to the array
  # 
  # $row[0] = Room ID
  # $row[1] = Start time
  # $row[2] = End time
  # $row[3] = Entry ID
  # $row[4] = Booking type
  # $row[5] = Booked for
  # $row[6] = Description
  # $row[7] = user club
  # $row[8] = created by
  
  # $today is a map of the screen that will be displayed
  # It looks like:
  #     $today[Room ID][Time][0] = The rooms ID
  #                          [1] = The rooms type (Internal, External)
  #                          [2] = The text to display (htmlEntities processed)

  # this (MRBS original) is botch for us as soon as bookings occur which are
  # many days long; in that case, the time raster array is built up across
  # the whole booking duration instead of the current day only (for vehicle-
  # no-longer-available permanent bookings, this leads to memory overflow) ...
  #for ( $t = $row[1]; ($t < $row[2]) || ($t == $row[1]); $t += $resolution )
  # ... therefore this preferrable variant which limits the array to at most
  # this day (corrected 2016-07-10)
  for ( $t = max($am7, $row[1]);
	($t < min($pm7, $row[2])) || ($t == $row[1]);
	$t += $resolution )
  {
    $today[$row[0]][$t][0] = $row[3];
    $today[$row[0]][$t][1] = $row[4];
    $today[$row[0]][$t][2] = '';
  }

  # display name of booker only if permitted; "n/a" label otherwise
  if ( authCheckBookingReadDetails(array('name'      => $row[5],
					 'userclub'  => $row[7],
					 'create_by' => $row[8])) )
    $bookingLabel = $htmlEntit($row[5]);
  else
    $bookingLabel = $lang['not_available'];
  
  # show the name of the booker in the first segment that the
  # booking happens in, or at the start of the day if it started
  # before today
  
  if ( $row[1] > $am7 )
    $today[$row[0]][$row[1]][2] = $bookingLabel;
  else
    $today[$row[0]][$am7][2] = $bookingLabel;
}

# We need to know what all the rooms area called, so we can show them all
# pull the data from the db and store it. Convienently we can print the room 
# headings and capacities at the same time

// $sql = "SELECT room_name, capacity, id FROM ${club}_room WHERE area_id=$area ORDER BY room_name";
$sql = "SELECT room_name, id, description
	  FROM `room`
	 WHERE club    = '$club'
	   AND area_id = $area
	 ORDER BY display_order, room_name";
$res = db_query($sql);

# It might be that there are no rooms defined for this area.
# If there are none then show an error and dont bother doing anything
# else

if ( $res->num_rows == 0 )
{
  echo '<h1>' . $lang['no_rooms_defined'] . '</h1>';
}
else
{
  #This is where we start displaying stuff
  $num_car_columns = $res->num_rows;
  $colwidth_percentage = floor(100 / $num_car_columns);
  
  echo '<table cellspacing=0 border=1 width=100%>';
  # show current date at table top
  echo '<tr><th colspan=' . ($num_car_columns + 1) . '>' .
       timeString($am7, 11) .
       (date('Ymd', $am7) == date('Ymd') ? " ($lang[today])" : '') .
       "</th></tr>\n";
  echo "<tr><th width=1%>$lang[time]</th>";

  while ($row = $res->fetch_row())
  {
    // echo "<th align=top>$row[0] ($row[1])</th>";
    echo "<th style=\"white-space: nowrap\"
	      align=top width=$colwidth_percentage%>" .
	 "<span title=\"" .
	 $htmlEntit($row[0]) . ' (' .
	 $htmlEntit($row[2]) . ')">' .
	 $htmlEntit($row[0]) .
	 '</span></th>';
    // $rooms[] = $row[2];
    $rooms[] = $row[1];
  }
  
  echo "</tr>\n";
  
  # This is the main bit of the display
  # We loop through unixtime and then the rooms we just got
  
  for ( $t = $am7; $t < $pm7; $t += $resolution )
  {
    $nw = date('Y-m-d H:i',$t+$resolution);
    echo '<tr>';
    
    # Show the time linked to the URL for highlighting that time
    echo "<td class=\"red\"><a href=day.php$club_url$area_url$date_url&timetohighlight=$t>" . date('H:i', $t) . '</a></td>';
    
    # Loop through the list of rooms we have for this area
    #while ( list($key, $room) = each($rooms ) ) # no longer as of PHP 7.2
    foreach ( $rooms as $key => $room )
    {
      if ( isset($today[$room][$t][0]) )
      {
	$id    = $today[$room][$t][0];
	$color = $today[$room][$t][1];
	$descr = $today[$room][$t][2];
      }
      else
	unset($id);
      
      # $c is the colour of the cell that the browser sees. White normally, 
      # red if were hightlighting that line and a nice attractive green if the room is booked.
      # We tell if its booked by $id having something in it
      if ( isset($id) )
	$c = $color;
      else
      {
	if ( $t == check_arg('timetohighlight', '/^\d+$/') )
	  $c = 'red';
	else
	  $c = 'white';
      }
      
      echo "<td class=\"$c\">";
      
      #If the room isnt booked then allow it to be booked
      if ( ! isset($id) )
      {
	#$hour = date('H', $t); $minute  = date('i', $t);
	echo '<center>';
	print_free_url($room, $t, ETERNITY);
	echo "</center>\n";
      }
      else
      {
	if ( $descr != '' )
	{
	  # if it is booked then show 
	  echo "<a href=view_entry.php$url_args&id=$id>$descr&nbsp;</a>";
	}
	else
	  echo '&nbsp;';
      }
      
      echo "</td>\n";
    }
    
    echo "</tr>\n";
    
    reset($rooms);
  }
}
echo '</table>';


require 'trailer.inc.php'; 

?>

</BODY>
</HTML>
