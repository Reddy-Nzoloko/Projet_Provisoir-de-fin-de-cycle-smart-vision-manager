<?php

declare(strict_types=1);

$escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$currentUser = \App\Core\Auth::user() ?? ['name' => 'Utilisateur'];
$statusLabels = [
    'en_attente' => 'En attente',
    'actif' => 'Actif',
    'suspendu' => 'Suspendu',
    'resilie' => 'Résilié',
];
$formatDateTime = static function (mixed $value): string {
    if (!is_string($value) || $value === '') {
        return '';
    }

    return (new DateTimeImmutable($value, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone(date_default_timezone_get()))
        ->format('Y-m-d\TH:i');
};
$clientName = static function (array $client): string {
    return trim(implode(' ', array_filter([
        $client['prenom'] ?? null,
        $client['nom'] ?? null,
        $client['postnom'] ?? null,
    ], static fn (mixed $part): bool => is_string($part) && $part !== '')));
};

$isEditing = ($form['id_acces'] ?? '') !== '';
$formAccessId = $form['id_acces'] ?? '';
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Accès clients · Smart Vision Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-stone-100 text-stone-950 antialiased">
<main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <header class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <a href="index.php" class="text-sm text-stone-500 hover:text-stone-900">← Tableau de bord</a>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight">Accès clients</h1>
            <p class="mt-1 text-sm text-stone-500">Associez un client à son matériel, sa station et son accès réseau.</p>
        </div>
        <div class="flex h-10 items-center gap-2 rounded-xl border border-stone-200 bg-white px-3 text-xs text-stone-600">
            <span class="flex h-7 w-7 items-center justify-center rounded-full bg-stone-200 text-[10px] font-semibold">SV</span>
            <?= $escape($currentUser['name']) ?>
        </div>
    </header>

    <?php if ($success !== null): ?>
        <div class="mt-6 rounded-xl border border-stone-200 bg-white px-4 py-3 text-sm text-stone-700" role="status"><?= $escape($success) ?></div>
    <?php endif; ?>
    <?php if ($error !== null): ?>
        <div class="mt-6 rounded-xl border border-stone-300 bg-stone-100 px-4 py-3 text-sm text-stone-800" role="alert"><?= $escape($error) ?></div>
    <?php endif; ?>

    <section class="mt-7 grid gap-6 lg:grid-cols-[390px_minmax(0,1fr)]">
        <form action="index.php?action=acces-clients" method="post" class="h-fit rounded-2xl border border-stone-200 bg-white p-5 shadow-sm">
            <input type="hidden" name="csrf_token" value="<?= $escape(\App\Core\Session::csrfToken()) ?>">
            <input type="hidden" name="operation" value="<?= $isEditing || $operation === 'update' ? 'update' : 'create' ?>">
            <input type="hidden" name="id_acces" value="<?= $escape($formAccessId) ?>">

            <h2 class="text-sm font-semibold"><?= $isEditing || $operation === 'update' ? 'Modifier l’accès' : 'Nouvel accès client' ?></h2>
            <p class="mt-1 text-xs leading-5 text-stone-500">Un équipement ne peut être affecté qu’à un seul accès en attente, actif ou suspendu.</p>

            <label class="mt-5 block text-sm font-medium" for="id_client">Client *</label>
            <select id="id_client" name="id_client" required class="mt-2 w-full rounded-xl border border-stone-200 px-3 py-2.5 text-sm">
                <option value="">Choisir un client</option>
                <?php foreach ($clients as $client): ?>
                    <option value="<?= (int) $client['id_client'] ?>" <?= (int) ($form['id_client'] ?? 0) === (int) $client['id_client'] ? 'selected' : '' ?>>
                        <?= $escape($clientName($client)) ?> · <?= $escape($client['code_client']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label class="mt-4 block text-sm font-medium" for="nom_acces">Nom de l’accès *</label>
            <input id="nom_acces" name="nom_acces" required maxlength="120" value="<?= $escape($form['nom_acces']) ?>" class="mt-2 w-full rounded-xl border border-stone-200 px-3 py-2.5 text-sm" placeholder="Ex. Connexion domicile">

            <label class="mt-4 block text-sm font-medium" for="id_equipement_client">Matériel du client</label>
            <select id="id_equipement_client" name="id_equipement_client" class="mt-2 w-full rounded-xl border border-stone-200 px-3 py-2.5 text-sm">
                <option value="">Aucun matériel associé</option>
                <?php foreach ($equipment as $item): ?>
                    <option value="<?= (int) $item['id_equipement'] ?>" <?= (int) ($form['id_equipement_client'] ?? 0) === (int) $item['id_equipement'] ? 'selected' : '' ?>>
                        <?= $escape($item['nom_equipement']) ?> · <?= $escape($item['code_equipement']) ?> (<?= $escape(str_replace('_', ' ', $item['type_equipement'])) ?>)
                    </option>
                <?php endforeach; ?>
            </select>

            <label class="mt-4 block text-sm font-medium" for="id_station">Station</label>
            <select id="id_station" name="id_station" class="mt-2 w-full rounded-xl border border-stone-200 px-3 py-2.5 text-sm">
                <option value="">Aucune station associée</option>
                <?php foreach ($stations as $station): ?>
                    <option value="<?= (int) $station['id_station'] ?>" <?= (int) ($form['id_station'] ?? 0) === (int) $station['id_station'] ? 'selected' : '' ?>>
                        <?= $escape($station['nom_station']) ?> · <?= $escape($station['code_station']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label class="mt-4 block text-sm font-medium" for="adresse_installation">Adresse d’installation</label>
            <input id="adresse_installation" name="adresse_installation" maxlength="255" value="<?= $escape($form['adresse_installation']) ?>" class="mt-2 w-full rounded-xl border border-stone-200 px-3 py-2.5 text-sm">

            <label class="mt-4 block text-sm font-medium" for="identifiant_routeur">Identifiant routeur / PPPoE</label>
            <input id="identifiant_routeur" name="identifiant_routeur" maxlength="100" value="<?= $escape($form['identifiant_routeur']) ?>" class="mt-2 w-full rounded-xl border border-stone-200 px-3 py-2.5 text-sm">

            <label class="mt-4 block text-sm font-medium" for="statut">Statut</label>
            <select id="statut" name="statut" class="mt-2 w-full rounded-xl border border-stone-200 px-3 py-2.5 text-sm">
                <?php foreach ($statusLabels as $value => $label): ?>
                    <option value="<?= $escape($value) ?>" <?= $form['statut'] === $value ? 'selected' : '' ?>><?= $escape($label) ?></option>
                <?php endforeach; ?>
            </select>

            <div class="mt-4 grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium" for="date_activation">Date d’activation</label>
                    <input id="date_activation" name="date_activation" type="datetime-local" value="<?= $escape($formatDateTime($form['date_activation'])) ?>" class="mt-2 w-full rounded-xl border border-stone-200 px-3 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium" for="date_resiliation">Date de résiliation</label>
                    <input id="date_resiliation" name="date_resiliation" type="datetime-local" value="<?= $escape($formatDateTime($form['date_resiliation'])) ?>" class="mt-2 w-full rounded-xl border border-stone-200 px-3 py-2.5 text-sm">
                </div>
            </div>

            <label class="mt-4 block text-sm font-medium" for="notes">Notes</label>
            <textarea id="notes" name="notes" rows="3" class="mt-2 w-full rounded-xl border border-stone-200 px-3 py-2.5 text-sm"><?= $escape($form['notes']) ?></textarea>

            <button type="submit" class="mt-5 w-full rounded-xl bg-stone-950 px-4 py-3 text-sm font-medium text-white"><?= $isEditing || $operation === 'update' ? 'Mettre à jour' : 'Enregistrer l’accès' ?></button>
            <?php if ($isEditing || $operation === 'update'): ?>
                <a href="index.php?action=acces-clients" class="mt-3 block text-center text-sm text-stone-500">Annuler</a>
            <?php endif; ?>
        </form>

        <section class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm">
            <div class="border-b border-stone-100 px-5 py-4">
                <h2 class="text-sm font-semibold"><?= count($accesses) ?> accès client<?= count($accesses) > 1 ? 's' : '' ?></h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-100 text-xs uppercase text-stone-400">
                        <tr>
                            <th class="px-5 py-3">Client / accès</th>
                            <th class="px-5 py-3">Matériel</th>
                            <th class="px-5 py-3">Station / adresse</th>
                            <th class="px-5 py-3">Statut</th>
                            <th class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($accesses === []): ?>
                        <tr><td colspan="5" class="px-5 py-12 text-center text-stone-500">Aucun accès enregistré. Créez d’abord un client et son matériel.</td></tr>
                    <?php else: foreach ($accesses as $item): ?>
                        <tr class="border-b border-stone-100 last:border-0">
                            <td class="px-5 py-4">
                                <div class="font-medium"><?= $escape(trim(implode(' ', array_filter([$item['prenom'], $item['nom'], $item['postnom']], static fn (mixed $part): bool => is_string($part) && $part !== '')))) ?></div>
                                <div class="mt-1 text-xs text-stone-400"><?= $escape($item['code_client']) ?> · <?= $escape($item['nom_acces']) ?></div>
                            </td>
                            <td class="px-5 py-4">
                                <?= $escape($item['nom_equipement'] ?: 'Non affecté') ?>
                                <?php if ($item['code_equipement']): ?><div class="mt-1 text-xs text-stone-400"><?= $escape($item['code_equipement']) ?></div><?php endif; ?>
                            </td>
                            <td class="px-5 py-4">
                                <?= $escape($item['nom_station'] ?: 'Aucune station') ?>
                                <div class="mt-1 text-xs text-stone-500"><?= $escape($item['adresse_installation'] ?: 'Adresse non renseignée') ?></div>
                            </td>
                            <td class="px-5 py-4"><?= $escape($statusLabels[$item['statut']] ?? $item['statut']) ?></td>
                            <td class="px-5 py-4">
                                <div class="flex justify-end gap-2">
                                    <a href="index.php?action=acces-clients&amp;edit=<?= (int) $item['id_acces'] ?>" class="rounded-lg border border-stone-200 px-3 py-2 text-xs hover:bg-stone-50">Modifier</a>
                                    <form action="index.php?action=acces-clients" method="post" onsubmit="return confirm('Supprimer cet accès client ? Les accès liés à un abonnement ou à un historique ne pourront pas être supprimés.')">
                                        <input type="hidden" name="csrf_token" value="<?= $escape(\App\Core\Session::csrfToken()) ?>">
                                        <input type="hidden" name="operation" value="delete">
                                        <input type="hidden" name="id_acces" value="<?= (int) $item['id_acces'] ?>">
                                        <button type="submit" class="rounded-lg border border-stone-200 px-3 py-2 text-xs text-red-700 hover:bg-red-50">Supprimer</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </section>
</main>
</body>
</html>
