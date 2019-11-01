<?php

require 'include.inc.php';

getAuthorised(USER_LEVEL_ADMIN);

set_area_if_unset();
set_date_if_unset();

print_header();

?>

<h2><?= $lang['admin_infolink_hd'] ?></h2>

<?php

if ( check_arg('activate_link', '/^1$/') ) {
  setParam('info_timestamp', $now);

  ?>
    <center><strong><font color=blue>
      <?= 'Zeitpunkt gesetzt' ?>
    </font></strong></center>
  <?php

}

?>

<form action="<?= $_SERVER['PHP_SELF'] ?>">
<?= $std_input ?>
<input type=hidden name="activate_link" value="1">
<TABLE align=center>
 <TR>
   <TD><?= 'Letzte Info-Nachricht von:' ?></TD>
   <TD><input type=text name=news_time maxlength=25
	      value="<?= timeString(getParam('info_timestamp'), 1) ?>"
	      readonly>
   </TD>
 </TR>
</TABLE>

<center>
<input type=submit value='<?= 'Zeitpunkt der letzten Nachricht auf "jetzt" setzen' ?>'>
</center>
</FORM>

<?php require 'trailer.inc.php' ?>

</body>
</html>
