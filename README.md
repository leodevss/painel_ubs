# Painel de Chamada para UBS

Sistema web da LewSoft que chama pacientes na UBS por senha ou nome abreviado, com voz na TV, e mostra vídeos de campanhas de saúde quando ninguém está sendo chamado.

- Produção: https://painel.lewsoft.com.br
- Stack: PHP 8.3, Laravel 12, Filament 5, Livewire 4, Laravel Reverb (WebSocket), MySQL 8, Redis, Pest.

## Telas

| Endereço | Quem usa | O que faz |
|---|---|---|
| `/login` | todos | Login com bloqueio após 5 tentativas; leva cada perfil para a sua tela |
| `/recepcao` | recepção, coordenador, gestor | Registra a chegada, gera a senha (N001/P001), mostra a fila ao vivo, imprime a senha |
| `/atendimento` | profissional, coordenador | Chamar próximo, rechamar, paciente chegou, finalizar, não compareceu, encaminhar |
| `/tv` | TV da sala de espera | Chamada com voz, últimas chamadas, relógio, campanhas guardadas offline |
| `/admin` | super admin, gestor, coordenador | UBS, salas, filas, usuários, TVs, campanhas, relatórios, auditoria |

## Organização do código

```
app/
├── Enums/                 Status do ticket, prioridade legal, papéis, modo de chamada…
├── Models/                Tenant (município), Unit (UBS), Room, ServiceQueue, PatientVisit,
│   ├── Concerns/          Ticket, Call, Device, Media, Playlist, PlaylistItem, User
│   └── Scopes/            BelongsToTenant + TenantScope: isolamento por município
├── Support/Tenancy/       TenantContext: qual município está "ativo" na requisição
├── Services/
│   ├── Queue/             TicketIssuer (gera senha), CallService (chamar com lock),
│   │                      CallPresenter + NameAbbreviator (regras de LGPD na TV)
│   ├── Tv/                CallPayload: o que a TV recebe
│   ├── Media/             MediaInspector: tamanho, tipo e hash dos vídeos
│   └── Reports/           AttendanceReport: relatórios só com números
├── Events/                PatientCalled (broadcast imediato no canal privado da UBS)
├── Http/
│   ├── Controllers/Auth|Tv|Reception
│   └── Middleware/        AuthenticateDevice (token da TV), EnsureRole
├── Livewire/Reception|Professional    Telas de uso diário
├── Filament/              Painel administrativo
│   ├── Resources/<Recurso>/{Pages,Schemas,Tables}
│   ├── Pages/Reports.php  Relatório + exportação CSV (Excel) e impressão/PDF
│   ├── Widgets/           Resumo do dia
│   └── Concerns|Support   Regras de acesso por perfil e campos comuns
├── Console/Commands/      ubs:anonimizar (LGPD)
└── Observers/             MediaObserver
resources/
├── views/{layouts,auth,livewire,reception,tv,filament}
├── js/tv/                 main, api, realtime (Reverb + polling), announcer (voz), player, media-cache
└── css/{app,tv}.css
routes/web.php | tv.php | channels.php | console.php
tests/Unit | Feature/{Queue,Security,Http}
```

## Regras importantes

- **Prioridade:** 80+ > demais prioridades legais (60+, gestante, PcD, lactante, criança de colo) > sem prioridade; depois, ordem de chegada.
- **Sem chamada duplicada:** `CallService::callNext` trava a linha da UBS (`lockForUpdate`) durante a escolha.
- **LGPD na TV:** só primeiro nome + inicial ("MARIA S."); nome social tem precedência; "só senha" por paciente; homônimos mostram a senha; sala nunca tem nome de especialidade (o formulário bloqueia); a TV não guarda nomes.
- **Retenção:** `ubs:anonimizar` roda todo dia às 02:30 e apaga nome/documento após o prazo do município (padrão 30 dias). Relatórios continuam com os números.
- **Auditoria:** quem chamou, rechamou, finalizou, logou, exportou → `Auditoria (LGPD)` no admin.
- **Isolamento:** toda tabela tem `tenant_id`; `TenantScope` filtra tudo pelo município do usuário. Testado em `tests/Feature/Security`.

## TV

1. No admin: **Dispositivos → TVs → Criar**. Aparece um link de vinculação (mostrado uma única vez).
2. Abra o link no navegador da TV (Fully Kiosk Browser com "Autoplay videos" e "Autoplay audio" ligados, página inicial `https://painel.lewsoft.com.br/tv`).
3. A TV guarda o token, baixa os vídeos (um por vez) e passa a receber chamadas pelo WebSocket. Se o WebSocket cair, usa polling a cada 4 s e, ao voltar, busca as chamadas perdidas.
4. Para trocar/perder a TV: **Revogar acesso** ou **Gerar novo link**.

## Servidor

| Peça | Onde |
|---|---|
| Código | `/var/www/painel-ubs` (dono `www-data`) |
| Apache | `/etc/apache2/sites-available/painel-ubs.conf` e `painel-ubs-le-ssl.conf` (proxy `/app` e `/apps` → Reverb) |
| Reverb | `painel-ubs-reverb.service`, porta local **8085** (a 8080 é de um container Docker) |
| Fila | `painel-ubs-queue.service` (Redis) |
| Agendador | `/etc/cron.d/painel-ubs` |
| Banco | MySQL `painel_ubs` (testes: `painel_ubs_test`) |
| Credenciais iniciais | `storage/app/private/credenciais-iniciais.txt` (só root; troque as senhas e apague) |

### Atualizar depois de mudar o código

```bash
cd /var/www/painel-ubs
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
sudo -u www-data php artisan optimize
sudo -u www-data php artisan filament:optimize
systemctl restart painel-ubs-reverb painel-ubs-queue
```

### Testes

```bash
./scripts/test.sh
```

Use sempre o script. Ele limpa o cache de configuração antes (com o cache ativo, o Laravel ignoraria o `phpunit.xml` e os testes cairiam no banco de produção) e recria o cache no final. Se alguém rodar `./vendor/bin/pest` direto com o cache ativo, os testes são bloqueados por uma trava em `tests/TestCase.php`.

### Vídeos no S3/R2 (opcional)

Por padrão os vídeos ficam em `storage/app/public`. Para Cloudflare R2 ou Wasabi, preencha `AWS_*` no `.env` e mude `MEDIA_DISK=s3`. O bucket precisa liberar CORS para `https://painel.lewsoft.com.br`, senão a TV não consegue guardar os vídeos.
