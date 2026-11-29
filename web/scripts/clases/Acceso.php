<?php

/**
 * Guarda la información del usuario registrado en la aplicación.
 * Es independiente de la ACL: la ACL valida y Acceso recuerda (en sesión).
 */
class Acceso
{
    private const CLAVE_SESION = "acceso";
    private const NUM_PERMISOS = 10;

    private bool $_validado = false;
    private string $_nick = "";
    private string $_nombre = "";
    private array $_permisos = [];

    // Sobrecarga dinámica de propiedades deshabilitada
    public function __set(string $nombre, mixed $valor): void
    {
        throw new Error("No se puede crear la propiedad '$nombre' en " . static::class);
    }

    /**
     * Recoge de la sesión los valores guardados y los asigna a las propiedades
     */
    public function __construct()
    {
        $this->_permisos = $this->permisosVacios();

        $datos = $_SESSION[self::CLAVE_SESION] ?? null;

        if (is_array($datos) && ($datos["validado"] ?? false) === true) {
            $this->_validado = true;
            $this->_nick = (string)($datos["nick"] ?? "");
            $this->_nombre = (string)($datos["nombre"] ?? "");
            $this->_permisos = $this->normalizarPermisos($datos["permisos"] ?? []);
        }
    }

    /**
     * Array indexado de 1 a 10 con todos los permisos a false
     */
    private function permisosVacios(): array
    {
        return array_fill(1, self::NUM_PERMISOS, false);
    }

    /**
     * Devuelve siempre un array indexado de 1 a 10 con true/false
     */
    private function normalizarPermisos(array $permisos): array
    {
        $resultado = $this->permisosVacios();
        for ($i = 1; $i <= self::NUM_PERMISOS; $i++) {
            $resultado[$i] = (bool)($permisos[$i] ?? false);
        }
        return $resultado;
    }

    /**
     * Registra un usuario en la aplicación: guarda sus datos en las
     * propiedades y en la sesión.
     *
     * @param string $nick Nick del usuario
     * @param string $nombre Nombre del usuario
     * @param array $permisos Permisos del usuario (1 a 10 => true/false)
     * @return bool True si se ha podido registrar
     */
    public function registrarUsuario(string $nick, string $nombre, array $permisos): bool
    {
        if (trim($nick) === "") {
            return false;
        }

        $this->_validado = true;
        $this->_nick = $nick;
        $this->_nombre = $nombre;
        $this->_permisos = $this->normalizarPermisos($permisos);

        $_SESSION[self::CLAVE_SESION] = [
            "validado" => $this->_validado,
            "nick"     => $this->_nick,
            "nombre"   => $this->_nombre,
            "permisos" => $this->_permisos,
        ];

        return true;
    }

    /**
     * Hace que no haya ningún usuario registrado.
     * Solo se borra lo de Acceso: la sesión se mantiene, porque puede
     * haber otros elementos guardados en ella (como los textos).
     */
    public function quitarRegistroUsuario(): bool
    {
        $this->_validado = false;
        $this->_nick = "";
        $this->_nombre = "";
        $this->_permisos = $this->permisosVacios();

        unset($_SESSION[self::CLAVE_SESION]);

        return true;
    }

    /**
     * True si hay un usuario validado
     */
    public function hayUsuario(): bool
    {
        return $this->_validado;
    }

    /**
     * True si hay usuario validado y tiene el permiso $numero
     */
    public function puedePermiso($numero): bool
    {
        if (!$this->_validado) {
            return false;
        }
        return $this->_permisos[(int)$numero] ?? false;
    }

    /**
     * Nick del usuario registrado ("" si no hay)
     */
    public function getNick(): string
    {
        return $this->_nick;
    }

    /**
     * Nombre del usuario registrado ("" si no hay)
     */
    public function getNombre(): string
    {
        return $this->_nombre;
    }
}