<?php
include_once(dirname(__FILE__) . "/../../cabecera.php");

// Hay que estar validado y tener el permiso 2 (acceso a tablas de administración)
exigirLogin($acceso);
exigirPermiso($acceso, 2);

include_once(dirname(__FILE__) . "/funcionesUsuarios.php");

mb_internal_encoding("UTF-8");

// ---- Controlador ----
$ubicacion = [
    "pagina principal" => "/index.php",
    "usuarios" => "/aplicacion/usuarios/index.php"
];

[$fondoSel, $textoSel] = colorActual();
$fondoCss = COLORESFONDO[$fondoSel];
$textoCss = COLORESTEXTO[$textoSel];

// Para nuevo, modificar y borrar hace falta además el permiso 3
$puedeEditar = $acceso->puedePermiso(3);

// Filtros y ordenación (llegan por GET para que se puedan guardar en favoritos)
$filtros = [
    "nick" => textoGet("nick"),
    "provincia" => textoGet("provincia"),
    "borrado" => textoGet("borrado"),
];
if (!in_array($filtros["borrado"], ["", "0", "1"], true)) {
    $filtros["borrado"] = "";
}

$orden = textoGet("orden");
if (!array_key_exists($orden, CAMPOS_ORDEN)) {
    $orden = "nick";
}
$sentido = (textoGet("sentido") === "desc") ? "desc" : "asc";

try {
    $bd = conectarBD();
    $usuarios = listarUsuarios($bd, $filtros, $orden, $sentido);
    $provincias = listarProvincias($bd);
} catch (mysqli_sql_exception $e) {
    paginaError("Se ha producido un error con la base de datos", $acceso);
    exit;
}

// ---- Dibujar la plantilla ----
inicioCabecera("APLICACION PRIMER TRIMESTRE");
cabecera($fondoCss, $textoCss);
finCabecera();
inicioCuerpo("USUARIOS", $ubicacion, $acceso);
cuerpo($usuarios, $filtros, $orden, $sentido, $provincias, $puedeEditar);
finCuerpo();

// ---- Vistas ----
function cabecera(string $fondoCss, string $textoCss)
{
    echo "<style>body #documento { background-color: $fondoCss; color: $textoCss; }</style>";
    echo estiloUsuarios();
}

function cuerpo(array $usuarios, array $filtros, string $orden, string $sentido, array $provincias, bool $puedeEditar)
{
    echo formularioFiltros($filtros, $orden, $sentido, $provincias);

    if ($puedeEditar) {
        echo "<p class=\"enlaces\"><span class=\"boton\"><a href=\"/aplicacion/usuarios/nuevoUsuario.php\">Nuevo usuario</a></span></p>";
    }

    echo tablaUsuarios($usuarios, $puedeEditar);
}

function formularioFiltros(array $filtros, string $orden, string $sentido, array $provincias): string
{
    ob_start();
?>
    <form method="get" action="">
        <label for="nick">Nick</label>
        <input type="text" name="nick" id="nick" value="<?php echo htmlspecialchars($filtros["nick"]); ?>" class="for_texto">
        <br>

        <label for="provincia">Provincia</label>
        <select name="provincia" id="provincia">
            <option value="">Todas</option>
            <?php foreach ($provincias as $provincia) { ?>
                <option value="<?php echo htmlspecialchars($provincia); ?>" <?php echo ($provincia === $filtros["provincia"]) ? "selected" : ""; ?>>
                    <?php echo htmlspecialchars($provincia); ?>
                </option>
            <?php } ?>
        </select>
        <br>

        <label for="borrado">Borrado</label>
        <select name="borrado" id="borrado">
            <option value="" <?php echo ($filtros["borrado"] === "") ? "selected" : ""; ?>>Todos</option>
            <option value="0" <?php echo ($filtros["borrado"] === "0") ? "selected" : ""; ?>>No borrados</option>
            <option value="1" <?php echo ($filtros["borrado"] === "1") ? "selected" : ""; ?>>Borrados</option>
        </select>
        <br>

        <label for="orden">Ordenar por</label>
        <select name="orden" id="orden">
            <?php foreach (CAMPOS_ORDEN as $campo => $texto) { ?>
                <option value="<?php echo $campo; ?>" <?php echo ($campo === $orden) ? "selected" : ""; ?>><?php echo $texto; ?></option>
            <?php } ?>
        </select>
        <select name="sentido" id="sentido">
            <option value="asc" <?php echo ($sentido === "asc") ? "selected" : ""; ?>>Ascendente</option>
            <option value="desc" <?php echo ($sentido === "desc") ? "selected" : ""; ?>>Descendente</option>
        </select>
        <br>

        <button>Filtrar</button>
        <a href="/aplicacion/usuarios/index.php">Quitar filtros</a>
    </form>
<?php
    return ob_get_clean();
}

function tablaUsuarios(array $usuarios, bool $puedeEditar): string
{
    if (count($usuarios) === 0) {
        return "<p>No hay usuarios que cumplan los filtros indicados.</p>";
    }

    ob_start();
?>
    <p><?php echo count($usuarios); ?> usuario(s)</p>
    <div class="contenedorTabla">
        <table class="tabla">
            <tr>
                <th>Foto</th>
                <th>Nick</th>
                <th>Nombre</th>
                <th>NIF</th>
                <th>Dirección</th>
                <th>Población</th>
                <th>Provincia</th>
                <th>CP</th>
                <th>Fecha nac.</th>
                <th>Borrado</th>
                <th>Acciones</th>
            </tr>
            <?php foreach ($usuarios as $i => $u) { ?>
                <?php $enlace = "?cod_usuario=" . (int)$u["cod_usuario"]; ?>
                <tr class="<?php echo ($i % 2 === 0) ? "par" : "impar"; ?>">
                    <td><img src="<?php echo htmlspecialchars(urlFoto($u["foto"])); ?>" alt="Foto" width="40"></td>
                    <td><?php echo htmlspecialchars($u["nick"]); ?></td>
                    <td><?php echo htmlspecialchars($u["nombre"]); ?></td>
                    <td><?php echo htmlspecialchars($u["nif"]); ?></td>
                    <td><?php echo htmlspecialchars($u["direccion"]); ?></td>
                    <td><?php echo htmlspecialchars($u["poblacion"]); ?></td>
                    <td><?php echo htmlspecialchars($u["provincia"]); ?></td>
                    <td><?php echo htmlspecialchars($u["cp"]); ?></td>
                    <td><?php echo htmlspecialchars(fechaBDAFormulario($u["fecha_nacimiento"])); ?></td>
                    <td><?php echo $u["borrado"] ? "Sí" : "No"; ?></td>
                    <td>
                        <a href="/aplicacion/usuarios/verUsuario.php<?php echo $enlace; ?>">Ver</a>
                        <?php if ($puedeEditar) { ?>
                            | <a href="/aplicacion/usuarios/modificarUsuario.php<?php echo $enlace; ?>">Modificar</a>
                            <?php if (!$u["borrado"]) { ?>
                                | <a href="/aplicacion/usuarios/borrarUsuario.php<?php echo $enlace; ?>">Borrar</a>
                            <?php } ?>
                        <?php } ?>
                    </td>
                </tr>
            <?php } ?>
        </table>
    </div>
<?php
    return ob_get_clean();
}