<?php

function zemtuCreateEntry($startTime,
			  $endTime,
			  $zemtuVehicleId,
			  $elbuEntryId,
			  $zemtuUserAuthToken)
{
  global $gl, $lang;

  # get appropriate Zemtu auth token, in case booking is external
  list($zemtuAuthToken, $zErrMsg) =
                          zemtuGetAuthToken('token', $zemtuUserAuthToken);
  if ( ! empty($zErrMsg) ) return [NULL, $zErrMsg];
  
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


#
# returns: NULL on success, Zemtu error message on failure
#
function zemtuDeleteEntry($zEntryId, $bookingUser, $bookingUserClub)
{
  global $gl, $lang;

  # get appropriate Zemtu auth token, in case booking is external
  list($zemtuAuthToken, $zErrMsg) =
                zemtuGetAuthToken('user', $bookingUser, $bookingUserClub);
  if ( ! empty($zErrMsg) ) return $zErrMsg;
  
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

  return $zErrMsg; # NULL on success
} # function zemtuDeleteEntry


#
# get Zemtu auth token appropriate for a booking for the given user;
# if booking is external, replace auth token of given user
# by the one assigned to the external booker group
#
# arguments:
#   1. either "user" or "token"
#   2. either the booking's user or their auth token, according to
#      the value of argument 1
#   3. the booking's userclub (optional; default: active user's userclub)
#
# returns array containing:
#   1. retrieved auth token
#   2. error message (NULL on success)
#
function zemtuGetAuthToken($argName, $argValue, $bookingUserClub = NULL) {
  global $club, $userclub, $zemtu, $lang;

  # booking userclub fallback = active user's userclub
  # (currently needed for booking creation, not for booking deletion)
  if ( ! isset($bookingUserClub) ) $bookingUserClub = $userclub;

  if ( $club == $bookingUserClub )
    # internal booking
    if ( $argName == 'token' )
      # auth token supplied by caller -> simply use it, nothing else to do
      return [$argValue, NULL];
    else
      # user name given -> token is to be retrieved from DB (see below)
      $userForBooking = $argValue;

  else
    # external booking
    # determine internal user to map the "real" booking user to in Zemtu:
    # - either specified explicitly in club configuration
    # - or, by default: same as the external group ID
    $userForBooking = $zemtu->mapGroupToUser[$bookingUserClub]
                      ?? $bookingUserClub;

  # retrieve token for booking's user from database
  if ( $authToken =
         db_query("SELECT zemtu_auth_token FROM `user`
                    WHERE club = '$club'
                      AND id   = '" . db_escape_string($userForBooking) . "'",
                  DB_RETURN_SINGLE_VALUE) )
    return [$authToken, NULL]; # success
  else
    return [NULL, langMsg('no_zemtu_token', mb_strtoupper($userForBooking))];
} # function zemtuGetAuthToken


#
# retrieve new auth token for unser from Zemtu
#
function zemtuRetrieveAuthToken($elbuUser, $zemtuPassword)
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
} # function zemtuRetrieveAuthToken

?>
