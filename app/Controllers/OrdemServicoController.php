<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Models\Categoria;
use App\Models\ComentarioOrdem;
use App\Models\Cliente;
use App\Models\OrdemServico;
use App\Models\Usuario;
use DateTimeImmutable;
use PDOException;

/**
 * Gerencia a vida completa das ordens de serviço e seus comentários.
 *
 * Aqui ficam listagem, criação, edição, filtros, atribuição, comentários e
 * as validações que respeitam o perfil de acesso do usuário.
 */
class OrdemServicoController extends Controller
{
    /**
     * Lista ordens com filtros e escopo de acesso por perfil.
     */
    public function index(): void
    {
        $filters = $this->filters();
        $errors = $this->validateFilterDates($filters);
        $filters = $this->normalizeDateFilters($filters);
        $scope = $this->scope();

        $this->view('ordens/index', [
            'ordens' => (new OrdemServico())->all($filters, $scope),
            'filters' => $filters,
            'errors' => $errors,
            'clientes' => (new Cliente())->all(),
            'categorias' => (new Categoria())->active(),
            'tecnicos' => (new Usuario())->activeTechnicians(),
            'statuses' => OrdemServico::STATUSES,
            'prioridades' => OrdemServico::PRIORIDADES,
            'perfil' => Auth::perfil(),
        ]);
    }

    /**
     * Exibe o formulário de abertura de uma nova ordem de serviço.
     */
    public function create(): void
    {
        $this->view('ordens/create', $this->formData([
            'old' => [
                'status' => 'aberta',
                'prioridade' => 'media',
            ],
            'errors' => [],
        ]));
    }

    /**
     * Valida e persiste uma nova ordem de serviço.
     */
    public function store(): void
    {
        $old = $this->input();
        $clienteLogado = $this->clienteLogado();
        $errors = [];

        if (Auth::perfil() === 'cliente') {
            if (!$clienteLogado) {
                $errors[] = 'Seu usuário não está vinculado a um cadastro de cliente.';
            } else {
                $old['cliente_id'] = (int) $clienteLogado['id'];
                $old['tecnico_id'] = 0;
                $old['status'] = 'aberta';
                $old['prioridade'] = 'media';
            }
        }

        $errors = array_merge($errors, $this->validate($old, null, true));

        if ($errors !== []) {
            $this->view('ordens/create', $this->formData([
                'old' => $old,
                'errors' => $errors,
            ]));
            return;
        }

        try {
            (new OrdemServico())->create($old);
        } catch (PDOException $exception) {
            $message = $this->databaseErrorMessage($exception, 'criar a ordem de serviço', 'Não foi possível criar a ordem de serviço.');
            $this->view('ordens/create', $this->formData([
                'old' => $old,
                'errors' => [$message],
            ]));
            return;
        }

        flash('success', 'Ordem de serviço criada com sucesso.');
        $this->redirect('/ordens');
    }

    /**
     * Exibe o formulário de edição de uma ordem já existente.
     */
    public function edit(): void
    {
        $id = (int) Request::input('id');
        $ordem = (new OrdemServico())->find($id, $this->scope());

        if (!$ordem) {
            flash('error', 'Ordem de serviço não encontrada ou sem permissão de acesso.');
            $this->redirect('/ordens');
        }

        $this->view('ordens/edit', $this->formData([
            'ordem' => $ordem,
            'old' => $ordem,
            'errors' => [],
        ]));
    }

    /**
     * Valida e atualiza os dados principais da ordem.
     */
    public function update(): void
    {
        $id = (int) Request::input('id');
        $ordemModel = new OrdemServico();
        $ordem = $ordemModel->find($id, $this->scope());

        if (!$ordem) {
            flash('error', 'Ordem de serviço não encontrada ou sem permissão de acesso.');
            $this->redirect('/ordens');
        }

        $old = $this->input();

        if (Auth::perfil() === 'tecnico') {
            $old['cliente_id'] = (int) $ordem['cliente_id'];
            $old['categoria_id'] = (int) $ordem['categoria_id'];
            $old['tecnico_id'] = (int) $ordem['tecnico_id'];
            $old['prioridade'] = $ordem['prioridade'];
            $old['titulo'] = $ordem['titulo'];
            $old['descricao'] = $ordem['descricao'];
        }

        $errors = $this->validate($old, $ordem, false);

        if ($errors !== []) {
            $this->view('ordens/edit', $this->formData([
                'ordem' => $ordem,
                'old' => $old,
                'errors' => $errors,
            ]));
            return;
        }

        try {
            $ordemModel->update($id, $old);
        } catch (PDOException $exception) {
            $message = $this->databaseErrorMessage($exception, 'atualizar a ordem de serviço', 'Não foi possível atualizar a ordem de serviço.');
            $this->view('ordens/edit', $this->formData([
                'ordem' => $ordem,
                'old' => $old,
                'errors' => [$message],
            ]));
            return;
        }

        flash('success', 'Ordem de serviço atualizada com sucesso.');
        $this->redirect('/ordens');
    }

    /**
     * Exibe os detalhes da ordem, comentários e histórico relacionado.
     */
    public function show(): void
    {
        $id = (int) Request::input('id');
        $ordem = (new OrdemServico())->find($id, $this->scope());

        if (!$ordem) {
            flash('error', 'Ordem de serviço não encontrada ou sem permissão de acesso.');
            $this->redirect('/ordens');
        }

        $this->view('ordens/show', [
            'ordem' => $ordem,
            'comentarios' => (new ComentarioOrdem())->forOrder(
                (int) $ordem['id'],
                in_array(Auth::perfil(), ['administrador', 'tecnico'], true)
            ),
            'historicos' => in_array(Auth::perfil(), ['administrador', 'tecnico'], true)
                ? (new ComentarioOrdem())->historyForOrder((int) $ordem['id'])
                : [],
            'statuses' => OrdemServico::STATUSES,
            'prioridades' => OrdemServico::PRIORIDADES,
            'visibilidades' => ComentarioOrdem::VISIBILIDADES,
            'acoesHistorico' => ComentarioOrdem::ACOES_HISTORICO,
            'perfil' => Auth::perfil(),
            'usuarioLogadoId' => (int) (Auth::user()['id'] ?? 0),
        ]);
    }

    /**
     * Exibe a tela de edição de um comentário específico.
     */
    public function editComment(): void
    {
        $ordemId = (int) Request::input('ordem_servico_id');
        $comentarioId = (int) Request::input('id');
        $ordem = (new OrdemServico())->find($ordemId, $this->scope());

        if (!$ordem) {
            flash('error', 'Ordem de serviço não encontrada ou sem permissão de acesso.');
            $this->redirect('/ordens');
        }

        $comentario = (new ComentarioOrdem())->findInOrder($comentarioId, $ordemId);

        if (!$comentario) {
            flash('error', 'Comentário não encontrado.');
            $this->redirect('/ordens/show?id=' . $ordemId);
        }

        if (!$this->canManageComment($comentario)) {
            flash('error', 'Você não tem permissão para editar este comentário.');
            $this->redirect('/ordens/show?id=' . $ordemId);
        }

        $this->view('ordens/comentario_edit', [
            'ordem' => $ordem,
            'comentario' => $comentario,
            'old' => $comentario,
            'errors' => [],
            'perfil' => Auth::perfil(),
            'visibilidades' => ComentarioOrdem::VISIBILIDADES,
        ]);
    }

    /**
     * Salva alterações feitas em um comentário e registra histórico.
     */
    public function updateComment(): void
    {
        $ordemId = (int) Request::input('ordem_servico_id');
        $comentarioId = (int) Request::input('id');
        $ordem = (new OrdemServico())->find($ordemId, $this->scope());

        if (!$ordem) {
            flash('error', 'Ordem de serviço não encontrada ou sem permissão de acesso.');
            $this->redirect('/ordens');
        }

        $comentarioModel = new ComentarioOrdem();
        $comentario = $comentarioModel->findInOrder($comentarioId, $ordemId);

        if (!$comentario) {
            flash('error', 'Comentário não encontrado.');
            $this->redirect('/ordens/show?id=' . $ordemId);
        }

        if (!$this->canManageComment($comentario)) {
            flash('error', 'Você não tem permissão para editar este comentário.');
            $this->redirect('/ordens/show?id=' . $ordemId);
        }

        $old = [
            'comentario' => trim((string) Request::input('comentario')),
            'visibilidade' => (string) Request::input('visibilidade', $comentario['visibilidade']),
        ];

        if ($old['comentario'] === '') {
            $this->view('ordens/comentario_edit', [
                'ordem' => $ordem,
                'comentario' => $comentario,
                'old' => $old,
                'errors' => ['Informe o comentário.'],
                'perfil' => Auth::perfil(),
                'visibilidades' => ComentarioOrdem::VISIBILIDADES,
            ]);
            return;
        }

        if (Auth::perfil() === 'cliente') {
            $old['visibilidade'] = 'publica';
        }

        if (!array_key_exists($old['visibilidade'], ComentarioOrdem::VISIBILIDADES)) {
            $this->view('ordens/comentario_edit', [
                'ordem' => $ordem,
                'comentario' => $comentario,
                'old' => $old,
                'errors' => ['Selecione uma visibilidade válida.'],
                'perfil' => Auth::perfil(),
                'visibilidades' => ComentarioOrdem::VISIBILIDADES,
            ]);
            return;
        }

        try {
            $comentarioModel->updateWithHistory($comentarioId, $old, Auth::user() ?? [], $comentario);
        } catch (PDOException $exception) {
            $message = $this->databaseErrorMessage($exception, 'atualizar o comentário', 'Não foi possível atualizar o comentário.');
            $this->view('ordens/comentario_edit', [
                'ordem' => $ordem,
                'comentario' => $comentario,
                'old' => $old,
                'errors' => [$message],
                'perfil' => Auth::perfil(),
                'visibilidades' => ComentarioOrdem::VISIBILIDADES,
            ]);
            return;
        }

        flash('success', 'Comentário atualizado com sucesso.');
        $this->redirect('/ordens/show?id=' . $ordemId);
    }

    /**
     * Remove um comentário e grava a exclusão na trilha de auditoria.
     */
    public function destroyComment(): void
    {
        $ordemId = (int) Request::input('ordem_servico_id');
        $comentarioId = (int) Request::input('id');
        $ordem = (new OrdemServico())->find($ordemId, $this->scope());

        if (!$ordem) {
            flash('error', 'Ordem de serviço não encontrada ou sem permissão de acesso.');
            $this->redirect('/ordens');
        }

        $comentarioModel = new ComentarioOrdem();
        $comentario = $comentarioModel->findInOrder($comentarioId, $ordemId);

        if (!$comentario) {
            flash('error', 'Comentário não encontrado.');
            $this->redirect('/ordens/show?id=' . $ordemId);
        }

        if (!$this->canManageComment($comentario)) {
            flash('error', 'Você não tem permissão para excluir este comentário.');
            $this->redirect('/ordens/show?id=' . $ordemId);
        }

        try {
            $comentarioModel->deleteWithHistory($comentarioId, Auth::user() ?? [], $comentario);
        } catch (PDOException $exception) {
            flash('error', $this->databaseErrorMessage($exception, 'excluir o comentário', 'Não foi possível excluir o comentário.'));
            $this->redirect('/ordens/show?id=' . $ordemId);
        }

        flash('success', 'Comentário excluído com sucesso.');
        $this->redirect('/ordens/show?id=' . $ordemId);
    }

    /**
     * Cria um novo comentário vinculado à ordem.
     */
    public function storeComment(): void
    {
        $ordemId = (int) Request::input('ordem_servico_id');
        $ordem = (new OrdemServico())->find($ordemId, $this->scope());

        if (!$ordem) {
            flash('error', 'Ordem de serviço não encontrada ou sem permissão de acesso.');
            $this->redirect('/ordens');
        }

        $comentario = trim((string) Request::input('comentario'));
        $visibilidade = (string) Request::input('visibilidade', 'publica');
        $perfil = Auth::perfil();

        if ($perfil === 'cliente') {
            $visibilidade = 'publica';
        }

        if ($comentario === '') {
            flash('error', 'Informe o comentário.');
            $this->redirect('/ordens/show?id=' . $ordemId);
        }

        if (!array_key_exists($visibilidade, ComentarioOrdem::VISIBILIDADES)) {
            flash('error', 'Selecione uma visibilidade válida.');
            $this->redirect('/ordens/show?id=' . $ordemId);
        }

        $usuario = Auth::user();

        try {
            (new ComentarioOrdem())->createWithHistory([
                'ordem_servico_id' => $ordemId,
                'usuario_id' => (int) ($usuario['id'] ?? 0),
                'comentario' => $comentario,
                'visibilidade' => $visibilidade,
            ], $usuario ?? []);
        } catch (PDOException $exception) {
            flash('error', $this->databaseErrorMessage($exception, 'adicionar o comentário', 'Não foi possível adicionar o comentário.'));
            $this->redirect('/ordens/show?id=' . $ordemId);
        }

        flash('success', 'Comentário adicionado com sucesso.');
        $this->redirect('/ordens/show?id=' . $ordemId);
    }

    private function input(): array
    {
        return [
            'cliente_id' => (int) Request::input('cliente_id'),
            'categoria_id' => (int) Request::input('categoria_id'),
            'tecnico_id' => (int) Request::input('tecnico_id'),
            'titulo' => trim((string) Request::input('titulo')),
            'descricao' => trim((string) Request::input('descricao')),
            'status' => (string) Request::input('status', 'aberta'),
            'prioridade' => (string) Request::input('prioridade', 'media'),
        ];
    }

    private function filters(): array
    {
        return [
            'status' => (string) Request::input('status', ''),
            'cliente_id' => (string) Request::input('cliente_id', ''),
            'tecnico_id' => (string) Request::input('tecnico_id', ''),
            'categoria_id' => (string) Request::input('categoria_id', ''),
            'data_inicio' => (string) Request::input('data_inicio', ''),
            'data_fim' => (string) Request::input('data_fim', ''),
        ];
    }

    private function validate(array $data, ?array $currentOrder = null, bool $validateCategoryActive = false): array
    {
        $errors = [];

        if ($data['cliente_id'] <= 0) {
            $errors[] = 'Selecione um cliente.';
        } elseif ($currentOrder === null || (int) $data['cliente_id'] !== (int) ($currentOrder['cliente_id'] ?? 0)) {
            $cliente = (new Cliente())->find((int) $data['cliente_id']);

            if (!$cliente) {
                $errors[] = 'O cliente selecionado não existe.';
            }
        }

        if ($data['categoria_id'] <= 0) {
            $errors[] = 'Selecione uma categoria.';
        } elseif (
            $currentOrder === null
            || (int) $data['categoria_id'] !== (int) ($currentOrder['categoria_id'] ?? 0)
            || $validateCategoryActive
        ) {
            $categoria = (new Categoria())->find((int) $data['categoria_id']);

            if (!$categoria) {
                $errors[] = 'A categoria selecionada não existe.';
            } elseif ($validateCategoryActive && !(bool) ($categoria['ativo'] ?? false)) {
                $errors[] = 'Selecione uma categoria ativa para abrir uma nova ordem.';
            }
        }

        if ($data['titulo'] === '') {
            $errors[] = 'Informe o título da ordem.';
        }

        if (strlen($data['titulo']) > 160) {
            $errors[] = 'O título deve ter no máximo 160 caracteres.';
        }

        if ($data['descricao'] === '') {
            $errors[] = 'Informe a descrição da ordem.';
        }

        if (!array_key_exists($data['status'], OrdemServico::STATUSES)) {
            $errors[] = 'Selecione um status válido.';
        }

        if (!array_key_exists($data['prioridade'], OrdemServico::PRIORIDADES)) {
            $errors[] = 'Selecione uma prioridade válida.';
        }

        if ($data['tecnico_id'] > 0 && ($currentOrder === null || (int) $data['tecnico_id'] !== (int) ($currentOrder['tecnico_id'] ?? 0))) {
            $tecnico = (new Usuario())->find((int) $data['tecnico_id']);

            if (!$tecnico) {
                $errors[] = 'O técnico selecionado não existe.';
            } elseif (($tecnico['perfil'] ?? null) !== 'tecnico') {
                $errors[] = 'O usuário selecionado não é um técnico.';
            } elseif (!(bool) ($tecnico['ativo'] ?? false)) {
                $errors[] = 'Selecione um técnico ativo.';
            }
        }

        return $errors;
    }

    private function validateFilterDates(array $filters): array
    {
        $errors = [];
        $inicioValida = $this->isValidDate($filters['data_inicio'] ?? '');
        $fimValida = $this->isValidDate($filters['data_fim'] ?? '');

        if (($filters['data_inicio'] ?? '') !== '' && !$inicioValida) {
            $errors[] = 'A data inicial do filtro de ordens é inválida.';
        }

        if (($filters['data_fim'] ?? '') !== '' && !$fimValida) {
            $errors[] = 'A data final do filtro de ordens é inválida.';
        }

        if ($inicioValida && $fimValida && ($filters['data_inicio'] ?? '') > ($filters['data_fim'] ?? '')) {
            $errors[] = 'A data inicial não pode ser maior que a data final.';
        }

        return $errors;
    }

    private function normalizeDateFilters(array $filters): array
    {
        if (!$this->isValidDate($filters['data_inicio'] ?? '')) {
            $filters['data_inicio'] = '';
        }

        if (!$this->isValidDate($filters['data_fim'] ?? '')) {
            $filters['data_fim'] = '';
        }

        if (($filters['data_inicio'] ?? '') !== '' && ($filters['data_fim'] ?? '') !== '' && $filters['data_inicio'] > $filters['data_fim']) {
            $filters['data_inicio'] = '';
            $filters['data_fim'] = '';
        }

        return $filters;
    }

    private function isValidDate(string $value): bool
    {
        if ($value === '') {
            return false;
        }

        $date = DateTimeImmutable::createFromFormat('Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private function formData(array $data = []): array
    {
        $clienteLogado = $this->clienteLogado();

        return array_merge([
            'clientes' => (new Cliente())->all(),
            'clienteLogado' => $clienteLogado,
            'categorias' => (new Categoria())->active(),
            'tecnicos' => (new Usuario())->activeTechnicians(),
            'statuses' => OrdemServico::STATUSES,
            'prioridades' => OrdemServico::PRIORIDADES,
            'perfil' => Auth::perfil(),
        ], $data);
    }

    private function scope(): array
    {
        $usuario = Auth::user();
        $perfil = $usuario['perfil'] ?? null;

        if ($perfil === 'tecnico') {
            return [
                'perfil' => 'tecnico',
                'usuario_id' => (int) ($usuario['id'] ?? 0),
            ];
        }

        if ($perfil === 'cliente') {
            $cliente = $this->clienteLogado();

            return [
                'perfil' => 'cliente',
                'cliente_id' => (int) ($cliente['id'] ?? 0),
            ];
        }

        return [
            'perfil' => $perfil,
        ];
    }

    private function clienteLogado(): ?array
    {
        $usuario = Auth::user();

        if (($usuario['perfil'] ?? null) !== 'cliente') {
            return null;
        }

        $clienteId = (int) ($usuario['cliente_id'] ?? 0);

        return $clienteId > 0 ? (new Cliente())->find($clienteId) : null;
    }

    private function canManageComment(array $comentario): bool
    {
        $usuario = Auth::user();

        if (($usuario['perfil'] ?? null) === 'administrador') {
            return true;
        }

        return (int) ($comentario['usuario_id'] ?? 0) === (int) ($usuario['id'] ?? 0);
    }
}
