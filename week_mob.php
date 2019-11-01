<?php

require 'include.inc.php';
require 'week_day.inc.php';

# helper constant expressing "some time after this day has passed"
define('ETERNITY', mktime(0, 0, 0, 1, 1, 2037));

# "local" helper functions
function print_booking_url($bookid, $owner, $descr) {
  global $url_args, $newid, $display_highlight_start;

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

# remember whether week table shall be displayed graphically
$week_gr = ( $viewphp == 'week_gr.php' );

#y? are year, month and day of lastweek
#t? are year, month and day of nextweek

$i  = mktime(0, 0, 0, $month, $day - 7, $year);
$yy = date('Y',$i);
$ym = date('m',$i);
$yd = date('d',$i);

$i  = mktime(0, 0, 0, $month, $day + 7, $year);
$ty = date('Y',$i);
$tm = date('m',$i);
$td = date('d',$i);

#Show Go to week before and after links
echo "<table width=100%><tr><td align=left>" .
     "<a href=$viewphp$club_url$area_url&year=$yy&month=$ym&day=$yd>" .
     "&lt;&lt; $lang[weekbefore]</a></td>\n" .
     "<td align=center><a href=$viewphp$club_url$area_url>" .
     "$lang[gotothisweek]</a></td>\n" .
     "<td align=right><a href=$viewphp$club_url$area_url&year=$ty&" .
     "month=$tm&day=$td>$lang[weekafter] &gt;&gt;</a></td></tr></table>";


#We want to build an array containing all the data we want to show
#and then spit it out. 

# determine borders for day display interval
$thisdate   =
$begindate  = mktime(0, 0, 0, $month, $day,     $year);
$enddate    = mktime(0, 0, 0, $month, $day + 7, $year);


# retrieve list of rooms in area
$res = db_query("SELECT id, room_name as name, description as descr, info_url
		   FROM ${club}_room
		  WHERE area_id=$area
		  ORDER BY display_order, room_name");
while ( $row = mysql_fetch_assoc($res) ) { $rooms[] = $row; }

# If there are none then show an error and don't bother doing anything
if ( count($rooms) == 0 )
{
  echo '<h1>' . $lang['no_rooms_defined'] . "</h1>\n";
  require 'trailer.inc.php'; 
  echo '</BODY></HTML>';
  exit_and_log();
}

# define names for booking processing states
define('CLOSED',   1);
define('PENDING',  2);
define('FINISHED', 3);
define('WAITING',  4);


# retrieve all bookings of this area's rooms within the given week
foreach ( array_keys($rooms) as $room_index ) {
  $thisroom  =& $rooms[$room_index];
  $thisstate =& $thisroom['proc_state'];
  $room_id   =& $thisroom['id'];
  
  $sql = "SELECT name, club,
		 ${club}_user.description as userdesc,
		 start_time, end_time,
		 ${club}_entry.description as entrydesc,
		 ${club}_entry.id
	    FROM ${club}_entry
	      LEFT JOIN ${club}_room
		     ON (room_id = ${club}_room.id)
	      LEFT JOIN ${club}_user
		     ON name = ${club}_user.id
	   WHERE room_id = $room_id
	     AND NOT (start_time >= $enddate OR end_time <= $begindate)
	     AND storno = 0
	   ORDER BY start_time";
  $thisroom['bookings_res'] = db_query($sql);

  # initialize room bookings' processing state
  # see whether there's booking waiting at all
  if ( $thisroom['cur_book']
	 = mysql_fetch_assoc($thisroom['bookings_res']) ) {
    $thisbooking =& $thisroom['cur_book'];
    
    # when does booking begin?
    if ( $thisbooking['start_time'] < $begindate ) {
      # booking has already started before
      $thisstate = PENDING;
    } else {
      # booking starts now or later
      $thisstate = WAITING;
    }
  } else {
    # no bookings at all
    $thisstate = FINISHED;
  }
}


# assemble week table
echo "<table border>\n";

# loop over days
for ( $daystart = $begindate;
      $daystart < $enddate;
      $daystart = $nextdaystart ) {
  # prepare loop step (beware of DST -- a day is not always 24 hours!)
  $nextdaystart = mktime(0, 0, 0, date('m', $daystart),
				  date('d', $daystart) + 1,
				  date('Y', $daystart));
  echo "<tr>\n";

  # date header column
  echo '<td class=';
  # weekends in different color
  $weekday = date('w', $daystart);
  if ( $weekday == 0 || $weekday == 6 )
    echo 'wvEndHdr';
  else
    echo 'wvHdr';
  echo '>' . timeString($daystart, 4) . "</td>\n";

  # time ruler column
  echo "<td><table border=0 cellpadding=0 cellspacing=0>\n";

  # loop over rooms
  foreach ( array_keys($rooms) as $room_index ) {
    $thisroom   =& $rooms[$room_index];
    $thisstate  =& $thisroom['proc_state'];
    if ( $thisstate != FINISHED ) {
      $thisbooking =& $thisroom['cur_book'];
      $thisbookid  =  $thisbooking['id'];
      $thisdescr   =  $thisbooking['entrydesc'];
      if ( $thisbooking['club'] == $club )
	$thisuser  =  $thisbooking['userdesc'];
      else
	$thisuser  =  getUserDescr($thisbooking['name'],
				   $thisbooking['club']) .
		      ' (' . strtoupper($thisbooking['club']) . ')';
    }
    
    echo '<tr>';

    # room name header column
    if ( $thisroom['info_url'] != '' )
      # room name with link to info page
      echo '<td nowrap style="text-align: center; white-space: nowrap">' .
	   '<a style="border-bottom: 1px dotted; font-weight: normal" ' .
	      'target=_new ' .
	      "onclick=\"return launchWindow('" .
		$thisroom['info_url'] . "')\" " .
	      'title="' .
	       $htmlEntit("$thisroom[name] ($thisroom[descr])") . '" ' .
	      'href="' .  $thisroom['info_url']  . '">' .
	       $htmlEntit($thisroom['name']) .
	   "</a>&nbsp;</td>\n";
    else
      # room name with title, w/o link
      echo '<td nowrap style="text-align: center; white-space: nowrap">' .
	   '<span style="border-bottom: 1px dotted" title="' .
	   $htmlEntit("$thisroom[name] ($thisroom[descr])") . '">' .
	   $htmlEntit($thisroom['name'])  .
	   "</span>&nbsp;</td>\n";

    echo '<td class=wv><code class=wv>';
    
    # open hyperlink at row beginning, depending on current state
    switch ( $thisstate ) {
      case FINISHED:
	print_free_url($thisroom['id'], $daystart, ETERNITY);
	break;

      case CLOSED:
	# assume subsequent waiting period, may be empty
      case WAITING:
	print_free_url($thisroom['id'], $daystart, $thisbooking['start_time']);
	break;
	
      case PENDING:
	print_booking_url($thisbookid, $thisuser, $thisdescr);
	break;
	
      default:
	trigger_error('Oops - this shouldn\'t happen!', E_USER_ERROR);
    }
    
    # booking data; loop over booking time cells
    $hourofday = 0;
    for ( $timecount =  $daystart;
	  $timecount <  $nextdaystart;
	  $timecount += $resolution ) {
      # treat each full hour specially, except the first
      if ( $timecount % 3600 == 0 && $timecount > $daystart ) {
        $hourofday++;
	
	if ( $hourofday == 2 || $hourofday == 3 ) {
	  # DST may inject time leaps, therefore resynchronize here
	  $timecount = mktime($hourofday, 0, 0,
			      date('m', $timecount),
			      date('d', $timecount),
			      date('Y', $timecount));
	}
      }

      # see what is to be done for room's booking list
      switch ( $thisstate ) {
	case CLOSED:
	  # see whether there's another booking waiting
	  if ( $thisroom['cur_book']
		 = mysql_fetch_assoc($thisroom['bookings_res']) ) {
	    $thisbooking =& $thisroom['cur_book'];
	    $thisbookid  =  $thisbooking['id'];
	    $thisdescr   =  $thisbooking['entrydesc'];
	    if ( $thisbooking['club'] == $club )
	      $thisuser  =  $thisbooking['userdesc'];
	    else
	      $thisuser  =  getUserDescr($thisbooking['name'],
					 $thisbooking['club']) .
			    ' (' . strtoupper($thisbooking['club']) . ')';
	    
	    # when does booking begin?
	    if ( $thisbooking['start_time'] <= $timecount ) {
	      echo '</a>';
	      print_booking_url($thisbookid, $thisuser, $thisdescr);

	      if ( $thisbooking['start_time'] == $timecount ) {
		# booking starts right now
		echo 'HIER WEITER';
		
		# when does booking end?
		if ( $thisbooking['end_time'] == $timecount + $resolution ) {
		  # booking ends after this cell
		  $thisstate = CLOSED;
		  echo ( $thisbookid == $newid ? $display_single_hl
					       : $display_single );
		} else {
		  # booking ends later
		  $thisstate = PENDING;
		  echo ( $thisbookid == $newid ? $display_start1_hl
					       : $display_start1 );
		}
	      } else {
		# booking has already started before
		# when does booking end?
		if ( $thisbooking['end_time'] == $timecount + $resolution ) {
		  # booking ends after this cell
		  $thisstate = CLOSED;
		  echo ( $thisbookid == $newid ? $display_end1_hl
					       : $display_end1 );
		} else {
		  # booking ends later
		  $thisstate = PENDING;
		  echo ( $thisbookid == $newid ? $display_start1_hl
					       : $display_start1 );
		}
		echo ( $thisbookid == $newid ? $display_booked1_hl
					     : $display_booked1 );
	      }
	    } else {
	      # booking starts later
	      echo '</a>';
	      print_free_url($thisroom['id'],
			     $timecount, $thisbooking['start_time']);
	      $thisstate = WAITING;
	      # does next booking start after this cell?
	      if ( $thisbooking['start_time'] == $timecount + $resolution ) {
		echo $display_empty1;
	      } else {
		echo $display_empty1;
	      }
	    }
	  } else {
	    # no more bookings
	    echo '</a>';
	    print_free_url($thisroom['id'], $timecount, ETERNITY);
	    $thisstate = FINISHED;
	    echo $display_empty1;
	  }
	  break;
	  
	case PENDING:
	  $thisbooking =& $thisroom['cur_book'];
	  # when does booking end?
	  if ( $thisbooking['end_time'] == $timecount + $resolution ) {
	    # booking ends after this cell
	    $thisstate = CLOSED;
	    echo ( $thisbookid == $newid ? $display_end1_hl
					 : $display_end1 );
	  } else {
	    # booking ends later
	    echo ( $thisbookid == $newid ? $display_booked1_hl
					 : $display_booked1 );
	  }
	  break;
	  
	case WAITING:
	  $thisbooking =& $thisroom['cur_book'];
	  # when does booking begin?
	  if ( $thisbooking['start_time'] == $timecount ) {
	    # booking starts right now
	    echo '</a>';
	    print_booking_url($thisbookid, $thisuser, $thisdescr);
	    
	    # when does booking end?
	    if ( $thisbooking['end_time'] == $timecount + $resolution ) {
	      # booking ends after this cell
	      $thisstate = CLOSED;
	      echo ( $thisbookid == $newid ? $display_single_hl
					   : $display_single );
	    } else {
	      # booking ends later
	      $thisstate = PENDING;
	      echo ( $thisbookid == $newid ? $display_start1_hl
					   : $display_start1 );
	    }
	  } elseif ( $thisbooking['start_time'] == $timecount + $resolution ) {
	    # booking starts in next cell; finish waiting state here
	    echo $display_empty1;
	  } else {
	    # booking starts later
	    echo $display_empty1;
	  }
	  break;
	  
	case FINISHED:
	  echo $display_empty1;
	  break;
	  
	default:
	  trigger_error('Oops - this shouldn\'t happen!', E_USER_ERROR);
      }
    } # end of time ruler loop
    # at row end, close pending hyperlink
    echo "</a></code></td></tr>\n";
  }

  echo "</table></td>\n";

  echo "</tr>\n";
}

echo "</table>\n";

require 'trailer.inc.php'; 

?>
</BODY>
</HTML>
