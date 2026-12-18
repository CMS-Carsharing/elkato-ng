<?php

# constants for variants of returning DB query results
define('DB_RETURN_DEFAULT',          0);
define('DB_RETURN_RESULT_AS_ARRAY',  1);
define('DB_RETURN_SINGLE_ROW',       2);
define('DB_RETURN_SINGLE_ROW_ASSOC', 3);
define('DB_RETURN_SINGLE_VALUE',     4);
define('DB_RETURN_NUM_ROWS'    ,     5);
define('DB_RETURN_DUP_KEY_CHECK',    6);

# for internal use in db_query()
define('DB_QUERY_TYPE_SELECT',       0);
define('DB_QUERY_TYPE_MODIFY',       1);
define('DB_DUPLICATE_KEY_ERROR',  1062);


# class for query results; sole purpose:
# implicit free() on destruction
# (not feasible as subclass of mysqli_result because mysqli::query
#  returns the readymade result object already)
class DbQueryResult {
  protected $mysqliResult;
  protected $queryString;

  function __construct(mysqli_result $io_res, $iv_query) {
    # query result is returned in readymade state; store here only as-is
    $this->mysqliResult = $io_res;
    # the query string itself for later logging only
    $this->queryString  = $iv_query;
  }

  function __destruct() {
    $this->mysqliResult->free();
    logmsg(dbs, 2, "Freeing result set of mysql query \"$this->queryString\"");
  }

  # wrapper functions for the needed MySQLi result methods
  function fetch_row()   { return $this->mysqliResult->fetch_row();   }
  function fetch_assoc() { return $this->mysqliResult->fetch_assoc(); }
  function fetch_all($resulttype) {
    return $this->mysqliResult->fetch_all($resulttype);
  }
  
  function __get($iv_AttrName) {
    switch ( $iv_AttrName ) {
      case 'num_rows':
	return $this->mysqliResult->num_rows;
	break;

      default:
        return NULL;
    }
  }
} # class DbQueryResult


# class for query formulations; sole purpose:
# creating the space-tidied up version of the query (for logging) only if needed
class DbQueryString {
  protected $queryStringRaw;
  protected $queryStringCooked;

  function __construct(&$iv_query) {
    $this->queryStringRaw = $iv_query;
  }

  function __get($iv_varName) {
    switch ( $iv_varName ) {
      case 'raw':
	return $this->queryStringRaw;

      case 'cooked':
	if ( ! isset($this->queryStringCooked) )
	  # create space-tidied up query text the first time
	  $this->queryStringCooked =
	    preg_replace('/\s+/u', ' ', $this->queryStringRaw);
	return $this->queryStringCooked;

      default:
	# unknown attribute name (should not happen ...)
	return '';
    }
  }
} # class DbQueryString


function db_query($iv_query, $iv_resultType = DB_RETURN_DEFAULT) {
  global $logtype, $db_conn;

  # store query string for logging
  $queryString = new DbQueryString($iv_query);

  # detect query type and set required log level
  if ( preg_match('/^select/ui', $queryString->raw) ) {
    $queryType = DB_QUERY_TYPE_SELECT;
    $loglevel  = 2;
  }
  else {
    # all manipulation query types
    $queryType = DB_QUERY_TYPE_MODIFY;
    
    if ( preg_match('/^\s*(delete\s+from|insert\s+into|update)\s+' .
                    '`?(lock|number_range)`?/ui',
                    $queryString->raw) ) {
      # "administrative" tables -> high traffic and less interesting
      $loglevel = 2;
    } else {
      # all "real" data tables
      $loglevel = 1;
    }
  }

  # logging in advance
  if ( $logtype[dbs] >= $loglevel )
    logmsg(dbs, $loglevel, "Executing DB query: \"$queryString->cooked\"");

  # execute the query itself, errors suppressed
  # (we'll handle errors ourselves in the next step)
  $queryResult = @$db_conn->query($queryString->raw);

  # analyze result
  if ( $db_conn->errno )
    if (    $db_conn->errno == DB_DUPLICATE_KEY_ERROR
	 && $iv_resultType  == DB_RETURN_DUP_KEY_CHECK ) {
      # only check requested whether INSERT fails due to a duplicate key
      # (to set a lock), and just that happened;
      # this is thus no real error--it's therefore sufficient to simply
      # return FALSE (notably not NULL which is meant to express a runtime
      # error)
      logmsg(dbg, 2, 'INSERT failed due to duplicate key');
      $retVal = FALSE;
    } else {
      # real program or DB error -> write to log
      logmsg(err, 1, "MySQL error $db_conn->errno " .
		     "\"$db_conn->error\" at query \"$queryString->cooked\"");
      # use exception here later;
      # for the time being, just return NULL
      $retVal = NULL;
    }
  # arrived here -> finished query successfully
  elseif ( $queryType == DB_QUERY_TYPE_MODIFY )
  {
    # return number of affected lines
    # (is a reasonable return value for DB_RETURN_DUP_KEY_CHECK also
    # since > 0 for all successful INSERTs)
    $retVal = $db_conn->affected_rows;
    
    logmsg(dbs, $loglevel,
           "Rows affected by DB query: $db_conn->affected_rows");
    # here, no result set exists for which free() could be performed
  }
  else # $queryType == DB_QUERY_TYPE_SELECT
  {
    logmsg(dbs, $loglevel, "Result has $queryResult->num_rows rows");
    
    # distinction on what is supposed to be returned
    switch ( $iv_resultType ) {
      case DB_RETURN_NUM_ROWS:
	$retVal = $queryResult->num_rows;
	$queryResult->free();
	break;
  
      case DB_RETURN_SINGLE_ROW:
	# remains NULL if no row selected
	# (in this case, this should be regarded as an application error;
	#  later, use an exception here)
	$retVal = $queryResult->fetch_row();
	$queryResult->free();
	break;
  
      case DB_RETURN_SINGLE_ROW_ASSOC:
	# remains NULL if no row selected
	# (in this case, this should be regarded as an application error;
	#  later, use an exception here)
	$retVal = $queryResult->fetch_assoc();
	$queryResult->free();
	break;
  
      case DB_RETURN_SINGLE_VALUE:
	if ( $row = $queryResult->fetch_row() )
	  $retVal = $row[0];
	else
          # in this case, this should be regarded as an application error;
          # later, use an exception here
	  $retVal = NULL;
	$queryResult->free();
	break;

      case DB_RETURN_RESULT_AS_ARRAY:
	# store query result in array
	$retVal = array(); # so that, if empty, it's not NULL
			   # (since that's generally no error here)
	while ( $row = $queryResult->fetch_assoc() )
	  $retVal[] = $row;
	$queryResult->free();
	break;

      default:
	# return whole query result "raw" als result object
	$retVal = new DbQueryResult($queryResult, $queryString->cooked);
    }
  }

  return $retVal;
} # function db_query


#
# simple wrapper for DBS-specific string escape function
#
function db_escape_string($str) {
  global $db_conn;

  return $db_conn->real_escape_string($str);
} # function db_escape_string()


#
# Initialization
#
# no implicit database error handling (as in PHP < 8.1);
# we keep handling errors ourselves
mysqli_report(MYSQLI_REPORT_OFF);

# Establish a database connection.
# "persistent" is faster and--regarding table locks etc.--
# uncritical for us since we don't use them
$db_conn = new mysqli("p:$db_host", $db_login, $db_password, $db_database);

if ( $db_conn->connect_error ) {
  user_error("Failed to connect to database: $db_conn->connect_error",
	     E_USER_ERROR);
  unset($db_conn); # prevents explicit closing later
  exit;
}

# – this is necessary if the MySQL server defaults to a different charset;
#   in a shared hosting environment we may not be allowed to set the server
#   default, thus we better set the connection charset here
# – moreover, it is precondition for mysqli_real_escape_string()
#   (see above, function db_escape_string())
$db_conn->set_charset('utf8mb4');

# we could also set the connection collation via SET NAMES,
# but this has not yet proven to be necessary
#$db_conn->query("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");

?>
