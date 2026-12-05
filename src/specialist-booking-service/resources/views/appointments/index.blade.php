@extends('layouts.app')

@section('title', 'Мои записи')

@section('content')
    <section class="catalog" aria-labelledby="appointments-title">
        <h1 id="appointments-title">Мои записи</h1>
        <p class="subtitle">Ваши предстоящие приёмы.</p>

        @if (session('status'))
            <div class="notice" role="status">
                {{ session('status') }}
            </div>
        @endif

        <div class="doctor-grid">
            @forelse ($appointments as $appointment)
                <article class="doctor-card">
                    <p class="doctor-specialty">
                        {{ $appointment->slot->doctor->specialty }}
                    </p>

                    <h2>{{ $appointment->slot->doctor->name }}</h2>

                    <dl class="profile-details">
                        <dt>Дата и время</dt>
                        <dd>
                            {{ $appointment->slot->starts_at->setTimezone('Europe/Saratov')->format('d.m.Y H:i') }}
                        </dd>

                        <dt>Длительность</dt>
                        <dd>30 минут</dd>
                    </dl>

                    <a class="button"
                       href="{{ route('my-appointments.show', ['appointment' => $appointment->id]) }}">
                        Открыть запись
                    </a>
                </article>
            @empty
                <div class="notice" role="status">
                    У вас пока нет предстоящих записей.
                    <a href="{{ route('doctors.index') }}">Выбрать врача</a>
                </div>
            @endforelse
        </div>
    </section>
@endsection
