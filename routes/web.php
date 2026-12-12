<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

// Página pública do paciente (acesso somente com o token enviado pelo terapeuta)
Route::livewire('convite/{token}', 'pages::public.invite')
    ->middleware('throttle:60,1')
    ->name('invite.show');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('dashboard', 'pages::dashboard')->name('dashboard');

    Route::livewire('pacientes', 'pages::patients.index')->name('patients.index');
    Route::livewire('pacientes/novo', 'pages::patients.form')->name('patients.create');
    Route::livewire('pacientes/{patient}', 'pages::patients.show')->name('patients.show');
    Route::livewire('pacientes/{patient}/editar', 'pages::patients.form')->name('patients.edit');

    Route::livewire('convites', 'pages::invites.index')->name('invites.index');

    Route::livewire('anamneses', 'pages::anamneses.index')->name('anamneses.index');
    Route::livewire('anamneses/{anamnesis}', 'pages::anamneses.show')->name('anamneses.show');

    Route::livewire('agenda', 'pages::agenda.index')->name('agenda.index');
    Route::livewire('horarios', 'pages::availability.index')->name('availability.index');
    Route::livewire('consultas/{appointment}/atendimento', 'pages::agenda.session')->name('appointments.session');
});

require __DIR__.'/settings.php';
