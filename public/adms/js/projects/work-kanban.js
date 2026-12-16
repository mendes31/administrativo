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

    function move(taskId, status, reason, onFail) {
        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                id: taskId,
                status: status,
                blocked_reason: reason || '',
                csrf_token: token
            })
        }).then(function (response) {
            return response.json().then(function (data) {
                return { ok: response.ok, data: data };
            });
        }).then(function (result) {
            if (!result.ok || !result.data.success) {
                window.alert((result.data && result.data.error) || 'Não foi possível mover a tarefa.');
                onFail();
                return;
            }
            if (result.data.warning) {
                window.alert(result.data.warning);
            }
            window.location.reload();
        }).catch(function () {
            window.alert('Falha de comunicação ao mover a tarefa.');
            onFail();
        });
    }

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
                var reason = '';
                if (evt.to.getAttribute('data-category') === 'BLOQUEADO') {
                    reason = window.prompt('Motivo do bloqueio');
                    if (!reason) {
                        window.location.reload();
                        return;
                    }
                }
                move(taskId, status, reason, function () {
                    window.location.reload();
                });
            }
        });
    });
})();
