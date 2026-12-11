<?php
declare(strict_types=1);

require_once __DIR__ . '/Personne.php';

/**
 * Classe representant un utilisateur de l'application (ADMIN ou GESTIONNAIRE).
 */
class Utilisateur extends Personne
{
    public const ROLE_ADMIN = 'ADMIN';
    public const ROLE_GESTIONNAIRE = 'GESTIONNAIRE';

    private ?int $id = null;
    private string $motDePasse = '';
    private string $role = self::ROLE_GESTIONNAIRE;

    public function __construct(
        string $nom = '',
        string $prenom = '',
        string $email = '',
        string $motDePasse = '',
        string $role = self::ROLE_GESTIONNAIRE,
        ?int $id = null
    ) {
        parent::__construct($nom, $prenom, $email);
        $this->setMotDePasse($motDePasse);
        $this->setRole($role);
        $this->id = $id;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function getMotDePasse(): string
    {
        return $this->motDePasse;
    }

    public function setMotDePasse(string $motDePasse): void
    {
        $this->motDePasse = $motDePasse;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function setRole(string $role): void
    {
        $role = strtoupper(trim($role));
        if (!in_array($role, [self::ROLE_ADMIN, self::ROLE_GESTIONNAIRE], true)) {
            throw new InvalidArgumentException('Rôle utilisateur invalide.');
        }
        $this->role = $role;
    }

    public function estAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }
}
