<?php
function domain($domainb)
{
    $_domainb = $domainb;
    $bits = explode('/', $domainb);
    if ($bits[0] == 'http:' || $bits[0] == 'https:') {
        $domainb = $bits[2];
    } else {
        $domainb = $bits[0];
    }
    unset($bits);
    $bits = explode('.', $domainb);
    $idz = 0;
    while (isset($bits[$idz])) {
        $idz += 1;
    }
    $idz -= 3;
    $idy = 0;
    while ($idy < $idz) {
        unset($bits[$idy]);
        $idy += 1;
    }
    $part = array();
    foreach ($bits as $bit) {
        $part[] = $bit;
    }
    unset($bit);
    unset($bits);
    unset($domainb);
    $domainb = '';
    if (strlen($part[1]) > 3) {
        unset($part[0]);
    }
    foreach ($part as $bit) {
        $domainb .= $bit . '.';
    }
    unset($bit);

    $domainb = preg_replace('/(.*)\./', '$1', $domainb);

    $domainb = strpos($_domainb, 'www') !== false ? "www.$domainb" : $domainb;
    $domainb = strpos($_domainb, 'https:') !== false ? "https://$domainb" : $domainb;
    $domainb = strpos($_domainb, 'http:') !== false ? "http://$domainb" : $domainb;

    return $domainb;
}

if ($_SERVER['FORCE_CHECK_CLIENT_BY_HOST'] == "true" and $_SERVER['HTTP_HOST'] == domain($_SERVER['HTTP_HOST']))
    return "ROLE_CLIENT_AMICALE";
return $_SERVER['APP_ACCESS_CONTROL'];
