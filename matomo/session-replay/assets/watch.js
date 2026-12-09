(function () {
    var target = document.getElementById('session-replay-player');
    var error = document.getElementById('session-replay-error');
    if (!target || !window.SessionReplayPlayer) {
        if (error) {
            error.textContent = 'The replay player could not be loaded.';
        }
        return;
    }

    var params = new URLSearchParams({
        module: 'SessionReplay',
        action: 'load',
        idSite: target.dataset.siteId,
        sessionId: target.dataset.sessionId
    });

    fetch('index.php?' + params.toString(), { credentials: 'same-origin' })
        .then(function (response) {
            if (!response.ok) {
                throw new Error('Replay request failed (' + response.status + ')');
            }
            return response.json();
        })
        .then(function (result) {
            if (!result.events || result.events.length === 0) {
                throw new Error('This recording contains no events.');
            }
            new window.SessionReplayPlayer({
                target: target,
                props: {
                    events: result.events,
                    autoPlay: false,
                    showController: true
                }
            });
        })
        .catch(function (cause) {
            error.textContent = cause.message;
        });
})();
