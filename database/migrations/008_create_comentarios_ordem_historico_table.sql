CREATE TABLE comentarios_ordem_historico (
    id INT AUTO_INCREMENT PRIMARY KEY,
    comentario_ordem_id INT NULL,
    ordem_servico_id INT NOT NULL,
    acao ENUM('criado', 'editado', 'excluido') NOT NULL,
    usuario_id INT NOT NULL,
    usuario_nome VARCHAR(120) NOT NULL,
    autor_original_id INT NOT NULL,
    autor_original_nome VARCHAR(120) NOT NULL,
    comentario_anterior TEXT NULL,
    comentario_novo TEXT NULL,
    visibilidade_anterior ENUM('publica', 'interna') NULL,
    visibilidade_nova ENUM('publica', 'interna') NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ordem_servico_id) REFERENCES ordens_servico(id) ON DELETE CASCADE,
    FOREIGN KEY (comentario_ordem_id) REFERENCES comentarios_ordem(id) ON DELETE SET NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE RESTRICT,
    FOREIGN KEY (autor_original_id) REFERENCES usuarios(id) ON DELETE RESTRICT
);
