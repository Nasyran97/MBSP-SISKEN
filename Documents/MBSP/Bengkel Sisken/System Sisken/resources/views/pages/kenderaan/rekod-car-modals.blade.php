@php
    $status = strtoupper(trim($car->STATUS_DATA ?? $car->status_data ?? '-'));
@endphp

        @php
            $vehicleId = $car->ID ?? $car->id ?? $index;
            $geranFile = $car->GERAN_FILE ?? $car->geran_file ?? null;
            $cnFile = $car->CN_FILE ?? $car->cn_file ?? null;

            $formatDate = function ($date) {
                if (!$date || $date === '-') {
                    return '-';
                }

                try {
                    return \Carbon\Carbon::parse($date)->format('d/m/Y');
                } catch (\Exception $e) {
                    return '-';
                }
            };

            $details = [
                'No Plat' => $car->NO_PLAT ?? $car->no_plat ?? '-',
                'Buatan' => $car->BUATAN ?? $car->buatan ?? '-',
                'Model' => $car->MODEL ?? $car->model ?? '-',
                'Jabatan' => $car->JABATAN ?? $car->jabatan ?? '-',
                'Kod Jabatan' => $car->KOD_JABATAN ?? $car->kod_jabatan ?? '-',
                'Jenis Bahan Bakar' => $car->JENIS_BAHAN_BAKAR ?? $car->jenis_bahan_bakar ?? '-',
                'Tahun Dibuat' => $car->TAHUN_DIBUAT ?? $car->tahun_dibuat ?? '-',
                'Jenis Badan' => $car->JENIS_BADAN ?? $car->jenis_badan ?? '-',
                'Keupayaan Enjin' => $car->KEUPAYAAN_ENJIN ?? $car->keupayaan_enjin ?? '-',
                'No Chasis' => $car->NO_CHASIS ?? $car->no_chasis ?? '-',
                'No Enjin' => $car->NO_ENJIN ?? $car->no_enjin ?? '-',
                'Kelas Kegunaan' => $car->KELAS_KEGUNAAN ?? $car->kelas_kegunaan ?? '-',
                'Jenis Kenderaan' => $car->JENIS_KENDERAAN ?? $car->jenis_kenderaan ?? '-',
                'Lokasi Penempatan' => $car->LOKASI_PENEMPATAN ?? $car->lokasi_penempatan ?? '-',
                'Pengawas Kenderaan' => $car->PENGAWAS_KENDERAAN ?? $car->pengawas_kenderaan ?? '-',
                'Tarikh Pendaftaran' => $formatDate($car->TARIKH_PENDAFTARAN ?? $car->tarikh_pendaftaran ?? null),
                'Kelas Kenderaan' => $car->KELAS_KENDERAAN ?? $car->kelas_kenderaan ?? '-',
                'Nama Pembekal' => $car->NAMA_PEMBEKAL ?? $car->nama_pembekal ?? '-',
                'Alamat Pembekal' => $car->ALAMAT_PEMBEKAL ?? $car->alamat_pembekal ?? '-',
                'Tarikh Beli' => $formatDate($car->TARIKH_BELI ?? $car->tarikh_beli ?? null),
                'Harga Beli' => $car->HARGA_BELI ?? $car->harga_beli ?? '-',
                'Status' => $status === 'INACTIVE' ? 'TAK AKTIF' : ($car->STATUS_DATA ?? $car->status_data ?? '-'),
            ];
        @endphp

        {{-- MODAL INFO --}}
        <div id="vehicle-modal-{{ $vehicleId }}" class="vehicle-modal hidden">
            <div class="vehicle-modal-overlay" onclick="closeVehicleModal('vehicle-modal-{{ $vehicleId }}')"></div>

            <div class="vehicle-modal-card">
                <div class="flex items-center justify-between border-b border-gray-200 pb-4 mb-4">
                    <div>
                        <h3 class="text-xl font-bold text-gray-900">
                            Maklumat Kenderaan
                        </h3>
                        <p class="text-sm text-gray-500">
                            {{ $car->NO_PLAT ?? $car->no_plat ?? '-' }}
                        </p>
                    </div>

                    <button type="button"
                            class="modal-close-btn"
                            onclick="closeVehicleModal('vehicle-modal-{{ $vehicleId }}')">
                        ×
                    </button>
                </div>

                <div class="grid grid-cols-12 gap-4 text-sm">
                    @foreach($details as $label => $value)
                        <div class="col-span-6">
                            <div class="detail-box">
                                <div class="detail-label">
                                    {{ $label }}
                                </div>
                                <div class="detail-value">
                                    {{ $value ?: '-' }}
                                </div>
                            </div>
                        </div>
                    @endforeach

                    <div class="col-span-6">
                        <div class="detail-box">
                            <div class="detail-label">Geran</div>
                            <div class="detail-value">
                                @if($geranFile)
                                    <button type="button"
                                            class="file-link"
                                            onclick="openVehicleModal('file-geran-modal-{{ $vehicleId }}')">
                                        Lihat
                                    </button>
                                @else
                                    <button type="button"
                                            class="upload-btn"
                                            onclick="openVehicleModal('file-geran-modal-{{ $vehicleId }}')">
                                        Upload
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="col-span-6">
                        <div class="detail-box">
                            <div class="detail-label">CN</div>
                            <div class="detail-value">
                                @if($cnFile)
                                    <button type="button"
                                            class="file-link"
                                            onclick="openVehicleModal('file-cn-modal-{{ $vehicleId }}')">
                                        Lihat
                                    </button>
                                @else
                                    <button type="button"
                                            class="upload-btn"
                                            onclick="openVehicleModal('file-cn-modal-{{ $vehicleId }}')">
                                        Upload
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- GERAN MODAL --}}
        <div id="file-geran-modal-{{ $vehicleId }}" class="vehicle-modal hidden">
            <div class="vehicle-modal-overlay" onclick="closeVehicleModal('file-geran-modal-{{ $vehicleId }}')"></div>

            <div class="vehicle-modal-card upload-modal-card">
                <div class="flex items-center justify-between border-b border-gray-200 pb-4 mb-4">
                    <div>
                        <h3 class="text-xl font-bold text-gray-900">Geran</h3>
                        <p class="text-sm text-gray-500">
                            {{ $car->NO_PLAT ?? $car->no_plat ?? '-' }}
                        </p>
                    </div>

                    <button type="button"
                            class="modal-close-btn"
                            onclick="closeVehicleModal('file-geran-modal-{{ $vehicleId }}')">
                        ×
                    </button>
                </div>

                @if($geranFile)
                    <div class="file-info-box">
                        <div class="detail-label">Nama Fail</div>
                        <div class="detail-value">
                            {{ basename($geranFile) }}
                        </div>

                        <a href="{{ route('rekod-car-view-file', ['path' => $geranFile]) }}"
                           target="_blank"
                           class="submit-btn mt-4">
                            Buka Fail
                        </a>
                    </div>

                    <hr class="my-4">

                    <form action="{{ route('rekod-car-upload-file', $vehicleId) }}"
                          method="POST"
                          enctype="multipart/form-data">
                        @csrf

                        <input type="hidden" name="file_type" value="geran">

                        <label class="block text-sm font-semibold mb-2">
                            Ganti Fail Geran
                        </label>

                        <input type="file"
                               name="upload_file"
                               class="file-input"
                               accept=".pdf,.jpg,.jpeg,.png"
                               required>

                        <div class="flex justify-end gap-2 mt-4">
                            <button type="submit" class="submit-btn">
                                Ganti Fail
                            </button>
                        </div>
                    </form>

                    <form action="{{ route('rekod-car-delete-file', $vehicleId) }}"
                          method="POST"
                          class="mt-3"
                          onsubmit="return confirm('Padam fail Geran ini?')">
                        @csrf
                        @method('DELETE')

                        <input type="hidden" name="file_type" value="geran">

                        <button type="submit" class="file-delete-btn">
                            Delete
                        </button>
                    </form>
                @else
                    <form action="{{ route('rekod-car-upload-file', $vehicleId) }}"
                          method="POST"
                          enctype="multipart/form-data">
                        @csrf

                        <input type="hidden" name="file_type" value="geran">

                        <label class="block text-sm font-semibold mb-2">
                            Upload Fail Geran
                        </label>

                        <input type="file"
                               name="upload_file"
                               class="file-input"
                               accept=".pdf,.jpg,.jpeg,.png"
                               required>

                        <div class="flex justify-end gap-2 mt-4">
                            <button type="button"
                                    class="cancel-btn"
                                    onclick="closeVehicleModal('file-geran-modal-{{ $vehicleId }}')">
                                Batal
                            </button>

                            <button type="submit" class="submit-btn">
                                Upload
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>

        {{-- CN MODAL --}}
        <div id="file-cn-modal-{{ $vehicleId }}" class="vehicle-modal hidden">
            <div class="vehicle-modal-overlay" onclick="closeVehicleModal('file-cn-modal-{{ $vehicleId }}')"></div>

            <div class="vehicle-modal-card upload-modal-card">
                <div class="flex items-center justify-between border-b border-gray-200 pb-4 mb-4">
                    <div>
                        <h3 class="text-xl font-bold text-gray-900">CN</h3>
                        <p class="text-sm text-gray-500">
                            {{ $car->NO_PLAT ?? $car->no_plat ?? '-' }}
                        </p>
                    </div>

                    <button type="button"
                            class="modal-close-btn"
                            onclick="closeVehicleModal('file-cn-modal-{{ $vehicleId }}')">
                        ×
                    </button>
                </div>

                @if($cnFile)
                    <div class="file-info-box">
                        <div class="detail-label">Nama Fail</div>
                        <div class="detail-value">
                            {{ basename($cnFile) }}
                        </div>

                        <a href="{{ route('rekod-car-view-file', ['path' => $cnFile]) }}"
                           target="_blank"
                           class="submit-btn mt-4">
                            Buka Fail
                        </a>
                    </div>

                    <hr class="my-4">

                    <form action="{{ route('rekod-car-upload-file', $vehicleId) }}"
                          method="POST"
                          enctype="multipart/form-data">
                        @csrf

                        <input type="hidden" name="file_type" value="cn">

                        <label class="block text-sm font-semibold mb-2">
                            Ganti Fail CN
                        </label>

                        <input type="file"
                               name="upload_file"
                               class="file-input"
                               accept=".pdf,.jpg,.jpeg,.png"
                               required>

                        <div class="flex justify-end gap-2 mt-4">
                            <button type="submit" class="submit-btn">
                                Edit / Replace
                            </button>
                        </div>
                    </form>

                    <form action="{{ route('rekod-car-delete-file', $vehicleId) }}"
                          method="POST"
                          class="mt-3"
                          onsubmit="return confirm('Padam fail CN ini?')">
                        @csrf
                        @method('DELETE')

                        <input type="hidden" name="file_type" value="cn">

                        <button type="submit" class="file-delete-btn">
                            Delete
                        </button>
                    </form>
                @else
                    <form action="{{ route('rekod-car-upload-file', $vehicleId) }}"
                          method="POST"
                          enctype="multipart/form-data">
                        @csrf

                        <input type="hidden" name="file_type" value="cn">

                        <label class="block text-sm font-semibold mb-2">
                            Upload Fail CN
                        </label>

                        <input type="file"
                               name="upload_file"
                               class="file-input"
                               accept=".pdf,.jpg,.jpeg,.png"
                               required>

                        <div class="flex justify-end gap-2 mt-4">
                            <button type="button"
                                    class="cancel-btn"
                                    onclick="closeVehicleModal('file-cn-modal-{{ $vehicleId }}')">
                                Batal
                            </button>

                            <button type="submit" class="submit-btn">
                                Upload
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
