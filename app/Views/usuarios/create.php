<?php ob_start(); ?>
<?php // Formulário de cadastro de usuário com perfil e vínculo opcional. ?>
<?php
// Identifica o perfil atualmente selecionado para decidir se o campo de
// cliente vinculado deve aparecer já na primeira renderização da tela.
$perfilSelecionado = null;
foreach ($perfis ?? [] as $perfilItem) {
    if ((int) ($old['perfil_id'] ?? 0) === (int) $perfilItem['id']) {
        $perfilSelecionado = $perfilItem['nome'];
        break;
    }
}
$exibeCliente = $perfilSelecionado === 'cliente';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Novo usuário</h1>
        <p class="text-muted mb-0">Cadastre administradores, técnicos ou clientes com acesso ao sistema.</p>
    </div>
    <a class="btn btn-outline-secondary" href="<?= url('/usuarios'); ?>">Voltar</a>
</div>

<?php if (($errors ?? []) !== []): ?>
    <div class="alert alert-danger">
        <strong>Revise os dados informados.</strong>
        <ul class="mb-0 mt-2">
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card dashboard-panel">
    <div class="card-body">
        <form action="<?= url('/usuarios'); ?>" method="post">
            <?= csrf_field(); ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="nome">Nome</label>
                    <input class="form-control" id="nome" name="nome" type="text" value="<?= htmlspecialchars($old['nome'] ?? ''); ?>" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="email">E-mail</label>
                    <input class="form-control" id="email" name="email" type="email" value="<?= htmlspecialchars($old['email'] ?? ''); ?>" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="perfil_id">Perfil</label>
                    <select class="form-select" id="perfil_id" name="perfil_id" required>
                        <option value="">Selecione</option>
                        <?php foreach ($perfis ?? [] as $perfil): ?>
                            <?php
                            $perfilLabel = match ($perfil['nome']) {
                                'administrador' => 'Administrador',
                                'tecnico' => 'Técnico',
                                'cliente' => 'Cliente',
                                default => ucfirst($perfil['nome']),
                            };
                            ?>
                            <option value="<?= (int) $perfil['id']; ?>" data-perfil-nome="<?= htmlspecialchars($perfil['nome']); ?>" <?= (int) ($old['perfil_id'] ?? 0) === (int) $perfil['id'] ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($perfilLabel); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4 <?= $exibeCliente ? '' : 'd-none'; ?>" id="cliente-vinculo-wrapper">
                    <label class="form-label" for="cliente_id">Cliente vinculado</label>
                    <select class="form-select" id="cliente_id" name="cliente_id">
                        <option value="">Nenhum</option>
                        <?php foreach ($clientes ?? [] as $cliente): ?>
                            <option value="<?= (int) $cliente['id']; ?>" <?= (int) ($old['cliente_id'] ?? 0) === (int) $cliente['id'] ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($cliente['nome']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">Obrigatório apenas para usuários com perfil Cliente.</div>
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="ativo">Status</label>
                    <select class="form-select" id="ativo" name="ativo">
                        <option value="1" <?= (int) ($old['ativo'] ?? 1) === 1 ? 'selected' : ''; ?>>Ativo</option>
                        <option value="0" <?= (int) ($old['ativo'] ?? 1) === 0 ? 'selected' : ''; ?>>Inativo</option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="senha">Senha</label>
                    <input class="form-control" id="senha" name="senha" type="password" required>
                    <div class="form-text">Use pelo menos 6 caracteres.</div>
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="senha_confirmacao">Confirmar senha</label>
                    <input class="form-control" id="senha_confirmacao" name="senha_confirmacao" type="password" required>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <a class="btn btn-outline-secondary" href="<?= url('/usuarios'); ?>">Cancelar</a>
                <button class="btn btn-primary" type="submit">Salvar usuário</button>
            </div>
        </form>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Mantém o campo de cliente sincronizado com o perfil selecionado sem
    // depender apenas do backend para a experiência visual do formulário.
    const perfilSelect = document.getElementById('perfil_id');
    const clienteWrapper = document.getElementById('cliente-vinculo-wrapper');
    const clienteSelect = document.getElementById('cliente_id');

    if (!perfilSelect || !clienteWrapper || !clienteSelect) {
        return;
    }

    const atualizarCliente = () => {
        const option = perfilSelect.options[perfilSelect.selectedIndex];
        const perfilNome = option ? option.dataset.perfilNome : '';
        const exigirCliente = perfilNome === 'cliente';

        clienteWrapper.classList.toggle('d-none', !exigirCliente);
        clienteSelect.required = exigirCliente;

        if (!exigirCliente) {
            clienteSelect.value = '';
        }
    };

    perfilSelect.addEventListener('change', atualizarCliente);
    atualizarCliente();
});
</script>
<?php $content = ob_get_clean(); ?>
<?php require dirname(__DIR__) . '/layouts/main.php'; ?>
