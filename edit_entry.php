<?php

require 'include.inc.php';
require 'mrbs_sql.inc.php';
require 'edit_entry.inc.php';

getAuthorised();

set_area_if_unset();
set_date_if_unset();


# This page will either add or modify a booking

# We need to know:
#  Name of booker
#  Description of meeting
#  Date (option select box for day, month, year)
#  Time
#  Duration
#  Internal/External

# Firstly we need to know if this is a new booking or modifying an old one
# and if its a modification we need to get all the old data from the db.
# If we had $id passed in then its a modification
if ( $id = check_arg('id', '/^\d+$/') )
{
  # test whether booking still exists and is not cancelled
  if ( ! ($b = selectSingleBooking($id)) || $b['storno'] )
  {
    print_header();
    if ( $b ) { # existing, thus cancelled
      echo '<h2>' . $lang['cancelled_hd'] . '</h2>' .
	    $lang['cancelled_msg'] . "<p>\n";
      logmsg(err, 1, "Attempt to edit cancelled booking with ID $id");
    } else {    # not existing
      echo '<h2>' . $lang['not_found_hd'] . '</h2>' .
	   $lang['not_found_msg'] . "<p>\n";
      logmsg(err, 1, "Booking not found in database; entry ID $id invalid");
    }
    ?>
      <script language="JavaScript"><!--
	  document.write("<a href=\"javascript:history.back()\">")
	  document.write("<?= $lang['returnprev'] ?></a>")
	//--></script>
    <?php require 'trailer.inc.php'; ?>
      </body>
      </html>
    <?php
    exit;
  }

  # check whether we are supposed to change this booking
  if (    $userclub != $b['userclub']
       || ! (     $auth['change_for_others'] >= 2
	      || ($auth['change_for_others'] >= 1 && $b['create_by'] == $user)
	      ||  $b['name'] == $user
	      ||  authGetUserLevel() >= USER_LEVEL_PRIVILEGED ) )
    showAccessDenied();

  log_booking('edit', $b);

  #
  # repetition stuff removed from here
  #
  $offer_all_users
    = (       (      $auth['delete_for_others'] >= 2
		|| ( $auth['delete_for_others'] >= 1 &&
		     $b['create_by'] == $user )
		|| ( $b['name'] == $user && $userclub == $b['userclub'] ) )
	   && $auth['create_for_others'] )
	|| authGetUserLevel() >= USER_LEVEL_PRIVILEGED;
}
else
{
  # It is a new booking. The data comes from whichever button the user clicked
  $b = ['start_time'  =>
	   getDateTimeObjFromShortStr(check_arg('start',
						'/^\d{12}$/'))->getTimestamp(),
	'trip_end'    =>
	   getDateTimeObjFromShortStr(check_arg('end',
						'/^\d{12}$/'))->getTimestamp(),
	'room_id'     => ($room = check_arg('room', '/^\d+$/', 0)),
	'create_by'   => $user,
	'name'        => $user,
	'userclub'    => $userclub,
	'user_descr'  => getUserDescr($user, $userclub),
	'description' => ''];
  $offer_all_users = $auth['create_for_others'] ||
		     authGetUserLevel() >= USER_LEVEL_PRIVILEGED;

  # "usage conditions accepted"--may be set if jumped back from the
  # confirmation screen
  $cond_acc = check_arg('acc', '/^on$/', FALSE);
}

# attributes for both kinds of editing
$edit_type   = 'single';

# for convenience in later assembling entry form
$sd  = strftime('%d', $b['start_time']);
$smo = strftime('%m', $b['start_time']);
$sy  = strftime('%Y', $b['start_time']);
$sh  = strftime('%H', $b['start_time']);
$smi = strftime('%M', $b['start_time']);
$ed  = strftime('%d', $b['trip_end']);
$emo = strftime('%m', $b['trip_end']);
$ey  = strftime('%Y', $b['trip_end']);
$eh  = strftime('%H', $b['trip_end']);
$emi = strftime('%M', $b['trip_end']);

# set calender day to booking day
#$day      = $sd;
#$month    = $smo;
#$year     = $sy;

# for assembling the return URL at booking cancellation
$retarea  = getRoomArea($b['room_id']);
$retday   = $day;
$retmonth = $month;
$retyear  = $year;


#now that we know all the data to fill the form with we start drawing it

print_header([# omit disabling caching on proxies and clients
              # in order to keep form entries when stepping back
              'disable_caching' => false,
              'javascript'      => $javascript]);
?>

<h2><?= isset($id) ? $lang['editentry'] : $lang['addentry'] ?></H2>

<FORM ACTION="edit_entry_handler.php" METHOD="GET"
      onsubmit="preventUnload(false)">
<?= $club_input ?>

<TABLE BORDER=0>

<?php if ( $id ) {
  # display booking id for reference
?>
  <!-- perhaps not so helpful here ...
  <tr><td><b><?= $lang['booking_no']?>:</b></td>
      <td><?= $id ?></td></tr>
  -->
<?php } ?>

<TR>
  <TD><B><?= $lang['room']?>:</B></TD>
  <TD>
    <SELECT NAME="room_id">
      <?php
	# assemble choice list of all resources, grouped by areas
	$res = db_query("select a.id as area_id, a.area_name,
				r.id as room_id, r.room_name, r.description
			   from      `room` as r
			   left join `area` as a on a.club = r.club and
						    a.id   = r.area_id
			  where a.club          = '$club'
			    and a.display_order < 90
			  order by a.display_order, a.area_name,
				   r.display_order, r.room_name");

	if ( $res->num_rows == 0 ) {
	  echo "<option value=-1>No rooms</option>\n";
	} else {
	  $curr_area = '';
	  while ( $row = $res->fetch_assoc() ) {
	    # prepend item with new area header if appropriate
	    if ( $curr_area != $row['area_id'] ) {
	      if ( $curr_area != '' ) echo "</optgroup>\n";
	      echo '<optgroup label="' .
		   $htmlEntit($row['area_name']) .
		   "\">\n";
	      $curr_area = $row['area_id'];
	    }
    
	    # the room item itself
	    echo '<option value=' . $row['room_id'] .
		 ($row['room_id'] == $b['room_id'] ? ' selected' : '') . '>' .
		 $htmlEntit("$row[room_name] ($row[description])") .
		 "</option>\n";
	  }
	  # closing optgroup
	  echo "</optgroup>\n";
	}
      ?>
    </SELECT>
  </TD>

<TR>
  <TD><B><?= $lang['namebooker'] ?>:</B></TD>
  <TD>
    <?php
      if ( $offer_all_users ) {
	echo "<SELECT NAME=\"name\">\n";
	$res = db_query("SELECT id, description
			   FROM `user`
			  WHERE club = '$userclub'
			  ORDER BY id");
	while ( $row = $res->fetch_assoc() ) {
	  echo '<OPTION VALUE="' . $htmlEntit($row['id']) . '"' .
		( $b['name'] == $row['id'] ? ' SELECTED' : '' ) . '>';
	  echo $htmlEntit("$row[id] ($row[description])");
	  echo "</OPTION>\n";
	}
	echo "</SELECT>\n";
      } else {
	# only allowed to book for yourself
	echo $htmlEntit("$b[name] ($b[user_descr])") . "\n" .
	     "<INPUT type=hidden name=name value=\"$b[name]\">\n";
      }
    ?>
  </TD>
</TR>

<TR><TD><B><?= $lang['start_date'] ?>:</B></TD>
  <TD>
    <?php genDateSelector('start', $sd, $smo, $sy) ?>,
    <?php genTimeSelector('start', $sh, $smi) ?>
    <?= $lang['o_clock'] ?>
 </TD></TR>

<TR><TD><B><?= $lang['end_date'] ?>:</B></TD>
  <TD>
    <?php genDateSelector('end', $ed, $emo, $ey) ?>,
    <?php genTimeSelector('end', $eh, $emi) ?>
    <?= $lang['o_clock'] ?>
 </TD></TR>

<TR><TD VALIGN="top"><B><?= $lang['description']?>:</B></TD>
  <TD><input type=text name=description maxlength=80
	     value="<?= $htmlEntit($b['description']) ?>">
  </TD></TR>

<?php
  if ( $club != $userclub ) {                   # external booking
    if ( isset($extAccess->usageCond->link) ) { # usage conditions known
?>
  <TR><TD VALIGN="top">&nbsp;</TD>
    <TD>
      <table>
	<tr>
	  <td>
	    <input type=checkbox name=acc <?= $cond_acc ? 'checked' : '' ?>>
	  </td>
	  <td><?= $lang['i_accept'] ?>
	      <?= $extAccess->usageCond->descrPre
	      ?><a href="<?= $extAccess->usageCond->link ?>"
		 target="_blank"><?= $extAccess->usageCond->descrLink
	      ?></a><?= $extAccess->usageCond->descrPost ?>.
	  </td>
	</tr>
      </table>
    </TD>
  </TR>
<?php
    }
    if ( isset($extAccess->usageNotes->link) ) { # external usage notes known
?>
  <TR><TD VALIGN="top">&nbsp;</TD>
    <TD>
      <a href="<?= $extAccess->usageNotes->link ?>"
	 target="_blank"><?= $lang['usage_hints_link'] ?></a>
    </TD>
  </TR>
<?php
    }
  }
?>

<!--
#
# items found here, not needed for us, and therefore removed:
#   duration
#   type distinction (internal vs. external)
#   all repetition stuff
#
-->
<INPUT TYPE=HIDDEN NAME="type"     VALUE="I">
<INPUT TYPE=HIDDEN NAME="rep_type" VALUE="0">

<TR>
 <TD></TD>
 <TD><BR>
   <INPUT TYPE="submit" VALUE="<?= $confirm_booking
				     ? $lang['to_confirmation']
				     : $lang['save'] ?>">
   <p>
     <script language="JavaScript"><!--
	 document.write("<a href=\"javascript:history.back()\">" +
			"<?= "$lang[cancel_booking] $lang[returnprev]" ?></a>")
       //--></script>
     <noscript>
       <a href="<?= "calendar.php$gl->url_args" ?>"
	 ><?= "$lang[cancel_booking] $lang[returnprev]"  ?></a>
     </noscript>
   </p>
 </TD></TR>
</TABLE>

<INPUT TYPE=HIDDEN NAME="rep_id"    VALUE="<?= $rep_id ?>">
<INPUT TYPE=HIDDEN NAME="edit_type" VALUE="<?= $edit_type ?>">
<INPUT TYPE=HIDDEN NAME="create_by" VALUE="<?= $b['create_by'] ?>">
<?= $gl->std_input ?>
<?= isset($id) ? "<INPUT TYPE=HIDDEN NAME=\"id\" VALUE=\"$id\">\n" : '' ?>

</FORM>

<?php require 'trailer.inc.php' ?>
</BODY>
</HTML>
