<?php

// define authorization constants
define ('AUTH_LEVEL_USER_CHANGE_OWN_ENTRIES',       0);
define ('AUTH_LEVEL_USER_CHANGE_BELONGING_ENTRIES', 1);
define ('AUTH_LEVEL_USER_MAY_CHANGE_OTHER_ENTRIES', 2);
define ('AUTH_LEVEL_ADMIN',                         3);

define ('USER_LEVEL_NOT_LOGGED_ON', 0);
define ('USER_LEVEL_NORMAL',        1);
define ('USER_LEVEL_PRIVILEGED',    2);
define ('USER_LEVEL_ADMIN',         3);


// include the authentification wrappers
require "auth_$auth[type].inc.php";

/* getAuthorised($level)
 * 
 * Check to see if the user name/password is valid
 * 
 * $level - The access level required
 *          may be 0 - no logged on user
 *                 1 - normal access
 *                 2 - Admin access
 * 
 * Returns:
 *   0        - The user does not have the required access
 *   non-zero - The user has the required access
 */
function getAuthorised($level = USER_LEVEL_NORMAL,
		       $exit  = TRUE, $load_userprefs = TRUE)
{
  global $lang, $auth,
	 $day, $month, $year, $area, $user, $club, $userclub, $user_level;

  logmsg(ent, 2, "--> getAuthorized($level, $exit, $load_userprefs)");

  # gather fundamental user data
  $user = getUserName();            # is set globally here
  $pass = getUserPassword();

  // read access for everyone without validation
  if     ( $level == 0 && $auth['read_access'] == 0 )
    {
      $retval = 1;
      $user_level = USER_LEVEL_NOT_LOGGED_ON;
      logmsg(dbg, 1, 'Read access for everyone');
    }
  elseif ( ! authValidateUser($user, $pass) )
    {
      $retval = 0;
      $user_level = USER_LEVEL_NOT_LOGGED_ON;
      logmsg(dbg, 1, "User $user not validated");
    }
  
  # Level=1 ==> normal 'read' access
  elseif ( $level == 1 && $auth['read_access'] )
    {
      $retval = 1;
      $user_level = USER_LEVEL_NORMAL;
      logmsg(dbg, 1, "Normal read access for user $user");
    }
  else
    {
      $retval = (authGetUserLevel() >= $level);
      if ( $retval )
	logmsg(dbg, 1, "Auth level $level for user $user@$userclub reached");
      else
	logmsg(dbg, 1, "Auth level $level for user $user@$userclub missed");
    }

  if ( $retval == 0 && $exit ) {
    # don't return; issue 'no permission' message and die
    logmsg(aut, 1, "$user@$userclub: not authorized");
    showAccessDenied();
    exit;
  }

  if ( $load_userprefs ) load_user_preferences();

  # optional post login hook function, to be defined in club or userclub
  # config file
  function_exists('PostLoginHook') and PostLoginHook();

  logmsg(ent, 2, "<-- getAuthorized($retval)");
  return $retval;
}

/* getWritable($creator, $user, $name)
 * 
 * Determines if a user is able to modify an entry
 *
 * $creator - The creator of the entry
 * $user    - Who wants to modify it
 *
 * Returns:
 *   0        - The user does not have the required access
 *   non-zero - The user has the required access
 */
function getWritable($owner, $owner_club, $creator)
{
  global $auth, $user, $userclub;

  logmsg(ent, 2, "--> getWritable($owner, $owner_club, $creator)");
  
  // Always allowed to modify your own stuff
  if ( $owner == $user && $owner_club == $userclub ) {
    logmsg(ent, 2, '<-- getWritable(1)');
    return 1;
  }

  if ( ($auth['write_access'] >= AUTH_LEVEL_USER_CHANGE_BELONGING_ENTRIES)
       && ($name == $user) )
    logmsg(ent, 2, '<-- getWritable(1)');
    return 1;
	  
  // Checks the needed access level
  if ( authGetUserLevel($user, $auth['admin']) >= $auth['write_access'] )
    logmsg(ent, 2, '<-- getWritable(1)');
    return 1;
  
  // Unauthorized access
  logmsg(ent, 2, '<-- getWritable(0)');
  return 0;
}

function authCheckBookingReadDetails($b) {
  # check whether current user is allowed to see bokking details;
  # returns true if yes, false otherwise
  global $auth, $user, $userclub;

  if ( authGetUserLevel() >= USER_LEVEL_PRIVILEGED )
    # privileged bookers and admins are allowed to see everything
    return true;

  switch($auth['read_details']) {
    case 3: # for all bookings
      return true;
    case 2: # for all bookings of your club
      return $userclub == $b['userclub'];
    case 1: # for bookings created by yourself
      return $userclub == $b['userclub'] &&
	     ( $user == $b['name'] || $user == $b['create_by'] );
    case 0: # only for own bookings
      return $userclub == $b['userclub'] && $user == $b['name'];
    default: # config error - this shouldn't happen
      return false;
  }
}

/* showAccessDenied()
 * 
 * Displays an appropate message when access has been denied
 * 
 * Returns: Nothing
 */
function showAccessDenied()
{
  global $lang, $day, $month, $year, $area;
  
  set_date_if_unset();
  set_area_if_unset();

  print_header();
  
  ?>
      <H1><?= $lang['accessdenied'] ?></H1>
      <P>
       <?= $lang['norights'] ?>
      </P>
      <P>
       <A HREF="<?= $_SERVER['HTTP_REFERER'] ?>"><?= $lang['returnprev'] ?></A>
      </P>
     </BODY>
    </HTML>
  <?php

  exit;
}
?>
