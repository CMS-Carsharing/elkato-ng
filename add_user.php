<?php

require 'include.inc.php';

getAuthorised(USER_LEVEL_ADMIN);


# This file is for adding new users

$userid = toUpperCaseGermanDoubleS(check_arg('userid'));

if ( $userid == '' )
  $err = $lang['enter_name_first'];

if ( empty($err) ) {
  $userid_q = addslashes($userid);
  if ( ! db_query("insert into `user`
			  (  club,                       id)
		   values ('$club', '" . addslashes($userid) . "')") )
    $err = $db_conn->error;
}

if ( empty($err) ) {
  logmsg(adm, 1, "Added user $userid");
  log_admin('create', 'user', '', $userid, '',
	    new clUser(array('club'          => $club,
			     'id'            => $userid)));
  # everything processed successfully
  flush_realtime_backup(); # CAUTION: errors sending the mail are not
			   # reacted upon!
  send_http_header("Location: edit_user.php$club_url&userid=" .
		   urlencode($userid));
  
} else {
  # some time, a proper form should be set up here
  logmsg(adm, 1, "Add error: $err");
  echo $err;
}
?>
