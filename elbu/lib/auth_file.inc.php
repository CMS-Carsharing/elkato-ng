<?php

/* getAuth($realm)
 * 
 * Request that the username/password be given for the specified realm
 * 
 * $realm - Which username/password do we want.
 * 
 * Nothing
 */
function authGet($realm)
{
  logmsg(ent, "--> authGet($realm)");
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
function authValidateUser($user, $pass)
{
  global $auth;

  logmsg(ent, "--> authValidateUser($user, <password>)");
  
  // Check if we do not have a username/password
  if ( ! isset($user) || ! isset($pass) )
  {
    authGet($auth["realm"]);
    logmsg(ent, "<-- authValidateUser(0)");
    return 0;
  }
  
  logmsg(aut, "authValidateUser called with user=\"$user\" pwd=\"$pass\"");

  // Get user from file
  $userfile = $auth["userfile"];
  if ( ! file_exists($userfile) ) {
    logmsg(aut, "authValidateUser cannot open file: \"$userfile\"");
    logmsg(ent, "<-- authValidateUser(0)");
    return 0;
  }

  $fd = fopen($userfile, "r");
  while ( !feof($fd) ) {
    $line = fgets($fd, 4096);
    $line = trim($line);
    logmsg(dbg, "readLine:\"$line\"");
    $pattern = $user . " " . $pass;
    if (!strcasecmp($line, $pattern)) {
      fclose($fd);
      logmsg(aut, "user-pwd matches!");
      logmsg(ent, "<-- authValidateUser(1)");
      return 1;
    }
  }
  logmsg(aut, "no user-pwd matches!?!?!");
  fclose($fd);
  
  // If we failed prompt for username/password
  if( $user || $pass )  authGet($auth["realm"]);
  
  // return failure
  logmsg(ent, "<-- authValidateUser(0)");
  return 0;
}


/* authGetUserLevel($user)
 * 
 * Determines the users access level
 * 
 * $user - The user name
 *
 * Returns:
 *   The users access level
 */
function authGetUserLevel($user, $lev1_admin)
{
  global $auth;

  logmsg(ent, "--> authGetUserLevel($user, $lev1_admin)");

  // User not logged in, user level '0'
  if ( ! isset($user) )
  {
    logmsg(ent, "<-- authGetUserLevel(0)");
    return 0;
  }
  
  logmsg(aut, "authGetUserLevel called with user=\"$user\"");

  // First try content of configured adminfile
  // second try hardcoded lev1_admin array

  // Get admins from file
  $adminfile = $auth["adminfile"];
  if ( ! file_exists($adminfile) ) {
    logmsg(err, "authGetUserLevel cannot open file \"$adminfile\"");
    logmsg(ent, "<-- authGetUserLevel(0)");
    return 0;
  }
  
  $fd = fopen($adminfile, "r");
  while ( !feof($fd) ) {
    $line = fgets($fd, 4096);
    $line = trim($line);
    logmsg(dbg, "readLine:\"$line\"");
    if ( ! strcasecmp($line, $user) ) {
      fclose($fd);
      logmsg(aut, "user \"$user\" is admin!");
      logmsg(ent, "<-- authGetUserLevel(2)");
      return 2;
    }
  }
  logmsg(aut, "user \"$user\" not found in adminfile!");
  fclose($fd);
	  
  // Check if the user is can modify
  for($i = 0; $lev1_admin[$i]; $i++)
  {
    logmsg(dbg, "readarray: \"$lev1_admin[$i]\"");
    if ( strcasecmp($user, $lev1_admin[$i]) == 0 ) {
      logmsg(aut, "user \"$user\" is hardcoded-admin!");
      logmsg(ent, "<-- authGetUserLevel(2)");
      return 2;
    }
  }
  
  // Everybody else is access level '1'
  logmsg(aut, "user \"$user\" is normal user!");
  logmsg(ent, "<-- authGetUserLevel(1)");
  return 1;
}


function getUserName()
{
  global $PHP_AUTH_USER;
  logmsg(ent, "--> getUserName()");
  logmsg(ent, "<-- getUserName($PHP_AUTH_USER)");
  return $PHP_AUTH_USER;
}

function getUserPassword()
{
  global $PHP_AUTH_PW;
  logmsg(ent, "--> getUserPassword()");
  logmsg(ent, "<-- getUserPassword($PHP_AUTH_PW)");
  return $PHP_AUTH_PW;
}

?>
