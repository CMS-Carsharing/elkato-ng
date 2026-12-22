<?php

#
# for hashes/collections based on objects which
#   - (like arrays) successfully return the empty value for nonexistent
#     attributes (i.e., especially for collections of properties with
#     default values maintained decentrally)
#   - (like arrays) are string-interpolatable
#   - (as opposed to arrays) are syntactically sugared (name specification
#     without quotation marks)
#
# inheritance from stdClass extends permission of dynamic properties
# onto PHP 8.2 and beyond
#
class clHash extends stdClass {
  # query nonexistent attributes error and warning-free -> yield NULL
  # (argument "string $name"--as prescribed in the PHP manual--instead of
  # "$name" only yields error "Argument 1 passed to clHash::__get() must be an
  # instance of string, string given"; see
  # https://forums.phpfreaks.com/topic/94986-solved-must-be-an-instance-of-string-string-given-wait-what/)
  public function __get($name) { return NULL; }

  # if present, incorporate given value hash on instantiation
  function __construct(array $data = [])  { $this->setValues($data); }

  # incorporate given value hash
  public function setValues(array $data) {
    foreach ( $data as $name => $value ) $this->$name = $value;
  }
} # class clHash

#
# variant allowing direct access to existent attributes only
#   - analoguous to structures in C, ABAP, etc.
#   - e.g., for DB query results with known column set
#
class clHashStrict extends clHash {
  # query nonexistent attributes -> error instead of default notice
  public function __get($name) {
    trigger_error("undefined object attribute \"$name\"", E_USER_ERROR);
  }
} # class clHashStrict



#
# halfway stuck attempt to "objectize" master data;
# as of now, only realtime backup of changes is implemented this way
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
  public function writeRealtimeBackup(?clMasterData $prevValues = NULL) {
    $retVal = '';
    
    foreach ( $this->oaObjData as $fieldName => $fieldValue ) {
      # if changes shall be displayed only (<- $prevValues is given),
      # display field if changed against before only
      if ( ! isset($prevValues) or
	   $fieldValue <> $prevValues->oaObjData[$fieldName] )
	# this distinction is relevant for clUser only
	if ( $fieldName == 'password' ) {
	  if ( isset($prevValues) )
	    $retVal .= "$fieldName => --changed--\n";
	  # otherwise: do not display password in dataset full view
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
