<?php

require 'include.inc.php';
require 'version_info.inc.php';

# prove general access permission
getAuthorised();

set_area_if_unset();
set_date_if_unset();


print_header();


# retrieve user authorization level
$is_admin = (authGetUserLevel(true) >= USER_LEVEL_ADMIN);

if ( $is_admin ) {
  # admin user
  ?>
  
    <h2><?= $lang['administration'] ?></h2>
    
    <ul><li><A HREF="admin.php<?= "$club_url$date_url" ?>"><?= $lang['admin_area_room'] ?></A>
	<li><A HREF="user_admin.php<?= $url_args ?>"><?= $lang['admin_users'] ?></A>
	<li><A HREF="reporting.php<?= $url_args ?>"><?= $lang['admin_acc_rep'] ?></A>
	<?php if ( $info_link ) { ?>
	  <li><A HREF="admin_infolink.php<?= $url_args ?>"><?= $lang['admin_infolink'] ?></A>
	<?php } ?>
    </ul>
     
  <?php
} else {
  # normal user
  ?>
  
     <h2><?= $lang['user_settings_for'] ?> <i><?= getUserName() ?></i></h2>
     
     <ul>
	 <!-- no user profile to maintain yet
	 <li><A HREF="edit_profile.php<?= $url_args ?>"><?= $lang['edit_user_prefs'] ?></A>
	 -->
	 <li><A HREF="edit_user.php<?= $url_args ?>&userid=<?= $user ?>"><?= $lang['change_pwd'] ?></A>
     </ul>
     
  <?php
}

echo "<p><a href=\"calendar.php$url_args\">$lang[returncal]</a>\n";


if ( $is_admin ) {
?>

<p>
<table border=1>
 <tr><th colspan=2><?= $lang['system_settings'] ?></th></tr>
 <tr><td class=conflist><?= $lang['club_abbr'] ?></td>
     <td class=conflist><?= mb_strtoupper($club) ?></td></tr>
 <tr><td class=conflist><?= $lang['time_grid'] ?></td>
     <td class=conflist><?= durationString($resolution) ?></td></tr>
 <tr><td class=conflist><?= $lang['max_booking_period'] ?></td>
     <td class=conflist><?= durationString($max_booking_period) ?></td></tr>
 <tr><td class=conflist><?= $lang['free_cancel'] ?></td>
     <td class=conflist><?= durationString($storno_allowed_before) ?></td></tr>
 <tr><td class=conflist><?= $lang['cancel_calcrule'] ?></td>
     <td class=conflist><?= $truncate_storno ?
			        $lang['cancel_stornoperiod']
			      : $lang['cancel_endofbooking'] ?></td></tr>
 <tr><td class=conflist><?= $lang['allow_create'] ?></td>
     <td class=conflist>
       <?= $auth['create_for_others'] ? $lang['create_for_all']
				      : $lang['create_own_only'] ?></td></tr>
 <tr><td class=conflist><?= $lang['allow_change'] ?></td>
     <td class=conflist>
       <?php
	  switch ( $auth['change_for_others'] ) {
	    case 0: echo $lang['own_book_only'];   break;
	    case 1: echo $lang['own_and_created']; break;
	    case 2: echo $lang['all_bookings'];    break;
	  }
       ?></td></tr>
 <tr><td class=conflist><?= $lang['allow_delete'] ?></td>
     <td class=conflist>
       <?php
	  switch ( $auth['delete_for_others'] ) {
	    case 0: echo $lang['own_book_only'];   break;
	    case 1: echo $lang['own_and_created']; break;
	    case 2: echo $lang['all_bookings'];    break;
	  }
       ?></td></tr>
 <tr><td class=conflist><?= $lang['conf_book_required'] ?></td>
     <td class=conflist><?= $confirm_booking ? $lang['yes'] : $lang['no'] ?>
     </td></tr>
 <tr><td class=conflist><?= $lang['warn_future'] ?></td>
     <td class=conflist><?= durationString($warn_future_days * 86400) ?>
     </td></tr>
 <tr><td class=conflist><?= $lang['admins'] ?></td>
     <td class=conflist>
       <?php
         $authAdmin = array_filter($auth['admin'],
                                   fn($_) => $_ != $auth['su_id']);
         sort($authAdmin);
         echo join(', ', $authAdmin);
       ?></td></tr>
 <tr><td class=conflist><?= $lang['priv_bookers'] ?></td>
     <td class=conflist>
       <?php
	 if ( $auth['privileged'] ) {
           $authPriv = $auth['privileged'];
           sort($authPriv);
           echo join(', ', $authPriv);
         }
	 else
	   echo $lang['none'];
       ?></td></tr>
 <tr><td class=conflist><?= $lang['cross_booking_allowed'] ?></td>
     <td class=conflist>
       <?php
	 if ( $auth['ext'] ) {
           $extClubs = array_keys($auth['ext']);
           sort($extClubs);
           echo mb_strtoupper(join(', ', $extClubs));
         }
	 else
	   echo $lang['none'];
       ?></td></tr>
 <tr><td colspan=2 align=center>
       <a href="mailto:webmaster@elkato.de?subject=<?= mb_strtoupper($club) ?>-<?= $lang['change_req_subj'] ?>"><!--
       --><?= $lang['change_req'] ?></a></td></tr>
</table>
<p>
<table border=1>
 <tr><th colspan=2><?= $lang['cs_communication'] ?></th></tr>
 <tr><td class=conflist><?= $lang['username'] ?></td>
     <td class=conflist><?= $user ?></td></tr>
 <tr><td class=conflist><?= $lang['your_browser'] ?></td>
     <td class=conflist><?= $_SERVER['HTTP_USER_AGENT'] ?></td></tr>
 <tr><td class=conflist><?= $lang['browser_lang'] ?></td>
     <td class=conflist><?= $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?
			    $_SERVER['HTTP_ACCEPT_LANGUAGE'] :
			    $lang['none'] ?></td></tr>
 <tr><td class=conflist><?= $lang['sys_lang'] ?></td>
     <td class=conflist><?= $lang_set['tag'] ?></td></tr>
 <tr><td class=conflist><?= $lang['ip_addr'] ?></td>
     <td class=conflist><?= $_SERVER['REMOTE_ADDR'] ?></td></tr>
 <tr><td class=conflist><?= $lang['srv_proto'] ?></td>
     <td class=conflist><?= $_SERVER['SERVER_PROTOCOL'] ?></td></tr>
</table>
<p>
<table border=1>
 <tr><th colspan=2><?= $lang['system_data'] ?></th></tr>
 <tr><td class=conflist><?= $lang['elbu_version'] ?></td>
     <td class=conflist><?= $elbuCommitInfo ?></td></tr>
 <tr><td class=conflist><?= $lang['php_version'] ?></td>
     <td class=conflist><?= phpversion() ?></td></tr>
 <tr><td class=conflist><?= $lang['hostname'] ?></td>
     <td class=conflist><?= $_SERVER['SERVER_NAME'] ?></td></tr>
 <tr><td class=conflist><?= $lang['db_name'] ?></td>
     <td class=conflist><?= $db_database ?></td></tr>
 <tr><td class=conflist><?= $lang['current_time'] ?></td>
     <td class=conflist><?= timeString($now, 1) ?></td></tr>
</table>

<?php
}

require 'trailer.inc.php';
?>

</body></html>
