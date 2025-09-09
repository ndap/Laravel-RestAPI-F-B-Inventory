<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Gacha Emoji Game</title>
  <style>
    * {
      box-sizing: border-box;
    }

    body {
      margin: 0;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: linear-gradient(135deg, #1f1c2c, #928dab);
      color: white;
      display: flex;
      flex-direction: column;
      align-items: center;
      padding: 2rem;
      min-height: 100vh;
    }

    h1 {
      margin-bottom: 1rem;
      text-shadow: 1px 1px 4px black;
      text-align: center;
    }

    button {
      background: #ff4e9b;
      color: white;
      border: none;
      padding: 15px 30px;
      font-size: 1.2rem;
      border-radius: 12px;
      cursor: pointer;
      transition: background 0.3s;
      margin-bottom: 2rem;
    }

    button:hover {
      background: #ff007f;
    }

    .results {
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: 16px;
      width: 100%;
      max-width: 900px;
    }

    .card {
      background: #ffffff10;
      border: 2px solid #ffffff22;
      border-radius: 15px;
      padding: 10px;
      flex: 1 1 120px;
      max-width: 180px;
      min-width: 100px;
      text-align: center;
      box-shadow: 0 8px 16px rgba(0,0,0,0.3);
      backdrop-filter: blur(5px);
      animation: fadeIn 0.5s ease-in;
    }

    .emoji {
      font-size: 3rem;
    }

    .rarity {
      font-size: 1rem;
      margin-top: 0.5rem;
      font-weight: bold;
    }

    @keyframes fadeIn {
      from {opacity: 0; transform: scale(0.9);}
      to {opacity: 1; transform: scale(1);}
    }
  </style>
</head>
<body>

  <h1>✨ Emoji Gacha Roll!</h1>
  <button onclick="rollGacha()">Roll 5x</button>
  <div class="results" id="results"></div>

  <script>
    const characters = [
      { name: "Luna", rarity: "SSR", emoji: "🌙" },
      { name: "Kai", rarity: "SSR", emoji: "🔥" },
      { name: "Mika", rarity: "SR", emoji: "🎀" },
      { name: "Zane", rarity: "SR", emoji: "⚡" },
      { name: "Nova", rarity: "R", emoji: "🌟" },
      { name: "Ivy", rarity: "R", emoji: "🍀" },
      { name: "Leo", rarity: "R", emoji: "🦁" },
    ];

    function getRandomCharacter() {
      const rand = Math.random();
      if (rand < 0.05) {
        return characters.filter(c => c.rarity === "SSR")[Math.floor(Math.random() * 2)];
      } else if (rand < 0.25) {
        return characters.filter(c => c.rarity === "SR")[Math.floor(Math.random() * 2)];
      } else {
        return characters.filter(c => c.rarity === "R")[Math.floor(Math.random() * 3)];
      }
    }

    function rollGacha() {
      const resultsEl = document.getElementById("results");
      resultsEl.innerHTML = "";

      for (let i = 0; i < 5; i++) {
        const char = getRandomCharacter();

        const card = document.createElement("div");
        card.className = "card";

        const emoji = document.createElement("div");
        emoji.className = "emoji";
        emoji.textContent = char.emoji;

        const label = document.createElement("div");
        label.className = "rarity";
        label.innerText = `${char.name} (${char.rarity})`;

        if (char.rarity === "SSR") {
          card.style.border = "3px solid gold";
          label.style.color = "gold";
        } else if (char.rarity === "SR") {
          card.style.border = "2px solid violet";
          label.style.color = "violet";
        } else {
          card.style.border = "1px solid lightgray";
          label.style.color = "lightgray";
        }

        card.appendChild(emoji);
        card.appendChild(label);
        resultsEl.appendChild(card);
      }
    }
  </script>

</body>
</html>
