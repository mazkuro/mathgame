<?php
session_start();

$grid_size = isset($_POST['grid_size']) ? intval($_POST['grid_size']) : ($_SESSION['grid_size'] ?? 5);
$_SESSION['grid_size'] = $grid_size;
$total_cards = $grid_size * $grid_size;

$rules = [
    "Find Even Numbers",
    "Find Odd Numbers",
    "Find Multiples of 5"
];

if (!isset($_SESSION['grid_numbers']) || isset($_POST['reset']) || isset($_POST['apply_settings'])) {
    $numbers = range(1, 90);
    shuffle($numbers);
    $_SESSION['grid_numbers'] = array_slice($numbers, 0, $total_cards);
    $_SESSION['current_rule'] = $rules[array_rand($rules)];
    
    if (isset($_POST['preview_time'])) {
        $_SESSION['preview_time'] = intval($_POST['preview_time']);
    }
}

$preview_time = $_SESSION['preview_time'] ?? 10000;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prime Recall</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .grid-board { display: grid; grid-template-columns: repeat(<?php echo $grid_size; ?>, 1fr); gap: 10px; max-width: 480px; margin: 0 auto; }
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.75); z-index: 1000; justify-content: center; align-items: center; }
        .modal-content { background-color: #1a1a1e; padding: 25px; border-radius: 12px; border: 2px solid #8e44ad; width: 90%; max-width: 380px; text-align: left; }
        .modal-content h3 { margin-top: 0; color: #9b59b6; text-align: center;}
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; color: #aaa; }
        .form-group select { width: 100%; padding: 10px; border-radius: 6px; background-color: #2c3e50; border: 1px solid #34495e; color: white; font-size: 1rem; }
        .flex-buttons { display: flex; gap: 10px; margin-top: 20px; }
        .flex-buttons button { flex: 1; margin: 0; }

        /* DEDICATED NOTIFICATION CONTAINER STYLING */
        .status-alert-box {
            display: none;
            padding: 15px;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: bold;
            margin-bottom: 20px;
            text-align: center;
            animation: fadeIn 0.3s ease-in-out;
        }
        .status-success { background-color: rgba(39, 174, 96, 0.2); border: 2px solid #2ecc71; color: #2ecc71; }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>

<div class="game-container">
    <h1>Prime Recall</h1>
    <p class="instructions" id="timer-instruction">Initializing puzzle frame...</p>
    
    <div class="target-box" id="rule-box">Mission Target: <?php echo $_SESSION['current_rule']; ?></div>

    <div id="notification-zone" class="status-alert-box"></div>

    <div class="grid-board" id="board"></div>

    <div style="margin-top: 20px;">
        <button class="btn-action" onclick="openModal()">⚙️ Settings</button>
        <form method="POST" style="display: inline-block;">
            <button type="submit" name="reset" class="btn-action" style="background-color: #d35400;">🔄 Reroll</button>
        </form>
        <a href="index.php" class="btn-action" style="display:inline-block; text-decoration:none; background-color:#34495e;">🏠 Hub Menu</a>
    </div>
</div>

<div class="modal-overlay" id="settingsModal">
    <div class="modal-content">
        <h3>⚙️ Game Configurations</h3>
        <form method="POST">
            <div class="form-group">
                <label for="grid_size">Grid Layout Matrix:</label>
                <select name="grid_size" id="grid_size">
                    <option value="3" <?php if($grid_size == 3) echo 'selected'; ?>>3 x 3 Layout Matrix</option>
                    <option value="4" <?php if($grid_size == 4) echo 'selected'; ?>>4 x 4 Layout Matrix</option>
                    <option value="5" <?php if($grid_size == 5) echo 'selected'; ?>>5 x 5 Layout Matrix</option>
                </select>
            </div>
            <div class="form-group">
                <label for="preview_time">Memory Peek Duration Window:</label>
                <select name="preview_time" id="preview_time">
                    <option value="15000" <?php if($preview_time == 15000) echo 'selected'; ?>>🟢 Easy Mode (15s Window)</option>
                    <option value="10000" <?php if($preview_time == 10000) echo 'selected'; ?>>🟡 Medium Mode (10s Window)</option>
                    <option value="5000"  <?php if($preview_time == 5000)  echo 'selected'; ?>>🔴 Hard Mode (5s Window)</option>
                </select>
            </div>
            <div class="flex-buttons">
                <button type="submit" name="apply_settings" class="btn-action" style="background-color: #27ae60;">Apply & Save</button>
                <button type="button" class="btn-action" style="background-color: #7f8c8d;" onclick="closeModal()">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
    let gridNumbers = <?php echo json_encode($_SESSION['grid_numbers']); ?>;
    const activeRule = <?php echo json_encode($_SESSION['current_rule']); ?>;
    const previewTimeDuration = <?php echo $preview_time; ?>;
    const gridSize = <?php echo $grid_size; ?>;
    
    const board = document.getElementById('board');
    const timerInstruction = document.getElementById('timer-instruction');
    const modal = document.getElementById('settingsModal');
    const notificationZone = document.getElementById('notification-zone');

    function generateRotationPath(size) {
        let path = [];
        for (let i = 0; i < size; i++) path.push(i);
        for (let i = 1; i < size; i++) path.push((i * size) + (size - 1));
        for (let i = size - 2; i >= 0; i--) path.push(((size - 1) * size) + i);
        for (let i = size - 2; i > 0; i--) path.push(i * size);
        return path;
    }
    const rotationPath = generateRotationPath(gridSize);

    function openModal() { modal.style.display = 'flex'; }
    function closeModal() { modal.style.display = 'none'; }

    function buildGridHTML() {
        board.innerHTML = '';
        gridNumbers.forEach((num, idx) => {
            const card = document.createElement('div');
            card.classList.add('card');
            card.innerText = num;
            
            // Check if this card was already flipped and matched
            if (checkValidRule(num, activeRule) && cardHasBeenMatched(num)) {
                card.classList.add('matched');
            }
            
            if (gridSize > 4) { card.style.height = "65px"; card.style.fontSize = "1.3rem"; }
            card.onclick = () => handleCardClick(card, num);
            board.appendChild(card);
        });
    }

    // A small tracking set to keep cards green during shifts
    let globalMatchedNumbers = [];
    function cardHasBeenMatched(num) { return globalMatchedNumbers.includes(num); }

    function triggerFlashPreview() {
        buildGridHTML();
        document.querySelectorAll('.card').forEach(c => c.classList.add('revealed'));
        board.style.pointerEvents = 'none';
        notificationZone.style.display = 'none';

        let secondsLeft = previewTimeDuration / 1000;
        timerInstruction.innerText = `Memorize everything! Hiding cards in: ${secondsLeft}s`;
        
        let countdownInterval = setInterval(() => {
            secondsLeft--;
            if (secondsLeft > 0) {
                timerInstruction.innerText = `Memorize everything! Hiding cards in: ${secondsLeft}s`;
            } else {
                clearInterval(countdownInterval);
            }
        }, 1000);

        setTimeout(() => {
            document.querySelectorAll('.card').forEach(c => c.classList.remove('revealed'));
            timerInstruction.innerText = "Click matching cards! Wrong moves shift the outer border layout.";
            board.style.pointerEvents = 'auto';
        }, previewTimeDuration);
    }

    function checkValidRule(num, rule) {
        if (rule === "Find Even Numbers") return num % 2 === 0;
        if (rule === "Find Odd Numbers") return num % 2 !== 0;
        if (rule === "Find Multiples of 5") return num % 5 === 0;
        return false;
    }

    function handleCardClick(card, num) {
        if (card.classList.contains('revealed') || card.classList.contains('matched')) return;
        card.classList.add('revealed');

        if (checkValidRule(num, activeRule)) {
            card.classList.replace('revealed', 'matched');
            globalMatchedNumbers.push(num);
            checkWinState();
        } else {
            board.style.pointerEvents = 'none';
            setTimeout(() => {
                card.classList.remove('revealed');
                shiftGridClockwise();
                board.style.pointerEvents = 'auto';
            }, 700);
        }
    }

    function shiftGridClockwise() {
        if(rotationPath.length === 0) return;
        let lastValue = gridNumbers[rotationPath[rotationPath.length - 1]];
        for (let i = rotationPath.length - 1; i > 0; i--) {
            gridNumbers[rotationPath[i]] = gridNumbers[rotationPath[i - 1]];
        }
        gridNumbers[rotationPath[0]] = lastValue;
        buildGridHTML();
    }

    function checkWinState() {
        const remainingTargets = gridNumbers.filter(num => checkValidRule(num, activeRule) && !globalMatchedNumbers.includes(num));
        if (remainingTargets.length === 0) {
            timerInstruction.innerText = "🏆 Victory Achieved!";
            board.style.pointerEvents = 'none';
            notificationZone.innerText = "🎉 Outstanding! Your short-term memory and operations match perfectly!";
            notificationZone.className = "status-alert-box status-success";
            notificationZone.style.display = 'block';
        }
    }

    triggerFlashPreview();
</script>
</body>
</html>