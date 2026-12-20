@extends('layouts.public')

@section('title', 'Mon compte — CSAR')

@section('content')
<div class="profile-page">
    <div class="container py-4">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
            </div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
            </div>
        @endif

        <div class="row justify-content-center">
            <div class="col-lg-6 col-md-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-4">
                        <div class="d-flex align-items-center">
                            <div class="bg-primary bg-gradient text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width:48px;height:48px;">
                                <i class="fas fa-user"></i>
                            </div>
                            <div>
                                <h5 class="mb-0 fw-bold">Mon compte</h5>
                                <p class="mb-0 text-muted small">Modifier vos informations personnelles</p>
                            </div>
                        </div>
                    </div>

                    <div class="card-body p-4 p-md-5">
                        <form method="POST" action="{{ route('profile.update') }}" class="profile-form" novalidate>
                            @csrf

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small text-muted">Nom complet</label>
                                    <input type="text" name="name" class="form-control form-control-sm {{ $errors->has('name') ? 'is-invalid' : '' }}"
                                           value="{{ old('name', $user->name) }}" required>
                                    @if ($errors->has('name'))
                                        <div class="invalid-feedback">{{ $errors->first('name') }}</div>
                                    @endif
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small text-muted">E-mail</label>
                                    <input type="email" name="email" class="form-control form-control-sm {{ $errors->has('email') ? 'is-invalid' : '' }}"
                                           value="{{ old('email', $user->email) }}" required>
                                    @if ($errors->has('email'))
                                        <div class="invalid-feedback">{{ $errors->first('email') }}</div>
                                    @endif
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-semibold small text-muted">Téléphone</label>
                                    <input type="tel" name="phone" class="form-control form-control-sm {{ $errors->has('phone') ? 'is-invalid' : '' }}"
                                           placeholder="+221 XX XXX XX XX" value="{{ old('phone', $user->phone) }}">
                                    @if ($errors->has('phone'))
                                        <div class="invalid-feedback">{{ $errors->first('phone') }}</div>
                                    @endif
                                </div>
                                <div class="col-12">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <label class="form-label fw-semibold small text-muted mb-0">Mot de passe</label>
                                        <a href="#" class="text-decoration-none small text-primary" data-bs-toggle="collapse" data-bs-target="#pwdCollapse">Changer le mot de passe</a>
                                    </label>
                                    <div class="collapse" id="pwdCollapse">
                                        <div class="row g-3">
                                            <div class="col-12">
                                                <label class="form-label fw-semibold small text-muted">Mot de passe actuel</label>
                                                <input type="password" name="current_password" class="form-control form-control-sm" required>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label fw-semibold small text-muted">Nouveau mot de passe</label>
                                                <input type="password" name="new_password" class="form-control form-control-sm" minlength="8">
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label fw-semibold small text-muted">Confirmer le nouveau mot de passe</label>
                                                <input type="password" name="new_password_confirmation" class="form-control form-control-sm" minlength="8">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <input type="hidden" name="change_password" value="1">
                                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                                        <i class="fas fa-save me-2"></i>Enregistrer les modifications
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <div class="card-footer bg-white border-0 pt-4">
                        <div class="text-center">
                            <a href="{{ route('home', ['locale' => app()->getLocale()]) }}" class="text-decoration-none text-muted small">
                                <i class="fas fa-arrow-left me-1"></i> Retour à l'accueil
                            </a>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <div class="alert alert-info border-0 shadow-sm">
                        <div class="d-flex align-items-start">
                            <div class="bg-info bg-opacity-10 text-info rounded-circle d-flex align-items-center justify-content-center me-3" style="width:40px;height:40px;">
                                <i class="fas fa-info-circle"></i>
                            </div>
                            <div>
                                <h6 class="mb-1 fw-semibold">Comment sont créés les comptes ?</h6>
                                <p class="mb-0 small text-muted">
                                    Les comptes utilisateurs sont créés par l'<strong>Administrateur général</strong> (Admin > Utilisateurs).
                                    Depuis cette page, vous pouvez modifier <strong>votre propre compte</strong> (nom, e-mail, téléphone, mot de passe).
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.profile-page { font-size: 0.95rem; }
.profile-page .card { border-radius: 16px; overflow: hidden; }
.profile-page .card-header { border-bottom: none; }
.profile-page .form-control-sm { padding: 0.55rem 0.9rem; font-size: 0.9rem; }
.profile-page .btn-primary { border-radius: 10px; }
.profile-page .profile-form .form-label { font-size: 0.85rem; font-weight: 600; }
.profile-page .invalid-feedback { font-size: 0.8rem; }
@media (max-width: 576px) {
    .profile-page .container { padding-left: 12px; padding-right: 12px; }
    .profile-page .card-body { padding: 1.5rem; }
}
</style>
@endsection