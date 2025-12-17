<?php
// player.php
class Player
{
    private string $name;
    private int $moves = 0;

    public function __construct(string $name = 'Player')
    {
        $this->name = $name;
    }

    public function getName(): string { return $this->name; }
    public function getMoves(): int { return $this->moves; }
    public function incrementMoves(): void { $this->moves++; }
}
