<?php
declare(strict_types=1);

/**
 * Classe abstraite représentant une personne.
 */
abstract class Personne
{
    protected string $nom;
    protected string $prenom;
    protected string $email;

    public function __construct(string $nom = '', string $prenom = '', string $email = '')
    {
        $this->setNom($nom);
        $this->setPrenom($prenom);
        if ($email !== '') {
            $this->setEmail($email);
        } else {
            $this->email = '';
        }
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function setNom(string $nom): void
    {
        $this->nom = trim($nom);
    }

    public function getPrenom(): string
    {
        return $this->prenom;
    }

    public function setPrenom(string $prenom): void
    {
        $this->prenom = trim($prenom);
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        $email = trim($email);
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException("L'adresse e-mail fournie est invalide.");
        }
        $this->email = $email;
    }

    public function getNomComplet(): string
    {
        return trim($this->prenom . ' ' . $this->nom);
    }
}
