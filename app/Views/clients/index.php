<?php

declare(strict_types=1);

$escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$currentUser = \App\Core\Auth::user() ?? ['name' => 'Utilisateur', 'role' => ''];
$initials = 'SV';
$parts = preg_split('/\s+/u', trim((string) $currentUser['name'])) ?: [];
$letters = '';
foreach ($parts as $part) {
    if ($part !== '' && preg_match('/^\X/u', $part, $match) === 1) {
        $letters .= strtoupper($match[0]);
    }
}
if ($letters !== '') {
    $initials = substr($letters, 0, 2);
}

$form = $editing ?? [
    'id_client' => '', 'code_client' => '', 'nom' => '', 'postnom' => '', 'prenom' => '',
    'telephone' => '', 'email' => '', 'adresse' => '', 'reference_piece' => '',
    'statut' => 'actif', 'notes' => '',
];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Clients · Smart Vision Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-stone-100 text-stone-950">
<main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <header class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap gap-4">
                <a href="index.php" class="text-sm text-stone-500 hover:text-stone-900">← Tableau de bord</a>
                <a href="index.php?action=acces-clients" class="text-sm font-medium text-stone-700 hover:text-stone-950">Gérer les accès clients →</a>
            </div>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight">Clients</h1>
        </div>
        <div class="flex h-10 items-center gap-2 rounded-xl border border-stone-200 bg-white px-3 text-xs text-stone-600">
            <span class="flex h-7 w-7 items-center justify-center rounded-full bg-stone-200 text-[10px] font-semibold"><?= $escape($initials) ?></span>
            <?= $escape($currentUser['name']) ?>
        </div>
    </header>

    <?php if ($success !== null): ?>
        <div class="mt-6 rounded-xl border border-stone-200 bg-white px-4 py-3 text-sm text-stone-700" role="status"><?= $escape($success) ?></div>
    <?php endif; ?>
    <?php if ($error !== null): ?>
        <div class="mt-6 rounded-xl border border-stone-300 bg-stone-100 px-4 py-3 text-sm text-stone-800" role="alert"><?= $escape($error) ?></div>
    <?php endif; ?>

    <section class="mt-7 grid gap-6 lg:grid-cols-[380px_minmax(0,1fr)]">
        <form action="index.php?action=clients" method="post" class="h-fit rounded-2xl border border-stone-200 bg-white p-5 shadow-sm">
            <input type="hidden" name="csrf_token" value="<?= $escape(\App\Core\Session::csrfToken()) ?>">
            <input type="hidden" name="operation" value="<?= $editing ? 'update' : 'create' ?>">
            <input type="hidden" name="id_client" value="<?= $escape($form['id_client']) ?>">

            <h2 class="text-sm font-semibold"><?= $editing ? 'Modifier le client' : 'Nouveau client' ?></h2>

            <label class="mt-5 block text-sm font-medium" for="code_client">Code client *</label>
            <input id="code_client" name="code_client" required maxlength="40" value="<?= $escape($form['code_client']) ?>" class="mt-2 w-full rounded-xl border border-stone-200 px-3 py-2.5 text-sm" placeholder="CL-001">

            <label class="mt-4 block text-sm font-medium" for="nom">Nom *</label>
            <input id="nom" name="nom" required maxlength="100" value="<?= $escape($form['nom']) ?>" class="mt-2 w-full rounded-xl border border-stone-200 px-3 py-2.5 text-sm">

            <div class="mt-4 grid grid-cols-2 gap-3">
                <div><label class="block text-sm font-medium" for="postnom">Postnom</label><input id="postnom" name="postnom" maxlength="100" value="<?= $escape($form['postnom']) ?>" class="mt-2 w-full rounded-xl border border-stone-200 px-3 py-2.5 text-sm"></div>
                <div><label class="block text-sm font-medium" for="prenom">Prénom</label><input id="prenom" name="prenom" maxlength="100" value="<?= $escape($form['prenom']) ?>" class="mt-2 w-full rounded-xl border border-stone-200 px-3 py-2.5 text-sm"></div>
            </div>

            <label class="mt-4 block text-sm font-medium" for="telephone">Téléphone *</label>
            <input id="telephone" name="telephone" required maxlength="30" value="<?= $escape($form['telephone']) ?>" class="mt-2 w-full rounded-xl border border-stone-200 px-3 py-2.5 text-sm" placeholder="+243 ...">

            <label class="mt-4 block text-sm font-medium" for="email">Email</label>
            <input id="email" name="email" type="email" maxlength="190" value="<?= $escape($form['email']) ?>" class="mt-2 w-full rounded-xl border border-stone-200 px-3 py-2.5 text-sm">

            <div class="mt-5 border-t border-stone-100 pt-4">
                <h3 class="text-sm font-medium">Accès à l’espace client</h3>
                <p class="mt-1 text-xs leading-5 text-stone-500">Remettez ce mot de passe temporaire au client. Il devra le remplacer à sa première connexion. Laissez les champs vides pour conserver le mot de passe actuel.</p>
                <label class="mt-3 block text-sm font-medium" for="client_password">Mot de passe temporaire</label>
                <input id="client_password" name="client_password" type="password" autocomplete="new-password" minlength="6" maxlength="72" class="mt-2 w-full rounded-xl border border-stone-200 px-3 py-2.5 text-sm">
                <label class="mt-3 block text-sm font-medium" for="client_password_confirmation">Confirmer le mot de passe temporaire</label>
                <input id="client_password_confirmation" name="client_password_confirmation" type="password" autocomplete="new-password" minlength="6" maxlength="72" class="mt-2 w-full rounded-xl border border-stone-200 px-3 py-2.5 text-sm">
            </div>

            <label class="mt-4 block text-sm font-medium" for="adresse">Adresse</label>
            <input id="adresse" name="adresse" maxlength="255" value="<?= $escape($form['adresse']) ?>" class="mt-2 w-full rounded-xl border border-stone-200 px-3 py-2.5 text-sm">

            <label class="mt-4 block text-sm font-medium" for="reference_piece">Référence pièce</label>
            <input id="reference_piece" name="reference_piece" maxlength="100" value="<?= $escape($form['reference_piece']) ?>" class="mt-2 w-full rounded-xl border border-stone-200 px-3 py-2.5 text-sm">

            <label class="mt-4 block text-sm font-medium" for="statut">Statut</label>
            <select id="statut" name="statut" class="mt-2 w-full rounded-xl border border-stone-200 px-3 py-2.5 text-sm">
                <?php foreach (['actif', 'suspendu', 'archive'] as $value): ?>
                    <option value="<?= $escape($value) ?>" <?= $form['statut'] === $value ? 'selected' : '' ?>><?= $escape(ucfirst($value)) ?></option>
                <?php endforeach; ?>
            </select>

            <label class="mt-4 block text-sm font-medium" for="notes">Notes</label>
            <textarea id="notes" name="notes" rows="3" class="mt-2 w-full rounded-xl border border-stone-200 px-3 py-2.5 text-sm"><?= $escape($form['notes']) ?></textarea>

            <button type="submit" class="mt-5 w-full rounded-xl bg-stone-950 px-4 py-3 text-sm font-medium text-white"><?= $editing ? 'Mettre à jour' : 'Enregistrer' ?></button>
            <?php if ($editing): ?><a href="index.php?action=clients" class="mt-3 block text-center text-sm text-stone-500">Annuler</a><?php endif; ?>
        </form>

        <section class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm">
            <div class="border-b border-stone-100 px-5 py-4"><h2 class="text-sm font-semibold"><?= count($clients) ?> client<?= count($clients) > 1 ? 's' : '' ?></h2></div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-100 text-xs uppercase text-stone-400">
                        <tr><th class="px-5 py-3">Client</th><th class="px-5 py-3">Contact</th><th class="px-5 py-3">Adresse</th><th class="px-5 py-3">Statut</th><th class="px-5 py-3">Espace client</th><th class="px-5 py-3 text-right">Actions</th></tr>
                    </thead>
                    <tbody>
                    <?php if ($clients === []): ?>
                        <tr><td colspan="6" class="px-5 py-12 text-center text-stone-500">Aucun client enregistré.</td></tr>
                    <?php else: foreach ($clients as $item): ?>
                        <tr class="border-b border-stone-100 last:border-0">
                            <td class="px-5 py-4"><div class="font-medium"><?= $escape(trim($item['prenom'] . ' ' . $item['nom'] . ' ' . $item['postnom'])) ?></div><div class="mt-1 text-xs text-stone-400"><?= $escape($item['code_client']) ?></div></td>
                            <td class="px-5 py-4"><div><?= $escape($item['telephone']) ?></div><div class="mt-1 text-xs text-stone-500"><?= $escape($item['email'] ?: 'Email non renseigné') ?></div></td>
                            <td class="px-5 py-4 text-stone-600"><?= $escape($item['adresse'] ?: 'Non renseignée') ?></td>
                            <td class="px-5 py-4"><?= $escape(ucfirst($item['statut'])) ?></td>
                            <td class="px-5 py-4"><?= (bool) $item['compte_client_configure'] ? 'Activé' : 'Non activé' ?></td>
                            <td class="px-5 py-4">
                                <div class="flex justify-end gap-2">
                                    <?php if ($item['statut'] === 'actif'): ?>
                                        <a href="index.php?action=acces-clients&amp;client_id=<?= (int) $item['id_client'] ?>" class="rounded-lg border border-stone-200 px-3 py-2 text-xs hover:bg-stone-50">Créer un accès</a>
                                    <?php endif; ?>
                                    <a href="index.php?action=clients&amp;edit=<?= (int) $item['id_client'] ?>" class="rounded-lg border border-stone-200 px-3 py-2 text-xs hover:bg-stone-50">Modifier</a>
                                    <form action="index.php?action=clients" method="post" onsubmit="return confirm('Supprimer ce client ?')">
                                        <input type="hidden" name="csrf_token" value="<?= $escape(\App\Core\Session::csrfToken()) ?>">
                                        <input type="hidden" name="operation" value="delete">
                                        <input type="hidden" name="id_client" value="<?= (int) $item['id_client'] ?>">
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
