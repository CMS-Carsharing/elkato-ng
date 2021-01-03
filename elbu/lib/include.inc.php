<?php

require 'functions.inc.php';
require 'classes.inc.php';
require 'initialize.inc.php';
require 'config.inc.php';
require 'logging.inc.php';  # from here onwards, our own error handler and
			    # the exit procedure are active
require 'database.inc.php'; # from here onwards, a database connection is open
require 'mrbs_auth.inc.php';
require 'syslock.inc.php';


?>
