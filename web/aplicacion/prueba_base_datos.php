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

//generar la consulta para una tabla
$sentSelect = "*";
$sentFrom = " personas";
$sentWhere = "";
$sentOrder = "nombre";


if (isset($_POST["f"])) {
    //Si no tiene nada le meto una cadena vacia
    $nombre = $_POST["nombre"]??"";
    if ($nombre) {
        $nombre = mb_strtoupper($nombre);
        $sentWhere = "upper(nombre) regexp '.*$nombre.*'";
    }
}

//Relleno la sentencia
$sentencia = "SELECT $sentSelect".
            "       from $sentFrom";

if ($sentWhere) {
    $sentencia .= " where $sentWhere";
}

if ($sentOrder) {
    $sentencia .= " order by $sentOrder";
}

// Hacemos la consulta
$consulta = mysqli_query($bd, $sentencia);

$filas = [];
while ($fila = mysqli_fetch_assoc($consulta)) {
    $fila["enlace"] = "<a href=\"prueba_base_datos_abrir.php?id={$fila["id_persona"]}\">" .
                      "<img src=\"/imagenes/24x24/ver.png\" alt=\"Ver\">" .
                      "</a>".
                      "<a href=\"prueba_base_datos_modificar.php?id={$fila["id_persona"]}\">" .
                      "<img src=\"/imagenes/24x24/modificar.png\" alt=\"Ver\">" .
                      "</a>";
    $filas[] = $fila;
}

// ---- Dibujar la plantilla ----
inicioCabecera("APLICACION PRIMER TRIMESTRE");
cabecera();
finCabecera();
inicioCuerpo("PERSONALIZAR", $ubicacion, $acceso);
cuerpo($filas);
finCuerpo();

// ---- Vistas ----
function cabecera() {}

function cuerpo(array $f)
{
?>

    <br><br>

    Criterios de filtrado <br>
    <form action="" method="post">
        nombre: <input type="text" name="nombre"><br>
        <input type="submit" value="Filtrar" name="f">
    </form>
    <table>
        <thead>
            <tr>
                <th>Nombre</th>
                <th>Operaciones</th>
            </tr>
        </thead>
        <tbody>
            <?php
            foreach ($f as $fila) {
                echo "<tr>";
                echo "<td>" . $fila["nombre"] . "</td>";
                echo "<td>{$fila["enlace"]}</td>";
                echo "</tr>" . PHP_EOL;
            }
            ?>
        </tbody>
    </table>
<?php
}