<?php
include_once(dirname(__FILE__) . "/../../cabecera.php");

// Solo usuarios validados con el permiso 2
exigirLogin($acceso);
exigirPermiso($acceso, 2);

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
    "ver usuario" => "/aplicacion/usuarios/verUsuario.php?cod_usuario=$cod"
];

[$fondoSel, $textoSel] = colorActual();
$fondoCss = COLORESFONDO[$fondoSel];
$textoCss = COLORESTEXTO[$textoSel];

$valores = valoresDeUsuario($usuario);
completarRole($valores, $acl);   // role que tiene en la ACL

// Los enlaces a modificar y borrar solo se ofrecen con el permiso 3
// (y borrar solo si el usuario no está ya borrado)
$puedeEditar = $acceso->puedePermiso(3);
$puedeBorrar = $puedeEditar && !$valores["borrado"];

// ---- Dibujar la plantilla ----
inicioCabecera("APLICACION PRIMER TRIMESTRE");
cabecera($fondoCss, $textoCss);
finCabecera();
inicioCuerpo("DATOS DE USUARIO", $ubicacion, $acceso);
cuerpo($valores, $cod, $puedeEditar, $puedeBorrar);
finCuerpo();

// ---- Vistas ----
function cabecera(string $fondoCss, string $textoCss)
{
    echo "<style>body #documento { background-color: $fondoCss; color: $textoCss; }</style>";
    echo estiloUsuarios();
}

function cuerpo(array $valores, int $cod, bool $puedeEditar, bool $puedeBorrar)
{
    // formulario de solo lectura, igual que el de nuevo usuario
    echo camposUsuario($valores, [], "ver");

    echo "<p class=\"enlaces\">";
    if ($puedeEditar) {
        echo "<span class=\"boton\"><a href=\"/aplicacion/usuarios/modificarUsuario.php?cod_usuario=$cod\"><img src=\"/imagenes/24x24/modificar.png\" alt=\"\"> Modificar Usuario</a></span>";
    }
    if ($puedeBorrar) {
        echo "<span class=\"boton\"><a href=\"/aplicacion/usuarios/borrarUsuario.php?cod_usuario=$cod\"><img src=\"/imagenes/24x24/borrar.png\" alt=\"\"> Borrar Usuario</a></span>";
    }
    echo "<span class=\"boton\"><a href=\"/aplicacion/usuarios/index.php\">Volver a usuarios</a></span>";
    echo "</p>";
}