<?php
/**
 * /aplicacion/config/acceso_bd.php
 *
 * Define las variables necesarias para establecer una conexión a la BD
 * (servidor, usuario, contraseña y base de datos).
 *
 * IMPORTANTE (seguridad): aquí NO se escribe ningún dato real. Los valores se
 * leen de las variables de entorno definidas en el fichero .env (que está en el
 * .gitignore y por tanto no se sube al repositorio). Así, aunque el repositorio
 * sea público, nadie puede conocer nuestras credenciales.
 *
 * Variables de entorno usadas (las inyecta docker compose desde .env):
 *   MYSQL_SERVIDOR, MYSQL_USER, MYSQL_PASSWORD, MYSQL_DATABASE
 *
 * Uso desde cualquier página (después de incluir cabecera.php):
 *   include_once(RUTABASE . "/aplicacion/config/acceso_bd.php");
 *   $bd = mysqli_connect($servidor, $usuario, $contrasenia, $baseDatos);
 */

// getenv() devuelve false si la variable no existe; en ese caso dejamos cadena vacía
$servidor   = getenv("MYSQL_SERVIDOR") ?: "";
$usuario    = getenv("MYSQL_USER") ?: "";
$contrasenia = getenv("MYSQL_PASSWORD") ?: "";
$baseDatos  = getenv("MYSQL_DATABASE") ?: "";