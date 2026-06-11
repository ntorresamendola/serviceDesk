<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Models\Categoria;
use PDOException;

class CategoriaController extends Controller
{
    /**
     * Lista as categorias cadastradas para administração.
     */
    public function index(): void
    {
        $this->view('categorias/index', [
            'categorias' => (new Categoria())->all(),
        ]);
    }

    /**
     * Exibe o formulário de criação de categoria.
     */
    public function create(): void
    {
        $this->view('categorias/create', [
            'old' => [],
            'errors' => [],
        ]);
    }

    /**
     * Valida e salva uma nova categoria.
     */
    public function store(): void
    {
        $old = $this->input();
        $categoriaModel = new Categoria();
        $errors = $this->validate($old);

        if ($categoriaModel->nameExists($old['nome'])) {
            $errors[] = 'Já existe uma categoria com este nome.';
        }

        if ($errors !== []) {
            $this->view('categorias/create', [
                'old' => $old,
                'errors' => $errors,
            ]);
            return;
        }

        try {
            $categoriaModel->create($old);
        } catch (PDOException $exception) {
            $message = $this->databaseErrorMessage($exception, 'cadastrar a categoria', 'Não foi possível cadastrar a categoria.');
            $this->view('categorias/create', [
                'old' => $old,
                'errors' => [$message],
            ]);
            return;
        }

        flash('success', 'Categoria cadastrada com sucesso.');
        $this->redirect('/categorias');
    }

    /**
     * Exibe o formulário de edição de categoria.
     */
    public function edit(): void
    {
        $id = (int) Request::input('id');
        $categoria = (new Categoria())->find($id);

        if (!$categoria) {
            flash('error', 'Categoria não encontrada.');
            $this->redirect('/categorias');
        }

        $this->view('categorias/edit', [
            'categoria' => $categoria,
            'old' => $categoria,
            'errors' => [],
        ]);
    }

    /**
     * Valida e atualiza uma categoria existente.
     */
    public function update(): void
    {
        $id = (int) Request::input('id');
        $categoriaModel = new Categoria();
        $categoria = $categoriaModel->find($id);

        if (!$categoria) {
            flash('error', 'Categoria não encontrada.');
            $this->redirect('/categorias');
        }

        $old = $this->input();
        $errors = $this->validate($old);

        if ($categoriaModel->nameExists($old['nome'], $id)) {
            $errors[] = 'Já existe outra categoria com este nome.';
        }

        if ($errors !== []) {
            $this->view('categorias/edit', [
                'categoria' => $categoria,
                'old' => $old,
                'errors' => $errors,
            ]);
            return;
        }

        try {
            $categoriaModel->update($id, $old);
        } catch (PDOException $exception) {
            $message = $this->databaseErrorMessage($exception, 'atualizar a categoria', 'Não foi possível atualizar a categoria.');
            $this->view('categorias/edit', [
                'categoria' => $categoria,
                'old' => $old,
                'errors' => [$message],
            ]);
            return;
        }

        flash('success', 'Categoria atualizada com sucesso.');
        $this->redirect('/categorias');
    }

    /**
     * Alterna o estado ativo da categoria.
     */
    public function toggleStatus(): void
    {
        $id = (int) Request::input('id');
        $categoriaModel = new Categoria();
        $categoria = $categoriaModel->find($id);

        if (!$categoria) {
            flash('error', 'Categoria não encontrada.');
            $this->redirect('/categorias');
        }

        $novoStatus = !(bool) $categoria['ativo'];
        $categoriaModel->updateStatus($id, $novoStatus);

        flash('success', $novoStatus ? 'Categoria ativada com sucesso.' : 'Categoria inativada com sucesso.');
        $this->redirect('/categorias');
    }

    /**
     * Normaliza os valores recebidos do formulário de categoria.
     */
    private function input(): array
    {
        return [
            'nome' => trim((string) Request::input('nome')),
            'descricao' => trim((string) Request::input('descricao')),
            'ativo' => Request::input('ativo', '1') === '1' ? 1 : 0,
        ];
    }

    /**
     * Garante que os dados mínimos da categoria foram preenchidos.
     */
    private function validate(array $data): array
    {
        $errors = [];

        if ($data['nome'] === '') {
            $errors[] = 'Informe o nome da categoria.';
        }

        if (strlen($data['nome']) > 100) {
            $errors[] = 'O nome da categoria deve ter no máximo 100 caracteres.';
        }

        return $errors;
    }
}
