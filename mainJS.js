function buttonColorUpdater(which) {
    let btns = document.querySelectorAll('.optionButton');

    btns.forEach(btn => {
        btn.style.backgroundColor = '#66BB6A';
    });

    document.getElementById(which).style.backgroundColor = '#A5D6A7';

}

function formatTime(totalSeconds) {
  const days = Math.floor(totalSeconds / 86400);
  const hours = Math.floor((totalSeconds % 86400) / 3600);
  const minutes = Math.floor((totalSeconds % 3600) / 60);
  const seconds = Math.floor(totalSeconds % 60);

  return (days + "d, " + hours + "hrs, " + minutes + "m, " + seconds + "s");

  /*return [days, hours, minutes, seconds]
    .map(val => String(val).padStart(2, '0'))
    .join(':');*/
}


function recordBreaks() {
    buttonColorUpdater('o1');
    document.getElementById('title').textContent = "Games with the Most Broken Records";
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
          contentEl.textContent = `Record has been broken ${Number(player.totalWrsSet).toLocaleString()} times.`;
        }
      });
    })
    .catch(error => console.error('Error loading games:', error));
}

function bestRuns() {
    buttonColorUpdater('o2');
    document.getElementById('title').textContent = "Games with the Highest Gap Between First and Second";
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
          contentEl.textContent = `First place is ${Number(game.pctFasterThanSecond).toLocaleString()}% faster than second.`;
        }
      });
    })
    .catch(error => console.error('Error loading games:', error));
}

function bad() {
  buttonColorUpdater('o3');
  document.getElementById('title').textContent = "Hilariously Bad Runs";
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
          contentEl.textContent = `Last place is ${Number(game.pctSlowerThanSecondWorst).toLocaleString()}% slower than the second slowest.`;
        }
      });
    })
    .catch(error => console.error('Error loading games:', error));
}

function delinedPopularity() {
    buttonColorUpdater('o4');
    document.getElementById('title').textContent = "Games with the Fastest Record Breaks";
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
          contentEl.textContent = `Record held for 0 seconds by ${player.playerUsername.toLocaleString()}.`;
        }
      });
    })
    .catch(error => console.error('Error loading games:', error));
}

function suddenSpring() {
    buttonColorUpdater('o5');
    document.getElementById('title').textContent = "Games with the Least Time Spent In-Game";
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
          contentEl.textContent = `Gameplay is ${Number(game.pctNonGameplayTime).toLocaleString()}% cutscenes.`;
        }
      });
    })
    .catch(error => console.error('Error loading games:', error));
}

function mostRecords() {
    buttonColorUpdater('o6');
    document.getElementById('title').textContent = "Players with the Most Records (Currently) (Includes Joke Runs)";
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
          contentEl.textContent = `${Number(player.gamesOnLeaderboard).toLocaleString()} Current First Place Runs`;
        }
      });
    })
    .catch(error => console.error('Error loading games:', error));
}

function mostRecordsBroken() {
    buttonColorUpdater('o7');
    document.getElementById('title').textContent = "Players with the Most Records (Of All Time) (Excluding Joke Runs)";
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
          contentEl.textContent = `${Number(player.totalWrsSet).toLocaleString()} First Place Runs`;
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
          contentEl.textContent = `${Number(player.gamesOnLeaderboard).toLocaleString()} Runs on a Leaderboard`;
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