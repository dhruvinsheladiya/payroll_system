@extends('layouts.app')

@php
    // Format a minute count as "Hh Mm".
    $hm = fn (int $minutes) => intdiv($minutes, 60).'h '.str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT).'m';

    $open = $today?->openSession();
    $working = $open !== null;
@endphp

@section('content')
<div class="container">
    <h1 class="h3 mb-3">My Attendance</h1>

    <div class="card mb-4">
        <div class="card-body">
            <div class="row align-items-center g-3">
                <div class="col-md-6">
                    <h5 class="mb-2">Today — {{ now()->format('d M Y') }}</h5>

                    @if ($working)
                        <span class="badge bg-success mb-2">● Working</span>
                    @elseif ($today && $today->sessions->isNotEmpty())
                        <span class="badge bg-secondary mb-2">Clocked Out</span>
                    @else
                        <span class="badge bg-light text-dark mb-2">Not started</span>
                    @endif

                    {{-- Live timer: ticks from the open session's clock-in while working. --}}
                    <div class="display-6 fw-bold font-monospace mb-1"
                         id="live-timer"
                         data-start="{{ $open?->clock_in?->toIso8601String() }}">
                        @if ($working)
                            00:00:00
                        @else
                            {{ $hm($today?->total_work_minutes ?? 0) }}
                        @endif
                    </div>
                    <div class="text-muted small">
                        @if ($working)
                            Current session — clocked in at {{ $open->clock_in->format('h:i A') }}
                        @else
                            Total worked today
                        @endif
                    </div>
                </div>

                <div class="col-md-3">
                    {{-- Work / Break totals for the day. Work time ticks live while working. --}}
                    <div class="border rounded p-3 mb-2">
                        <div class="text-muted small text-uppercase">Work Time</div>
                        <div class="h4 mb-0"
                             id="work-time"
                             data-base-seconds="{{ ($today?->total_work_minutes ?? 0) * 60 }}">
                            {{ $hm($today?->total_work_minutes ?? 0) }}
                        </div>
                    </div>
                    <div class="border rounded p-3">
                        <div class="text-muted small text-uppercase">Break Time</div>
                        <div class="h4 mb-0">{{ $hm($today?->total_break_minutes ?? 0) }}</div>
                    </div>
                </div>

                <div class="col-md-3 text-md-end">
                    @if ($working)
                        <form action="{{ route('attendance.clock-out') }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-danger btn-lg w-100">Clock Out</button>
                        </form>
                    @else
                        <form action="{{ route('attendance.clock-in') }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-success btn-lg w-100">Clock In</button>
                        </form>
                    @endif

                    @if ($today)
                        <div class="small text-muted mt-2">
                            First in: {{ $today->first_in?->format('h:i A') ?? '—' }}
                            @if ($today->late_minutes > 0)
                                <span class="text-danger">({{ $today->late_minutes }} min late)</span>
                            @endif
                            <br>Last out: {{ $today->last_out?->format('h:i A') ?? '—' }}
                            <br>Overtime: {{ $today->overtime_hours }} h
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Today's session log. --}}
    <h2 class="h5 mb-2">Today's Sessions</h2>
    <div class="card mb-4">
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 3rem;">#</th>
                        <th>Clock In</th>
                        <th>Clock Out</th>
                        <th class="text-end">Duration</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($today?->sessions ?? [] as $i => $session)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>{{ $session->clock_in->format('h:i A') }}</td>
                            <td>
                                @if ($session->clock_out)
                                    {{ $session->clock_out->format('h:i A') }}
                                @else
                                    <span class="badge bg-success">In progress</span>
                                @endif
                            </td>
                            <td class="text-end">
                                @if ($session->duration_minutes !== null)
                                    {{ $hm($session->duration_minutes) }}
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">No sessions yet today.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <h2 class="h5 mb-2">History</h2>
    <form method="GET" action="{{ route('attendance.me') }}" class="row g-2 mb-3">
        <div class="col-auto">
            <input type="date" name="from" value="{{ $from }}" class="form-control" aria-label="From">
        </div>
        <div class="col-auto">
            <input type="date" name="to" value="{{ $to }}" class="form-control" aria-label="To">
        </div>
        <div class="col-auto d-flex gap-2">
            <button type="submit" class="btn btn-outline-secondary">Filter</button>
            <a href="{{ route('attendance.me') }}" class="btn btn-link">Reset</a>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>First In</th>
                        <th>Last Out</th>
                        <th class="text-end">Work</th>
                        <th class="text-end">Break</th>
                        <th class="text-end">Late (min)</th>
                        <th class="text-end">Overtime</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($history as $row)
                        <tr>
                            <td>{{ $row->date->format('d M Y') }}</td>
                            <td>{{ $row->first_in?->format('h:i A') ?? '—' }}</td>
                            <td>{{ $row->last_out?->format('h:i A') ?? '—' }}</td>
                            <td class="text-end">{{ $hm($row->total_work_minutes) }}</td>
                            <td class="text-end">{{ $hm($row->total_break_minutes) }}</td>
                            <td class="text-end">{{ $row->late_minutes }}</td>
                            <td class="text-end">{{ $row->overtime_hours }}</td>
                            <td><span class="badge bg-{{ $row->status->color() }}">{{ $row->status->label() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No attendance records.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $history->links() }}</div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const timerEl = document.getElementById('live-timer');
        const workEl = document.getElementById('work-time');
        const startIso = timerEl ? timerEl.dataset.start : '';

        // No open session → nothing ticks; the server-rendered totals stand.
        if (!startIso) {
            return;
        }

        const startMs = new Date(startIso).getTime();
        const baseWorkSeconds = parseInt(workEl ? workEl.dataset.baseSeconds : '0', 10) || 0;

        const two = (n) => String(n).padStart(2, '0');

        const asClock = (totalSeconds) => {
            const h = Math.floor(totalSeconds / 3600);
            const m = Math.floor((totalSeconds % 3600) / 60);
            const s = totalSeconds % 60;
            return `${two(h)}:${two(m)}:${two(s)}`;
        };

        const asHm = (totalSeconds) => {
            const h = Math.floor(totalSeconds / 3600);
            const m = Math.floor((totalSeconds % 3600) / 60);
            return `${h}h ${two(m)}m`;
        };

        const tick = () => {
            const elapsed = Math.max(0, Math.floor((Date.now() - startMs) / 1000));
            timerEl.textContent = asClock(elapsed);
            // Work time today = finalized work + the live current session.
            if (workEl) {
                workEl.textContent = asHm(baseWorkSeconds + elapsed);
            }
        };

        tick();
        setInterval(tick, 1000);
    })();
</script>
@endpush
