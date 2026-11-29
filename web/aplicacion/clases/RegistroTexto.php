<?php
class RegistroTexto
{
    private string $_cadena;
    private DateTime $_fechaYHora;

    public function __construct(string $cadena)
    {
        $this->_cadena = $cadena;
        $this->_fechaYHora = new DateTime();
    }

    /**
     * Devuelve mi fecha y hora
     *
     * @return string
     */
    public function getFechaYHora(): string
    {
        return $this->_fechaYHora->format("d/m/Y H:i");
    }

    /**
     * Me devuelve mi cadena
     *
     * @return string
     */
    public function getCadena(): string
    {
        return $this->_cadena;
    }

    /**
     * Desactivo la sobrecarga dinámica
     *
     * @param string $nombre
     * @param mixed $valor
     * @return void
     */
    public function __set(string $nombre, mixed $valor): void
    {
        throw new Error("No se puede crear la propiedad '$nombre' en " . static::class);
    }
}
