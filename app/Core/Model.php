<?php

namespace App\Core;

/**
 * Classe base para todos os models da aplicação.
 *
 * Centraliza a criação da conexão para que os models concretos foquem apenas
 * nas consultas e regras de persistência do seu domínio.
 */
abstract class Model
{
    protected Database $database;

    /**
     * Instancia a camada de banco usada pelos models derivados.
     */
    public function __construct()
    {
        $this->database = new Database();
    }
}
