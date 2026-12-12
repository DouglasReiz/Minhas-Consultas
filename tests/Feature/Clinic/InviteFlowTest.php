<?php

use App\Enums\AnamnesisStatus;
use App\Models\Anamnesis;
use App\Models\Patient;
use App\Models\PatientInvite;
use App\Models\User;
use App\Notifications\NewAnamnesisSubmitted;
use App\Support\Anamnese;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

function fillAnamnese(): array
{
    $answers = Anamnese::blank();

    foreach (Anamnese::questions() as $q) {
        $answers[$q['key']] = match ($q['type']) {
            'yesno' => ['value' => 'Não', 'detail' => ''],
            'select' => $q['options'][0],
            'scale' => '3',
            default => 'Texto de teste',
        };
    }

    return $answers;
}

test('guest invite page renders for a valid token', function () {
    $invite = PatientInvite::issue(User::factory()->create(['name' => 'Ana Terapeuta']), 'Maria');

    $this->get(route('invite.show', $invite->token))
        ->assertOk()
        ->assertSee('Ana Terapeuta')
        ->assertSee('Vamos nos conhecer');
});

test('unknown, used and expired invites show unavailable page', function () {
    $therapist = User::factory()->create();
    $used = PatientInvite::issue($therapist);
    $used->update(['used_at' => now()]);
    $expired = PatientInvite::issue($therapist);
    $expired->update(['expires_at' => now()->subDay()]);

    foreach (['nao-existe', $used->token, $expired->token] as $token) {
        $this->get(route('invite.show', $token))->assertOk()->assertSee('Link indisponível');
    }
});

test('patient submits form: creates patient + anamnesis, uses invite and alerts therapist', function () {
    Notification::fake();
    $therapist = User::factory()->create();
    $invite = PatientInvite::issue($therapist, 'Maria');

    Livewire::test('pages::public.invite', ['token' => $invite->token])
        ->set('name', 'Maria Souza')
        ->set('cpf', '123.456.789-09')
        ->set('birth_date', '1990-05-10')
        ->set('phone', '(24) 99999-0000')
        ->set('answers', fillAnamnese())
        ->set('consent', true)
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSee('Tudo certo');

    $patient = Patient::first();
    expect($patient->therapist_id)->toBe($therapist->id)
        ->and($patient->name)->toBe('Maria Souza')
        ->and($patient->cpf)->toBe('12345678909');

    $anamnesis = Anamnesis::first();
    expect($anamnesis->status)->toBe(AnamnesisStatus::Pending)
        ->and($anamnesis->answers['queixa_principal'])->toBe('Texto de teste')
        ->and($anamnesis->consent_at)->not->toBeNull();

    expect($invite->fresh()->isUsed())->toBeTrue();

    Notification::assertSentTo($therapist, NewAnamnesisSubmitted::class);
});

test('answers are stored encrypted in the database', function () {
    $therapist = User::factory()->create();
    $patient = Patient::factory()->for($therapist, 'therapist')->create();
    $anamnesis = Anamnesis::create([
        'therapist_id' => $therapist->id, 'patient_id' => $patient->id,
        'answers' => ['queixa_principal' => 'segredo médico'],
    ]);

    $raw = DB::table('anamneses')->where('id', $anamnesis->id)->value('answers');
    expect($raw)->not->toContain('segredo médico');
});

test('form requires consent and mandatory answers', function () {
    $invite = PatientInvite::issue(User::factory()->create());

    Livewire::test('pages::public.invite', ['token' => $invite->token])
        ->set('name', 'Maria')
        ->call('submit')
        ->assertHasErrors(['birth_date', 'phone', 'consent', 'answers.queixa_principal']);

    expect(Anamnesis::count())->toBe(0);
});

test('an invite cannot be used twice', function () {
    $invite = PatientInvite::issue(User::factory()->create());
    $component = Livewire::test('pages::public.invite', ['token' => $invite->token])
        ->set('name', 'Maria')->set('birth_date', '1990-01-01')->set('phone', '24999990000')
        ->set('answers', fillAnamnese())->set('consent', true);

    $invite->update(['used_at' => now()]); // usado em outra aba

    $component->call('submit')->assertStatus(410);
    expect(Anamnesis::count())->toBe(0);
});

test('same cpf for the same therapist updates the existing patient instead of duplicating', function () {
    Notification::fake();
    $therapist = User::factory()->create();
    Patient::factory()->for($therapist, 'therapist')->create(['name' => 'Maria Antiga', 'cpf' => '12345678909']);
    $invite = PatientInvite::issue($therapist);

    Livewire::test('pages::public.invite', ['token' => $invite->token])
        ->set('name', 'Maria Nova')->set('cpf', '12345678909')->set('birth_date', '1990-01-01')
        ->set('phone', '24999990000')->set('answers', fillAnamnese())->set('consent', true)
        ->call('submit')->assertHasNoErrors();

    expect(Patient::count())->toBe(1)->and(Patient::first()->name)->toBe('Maria Nova');
});
