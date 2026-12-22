<?php

require 'include.inc.php';
require 'show_booking.inc.php';

getAuthorised();

set_area_if_unset();
set_date_if_unset();


print_header();


# get parameters
$id         = check_arg('id',         '/^\d+$/',    -1);
$cancelinfo = check_arg('cancelinfo', '/^[0-2]?$/',  0);

# check whether chosen booking still exists
if ( ! $b = selectSingleBooking($id, true) )
  printError(['heading' => $lang['not_found_hd'],
	      'msgHtml' => $lang['not_found_msg'] .
			   '<p>
		<script language="JavaScript"><!--
		   document.write("<a href=\"javascript:history.back()\">")
		   document.write("' . $lang['returnprev'] . '</a>")
		 //--></script>']);

log_booking('view', $b);

# headline, situation-dependent
echo '<h2>' .
     $lang[$cancelinfo == 1 ? 'cancelinfo_hd'
                            : ($cancelinfo == 2 ? 'changeinfo_hd'
                                                : 'view_detail')] .
     "</h2>\n";

showBooking($b, TRUE);

if ( $cancelinfo )
  # cancellation fee notice
  echo '<p>' .
       langMsg('cancel_info',
               $lang[$cancelinfo == 1 ? 'cancel_info_cancelled'
                                      : 'cancel_info_replaced'],
               durationString($storno_allowed_before)) .
       "</p>\n";

echo "<p>\n";

if ( ! $b['storno'] )
{ # only active bookings are editable and removable
  if ( # active user and booking belong to same club (in- or external)
       # -> permission settings of user club apply
       $userclub == $b['userclub']
       && ( $auth['change_for_others'] >= 2
	    || ($auth['change_for_others'] >= 1 && $b['create_by'] == $user)
	    || $b['name'] == $user
	    || authGetUserLevel() >= USER_LEVEL_PRIVILEGED) )
  # TEMPORARY: bookings with on-board computer not changeable
  if ( $b['zemtu_id'] ) {
    # with Zemtu booking -> not changeable
    ?>
      <strong><?= $lang['editentry'] ?>:</strong>
      <?= $lang['zemtu_not_editable'] ?><br>
    <?php
  } else
    # without Zemtu booking -> changeable normally
    echo "<a href=\"edit_entry.php$club_url&id=$id&retarea=$area" .
		  "&retday=$day&retmonth=$month&retyear=$year\">" .
	     $lang['editentry'] . "</a>
	  <br>\n";

  #if ( $repeat_id )
  #  echo " - <a href=\"edit_entry.php?club=$club&id=$id&edit_type=series" .
  #       "&day=$day&month=$month&year=$year\">$lang[editseries]</a>";

  if ( ( # active user and booking belong to same club (in- or external)
         # -> permission settings of user club apply
         $userclub == $b['userclub']
         && ( $auth['delete_for_others'] >= 2
              || ($auth['delete_for_others'] >= 1 && $b['create_by'] == $user)
              || $b['name'] == $user
              || authGetUserLevel() >= USER_LEVEL_PRIVILEGED ) )
       ||
       ( # active user is internal, booking is external
         # -> only admin is allowed delete
         $userclub == $club && $b['userclub'] != $club
         && authGetUserLevel(true) == USER_LEVEL_ADMIN ) )
    echo "<A HREF=\"del_entry.php$club_url&id=$id\"
	     onClick=\"return confirm('" . $lang['confirmdel'] . "');\">" .
	     $lang['deleteentry'] . "</A>
	  <br>\n";

  #if ( $repeat_id )
  #  echo " - <A HREF=\"del_entry.php?club=$club&id=$id&series=1" .
  #	 "&day=$day&month=$month&year=$year\"
  #	  onClick=\"return confirm('" . $lang['confirmdel'] . "');\">" .
  #	  $lang['deleteseries'] . "</A>\n";
}

?>
<script language="JavaScript"><!--
    document.write("<a href=\"javascript:history.back()\">" +
		   "<?= $lang['returnprev'] ?></a>")
  //--></script>
<noscript>
  <a href="<?= "calendar.php$gl->url_args" ?>"
    ><?= $lang['returnprev'] ?></a>
</noscript>
<?php require 'trailer.inc.php'; ?>
</BODY>
</HTML>
