# Consulta Processual

Aplicação para pesquisa e acompanhamento de processos judiciais,
com filtros combinados, indicadores de situação e visualização
do histórico de movimentações.

![Demonstração da consulta processual](docs/demo.gif)

## Tecnologias

- PHP 8.5 / Symfony 7.4 LTS
- MySQL 8.4 e Doctrine ORM
- Twig, Bootstrap 5 e Sass
- Stimulus e AssetMapper
- PHPUnit

## Instalação e execução

### Pré-requisitos

- PHP >= 8.4.1 (testado com 8.5.14)
- Composer
- MySQL
- Git
- Extensão PHP `pdo_mysql` e demais extensões do `composer.lock`

### 1. Clonar o repositório

```bash
git clone https://github.com/ehurafa/consulta-processual.git
cd consulta-processual
```

### 2. Instalar as dependências

```bash
composer check-platform-reqs --lock
composer install
```

### 3. Configurar o banco de dados

Execute os comandos abaixo com um usuário administrativo do MySQL:

```sql
CREATE DATABASE consulta_processual CHARACTER SET utf8mb4;
CREATE USER 'consulta_processual_app'@'127.0.0.1' IDENTIFIED BY 'SENHA';
GRANT ALL PRIVILEGES ON consulta_processual.* TO 'consulta_processual_app'@'127.0.0.1';
```

Crie o arquivo `.env.local` na raiz do projeto:

```dotenv
DATABASE_URL="mysql://consulta_processual_app:SENHA@127.0.0.1:3306/consulta_processual?serverVersion=8.4.13&charset=utf8mb4"
```

Substitua `SENHA` por uma senha local longa, aleatória e somente com
letras e números, e ajuste a porta e a versão do MySQL conforme seu
ambiente.

O arquivo `.env.local` não deve ser versionado.

### 4. Preparar o banco de dados

```bash
php bin/console doctrine:migrations:migrate
php bin/console doctrine:fixtures:load
```

> As fixtures substituem os registros existentes.
> Execute-as somente em ambiente de desenvolvimento.

São carregados 12 processos fictícios, 3 situações,
6 partes e 36 movimentações.

### 5. Compilar os estilos e iniciar a aplicação

```bash
php bin/console sass:build
php -S 127.0.0.1:8000 -t public
```

Acesse <http://127.0.0.1:8000>.

## Testes

```bash
php bin/phpunit
```

Os testes unitários verificam o retorno de consultas vazias,
o detalhamento de processos inexistentes e a organização
dos resultados e indicadores.

### Cenários de validação

- Buscar por `Maria da Silva` para retornar processos associados à parte.
- Buscar por `Inexistente` para visualizar o estado vazio.
- Simular perda de conexão pelo DevTools e repetir a consulta.
- Interromper temporariamente o MySQL de desenvolvimento para
  verificar o tratamento de indisponibilidade e o retorno HTTP 503.

Após simular a falha, restabeleça a conexão e utilize a ação
**Tentar novamente**.

## Arquitetura

| Camada | Responsabilidade |
| --- | --- |
| Controller | Requisições HTTP e tratamento de exceções |
| Service | Organização dos dados e cálculo dos indicadores |
| Repository | Consultas e acesso ao banco de dados |
| Entity | Representação do modelo de domínio |
| Twig | Renderização de templates e componentes |
| Stimulus | Interações assíncronas e atualização do DOM |

## Modelo de dados

```mermaid
erDiagram
    CLASSE ||..o{ PROCESSO : classifica
    ASSUNTO ||..o{ PROCESSO : categoriza
    SITUACAO ||..o{ PROCESSO : identifica
    PROCESSO ||..o{ MOVIMENTACAO : possui
    TIPO_MOVIMENTO ||..o{ MOVIMENTACAO : classifica
    PROCESSO ||..o{ PROCESSO_PARTE : possui
    PARTE ||..o{ PROCESSO_PARTE : participa
    POLO ||..o{ PROCESSO_PARTE : identifica

    ASSUNTO {
        int id PK
        varchar(200) descricao
    }
    CLASSE {
        int id PK
        varchar(100) descricao
    }
    MOVIMENTACAO {
        int id PK
        datetime data_movimentacao
        longtext descricao
        int processo_id FK
        int tipo_movimento_id FK
    }
    PARTE {
        int id PK
        varchar(200) nome
        varchar(2) tipo
        varchar(20) cpf_cnpj "NULL"
        varchar(1) advogado
    }
    POLO {
        int id PK
        varchar(50) descricao
    }
    PROCESSO {
        int id PK
        varchar(30) numero_processo
        date data_distribuicao
        datetime data_ultima_mov
        longtext descricao "NULL"
        int classe_id FK
        int assunto_id FK
        int situacao_id FK
    }
    PROCESSO_PARTE {
        int id PK
        int processo_id FK
        int parte_id FK
        int polo_id FK
    }
    SITUACAO {
        int id PK
        varchar(50) descricao
    }
    TIPO_MOVIMENTO {
        int id PK
        varchar(200) descricao
    }
```

Campos marcados com `NULL` são opcionais; os demais são obrigatórios. As linhas tracejadas indicam relacionamentos não identificadores: cada tabela tem seu próprio `id`. A referência é a migration, que também cria a tabela de infraestrutura `messenger_messages`, omitida aqui.

## Decisões técnicas

- Separação de responsabilidades entre controller, service
  e repositories.
- Consultas em lote para evitar o problema N+1.
- Componentes Twig reutilizáveis e estilos organizados
  com Sass, Bootstrap e BEM.
- Atualizações assíncronas com Stimulus, utilizando
  fragmentos HTML renderizados pelo servidor.
- AssetMapper para gerenciamento dos assets,
  sem dependência de Node.js.
- Migrations e fixtures para reprodução do ambiente de desenvolvimento.

## Limitações

A aplicação possui finalidade demonstrativa e utiliza
exclusivamente dados fictícios. A consulta não possui paginação,
e a funcionalidade de favoritos não integra o escopo inicial.

**Tempo de desenvolvimento:** 31 horas