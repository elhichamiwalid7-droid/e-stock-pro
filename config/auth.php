<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';

/**
 * Demarre la session de maniere securisee si elle n'est pas deja active.
 */
function demarrerSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

/**
 * Verifie si un utilisateur est connecte.
 */
function estConnecte(): bool
{
    demarrerSession();
    return isset($_SESSION['user']) && is_array($_SESSION['user']) && !empty($_SESSION['user']['id']);
}

/**
 * Verifie si l'utilisateur connecte possede le role ADMIN.
 */
function estAdmin(): bool
{
    return estConnecte() && (($_SESSION['user']['role'] ?? '') === 'ADMIN');
}

/**
 * Redirige vers login.php si l'utilisateur n'est pas authentifie.
 */
function exigerConnexion(): void
{
    if (!estConnecte()) {
        setFlash('error', 'Veuillez vous connecter pour acceder à cette page.');
        header('Location: login.php');
        exit;
    }
}

/**
 * Exige que l'utilisateur connecte soit ADMIN, sinon bloque l'accès.
 */
function exigerAdmin(): void
{
    exigerConnexion();
    if (!estAdmin()) {
        setFlash('error', 'Acces refuse : cette action est reservee aux administrateurs.');
        header('Location: index.php');
        exit;
    }
}

/**
 * Retourne (et genere au besoin) le jeton CSRF de la session courante.
 */
function getCsrfToken(): string
{
    demarrerSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verifie la validite du jeton CSRF soumis en POST.
 */
function verifierCsrfToken(?string $token): bool
{
    demarrerSession();
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Ajoute un message flash en session.
 */
function setFlash(string $type, string $message): void
{
    demarrerSession();
    $_SESSION['flashes'][] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Recupere et vide les messages flash en session.
 */
function getFlashes(): array
{
    demarrerSession();
    $flashes = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return $flashes;
}
