<?php

require_once 'include.inc.php';
require_once 'week_day.inc.php';

# helper constant expressing "some time after this day has passed"
define('ETERNITY', mktime(0, 0, 0, 1, 1, 2037));

# "local" helper functions
function print_booking_url($b) {
  global $club, $url_args, $newid, $display_highlight_start, $htmlEntit;

  if ( authCheckBookingReadDetails($b) ) {
    # assemble booking quickinfo text
    if ( $b['userclub'] == $club )
      $owner = $b['userdesc'];
    else
      $owner = "$b[userdesc] (" . mb_strtoupper($b['userclub']) . ')';
  
    if ( $descr = $b['entrydesc'] )
      $qInfo = "$owner: $descr";
    else
      $qInfo = $owner;

  }
  #else # detail view forbidden -> no quickinfo
  #  $qInfo = 'n/a';

  echo '<a' . ( $b['id'] == $newid ? $display_highlight_start : '' ) .
       " href=\"view_entry.php$url_args&id=$b[id]\" " .
       # quickinfo only if detail view allowed
       (isset($qInfo) ? 'title="' . $htmlEntit($qInfo) . '"' : '') .
       '>';
}

function print_free_url($roomid, $begintime, $endtime) {
  global $gl, $default_start_hour, $default_end_hour, $resolution;

  list($d, $m, $y) = explode(' ', date('d m Y', $begintime));
  
  $default_start = mktime($default_start_hour, 0, 0, $m, $d, $y);
  $default_end   = mktime($default_end_hour,   0, 0, $m, $d, $y);
  $start = max($begintime, min($default_start, $endtime   - $resolution));
  $end   = min($endtime,   max($default_end,   $begintime + $resolution));
  # If $end falls exactly on midnight, the day is not incremented.
  # This is considered so unlikely to happen in practice that there's
  # no need to handle this case here.
  
  echo "<a href=\"edit_entry.php$gl->url_args&room=$roomid" .
		 '&start=' . date('YmdHi', $start) .
		 '&end='   . date('YmdHi', $end) .
       "\" title=\"{$gl->lang['free_msg']}\">";
  # some color distinction would be nice here, indeed
  #echo '<font color=#ff00ff>';
}


# no longer here since this script is an include only
#getAuthorised();
#set_area_if_unset();
#set_date_if_unset();
#setCurrentViewtype();

# log which browser is being used (for text week table troubleshooting)
logmsg(inf, 1, "Browser type: $_SERVER[HTTP_USER_AGENT]");

# needed in displayCalendarViewHeader and later on
$newid = check_arg('newid', '/^\d+$/');

# retrieve list of rooms in area
$rooms = db_query("SELECT id, room_name as name, description as descr, info_url,
			  fg_color, bg_color, hover_color
		     FROM `room`
		    WHERE club    = '$club'
		      AND area_id = $area
		    ORDER BY display_order, room_name",
		  DB_RETURN_RESULT_AS_ARRAY);

# retrieve week table display properties for area
if ( $row = db_query("SELECT table_font_spacing, table_align
			FROM `area`
		       WHERE club = '$club'
			 AND id   = $area",
		     DB_RETURN_SINGLE_ROW_ASSOC) ) {
  $resnames_font_spacing = $row['table_font_spacing'];
  $resnames_alignment    = $row['table_align'];
}
switch ( $resnames_font_spacing ) {
  case 'm': $resnames_font_spec = 'white-space: pre;
				   font-family: monospace;'; break;
  case 'p':
  default:  $resnames_font_spec = 'white-space: nowrap;';
}
switch ( $resnames_alignment ) {
  case 'l': $resnames_align = 'left' ; break;
  case 'r': $resnames_align = 'right'; break;
  case 'c':
  default:  $resnames_align = 'center';
}

# for color display in the calendar header column, style specifications are
# necessary in the HTML head because the link pseudo classes (visited,
# hover, ...) cannot be specified inline
$cal_hdr_style = '';
if ( count($rooms) > 0 )
  foreach ( array_keys($rooms) as $room_index ) {
    $thisroom =& $rooms[$room_index];
  
    # general style for the resource name columns
    $cal_hdr_style .= "TD.room$room_index {\n"
		   .  "  text-align: $resnames_align;\n"
		   .  "  $resnames_font_spec\n";
  
    # color specifications per resource
    if ( $thisroom['fg_color'] != '' )
      $cal_hdr_style .= "             color: #$thisroom[fg_color];\n";
    if ( $thisroom['bg_color'] != '' )
      $cal_hdr_style .= "  background-color: #$thisroom[bg_color];\n";
  
    $cal_hdr_style .= "}\n";
  
    # font color for A element explicitly, too
    if ( $thisroom['fg_color'] != '' ) {
      $cal_hdr_style .= "A.room$room_index " .
			"{ color: #$thisroom[fg_color]; }\n";
  
      # font color for MouseOver
      # (if "normal color" for A element is set with class, this is apparently
      # necessary also if equal to the specification for without class)
      $cal_hdr_style .= "A:hover.room$room_index { color: " .
			($thisroom['hover_color'] != ''
			   ? $thisroom['hover_color']
			   : '#ff0000') . # red = default (see mrbs.css)
			"; }\n";
    }
  }


displayCalendarViewHeader(['additionalStyle' => $cal_hdr_style]);

# remember whether week table shall be displayed graphically
$week_gr = ( $gl->viewType == 'legacyWeekGr' );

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
     "<a href=calendar.php$club_url$area_url&year=$yy&month=$ym&day=$yd>" .
     "&lt;&lt; $lang[weekbefore]</a></td>\n" .
     "<td align=center><a href=calendar.php$club_url$area_url>" .
     "$lang[gotothisweek]</a></td>\n" .
     "<td align=right><a href=calendar.php$club_url$area_url&year=$ty&" .
     "month=$tm&day=$td>$lang[weekafter] &gt;&gt;</a></td></tr></table>";


#We want to build an array containing all the data we want to show
#and then spit it out. 

# determine borders for day display interval
$thisdate   =
$begindate  = mktime(0, 0, 0, $month, $day,     $year);
$enddate    = mktime(0, 0, 0, $month, $day + 7, $year);


# If there are no rooms then show an error and don't bother doing anything
if ( count($rooms) == 0 )
{
  echo '<h1>' . $lang['no_rooms_defined'] . "</h1>\n";
  require 'trailer.inc.php'; 
  echo '</BODY></HTML>';
  exit;
}

# define names for booking processing states
define('FINISHED',       1); # all bookings processed, no more ones pending
define('WAITING',        2); # further bookings pending, awaiting their start
define('PENDING',        3); # a booking is pending
define('CHARGING',       4); # a booking's charge time is pending
define('CLOSED',         5); # a booking has been closed immediately before;
			     # it has to be checked whether further bookings
			     # are pending, awaiting their start


# retrieve all bookings of this area's rooms within the given week
foreach ( array_keys($rooms) as $room_index ) {
  $thisroom  =& $rooms[$room_index];
  $thisstate =& $thisroom['proc_state'];
  $room_id   =& $thisroom['id'];
  
  $sql = "SELECT id,   start_time, trip_end, end_time,
		 name, userclub,
		 user_descr  as userdesc,
		 description as entrydesc,
		 create_by
	    FROM `entry_complete`
	   WHERE club    = '$club'
	     AND room_id = $room_id
	     AND NOT (start_time >= $enddate OR end_time <= $begindate)
	     AND storno  = 0
	   ORDER BY start_time";
  $thisroom['bookings_res'] = db_query($sql);

  # initialize room bookings' processing state
  # see whether there's booking waiting at all
  if ( $thisroom['cur_book']
	 = $thisroom['bookings_res']->fetch_assoc() ) {
    $thisbooking =& $thisroom['cur_book'];

    # this special action on an empty trip_end value
    # can be dropped as soon as no old bookings exist any longer
    if ( empty($thisbooking['trip_end']) )
      # no separate booking end time specified -> set to e-charging end time
      $thisbooking['trip_end'] = $thisbooking['end_time'];
    
    # when does booking start?
    if ( $thisbooking['start_time'] < $begindate )
      # booking has already started before
      if ( $thisbooking['trip_end'] <= $begindate )
	$thisstate = CHARGING; # booking's charge time is pending
      else
	$thisstate = PENDING;  # booking's trip time is pending
    else # booking starts now or later
      $thisstate = WAITING;
  } else # no bookings at all
    $thisstate = FINISHED;
}


# prepare text or graphics display, respectively;
# suffixes for othor colors:
#   ..._hl = highlight (to mark new booking)
#   ..._ct = charge time
if ( $week_gr ) {
  # display elements for graphical view
  $display_hourspace           = '<img src="img/h.gif">';
  $display_hourspace_booked    = '<img src="img/hb.gif">';
  $display_hourspace_booked_hl = '<img src="img/hh.gif">';
  $display_hourspace_booked_ct = '<img src="img/hc.gif">';
  $display_empty1              = '<img src="img/e.gif">';
  $display_start1              = '<img src="img/start1.gif">';
  $display_start1_hl           = '<img src="img/start1h.gif">';
  $display_booked1             = '<img src="img/b.gif">';
  $display_booked1_hl          = '<img src="img/bh.gif">';
  $display_booked1_ct          = '<img src="img/bc.gif">';
  $display_end1                = '<img src="img/end1.gif">';
  $display_end1_hl             = '<img src="img/end1h.gif">';
  $display_end1_ct             = '<img src="img/end1c.gif">';
  $display_single              = '<img src="img/single.gif">';
  $display_single_hl           = '<img src="img/singleh.gif">';
  $display_highlight_start     = '';
  #$display_highlight_end       = '';
  $display_charge_start        = '';
  $display_charge_end          = '';
  $display_dst_change_offset   = "<img src=\"img/1hourgap$resolution.gif\">";
} else {
  # display elements for text view
  $display_hourspace           =
  $display_hourspace_booked    =
  $display_hourspace_booked_hl =
  $display_hourspace_booked_ct = '&nbsp;';
  $display_empty1              = '-';
  $display_start1              =
  $display_start1_hl           = '[';
  $display_booked1             =
  $display_booked1_hl          =
  $display_booked1_ct          = 'x';
  $display_end1                =
  $display_end1_hl             =
  $display_end1_ct             = ']';
  $display_single              =
  $display_single_hl           = 'X';
  $display_highlight_start     = ' class="newbooking"';
  #$display_highlight_end       = '';
  $display_charge_start        = '<span style="color: #ff8000;">';
  $display_charge_end          = '</span>';
  $display_dst_change_offset   = str_repeat('&nbsp;', 3600 / $resolution + 1);
}

# determine whether DST end happens in the displayed period
$isDstEndInPeriod = ( $enddate - $begindate > 7 * 86400 );

# assemble week table
echo "<tt><table border>\n";

# loop over days
for ( $daystart = $begindate;
      $daystart < $enddate;
      $daystart = $nextdaystart ) {
  # prepare loop step (beware of DST -- a day is not always 24 hours!)
  $nextdaystart = mktime(0, 0, 0, date('m', $daystart),
				  date('d', $daystart) + 1,
				  date('Y', $daystart));
  # prepare for DST shift
  if ( ($dayDuration = $nextdaystart - $daystart) < 86400 ) {
    $dstSuffix = 'dststart';    # day shorther than 24 hours -> DST start
    $dst_change_offset_today = $display_dst_change_offset;
  } elseif ( $dayDuration > 86400 ) { # day longer than 24 hours -> DST end
    $dstSuffix = 'dstend';
    $dst_change_offset_today = '';
  } else {                      # day 24 hours long -> normal
    $dstSuffix = '';
    if ( $isDstEndInPeriod )
      $dst_change_offset_today = $display_dst_change_offset;
    else
      $dst_change_offset_today = '';
  }
  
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

  # hour numbering row
  echo '<tr><td></td>'; # room name column is empty here
  if ( $week_gr ) {
    echo "<td>$dst_change_offset_today" .
	 "<img src=\"img/timerow$resolution$dstSuffix.gif\"></td>\n";
  } else {
  #  echo '<td><font size=1><code>';
    echo "<td class=wv><code class=wv>$dst_change_offset_today";

  #  echo '<td style="font-size: 7pt"><code>';
  #  $hourspaces      = str_repeat('&nbsp;', 3600 / $resolution - 1);
  #  $hourspaces_last = str_repeat('&nbsp;', 3600 / $resolution - 2);
    if ( $resolution == 3600 ) { # booking grid = 1 hour
      # to little space for enumerating every hour, thus only every 2nd one
      if     ( $dayDuration < 86400 ) { # DST start day
	# do not mention dropped 3rd hour;
        # display 4th hour as wider gap to 04 label
	echo '00&nbsp;&nbsp;&nbsp;&nbsp;';
	$hourcountStart = 4;
      }
      elseif ( $dayDuration > 86400 ) { # DST end day
	# display double 3rd hour as wider gap to 04 label
	echo '00&nbsp;&nbsp;02&nbsp;&nbsp;&nbsp;&nbsp;';
	$hourcountStart = 4;
      }
      else # normal 24 hours day
	$hourcountStart = 0;

      for ( $hourcount = $hourcountStart; $hourcount < 22; $hourcount += 2 )
	echo sprintf("%02d&nbsp;&nbsp;", $hourcount);
      echo '22&nbsp;';
      
    } else { # $resolution != 3600
      # enough space for enumerating every hour with 2 digits
      $hourspaces_last = str_repeat('_', 3600 / $resolution - 2);
      $hourspaces      = "{$hourspaces_last}&nbsp;"; 
      for ( $hourcount = 0; $hourcount < 23; $hourcount++ ) {
	if     ( $dayDuration < 86400 && $hourcount == 2 ) # DST start time leap
	  $hourcount++; # 2:00 AM = 3:00 AM
	elseif ( $dayDuration > 86400 && $hourcount == 3
				      && ! isset($dstSkipBackDone) ) {
	  # DST end time leap
	  $hourcount--;            # at 3:00 AM back to 2:00 AM
	  $dstSkipBackDone = true; # do not repeat backward time leap
	}
	echo sprintf("%02d$hourspaces", $hourcount);
      }
      # 11:00 PM without trailing inter-hour space
      echo sprintf("%02d$hourspaces_last", $hourcount);
    }
    echo '</code></td>';
  }
  echo "</tr>\n";

  # loop over rooms
  foreach ( array_keys($rooms) as $room_index ) {
    $thisroom   =& $rooms[$room_index];
    $thisstate  =& $thisroom['proc_state'];
    if ( $thisstate != FINISHED ) {
      # bookings are still pending and/or waiting ->
      # retrieve pending or subsequent waiting booking
      # to initialize processing for this room, this day
      $thisbooking =& $thisroom['cur_book'];
      $thisbookid  =  $thisbooking['id'];
    }
    
    echo '<tr class=weekrow>';

    # room name header column
    $roomNameForHtml = $htmlEntit($thisroom['name']);
    echo "<td nowrap class=room$room_index>";
    if ( $thisroom['info_url'] != '' ) {
      # room name with link to info page
      $infoUrlForHtml = $htmlEntit($thisroom['info_url']);
      echo "<a class=room$room_index" .
	     ' style="border-bottom: 1px dotted; font-weight: normal" ' .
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

    echo "<td class=wv><code class=wv>$dst_change_offset_today";
    
    # open hyperlink at row beginning, depending on current state
    switch ( $thisstate ) {
      case FINISHED: # no more bookings -> whole day is free time
	print_free_url($thisroom['id'], $daystart, ETERNITY);
	break;

      case CLOSED:
	# nothing to do; closed booking handling will decide
	# whether booking or free time starts here
	break;
	
      case WAITING:
	if ( $thisbooking['start_time'] > $daystart )
	  # next booking starts later, day starts with free time
	  print_free_url($thisroom['id'],
			 $daystart, $thisbooking['start_time']);
	break;
	
      case PENDING:
	print_booking_url($thisbooking);
	break;
	
      case CHARGING:
	print_booking_url($thisbooking);
	echo $display_charge_start;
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
	
	# precede with a space
	switch ( $thisstate ) {
	  case PENDING:
	    echo ( $thisbookid == $newid ? $display_hourspace_booked_hl
					 : $display_hourspace_booked );
	    break;
	  case CHARGING:
	    echo $display_hourspace_booked_ct;
	    break;
	  default:
	    echo $display_hourspace;
	}

#       old DST time leap handling
#       (made trouble, though, since the missing/injected hour was not
#       visible explicitly in the calendar)
#	if ( $hourofday == 2 || $hourofday == 3 ) {
#	  # DST may inject time leaps, therefore resynchronize here
#	  $timecount = mktime($hourofday, 0, 0,
#			      date('m', $timecount),
#			      date('d', $timecount),
#			      date('Y', $timecount));
#	}
      } # if <full hour starts here>

      # see what is to be done for room's booking list
      switch ( $thisstate ) {
	case CLOSED:
	  # see whether there's another booking waiting
	  if ( $thisroom['cur_book']
		 = $thisroom['bookings_res']->fetch_assoc() ) {
	    $thisbooking =& $thisroom['cur_book'];
	    $thisbookid  =  $thisbooking['id'];
            # this special action on an empty trip_end value
            # can be dropped as soon as no old bookings exist any longer
	    if ( empty($thisbooking['trip_end']) )
              # no separate booking end time specified ->
              # set to e-charging end time
	      $thisbooking['trip_end'] = $thisbooking['end_time'];
	    
	    # when does booking start?
	    if ( $thisbooking['start_time'] <= $timecount ) {
	      # booking starts right now -> open hyperlink
	      print_booking_url($thisbooking);

	      # when does booking end?
	      if ( $thisbooking['end_time'] <= $timecount + $resolution ) {
		# booking ends after this cell -> display single cell marker
		echo ( $thisbookid == $newid ? $display_single_hl
					     : $display_single );
		echo '</a>'; # close booking hyperlink
		$thisstate = CLOSED;
	      } else {
		# booking ends later
		echo ( $thisbookid == $newid ? $display_start1_hl
					     : $display_start1 );
		$thisstate = PENDING;
	      }
	    } else {
	      # booking starts later -> start free time now
	      print_free_url($thisroom['id'],
			     $timecount, $thisbooking['start_time']);
	      echo $display_empty1;
	      $thisstate = WAITING;
	    }
	  } else {
	    # no more bookings
	    print_free_url($thisroom['id'], $timecount, ETERNITY);
	    echo $display_empty1;
	    $thisstate = FINISHED;
	  }
	  break;
	  
	case PENDING:
	  $thisbooking =& $thisroom['cur_book'];
	  if ( $thisbooking['trip_end'] <= $timecount ) {
	    # charge time starts now
	    echo $display_charge_start;
	    $thisstate = CHARGING;
	  }

	  # when does booking end?
	  if ( $thisbooking['end_time'] <= $timecount + $resolution ) {
	    # booking ends after this cell -> display appropriate ending
	    if     ( $thisstate  == CHARGING )  echo $display_end1_ct
						   . $display_charge_end;
	    elseif ( $thisbookid == $newid   )  echo $display_end1_hl;
	    else                                echo $display_end1;
	    echo '</a>'; # close booking hyperlink
	    $thisstate = CLOSED;

	  } else # booking ends later
	    if     ( $thisstate  == CHARGING )  echo $display_booked1_ct;
	    elseif ( $thisbookid == $newid   )  echo $display_booked1_hl;
	    else                                echo $display_booked1;
	  break;
	  
	case CHARGING:
	  $thisbooking =& $thisroom['cur_book'];
	  # when does booking end?
	  if ( $thisbooking['end_time'] <= $timecount + $resolution ) {
	    # booking ends after this cell;
	    # display charge time ending and close booking hyperlink
	    echo "$display_end1_ct$display_charge_end</a>"; 
	    $thisstate = CLOSED;

	  } else # booking ends later
	    echo $display_booked1_ct;
	  break;
	  
	case WAITING:
	  $thisbooking =& $thisroom['cur_book'];
	  # when does booking start?
	  if ( $thisbooking['start_time'] <= $timecount ) {
	    # booking starts right now
	    # terminate preceding free time hyperlink - unless booking
	    # starts the day, in which case there is no preceding free time
	    if ( $timecount > $daystart ) echo '</a>';

	    print_booking_url($thisbooking);
	    
	    # when does booking end?
	    if ( $thisbooking['end_time'] <= $timecount + $resolution ) {
	      # booking ends after this cell
	      echo ( $thisbookid == $newid ? $display_single_hl
					   : $display_single );
	      # close booking hyperlink
	      echo '</a>';
	      $thisstate = CLOSED;

	    } else {
	      # booking ends later
	      echo ( $thisbookid == $newid ? $display_start1_hl
					   : $display_start1 );
	      $thisstate = PENDING;
	    }

	  } else # booking starts later
	    echo $display_empty1;
	  break;
	  
	case FINISHED:
	  echo $display_empty1;
	  break;
	  
	default:
	  trigger_error('Oops - this shouldn\'t happen!', E_USER_ERROR);
      }
    } # time ruler loop

    # at row end, close pending hyperlink if necessary
    switch ( $thisstate ) {
      case WAITING:
      case PENDING:
      case FINISHED:
	echo '</a>';
	break;
      case CHARGING:
	echo "$display_charge_end</a>";
	break;
      # CLOSED is the only state without pending hyperlink
    }
    # terminate room's day row
    echo "</code></td></tr>\n";
  } # loop over rooms

  echo "</table></td>\n";

  echo "</tr>\n";
} # loop over days

echo "</table></tt>\n";

require 'trailer.inc.php';

?>
</BODY>
</HTML>
