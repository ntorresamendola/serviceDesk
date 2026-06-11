ALTER TABLE categorias
    ADD UNIQUE KEY unique_categorias_nome (nome);

ALTER TABLE clientes
    ADD UNIQUE KEY unique_clientes_documento (documento),
    ADD UNIQUE KEY unique_clientes_email (email);
