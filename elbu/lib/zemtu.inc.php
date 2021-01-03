<?php

function zemtuCreateEntry($startTime,
			  $endTime,
			  $zemtuVehicleId,
			  $elbuEntryId,
			  $zemtuAuthToken)
{
  global $gl, $lang;
  
  $zErrMsg = $zEntryId = NULL;
  
  #
  # compile booking data as JSON
  #
  # the given timestamps are apparently interpreted here as local time,
  # DST switching included - good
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
  # transmit booking to Zemtu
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

  # peruse possible error situations
  if ( $curlErrno = curl_errno($curlHandle) )
    $zErrMsg = langMsg('curl_error', $curlErrno, curl_error($curlHandle));

  elseif ( ($responseCode = curl_getinfo($curlHandle, CURLINFO_RESPONSE_CODE))
	   >= 400 ) {
    # HTTP error -> response body should comprise message
    if ( curl_getinfo($curlHandle, CURLINFO_CONTENT_TYPE)
	   == 'application/json' ) {
      $response = json_decode($responseRaw);
      if ( isset($response->__all__) )
	# unwrap error message from JSON structure
	$errMsg = implode(' / ', $response->__all__);
      else
	# structure unknown -> take whole response as error message
	$errMsg = $responseRaw;
    } else
      # Content-Type unknown -> take whole response as error message
      $errMsg = $responseRaw;
    
    $zErrMsg = langMsg('http_error', $responseCode, $errMsg);

  } else {
    $response = json_decode($responseRaw);
    if ( ! isset($response->id) )
      $zErrMsg = langMsg('no_zemtu_id', $responseRaw);

    else # Erfolg
      $zEntryId = $response->id;
  } # distinction: error/success
  
  curl_close($curlHandle); # cleanup

  return [$zEntryId, $zErrMsg];
} # function zemtuCreateEntry


function zemtuDeleteEntry($zEntryId,
			  $zemtuAuthToken)
{
  global $gl, $lang;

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

  # peruse possible error situations
  if ( $curlErrno = curl_errno($curlHandle) )
    $zErrMsg = langMsg('curl_error', $curlErrno, curl_error($curlHandle));

  elseif ( ($responseCode = curl_getinfo($curlHandle, CURLINFO_RESPONSE_CODE))
	   >= 400 ) {
    # HTTP error -> response body should comprise message
    if ( curl_getinfo($curlHandle, CURLINFO_CONTENT_TYPE)
	   == 'application/json' ) {
      $response = json_decode($responseRaw);
      if ( isset($response->detail) )
	# unwrap error message from JSON structure
	$errMsg = $response->detail;
      else
	# structure unknown -> take whole response as error message
	$errMsg = $responseRaw;
    } else
      # Content-Type unknown -> take whole response as error message
      $errMsg = $responseRaw;
    
    $zErrMsg = langMsg('http_error', $responseCode, $errMsg);
  }
  
  curl_close($curlHandle); # cleanup

  return $zErrMsg;
} # function zemtuDeleteEntry


function zemtuGetAuthToken($elbuUser, $zemtuPassword)
{
  global $gl, $lang;
  
  $zErrMsg = NULL;
  
  $curlHandle = curl_init(); # create a new cURL resource
  
  # set URL and other appropriate options
  curl_setopt($curlHandle, CURLOPT_URL, "$gl->zemtuUrlPrefix/api-token-auth/");
  curl_setopt($curlHandle, CURLOPT_CONNECTTIMEOUT, 10);
  curl_setopt($curlHandle, CURLOPT_TIMEOUT, 10);
  curl_setopt($curlHandle, CURLOPT_HEADER, 0);
  curl_setopt($curlHandle, CURLOPT_RETURNTRANSFER, true);

  # for transmitting the login data as POST with type
  # application/x-www-form-urlencoded
  curl_setopt($curlHandle, CURLOPT_POST, true);
  curl_setopt($curlHandle, CURLOPT_SAFE_UPLOAD, true);
  curl_setopt($curlHandle, CURLOPT_POSTFIELDS,
			   http_build_query(['username' =>
						 "{$gl->club}_$elbuUser",
					     'password' => $zemtuPassword]));
  
  // grab URL and pass it to the browser
  $responseRaw = curl_exec($curlHandle);

  # peruse possible error situations
  if ( $curlErrno = curl_errno($curlHandle) )
    $zErrMsg = langMsg('curl_error', $curlErrno, curl_error($curlHandle));

  elseif ( ($responseCode = curl_getinfo($curlHandle, CURLINFO_RESPONSE_CODE))
	   >= 400 ) {
    # HTTP error -> response body should comprise message
    if ( curl_getinfo($curlHandle, CURLINFO_CONTENT_TYPE)
	   == 'application/json' ) {
      $response = json_decode($responseRaw);
      if ( isset($response->non_field_errors) )
	# unwrap error message from JSON structure
	$errMsg = implode(' / ', $response->non_field_errors);
      else
	# structure unknown -> take whole response as error message
	$errMsg = $responseRaw;
    } else
      # Content-Type unknown -> take whole response as error message
      $errMsg = $responseRaw;
    
    $zErrMsg = langMsg('http_error', $responseCode, $errMsg);
  }
  
  curl_close($curlHandle); # cleanup

  # in case of error
  if ( isset($zErrMsg) ) return [$zErrMsg, ''];

  # arrived here -> success; unwrap token from Response
  # TODO: check if response is JSON
  $response = json_decode($responseRaw);
  if ( isset($response->token) ) return ['', $response->token];

  # arrived here -> could not extract token from response
  return [$lang['response_no_token'], ''];
}

?>
