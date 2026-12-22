@extends('layouts.app')

@section('title', 'Mon profil')
@section('page-heading', 'Mon profil')

@section('content')
    <div class="mb-7"><p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-700">Paramètres personnels</p><h1 class="mt-2 text-2xl font-semibold tracking-tight text-slate-950">Mon profil</h1><p class="mt-2 text-sm text-slate-500">Mettez à jour vos informations, votre photo ou votre mot de passe.</p></div>
    @php($input = 'form-control')

    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="max-w-3xl rounded-3xl border border-slate-200/70 bg-white p-5 shadow-[0_18px_55px_-35px_rgba(15,23,42,0.22)] sm:p-7">
        @csrf @method('PUT')
        <div class="mb-6 flex items-center gap-4 border-b border-slate-100 pb-6">
            @if ($user->profilePhotoDataUri())<img id="profile-photo-preview" class="size-16 rounded-2xl object-cover ring-4 ring-blue-50" src="{{ $user->profilePhotoDataUri() }}" alt="Photo actuelle">
            @else
            <span id="profile-photo-fallback" class="flex size-16 items-center justify-center rounded-2xl bg-brand-100 text-xl font-bold text-brand-800">{{ mb_strtoupper(mb_substr($user->prenom ?: $user->email, 0, 1)) }}</span>
            @endif
            <div>
                <p class="font-semibold text-slate-800">{{ $user->full_name }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $user->email }} · {{ $user->role }}</p>
            </div>
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <label class="text-sm font-semibold text-slate-700 sm:col-span-2">Photo de profil
                <input id="profile-photo-input" type="file" name="photo" @error('photo') aria-invalid="true" @enderror accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="{{ $input }}">
                <span class="mt-1 block text-xs font-normal text-slate-500">JPG, PNG ou WebP · 2 Mo maximum.</span>
            @error('photo')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
            <label class="text-sm font-semibold text-slate-700">Nom <span class="text-rose-500">*</span><input name="nom" @error('nom') aria-invalid="true" @enderror required maxlength="100" value="{{ old('nom', $user->nom) }}" class="{{ $input }}">@error('nom')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
            <label class="text-sm font-semibold text-slate-700">Prénom <span class="text-rose-500">*</span><input name="prenom" @error('prenom') aria-invalid="true" @enderror required maxlength="100" value="{{ old('prenom', $user->prenom) }}" class="{{ $input }}">@error('prenom')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
            <label class="text-sm font-semibold text-slate-700 sm:col-span-2">Email <span class="text-rose-500">*</span><input type="email" name="email" @error('email') aria-invalid="true" @enderror required maxlength="255" value="{{ old('email', $user->email) }}" class="{{ $input }}">@error('email')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
            <label class="text-sm font-semibold text-slate-700">Nouveau mot de passe
                <input type="password" name="password" @error('password') aria-invalid="true" @enderror minlength="6" autocomplete="new-password" class="{{ $input }}">
                <span class="mt-1 block text-xs font-normal text-slate-500">Laissez vide pour conserver l’actuel.</span>
            @error('password')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
            <label class="text-sm font-semibold text-slate-700">Confirmer le mot de passe
                <input type="password" name="password_confirmation" @error('password_confirmation') aria-invalid="true" @enderror minlength="6" autocomplete="new-password" class="{{ $input }}">
            @error('password_confirmation')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
        </div>
        <div class="mt-7 flex justify-end border-t border-slate-100 pt-5">
            <button class="rounded-xl bg-brand-700 px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-blue-900/20 transition hover:bg-brand-800">Enregistrer mon profil</button>
        </div>
    </form>
    <script>
        const photoInput = document.querySelector('#profile-photo-input');
        photoInput?.addEventListener('change', () => {
            const file = photoInput.files?.[0];
            if (!file) return;

            const preview = document.querySelector('#profile-photo-preview') ?? document.createElement('img');
            preview.id = 'profile-photo-preview';
            preview.alt = 'Aperçu de la nouvelle photo';
            preview.className = 'size-16 rounded-2xl object-cover ring-4 ring-blue-50';
            preview.src = URL.createObjectURL(file);
            document.querySelector('#profile-photo-fallback')?.replaceWith(preview);
            if (!preview.isConnected) {
                document.querySelector('.mb-6.flex.items-center')?.prepend(preview);
            }
        });
    </script>
@endsection
