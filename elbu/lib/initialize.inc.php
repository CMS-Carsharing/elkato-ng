<?php

#
# initialization of globally needed data
#

#
# basic PHP settings
#
# deactivate magic_quotes_runtime if active (up to PHP 7.4)
if ( function_exists('get_magic_quotes_runtime') && get_magic_quotes_runtime() )
  set_magic_quotes_runtime(false);


#
# initialize collection of global data
#
$gl = new clHash;


#
# global paths
#
# $basepath is already set by "public/local" include.inc.php
$gl->basepath         = $basepath;
$gl->logpath          = "$basepath/var/log";
$gl->libpath          = "$basepath/lib";
$gl->cfg_base_path    = "$basepath/conf";
$gl->cfg_path_global  = "$gl->cfg_base_path/global";
$gl->cfg_path_local   = "$gl->cfg_base_path/local";
$gl->cfg_path_clubs   = "$gl->cfg_base_path/clubs";

$php_include_path = get_include_path();
set_include_path(( $php_include_path ? $php_include_path . PATH_SEPARATOR : '' )
		 . $gl->libpath);
unset($php_include_path);


#
# set some global things
#
$gl->logfile    = 'protocol' . date('Ym') . '.log';
$gl->now        = time();

# read club name mapping (must happen exactly here, between setting the
# config paths and setting the club/userclub global variables)
if ( file_exists($configFile = "$gl->cfg_path_global/club_alias.inc.php") )
  include $configFile;
unset($configFile);


# ensure no ambiguities concerning upper/lowercase arise here
$gl->club = mb_strtolower(check_arg('club', '/^[a-zA-Z0-9_]+$/u', 'no_club'));
# resolve club alias, if set
if ( isset($club_alias[$gl->club]) ) $gl->club = $club_alias[$gl->club];
# some widely used, club-dependent text modules
$gl->club_url   = "?club=$gl->club";
$gl->club_input = "<INPUT TYPE=HIDDEN NAME=\"club\" VALUE=\"$gl->club\">";

$gl->userclub = check_arg('userclub', '/^[a-zA-Z0-9_]+$/u');
if ( isset($gl->userclub) ) {
  # resolve userclub alias, if set
  if ( isset($club_alias[$gl->userclub]) )
    $gl->userclub = $club_alias[$gl->userclub];
  $gl->userclub    = mb_strtolower($gl->userclub);
  # some widely used, userclub-dependent text modules
  $gl->club_url   .= "&userclub=$gl->userclub";
  $gl->club_input .=
	   "\n<INPUT TYPE=HIDDEN NAME=\"userclub\" VALUE=\"$gl->userclub\">";
} else
  $gl->userclub   = $gl->club;

$gl->url_args  = $gl->club_url;
$gl->std_input = $gl->club_input;


# preset user properties, to be overridden by load_user_preferences()
$gl->viewType  = 'ruler';
$gl->news_seen = 0xFFFFFFFF; # i.e. in the far future


#
# for legacy: offer all global data collected so far as global variables, too
#
# we want references, but this doesn't make them
# (apparently, already "(array)$gl" copies the values)
#extract((array)$gl, EXTR_REFS);
# makes references
foreach ( $gl as $name => &$value ) $$name = &$value;
unset($name, $value);

?>
