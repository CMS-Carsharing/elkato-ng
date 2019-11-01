<?php

require 'include.inc.php';

getAuthorised(USER_LEVEL_ADMIN);

#set_area_if_unset(); # wozu hier?
set_date_if_unset();


print_header();

?>

<h2><?= $lang['administration'] ?>: <?= $lang['admin_users'] ?></h2>

<table border=1>
<tr>
<th><center><b><?= $lang['users'] ?></b></center></th>
</tr>

<tr>
<td>
<?php 
# This cell has the users
$res = db_query("select id, description, account
		   from `user`
		  where club = '$club'
		  order by id");

if ( $res->num_rows == 0 ) {
  echo $lang['no_users'];
} else {
  echo '<ul>';
  while ($row = $res->fetch_row($res)) {
    $url_args = "$club_url&userid=" . urlencode($row[0]);
    echo '<li>' . $htmlEntit($row[0]) . ' = ' . $htmlEntit($row[1]) .
	      " ($row[2])" .
	      " (<a href=\"edit_user.php$url_args\">$lang[edit]</a>)" .
	      " (<a href=\"del_user.php$url_args\">$lang[delete]</a>)\n";
  }
  echo "</ul>\n";
}
?>
</td>
</tr>
<tr>
<td>
<h3 ALIGN=CENTER><?= $lang['add_user'] ?></h3>
<form action=add_user.php<?= $club_url ?> method=post>

<TABLE>
<TR><TD><?= $lang['user_id'] ?></TD>
    <TD><input type=text name=userid maxlength=16></TD></TR>
</TABLE>
<input type=submit value="<?= $lang['add_user'] ?>">
</form>
</td>

</tr>
</table>

<?php require 'trailer.inc.php'; ?>

</body>
</html>
