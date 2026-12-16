(function () {
    var board = document.getElementById('work-kanban');
    if (!board || typeof Sortable === 'undefined') {
        return;
    }
    if (board.getAttribute('data-can-move') !== '1') {
        return;
    }

    var url = board.getAttribute('data-move-url');
    var token = board.getAttribute('data-csrf');

    board.querySelectorAll('.work-kanban-column-body').forEach(function (column) {
        new Sortable(column, {
            group: 'work-tasks',
            animation: 150,
            draggable: '.work-kanban-card',
            onEnd: function (evt) {
                var taskId = evt.item.getAttribute('data-task-id');
                var status = evt.to.getAttribute('data-status');
                var previous = evt.from.getAttribute('data-status');
                if (!taskId || !status || status === previous) {
                    return;
                }
                fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        id: taskId,
                        status: status,
                        csrf_token: token
                    })
                }).then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data };
                    });
                }).then(function (result) {
                    if (!result.ok || !result.data.success) {
                        window.alert((result.data && result.data.error) || 'Não foi possível mover a tarefa.');
                        window.location.reload();
                    }
                }).catch(function () {
                    window.alert('Falha de comunicação ao mover a tarefa.');
                    window.location.reload();
                });
            }
        });
    });
})();
