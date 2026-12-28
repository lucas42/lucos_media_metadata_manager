<?php
// Must be included at the top level, as it sets global variables
require_once(__DIR__ . "/../authentication.php");
require_once(__DIR__ . "/../entityroutes.php");
handleEntityRequest("artist");
