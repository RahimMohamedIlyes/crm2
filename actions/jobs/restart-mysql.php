<?php

$whoami = trim(shell_exec('whoami'));

if($whoami !== 'spvgafmt2001') {
    $success = false;
    $result = 'This action can only be executed from the SPV environment.';
}
else {
    $result = shell_exec('sudo /etc/init.d/mysql restart');
}
