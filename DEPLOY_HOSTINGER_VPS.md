# Guia de Deploy — SM68 Mobilidade na VPS Hostinger (Docker + Coexistência Segura)

Este guia descreve como publicar o projeto **SM68 Mobilidade** em uma VPS Hostinger (Ubuntu/Debian) **que já hospeda outro projeto e outro banco PostgreSQL**, garantindo isolamento total sem conflitos de portas.

---

## 1. Arquitetura de Coexistência Segura

| Recurso | Configuração SM68 Mobilidade | Por que é seguro? |
| :--- | :--- | :--- |
| **HTTP Interno** | `SM68_HTTP_PORT=8085` (mapeado para `sm68_nginx:80`) | Não ocupa as portas `80` ou `443` da VPS, deixando o Reverse Proxy do host/NPM gerenciar todos os domínios. |
| **PostgreSQL 16** | `sm68_postgres` apenas na rede privada `sm68_net` | **Porta `5432` NÃO é exposta no host**, evitando conflito com o PostgreSQL de outros projetos. |
| **Fila (Queue)** | `sm68_queue` (`php artisan queue:work --tries=3`) | Processamento assíncrono isolado no mesmo stack. |
| **Armazenamento** | Volumes Docker `sm68_pgdata` e `sm68_storage` | Dados persistentes e independentes de outros containers. |

---

## 2. Pré-requisitos na VPS

Certifique-se de ter Docker e Docker Compose v2 instalados:

```bash
docker --version
docker compose version
```

---

## 3. Clonar ou Enviar o Projeto para `/opt/sm68mobilidade`

```bash
sudo mkdir -p /opt/sm68mobilidade
sudo chown -R $USER:$USER /opt/sm68mobilidade

# Opção A: Via Git
git clone <URL_DO_REPOSITORIO> /opt/sm68mobilidade
cd /opt/sm68mobilidade

# Opção B: Via SCP/RSYNC a partir da sua máquina local
# rsync -avz --exclude node_modules --exclude vendor --exclude .env ./ usuario@IP_DA_VPS:/opt/sm68mobilidade/
```

---

## 4. Configurar o Ambiente de Produção (`.env`)

Copie o modelo de produção e edite as variáveis sensíveis:

```bash
cd /opt/sm68mobilidade
cp .env.production.example .env
nano .env
```

Ajuste obrigatoriamente:
- `APP_URL=https://seudominio.com.br`
- `DB_PASSWORD=` (defina uma senha forte)
- `SM68_HTTP_PORT=8085` (se a porta `8085` já estiver em uso, altere para outra porta livre como `8086`)

> **Dica de segurança:** se o Reverse Proxy rodar diretamente no host (Nginx do sistema), você pode opcionalmente restringir a porta no `docker-compose.yml` para `127.0.0.1:${SM68_HTTP_PORT:-8085}:80`.

---

## 5. Subir os Containers (`build` + `up`)

```bash
cd /opt/sm68mobilidade
docker compose up -d --build
```

Verifique se todos os 4 serviços estão saudáveis (`sm68_app`, `sm68_nginx`, `sm68_postgres`, `sm68_queue`):

```bash
docker compose ps
```

Teste localmente na VPS antes de configurar o domínio:

```bash
curl -I http://127.0.0.1:8085
```

---

## 6. Inicialização do Laravel (Key, Migrations, Seed, Storage e Cache)

Execute os comandos abaixo dentro do container `sm68_app`:

```bash
# 1. Gerar APP_KEY e copiar a saída (base64:...) para a variável APP_KEY= no arquivo .env do host
docker compose exec sm68_app php artisan key:generate --show
# Depois de colar a chave em APP_KEY= no .env do host, recrie os containers para aplicar:
docker compose up -d --force-recreate

# 2. Executar migrations no PostgreSQL isolado
docker compose exec sm68_app php artisan migrate --force

# 3. Popular dados iniciais (incluindo usuário administrador padrão)
docker compose exec sm68_app php artisan db:seed --force

# 4. Criar link simbólico de storage público
docker compose exec sm68_app php artisan storage:link

# 5. Otimizar configuração, rotas e views para produção
docker compose exec sm68_app php artisan optimize
```

> **IMPORTANTE (Segurança do Admin):**  
> O seeder cria o administrador padrão `admin@sm68mobilidade.com.br` (senha inicial `admin123`).  
> Altere imediatamente a senha em produção via Tinker:
> ```bash
> docker compose exec sm68_app php artisan tinker --execute="App\Models\User::where('email', 'admin@sm68mobilidade.com.br')->update(['password' => Hash::make('NOVA_SENHA_FORTE_AQUI')]);"
> ```

---

## 7. Configurar Reverse Proxy + SSL Let's Encrypt

### Opção A: Nginx instalado diretamente no host da VPS

Crie o virtual host `/etc/nginx/sites-available/sm68mobilidade`:

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name sm68mobilidade.com.br www.sm68mobilidade.com.br;

    client_max_body_size 25M;

    location / {
        proxy_pass http://127.0.0.1:8085;
        proxy_http_version 1.1;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_set_header Upgrade $http_upgrade;
        proxy_set_header Connection "upgrade";
        proxy_read_timeout 60s;
    }
}
```

Ative o site e emita o certificado SSL gratuito com Let's Encrypt:

```bash
sudo ln -s /etc/nginx/sites-available/sm68mobilidade /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx

# Emitir e configurar HTTPS automático
sudo certbot --nginx -d sm68mobilidade.com.br -d www.sm68mobilidade.com.br
```

### Opção B: Nginx Proxy Manager (NPM)

1. Acesse o painel do **Nginx Proxy Manager** e clique em **Proxy Hosts > Add Proxy Host**.
2. Em **Details**:
   - **Domain Names**: `sm68mobilidade.com.br`, `www.sm68mobilidade.com.br`
   - **Scheme**: `http`
   - **Forward Hostname / IP**: IP da VPS ou gateway Docker (ex.: `172.17.0.1`)
   - **Forward Port**: `8085`
   - Ative **Block Common Exploits** e **Websockets Support**.
3. Em **SSL**:
   - Selecione **Request a new SSL Certificate** (Let's Encrypt)
   - Ative **Force SSL** e **HTTP/2 Support**.
4. Salve.

---

## 8. Rotas e Verificação Pós-Deploy

- **Landing Page (Pública):** `https://seudominio.com.br/`
- **Login Administrativo:** `https://seudominio.com.br/admin/login`
- **Painel Administrativo (Protegido):** `https://seudominio.com.br/admin` (redireciona para `/admin/login` se não autenticado)
- **APIs Administrativas (`/admin/api/*`):** retornam `401 Unauthorized` em JSON sem sessão administrativa ativa
- **APIs da Landing Page:** `/api/landing/estimate` e `/api/landing/driver-register` permanecem 100% públicas

---

## 9. Comandos Úteis de Manutenção e Atualização

```bash
# Atualizar código e reconstruir imagem + assets Vite
cd /opt/sm68mobilidade
git pull origin main
docker compose up -d --build
docker compose exec sm68_app php artisan migrate --force
docker compose exec sm68_app php artisan optimize

# Ver logs em tempo real
docker compose logs -f sm68_app sm68_nginx sm68_queue

# Backup do banco PostgreSQL isolado
docker compose exec -T sm68_postgres pg_dump -U sm68_user sm68mobilidade > backup_sm68_$(date +%F).sql
```
