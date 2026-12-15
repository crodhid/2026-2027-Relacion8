<?php
error_reporting(0);
define("RUTABASE", dirname(__FILE__));
//define("MODO_TRABAJO","produccion"); //en "produccion o en desarrollo
define("MODO_TRABAJO", "desarrollo"); //en "produccion o en desarrollo

if (MODO_TRABAJO == "produccion")
    error_reporting(0);
else
    error_reporting(E_ALL);

spl_autoload_register(function ($clase) {
    $carpetas = [
        RUTABASE . "/scripts/clases/",
        RUTABASE . "/aplicacion/clases/",
    ];

    foreach ($carpetas as $carpeta) {
        $fichero = $carpeta . "$clase.php";
        if (file_exists($fichero)) {
            require_once($fichero);
            return;
        }
    }
});

//Para empezar con las sesiones (después de registrar la autocarga)
session_start();

include(RUTABASE . "/aplicacion/plantilla/plantilla.php");
include(RUTABASE . "/scripts/librerias/Validacion.php");

//creo mi clase de acceso de base de datos para acceder
include_once(RUTABASE . "/aplicacion/config/acceso_bd.php");
$bd = mysqli_connect($servidor, $usuario, $contrasenia, $baseDatos);

//ACL y control de acceso, disponibles en todas las páginas
$acl = new ACLBD($servidor, $usuario, $contrasenia, $baseDatos);

// Primera vez (ACL vacía): se crean los roles y usuarios por defecto
include_once(RUTABASE . "/aplicacion/config/datos_iniciales.php");
if (count($acl->dameUsuarios()) === 0) {
    crearDatosIniciales($acl, $bd);
}
$acceso = new Acceso();

//creo mis constantes de colores
const COLORESFONDO = [
    "rojo" => "red",
    "verde" => "green",
    "azul" => "blue",
    "negro" => "black",
    "blanco" => "white"
];

const COLORESTEXTO = [
    "rojo" => "red",
    "verde" => "green",
    "azul" => "blue",
    "negro" => "black",
    "blanco" => "white"
];

/**
 * Función que me devuelve el color actual que esta utilizando mi aplicación
 *
 * @return array
 */
function colorActual(): array
{
    $fondo = $_COOKIE["colorFondo"] ?? "blanco";
    $texto = $_COOKIE["colorTexto"] ?? "negro";

    if (!is_string($fondo) || !array_key_exists($fondo, COLORESFONDO)) $fondo = "blanco";
    if (!is_string($texto) || !array_key_exists($texto, COLORESTEXTO)) $texto = "negro";

    return [$fondo, $texto];
}

/**
 * Si no hay usuario validado, redirige al login y corta el script
 */
function exigirLogin(Acceso $acceso): void
{
    if (!$acceso->hayUsuario()) {
        header("Location: /aplicacion/acceso/login.php");
        exit;
    }
}

/**
 * Si el usuario no tiene el permiso indicado, muestra la página de error y corta el script
 */
function exigirPermiso(Acceso $acceso, int $numero): void
{
    if (!$acceso->puedePermiso($numero)) {
        paginaError("No tienes permiso para acceder a esta pagina", $acceso);
        exit;
    }
}