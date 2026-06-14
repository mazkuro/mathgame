<?php
session_start();
if (isset($_POST['reset'])) {
    unset($_SESSION['echo_level']);
    unset($_SESSION['difficulty']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Echo Math</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .diff-container { display: flex; flex-direction: column; gap: 12px; margin-top: 20px; }
        .btn-diff { padding: 15px; font-size: 1.2rem; font-weight: bold; color: white; border: none; border-radius: 8px; cursor: pointer; transition: transform 0.1s; }
        .btn-diff:active { transform: scale(0.98); }
        .diff-easy { background-color: #27ae60; }
        .diff-medium { background-color: #d35400; }
        .diff-hard { background-color: #c0392b; }

        /* DEDICATED NOTIFICATION CONTAINER STYLING */
        .status-alert-box {
            display: none; /* Hidden by default */
            padding: 15px;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: bold;
            margin-bottom: 20px;
            text-align: center;
            animation: fadeIn 0.3s ease-in-out;
        }
        .status-success { background-color: rgba(39, 174, 96, 0.2); border: 2px solid #2ecc71; color: #2ecc71; }
        .status-error { background-color: rgba(192, 57, 43, 0.2); border: 2px solid #e74c3c; color: #e74c3c; }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>

<div class="game-container">
    <h1>Echo Math</h1>
    
    <div id="setup-screen">
        <p class="instructions">Select your training difficulty setting. Reach <strong>Level 5</strong> to win the game!</p>
        <div class="diff-container">
            <button class="btn-diff diff-easy" onclick="selectDifficulty('easy')">🟢 Easy Mode</button>
            <button class="btn-diff diff-medium" onclick="selectDifficulty('medium')">🟡 Medium Mode</button>
            <button class="btn-diff diff-hard" onclick="selectDifficulty('hard')">🔴 Hard Mode</button>
        </div>
        <br>
        <a href="index.php" class="btn-action" style="display:inline-block; text-decoration:none; background-color:#34495e;">🏠 Hub Menu</a>
    </div>

    <div id="game-screen" style="display: none;">
        <p class="instructions">Watch the sequence, calculate the output equation values in memory, then input your responses!</p>
        
        <div class="target-box" id="status-box">Level: 1 / 5</div>
        <div class="display-screen" id="display">_</div>

        <div id="notification-zone" class="status-alert-box"></div>

        <div class="pads-container">
            <button class="pad pad-blue" id="pad-0" onclick="playerPress(0)">2</button>
            <button class="pad pad-red" id="pad-1" onclick="playerPress(1)">5</button>
            <button class="pad pad-yellow" id="pad-2" onclick="playerPress(2)">+</button>
            <button class="pad pad-green" id="pad-3" onclick="playerPress(3)">*</button>
        </div>

        <form method="POST">
            <button type="submit" name="reset" class="btn-action">Restart / Change Settings</button>
            <a href="index.php" class="btn-action" style="display:inline-block; text-decoration:none; background-color:#34495e;">🏠 Hub Menu</a>
        </form>
    </div>
</div>

<script>
    const padValues = ["2", "5", "+", "*"];
    const maxWinLevel = 5;
    
    let sequence = [];
    let playerSequence = [];
    let currentLevel = 1;
    
    let config = { flashSpeed: 800, activeDelay: 400, baseSteps: 2 };

    const setupScreen = document.getElementById('setup-screen');
    const gameScreen = document.getElementById('game-screen');
    const display = document.getElementById('display');
    const statusBox = document.getElementById('status-box');
    const notificationZone = document.getElementById('notification-zone');

    function selectDifficulty(mode) {
        if (mode === 'easy') { config.flashSpeed = 1200; config.activeDelay = 600; config.baseSteps = 1; } 
        else if (mode === 'medium') { config.flashSpeed = 800; config.activeDelay = 400; config.baseSteps = 2; } 
        else if (mode === 'hard') { config.flashSpeed = 450; config.activeDelay = 250; config.baseSteps = 3; }
        setupScreen.style.display = 'none';
        gameScreen.style.display = 'block';
        setTimeout(startNewRound, 800);
    }

    function showNotification(message, type) {
        notificationZone.innerText = message;
        notificationZone.className = `status-alert-box status-${type}`;
        notificationZone.style.display = 'block';
    }

    function hideNotification() {
        notificationZone.style.display = 'none';
    }

    function startNewRound() {
        playerSequence = [];
        sequence = [];
        let steps = currentLevel + config.baseSteps; 
        let isValidEquation = false;

        while (!isValidEquation) {
            sequence = [];
            for (let i = 0; i < steps; i++) { sequence.push(Math.floor(Math.random() * 4)); }
            let testString = sequence.map(idx => padValues[idx]).join("");
            try {
                let testEval = eval(testString);
                if (testEval !== undefined && !isNaN(testEval) && isFinite(testEval)) { isValidEquation = true; }
            } catch(e) { isValidEquation = false; }
        }
        playSequence();
    }

    function playSequence() {
        hideNotification();
        let i = 0;
        display.innerText = "Watch...";
        document.querySelectorAll('.pad').forEach(p => p.style.pointerEvents = 'none');

        const interval = setInterval(() => {
            flashPad(sequence[i]);
            i++;
            if (i >= sequence.length) {
                clearInterval(interval);
                setTimeout(() => {
                    display.innerText = "Solve!";
                    document.querySelectorAll('.pad').forEach(p => p.style.pointerEvents = 'auto');
                }, config.activeDelay + 150);
            }
        }, config.flashSpeed);
    }

    function flashPad(index) {
        const pad = document.getElementById(`pad-${index}`);
        pad.classList.add('active');
        setTimeout(() => pad.classList.remove('active'), config.activeDelay);
    }

    function playerPress(index) {
        flashPad(index);
        playerSequence.push(index);
        display.innerText = playerSequence.map(idx => padValues[idx]).join(" ");

        if (playerSequence.length === sequence.length) {
            document.querySelectorAll('.pad').forEach(p => p.style.pointerEvents = 'none');
            setTimeout(evaluateAnswer, 300);
        }
    }

    function evaluateAnswer() {
        let correctString = sequence.map(idx => padValues[idx]).join("");
        let userString = playerSequence.map(idx => padValues[idx]).join("");
        
        let targetScore, userScore;
        try {
            targetScore = eval(correctString);
            userScore = eval(userString);
        } catch(e) { userScore = null; }

        if (userScore !== null && userScore === targetScore) {
            if (currentLevel >= maxWinLevel) {
                display.innerText = "🏆 VICTORY!";
                statusBox.innerText = "GAME COMPLETED!";
                showNotification("🎉 Brilliant job! You have completely mastered this difficulty tier!", "success");
            } else {
                showNotification(`🎉 Correct! Both expressions equal: ${targetScore}`, "success");
                currentLevel++;
                statusBox.innerText = `Level: ${currentLevel} / ${maxWinLevel}`;
                setTimeout(startNewRound, 2000); // 2 seconds to read success state before next round
            }
        } else {
            showNotification(`❌ Incorrect. The pattern equals: ${targetScore}. Resetting to Level 1!`, "error");
            currentLevel = 1;
            statusBox.innerText = `Level: ${currentLevel} / ${maxWinLevel}`;
            setTimeout(startNewRound, 2500);
        }
    }
</script>
</body>
</html>