@extends('layouts.app')

@section('title', 'Расписание — '.$doctor->name)

@section('content')
    <section class="card" aria-labelledby="schedule-title">
        <p class="subtitle">
            <a href="{{ route('doctors.index') }}">
                ← Вернуться к каталогу
            </a>
        </p>

        <h1 id="schedule-title">{{ $doctor->name }}</h1>
        <p class="subtitle">{{ $doctor->specialty }}</p>

        @if (session('status'))
            <div class="notice" role="status">
                {{ session('status') }}
            </div>
        @endif

        <form method="GET"
              action="{{ route('doctors.schedule', ['doctor' => $doctor->id]) }}">
            <x-form-field
                name="date"
                label="Дата приёма"
                type="date"
                :value="$selectedDate"
                :min="$today"
                max="9999-12-31"
                required
            />

            <button class="button button-full" type="submit">
                Показать время
            </button>
        </form>

        <p class="subtitle" style="margin-top: 24px;">
            Время указано по Саратову. Приём длится 30 минут.
        </p>

        @forelse ($slots as $slot)
            <div class="notice">
                <p>
                    {{ $slot->starts_at->setTimezone('Europe/Saratov')->format('H:i') }}
                    —
                    {{ $slot->ends_at->setTimezone('Europe/Saratov')->format('H:i') }}
                </p>

                <a class="button"
                   href="{{ route('appointments.create', ['slot' => $slot->id]) }}">
                    Записаться
                </a>
            </div>
        @empty
            <div class="notice" role="status">
                На выбранную дату свободного времени нет.
                Выберите другую дату.
            </div>
        @endforelse
    </section>
@endsection
