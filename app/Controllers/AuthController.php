<?php

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Models\Usuario;

/**
 * Controla a autenticação da aplicação.
 *
 * Reúne as ações de exibir login, autenticar credenciais e encerrar a sessão.
 */
class AuthController extends Controller
{
    /**
     * Exibe a tela de login ou redireciona para o dashboard quando já houver sessão.
     */
    public function login(): void
    {
        if (\App\Core\Auth::check()) {
            $this->redirect('/dashboard');
        }

        $this->view('auth/login');
    }

    /**
     * Valida as credenciais enviadas e cria a sessão autenticada.
     */
    public function authenticate(): void
    {
        $email = trim((string) Request::input('email'));
        $senha = (string) Request::input('senha');

        if ($email === '' || $senha === '') {
            flash('error', 'Informe e-mail e senha.');
            $this->redirect('/login');
        }

        $usuario = (new Usuario())->findByEmail($email);

        if (!$usuario || !password_verify($senha, $usuario['senha'])) {
            flash('error', 'E-mail ou senha inválidos.');
            $this->redirect('/login');
        }

        if (!(bool) $usuario['ativo']) {
            flash('error', 'Usuário inativo. Entre em contato com o administrador.');
            $this->redirect('/login');
        }

        session_regenerate_id(true);
        Csrf::forget();

        Session::set('usuario', [
            'id' => $usuario['id'],
            'nome' => $usuario['nome'],
            'email' => $usuario['email'],
            'perfil' => $usuario['perfil'],
            'cliente_id' => $usuario['cliente_id'],
        ]);

        $this->redirect('/dashboard');
    }

    /**
     * Encerra a sessão atual e retorna o usuário para o login.
     */
    public function logout(): void
    {
        Session::destroy();

        if (session_status() === PHP_SESSION_NONE) {
            Session::start();
        }

        session_regenerate_id(true);
        flash('success', 'Logout realizado com sucesso.');

        $this->redirect('/login');
    }
}
