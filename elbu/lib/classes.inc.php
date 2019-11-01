<?php

#
# für Hashes/Collections auf Objektbasis, die
#   - (wie Arrays) bei nichtexistenten Attributen fehlerfrei den Leerwert
#     zurückliefern (also v.a. für Sammlungen von Eigenschaften mit
#     dezentral verwalteten Defaultwerten)
#   - (wie Arrays) string-interpolierbar sind
#   - (gegenüber Arrays) syntaktisch gezuckert sind (Namensangabe ohne
#     Anführungszeichen)
#
class clHash {
  # fehler- und warnungsfrei nichtexistente Attribute abfragen -> ergeben NULL
  # (Argument "string $name" - wie im PHP-Manual vorgegeben - anstatt nur
  # "$name" bringt Fehler "Argument 1 passed to clHash::__get() must be an
  # instance of string, string given"; vgl. dazu
  # https://forums.phpfreaks.com/topic/94986-solved-must-be-an-instance-of-string-string-given-wait-what/)
  public function __get($name) { return NULL; }

  # beim Instanziieren ggf. gegebenes Werte-Hash einarbeiten
  function __construct(array $data = [])  { $this->setValues($data); }

  # gegebenes Werte-Hash einarbeiten
  public function setValues(array $data) {
    foreach ( $data as $name => $value ) $this->$name = $value;
  }
} # class clHash

#
# Variante, die direkten Zugriff nur auf existente Attribute erlaubt
#   - analog zu Strukturen in C, ABAP u.a.m.
#   - z.B. für DB-Abfrageergebnisse mit bekannter Spaltenzusammenstellung
#
class clHashStrict extends clHash {
  # nichtexistente Attribute abfragen -> Fehler statt Default-Notice
  public function __get($name) {
    trigger_error("undefined object attribute \"$name\"", E_USER_ERROR);
  }
} # class clHashStrict



#
# auf halbem Weg steckengebliebener Ansatz zur "Objektisierung" von Stammdaten;
# bisher nur Echtzeit-Backup von Änderungen implementiert
#
abstract class clDataObject
{
  protected $oaObjData;

  abstract public function writeRealtimeBackup();

  function __construct(array $ivObjData) {
    $this->oaObjData = $ivObjData;
  }
}

abstract class clMasterData extends clDataObject
{
  public function writeRealtimeBackup(clMasterData $prevValues = NULL) {
    $retVal = '';
    
    foreach ( $this->oaObjData as $fieldName => $fieldValue ) {
      # Wenn nur Änderungen gezeigt werden sollen (<- $prevValues ist gegeben),
      # Feld nur zeigen, wenn gegenüber vorher geändert
      if ( ! isset($prevValues) or
	   $fieldValue <> $prevValues->oaObjData[$fieldName] )
	# diese Unterscheidung ist nur für clUser relevant
	if ( $fieldName == 'password' ) {
	  if ( isset($prevValues) )
	    $retVal .= "$fieldName => --changed--\n";
	  # andernfalls: Passwort in Datensatz-Vollanzeige nicht zeigen
	} else
	  $retVal .= "$fieldName => $fieldValue\n";
    }
    
    return $retVal;
  }
}

class clArea extends clMasterData {}

class clRoom extends clMasterData {}

class clUser extends clMasterData {}

?>
