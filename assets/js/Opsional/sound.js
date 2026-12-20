(() => {
  const scriptUrl = document.currentScript && document.currentScript.src;
  const soundFiles = {
    save: "Save%20Sound.mp3",
    delete: "Delete%20Sound.mp3",
    cancel: "Cancel%20Sound.mp3",
  };
  const players = new Map();

  window.playAppSound = function (action) {
    const file = soundFiles[action];
    if (!file || !scriptUrl) {
      return;
    }

    let player = players.get(action);
    if (!player) {
      player = new Audio(new URL(`../../sound/${file}`, scriptUrl).href);
      player.preload = "auto";
      players.set(action, player);
    }

    player.currentTime = 0;
    const playback = player.play();
    if (playback && typeof playback.catch === "function") {
      playback.catch((error) => {
        console.warn(`Unable to play the ${action} sound.`, error);
      });
    }
  };

  document.addEventListener("click", (event) => {
    if (!(event.target instanceof Element)) {
      return;
    }

    if (event.target.closest(".cancel-btn, .swal2-cancel")) {
      window.playAppSound("cancel");
    }
  });
})();
