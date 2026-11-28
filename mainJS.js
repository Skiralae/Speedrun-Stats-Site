function buttonColorUpdater(which) {
    let btns = document.querySelectorAll('.optionButton');

    btns.forEach(btn => {
        btn.style.backgroundColor = 'darkgreen';
    });

    document.getElementById(which).style.backgroundColor = 'limegreen';

}

function formatTime(totalSeconds) {
  const days = Math.floor(totalSeconds / 86400);
  const hours = Math.floor((totalSeconds % 86400) / 3600);
  const minutes = Math.floor((totalSeconds % 3600) / 60);
  const seconds = Math.floor(totalSeconds % 60);

  return [days, hours, minutes, seconds]
    .map(val => String(val).padStart(2, '0'))
    .join(':');
}

function recordBreaks() {
    buttonColorUpdater('o1');
    document.getElementById('title').textContent = "Games with the Most Frequently Broken Records";
    fetch('./most_game_records.json')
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
          imgEl.src = player.cover_art || 'placeholder.png';
          imgEl.alt = player.gameName;
        }
  
        //update the <h2> heading with the game's name
        if (headEl) {
          headEl.textContent = player.gameName;
        }
  
        //update the <p> content with totalRuns or a description
        if (contentEl) {
          contentEl.textContent = `Total 1st Place Runs: ${Number(player.totalWrsSet).toLocaleString()}`;
        }
      });
    })
    .catch(error => console.error('Error loading games:', error));
}

function bestRuns() {
    buttonColorUpdater('o2');
    document.getElementById('title').textContent = "Games with the highest gap between 1st and 2nd";
    fetch('./best_runs.json')
    .then(response => {
      if (!response.ok) {
        throw new Error('Could not load most_runs.json');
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
          contentEl.textContent = `First place is: ${Number(game.pctFasterThanSecond).toLocaleString()}% faster than second`;
        }
      });
    })
    .catch(error => console.error('Error loading games:', error));
}

function bad() {
  buttonColorUpdater('o3');
  document.getElementById('title').textContent = "Some of the most Hilariously Bad Runs";
  fetch('./worst_runs.json')
    .then(response => {
      if (!response.ok) {
        throw new Error('Could not load most_runs.json');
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
          contentEl.textContent = `Last place is: ${Number(game.pctSlowerThanSecondWorst).toLocaleString()}% slower than the next slowest`;
        }
      });
    })
    .catch(error => console.error('Error loading games:', error));
}

function delinedPopularity() {
    buttonColorUpdater('o4');
    document.getElementById('title').textContent = "Games with the fastest record breaks";
    fetch('./shortest_record.json')
    .then(response => {
      if (!response.ok) {
        throw new Error('Could not load longest_record.json');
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
          imgEl.alt = player.playerUsername;
        }
  
        //update the <h2> heading with the player's name
        if (headEl) {
          headEl.textContent = player.gameName;
        }
  
        //update the <p> content with totalRuns or a description
        if (contentEl) {
          contentEl.textContent = `Record held for 0 seconds by: ${player.playerUsername.toLocaleString()}`;
        }
      });
    })
    .catch(error => console.error('Error loading games:', error));
}

function suddenSpring() {
    buttonColorUpdater('o5');
    document.getElementById('title').textContent = "Games where you spend the most time not In-Game";
    fetch('./most_menus.json')
    .then(response => {
      if (!response.ok) {
        throw new Error('Could not load most_runs.json');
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
          contentEl.textContent = `Percent of run spent not in-game: ${Number(game.pctNonGameplayTime).toLocaleString()}%`;
        }
      });
    })
    .catch(error => console.error('Error loading games:', error));
}

function mostRecords() {
    buttonColorUpdater('o6');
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
    buttonColorUpdater('o7');
    document.getElementById('title').textContent = "Players with the Most Records of all time (no joke categories)";
    fetch('./most_records_ever.json')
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
          headEl.textContent = player.playerUsername;
        }
  
        //update the <p> content with totalRuns or a description
        if (contentEl) {
          contentEl.textContent = `Total 1st Place Runs: ${Number(player.totalWrsSet).toLocaleString()}`;
        }
      });
    })
    .catch(error => console.error('Error loading games:', error));
}

function mostLeaderboards() {
    buttonColorUpdater('o8');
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
    buttonColorUpdater('o9');
    document.getElementById('title').textContent = "Games with the Most Submitted Runs";
    fetch('./most_runs.json')
    .then(response => {
      if (!response.ok) {
        throw new Error('Could not load most_runs.json');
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
    buttonColorUpdater('o10');
    document.getElementById('title').textContent = "Records that have been Unbroken for the Longest";
    fetch('./longest_record.json')
    .then(response => {
      if (!response.ok) {
        throw new Error('Could not load longest_record.json');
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
          imgEl.alt = player.playerUsername;
        }
  
        //update the <h2> heading with the player's name
        if (headEl) {
          headEl.textContent = player.gameName;
        }
  
        //update the <p> content with totalRuns or a description
        if (contentEl) {
          contentEl.textContent = `Record held for: ${formatTime(Number(player.totalTimeHeld)).toLocaleString()}`;
        }
      });
    })
    .catch(error => console.error('Error loading games:', error));
}

function totalTime() {
    buttonColorUpdater('o11');
    document.getElementById('title').textContent = "Most Total Runtime In a Game";
    fetch('./most_run_time.json')
    .then(response => {
      if (!response.ok) {
        throw new Error('Could not load most_run_tim');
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
          contentEl.textContent = `Total Runtime: ${formatTime(Number(game.totalTime)).toLocaleString()}`;
        }
      });
    })
    .catch(error => console.error('Error loading games:', error));
}