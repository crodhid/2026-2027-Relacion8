<?php

function paginaError($mensaje, ?Acceso $acceso = null)
{
    header("HTTP/1.0 404 $mensaje");
    inicioCabecera("PRACTICA");
    finCabecera();
    inicioCuerpo("ERROR", null, $acceso);
    echo "<br />\n";
    echo $mensaje;
    echo "<br />\n";
    echo "<br />\n";
    echo "<br />\n";
    echo "<a href='/index.php'>Ir a la pagina principal</a>\n";

    finCuerpo();
}

function inicioCabecera($titulo)
{
?>
    <!DOCTYPE html>
    <html lang="es">

    <head>
        <meta charset="utf-8">


        <meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1">

        <title><?php echo $titulo ?></title>
        <meta name="description" content="">
        <meta name="author" content="Administrador">

        <meta name="viewport" content="width=device-width; initial-scale=1.0">


        <link rel="shortcut icon" href="/favicon.ico">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        <link rel="stylesheet" type="text/css" href="/estilos/base.css">
    <?php
}

function finCabecera()
{
    ?>
    </head>
<?php
}

/**
 * La interrogacion hace que si esta vacio no me salga el style.
 * Recibe el objeto Acceso por parámetro (sin variables globales).
 */
function inicioCuerpo(string $cabecera, ?array $ubicacion = null, ?Acceso $acceso = null)
{
    // sin Acceso se trata como "no hay usuario"
    $hayUsuario = $acceso !== null && $acceso->hayUsuario();
?>

    <body>
        <div id="documento">

            <header>
                <span id="logo"> <a href="/"><img src="/imagenes/logo.png" alt=""></a></span>
                <h1 id="titulo"><?php echo $cabecera; ?></h1>
            </header>
            <!-- Si hay usuario, msotramos su nombre y cerrar sesión, si no lo hay mostramos para iniciar sesión -->
            <div id="barraLogin">
                <?php if ($hayUsuario) { ?>
                    Conectado como <?php echo htmlspecialchars($acceso->getNombre()); ?>
                    <a href="/aplicacion/acceso/loggout.php">Cerrar sesión</a>
                <?php } else { ?>
                    Sin usuario <a href="/aplicacion/acceso/login.php">Iniciar sesión</a>
                <?php } ?>
            </div>

            <div id="menuPrincipal">
                <ul>
                    <li><a href="/index.php">Inicio</a></li>
                    <?php if ($hayUsuario) { ?>
                        <li><a href="/aplicacion/personalizar/index.php">Index personalizar</a></li>
                        <?php if ($acceso->puedePermiso(1)) { ?>
                            <li><a href="/aplicacion/personalizar/personalizar.php">Personalizar</a></li>
                        <?php } ?>
                        <li><a href="/aplicacion/texto/verTextos.php">Textos Guardados</a></li>
                        <?php if ($acceso->puedePermiso(2)) { ?>
                            <li><a href="/aplicacion/usuarios/index.php">Usuarios</a></li>
                        <?php } ?>
                    <?php } ?>
                </ul>
            </div>

            <div id="barraUbicacion">
                <ul>
                    <?php
                    if ($ubicacion !== null) {
                        mostrarBarraUbicacion($ubicacion);
                    }
                    ?>
                </ul>
            </div>

            <div>
            <?php
        }

        function finCuerpo()
        {
            ?>
                <br />
                <br />
            </div>
            <footer>
                <hr width="90%" />
                <div>
                    &copy; Copyright by Cristian Rodríguez Hidalgo
                </div>
            </footer>
        </div>
    </body>

    </html>
<?php
        }

        function mostrarBarraUbicacion(array $ubicacion)
        {
            echo "<nav class='barraModdle'>";
            $total = count($ubicacion);
            $contador = 0;

            foreach ($ubicacion as $nombre => $url) {
                $contador++;
                if ($contador < $total) {
                    echo "<a href='{$url}'>{$nombre}</a> &raquo; ";
                } else {
                    echo "<span>{$nombre}</span>";
                }
            }

            echo "</nav><br>";
        }