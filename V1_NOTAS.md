# Auriculo Agenda — v1

Sistema para terapeutas de Auriculoterapia: pacientes, anamnese, agenda, histórico de atendimentos e
alerta quando um paciente preenche a ficha.

## Como funciona

1. O **terapeuta** faz login (somente ele tem conta).
2. Em **Convites** gera um link único (`/convite/{token}`) — copia ou envia por WhatsApp.
3. O **paciente** abre o link (sem login), preenche dados + anamnese e aceita o termo LGPD.
4. O sistema cria o paciente, guarda a anamnese (**criptografada**) e **alerta o terapeuta**
   (aviso no painel imediato + e-mail na fila).
5. O terapeuta avalia a anamnese, agenda consultas e registra o atendimento (pontos, orelha, material).

## Colocar para rodar

```powershell
composer install
copy .env.example .env      # depois ajuste DB_* (Supabase/Postgres), APP_URL e MAIL_*
php artisan key:generate
php artisan migrate:fresh   # ATENÇÃO: recria as tabelas (as migrations antigas foram reescritas)
npm install
npm run build               # ou npm run dev (as telas novas usam classes Tailwind novas)
php artisan queue:work      # necessário para enviar o e-mail do alerta
php artisan serve
```

### Variáveis importantes (.env)

| Variável | Para quê |
|---|---|
| `APP_URL` | **Precisa ser a URL pública** — é a base dos links de convite |
| `APP_LOCALE=pt_BR`, `APP_TIMEZONE=America/Sao_Paulo` | idioma e fuso da agenda |
| `MAIL_*` | trocar `MAIL_MAILER=log` por SMTP real, senão o e-mail do alerta só cai no log |
| `QUEUE_CONNECTION=database` | e-mail do alerta sai pela fila (rode `queue:work`; em produção use Supervisor/systemd) |
| `REGISTRATION_ENABLED=false` | fecha o cadastro de novos terapeutas depois de criar sua conta |

## Onde mexer

- **Perguntas da anamnese:** `config/anamnese.php` (formulário, validação e tela de avaliação leem dali).
- **Telas (Livewire):** `resources/views/pages/{patients,invites,anamneses,agenda,public}`.
- **Regras de isolamento:** `app/Models/Concerns/BelongsToTherapist.php` — cada terapeuta só enxerga os próprios dados (404 para o resto).
- **Notificação:** `app/Notifications/NewAnamnesisSubmitted.php`.

## Fora da v1 (próximos passos)

- Paciente escolher horário sozinho (hoje ele informa disponibilidade na anamnese e o terapeuta agenda).
- Lembretes de consulta por WhatsApp/e-mail; pagamentos; anexos/fotos.
- Exportar prontuário em PDF.

Testes: `php artisan test` (57 testes — rodados com SQLite em memória).
