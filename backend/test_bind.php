<?php
$s = @stream_socket_server('tcp://127.0.0.1:8000');
var_dump($s !== false);
if ($s) fclose($s);
