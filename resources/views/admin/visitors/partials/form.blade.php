@php
    $isEdit = $visitor->exists;
@endphp

<form method="POST" action="{{ $action }}" class="space-y-6" enctype="multipart/form-data">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="grid gap-4 md:grid-cols-2">
        <x-input-field label="Nama Lengkap" name="full_name" :value="$visitor->full_name" :required="true" placeholder="Nama pengunjung" />
        <x-input-field label="Perusahaan / Instansi" name="company" :value="$visitor->company" placeholder="Opsional" />
        <x-input-field label="Nomor Telepon" name="phone" :value="$visitor->phone" :required="true" placeholder="08xxxxxxxxxx" />
        <x-input-field label="Email" name="email" type="email" :value="$visitor->email" placeholder="Opsional" />
        <x-input-field label="Jadwal Kunjungan" name="scheduled_at" type="datetime-local" :value="old('scheduled_at', $visitor->scheduled_at?->format('Y-m-d\TH:i'))" :required="true" />
        <div>
            <label class="label" for="purpose_id">Keperluan Kunjungan <span class="text-red-500">*</span></label>
            <select id="purpose_id" name="purpose_id" class="input @error('purpose_id') input-error @enderror" required>
                <option value="">Pilih keperluan</option>
                @foreach ($purposes as $purpose)
                    <option value="{{ $purpose->id }}" @selected((string) old('purpose_id', $visitor->purpose_id) === (string) $purpose->id)>{{ $purpose->name }}</option>
                @endforeach
            </select>
            @error('purpose_id')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <x-input-field label="Nama Tujuan / Host" name="host_name" :value="$visitor->host_name" :required="true" placeholder="Nama staf yang dituju" />
        <div>
            <label class="label" for="host_user_id">Staf Tujuan</label>
            <select id="host_user_id" name="host_user_id" class="input @error('host_user_id') input-error @enderror">
                <option value="">Tidak ditentukan</option>
                @foreach ($hosts as $host)
                    <option value="{{ $host->id }}" @selected((string) old('host_user_id', $visitor->host_user_id) === (string) $host->id)>{{ $host->name }}</option>
                @endforeach
            </select>
            @error('host_user_id')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div>
        <label class="label" for="notes">Catatan</label>
        <textarea id="notes" name="notes" rows="3" class="input @error('notes') input-error @enderror" placeholder="Catatan tambahan">{{ old('notes', $visitor->notes) }}</textarea>
        @error('notes')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid gap-6 md:grid-cols-2">
        <div class="space-y-3">
            <p class="section-title text-base">Foto Pengunjung</p>
            <x-input-field label="Unggah Foto" name="photo" type="file" accept="image/*" capture="environment" />
            <input type="hidden" id="photo_data" name="photo_data" value="{{ old('photo_data') }}" />
            <img id="photo-preview" class="hidden h-32 w-32 rounded-xl object-cover" alt="Pratinjau foto" />
            <video id="camera-video" class="hidden h-40 w-full rounded-xl bg-ink" autoplay playsinline></video>
            <div class="flex flex-wrap gap-2">
                <button type="button" id="open-camera" class="btn-secondary">Ambil dari Kamera</button>
                <button type="button" id="capture-photo" class="btn-secondary hidden">Ambil Foto</button>
            </div>
            @if ($visitor->photo_path)
                <p class="text-xs text-slate-400">
                    <a href="{{ route('admin.files.download', ['path' => $visitor->photo_path]) }}" class="font-semibold text-gold-dark underline">Lihat foto tersimpan</a>
                </p>
            @endif
        </div>

        <div class="space-y-3">
            <p class="section-title text-base">Tanda Tangan</p>
            <x-input-field label="Unggah Tanda Tangan" name="signature" type="file" accept="image/*" />
            <canvas id="signature-canvas" width="600" height="160" class="input h-40 w-full touch-none"></canvas>
            <input type="hidden" id="signature_data" name="signature_data" value="{{ old('signature_data') }}" />
            <button type="button" id="clear-signature" class="btn-secondary">Hapus Tanda Tangan</button>
            @if ($visitor->signature_path)
                <p class="text-xs text-slate-400">
                    <a href="{{ route('admin.files.download', ['path' => $visitor->signature_path]) }}" class="font-semibold text-gold-dark underline">Lihat tanda tangan tersimpan</a>
                </p>
            @endif
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <button type="submit" class="btn-gold">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Pengunjung' }}</button>
        <a href="{{ $isEdit ? route('admin.visitors.show', $visitor) : route('admin.visitors.index') }}" class="btn-secondary">Batal</a>
    </div>
</form>

@push('scripts')
<script>
    (() => {
        const signatureCanvas = document.getElementById('signature-canvas');
        const signatureData = document.getElementById('signature_data');
        const clearSignature = document.getElementById('clear-signature');

        if (signatureCanvas && signatureData && clearSignature) {
            const context = signatureCanvas.getContext('2d');
            context.fillStyle = '#ffffff';
            context.fillRect(0, 0, signatureCanvas.width, signatureCanvas.height);
            context.strokeStyle = '#1e293b';
            context.lineWidth = 2;
            context.lineCap = 'round';
            let drawing = false;

            const position = (event) => {
                const bounds = signatureCanvas.getBoundingClientRect();
                return {
                    x: (event.clientX - bounds.left) * (signatureCanvas.width / bounds.width),
                    y: (event.clientY - bounds.top) * (signatureCanvas.height / bounds.height)
                };
            };

            signatureCanvas.addEventListener('pointerdown', (event) => {
                drawing = true;
                signatureCanvas.setPointerCapture(event.pointerId);
                const point = position(event);
                context.beginPath();
                context.moveTo(point.x, point.y);
            });

            signatureCanvas.addEventListener('pointermove', (event) => {
                if (!drawing) {
                    return;
                }
                const point = position(event);
                context.lineTo(point.x, point.y);
                context.stroke();
            });

            const finish = () => {
                if (!drawing) {
                    return;
                }
                drawing = false;
                signatureData.value = signatureCanvas.toDataURL('image/png');
            };

            signatureCanvas.addEventListener('pointerup', finish);
            signatureCanvas.addEventListener('pointerleave', finish);

            clearSignature.addEventListener('click', () => {
                context.fillStyle = '#ffffff';
                context.fillRect(0, 0, signatureCanvas.width, signatureCanvas.height);
                signatureData.value = '';
            });
        }

        const video = document.getElementById('camera-video');
        const openCamera = document.getElementById('open-camera');
        const capturePhoto = document.getElementById('capture-photo');
        const photoData = document.getElementById('photo_data');
        const photoPreview = document.getElementById('photo-preview');
        let stream = null;

        openCamera?.addEventListener('click', async () => {
            if (!navigator.mediaDevices?.getUserMedia) {
                return;
            }
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
            video.srcObject = stream;
            video.classList.remove('hidden');
            capturePhoto.classList.remove('hidden');
            await video.play();
        });

        capturePhoto?.addEventListener('click', () => {
            const canvas = document.createElement('canvas');
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
            const dataUrl = canvas.toDataURL('image/jpeg', 0.85);
            photoData.value = dataUrl;
            photoPreview.src = dataUrl;
            photoPreview.classList.remove('hidden');
            stream?.getTracks().forEach((track) => track.stop());
            video.classList.add('hidden');
            capturePhoto.classList.add('hidden');
        });
    })();
</script>
@endpush
