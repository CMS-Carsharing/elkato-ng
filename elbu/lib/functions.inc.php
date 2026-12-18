<?php

function send_http_header($add_header, $disable_caching = 1)
{
  if ( $disable_caching ) {
    # different approaches to disable clients caches and proxy caches
    header ('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
    header ('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
    header ('Cache-Control: no-cache, must-revalidate');
    header ('Pragma: no-cache');
  }
  if ( ! empty($add_header) )
    header ($add_header);
}

function print_header($optionalArgs = [])
{
  global $gl, $lang, $club_name, $club_home, $search_str, $club, $userclub,
         $url_args, $club_input, $area_input, $std_input, $user,
	 $day, $month, $year, $area, $extAccess,
	 $production_status, $production_msg_color, $production_msg_text,
	 $info_link, $info_tstmp, $news_seen, $htmlEntit,
	 $SCRIPT_NAME, $systemInfo;

  # process optional arguments
  # (as of PHP 8, this should be replaced by real named arguments)
  #
  # set defaults
  $optionalArgs += [
    'disable_caching' => true,
    'infohighlight'   => true,
    'javascript'      => '',
    'styles'          => ''
  ];
  extract($optionalArgs, EXTR_REFS); # unwrap into local variables

  # ensure header is printed only once, even if this function is called
  # multiple times (e.g. during error processing)
  static $headerAlreadyPrinted = false;
  if ( $headerAlreadyPrinted ) return;
  $headerAlreadyPrinted = true;
	 
  # experimental only: omit style sheet usage
  global $noss;
 
  send_http_header('', $disable_caching);

  # system-specific background image
  if ( ! empty($systemInfo->backgroundImg) )
    $styles .=
      "\nbody { background-image: url(img/$systemInfo->backgroundImg); }";
?>
<!DOCTYPE HTML>
<HTML lang="<?= $gl->lang_set['tag'] ?>">
  <HEAD>
    <TITLE><?= $club_name .
               ( empty($systemInfo->pageHeaderLabel)
                   ? ''
                   : " $systemInfo->pageHeaderLabel" ) ?></TITLE>
    <script src="elbu.js"></script>
    <script>var guiLanguage = '<?= $gl->lang_set['tag'] ?>'</script>
    <?php  require 'style.inc.php';  ?>
    <?php if ( $javascript ) { ?>
      <script type="text/javascript"><!--
        <?= $javascript ?>
      //--></script>
    <?php } ?>
    <?php if ( $styles ) { ?>
      <style type="text/css"><!--
        <?= $styles ?>
      //--></style>
    <?php } ?>
  </HEAD>

  <BODY>
    <?php
      # this DIV enables the vertical flex layout of the whole page
      # (active only in mobile-friendly calendar view) and is closed in
      # trailer.inc.php
    ?>
    <div id="wholePage">
      <!-- flex layout container for the desktop page header -->
      <div class=mobileHidden>
        <TABLE style="width:            100%;
                      border:           1px solid #5B69A6;
                      background-color: #5B69A6;
                      border-spacing:   2px">
          <TR>
            <TD CLASS=banner rowspan=2>
              <span style="font-size:14pt; font-weight:bold"
              ><?= $club_home ? "<a href=\"$club_home\">$club_name</a>"
                              : $club_name ?><BR>
                <?php
                  if ( $info_link )
                    if ( $infohighlight &&
                         $news_seen < getParam('info_timestamp', 0) ) {
                      # mark info link as "new"
                      ?>
                        <A HREF="info_link.php<?= $url_args ?>" style="color: red"
                          ><img src="img/new_info.gif" alt="NEW">
                           Infoseite
                           <img src="img/new_info.gif" alt="NEW"></A>
                      <?php
                    } else {
                      ?>
                        <A HREF="<?= $info_link ?>">Infoseite</A>
                      <?php
                    }
                  else
                    echo $lang['mrbs'];
                ?>
              </span>
            </TD>
            <TD CLASS=banner VALIGN=MIDDLE colspan=2>
              <FORM ACTION="calendar.php" style="margin-bottom:0pt">
                <FONT SIZE=2>
                  <?= $club_input . $area_input ?>
                  <?php genDateSelector('', $day, $month, $year); ?>
                  <INPUT TYPE=SUBMIT VALUE="<?= $lang['goto'] ?>">
                </FONT>
              </FORM>
            </TD>
            <TD CLASS=banner VALIGN=MIDDLE ALIGN=CENTER>
              <A HREF="help.php<?= $url_args ?>"><?= $lang['help'] ?></A>
            </TD>
            <TD CLASS=banner VALIGN=MIDDLE ALIGN=CENTER>
              <FORM ACTION="search.php" style="margin-bottom:0pt">
                <?= $std_input ?>
                <?= $lang['search'] ?>: 
                <INPUT TYPE=TEXT NAME=search_str
                       VALUE="<?= $search_str ?>" SIZE=10>
              </FORM>
            </TD>
          </TR>
          <TR>
            <TD CLASS=banner VALIGN=MIDDLE ALIGN=CENTER>
              <?php
                if ( basename($_SERVER['SCRIPT_NAME']) != 'logout.php' ) {
                  ?>
                    <A HREF="logout.php<?= $url_args ?>&do_logout=0"><!--
                      --><?= $lang['logout'] ?></A>
                  <?php
                }
              ?>
            </TD>
            <TD CLASS=banner VALIGN=MIDDLE ALIGN=CENTER>
              <A HREF="admin_index.php<?= $url_args ?>"
                ><?= $lang[authGetUserLevel(true) >= USER_LEVEL_ADMIN
                       ? 'admin' : 'settings']?></A>
            </TD>
            <TD CLASS=banner VALIGN=MIDDLE ALIGN=CENTER>
              <A HREF="search.php<?= $url_args ?>&sel_owner=<?= $user ?>&sel_room=all&s_from=0&s_to=0&e_from_day=<?= date('d') ?>&e_from_month=<?= date('m') ?>&e_from_year=<?= date('Y') ?>&e_from=1&e_to=0&search_descr=&active=on&sel_booker=all&d_from=0&d_to=0&order1=name&order2=start_time&order3=room_name"><?= $lang['mybookings'] ?></A>
            </TD>
            <TD CLASS=banner VALIGN=MIDDLE ALIGN=CENTER>
              <A HREF="advanced_search.php<?= $url_args ?>"><!--
                --><?= $lang['adv_search'] ?></A>
            </TD>
          </TR>
  
          <?php
            # additional status information to be displayed in the header
            # bar
            if ( ! empty($systemInfo->pageHeaderLabel) ) {
              ?>
                <TR>
                  <TD CLASS=banner VALIGN=MIDDLE ALIGN=CENTER colspan=5>
                    <font color=#ff8000 size=4><b>
                      <?= $systemInfo->pageHeaderLabel ?>
                    </b></font>
                  </TD>
                </TR>
              <?php
            }
  
            if ( $production_status ) {
              echo "<TR>
                    <TD CLASS=banner VALIGN=MIDDLE ALIGN=CENTER
                        colspan=5>\n";
              switch ( $production_status ) {
                case 1:
                  echo '<font color=#ff0000 size=4><b>' .
                       $lang['test_phase'] . '</b></font>';
                  break;
                case 2:
                  echo '<font color=#008000 size=4><b>' .
                       $lang['prod_phase_1'] . '</b></font>';
                  break;
                default:
                  echo "<font color=\"$production_msg_color\" size=4><b>" .
                       $production_msg_text . '</b></font>';
                  break;
              }
              echo "</TD></TR>\n";
            }
          ?>
       
        </TABLE>
      </div><!-- end of desktop page header -->

      <!-- flex layout container for the mobile page header -->
      <div class="mobilePageHead mobileOnly">
        <!-- invisible left-side dropdown menu button spacer -->
        <div style="width: 24px"></div>
        <div style="flex-grow: 1; text-align: center">
          <?= $club_home ? "<a href=\"$club_home\">$club_name</a>"
                         : $club_name ?>
        </div>
        <div class=dropdownMenuButton>
          <!-- the dropdown menu button -->
          <div style="font-size: 1.7rem; line-height: 1.2"
               onClick="openDropdownMenu('mainMenu')">
            <!-- burger-menu-like Unicode chars U-2630 and U-2261 either
                 look ugly or cannot be displayed on older Android devices;
                 workaround: an SVG image -->
            <svg width=24 height=19
                 style="/* border: 1px solid green; */
                        vertical-align: 0%;">
              <defs>
                <line id="burgerLine" x1="2" x2="22"
                      style="stroke:         #5B69A6;
                             stroke-width:   3px;
                             stroke-linecap: round;"/>
              </defs>
              <use y="01.5" xlink:href="#burgerLine" />
              <use y="09.5" xlink:href="#burgerLine" />
              <use y="17.5" xlink:href="#burgerLine" />
            </svg>
          </div>
          <!-- wrapper for menu and page-covering curtain -->
          <div id=mainMenuWrapper>
            <!-- a "curtain" covering the page underneath the open header menu -->
            <div class=dropdownMenuCurtain
                 onClick="closeDropdownMenu('mainMenu')"></div>
            <!-- the dropdown menu -->
            <div class=dropdownMenu>
              <FORM class=dateSelectForm
                    onSubmit="closeDropdownMenu('mainMenu')"
                    ACTION="calendar.php" METHOD=GET>
                <?= "$club_input$area_input" ?>
                <?php genDateSelector('', $day, $month, $year,
                                      ['daynameAltPrefix' =>
                                       'mobHeadDateSel']); ?>
                <INPUT TYPE=SUBMIT VALUE="<?= $lang['goto'] ?>">
              </FORM>
              <?php
                # calendar-related menu items only in calendar views
                if ( function_exists('genCalendarSelections') )
                  genCalendarSelections();
              ?>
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
                 ><?= $lang[authGetUserLevel(true) >= USER_LEVEL_ADMIN
                        ? 'admin' : 'settings']?></A>
              </p>
              <p>
                <A onClick="closeDropdownMenu('mainMenu')"
                   HREF="help.php<?= $url_args ?>"><?= $lang['help'] ?></A>
              </p>
              <?php
                if ( basename($_SERVER['SCRIPT_NAME']) != 'logout.php' ) {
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
      </div><!-- end of mobile page header -->
      
      <?php
        if ( ! $gl->isScrollingWeekView ) {
          # container for page "body", i.e. contents without header
          # - needed for mobile-oriented layout with sticky page header
          #   as to keep header in-place when scrolling the page horizontally
          # - drawback if viewed in desktop browser: horizontal scrollbar
          #   is directly beneath the page contents, not (as expected) at the
          #   bottom of the browser window
          # - serves as intermediate solution until really mobile-oriented
          #   variants exist for all pages
          # - is closed in trailer.inc.php
          ?>
            <div id="pageBody"><!-- page body -->
          <?php
        }
      ?>
<?php
} # function print_header


function printError($arg) {
  global $gl;
  
  if ( is_array($arg) )
    # argument = array with error details
    $argArray = $arg;
  else
    # simplified call: argument = error message as plain text
    $argArray = ['msgPlain' => $arg];

  # default values
  $argArray += ['msgPlain' => null,
		'msgHtml'  => null,
		'heading'  => null];
  extract($argArray, EXTR_REFS); # unpack structure elements into variables

  # output error page
  print_header();
  
  echo '<h2>' . ($heading ? htmlEntit($heading) : 'Problem') . "</h2>\n";
  if ( $msgHtml ) echo "$msgHtml\n";
  if ( $msgPlain ) {
    # in this case, also error to logfile--relieves the caller
    logmsg(err, 1, $msgPlain);

    # output error message
    echo '<p>' . htmlEntit($msgPlain) . "</p>\n";
  }
  
  # output "back to previous page"
  echo "<p><a href=\"calendar.php$gl->url_args\">" .
       "{$gl->lang['returncal']}</a></p>";

  # finish page and processing
  require 'trailer.inc.php';
  ?>
    </body>
    </html>
  <?php
  exit;
} # function printError


// determine which browser
// currently supported return values:
//	Mozilla (open source Mozilla 5.0) = "Mozilla/5"
//	Netscape (3.X, 4.X) = "Mozilla/[3,4]"
//	MSIE (4.X) = "MSIE 4"
function get_web_browser () {
  if ( ereg ( 'MSIE [0-9]',    getenv ( 'HTTP_USER_AGENT' ) ) )
    return 'MSIE';
  if ( ereg ( 'Mozilla/[234]', getenv ( 'HTTP_USER_AGENT' ) ) )
    return 'Netscape';
  if ( ereg ( 'Mozilla/5',     getenv ( 'HTTP_USER_AGENT' ) ) )
    return 'Mozilla';
  return 'Uknown';
}


function browserType($name) {
  # open for later additions on demand
  return preg_match("/$name/ui", $_SERVER['HTTP_USER_AGENT'] ?? '');
}


/* original function unsuitable for us
function load_user_preferences () {
  global $login, $browser;

  $browser = get_web_browser ();

  // Note: default values are set in config.inc.php
  $res = mysql_query (
    "SELECT setting, value FROM cal_user_pref WHERE login = '$login'" );
  if ( $res ) {
    while ( $row = mysql_fetch_array ( $res ) ) {
      $cmd = "\$GLOBALS[$row[0]] = \"$row[1]\";";
      eval ( $cmd );
    }
    mysql_free_result ( $res );
  }
}
*/

function load_user_preferences() {
  global $gl, $club, $userclub, $user, $news_seen, $auth;

  logmsg(ent, 2, '--> load_user_preferences()');
  
  # load previously used view type
  # (the opposite is done in setCurrentViewtype() in week_day.inc.php)
  $res = db_query("SELECT * FROM `user`
		    WHERE club = '$userclub'
		      AND id = '" . db_escape_string($user) . "'");
  if ( $row = $res->fetch_assoc() ) {
    switch ( $row['viewtype'] ) {
      # These are the legacy view codes which indicate that the user
      # is visiting the "new" calendar the first time. The user shall
      # now be presented the new standard view; therefore, these values
      # are mapped to the default value below.
      #case 0:  $gl->viewType = 'legacyDay';      break;
      #case 1:  $gl->viewType = 'legacyWeekText'; break;
      #case 2:  $gl->viewType = 'legacyWeekGr';   break;
      # the new, mobile-friendly view types
      case  3:  $gl->viewType = 'text';    break;
      case  4:  $gl->viewType = 'images';  break;
      case  5:  $gl->viewType = 'imgBar';  break;
      case  6:  $gl->viewType = 'imgBox';  break;
      case  7:  $gl->viewType = 'svgBar';  break;
      case  8:  $gl->viewType = 'svgBox';  break;
      case  9:  $gl->viewType = 'ruler';   break;
      # These are the new codes for the legacy view types which can be
      # stored as preference on explicit request by the user.
      case 10:  $gl->viewType = 'legacyDay';      break;
      case 11:  $gl->viewType = 'legacyWeekText'; break;
      case 12:  $gl->viewType = 'legacyWeekGr';   break;
      default:  $gl->viewType = 'ruler';
    }
    $news_seen = $row['info_seen'];
  }
  logmsg(ent, 2, '<-- load_user_preferences()');
}

function getDateTimeObjFromShortStr($timeStr) {
  # $timeStr = YYYYMMDDHHMMSS or right-truncated part thereof, localtime

  # pad time string to complete time spec
  $timeStrComplete = substr_replace('00010101000000',
				    $timeStr, 0, strlen($timeStr));

  if ( $oDateTime = date_create_from_format('YmdHis', $timeStrComplete) )
    return $oDateTime;

  else # error in source time spec
    printError(['msgHtml' => langMsg('time_spec_invalid', $timeStr)]);
}

function formatTimeFromShortStr($timeStr, $formatArg) {
  # $timeStr = YYYYMMDDHHMMSS or right-truncated part thereof, localtime

  # errors in time spec are taken care of therein
  $oDateTime = getDateTimeObjFromShortStr($timeStr);
  
  if ( is_array($formatArg) ) {
    # map format strings to formatted time strings
    foreach ( $formatArg as $formatStr )
      $result[] = $oDateTime->format($formatStr);
    return $result;

  } else
    # $formatArg is single formatting string
    return $oDateTime->format($formatArg);
}

function get_sunday_before ( $year, $month, $day ) {
  $weekday = date ( 'w', mktime ( 0, 0, 0, $month, $day, $year ) );
  $newdate = mktime ( 0, 0, 0, $month, $day - $weekday, $year );
  return $newdate;
}

//
// Print all the calendar entries for the specified user for the
// specified date.  If we are display data from someone other than
// the logged in user, then check the access permission of the entry.
//
function print_date_entries ( $date, $user, $hide_icons ) {
  // removed this layout hack and replaced with css code
  //print "<IMG SRC=\"spacer.gif\" ALIGN=\"right\" WIDTH=1 HEIGHT=75 ALT=\"\">\n";
  //print "<IMG SRC=\"spacer.gif\" WIDTH=75 HEIGHT=1 ALT=\"\"><BR>\n";
  print '<FONT SIZE="-1">';
  if ( ! $hide_icons ) {
    print '<A HREF="edit_entry.php?';
    if ( strcmp ( $user, $GLOBALS['login'] ) )
      print "user=$user&";
    print 'year=' . date ( 'Y', $date ) .
      '&month=' . date ( 'm', $date ) . '&day=' . date ( 'd', $date  ) . '">' .
      '<IMG SRC="img/new.gif" WIDTH=10 HEIGHT=10 ALT="New Entry" BORDER=0 ALIGN=right>' .
      '</A>';
  }
  print '[' . date ( 'd', $date ) . ']';
  print '<BR>\n';
  $sql = "SELECT cal_entry.id, cal_entry.name, cal_entry.priority, " .
    "cal_entry.time, cal_entry_user.status, cal_entry.create_by, " .
    "cal_entry.access " .
    "FROM cal_entry, cal_entry_user " .
    "WHERE cal_entry.id = cal_entry_user.id AND " .
    "cal_entry_user.login = '" . $user . "' AND " .
    "cal_entry.date = '" . date ( "Y-m-d", $date ) . "'";
  if ( $GLOBALS["DISPLAY_UNAPPROVED"] = "N" )
    $sql .= " AND cal_entry_user.status = 'A'";
  $sql .= " ORDER BY cal_entry.time";
  //print "SQL: $sql<BR>";
  $res = mysql_query ( $sql );
  if ( $res ) {
    echo "<NOBR>";
    while ( $row = mysql_fetch_array ( $res ) ) {
      if ( ! $hide_icons ) {
        echo "<A HREF=\"view_entry.php?id=$row[0]\" onMouseOver=\"window.status='View this entry'; return true;\"><IMG SRC=\"circle.gif\" WIDTH=5 HEIGHT=7 ALT=\"view icon\" BORDER=0></A>";
      }
      if ( $row[4] == "W" ) echo "<FONT COLOR=\"$GLOBALS[UNAPPROVED_COLOR]\">";
      if ( $row[2] == 3 ) echo "<B>";
      if ( strlen ( $row[3] ) ) {
        $list = explode(':', $row[3] );
        if ( $GLOBALS["TIME_FORMAT"] == "24" ) {
          printf ( "%02d:%02d", $list[0], $list[1] );
        } else {
          $h = $list[0] % 12;
          if ( $h == 0 ) $h = 12;
          echo $h;
          if ( $list[1] > 0 )
            printf ( ":%02d", $list[1] );
          echo $list[0] < 12 ? "am" : "pm";
        }
        echo "&gt;";
      }
      echo "</NOBR>";
      if ( $GLOBALS["login"] != $user && $row[6] == 'R' )
        echo "(PRIVATE)";
      else
        echo $htmlEntit ( $row[1] );
      //if ( ! $hide_icons ) {
      //  echo "<A HREF=\"view_entry.php?id=$row[0]\" onMouseOver=\"window.status='View this entry'; return true;\"><IMG SRC=\"view.gif\" WIDTH=10 HEIGHT=10 ALT=\"view icon\" BORDER=0></A>\n";
      //  if ( $row[5] == $GLOBALS["login"] || strlen ( $single_user_login ) > 0
      //    || $GLOBALS["is_admin"] = "Y" )
      //    echo "<A HREF=\"edit_entry.php?id=$row[0]\" onMouseOver=\"window.status='Edit this entry'; return true;\"><IMG SRC=\"edit.gif\" WIDTH=10 HEIGHT=10 ALT=\"edit icon\" BORDER=0></A>\n";
        //echo "<A HREF=\"del_entry.php?id=$row[0]\" onMouseOver=\"window.status='Delete this entry'; return true;\" onClick=\"return confirm('Are you sure\\nyou want to\\ndelete this entry?');\"><IMG SRC=\"delete.gif\" WIDTH=10 HEIGHT=10 ALT=\"delete icon\" BORDER=0></A>\n";
      //}
      if ( $row[2] == 3 ) echo "</B>";
      if ( $row[4] == "W" ) echo "</FONT>";
      echo "<BR>";
    }
  }
  mysql_free_result ( $res );
  print "</FONT>";
}


// display a link to any unapproved events
function display_unapproved_events ( $user ) {
  $sql = 'SELECT COUNT(id) FROM cal_entry_user ' .
    "WHERE status = 'W' AND login = '$user'";
  //print "SQL: $sql<BR>";
  $res = mysql_query ( $sql );
  if ( $res ) {
    if ( $row = mysql_fetch_array ( $res ) ) {
      if ( $row[0] > 0 )
        printf ( "You have <A HREF=\"list_unapproved.php\">%d unapproved %s</A><BR>\n", $row[0], ( $row[0] > 1 ? "events" : "event" ) );
    }
    mysql_free_result ( $res );
  }
}


// display a time in either 12 or 24 hour format
function display_time($time) {
  list($hour, $min) = explode(':', $time);
  if ( $GLOBALS['TIME_FORMAT'] == '12' ) {
    $ampm = $hour >= 12 ? 'pm' : 'am';
    $hour %= 12;
    if ( $hour == 0 )
      $hour = 12;
    $ret = sprintf('%d:%02d%s', $hour, $min, $ampm);
  } else {
    $ret = sprintf('%d:%02d',   $hour, $min);
  }
  return $ret;
}

// convert a date from MySQL date format "1999-12-31" into "31 Dec 1999"
function mysql_date_to_str ( $indate ) {
  if ( strlen ( $indate ) > 0 ) {
    $list = explode('-', $indate);
    $d    = mktime (0, 0, 0, $list[1], $list[2], $list[0]);
    #return strftime('%A, %B %d, %Y', $d); # PHP < 8.0
    return timeString($d, 'EEEE, MMMM dd, y');
  } else {
    #return strftime('%A, %B %d, %Y'); # PHP < 8.0
    return timeString(time(), 'EEEE, MMMM dd, y');
  }
}

// Define an array to use to jumble up the key
$offsets = array ( 31, 41, 59, 26, 54 );


function hextoint ( $val ) {
  if ( ! strlen ( $val ) )
    return 0;
  switch ( strtoupper ( $val ) ) {
    case '0': return 0;
    case '1': return 1;
    case '2': return 2;
    case '3': return 3;
    case '4': return 4;
    case '5': return 5;
    case '6': return 6;
    case '7': return 7;
    case '8': return 8;
    case '9': return 9;
    case 'A': return 10;
    case 'B': return 11;
    case 'C': return 12;
    case 'D': return 13;
    case 'E': return 14;
    case 'F': return 15;
  }
  return 0;
}

// Extract a user's name from a session id
// This is a lame attempt at security.  Otherwise, users would be
// able to edit their cookies.txt file and set the username in plain
// text.
// $instr is a hex-encoded string. "Hello" would be "48656c6c6f".
function decode_string ( $instr ) {
  $orig = '';
  for ( $i = 0; $i < strlen ( $instr ); $i += 2 ) {
    $ch1 = substr ( $instr, $i, 1 );
    $ch2 = substr ( $instr, $i + 1, 1 );
    $val = hextoint ( $ch1 ) * 16 + hextoint ( $ch2 );
    $j = $i % count ( $offsets );
    $newval = $val + $offsets[$j];
    $newval %= 256;
    $orig .= chr ( $val );
  }
  return $orig;
}

function encode_string ( $instr ) {
  $ret = '';
  for ( $i = 0; $i < strlen ( $instr ); $i++ ) {
    $ch1 = substr ( $instr, $i, 1 );
    $val = ord ( $ch1 );
    $j = $i % count ( $offsets );
    $newval = $val + $offsets[$j];
    $newval %= 256;
    $ret .= bin2hex ( chr ( $newval ) );
  }
  return $ret;
}


function timeString($t, $format = 0)
# format time according to language choice
# -> on occasion, this has to be made controllable more modularly
{
  global $lang, $lang_set;

  # this initialization of a static variable by a non-constant expression
  # works as of PHP 8.1 (although the PHP doc says it's as of 8.3,
  # see https://www.php.net/manual/en/language.variables.scope.php#language.variables.scope.static)
  static $oDateFormatter = new IntlDateFormatter(NULL);

  if ( is_int($format) ) {
    # numeric arg denotes one of the following predefined, localized
    # formats
    switch ( $format ) {
      case 0:
        # numerical date and time, without seconds
        switch ( $lang_set['tag'] ) {
          case 'de':
            $oDateFormatter->setPattern('dd.MM.yy, HH:mm');
            break;
          default:
            $oDateFormatter->setPattern('y-MM-dd, HH:mm aaaa');
        }
        break;
        
      case 1:
        # numerical date and time with seconds
        switch ( $lang_set['tag'] ) {
          case 'de':
            $oDateFormatter->setPattern('dd.MM.yy, HH:mm:ss');
            break;
          default:
            $oDateFormatter->setPattern('y-MM-dd, HH:mm:ss aaaa');
        }
        break;
        
      case 2:
        # day (w/o leading zero) and month abbreviation, for trailer
        switch ( $lang_set['tag'] ) {
          case 'de': $oDateFormatter->setPattern("d'.&nbsp;'LLL"); break;
          default:   $oDateFormatter->setPattern("LLL'&nbsp;'d");
        }
        break;
        
      case 3:
        # date – incl. abbr. weekday – and time, without seconds
        switch ( $lang_set['tag'] ) {
          case 'de':
            $oDateFormatter->setPattern("eee, dd.MM.yy, HH:mm 'Uhr'");
            break;
          default:
            $oDateFormatter->setPattern('eee y-MM-dd, HH:mm aaaa');
        }
        break;
        
      case 4:
        # format for day header in week view table: abbrev. weekday,
        # abbrev. month, and year, each on a line itself
        switch ( $lang_set['tag'] ) {
          case 'de':
            $oDateFormatter->setPattern("eee'<br>'dd.'<br>'LLL.");
            break;
          default:
            $oDateFormatter->setPattern("eee.'<br>'LLL.'<br>'dd");
        }
        break;
        
      case 5:
        # numerical date (German: w/ 2-digit year)
        switch ( $lang_set['tag'] ) {
          case 'de': $oDateFormatter->setPattern('dd.MM.yy'); break;
          default:   $oDateFormatter->setPattern('y-MM-dd');
        }
        break;
        
      case 6:
        # numerical date and time, without year and seconds
        switch ( $lang_set['tag'] ) {
          case 'de':
            $oDateFormatter->setPattern('dd.MM. HH:mm');
            break;
          default:
            $oDateFormatter->setPattern('MM-dd, HH:mm aaaa');
        }
        break;
        
      case 7:
        # format for day header in mobile day view table
        switch ( $lang_set['tag'] ) {
          case 'de':
            $oDateFormatter->setPattern("eee,'&nbsp;'dd.'&nbsp;'LLL.");
            break;
          default:
            $oDateFormatter->setPattern("eee.,'&nbsp;'LLL.'&nbsp;'dd");
        }
        break;
        
      case 8:
        # numerical time (24 hours), without seconds
        $oDateFormatter->setPattern('HH:mm');
        break;
        
      case 9:
        # abbreviated weekday (German: with period)
        $oDateFormatter->setPattern('eee');
        break;
        
      case 10:
        # format for day header in mobile-friendly week view table (see also 4);
        # target: as short as possible as to make the header column as narrow
        # as possible
        static $cachedYear, $formatString;
  
        # The year number shall be omitted for the current year. Date formatting
        # therefore depends on the given year and the GUI language. Since the
        # language never changes during script execution and the year changes
        # only rarely, we cache the given year and recompile the date format
        # only when the year has changed since the previous call.
        $givenYear = date('Y', $t);
        
        if ( ! isset($cachedYear) || $cachedYear != $givenYear ) {
          $cachedYear = $givenYear; # cache year for subsequent call
          $printYear  = $givenYear != date('Y');
  
          switch ( $lang_set['tag'] ) {
            case 'de':
              $formatString = 'ccc '  # 2-letter weekday abbrev. w/o period
                            . 'd.M.'  # <day>.<month>. w/o leading zeroes
                            . ($printYear ? 'yy' : ''); # 2-digit year
              break;
  
            default:
              # various resources suggest that there is no worldwide-used,
              # consistent English date writing format; therefore we arbitrarily
              # choose one that is at least mathematically logical: [Y/]m/d
              $formatString = 'cccccc ' # 2-letter weekday abbrev. w/o period
                            . ($printYear ? 'yy/' : '') # 2-digit year
                            . 'M/d';    # <month>/<day> w/o leading zeroes
          }
        }
        $oDateFormatter->setPattern($formatString);
        break;
  
      case 11:
        # date with non-abbreviated weekday and month name (for day view header)
        switch ( $lang_set['tag'] ) {
          case 'de':
            $oDateFormatter->setPattern('eeee, d. MMMM y');
            break;
          default:
            $oDateFormatter->setPattern('eeee, MMMM d, y');
        }
        break;
    }
  }

  else {
    # use non-numeric argument directly as IntlDateFormatter format pattern
    $oDateFormatter->setPattern($format);
  }

  return $oDateFormatter->format($t);
} # function timeString()


function durationString($duration, $format = 0)
# $duration is assumed to be a number of seconds
{
  global $lang;
  
  if ( $duration == 0 ) return '0 ' . $lang['minutes'];
  
  $seconds = $duration % 60; $duration = ($duration - $seconds) / 60;
  $minutes = $duration % 60; $duration = ($duration - $minutes) / 60;
  $hours   = $duration % 24; $duration = ($duration - $hours  ) / 24;
  $days    = $duration;

  $result = '';

  switch ( $format ) {
    case 1:
      # short format for booking overlap table
      $result = $hours + 24 * $days . ' ' . $lang['hours_abbr'];
      if ( $minutes )
	$result .= ' ' . $minutes   . ' ' . $lang['minutes_abbr'];
      if ( $seconds )
	$result .= ' ' . $seconds   . ' ' . $lang['seconds_abbr'];
      break;
      
    case 2:
      # short format for search result table
      if ( $days )
	$result  = $days    . '&nbsp;' . $lang['days_abbr'];
      if ( $hours )
	$result .= ( $result ? '&nbsp;' : '' )
		.  $hours   . '&nbsp;' . $lang['hours_abbr'];
      if ( $minutes )
	$result .= ( $result ? '&nbsp;' : '' )
		.  $minutes . '&nbsp;' . $lang['minutes_abbr'];
      if ( $seconds )
	$result .= ( $result ? '&nbsp;' : '' )
		.  $seconds . '&nbsp;' . $lang['seconds_abbr'];
      break;
      
    default: # includes '0'
      if ( $days )   $result  = $days . ' ' . $lang['days'];
      if ( $hours )
	$result .= ( $result ? ', ' : '' ) . $hours   . ' ' . $lang['hours'];
      if ( $minutes )
	$result .= ( $result ? ', ' : '' ) . $minutes . ' ' . $lang['minutes'];
      if ( $seconds )
	$result .= ( $result ? ', ' : '' ) . $seconds . ' ' . $lang['seconds'];
  }
  
  return $result;
}


function toTimeString(&$dur, &$units)
{
  if($dur >= 60)
  {
    $dur /= 60;
    
    if($dur >= 60)
    {
      $dur /= 60;
      
      if(($dur >= 24) && ($dur % 24 == 0))
      {
	$dur /= 24;
	
	if(($dur >= 7) && ($dur % 7 == 0))
	{
	  $dur /= 7;
	  
	  if(($dur >= 52) && ($dur % 52 == 0))
	  {
	    $dur  /= 52;
	    $units = 'years';
	  }
	  else
	    $units = 'weeks';
	}
	else
	  $units = 'days';
      }
      else
	$units = 'hours';
    }
    else
	    $units = 'minutes';
  }
  else
    $units = 'seconds';
}


function langMsg($key, ...$replacements) {
  global $gl;

  if ( empty($replacements) )
    # return stored message as-is
    return $gl->lang[$key] . $replacements[2];

  else # replacement texts for placeholders are given
    return preg_replace_callback(
             '/&(&|\d)/u', # find &&, &1, &2, ..., &9
             function($matches) use ($replacements) {
               if ( $matches[1] == '&' )
                 return '&';
               else
                 # take replacement with number given in placeholder,
                 # re-based from 1-based placeholder counting
                 # to 0-based array counting
                 return $replacements[$matches[1] - 1];
             },
             $gl->lang[$key]);
}


#function nonBreak($s) {
#  # turn spaces into non-breaking HTML spaces
#  return str_replace(' ', '&nbsp;', $s);
#}


function toUpperCaseGermanDoubleS($text) {
  # In former times, when the ELBU application and its data were
  # latin1-encoded, user IDs (and some other "user-visible" key texts)
  # were normalized to uppercase spelling--except for the German double s 'ß'
  # which was kept lowercase. (This probably was a property of PHP's
  # strtoupper function.)
  #
  # Existing user IDs are still stored that way in the database and used
  # consciously by the users and groups (also outside ELBU itself, e.g. in
  # the billing systems). To avoid a big hassle for "publicly" migrating
  # those user IDs to the--yet linguistically correct--uppercase spelling
  # with 'SS' instead of 'ß', we keep the legacy spelling normalization.
  #
  # This function emulates this normalization by converting everything
  # but 'ß' to uppercase.

  if ( $text === null ) return null; # catch pathological case
  
  return join('ß', array_map('mb_strtoupper', mb_split('ß', $text)));
} # function userIdToUpperCase()


function genDateSelector($prefix, $day, $month, $year, $optionalArgs = [])
{
  global $gl, $lang;

  # process optional arguments
  # (as of PHP 8, this should be replaced by real named arguments)
  #
  # set defaults
  $optionalArgs += [
    'daynameAltPrefix' => null
  ];  
  extract($optionalArgs, EXTR_REFS); # unwrap into local variables

  # if multiple date selectors with the same name prefix exist
  # (for the time being, the only such doublet is the date navigation form
  # in the desktop als well as in the mobile page header), the element IDs
  # of the weekday name displays must be made unique; for this, an alternative
  # prefix may be given as argument here
  $daynameFieldIdPrefix = $daynameAltPrefix ?? $prefix;

  if ( $day   == 0 ) $day   = date('d');
  if ( $month == 0 ) $month = date('m');
  if ( $year  == 0 ) $year  = date('Y');

  # prepend a field for the weekday name which is updated automatically
  # whenever the date choice is changed; it is initially empty (and therefore
  # invisible) and remains thus if Javascript is deactivated
  echo "<span id=dateSelDayname$daynameFieldIdPrefix " .
             'style="display: inline-block; ' .
                    # enforce fixed width for the dayname field so
                    # differently wide values do not make lists of date
                    # selectors ragged-right;
                    # accommodate for the unevenly wide day name
                    # abbreviations in the supported GUI languages
                    # (especially since the English ones have 3 letters)
                    "width: $lang[dayname_abbrev_width]em\"></span>";
  
  echo "<SELECT NAME=\"{$prefix}day\"" .
       "onchange=\"setDateSelDayname('$daynameFieldIdPrefix')\">\n";
  
  for ( $i = 1; $i <= 31; $i++ )
    echo '<OPTION' . ($i == $day ? ' SELECTED' : '') . ">$i\n";
  
  echo '</SELECT>';
  echo "<SELECT NAME=\"{$prefix}month\"" .
       "onchange=\"setDateSelDayname('$daynameFieldIdPrefix')\">\n";

  for ( $i = 1; $i <= 12; $i++ )
  {
    #$m = strftime('%b', mktime(0, 0, 0, $i, 1, $year)); # PHP < 8.0
    $m = timeString(mktime(0, 0, 0, $i, 1, $year), 'LLL');
    
    print "<OPTION VALUE=\"$i\"" . ($i == $month ? ' SELECTED' : '') . ">$m\n";
  }
  
  echo '</SELECT>';
  echo "<SELECT NAME=\"{$prefix}year\" " .
       "onchange=\"setDateSelDayname('$daynameFieldIdPrefix')\">\n";
  
  #$min = min($year, date('Y')) - 1;
  #$max = max($year, date('Y')) + 3;

  $min = min($year, date('Y') - 1);
  $max = max($year, date('Y') + 3);

  ## firmly restrict selectable years: this year and the previous or next one,
  ## depending on which half of the year we're in
  #if ( $month <= 6 ) {
  #  $min = $year - 1;
  #  $max = $year;
  #} else {
  #  $min = $year;
  #  $max = $year + 1;
  #}
  for ( $i = $min; $i <= $max; $i++ )
    print '<OPTION' . ($i == $year ? ' SELECTED' : '') . ">$i\n";
  
  echo '</SELECT>';
  ?><script>setDateSelDayname('<?= $daynameFieldIdPrefix ?>')</script><?php
}


function genTimeSelector($prefix, $hour, $minute)
{
  global $resolution;
  
  $minute_step = $resolution / 60;

  if ( $hour   < 0 ) $hour   = date('h');
  if ( $minute < 0 ) $minute = date('M') - date('M') % $minute_step;
  
  echo "<SELECT NAME=\"{$prefix}hour\">\n";
  
  for ( $i = 0; $i < 24; $i++ )
    echo '<OPTION' . ($i == $hour ? ' SELECTED' : '') . '>' .
	 sprintf('%02d', $i) . "\n";
  
  echo '</SELECT>';
  echo "<SELECT NAME=\"{$prefix}minute\">\n";

  for ( $i = 0; $i < 60; $i += $minute_step )
    print '<OPTION' . ($i == $minute ? ' SELECTED' : '') . '>' .
	  sprintf('%02d', $i) . "\n";
  
  echo '</SELECT>';
}


# Check, based upon start_time and Min_storno, if the entry can be
# deleted or must be storno'ed
# return: 0 if can be deleted (without storno costs)
#         1 if storno costs

function do_storno($start_time, $end_time, $new_id = -1, $room_id = -1) {
  global $storno_allowed_before, $club, $now;

  logmsg(ent, 2, '--> do_storno(' . logTime($start_time) .
		 ", $new_id, $room_id)");
  
  logmsg(dbg, 2, 'Now:            ' . timeString($now, 'y-MM-dd HH:mm:ss'));
  logmsg(dbg, 2, 'Start time:     ' . timeString($start_time,
                                                       'y-MM-dd HH:mm:ss'));
  logmsg(dbg, 2, 'Difference:     ' . durationString($start_time - $now));
  logmsg(dbg, 2, 'Storno allowed: ' . durationString($storno_allowed_before));

  // no storno at all
  if ( $storno_allowed_before == -1 ) {
    logmsg(dbg, 1, 'No storno allowed');
    logmsg(ent, 2, '<-- do_storno(0)');
    return 0;
  }
  if ( $start_time < $now + $storno_allowed_before ) {
    # if new booking is a superset of old one ...
    if ( $new_id > 0                                   &&
	 is_array($new = selectSingleBooking($new_id)) &&
	 $new['room_id']    == $room_id                &&
	 $new['start_time'] <= $start_time             &&
	 $new['end_time']   >= $end_time ) {
      # ... then deletion without storno is allowed
      logmsg(dbg, 1, 'Too late for deletion, ' .
		     'but new booking completely covers old one');
      logmsg(ent, 2, '<-- do_storno(0)');
      return 0;
    } else {
      logmsg(dbg, 1, 'Too late for storno');
      logmsg(ent, 2, '<-- do_storno(1)');
      return 1;
    }
  } else {
    logmsg(dbg, 1, 'Storno okay');
    logmsg(ent, 2, '<-- do_storno(0)');
    return 0;
  }
}


function set_date_if_unset() {
  global $gl;
  # these can be made local as soon as $gl is used throughout
  global $day, $month, $year, $date_url, $date_input;

  # first check for day/month/year arguments; they're valid only in combination
  if ( ($day   = check_arg('day',   '/^\d{1,2}$/')) &&
       ($month = check_arg('month', '/^\d{1,2}$/')) &&
       ($year  = check_arg('year',  '/^\d{4}$/')) ) {
    $dateArgFound = true;
    $dateAsStr    = sprintf('%04d%02d%02d', $year, $month, $day);
  }
  # next check for single date argument (with strict format YYYYMMDD)
  elseif ( $dateAsStr = check_arg('date', '/^\d{8}$/') ) {
    $dateArgFound = true;
    list($year, $month, $day) =
      formatTimeFromShortStr($dateAsStr, ['Y', 'm', 'd']);
  } else {
    # no date given --> assume today
    $dateArgFound = false;
    $day          = date('d');
    $month        = date('m');
    $year         = date('Y');
    # let $date_url and $date_input unset in this case (see below)
  }

  # set explicit date arguments only if other day than today chosen
  if ( $dateArgFound &&
       ($day != date('d') || $month != date('m') || $year != date('Y')) ) {
    $date_url   = "&date=$dateAsStr";
    $date_input = "<INPUT TYPE=HIDDEN NAME=\"date\" VALUE=\"$dateAsStr\">";
  }

  # insert data in global data collection
  # (copies are okay instead of references since this data won't change
  # afterwards)
  $gl->setValues(['day'        => $day,
		  'month'      => $month,
		  'year'       => $year,
		  'date_url'   => $date_url,
		  'date_input' => $date_input]);

  set_standard_params();
}


function set_area_if_unset() {
  global $gl;
  # these can be made local as soon as $gl is used throughout
  global $area, $area_url, $area_input;

  if ( $area = check_arg('area', '/^\d+$/') ) {
    # area parameter given explicitly
    $area_url   = "&area=$area";
    $area_input = "<INPUT TYPE=HIDDEN NAME=\"area\" VALUE=\"$area\">";
    # let $area_url and $area_input unset in all other cases

  } elseif ( ! (club_defined() &&
		# just select some area, provided at least one is defined
		$area = db_query("select id from `area`
				   where club = '$gl->club'",
				 DB_RETURN_SINGLE_VALUE)) )
    # club invalid or no area exists
    $area = -1;

  # insert data in global data collection
  # (copies are okay instead of references since this data won't change
  # afterwards)
  $gl->setValues(['area'       => $area,
		  'area_url'   => $area_url,
		  'area_input' => $area_input]);

  set_standard_params();
}


function set_standard_params() {
  # prepare combined club, area, and date specification as URL arguments
  global $gl;
  # these can be made local as soon as $gl is used throughout
  global $url_args, $std_input;

  $url_args  = "$gl->club_url$gl->area_url$gl->date_url";
  $std_input =   $gl->club_input .
	       ( $gl->area_input ? "\n$gl->area_input" : '' ) .
	       ( $gl->date_input ? "\n$gl->date_input" : '' );

  # insert data in global data collection
  # (copies are okay instead of references since this data won't change
  # afterwards)
  $gl->setValues(['url_args'  => $url_args,
		  'std_input' => $std_input]);
}


function str_fit($s, $length) {
  # truncate or pad $s to $length, depending on its original length
  if ( mb_strlen($s) > $length )
    return mb_substr($s, 0, $length);
  else
    # Shouldn't this be mb_..., too? But there is no mb_str_pad() ... See:
    # https://stackoverflow.com/questions/14773072/php-str-pad-unicode-issue
    return str_pad($s, $length);
}


function club_defined($c = '') {
  global $club, $cfg_path_clubs;
  
  # club exists if club-specific config file exists
  if ( $c == '' ) $c = $club;
  return file_exists("$cfg_path_clubs/$club.inc.php");
}


function selectSingleBooking($id) {
  global $club;

  # first check for somehow invalid ID (NULL, FALSE, 0, '')
  if ( ! (isset($id) && $id) )
    return NULL; # use exception here later

  elseif ( $row = db_query("SELECT * from `entry_complete`
			     WHERE club = '$club'
			       AND id   = $id",
			   DB_RETURN_SINGLE_ROW_ASSOC) ) {
    # this special action on an empty trip_end value
    # can be dropped as soon as no old bookings exist any longer
    if ( empty($row['trip_end']) )
      # no separate booking end time specified -> set to e-charging end time
      $row['trip_end'] = $row['end_time'];

    return $row;
  }

  else {
    logmsg(dbg, 1, "No booking found with id $id");
    return NULL; # use exception here later
  }
}


function getRoomArea($id)
{
  global $club;
  
  return db_query("SELECT area_id FROM `room` WHERE club = '$club'
						AND id = $id",
		  DB_RETURN_SINGLE_VALUE);
}


function getRoomName($id)
{
  global $club;
  
  return db_query("SELECT room_name FROM `room` WHERE club = '$club'
						  AND id = $id",
		  DB_RETURN_SINGLE_VALUE);
}


function getUserDescr($id, $uclub = NULL)
{
  global $userclub;

  if ( ! isset($uclub) ) $uclub = $userclub;
  
  return db_query("SELECT description FROM `user`
		    WHERE club = '$uclub'
		      AND id = '" . db_escape_string($id) . "'",
		  DB_RETURN_SINGLE_VALUE);
}


function getRoomNameDescr($id)
{
  global $club;
  
  if ( $row = db_query("SELECT room_name, description FROM `room`
			 WHERE club = '$club' AND id = $id",
		       DB_RETURN_SINGLE_ROW_ASSOC) )
    return "$row[room_name] ($row[description])";
}


function getAreaName($id)
{
  global $club;
  
  return db_query("SELECT area_name FROM `area` WHERE club = '$club'
						  AND id   = $id",
		  DB_RETURN_SINGLE_VALUE);
}


function printBookedFor($b)
# output booking's user name and user's club, if different from current club
{
  global $club;

  return ( $club == $b['userclub'] ? ''
                                   : mb_strtoupper($b['userclub']) . '-' ) .
	 $b['name'];
}


function myQuote($s)
# map double quotes to single quotes, for XML output
{
  return strtr($s, '"', "'");
}


function setParam($name, $value)
{
  global $club;

  # first try to set the existing entry
  if ( db_query("UPDATE `param`
		    SET value = '" . db_escape_string($value) . "'
		  WHERE club  = '$club'
		    AND name  = '$name'") == 0 )
    # no entry changed -> insert newly
    db_query("INSERT INTO `param`
		     (  club,    name,                   value)
	      VALUES ('$club', '$name', '" . db_escape_string($value) . "')");
}

function getParam($paramName, $defaultValue = NULL)
{
  global $club;
  
  if ( ($retVal = db_query("SELECT value FROM `param`
			     WHERE club = '$club'
			       AND name = '$paramName'",
			   DB_RETURN_SINGLE_VALUE)) != NULL )
    return $retVal;
  else
    return $defaultValue;
}


function check_arg($name, $regexp = FALSE, $default_value = NULL)
{
  if ( ! isset($_REQUEST[$name]) ) return $default_value;

  # trim surrounding whitespace
  $value = trim($_REQUEST[$name]);

  if ( $regexp )
    # check regex given -> must match, otherwise return default
    if ( preg_match($regexp, $value) )
      return $value;
    else
      return $default_value;

  else
    # no regex given -> check if valid UTF-8 (source:
    # https://stackoverflow.com/questions/1523460/ensuring-valid-utf-8-in-php)
    if ( preg_match(
           '/^ (?: [\x09\x0A\x0D\x20-\x7E]            # ASCII
                 | [\xC2-\xDF][\x80-\xBF]             # non-overlong 2-byte
                 | \xE0[\xA0-\xBF][\x80-\xBF]         # excluding overlongs
                 | [\xE1-\xEC\xEE\xEF][\x80-\xBF]{2}  # straight 3-byte
                 | \xED[\x80-\x9F][\x80-\xBF]         # excluding surrogates
                 | \xF0[\x90-\xBF][\x80-\xBF]{2}      # planes 1-3
                 | [\xF1-\xF3][\x80-\xBF]{3}          # planes 4-15
                 | \xF4[\x80-\x8F][\x80-\xBF]{2}      # plane 16
               ) *$/xs', $value) )
      return $value;
    else
      # no valid UTF-8 (should not happen if input comes from webpage form
      # delivered by ourselves)
      return $default_value;
} # function check_arg()


function htmlEntit($str) {
  # convert HTML "active chars" only, including single + double quotes
  # (for usage in "<input value="...">"), but no other non-ASCII characters
  return htmlspecialchars($str, ENT_QUOTES | ENT_HTML5);
}
$htmlEntit = 'htmlEntit';


# when a club token has been renamed (REMOVE AFTERWARDS)
function resolve_club_alias($iClub) {
  global $club_alias;

  return isset($club_alias[$iClub]) ? $club_alias[$iClub] : $iClub;
}

?>
