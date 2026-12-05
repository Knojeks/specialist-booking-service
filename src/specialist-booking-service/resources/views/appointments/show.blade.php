@extends('layouts.app')

@section('title', 'Моя запись')

@section('content')
    <section class="card" aria-labelledby="appointment-title">
        <p class="subtitle">
            <a href="{{ route('my-appointments.index') }}">
                ← Мои записи
            </a>
        </p>

        <h1 id="appointment-title">Ваша запись</h1>

        <dl class="profile-details">
            <dt>Врач</dt>
            <dd>{{ $appointment->slot->doctor->name }}</dd>

            <dt>Специальность</dt>
            <dd>{{ $appointment->slot->doctor->specialty }}</dd>

            <dt>Дата и время</dt>
            <dd>
                {{ $appointment->slot->starts_at->setTimezone('Europe/Saratov')->format('d.m.Y H:i') }}
            </dd>

            <dt>Длительность</dt>
            <dd>30 минут</dd>
        </dl>

        @error('appointment')
        <div class="notice" role="alert">
            {{ $message }}
        </div>
        @enderror

        @if ($canCancel)
            <form method="POST"
                  action="{{ route('my-appointments.cancel', ['appointment' => $appointment->id]) }}">
                @csrf

                <button class="button button-full" type="submit">
                    Подтвердить отмену
                </button>
            </form>
        @else
            <div class="notice" role="status">
                Запись уже отменена или время приёма наступило.
                Отмена недоступна.
            </div>
        @endif
    </section>
@endsection
