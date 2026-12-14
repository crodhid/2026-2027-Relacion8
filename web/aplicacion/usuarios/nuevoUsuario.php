<?php
include_once(dirname(__FILE__) . "/../../cabecera.php");

// Solo usuarios validados con los permisos 2 y 3
exigirLogin($acceso);
exigirPermiso($acceso, 2);
exigirPermiso($acceso, 3);

include_once(dirname(__FILE__) . "/funcionesUsuarios.php");

mb_internal_encoding("UTF-8");

// ---- Controlador ----
$ubicacion = [
    "pagina principal" => "/index.php",
    "usuarios" => "/aplicacion/usuarios/index.php",
    "nuevo usuario" => "/aplicacion/usuarios/nuevoUsuario.php"
];

[$fondoSel, $textoSel] = colorActual();
$fondoCss = COLORESFONDO[$fondoSel];
$textoCss = COLORESTEXTO[$textoSel];

$valores = valoresVacios();
$errores = [];

try {
    $bd = conectarBD();

    if (isset($_POST["guardar"])) {
        $valores = recogerValoresPost();

        // 1º valido todos los datos (y la foto, que es opcional)
        validarUsuario($valores, $errores, $bd, true);

        $fichero = $_FILES["foto"] ?? [];
        $errorFoto = validaFoto($fichero);
        if ($errorFoto !== "") {
            $errores["foto"] = $errorFoto;
        }

        // 2º si todo es correcto, subo la foto (si hay) para tener el nombre con el que se guarda
        if (count($errores) === 0 && haySubidaFoto($fichero)) {
            $nombreFoto = guardarFoto($fichero);
            if ($nombreFoto === false) {
                $errores["foto"] = "No se ha podido guardar la foto en el servidor";
            } else {
                $valores["foto"] = $nombreFoto;
            }
        }

        // 3º inserto en la BD y voy a ver el usuario insertado
        if (count($errores) === 0) {
            try {
                $cod = insertarUsuario($bd, $valores);
                header("Location: /aplicacion/usuarios/verUsuario.php?cod_usuario=$cod");
                exit;
            } catch (mysqli_sql_exception $e) {
                // si falla (por ejemplo, otro usuario creó ese Nick justo antes) no dejo la foto huérfana
                borrarFicheroFoto($valores["foto"]);
                $valores["foto"] = "";
                $errores["general"] = "No se ha podido guardar el usuario. Comprueba que el Nick no exista ya.";
            }
        }
    }
} catch (mysqli_sql_exception $e) {
    paginaError("Se ha producido un error con la base de datos", $acceso);
    exit;
}

// ---- Dibujar la plantilla ----
inicioCabecera("APLICACION PRIMER TRIMESTRE");
cabecera($fondoCss, $textoCss);
finCabecera();
inicioCuerpo("NUEVO USUARIO", $ubicacion, $acceso);
cuerpo($valores, $errores);
finCuerpo();

// ---- Vistas ----
function cabecera(string $fondoCss, string $textoCss)
{
    echo "<style>body #documento { background-color: $fondoCss; color: $textoCss; }</style>";
    echo estiloUsuarios();
}

function cuerpo(array $valores, array $errores)
{
    echo formulario($valores, $errores);
}

function formulario(array $valores, array $errores): string
{
    ob_start();
?>
    <form method="post" action="" enctype="multipart/form-data">
        <?php echo camposUsuario($valores, $errores, "nuevo"); ?>
        <small>Si hay algún error tendrás que volver a elegir la foto.</small>
        <p class="enlaces">
            <button name="guardar">Guardar</button>
            <span class="boton"><a href="/aplicacion/usuarios/index.php">Cancelar</a></span>
        </p>
    </form>
<?php
    return ob_get_clean();
}