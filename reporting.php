<?php

require 'include.inc.php';

getAuthorised(USER_LEVEL_ADMIN);

set_date_if_unset();
set_area_if_unset();


#
# helper function for filling logfile period choices
#
function logfile_period_choice($selected_month, $selected_year) {
  global $from_month, $from_year, $this_month, $this_year;
  
  $month_count = $from_month;
  $year_count  = $from_year;
  while ( $year_count  <= $this_year
	  && ( $year_count  <  $this_year ||
	       $month_count <= $this_month ) ) {
    $time_value = mktime(0, 0, 0, $month_count, 1, $year_count);
    echo "<OPTION VALUE=$time_value" .
	 ( $month_count == $selected_month &&
	   $year_count  == $selected_year     ? ' SELECTED' : '' ) . '>' .
	 timeString($time_value, 'MM/y') . '</option>';
    if ( $month_count < 12 )
      $month_count++;
    else {
      $month_count = 1;
      $year_count++;
    }
  }
}


print_header(['disable_caching' => false]);

?>

<h2><?= $lang['administration'] ?>: <?= $lang['acct_rep_hd'] ?>,
				    <?= $lang['logfile_hd'] ?></h2>

<table border=0 cellspacing=0 cellpadding=0>
<tr valign=top>
<td>

<form action=print_report.php method=get>
 <?= $club_input ?>
 <table border>
  <tr>
   <th colspan=2><?= $lang['acct_rep_hd'] ?></th>
  </tr>
  <tr valign=top><td>
   <?php
     # compile list of resources, grouped by areas
     $res = db_query("select a.id          as area_id,  a.area_name,
			     r.id          as room_id,  r.room_name,
			     r.description as room_desc
			from      room as r
			left join area as a on a.club = r.club    and
					       a.id   = r.area_id
		       where r.club = '$club'
		       order by a.display_order, area_name,
				r.display_order, room_name");
     
     if ( $res->num_rows == 0 )
       echo "<p>No rooms</p>\n";
     else {
       $curr_area = '';
       while ( $row = $res->fetch_assoc() ) {
	 # prepend item with new area header if appropriate
	 if ( $curr_area != $row['area_id'] ) {
	   echo '<h4>' . $htmlEntit($row['area_name']) . "</h4>\n";
	   $curr_area = $row['area_id'];
	 }
 
	 # the room item itself
	 echo "<input name=\"room_id\" type=RADIO value=$row[room_id]>" .
	       $htmlEntit("$row[room_name] ($row[room_desc])") . "<br>\n";
       }
       echo "</p>\n";
 
       # everything as last option
       echo '<h4><input name="room_id" type=RADIO value=all checked>' .
	    $lang['all_rooms'] . "</h4>\n";
     }
   ?>
  </td><td>
   <h4><?= $lang['user_selection'] ?></h4>
   <p align=center>
   <select name="sel_owner">
     <option value=all>-- <?= $lang['all_users'] ?> --</option>
     <?php
       # enumerate users
       $res = db_query("select id from `user`
			 where club = '$club'
			 order by id");
       while ( $row = $res->fetch_assoc() )
	 echo '<option>' . $htmlEntit($row['id']) . "</option>\n";
     ?>
   </select>
   </p>
   
   <?php
     # determine appropriate default dates for date selection
     $start_date = mktime(0, 0, 0,
			  (floor((date('m') - $accounting_period - 1) /
				 $accounting_period)
			   + $acct_period_offset) * $accounting_period + 1,
			  1, date('Y'));
     $start_day   = date('d', $start_date);
     $start_month = date('m', $start_date);
     $start_year  = date('Y', $start_date);

     $end_date = mktime(0, 0, 0, $start_month + $accounting_period,
			0, $start_year);
     $end_day   = date('d', $end_date);
     $end_month = date('m', $end_date);
     $end_year  = date('Y', $end_date);
   ?>
   
   <h4><?= $lang['period_selection'] ?></h4>
   <table border=0>
    <tr>
     <td><?= $lang['period_from'] ?>&nbsp;</td>
     <td><?php genDateSelector('start_',
			       $start_day, $start_month, $start_year) ?>
     </td>
    </tr><tr>
     <td><?= $lang['period_to'] ?>&nbsp;</td>
     <td><?php genDateSelector('end_', $end_day, $end_month, $end_year) ?></td>
    </tr>
   </table>
  </td></tr>
  <tr><td colspan=2 align=center>
   <input type=submit value="<?= $lang['create_report'] ?>"></p>
  </td></tr>
 </table>

</form>

</td><td>&nbsp;</td><td>

<form action=print_logfile.php method=get>
 <?= $club_input ?>
 <table border>
  <tr>
   <th colspan=2><?= $lang['logfile_hd'] ?></th>
  </tr>
  <tr valign=top><td>
   <?php
     # determine oldest logfile to offer for choice
     $from_month = $next_from_month = $this_month = date('m');
     $from_year  = $next_from_year  = $this_year  = date('Y');
     while ( file_exists(booking_logfile($next_from_year,
					 $next_from_month)) ) {
       $from_month = $next_from_month;
       $from_year  = $next_from_year;
       if ( $next_from_month == 1 ) {
	 $next_from_month = 12;
	 $next_from_year--;
       } else
	 $next_from_month--;
     }
   ?>
   
   <h4><?= $lang['period_selection'] ?></h4>
   <table border=0>
    <tr>
     <td><?= $lang['period_from'] ?>&nbsp;</td>
     <td><SELECT NAME="from">
	   <?php logfile_period_choice($from_month, $from_year); ?>
	 </SELECT>
     </td>
    </tr><tr>
     <td><?= $lang['period_to'] ?>&nbsp;</td>
     <td><SELECT NAME="to">
	   <?php logfile_period_choice($this_month, $this_year); ?>
	 </SELECT>
     </td>
    </tr>
   </table>
   <p align=center><input type=submit value="<?= $lang['display_log'] ?>">
  </td></tr>
 </table>
</form>

</td></tr>
</table>

<?php require 'trailer.inc.php' ?>

</html>
</body>
