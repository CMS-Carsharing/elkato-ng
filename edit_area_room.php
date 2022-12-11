<?php

require 'include.inc.php';

getAuthorised(USER_LEVEL_ADMIN);

#set_area_if_unset();                  # no, not here
$area = check_arg('area', '/^\d+$/');  # instead
$room = check_arg('room', '/^\d+$/');
set_date_if_unset();


// Done changing area or room information?
if ( check_arg('change_done') )
{
#  if ( $room )
#  should no longer be necessary ...
#  {  // Get the area the room is in
#    $sql = "SELECT * FROM `room`
#	     WHERE club = '$club'
#	       and id   = $room";
#    $res = db_query($sql);
#    $row = $res->fetch_assoc();
#    $area = $row['area_id'];
#  }
  send_http_header("Location: admin.php$url_args&area=$area");
  exit;
}

print_header();

?>

<h2><?= $lang['edit_area_room_hd'] ?></h2>

<!--<table border=1>-->

<?php 
if ( $room )
{
  if ( $change_room = check_arg('change_room') )
  {
    # check validity of activation date input
#    if ( $active ) {
#      if (preg_match ('/php/i', 'PHP is the web scripting language of choice.')) {
#	  print 'A match was found.';
#      } else {
#	  print 'A match was not found.';
#      }
#    }
    
    $roomOld = db_query("SELECT * FROM `room`
			  WHERE club = '$club'
			    and id   = $room",
			DB_RETURN_SINGLE_ROW_ASSOC);
    log_admin('changebefore', 'resource', $room,
	      $roomOld['room_name'],
	      $roomOld['description'] .
	      '/' . $roomOld['area_id'] . '/' . $roomOld['display_order'],
	      new clRoom($roomOld));
    db_query("UPDATE `room`
		 SET room_name     = '" .
		       db_escape_string(check_arg('room_name'))   . "',
		     description   = '" .
		       db_escape_string(check_arg('description')) . "',
		     info_url      = '" .
		       db_escape_string(check_arg('info_url'))    . "',
		     area_id       = '" .
		       check_arg('area_id',       '/^\d+$/', 1) . "',
		     display_order = '" .
		       check_arg('display_order', '/^\d+$/', 1) . "',
		     zemtu_id      = '" .
		       check_arg('zemtu_id',      '/^\d+$/', 0) . "',
		     fg_color      = '" .
		       check_arg('fg_color',      '/^[\da-f]{6}$/i', '') . "',
		     bg_color      = '" .
		       check_arg('bg_color',      '/^[\da-f]{6}$/i', '') . "',
		     hover_color   = '" .
		       check_arg('hover_color',   '/^[\da-f]{6}$/i', '') . "'
	       WHERE club = '$club'
		 and id   = $room");
  }

  $row = db_query("SELECT * FROM `room`
		    WHERE club = '$club'
		      and id   = $room",
		  DB_RETURN_SINGLE_ROW_ASSOC);
  log_admin(( $change_room ? 'changeafter' : 'view' ),
	    'resource', $room, $row['room_name'],
	    "$row[description]/$row[area_id]/$row[display_order]",
	    new clRoom($row));

  if ( $change_room )
    # everything processed successfully
    flush_realtime_backup(); # CAUTION: errors sending the mail are not
			     # reacted upon!
?>

<h3 ALIGN=CENTER><?= $lang['edit_room'] ?></h3>
<form action="<?= $_SERVER['PHP_SELF'] ?>">
<?= $std_input ?>
<input type=hidden name="area" value="<?= $area      ?>">
<input type=hidden name="room" value="<?= $row['id'] ?>">
<CENTER>
<TABLE>
  <TR>
    <TD><?= $lang['name'] ?>:</TD>
    <TD colspan=2><input type=text name=room_name maxlength=25
	       value="<?= $htmlEntit($row['room_name']) ?>"></TD>
  </TR>
  <TR>
    <TD><?= $lang['description'] ?>:</TD>
    <TD colspan=2><input type=text name=description maxlength=60
	       value="<?= $htmlEntit($row['description']) ?>">
    </TD>
  </TR>
  <TR>
    <TD><?= $lang['area'] ?>:</TD>
    <TD colspan=2>
      <select name="area_id">
	<?php
	  $res_areas = db_query("SELECT id, area_name
				   FROM `area`
				  where club = '$club'
				  ORDER BY display_order");
	  while ( $areas_row = $res_areas->fetch_assoc() ) {
	    echo "<option value=\"$areas_row[id]\"" .
		  ( $row['area_id'] == $areas_row['id'] ? ' selected'
							: '' ) . '>';
	    echo $htmlEntit($areas_row['area_name']);
	    echo "</option>\n";
	  }
	?>
      </SELECT>
    </TD>
  </TR>
  <TR>
    <TD><?= $lang['info_url'] ?>:</TD>
    <TD colspan=2><input type=text name=info_url maxlength=100
	       value="<?= $htmlEntit($row['info_url']) ?>">
    </TD>
  </TR>
  <TR>
    <TD><?= $lang['display_order'] ?>:</TD>
    <TD><input type=text name=display_order maxlength=2 size=2
	       value="<?= $row['display_order'] ?>">
    </TD>
  </TR>
  <?php if ( isset($zemtu->active) ) { ?>
    <TR>
      <TD><?= $lang['zemtu_id'] ?>:</TD>
      <TD><input type=text name=zemtu_id maxlength=5 size=5
		 value="<?= $row['zemtu_id'] ? $row['zemtu_id'] : '' ?>">
       <TD><em>(<?= $lang['with_obc_only'] ?>)</em></TD>
    </TR>
  <?php } ?>
  <TR>
    <TD><?= $lang['bg_color'] ?>:</TD>
    <TD>#<input type=text name=bg_color maxlength=6 size=6
	       value="<?= $row['bg_color'] ?>">
    </TD>
    <TD rowspan=3 style="vertical-align:middle">
      <em><?= $lang['color_explanation'] ?></em>
    </TD>
  </TR>
  <TR>
    <TD><?= $lang['fg_color'] ?>:</TD>
    <TD>#<input type=text name=fg_color maxlength=6 size=6
	       value="<?= $row['fg_color'] ?>">
    </TD>
  </TR>
  <TR>
    <TD><?= $lang['hover_color'] ?>:</TD>
    <TD>#<input type=text name=hover_color maxlength=6 size=6
	       value="<?= $row['hover_color'] ?>">
    </TD>
  </TR>
  <!-- unfinished new deactivation function
  <TR>
    <TD><?= 'Aktiv ab' ?>:</TD>
    <TD><input type=text name=active size=10 maxlength=10
	       value="">
    </TD>
    <td>TT.MM.JJJJ
    </TD>
  </TR>
  <TR>
    <TD><?= 'Inaktiv ab' ?>:</TD>
    <TD><input type=text name=inactive size=10 maxlength=10
	       value="">
    </TD>
    <td>TT.MM.JJJJ
    </TD>
  </TR>
  -->
  <TR>
    <TD><?= $lang['id_number'] ?>:</TD>
    <TD><?= $room ?></TD>
  </TR>
</TABLE>

<input type=submit name="change_room" value="<?= $lang['change'] ?>">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
<input type=submit name="change_done" value="<?= $lang['back_to_admin'] ?>">
</FORM>
<?php } ?>

<?php
if ( $area )
{
  if ( $change_area = check_arg('change_area') )
  {
    $areaOld = db_query("SELECT * FROM `area`
			  WHERE club = '$club'
			    and id   = $area",
			DB_RETURN_SINGLE_ROW_ASSOC);
    log_admin('changebefore', 'area', $area,
	      $areaOld['area_name'] . '/' . $areaOld['display_order'],
	      '', new clArea($areaOld));

    db_query("UPDATE `area`
		 SET area_name     = '" . db_escape_string(
                                                check_arg('area_name')) . "',
		     display_order = '" . check_arg('display_order',
						    '/^\d+$/', 1) . "',
		     table_font_spacing
				   = '" . check_arg('table_font_spacing',
						    '/^[pm]$/', 'p') . "',
		     table_align   = '" . check_arg('table_align',
						    '/^[lcr]$/', 'c') . "'
	       WHERE club = '$club'
		 and id   = $area");
  }

  $row = db_query("SELECT * FROM `area`
		    WHERE club = '$club'
		      and id   = $area",
		  DB_RETURN_SINGLE_ROW_ASSOC);
  $area_name_raw = $row['area_name'];
  
  log_admin(( $change_area ? 'changeafter' : 'view' ),
	    'area', $area, "$area_name_raw/" . $row['display_order'],
	    '', new clArea($row));

  if ( $change_area )
    # everything processed successfully
    flush_realtime_backup(); # CAUTION: errors sending the mail are not
			     # reacted upon!
?>

<h3 ALIGN=CENTER><?= $lang['edit_area'] ?></h3>
<form action="<?= $_SERVER['PHP_SELF'] ?>">
<?= $std_input ?>
<input type=hidden name="area" value="<?=$row['id']?>">
<CENTER>
<TABLE>
  <TR>
    <TD><?= $lang['name'] ?>:</TD>
    <TD><input type=text name=area_name maxlength=30
	       value="<?= $htmlEntit($area_name_raw) ?>">
    </TD>
  </TR>
  <TR>
    <TD><?= $lang['display_order'] ?>:</TD>
    <TD><input type=text name=display_order maxlength=2 size=2
	       value="<?= $row['display_order'] ?>">
    </TD>
  </TR>
  <TR>
    <TD><?= $lang['area_font_spacing'] ?>:</TD>
    <TD><select name=table_font_spacing>
	  <?php
	    foreach (array('p', 'm') as $optval)
	      echo "<option value=\"$optval\"" .
		   ($row['table_font_spacing'] == $optval ? ' selected' : '') .
		   '>' . $lang["font_spacing_$optval"] . "</option>\n";
	  ?>
	</select>
    </TD>
  </TR>
  <TR>
    <TD><?= $lang['area_resname_align'] ?>:</TD>
    <TD><select name=table_align>
	  <?php
	    foreach (array('l', 'c', 'r') as $optval)
	      echo "<option value=\"$optval\"" .
		   ($row['table_align'] == $optval ? ' selected' : '') .
		   '>' . $lang["align_$optval"] . "</option>\n";
	  ?>
	</select>
    </TD>
  </TR>
  <TR>
    <TD><?= $lang['id_number'] ?>:</TD>
    <TD><?= $area ?></TD>
  </TR>
</TABLE>

<input type=submit name="change_area" value="<?= $lang['change'] ?>">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
<input type=submit name="change_done" value="<?= $lang['back_to_admin'] ?>">
</form>
<?php } ?>
<!--</TABLE>-->
</CENTER>
<?php require 'trailer.inc.php' ?>

</body>
</html>
