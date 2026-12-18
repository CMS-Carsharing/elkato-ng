<?php

#
# experimental and unfinished day calendar view for mobile devices
#

require 'include.inc.php';
require 'week_day.inc.php';

# helper constant expressing "some time after this day has passed"
define('ETERNITY', mktime(0, 0, 0, 1, 1, 2037));

# "local" helper functions
function print_booking_url($bookid, $owner, $descr) {
  global $url_args, $newid, $display_highlight_start, $htmlEntit;

  if ( $descr )   $message = "$owner: $descr";
  else            $message = "$owner";

  echo '<a' . ( $bookid == $newid ? $display_highlight_start : '' ) .
       " href=\"view_entry.php$url_args&id=$bookid\" " .
       'title="' . $htmlEntit($message) . '">';
}

function print_free_url($roomid, $begintime, $endtime) {
  global $club_url, $lang, $default_start_hour, $default_end_hour, $resolution;

  $d = date('d', $begintime);
  $m = date('m', $begintime);
  $y = date('Y', $begintime);
  
  $default_start = mktime($default_start_hour, 0, 0, $m, $d, $y);
  $default_end   = mktime($default_end_hour,   0, 0, $m, $d, $y);
  $start = max($begintime, min($default_start, $endtime   - $resolution));
  $end   = min($endtime,   max($default_end,   $begintime + $resolution));
  # If $end falls exactly on midnight, the day is not incremented.
  # This is considered so unlikely to happen in practice that there's
  # no need to handle this case here.
  
  echo "<a href=\"edit_entry.php$club_url&room=$roomid" .
       '&sh='  . date('H', $start) .
       '&eh='  . date('H', $end) .
       '&smi=' . date('i', $start) .
       '&emi=' . date('i', $end) .
       "&sy=$y&smo=$m&sd=$d&ey=$y&emo=$m&ed=$d\"" .
       ' title="' . $lang['free_msg'] . '">';
  # some color distinction would be nice here, indeed
  #echo '<font color=#ff00ff>';
}


getAuthorised();

set_area_if_unset();
set_date_if_unset();

# log which browser is being used (for text week table troubleshooting)
logmsg(inf, 1, "Browser type: $_SERVER[HTTP_USER_AGENT]");

# needed in displayCalendarViewHeader and later on
$newid = check_arg('newid', '/^\d+$/');

setCurrentViewtype();
displayCalendarViewHeader();

#y? are year, month and day of lastday
#t? are year, month and day of nextday

$i  = mktime(0, 0, 0, $month, $day - 1, $year);
$yy = date('Y',$i);
$ym = date('m',$i);
$yd = date('d',$i);

$i  = mktime(0, 0, 0, $month, $day + 1, $year);
$ty = date('Y',$i);
$tm = date('m',$i);
$td = date('d',$i);

#Show Go to day before and after links
echo "<table width=100%><tr><td align=left>" .
     "<a href=calendar.php$club_url$area_url&year=$yy&month=$ym&day=$yd>" .
     "&lt;&lt; $lang[daybefore]</a></td>\n" .
     "<td align=center><a href=calendar.php$club_url$area_url>" .
     "$lang[gototoday]</a></td>\n" .
     "<td align=right><a href=calendar.php$club_url$area_url&year=$ty&" .
     "month=$tm&day=$td>$lang[dayafter] &gt;&gt;</a></td></tr></table>";


#We want to build an array containing all the data we want to show
#and then spit it out. 

# determine borders for day display interval
$thisdate   =
$begindate  = mktime(0, 0, 0, $month, $day,     $year);
$enddate    = mktime(0, 0, 0, $month, $day + 1, $year);


# retrieve list of rooms in area
$rooms = db_query("SELECT id, room_name as name, description as descr, info_url,
			  fg_color, bg_color, hover_color
		     FROM `room`
		    WHERE club    = '$club'
		      AND area_id = $area
		    ORDER BY display_order, room_name",
		  DB_RETURN_RESULT_AS_ARRAY);

# If there are none then show an error and don't bother doing anything
if ( count($rooms) == 0 )
{
  echo '<h1>' . $lang['no_rooms_defined'] . "</h1>\n";
  require 'trailer.inc.php'; 
  echo '</BODY></HTML>';
  exit;
}

# define names for booking processing states
define('CLOSED',   1);
define('PENDING',  2);
define('FINISHED', 3);
define('WAITING',  4);


# assemble day table
echo "<table border>\n";

# header row
?>
  <tr>
    <th style="background-color: #ffffed;
	       color:            black">
      <?= timeString($thisdate, 7) ?>
    </th>
    <th style="background-color: #ffffed;
	       color:            green">
      frei
    </th>
    <th style="background-color: #ffffed;
	       color:            red">
      belegt
    </th>
  </tr>
<?php

# loop over rooms
foreach ( array_keys($rooms) as $room_index ) {
  $thisroom  =& $rooms[$room_index];
  $thisstate =& $thisroom['proc_state'];
  $room_id   =& $thisroom['id'];
  
  echo '<tr>'; # open table row for room

  # room name header column
  $roomNameForHtml = $htmlEntit($thisroom['name']);
  echo '<td nowrap style="text-align: center; white-space: nowrap">';
  if ( $thisroom['info_url'] != '' ) {
    # room name with link to info page
    $infoUrlForHtml = $htmlEntit($thisroom['info_url']);
    echo '<a style="border-bottom: 1px dotted; font-weight: normal" ' .
	    'target=_new ' .
	    "onclick=\"return launchWindow('$infoUrlForHtml')\" " .
	    "title=\"$roomNameForHtml (" .
	     $htmlEntit($thisroom['descr']) . ')" ' .
	    "href=\"$infoUrlForHtml\">" .
	     $roomNameForHtml  .
	 '</a>';
  }
  else
    # room name with title, w/o link
    echo '<span style="border-bottom: 1px dotted" title="' .
	 "$roomNameForHtml (" . $htmlEntit($thisroom['descr']) . ')">' .
	 "$roomNameForHtml</span>";
  echo "&nbsp;</td>\n";

  # retrieve all bookings of this room within the given day
  $sql = "SELECT e.name, e.userclub,
		 u.description as userdesc,
		 e.start_time, e.end_time,
		 e.description as entrydesc,
		 e.id
	    FROM      `entry` as e
	    LEFT JOIN `room`  as r ON e.club     = r.club AND
				      e.room_id  = r.id
	    LEFT JOIN `user`  as u ON e.userclub = u.club AND
				      e.name     = u.id
	   WHERE e.club       = '$club'
	     AND e.room_id    = $room_id
	     AND e.start_time < $enddate AND e.end_time > $begindate
	     AND e.storno     = 0
	   ORDER BY e.start_time";
  $thisroom['bookings_res'] = db_query($sql);

  # booking data; loop over bookings and keep track of elapsed time
  $free_col_html     =
  $booked_col_html   = '';
  $curr_time         = $thisdate;
  while ( $booking = $thisroom['bookings_res']->fetch_assoc() ) {
    if ( $free_col_html != '' ) { # separate booking lines except the first
      $free_col_html   .= '<br>';
      $booked_col_html .= '<br>';
    }

    if ( $curr_time < $booking['start_time'] ) # free time before this booking
      $free_col_html .= timeString($curr_time, 8) . '&ndash;' .
			timeString($booking['start_time'], 8);
    else                                    # no free time before this booking
      $free_col_html .= '&nbsp;';
    
    if ( $booking['start_time'] < $begindate ) # booking starts before today
      $booked_col_html .= '<em>00:00</em>';
    else                                       # booking starts today
      $booked_col_html .= timeString($booking['start_time'], 8);
    $booked_col_html .= '&ndash;';
    if ( $booking['end_time'] > $enddate )     # booking ends after today
      $booked_col_html .= '<em>24:00</em>';
    else                                       # booking ends today
      $booked_col_html .= timeString($booking['end_time'],   8);
      
    # keep track of elapsed time
    $curr_time = $booking['end_time'];
  } # loop over bookings

  # see whether day ends with free time
  if ( $curr_time < $enddate ) {
    # add trailing free time row
    if ( $free_col_html != '' ) { # separate booking lines except the first
      $free_col_html   .= '<br>';
      $booked_col_html .= '<br>';
    }
    
    $free_col_html   .= timeString($curr_time, 8) . '&ndash;24:00';
    $booked_col_html .= '&nbsp;';
  }

  # flush free and booked table cells
  ?>
    <td><?= $free_col_html ?></td>
    <td><?= $booked_col_html ?></td>
  <?php
  
  echo "</tr>\n"; # close table row for room
} # loop over rooms

echo "</table>\n";

require 'trailer.inc.php'; 
?>

</BODY>
</HTML>
