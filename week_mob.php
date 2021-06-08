<?php

require 'include.inc.php';
require 'week_day.inc.php';

# helper constant expressing "some time after this day has passed"
define('ETERNITY', mktime(0, 0, 0, 1, 1, 2037));

#
# "local" helper functions
#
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
} # function print_free_url()


# same for new, booking-based display variant
function drawFreePeriod($roomid, $begintime, $endtime) {
  global $gl, $default_start_hour, $default_end_hour, $resolution,
         $linkBoxHeight;

  if ( $begintime >= $endtime )
    # no free period at all -> nothing to do
    return;

  list($d, $m, $y) = explode(' ', date('d m Y', $begintime));

  # set start and end time proposals for booking to be created
  $default_start = mktime($default_start_hour, 0, 0, $m, $d, $y);
  $default_end   = mktime($default_end_hour,   0, 0, $m, $d, $y);
  $start = max($begintime, min($default_start, $endtime   - $resolution));
  $end   = min($endtime,   max($default_end,   $begintime + $resolution));
  # If $end falls exactly on midnight, the day is not incremented.
  # This is considered so unlikely to happen in practice that there's
  # no need to handle this case here.

  $startPos = getTimePos($begintime);
  $width    = getTimePos($endtime, true) - $startPos;
  
  ?>
    <a href="edit_entry.php<?= $gl->url_args
                         ?>&room=<?=  $roomid
                         ?>&start=<?= date('YmdHi', $start)
                         ?>&end=<?=   date('YmdHi', $end) ?>"
       style="white-space: normal" title="<?= $gl->lang['free_msg'] ?>">
      <div style="position: absolute;
                  top:     0px;
                  height: <?= $linkBoxHeight ?>px;
                  left:   <?= $startPos      ?>px;
                  width:  <?= $width         ?>px;
                  background-color: transparent
                  /* background-color: rgba(255,0,255,0.5) */ ">
      </div>
    </a>
  <?php
} # function drawFreePeriod()


function getTimePos($t, $timeRole = 'start') {
  global $resolution, $nextdaystart,
         $widthHourGross, $widthUnitGross, $widthHourGap, $widthUnitGap;

  # 1st approach, for "honest" calendar display of days with DST shift:
  # simply count the hours since daystart
  #$timeOfDay       = $t - $daystart;
  #$wholeHours      = intdiv($timeOfDay, 3600);
  #$restRasterUnits = intdiv($timeOfDay - $wholeHours * 3600, $resolution);

  # 2nd approach, for uniform 24-hour display of days with DST shift
  if ( $t >= $nextdaystart ) {
    # time is exactly the day's end ("still later" should not happen)
    # -> corresponds to time ruler position at hour 24
    $wholeHours = 24;
    $minute     = 0;
  } else
    # before midnight -> let date() calculate hour and minute in local time
    # (implicitly eliminating the 1-hour offset caused by DST shift)
    list($wholeHours, $minute) = explode(':', date('H:i', $t));

  $restRasterUnits = intdiv($minute * 60, $resolution);
  $pos             = $wholeHours      * $widthHourGross +
                     $restRasterUnits * $widthUnitGross;

  switch ( $timeRole ) {
    case 'end': # omit the trailing gap
      $pos -= ($t % 3600 == 0 ? $widthHourGap : $widthUnitGap);
      break;

    case 'mid': # place in middle of gap (for charge time start)
      $pos -= intdiv($t % 3600 == 0 ? $widthHourGap : $widthUnitGap, 2);

    # otherwise (for start time): leave as-is
  }

  return $pos;
} # function getTimePos()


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


# set view type and some common characteristics
setCurrentViewtype();

switch ( $gl->weekViewType ) {
  # for meaning of values: see below
  case 'text':    $viewProp = ['raster',   'text',  'text',     null];  break;
  case 'images':  $viewProp = ['raster',   'image', 'images',   null];  break;
  case 'imgBar':  $viewProp = ['bookings', 'image', 'bar',      null];  break;
  case 'imgBox':  $viewProp = ['bookings', 'image', 'box',      null];  break;
  case 'svgBar':  $viewProp = ['bookings', 'svg',   'bar', 'bgBoxes'];  break;
  case 'svgBox':  $viewProp = ['bookings', 'svg',   'box', 'bgBoxes'];  break;
  case 'ruler':
  default:        $viewProp = ['bookings', 'svg',   'box', 'bgRuler'];  break;
}

# assign the values to meanings
list($daytimeLoopType,
     $viewtypeBackgroundAndHourCount,
     $viewtypeBookings,
     $viewtypeBackgroundId) = $viewProp;


$unitsPerHour = 3600 / $resolution;

switch ( $viewtypeBackgroundAndHourCount ) {
  case 'image':  # predetermined by image sizes
    $widthUnit    = 6;
    $widthUnitGap = 2;
    $widthHourGap = 4;
    break;

  case 'svg':   # freely choosable
    switch ( $viewtypeBackgroundId ) {
      case 'bgRuler':
        $widthUnit       = intdiv(24, $unitsPerHour);
        $widthUnitSep    = 1;  $widthUnitSepPad = 1;
        $widthHourSep    = 1;  $widthHourSepPad = 1;

        # deduced widths
        $widthUnitGap    = $widthUnitSep + 2 * $widthUnitSepPad;
        $widthHourGap    = $widthHourSep + 2 * $widthHourSepPad;
        break;

      default:
        $widthUnit    = intdiv(24, $unitsPerHour);
        $widthUnitGap = 2;
        $widthHourGap = 4;
    }
}

# some deduced sizes
$roundCornerRadius   = min(intdiv($widthUnit, 2), 5);
$widthUnitGross      = $widthUnit + $widthUnitGap;
$widthHour           = $unitsPerHour * $widthUnitGross - $widthUnitGap;
$widthHourGross      = $widthHour + $widthHourGap;
$widthDay            = 24 * $widthHourGross - $widthHourGap;

# all sizes in px
# (to be further elaborated ...)
$hourNumHeight = 12;
# height of a table row altogether
# - 17 = legacy graphical view
# - 18 = min. height for completely visible dotted resource name underlines
#        at font size 15 (= legacy)
$rowHeight       = 18;
$linkBoxHeight   =
$svgHeight       =
$boxHeight       = $rowHeight - 2; # always keep 1px margin above and below
$barHeight       = 12;  # predetermined by legacy unit box image height
$barThickness    = 4;
$rulerUnitHeight = 4;
$rulerHourHeight = 10;
$boxFontSize     = 14; # seems to fit best to chosen box height

# some derived vertical metrics
$boxTopOffset     = intdiv($svgHeight - $boxHeight, 2);
$barTopOffset     = intdiv($svgHeight - $barHeight, 2);
$barVertCenter    = intdiv($barHeight, 2);
$bgBoxTopOffset   =
$bgRulerTopOffset = intdiv($svgHeight, 2);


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
          <FORM class=dateSelectForm
                onSubmit="closeDropdownMenu('mainMenu')"
                ACTION="<?= $viewphp ?>" METHOD=GET>
            <?= "$club_input$area_input" ?>
            <?php genDateSelector('', $day, $month, $year); ?>
            <INPUT TYPE=SUBMIT VALUE="<?= $lang['goto'] ?>">
          </FORM>
          <?php
            # choice list for extenal access partners
            if ( ! empty($extAccess->clubs) ) {
              ?>
                <form action="<?= $viewphp ?>">
                  <?= $lang['ext_access'] ?><br>
                  <select name="club"
                          onchange="closeDropdownMenu('mainMenu');
                                    this.form.submit()"
                          style="width: 100%">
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
                <form action="<?= $viewphp ?>">
                  <?= $lang['areas'] ?><br>
                  <?= "$club_input$date_input" ?>
                  <select name="area"
                          onchange="closeDropdownMenu('mainMenu');
                                    this.form.submit()"
                          style="width: 100%">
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

          <!-- choice for experimental mobile-friendly cal display variants -->
          <form action="<?= $viewphp ?>">
            <?= "$club_input$area_input$date_input" ?>
            <?= $lang['viewtype'] ?><br>
            <select name="weekViewType"
                    onchange="closeDropdownMenu('mainMenu');
                              this.form.submit()"
                    style="width: 100%">
              <?php
                foreach ( ['text',   'images', 'imgBar', 'imgBox',
                           'svgBar', 'svgBox', 'ruler'] as $viewItem )
                  echo '<option' .
                       ($gl->weekViewType == $viewItem ? ' selected' : '') .
                       " value=$viewItem>" .
                       $lang["viewtype_$viewItem"] . "</option>\n";
              ?>
            </select>
          </form>
          
          <p>
            <A onClick="closeDropdownMenu('mainMenu')"
               HREF="search.php<?= $url_args ?>&sel_owner=<?= $user ?>&sel_room=all&s_from=0&s_to=0&e_from_day=<?= date('d') ?>&e_from_month=<?= date('m') ?>&e_from_year=<?= date('Y') ?>&e_from=1&e_to=0&search_descr=&active=on&sel_booker=all&d_from=0&d_to=0&order1=name&order2=start_time&order3=room_name"><?= $lang['mybookings'] ?></A>
          </p>
          <FORM onSubmit="closeDropdownMenu('mainMenu')"
                METHOD=GET ACTION="search.php"
                style="display:        flex;
                       flex-direction: row;
                       align-items:    center">
            <?= $std_input ?>
            <INPUT TYPE=TEXT size=1 NAME=search_str VALUE="<?= $search_str ?>"
                   placeholder=<?= $lang['search'] ?>
                   style="flex-grow: 1; flex-shrink: 1;
                          overflow: hidden">
            <span>&nbsp;</span>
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


# CSS for mobild-friendly calendar view
ob_start();
?>
  tr.toprow td     { border-top: 1px solid black; }
    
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

  td.cal2ndrow, td.wv {
    vertical-align: middle;
    height:         <?= $rowHeight ?>px;
    /* border:         1px solid red; */ /* for testing only */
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

  /* better vertical centering of old, purely image-based view */
  .wv img      { vertical-align: text-top; }

  .mobileOnly  { display: none; }

  svg.dayBg {
    width:   <?= $widthDay ?>px;
    height:  13px;
    display: block; /* avoids gap underneath */
    /* border:  2px solid red; */    /* for testing only */
    /* background-color: #ffff00; */ /* for testing only */
  }
    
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
      /* min-width:        30vw; */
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

    .dropdownMenu > * {
      margin:       1em 0;
      break-inside: avoid; /* necessary for two-column landscape layout */
    }
    
    .dropdownMenu > *:first-child { margin-top:    0; }
    .dropdownMenu > *:last-child  { margin-bottom: 0; }

    /* helpful to remove the selectbox arrows so that
     * the whole menu fits better onto small mobile screens
     * (not yet thoroughly designed for all browsers);
     * see https://css-tricks.com/almanac/properties/a/appearance/
     */
    .dropdownMenu form.dateSelectForm select {
      -moz-appearance: none;
      -webkit-appearance: none;
      appearance: none;
      border:     1px solid #7a7a7a;
      padding:    1px 2px;
    }

    /* mobile dropdown menu in landscape view: 2-column */
    @media (orientation: landscape) {
      .dropdownMenu {
        column-count: 2;
        column-rule:  2px solid rgb(91,105,166);
        column-gap:   26px;
      }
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
  }
<?php

# save CSS code in variable
$mobileCSS = "$cal_hdr_style\n" . ob_get_contents();
ob_end_clean();


# initially scroll calendar table right to about 8 AM
# - so that the "most interesting" part of the daytime is visible
# - the restriction "do it only unless table is already scrolled to somewhere"
#   (e.g. when refreshing or stepping back to a page opened before)
#   works in Firefox but not in Chrome
$initialScrollOffset = 8 * $widthHourGross - $widthHourGap;

$mobileJS =
  "function openDropdownMenu(menuName) {
     document.getElementById(menuName + 'Wrapper')
         .classList.add('dropdownMenuWrapperVisible');
   }
   function closeDropdownMenu(menuName) {
     document.getElementById(menuName + 'Wrapper')
         .classList.remove('dropdownMenuWrapperVisible');
   }
   window.addEventListener('load', function () {
     if ( document.getElementsByClassName('tableFixHead')[0].scrollLeft == 0 ) {
       document.getElementsByClassName('tableFixHead')[0].scrollLeft
         = $initialScrollOffset
     }
   })";


displayCalendarViewHeader(['additionalStyle' => $mobileCSS,
                           'additionalJS'    => $mobileJS,
                           'additionalHead'  => $mobilePageHeadHTML]);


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


# insert hidden SVG source "building blocks" to be used later in the
# calendar table
?>
  <svg style="display: none">
    <style><![CDATA[
      .qhBox {
        fill: rgb(224,225,135); // #ede187
      }
      .bookBarMid, .bookBarOuter {
        fill: #5b69a6;
      }
      .bookBarMid {
        y:      4px;
        height: 4px;
      }
      .bookBarOuter {
        y:      0px;
        width:  3px;
        height: <?= $barHeight ?>px;
      }
      .bgBoxes {
        stroke: rgb(224,225,135); stroke-width: <?= $barHeight ?>px;
        stroke-dasharray: <?= str_repeat("$widthUnit,$widthUnitGap,",
                                         $unitsPerHour - 1) .
                              "$widthUnit,$widthHourGap"; ?>;
      }
      .bgRulerHour {
        stroke:           rgb(91,105,166);
        stroke-width:     <?= $rulerHourHeight ?>px;
        stroke-dasharray: <?= $widthHourSep ?>,<?=
                                          $widthHourGross - $widthHourSep ?>;
      }
      <?php # raster unit ruler lines only if more than 1 unit per hour
            if ( $unitsPerHour > 1 ) { ?>
        .bgRulerUnit {
          stroke:           rgb(91,105,166);
          stroke-width:     <?= $rulerUnitHeight ?>px;
          stroke-dasharray: <?= str_repeat(sprintf('%d,%d,',
                                                   $widthUnitSep,
                                                   $widthUnitGross
                                                             - $widthUnitSep),
                                           $unitsPerHour - 2) .
                                # omit unit separator in hour gap
                                sprintf('%d,%d',
                                        $widthUnitSep,
                                        2 * ($widthUnit + $widthUnitSepPad)
                                                              + $widthHourGap)
                             ?>;
        }
      <?php } ?>
    ]]></style>

    <defs>
      <!-- hour numbering bar -->
      <text x="0" y="<?= $hourNumHeight ?>" height="<?= $hourNumHeight ?>"
            id="dayHourNum"
            style="font-size: 15px">
        <?php
          for ( $hour = 0; $hour < 24; $hour++ )
            echo '<tspan x="' . $hour * $widthHourGross . '">' .
                 sprintf('%02d', $hour) . "</tspan>\n";
        ?>
      </text>

      <!-- background patterns for a room's day time bar,
           several variants and implementations -->

      <!-- variant 1: as a sequence of single 1/4 hour boxes -->
      <rect id="qh" class="qhBox" x="0" y="0"
            width="6" height="<?= $barHeight ?>" />
      <g id="1h">
        <use x="0"  xlink:href="#qh" />
        <use x="8"  xlink:href="#qh" />
        <use x="16" xlink:href="#qh" />
        <use x="24" xlink:href="#qh" />
      </g>

      <g id="dayBg">
        <?php
          for ( $hour = 0; $hour < 23; $hour++ ) {
            ?>
            <use x="<?= $hour * 34 ?>" xlink:href="#1h" />
            <?php
          }
        ?>
      </g>

      <!-- variant 2: 1/4 hour boxes as a single "dotted" line -->
      <g id="bgBoxes">
        <line class="bgBoxes" x1="0" x2="<?= $widthDay ?>"
                              y1="<?= $bgBoxTopOffset ?>"
                              y2="<?= $bgBoxTopOffset ?>" />
      </g>

      <!-- variant 3: a ruler composed of some "dotted" lines -->
      <g id="bgRuler">
        <!-- sequence of hour separators centered in the inter-hour gaps -->
        <line class="bgRulerHour"
              x1="<?= $widthHour + $widthHourSepPad ?>"
              x2="<?= $widthDay ?>"
              y1="<?= $bgRulerTopOffset ?>"
              y2="<?= $bgRulerTopOffset ?>" />
        <?php if ( $unitsPerHour > 1 ) { ?>
          <!-- sequence of raster unit separators centered in the gaps -->
          <line class="bgRulerUnit"
                x1="<?= $widthUnit + $widthUnitSepPad ?>"
                x2="<?= $widthDay ?>"
                y1="<?= $bgRulerTopOffset ?>"
                y2="<?= $bgRulerTopOffset ?>" />
        <?php } ?>
      </g>

      <!-- some further experimental variants -->
      <g id="bgRulerWithLine">
        <line x1="0" x2="<?= $widthDay ?>" y1="6.5" y2="6.5"
              style="stroke: rgb(91,105,166); stroke-width: 1px" />
        <line x1="15" x2="799" y1="6" y2="6"
              style="stroke: rgb(91,105,166); stroke-width: 4px;
                     stroke-dasharray: 1,33" />
        <line x1="32" x2="782" y1="6" y2="6"
              style="stroke: rgb(91,105,166); stroke-width: 10px;
                     stroke-dasharray: 1,33" />
      </g>

      <line id="1hLine" x1="0" y1="3" x2="0" y2="9"
            style="stroke: rgb(91,105,166); stroke-width: 2px;
                   /* stroke-dasharray: 1,1 */" />

      <g id="dayBgLines2">
        <?php
          for ( $hour = 1; $hour < 24; $hour++ ) {
            ?>
            <use x="<?= $hour * 34 ?>" xlink:href="#1hLine" />
            <?php
          }
        ?>
      </g>
    </defs>
  </svg>
<?php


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
    # further preparation for old, raster-based daytime loop only
    if ( $daytimeLoopType == 'raster' ) {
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
    }
  } else # no bookings at all
    if ( $daytimeLoopType == 'raster' )
      $thisstate = FINISHED;
    else
      # for new, booking-based daytime loop:
      # create dummy booking in the far future which is irrelevant for the
      # requested calendar period but makes an "is there a current booking?"
      # distinction unnecessary
      $thisroom['cur_book'] = ['start_time' => ETERNITY];
}


# prepare text or graphics display, respectively;
# suffixes for other colors:
#   ..._hl = highlight (to mark new booking)
#   ..._ct = charge time
switch ( $viewtypeBookings ) {
  case 'images':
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
    break;
  case 'text':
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

  # for old view types: prepare for DST shift
  $dstSuffix = $dst_change_offset_today = ''; # default = no DST shift today
  if ( $daytimeLoopType == 'raster' ) {
    if ( ($dayDuration = $nextdaystart - $daystart) < 86400 ) {
      # day is shorther than 24 hours -> DST start
      $dstSuffix               = 'dststart';
      # right-align time display with normal days
      $dst_change_offset_today = $display_dst_change_offset;
    }
    elseif ( $dayDuration > 86400 )
      # day is longer than 24 hours -> DST end
      $dstSuffix               = 'dstend';
    elseif ( $isDstEndInPeriod )
      # day is 24 hours long, but DST end happens elsewhen this week
      # -> right-align time display with DST end day
      $dst_change_offset_today = $display_dst_change_offset;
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
  # ... starts with date display in room name column
  echo '<td class="cal2ndrow ' .
       # weekends in different color
       ( $weekday == 0 || $weekday == 6 ? 'wvEndHdr' : 'wvHdr' ) .
       '">' . timeString($daystart, 10) . '</td>';
  
  switch ( $viewtypeBackgroundAndHourCount ) {
    case 'image':
      echo '<td style="vertical-align: middle">';
      if ( $dst_change_offset_today == '' )
        # "simple" display with vertically aligned, block-displayed image
        echo '<img style="display: block" '.
             "src=\"img/timerow$resolution$dstSuffix.gif\">";
      else
        # vertically aligning the image exactly and at the same time
        # displaying the DST offset image within the same row is impossible
        # with the image block-displayed; instead, a surrounding flex container
        # is necessary
        echo '<div style="display: flex; flex-direction: row">' .
             $dst_change_offset_today .
             "<img src=\"img/timerow$resolution$dstSuffix.gif\">" .
             '</div>';
      echo "</td>\n";
      break;

    case 'text':
      #echo '<td><font size=1><code>';
      echo "<td class=wv><code class=wv>$dst_change_offset_today";
  
      #echo '<td style="font-size: 7pt"><code>';
      #$hourspaces      = str_repeat('&nbsp;', 3600 / $resolution - 1);
      #$hourspaces_last = str_repeat('&nbsp;', 3600 / $resolution - 2);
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
          if     ( $dayDuration < 86400 && $hourcount == 2 )
            # DST start time leap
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
      break;

    case 'svg':
      ?>
        <td style="vertical-align: middle; white-space: nowrap">
          <svg class="dayBg">
            <use xlink:href="#dayHourNum" />
          </svg>
        </td>
      <?php
  }
  echo "</tr>\n";

  # loop over rooms
  $roomNo = 0; # for zebra table background tracking
  foreach ( array_keys($rooms) as $room_index ) {
    $roomNo++;
    $thisroom =& $rooms[$room_index];
    if ( $daytimeLoopType == 'raster' ) {
      $thisstate =& $thisroom['proc_state'];
      if ( $thisstate != FINISHED ) {
        # bookings are still pending and/or waiting ->
        # retrieve pending or subsequent waiting booking
        # to initialize processing for this room, this day
        $thisbooking =& $thisroom['cur_book'];
        $thisbookid  =  $thisbooking['id'];
      }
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


    # time-of-day column
    #echo "<td class=wv><code class=wv>$dst_change_offset_today";
    echo "<td class=wv style=\"white-space: normal;
                               vertical-align: middle;" .
                               # zebra background coloring for ruler display
                               ($roomNo % 2 == 0 &&
                                $gl->weekViewType == 'ruler'
                                  ? 'background-color: rgba(192,224,255,0.5)'
                                  : '') .
                             "\">\n";

    # global distinction of looping over a day's time period:
    # time raster-based vs. booking-based
    switch ( $daytimeLoopType ) {
      # time raster-based for view types which fill the whole day with
      # single-raster display elements
      case 'raster':
        echo '<code class=wv style="white-space: normal">' .
             $dst_change_offset_today;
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
    
            # old DST time leap handling
            # (made trouble, though, since the missing/injected hour was not
            # visible explicitly in the calendar)
            #if ( $hourofday == 2 || $hourofday == 3 ) {
            #  # DST may inject time leaps, therefore resynchronize here
            #  $timecount = mktime($hourofday, 0, 0,
            #                      date('m', $timecount),
            #                      date('d', $timecount),
            #                      date('Y', $timecount));
            #}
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
        echo "</code>\n";
        break;

      # booking-based daytime loop for view types which display bookings and
      # free time periods each as a single element
      case 'bookings':
        # parent container for absolute-positioned background image and
        # booking and free-time boxes
        echo "<div style=\"position: relative; height: {$svgHeight}px\">\n";
        
        # the different background images or patterns
        switch ( $viewtypeBackgroundAndHourCount ) {
          case 'image':
            echo "<img src=\"img/hourRow$resolution.png\" " .
                 "style=\"display: block; padding-top: {$barTopOffset}px\">\n";
            break;

          case 'svg':
            ?>
              <svg class="dayBg<?= $dstWidthClass ?>"
                   style="height: <?= $svgHeight ?>px">
                <use xlink:href="#<?= "$viewtypeBackgroundId" ?>" />
              </svg>
            <?php
        }

        # daystart actions
        $currBooking = $thisroom['cur_book'];

        # output link for booking creation if booking is preceded by free time
        drawFreePeriod($thisroom['id'],
                       $daystart,
                       min($currBooking['start_time'], $nextdaystart));

        # loop over bookings of the day
        while ( $currBooking['start_time'] < $nextdaystart ) {
          # draw booking

          # bisher nur abgekupfert von alter Darstellung; noch aufräumen
          # und anpassen
          if ( authCheckBookingReadDetails($currBooking) ) {
            # assemble booking quickinfo text
            if ( $currBooking['userclub'] == $club )
              $owner = $currBooking['userdesc'];
            else
              $owner = "$currBooking[userdesc] (" .
                       strtoupper($b['userclub']) . ')';
          
            if ( $descr = $currBooking['entrydesc'] )
              $qInfo = "$owner: $descr";
            else
              $qInfo = $owner;
          }
          else # detail view forbidden -> no quickinfo
            $qInfo = '';

          echo "<a href=\"view_entry.php$url_args&id=$currBooking[id]\"" .
               ' style="white-space: normal"' .
               # quickinfo only if detail view allowed
               ($qInfo == '' ? '' : ' title="' . $htmlEntit($qInfo) . '"') .
               ">\n";

          $bookingDayStarttime = max($currBooking['start_time'], $daystart);
          $bookingDayEndtime   = min($currBooking['end_time'],   $nextdaystart);
          $startPos = getTimePos($bookingDayStarttime);
          $endPos   = getTimePos($bookingDayEndtime, 'end');
          $width    = $endPos - $startPos;

          # different color for booking if edited right before
          if ( $currBooking['id'] == $newid )
            $bookingBgColor = 'brown';
          else
            $bookingBgColor = 'rgb(91,105,166)';

          # trailing charging period in different color
          $splitDisplayForChargingTime = false;
          $tripEndTime = $currBooking['trip_end'];
          if ( ! empty($tripEndTime) &&
               $tripEndTime != $currBooking['end_time'] ) {
            # charging time is present
            if ( $tripEndTime <= $bookingDayStarttime )
              # all of this day's booking portion is charging time
              # -> simply switch to charging time color
              $bookingBgColor = '#ff8000';
            elseif ( $tripEndTime < $bookingDayEndtime ) {
              # charging time begins within this day's display
              # -> split the display in two colors
              $splitDisplayForChargingTime = true;
              $chargeStartPos = getTimePos($tripEndTime, 'mid');
            }
          }
          
          switch ( $viewtypeBookings ) {
            case 'box':
              # description text does not fit in a tiny-width booking anyway,
              # thus omit it there
              if ( $width > 20 )
                $labelText = $htmlEntit($qInfo);
              else
                $labelText = '';
    
              # draw sharp corners at left/right edge to indicate if
              # booking extends into yesterday/tomorrow
              if ( $currBooking['start_time'] < $daystart )
                $roundCornersLeft = 0;
              else
                $roundCornersLeft = $roundCornerRadius;
              if ( $currBooking['end_time'] > $nextdaystart )
                $roundCornersRight = 0;
              else
                $roundCornersRight = $roundCornerRadius;

              if ( $splitDisplayForChargingTime ) {
                # 1. the left half of the booking box in standard color
                # 2. the right half of the booking box in charge time color
                ?>
                  <div style="position: absolute;
                              top:    <?= $boxTopOffset ?>px;
                              height: <?= $boxHeight    ?>px;
                              left:   <?= $startPos     ?>px;
                              width:  <?= $chargeStartPos - $startPos ?>px;
                              box-sizing:    border-box;
                              padding:       0px <?= $roundCornerRadius ?>px;
                              border-radius: <?= "{$roundCornersLeft}px " .
                                                 "0px 0px " .
                                                 "{$roundCornersLeft}px" ?>;
                              background-color: <?= $bookingBgColor ?>">
                  </div>
                  <div style="position: absolute;
                              top:    <?= $boxTopOffset   ?>px;
                              height: <?= $boxHeight      ?>px;
                              left:   <?= $chargeStartPos ?>px;
                              width:  <?= $endPos - $chargeStartPos ?>px;
                              box-sizing:    border-box;
                              padding:       0px <?= $roundCornerRadius ?>px;
                              border-radius: <?= "0px " .
                                                 "{$roundCornersRight}px " .
                                                 "{$roundCornersRight}px " .
                                                 "0px" ?>;
                              background-color: #ff8000">
                  </div>
                <?php
                # 3. a transparent overlay over both with the text, if present
                if ( ! empty($labelText) ) {
                  ?>
                    <div style="position: absolute;
                                top:    <?= $boxTopOffset ?>px;
                                height: <?= $boxHeight ?>px;
                                left:   <?= $startPos  ?>px;
                                width:  <?= $width     ?>px;
                                box-sizing:    border-box;
                                padding:       0px <?= $roundCornerRadius ?>px;
                                white-space:   nowrap;
                                overflow:      hidden;
                                text-overflow: ellipsis;
                                color:         rgb(192,224,255);
                                background-color: transparent;
                                line-height:   1;
                                font-size:     <?= $boxFontSize ?>px;
                                font-family:   Arial, Helvetica, sans-serif;
                                font-weight:   normal">
                      <?= $labelText ?>
                    </div>
                  <?php
                }
              } else {
                # no charge time related color split display
                ?>
                  <div style="position: absolute;
                              top:    <?= $boxTopOffset ?>px;
                              height: <?= $boxHeight ?>px;
                              left:   <?= $startPos  ?>px;
                              width:  <?= $width     ?>px;
                              box-sizing:    border-box;
                              padding:       0px <?= $roundCornerRadius ?>px;
                              border-radius: <?= "{$roundCornersLeft}px " .
                                                 "{$roundCornersRight}px " .
                                                 "{$roundCornersRight}px " .
                                                 "{$roundCornersLeft}px" ?>;
                              white-space:   nowrap;
                              overflow:      hidden;
                              text-overflow: ellipsis;
                              color:         rgb(192,224,255);
                              background-color: <?= $bookingBgColor ?>;
                              line-height:   1;
                              font-size:     <?= $boxFontSize ?>px;
                              font-family:   Arial, Helvetica, sans-serif;
                              font-weight:   normal">
                    <?= $labelText ?>
                  </div>
                <?php
              }
              break;

            case 'bar':
              # thinner end bars if both of them must fit into a single raster
              # unit (i.e. booking duration is a single time raster unit)
              $widthBookingEndbar = min(3, intdiv($width, 3));

              ?>
                <svg style="position: absolute;
                            top:    <?= $barTopOffset ?>px;
                            height: <?= $barHeight    ?>px;
                            left:   <?= $startPos     ?>px;
                            width:  <?= $width        ?>px">
              <?php
              if ( $splitDisplayForChargingTime ) {
                # 1. the left half of the booking box in standard color
                # 2. the right half of the booking box in charge time color
                if ( $currBooking['start_time'] >= $daystart ) {
                  # left end bar only if booking starts today
                  ?>
                    <line x1="0" x2="<?= $widthBookingEndbar ?>"
                          y1="<?= $barVertCenter ?>"
                          y2="<?= $barVertCenter ?>"
                          style="stroke:           <?= $bookingBgColor ?>;
                                 stroke-width:     <?= $barHeight ?>px" />
                  <?php
                }
                # duration bar, always drawn
                ?>
                  <line x1="0" x2="<?= $chargeStartPos - $startPos ?>"
                        y1="<?= $barVertCenter ?>" y2="<?= $barVertCenter ?>"
                        style="stroke:           <?= $bookingBgColor ?>;
                               stroke-width:     <?= $barThickness ?>px" />
                  <line x1="<?= $chargeStartPos - $startPos ?>"
                        x2="<?= $endPos ?>"
                        y1="<?= $barVertCenter ?>" y2="<?= $barVertCenter ?>"
                        style="stroke:           #ff8000;
                               stroke-width:     <?= $barThickness ?>px" />
                <?php
                if ( $currBooking['end_time'] <= $nextdaystart ) {
                  # right end bar only if booking ends today
                  ?>
                    <line x1="<?= $endPos - $startPos -
                                  $widthBookingEndbar ?>"
                          x2="<?= $endPos - $startPos ?>"
                          y1="<?= $barVertCenter ?>"
                          y2="<?= $barVertCenter ?>"
                          style="stroke:           #ff8000;
                                 stroke-width:     <?= $barHeight ?>px" />
                  <?php
                }
              } else {
                # no charge time related color split display
                if ( $currBooking['start_time'] >= $daystart ) {
                  # left end bar only if booking starts today
                  ?>
                    <line x1="0" x2="<?= $widthBookingEndbar ?>"
                          y1="<?= $barVertCenter ?>"
                          y2="<?= $barVertCenter ?>"
                          style="stroke:           <?= $bookingBgColor ?>;
                                 stroke-width:     <?= $barHeight ?>px" />
                  <?php
                }
                # duration bar, always drawn
                ?>
                  <line x1="0" x2="<?= $endPos - $startPos ?>"
                        y1="<?= $barVertCenter ?>" y2="<?= $barVertCenter ?>"
                        style="stroke:           <?= $bookingBgColor ?>;
                               stroke-width:     <?= $barThickness ?>px" />
                <?php
                if ( $currBooking['end_time'] <= $nextdaystart ) {
                  # right end bar only if booking ends today
                  ?>
                    <line x1="<?= $endPos - $startPos -
                                  $widthBookingEndbar ?>"
                          x2="<?= $endPos - $startPos ?>"
                          y1="<?= $barVertCenter ?>"
                          y2="<?= $barVertCenter ?>"
                          style="stroke:           <?= $bookingBgColor ?>;
                                 stroke-width:     <?= $barHeight ?>px" />
                  <?php
                }
              }
              echo "</svg>\n";
          } # booking view type switch

          echo "</a>\n"; # end of "edit booking" link

          if ( $currBooking['end_time'] > $nextdaystart )
            # current booking still pending tomorrow
            # -> exit bookings-of-the-day loop
            break;

          # fetch next booking
          if ( ! ($nextBooking = $thisroom['bookings_res']->fetch_assoc()) )
            # no more bookings for this room -> create dummy booking in the far
            # future which is irrelevant for the requested calendar period
            # but makes an "is there a current booking?" distinction unnecessary
            $nextBooking = ['start_time' => ETERNITY];

          # output link for booking creation if booking is followed by free time
          drawFreePeriod($thisroom['id'],
                         $bookingDayEndtime,
                         min($nextBooking['start_time'], $nextdaystart));

          # prepare for next loop cycle
          $currBooking = $thisroom['cur_book'] = $nextBooking;
        } # loop over bookings of the day

        echo "</div>\n"; # outermost container for all time row contents
    } # global distinction of looping over a day's time period:
      # time raster-based vs. booking-based

    # terminate room's day row
    echo "</td></tr>\n";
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
