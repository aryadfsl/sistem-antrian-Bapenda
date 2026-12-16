@extends('layouts.plain')

@section('title', 'TV Display')

@section('content')
    <main class="tv-signage" aria-label="TV Display Antrean BAPENDA">
        <header class="tv-signage-header">
            <div class="tv-brand">
                <img class="tv-logo" src="{{ asset('images/logo/logo-bapenda.png') }}" alt="Logo BAPENDA Kota Bandung">
                <img class="tv-logo tv-logo-secondary" src="{{ asset('images/logo/logo-itenas.png') }}" alt="Logo ITENAS">
                <div>
                    <h1>BAPENDA KOTA BANDUNG</h1>
                    <p>Sistem Informasi Antrean Pelayanan</p>
                </div>
            </div>
            <div class="tv-timebox">
                <div id="tv-clock" class="tv-clock">--:--:--</div>
                <div id="tv-date" class="tv-date">-</div>
            </div>
        </header>

        <section class="tv-signage-body">
            <div class="tv-video-panel">
                @if ($tv_video_url)
                    <video class="tv-service-video" autoplay muted loop playsinline data-video-player>
                        <source src="{{ $tv_video_url }}" type="video/mp4">
                    </video>
                    <div class="tv-video-placeholder d-none" data-video-error>
                        <i class="bi bi-exclamation-triangle"></i>
                        <span>Video tidak dapat dimuat</span>
                    </div>
                @else
                    <div class="tv-video-placeholder">
                        <i class="bi bi-camera-video-off"></i>
                        <span>Belum ada video yang diupload</span>
                    </div>
                @endif
            </div>

            <aside class="tv-queue-panel" aria-label="Nomor antrean">
                <div class="tv-current-call">
                    <div class="tv-current-caption" id="tv-current-title">Nomor dipanggil</div>
                    <strong id="tv-current-number">-</strong>
                    <div class="tv-current-destination">
                        <span id="tv-current-loket">-</span>
                        <small id="tv-current-service">-</small>
                    </div>
                    <small id="tv-current-note">Menunggu panggilan...</small>
                </div>
                <h2>STATUS SELURUH LOKET</h2>
                <div id="tv-lokets" class="tv-loket-list"></div>
            </aside>
        </section>

        <footer class="tv-running-text" aria-label="Informasi berjalan">
            <div class="tv-running-track">
                <div class="tv-running-group">
                    @for ($i = 0; $i < 4; $i++)
                        <span data-running-text-item>{{ \App\Services\TvDisplayService::DEFAULT_RUNNING_TEXT }}</span>
                    @endfor
                </div>
                <div class="tv-running-group" aria-hidden="true">
                    @for ($i = 0; $i < 4; $i++)
                        <span data-running-text-item>{{ \App\Services\TvDisplayService::DEFAULT_RUNNING_TEXT }}</span>
                    @endfor
                </div>
            </div>
        </footer>
        <button class="tv-audio-unlock" id="tvAudioUnlock" type="button">
            <i class="bi bi-volume-up"></i>
            <span>Aktifkan Suara</span>
        </button>
    </main>
@endsection

@push('scripts')
    <script>
        const tvDataUrl = "{{ route('tv.data') }}";
        const defaultRunningText = @json(\App\Services\TvDisplayService::DEFAULT_RUNNING_TEXT);
        let previousCalls = {};
        let currentCall = null;
        let tvQueueInitialized = false;
        let runningTextToken = 0;
        let isAudioPlaying = false;
        let audioUnlocked = false;
        let audioUnlockInProgress = false;
        let selectedIndonesianVoice = null;
        let activeAudioKey = null;
        let activeAudioToken = 0;
        let activeRunningTextToken = null;
        const audioUnlockButton = document.getElementById('tvAudioUnlock');
        const monthNames = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        const digitWords = {
            '0': 'nol',
            '1': 'satu',
            '2': 'dua',
            '3': 'tiga',
            '4': 'empat',
            '5': 'lima',
            '6': 'enam',
            '7': 'tujuh',
            '8': 'delapan',
            '9': 'sembilan'
        };

        function padTime(value) {
            return String(value).padStart(2, '0');
        }

        function updateTvClock() {
            const now = new Date();
            document.getElementById('tv-clock').textContent = [
                padTime(now.getHours()),
                padTime(now.getMinutes()),
                padTime(now.getSeconds())
            ].join(':');
            document.getElementById('tv-date').textContent = `${now.getDate()} ${monthNames[now.getMonth()]} ${now.getFullYear()}`;
        }

        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, (character) => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[character]));
        }

        function callKey(call) {
            return call?.nomor && call?.dipanggil_at
                ? `${call.nomor}|${call.dipanggil_at}`
                : null;
        }

        function callStateKey(call) {
            const key = callKey(call);

            return key ? `${key}|${call.status || ''}` : null;
        }

        function getIndonesianVoice() {
            if (!('speechSynthesis' in window)) {
                return null;
            }

            if (selectedIndonesianVoice) {
                return selectedIndonesianVoice;
            }

            const voices = speechSynthesis.getVoices();
            selectedIndonesianVoice = voices.find((voice) => voice.lang === 'id-ID')
                || voices.find((voice) => voice.lang?.toLowerCase().startsWith('id'))
                || voices.find((voice) => voice.name?.toLowerCase().includes('indonesia'))
                || voices[0]
                || null;

            return selectedIndonesianVoice;
        }

        function showAudioUnlockButton() {
            if (audioUnlockButton && 'speechSynthesis' in window) {
                audioUnlockButton.classList.add('is-visible');
            }
        }

        function hideAudioUnlockButton() {
            audioUnlockButton?.classList.remove('is-visible');
        }

        function unlockAudio() {
            return new Promise((resolve) => {
                if (!('speechSynthesis' in window)) {
                    resolve(false);
                    return;
                }

                if (audioUnlocked) {
                    resolve(true);
                    return;
                }

                if (audioUnlockInProgress) {
                    resolve(false);
                    return;
                }

                audioUnlockInProgress = true;

                const utterance = new SpeechSynthesisUtterance(' ');
                utterance.lang = 'id-ID';
                utterance.volume = 0.01;

                const voice = getIndonesianVoice();
                if (voice) {
                    utterance.voice = voice;
                }

                const finish = (unlocked) => {
                    audioUnlockInProgress = false;
                    audioUnlocked = unlocked;

                    if (unlocked) {
                        hideAudioUnlockButton();
                        startCallAudio(currentCall);
                    } else {
                        showAudioUnlockButton();
                    }

                    resolve(unlocked);
                };

                utterance.onend = () => finish(true);
                utterance.onerror = () => finish(false);

                try {
                    speechSynthesis.speak(utterance);
                    setTimeout(() => {
                        if (audioUnlockInProgress && !speechSynthesis.speaking && !speechSynthesis.pending) {
                            finish(false);
                        }
                    }, 1200);
                } catch (error) {
                    finish(false);
                }
            });
        }

        function formatQueueNumberForSpeech(queueNumber) {
            return String(queueNumber ?? '')
                .trim()
                .split('')
                .map((character) => digitWords[character] || character.toUpperCase())
                .join(' ');
        }

        function queueCallText(call) {
            return `Nomor antrean ${formatQueueNumberForSpeech(call.nomor)}, silakan menuju Loket ${call.loket_nomor}.`;
        }

        function speakText(text) {
            return new Promise((resolve) => {
                if (!('speechSynthesis' in window)) {
                    resolve();
                    return;
                }

                const utterance = new SpeechSynthesisUtterance(text);
                utterance.lang = 'id-ID';
                utterance.rate = 0.88;
                utterance.pitch = 1;
                utterance.volume = 1;

                const voice = getIndonesianVoice();
                if (voice) {
                    utterance.voice = voice;
                }

                utterance.onend = resolve;
                utterance.onerror = resolve;
                speechSynthesis.speak(utterance);
            });
        }

        function wait(milliseconds) {
            return new Promise((resolve) => setTimeout(resolve, milliseconds));
        }

        function stopCallAudio() {
            activeAudioToken += 1;
            activeAudioKey = null;
            isAudioPlaying = false;

            if ('speechSynthesis' in window) {
                speechSynthesis.cancel();
            }

            if (activeRunningTextToken !== null) {
                resetRunningText(activeRunningTextToken);
                activeRunningTextToken = null;
            }
        }

        async function waitForSpeechToFinish(token) {
            while (
                activeAudioToken === token
                && 'speechSynthesis' in window
                && (speechSynthesis.speaking || speechSynthesis.pending)
            ) {
                await wait(250);
            }
        }

        async function startCallAudio(call) {
            const key = callKey(call);

            if (!key || call?.status !== @json(\App\Models\Antrian::DIPANGGIL) || !('speechSynthesis' in window)) {
                stopCallAudio();
                return;
            }

            if (!audioUnlocked) {
                showAudioUnlockButton();
                return;
            }

            if (isAudioPlaying && activeAudioKey === key) {
                return;
            }

            stopCallAudio();
            activeAudioKey = key;
            activeAudioToken += 1;
            const token = activeAudioToken;
            isAudioPlaying = true;
            activeRunningTextToken = showRunningCallText(call);

            while (activeAudioToken === token && activeAudioKey === key) {
                await waitForSpeechToFinish(token);

                if (activeAudioToken !== token || activeAudioKey !== key) {
                    break;
                }

                await speakText(queueCallText(call));

                if (activeAudioToken === token && activeAudioKey === key) {
                    await wait(1500);
                }
            }

            if (activeAudioToken === token) {
                isAudioPlaying = false;
            }
        }

        function loketLabel(loket) {
            if (! loket) {
                return '-';
            }

            return loket.jenis_loket === 'bphtb'
                ? 'BPHTB'
                : (loket.nama || `Loket ${loket.nomor}`);
        }

        function currentCallLoketLabel(call) {
            if (! call) {
                return '-';
            }

            return call.jenis_loket === 'bphtb'
                ? 'BPHTB'
                : (call.loket_nama || `Loket ${call.loket_nomor}`);
        }

        function runningTextDestination(call) {
            if (call?.jenis_loket === 'bphtb') {
                return 'Loket BPHTB';
            }

            if (call?.loket_nomor) {
                return `Loket ${call.loket_nomor}`;
            }

            return currentCallLoketLabel(call);
        }

        function setRunningText(message) {
            document.querySelectorAll('[data-running-text-item]').forEach((item) => {
                item.textContent = message;
            });
        }

        function showRunningCallText(call) {
            if (! call?.nomor) {
                return;
            }

            runningTextToken += 1;
            const token = runningTextToken;

            setRunningText(`\uD83D\uDD14 Nomor antrean ${call.nomor} dipersilakan menuju ${runningTextDestination(call)}.`);

            return token;
        }

        function resetRunningText(token = runningTextToken) {
            if (token === runningTextToken) {
                setRunningText(defaultRunningText);
            }
        }

        function updateCurrentCall(call) {
            const hasQueue = Boolean(call?.nomor);

            document.getElementById('tv-current-title').textContent = hasQueue ? 'Nomor dipanggil' : 'BELUM ADA PANGGILAN';
            document.getElementById('tv-current-number').textContent = hasQueue ? call.nomor : '-';
            document.getElementById('tv-current-loket').textContent = hasQueue ? currentCallLoketLabel(call) : '-';
            document.getElementById('tv-current-service').textContent = hasQueue ? (call.jenis_label || '-') : '-';
            document.getElementById('tv-current-note').textContent = hasQueue ? 'Silakan menuju loket' : 'Menunggu panggilan...';

            const panel = document.querySelector('.tv-current-call');
            panel.classList.toggle('has-no-queue', ! hasQueue);
        }

        async function loadTvQueues() {
            try {
                const response = await fetch(tvDataUrl, {headers: {'Accept': 'application/json'}});
                const data = await response.json();
                const lokets = data.lokets ?? [];
                const changedLoket = lokets.find((loket) => (
                    loket.antrian
                        && tvQueueInitialized
                        && previousCalls[loket.nomor] !== `${loket.antrian}|${loket.dipanggil_at || ''}`
                ));
                const nextCurrentCall = data.current_call || null;
                const shouldUpdateCurrentCall = ! tvQueueInitialized || callStateKey(nextCurrentCall) !== callStateKey(currentCall);

                if (shouldUpdateCurrentCall) {
                    updateCurrentCall(nextCurrentCall);
                    currentCall = nextCurrentCall;
                }

                if (nextCurrentCall?.status === @json(\App\Models\Antrian::DIPANGGIL)) {
                    startCallAudio(nextCurrentCall);
                } else {
                    stopCallAudio();
                }

                document.getElementById('tv-lokets').innerHTML = lokets.length
                    ? lokets.map((loket) => `
                        <article class="tv-loket-card ${loket.antrian ? 'is-calling' : ''} ${changedLoket?.nomor === loket.nomor ? 'is-new-call' : ''}">
                            <div class="tv-loket-card-head">
                                <div class="tv-loket-name">${escapeHtml(loketLabel(loket))}</div>
                                <div class="tv-loket-service">${escapeHtml(loket.jenis_label || '-')}</div>
                            </div>
                            <div class="tv-loket-number ${loket.antrian ? '' : 'is-waiting'}">${loket.antrian ? escapeHtml(loket.antrian) : '<i class="bi bi-hourglass-split"></i><span>Menunggu Panggilan</span>'}</div>
                        </article>
                    `).join('')
                    : '<article class="tv-loket-empty">Belum ada loket aktif</article>';

                previousCalls = Object.fromEntries(lokets.map((loket) => [loket.nomor, loket.antrian ? `${loket.antrian}|${loket.dipanggil_at || ''}` : null]));
                tvQueueInitialized = true;
            } catch (error) {
                document.getElementById('tv-lokets').innerHTML = '<article class="tv-loket-empty">Data antrean belum tersedia</article>';
            }
        }

        updateTvClock();
        loadTvQueues();
        setInterval(updateTvClock, 1000);
        setInterval(loadTvQueues, 2000);

        if ('speechSynthesis' in window) {
            speechSynthesis.onvoiceschanged = getIndonesianVoice;
            getIndonesianVoice();
            setTimeout(() => {
                unlockAudio().then((unlocked) => {
                    if (!unlocked) {
                        showAudioUnlockButton();
                    }
                });
            }, 400);
            setTimeout(() => {
                if (!audioUnlocked && !audioUnlockInProgress) {
                    showAudioUnlockButton();
                }
            }, 1000);
            audioUnlockButton?.addEventListener('click', unlockAudio);
            window.addEventListener('pointerdown', unlockAudio, { once: true });
            window.addEventListener('keydown', unlockAudio, { once: true });
        }

        document.querySelectorAll('[data-video-player]').forEach(function (video) {
            video.addEventListener('error', function () {
                const fallback = video.parentElement.querySelector('[data-video-error]');

                video.classList.add('d-none');
                fallback?.classList.remove('d-none');
                console.error('Video TV Display gagal dimuat.', {
                    src: video.currentSrc || video.querySelector('source')?.src,
                    error: video.error,
                });
            });
        });
    </script>
@endpush
