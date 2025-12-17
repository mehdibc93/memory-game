<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once __DIR__ . '/bdd.php';
require_once __DIR__ . '/game.php';
require_once __DIR__ . '/player.php';

// Helper BDD 
function saveScore(PDO $pdo, string $player_name, int $moves, int $time, int $pairs): void {
    $stmt = $pdo->prepare(
        "INSERT INTO scores (player_name, moves, time, time_played, pairs) VALUES (?,?,?,?,?)"
    );
    $stmt->execute([$player_name, $moves, $time, $time, $pairs]);
}


function getTopScores(PDO $pdo, int $limit = 10): array {
    $stmt = $pdo->query("SELECT player_name AS name, moves, time, pairs
                         FROM scores
                         ORDER BY pairs DESC, moves ASC, time ASC
                         LIMIT $limit");
    return $stmt->fetchAll();
}

// Démarrage partie
$action = $_GET['action'] ?? null;

if ($action === 'start') {
    $name = trim($_POST['player_name'] ?? 'Player');
    $pairs = (int)($_POST['pairs'] ?? 6); // 6 paires par défaut
    $game = new Game($pairs);
    $player = new Player($name);

    $_SESSION['player'] = serialize($player);
    $_SESSION['game'] = serialize($game);
    $_SESSION['start_time'] = time();

    header('Location: index.php');
    exit;
}

// restore session
if (isset($_SESSION['game'], $_SESSION['player'])) {
    $game = unserialize($_SESSION['game']);
    $player = unserialize($_SESSION['player']);
} else {
    $game = null;
    $player = null;
}

// Actions jeu 
if ($game !== null && isset($_GET['action'])) {
    if ($_GET['action'] === 'flip' && isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $game->flipCard($id);
        $player->incrementMoves();
        $_SESSION['game'] = serialize($game);
        $_SESSION['player'] = serialize($player);

        if ($game->isFinished()) {
            $elapsed = time() - ($_SESSION['start_time'] ?? time());
            saveScore($pdo, $player->getName(), $player->getMoves(), $elapsed, $game->getPairCount());
        }

        header('Location: index.php');
        exit;
    }

    if ($_GET['action'] === 'new') {
        unset($_SESSION['game'], $_SESSION['player'], $_SESSION['start_time']);
        header('Location: index.php');
        exit;
    }
}

// Top 10 scores 
$topScores = getTopScores($pdo, 10);

?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>Memory Game</title>
        <link rel="stylesheet" href="css/styles.css">
</head>
<body>
<div class="container">
<h1>Memory Game</h1>

<?php if ($game === null): ?>
<!-- écran d'accueil -->
<form method="post" action="?action=start">
    <label>Pseudo : <input type="text" name="player_name" value="Player" required></label>
    <br><br>
    <label>Nombre de paires :
        <select name="pairs">
            <?php for ($i=3; $i<=12; $i++): ?>
                <option value="<?= $i ?>" <?= $i === 6 ? 'selected' : '' ?>><?= $i ?> paires → <?= $i*2 ?> cartes</option>
            <?php endfor; ?>
        </select>
    </label>
    <br><br>
    <button type="submit">Commencer</button>
</form>

<div class="scores">
    <h3>Top 10 (global)</h3>
    <?php if (empty($topScores)): ?>
        <p>Aucun score pour le moment.</p>
    <?php else: ?>
        <ol>
        <?php foreach ($topScores as $s): ?>
            <li><?= htmlspecialchars($s['name']) ?> — <?= $s['moves'] ?> coups — <?= $s['time'] ?>s — paires: <?= $s['pairs'] ?></li>
        <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</div>

<?php else: ?>
<!-- partie en cours -->
<div class="info">
    <p>Joueur: <?= htmlspecialchars($player->getName()) ?></p>
    <p>Mouvements: <?= $player->getMoves() ?></p>
    <p>Paires trouvées: <?= $game->getScore() ?> / <?= $game->getPairCount() ?></p>
    <p>Temps: <?= gmdate('i:s', time() - ($_SESSION['start_time'] ?? time())) ?></p>
    <p class="btn"><a href="?action=new">Nouvelle partie</a></p>
</div>

<div class="board">
<?php foreach ($game->getCards() as $card):
    $id = $card->getId();
    $isMatched = in_array($id, $game->getMatchedIds(), true);
    $isVisible = $card->isVisible() || $isMatched;
    $classes = 'card' . ($isVisible ? '' : ' hidden') . ($isMatched ? ' matched' : '');
?>
    <?php if ($isVisible): ?>
        <div class="<?= $classes ?>">
            <?php if ($card->getImagePath()): ?>
                <img src="<?= htmlspecialchars($card->getImagePath()) ?>" style="width:100%;height:100%;object-fit:cover;border-radius:6px;" />
            <?php else: ?>
                <span class="value"><?= htmlspecialchars($card->getValue()) ?></span>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <a class="<?= $classes ?>" href="?action=flip&id=<?= $id ?>">&nbsp;</a>
    <?php endif; ?>
<?php endforeach; ?>
</div>

<div class="scores">
    <h3>Top 10 (global)</h3>
    <?php if (empty($topScores)): ?>
        <p>Aucun score pour le moment.</p>
    <?php else: ?>
        <ol>
        <?php foreach ($topScores as $s): ?>
            <li><?= htmlspecialchars($s['name']) ?> — <?= $s['moves'] ?> coups — <?= $s['time'] ?>s — paires: <?= $s['pairs'] ?></li>
        <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</div>

<?php if ($game->isFinished()): ?>
<h2> Félicitations ! Vous avez termine la partie ! </h2>
<?php endif; ?>
<?php endif; ?>
</div>
</body>
</html>
