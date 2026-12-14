<?php

require_once __DIR__ . '/csrf.php';

function renderLogoutButton(string $baseUrl): void
{
    $action = rtrim($baseUrl, '/') . '/controllers/auth.php';
    ?>
    <form action="<?= htmlspecialchars($action, ENT_QUOTES, 'UTF-8'); ?>"
          method="POST" style="display:inline;margin:0">
        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars(generateCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
        <button type="submit" name="logout" value="1"
                aria-label="Log out of your account"
                style="background:transparent;border:1px solid currentColor;border-radius:2px;color:inherit;cursor:pointer;font:inherit;letter-spacing:inherit;padding:.45rem .65rem;text-transform:inherit">
            Log Out
        </button>
    </form>
    <?php
}
