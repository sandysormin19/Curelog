<input type="hidden" name="lat" data-near-lat>
<input type="hidden" name="lng" data-near-lng>

<button type="button" class="btn btn-outline" data-near-button>
    Terdekat dari Saya
</button>

<p class="nearby-message" data-near-message role="status" hidden></p>

@once
    @push('scripts')
        <script>
            document.querySelectorAll('[data-near-button]').forEach((button) => {
                button.addEventListener('click', () => {
                    const form = button.closest('form');
                    const message = form.querySelector('[data-near-message]');

                    function fail(text) {
                        message.textContent = text;
                        message.hidden = false;
                    }

                    if (!navigator.geolocation) {
                        fail('Browser ini tidak mendukung lokasi. Gunakan pilihan kota.');
                        return;
                    }

                    navigator.geolocation.getCurrentPosition((position) => {
                        // Dibulatkan sekitar 100 meter; lokasi hanya dipakai untuk mengurutkan dan tidak disimpan.
                        form.querySelector('[data-near-lat]').value = position.coords.latitude.toFixed(3);
                        form.querySelector('[data-near-lng]').value = position.coords.longitude.toFixed(3);
                        form.submit();
                    }, () => fail('Lokasi tidak bisa diambil. Izinkan akses lokasi atau gunakan pilihan kota.'));
                });
            });
        </script>
    @endpush
@endonce
