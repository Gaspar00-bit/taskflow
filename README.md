# TaskFlow — Sistema de Gestão de Tarefas

Sistema MVC em PHP puro com JS vanilla e CSS puro. Sem frameworks.

---

## Estrutura do Projecto

```
taskflow/
├── app/
│   ├── controllers/
│   │   ├── AuthController.php
│   │   └── TaskController.php
│   ├── models/
│   │   ├── UserModel.php
│   │   └── TaskModel.php
│   └── views/
│       ├── auth/login.php
│       └── tasks/dashboard.php
├── config/
│   └── database.php          ← Configuração da BD
├── core/
│   ├── Controller.php        ← Classe base
│   ├── Database.php          ← Singleton PDO
│   └── Router.php            ← Router simples
├── public/                   ← Document root do servidor
│   ├── css/style.css
│   ├── js/
│   │   ├── auth.js
│   │   └── app.js
│   ├── uploads/              ← Criado automaticamente
│   ├── .htaccess
│   └── index.php             ← Front controller
└── schema.sql                ← Script de criação da BD
```

---

## Instalação

### 1. Base de dados

```sql
-- No MySQL / MariaDB / phpMyAdmin
SOURCE /caminho/para/taskflow/schema.sql;
```

Ou importa o ficheiro `schema.sql` no phpMyAdmin.

### 2. Configuração

Edita `config/database.php` com as credenciais da tua BD:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'taskflow_db');
define('DB_USER', 'root');
define('DB_PASS', '');  // Altera se necessário
```

### 3. Servidor Web

- **XAMPP**: Coloca a pasta `taskflow` em `htdocs/`. Acede em `http://localhost/taskflow/public/`.
- **Apache**: Aponta o DocumentRoot para `taskflow/public/`.
- Certifica-te que `mod_rewrite` está activo.

### 4. Permissões

```bash
chmod 755 taskflow/public/uploads/
```

---

## Funcionalidades

- ✅ Autenticação (login/registo)
- ✅ CRUD de tarefas
- ✅ Filtros por estado e urgência
- ✅ Upload de ficheiros e gravação de áudio
- ✅ Alertas inteligentes
- ✅ Interface responsiva

---

## Tecnologias

- **Backend**: PHP 8.1+ (sem frameworks)
- **Frontend**: JavaScript vanilla + CSS puro
- **BD**: MySQL/MariaDB
- **Arquitetura**: MVC simples

---

## Desenvolvimento

Para contribuir:

1. Fork o repo
2. Cria uma branch: `git checkout -b feature/nova-funcionalidade`
3. Commita: `git commit -m 'Adiciona nova funcionalidade'`
4. Push: `git push origin feature/nova-funcionalidade`
5. Abre um Pull Request

### 2. Configuração

Edita `config/database.php`:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'taskflow_db');
define('DB_USER', 'root');        // ← o teu utilizador MySQL
define('DB_PASS', '');            // ← a tua senha MySQL
```

### 3. Servidor Web

**Apache (XAMPP / WAMP / LAMP)**

Aponta o Virtual Host para a pasta `public/`:

```apache
<VirtualHost *:80>
    ServerName taskflow.local
    DocumentRoot "/varinho/taskflow/public"
    <Directory "/caminho/taskflow/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Ou, para teste rápido sem VirtualHost, coloca toda a pasta
`taskflow/` dentro de `htdocs/` e acede via:
`http://localhost/taskflow/public/`

**PHP Built-in (desenvolvimento rápido)**

```bash
cd taskflow/public
php -S localhost:8000
# acede em http://localhost:8000
```

### 4. Permissões da pasta de uploads

```bash
chmod 755 public/uploads/
# Ou no Windows: garante que o utilizador do servidor tem escrita
```

---

## Funcionalidades

| Funcionalidade | Detalhe |
|---|---|
| Autenticação | Registo + login com senha encriptada (bcrypt) |
| Isolamento | Cada utilizador só vê as suas tarefas |
| Criar tarefa | Título, descrição, urgência, data limite |
| Urgência | Baixa 🟢 / Média 🟡 / Alta 🔴 |
| Alertas automáticos | Tarefas vencidas, urgentes <24h, médias <48h |
| Concluir tarefa | Regista data de conclusão |
| Editar tarefa | Só tarefas pendentes |
| Eliminar tarefa | Elimina também ficheiros |
| Upload ficheiros | Drag & drop, múltiplos, máx 10MB |
| Gravação áudio | Grava directo do microfone (WebM) |
| Upload áudio | Aceita mp3/wav/ogg |
| Servir ficheiros | Protegido: apenas o dono acede |
| Filtros | Todas / Pendentes / Urgentes / Concluídas |
| Sem reload | Toda a interacção via fetch/AJAX |

---

## Tecnologias

- **PHP 8.0+** — MVC manual, PDO, sessões
- **MySQL / MariaDB** — Relacional com foreign keys
- **JavaScript ES6+** — Fetch API, MediaRecorder, FileReader
- **CSS puro** — Variáveis CSS, Grid, Flexbox, animações
- **Sem frameworks** — Nem jQuery, nem Bootstrap, nem Laravel

---

## Segurança implementada

- Senhas com `password_hash()` (bcrypt)
- Prepared statements (sem SQL injection)
- Verificação de ownership em todas as queries
- Ficheiros servidos via PHP (sem acesso directo)
- Extensões de ficheiro validadas no servidor
- CSRF básico via verificação de session
