<?php
include_once(dirname(__FILE__) . "/../../cabecera.php");

// Si ya está validado, no tiene sentido ver el login
if ($acceso->hayUsuario()) {
    header("Location: /index.php");
    exit;
}

mb_internal_encoding("UTF-8");

// ---- Controlador ----
$ubicacion = [
    "pagina principal" => "/index.php",
    "login" => "/aplicacion/acceso/login.php"
];

[$fondoSel, $textoSel] = colorActual();
$fondoCss = COLORESFONDO[$fondoSel];
$textoCss = COLORESTEXTO[$textoSel];

$error = "";
$nick = "";

if (isset($_POST["entrar"])) {
    $nick = mb_strtolower(trim($_POST["nick"] ?? ""));
    $contrasena = $_POST["contrasena"] ?? "";

    // 1º valido con la ACL
    if ($acl->esValido($nick, $contrasena)) {
        $cod = $acl->getCodUsuario($nick);

        // nuevo id de sesión al iniciar sesión (evita la fijación de sesión)
        session_regenerate_id(true);

        // 2º guardo el usuario validado con Acceso (queda en la sesión)
        $acceso->registrarUsuario($nick, $acl->getNombre($cod), $acl->getPermisos($cod));

        header("Location: /index.php");
        exit;
    }

    // no digo si falla el usuario o la contraseña
    $error = "Usuario o contraseña incorrectos";
}

// ---- Dibujar la plantilla ----
inicioCabecera("APLICACION PRIMER TRIMESTRE");
cabecera($fondoCss, $textoCss);
finCabecera();
inicioCuerpo("INICIAR SESIÓN", $ubicacion, $acceso);
cuerpo($error, $nick);
finCuerpo();

// ---- Vistas ----
function cabecera(string $fondoCss, string $textoCss)
{
    echo "<style>body #documento { background-color: $fondoCss; color: $textoCss; }</style>";
}

function cuerpo(string $error, string $nick)
{
    if ($error !== "") {
        echo "<p><strong>" . htmlspecialchars($error) . "</strong></p>";
    }
    echo formulario($nick);
}

function formulario(string $nick): string
{
    ob_start();
?>
    <form method="post" action="">
        <label for="nick">Nick</label>
        <input type="text" name="nick" id="nick" value="<?php echo htmlspecialchars($nick); ?>">
        <br>
        <label for="contrasena">Contraseña</label>
        <input type="password" name="contrasena" id="contrasena">
        <br>
        <button name="entrar">Entrar</button>
    </form>
<?php
    return ob_get_clean();
}