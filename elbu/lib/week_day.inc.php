<?php

require 'mincals.inc.php';
#require 'mrbs_sql.inc.php';


# common routines for all calendar views

function setCurrentViewtype() {
  global $userclub, $user, $viewphp;
  
  # store current view type as default if necessary
  $active_viewphp = basename($_SERVER['PHP_SELF']);
  if ( $viewphp != $active_viewphp ) {
    switch ( $active_viewphp ) {
      case 'day.php';         $viewtype_no = 0;  break;
      case 'week.php';        $viewtype_no = 1;  break;
      case 'week_gr.php';     $viewtype_no = 2;  break;
      case 'week_mob.php';    $viewtype_no = 3;  break;
      case 'week_gr_mob.php'; $viewtype_no = 4;  break;
      default:                $viewtype_no = 0; 
    }
    db_query("update `user`
		 set viewtype = $viewtype_no
	       where club = '$userclub'
		 and id   = '" . addslashes($user) . "'");
    $viewphp = $active_viewphp;
  }
}


function displayCalendarViewHeader($optionalArgs = []) {
  global $user, $club, $userclub, $url_args, $club_url, $date_url, $date_input,
	 $lang, $area, $viewphp, $newid, $club_home, $htmlEntit, $auth,
	 $extAccess;

  # process optional arguments
  # (as of PHP 8, this should be replaced by real named arguments)
  #
  # set defaults
  $optionalArgs += [
    'additionalJS'    => '',
    'additionalStyle' => '',
    'additionalHead'  => ''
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
                'styles'         => $additionalStyle,
                'additionalHead' => $additionalHead]);
  
  
  ?>
    <table class=mobileHidden width="100%">
      <tr>
        <td nowrap style="white-space: nowrap">
  <?php

  # choice list for extenal access partners
  if ( ! empty($extAccess->clubs) ) {
    ?>
      <form action="<?= $viewphp ?>">
	<u><?= $lang['ext_access'] ?></u><br>
	<select name="club" onchange="this.form.submit()">
	  <optgroup label="<?= empty($extAccess->self_label)
			       ? $lang['own_club']
			       : $extAccess->self_label ?>">
	    <option value="<?= $userclub ?>"><?= $extAccess->self ?></option>
	  </optgroup>	    
	  <optgroup label="<?= $lang['other_clubs'] ?>">
	    <?php
	      foreach ( $extAccess->clubs as $clubTag => $clubLabel )
		echo "<option value=$clubTag" .
			      ( $club == $clubTag ? ' selected' : '' ) .
			      ">$clubLabel</option>";
	    ?>
	  </optgroup>	    
	</select>
	<input type=hidden name=userclub value="<?= $userclub ?>">
	<?= $date_input ?>
      </form>
    <?php
  }
  
  # Show all avaliable areas
  echo "<u>$lang[areas]</u><br>";
  $sql = "SELECT id, area_name, display_order FROM `area`
	   WHERE club          = '$club'
	     AND display_order < 90
	   ORDER BY display_order";
  $res = db_query($sql);
  while($row = $res->fetch_row())
  {
    echo "<a href=$viewphp$club_url$date_url&area=$row[0]>";
    if ( $row[0] == $area ) { echo '<font color=red>'; }
    echo $htmlEntit($row[1]) . "</a><br>\n";
  }
  
  # choice to switch to other view
  echo "<p><font size=2>\n";
  if ( $viewphp != 'day.php' )
    echo "<a href=day.php$url_args>"  . $lang['day_view']  . "</a><br>\n";
  if ( $viewphp != 'week.php' )
    echo "<a href=week.php$url_args>" . $lang['week_view'] . "</a><br>\n";
  if ( $viewphp != 'week_gr.php' )
    echo "<a href=week_gr.php$url_args>" . $lang['week_gr_view'] .
	 "</a><br>\n";
  echo "</font></p>\n";
  
  # club logo
  echo '</td><td style="vertical-align: middle; text-align: center"
		 width="100%">';
  # image file formats with transparency only
  if     ( $logoPath = glob("logos/$club.{gif,png}", GLOB_BRACE)[0] )
    echo ( $club_home ? "<a href=\"$club_home\">" : '' ) .
	 "<img src=\"$logoPath\" alt=\"Club logo\">" .
	 ( $club_home ? '</a>' : '' );
  else
    echo $lang['your_logo_here'];
  
  echo "</td>\n";
  
  #Draw the three month calendars
  minicals();
  echo '</tr></table>';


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
}

?>
