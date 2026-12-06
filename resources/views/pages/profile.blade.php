@extends('layouts.app')

@section('title', 'Profil — OVERSEE')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="ax-card p-6">
        <h2 class="text-xl font-bold mb-6 flex items-center gap-2">
            <svg class="w-6 h-6 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
            Edit Profil
        </h2>

        <form id="profileForm" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-400 mb-1">Nama</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                    class="ax-input w-full">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-400 mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                    class="ax-input w-full">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-400 mb-1">Password Baru</label>
                <input type="password" name="password" placeholder="Kosongkan jika tidak ingin mengubah"
                    class="ax-input w-full">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-400 mb-1">Konfirmasi Password</label>
                <input type="password" name="password_confirmation"
                    class="ax-input w-full">
            </div>

            <div class="flex justify-end gap-2">
                <button type="button" onclick="window.location.href='{{ route('home') }}'" class="ax-btn-ghost px-4 py-2">
                    Batal
                </button>
                <button type="submit" class="ax-btn-primary px-4 py-2">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    document.getElementById('profileForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const form = e.target;
        const btn = form.querySelector('button[type="submit"]');
        const original = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = 'Menyimpan...';

        const formData = new FormData(form);
        formData.append('_token', '{{ csrf_token() }}');

        try {
            const res = await fetch('{{ route('profile.update') }}', {
                method: 'POST',
                body: formData,
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const json = await res.json();

            if (res.ok) {
                alert(json.message);
                window.location.href = '{{ route('home') }}';
            } else {
                if (json.errors) {
                    let msg = '';
                    for (const [key, val] of Object.entries(json.errors)) {
                        msg += val[0] + '\n';
                    }
                    alert(msg);
                } else {
                    alert(json.message || 'Terjadi kesalahan.');
                }
            }
        } catch (err) {
            alert('Gagal menyambung ke server.');
        } finally {
            btn.disabled = false;
            btn.innerHTML = original;
        }
    });
</script>
@endsection