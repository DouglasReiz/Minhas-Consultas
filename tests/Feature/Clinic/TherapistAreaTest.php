<?php

use App\Enums\AnamnesisStatus;
use App\Enums\AppointmentStatus;
use App\Models\Anamnesis;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\PatientInvite;
use App\Models\User;
use App\Notifications\NewAnamnesisSubmitted;
use Livewire\Livewire;

beforeEach(function () {
    $this->therapist = User::factory()->create();
    $this->other = User::factory()->create();
    $this->actingAs($this->therapist);
});

test('all clinic pages require login', function () {
    auth()->logout();

    foreach (['dashboard', 'patients.index', 'patients.create', 'agenda.index', 'anamneses.index', 'invites.index'] as $route) {
        $this->get(route($route))->assertRedirect(route('login'));
    }
});

test('main pages render for a therapist', function () {
    foreach (['dashboard', 'patients.index', 'patients.create', 'agenda.index', 'availability.index', 'anamneses.index', 'invites.index'] as $route) {
        $this->get(route($route))->assertOk();
    }
});

test('a therapist cannot see another therapist data', function () {
    $patient = Patient::factory()->for($this->other, 'therapist')->create();
    $anamnesis = Anamnesis::create(['therapist_id' => $this->other->id, 'patient_id' => $patient->id, 'answers' => []]);
    $appointment = Appointment::create([
        'therapist_id' => $this->other->id, 'patient_id' => $patient->id,
        'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHour(),
    ]);

    $this->get(route('patients.show', $patient))->assertNotFound();
    $this->get(route('patients.edit', $patient))->assertNotFound();
    $this->get(route('anamneses.show', $anamnesis))->assertNotFound();
    $this->get(route('appointments.session', $appointment))->assertNotFound();
});

test('patient crud: create, validate cpf uniqueness per therapist, edit', function () {
    Livewire::test('pages::patients.form')
        ->set('name', 'João da Silva')->set('cpf', '111.222.333-44')->set('phone', '24999991111')
        ->call('save')->assertHasNoErrors();

    $patient = Patient::first();
    expect($patient->therapist_id)->toBe($this->therapist->id)->and($patient->cpf)->toBe('11122233344');

    Livewire::test('pages::patients.form')
        ->set('name', 'Outro João')->set('cpf', '11122233344')
        ->call('save')->assertHasErrors(['cpf']);

    // outro terapeuta pode ter o mesmo CPF
    $this->actingAs($this->other);
    Livewire::test('pages::patients.form')
        ->set('name', 'João da Silva')->set('cpf', '11122233344')
        ->call('save')->assertHasNoErrors();
    expect(Patient::count())->toBe(2);
});

test('invite creation generates a usable link for the logged therapist', function () {
    Livewire::test('pages::invites.index')
        ->set('name', 'Paula')->set('phone', '(24) 98888-7777')->call('create')->assertHasNoErrors();

    $invite = PatientInvite::first();
    expect($invite->therapist_id)->toBe($this->therapist->id)
        ->and($invite->isUsable())->toBeTrue()
        ->and($invite->whatsappLink())->toStartWith('https://wa.me/5524988887777?text=')
        ->and($invite->url())->toContain($invite->token);
});

test('opening an anamnesis clears its alert and review marks it as evaluated', function () {
    $patient = Patient::factory()->for($this->therapist, 'therapist')->create();
    $anamnesis = Anamnesis::create(['therapist_id' => $this->therapist->id, 'patient_id' => $patient->id, 'answers' => ['queixa_principal' => 'Dor']]);
    $anamnesis->load('patient');
    $this->therapist->notifyNow(new NewAnamnesisSubmitted($anamnesis));
    expect($this->therapist->unreadNotifications()->count())->toBe(1);

    Livewire::test('pages::anamneses.show', ['anamnesis' => $anamnesis])
        ->assertSee('Dor')
        ->set('therapist_notes', 'Plano: 4 sessões')
        ->call('review');

    expect($this->therapist->fresh()->unreadNotifications()->count())->toBe(0)
        ->and($anamnesis->fresh()->status)->toBe(AnamnesisStatus::Reviewed)
        ->and($anamnesis->fresh()->therapist_notes)->toBe('Plano: 4 sessões');
});

test('dashboard shows the new-anamnesis alert', function () {
    $patient = Patient::factory()->for($this->therapist, 'therapist')->create(['name' => 'Carla Dias']);
    $anamnesis = Anamnesis::create(['therapist_id' => $this->therapist->id, 'patient_id' => $patient->id, 'answers' => []]);
    $this->therapist->notifyNow(new NewAnamnesisSubmitted($anamnesis->load('patient')));

    $this->get(route('dashboard'))->assertSee('Carla Dias preencheu a anamnese');
});

function openDay(User $therapist, string $start = '09:00', string $end = '12:00', int $minutes = 60): Carbon\CarbonInterface
{
    $day = now()->addDay()->startOfDay();
    $therapist->availabilities()->create([
        'weekday' => $day->dayOfWeek, 'start_time' => $start, 'end_time' => $end, 'slot_minutes' => $minutes,
    ]);

    return $day;
}

test('calendar only enables days that have availability', function () {
    $day = openDay($this->therapist);
    $month = $day->copy()->startOfMonth()->toDateString();

    $component = Livewire::test('pages::agenda.index')->set('month', $month);
    $free = $component->get('freeDays');

    expect($free)->toHaveKey($day->toDateString())
        ->and($free[$day->toDateString()])->toBe(3);

    // dia sem janela cadastrada não pode ser selecionado
    $blocked = $day->copy()->addDay()->toDateString();
    $component->set('month', $day->copy()->addDay()->startOfMonth()->toDateString())
        ->call('selectDate', $blocked)->assertSet('date', null);

    $component->call('selectDate', $day->toDateString())->assertSet('date', $day->toDateString());
});

test('schedule books a free slot using the window duration and removes it from the calendar', function () {
    $patient = Patient::factory()->for($this->therapist, 'therapist')->create();
    $day = openDay($this->therapist, '09:00', '12:00', 50);

    $c = Livewire::test('pages::agenda.index')
        ->set('month', $day->copy()->startOfMonth()->toDateString())
        ->call('selectDate', $day->toDateString())
        ->call('selectSlot', '09:00')
        ->set('patient_id', $patient->id)
        ->call('schedule')->assertHasNoErrors();

    $appointment = Appointment::first();
    expect($appointment->starts_at->format('H:i'))->toBe('09:00')
        ->and($appointment->ends_at->format('H:i'))->toBe('09:50');

    // o horário reservado some da lista
    $times = $c->get('daySlots')->map(fn ($s) => $s['start']->format('H:i'))->all();
    expect($times)->not->toContain('09:00')->toContain('09:50');
});

test('a taken slot cannot be booked again, even with a stale or tampered time', function () {
    $patient = Patient::factory()->for($this->therapist, 'therapist')->create();
    $day = openDay($this->therapist);
    Appointment::create([
        'therapist_id' => $this->therapist->id, 'patient_id' => $patient->id,
        'starts_at' => $day->copy()->setTime(10, 0), 'ends_at' => $day->copy()->setTime(11, 0),
    ]);

    $c = Livewire::test('pages::agenda.index')
        ->set('month', $day->copy()->startOfMonth()->toDateString())
        ->set('date', $day->toDateString())->set('patient_id', $patient->id);

    $c->set('slot', '10:00')->call('schedule')->assertHasErrors(['slot']);   // ocupado
    $c->set('slot', '03:00')->call('schedule')->assertHasErrors(['slot']);   // fora da disponibilidade
    $c->set('slot', '09:30')->call('schedule')->assertHasErrors(['slot']);   // fora da grade
    expect(Appointment::count())->toBe(1);

    $c->set('slot', '11:00')->call('schedule')->assertHasNoErrors();
    expect(Appointment::count())->toBe(2);
});

test('cancelled appointment frees the slot again', function () {
    $patient = Patient::factory()->for($this->therapist, 'therapist')->create();
    $day = openDay($this->therapist);
    $appointment = Appointment::create([
        'therapist_id' => $this->therapist->id, 'patient_id' => $patient->id,
        'starts_at' => $day->copy()->setTime(9, 0), 'ends_at' => $day->copy()->setTime(10, 0),
    ]);

    $scheduling = new \App\Support\Scheduling($this->therapist);
    expect($scheduling->slotAt($day->copy()->setTime(9, 0)))->toBeNull();

    $appointment->update(['status' => AppointmentStatus::Cancelled]);
    expect($scheduling->slotAt($day->copy()->setTime(9, 0)))->not->toBeNull();
});

test('blocked dates and past times are not offered', function () {
    $day = openDay($this->therapist);
    $this->therapist->blockedDates()->create(['date' => $day->toDateString()]);

    $scheduling = new \App\Support\Scheduling($this->therapist);
    expect($scheduling->slotsFor($day)->count())->toBe(0);

    // janela de hoje que já passou não gera horários
    $today = now()->startOfDay();
    $this->therapist->availabilities()->create(['weekday' => $today->dayOfWeek, 'start_time' => '00:00', 'end_time' => '00:30', 'slot_minutes' => 30]);
    expect($scheduling->slotsFor($today)->every(fn ($s) => $s['start']->isFuture()))->toBeTrue();
});

test('agenda refuses a patient from another therapist', function () {
    $foreign = Patient::factory()->for($this->other, 'therapist')->create();
    $day = openDay($this->therapist);

    Livewire::test('pages::agenda.index')
        ->set('date', $day->toDateString())->set('slot', '09:00')->set('patient_id', $foreign->id)
        ->call('schedule')->assertNotFound();
});

test('availability page: add window, reject overlaps, block a date', function () {
    $c = Livewire::test('pages::availability.index')
        ->set('weekday', 2)->set('start_time', '09:00')->set('end_time', '12:00')->set('slot_minutes', 50)
        ->call('addWindow')->assertHasNoErrors();
    expect($this->therapist->availabilities()->count())->toBe(1);

    $c->set('start_time', '11:00')->set('end_time', '13:00')->call('addWindow')->assertHasErrors(['start_time']);
    $c->set('start_time', '13:00')->set('end_time', '13:30')->set('slot_minutes', 50)->call('addWindow')->assertHasErrors(['slot_minutes']);
    $c->set('start_time', '14:00')->set('end_time', '12:00')->call('addWindow')->assertHasErrors(['end_time']);
    expect($this->therapist->availabilities()->count())->toBe(1);

    $c->set('blocked_date', now()->addWeek()->toDateString())->set('blocked_note', 'Férias')->call('addBlocked')->assertHasNoErrors();
    expect($this->therapist->blockedDates()->count())->toBe(1);
});

test('availability is private to each therapist', function () {
    $this->other->availabilities()->create(['weekday' => 1, 'start_time' => '09:00', 'end_time' => '12:00', 'slot_minutes' => 60]);

    expect($this->therapist->availabilities()->count())->toBe(0);
    $this->get(route('availability.index'))->assertOk();
});

test('registering a session marks the appointment as done', function () {
    $patient = Patient::factory()->for($this->therapist, 'therapist')->create();
    $appointment = Appointment::create([
        'therapist_id' => $this->therapist->id, 'patient_id' => $patient->id,
        'starts_at' => now()->subHour(), 'ends_at' => now(),
    ]);

    Livewire::test('pages::agenda.session', ['appointment' => $appointment])
        ->set('points', 'Shen Men, Rim')->set('ear', 'esquerda')->set('material', 'cristal')
        ->call('save')->assertHasNoErrors();

    expect($appointment->fresh()->status)->toBe(AppointmentStatus::Done)
        ->and($patient->sessionRecords()->first()->points)->toBe('Shen Men, Rim');
});

test('detail pages render with data', function () {
    $patient = Patient::factory()->for($this->therapist, 'therapist')->create(['name' => 'Rita Lima']);
    $anamnesis = Anamnesis::create(['therapist_id' => $this->therapist->id, 'patient_id' => $patient->id, 'answers' => ['queixa_principal' => 'Enxaqueca']]);
    $appointment = Appointment::create([
        'therapist_id' => $this->therapist->id, 'patient_id' => $patient->id,
        'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHour(),
    ]);
    $patient->sessionRecords()->create([
        'therapist_id' => $this->therapist->id, 'performed_at' => now()->subWeek(), 'points' => 'Shen Men', 'ear' => 'direita', 'material' => 'semente',
    ]);

    $this->get(route('patients.show', $patient))->assertOk()->assertSee('Rita Lima')->assertSee('Shen Men');
    $this->get(route('patients.edit', $patient))->assertOk()->assertSee('Rita Lima');
    $this->get(route('anamneses.index', ['status' => 'todas']))->assertOk()->assertSee('Rita Lima');
    $this->get(route('anamneses.show', $anamnesis))->assertOk()->assertSee('Enxaqueca');
    $this->get(route('appointments.session', $appointment))->assertOk();
    $this->get(route('agenda.index', ['patient_id' => $patient->id]))->assertOk();
    $this->get(route('patients.index', ['search' => 'Rita']))->assertOk()->assertSee('Rita Lima');
    $this->get(route('invites.index', ['patient_id' => $patient->id]))->assertOk();
});
