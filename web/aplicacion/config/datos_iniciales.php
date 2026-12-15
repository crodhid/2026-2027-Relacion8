<?php

/**
 * /aplicacion/config/datos_iniciales.php
 *
 * Crea los roles y usuarios por defecto, tanto en la ACL (solo con métodos de ACLBD)
 * como en la tabla propia "usuarios", enlazadas por el Nick.
 *
 * - cabecera.php lo llama automáticamente la primera vez (cuando la ACL está vacía).
 * - También se puede lanzar a mano desde la consola:
 *     docker compose -f docker-compose-bd.yml exec php php /var/www/html/aplicacion/config/datos_iniciales.php
 *
 * Es idempotente: lo que ya existe se salta.
 */

/**
 * @param ACLBD  $acl Objeto de acceso a la ACL
 * @param mysqli $bd  Conexión para la tabla usuarios
 * @return array Mensajes de lo que se ha hecho
 */
function crearDatosIniciales(ACLBD $acl, mysqli $bd): array
{
    $log = [];

    try {
        // ---- Roles (permiso 1: general, 2: ver tablas administración, 3: editarlas) ----
        $roles = [
            "normales"        => [1 => true],
            "consultores"     => [1 => true, 2 => true],
            "administradores" => [1 => true, 2 => true, 3 => true],
        ];
        foreach ($roles as $nombre => $permisos) {
            if ($acl->getCodRole($nombre) === false) {
                $log[] = "Role '$nombre': " . ($acl->anadirRole($nombre, $permisos) ? "creado" : "ERROR");
            }
        }

        // ---- Usuarios (ACL + tabla usuarios) ----
        $usuarios = [
            ["alumno",   "Es usuario alumno",   "alum",     "normales",
             "11111111H", "Calle Alumno 1",   "Madrid", "Madrid", "28001", "2005-01-15"],
            ["consulta", "Usuario de consulta", "consulta", "consultores",
             "22222222J", "Calle Consulta 2", "Getafe", "Madrid", "28901", "1995-06-20"],
            ["profesor", "Es usuario profesor", "profe",    "administradores",
             "33333333P", "Calle Profesor 3", "Alcalá de Henares", "Madrid", "28801", "1980-03-10"],
            ["cristian", "Cristian Rodríguez",  "cristian", "administradores",
             "44444444A", "Calle Cristian 4", "Madrid", "Madrid", "28002", "2000-09-05"],
        ];

        $stExiste = $bd->prepare("SELECT 1 FROM usuarios WHERE nick = ?");
        $stInserta = $bd->prepare("INSERT INTO usuarios
                (nick, nombre, nif, direccion, poblacion, provincia, cp, fecha_nacimiento, foto)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

        foreach ($usuarios as [$nick, $nombre, $contrasena, $role, $nif, $direccion, $poblacion, $provincia, $cp, $fecha]) {
            // En la ACL
            if (!$acl->existeUsuario($nick)) {
                $codRole = $acl->getCodRole($role);
                $ok = $codRole !== false && $acl->anadirUsuario($nombre, $nick, $contrasena, $codRole);
                $log[] = "ACL '$nick': " . ($ok ? "creado" : "ERROR");
            }

            // En la tabla usuarios
            $stExiste->bind_param("s", $nick);
            $stExiste->execute();
            if ($stExiste->get_result()->num_rows === 0) {
                $foto = "";   // vacío = foto por defecto (defecto.svg)
                $stInserta->bind_param("sssssssss", $nick, $nombre, $nif, $direccion, $poblacion, $provincia, $cp, $fecha, $foto);
                $stInserta->execute();
                $log[] = "BD  '$nick': creado";
            }
        }
        $stExiste->close();
        $stInserta->close();
    } catch (Throwable $e) {
        // Si faltan las tablas no se rompe la web: se avisa en el log del servidor
        error_log("datos_iniciales.php: " . $e->getMessage());
        $log[] = "ERROR: " . $e->getMessage();
    }

    return $log;
}

// ---- Ejecución directa desde consola ----
if (PHP_SAPI === "cli" && isset($argv[0]) && realpath($argv[0]) === __FILE__) {
    $raiz = dirname(__FILE__, 3);
    require_once($raiz . "/scripts/clases/ACLBase.php");
    require_once($raiz . "/aplicacion/clases/ACLBD.php");
    require_once($raiz . "/aplicacion/config/acceso_bd.php");

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $bd = new mysqli($servidor, $usuario, $contrasenia, $baseDatos);
    $bd->set_charset("utf8mb4");
    $acl = new ACLBD($servidor, $usuario, $contrasenia, $baseDatos);

    $log = crearDatosIniciales($acl, $bd);
    echo $log ? implode("\n", $log) . "\n" : "Todo estaba ya creado.\n";
}
