<?php

/**
 * Funciones comunes del CRUD de usuarios (/aplicacion/usuarios).
 * Se incluye desde cada página del CRUD, siempre después de cabecera.php
 * (necesita RUTABASE, paginaError y las funciones de Validacion.php).
 *
 * Todas las consultas a la BD usan sentencias preparadas, para que lo que
 * escribe el usuario nunca se mezcle con el SQL (evita la inyección SQL).
 * Las funciones de BD no capturan errores: si algo falla lanzan
 * mysqli_sql_exception y es la página la que muestra paginaError.
 */

// Carpeta (relativa a la raíz web) donde se guardan las fotos y foto por defecto
const URL_FOTOS = "/imagenes/fotos/";
const FOTO_DEFECTO = "defecto.svg";

// Tamaño máximo de la foto (2 MB) y tipos de imagen permitidos (mime => extensión)
const TAM_MAX_FOTO = 2097152;
const TIPOS_FOTO = [
    "image/jpeg" => "jpg",
    "image/png"  => "png",
    "image/gif"  => "gif",
    "image/webp" => "webp",
];

// Campos por los que se puede ordenar el listado (columna => texto a mostrar).
// Es una lista cerrada: nunca se mete en el SQL algo que no esté aquí.
const CAMPOS_ORDEN = [
    "nick"             => "Nick",
    "nombre"           => "Nombre",
    "fecha_nacimiento" => "Fecha de nacimiento",
    "provincia"        => "Provincia",
    "borrado"          => "Borrado",
];

// ---------------------------------------------------------------
// Recogida de parámetros
// ---------------------------------------------------------------

/**
 * Devuelve el valor de $_POST[$clave] como texto sin espacios a los lados.
 * Si no existe o no es un texto (por ejemplo viene como array) devuelve "".
 */
function textoPost(string $clave): string
{
    $valor = $_POST[$clave] ?? "";
    return is_string($valor) ? trim($valor) : "";
}

/**
 * Igual que textoPost pero para $_GET
 */
function textoGet(string $clave): string
{
    $valor = $_GET[$clave] ?? "";
    return is_string($valor) ? trim($valor) : "";
}

/**
 * Devuelve el valor de $_POST[$clave] SIN quitar los espacios (para las contraseñas,
 * donde los espacios pueden formar parte de la contraseña).
 * Si no existe o no es un texto devuelve "".
 */
function rawPost(string $clave): string
{
    $valor = $_POST[$clave] ?? "";
    return is_string($valor) ? $valor : "";
}

/**
 * Recoge el parámetro cod_usuario de la URL.
 *
 * @return int El código, o 0 si no viene o no es un entero positivo
 */
function codUsuarioDeGet(): int
{
    $cod = filter_var(textoGet("cod_usuario"), FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
    return $cod === false ? 0 : $cod;
}

// ---------------------------------------------------------------
// Base de datos
// ---------------------------------------------------------------

/**
 * Abre la conexión con la BD usando las variables de acceso_bd.php
 * (que salen de las variables de entorno del .env).
 * Si no puede conectar lanza mysqli_sql_exception.
 */
function conectarBD(): mysqli
{
    // include (no include_once) para que las variables se definan siempre en esta función
    include(RUTABASE . "/aplicacion/config/acceso_bd.php");

    // Que mysqli lance excepciones en lugar de devolver false
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $bd = new mysqli($servidor, $usuario, $contrasenia, $baseDatos);
    $bd->set_charset("utf8mb4");

    return $bd;
}

/**
 * Busca un usuario por su código.
 *
 * @return array|null Fila de la tabla usuarios o null si no existe
 */
function obtenerUsuario(mysqli $bd, int $cod): ?array
{
    $st = $bd->prepare("SELECT cod_usuario, nick, nombre, nif, direccion, poblacion, provincia, cp,
                               fecha_nacimiento, borrado, foto
                        FROM usuarios WHERE cod_usuario = ?");
    $st->bind_param("i", $cod);
    $st->execute();
    $fila = $st->get_result()->fetch_assoc();
    $st->close();

    return $fila ?: null;
}

/**
 * Comprueba si ya hay un usuario con ese nick en la tabla usuarios.
 */
function existeNick(mysqli $bd, string $nick): bool
{
    $st = $bd->prepare("SELECT 1 FROM usuarios WHERE nick = ?");
    $st->bind_param("s", $nick);
    $st->execute();
    $existe = $st->get_result()->num_rows > 0;
    $st->close();

    return $existe;
}

/**
 * Devuelve las provincias distintas que hay en la tabla (para el filtro).
 */
function listarProvincias(mysqli $bd): array
{
    $res = $bd->query("SELECT DISTINCT provincia FROM usuarios WHERE provincia <> '' ORDER BY provincia");
    $provincias = [];
    while ($fila = $res->fetch_row()) {
        $provincias[] = $fila[0];
    }
    return $provincias;
}

/**
 * Devuelve los usuarios que cumplen los filtros, ordenados.
 *
 * @param array $filtros ["nick" => texto, "provincia" => texto, "borrado" => "" | "0" | "1"] (nick y provincia buscan por trozo)
 * @param string $orden Una clave de CAMPOS_ORDEN (si no lo es se usa nick)
 * @param string $sentido "asc" o "desc"
 */
function listarUsuarios(mysqli $bd, array $filtros, string $orden, string $sentido): array
{
    if (!array_key_exists($orden, CAMPOS_ORDEN)) {
        $orden = "nick";
    }
    $sentido = ($sentido === "desc") ? "DESC" : "ASC";

    $where = [];
    $tipos = "";
    $params = [];

    if ($filtros["nick"] !== "") {
        // addcslashes evita que un % o _ escrito por el usuario actúe como comodín
        $where[] = "nick LIKE ?";
        $tipos .= "s";
        $params[] = "%" . addcslashes($filtros["nick"], "%_\\") . "%";
    }
    if ($filtros["provincia"] !== "") {
        $where[] = "provincia LIKE ?";
        $tipos .= "s";
        $params[] = "%" . addcslashes($filtros["provincia"], "%_\\") . "%";
    }
    if ($filtros["borrado"] !== "") {
        $where[] = "borrado = ?";
        $tipos .= "i";
        $params[] = (int)$filtros["borrado"];
    }

    $sql = "SELECT cod_usuario, nick, nombre, nif, direccion, poblacion, provincia, cp,
                   fecha_nacimiento, borrado, foto
            FROM usuarios";
    if ($where) {
        $sql .= " WHERE " . implode(" AND ", $where);
    }
    // $orden y $sentido ya están validados contra una lista cerrada
    $sql .= " ORDER BY $orden $sentido, nick ASC";

    $st = $bd->prepare($sql);
    if ($params) {
        $st->bind_param($tipos, ...$params);
    }
    $st->execute();
    $filas = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    $st->close();

    return $filas;
}

/**
 * Inserta un usuario nuevo (el cod_usuario lo genera la BD).
 *
 * @param array $v Valores ya validados (la fecha en formato dd/mm/aaaa)
 * @return int El cod_usuario generado
 */
function insertarUsuario(mysqli $bd, array $v): int
{
    $st = $bd->prepare("INSERT INTO usuarios (nick, nombre, nif, direccion, poblacion, provincia, cp, fecha_nacimiento, foto)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $fecha = fechaFormularioABD($v["fecha_nacimiento"]);
    $st->bind_param(
        "sssssssss",
        $v["nick"],
        $v["nombre"],
        $v["nif"],
        $v["direccion"],
        $v["poblacion"],
        $v["provincia"],
        $v["cp"],
        $fecha,
        $v["foto"]
    );
    $st->execute();
    $cod = $bd->insert_id;
    $st->close();

    return $cod;
}

/**
 * Modifica los datos de un usuario. El nick NO se toca: no se puede cambiar.
 *
 * @param array $v Valores ya validados (la fecha en formato dd/mm/aaaa)
 */
function actualizarUsuario(mysqli $bd, int $cod, array $v): void
{
    $st = $bd->prepare("UPDATE usuarios
                        SET nombre = ?, nif = ?, direccion = ?, poblacion = ?, provincia = ?,
                            cp = ?, fecha_nacimiento = ?, foto = ?
                        WHERE cod_usuario = ?");
    $fecha = fechaFormularioABD($v["fecha_nacimiento"]);
    $st->bind_param(
        "ssssssssi",
        $v["nombre"],
        $v["nif"],
        $v["direccion"],
        $v["poblacion"],
        $v["provincia"],
        $v["cp"],
        $fecha,
        $v["foto"],
        $cod
    );
    $st->execute();
    $st->close();
}

/**
 * Borrado LÓGICO: pone el campo borrado a true. Nunca se borra la fila.
 */
function borrarLogicoUsuario(mysqli $bd, int $cod): void
{
    $st = $bd->prepare("UPDATE usuarios SET borrado = 1 WHERE cod_usuario = ?");
    $st->bind_param("i", $cod);
    $st->execute();
    $st->close();
}

// ---------------------------------------------------------------
// Valores del formulario y validación
// ---------------------------------------------------------------

/**
 * Valores iniciales de un formulario de usuario nuevo
 */
function valoresVacios(): array
{
    return [
        "nick" => "",
        "nombre" => "",
        "nif" => "",
        "direccion" => "",
        "poblacion" => "",
        "provincia" => "",
        "cp" => "",
        "fecha_nacimiento" => "",
        "foto" => "",
        "role" => "",
        "contrasenia" => "",
        "contrasenia2" => "",
    ];
}

/**
 * Pasa una fila de la tabla usuarios a los valores del formulario
 * (la fecha se muestra como dd/mm/aaaa).
 */
function valoresDeUsuario(array $u): array
{
    return [
        "nick" => $u["nick"],
        "nombre" => $u["nombre"],
        "nif" => $u["nif"],
        "direccion" => $u["direccion"],
        "poblacion" => $u["poblacion"],
        "provincia" => $u["provincia"],
        "cp" => $u["cp"],
        "fecha_nacimiento" => fechaBDAFormulario($u["fecha_nacimiento"]),
        "foto" => $u["foto"],
        "borrado" => (bool)$u["borrado"],
    ];
}

/**
 * Añade a los valores del formulario el role que tiene el usuario en la ACL:
 * "role" (código) y "role_nombre" (nombre, para mostrarlo en modo ver).
 * Solo se consulta a la ACL con los métodos de ACLBD.
 */
function completarRole(array &$valores, ACLBD $acl): void
{
    $valores["role"] = "";
    $valores["role_nombre"] = "";

    $codAcl = $acl->getCodUsuario($valores["nick"]);
    if ($codAcl === false) {
        return;
    }
    $codRole = $acl->getUsuarioRole($codAcl);
    if ($codRole === false) {
        return;
    }
    $valores["role"] = (string)$codRole;
    $valores["role_nombre"] = $acl->dameRoles()[$codRole] ?? "";
}

/**
 * Recoge de $_POST los campos del formulario de usuario
 */
function recogerValoresPost(): array
{
    return [
        "nick" => textoPost("nick"),
        "nombre" => textoPost("nombre"),
        "nif" => textoPost("nif"),
        "direccion" => textoPost("direccion"),
        "poblacion" => textoPost("poblacion"),
        "provincia" => textoPost("provincia"),
        "cp" => textoPost("cp"),
        "fecha_nacimiento" => textoPost("fecha_nacimiento"),
        "foto" => "",
        "role" => textoPost("role"),
        "contrasenia" => rawPost("contrasenia"),
        "contrasenia2" => rawPost("contrasenia2"),
    ];
}

/**
 * Convierte una fecha de la BD (aaaa-mm-dd) a dd/mm/aaaa
 */
function fechaBDAFormulario(string $fecha): string
{
    $d = DateTime::createFromFormat("!Y-m-d", $fecha);
    return $d ? $d->format("d/m/Y") : "";
}

/**
 * Convierte una fecha ya validada (dd/mm/aaaa) al formato de la BD (aaaa-mm-dd)
 */
function fechaFormularioABD(string $fecha): string
{
    $d = DateTime::createFromFormat("!d/m/Y", $fecha);
    return $d ? $d->format("Y-m-d") : "";
}

/**
 * Valida un NIF (8 números + letra) o un NIE (X, Y o Z + 7 números + letra),
 * comprobando también que la letra es la que corresponde.
 *
 * @param string $nif Ya en mayúsculas
 */
function validaNif(string $nif): bool
{
    $letras = "TRWAGMYFPDXBNJZSQVHLCKE";

    if (preg_match('/^[0-9]{8}[A-Z]$/', $nif)) {
        return $nif[8] === $letras[intval(substr($nif, 0, 8)) % 23];
    }
    if (preg_match('/^[XYZ][0-9]{7}[A-Z]$/', $nif)) {
        $numero = str_replace(["X", "Y", "Z"], ["0", "1", "2"], substr($nif, 0, 8));
        return $nif[8] === $letras[intval($numero) % 23];
    }
    return false;
}

/**
 * Valida los datos de un usuario. Rellena $errores (campo => mensaje).
 *
 * Las funciones de Validacion.php sustituyen la variable por el valor por defecto
 * cuando fallan; por eso se les pasa siempre una COPIA, para no perder lo que el
 * usuario escribió y poder volver a mostrárselo en el formulario.
 *
 * @param array $v Valores del formulario (se normalizan: minúsculas, mayúsculas, CP, fecha)
 * @param array $errores Se rellena con los errores encontrados
 * @param bool $esNuevo En modificar el nick no se valida: no se puede cambiar
 */
function validarUsuario(array &$v, array &$errores, mysqli $bd, bool $esNuevo): void
{
    // Nick: solo en usuario nuevo
    if ($esNuevo) {
        $v["nick"] = mb_strtolower($v["nick"]);
        $copia = $v["nick"];
        if ($copia === "") {
            $errores["nick"] = "El Nick es obligatorio";
        } elseif (!validaExpresion($copia, '/^[a-z0-9_]{3,50}$/', "")) {
            $errores["nick"] = "El Nick debe tener de 3 a 50 caracteres: letras sin tilde, números o _";
        } elseif (existeNick($bd, $v["nick"])) {
            $errores["nick"] = "Ya existe un usuario con ese Nick";
        }
    }

    // Nombre (obligatorio, máximo 50)
    $copia = $v["nombre"];
    if ($copia === "") {
        $errores["nombre"] = "El nombre es obligatorio";
    } elseif (!validaCadena($copia, 50, "")) {
        $errores["nombre"] = "El nombre no puede superar los 50 caracteres";
    }

    // NIF (opcional; si se escribe tiene que ser válido)
    $v["nif"] = mb_strtoupper($v["nif"]);
    if ($v["nif"] !== "" && !validaNif($v["nif"])) {
        $errores["nif"] = "El NIF/NIE no es válido (por ejemplo 12345678Z)";
    }

    // Dirección (obligatoria, máximo 50)
    $copia = $v["direccion"];
    if ($copia === "") {
        $errores["direccion"] = "La dirección es obligatoria";
    } elseif (!validaCadena($copia, 50, "")) {
        $errores["direccion"] = "La dirección no puede superar los 50 caracteres";
    }

    // Población y provincia (opcionales, máximo 30)
    $copia = $v["poblacion"];
    if (!validaCadena($copia, 30, "")) {
        $errores["poblacion"] = "La población no puede superar los 30 caracteres";
    }
    $copia = $v["provincia"];
    if (!validaCadena($copia, 30, "")) {
        $errores["provincia"] = "La provincia no puede superar los 30 caracteres";
    }

    // CP: si no se indica queda el valor por defecto 00000
    if ($v["cp"] === "") {
        $v["cp"] = "00000";
    } else {
        $copia = $v["cp"];
        if (!validaExpresion($copia, '/^[0-9]{5}$/', "")) {
            $errores["cp"] = "El código postal debe tener 5 números";
        }
    }

    // Fecha de nacimiento (dd/mm/aaaa, existente y no posterior a hoy)
    $copia = $v["fecha_nacimiento"];
    if ($copia === "") {
        $errores["fecha_nacimiento"] = "La fecha de nacimiento es obligatoria";
    } elseif (!validaFecha($copia, "")) {
        $errores["fecha_nacimiento"] = "Fecha no válida: formato dd/mm/aaaa, que exista y que no sea posterior a hoy";
    } else {
        // validaFecha devuelve la fecha ya saneada (2 cifras en día y mes)
        $v["fecha_nacimiento"] = $copia;
        if (DateTime::createFromFormat("!d/m/Y", $copia) < new DateTime("1900-01-01")) {
            $errores["fecha_nacimiento"] = "La fecha no puede ser anterior a 1900";
        }
    }
}

/**
 * Valida una contraseña y su confirmación.
 *
 * @param bool $obligatoria false en modificar: en blanco significa "no cambiar"
 * @return string Mensaje de error, o "" si es correcta
 */
function validarContrasenia(string $contrasenia, string $confirmacion, bool $obligatoria = true): string
{
    if ($contrasenia === "") {
        if ($obligatoria) {
            return "La contraseña es obligatoria";
        }
        // En modificar: en blanco = no se cambia (pero no puede haber solo confirmación)
        return ($confirmacion === "") ? "" : "La contraseña y su confirmación no coinciden";
    }
    if (mb_strlen($contrasenia) < 4 || mb_strlen($contrasenia) > 50) {
        return "La contraseña debe tener entre 4 y 50 caracteres";
    }
    if ($contrasenia !== $confirmacion) {
        return "La contraseña y su confirmación no coinciden";
    }
    return "";
}

/**
 * Validaciones que dependen de la ACL: el Nick no puede existir ya en la ACL (solo en nuevo),
 * la contraseña y que el role elegido exista.
 * Rellena $errores (campo => mensaje). Solo usa métodos de ACLBD.
 */
function validarDatosAcl(array &$v, array &$errores, ACLBD $acl, bool $esNuevo): void
{
    if ($esNuevo) {
        if (!isset($errores["nick"]) && $acl->existeUsuario($v["nick"])) {
            $errores["nick"] = "Ya existe un usuario con ese Nick en la ACL";
        }

    }

    // Contraseña: obligatoria en nuevo; en modificar solo se valida si se escribe algo
    $error = validarContrasenia($v["contrasenia"], $v["contrasenia2"], $esNuevo);
    if ($error !== "") {
        $errores["contrasenia"] = $error;
    }

    $role = filter_var($v["role"], FILTER_VALIDATE_INT);
    if ($role === false || !$acl->existeRole($role)) {
        $errores["role"] = "Elige un rol válido";
    }
}

// ---------------------------------------------------------------
// Foto
// ---------------------------------------------------------------

/**
 * True si en el formulario se ha elegido un fichero de foto
 *
 * @param array $f Lo que hay en $_FILES["foto"] (o un array vacío)
 */
function haySubidaFoto(array $f): bool
{
    return isset($f["error"]) && !is_array($f["error"]) && $f["error"] !== UPLOAD_ERR_NO_FILE;
}

/**
 * Valida la foto subida. La foto es opcional: si no se ha elegido nada no hay error.
 * El tipo se comprueba mirando el contenido real del fichero, no el nombre ni
 * el tipo que dice el navegador.
 *
 * @return string Mensaje de error, o "" si todo es correcto (o no hay foto)
 */
function validaFoto(array $f): string
{
    if (!haySubidaFoto($f)) {
        return is_array($f["error"] ?? null) ? "Foto no válida" : "";
    }
    if ($f["error"] === UPLOAD_ERR_INI_SIZE || $f["error"] === UPLOAD_ERR_FORM_SIZE) {
        return "La foto es demasiado grande (máximo 2 MB)";
    }
    if ($f["error"] !== UPLOAD_ERR_OK || !is_uploaded_file($f["tmp_name"])) {
        return "No se ha podido subir la foto";
    }
    if ($f["size"] > TAM_MAX_FOTO) {
        return "La foto es demasiado grande (máximo 2 MB)";
    }
    $info = @getimagesize($f["tmp_name"]);
    if ($info === false || !isset(TIPOS_FOTO[$info["mime"]])) {
        return "La foto debe ser una imagen JPG, PNG, GIF o WEBP";
    }
    return "";
}

/**
 * Guarda la foto subida (ya validada) en /imagenes/fotos con un nombre aleatorio
 * de 20 caracteres (más la extensión).
 *
 * @return string|false Nombre del fichero guardado (es lo que va al campo foto) o false si falla
 */
function guardarFoto(array $f): string|false
{
    $info = getimagesize($f["tmp_name"]);
    $extension = TIPOS_FOTO[$info["mime"]];

    $carpeta = RUTABASE . URL_FOTOS;
    if (!is_dir($carpeta) && !mkdir($carpeta, 0775, true)) {
        return false;
    }

    // 10 bytes aleatorios = 20 caracteres hexadecimales. Se repite si el nombre ya existe
    do {
        $nombre = bin2hex(random_bytes(10)) . "." . $extension;
    } while (file_exists($carpeta . $nombre));

    if (!move_uploaded_file($f["tmp_name"], $carpeta . $nombre)) {
        return false;
    }
    return $nombre;
}

/**
 * Borra del disco una foto de usuario (si hay nombre y existe).
 * basename evita que un nombre raro pueda salirse de la carpeta de fotos.
 */
function borrarFicheroFoto(string $foto): void
{
    $nombre = basename($foto);
    if ($nombre !== "" && is_file(RUTABASE . URL_FOTOS . $nombre)) {
        unlink(RUTABASE . URL_FOTOS . $nombre);
    }
}

/**
 * URL de la foto de un usuario. Si no tiene foto (o el fichero no existe)
 * se devuelve la foto por defecto.
 */
function urlFoto(string $foto): string
{
    $nombre = basename($foto);
    if ($nombre === "" || !is_file(RUTABASE . URL_FOTOS . $nombre)) {
        $nombre = FOTO_DEFECTO;
    }
    return URL_FOTOS . rawurlencode($nombre);
}

// ---------------------------------------------------------------
// Vistas comunes
// ---------------------------------------------------------------

/**
 * Estilos propios de las páginas de usuarios (se imprimen en el head)
 */
function estiloUsuarios(): string
{
    return "<style>
        label { display: inline-block; min-width: 150px; }
        .contenedorTabla { overflow-x: auto; }
        .contenedorTabla .tabla { font-size: 0.8em; }
        .contenedorTabla .tabla th, .contenedorTabla .tabla td { padding: 3px 6px; text-align: left; }
        .enlaces { margin: 10px 0; }
        .enlaces .boton { padding: 3px 8px; margin-right: 6px; display: inline-block; }
        .boton img, .tabla img.icono { vertical-align: middle; border: 0; }
        fieldset { margin-bottom: 10px; }
    </style>";
}

/**
 * Pinta un input de texto con su etiqueta y el mensaje de error del campo (si lo hay)
 */
function campoTexto(string $etiqueta, string $nombre, array $v, array $errores, bool $soloLectura, int $maxlength, string $ayuda = "", string $nota = ""): string
{
    $valor = htmlspecialchars((string)($v[$nombre] ?? ""));
    $readonly = $soloLectura ? " readonly" : "";

    $html = "<label for=\"$nombre\">$etiqueta</label>";
    $html .= "<input type=\"text\" name=\"$nombre\" id=\"$nombre\" value=\"$valor\" maxlength=\"$maxlength\" class=\"for_texto\" placeholder=\"" . htmlspecialchars($ayuda) . "\"$readonly>";
    if ($nota !== "") {
        $html .= " " . htmlspecialchars($nota);
    }
    if (isset($errores[$nombre])) {
        $html .= " <span class=\"error\">" . htmlspecialchars($errores[$nombre]) . "</span>";
    }
    return $html . "<br>\n";
}

/**
 * Pinta un input de contraseña con su etiqueta y el error del campo (si lo hay).
 * Nunca se vuelve a mostrar la contraseña escrita.
 */
function campoContrasenia(string $etiqueta, string $nombre, array $errores, string $nota = ""): string
{
    $html = "<label for=\"$nombre\">$etiqueta</label>";
    $html .= "<input type=\"password\" name=\"$nombre\" id=\"$nombre\" maxlength=\"50\" class=\"for_texto\" autocomplete=\"new-password\">";
    if ($nota !== "") {
        $html .= " " . htmlspecialchars($nota);
    }
    if (isset($errores[$nombre])) {
        $html .= " <span class=\"error\">" . htmlspecialchars($errores[$nombre]) . "</span>";
    }
    return $html . "<br>\n";
}

/**
 * Pinta el select de roles de la ACL con su etiqueta y el error del campo (si lo hay)
 *
 * @param array $roles cod_role => nombre (lo da $acl->dameRoles())
 */
function campoRole(array $v, array $errores, array $roles): string
{
    $actual = (string)($v["role"] ?? "");

    $html = "<label for=\"role\">Rol</label>";
    $html .= "<select name=\"role\" id=\"role\">";
    $html .= "<option value=\"\">-- Elige un rol --</option>";
    foreach ($roles as $cod => $nombre) {
        $sel = ((string)$cod === $actual) ? " selected" : "";
        $html .= "<option value=\"$cod\"$sel>" . htmlspecialchars($nombre) . "</option>";
    }
    $html .= "</select>";
    if (isset($errores["role"])) {
        $html .= " <span class=\"error\">" . htmlspecialchars($errores["role"]) . "</span>";
    }
    return $html . "<br>\n";
}

/**
 * Pinta los campos de un usuario. Se usa en nuevo, ver, modificar y borrar.
 *
 * @param string $modo "nuevo" (todo editable), "modificar" (el nick no se puede cambiar)
 *                     o "ver" (todo de solo lectura, también se muestra si está borrado)
 * @param array $roles Roles de la ACL (cod => nombre) para el select (en nuevo y modificar)
 */
function camposUsuario(array $v, array $errores, string $modo, array $roles = []): string
{
    $ver = ($modo === "ver");
    $nickBloqueado = ($modo !== "nuevo");

    $html = "";
    if (isset($errores["general"])) {
        $html .= "<p class=\"error\">" . htmlspecialchars($errores["general"]) . "</p>\n";
    }

    $html .= campoTexto("Nick", "nick", $v, $errores, $nickBloqueado, 50, "");
    $html .= campoTexto("Nombre", "nombre", $v, $errores, $ver, 50);

    // Contraseña: la pide nuevo y la ofrece modificar (en blanco = no se cambia)
    if ($modo === "nuevo") {
        $html .= campoContrasenia("Contraseña", "contrasenia", $errores);
        $html .= campoContrasenia("Repetir contraseña", "contrasenia2", $errores);
    } elseif ($modo === "modificar") {
        $html .= campoContrasenia("Contraseña", "contrasenia", $errores, "(En blanco si no se quiere cambiar)");
        $html .= campoContrasenia("Repetir contraseña", "contrasenia2", $errores);
    }

    $html .= campoTexto("NIF", "nif", $v, $errores, $ver, 10, "12345678Z");
    $html .= campoTexto("Dirección", "direccion", $v, $errores, $ver, 50);
    $html .= campoTexto("Población", "poblacion", $v, $errores, $ver, 30);
    $html .= campoTexto("Provincia", "provincia", $v, $errores, $ver, 30);
    $html .= campoTexto("Código postal", "cp", $v, $errores, $ver, 5, "00000");
    $html .= campoTexto("Fecha nacimiento", "fecha_nacimiento", $v, $errores, $ver, 10, "dd/mm/aaaa", $ver ? "" : "(formato dd/mm/aaaa)");

    // Role (ACL): select en nuevo y modificar, texto de solo lectura en ver
    if ($ver) {
        $html .= "<label>Rol</label>";
        $html .= "<input type=\"text\" value=\"" . htmlspecialchars((string)($v["role_nombre"] ?? "")) . "\" class=\"for_texto\" readonly><br>\n";

        $html .= "<label>Borrado</label>";
        $html .= "<input type=\"text\" value=\"" . (($v["borrado"] ?? false) ? "Sí" : "No") . "\" class=\"for_texto\" readonly><br>\n";
    } else {
        $html .= campoRole($v, $errores, $roles);
    }

    // Foto actual (o la de por defecto)
    $html .= "<br><label>Foto</label><br>\n";
    $html .= "<img src=\"" . htmlspecialchars(urlFoto((string)($v["foto"] ?? ""))) . "\" alt=\"Foto del usuario\" width=\"90\"><br>\n";

    if (!$ver) {
        $html .= "<input type=\"file\" name=\"foto\" id=\"foto\" accept=\"image/jpeg,image/png,image/gif,image/webp\">";
        $html .= "<small> " . ($modo === "nuevo" ? "(opcional)" : "(si no eliges una nueva se mantiene la actual)") . "</small>";
        if (isset($errores["foto"])) {
            $html .= " <span class=\"error\">" . htmlspecialchars($errores["foto"]) . "</span>";
        }
        $html .= "<br>\n";
    }

    return $html;
}
