@php
    $fmt = function ($d) {
        if (empty($d)) return '..........................';
        try { return \Carbon\Carbon::parse($d)->format('d/m/Y'); } catch (\Exception $e) { return $d; }
    };
    $money = function ($m) {
        return ($m !== null && $m !== '') ? number_format((float) $m, 0, ',', ' ') : '..........................';
    };
    // Tous les agents reçoivent un avenant ; la modification de la rémunération prend effet
    // le 1er janvier 2026, sauf pour les agents ci-dessous (dates communiquées par la DRH).
    $datesEffetAvenant = [
        '202609' => '2026-11-02', // Mamadou Lamine Faye DIENG
        '202608' => '2026-11-02', // Cheikh Bou DIOP
        '202610' => '2026-11-02', // Youssouph THIAW
        '202507' => '2026-05-02', // Mamadou Manou SEYE
        '202606' => '2026-04-01', // Oumar Abdourahmane SALL
    ];
    $estAvenant = true;
    $effet = \Carbon\Carbon::parse($datesEffetAvenant[trim((string) ($personnel->matricule ?? ''))] ?? '2026-01-02');
    $dateEffetAvenant = ($effet->day === 1 ? '1er' : str_pad((string) $effet->day, 2, '0', STR_PAD_LEFT)) . ' ' . $effet->locale('fr')->translatedFormat('F Y');
    $nomComplet = $personnel->prenoms_nom ?? '';
    $parts = preg_split('/\s+/', trim($nomComplet));
    $nomFamille = count($parts) > 1 ? array_pop($parts) : $nomComplet;
    $prenoms = implode(' ', $parts);
    $civilite = isset($personnel) && $personnel && str_starts_with($personnel->sexe ?? '', 'F') ? 'Madame' : 'Monsieur';
    $feminin = isset($personnel) && $personnel && str_starts_with($personnel->sexe ?? '', 'F');
    $engage = $feminin ? 'engagée' : 'engagé';
    $appelle = $feminin ? 'appelée' : 'appelé';
    $posteLibelle = $poste ?? ($personnel->poste_actuel ?? '..........................');
    // Affectation : inspection régionale le cas échéant, siège sinon.
    $dirAffect = $direction ?? ($personnel->direction_service ?? null);
    $regAffect = $personnel->localisation_region ?? null;
    $inspection = null;
    if (preg_match('/^Inspection r[ée]gionale de\s+(.+)$/iu', trim((string) $dirAffect), $m)) {
        $inspection = 'Inspection régionale de ' . trim($m[1]);
    } elseif (strtoupper(trim((string) $dirAffect)) === 'IR' && $regAffect && strcasecmp($regAffect, 'Dakar') !== 0) {
        $inspection = 'Inspection régionale de ' . $regAffect;
    }
    $estSiege = ($personnel->matricule ?? null) === '020075' || !$inspection;
    $lieuEntite = $estSiege
        ? 'au Commissariat à la Sécurité Alimentaire et à la Résilience'
        : "à l'$inspection du Commissariat à la Sécurité Alimentaire et à la Résilience";
    $orgEntite = $estSiege
        ? 'du Commissariat à la Sécurité Alimentaire et à la Résilience'
        : "à l'$inspection du Commissariat à la Sécurité Alimentaire et à la Résilience";
    // Si la fonction mentionne déjà l'inspection ou la région, éviter les doublons.
    $fold = function ($s) {
        return strtr(mb_strtolower((string) $s), [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o', 'ú' => 'u', 'ù' => 'u',
            'û' => 'u', 'ü' => 'u', 'ç' => 'c', 'ñ' => 'n',
        ]);
    };
    $regionAffect = $inspection ? trim((string) preg_replace('/^Inspection régionale de\s+/iu', '', $inspection)) : '';
    $posteRole = $posteLibelle;
    $mentionneInspection = $fold($posteRole) !== '' && str_contains($fold($posteRole), 'inspection');
    if (!$mentionneInspection && $regionAffect !== '' && str_contains($fold($posteRole), $fold($regionAffect))) {
        $pat = '';
        foreach (preg_split('//u', $regionAffect, -1, PREG_SPLIT_NO_EMPTY) as $ch) {
            $var = ['a' => 'aàâäá', 'e' => 'eéèêë', 'i' => 'iîïí', 'o' => 'oôöó', 'u' => 'uùûüú', 'c' => 'cç', 'n' => 'nñ'][$fold($ch)] ?? null;
            $pat .= $var ? '[' . $var . ']' : preg_quote($ch, '/');
        }
        $nettoye = trim(preg_replace('/(?:\s+(?:de|du|des|d\'|à|au|aux|en|le|la|les|l\'|d))*\s*' . $pat . '\s*$/iu', '', $posteRole));
        if ($nettoye !== '' && $nettoye !== $posteRole) {
            $posteRole = $nettoye;
        }
    }
    // Gardiens et magasiniers : formulation directe demandée par la DRH.
    $posteLower = mb_strtolower((string) $posteLibelle);
    if (str_contains($posteLower, 'gardien')) {
        $rolePhrase = 'en qualité de gardien ' . $lieuEntite;
        $sansDiplome = true;
    } elseif (str_contains($posteLower, 'magasinier')) {
        $rolePhrase = 'en qualité de magasinier ' . $lieuEntite;
        $sansDiplome = true;
    } else {
        $prep = preg_match('/^[aeiouyéèêàâîïôûh]/iu', $posteRole) ? "d'" : 'de ';
        $orgFinal = $mentionneInspection
            ? 'du Commissariat à la Sécurité Alimentaire et à la Résilience'
            : $orgEntite;
        if (!$mentionneInspection && str_contains($fold($posteRole), 'chauffeur')) {
            $orgFinal = $lieuEntite;
        }
        $rolePhrase = 'pour servir en qualité ' . $prep . $posteRole . ' ' . $orgFinal;
    }
    // Le libellé du tableau commence souvent par « d'un… » : ne pas le préfixer deux fois.
    $diplomeTexte = '';
    if (!empty($diplome)) {
        $d = trim($diplome);
        $diplomeTexte = preg_match("/^d['’]|^d[eu]s?\s/iu", $d) ? $d : "d'un(e) $d";
    }
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Contrat de travail à durée indéterminée</title>
    <style>
        @page { margin: 45px 50px; }
        body { font-family: 'DejaVu Serif', serif; font-size: 12px; color: #000; line-height: 1.35; }
        .title { text-align: center; font-weight: bold; font-size: 16px; margin-bottom: 18px; }
        .article-title { background: #d9d9d9; font-weight: bold; padding: 2px 5px; margin: 10px 0 3px 0; }
        .right { text-align: right; font-weight: bold; }
        .travailleur p { margin: 1px 0; }
        table.remu { border-collapse: collapse; }
        table.remu td { padding: 1px 0; }
        table.remu td.val { padding-left: 90px; }
        ul { margin: 4px 0 4px 25px; padding: 0; }
        .page-break { page-break-before: always; }
        .signatures { margin-top: 30px; width: 100%; }
        .visa { margin-top: 60px; text-align: center; font-weight: bold; }
    </style>
</head>
<body>

    {{-- ================= PAGE 1 ================= --}}
    <div class="title">
        {{ $estAvenant ? 'AVENANT AU CONTRAT DE TRAVAIL' : 'CONTRAT DE TRAVAIL' }}<br>
        A DUREE INDETERMINEE
    </div>

    <p><strong>Entre les Soussignés :</strong></p>

    <p><strong>EMPLOYEUR :</strong></p>

    <p style="text-align: justify;">
        <strong>Le Commissariat à la Sécurité Alimentaire et à la Résilience (CSAR),</strong> sis au
        2 Rue Amadou Assane NDOYE X Bérenger Ferraud, Dakar représenté par
        <strong>Madame Mame Ndeye SENE, en sa qualité de Directeur Général ;</strong>
    </p>

    <p class="right">D'UNE PART</p>

    <div class="travailleur">
        <p><strong>TRAVAILLEUR :</strong></p>
        <p>Prénom : {{ $prenoms ?: '' }}</p>
        <p>Nom : {{ $nomFamille }}</p>
        <p>Date et Lieu de Naissance : {{ isset($personnel->date_naissance) ? $fmt($personnel->date_naissance) : '' }} à {{ $personnel->lieu_naissance ?? '' }}</p>
        <p>Filiation : {{ $filiation ?? '' }}</p>
        <p>N° Identification Nationale : {{ $numero_identification ?? ($personnel->numero_cni ?? '') }}</p>
        <p>Domicile actuel : {{ $domicile_actuel ?? ($personnel->adresse_complete ?? '') }}</p>
        <p>Nationalité : {{ $personnel->nationalite ?? 'Sénégalaise' }}</p>
        <p>Situation de Famille : {{ \App\Models\Personnel::libelleSituation($situation_famille ?? ($personnel->situation_matrimoniale ?? ''), $personnel->sexe ?? null) }}</p>
        <p>Nombre d'épouses : {{ $nombre_epouses ?? '' }}</p>
        <p>Nombre d'enfants : {{ $personnel->nombre_enfants ?? '' }}</p>
    </div>

    <p class="right">D'AUTRE PART</p>

    <p><strong>Il a été convenu ce qui suit :</strong></p>

    <div class="article-title">ARTICLE 1 :</div>
    @if ($estAvenant)
        <p style="text-align: justify;">
            Le présent avenant modifie les stipulations du Contrat de Travail à durée Indéterminée relatives
            à la rémunération et inclut une clause de mobilité. Il prend effet à compter du {{ $dateEffetAvenant }}.
        </p>
    @endif
    <p style="text-align: justify;">
        {{ $civilite }} <strong>{{ $nomComplet }}</strong>{{ empty($sansDiplome) ? ', titulaire ' . ($diplomeTexte !== '' ? $diplomeTexte : '……………………………') : '' }}, est
        {{ $engage }} {!! $rolePhrase !!} pour une durée indéterminée depuis le {{ $fmt($date_embauche ?? null) }}.
    </p>
    <p>{{ $feminin ? 'Elle sera classée' : 'Il sera classé' }} à la catégorie {{ $categorie ?? '………' }} conformément à la grille salariale du CSAR</p>

    <div class="article-title">ARTICLE 2 :</div>
    <p style="margin-bottom: 2px;">Rémunération :</p>
    <table class="remu">
        <tr><td>Salaire de base :</td><td class="val">{{ $money($salaire_base ?? null) }} F</td></tr>
        <tr><td>Sursalaire :</td><td class="val">{{ $money($sursalaire ?? null) }} F</td></tr>
        <tr><td>Indemnité de fonction :</td><td class="val">{{ $money($indemnite_fonction ?? null) }} F</td></tr>
        <tr><td>Indemnité de transport :</td><td class="val">{{ $money($indemnite_transport ?? null) }} F</td></tr>
        <tr><td>Salaire brut global :</td><td class="val">{{ $money($salaire_brut ?? null) }} F</td></tr>
    </table>

    <p style="text-align: justify; margin-top: 12px;">
        Toutefois, l'agent subit sur son traitement une retenue pour la constitution d'une
        retraite au titre de l'IPRES.
    </p>

    {{-- ================= PAGE 2 ================= --}}
    <div class="page-break"></div>

    <div class="article-title">ARTICLE 3 :</div>
    <p style="text-align: justify;">
        L'horaire hebdomadaire est de 40 Heures correspondant au salaire indiqué ci-dessus.
    </p>

    <div class="article-title">ARTICLE 4 :</div>
    <p style="text-align: justify;">
        Le lieu d'exécution du présent contrat de travail est situé à :
        {{ ($personnel->matricule ?? null) === '020075' ? 'au Commissariat à la Sécurité Alimentaire et à la Résilience' : \App\Models\Personnel::lieuAffectation($direction ?? ($personnel->direction_service ?? null), $personnel->localisation_region ?? null) }}
    </p>

    <div class="article-title">ARTICLE 5 :</div>
    <p style="text-align: justify;">
        {{ $civilite }} <strong>{{ $nomComplet }}</strong> est {{ $appelle }} à servir dans tous les services du CSAR
        partout où besoin sera.
    </p>

    <div class="article-title">ARTICLE 6 :</div>
    <p style="text-align: justify;">
        {{ $civilite }} <strong>{{ $nomComplet }}</strong> déclare formellement n'être lié
        actuellement à aucun employeur et libre de tout engagement.
    </p>

    <div class="article-title">ARTICLE 7 :</div>
    <p style="text-align: justify;">
        Référence des textes qui régissent l'ensemble des rapports de travail entre
        employeur et travailleur.
    </p>
    <ul>
        <li>Code du travail et décret d'application</li>
        <li>Convention collective nationale interprofessionnelle</li>
        <li>Convention collective du commerce</li>
        <li>Grille salariale du CSAR</li>
    </ul>

    <div class="article-title">ARTICLE 8 :</div>
    <p style="text-align: justify;">
        Toute modification aux dispositions du présent contrat de travail fera l'objet
        d'un avenant qui sera notifié à l'{{ $feminin ? 'intéressée' : 'intéressé' }}.
    </p>

    <table class="signatures">
        <tr>
            <td style="width: 40%; vertical-align: top;"><strong>Le Travailleur</strong></td>
            <td style="width: 60%; text-align: center; vertical-align: top;">
                <strong>Madame le Directeur Général<br>
                du Commissariat à la Sécurité Alimentaire et à la Résilience<br>
                Mame Ndeye SENE</strong>
            </td>
        </tr>
    </table>

    <div class="visa">
        Visa de l'Inspecteur du<br>
        Travail et de la Sécurité<br>
        Sociale.
    </div>

</body>
</html>
