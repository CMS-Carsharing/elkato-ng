<?php

require 'include.inc.php';

getAuthorised(USER_LEVEL_ADMIN);


set_date_if_unset();
#set_area_if_unset();                  # no, not here
$area = check_arg('area', '/^\d+$/');  # instead


print_header();


?>

<h2><?= $lang['administration']?>: <?= $lang['admin_area_room']?></h2>

<table border=1>
<tr>
<th><center><b><?= $lang['areas'] ?></b></center></th>
<th><center><b><?= $lang['rooms'] ?>
	       <?php if ( $area )
		       echo 'in <i>' . $htmlEntit(getAreaName($area)) .
			    '</i>'; ?></b>
    </center></th>
</tr>

<tr>
<td>
<?php 
# This cell has the areas
$res = db_query("select id, area_name, display_order
		   from `area`
		  where club = '$club'
		  order by display_order, area_name");

if ( $res->num_rows == 0 )
  echo $lang['no_areas'];
else {
  echo '<ul>';
  while ( $row = $res->fetch_assoc() ) {
	  $area_name_q = urlencode($row['area_name']);
	  echo "<li>($row[display_order]) " .
	       "<a href=admin.php$club_url&area=$row[id]>" .
	       $htmlEntit($row['area_name']) .
	       "</a> (<a href=edit_area_room.php$club_url&area=$row[id]>" .
	  $lang['edit'] .
	  "</a>) (<a href=del.php$club_url&type=area&area=$row[id]>" .
	  $lang['delete'] . '</a>)';
  }
  unset($res);
  echo '</ul>';
}
?>
</td>
<td>
<?php
# This one has the rooms
if ( $area )
{
  /*
  $res = db_query("select id, room_name, description, capacity
		     from `room`
		    where club    = '$club'
		      and area_id = $area
		    order by room_name");
  */
  $res = db_query("select id, room_name, description, display_order
		     from `room`
		    where club    = '$club'
		      and area_id = $area 
		    order by display_order, room_name");
  if ( $res->num_rows == 0 )
    echo $lang['no_rooms'];
  else {
    echo '<ul>';
    while ( $row = $res->fetch_assoc() )
    {
      echo '<li>(' . $row['display_order'] . ') ' .
	   $htmlEntit($row['room_name']) . ' (' .
	   $htmlEntit($row['description']) . ")
	   (<a href=edit_area_room.php$club_url&room=$row[id]&area=$area>" .
	   $lang['edit'] . "</a>)
	   (<a href=del.php$club_url&type=room&room=$row[id]&area=$area>" .
	   $lang['delete'] . '</a>)';
    }
    unset($res);
    echo '</ul>';
  }
} else {
  echo $lang['no_area_selected'];
}

?>

</tr>
<tr>
<td>
<h3 ALIGN=CENTER><?= $lang['add_area'] ?></h3>
<form action=add.php<?= $club_url ?> method=post>
<input type=hidden name=type value=area>

<TABLE>
  <TR><TD><?= $lang['name'] ?>:</TD>
      <TD><input type=text name=name maxlength=30></TD></TR>
  <TR><TD><?= $lang['display_order'] ?>:</TD>
      <TD><input type=text name=display_order maxlength=2></TD></TR>
</TABLE>
<input type=submit value="<?= $lang['add_area'] ?>">
</form>
</td>

<td>
<?php if ( isset ($area) ) { ?>
<h3 ALIGN=CENTER><?= $lang['add_room'] ?></h3>
<form action=add.php<?= $club_url ?> method=post>
<input type=hidden name=type value=room>
<input type=hidden name=area value=<?= $area ?>>

<TABLE>
  <TR><TD><?= $lang['name'] ?>:      </TD>
      <TD><input type=text name=name        maxlength=25></TD></TR>
  <TR><TD><?= $lang['description'] ?></TD>
      <TD><input type=text name=description maxlength=60></TD></TR>
  <TR><TD><?= $lang['display_order'] ?></TD>
      <TD><input type=text name=display_order maxlength=2></TD></TR>
</TABLE>
<input type=submit value="<?= $lang['add_room'] ?>">
</form>
<?php } else { echo '&nbsp;'; }?>
</td>
</tr>
</table>

<?php require 'trailer.inc.php' ?>

</body>
</html>
