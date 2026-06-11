ALTER TABLE ordens_servico
    ADD INDEX idx_ordens_cliente_data (cliente_id, data_abertura, id),
    ADD INDEX idx_ordens_tecnico_data (tecnico_id, data_abertura, id),
    ADD INDEX idx_ordens_categoria_data (categoria_id, data_abertura, id),
    ADD INDEX idx_ordens_status_data (status, data_abertura, id),
    ADD INDEX idx_ordens_prioridade_data (prioridade, data_abertura, id),
    ADD INDEX idx_ordens_data_abertura (data_abertura, id);

ALTER TABLE comentarios_ordem
    ADD INDEX idx_comentarios_ordem_data (ordem_servico_id, created_at, id),
    ADD INDEX idx_comentarios_ordem_usuario (usuario_id, id);

ALTER TABLE comentarios_ordem_historico
    ADD INDEX idx_comentarios_historico_ordem_data (ordem_servico_id, created_at, id),
    ADD INDEX idx_comentarios_historico_comentario_data (comentario_ordem_id, created_at, id),
    ADD INDEX idx_comentarios_historico_usuario_data (usuario_id, created_at, id),
    ADD INDEX idx_comentarios_historico_acao_data (acao, created_at, id);
