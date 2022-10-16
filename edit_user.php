<?php

require 'include.inc.php';
#require 'mrbs_sql.inc.php';
if ( isset($zemtu->active) ) require 'zemtu.inc.php';

getAuthorised();

set_area_if_unset();
set_date_if_unset();

$userid = toUpperCaseGermanDoubleS(check_arg('userid'));


if ( getAuthorised(USER_LEVEL_ADMIN, FALSE, FALSE) ) {
  # we are admin
  $user_edits = false;
} else {
  $user_edits = true;
  # user is only allowed to edit his own record
  if ( getUserName() != $userid )
  {
    showAccessDenied();
    exit;
  }
}
  

// Done changing user information?
if ( check_arg('change_done') )
{
  # user is sent back somewhere else than admin
  if ( $user_edits )
    $back_location = 'admin_index.php';
  else
    $back_location = 'user_admin.php';

  send_http_header("Location: $back_location$club_url$date_url");
  exit;
}

print_header();

?>

<h2><?= $lang['edit_user'] ?></h2>


<!-- <table border=1> -->

<?php 
if ( $userid ) {
  $userid_slashed = addslashes($userid);
  
  if ( $change_user = check_arg('change_user') ) {
    $row = db_query("SELECT * FROM `user`
		      WHERE club = '$userclub'
			AND id   = '$userid_slashed'",
		    DB_RETURN_SINGLE_ROW_ASSOC);
    $user_descr_raw = $row['description'];
    log_admin('changebefore', 'user', '', $userid,
	      "$user_descr_raw ($row[account])",
	      new clUser($row));

    if ( isset($zemtu->active) &&
	 $zemtuPasswd = check_arg('zemtu_passwd') ) {
      # retrieve auth token anew
      list($zemtuGetAuthTokenMsg, $zemtuAuthTokenTemp) =
                              zemtuRetrieveAuthToken($userid, $zemtuPasswd);
      if ( $zemtuGetAuthTokenMsg == '' ) # message empty -> success
	$zemtuAuthTokenNew = $zemtuAuthTokenTemp;
      else
	# message not empty -> error; keep current token
	$zemtuAuthTokenNew = $row['zemtu_auth_token'];
    } else
      # keep current token
      $zemtuAuthTokenNew = $row['zemtu_auth_token'];
	      
    $result =
      db_query("UPDATE `user`
		   SET description      = '" .
			 addslashes(check_arg('description')) . "',
		       account          =  " .
			 check_arg('account', '/^\d+$/', 0) . ",
		       zemtu_auth_token = '$zemtuAuthTokenNew'
		 WHERE club = '$userclub'
		   AND id   = '$userid_slashed'");

    # check whether password shall be set
    $passwd1 = check_arg('passwd1');
    $passwd2 = check_arg('passwd2');
    if ( $passwd1 || $passwd2 )
      # demo passwords may be changed by the superuser only;
      # too much abuse otherwise
      if ( $userclub == 'demo' && $user != $auth['su_id'] )
	$set_password_msg = $lang['demo_password_unchangeable'];
      elseif ( $passwd1 == $passwd2 ) {
	$sql = "UPDATE `user`
		   SET password = '" . md5($passwd1) . "'
		 WHERE club = '$userclub'
		   AND id   = '$userid_slashed'";
	$result = db_query($sql);
        $set_password_msg = $lang['pwd_changed'];
	log_admin('changeafter', 'user', '', $userid, '--PASSWORD CHANGED--');
      } else
        # password confirmation doesn't match
	$set_password_msg = $lang['pwd_change_fail'];
    else
      $set_password_msg = '';
  }

  $row = db_query("SELECT * FROM `user`
		    WHERE club = '$userclub'
		      AND id   = '$userid_slashed'",
		  DB_RETURN_SINGLE_ROW_ASSOC);
  log_admin(( $change_user ? 'changeafter' : 'view' ),
	    'user', '', $userid, "$row[description] ($row[account])",
	    new clUser($row));
  # everything processed successfully
  flush_realtime_backup(); # CAUTION: errors sending the mail are not
			   # reacted upon!
?>

<h3 ALIGN=CENTER><?= $lang['edit_user'] ?></h3>

<?php if ( ! empty($set_password_msg) ) { ?>
  <center><strong><font color=#ff0000>
    <?= $set_password_msg ?>
  </font></strong></center>
<?php } ?>

<?php if ( ! empty($zemtuGetAuthTokenMsg) ) { ?>
  <center><strong><font color=#ff0000>
    <?= $lang['zemtu_token_error'] ?>: "<?= $zemtuGetAuthTokenMsg ?>"
  </font></strong></center>
<?php } ?>

<form action="<?= "$_SERVER[PHP_SELF]$club_url" ?>" method="post">
<input type=hidden name="userid" value="<?=$row['id']?>">
<TABLE align=center>
 <TR>
   <TD><?= $lang['user_id'] ?></TD>
   <TD><?= $htmlEntit($userid) ?> </TD>
 </TR>
 <TR>
   <TD><?= $lang['description'] ?></TD>
   <TD><input type=text name=description maxlength=40
	      value="<?= $htmlEntit($row['description']) ?>"
	      <?php if ( $user_edits ) echo 'readonly'; ?>>
   </TD>
 </TR>
 <TR>
   <TD><?= $lang['account'] ?></TD>
   <TD><input type=text name=account maxlength=10
	      value="<?= $row['account'] ?>"
	      <?php if ( $user_edits ) echo 'readonly'; ?>>
   </TD>
 </TR>
 <TR>
   <TD><?= $lang['new_password'] ?></TD>
   <TD><input type=password name=passwd1 value="" maxlength=50>
   </TD>
 </TR>
 <TR>
   <TD><?= $lang['confirm_password'] ?></TD>
   <TD><input type=password name=passwd2 value="" maxlength=50>
   </TD>
 </TR>
 <?php if ( isset($zemtu->active) && ! $user_edits ) {
	 # Zemtu auth data is displayed to admins only ?>
   <!-- empty row --><TR><TD>&nbsp;</TD><TD>&nbsp;</TD></TR>
   <TR>
     <TD><?= $lang['zemtu_auth_token']?>:</TD>
     <TD><?= $row['zemtu_auth_token']
	       ? $htmlEntit($row['zemtu_auth_token'])
	       : $lang['not_present'] ?>
     </TD>
   </TR>
   <TR>
     <TD><?= $lang['zemtu_password'] ?>:</TD>
     <TD><input type=password name=zemtu_passwd value="" maxlength=50></TD>
     <TD><em>(<?= $lang['only_for_token_retrieval'] ?>)</em></TD>
   </TR>
   <!-- empty row --><TR><TD>&nbsp;</TD><TD>&nbsp;</TD></TR>
 <?php } ?>
</TABLE>

<center>
<input type=submit name="change_user" value="<?= $lang['change'] ?>">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
<input type=submit name="change_done" value="<?= $lang['back_to_admin'] ?>">
</center>
</FORM>
<?php } ?>

<?php require 'trailer.inc.php' ?>

</body>
</html>
