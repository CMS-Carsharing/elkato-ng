<?php

/* getAuth($realm)
 * 
 * Request that the username/password be given for the specified realm
 * 
 * $realm - Which username/password do we want.
 * 
 * Nothing
 */
function authGet($realm = '')
{
  global $lang;

  logmsg(dbg, 1, 'Performing HTTP authentication');
  
  if ( $realm == '' ) # no realm given, use default
    $realm = ( browserType("Netscape|Mozilla|Lynx") 
		? $lang['auth_realm_short']
		: $lang['auth_realm_long'] );

  Header("WWW-Authenticate: Basic realm=\"$realm\"");
  Header("Status: 401 Unauthorized");
}

/* authValidateUser($user, $pass)
 * 
 * Checks if the specified username/password pair are valid
 * 
 * $user  - The user name
 * $pass  - The password
 * 
 * Returns:
 *   0        - The pair are invalid or do not exist
 *   non-zero - The pair are valid
 */
function authValidateUser(&$user, $pass)
# the $user argument is by reference since it can be altered by the
# authCheckGivenUser call
{
  global $auth, $club, $userclub;
	
  logmsg(ent, 2, "--> authValidateUser($user, ***)");

  # Check if we do not have a username/password
  if ( ! isset($user) || $user == '' || ! isset($pass) )
  {
    authGet();
    logmsg(ent, 2, '<-- authValidateUser(0)');
    return 0;
  }

  # club must be given, otherwise logon fails
  if ( ! isset($club) )
  {
    logmsg(aut, 1, "No club given! Could not log on user $user@$userclub.");
    logmsg(ent, 2, '<-- authValidateUser(0)');
    return 0;
  }

  if ( authCheckGivenUser($user, $pass) ) {
    logmsg(aut, 1, "User $user@$userclub logged on to " .
		   "club $club successfully.");
    logmsg(ent, 2, '<-- authValidateUser(1)');
    return 1;
  }

  // If we failed prompt for username/password
  if ( $user || $pass ) authGet();
  
  # nothing worked so far, thus we failed in the end
  logmsg(aut, 1, "Failed to log on user $user@$userclub to club $club!");
  logmsg(ent, 2, '<-- authValidateUser(0)');
  return 0;
}

function authCheckGivenUser(&$user, $pass)
# checks user/pwd agains database; does NOT request HTTP authentication
# the $user argument is by-reference since it can be altered by the
# database call (see ISO/UTF issue below)
{
  global $auth, $club, $userclub;
	
  logmsg(ent, 2, "--> authCheckGivenUser($user, ***)");

  # invalid club?
  if ( ! club_defined() ) {
    logmsg(aut, 1, "Club \"$club\" not defined! Could not check user $user.");
    logmsg(ent, 2, '<-- authCheckGivenUser(false)');
    return false;
  }

  # invalid userclub?
  if ( ! club_defined($userclub) ) {
    logmsg(aut, 1, "User club \"$userclub\" not defined! " .
		   "Could not check user $user.");
    logmsg(ent, 2, '<-- authCheckGivenUser(false)');
    return false;
  }

  # cross-login for user club allowed?
  if ( $club != $userclub && ! ($auth['ext'][$userclub] ?? false) ) {
    logmsg(aut, 1, "External access from user club \"$userclub\" " .
		   "to club \"$club\" not allowed!");
    logmsg(ent, 2, '<-- authCheckGivenUser(false)');
    return false;
  }

  # are we superuser?
  if ( $user == $auth['su_id'] ) {
    # superuser password is specified in config file
    if ( md5($pass . $auth['su_pwd_salt']) == $auth['su_pwd_enc'] ) {
      logmsg(aut, 1, 'Superuser login succeeded.');
      logmsg(ent, 2, '<-- authCheckGivenUser(true)');
      return true;
    } else {
      logmsg(aut, 1, 'Superuser login failed!');
      logmsg(ent, 2, '<-- authCheckGivenUser(false)');
      return false;
    }
  }

  # No superuser, normal login
  # Get user from table.
  # As long as we do not experience any user/password encoding trouble
  # in the UTF-8-based application, we refrain from any precaution
  # in this regard and rely on the authentication data delivered by the
  # browsers to always be UTF-8 encoded.
  if ( $row = db_query("select id
                          from `user`
                         where club = '$userclub'
                           and id       = '" . db_escape_string($user) . "'
                           and password = '" . md5             ($pass) . "'",
                       DB_RETURN_SINGLE_ROW_ASSOC) ) {
    # The database charset collation allows certain spelling deviations (mainly
    # concerning umlauts and accent letters) to still be accepted as valid
    # login names. However, if, for example, user SÜßER logs in as "sußer",
    # we still want to use the well-defined and saved name SÜßER in the
    # application. For this, we write back the user id returned by the database
    # to the $user variable. (For this, $user must be passed back to calling
    # functions as a by-reference argument.)
    $user = $row['id'];
    
    logmsg(aut, 1, "User $user valid for user club $userclub.");
    logmsg(ent, 2, '<-- authCheckGivenUser(true)');
    return true;
  }

  # nothing worked so far, thus we failed in the end
  logmsg(aut, 1, "User $user invalid for user club $userclub.");
  logmsg(ent, 2, '<-- authCheckGivenUser(false)');
  return false;
}

/* authGetUserLevel($user)
 * 
 * Determines the current user's access level
 * 
 * $checkInternal:
 *   true  for: only internal users are allowed to have elevated permissions
 *              (used for base data maintenance)
 *   false for: both internal and external users are allowed to have
 *              elevated permissions (used for booking activities)
 *
 * Returns:
 *   The user's access level
 */
function authGetUserLevel($checkInternal = false)
{
  global $user, $auth, $club, $userclub;
  
  static $buf = [];

  logmsg(ent, 2, "--> authGetUserLevel($user)");

  # first, check buffer for already determined result
  if ( ($result = $buf[$checkInternal] ?? null) === null ) {
    # result not yet buffered -> determine user level now
    logmsg(aut, 2, 'user level ' .
                   ($checkInternal ? 'with checkInternal option ' : '') .
                   'not yet buffered');
    
    if ( ! isset($user) ) # User not logged in
      $result = ['level'  => USER_LEVEL_NOT_LOGGED_ON,
                 'logmsg' => 'no logged-on user'];

    # if check for internal user is requested,
    # external users cannot have elevated rights
    elseif ( $checkInternal && $club != $userclub )
      $result = ['level'  => USER_LEVEL_NORMAL,
                 'logmsg' => "User $user@$userclub is normal because external"];

    # the following checks may apply to both internal and external users;
    # for this to work properly, $auth['admin'] and $auth['privileged']
    # must be set in the userclub configuration, not the club configuration,
    # wherever external access is allowed
    
    # try hardcoded admin array
    elseif ( in_array($user, $auth['admin']) )
      $result = ['level'  => USER_LEVEL_ADMIN,
                 'logmsg' => "User $user is admin"];
    
    # try hardcoded privileged users array
    elseif ( in_array($user, $auth['privileged']) )
      $result = ['level'  => USER_LEVEL_PRIVILEGED,
                 'logmsg' => "User $user is privileged booker"];
    
    # everybody else is access level '1'
    else
      $result = ['level'  => USER_LEVEL_NORMAL,
                 'logmsg' => "User $user@$userclub is normal user"];
  
    # buffer result
    $buf[$checkInternal] = $result;
  } # data not yet buffered

  # log and return result
  logmsg(aut, 2, $result['logmsg']);
  logmsg(ent, 2, "<-- authGetUserLevel($result[level])");

  return $result['level'];
} # function authGetUserLevel

function getUserName()        {  global $user;  return $user;  }
function getUserPassword()    {  global $pass;  return $pass;  }

#
# retrieve logon data
#
if ( ! empty($cgi_auth = $_SERVER['HTTP_CGI_AUTHORIZATION'] ?? NULL) ) {
  list($user, $pass) = explode(':',
                               base64_decode(preg_replace('/Basic\s+/ui',
                                                          '', $cgi_auth)),
                               2);
  $user = toUpperCaseGermanDoubleS(trim($user));

  logmsg(aut, 2, "Auth via CGI: User = \"$user\", pwd = ***");
}
else {
  $user = toUpperCaseGermanDoubleS(trim($_SERVER['PHP_AUTH_USER'] ?? ''));
  $pass = $_SERVER['PHP_AUTH_PW'] ?? '';
  logmsg(aut, 2, "Auth via mod_php: User = \"$user\", pwd = ***");
}

?>
