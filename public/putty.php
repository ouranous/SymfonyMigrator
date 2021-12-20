<?php
$host = '163.172.249.10';
$port = 22;
$username = 'root';
$password = 'V$*@P4PVPRbPW+gD';

$connection = ssh2_connect($host, $port);
ssh2_auth_password($connection, $username, $password);
$stream = ssh2_exec($connection, 'ls');
stream_set_blocking($stream, true);
$stream_out = ssh2_fetch_stream($stream, SSH2_STREAM_STDIO);
$stream_out = stream_get_contents($stream_out);

echo trim($stream_out);

ssh2_disconnect($connection);
unset($connection);
?>