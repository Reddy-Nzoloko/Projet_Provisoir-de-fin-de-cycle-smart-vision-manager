<?php

declare(strict_types=1);

$escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$formatBytes = static function (float $bytes): string {
    $units = ['o', 'Ko', 'Mo', 'Go', 'To'];
    $unit = 0;
    while ($bytes >= 1024 && $unit < count($units) - 1) {
        $bytes /= 1024;
        $unit++;
    }

    return number_format($bytes, $unit === 0 ? 0 : 2, ',', ' ') . ' ' . $units[$unit];
};
$totalTraffic = $totalReceived + $totalSent;
$statusLabels = [
    'en_attente' => 'En attente',
    'actif' => 'Actif',
    'expire' => 'Expiré',
    'suspendu' => 'Suspendu',
    'annule' => 'Annulé',
];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mon espace · Smart Vision Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-stone-100 text-stone-950 antialiased">
    <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-stone-500">Smart Vision Manager · Espace client</p>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight">Bonjour, <?= $escape($client['nom_complet']) ?></h1>
                <p class="mt-1 text-sm text-stone-500">Code client : <?= $escape($client['code_client']) ?></p>
            </div>
            <form action="index.php?action=client-logout" method="post">
                <input type="hidden" name="csrf_token" value="<?= $escape(\App\Core\Session::csrfToken()) ?>">
                <button type="submit" class="rounded-xl border border-stone-200 bg-white px-4 py-2.5 text-sm font-medium hover:bg-stone-50">Se déconnecter</button>
            </form>
        </header>

        <?php if ($success !== null): ?>
            <div class="mt-6 rounded-xl border border-stone-200 bg-white px-4 py-3 text-sm text-stone-700" role="status"><?= $escape($success) ?></div>
        <?php endif; ?>
        <?php if ($error !== null): ?>
            <div class="mt-6 rounded-xl border border-stone-300 bg-stone-100 px-4 py-3 text-sm text-stone-800" role="alert"><?= $escape($error) ?></div>
        <?php endif; ?>

        <section class="mt-8 grid gap-4 sm:grid-cols-3" aria-label="Consommation des 30 derniers jours">
            <article class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-stone-500">Trafic total · 30 jours</p>
                <p class="mt-3 text-2xl font-semibold"><?= $escape($formatBytes($totalTraffic)) ?></p>
            </article>
            <article class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-stone-500">Données reçues</p>
                <p class="mt-3 text-2xl font-semibold"><?= $escape($formatBytes($totalReceived)) ?></p>
            </article>
            <article class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-stone-500">Données envoyées</p>
                <p class="mt-3 text-2xl font-semibold"><?= $escape($formatBytes($totalSent)) ?></p>
            </article>
        </section>

        <section class="mt-8 rounded-2xl border border-stone-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 class="text-base font-semibold">Mon profil</h2>
                    <p class="mt-1 text-sm text-stone-500">Modifiez vos coordonnées personnelles.</p>
                </div>
                <a href="index.php?action=client-change-password" class="rounded-xl border border-stone-200 px-4 py-2 text-sm font-medium hover:bg-stone-50">Changer mon mot de passe</a>
            </div>
            <form action="index.php?action=client-profile" method="post" class="mt-5 grid gap-4 sm:grid-cols-2">
                <input type="hidden" name="csrf_token" value="<?= $escape(\App\Core\Session::csrfToken()) ?>">
                <div>
                    <label for="prenom" class="block text-sm font-medium">Prénom</label>
                    <input id="prenom" name="prenom" maxlength="100" value="<?= $escape($client['prenom']) ?>" class="mt-2 w-full rounded-xl border border-stone-200 px-3 py-2.5 text-sm">
                </div>
                <div>
                    <label for="nom" class="block text-sm font-medium">Nom *</label>
                    <input id="nom" name="nom" required maxlength="100" value="<?= $escape($client['nom']) ?>" class="mt-2 w-full rounded-xl border border-stone-200 px-3 py-2.5 text-sm">
                </div>
                <div>
                    <label for="postnom" class="block text-sm font-medium">Postnom</label>
                    <input id="postnom" name="postnom" maxlength="100" value="<?= $escape($client['postnom']) ?>" class="mt-2 w-full rounded-xl border border-stone-200 px-3 py-2.5 text-sm">
                </div>
                <div>
                    <label for="telephone" class="block text-sm font-medium">Téléphone *</label>
                    <input id="telephone" name="telephone" required maxlength="30" value="<?= $escape($client['telephone']) ?>" class="mt-2 w-full rounded-xl border border-stone-200 px-3 py-2.5 text-sm">
                </div>
                <div>
                    <label for="email" class="block text-sm font-medium">E-mail</label>
                    <input id="email" name="email" type="email" maxlength="190" value="<?= $escape($client['email']) ?>" class="mt-2 w-full rounded-xl border border-stone-200 px-3 py-2.5 text-sm">
                </div>
                <div>
                    <label for="adresse" class="block text-sm font-medium">Adresse</label>
                    <input id="adresse" name="adresse" maxlength="255" value="<?= $escape($client['adresse']) ?>" class="mt-2 w-full rounded-xl border border-stone-200 px-3 py-2.5 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" class="rounded-xl bg-stone-950 px-5 py-3 text-sm font-medium text-white hover:bg-stone-800">Enregistrer mon profil</button>
                </div>
            </form>
        </section>

        <section class="mt-8 overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm">
            <div class="border-b border-stone-100 px-5 py-4">
                <h2 class="text-base font-semibold">Consommation quotidienne</h2>
                <p class="mt-1 text-sm text-stone-500">Historique des 30 derniers jours, selon les mesures disponibles.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-100 text-xs uppercase text-stone-400">
                        <tr><th class="px-5 py-3">Date</th><th class="px-5 py-3">Reçu</th><th class="px-5 py-3">Envoyé</th><th class="px-5 py-3">Mesures</th><th class="px-5 py-3">Données</th></tr>
                    </thead>
                    <tbody>
                    <?php if ($consumption === []): ?>
                        <tr><td colspan="5" class="px-5 py-10 text-center text-stone-500">Aucune mesure de consommation n’est encore disponible.</td></tr>
                    <?php else: foreach ($consumption as $day): ?>
                        <tr class="border-b border-stone-100 last:border-0">
                            <td class="px-5 py-3"><?= $escape((new DateTimeImmutable($day['date_consommation']))->format('d/m/Y')) ?></td>
                            <td class="px-5 py-3"><?= $escape($formatBytes((float) $day['octets_recus'])) ?></td>
                            <td class="px-5 py-3"><?= $escape($formatBytes((float) $day['octets_envoyes'])) ?></td>
                            <td class="px-5 py-3"><?= (int) $day['nombre_mesures'] ?></td>
                            <td class="px-5 py-3"><?= (bool) $day['donnees_completes'] ? 'Complètes' : 'Partielles' ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="mt-8 overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm">
            <div class="border-b border-stone-100 px-5 py-4">
                <h2 class="text-base font-semibold">Mes abonnements</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-100 text-xs uppercase text-stone-400">
                        <tr><th class="px-5 py-3">Forfait</th><th class="px-5 py-3">Accès</th><th class="px-5 py-3">Période</th><th class="px-5 py-3">Statut</th><th class="px-5 py-3 text-right">Tarif</th></tr>
                    </thead>
                    <tbody>
                    <?php if ($subscriptions === []): ?>
                        <tr><td colspan="5" class="px-5 py-10 text-center text-stone-500">Aucun abonnement n’est associé à votre compte.</td></tr>
                    <?php else: foreach ($subscriptions as $subscription): ?>
                        <tr class="border-b border-stone-100 last:border-0">
                            <td class="px-5 py-3 font-medium"><?= $escape($subscription['nom_forfait']) ?></td>
                            <td class="px-5 py-3"><?= $escape($subscription['nom_acces']) ?></td>
                            <td class="px-5 py-3"><?= $escape((new DateTimeImmutable($subscription['date_debut']))->format('d/m/Y')) ?> – <?= $escape((new DateTimeImmutable($subscription['date_fin']))->format('d/m/Y')) ?></td>
                            <td class="px-5 py-3"><?= $escape($statusLabels[$subscription['statut']] ?? $subscription['statut']) ?></td>
                            <td class="px-5 py-3 text-right"><?= $escape(number_format((float) $subscription['prix_applique'], 2, ',', ' ')) ?> <?= $escape($subscription['devise']) ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>
