(function () {
    var board = document.getElementById('monday-board');
    if (!board || board.getAttribute('data-can-move') !== '1') {
        return;
    }
    var url = board.getAttribute('data-move-url');
    var token = board.getAttribute('data-csrf');

    board.querySelectorAll('.monday-status').forEach(function (select) {
        select.addEventListener('change', function () {
            var status = select.value;
            var previous = select.getAttribute('data-previous');
            var option = select.options[select.selectedIndex];
            var reason = '';
            if (option && option.getAttribute('data-category') === 'BLOQUEADO') {
                reason = window.prompt('Motivo do bloqueio');
                if (!reason) {
                    select.value = previous;
                    return;
                }
            }
            fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    id: select.getAttribute('data-task-id'),
                    status: status,
                    blocked_reason: reason,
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
                if (result.data.warning) {
                    window.alert(result.data.warning);
                }
                window.location.reload();
            }).catch(function () {
                window.alert('Falha de comunicação ao mudar o status.');
                select.value = previous;
            });
            if (option && option.getAttribute('data-color')) {
                select.style.background = option.getAttribute('data-color');
            }
        });
    });
})();
