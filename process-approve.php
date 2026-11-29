<?php
// process-approve.php
// This file is not used. Event approval is handled inside management.php.
// Redirect anyone who lands here back to the management portal.
declare(strict_types=1);
header('Location: management.php');
exit;