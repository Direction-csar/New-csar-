<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion SIM - CSAR</title>
    <link rel="icon" type="image/png" href="{{ asset('images/csar-logo.png') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Caveat:wght@600&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        :root {
            --green: #0e6b3e;
            --green-dark: #0a5430;
            --green-deep: #073d23;
            --yellow: #f5b70a;
        }
        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            background: url('{{ asset('images/arriere plan/N4.jpg') }}') center/cover no-repeat fixed;
            position: relative;
        }
        body::before {
            content: '';
            position: fixed; inset: 0;
            background: linear-gradient(105deg, rgba(255,255,255,.90) 0%, rgba(255,255,255,.72) 45%, rgba(240,246,241,.55) 100%);
            z-index: 0;
        }
        .page {
            position: relative; z-index: 1;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 40px;
            max-width: 1280px;
            margin: 0 auto;
            padding: 40px 48px 90px;
        }

        /* ===== Panneau gauche ===== */
        .brand { max-width: 560px; }
        .brand-logo {
            width: 118px; height: 118px;
            border-radius: 50%;
            background: #fff;
            padding: 6px;
            box-shadow: 0 10px 30px rgba(7,61,35,.25);
            object-fit: contain;
        }
        .brand-kicker {
            margin-top: 22px;
            font-weight: 800; letter-spacing: .35em;
            color: var(--green-dark); font-size: .85rem;
        }
        .brand-title {
            font-size: clamp(2.6rem, 5vw, 3.8rem);
            font-weight: 800; color: var(--green);
            letter-spacing: -.02em; line-height: 1.05;
        }
        .brand-sub {
            color: #2c3e35; font-weight: 500;
            font-size: 1.05rem; margin-top: 4px;
        }
        .brand-script {
            font-family: 'Caveat', cursive;
            color: var(--green);
            font-size: clamp(1.7rem, 3vw, 2.4rem);
            line-height: 1.25;
            margin: 26px 0 30px;
        }
        .features { display: flex; gap: 26px; flex-wrap: wrap; }
        .feature { text-align: center; width: 82px; }
        .feature .ico {
            width: 54px; height: 54px; border-radius: 50%;
            background: #fff;
            display: flex; align-items: center; justify-content: center;
            color: var(--green); font-size: 1.15rem;
            box-shadow: 0 6px 18px rgba(7,61,35,.18);
            margin: 0 auto 8px;
        }
        .feature span { font-size: .78rem; font-weight: 600; color: #2c3e35; }
        .quote {
            margin-top: 34px;
            background: var(--green-deep);
            color: #eaf5ee;
            border-radius: 14px;
            padding: 18px 22px 18px 52px;
            position: relative;
            max-width: 440px;
            font-size: .95rem; line-height: 1.5;
            box-shadow: 0 14px 34px rgba(7,61,35,.35);
        }
        .quote::before {
            content: '\201C';
            font-family: Georgia, serif;
            position: absolute; left: 14px; top: 2px;
            font-size: 3.2rem; color: var(--yellow);
        }

        /* ===== Carte de connexion ===== */
        .card {
            background: #fff;
            border-radius: 22px;
            box-shadow: 0 24px 60px rgba(7,61,35,.28);
            width: 100%; max-width: 430px;
            padding: 38px 36px 26px;
            flex-shrink: 0;
        }
        .card .badge-ico {
            width: 54px; height: 54px; border-radius: 14px;
            background: #e3f2e9; color: var(--green);
            display: flex; align-items: center; justify-content: center;
            font-size: 1.4rem; margin: 0 auto 14px;
        }
        .card h1 { text-align: center; font-size: 1.65rem; font-weight: 800; color: #17281f; }
        .card .sub { text-align: center; color: #6b7a70; font-size: .92rem; margin: 6px 0 24px; }
        label { display: block; font-size: .82rem; font-weight: 600; color: #33463b; margin-bottom: 6px; }
        .field { position: relative; margin-bottom: 18px; }
        .field .lead {
            position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
            color: var(--green); font-size: .95rem;
        }
        .field input {
            width: 100%;
            border: 1.5px solid #dde6df;
            background: #f4f8f5;
            border-radius: 12px;
            padding: 13px 44px 13px 42px;
            font-size: .95rem; font-family: inherit;
            outline: none; transition: border-color .15s, box-shadow .15s;
        }
        .field input:focus { border-color: var(--green); box-shadow: 0 0 0 3px rgba(14,107,62,.12); background: #fff; }
        .field .eye {
            position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
            background: none; border: none; color: #8aa092; cursor: pointer; font-size: .95rem;
        }
        .remember { display: flex; align-items: center; gap: 8px; font-size: .88rem; color: #45564b; margin-bottom: 20px; }
        .remember input { width: 16px; height: 16px; accent-color: var(--green); }
        .btn-login {
            width: 100%;
            background: linear-gradient(135deg, var(--green), var(--green-dark));
            color: #fff; border: none; border-radius: 13px;
            padding: 14px; font-size: 1rem; font-weight: 700;
            cursor: pointer; font-family: inherit;
            display: flex; align-items: center; justify-content: center; gap: 10px;
            transition: transform .12s, box-shadow .12s;
        }
        .btn-login:hover { transform: translateY(-1px); box-shadow: 0 10px 24px rgba(14,107,62,.35); }
        .alert {
            border-radius: 10px; padding: 11px 14px; font-size: .87rem; margin-bottom: 16px;
        }
        .alert-error { background: #fdecea; color: #b3261e; border: 1px solid #f5c6c0; }
        .alert-success { background: #e3f2e9; color: var(--green-dark); border: 1px solid #bfe3cd; }
        .assurances {
            display: flex; justify-content: space-around;
            margin-top: 22px; padding-top: 18px;
            border-top: 1px solid #edf1ee;
        }
        .assurances div { text-align: center; font-size: .7rem; color: #7c8c81; max-width: 96px; }
        .assurances i { display: block; font-size: 1.05rem; color: var(--green); margin-bottom: 4px; }
        .assurances b { display: block; color: #45564b; font-size: .74rem; }

        /* ===== Pied de page ===== */
        .footer {
            position: fixed; left: 0; right: 0; bottom: 0; z-index: 2;
            background: var(--green-deep); color: #d9ece1;
            text-align: center; font-size: .85rem;
            padding: 14px 16px 18px;
        }
        .footer .flag { display: inline-flex; gap: 3px; margin-left: 8px; vertical-align: middle; }
        .footer .flag i { width: 10px; height: 7px; border-radius: 1px; display: inline-block; }

        @media (max-width: 960px) {
            .page { flex-direction: column; justify-content: flex-start; padding: 28px 18px 110px; gap: 28px; }
            .brand { max-width: 100%; text-align: center; }
            .features { justify-content: center; }
            .quote { margin: 26px auto 0; }
            .card { max-width: 100%; }
        }
    </style>
</head>
<body>
<div class="page">
    <div class="brand">
        <img src="{{ asset('images/csar-logo.png') }}" alt="Logo CSAR" class="brand-logo">
        <div class="brand-kicker">CSAR</div>
        <div class="brand-title">SIM SÉNÉGAL</div>
        <div class="brand-sub">Système d'Information sur les Marchés Agricoles</div>
        <div class="brand-script">Des marchés transparents pour<br>une sécurité alimentaire durable.</div>
        <div class="features">
            <div class="feature"><div class="ico"><i class="fas fa-chart-column"></i></div><span>Suivi des prix</span></div>
            <div class="feature"><div class="ico"><i class="fas fa-leaf"></i></div><span>Informations</span></div>
            <div class="feature"><div class="ico"><i class="fas fa-chart-line"></i></div><span>Analyses</span></div>
            <div class="feature"><div class="ico"><i class="fas fa-location-dot"></i></div><span>Cartographie</span></div>
        </div>
        <div class="quote">Une information fiable au service des producteurs et des marchés agricoles.</div>
    </div>

    <div class="card">
        <div class="badge-ico"><i class="fas fa-users"></i></div>
        <h1>Bienvenue !</h1>
        <p class="sub">Connectez-vous pour accéder à votre espace chef cellule SIM.</p>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-error">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('admin.login.submit', [], false) }}">
            @csrf
            <label for="email">Adresse e-mail ou identifiant</label>
            <div class="field">
                <i class="fas fa-envelope lead"></i>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            </div>

            <label for="password">Mot de passe</label>
            <div class="field">
                <i class="fas fa-lock lead"></i>
                <input type="password" id="password" name="password" required autocomplete="current-password">
                <button type="button" class="eye" onclick="const p=document.getElementById('password');p.type=p.type==='password'?'text':'password';this.firstElementChild.classList.toggle('fa-eye');this.firstElementChild.classList.toggle('fa-eye-slash');" aria-label="Afficher le mot de passe"><i class="fas fa-eye-slash"></i></button>
            </div>

            <label class="remember" for="remember">
                <input type="checkbox" id="remember" name="remember"> Se souvenir de moi
            </label>

            <button type="submit" class="btn-login"><i class="fas fa-right-to-bracket"></i> Se connecter</button>
        </form>

        <div class="assurances">
            <div><i class="fas fa-shield-halved"></i><b>Sécurisé</b>Connexion protégée</div>
            <div><i class="fas fa-user-lock"></i><b>Accès réservé</b>Agents autorisés</div>
            <div><i class="fas fa-headset"></i><b>Assistance</b>Support CSAR</div>
        </div>
    </div>
</div>

<div class="footer">
    © {{ date('Y') }} SIM Sénégal · CSAR. Tous droits réservés.
    <span class="flag"><i style="background:#00853f"></i><i style="background:#fdef42"></i><i style="background:#e31b23"></i></span>
</div>
</body>
</html>
