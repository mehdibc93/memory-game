<?php
// game.php
require_once __DIR__ . '/card.php';


class Game
{
    private array $cards = [];
    private int $pairCount;
    private int $score = 0; // paires trouvées
    private array $visibleIds = [];
    private array $matchedIds = [];
    private bool $locked = false; // si true => la prochaine action cachera les cartes non appariées

    // Maximum de paires autorisées (modifiable)
    public const MAX_PAIRS = 24;

    public function __construct(int $pairCount = 12)
    {
        // Bornes
        $pairCount = (int)$pairCount;
        $this->pairCount = max(3, min(self::MAX_PAIRS, $pairCount));
        $this->generateCards();
        $this->shuffleCards();
    }

    // Génère paires : si images img/card{i}.svg existent, on les utilise
    private function generateCards(): void
    {
        $values = [];
        $imgDir = __DIR__ . '/img/';

        for ($i = 1; $i <= $this->pairCount; $i++) {
            // valeur de comparaison (texte)
            $val = "card {$i}";

            // cherche si une image existe (svg ou png)
            $imgPath = null;
            $svg = "img/card{$i}.svg";
            $png = "img/card{$i}.png";
            if (file_exists(__DIR__ . '/' . $svg)) {
                $imgPath = $svg;
            } elseif (file_exists(__DIR__ . '/' . $png)) {
                $imgPath = $png;
            }

            // ajoute deux fois la même valeur (paire)
            $values[] = ['value' => $val, 'img' => $imgPath];
            $values[] = ['value' => $val, 'img' => $imgPath];
        }

        $index = 0;
        foreach ($values as $v) {
            $this->cards[] = new Card($index++, $v['value'], $v['img']);
        }
    }

    private function shuffleCards(): void
    {
        shuffle($this->cards);
    }

    public function getCards(): array { return $this->cards; }

    // Find card by id (returns Card|null)
    private function findCardById(int $id): ?Card
    {
        foreach ($this->cards as $card) {
            if ($card->getId() === $id) return $card;
        }
        return null;
    }

    // Action lorsqu'un joueur "flip" une carte
    public function flipCard(int $id): void
    {
        // Si précédent couple non-matching visible => les cacher d'abord
        if ($this->locked) {
            $this->clearVisible();
            $this->locked = false;
        }

        // Si déjà matched => rien
        if (in_array($id, $this->matchedIds, true)) return;

        // Si déjà visible => rien
        if (in_array($id, $this->visibleIds, true)) return;

        $card = $this->findCardById($id);
        if ($card === null) return;

        $card->reveal();
        $this->visibleIds[] = $id;

        // Si deux visibles => check pair
        if (count($this->visibleIds) === 2) {
            $c1 = $this->findCardById($this->visibleIds[0]);
            $c2 = $this->findCardById($this->visibleIds[1]);
            if ($c1 && $c2) {
                if ($this->checkPair($c1, $c2)) {
                    // paire trouvée
                    $this->matchedIds[] = $c1->getId();
                    $this->matchedIds[] = $c2->getId();
                    $this->score++;
                    $this->visibleIds = []; // prêt pour la suite
                } else {
                    // pas de paire : on attend le prochain flip pour cacher
                    $this->locked = true;
                }
            }
        }
    }

    private function checkPair(Card $a, Card $b): bool
    {
        return $a->getValue() === $b->getValue();
    }

    // Cache toutes les cartes visibles non appariées
    private function clearVisible(): void
    {
        foreach ($this->visibleIds as $id) {
            if (!in_array($id, $this->matchedIds, true)) {
                $c = $this->findCardById($id);
                if ($c !== null) $c->hide();
            }
        }
        $this->visibleIds = [];
    }

    public function getVisibleIds(): array { return $this->visibleIds; }
    public function getMatchedIds(): array { return $this->matchedIds; }
    public function getScore(): int { return $this->score; }
    public function isFinished(): bool { return $this->score >= $this->pairCount; }
    public function getPairCount(): int { return $this->pairCount; }
}
