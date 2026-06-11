<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Models\Categoria;
use App\Models\ComentarioOrdem;
use App\Models\Cliente;
use App\Models\OrdemServico;
use App\Models\OrdemServicoAnexo;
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
    private const MAX_ATTACHMENT_SIZE = 5242880;

    private const ALLOWED_ATTACHMENT_MIME_TYPES = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'text/plain' => 'txt',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
    ];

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
            'anexos' => (new OrdemServicoAnexo())->forOrder((int) $ordem['id']),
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

    /**
     * Recebe um anexo da ordem, valida conteudo e salva o arquivo em storage.
     */
    public function storeAttachment(): void
    {
        $ordemId = (int) Request::input('ordem_servico_id');
        $ordem = (new OrdemServico())->find($ordemId, $this->scope());

        if (!$ordem) {
            flash('error', 'Ordem de serviço não encontrada ou sem permissão de acesso.');
            $this->redirect('/ordens');
        }

        $file = $_FILES['arquivo'] ?? null;
        $errors = $this->validateAttachmentUpload($file);

        if ($errors !== []) {
            flash('error', implode(' ', $errors));
            $this->redirect('/ordens/show?id=' . $ordemId);
        }

        $mimeType = $this->detectAttachmentMimeType((string) $file['tmp_name']);
        $extension = $this->resolveAttachmentExtension($file, $mimeType);

        if ($extension === null) {
            flash('error', 'Formato de arquivo não permitido. Use PDF, PNG, JPG, TXT, DOCX ou XLSX.');
            $this->redirect('/ordens/show?id=' . $ordemId);
        }

        $storedName = bin2hex(random_bytes(16)) . '.' . $extension;
        $targetDirectory = $this->attachmentUploadDirectory($ordemId);
        $targetPath = $targetDirectory . DIRECTORY_SEPARATOR . $storedName;
        $relativePath = 'storage/uploads/ordens/' . $ordemId . '/' . $storedName;

        // Em volumes Docker, a criacao pode falhar por permissao do host; o @ evita transformar aviso em 500.
        if (!is_dir($targetDirectory) && !@mkdir($targetDirectory, 0775, true)) {
            flash('error', 'Não foi possível preparar a pasta de anexos.');
            $this->redirect('/ordens/show?id=' . $ordemId);
        }

        if (!move_uploaded_file((string) $file['tmp_name'], $targetPath)) {
            flash('error', 'Não foi possível salvar o anexo enviado.');
            $this->redirect('/ordens/show?id=' . $ordemId);
        }

        try {
            (new OrdemServicoAnexo())->create([
                'ordem_servico_id' => $ordemId,
                'usuario_id' => (int) (Auth::user()['id'] ?? 0),
                'nome_original' => $this->sanitizeOriginalFilename((string) $file['name']),
                'nome_arquivo' => $storedName,
                'caminho' => $relativePath,
                'mime_type' => $mimeType,
                'tamanho' => (int) $file['size'],
            ]);
        } catch (PDOException $exception) {
            @unlink($targetPath);
            flash('error', $this->databaseErrorMessage($exception, 'registrar o anexo', 'Não foi possível registrar o anexo.'));
            $this->redirect('/ordens/show?id=' . $ordemId);
        }

        flash('success', 'Anexo enviado com sucesso.');
        $this->redirect('/ordens/show?id=' . $ordemId);
    }

    /**
     * Entrega o arquivo somente depois de confirmar acesso a ordem vinculada.
     */
    public function downloadAttachment(): void
    {
        $anexoId = (int) Request::input('id');
        $anexo = (new OrdemServicoAnexo())->find($anexoId);

        if (!$anexo) {
            flash('error', 'Anexo não encontrado.');
            $this->redirect('/ordens');
        }

        $ordem = (new OrdemServico())->find((int) $anexo['ordem_servico_id'], $this->scope());

        if (!$ordem) {
            flash('error', 'Você não tem permissão para baixar este anexo.');
            $this->redirect('/ordens');
        }

        $realPath = $this->resolveAttachmentPath((string) $anexo['caminho']);

        if ($realPath === null || !is_file($realPath)) {
            flash('error', 'Arquivo do anexo não encontrado no servidor.');
            $this->redirect('/ordens/show?id=' . (int) $ordem['id']);
        }

        $downloadName = $this->sanitizeOriginalFilename((string) $anexo['nome_original']);

        header('Content-Type: ' . $anexo['mime_type']);
        header('Content-Length: ' . filesize($realPath));
        header('Content-Disposition: attachment; filename="' . addcslashes($downloadName, '"\\') . '"; filename*=UTF-8\'\'' . rawurlencode($downloadName));
        header('X-Content-Type-Options: nosniff');

        readfile($realPath);
        exit;
    }

    /**
     * Exclui anexos respeitando acesso a ordem e autoria do arquivo.
     */
    public function destroyAttachment(): void
    {
        $anexoId = (int) Request::input('id');
        $anexoModel = new OrdemServicoAnexo();
        $anexo = $anexoModel->find($anexoId);

        if (!$anexo) {
            flash('error', 'Anexo não encontrado.');
            $this->redirect('/ordens');
        }

        $ordem = (new OrdemServico())->find((int) $anexo['ordem_servico_id'], $this->scope());

        if (!$ordem || !$this->canDeleteAttachment($anexo)) {
            flash('error', 'Você não tem permissão para excluir este anexo.');
            $this->redirect('/ordens');
        }

        $realPath = $this->resolveAttachmentPath((string) $anexo['caminho']);

        try {
            $anexoModel->delete($anexoId);
        } catch (PDOException $exception) {
            flash('error', $this->databaseErrorMessage($exception, 'excluir o anexo', 'Não foi possível excluir o anexo.'));
            $this->redirect('/ordens/show?id=' . (int) $ordem['id']);
        }

        if ($realPath !== null && is_file($realPath)) {
            @unlink($realPath);
        }

        flash('success', 'Anexo excluído com sucesso.');
        $this->redirect('/ordens/show?id=' . (int) $ordem['id']);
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

    /**
     * Admin remove qualquer anexo; tecnico e cliente removem apenas o que enviaram.
     */
    private function canDeleteAttachment(array $anexo): bool
    {
        $usuario = Auth::user();
        $perfil = $usuario['perfil'] ?? null;

        if ($perfil === 'administrador') {
            return true;
        }

        if (!in_array($perfil, ['tecnico', 'cliente'], true)) {
            return false;
        }

        return (int) ($anexo['usuario_id'] ?? 0) === (int) ($usuario['id'] ?? 0);
    }

    /**
     * Centraliza as regras de aceite para impedir uploads grandes ou inesperados.
     */
    private function validateAttachmentUpload(?array $file): array
    {
        if (!$file || !isset($file['error'])) {
            return ['Selecione um arquivo para anexar.'];
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return [$this->attachmentUploadErrorMessage((int) $file['error'])];
        }

        if ((int) $file['size'] <= 0) {
            return ['O arquivo enviado está vazio.'];
        }

        if ((int) $file['size'] > self::MAX_ATTACHMENT_SIZE) {
            return ['O anexo deve ter no máximo 5 MB.'];
        }

        $mimeType = $this->detectAttachmentMimeType((string) $file['tmp_name']);

        if ($this->resolveAttachmentExtension($file, $mimeType) === null) {
            return ['Formato de arquivo não permitido. Use PDF, PNG, JPG, TXT, DOCX ou XLSX.'];
        }

        return [];
    }

    /**
     * Resolve a extensao salva a partir do MIME real e, para Office, da extensao.
     */
    private function resolveAttachmentExtension(array $file, string $mimeType): ?string
    {
        if (array_key_exists($mimeType, self::ALLOWED_ATTACHMENT_MIME_TYPES)) {
            return self::ALLOWED_ATTACHMENT_MIME_TYPES[$mimeType];
        }

        $originalExtension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));

        if ($mimeType === 'application/zip' && in_array($originalExtension, ['docx', 'xlsx'], true)) {
            return $originalExtension;
        }

        return null;
    }

    /**
     * Usa o conteudo real do arquivo, e nao apenas a extensao enviada.
     */
    private function detectAttachmentMimeType(string $tmpPath): string
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);

        if ($finfo === false) {
            return '';
        }

        $mimeType = finfo_file($finfo, $tmpPath) ?: '';
        finfo_close($finfo);

        return $mimeType;
    }

    /**
     * Mantem todos os anexos dentro de storage/uploads/ordens/{id}.
     */
    private function attachmentUploadDirectory(int $ordemId): string
    {
        return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'ordens' . DIRECTORY_SEPARATOR . $ordemId;
    }

    /**
     * Resolve caminhos persistidos garantindo que continuem dentro de storage/uploads.
     */
    private function resolveAttachmentPath(string $relativePath): ?string
    {
        $path = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . $relativePath;
        $storageRoot = realpath(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'uploads');
        $realPath = realpath($path);

        if (!$storageRoot || !$realPath || !str_starts_with($realPath, $storageRoot . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $realPath;
    }

    /**
     * Preserva um nome legivel para exibicao sem permitir caracteres de caminho.
     */
    private function sanitizeOriginalFilename(string $filename): string
    {
        $filename = trim(str_replace(["\0", '/', '\\'], '', $filename));

        return $filename !== '' ? mb_substr($filename, 0, 255) : 'anexo';
    }

    private function attachmentUploadErrorMessage(int $errorCode): string
    {
        return match ($errorCode) {
            UPLOAD_ERR_INI_SIZE,
            UPLOAD_ERR_FORM_SIZE => 'O arquivo enviado ultrapassa o tamanho permitido.',
            UPLOAD_ERR_PARTIAL => 'O upload foi interrompido antes de terminar.',
            UPLOAD_ERR_NO_FILE => 'Selecione um arquivo para anexar.',
            default => 'Não foi possível receber o arquivo enviado.',
        };
    }
}
