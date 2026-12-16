@extends('layouts.plain')

@section('title', 'Panel Loket')

@section('content')
    <main class="queue-page single-loket">
        <div class="loket-dashboard">
            <section class="queue-card">
                <form method="POST" action="{{ route('logout') }}" class="logout-form">
                    @csrf
                    <button type="submit" class="btn btn-danger logout-button"><i class="bi bi-box-arrow-right me-1"></i>Keluar</button>
                </form>

                <div class="operator-brand">
                    <img src="{{ asset('images/logo/logo-bapenda.png') }}" alt="Logo BAPENDA">
                    <div>
                        <span>Panel Operator</span>
                        <strong>BAPENDA Kota Bandung</strong>
                    </div>
                </div>
                <div class="queue-card-header">
                    <div>
                        <h2>{{ auth()->user()->loket?->nama ?? 'Loket' }}</h2>
                        <div class="queue-service-status queue-service-status-header {{ $active ? 'd-none' : '' }}" id="loketServiceStatus">Belum ada antrean aktif</div>
                    </div>
                    <div class="loket-header-badges">
                        <span class="status-badge">{{ auth()->user()->loket?->jenisLabel() ?? 'ACTIVE' }}</span>
                        <span class="waiting-badge">ANTREAN MENUNGGU <strong id="waitingQueueCount">{{ $waitingQueuesCount }}</strong></span>
                    </div>
                </div>

                @if (session('status'))
                    <div class="alert alert-info" id="loketStatusMessage">{{ session('status') }}</div>
                @else
                    <div class="alert alert-info d-none" id="loketStatusMessage"></div>
                @endif

                <p class="queue-label">Sedang dipanggil</p>
                <div class="queue-number" id="loketCurrentNumber">{{ $active?->nomor ?? '-' }}</div>

                <div class="loket-actions">
                    <form method="POST" action="{{ route('loket.start') }}" id="startQueueForm">
                        @csrf
                        <button class="btn start-button action-button" id="startQueueButton"><i class="bi bi-play-fill me-1"></i>MULAI</button>
                    </form>
                    <form method="POST" action="{{ route('loket.complete') }}" id="completeQueueForm">
                        @csrf
                        <button class="btn btn-success complete-button action-button"><i class="bi bi-check2 me-1"></i>SELESAI</button>
                    </form>
                    <form method="POST" action="{{ route('loket.recall') }}" id="recallQueueForm">
                        @csrf
                        <button type="submit" class="btn recall-button action-button"><i class="bi bi-megaphone-fill me-1"></i>PANGGIL ULANG</button>
                    </form>
                    <form method="POST" action="{{ route('loket.next') }}" id="nextQueueForm">
                        @csrf
                        <button class="btn next-button action-button" id="nextQueueButton"><i class="bi bi-chevron-right me-1"></i>NEXT</button>
                    </form>
                    <form method="POST" action="{{ route('loket.skip') }}" id="skipQueueForm">
                        @csrf
                        <button class="btn skip-button action-button"><i class="bi bi-skip-forward me-1"></i>SKIP</button>
                    </form>
                </div>
            </section>

        </div>
    </main>

@endsection

@push('scripts')
    <script>
        const currentQueueNumber = document.getElementById('loketCurrentNumber');
        const serviceStatus = document.getElementById('loketServiceStatus');
        const statusMessage = document.getElementById('loketStatusMessage');
        const recallQueueForm = document.getElementById('recallQueueForm');
        const nextQueueForm = document.getElementById('nextQueueForm');
        const nextQueueButton = document.getElementById('nextQueueButton');
        const startQueueForm = document.getElementById('startQueueForm');
        const startQueueButton = document.getElementById('startQueueButton');
        const skipQueueForm = document.getElementById('skipQueueForm');
        const completeQueueForm = document.getElementById('completeQueueForm');
        const waitingQueueCount = document.getElementById('waitingQueueCount');
        let activeNomor = @json($active?->nomor);
        let activeStatus = @json($active?->status);

        function updateLoketNumber(nomor, statusLabel = null, status = null) {
            activeNomor = nomor || null;
            activeStatus = status || null;
            currentQueueNumber.textContent = nomor || '-';
            serviceStatus.textContent = 'Belum ada antrean aktif';
            serviceStatus.classList.toggle('d-none', Boolean(nomor));
            startQueueButton.disabled = status !== @json(\App\Models\Antrian::DIPANGGIL);
        }

        function updateWaitingQueueCount(total = 0) {
            waitingQueueCount.textContent = total;
        }

        function showLoketStatus(message, isError = false) {
            if (!message) {
                statusMessage.classList.add('d-none');
                return;
            }

            statusMessage.textContent = message;
            statusMessage.classList.toggle('alert-info', !isError);
            statusMessage.classList.toggle('alert-danger', isError);
            statusMessage.classList.remove('d-none');
        }

        function applyQueueData(data) {
            updateLoketNumber(data.nomor, data.status_label, data.status);
            updateWaitingQueueCount(data.waiting_count || 0);
        }

        async function submitQueueAction(form, button = null, options = {}) {
            button?.setAttribute('disabled', 'disabled');
            showLoketStatus('');

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
                    },
                });

                if (!response.ok) {
                    throw new Error(options.errorMessage || 'Aksi gagal diproses.');
                }

                const data = await response.json();
                applyQueueData(data);

                if (data.message) {
                    showLoketStatus(data.message);
                }
            } catch (error) {
                showLoketStatus(error.message || 'Aksi gagal diproses.', true);
                await refreshLoketNumber();
            } finally {
                button?.removeAttribute('disabled');
            }
        }

        async function refreshLoketNumber() {
            const response = await fetch("{{ route('loket.current') }}", {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!response.ok) {
                return;
            }

            const data = await response.json();
            applyQueueData(data);
        }

        nextQueueForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            await submitQueueAction(nextQueueForm, nextQueueButton, { errorMessage: 'NEXT gagal diproses.' });
        });

        startQueueForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            await submitQueueAction(startQueueForm, startQueueButton, {
                errorMessage: 'MULAI gagal diproses.',
            });
        });

        skipQueueForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            await submitQueueAction(skipQueueForm, null, {
                errorMessage: 'SKIP gagal diproses.',
            });
        });

        completeQueueForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            await submitQueueAction(completeQueueForm, null, {
                errorMessage: 'SELESAI gagal diproses.',
            });
        });

        recallQueueForm.addEventListener('submit', (event) => {
            event.preventDefault();

            if (!activeNomor) {
                showLoketStatus('Belum ada antrian yang sedang dipanggil.');
                return;
            }

            showLoketStatus(`Nomor ${activeNomor} masih tampil dan dipanggil melalui TV Display.`);
        });

        updateLoketNumber(activeNomor, @json($active?->statusLabel()), activeStatus);

        setInterval(refreshLoketNumber, 3000);
    </script>
@endpush
