<?php

require 'include.inc.php';


function logout_form_html() {
  global $url_args, $lang;

  ?>
    <p>
    <form method=post
          action=logout.php<?= $url_args ?>&do_logout=1">
      <input type=submit value="<?= $lang['logout_now'] ?>">
    </form>
  <?php
}


set_date_if_unset();


if ( $_REQUEST['do_logout'] ) {

  # check whether user/password combination is valid
  if ( getUserName() != $lang['end_user'] ) {
    # current logon still valid, request authentication
    logmsg(dbg, 1, 'User = ' . getUserName() . ', requesting authentication');
    #authGet($lang['logout_realm']);
    # Firefox remembers passwords for each realm separately even within then
    # same context; therefore, this realm is unified with that of the
    # regular login
    authGet(browserType("Netscape|Mozilla|Lynx") ? $lang["auth_realm_short"]
						 : $lang["auth_realm_long"]);
    $logout_successful = ( getUserName() == $lang['end_user'] );
  } else
    # logon data already invalid; seems we haven't been logged on at all
    $logout_successful = true;

  print_header(['infohighlight' => ! $logout_successful]);

  if ( $logout_successful ) {
    echo "<h2>$lang[logout_success_hd]</h2>
	  <b>$lang[logout_success]</b>\n";
	 
  } else {
    # still logged on; user has entered valid logon data
    echo '<h2><img src="img/attention.gif" align=middle>&nbsp;' .
	 $lang['logout_failed_hd'] .
	 "&nbsp;<img src=\"img/attention.gif\" align=middle></h2>\n" .
	 $lang['logout_failed'] .
	 $lang['logout_howto'];
    logout_form_html();
    
    require 'trailer.inc.php';
  }
    
  echo '</body></html>';
  exit;
  
} else {

  # this is the preparation part (pre-logout message)
  
  getAuthorised();
  
  set_area_if_unset();
  set_date_if_unset();
  
  print_header();

  echo "<h2>$lang[logout]</h2>\n" .
       $lang['logout_intro'] .
       $lang['logout_howto'];
       logout_form_html();

  require 'trailer.inc.php';
  echo '</body></html>';
  exit;
}

?>
