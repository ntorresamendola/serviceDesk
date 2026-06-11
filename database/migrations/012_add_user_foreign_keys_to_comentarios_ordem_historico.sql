ALTER TABLE comentarios_ordem_historico
    ADD CONSTRAINT fk_comentarios_historico_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE RESTRICT,
    ADD CONSTRAINT fk_comentarios_historico_autor_original
        FOREIGN KEY (autor_original_id) REFERENCES usuarios(id) ON DELETE RESTRICT;
