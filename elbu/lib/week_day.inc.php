<?php

require 'mincals.inc.php';
#require 'mrbs_sql.inc.php';


#
# common routines for all calendar views
#
function setCurrentViewtype() {
  global $gl, $userclub, $user, $viewphp;
  
  # store current view type as default if necessary
  # (the opposite is done in load_user_preferences() in fucnctions.inc.php)
  $viewTypeChanged = false;
  $active_viewphp  = basename($_SERVER['PHP_SELF']);
  if ( $viewphp != $active_viewphp ) {
    $viewTypeChanged = true;
    $viewphp         = $active_viewphp;
    switch ( $viewphp ) {
      case 'day.php':         $viewtype_no = 0;  break;
      case 'week_text.php':   $viewtype_no = 1;  break;
      #case 'week.php':   # see below
      #case 'week_gr.php':    # is the default anyway
      default:                $viewtype_no = 2;
    }
  }
  if ( $active_viewphp == 'week.php' ) {
    # further distinguish the mobile-friendly time displays
    $requestedViewType = check_arg('weekViewType', '/^\w+$/');
    
    if ( $viewTypeChanged && empty($requestedViewType) )
      # coming from a different viewphp and no mobile-friendly view variant
      # requested -> ruler viewtype as default
      $requestedViewType = 'ruler';
         
    if ( !  empty($requestedViewType) 
         && $requestedViewType != $gl->weekViewType ) {
      $viewTypeChanged  = true;
      $gl->weekViewType = $requestedViewType;
      switch ( $gl->weekViewType ) {
        case 'text':    $viewtype_no = 3;  break;
        case 'images':  $viewtype_no = 4;  break;
        case 'imgBar':  $viewtype_no = 5;  break;
        case 'imgBox':  $viewtype_no = 6;  break;
        case 'svgBar':  $viewtype_no = 7;  break;
        case 'svgBox':  $viewtype_no = 8;  break;
        case 'ruler':   $viewtype_no = 9;  break;
        default: # i.e. illegal value -> fallback
          $gl->weekViewType = 'ruler';
          $viewtype_no = 9;
      }
    }
  }
  if ( $viewTypeChanged )
    db_query("update `user`
		 set viewtype = $viewtype_no
	       where club     = '$userclub'
		 and id       = '" . addslashes($user) . "'");
} # function setCurrentViewtype()


function displayCalendarViewHeader($optionalArgs = []) {
  global $user, $club, $userclub, $url_args, $club_url, $date_url, $date_input,
	 $lang, $area, $viewphp, $newid, $club_home, $htmlEntit, $auth,
	 $extAccess, $gl;

  # process optional arguments
  # (as of PHP 8, this should be replaced by real named arguments)
  #
  # set defaults
  $optionalArgs += [
    'additionalJS'    => '',
    'additionalStyle' => ''
  ];  
  extract($optionalArgs, EXTR_REFS); # unwrap into local variables

  # JavaScript for calendar views
  $javascript =
    "function launchWindow(url) {
       win = open(url, \"_NEW\",
	       \"titlebar=0, width=600, height=500, resizable, scrollbars\");
       if ( win ) { win.focus(); }
       return false;
     }
     $additionalJS";

  # print the page header
  print_header(['javascript'     => $javascript,
                'styles'         => $additionalStyle]);
  

  ?>
    <!-- desktop view calendar header -->
    <table class=mobileHidden style="width: 100%; margin-bottom: 1em">
      <tr>
        <!-- choice lists for extenal access partners, areas, and view types -->
        <td id=calSelectColumn>
          <?= genCalendarSelections() ?>
        </td>
        <!-- club logo -->
        <td style="vertical-align: middle; text-align: center" width="100%">
          <?php
            # image file formats with transparency only
            if     ( $logoPath = glob("logos/$club.{gif,png}", GLOB_BRACE)[0] )
              echo ( $club_home ? "<a href=\"$club_home\">" : '' ) .
                   "<img src=\"$logoPath\" alt=\"Club logo\">" .
                   ( $club_home ? '</a>' : '' );
            else
              echo $lang['your_logo_here'];
          ?>
        </td>
        <!-- three month calendars -->
        <?= minicals() ?>
      </tr>
    </table>
  <?php

  # if applicable, show message about previously made booking action
  if ( ($delroom  = check_arg('delroom',  '/^\d+$/'))   ||
       ($cancelid = check_arg('cancelid', '/^-?\d+$/')) || $newid ) {
    ?>
      <div class=bookMessage>
	<img src="img/info.gif">
        <p>
          <?php
          if ( $delroom )
            # booking deleted
            echo $lang['bookmsg_book'] . ' <em>' .
                 $htmlEntit(getRoomName($delroom)) .
                 $lang['bookmsg_for']
                   . $htmlEntit(check_arg('delname', '/^.*$/')) .
                 $lang['bookmsg_from']
                   . timeString(check_arg('delstart', '/^\d+$/')) .
                 $lang['bookmsg_to']
                   . timeString(check_arg('delend', '/^\d+$/')) .
                 '</em> ' . $lang['bookmsg_del'] . "\n";
          # brief booking description also after new creation and change
          elseif ( $newid ) {
            $b             = selectSingleBooking($newid);
            $booking_descr = "<a href=\"view_entry.php$url_args&id=$newid\">" .
                             $htmlEntit($b['room_name']) .
                             # mention user only if other than booker
                             ( $b['name'] == $user
                                 ? ''
                                 : $lang['bookmsg_for'] . $htmlEntit($b['name']) ) .
                             $lang['bookmsg_from'] . timeString($b['start_time']) .
                             $lang['bookmsg_to']   . timeString($b['end_time']) .
                             '</a>';
            if ( isset($cancelid) ) {
              # change of existing booking
              echo $lang['chg_save_msg1'] . $booking_descr . $lang['chg_save_msg2'];
              if ( $cancelid > 0 )
                # original booking cancelled, not deleted
                echo ", <a href=\"view_entry.php$url_args&id=$cancelid&" .
                     "cancelinfo=2\">" .
                     $lang['chg_save_msg3'];
              echo "\n";
            } else
              # creation of new booking
              echo $lang['save_msg1'] . $booking_descr . $lang['save_msg2'] . "\n";
          }
          elseif ( $cancelid ) {
            # booking cancelled
            $b = selectSingleBooking($cancelid);
            echo $lang['bookmsg_book'] . ' <em>' . $htmlEntit($b['room_name']) .
                 $lang['bookmsg_for']  . $htmlEntit($b['name']) .
                 $lang['bookmsg_from'] . timeString($b['start_time']) .
                 $lang['bookmsg_to']   . timeString($b['end_time']) .
                 '</em> ' . $lang['bookmsg_canc'] .
                 " (<a href=\"view_entry.php$url_args&id=$cancelid&" .
                 "cancelinfo=1\">" .
                 $lang['bookmsg_cancfee'] . "</a>)\n";
          }
          ?>
        </p>
      </div>
    <?php
  }
} # function displayCalendarViewHeader


#
# dropdown selection lists used in desktop calendar header
# as well as in mobile page header
#
function genCalendarSelections() {
  global $gl, $lang, $htmlEntit, $extAccess;
  static $htmlOutput;

  if ( isset($htmlOutput) ) {
    # function already called before -> just recall prepared result
    echo $htmlOutput;
    return;
  }

  # start collecting output in buffer
  ob_start();

  # external access selection (if active)
  if ( ! empty($extAccess->clubs) ) {
    ?>
      <form action="<?= $viewphp ?>">
        <?= $lang['ext_access'] ?><br>
        <select name="club"
                onchange="closeDropdownMenu('mainMenu'); this.form.submit()"
                style="width: 100%">
          <optgroup label="<?= empty($extAccess->self_label)
                               ? $lang['own_club']
                               : $extAccess->self_label ?>">
            <option value="<?= $gl->userclub ?>"><?= $extAccess->self ?>
            </option>
          </optgroup>	    
          <optgroup label="<?= $lang['other_clubs'] ?>">
            <?php
              foreach ( $extAccess->clubs as $clubTag => $clubLabel )
                echo "<option value=$clubTag" .
                              ( $gl->club == $clubTag ? ' selected' : '' ) .
                              ">$clubLabel</option>\n";
            ?>
          </optgroup>	    
        </select>
        <input type=hidden name=userclub value="<?= $gl->userclub ?>">
        <?= $gl->date_input ?>
      </form>
    <?php
  }

  # area selection, if more than one area exist
  $res     = db_query("SELECT id, area_name, display_order FROM `area`
                        WHERE club          = '$gl->club'
                          AND display_order < 90
                        ORDER BY display_order");
  $rowsAll = $res->fetch_all(MYSQLI_ASSOC);
  if ( count($rowsAll) > 1 ) {
    ?>
      <form action="<?= $gl->viewphp ?>">
        <?= $lang['areas'] ?><br>
        <?= "{$gl->club_input}{$gl->date_input}" ?>
        <select name="area"
                onchange="closeDropdownMenu('mainMenu'); this.form.submit()"
                style="width: 100%">
          <?php
            foreach ( $rowsAll as $row )
              echo "<option value=$row[id]" .
                            ( $row['id'] == $gl->area ? ' selected' : '' ) .
                            '>' . $htmlEntit($row['area_name']) .
                   "</option>\n";
          ?>
        </select>
      </form>
    <?php
  }

  # view type selection
  ?>
    <form>
      <?= $lang['viewtype'] ?><br>
      <select name="weekViewType" style="min-width: 100%"
              onchange="// distinction between symbolic view type and
                        // view PHP program (for legacy views)
                        if ( this.value.search(/\.php$/i) >= 0 ) {
                          this.form.action                = this.value
                          this.form['weekViewType'].value = ''
                        }
                        else // symbolic view type -> new, unified script
                          this.form.action = 'week.php'
                        this.form.submit()">
        <?php
          foreach ( ['ruler', 'svgBox', 'svgBar', 'text'] as $viewItem )
            echo '<option' .
                 ($gl->weekViewType == $viewItem ? ' selected' : '') .
                 " value=$viewItem>" .
                 $lang["viewtype_$viewItem"] . "</option>\n";
        ?>
        <optgroup label="<?= $lang['experim_views'] ?>">
          <?php
            foreach ( ['images', 'imgBar', 'imgBox'] as $viewItem )
              echo '<option' .
                   ($gl->weekViewType == $viewItem ? ' selected' : '') .
                   " value=$viewItem>" .
                   $lang["viewtype_$viewItem"] . "</option>\n";
          ?>
        </optgroup>	    
        <optgroup label="<?= $lang['legacy_views'] ?>">
          <?php
            foreach ( [['day_view',       'day.php'      ],
                       ['week_view_text', 'week_text.php'],
                       ['week_view_gr',   'week_gr.php'  ]] as $viewItem )
              echo '<option' .
                   ($gl->viewphp == $viewItem[1] ? ' selected' : '') .
                   " value=$viewItem[1]>" .
                   $lang[$viewItem[0]] . "</option>\n";
          ?>
        </optgroup>	    
      </select>
      <?= $gl->std_input ?>
    </form>
  <?php

  $htmlOutput = ob_get_contents(); # save output ...
  ob_end_flush();                  # ... and put it out
} # function genCalendarSelections

?>
