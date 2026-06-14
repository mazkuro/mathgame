<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Brain Games Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .hub-menu {
            display: flex;
            flex-direction: column;
            gap: 15px;
            margin-top: 25px;
        }
        .btn-link {
            display: block;
            text-decoration: none;
            background-color: #2c3e50;
            color: white;
            padding: 20px;
            border-radius: 8px;
            font-size: 1.2rem;
            font-weight: bold;
            border: 2px solid #34495e;
            transition: all 0.2s;
        }
        .btn-link:hover {
            background-color: #8e44ad;
            border-color: #9b59b6;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>

<div class="game-container">
    <h1>🧠 Brain Training Arena</h1>
    <p class="instructions">Choose a game below to test your short-term memory, logic, and mental math skills.</p>
    
    <div class="hub-menu">
        <a href="prime_recall.php" class="btn-link">🎮 Play Game 1: Prime Recall (Grid Shifter)</a>
        <a href="echo_math.php" class="btn-link">🎮 Play Game 3: Echo Math (Sequence Simon)</a>
    </div>
</div>

</body>
</html>