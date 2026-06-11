<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Models\Cliente;
use App\Models\ClienteUsuario;
use App\Models\Perfil;
use App\Models\Usuario;
use PDOException;

class UsuarioController extends Controller
{
    /**
     * Lista os usuários cadastrados para a área administrativa.
     */
    public function index(): void
    {
        $this->view('usuarios/index', [
            'usuarios' => (new Usuario())->all(),
        ]);
    }

    /**
     * Exibe o formulário de criação de usuário.
     */
    public function create(): void
    {
        $this->view('usuarios/create', $this->formData([
            'old' => [],
            'errors' => [],
        ]));
    }

    /**
     * Valida e persiste um novo usuário no banco.
     */
    public function store(): void
    {
        $old = $this->input();
        $senha = (string) Request::input('senha');
        $confirmacaoSenha = (string) Request::input('senha_confirmacao');
        $usuarioModel = new Usuario();
        $perfil = (new Perfil())->find($old['perfil_id']);
        $errors = $this->validate($old, $senha, $confirmacaoSenha, $perfil);
        // Normaliza o vínculo com cliente de acordo com a regra de negócio.
        // Só usuários do perfil Cliente mantêm esse relacionamento.
        $clienteId = $this->resolveClienteId($perfil, $old['cliente_id']);

        if ($usuarioModel->emailExists($old['email'])) {
            $errors[] = 'Este e-mail já está cadastrado.';
        }

        if ($errors !== []) {
            $this->view('usuarios/create', $this->formData([
                'old' => $old,
                'errors' => $errors,
            ]));
            return;
        }

        $passwordCost = (int) ($_ENV['PASSWORD_COST'] ?? 12);

        try {
            $usuarioId = $usuarioModel->create([
                'nome' => $old['nome'],
                'email' => $old['email'],
                'perfil_id' => $old['perfil_id'],
                'cliente_id' => $clienteId,
                'ativo' => $old['ativo'],
                'senha' => password_hash($senha, PASSWORD_BCRYPT, ['cost' => $passwordCost]),
            ]);
            $this->syncClienteUsuario($usuarioId, $perfil['nome'] ?? '', $clienteId);
        } catch (PDOException $exception) {
            $message = $this->databaseErrorMessage($exception, 'cadastrar o usuário', 'Não foi possível criar o usuário.');
            $this->view('usuarios/create', $this->formData([
                'old' => $old,
                'errors' => [$message],
            ]));
            return;
        }

        flash('success', 'Usuário criado com sucesso.');
        $this->redirect('/usuarios');
    }

    /**
     * Alterna o estado ativo/inativo do usuário.
     */
    public function toggleStatus(): void
    {
        $id = (int) Request::input('id');
        $usuarioModel = new Usuario();
        $usuario = $usuarioModel->find($id);

        if (!$usuario) {
            flash('error', 'Usuário não encontrado.');
            $this->redirect('/usuarios');
        }

        $usuarioLogado = Auth::user();

        if ((int) ($usuarioLogado['id'] ?? 0) === $id) {
            flash('error', 'Você não pode desativar o próprio usuário logado.');
            $this->redirect('/usuarios');
        }

        $novoStatus = !(bool) $usuario['ativo'];
        $usuarioModel->updateStatus($id, $novoStatus);

        flash('success', $novoStatus ? 'Usuário ativado com sucesso.' : 'Usuário desativado com sucesso.');
        $this->redirect('/usuarios');
    }

    /**
     * Exclui usuários permitidos pela regra de negócio.
     */
    public function destroy(): void
    {
        $id = (int) Request::input('id');
        $usuarioModel = new Usuario();
        $usuario = $usuarioModel->find($id);

        if (!$usuario) {
            flash('error', 'Usuário não encontrado.');
            $this->redirect('/usuarios');
        }

        $usuarioLogado = Auth::user();

        if ((int) ($usuarioLogado['id'] ?? 0) === $id) {
            flash('error', 'Você não pode excluir o próprio usuário logado.');
            $this->redirect('/usuarios');
        }

        if ($usuario['perfil'] === 'administrador') {
            flash('error', 'Não é permitido excluir usuários administradores.');
            $this->redirect('/usuarios');
        }

        if (!in_array($usuario['perfil'], ['tecnico', 'cliente'], true)) {
            flash('error', 'Este perfil de usuário não pode ser excluído.');
            $this->redirect('/usuarios');
        }

        try {
            $usuarioModel->delete($id);
        } catch (PDOException $exception) {
            flash('error', $this->databaseErrorMessage($exception, 'excluir o usuário', 'Não foi possível excluir o usuário.'));
            $this->redirect('/usuarios');
        }

        flash('success', 'Usuário excluído com sucesso.');
        $this->redirect('/usuarios');
    }

    /**
     * Exibe o formulário de edição de usuário.
     */
    public function edit(): void
    {
        $id = (int) Request::input('id');
        $usuario = (new Usuario())->find($id);

        if (!$usuario) {
            flash('error', 'Usuário não encontrado.');
            $this->redirect('/usuarios');
        }

        $this->view('usuarios/edit', $this->formData([
            'usuario' => $usuario,
            'old' => $usuario,
            'errors' => [],
        ]));
    }

    /**
     * Valida e persiste as alterações de um usuário existente.
     */
    public function update(): void
    {
        $id = (int) Request::input('id');
        $usuarioModel = new Usuario();
        $usuario = $usuarioModel->find($id);

        if (!$usuario) {
            flash('error', 'Usuário não encontrado.');
            $this->redirect('/usuarios');
        }

        $old = $this->input();
        $old['id'] = $id;
        $senha = (string) Request::input('senha');
        $confirmacaoSenha = (string) Request::input('senha_confirmacao');
        $perfil = (new Perfil())->find($old['perfil_id']);
        $errors = $this->validate($old, $senha, $confirmacaoSenha, $perfil, false);
        // Na edição, a mesma regra vale: somente o perfil Cliente preserva
        // o vínculo com cliente; os demais perfis têm o campo zerado.
        $clienteId = $this->resolveClienteId($perfil, $old['cliente_id']);

        if ($usuarioModel->emailExists($old['email'], $id)) {
            $errors[] = 'Este e-mail já está cadastrado para outro usuário.';
        }

        $usuarioLogado = Auth::user();

        if ((int) ($usuarioLogado['id'] ?? 0) === $id && $old['ativo'] === 0) {
            $errors[] = 'Você não pode desativar o próprio usuário logado.';
        }

        if ((int) ($usuarioLogado['id'] ?? 0) === $id && $old['perfil_id'] !== (int) $usuario['perfil_id']) {
            $errors[] = 'Você não pode alterar o próprio perfil de acesso.';
        }

        if ($errors !== []) {
            $this->view('usuarios/edit', $this->formData([
                'usuario' => $usuario,
                'old' => $old,
                'errors' => $errors,
            ]));
            return;
        }

        $data = [
            'nome' => $old['nome'],
            'email' => $old['email'],
            'perfil_id' => $old['perfil_id'],
            'cliente_id' => $clienteId,
            'ativo' => $old['ativo'],
        ];

        if ($senha !== '') {
            $passwordCost = (int) ($_ENV['PASSWORD_COST'] ?? 12);
            $data['senha'] = password_hash($senha, PASSWORD_BCRYPT, ['cost' => $passwordCost]);
        }

        try {
            $usuarioModel->update($id, $data);
            $this->syncClienteUsuario($id, $perfil['nome'] ?? '', $clienteId);
        } catch (PDOException $exception) {
            $message = $this->databaseErrorMessage($exception, 'atualizar o usuário', 'Não foi possível atualizar o usuário.');
            $this->view('usuarios/edit', $this->formData([
                'usuario' => $usuario,
                'old' => $old,
                'errors' => [$message],
            ]));
            return;
        }

        if ((int) ($usuarioLogado['id'] ?? 0) === $id) {
            Session::set('usuario', [
                'id' => $id,
                'nome' => $old['nome'],
                'email' => $old['email'],
                'perfil' => $usuario['perfil'],
                'cliente_id' => $data['cliente_id'],
            ]);
        }

        flash('success', 'Usuário atualizado com sucesso.');
        $this->redirect('/usuarios');
    }

    /**
     * Mantém uma tela simples de consulta para o perfil administrativo.
     */
    public function show(): void
    {
        $this->view('usuarios/show');
    }

    /**
     * Normaliza a entrada do formulário de usuários.
     */
    private function input(): array
    {
        return [
            'nome' => trim((string) Request::input('nome')),
            'email' => trim((string) Request::input('email')),
            'perfil_id' => (int) Request::input('perfil_id'),
            'cliente_id' => trim((string) Request::input('cliente_id', '')),
            'ativo' => Request::input('ativo', '1') === '1' ? 1 : 0,
        ];
    }

    /**
     * Valida os dados do formulário de usuário conforme perfil e senha.
     */
    private function validate(array $data, string $senha, string $confirmacaoSenha, ?array $perfil, bool $senhaObrigatoria = true): array
    {
        $errors = [];

        if ($data['nome'] === '') {
            $errors[] = 'Informe o nome do usuário.';
        }

        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Informe um e-mail válido.';
        }

        if (!$perfil) {
            $errors[] = 'Selecione um perfil válido.';
        }

        if (($perfil['nome'] ?? null) === 'cliente') {
            $clienteId = $this->normalizeClienteId($data['cliente_id']);

            if ($clienteId === null || $clienteId <= 0) {
                $errors[] = 'Selecione o cliente vinculado a este usuário.';
            } elseif (!(new Cliente())->find($clienteId)) {
                $errors[] = 'O cliente selecionado não foi encontrado.';
            }
        }

        if ($senhaObrigatoria && strlen($senha) < 6) {
            $errors[] = 'A senha deve ter pelo menos 6 caracteres.';
        }

        if (!$senhaObrigatoria && $senha !== '' && strlen($senha) < 6) {
            $errors[] = 'A nova senha deve ter pelo menos 6 caracteres.';
        }

        if (($senhaObrigatoria || $senha !== '' || $confirmacaoSenha !== '') && $senha !== $confirmacaoSenha) {
            $errors[] = 'A confirmação de senha não confere.';
        }

        return $errors;
    }

    /**
     * Monta os dados base usados nas telas de criação e edição.
     */
    private function formData(array $data): array
    {
        return array_merge([
            'perfis' => (new Perfil())->all(),
            'clientes' => (new Cliente())->all(),
        ], $data);
    }

    /**
     * Mantém sincronizado o vínculo usuário-cliente quando o perfil exige isso.
     */
    private function syncClienteUsuario(int $usuarioId, string $perfil, ?int $clienteId): void
    {
        $clienteIds = $perfil === 'cliente' && $clienteId !== null && $clienteId > 0 ? [$clienteId] : [];
        (new ClienteUsuario())->syncUserClients($usuarioId, $clienteIds);
    }

    /**
     * Converte o valor enviado pelo formulário em um identificador de cliente
     * ou `null` quando o campo não foi preenchido.
     */
    private function normalizeClienteId(mixed $clienteId): ?int
    {
        $clienteId = trim((string) $clienteId);

        return $clienteId === '' ? null : (int) $clienteId;
    }

    /**
     * Aplica a regra de negócio do vínculo com cliente conforme o perfil.
     *
     * Apenas usuários do perfil Cliente podem manter o vínculo. Para os demais,
     * o campo é descartado e persistido como nulo.
     */
    private function resolveClienteId(?array $perfil, mixed $clienteId): ?int
    {
        // Administrador e técnico não precisam de vínculo com cliente.
        if (($perfil['nome'] ?? null) !== 'cliente') {
            return null;
        }

        // Para o perfil Cliente, convertemos o valor recebido para inteiro
        // ou null quando o campo veio vazio.
        return $this->normalizeClienteId($clienteId);
    }
}
