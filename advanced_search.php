<?php

require 'include.inc.php';

getAuthorised();

set_date_if_unset();
set_area_if_unset();

# remember today as preselected date
$this_d = date('d');
$this_m = date('m');
$this_y = date('Y');


print_header(['disable_caching' => false]);

?>

<h2><?= $lang['adv_search_hd'] ?></h2>

<?= $lang['search_default'] ?>

<form action=search.php method=get>

<table border>
 <tr><th><?= $lang['search_for'] ?></th>
     <th><?= $lang['display_options'] ?></th></tr>

 <tr><td><table>
  <tr><td><?= $lang['book_for'] ?>:</td>
      <td><select name="sel_owner">
	    <option value=all>-- <?= $lang['does_not_matter'] ?> --</option>
	    <option value=all_but_me>-- <?= $lang['all_but_me'] ?> --</option>
	    <?php
	      # selections for involved groups - only if external access
	      # allowed at all and detail view for other users allowed
	      if ( isset($auth['ext']) &&
		   ( authGetUserLevel()    >= USER_LEVEL_PRIVILEGED ||
		     $auth['read_details'] >= 2 ) )
		foreach ( array_merge(array($club => true), $auth['ext'])
			    as $clubtag => $val )
		  # "foreign" clubs only if detail view allowed for them
		  if ( $clubtag              == $club            ||
		       authGetUserLevel()    >= USER_LEVEL_ADMIN ||
		       $auth['read_details'] >= 3 )
		    echo "<option value=club_$clubtag>-- " .
			 mb_strtoupper($clubtag) . $lang['members'] .
			 ' --</option>';
 
	      # enumerate users
	      $res = db_query("select * from `user`
				where club = '$userclub'
				order by id");
	      while ( $row = $res->fetch_assoc() )
		# other users only if detail view allowed for them
		if ( $row['id']            == $user                 ||
		     authGetUserLevel()    >= USER_LEVEL_PRIVILEGED ||
		     $auth['read_details'] >= 2 )
		  echo '<option value="' . $htmlEntit($row['id']) . '"' .
		       ( $row['id'] == $user ? ' selected' : '' ) .
		       '>' . $htmlEntit($row['id']) . ' (' .
		       $htmlEntit($row['description']) .
		       ")</option>\n";
	    ?>
	  </select>
      </td>
  </tr>
  
  <tr><td><?= $lang['room'] ?>:</td>
      <td><select name='sel_room'>
	    <option value=all selected>-- <?= $lang['does_not_matter'] ?> --
	    </option>
	    <?php
	      # assemble choice list of all resources, grouped by areas
	      $res = db_query("select a.id as area_id, a.area_name,
				      r.id as room_id, r.room_name,
				      r.description
				 from      `room` as r
				 left join `area` as a on a.club = r.club and
							  a.id   = r.area_id
				where r.club = '$club'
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
		    echo "<option value=area$curr_area>" .
			 "-- $lang[all_in_area] --</option>\n";
		  }
	  
		  # the room item itself
		  echo '<option value=' . $row['room_id'] . '>' .
		       $htmlEntit($row['room_name']) . ' (' .
		       $htmlEntit($row['description']) . ')' .
		       "</option>\n";
		}
		# closing optgroup
		echo "</optgroup>\n";
	      }
	    ?>
	  </select>
      </td>
  </tr>
  
  <tr><td><?= $lang['book_start_from'] ?>:</td>
      <td><input name='s_from' type=RADIO value=1 checked><!--
	  --><?php genDateSelector('s_from_', $this_d, $this_m, $this_y) ?>
	  &nbsp;&nbsp;&nbsp;
	  <input name='s_from' type=RADIO value=0><!--
	  --><?= $lang['does_not_matter'] ?>
      </td>
  </tr>
  <tr><td><?= $lang['book_start_to'] ?>:</td>
      <td><input name='s_to' type=RADIO value=1><!--
	  --><?php genDateSelector('s_to_', $this_d, $this_m, $this_y) ?>
	  &nbsp;&nbsp;&nbsp;
	  <input name='s_to' type=RADIO value=0 checked><!--
	  --><?= $lang['does_not_matter'] ?>
	  
      </td>
  </tr>
  <tr><td><?= $lang['book_end_from'] ?>:</td>
      <td><input name='e_from' type=RADIO value=1><!--
	  --><?php genDateSelector('e_from_', $this_d, $this_m, $this_y) ?>
	  &nbsp;&nbsp;&nbsp;
	  <input name='e_from' type=RADIO value=0 checked><!--
	  --><?= $lang['does_not_matter'] ?>
      </td>
  </tr>
  <tr><td><?= $lang['book_end_to'] ?>:</td>
      <td><input name='e_to' type=RADIO value=1><!--
	  --><?php genDateSelector('e_to_', $this_d, $this_m, $this_y) ?>
	  &nbsp;&nbsp;&nbsp;
	  <input name='e_to' type=RADIO value=0 checked><!--
	  --><?= $lang['does_not_matter'] ?>
      </td>
  </tr>
 
  <tr><td nowrap><?= $lang['search_descr'] ?>:</td>
      <td><INPUT TYPE=TEXT NAME="search_descr" maxlength=40>
      </td>
  </tr>
 
  <tr><td><?= $lang['status'] ?>:</td>
      <td><input name="active" type=checkbox checked><?= $lang['active'] ?>
	  &nbsp;&nbsp;&nbsp;
	  <input name="inactive" type=checkbox><?= $lang['inactive'] ?>
      </td>
  </tr>
 
  <tr><td>&nbsp;</td></tr>
  
  <tr><td colspan=2><strong><?= $lang['done'] ?></strong></td></tr>
  <tr><td><?= $lang['done_by'] ?>:</td>
      <td><select name="sel_booker">
	    <option value=all selected>-- <?= $lang['does_not_matter'] ?> --
	    </option>
	    <option value=all_but_me>-- <?= $lang['all_but_me'] ?> --</option>
	    <?php
	      # enumerate users
	      $res = db_query("select * from `user`
				where club = '$userclub'
				order by id");
	      while ( $row = $res->fetch_assoc() )
		# other users only if detail view allowed for them
		if ( $row['id']            == $user                 ||
		     authGetUserLevel()    >= USER_LEVEL_PRIVILEGED ||
		     $auth['read_details'] >= 2 )
		  echo '<option value="' . $htmlEntit($row['id']) .'">' .
		       $htmlEntit($row['id']) . ' (' .
		       $htmlEntit($row['description']) .
		       ")</option>\n";
	    ?>
	  </select>
      </td>
  </tr>
  <tr><td><?= $lang['done_from'] ?>:</td>
      <td><input name='d_from' type=RADIO value=1><!--
	  --><?php genDateSelector('d_from_', $this_d, $this_m, $this_y) ?>
	  &nbsp;&nbsp;&nbsp;
	  <input name='d_from' type=RADIO value=0 checked><!--
	  --><?= $lang['does_not_matter'] ?>
      </td>
  </tr>
  <tr><td><?= $lang['done_to'] ?>:</td>
      <td nowrap>
	  <input name='d_to' type=RADIO value=1><!--
	  --><?php genDateSelector('d_to_', $this_d, $this_m, $this_y) ?>
	  &nbsp;&nbsp;&nbsp;
	  <input name='d_to' type=RADIO value=0 checked><!--
	  --><?= $lang['does_not_matter'] ?>
 </table></td>

 <td><table>
  <tr><td align=right><?= $lang['order_by'] ?></td>
      <td><select name="order1">
	    <option value="start_time" ><?= $lang['order_start'] ?></option>
	    <option value="end_time"   ><?= $lang['order_end']   ?></option>
	    <option value="name" selected><!--
	      --><?= $lang['order_name']  ?></option>
	    <option value="room_name"  ><?= $lang['order_room']  ?></option>
	    <option value="description"><?= $lang['order_descr'] ?></option>
	    <option value="storno"     ><?= $lang['order_status']?></option>
	    <option value="id"         ><?= $lang['order_id']    ?></option>
	  </select>
      </td></tr>
  <tr><td align=right><?= $lang['then_by'] ?></td>
      <td><select name="order2">
	    <option value="start_time" selected><!--
	      --><?= $lang['order_start'] ?></option>
	    <option value="end_time"   ><?= $lang['order_end']   ?></option>
	    <option value="name"       ><?= $lang['order_name']  ?></option>
	    <option value="room_name"  ><?= $lang['order_room']  ?></option>
	    <option value="description"><?= $lang['order_descr'] ?></option>
	    <option value="storno"     ><?= $lang['order_status']?></option>
	    <option value="id"         ><?= $lang['order_id']    ?></option>
	  </select>
      </td></tr>
  <tr><td align=right><?= $lang['then_by'] ?></td>
      <td><select name="order3">
	    <option value="start_time" ><?= $lang['order_start'] ?></option>
	    <option value="end_time"   ><?= $lang['order_end']   ?></option>
	    <option value="name"       ><?= $lang['order_name']  ?></option>
	    <option value="room_name" selected><!--
	      --><?= $lang['order_room']  ?></option>
	    <option value="description"><?= $lang['order_descr'] ?></option>
	    <option value="storno"     ><?= $lang['order_status']?></option>
	    <option value="id"         ><?= $lang['order_id']    ?></option>
	  </select>
      </td></tr>
 </table>
 
 <p>
 <table>
  <tr><td><input type=checkbox name=show_creation></td>
      <td><?= $lang['show_creation'] ?></td>
  </tr>
 </table>
 </td></tr>

 <tr><td colspan=2 align=center>
  <input type=submit value="<?= $lang['start_search'] ?>">
 </td></tr>

</table>


<?= $std_input ?>
</form>


<table border>
 <tr><th><?= $lang['search_number_hd'] ?></th></tr>
 <tr><td>
  <form action=view_entry.php method=get>
    <?= $std_input ?>
   
    <b><?= $lang['search_number'] ?></b>
    <input type=text maxlength=6 size=6 name=id>
    <input type=submit value="<?= $lang['start_search'] ?>">
  </form>
 </td></th>
</table>

<?php require 'trailer.inc.php' ?>

</html>
</body>
