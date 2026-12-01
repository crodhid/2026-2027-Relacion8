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

// Hacemos la consulta
$consulta = mysqli_query($bd, "SELECT * FROM personas");

$filas = [];
while ($fila = mysqli_fetch_assoc($consulta)) {
    $fila["enlace"] = "<a href=\"abrir.php?id={$fila["id_persona"]}\">" .
                      "<img src=\"/imagenes/24x24/ver.png\" alt=\"Ver\">" .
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