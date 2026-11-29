<?php
include_once(dirname(__FILE__) . "/../../cabecera.php");

// Solo quita el registro del usuario (la sesión sigue, con los textos, etc.)
$acceso->quitarRegistroUsuario();

header("Location: /index.php");
exit;