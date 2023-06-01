<?php
if ($_SERVER['FORCE_CHECK_CLIENT_BY_HOST'] == "true" and !isset($_SESSION['_sf2_attributes']['amicale']))
    return "ROLE_CLIENT_AMICALE";
return $_SERVER['APP_ACCESS_CONTROL'];