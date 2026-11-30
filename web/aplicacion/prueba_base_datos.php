<?php
include_once(dirname(__FILE__) . "/../../cabecera.php");

mb_internal_encoding("UTF-8");

// ---- Controlador ----
$ubicacion = [
    "pagina principal" => "/index.php",
    "personalizar" => "/aplicacion/personalizar/index.php"
];

//datos basicos
$usuario = getenv("MYSQL_USER");
$contrasenias = getenv(("MYSQL_PASSWORD"));
$servidor = ("localhost:3307");
$baseDatos = getenv("MYSQL_DATABASE");

$bd = mysqli_connect($servidor, $usuario, $contrasenias, $baseDatos);

//Esto es para comprobar que me estoy conectando, vale 0 si ha dado error
if ($bd->connect_errno) {
    paginaError("No se ha podido conectar a MYSQL");
    exit; 
}

//Establezco mi lenguaje
$bd->set_charset("utf8");

//Hacemos una consulta
$consulta = mysqli_query($bd, "SELECT * from personas");

$fila = mysqli_fetch_assoc($consulta);



// ---- Dibujar la plantilla ----
inicioCabecera("APLICACION PRIMER TRIMESTRE");
cabecera();
finCabecera();
inicioCuerpo("PERSONALIZAR", $ubicacion, $acceso);
cuerpo();
finCuerpo();

// ---- Vistas ----
function cabecera()
{
}

function cuerpo()
{
    ?>
    <?php
}