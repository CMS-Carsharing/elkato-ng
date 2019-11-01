<?php

function zemtuCreateEntry($startTime,
			  $endTime,
			  $zemtuVehicleId,
			  $elbuEntryId,
			  $zemtuAuthToken)
{
  global $gl;
  
  $zErrMsg = $zEntryId = NULL;
  
  #
  # Buchungsdaten als JSON zusammenstellen
  #
  # die gegebenen Zeistempel werden hierbei anscheinend
  # als Lokalzeit (inkl. Sommerzeitumstellung) interpretiert - gut
  $startTimeIso = date('c', $startTime);
  $endTimeIso   = date('c', $endTime);

  $zEntry = array('lift_offer'        => 'false',
		  'reservation_start' => $startTimeIso,
		  'reservation_end'   => $endTimeIso,
		  'note'              => "ELBU-Nr.: $elbuEntryId",
		  'purpose'           => '0',
		  'vehicle'           => $zemtuVehicleId);
  $zEntryJson = json_encode($zEntry);

  #
  # Buchung an Zemtu übermitteln
  #
  $curlHandle = curl_init(); # create a new cURL resource
  
  # set URL and other appropriate options
  curl_setopt($curlHandle, CURLOPT_URL,
	      "$gl->zemtuUrlPrefix/api/v2/reservation/");
  curl_setopt($curlHandle, CURLOPT_CONNECTTIMEOUT, 10);
  curl_setopt($curlHandle, CURLOPT_TIMEOUT, 10);
  curl_setopt($curlHandle, CURLOPT_HEADER, 0);
  curl_setopt($curlHandle, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($curlHandle, CURLOPT_HTTPHEADER,
	      ["Authorization: Token $zemtuAuthToken",
	       'Content-Type: application/json']);
  #curl_setopt($curlHandle, CURLOPT_CUSTOMREQUEST, 'POST');
  curl_setopt($curlHandle, CURLOPT_POSTFIELDS, $zEntryJson);
  
  // grab URL and pass it to the browser
  $responseRaw = curl_exec($curlHandle);

  # mögliche Fehlersituationen durchgehen  
  if ( $curlErrno = curl_errno($curlHandle) )
    $zErrMsg = "curl-Fehler $curlErrno: " . curl_error($curlHandle);

  elseif ( ($responseCode = curl_getinfo($curlHandle, CURLINFO_RESPONSE_CODE))
	   >= 400 ) {
    # HTTP-Fehler -> Meldung sollte in Response-Body stecken
    if ( curl_getinfo($curlHandle, CURLINFO_CONTENT_TYPE)
	   == 'application/json' ) {
      $response = json_decode($responseRaw);
      if ( isset($response->__all__) )
	# Fehlermeldung aus JSON-Struktur herausschälen
	$errMsg = implode(' / ', $response->__all__);
      else
	# Struktur unbekannt -> gesamte Response als Fehlermeldung nehmen
	$errMsg = $responseRaw;
    } else
      # Content-Type unbekannt -> gesamte Response als Fehlermeldung nehmen
      $errMsg = $responseRaw;
    
    $zErrMsg = "HTTP-Fehler $responseCode: $errMsg";

  } else {
    $response = json_decode($responseRaw);
    if ( ! isset($response->id) )
      $zErrMsg = "Keine Buchungs-ID in \"$responseRaw\"";

    else # Erfolg
      $zEntryId = $response->id;
  } # Fallunterscheidung: Fehler/Erfolg
  
  curl_close($curlHandle); # aufräumen

  return [$zEntryId, $zErrMsg];
} # function zemtuCreateEntry


function zemtuDeleteEntry($zEntryId,
			  $zemtuAuthToken)
{
  global $gl;

  $zErrMsg = NULL;
  
  $curlHandle = curl_init(); # create a new cURL resource
  
  # set URL and other appropriate options
  curl_setopt($curlHandle, CURLOPT_URL,
	      "$gl->zemtuUrlPrefix/api/v2/reservation/$zEntryId/");
  curl_setopt($curlHandle, CURLOPT_CONNECTTIMEOUT, 10);
  curl_setopt($curlHandle, CURLOPT_TIMEOUT, 10);
  curl_setopt($curlHandle, CURLOPT_HEADER, 0);
  curl_setopt($curlHandle, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($curlHandle, CURLOPT_CUSTOMREQUEST, 'DELETE');
  curl_setopt($curlHandle, CURLOPT_HTTPHEADER,
	      ["Authorization: Token $zemtuAuthToken",
	       'Content-Type: application/json']);
  
  // grab URL and pass it to the browser
  $responseRaw = curl_exec($curlHandle);

  # mögliche Fehlersituationen durchgehen  
  if ( $curlErrno = curl_errno($curlHandle) )
    $zErrMsg = "curl-Fehler $curlErrno: " . curl_error($curlHandle);

  elseif ( ($responseCode = curl_getinfo($curlHandle, CURLINFO_RESPONSE_CODE))
	   >= 400 ) {
    # HTTP-Fehler -> Meldung sollte in Response-Body stecken
    if ( curl_getinfo($curlHandle, CURLINFO_CONTENT_TYPE)
	   == 'application/json' ) {
      $response = json_decode($responseRaw);
      if ( isset($response->detail) )
	# Fehlermeldung aus JSON-Struktur herausschälen
	$errMsg = $response->detail;
      else
	# Struktur unbekannt -> gesamte Response als Fehlermeldung nehmen
	$errMsg = $responseRaw;
    } else
      # Content-Type unbekannt -> gesamte Response als Fehlermeldung nehmen
      $errMsg = $responseRaw;
    
    $zErrMsg = "HTTP-Fehler $responseCode: $errMsg";
  }
  
  curl_close($curlHandle); # aufräumen

  return $zErrMsg;
} # function zemtuDeleteEntry


function zemtuGetAuthToken($elbuUser, $zemtuPassword)
{
  global $gl;
  
  $zErrMsg = NULL;
  
  $curlHandle = curl_init(); # create a new cURL resource
  
  # set URL and other appropriate options
  curl_setopt($curlHandle, CURLOPT_URL, "$gl->zemtuUrlPrefix/api-token-auth/");
  curl_setopt($curlHandle, CURLOPT_CONNECTTIMEOUT, 10);
  curl_setopt($curlHandle, CURLOPT_TIMEOUT, 10);
  curl_setopt($curlHandle, CURLOPT_HEADER, 0);
  curl_setopt($curlHandle, CURLOPT_RETURNTRANSFER, true);

  # zum Übertragen der Logindaten als POST mit application/x-www-form-urlencoded
  curl_setopt($curlHandle, CURLOPT_POST, true);
  curl_setopt($curlHandle, CURLOPT_SAFE_UPLOAD, true);
  curl_setopt($curlHandle, CURLOPT_POSTFIELDS,
			   http_build_query(['username' =>
						 "{$gl->club}_$elbuUser",
					     'password' => $zemtuPassword]));
  
  // grab URL and pass it to the browser
  $responseRaw = curl_exec($curlHandle);

  # mögliche Fehlersituationen durchgehen  
  if ( $curlErrno = curl_errno($curlHandle) )
    $zErrMsg = "curl-Fehler $curlErrno: " . curl_error($curlHandle);

  elseif ( ($responseCode = curl_getinfo($curlHandle, CURLINFO_RESPONSE_CODE))
	   >= 400 ) {
    # HTTP-Fehler -> Meldung sollte in Response-Body stecken
    if ( curl_getinfo($curlHandle, CURLINFO_CONTENT_TYPE)
	   == 'application/json' ) {
      $response = json_decode($responseRaw);
      if ( isset($response->non_field_errors) )
	# Fehlermeldung aus JSON-Struktur herausschälen
	$errMsg = implode(' / ', $response->non_field_errors);
      else
	# Struktur unbekannt -> gesamte Response als Fehlermeldung nehmen
	$errMsg = $responseRaw;
    } else
      # Content-Type unbekannt -> gesamte Response als Fehlermeldung nehmen
      $errMsg = $responseRaw;
    
    $zErrMsg = "HTTP-Fehler $responseCode: $errMsg";
  }
  
  curl_close($curlHandle); # aufräumen

  # im Fehlerfall
  if ( isset($zErrMsg) ) return [$zErrMsg, ''];

  # bis hierher gekommen -> Erfolg; Token aus Response herausschälen
  # hier noch Prüfung, ob Response JSON ist, einbauen
  $response = json_decode($responseRaw);
  if ( isset($response->token) ) return ['', $response->token];

  # bis hierher gekommen -> konnte Token nicht aus Response extrahieren  
  return ['Konnte Token nicht aus HTTP-Response extrahieren', ''];
}

?>
