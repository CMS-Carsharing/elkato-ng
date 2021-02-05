<?php

require 'include.inc.php';
require 'week_day.inc.php';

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
      $owner = "$b[userdesc] (" . strtoupper($b['userclub']) . ')';
  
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


getAuthorised();

set_area_if_unset();
set_date_if_unset();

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
      $cal_hdr_style .= "  background-color: #$thisroom[bg_color] !important;\n";
  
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


setCurrentViewtype();


#
# prepare simplified page header for mobile view
#
ob_start();
?>
  <div class="mobilePageHead mobileOnly">
    <!-- invisible left-side dropdown menu button spacer -->
    <div style="font-size: 1.7rem;
                line-height: 1.2;
                color: transparent">&#x2630;</div>
    <div style="flex-grow: 1; text-align: center"><?= $club_name ?></div>
    <div class=dropdownMenuButton>
      <!-- the dropdown menu button -->
      <div style="font-size: 1.7rem; line-height: 1.2"
           onClick="openDropdownMenu('mainMenu')">&#x2630;</div>
      <!-- wrapper for menu and page-covering curtain -->
      <div id=mainMenuWrapper>
        <!-- a "curtain" covering the page underneath the open header menu -->
        <div class=dropdownMenuCurtain
             onClick="closeDropdownMenu('mainMenu')"></div>
        <!-- the dropdown menu -->
        <div class=dropdownMenu>
          <FORM onSubmit="closeDropdownMenu('mainMenu')"
                ACTION="<?= $viewphp ?>" METHOD=GET>
            <?= "$club_input$area_input" ?>
            <?php genDateSelector('', $day, $month, $year); ?>
            <INPUT TYPE=SUBMIT VALUE="<?= $lang['goto'] ?>">
          </FORM>
          <?php
            # choice list for extenal access partners
            if ( ! empty($extAccess->clubs) ) {
              ?>
                <?= $lang['ext_access'] ?><br>
                <form action="<?= $viewphp ?>">
                  <select name="club"
                          onchange="closeDropdownMenu('mainMenu');
                                    this.form.submit()">
                    <optgroup label="<?= empty($extAccess->self_label)
                                         ? $lang['own_club']
                                         : $extAccess->self_label ?>">
                      <option value="<?= $userclub ?>"><?= $extAccess->self ?>
                      </option>
                    </optgroup>	    
                    <optgroup label="<?= $lang['other_clubs'] ?>">
                      <?php
                        foreach ( $extAccess->clubs as $clubTag => $clubLabel )
                          echo "<option value=$clubTag" .
                                        ( $club == $clubTag
                                            ? ' selected' : '' ) .
                                        ">$clubLabel</option>\n";
                      ?>
                    </optgroup>	    
                  </select>
                  <input type=hidden name=userclub value="<?= $userclub ?>">
                  <?= $date_input ?>
                </form>
              <?php
            }
  
            # show all avaliable areas, if more than one exist
            $sql = "SELECT id, area_name, display_order FROM `area`
                     WHERE club          = '$club'
                       AND display_order < 90
                     ORDER BY display_order";
            $res     = db_query($sql);
            $rowsAll = $res->fetch_all(MYSQLI_ASSOC);
            if ( count($rowsAll) > 1 ) {
              ?>
                <?= $lang['areas'] ?><br>
                <form action="<?= $viewphp ?>">
                  <?= "$club_input$date_input" ?>
                  <select name="area"
                          onchange="closeDropdownMenu('mainMenu');
                                    this.form.submit()">
                    <?php
                      foreach ( $rowsAll as $row )
                        echo "<option value=$row[id]" .
                                      ( $row['id'] == $area ? ' selected'
                                                            : '' ) .
                                      '>' . $htmlEntit($row['area_name']) .
                             "</option>\n";
                    ?>
                  </select>
                </form>
              <?php
            }
          ?>
          <p>
            <A onClick="closeDropdownMenu('mainMenu')"
               HREF="search.php<?= $url_args ?>&sel_owner=<?= $user ?>&sel_room=all&s_from=0&s_to=0&e_from_day=<?= date('d') ?>&e_from_month=<?= date('m') ?>&e_from_year=<?= date('Y') ?>&e_from=1&e_to=0&search_descr=&active=on&sel_booker=all&d_from=0&d_to=0&order1=name&order2=start_time&order3=room_name"><?= $lang['mybookings'] ?></A>
          </p>
          <FORM onSubmit="closeDropdownMenu('mainMenu')"
                METHOD=GET ACTION="search.php" style="margin-bottom:0pt">
            <?= $std_input ?>
            <?= $lang['search'] ?>: 
            <INPUT TYPE=TEXT NAME=search_str VALUE="<?= $search_str ?>" SIZE=10>
            <INPUT TYPE=SUBMIT VALUE="<?= $lang['search_go'] ?>">
          </FORM>
          <p>
            <A onClick="closeDropdownMenu('mainMenu')"
               HREF="advanced_search.php<?= $url_args ?>"><!--
               --><?= $lang['adv_search'] ?></A>
          </p>
          <p>
            <A onClick="closeDropdownMenu('mainMenu')"
               HREF="admin_index.php<?= $url_args ?>"
             ><?= $lang[authGetUserLevel() >= USER_LEVEL_ADMIN
                    ? 'admin' : 'settings']?></A>
          </p>
          <p>
            <A onClick="closeDropdownMenu('mainMenu')"
               HREF="help.php<?= $url_args ?>"><?= $lang['help'] ?></A>
          </p>
          <?php
            if ( basename($SCRIPT_NAME) != 'logout.php' ) {
              ?>
                <p>
                  <A onClick="closeDropdownMenu('mainMenu')"
                     HREF="logout.php<?= $url_args ?>&do_logout=0"><!--
                    --><?= $lang['logout'] ?></A>
                </p>
              <?php
            }
          ?>
        </div>
      </div>
    </div>
  </div>
<?php
# save header HTML code in variable
$mobilePageHeadHTML = ob_get_contents();
ob_end_clean();


$mobileCSS =
  # CSS bits for week view: (1) colors for calendar header column
  "$cal_hdr_style\n" .
  # (2) definitions for scrolling calendar table
  'tr.toprow td     { border-top: 1px solid black; }
    
   .tableFixHead th { background-color: #ffffed; }
   
   .tableFixHead td, .tableFixHead th {
     padding:  0;
     border:   0;
   }
     
   div.tableFixHead table {
     /* with "collapse", the left border of the header column scrolls away;
        "separate" is needed to prevent this
       border-collapse: collapse; */
     /* this avoids the little gaps between all table cells when "separate"
        is in effect */
     border-spacing: 0;
     /* cellpadding: 0pt;   that\'s HTML, not CSS */
     padding:        0px;
     border:         1px solid black
   }

   div.tableFixHead table td:first-of-type {
     /* left border of the table as a whole; defined as border of the leftmost
        column so that it does not scroll away */
     /* border-left:   1px solid black; */
     /* border-right:  5px solid yellow; */
     background-clip: padding-box;
   }

   .calDayHdrRow td, .cal1stDayHdrRow td {
     border-top:      1px solid black;
     background-clip: padding-box;
   }

   /* cancel top border for topmost date header row,
      since the table as a whole already has a border */
   .cal1stDayHdrRow td {
     border-top:      none;
   }
     
   /* date header cells for weekdays and weekend days:
      always bold in mobile-friendly calendar table */
   .wvHdr, .wvEndHdr {
     font-weight:      bold;
   }

   .mobileOnly  { display: none; }
     
   @media only screen and (max-width: 850px) {
     html {
       /* necessary for sub-elements to be able to have a percentage height
          relative to the browser window */
       height: 100%;
     }
  
     body {
       /* necessary for sub-elements to be able to have a percentage height
          relative to the browser window */

       height: 100%; /* margin-less page */
       margin: 0pt;

       /* if a page margin is desired, its double width must be subtracted
        * from the total size to prevent page scrollbars; however,
        * IE apparently does not support such calculations and thus falls back
        * to the margin-less setting above - hmm, okay */
       /* --margin: 8px; */ /* with margin */
       --margin: 0px;       /* w/o margin; flex layout breaks if "px" missing */
       --size:   calc(100% - 2 * var(--margin));
       margin:   var(--margin);
       width:    var(--size);
       height:   var(--size);
     }
  
     /* vertical flex layout for the whole page, with the calendar table
        als the only element with variable height */
     #whole_page {
       height: 100%;
       display: flex;
       flex-direction: column;
     }

     .mobileHidden  { display: none;    }
     .mobileOnly    { display: initial; }

     div.tableFixHead {
       overflow:   auto; /* scollbars as needed */
       flex-grow:  1;
       width:      100%;
       border:     0; /* page-filling mobile layout w/o whole border */
       border-top: 1px solid black
       /*
       --margin: 0;
       --size:   calc(100% - 2 * var(--margin));
       width:    var(--size);
       margin:   var(--margin);
       */
     }
     
     div.tableFixHead table {
       border: none;
     }

     .tableFixHead td.cal1strow, .tableFixHead  th.cal1strow {
       position: sticky;
       left:     0;
       z-index:  1;
       padding:  0px 1px;
       width:    35px;
     }
     
     .cal1strow div {
       width:   35px;
     }
     
     .tableFixHead td.cal2ndrow, .tableFixHead  th.cal2ndrow { 
       position:         sticky;
       /* left:          35px; */  /* with date header column */
       left:             0;        /* without date header column */
       z-index:          1;
       background-color: #ffffed;
       }
     .tableFixHead th {
       position:         sticky;
       top:              0;
       background-color: #ffffed;
       z-index:          2
     }
     .tableFixHead th.first, .tableFixHead th.second {
       z-index: 3
     }

     .mobilePageHead {
       display:          flex;
       flex-direction:   row;
       /* border:           3px solid #5B69A6; */
       border:           0;
       color:            #5B69A6;
       background-color: #C0E0FF;
       font-weight:      bold;
       font-size:        calc(1em + 0.5vw);
       line-height:      1;
       align-items:      center;
       /* min-height:    2rem; */ /* perhaps for (mobile) Safari? */
       padding:          0.2rem 0;
       flex-shrink:      0;  /* necessary for Safari - ?!? */
     }
     .mobilePageHead > * {
       /* border: 1px solid red; */ /* for testing only */
       padding: 0 2mm;
     }

     .dropdownMenuCurtain {
       display:  none;  /* Hidden by default */
       position: fixed; /* Stay in place */
       z-index:  2;     /* Sit on top */
       left:     0;
       top:      0;
       width:    100%;  /* Full width  */
       height:   100%;  /* Full height */
       background-color: white;                 /* fallback color */
       background-color: rgba(255,255,255,0.5); /* white w/ opacity */
       cursor:   default;
     }

     .dropdownMenuButton {
       position: relative;
       display:  inline-block;
       cursor:   pointer;
     }
     
     .dropdownMenu {
       display:          none;
       position:         absolute;
       right:            0px;
       background-color: #C0E0FF;
       /* min-width:        160px; */
       max-width:        80vw;
       max-height:       80vh;
       overflow:         auto; /* scollbars as needed */
       box-shadow:       -8px 8px 5px 0 rgba(0,0,0,0.2);
       padding:          12px;
       z-index:          2;
       font-size:        15px;
       white-space:      nowrap;
       cursor:           default;
     }

     /* to make menu and covering curtain appear by assigning class
        dropdownMenuWrapperVisible to the surrounding div */
     .dropdownMenuWrapperVisible .dropdownMenu,
     .dropdownMenuWrapperVisible .dropdownMenuCurtain {
       display: block;
     }


     /* not needed if menu is opened by click/JavaScript
     .dropdownMenuButton:hover .dropdownMenu {
       display: block;
     }
     
     .dropdownMenuButton:hover {
       background-color: grey;
     }
     */

     .bookMessage { /* less surrounding space for booking result message */
       margin: 5pt 0 2pt 0;
     }
     
     .bookMessage img { /* left margin for info icon */
       margin-left: 0.5em;
     }
   }'; # $mobileCSS

$mobileJS =
  'function openDropdownMenu(menuName) {
     document.getElementById(menuName + "Wrapper")
         .classList.add("dropdownMenuWrapperVisible");
   }
   function closeDropdownMenu(menuName) {
     document.getElementById(menuName + "Wrapper")
         .classList.remove("dropdownMenuWrapperVisible");
   }';


displayCalendarViewHeader(['additionalStyle' => $mobileCSS,
                           'additionalJS'    => $mobileJS,
                           'additionalHead'  => $mobilePageHeadHTML]);


# remember whether week table shall be displayed graphically
$week_gr = ( $viewphp == 'week_gr_mob.php' );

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

# show "go to week before" and "... after" links;
# abbreviated wording for mobile display as to avoid line breaks
echo "<table width=100%><tr><td align=left>" .
     "<a href=$viewphp$club_url$area_url&year=$yy&month=$ym&day=$yd>&lt;&lt; " .
     "<span class=mobileHidden>$lang[weekbefore]</span>" .
     "<span class=mobileOnly>$lang[weekbeforeshort]</span>" .
     "</a></td>\n" .
     "<td align=center><a href=$viewphp$club_url$area_url>" .
     "<span class=mobileHidden>$lang[gotothisweek]</span>" .
     "<span class=mobileOnly>$lang[gotothisweekshort]</span>" .
     "</a></td>\n" .
     "<td align=right><a href=$viewphp$club_url$area_url&year=$ty&" .
     "month=$tm&day=$td>" .
     "<span class=mobileHidden>$lang[weekafter]</span>" .
     "<span class=mobileOnly>$lang[weekaftershort]</span>" .
     " &gt;&gt;</a></td></tr></table>\n";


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
echo '<div class="tableFixHead">' . # for table scrolling
     "<tt><table>\n";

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
  
  echo '<tr class=' .
       # topmost header row with other class as to omit top border
       ($daystart == $begindate ? 'cal1stDayHdrRow' : 'calDayHdrRow') .
       ">\n";

  ## date header column
  #echo '<td class="cal1strow ';
  # weekends in different color
  $weekday = date('w', $daystart);
  #if ( $weekday == 0 || $weekday == 6 )
  #  echo 'wvEndHdr';
  #else
  #  echo 'wvHdr';
  ## spanned rows = number of rooms plus 1 hour numbering row
  #echo '" rowspan=' . (count($rooms) + 1) . '><div>' .
  #     timeString($daystart, 4) . "</div></td>\n";

  # time ruler column
  #echo "<td><table border=0 cellpadding=0 cellspacing=0>\n";

  # hour numbering row
  # ... starts with date display in room anme column
  echo '<td class="cal2ndrow ' .
       # weekends in different color
       ( $weekday == 0 || $weekday == 6 ? 'wvEndHdr' : 'wvHdr' ) .
       '">' . timeString($daystart, 10) . '</td>';
  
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
      $hourspaces      = "${hourspaces_last}&nbsp;";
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
    if ( $thisroom['info_url'] != '' )
      # room name with link to info page
      echo "<td nowrap class=\"cal2ndrow room$room_index\">" .
	   "<a class=room$room_index" .
	     ' style="border-bottom: 1px dotted; font-weight: normal" ' .
	      'target=_new ' .
	      "onclick=\"return launchWindow('" .
		$thisroom['info_url'] . "')\" " .
	      'title="' .
	       $htmlEntit($thisroom['name'])  . ' (' .
	       $htmlEntit($thisroom['descr']) . ')" ' .
	      "href=\"$thisroom[info_url]\">" .
	       $htmlEntit($thisroom['name'])  .
	   "</a>&nbsp;</td>\n";
    else
      # room name with title, w/o link
      echo "<td nowrap class=\"cal2ndrow room$room_index\">" .
	   '<span style="border-bottom: 1px dotted" title="' .
	   $htmlEntit($thisroom['name'])  . ' (' .
	   $htmlEntit($thisroom['descr']) . ')">' .
	   $htmlEntit($thisroom['name'])  .
	   "</span>&nbsp;</td>\n";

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

  # no longer for scrolling calendar table
  #echo "</table></td>\n";

  echo "</tr>\n";
} # loop over days

echo "</table></tt></div>\n";

require 'trailer.inc.php';

?>
</BODY>
</HTML>
