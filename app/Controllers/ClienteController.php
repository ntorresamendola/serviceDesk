<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Models\Cliente;
use App\Models\ClienteUsuario;
use PDOException;

class ClienteController extends Controller
{
    /**
     * Lista todos os clientes cadastrados.
     */
    public function index(): void
    {
        $this->view('clientes/index', [
            'clientes' => (new Cliente())->all(),
        ]);
    }

    /**
     * Exibe o formulário de cadastro de cliente.
     */
    public function create(): void
    {
        $this->view('clientes/create', [
            'old' => [],
            'errors' => [],
        ]);
    }

    /**
     * Valida e salva um novo cliente.
     */
    public function store(): void
    {
        $old = $this->input();
        $clienteModel = new Cliente();
        $errors = $this->validate($old);

        if ($clienteModel->documentExists($old['documento'])) {
            $errors[] = 'Este documento já está cadastrado.';
        }

        if ($clienteModel->emailExists($old['email'])) {
            $errors[] = 'Este e-mail já está cadastrado.';
        }

        if ($errors !== []) {
            $this->view('clientes/create', [
                'old' => $old,
                'errors' => $errors,
            ]);
            return;
        }

        try {
            $clienteModel->create($old);
        } catch (PDOException $exception) {
            $message = $this->databaseErrorMessage($exception, 'cadastrar o cliente', 'Não foi possível cadastrar o cliente.');
            $this->view('clientes/create', [
                'old' => $old,
                'errors' => [$message],
            ]);
            return;
        }

        flash('success', 'Cliente cadastrado com sucesso.');
        $this->redirect('/clientes');
    }

    /**
     * Exibe o formulário de edição de cliente.
     */
    public function edit(): void
    {
        $id = (int) Request::input('id');
        $cliente = (new Cliente())->find($id);

        if (!$cliente) {
            flash('error', 'Cliente não encontrado.');
            $this->redirect('/clientes');
        }

        $this->view('clientes/edit', [
            'cliente' => $cliente,
            'old' => $cliente,
            'errors' => [],
        ]);
    }

    /**
     * Valida e atualiza um cliente existente.
     */
    public function update(): void
    {
        $id = (int) Request::input('id');
        $clienteModel = new Cliente();
        $cliente = $clienteModel->find($id);

        if (!$cliente) {
            flash('error', 'Cliente não encontrado.');
            $this->redirect('/clientes');
        }

        $old = $this->input();
        $errors = $this->validate($old);

        if ($clienteModel->documentExists($old['documento'], $id)) {
            $errors[] = 'Este documento já está cadastrado para outro cliente.';
        }

        if ($clienteModel->emailExists($old['email'], $id)) {
            $errors[] = 'Este e-mail já está cadastrado para outro cliente.';
        }

        if ($errors !== []) {
            $this->view('clientes/edit', [
                'cliente' => $cliente,
                'old' => $old,
                'errors' => $errors,
            ]);
            return;
        }

        try {
            $clienteModel->update($id, $old);
        } catch (PDOException $exception) {
            $message = $this->databaseErrorMessage($exception, 'atualizar o cliente', 'Não foi possível atualizar o cliente.');
            $this->view('clientes/edit', [
                'cliente' => $cliente,
                'old' => $old,
                'errors' => [$message],
            ]);
            return;
        }

        flash('success', 'Cliente atualizado com sucesso.');
        $this->redirect('/clientes');
    }

    /**
     * Exibe os detalhes do cliente e seus contatos vinculados.
     */
    public function show(): void
    {
        $id = (int) Request::input('id');
        $cliente = (new Cliente())->find($id);

        if (!$cliente) {
            flash('error', 'Cliente não encontrado.');
            $this->redirect('/clientes');
        }

        $this->view('clientes/show', [
            'cliente' => $cliente,
            'contatos' => (new ClienteUsuario())->usersForClient((int) $cliente['id']),
        ]);
    }

    /**
     * Remove um cliente, respeitando vínculos com ordens de serviço.
     */
    public function destroy(): void
    {
        $id = (int) Request::input('id');
        $clienteModel = new Cliente();
        $cliente = $clienteModel->find($id);

        if (!$cliente) {
            flash('error', 'Cliente não encontrado.');
            $this->redirect('/clientes');
        }

        try {
            $clienteModel->delete($id);
        } catch (PDOException $exception) {
            flash('error', $this->databaseErrorMessage($exception, 'excluir o cliente', 'Não foi possível excluir o cliente.'));
            $this->redirect('/clientes');
        }

        flash('success', 'Cliente excluído com sucesso.');
        $this->redirect('/clientes');
    }

    /**
     * Normaliza os valores enviados pelo formulário de cliente.
     */
    private function input(): array
    {
        return [
            'nome' => trim((string) Request::input('nome')),
            'documento' => trim((string) Request::input('documento')),
            'email' => trim((string) Request::input('email')),
            'telefone' => trim((string) Request::input('telefone')),
            'endereco' => trim((string) Request::input('endereco')),
        ];
    }

    /**
     * Aplica validações básicas de preenchimento e formato do cliente.
     */
    private function validate(array $data): array
    {
        $errors = [];

        if ($data['nome'] === '') {
            $errors[] = 'Informe o nome do cliente.';
        }

        if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Informe um e-mail válido.';
        }

        if ($data['documento'] !== '' && strlen($data['documento']) < 5) {
            $errors[] = 'Informe um documento válido.';
        }

        if ($data['telefone'] !== '' && strlen($data['telefone']) < 8) {
            $errors[] = 'Informe um telefone válido.';
        }

        return $errors;
    }
}
