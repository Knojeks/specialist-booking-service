@extends('layouts.app')

@section('title', 'Подтверждение записи')

@section('content')
    <section class="card" aria-labelledby="booking-title">
        <h1 id="booking-title">Подтвердите запись</h1>

        <dl class="profile-details">
            <dt>Врач</dt>
            <dd>{{ $slot->doctor->name }}</dd>

            <dt>Специальность</dt>
            <dd>{{ $slot->doctor->specialty }}</dd>

            <dt>Дата и время по Саратову</dt>
            <dd>
                {{ $slot->starts_at->setTimezone('Europe/Saratov')->format('d.m.Y H:i') }}
            </dd>

            <dt>Длительность</dt>
            <dd>30 минут</dd>
        </dl>

        @error('slot')
        <div class="notice" role="alert">
            {{ $message }}
        </div>
        @enderror

        <form method="POST"
              action="{{ route('appointments.store', ['slot' => $slot->id]) }}">
            @csrf

            <button class="button button-full" type="submit">
                Подтвердить запись
            </button>
        </form>

        <p class="form-footer">
            <a href="{{ route('doctors.schedule', [
                'doctor' => $slot->doctor_id,
                'date' => $slot->starts_at->setTimezone('Europe/Saratov')->toDateString(),
            ]) }}">
                Вернуться к расписанию
            </a>
        </p>
    </section>
@endsection
