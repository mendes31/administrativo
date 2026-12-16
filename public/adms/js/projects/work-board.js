(function () {
    var board = document.getElementById('monday-board');
    if (!board || board.getAttribute('data-can-move') !== '1') {
        return;
    }
    var url = board.getAttribute('data-move-url');
    var token = board.getAttribute('data-csrf');
    var colors = {
        A_FAZER: '#c4c4c4',
        EM_ANDAMENTO: '#fdab3d',
        BLOQUEADA: '#df2f4a',
        CONCLUIDA: '#00c875',
        CANCELADA: '#676879'
    };

    board.querySelectorAll('.monday-status').forEach(function (select) {
        select.addEventListener('change', function () {
            var status = select.value;
            var previous = select.getAttribute('data-previous');
            fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    id: select.getAttribute('data-task-id'),
                    status: status,
                    csrf_token: token
                })
            }).then(function (response) {
                return response.json().then(function (data) {
                    return { ok: response.ok, data: data };
                });
            }).then(function (result) {
                if (!result.ok || !result.data.success) {
                    window.alert((result.data && result.data.error) || 'Não foi possível mudar o status.');
                    select.value = previous;
                    return;
                }
                window.location.reload();
            }).catch(function () {
                window.alert('Falha de comunicação ao mudar o status.');
                select.value = previous;
            });
            select.style.background = colors[status] || '#c4c4c4';
        });
    });
})();
