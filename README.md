# ServiceDesk: o gerenciador de chamados

O ServiceDesk é uma aplicação web para gerenciar ordens de serviço, clientes, técnicos, comentários, anexos e indicadores operacionais de atendimento em ambiente corporativo.

## Índice
- [O que o Service Desk oferece][#-o-que-o-servicedesk-oferece]
- [Tecnologia](#tecnologia)
- [Dependências e ambiente](#dependências-e-ambiente)
- [Instalação das dependências](#instalação-das-dependências)
- [Observação importante sobre o ambiente WSL/Docker](#observação-importante-sobre-o-ambiente-wsldocker)
- [Configuração do arquivo .env](#configuração-do-arquivo-env)
- [URL de acesso](#url-de-acesso)
  - [URL de acesso](#url-de-acesso-1)
  - [Criando o banco de dados: migrations](#criando-o-banco-de-dados-migrations)
- [Credenciais iniciais (por padrão)](#credenciais-iniciais-por-padrão)
- [Organização dos diretórios](#organização-dos-diretórios)
  - [Estrutura de diretórios](#estrutura-de-diretórios)
    - [Principais pastas](#principais-pastas)
  - [Arquitetura MVC](#arquitetura-mvc)
    - [Fluxo básico de uma requisição](#fluxo-básico-de-uma-requisição)
    - [Exemplo prático](#exemplo-prático)
- [Perfis e permissões](#perfis-e-permissões)
- [Dashboard, gráficos e relatórios](#dashboard-gráficos-e-relatórios)
  - [Dashboard](#dashboard)
  - [Gráficos](#gráficos)
  - [Relatórios](#relatórios)
- [Problemas comuns](#problemas-comuns)
  - [Erro 404 ao acessar páginas internas](#erro-404-ao-acessar-páginas-internas)
  - [Página carrega, mas CSS ou JS não aparece](#página-carrega-mas-css-ou-js-não-aparece)
  - [Erro de conexão com o banco](#erro-de-conexão-com-o-banco)
  - [Tabelas não existem](#tabelas-não-existem)
  - [Erro ao rodar a migration 12](#erro-ao-rodar-a-migration-12)
  - [Login não funciona](#login-não-funciona)
  - [Upload de anexos retorna erro 500](#upload-de-anexos-retorna-erro-500)
  - [Upload não aceita o arquivo](#upload-não-aceita-o-arquivo)
  - [Arquivo anexado não baixa](#arquivo-anexado-não-baixa)
  - [Gráficos não aparecem](#gráficos-não-aparecem)
  - [Composer/vendor ausente](#composervendor-ausente)
  - [Alterações no `.env` não parecem surtir efeito](#alterações-no-env-não-parecem-surtir-efeito)
  - [DER do banco de dados](#der-do-banco-de-dados)
    - [Observações sobre relacionamentos](#observações-sobre-relacionamentos)
- [Fluxo MVC da requisição](#fluxo-mvc-da-requisição)
- [Ciclo de vida da ordem de serviço](#ciclo-de-vida-da-ordem-de-serviço)

# O que o ServiceDesk oferece

- Login e logout de usuários.
- Controle de acesso por perfil: administrador, técnico e cliente.
- Cadastro e gerenciamento de clientes.
- Cadastro e gerenciamento de usuários.
- Cadastro e gerenciamento de categorias de serviço.
- Abertura, consulta e edição de ordens de serviço.
- Atribuição de técnico, status e prioridade nas ordens.
- Comentários em ordens, com visibilidade pública ou interna.
- Histórico/auditoria de comentários criados, editados e excluídos.
- Upload, download e exclusão controlada de anexos nas ordens.
- Dashboard com indicadores operacionais.
- Página de gráficos com dados por status, prioridade, mês, categoria, técnico e cliente.
- Relatórios operacionais com filtros por período, status, cliente, técnico, categoria e prioridade.



# Tecnologia

Tecnologias usadas no ServiceDesk são:

- **PHP** com estrutura MVC própria.
- **MySQL** para banco de dados.
- **PDO** para acesso ao banco.
- **Composer** para autoload e dependências.
- **vlucas/phpdotenv** para carregar variáveis do `.env`.
- **Bootstrap 5** para interface.
- **JavaScript** para interações no frontend.
- **Chart.js** para gráficos.
- **HTML e CSS** para views e layout.
- **Docker / Docker Compose** no ambiente local.
- **Nginx** como servidor web no Docker.
- **PHP-FPM** para executar o PHP no container.
- **CSRF token** e sessões PHP para segurança dos formulários.

# Dependências e ambiente

**Composer/PHP**

- `vlucas/phpdotenv` `^5.6`: carrega variáveis do arquivo `.env`.
- Dependências transitivas instaladas por ela:
  - `phpoption/phpoption`
  - `graham-campbell/result-type`
  - `symfony/polyfill-ctype`
  - `symfony/polyfill-mbstring`
  - `symfony/polyfill-php80`

**Frontend**

- `Bootstrap 5.3.3`: usado via CDN nos layouts.
- `Chart.js 4.5.1`: baixado localmente em `public/assets/js/chart.umd.min.js`.

**Ambiente**

- PHP `>= 8.1`
- MySQL 8
- Nginx
- PHP-FPM
- Docker / Docker Compose

# Instalação das dependências



Navegue pelo Ubuntu instalado pelo wsl e vá até a pasta para armazenamento de projetos (no caso do ambiente original, devWeb2\www). Transfira para lá a pasta raiz deste projeto, entre nela via linha de comando e execute:



````bash

composer install
````

Esse comando lê o arquivo composer.json e instala as dependências na pasta vendor/

Se alterar o composer.json rode:

````bash
composer dump-autoload
````

Para atualizar as dependências para versões mais novas compatíveis:

````bash
composer update
````

# Observação importante sobre o ambiente WSL/Docker

**Resumo:** 

Altere o arquivo de configuração do nginx em:

````
{caminho}/devWeb2/nginx/default.conf
````

E adicione um bloco antes do locatiion / genérico

````nginx
location /serviceDesk/public {
    try_files $uri $uri/ /serviceDesk/public/index.php?$query_string;
}
````

Para que o projeto funcione corretamente no ambiente original de desenvolvimento.



**Explicação completa:**

No ambiente Docker original, antes dos ajustes feitos para este projeto, o Nginx estava configurado para servir a pasta `www` inteira:

```nginx
root /var/www/html;
index index.php index.html;
```

Como a pasta `www` contem vários projetos, acessar:

```text
http://localhost:8000
```

mostra uma listagem das pastas disponíveis. A partir dessa listagem, é possivel clicar em `serviceDesk` e navegar até `public`.

Porém, isso não e suficiente para uma aplicação MVC funcionar corretamente.

Este projeto usa um front controller:

```text
public/index.php
```

Isso significa que as rotas da aplicação, como:

```text
/serviceDesk/public/login
/serviceDesk/public/dashboard
/serviceDesk/public/clientes
/serviceDesk/public/ordens
```

não correspondem a arquivos ou pastas reais dentro do projeto. Elas devem ser enviadas para o `public/index.php`, e o roteador PHP decide qual controller executar.

Com a configuração original do Nginx, ao acessar:

```text
http://localhost:8000/serviceDesk/public/login
```

o Nginx tentava encontrar fisicamente algo como:

```text
/var/www/html/serviceDesk/public/login
/var/www/html/serviceDesk/public/login/index.php
```

Como esse arquivo/pasta não existe, o resultado era erro 404.

Portanto, alguém com o ambiente original não consegue fazer este projeto funcionar completamente apenas copiando a pasta `serviceDesk` para dentro de `www` e acessando:

```text
http://localhost:8000/serviceDesk/public/
```

A página inicial pode até carregar em alguns casos, porque existe um `public/index.php`, mas qualquer rota amigável, redirecionamento ou envio do formulário de login tende a falhar sem a regra especifica do Nginx.

Com isso, quando você acessa uma rota como:

```
http://localhost:8000/serviceDesk/public/ordens
http://localhost:8000/serviceDesk/public/dashboard
```

o Nginx não tenta procurar uma pasta física chamada `ordens` ou `dashboard`. Em vez disso, ele envia a requisição para:

```
/serviceDesk/public/index.php
```

e o roteador PHP decide qual controller executar. Isso evita o erro 404 nas páginas internas.

# Configuração do arquivo .env

Para configurar o `.env` do ServiceDesk, crie um arquivo chamado `.env` na raiz do projeto:

```
/home/natan/devWeb2/devWeb2/www/serviceDesk/.env
```

Você pode usar o `.env.example` como base.

Exemplo para o ambiente Docker atual:

```
APP_NAME="ServiceDesk"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000/serviceDesk/public
APP_TIMEZONE=America/Sao_Paulo
APP_DESCRIPTION="Aplicação web destinada ao gerenciamento de ordens de serviço em ambientes corporativos."

DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=devdb
DB_USERNAME=dev
DB_PASSWORD=

SESSION_NAME=ordens_servico_session
SESSION_LIFETIME=120

PASSWORD_COST=12

LOG_CHANNEL=file
LOG_LEVEL=debug
```

Pontos importantes:

- `APP_URL` deve refletir exatamente a URL usada no navegador.
- No Docker, `DB_HOST` deve ser `mysql`, porque esse é o nome do serviço no `docker-compose.yml`.
- `DB_DATABASE`, `DB_USERNAME` e `DB_PASSWORD` devem bater com o que foi definido no MySQL do ambiente.
- `APP_DEBUG=true` é útil em desenvolvimento; em produção, use `false`.

Depois de criar ou alterar o `.env`, reinicie os containers ou o servidor PHP/Nginx para garantir que a aplicação leia as novas configurações.

# URL de acesso

## URL de acesso

Use:

```text
http://localhost:8000/serviceDesk/public/login
```

ou:

```text
http://localhost:8000/serviceDesk/public/
```

## Criando o banco de dados: migrations

* Abra o banco no DBeaver.

* Na pasta do Service Desk, vá para as migrations e execute os arquivos nesta ordem: 

  ````
  database/migrations
  ````

```
001_create_perfis_table.sql
002_create_clientes_table.sql
003_create_usuarios_table.sql
004_create_cliente_usuarios_table.sql
005_create_categorias_table.sql
006_create_ordens_servico_table.sql
007_create_comentarios_ordem_table.sql
008_create_comentarios_ordem_historico_table.sql
009_add_performance_indexes.sql
010_add_unique_constraints_clients_categories.sql
011_create_ordem_servico_anexos_table.sql
012_add_user_foreign_keys_to_comentarios_ordem_historico.sql
```

* Depois vá para a pasta de seeds e execute, nesta ordem:

```
database/seeds
```

```
perfis.sql
categorias.sql
usuarios.sql
```

* Após executar tudo, atualize o banco no DBeaver e confirme que existem tabelas como:

```
perfis
clientes
usuarios
cliente_usuarios
categorias
ordens_servico
comentarios_ordem
comentarios_ordem_historico
ordem_servico_anexos
```

# Credenciais iniciais (por padrão)

```
E-mail: admin@example.com
Senha: admin123
```

# Organização dos diretórios

## Estrutura de diretórios

O ServiceDesk segue uma organização baseada em MVC, separando responsabilidades entre regras de negócio, acesso a dados, interface e arquivos públicos.

```text
serviceDesk/
├─ app/
│  ├─ Controllers/
│  ├─ Core/
│  ├─ Helpers/
│  ├─ Middlewares/
│  ├─ Models/
│  └─ Views/
├─ config/
├─ database/
│  ├─ migrations/
│  └─ seeds/
├─ public/
│  ├─ assets/
│  │  ├─ css/
│  │  └─ js/
│  └─ index.php
├─ storage/
│  ├─ cache/
│  ├─ logs/
│  ├─ sessions/
│  ├─ tmp/
│  └─ uploads/
├─ vendor/
├─ .env
├─ .env.example
├─ composer.json
└─ index.php
```

### Principais pastas

- `app/Controllers`: recebe as requisições, valida dados, aciona models e escolhe qual view será renderizada.
- `app/Models`: concentra consultas e persistência no banco de dados.
- `app/Views`: contém as telas HTML/PHP exibidas ao usuário.
- `app/Core`: reúne classes centrais da aplicação, como roteador, sessão, autenticação, banco de dados, CSRF e tratamento de erros.
- `app/Helpers`: contém funções auxiliares globais, como geração de URLs, mensagens flash e permissões.
- `app/Middlewares`: valida regras antes da execução dos controllers, como autenticação e perfil de acesso.
- `config`: guarda configurações e o mapa de rotas.
- `database/migrations`: contém os scripts SQL para criação e alteração das tabelas.
- `database/seeds`: contém dados iniciais, como perfis, categorias e usuário administrador.
- `public`: é o ponto de entrada público da aplicação. O arquivo `public/index.php` atua como front controller.
- `public/assets`: contém CSS, JavaScript e bibliotecas frontend usadas pela interface.
- `storage`: armazena arquivos gerados pela aplicação, como logs, cache, sessões, temporários e uploads privados.
- `vendor`: contém as dependências instaladas pelo Composer.

## Arquitetura MVC

O projeto utiliza uma estrutura MVC simples, criada em PHP puro.

MVC significa:

- **Model**: representa os dados e as operações com o banco.
- **View**: representa a interface exibida ao usuário.
- **Controller**: coordena a requisição, aplica regras de negócio e decide qual resposta entregar.

### Fluxo básico de uma requisição

1. O navegador acessa uma URL, por exemplo:

```
/ordens/show?id=1
```

1. A requisição entra por:

```
public/index.php
```

1. O `Router` compara a URL com as rotas definidas em:

```
config/routes.php
```

1. O middleware verifica autenticação e perfil, quando necessário.
2. O controller correspondente é executado, por exemplo:

```
OrdemServicoController
```

1. O controller consulta ou altera dados usando os models.
2. A view é renderizada com os dados recebidos.

### Exemplo prático

Para abrir a tela de detalhes de uma ordem:

- A rota está em `config/routes.php`.
- O controller usado é `app/Controllers/OrdemServicoController.php`.
- Os dados vêm de models como `OrdemServico`, `ComentarioOrdem` e `OrdemServicoAnexo`.
- A interface é renderizada em `app/Views/ordens/show.php`.

Essa separação ajuda a manter o projeto mais organizado, facilitando manutenção, testes e evolução das funcionalidades.



# Perfis e permissões

O ServiceDesk possui controle de acesso por perfil. Cada usuário autenticado pertence a um perfil, e esse perfil define quais áreas e ações do sistema podem ser acessadas.

Os perfis são:

- **Administrador** (acesso total ao sistema)
- **Técnico** (acesso às ordens atribuídas a ele)
- **Cliente** (possui acesso limitado às ordens vinculadas ao seu cadastro de cliente.)

As permissões são aplicadas por rotas, middlewares e validações nos controllers. Além disso, algumas telas ocultam botões e ações conforme o perfil do usuário logado.

| Recurso / Ação                         | Administrador | Técnico | Cliente |
| -------------------------------------- | ------------: | ------: | ------: |
| Acessar dashboard                      |           Sim |     Sim |     Sim |
| Acessar gráficos                       |           Sim |     Sim |     Sim |
| Gerenciar clientes                     |           Sim |     Não |     Não |
| Gerenciar usuários                     |           Sim |     Não |     Não |
| Gerenciar categorias                   |           Sim |     Não |     Não |
| Abrir ordem                            |           Sim |     Não |     Sim |
| Visualizar todas as ordens             |           Sim |     Não |     Não |
| Visualizar ordens atribuídas           |           Sim |     Sim |     Não |
| Visualizar ordens do cliente           |           Sim |     Não |     Sim |
| Editar ordem                           |           Sim | Parcial |     Não |
| Alterar status da ordem                |           Sim |     Sim |     Não |
| Visualizar comentários públicos        |           Sim |     Sim |     Sim |
| Visualizar comentários internos        |           Sim |     Sim |     Não |
| Criar comentários                      |           Sim |     Sim |     Sim |
| Editar/excluir comentários próprios    |           Sim |     Sim |     Sim |
| Excluir comentários de outros usuários |           Sim |     Não |     Não |
| Enviar anexos                          |           Sim |     Sim |     Sim |
| Baixar anexos                          |           Sim |     Sim |     Sim |
| Excluir anexos próprios                |           Sim |     Sim |     Sim |
| Excluir anexos de outros usuários      |           Sim |     Não |     Não |
| Acessar relatórios                     |           Sim |     Não |     Não |

# Dashboard, gráficos e relatórios

O ServiceDesk possui áreas de acompanhamento operacional para ajudar na visualização do volume de ordens, situação dos atendimentos e desempenho geral do suporte.

Essas áreas respeitam o perfil do usuário logado. Assim, administradores visualizam dados gerais do sistema, técnicos visualizam dados relacionados às ordens atribuídas a eles, e clientes visualizam dados das ordens vinculadas ao seu cadastro.

### Dashboard

O dashboard é a tela inicial após o login.

Ele apresenta indicadores rápidos sobre as ordens de serviço, como:

- Ordens abertas.
- Ordens em atendimento.
- Ordens concluídas.
- Total de ordens no escopo do usuário.
- Total de clientes cadastrados, no caso do administrador.
- Ordens sem técnico atribuído, no caso do administrador.

Também há uma área de ações rápidas, com atalhos para funcionalidades importantes, como:

- Abrir nova ordem.
- Consultar ordens.
- Ver gráficos.
- Gerenciar clientes.
- Gerenciar usuários.
- Gerenciar categorias.
- Ver ordens sem técnico.

### Gráficos

A área de gráficos fica em uma seção própria do menu lateral.

Ela apresenta visualizações geradas com Chart.js, usando os dados das ordens de serviço cadastradas no sistema.

Gráficos disponíveis:

- **Ordens por status**: mostra a quantidade de ordens abertas, em atendimento, aguardando cliente, concluídas e canceladas.
- **Ordens por prioridade**: mostra a distribuição das ordens entre baixa, média, alta e urgente.
- **Evolução mensal de ordens**: mostra o volume de ordens abertas nos últimos meses.
- **Ordens por categoria**: mostra quais categorias concentram mais ordens.
- **Ordens por técnico**: mostra a distribuição das ordens entre técnicos e também ordens sem técnico atribuído. Esse gráfico não é exibido para usuários com perfil técnico.
- **Volume por cliente**: mostra quais clientes possuem maior volume de ordens no escopo atual.

Os gráficos respeitam o escopo de acesso:

- Administradores visualizam dados gerais.
- Técnicos visualizam dados das ordens atribuídas a eles.
- Clientes visualizam dados das ordens do seu cliente vinculado.

### Relatórios

A área de relatórios é voltada para análise mais detalhada das ordens de serviço.

Ela está disponível para usuários administradores e permite filtrar os registros por critérios como:

- Status.
- Cliente.
- Técnico.
- Categoria.
- Prioridade.
- Data inicial.
- Data final.
- Apenas ordens concluídas.

Com esses filtros, o administrador pode consultar informações operacionais mais específicas, como:

- Total de ordens encontradas.
- Quantidade de ordens concluídas.
- Ordens sem técnico.
- Tempo médio de conclusão.
- Lista detalhada das ordens filtradas.

Essa área é útil para acompanhamento gerencial, análise de produtividade e identificação de gargalos no atendimento.



# Problemas comuns

Esta seção reúne erros frequentes durante a instalação, configuração e uso do ServiceDesk.

### Erro 404 ao acessar páginas internas

Exemplo:

```text
http://localhost:8000/serviceDesk/public/dashboard
http://localhost:8000/serviceDesk/public/ordens
```

**Causa provável:**

O Nginx não está redirecionando rotas amigáveis para o `public/index.php`.

**Solução:**

Confira se o arquivo `nginx/default.conf` possui o bloco:

```
location /serviceDesk/public {
    try_files $uri $uri/ /serviceDesk/public/index.php?$query_string;
}
```

Depois recarregue o Nginx:

```
docker compose exec nginx nginx -t
docker compose exec nginx nginx -s reload
```

### Página carrega, mas CSS ou JS não aparece

Causa provável:

O `APP_URL` no `.env` não corresponde à URL real usada no navegador.

**Solução:**

No ambiente Docker atual, use:

```
APP_URL=http://localhost:8000/serviceDesk/public
```

Depois reinicie o ambiente ou recarregue a aplicação.

### Erro de conexão com o banco

Causa provável:

Credenciais incorretas no `.env` ou container MySQL parado.

No Docker, a configuração esperada é:

```
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=devdb
DB_USERNAME=dev
DB_PASSWORD=dev123
```

Verifique se os containers estão rodando:

```
docker compose ps
```

### Tabelas não existem

Causa provável:

As migrations ainda não foram executadas.

**Solução:**

Execute os arquivos da pasta:

```
database/migrations
```

na ordem numérica.

Depois execute as seeds da pasta:

```
database/seeds
```

na ordem:

```
perfis.sql
categorias.sql
usuarios.sql
```

### Erro ao rodar a migration 12

Erro possível:

```
SQL Error [1061] [42000]: Duplicate key name 'idx_comentarios_historico_autor_original'
```

Causa provável:

O índice já foi criado em uma tentativa anterior.

**Solução:**

Use a versão atualizada da migration `012`, que não recria esse índice manualmente.

Se aparecer erro de constraint duplicada, significa que as FKs já foram aplicadas nesse banco e a migration pode ser ignorada para esse ambiente.

### Login não funciona

Causas prováveis:

- Seeds não foram executadas.
- Usuário administrador não existe.
- Senha ou e-mail digitados incorretamente.
- Banco configurado errado no `.env`.

Usuário inicial esperado:

```
E-mail: admin@example.com
Senha: admin123
```

### Upload de anexos retorna erro 500

Causa provável:

A pasta de uploads não possui permissão de escrita para o PHP no container.

**Solução:**

Crie a pasta e libere escrita:

```
mkdir -p storage/uploads/ordens
chmod -R 777 storage/uploads
```

No Docker, execute a partir da pasta do projeto ou ajuste o caminho conforme necessário.

### Upload não aceita o arquivo

Causas prováveis:

- Tipo de arquivo não permitido.
- Arquivo maior que 5 MB.
- Arquivo vazio.

Formatos aceitos atualmente:

```
PDF, PNG, JPG, JPEG, TXT, DOCX, XLSX
```

### Arquivo anexado não baixa

Causas prováveis:

- Arquivo físico foi removido de `storage/uploads`.
- Registro existe no banco, mas o arquivo não existe mais no servidor.
- Usuário não tem permissão para acessar a ordem vinculada.

Os anexos não ficam em `public/uploads`. Eles ficam em:

```
storage/uploads
```

e são servidos por rota autenticada.

### Gráficos não aparecem

Causas prováveis:

- Arquivo local do Chart.js ausente.
- JavaScript bloqueado no navegador.
- Erro no carregamento de assets.

Confira se existe:

```
public/assets/js/chart.umd.min.js
```

A página de gráficos usa esse arquivo local, não CDN.

### Composer/vendor ausente

Erro provável:

```
Failed opening required vendor/autoload.php
```

Causa:

As dependências PHP não foram instaladas.

Solução:

Na raiz do projeto, execute:

```
composer install
```

Se alterar o `composer.json`, rode:

```
composer dump-autoload
```

### Alterações no `.env` não parecem surtir efeito

Causas prováveis:

- Ambiente não foi reiniciado.
- Navegador está usando cache.
- URL acessada não corresponde ao `APP_URL`.

Soluções:

- Reinicie os containers.
- Recarregue a página com cache limpo.
- Confirme se `APP_URL` está igual à URL usada no navegador.

## DER do banco de dados

```mermaid
erDiagram
    PERFIS ||--o{ USUARIOS : define
    CLIENTES ||--o{ USUARIOS : vinculo_principal
    CLIENTES ||--o{ CLIENTE_USUARIOS : possui
    USUARIOS ||--o{ CLIENTE_USUARIOS : vincula
    CLIENTES ||--o{ ORDENS_SERVICO : abre
    CATEGORIAS ||--o{ ORDENS_SERVICO : classifica
    USUARIOS |o--o{ ORDENS_SERVICO : atende
    ORDENS_SERVICO ||--o{ COMENTARIOS_ORDEM : possui
    USUARIOS ||--o{ COMENTARIOS_ORDEM : escreve
    ORDENS_SERVICO ||--o{ COMENTARIOS_ORDEM_HISTORICO : audita
    COMENTARIOS_ORDEM |o--o{ COMENTARIOS_ORDEM_HISTORICO : origem
    USUARIOS ||--o{ COMENTARIOS_ORDEM_HISTORICO : executa_acao
    USUARIOS ||--o{ COMENTARIOS_ORDEM_HISTORICO : autor_original
    ORDENS_SERVICO ||--o{ ORDEM_SERVICO_ANEXOS : possui
    USUARIOS ||--o{ ORDEM_SERVICO_ANEXOS : envia

    PERFIS {
        INT id PK
        VARCHAR nome UK
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }

    CLIENTES {
        INT id PK
        VARCHAR nome
        VARCHAR documento UK
        VARCHAR email UK
        VARCHAR telefone
        VARCHAR endereco
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }

    USUARIOS {
        INT id PK
        INT perfil_id FK
        INT cliente_id FK
        VARCHAR nome
        VARCHAR email UK
        VARCHAR senha
        TINYINT ativo
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }

    CLIENTE_USUARIOS {
        INT id PK
        INT cliente_id FK
        INT usuario_id FK
        TIMESTAMP created_at
    }

    CATEGORIAS {
        INT id PK
        VARCHAR nome UK
        TEXT descricao
        TINYINT ativo
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }

    ORDENS_SERVICO {
        INT id PK
        INT cliente_id FK
        INT categoria_id FK
        INT tecnico_id FK
        VARCHAR titulo
        TEXT descricao
        ENUM status
        ENUM prioridade
        DATETIME data_abertura
        DATETIME data_conclusao
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }

    COMENTARIOS_ORDEM {
        INT id PK
        INT ordem_servico_id FK
        INT usuario_id FK
        TEXT comentario
        ENUM visibilidade
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }

    COMENTARIOS_ORDEM_HISTORICO {
        INT id PK
        INT comentario_ordem_id FK
        INT ordem_servico_id FK
        ENUM acao
        INT usuario_id FK
        VARCHAR usuario_nome
        INT autor_original_id FK
        VARCHAR autor_original_nome
        TEXT comentario_anterior
        TEXT comentario_novo
        ENUM visibilidade_anterior
        ENUM visibilidade_nova
        TIMESTAMP created_at
    }

    ORDEM_SERVICO_ANEXOS {
        INT id PK
        INT ordem_servico_id FK
        INT usuario_id FK
        VARCHAR nome_original
        VARCHAR nome_arquivo
        VARCHAR caminho
        VARCHAR mime_type
        INT tamanho
        TIMESTAMP created_at
    }
```

### Observações sobre relacionamentos

- Um `perfil` pode estar associado a vários `usuarios`.
- Um `cliente` pode ter vários `usuarios` vinculados diretamente por `usuarios.cliente_id`.
- A tabela `cliente_usuarios` permite associação adicional entre clientes e usuários.
- Uma `ordem_servico` pertence a um cliente e a uma categoria.
- Uma `ordem_servico` pode ter um técnico responsável, representado por `tecnico_id`.
- Uma ordem pode ter vários comentários.
- Uma ordem pode ter vários anexos.
- O histórico de comentários registra:
  - a ordem relacionada;
  - o comentário de origem, quando ainda existir;
  - o usuário que executou a ação;
  - o autor original do comentário.
- Em `comentarios_ordem_historico`, `comentario_ordem_id` pode ficar `NULL` quando o comentário original for excluído.

# Fluxo MVC da requisição



```mermaid
flowchart TD
    A["Navegador acessa uma URL"] --> B["public/index.php"]
    B --> C["Router"]
    C --> D["Middlewares"]
    D --> E["Controller"]
    E --> F["Model"]
    F --> G["Banco de dados"]
    G --> F
    F --> E
    E --> H["View"]
    H --> I["Resposta HTML"]
```

# Ciclo de vida da ordem de serviço

```mermaid
stateDiagram-v2
    [*] --> Aberta
    Aberta --> EmAtendimento
    EmAtendimento --> AguardandoCliente
    AguardandoCliente --> EmAtendimento
    EmAtendimento --> Concluida
    Aberta --> Cancelada
    EmAtendimento --> Cancelada
    AguardandoCliente --> Cancelada
    Concluida --> [*]
    Cancelada --> [*]
```


[def]: #o-que-o-servicedesk-oferece