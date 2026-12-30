# 🌿 Auriculo Agenda

Sistema web para terapeutas de **auriculoterapia** organizarem pacientes, fichas de anamnese, agenda e histórico de atendimentos em um só lugar.

O terapeuta envia um link, o paciente preenche a ficha sem precisar criar conta e o sistema avisa quando ela chega.

<a href="https://gitdiagram.com/douglasreiz/minhas-consultas?utm_source=readme&utm_medium=badge" target="_blank" rel="noopener noreferrer">
  <img src="https://gitdiagram.com/diagram-badge.svg" alt="Architecture diagram">
</a>

## ✨ Funcionalidades

### Painel
- Alertas de novas fichas preenchidas
- Anamneses aguardando avaliação
- Próximos atendimentos e pacientes recentes

### Pacientes
- Cadastro, edição e busca de pacientes
- Página do paciente com anamneses, consultas e prontuário
- Atalho para conversar pelo WhatsApp

### Convites
- Link único por paciente, válido por 7 dias e de uso único
- Mensagem de boas-vindas pronta para enviar pelo WhatsApp
- Acompanhamento do status (pendente, preenchido ou expirado) e revogação do link

### Anamnese online
- Formulário público com queixa principal, histórico de saúde e disponibilidade
- Perguntas de atenção para a prática: alergias, gestação, marca-passo e lesões nas orelhas
- Aceite do termo de consentimento (LGPD)
- Avaliação com anotações do terapeuta e arquivamento
- Perguntas configuráveis em `config/anamnese.php`

### Agenda
- Horários de atendimento por dia da semana, com duração configurável
- Bloqueio de datas sem atendimento
- Cálculo automático dos horários livres, sem sobrepor consultas
- Visão semanal e status: agendada, realizada, cancelada ou faltou

### Atendimento e prontuário
- Registro de queixa, procedimentos, pontos aplicados e observações
- Indicação da orelha (esquerda, direita ou ambas)
- Material utilizado: sementes, cristais, esferas, agulha semipermanente, laser/eletro ou outro
- Histórico do paciente e anotações avulsas no prontuário

### Segurança e privacidade
- Respostas da anamnese armazenadas com criptografia
- Cada terapeuta acessa apenas os próprios dados
- Verificação de e-mail e autenticação em dois fatores
- Limite de requisições na página pública
- Opção de fechar o cadastro de novos terapeutas

## 🎯 Aplicações de uso

| Cenário | Como o sistema ajuda |
|---|---|
| Terapeuta autônomo | Centraliza pacientes, agenda e prontuário |
| Primeira consulta | O paciente preenche a ficha antes, liberando tempo para o atendimento |
| Retornos | O histórico mostra pontos, orelha e materiais usados nas sessões anteriores |
| Triagem prévia | O terapeuta verifica alergias, gestação ou lesões antes de atender |
| Espaço compartilhado | Vários terapeutas usam a mesma instalação, com dados separados |

## 🔄 Fluxo de atendimento

```mermaid
flowchart LR
    A[Terapeuta gera convite] --> B[Paciente preenche a ficha]
    B --> C[Terapeuta recebe alerta]
    C --> D[Avalia a anamnese]
    D --> E[Agenda a consulta]
    E --> F[Registra o atendimento]
```

## 🛠️ Tecnologias

- PHP 8.3+ e Laravel 13
- Livewire 4, Flux UI e Laravel Fortify
- Tailwind CSS 4 e Vite
- SQLite (padrão) ou PostgreSQL
- Pest, Larastan e Pint

## 🚀 Instalação

Requisitos: PHP 8.3+, Composer e Node.js.

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run build
php artisan serve
```

Em outro terminal, inicie a fila para o envio dos e-mails de alerta:

```bash
php artisan queue:work
```

### Configuração do `.env`

| Variável | Finalidade |
|---|---|
| `APP_URL` | URL pública, usada como base dos links de convite |
| `APP_LOCALE` / `APP_TIMEZONE` | Idioma e fuso horário da agenda |
| `DB_*` | Conexão com o banco de dados |
| `MAIL_*` | Servidor SMTP (com `log`, o e-mail não é enviado) |
| `REGISTRATION_ENABLED` | Use `false` após criar sua conta |

Em produção, use `APP_DEBUG=false`, mantenha a fila ativa com Supervisor ou systemd e guarde uma cópia segura da `APP_KEY`: sem ela, não é possível ler as anamneses criptografadas.

## ✅ Testes

```bash
composer test
```

## 🗺️ Próximos passos

- [ ] Agendamento pelo próprio paciente
- [ ] Lembretes de consulta por WhatsApp e e-mail
- [ ] Exportação do prontuário em PDF