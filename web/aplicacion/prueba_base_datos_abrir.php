<?php
include_once(dirname(__FILE__) . "../../cabecera.php");

mb_internal_encoding("UTF-8");

// ---- Controlador ----
$ubicacion = [
    "pagina principal" => "/index.php",
    "Prueba base datos" => "/aplicacion/prueba_base_datos.php"
];

// Datos básicos
$usuario = getenv("MYSQL_USER");
$contrasenias = getenv("MYSQL_PASSWORD");
$servidor = getenv("MYSQL_SERVIDOR");
$baseDatos = getenv("MYSQL_DATABASE");

$bd = mysqli_connect($servidor, $usuario, $contrasenias, $baseDatos);

// Comprobar la conexión
if (!$bd || $bd->connect_errno) {
    paginaError("No se ha podido conectar a MYSQL");
    exit;
}

// Establezco el juego de caracteres
$bd->set_charset("utf8");


$id = intval($_GET["id"])??-1;
if ($id == -1) {
    paginaError("No se ha indicado la persona");
    exit;
}


//verifico que existe la persona
$sentencia = "select * from personas where id_persona = $id";

// Generar la consulta para una tabla

$consulta = mysqli_query($bd, $sentencia);
if (!$consulta) {
    paginaError("Se ha producido un error en la consulta");
    exit;
}

//obtener la fila
$fila = $consulta->fetch_assoc();

if (!$fila) {
    paginaError("No se encuentra la persona");
    exit;   
}

//Si necesito hago cambios en campos,
//por ejemplo la fecha de formato americano al español

// ---- Dibujar la plantilla ----
inicioCabecera("APLICACION PRIMER TRIMESTRE");
cabecera();
finCabecera();
inicioCuerpo("PERSONALIZAR", $ubicacion, $acceso);
cuerpo($fila);
finCuerpo();

// ---- Vistas ----
function cabecera() {}

function cuerpo(array $fila)
{
?>

    <br><br>
    PERSONA <br>
    NOMBRE: <?=  htmlentities($fila["nombre"]) ?>
   
<?php
}