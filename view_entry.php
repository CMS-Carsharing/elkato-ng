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
		   document.write("' . $lang[returnprev] . '</a>")
		 //--></script>']);

log_booking('view', $b);

echo '<h2>';
if     ( $cancelinfo == 1 ) {
  echo $lang['cancelinfo_hd'];
  showBooking($b, TRUE);
}
elseif ( $cancelinfo == 2 ) {
  echo $lang['changeinfo_hd'];
  showBooking($b, TRUE);
}
else {
  echo $lang['view_detail'];
  showBooking($b, TRUE);
}
echo "</h2>\n";


if ( $cancelinfo ) {
  ?>
    <p>
    <?= ( $cancelinfo == 1 ? $lang['cancel_info_can1']
			   : $lang['cancel_info_rep1'] ) ?>
    <?= durationString($storno_allowed_before) ?>
    <?= ( $cancelinfo == 1
	  ? $lang['cancel_info_can2']
	  : $lang['cancel_info_rep2'] ) ?><?= $lang['cancel_info'] ?>
  <?php
}

echo "<p>\n";

if ( ! $b['storno'] )
{ # only effective bookings are editable and removable
  if (    $userclub == $b['userclub']
       && (     $auth['change_for_others'] >= 2
	    || ($auth['change_for_others'] >= 1 && $b['create_by'] == $user)
	    ||  $b['name'] == $user
	    ||  authGetUserLevel() >= USER_LEVEL_PRIVILEGED) )
  # PROVISORISCH: Buchungen mit Bordcomputer nicht änderbar
  if ( $b['zemtu_id'] ) {
    # mit Zemtu-Buchung -> nicht änderbar
    ?>
      <strong><?= $lang['editentry'] ?>:</strong> Bei Autos mit Bordcomputer
      derzeit leider noch nicht m&ouml;glich &ndash; bitte stattdessen
      l&ouml;schen und neu anlegen!<br>
    <?php
  } else
    # keine Zemtu-Buchung -> normal änderbar
    echo "<a href=\"edit_entry.php$club_url&id=$id&retarea=$area_id" .
		  "&retday=$day&retmonth=$month&retyear=$year\">" .
	     $lang['editentry'] . "</a>
	  <br>\n";

  #if ( $repeat_id )
  #  echo " - <a href=\"edit_entry.php?club=$club&id=$id&edit_type=series" .
  #       "&day=$day&month=$month&year=$year\">$lang[editseries]</a>";

  if (    $userclub == $b['userclub']
       && (     $auth['delete_for_others'] >= 2
	    || ($auth['delete_for_others'] >= 1 && $b['create_by'] == $user)
	    ||  $b['name'] == $user
	    ||  authGetUserLevel() >= USER_LEVEL_PRIVILEGED) )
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
  <a href="<?= "$gl->viewphp$gl->url_args" ?>"
    ><?= $lang['returnprev'] ?></a>
</noscript>
<?php require 'trailer.inc.php'; ?>
</BODY>
</HTML>
