<?php

declare(strict_types=1);

$escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Changer mon mot de passe · Smart Vision Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-stone-100 text-stone-950 antialiased">
    <main class="mx-auto flex min-h-screen max-w-3xl items-center justify-center px-4 py-10 sm:px-6">
        <section class="w-full rounded-3xl border border-stone-200 bg-white p-6 shadow-sm sm:p-10">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-stone-500">Smart Vision Manager · Espace client</p>
            <h1 class="mt-3 text-3xl font-semibold tracking-tight">
                <?= $mustChangePassword ? 'Choisissez votre mot de passe' : 'Changer mon mot de passe' ?>
            </h1>
            <p class="mt-2 text-sm leading-6 text-stone-500">
                <?= $mustChangePassword
                    ? 'Pour protéger votre compte, remplacez le mot de passe temporaire qui vous a été remis avant de continuer.'
                    : 'Confirmez votre mot de passe actuel puis choisissez un nouveau mot de passe.' ?>
            </p>

            <?php if ($error !== null): ?>
                <div class="mt-6 rounded-xl border border-stone-300 bg-stone-100 px-4 py-3 text-sm text-stone-800" role="alert"><?= $escape($error) ?></div>
            <?php endif; ?>

            <form action="index.php?action=client-change-password" method="post" class="mt-7 space-y-5">
                <input type="hidden" name="csrf_token" value="<?= $escape(\App\Core\Session::csrfToken()) ?>">
                <div>
                    <label for="current_password" class="block text-sm font-medium">
                        <?= $mustChangePassword ? 'Mot de passe temporaire' : 'Mot de passe actuel' ?>
                    </label>
                    <input id="current_password" name="current_password" type="password" required autocomplete="current-password" maxlength="1024" class="mt-2 block w-full rounded-xl border border-stone-200 px-4 py-3 text-sm outline-none focus:border-stone-500 focus:ring-4 focus:ring-stone-100">
                </div>
                <div>
                    <label for="new_password" class="block text-sm font-medium">Nouveau mot de passe</label>
                    <input id="new_password" name="new_password" type="password" required autocomplete="new-password" minlength="6" maxlength="72" class="mt-2 block w-full rounded-xl border border-stone-200 px-4 py-3 text-sm outline-none focus:border-stone-500 focus:ring-4 focus:ring-stone-100">
                    <p class="mt-2 text-xs text-stone-500">Au moins 6 caractères, 72 octets maximum.</p>
                </div>
                <div>
                    <label for="password_confirmation" class="block text-sm font-medium">Confirmer le nouveau mot de passe</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" minlength="6" maxlength="72" class="mt-2 block w-full rounded-xl border border-stone-200 px-4 py-3 text-sm outline-none focus:border-stone-500 focus:ring-4 focus:ring-stone-100">
                </div>
                <div class="flex flex-wrap gap-3">
                    <button type="submit" class="rounded-xl bg-stone-950 px-5 py-3 text-sm font-medium text-white hover:bg-stone-800">Enregistrer le mot de passe</button>
                    <?php if (!$mustChangePassword): ?>
                        <a href="index.php?action=client-dashboard" class="rounded-xl border border-stone-200 px-5 py-3 text-sm font-medium hover:bg-stone-50">Retour à mon espace</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>
    </main>
</body>
</html>
