<?php
include_once(dirname(__FILE__) . "/../../cabecera.php");

// Solo usuarios validados con los permisos 2 y 3
exigirLogin($acceso);
exigirPermiso($acceso, 2);
exigirPermiso($acceso, 3);

include_once(dirname(__FILE__) . "/funcionesUsuario.php");

mb_internal_encoding("UTF-8");

// ---- Controlador ----
try {
    $bd = conectarBD();

    // El cod_usuario llega como parámetro y hay que comprobar que existe
    $cod = codUsuarioDeGet();
    $usuario = ($cod > 0) ? obtenerUsuario($bd, $cod) : null;
} catch (mysqli_sql_exception $e) {
    paginaError("Se ha producido un error con la base de datos", $acceso);
    exit;
}

if ($usuario === null) {
    paginaError("El usuario indicado no existe", $acceso);
    exit;
}

$ubicacion = [
    "pagina principal" => "/index.php",
    "usuarios" => "/aplicacion/usuarios/index.php",
    "ver usuario" => "/aplicacion/usuarios/verUsuario.php?cod_usuario=$cod",
    "borrar usuario" => "/aplicacion/usuarios/borrarUsuario.php?cod_usuario=$cod"
];

[$fondoSel, $textoSel] = colorActual();
$fondoCss = COLORESFONDO[$fondoSel];
$textoCss = COLORESTEXTO[$textoSel];

$valores = valoresDeUsuario($usuario);
completarRole($valores, $acl);   // role que tiene en la ACL
$yaBorrado = $valores["borrado"];
$errorGeneral = "";

// Si se confirma, borrado LÓGICO (campo borrado a true). Nunca se borra la fila.
// Se hace por POST (no por un enlace) para que no se pueda borrar con solo abrir una URL
if (isset($_POST["confirmar"]) && !$yaBorrado) {
    try {
        // La tabla usuarios y la ACL tienen que quedar coherentes:
        // si falla la ACL se deshace el borrado de la tabla usuarios
        $bd->begin_transaction();
        borrarLogicoUsuario($bd, $cod);

        // También se borra lógicamente en la ACL
        $codAcl = $acl->getCodUsuario($usuario["nick"]);
        if ($codAcl === false || !$acl->setBorrado($codAcl, true)) {
            throw new mysqli_sql_exception("No se ha podido borrar el usuario en la ACL");
        }
        $bd->commit();

        header("Location: /aplicacion/usuarios/verUsuario.php?cod_usuario=$cod");
        exit;
    } catch (mysqli_sql_exception $e) {
        $bd->rollback();
        $errorGeneral = "No se ha podido borrar el usuario";
    }
}

// ---- Dibujar la plantilla ----
inicioCabecera("APLICACION PRIMER TRIMESTRE");
cabecera($fondoCss, $textoCss);
finCabecera();
inicioCuerpo("BORRAR USUARIO", $ubicacion, $acceso);
cuerpo($valores, $cod, $yaBorrado, $errorGeneral);
finCuerpo();

// ---- Vistas ----
function cabecera(string $fondoCss, string $textoCss)
{
    echo "<style>body #documento { background-color: $fondoCss; color: $textoCss; }</style>";
    echo estiloUsuarios();
}

function cuerpo(array $valores, int $cod, bool $yaBorrado, string $errorGeneral)
{
    if ($errorGeneral !== "") {
        echo "<p class=\"error\">" . htmlspecialchars($errorGeneral) . "</p>";
    }

    if ($yaBorrado) {
        echo "<p>Este usuario ya está borrado.</p>";
    } else {
        echo "<p>Se va a borrar el siguiente usuario. ¿Confirmas el borrado?</p>";
    }

    // datos del usuario en solo lectura
    echo camposUsuario($valores, [], "ver");

    echo "<div class=\"enlaces\">";
    if (!$yaBorrado) {
        echo "<form method=\"post\" action=\"\" style=\"display:inline\">";
        echo "<button name=\"confirmar\">Confirmar borrado</button>";
        echo "</form> ";
    }
    echo "<span class=\"boton\"><a href=\"/aplicacion/usuarios/verUsuario.php?cod_usuario=$cod\">Cancelar (ver usuario)</a></span>";
    echo "<span class=\"boton\"><a href=\"/aplicacion/usuarios/index.php\">Volver a usuarios</a></span>";
    echo "</div>";
}