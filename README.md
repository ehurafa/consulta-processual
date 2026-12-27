# Consulta Processual

## Sobre o projeto

Aplicação em Symfony para consulta de processos judiciais, em desenvolvimento.

**Estado atual:**

- entidades e relacionamentos do modelo de dados;
- migration inicial do banco;
- fixtures com dados fictícios.

Ainda não há controllers nem telas de consulta.

## Tecnologias utilizadas

| Tecnologia | Versão utilizada |
|---|---|
| PHP | 8.5.14 |
| Composer | 2.11.4 |
| Symfony | 7.4.27 LTS |
| MySQL | 8.4.13 |
| Doctrine ORM | 3.8.0 |
| Twig | 3.32.1 |
| Stimulus Bundle | 3.9.0 |
| Doctrine Fixtures Bundle | 4.3.1 |

## Pré-requisitos

- PHP 8.5.14 (versão testada)
- Extensões PHP: `ctype`, `iconv`, `mbstring`, `dom`, `xml`, `xmlwriter` e `pdo_mysql`
- Composer (testado com 2.11.4)
- Git
- Servidor MySQL instalado e em execução (testado com 8.4.13)
- Um usuário MySQL com permissão sobre o banco `consulta_processual`

> **Sobre a versão do PHP:** há dependências instaladas que exigem PHP 8.4 ou superior (o PHPUnit 13.5 exige 8.4.1 ou superior). O `composer.json` ainda declara `>=8.2`, mas o projeto, com o `composer.lock` atual, não instala em PHP 8.2.

## Instalação

1. Clone o repositório e acesse a pasta do projeto:

   ```bash
   git clone https://github.com/ehurafa/consulta-processual.git
   cd consulta-processual
   ```

2. Verifique se o ambiente atende aos requisitos do `composer.lock`:

   ```bash
   composer check-platform-reqs --lock
   ```

   Esse comando não verifica a extensão `pdo_mysql`, que não está declarada no `composer.lock`. Confira com `php -m`.

3. Instale as dependências:

   ```bash
   composer install
   ```

## Configuração do banco

### 1. Criar o banco e o usuário

Com uma conta administrativa do MySQL, crie o banco e um usuário para a aplicação (troque `SENHA` por uma senha local longa, aleatória e alfanumérica):

```sql
CREATE DATABASE consulta_processual CHARACTER SET utf8mb4;
CREATE USER 'consulta_app'@'127.0.0.1' IDENTIFIED BY 'SENHA';
GRANT ALL PRIVILEGES ON consulta_processual.* TO 'consulta_app'@'127.0.0.1';
```

As permissões valem apenas para esse banco e permitem executar as migrations e carregar as fixtures. Se o MySQL estiver em um contêiner ou em outra máquina, ajuste o host do usuário (`'127.0.0.1'`).

Se você já tiver um usuário com permissão para criar bancos, pode configurar o `.env.local` (passo 2) e usar:

```bash
php bin/console doctrine:database:create --if-not-exists
```

### 2. Configurar as credenciais

Crie o arquivo `.env.local` na raiz do projeto, com os seus dados:

```dotenv
DATABASE_URL="mysql://consulta_app:SENHA@127.0.0.1:3307/consulta_processual?serverVersion=8.4.13&charset=utf8mb4"
```

- **Porta:** `3307` é a usada no ambiente de desenvolvimento original, não uma exigência da aplicação. O padrão do MySQL é `3306`.
- **`serverVersion`:** informe a versão do seu servidor. `8.4.13` é a do ambiente original.
- **Senha:** use somente letras e números, em uma sequência longa e aleatória. O Doctrine lê a `DATABASE_URL` com o processador `resolve`, e valores codificados com `%` podem causar problemas.

Não versione o `.env.local` nem credenciais reais.

## Execução das migrations

```bash
php bin/console doctrine:migrations:migrate
```

## Carregamento dos dados fictícios

> ⚠️ **Atenção:** o comando abaixo **apaga os dados existentes** no banco antes de carregar. Use apenas em ambiente de desenvolvimento ou teste.

```bash
php bin/console doctrine:fixtures:load
```

Registros criados:

| Dados | Quantidade |
|---|---|
| Situações | 3 |
| Classes | 4 |
| Assuntos | 4 |
| Polos | 3 |
| Tipos de movimento | 7 |
| Partes | 6 |
| Processos | 12 |
| Vínculos entre processos e partes | 24 |
| Movimentações | 36 |

## Execução local

```bash
php -S 127.0.0.1:8000 -t public
```

Acesse <http://127.0.0.1:8000>. Como ainda não há rotas próprias, em ambiente de desenvolvimento aparece a página inicial padrão do Symfony.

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

- `ProcessoParte` é uma entidade associativa: liga processo e parte e registra o polo de cada participação.
- Situação, classe, assunto, polo e tipo de movimento são entidades próprias.
- Os relacionamentos `ManyToOne` são obrigatórios.
- A estrutura do banco é versionada com Doctrine Migrations.
- Os assets são gerenciados com AssetMapper, sem etapa de build com Node.js.