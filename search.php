<?php

require 'include.inc.php';
require 'mrbs_sql.inc.php';

getAuthorised();

set_area_if_unset();
set_date_if_unset();

print_header();


# initialize variables which do not always later receive values from the
# request arguments
$d_from_day = $d_from_month = $d_from_year =
$d_to_day   = $d_to_month   = $d_to_year   =
$e_from_day = $e_from_month = $e_from_year =
$e_to_day   = $e_to_month   = $e_to_year   =
$s_from_day = $s_from_month = $s_from_year =
$s_to_day   = $s_to_month   = $s_to_year   = NULL;


if ( ($search_str = check_arg('search_str')) != NULL ) {
  # this is a simple search
  
  $show_creation = FALSE;
  $search_str    = trim($search_str);
  $browse_params = "&search_str=$search_str";
  
  # now is used so that we only display entries newer than the current time
  $now = mktime(0, 0, 0, date('m'), date('d'), date('Y'));

  if ( ! $search_str )
  {
    echo '<H3>' . $lang['invalid_search'] . '</H3>';
    require 'trailer.inc.php';
    echo '</BODY></HTML>';
    exit;
  }

  # switched from "LIKE %...%" to "INSTR(...) > 0" because:
  # - searching for only a substring anyway
  # - equally fast
  # - MySQL's INSTR() respects "ä = ae" relations in collation
  #   utf8mb4_german2_ci (used for the booking description column),
  #   whereas LIKE does not
  # if ever switching back to LIKE (perhaps due to switching to a DBMS
  # not supporting INSTR()), escaping the LIKE metacharacters %, _, and \
  # must be added to the usual SQL string escaping
  $search_str_sql = "'" . db_escape_string($search_str) . "'";
  $where_clause   = "( ( storno    = 0    AND
                         end_time >= $now AND
                         ( INSTR(create_by  , $search_str_sql) > 0  OR
                           INSTR(name       , $search_str_sql) > 0  OR
                           INSTR(description, $search_str_sql) > 0 ) )";
  if ( preg_match('/^\d+$/u', $search_str) )
    # maybe a booking number shall be searched for
    $where_clause .= " OR id = $search_str";
  $where_clause .= ')';
		   
  $order_clause = 'start_time asc';
  $inactive     = FALSE;
  
  echo '<H4>' . $lang['search_results'] .
       " \"<font color=\"blue\">$search_str</font>\"</H4>\n";
  
} else {
  # this is an advanced search

  # start with neutral where clause as anchor  
  $where_clause  = '1';
  $query_display = '';
  
  $sel_room = check_arg('sel_room', '/^(area)?\d+$/', 'all');
  if     ( preg_match('/^area(\d+)$/', $sel_room, $matches) ) {
    $where_clause  .= " AND area_id = " . $matches[1];
    $query_display .= ' ' . $lang['qd_in_area'] . ' <font color="blue">' .
		      $htmlEntit(getAreaName($matches[1]))
		      . '</font>';
  }
  elseif ( $sel_room  != 'all' ) {
    $where_clause .= " AND room_id = $sel_room";
    $query_display .= ' <font color="blue">' .
		      $htmlEntit(getRoomName($sel_room)) .
		      '</font>';
  }
  
  $sel_owner = check_arg('sel_owner');
  if     ( $sel_owner == 'all_but_me' ) {
    $where_clause  .= " AND ( name   != '" . db_escape_string($user) .
                      "' OR userclub != '$userclub' )";
    $query_display .= ' ' . $lang['qd_forallbutme'];
  }
  elseif ( preg_match('/^club_(.+)/u', $sel_owner, $matches) ) {
    $where_clause  .= " AND userclub = '" . db_escape_string($matches[1]) . "'";
    $query_display .= ' ' . $lang['qd_for'] . ' <font color="blue">' .
		      $htmlEntit(mb_strtoupper($matches[1])) . $lang['members']
		      . '</font>';
  }
  elseif ( $sel_owner != 'all' ) {
    $where_clause  .= " AND name = '" . db_escape_string($sel_owner) . "'" .
		      " AND userclub = '$userclub'";
    $query_display .= ' ' . $lang['qd_for'] .
		      ' <font color="blue">' .
		      $htmlEntit($sel_owner) . '</font>';
  }
  
  $s_from = check_arg('s_from', '/^1$/', 0);
  if     ( $s_from ) {
    $s_from_day   = check_arg('s_from_day',   '/^\d+$/',    1);
    $s_from_month = check_arg('s_from_month', '/^\d+$/',    1);
    $s_from_year  = check_arg('s_from_year',  '/^\d+$/', 2000);
    $s_from_time  = mktime(0, 0, 0, $s_from_month, $s_from_day, $s_from_year);
    $where_clause  .= ' AND start_time >= ' . $s_from_time;
    $query_display .= ', ' . $lang['qd_s_from'] . ' <font color="blue">' .
		      timeString($s_from_time, 5) . '</font>';
  }
  
  $s_to = check_arg('s_to', '/^1$/', 0);
  if     ( $s_to ) {
    $s_to_day       = check_arg('s_to_day',   '/^\d+$/',    1);
    $s_to_month     = check_arg('s_to_month', '/^\d+$/',    1);
    $s_to_year      = check_arg('s_to_year',  '/^\d+$/', 2000);
    $where_clause  .= ' AND start_time < ' .
		      mktime(0, 0, 0, $s_to_month, $s_to_day + 1, $s_to_year);
    $query_display .= ', ' . $lang['qd_s_to'] . ' <font color="blue">' .
		      timeString(mktime(0, 0, 0, $s_to_month,
					$s_to_day, $s_to_year), 5) .
		      '</font>';
  }
  
  $e_from = check_arg('e_from', '/^1$/', 0);
  if     ( $e_from ) {
    $e_from_day   = check_arg('e_from_day',   '/^\d+$/',    1);
    $e_from_month = check_arg('e_from_month', '/^\d+$/',    1);
    $e_from_year  = check_arg('e_from_year',  '/^\d+$/', 2000);
    $e_from_time  = mktime(0, 0, 0, $e_from_month, $e_from_day, $e_from_year);
    $where_clause  .= ' AND trip_end >= ' . $e_from_time;
    $query_display .= ', ' . $lang['qd_e_from'] . ' <font color="blue">' .
		      timeString($e_from_time, 5) . '</font>';
  }
  
  $e_to = check_arg('e_to', '/^1$/', 0);
  if     ( $e_to ) {
    $e_to_day       = check_arg('e_to_day',   '/^\d+$/',    1);
    $e_to_month     = check_arg('e_to_month', '/^\d+$/',    1);
    $e_to_year      = check_arg('e_to_year',  '/^\d+$/', 2000);
    # "<=" relation means: end time at 24:00 still counts as "at that day"
    $where_clause  .= ' AND trip_end <= ' .
		      mktime(0, 0, 0, $e_to_month, $e_to_day + 1, $e_to_year);
    $query_display .= ', ' . $lang['qd_e_to'] . ' <font color="blue">' .
		      timeString(mktime(0, 0, 0, $e_to_month,
					$e_to_day, $e_to_year), 5) .
		      '</font>';
  }

  if ( ($search_descr = check_arg('search_descr')) !== null ) {
    # switched from "LIKE %...%" to "INSTR(...) > 0" -- see above
    $where_clause  .= " AND INSTR(description, '" .
                      db_escape_string($search_descr) . "') > 0";
    $query_display .= ', ' . $lang['qd_descr_cont'] .
		      ' "<font color="blue">' .
		      $htmlEntit(db_escape_string($search_descr)) . '</font>"';
  }
  
  $active   = check_arg('active',   '/^on$/');
  $inactive = check_arg('inactive', '/^on$/');
  if ( ! $active ) {
    $where_clause  .= ' AND storno > 0';
    $query_display .= ', ' . $lang['qd_inact_only'];
  }
  if ( ! $inactive ) {
    $where_clause  .= ' AND storno < 1';
    $query_display .= ', ' . $lang['qd_act_only'];
  }
  
  $sel_booker = check_arg('sel_booker');
  if     ( $sel_booker == 'all_but_me' ) {
    $where_clause  .= " AND create_by != '" . db_escape_string($user) . "'";
    $query_display .= ', ' . $lang['qd_chg_not_me'];
  }
  elseif ( $sel_booker != 'all' ) {
    $where_clause  .= " AND create_by = '" . db_escape_string($sel_booker)
                      . "'";
    $query_display .= ', ' . $lang['qd_chg_by'] .
		      ' <font color="blue">' .
		      $htmlEntit($sel_booker) . '</font>';
  }

  $d_from = check_arg('d_from', '/^1$/', 0);
  if     ( $d_from ) {
    $d_from_day   = check_arg('d_from_day',   '/^\d+$/',    1);
    $d_from_month = check_arg('d_from_month', '/^\d+$/',    1);
    $d_from_year  = check_arg('d_from_year',  '/^\d+$/', 2000);
    $d_from_time  = mktime(0, 0, 0, $d_from_month, $d_from_day, $d_from_year);
    $where_clause  .= ' AND updated >= ' . $d_from_time;
    $query_display .= ', ' . $lang['qd_d_from']. ' <font color="blue">' .
		       timeString($d_from_time, 5) . '</font>';
  }
  
  $d_to = check_arg('d_to', '/^1$/', 0);
  if     ( $d_to ) {
    $d_to_day       = check_arg('d_to_day',   '/^\d+$/',    1);
    $d_to_month     = check_arg('d_to_month', '/^\d+$/',    1);
    $d_to_year      = check_arg('d_to_year',  '/^\d+$/', 2000);
    $where_clause  .= ' AND updated < ' .
		      mktime(0, 0, 0, $d_to_month, $d_to_day + 1, $d_to_year);
    $query_display .= ', ' . $lang['qd_d_to'] . ' <font color="blue">' .
		      timeString(mktime(0, 0, 0, $d_to_month,
					$d_to_day, $d_to_year), 5) .
		      '</font>';
  }

  $order_option_re =
    '/^(?:start_time|end_time|name|room_name|description|storno|id)$/';
  $order1 = check_arg('order1', $order_option_re, 'id');
  $order2 = check_arg('order2', $order_option_re, 'id');
  $order3 = check_arg('order3', $order_option_re, 'id');
  $order_clause = "$order1, $order2, $order3";

  # needed later, but to be retrieved here
  $show_creation = check_arg('show_creation', '/^on$/');

  $browse_params = "&sel_owner=$sel_owner" .
		   "&sel_room=$sel_room" .
		   "&s_from=$s_from" .
		   "&s_from_month=$s_from_month" .
		   "&s_from_day=$s_from_day" .
		   "&s_from_year=$s_from_year" .
		   "&s_to=$s_to" .
		   "&s_to_month=$s_to_month" .
		   "&s_to_day=$s_to_day" .
		   "&s_to_year=$s_to_year" .
		   "&e_from=$e_from" .
		   "&e_from_month=$e_from_month" .
		   "&e_from_day=$e_from_day" .
		   "&e_from_year=$e_from_year" .
		   "&e_to=$e_to" .
		   "&e_to_month=$e_to_month" .
		   "&e_to_day=$e_to_day" .
		   "&e_to_year=$e_to_year" .
		   "&search_descr=$search_descr" .
		   "&active=$active" .
		   "&inactive=$inactive" .
		   "&sel_booker=$sel_booker" .
		   "&d_from=$d_from" .
		   "&d_from_month=$d_from_month" .
		   "&d_from_day=$d_from_day" .
		   "&d_from_year=$d_from_year" .
		   "&d_to=$d_to" .
		   "&d_to_month=$d_to_month" .
		   "&d_to_day=$d_to_day" .
		   "&d_to_year=$d_to_year" .
		   "&order1=$order1" .
		   "&order2=$order2" .
		   "&order3=$order3" .
		   "&show_creation=$show_creation";
  
  echo '<H4>' . $lang['search_res_adv'] . $query_display . "</H4>\n";
}

# just for debugging
# echo "<p>$where_clause, ORDER BY $order_clause</p>";

# the first time the search is called, we get the total
# number of matches.  This is passed along to subsequent
# searches so that we don't have to run it for each page.
if ( ($total = check_arg('total', '/^\d+$/')) == NULL )
  $total = db_query("select count(*) from `entry_complete`
		      where club = '$club'
		        and $where_clause",
		    DB_RETURN_SINGLE_VALUE);

if ( $total == 0 )
{
  echo "<span style=\"font-weight: bold\">$lang[nothing_found]</span>\n";
  require 'trailer.inc.php';
  echo '</BODY></HTML>';
  exit;
}

if ( ($search_pos = check_arg('search_pos', '/^\d+$/', 0)) == NULL )
  $search_pos = 0;
else
  if ( $search_pos >= $total )
    $search_pos = $total - ($total % $search['count']);

# Now we set up the "real" query using LIMIT to just get the stuff we want
$result = db_query("SELECT * from `entry_complete`
		     WHERE club = '$club'
		       AND $where_clause
		     ORDER BY $order_clause
		     LIMIT $search_pos, $search[count]");

# this is a flag to tell us not to display a "Next" link
$has_prev = $search_pos > 0;
$has_next = $search_pos < $total - $search['count'];

if ( $has_prev || $has_next )
{
  echo '<span style="font-weight: bold">' .
       langMsg('records_shown',
               $search_pos + 1,
               $search_pos + $result->num_rows,
               $total) .
       "</span><BR>\n";
  
  # display a "Previous" button if necessary
  if ( $has_prev )
  {
    echo "<A HREF=\"search.php$url_args$browse_params&search_pos=";
    echo max(0, $search_pos - $search['count']);
    echo "&total=$total\">";
  }
  
  echo "<span style=\"font-weight: bold\">$lang[previous]</span>";
  
  if ( $has_prev ) echo "</A>";
  
  # print a separator for Next and Previous
  echo(' | ');
  
  # display a "Next" button if necessary
  if ( $has_next )
  {
    echo "<A HREF=\"search.php$url_args$browse_params&search_pos=";
    echo max(0, $search_pos + $search['count']);
    echo "&total=$total\">";
  }
  
  echo "<span style=\"font-weight: bold\">$lang[next]</span>";
  
  if ( $has_next )
    echo '</A>';
}

function headerCell($label, $colspan = 1) {
  global $lang, $show_creation;

  echo '<TH nowrap' .
       ( $colspan > 1 ? " colspan=$colspan" : '' ) .
       ( $show_creation
	   ? ' rowspan=2 valign=middle style="vertical-align: middle"'
	   : '' ) .
       ">$label</TH>\n";
}

?>
  <P>
  <table cellpadding=0 cellspacing=0><tr>
    <td style="vertical-align: middle"><?= $lang['showdet_hint1'] ?></td>
    <td style="vertical-align: middle"
      >&nbsp;<img src="img/magnify.gif">&nbsp;</td>
    <td style="vertical-align: middle"><?= $lang['showdet_hint2'] ?></td>
  </tr></table>
  </p>
  <TABLE BORDER=2 BORDERCOLOR="#000000" CELLSPACING=0 CELLPADDING=3>
   <TR>
    <?php
      headerCell($lang['booking_no']);
      headerCell($lang['room']);
      headerCell($lang['booking_for']);
      headerCell($lang['start_date'], 2);
      headerCell($lang['end_date'],   2);
      headerCell($lang['duration']);
      headerCell('&nbsp;');
      if ( $inactive ) headerCell($lang['status']);
      if ( $show_creation )
	echo '<TH nowrap colspan=3>' . $lang['done'] . '</TH>';
      headerCell($lang['description']);
    ?>
   </TR>
<?php
if ( $show_creation ) {
  ?>
    <TR>
      <TH nowrap><?= $lang['createdby'] ?></TH>
      <TH nowrap colspan=2><?= $lang['lastupdate'] ?></TH>
    </TR>
  <?php
}

while ( $row = $result->fetch_assoc() )
{
  $detailsAllowed = authCheckBookingReadDetails($row);
  ?>
   <TR <?= $row['storno'] ? 'bgcolor=#e7e7e7' : '' ?>>
    <TD align=right><?= $row['id'] ?></TD>
    <TD nowrap><?= $htmlEntit($row['room_name']) ?></TD>
    <TD nowrap><?= $detailsAllowed ? $htmlEntit(printBookedFor($row))
				   : $lang['not_available'] ?></TD>
    <TD        style="border-right: none;">
      <?= timeString($row['start_time'], 9) ?></TD>
    <TD nowrap style="border-left: none;">
      <?= timeString($row['start_time']) ?></TD>
    <TD        style="border-right: none;">
      <?= timeString($row['end_time'], 9) ?></TD>
    <TD nowrap style="border-left: none;">
      <?= timeString($row['trip_end']) ?></TD>
    <TD nowrap><?= durationString($row['trip_end'] - $row['start_time'], 2) ?>
	       </TD>
    <TD nowrap><A HREF="view_entry.php<?= $club_url ?>&id=<?= $row['id'] ?>"
	       ><img alt="show" src="img/magnify.gif"
		     title="<?= $lang['show_details'] ?>"></A>
    </TD>
    <?php
      if ( $inactive ) {
	echo '<TD nowrap>';
	switch ( $row['storno'] ) {
	  case 0:  echo $lang['active'];    break;
	  case 1:  echo $lang['cancelled']; break;
	  case 2:  echo $lang['replaced'];  break;
	  default: echo '<strong>invalid: ' . $row['storno'] . '</strong>';
	}
	echo "</TD>\n";
      }
      if ( $show_creation ) {
	?>
	  <TD nowrap><?= $detailsAllowed ? $htmlEntit($row['create_by'])
					 : $lang['not_available'] ?></TD>
	  <TD        style="border-right: none;">
	    <?= timeString($row['updated'], 9) ?></TD>
	  <TD nowrap style="border-left: none;">
	    <?= timeString($row['updated'], 1) ?></TD>
	<?php
      }
    ?>
    <TD nowrap><?= $detailsAllowed ? ( $row['description']
					 ? $htmlEntit($row['description'])
					 : '&nbsp;' )
				   : $lang['not_available'] ?></TD>
   </TR>
<?php
}
?>
  </TABLE>
<?php require 'trailer.inc.php'; ?>

</BODY>
</HTML>
