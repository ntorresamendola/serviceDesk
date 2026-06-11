# ServiceDesk

Aplicacao web destinada ao gerenciamento de ordens de servico em ambientes corporativos.

O projeto usa PHP, Composer, MySQL, Bootstrap e estrutura MVC.

## Guia de bolso

Se você for subir o ServiceDesk em outro ambiente, siga esta ordem:

1. Copie o projeto para o servidor web.
2. Aponte o document root para a pasta `public`.
3. Ajuste o arquivo `.env` com a URL e os dados do banco.
4. Crie o banco MySQL.
5. Execute as migrations e os seeds.
6. Verifique se `storage/logs` tem permissão de escrita.
7. Abra a URL configurada e teste `login`, `dashboard` e rotas protegidas.

## Estrutura de `storage`

No ServiceDesk, a pasta `storage` foi organizada para concentrar arquivos temporários e dados de apoio da aplicação:

```text
storage/
├─ cache/
├─ logs/
├─ sessions/
├─ tmp/
└─ .gitkeep
```

### Função de cada pasta

- `storage/cache`
  - dados temporários reaproveitáveis
  - resultados de consultas ou cálculos frequentes
- `storage/logs`
  - logs de erro, auditoria e falhas de banco
  - registro de eventos relevantes para depuração
- `storage/sessions`
  - armazenamento de sessões em arquivo, se o ambiente usar esse formato
- `storage/tmp`
  - arquivos temporários de processamento
  - conteúdo intermediário de exportações ou tarefas descartáveis

### Observação prática

Se alguma dessas pastas estiver vazia, isso é normal. Elas existem para apoiar a aplicação conforme novas funcionalidades forem sendo adicionadas.

## Guia de bolso para o servidor embutido do PHP

Use este modo quando você quiser testar a aplicação sem Apache, Nginx ou XAMPP.

### Como iniciar

Na raiz do projeto, execute:

```bash
php -S localhost:8000 -t public
```

Esse comando faz o servidor embutido servir a pasta `public` como ponto de entrada da aplicação.

### URL de acesso

Depois de iniciar o servidor, abra:

```text
http://localhost:8000
```

Se a aplicação estiver respondendo corretamente, a tela de login ou o redirecionamento inicial deve aparecer.

### O que muda nesse modo

- Não precisa de Apache.
- Não precisa de `mod_rewrite`.
- Não depende de `.htaccess`.
- O `public/index.php` continua sendo o front controller.
- O `.env` precisa apontar para a URL correta.

### Exemplo de `.env`

```env
APP_NAME="ServiceDesk"
APP_URL=http://localhost:8000
APP_DESCRIPTION="Aplicacao web destinada ao gerenciamento de ordens de servico em ambientes corporativos."

DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=servicedesk
DB_USERNAME=root
DB_PASSWORD=
```

### Guia no Windows

1. Abra o Prompt de Comando, PowerShell ou Terminal.
2. Entre na pasta do projeto.
3. Rode `php -S localhost:8000 -t public`.
4. Acesse `http://localhost:8000`.

### Guia no WSL

1. Abra o terminal do WSL.
2. Entre na pasta do projeto.
3. Rode `php -S localhost:8000 -t public`.
4. Acesse `http://localhost:8000` no navegador do Windows.

### Observações importantes

- A pasta `storage/logs` continua precisando de permissão de escrita.
- Se a porta `8000` estiver ocupada, troque por outra, por exemplo `8001`.
- Se a aplicação estiver em outro diretório, rode o comando a partir da raiz correta do projeto.
- Se houver erro de banco, revise o `.env` e confirme que o MySQL está ativo.

## Escopo inicial

- Login e logout
- Controle de acesso por perfil
- CRUD de clientes
- CRUD de usuarios
- CRUD de categorias
- CRUD de ordens de servico
- Dashboard gerencial

## Ambiente Docker utilizado

Este projeto esta dentro da pasta:

```text
www/serviceDesk
```

O arquivo `docker-compose.yml` fica fora deste projeto, em:

```text
/home/natan/devWeb2/devWeb2/docker-compose.yml
```

No Docker Compose, o Nginx monta a pasta `www` inteira em `/var/www/html`:

```yaml
volumes:
  - ./www:/var/www/html
```

Por isso, a URL publica deste projeto nao e apenas `http://localhost:8000`. A URL correta passa pelo subdiretorio `serviceDesk/public`:

```text
http://localhost:8000/serviceDesk/public
```

## Ambiente original e comportamento esperado

No ambiente Docker original, antes dos ajustes feitos para este projeto, o Nginx estava configurado para servir a pasta `www` inteira:

```nginx
root /var/www/html;
index index.php index.html;
```

Como a pasta `www` contem varios projetos, acessar:

```text
http://localhost:8000
```

mostra uma listagem das pastas disponiveis. A partir dessa listagem, e possivel clicar em `serviceDesk` e navegar ate `public`.

Porem, isso nao e suficiente para uma aplicacao MVC funcionar corretamente.

Este projeto usa um front controller:

```text
public/index.php
```

Isso significa que as rotas da aplicacao, como:

```text
/serviceDesk/public/login
/serviceDesk/public/dashboard
/serviceDesk/public/clientes
/serviceDesk/public/ordens
```

nao correspondem a arquivos ou pastas reais dentro do projeto. Elas devem ser enviadas para o `public/index.php`, e o roteador PHP decide qual controller executar.

Com a configuracao original do Nginx, ao acessar:

```text
http://localhost:8000/serviceDesk/public/login
```

o Nginx tentava encontrar fisicamente algo como:

```text
/var/www/html/serviceDesk/public/login
/var/www/html/serviceDesk/public/login/index.php
```

Como esse arquivo/pasta nao existe, o resultado era erro 404.

Portanto, alguem com o ambiente original nao consegue fazer este projeto funcionar completamente apenas copiando a pasta `serviceDesk` para dentro de `www` e acessando:

```text
http://localhost:8000/serviceDesk/public/
```

A pagina inicial pode ate carregar em alguns casos, porque existe um `public/index.php`, mas qualquer rota amigavel, redirecionamento ou envio do formulario de login tende a falhar sem a regra especifica do Nginx.

Para reproduzir este projeto em um ambiente igual ao original, e obrigatorio ajustar o Nginx conforme descrito na proxima secao.

## Alteracoes feitas fora do projeto

Foi alterado o arquivo de configuracao do Nginx do ambiente Docker:

```text
/home/natan/devWeb2/devWeb2/nginx/default.conf
```

O problema original era que rotas MVC como:

```text
http://localhost:8000/serviceDesk/public/login
```

nao eram redirecionadas para o front controller:

```text
/serviceDesk/public/index.php
```

Com isso, ao acessar `/login`, o Nginx tentava encontrar um arquivo ou pasta fisica chamada `login`, causando erro 404.

Foi adicionado este bloco antes do `location /` generico:

```nginx
location /serviceDesk/public {
    try_files $uri $uri/ /serviceDesk/public/index.php?$query_string;
}
```

Esse bloco faz com que qualquer rota dentro de `/serviceDesk/public` seja encaminhada para o `public/index.php` quando nao existir um arquivo fisico correspondente.

Importante: o bloco nao deve usar `^~`, pois isso impede que arquivos `.php` sejam processados pela regra do PHP-FPM e pode fazer o navegador baixar o arquivo PHP em vez de executar a aplicacao.

Resumo do motivo:

- Sem o bloco especifico, rotas MVC como `/login` geram 404.
- Com `location ^~ /serviceDesk/public`, o Nginx pode deixar de encaminhar `.php` para o PHP-FPM.
- Com `location /serviceDesk/public`, o Nginx aplica o fallback para `index.php` e ainda permite que a regra PHP processe o arquivo corretamente.

Depois da alteracao, o Nginx foi validado e recarregado dentro do WSL com:

```bash
cd /home/natan/devWeb2/devWeb2
docker compose exec nginx nginx -t
docker compose exec nginx nginx -s reload
```

## Configuracao do .env

O arquivo `.env` foi ajustado para refletir o ambiente Docker atual:

```env
APP_NAME="ServiceDesk"
APP_URL=http://localhost:8000/serviceDesk/public
APP_DESCRIPTION="Aplicacao web destinada ao gerenciamento de ordens de servico em ambientes corporativos."

DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=devdb
DB_USERNAME=dev
DB_PASSWORD=dev123
```

Dentro do container PHP, o host do banco nao deve ser `localhost`. Ele deve ser `mysql`, que e o nome do servico definido no `docker-compose.yml`.

## URL de acesso

Use:

```text
http://localhost:8000/serviceDesk/public/login
```

ou:

```text
http://localhost:8000/serviceDesk/public/
```

## Ordem atual das migrations

Ao recriar o banco no DBeaver, execute as migrations nesta ordem:

```text
001_create_perfis_table.sql
002_create_clientes_table.sql
003_create_usuarios_table.sql
004_create_cliente_usuarios_table.sql
005_create_categorias_table.sql
006_create_ordens_servico_table.sql
007_create_comentarios_ordem_table.sql
```

Relacionamentos importantes:

```text
usuarios.perfil_id -> perfis.id
usuarios.cliente_id -> clientes.id
cliente_usuarios.cliente_id -> clientes.id
cliente_usuarios.usuario_id -> usuarios.id
ordens_servico.cliente_id -> clientes.id
ordens_servico.categoria_id -> categorias.id
ordens_servico.tecnico_id -> usuarios.id
comentarios_ordem.ordem_servico_id -> ordens_servico.id
comentarios_ordem.usuario_id -> usuarios.id
```

A tabela `cliente_usuarios` permite que um cliente tenha vários usuários/contatos com acesso ao sistema. O campo `usuarios.cliente_id` mantém o vínculo principal usado pelas permissões do perfil cliente.

A tabela `comentarios_ordem` possui o campo:

```text
visibilidade ENUM('publica', 'interna')
```

Esse campo será usado na implementação de comentários para separar comentários visíveis ao cliente de observações internas da equipe.

## Usuario inicial

O seed `database/seeds/usuarios.sql` cria um usuario administrador inicial:

```text
E-mail: admin@example.com
Senha: admin123
```

Antes de usar o login, importe as migrations e seeds no banco `devdb`.

## Validacoes realizadas

Foram executadas validacoes de sintaxe PHP nos arquivos alterados com:

```bash
php -l
```

Tambem foi testado via `curl` que as URLs principais retornam HTML:

```text
http://localhost:8000/serviceDesk/public/
http://localhost:8000/serviceDesk/public/login
```

Ambas retornaram:

```text
200 text/html; charset=UTF-8
```

## Checklist de migracao para XAMPP no Windows

Use este passo a passo quando quiser rodar o ServiceDesk fora do ambiente Docker, por exemplo em um XAMPP local no Windows.

### 1. Copiar o projeto

- Copie a pasta inteira do projeto para o diretorio `htdocs` do XAMPP.
- Mantenha a estrutura original, incluindo as pastas `app`, `public`, `storage`, `vendor` e `database`.
- O ponto de entrada da aplicacao continua sendo a pasta `public`.

### 2. Ajustar o Apache

- Confirme que o Apache do XAMPP esta ativo.
- Verifique se o modulo `mod_rewrite` esta habilitado.
- Garanta que o `AllowOverride` esteja permitido para a pasta do projeto, para que o `.htaccess` funcione.
- Se a aplicacao estiver em uma subpasta, confirme que a URL base esta coerente com esse caminho.

### 3. Revisar o `.env`

- Atualize `APP_URL` para a URL real do ambiente local.
- Ajuste os dados do banco para o MySQL do XAMPP:
  - `DB_HOST=127.0.0.1` ou `localhost`
  - `DB_PORT=3306`
  - `DB_DATABASE=...`
  - `DB_USERNAME=...`
  - `DB_PASSWORD=...`
- Se necessario, ajuste `APP_NAME` e `APP_DESCRIPTION`.

Exemplo:

```env
APP_NAME="ServiceDesk"
APP_URL=http://localhost/ServiceDesk/public
APP_DESCRIPTION="Aplicacao web destinada ao gerenciamento de ordens de servico em ambientes corporativos."

DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=servicedesk
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Criar o banco no MySQL do XAMPP

- Abra o phpMyAdmin ou o DBeaver conectado ao MySQL local.
- Crie o banco definido no `.env`.
- Execute as migrations na ordem correta.
- Em seguida, importe os seeds, se quiser os dados iniciais.

### 5. Conferir o banco

- Verifique se as tabelas foram criadas com os relacionamentos esperados.
- Confirme se `usuarios.cliente_id` aceita `NULL`.
- Confirme se `storage/logs` esta gravavel.
- Confirme se os `UNIQUE` de `categorias.nome`, `clientes.documento` e `clientes.email` continuam ativos.

### 6. Testar a aplicacao

- Acesse a URL configurada em `APP_URL`.
- Teste o login com o usuario administrador inicial, se o seed tiver sido importado.
- Navegue por:
  - dashboard
  - clientes
  - usuarios
  - categorias
  - ordens de servico
- Verifique se as rotas amigaveis estao funcionando.

### 7. Validar permissões de escrita

- Confirme que a pasta `storage` e, principalmente, `storage/logs` permitem escrita.
- Se necessario, ajuste permissões no Windows ou no ambiente local para evitar falhas ao registrar logs.

### 8. Conferir erros comuns

- Se a tela baixar um arquivo PHP em vez de abrir a pagina, o Apache ou o rewrite provavelmente nao esta configurado corretamente.
- Se aparecer 404 nas rotas amigaveis, revise o `.htaccess` e o `AllowOverride`.
- Se o login falhar por conexao, revise o host, o usuario e a senha do banco no `.env`.

### 9. Limpar e reiniciar quando necessario

- Depois de mudar o `.env`, reinicie o Apache.
- Se alterar o banco, atualize as tabelas antes de testar novamente.
- Se o cache do navegador atrapalhar, abra em aba anônima para validar o comportamento real.

### Resumo rapido

Se você copiar a pasta, apontar o Apache para `public`, ajustar o `.env`, criar o banco e importar as migrations, o projeto deve funcionar no XAMPP sem depender do Docker.

## Checklist operacional para XAMPP

Use este bloco se você quiser seguir uma sequência mais prática, sem precisar interpretar os passos anteriores.

### Passo a passo direto

1. Copie a pasta do projeto para algo como:

```text
C:\xampp\htdocs\ServiceDesk
```

2. Confirme que o Apache e o MySQL do XAMPP estão iniciados no painel de controle.

3. Abra o arquivo `.env` e ajuste os dados do ambiente local:

```env
APP_NAME="ServiceDesk"
APP_URL=http://localhost/ServiceDesk/public
APP_DESCRIPTION="Aplicacao web destinada ao gerenciamento de ordens de servico em ambientes corporativos."

DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=servicedesk
DB_USERNAME=root
DB_PASSWORD=
```

4. Crie o banco `servicedesk` no MySQL local.

5. Execute as migrations na ordem correta:

```text
001_create_perfis_table.sql
002_create_clientes_table.sql
003_create_usuarios_table.sql
004_create_cliente_usuarios_table.sql
005_create_categorias_table.sql
006_create_ordens_servico_table.sql
007_create_comentarios_ordem_table.sql
```

6. Importe os seeds, se quiser os dados iniciais.

7. Abra no navegador:

```text
http://localhost/ServiceDesk/public
http://localhost/ServiceDesk/public/login
```

8. Faça login com o usuário administrador inicial:

```text
admin@example.com
admin123
```

### Se o projeto estiver em subpasta

Se você não copiar o projeto diretamente para `htdocs`, mas para uma subpasta maior, a regra é simples: a `APP_URL` precisa refletir exatamente o caminho real até `public`.

Exemplo:

```text
C:\xampp\htdocs\meus-projetos\ServiceDesk
```

Nesse caso, a URL tende a ficar assim:

```text
http://localhost/meus-projetos/ServiceDesk/public
```

Então, sempre troque o valor de `APP_URL` para bater com a estrutura real do seu Windows.

### Comandos úteis no XAMPP

- Iniciar Apache e MySQL pelo painel do XAMPP.
- Reiniciar o Apache depois de mudar o `.env` ou o `.htaccess`.
- Abrir o banco no phpMyAdmin em:

```text
http://localhost/phpmyadmin
```

### Sinais de que algo ficou fora do lugar

- Se a URL abrir download de arquivo PHP, o Apache não está processando `index.php` como entrada principal.
- Se as rotas amigáveis derem 404, revise o `.htaccess` e o `mod_rewrite`.
- Se o login não conectar, revise `DB_HOST`, `DB_DATABASE`, `DB_USERNAME` e `DB_PASSWORD`.
- Se os logs não forem gravados, verifique a permissão da pasta `storage/logs`.

## Roteiro de implantação no cPanel

Use este roteiro quando você quiser publicar o ServiceDesk em uma hospedagem compartilhada com cPanel.

### 1. Confirmar a estrutura da hospedagem

- Verifique se o plano oferece PHP, MySQL, File Manager ou FTP.
- Confirme se é possível apontar o site para a pasta `public`.

### 2. Criar domínio ou subdomínio

- Crie o domínio principal, se for o site final.
- Ou crie um subdomínio para testes, como `teste.seudominio.com`.

### 3. Enviar os arquivos

- Suba o projeto pelo File Manager ou por FTP.
- Preserve a estrutura original das pastas.
- A entrada pública da aplicação continua sendo a pasta `public`.

### 4. Apontar o site para `public`

- O ideal é que o document root do site aponte diretamente para:

```text
/public
```

- Isso garante que o `index.php` do front controller seja executado corretamente.

### 5. Criar o banco de dados

- Crie o banco MySQL no painel.
- Crie também um usuário para esse banco.
- Associe o usuário ao banco com permissão total.

### 6. Importar migrations e seeds

- Abra o phpMyAdmin.
- Selecione o banco criado.
- Importe as migrations na ordem correta.
- Depois importe os seeds, se quiser os dados iniciais.

### 7. Ajustar o `.env`

- Atualize a URL pública.
- Atualize os dados do banco.
- Se necessário, ajuste nome e descrição do sistema.

Exemplo:

```env
APP_NAME="ServiceDesk"
APP_URL=https://seudominio.com
APP_DESCRIPTION="Aplicacao web destinada ao gerenciamento de ordens de servico em ambientes corporativos."

DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=nome_do_banco
DB_USERNAME=usuario_do_banco
DB_PASSWORD=senha_do_banco
```

### 8. Verificar permissões de escrita

- Garanta que as pastas `storage/logs`, `storage/cache`, `storage/sessions` e `storage/tmp` sejam graváveis.

### 9. Testar a aplicação

- Acesse a URL publicada.
- Teste login, dashboard, clientes, categorias e ordens de serviço.
- Confirme se as rotas protegidas funcionam.

### 10. Revisar os erros mais comuns

- Se a página baixar um arquivo PHP, o document root provavelmente não está apontando para `public`.
- Se as rotas amigáveis falharem, revise a configuração da hospedagem.
- Se o login não conectar, confira credenciais do banco e `APP_URL`.
- Se os logs não forem gravados, revise permissões de escrita em `storage`.
