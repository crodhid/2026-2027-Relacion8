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
    "modificar usuario" => "/aplicacion/usuarios/modificarUsuario.php?cod_usuario=$cod"
];

[$fondoSel, $textoSel] = colorActual();
$fondoCss = COLORESFONDO[$fondoSel];
$textoCss = COLORESTEXTO[$textoSel];

// Al entrar se muestran los datos actuales
$valores = valoresDeUsuario($usuario);
completarRole($valores, $acl);          // role actual en la ACL
$errores = [];
$roles = $acl->dameRoles();             // roles posibles para el select
$codAcl = $acl->getCodUsuario($usuario["nick"]);   // código del mismo usuario en la ACL

if (isset($_POST["guardar"])) {
    try {
        $valores = recogerValoresPost();

        // El Nick no se puede cambiar: se toma siempre el de la BD, venga lo que venga en el POST
        $valores["nick"] = $usuario["nick"];
        // Si no se sube una foto nueva se mantiene la actual
        $valores["foto"] = $usuario["foto"];

        // 1º valido los datos y la foto (opcional)
        validarUsuario($valores, $errores, $bd, false);
        // Rol válido y contraseña (opcional); el Nick no se valida: no se puede cambiar
        validarDatosAcl($valores, $errores, $acl, false);

        $fichero = $_FILES["foto"] ?? [];
        $errorFoto = validaFoto($fichero);
        if ($errorFoto !== "") {
            $errores["foto"] = $errorFoto;
        }

        // 2º si todo es correcto y hay foto nueva, la subo
        $fotoNueva = "";
        if (count($errores) === 0 && haySubidaFoto($fichero)) {
            $nombreFoto = guardarFoto($fichero);
            if ($nombreFoto === false) {
                $errores["foto"] = "No se ha podido guardar la foto en el servidor";
            } else {
                $fotoNueva = $nombreFoto;
                $valores["foto"] = $nombreFoto;
            }
        }

        // 3º modifico en la BD y voy a ver el usuario
        if (count($errores) === 0) {
            try {
                // La tabla usuarios y la ACL tienen que quedar coherentes:
                // si falla la ACL se deshace el update de la tabla usuarios
                $bd->begin_transaction();
                actualizarUsuario($bd, $cod, $valores);

                // El nombre y el role también se actualizan en la ACL
                if (
                    $codAcl === false
                    || !$acl->setNombre($codAcl, $valores["nombre"])
                    || !$acl->setUsuarioRole($codAcl, (int)$valores["role"])
                    // La contraseña solo se cambia si se ha escrito una nueva (en blanco = se mantiene)
                    || ($valores["contrasenia"] !== "" && !$acl->setContrasenia($codAcl, $valores["contrasenia"]))
                ) {
                    throw new mysqli_sql_exception("No se ha podido actualizar la ACL");
                }
                $bd->commit();

                // La foto anterior ya no se usa: la quito del disco
                if ($fotoNueva !== "") {
                    borrarFicheroFoto($usuario["foto"]);
                }
                header("Location: /aplicacion/usuarios/verUsuario.php?cod_usuario=$cod");
                exit;
            } catch (mysqli_sql_exception $e) {
                $bd->rollback();
                // Si falla, la foto nueva que acabo de subir no se queda huérfana
                if ($fotoNueva !== "") {
                    borrarFicheroFoto($fotoNueva);
                }
                $valores["foto"] = $usuario["foto"];
                $errores["general"] = "No se han podido guardar los cambios";
            }
        }
    } catch (mysqli_sql_exception $e) {
        paginaError("Se ha producido un error con la base de datos", $acceso);
        exit;
    }
}

// ---- Dibujar la plantilla ----
inicioCabecera("APLICACION PRIMER TRIMESTRE");
cabecera($fondoCss, $textoCss);
finCabecera();
inicioCuerpo("MODIFICAR USUARIO", $ubicacion, $acceso);
cuerpo($valores, $errores, $cod, $roles);
finCuerpo();

// ---- Vistas ----
function cabecera(string $fondoCss, string $textoCss)
{
    echo "<style>body #documento { background-color: $fondoCss; color: $textoCss; }</style>";
    echo estiloUsuarios();
}

function cuerpo(array $valores, array $errores, int $cod, array $roles)
{
    echo formulario($valores, $errores, $cod, $roles);
}

function formulario(array $valores, array $errores, int $cod, array $roles): string
{
    ob_start();
?>
    <form method="post" action="" enctype="multipart/form-data">
        <?php echo camposUsuario($valores, $errores, "modificar", $roles); ?>
        <small>El Nick no se puede cambiar.</small>
        <p class="enlaces">
            <button name="guardar"><img src="/imagenes/24x24/guardar.png" alt="" style="vertical-align:middle"> Guardar cambios</button>
            <span class="boton"><a href="/aplicacion/usuarios/verUsuario.php?cod_usuario=<?php echo $cod; ?>">Cancelar (ver usuario)</a></span>
            <span class="boton"><a href="/aplicacion/usuarios/index.php">Volver a usuarios</a></span>
        </p>
    </form>
<?php
    return ob_get_clean();
}