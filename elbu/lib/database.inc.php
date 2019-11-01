<?php

# Konstanten für Varianten der DB-Ergebnisrückgabe
define('DB_RETURN_DEFAULT',          0);
define('DB_RETURN_RESULT_AS_ARRAY',  1);
define('DB_RETURN_SINGLE_ROW',       2);
define('DB_RETURN_SINGLE_ROW_ASSOC', 3);
define('DB_RETURN_SINGLE_VALUE',     4);
define('DB_RETURN_NUM_ROWS'    ,     5);
define('DB_RETURN_DUP_KEY_CHECK',    6);

# für interne Verwendung in db_query()
define('DB_QUERY_TYPE_SELECT',       0);
define('DB_QUERY_TYPE_MODIFY',       1);
define('DB_DUPLICATE_KEY_ERROR',  1062);


# Klasse für Abfrageergebnisse; einziger Zweck:
# implizites free() beim Destruieren
# (geht nicht als Unterklasse von mysqli_result, weil mysqli::query
#  schon das fertige Result-Objekt zurückgibt)
class DbQueryResult {
  protected $mysqliResult;
  protected $queryString;

  function __construct(mysqli_result $io_res, $iv_query) {
    # Abfrageergebnis wird schon fertig übergeben, hier nur speichern
    $this->mysqliResult = $io_res;
    # Abfrage selbst nur für späteres Logging
    $this->queryString  = $iv_query;
  }

  function __destruct() {
    $this->mysqliResult->free();
    logmsg(dbs, 2, "Freeing result set of mysql query \"$this->queryString\"");
  }

  # Wrapper-Funktionen für die benötigten MySQLi-Result-Methoden
  function fetch_row()   { return $this->mysqliResult->fetch_row();   }
  function fetch_assoc() { return $this->mysqliResult->fetch_assoc(); }
  
  function __get($iv_AttrName) {
    switch ( $iv_AttrName ) {
      case 'num_rows':
	return $this->mysqliResult->num_rows;
	break;

      default:
        return NULL;
    }
  }
}

# Klasse für Abfrageformulierungen; einziger Zweck:
# Erzeugung der leerraumbereinigten Version der Abfrage (für Protokollierung)
# nur, wenn benötigt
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
	  # leerraumbereinigte Abfrageformulierung erstmals erzeugen
	  $this->queryStringCooked =
	    preg_replace('/\s+/', ' ', $this->queryStringRaw);
	return $this->queryStringCooked;

      default:
	# unbekannter Attributname (sollte nicht vorkommen ...)
	return '';
    }
  }
}

function db_query($iv_query, $iv_resultType = DB_RETURN_DEFAULT) {
  global $logtype, $db_conn;

  # Abfragestring für Logging merken
  $queryString = new DbQueryString($iv_query);

  # Analyse, um welche Art von Abfrage es sich handelt  
  if ( preg_match('/^select/i', $queryString->raw) ) {
    $queryType = DB_QUERY_TYPE_SELECT; $loglevel = 2;
  } else {
    # all manipulation query types
    $queryType = DB_QUERY_TYPE_MODIFY; $loglevel = 1;
  }

  # Vorweg-Logging
  if ( $logtype[dbs] >= $loglevel )
    logmsg(dbs, $loglevel, "Executing DB query: \"$queryString->cooked\"");

  # die Abfrage selbst, fehlerunterdrückt
  # (Fehler behandeln wir im nächsten Schritt selbst)
  $queryResult = @$db_conn->query($queryString->raw);

  # Ergebnis analysieren
  if ( $db_conn->errno )
    if (    $db_conn->errno == DB_DUPLICATE_KEY_ERROR
	 && $iv_resultType  == DB_RETURN_DUP_KEY_CHECK ) {
      # nur Probe gewünscht, ob INSERT an Duplicate Key
      # scheitert (um Sperre zu setzen), und genau dies ist geschehen;
      # diese Situation ist also kein echter Fehler, daher
      # reicht es, einfach FALSE zurückzugeben (wohlgemerkt nicht NULL,
      # was einen Laufzeitfehler ausdrücken soll)
      logmsg(dbg, 2, 'INSERT failed due to duplicate key');
      $retVal = FALSE;
    } else {
      # echter Programm- oder DB-Fehler -> protokollieren
      logmsg(err, 1, "MySQL error $db_conn->errno " .
		     "\"$db_conn->error\" at query \"$queryString->cooked\"");
      # hier später mal eine Exception verwenden;
      # vorerst nur NULL zurückgeben
      $retVal = NULL;
    }
  # bis hierher gekommen -> Abfrage fehlerfrei beendet
  elseif ( $queryType == DB_QUERY_TYPE_MODIFY )
  {
    # Zahl der betroffenen Zeilen zurückgeben
    # (ist auch für DB_RETURN_DUP_KEY_CHECK ein sinnvoller Erfolgs-
    #  Rückgabewert, weil im Fall eines erfolgreichen INSERT immer > 0)
    $retVal = $db_conn->affected_rows;
    
    logmsg(dbs, 1, "Rows affected by DB query: $db_conn->affected_rows");
    # hier gibt es keine Ergebnismenge, für die free() ausgeführt werden könnte
  }
  else # $queryType == DB_QUERY_TYPE_SELECT
  {
    logmsg(dbs, 2, "Result has $queryResult->num_rows rows");
    
    # Fallunterscheidung, was zurückgeliefert werden soll
    switch ( $iv_resultType ) {
      case DB_RETURN_NUM_ROWS:
	$retVal = $queryResult->num_rows;
	$queryResult->free();
	break;
  
      case DB_RETURN_SINGLE_ROW:
	# bleibt NULL, wenn keine Zeile selektiert
	# (das sollte in diesem Fall auch als Anwendungsfehler gelten;
	#  später hier eine Exception verwenden)
	$retVal = $queryResult->fetch_row();
	$queryResult->free();
	break;
  
      case DB_RETURN_SINGLE_ROW_ASSOC:
	# bleibt NULL, wenn keine Zeile selektiert
	# (das sollte in diesem Fall auch als Anwendungsfehler gelten;
	#  später hier eine Exception verwenden)
	$retVal = $queryResult->fetch_assoc();
	$queryResult->free();
	break;
  
      case DB_RETURN_SINGLE_VALUE:
	if ( $row = $queryResult->fetch_row() )
	  $retVal = $row[0];
	else
	  # das sollte in diesem Fall als Anwendungsfehler gelten;
	  # später hier eine Exception verwenden
	  $retVal = NULL;
	$queryResult->free();
	break;

      case DB_RETURN_RESULT_AS_ARRAY:
	# Abfrageergebnis in Array stecken
	$retVal = array(); # damit es, wenn leer, ungleich NULL ist
			   # (denn das ist hier im allgemeinen kein Fehler)
	while ( $row = $queryResult->fetch_assoc() )
	  $retVal[] = $row;
	$queryResult->free();
	break;

      default:
	# ganzes Abfrageergebnis "roh" als Result-Objekt zurückliefern
	$retVal = new DbQueryResult($queryResult, $queryString->cooked);
    }
  }

  return $retVal;
}



# Establish a database connection.
# "persistent" geht schneller und ist für uns bzgl. Tabellensperrungen etc.
# unproblematisch, weil wir solche nicht benutzen
$db_conn = new mysqli("p:$db_host", $db_login, $db_password, $db_database);

if ( $db_conn->connect_error ) {
  user_error("Failed to connect to database: $db_conn->connect_error",
	     E_USER_ERROR);
  unset($db_conn); # verhindert, dass nachher explizit geschlossen wird
  exit;
}

$db_conn->set_charset('latin1');

?>
