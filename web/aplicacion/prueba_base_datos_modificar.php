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

//Creamos mi array de datos
$datos=[
    "id" => 0,
    "nombre"=>"",
    "domicilio" => "",
    "edad"=> 0
];

//Creo mi array de errores
$errores = [];

$id = intval($_GET["id"] ?? -1);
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

//Relleno mis datos con lo que viene de la base de datos
$datos = $fila;

//verificar el formulario
if (isset($_POST["mod"])) {
    $nombre = "";
    if (isset($_POST["nombre"])) {
        $nombre =  trim($_POST["nombre"]);
    }
    //verifico que el nombre es correcto
    if (!validaCadena($nombre,10,$nombre)) {
        $nombre = mb_substr($nombre,0,10);
        $errores["nombre"] = "El nombre tiene que tener 10 caracteres como máximo";
    }

    $datos["nombre"] = $nombre;

    //si no hay errores
    if (!$errores) {
        //se almacena en la base de datos
        //nombre va entre comillas pq es una cadena
        //id no va porque es un entero
        $sentencia = "update personas set" . 
                    " nombre = '$nombre'" . 
                    " where id_persona = $id";
        $res = $bd->execute_query($sentencia);
        if (!$res) {
            $errores["general"]="Se ha producido un error en el almacenamiento";
        }else{
            header("location:prueba_base_datos_abrir.php?id=$id");
            exit;
        }
    }
}

//Si necesito hago cambios en campos,
//por ejemplo la fecha de formato americano al español

// ---- Dibujar la plantilla ----
inicioCabecera("APLICACION PRIMER TRIMESTRE");
cabecera();
finCabecera();
inicioCuerpo("PERSONALIZAR", $ubicacion, $acceso);
cuerpo($datos);
finCuerpo();

// ---- Vistas ----
function cabecera() {}

function cuerpo(array $datos)
{
?>

    <br><br>
    MODIFICAR PERSONA <br>
    <form action="" method="post">
        <input type="hidden" name="id" id="id" value="<?= $datos["id_persona"] ?>">
        nombre: <input type="text" name="nombre" value="<?= $datos["nombre"] ?>">
        <br>
        <input type="submit" value="Modificar" name="mod">
    </form>
   

<?php
}