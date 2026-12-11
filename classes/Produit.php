<?php
declare(strict_types=1);

/**
 * Classe métier représentant un produit en stock.
 */
class Produit
{
    private ?int $id = null;
    private string $libelle = '';
    private float $prix = 0.01;
    private int $quantite = 0;
    private int $seuilAlerte = 5;
    private ?string $categorie = null;
    private ?int $categorieId = null;
    private ?string $dateAjout = null;

    public function __construct(
        string $libelle = '',
        float $prix = 0.01,
        int $quantite = 0,
        int $seuilAlerte = 5,
        ?string $categorie = null,
        ?int $categorieId = null,
        ?int $id = null,
        ?string $dateAjout = null
    ) {
        $this->id = $id;
        if ($libelle !== '') {
            $this->setLibelle($libelle);
        }
        $this->setPrix($prix);
        $this->setQuantite($quantite);
        $this->setSeuilAlerte($seuilAlerte);
        $this->categorie = $categorie;
        $this->categorieId = $categorieId;
        $this->dateAjout = $dateAjout;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function getLibelle(): string
    {
        return $this->libelle;
    }

    public function setLibelle(string $libelle): void
    {
        $libelle = trim($libelle);
        if ($libelle === '') {
            throw new InvalidArgumentException('Le libellé du produit ne peut pas être vide.');
        }
        $this->libelle = $libelle;
    }

    public function getPrix(): float
    {
        return $this->prix;
    }

    public function setPrix(float $prix): void
    {
        if ($prix <= 0) {
            throw new InvalidArgumentException('Le prix doit être strictement supérieur à 0.');
        }
        $this->prix = round($prix, 2);
    }

    public function getQuantite(): int
    {
        return $this->quantite;
    }

    public function setQuantite(int $quantite): void
    {
        if ($quantite < 0) {
            throw new InvalidArgumentException('La quantité ne peut pas être négative.');
        }
        $this->quantite = $quantite;
    }

    public function getSeuilAlerte(): int
    {
        return $this->seuilAlerte;
    }

    public function setSeuilAlerte(int $seuilAlerte): void
    {
        if ($seuilAlerte < 0) {
            throw new InvalidArgumentException("Le seuil d'alerte ne peut pas être négatif.");
        }
        $this->seuilAlerte = $seuilAlerte;
    }

    public function getCategorie(): ?string
    {
        return $this->categorie;
    }

    public function setCategorie(?string $categorie): void
    {
        $this->categorie = $categorie !== null ? trim($categorie) : null;
    }

    public function getCategorieId(): ?int
    {
        return $this->categorieId;
    }

    public function setCategorieId(?int $categorieId): void
    {
        $this->categorieId = $categorieId;
    }

    public function getDateAjout(): ?string
    {
        return $this->dateAjout;
    }

    public function setDateAjout(?string $dateAjout): void
    {
        $this->dateAjout = $dateAjout;
    }

    /**
     * Indique si le produit est en rupture ou sous le seuil d'alerte.
     */
    public function estEnAlerte(): bool
    {
        return $this->quantite <= $this->seuilAlerte;
    }

    public function __toString(): string
    {
        return sprintf(
            '%s - %.2f DH (Qté : %d)',
            $this->libelle,
            $this->prix,
            $this->quantite
        );
    }
}
