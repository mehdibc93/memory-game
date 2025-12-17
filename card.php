<?php
// card.php
class Card
{
    private int $id;
    private string $value;      // valeur de comparaison 
    private ?string $imagePath; // chemin vers image
    private bool $isVisible = false;

    public function __construct(int $id, string $value, ?string $imagePath = null)
    {
        $this->id = $id;
        $this->value = $value;
        $this->imagePath = $imagePath;
    }

    public function getId(): int { return $this->id; }
    public function getValue(): string { return $this->value; }
    public function getImagePath(): ?string { return $this->imagePath; }

    public function isVisible(): bool { return $this->isVisible; }
    public function reveal(): void { $this->isVisible = true; }
    public function hide(): void { $this->isVisible = false; }
}
