function buttonColorUpdater(which) {
    let btns = document.querySelectorAll('.optionButton');

    btns.forEach(btn => {
        btn.style.backgroundColor = 'darkgreen';
    });

    document.getElementById(which).style.backgroundColor = 'limegreen';

}




function recordBreaks() {
    buttonColorUpdater('o1');
    document.getElementById('title').textContent = "Games with the Most Frequently Broken Records";
}

function lowCompetition() {
    buttonColorUpdater('o2');
    document.getElementById('title').textContent = "Games with the Lowest Competition";
}

function delinedPopularity() {
    buttonColorUpdater('o3');
    document.getElementById('title').textContent = "Games with the Sharpest Drop in Popularity";
}

function suddenSpring() {
    buttonColorUpdater('o4');
    document.getElementById('title').textContent = "Games that Didn't Used to have All These People";
}

function mostRecords() {
    buttonColorUpdater('o5');
    document.getElementById('title').textContent = "Players with the Most Records (Currently)";
    fetch('./most_records.json')
    .then(response => {
      if (!response.ok) {
        throw new Error('Could not load most_records.json');
      }
      return response.json();
    })
    .then(games => {
      games.forEach((player, index) => {
        const slot = index + 1; //we are 1=indexed
  
        const imgEl     = document.getElementById(`img-${slot}`);
        const headEl    = document.getElementById(`head-${slot}`);
        const contentEl = document.getElementById(`content-${slot}`);
  
        //update the player icon, fallback to a placeholder if player_art is null
        if (imgEl) {
          imgEl.src = player.player_art || 'placeholder.png';
          imgEl.alt = player.username;
        }
  
        //update the <h2> heading with the game's name
        if (headEl) {
          headEl.textContent = player.username;
        }
  
        //update the <p> content with totalRuns or a description
        if (contentEl) {
          contentEl.textContent = `Total Current 1st Place Runs: ${Number(player.gamesOnLeaderboard).toLocaleString()}`;
        }
      });
    })
    .catch(error => console.error('Error loading games:', error));
}

function mostRecordsBroken() {
    buttonColorUpdater('o6');
    document.getElementById('title').textContent = "Players with the Most Records (All Time)";
}

function mostLeaderboards() {
    buttonColorUpdater('o7');
    document.getElementById('title').textContent = "Players Currently on the Most Leaderboards";
    fetch('./most_leaderboards.json')
    .then(response => {
      if (!response.ok) {
        throw new Error('Could not load most_leaderboards.json');
      }
      return response.json();
    })
    .then(games => {
      games.forEach((player, index) => {
        const slot = index + 1; //we are 1=indexed
  
        const imgEl     = document.getElementById(`img-${slot}`);
        const headEl    = document.getElementById(`head-${slot}`);
        const contentEl = document.getElementById(`content-${slot}`);
  
        //update the player icon, fallback to a placeholder if player_art is null
        if (imgEl) {
          imgEl.src = player.player_art || 'placeholder.png';
          imgEl.alt = player.username;
        }
  
        //update the <h2> heading with the game's name
        if (headEl) {
          headEl.textContent = player.username;
        }
  
        //update the <p> content with totalRuns or a description
        if (contentEl) {
          contentEl.textContent = `Total Runs on Leaderboards: ${Number(player.gamesOnLeaderboard).toLocaleString()}`;
        }
      });
    })
    .catch(error => console.error('Error loading games:', error));
}

function mostSubmitted() {
    buttonColorUpdater('o8');
    document.getElementById('title').textContent = "Games with the Most Submitted Runs";
    fetch('./most_runs.json')
    .then(response => {
      if (!response.ok) {
        throw new Error('Could not load games.json');
      }
      return response.json();
    })
    .then(games => {
      games.forEach((game, index) => {
        const slot = index + 1; //we are 1=indexed
  
        const imgEl     = document.getElementById(`img-${slot}`);
        const headEl    = document.getElementById(`head-${slot}`);
        const contentEl = document.getElementById(`content-${slot}`);
  
        //update the cover image, fallback to a placeholder if cover_art is null
        if (imgEl) {
          imgEl.src = game.cover_art || 'placeholder.png';
          imgEl.alt = game.gameName;
        }
  
        //update the <h2> heading with the game's name
        if (headEl) {
          headEl.textContent = game.gameName;
        }
  
        //update the <p> content with totalRuns or a description
        if (contentEl) {
          contentEl.textContent = `Total Runs: ${Number(game.totalRuns).toLocaleString()}`;
        }
      });
    })
    .catch(error => console.error('Error loading games:', error));
  
}

function longestUnbroken() {
    buttonColorUpdater('o9');
    document.getElementById('title').textContent = "Records that have been Unbroken for the Longest";
}

function bad() {
    buttonColorUpdater('o10');
    document.getElementById('title').textContent = "Some of the most Hilariously Bad Runs";
}

function totalTime() {
    buttonColorUpdater('o11');
    document.getElementById('title').textContent = "Total Runtime within: [Category]";
}