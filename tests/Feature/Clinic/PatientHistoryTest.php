<?php

use App\Models\Patient;
use App\Models\SessionRecord;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->therapist = User::factory()->create();
    $this->actingAs($this->therapist);
    $this->patient = Patient::factory()->for($this->therapist, 'therapist')->create(['name' => 'Helena Prado']);
});

function component($patient)
{
    return Livewire::test('pages::patients.show', ['patient' => $patient]);
}

test('therapist adds a note with collected info and procedures to the patient history', function () {
    component($this->patient)
        ->call('newNote')
        ->set('performed_at', now()->subHour()->format('Y-m-d\TH:i'))
        ->set('collected', 'Relata ansiedade e sono ruim há 2 semanas')
        ->set('procedures', 'Aplicação de sementes no Shen Men e Rim')
        ->set('points', 'Shen Men, Rim')->set('ear', 'esquerda')->set('material', 'semente')
        ->call('saveNote')->assertHasNoErrors()
        ->assertSet('showForm', false)
        ->assertSee('Relata ansiedade')->assertSee('Aplicação de sementes');

    $record = SessionRecord::first();
    expect($record->patient_id)->toBe($this->patient->id)
        ->and($record->therapist_id)->toBe($this->therapist->id)
        ->and($record->complaint)->toContain('ansiedade')
        ->and($record->procedures)->toContain('sementes')
        ->and($record->appointment_id)->toBeNull();
});

test('a note needs at least one filled field and cannot be in the future', function () {
    component($this->patient)->call('newNote')->call('saveNote')->assertHasErrors(['collected']);

    component($this->patient)->call('newNote')
        ->set('collected', 'x')->set('performed_at', now()->addDay()->format('Y-m-d\TH:i'))
        ->call('saveNote')->assertHasErrors(['performed_at']);

    expect(SessionRecord::count())->toBe(0);
});

test('notes can be edited and deleted', function () {
    $record = $this->patient->sessionRecords()->create([
        'therapist_id' => $this->therapist->id, 'performed_at' => now()->subDay(), 'complaint' => 'Dor lombar',
    ]);

    component($this->patient)->call('editNote', $record->id)
        ->assertSet('collected', 'Dor lombar')
        ->set('procedures', 'Pontos Ciático e Rim')
        ->call('saveNote')->assertHasNoErrors();
    expect($record->fresh()->procedures)->toBe('Pontos Ciático e Rim');

    component($this->patient)->call('deleteNote', $record->id);
    expect(SessionRecord::count())->toBe(0);
});

test('history is searchable and paginated with load more', function () {
    foreach (range(1, 12) as $i) {
        $this->patient->sessionRecords()->create([
            'therapist_id' => $this->therapist->id, 'performed_at' => now()->subDays($i),
            'complaint' => $i === 5 ? 'Enxaqueca forte' : "Sessão {$i}",
        ]);
    }

    $c = component($this->patient);
    expect($c->get('records')['items'])->toHaveCount(10)->and($c->get('records')['total'])->toBe(12);

    $c->call('loadMore');
    expect($c->get('records')['items'])->toHaveCount(12);

    $c->set('q', 'enxaqueca');
    expect($c->get('records')['items'])->toHaveCount(1)->and($c->get('records')['limit'] ?? 10)->toBe(10);
});

test('notes cannot touch another therapist records or patients', function () {
    $other = User::factory()->create();
    $foreignPatient = Patient::factory()->for($other, 'therapist')->create();
    $foreign = $foreignPatient->sessionRecords()->create(['therapist_id' => $other->id, 'performed_at' => now(), 'complaint' => 'privado']);

    // registro de outro paciente (mesmo do próprio terapeuta ou não) não é acessível pela ficha deste paciente
    component($this->patient)->call('editNote', $foreign->id)->assertNotFound();
    component($this->patient)->call('deleteNote', $foreign->id)->assertNotFound();
    expect($foreign->fresh())->not->toBeNull();

    $this->get(route('patients.show', $foreignPatient))->assertNotFound();
});

test('patient page shows the history timeline', function () {
    $this->patient->sessionRecords()->create([
        'therapist_id' => $this->therapist->id, 'performed_at' => now()->subDay(),
        'complaint' => 'Cefaleia tensional', 'procedures' => 'Laser no ponto Têmpora',
    ]);

    $this->get(route('patients.show', $this->patient))
        ->assertOk()->assertSee('Prontuário')->assertSee('Cefaleia tensional')->assertSee('Laser no ponto Têmpora');
});
